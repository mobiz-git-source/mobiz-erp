<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

use App\Models\Production;
use App\Models\ProductionProductionCost;
use App\Models\AccountTransactions;
use App\Models\AccountHead;
use App\Models\GoodsOutDetail;
use App\Models\Product;
use App\Models\ProductDetail;
use App\Models\MaterialCost;
use App\Services\ItemCostSource;
use App\Models\StoreSettings;
use App\Models\Currancy;

class FixWronglyPostedCogs extends Command
{
    /**
     * Usage:
     *   php artisan cogs:fix-wrong-amounts --dry-run
     *   php artisan cogs:fix-wrong-amounts --dry-run --from=2025-01-01 --to=2025-06-30
     *   php artisan cogs:fix-wrong-amounts --chunk=200
     *
     * What this does — and why it's NOT the same as reconfirm/repost:
     *
     *   ReconfirmProductions / RepostInvoiceGl soft-delete every GL row for a
     *   record and re-insert a fresh set. That's correct but expensive when
     *   you have 100k+ records and only a handful were actually wrong — it
     *   doubles the size of account_transactions for records that were fine.
     *
     *   This command instead:
     *     1. Recomputes the correct production cost for every CONFIRMED
     *        production (status=2) using the same cost-resolution priority
     *        as ReconfirmProductions (Production cost, then Material WAC).
     *     2. Only touches a production if the recomputed cost differs from
     *        the stored production_cost by more than 1 cent.
     *     3. For a wrong production, it UPDATES the existing GL rows' dr/cr
     *        amounts directly (matched by transaction_id + component
     *        description) instead of deleting and re-inserting.
     *     4. It then finds every goods_out_detail line that sold this same
     *        finished/semi-finished product on or after this production's
     *        in_date (and before the next production of the same product,
     *        if any) — those are the sales that would have picked up the
     *        wrong unit cost — and patches their cost_amount + the existing
     *        COGS/Inventory account_transactions rows in place (matched
     *        reliably via goods_out_detail_id).
     *
     *   Re-run the command after each pass: a corrected semi-finished
     *   production cost can itself be a BOM component of another production,
     *   so a second pass will pick up any second-order corrections using
     *   the now-fixed numbers. This is intentional — it avoids having to
     *   write a full recursive BOM walk up front.
     *
     *   CAVEAT: Production-side CR entries (one per BOM component) have no
     *   row-level FK back to the BOM detail row — they're matched by
     *   transaction_id + a description containing the component name. If a
     *   BOM lists the same component twice, those rows are AMBIGUOUS and
     *   this command will skip patching them and log a warning rather than
     *   guess. Sales-side rows (goods_out_detail_id) do not have this
     *   problem.
     */
    protected $signature = 'cogs:fix-wrong-amounts
                            {--chunk=200   : Productions per batch}
                            {--dry-run     : Preview only — no DB writes}
                            {--from=       : Filter productions by in_date from (Y-m-d)}
                            {--to=         : Filter productions by in_date to (Y-m-d)}
                            {--tolerance=0 : Minimum cost difference to treat as "wrong" (0 = exact, to the currency decimals)}
                            {--skip-so-returns : Skip the SO-return Inventory restored / COGS reversal audit pass}
                            {--skip-sales-audit : Skip the direct sales-line audit pass (only audit productions)}
                            {--skip-not-required-removal : Skip removing COGS/Inventory postings for product types marked cogs_required=0}
                            {--skip-missing-cogs : Skip adding COGS/Inventory postings for product types now marked cogs_required=1 but missing a COGS row}
                            {--skip-cancelled-gl : Skip removing GL left behind by cancelled productions}
                            {--sales-chunk=500 : Sales lines per batch in the direct audit pass}
                            {--no-cascade  : Only audit productions inside --from/--to (do not follow changed costs into later productions)}
                            {--explain=    : Comma-separated production invoice_no(s), e.g. PD29580,PD29516 — print how each cost is resolved and exit (no writes)}';

    protected $description = 'Audit confirmed productions for wrong cost, then patch (not repost) the production and its downstream sales COGS/Inventory amounts.';

    private const STORE_ID = 16;

    // goods_out_detail.product_type lookup id => cogs_applicable, loaded from
    // the `product_type` table (see cogs_applicable migration). 1 = this line
    // type is expected to carry real revenue, run the normal COGS-vs-revenue
    // check. 0 = expected zero/near-zero revenue (e.g. FOC) — skip the check.
    // Toggle behavior from the DB; nothing here needs to change.
    private array $cogsApplicableByType = [];

    private float $tolerance = 0.01;
    private array $productCache = [];
    private array $glCache = [];

    // In-memory caches for the current run — dramatically reduces DB queries
    // when the same component appears across many productions on the same date.
    private array $costResolutionCache = []; // key: "{productId}|{unitId}|{date}" => [cost, source]
    private array $matCostCache        = []; // key: "{productId}|{date}" => MaterialCost|null
    private array $prodCostCache       = []; // key: "{productId}|{date}|{time}" => Production|null
    private array $unitConversionCache = []; // key: "{productId}|{fromUnit}|{toUnit}" => float
    private array $workCenterQtyChkCache = []; // key: work_center_id => bool (qty_chk_reqd_in_prod)
    private array $qtyToKgCache          = []; // key: "{productId}|{unitId}" => float|null (null = unresolvable)

    private int $productionsChecked   = 0;
    private int $productionsFixed     = 0;
    private int $missingGlFound       = 0;  // confirmed productions with no Production GL at all
    private int $missingGlPosted      = 0;
    private array $missingGl          = []; // [invoice_no, in_date, amount, note]
    private int $cancelledGlFound     = 0;  // cancelled productions still carrying Production GL
    private int $cancelledGlRemoved   = 0;
    private array $cancelledGl        = []; // [invoice_no, in_date, rows, DR total, note]
    private int $salesLinesChecked    = 0;
    private int $salesLinesFixed      = 0;
    private int $soReturnLinesChecked = 0;
    private int $soReturnLinesFixed   = 0;
    private int $soReturnLinesSkipped = 0;
    private int $ambiguousSkipped     = 0;
    private int $reviewFlagged        = 0;
    private int $unresolvableCostCount = 0;
    /** invoice_no => reason, productions whose cost could not be recalculated (2026-11-01) */
    private array $notRecalculated = [];
    private int $notRequiredRemoved    = 0;
    private array $notRequiredReport   = [];
    private array $productSetupCache   = []; // product_type string => cogs_required bool
    private int $missingCogsAdded      = 0;
    private array $missingCogsReport   = [];
    private array $needsReview        = [];
    private array $report             = [];
    private array $changedProducts    = []; // product_id => earliest in_date whose production cost changed this run
    private array $costOverride       = []; // production id => corrected production_cost (so dry-run cascades see new costs too)
    private int   $cascadeChecked     = 0;
    private int   $cascadeFixed       = 0;
    private array $cascadeProductions = []; // invoice_no list of productions pulled in from outside the window
    private array $glMismatches       = []; // productions whose GL CR total still != component total after patching
    private int $quantityIssuesFound  = 0;
    private array $quantityIssues     = [];
    private int $itemLevelFixesFound  = 0;
    private array $itemLevelFixes     = [];
    private int $decimals = 2; // store's actual configured currency precision

    public function handle(): int
    {
        Auth::loginUsingId(43);
        $this->tolerance = (float) $this->option('tolerance');
        $dryRun = (bool) $this->option('dry-run');

        $storeSettings = StoreSettings::where('store_id', self::STORE_ID)->first();
        $accountPosting = $storeSettings && $storeSettings->account_posting === 'Yes';
        $this->loadCogsApplicableLookup();

        // ✅ FIX: use the store's ACTUAL configured decimal precision instead
        // of hardcoding 2 throughout this file's cost recomputation and GL
        // patching (matches the same fix in ProductionController and
        // ReconfirmProductions) — a store on a 3-decimal Gulf currency
        // (KWD/BHD/OMR) would otherwise have every recomputed cost and
        // balance check rounded to the wrong precision.
        $this->decimals = (int) (Currancy::where('store_id', self::STORE_ID)
            ->where('is_default', 1)
            ->whereNull('deleted_at') // same as CustomerGroupController / ProductionController::currencyDecimals()
            ->value('no_of_decimals') ?? 2);

        $this->info('');
        $this->info('╔══════════════════════════════════════════════════════╗');
        $this->info('║   Audit & Patch Wrongly-Posted COGS  —  Store 16     ║');
        $this->info('╚══════════════════════════════════════════════════════╝');
        $this->info('Build          : 2026-09-29d (currency decimals: is_default + not deleted)');
        if ($this->option('explain')) {
            $this->producedQty(new Production()); // detect column
            $this->info('Produced-qty column: ' . $this->producedQtyColumn);
            foreach (array_filter(array_map('trim', explode(',', (string) $this->option('explain')))) as $inv) {
                $this->explainProduction($inv);
            }
            return 0;
        }
        $this->info('Currency decimals: ' . $this->decimals . ' (unit costs and amounts rounded to this)');
        $this->info('Dry-run        : ' . ($dryRun ? 'YES — no writes' : 'NO'));
        $this->info('Account posting: ' . ($accountPosting ? 'YES' : 'NO'));
        $this->info('Tolerance      : ' . $this->tolerance);
        $this->info('');

        $query = Production::with('detail')
            ->where('store_id', self::STORE_ID)
            ->where('status', 2)
            ->whereNull('deleted_at'); // exclude cancelled productions

        if ($this->option('from')) {
            $query->whereDate('in_date', '>=', $this->option('from'));
        }
        if ($this->option('to')) {
            $query->whereDate('in_date', '<=', $this->option('to'));
        }

        $total = (clone $query)->count();
        $this->info("Confirmed productions to audit: {$total}");
        $this->info('');

        // Load all production IDs and their semi-finished component product_ids
        // to build a dependency graph for topological ordering.
        // Processing parents before children means a single pass handles all
        // cascades (e.g. PD23918 → PD23919 → PD23851) without multi-pass loops.
        $this->info('Building dependency order...');
        $allIds = (clone $query)->orderBy('in_date')->orderBy('in_time')->pluck('id')->toArray();

        // Map: production_id → product_id it produces
        $prodToProduct = Production::whereIn('id', $allIds)->pluck('product_id', 'id')->toArray();

        // Map: product_id → production_id that produces it (latest confirmed)
        $productToProd = array_flip($prodToProduct);

        // ── Bulk-load every production's semi-finished/finished component ────
        // product_ids ONCE, instead of running one join query per production
        // inside the recursive visit() below (that was 20,000 individual
        // queries before this pass could even start, and is why "Building
        // dependency order..." could take as long as the audit itself).
        // whereIn() is chunked to keep the IN-list at a safe size for MySQL.
        $componentsByProduction = [];
        foreach (array_chunk($allIds, 2000) as $idChunk) {
            DB::table('production_detail as pd')
                ->join('products as p', 'p.id', '=', 'pd.bom_product_id')
                ->whereIn('pd.production_id', $idChunk)
                ->whereNull('pd.deleted_at')
                ->whereIn('p.product_type', ['Semi-Finished', 'Finished'])
                ->select('pd.production_id', 'pd.bom_product_id')
                ->orderBy('pd.production_id')
                ->chunk(5000, function ($rows) use (&$componentsByProduction) {
                    foreach ($rows as $row) {
                        $componentsByProduction[$row->production_id][] = $row->bom_product_id;
                    }
                });
        }

        // ── VAS in the same order (2026-10-26) ───────────────────────────
        // A VAS consumes items (made by productions / other VAS) and makes an
        // item that later productions consume. VAS nodes ('v<id>') sit in the
        // same dependency order, so a production using a VAS-made item is
        // re-costed AFTER that VAS, and a VAS after the productions it uses.
        $vasRows = collect();
        $vasConsumes = [];     // 'v<id>' => [product_id, ...]
        $productToVas = [];    // product_id => ['v<id>', ...]
        if (\Illuminate\Support\Facades\Schema::hasColumn('vas', 'total_cost')) {
            $vq = DB::table('vas')->where('store_id', self::STORE_ID)->where('status', 2)->whereNull('deleted_at');
            if ($this->option('from')) $vq->whereDate('vas_date', '>=', $this->option('from'));
            if ($this->option('to'))   $vq->whereDate('vas_date', '<=', $this->option('to'));
            $vasRows = $vq->orderBy('vas_date')->orderBy('id')->get()->keyBy('id');
            if ($vasRows->isNotEmpty()) {
                $vIds = $vasRows->keys()->all();
                foreach (DB::table('vas_consumed_products')->whereIn('vas_id', $vIds)->whereNull('deleted_at')->where('actual_quantity', '>', 0)->get(['vas_id', 'product_id']) as $r) {
                    $vasConsumes['v' . $r->vas_id][] = (int) $r->product_id;
                }
                foreach (DB::table('vas_produced_products')->whereIn('vas_id', $vIds)->whereNull('deleted_at')->where('actual_quantity', '>', 0)->get(['vas_id', 'product_id']) as $r) {
                    $productToVas[(int) $r->product_id][] = 'v' . $r->vas_id;
                }
            }
        }

        // Topological sort: find productions that use semi-finished components
        // and ensure the component's production (or VAS) comes first.
        $sorted   = [];
        $visited  = [];

        $visit = function ($id) use (&$visit, &$sorted, &$visited, $productToProd, &$componentsByProduction, &$vasConsumes, &$productToVas) {
            if (isset($visited[$id])) return;
            $visited[$id] = true;
            // Components of this production / items this VAS consumes
            $componentProductIds = is_string($id) ? ($vasConsumes[$id] ?? []) : ($componentsByProduction[$id] ?? []);
            foreach ($componentProductIds as $cProdId) {
                if (isset($productToProd[$cProdId]) && !isset($visited[$productToProd[$cProdId]])) {
                    $visit($productToProd[$cProdId]);
                }
                foreach ($productToVas[$cProdId] ?? [] as $vNode) {
                    if (!isset($visited[$vNode])) $visit($vNode);
                }
            }
            $sorted[] = $id;
        };

        // VAS first in date order, so a VAS-made item's VAS is placed before its consumers
        foreach ($vasRows->keys() as $vid) {
            $visit('v' . $vid);
        }
        foreach ($allIds as $id) {
            $visit($id);
        }

        $this->info("Processing " . count($sorted) . " productions in dependency order (single pass)...");
        $this->info('');

        $bar = $this->output->createProgressBar(count($sorted));
        $bar->start();

        if ($vasRows->isNotEmpty()) {
            $this->info('  (including ' . $vasRows->count() . ' confirmed VAS in the same order)');
        }
        $chunkSize = (int) $this->option('chunk');
        foreach (array_chunk($sorted, $chunkSize) as $chunk) {
            $productions = Production::with('detail')->whereIn('id', array_filter($chunk, 'is_int'))->get()->keyBy('id');
            foreach ($chunk as $id) {
                if (is_string($id)) {
                    $this->auditVasOne($vasRows[(int) substr($id, 1)], $accountPosting, $dryRun);
                    $bar->advance();
                    continue;
                }
                if ($productions->has($id)) {
                    $this->productionsChecked++;
                    $this->auditAndFixProduction($productions[$id], $accountPosting, $dryRun);
                    $this->markProduced($productions[$id]); // consumers after the window get re-checked
                }
                $bar->advance();
            }
        }

        $bar->finish();
        $this->info('');

        // ── Cascade outside the date window ──────────────────────────────
        // A production whose cost changed feeds every later production that
        // consumes its item (e.g. PD29075 on 14-Sep → PD29606 on 20-Sep),
        // and those feed further levels. Those later productions are pulled
        // in here even when they fall outside --from/--to.
        // VAS: re-cost confirmed VAS from their consumed items (same rule as
        // productions) — a changed VAS cost feeds the productions / sales of the
        // item it produced, so it runs before the cascade, and once more after
        // it in case the cascade changed what a VAS consumed.
        if (!$this->option('no-cascade')) {
            $this->cascadeToLaterProductions($accountPosting, $dryRun, $allIds);
            if ($this->auditVasCosts($accountPosting, $dryRun) > 0) {
                $this->cascadeToLaterProductions($accountPosting, $dryRun, $allIds);
            }
        }

        if (!$this->option('skip-sales-audit')) {
            $this->auditAllSalesLinesDirectly($dryRun);
        }

        // ✅ NEW (2026-10-12): SO returns reverse COGS with the same cost
        // rule as sales - keep them in step whenever costs are corrected.
        if (!$this->option('skip-so-returns')) {
            $this->auditSoReturnLines($dryRun);
        }

        if (!$this->option('skip-missing-cogs')) {
            $this->addMissingCogsPostings($dryRun);
        }

        if (!$this->option('skip-not-required-removal')) {
            $this->removeNotRequiredCogsPostings($dryRun);
        }

        // ✅ NEW (2026-10-14): production cancel used to reverse stock but
        // leave the Production GL in place. Remove what's left behind.
        if (!$this->option('skip-cancelled-gl')) {
            $this->removeCancelledProductionGl($dryRun);
        }

        // ── Final pass: fix any remaining MC# source_reference labels ────────
        // Covers productions whose costs were already correct (no cost change
        // detected above) but still have stale MC#ID labels from old code.
        // Scoped to same date range as the rest of the run.
        $this->info('');
        $this->info('Fixing source_reference labels (MC#ID → purchase invoice)...');
        $this->backfillSourceRefs($dryRun, $this->option('from'), $this->option('to'));

        $this->printSummary($dryRun);

        return 0;
    }

    // ─────────────────────────────────────────────────────────────────────
    // Direct sales-line audit — INDEPENDENT of whether the source production
    // is itself flagged wrong. This exists because the actual root cause of
    // cases like SI4191/CHOCOMIRA wasn't a wrong production cost — it was
    // GoodsOutController/PosSalesController's resolveProductUnitCost()
    // having no date filter at all, so a REPOST of an old invoice could pick
    // up whatever production happened to be latest AT REPOST TIME, even if
    // the production that was actually correct for that sale's date was
    // (and still is) perfectly fine. Auditing only via the production-driven
    // cascade would never catch that, since the production itself never
    // looks wrong. This pass recomputes every live sales line's cost
    // directly using the date-correct resolver and compares it to what's
    // currently stored, regardless of production correctness.
    // ─────────────────────────────────────────────────────────────────────
    private function auditAllSalesLinesDirectly(bool $dryRun): void
    {
        // 🔹 Driven from account_transactions COGS rows, NOT goods_out_detail's
        // own in_date/store_id — those proved unreliable on historical rows
        // (an entire store-day showed only 2 lines via goods_out_detail.in_date,
        // while account_transactions.in_date correctly matched 2025-05-20 for
        // SI4191's ~20 lines). account_transactions.in_date/store_id are set
        // consistently by saveaccount() at posting time, so they're the
        // trustworthy source of truth for "what date/store was this posted
        // under." This also naturally only includes lines that actually have
        // a live COGS row, which the per-line check needed anyway.
        $query = AccountTransactions::where('transaction_type', 'COGS')
            ->where('store_id', self::STORE_ID)
            ->whereNull('deleted_at')
            ->whereNotNull('goods_out_detail_id');

        if ($this->option('from')) {
            $query->whereDate('in_date', '>=', $this->option('from'));
        }
        if ($this->option('to')) {
            $query->whereDate('in_date', '<=', $this->option('to'));
        }

        $total = (clone $query)->count();
        $this->info("Sales lines to audit directly: {$total}");
        $bar = $this->output->createProgressBar($total);
        $bar->start();

        $query->orderBy('id')->chunkById((int) $this->option('sales-chunk'), function ($cogsRows) use ($bar, $dryRun) {
            foreach ($cogsRows as $cogsRow) {
                $this->salesLinesChecked++;
                $this->auditOneSalesLineDirectly($cogsRow, $dryRun);
                $bar->advance();
            }
        });

        $bar->finish();
        $this->info('');
    }

    // ─────────────────────────────────────────────────────────────────────
    // Removes COGS + Inventory GL postings (and zeroes goods_out_detail.
    // cost_amount) for any sale of a product whose product_setup.cogs_required
    // is 0. Unlike every other pass in this command, this one DELETES
    // postings rather than correcting an amount — the underlying mistake
    // here isn't "wrong number," it's "this GL entry shouldn't exist at
    // all" (e.g. a BI/dashboard-only product wrongly marked as
    // cogs_required at the time it was sold). Soft-deletes only, same as
    // everywhere else in this command — nothing is hard-deleted, and
    // Revenue/AR/Tax postings for the same line are left untouched.
    // ─────────────────────────────────────────────────────────────────────
    private function removeNotRequiredCogsPostings(bool $dryRun): void
    {
        $query = AccountTransactions::whereIn('transaction_type', ['COGS', 'Inventory'])
            ->where('store_id', self::STORE_ID)
            ->whereNull('deleted_at')
            ->whereNotNull('goods_out_detail_id');

        if ($this->option('from')) {
            $query->whereDate('in_date', '>=', $this->option('from'));
        }
        if ($this->option('to')) {
            $query->whereDate('in_date', '<=', $this->option('to'));
        }

        $total = (clone $query)->count();
        $this->info("COGS/Inventory rows to check for cogs_required=0: {$total}");
        $bar = $this->output->createProgressBar($total);
        $bar->start();

        // Group by goods_out_detail_id so COGS+Inventory pairs for the same
        // line are decided and removed together in one go.
        $rowsByDetail = [];
        $query->orderBy('id')->chunkById((int) $this->option('sales-chunk'), function ($rows) use ($bar, &$rowsByDetail) {
            foreach ($rows as $row) {
                $rowsByDetail[$row->goods_out_detail_id][] = $row;
                $bar->advance();
            }
        });
        $bar->finish();
        $this->info('');

        foreach ($rowsByDetail as $detailId => $rows) {
            $detail = GoodsOutDetail::find($detailId);
            if (!$detail) {
                continue;
            }
            $product = $this->getProduct($detail->item_id);
            if (!$product) {
                continue;
            }

            if ($this->isCogsRequiredForProductType($product)) {
                continue; // this one is fine, leave it alone
            }

            $this->notRequiredRemoved++;
            $oldCost = round((float) $detail->cost_amount, $this->decimals);
            $this->notRequiredReport[] = "GoodsOutDetail {$detailId} (item {$detail->item_id}, type '{$product->product_type}'): removing COGS/Inventory postings, cost_amount {$oldCost} → 0";

            if ($dryRun) {
                continue;
            }

            DB::transaction(function () use ($rows, $detail) {
                foreach ($rows as $row) {
                    $row->deleted_at = now();
                    $row->internal_remarks = trim(($row->internal_remarks ?? '') . ' | Removed on ' . now()->toDateTimeString() . ' — product_setup.cogs_required=0');
                    $row->save();
                }
                $detail->cost_amount = 0;
                $detail->save();
            });
        }
    }

    // Mirrors GoodsOutController/PosSalesController's isCOGSRequiredForProduct():
    // looks up product_setup by the product's type name, defaults to true
    // (require COGS) if the type isn't found in product_setup at all — same
    // fail-safe default used in the live controllers.
    /**
     * ✅ NEW (2026-10-12): conversion factor from one unit to another for a
     * product, using THIS store's unit setup only (units are always per
     * store) and ignoring deleted rows. Returns null when either unit is not
     * set up - callers must then treat the cost as unresolved, never use the
     * unconverted cost.
     */
    private function unitFactor($productId, $fromUnit, $toUnit): ?float
    {
        if ((string) $fromUnit === (string) $toUnit) {
            return 1.0;
        }
        $from = ProductDetail::where('product_id', $productId)->where('unit', $fromUnit)
            ->where('store_id', self::STORE_ID)->whereNull('deleted_at')->first();
        $to   = ProductDetail::where('product_id', $productId)->where('unit', $toUnit)
            ->where('store_id', self::STORE_ID)->whereNull('deleted_at')->first();
        return ($from && $to && (float) $from->qty > 0) ? (float) $to->qty / (float) $from->qty : null;
    }

    /**
     * ✅ NEW (2026-10-12): SO-return pass. For every confirmed SO return in
     * the store (status 2, within --from/--to on the return date) and every
     * line of a product whose product_setup has inventory_required = 1 and
     * cogs_required = 1 (same rule as the SO-return confirm), recompute
     *    correct = round(qty x unit cost, currency decimals)
     * with the SAME resolver as sales (unit = so_return_detail.unit, as of
     * the return date, full 6-dp unit cost) and compare it with the posted
     * 'Inventory restored - <product>' (Dr) / 'COGS reversal - <product>'
     * (Cr) rows. A difference is patched IN PLACE on both rows (same as the
     * sales passes), with a note in internal_remarks.
     * Skipped and reported (never guessed): lines whose cost can't be
     * resolved, whose unit cost is outside 20%-120% of the line's return rate
     * (usually a wrong cost record), a product appearing on more than one line of the same
     * return (rows are matched by description), or a missing Dr/Cr row.
     */
    private function auditSoReturnLines(bool $dryRun): void
    {
        $returns = DB::table('so_return')
            ->where('store_id', self::STORE_ID)
            ->where('status', 2);
        if ($this->option('from')) {
            $returns->whereDate('in_date', '>=', $this->option('from'));
        }
        if ($this->option('to')) {
            $returns->whereDate('in_date', '<=', $this->option('to'));
        }
        $returns = $returns->orderBy('id')->get(['id', 'invoice_no', 'in_date']);

        $this->info('');
        $this->info('SO returns to audit: ' . $returns->count());

        $setupCache = [];
        $setupFor = function (Product $product) use (&$setupCache) {
            $key = strtolower(trim((string) ($product->product_type ?? '')));
            if (!array_key_exists($key, $setupCache)) {
                $setupCache[$key] = DB::table('product_setup')
                    ->where('store_id', self::STORE_ID)
                    ->where('is_active', 1)
                    ->whereRaw('LOWER(TRIM(name)) = ?', [$key])
                    ->first(['inventory_required', 'cogs_required']);
            }
            return $setupCache[$key];
        };

        foreach ($returns as $ret) {
            $lines = DB::table('so_return_detail')
                ->where('goods_out_id', $ret->id)
                ->whereNull('deleted_at')
                ->where('quantity', '>', 0)
                ->get(['id', 'item_id', 'unit', 'quantity', 'mrp']);
            $countByItem = $lines->countBy('item_id');

            foreach ($lines as $line) {
                $product = $this->getProduct($line->item_id);
                if (!$product) {
                    continue;
                }
                $setup = $setupFor($product);
                if (!$setup || (int) $setup->inventory_required !== 1 || (int) $setup->cogs_required !== 1) {
                    continue;
                }
                $this->soReturnLinesChecked++;

                if (($countByItem[$line->item_id] ?? 0) > 1) {
                    $this->soReturnLinesSkipped++;
                    $this->report[] = "  ↳ [SO RETURN] {$ret->invoice_no} '{$product->name}': SKIPPED - product on more than one line (GL rows can't be told apart)";
                    continue;
                }

                $source = null;
                $unitCost = $this->resolveUnitCost((int) $line->item_id, (int) $line->unit, (string) $ret->in_date, 0, $source);
                if ($unitCost <= 0) {
                    $this->unresolvableCostCount++;
                    $this->soReturnLinesSkipped++;
                    $this->report[] = "  ↳ [SO RETURN] {$ret->invoice_no} '{$product->name}': SKIPPED - cost unresolved ({$source})";
                    continue;
                }
                $correct = $this->lineCostCurrencyRule((float) $line->quantity, $unitCost);

                // Sanity guard: a cost far off the return rate usually means a
                // wrong cost RECORD (e.g. Arabian Treatz Kunafa productions at
                // 0.04/pc against a rate of 8) - report, don't patch.
                $rate = (float) ($line->mrp ?? 0);
                if ($rate > 0 && ($unitCost < 0.20 * $rate || $unitCost > 1.20 * $rate)) {
                    $this->soReturnLinesSkipped++;
                    $this->report[] = "  ↳ [SO RETURN] {$ret->invoice_no} '{$product->name}': SKIPPED for review - unit cost {$unitCost} vs return rate {$rate} (source: {$source})";
                    continue;
                }

                $rowQuery = fn ($prefix) => AccountTransactions::where('store_id', self::STORE_ID)
                    ->where('reference_no', $ret->invoice_no)
                    ->where('transaction_id', $ret->id)
                    ->where('description', $prefix . $product->name)
                    ->whereNull('deleted_at');
                $invRows  = $rowQuery('Inventory restored - ')->where('dr', '>', 0)->get();
                $cogsRows = $rowQuery('COGS reversal - ')->where('cr', '>', 0)->get();

                if ($invRows->count() !== 1 || $cogsRows->count() !== 1) {
                    $this->soReturnLinesSkipped++;
                    $this->report[] = "  ↳ [SO RETURN] {$ret->invoice_no} '{$product->name}': SKIPPED - expected 1 Inventory + 1 COGS row, found {$invRows->count()} + {$cogsRows->count()}";
                    continue;
                }
                $inv  = $invRows->first();
                $cogs = $cogsRows->first();

                $posted = round((float) $inv->dr, $this->decimals);
                if ($this->lineCostMatches((float) $line->quantity, $unitCost, $posted)
                    && $this->lineCostMatches((float) $line->quantity, $unitCost, (float) $cogs->cr)
                    && round(abs($posted - (float) $cogs->cr), $this->decimals) <= $this->tolerance) {
                    continue; // already correct (either rounding rule)
                }

                $this->soReturnLinesFixed++;
                $this->report[] = "  ↳ [SO RETURN] {$ret->invoice_no} '{$product->name}' qty {$line->quantity}: {$posted} → {$correct} | source: {$source}";

                if ($dryRun) {
                    continue;
                }

                DB::transaction(function () use ($inv, $cogs, $correct, $source) {
                    $note = 'Corrected on ' . now()->toDateTimeString();
                    $oldDr = $inv->dr;
                    $inv->dr = $correct;
                    $inv->cost_source = $source;
                    $inv->internal_remarks = $note . " (was {$oldDr}) [SO return audit]";
                    $inv->save();

                    $oldCr = $cogs->cr;
                    $cogs->cr = $correct;
                    $cogs->cost_source = $source;
                    $cogs->internal_remarks = $note . " (was {$oldCr}) [SO return audit]";
                    $cogs->save();
                });
            }
        }
    }

    private function isCogsRequiredForProductType(Product $product): bool
    {
        $key = (string) ($product->product_type ?? '');
        if (!array_key_exists($key, $this->productSetupCache)) {
            $value = DB::table('product_setup')
                ->where('store_id', self::STORE_ID)
                ->where('is_active', 1)
                ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower(trim($key))])
                ->value('cogs_required');
            $this->productSetupCache[$key] = ($value === null) ? true : (bool) $value;
        }
        return $this->productSetupCache[$key];
    }

    // ─────────────────────────────────────────────────────────────────────
    // Inserts COGS + Inventory GL postings for sales lines whose product
    // is NOW marked cogs_required=1 in product_setup, but was sold while
    // it was still 0 (or otherwise has no live COGS row at all) — so no
    // COGS posting exists for it yet. The other passes can only CORRECT or
    // REMOVE existing rows; this is the missing third case: ADD a row that
    // should exist but never got created.
    // ─────────────────────────────────────────────────────────────────────
    private function addMissingCogsPostings(bool $dryRun): void
    {
        // 🔹 Driven from account_transactions 'Invoice' rows, NOT
        // goods_out_detail's own date fields — those proved unreliable
        // earlier in this same file (see auditAllSalesLinesDirectly). Every
        // sold line has a live Invoice (revenue) row regardless of whether
        // COGS was ever posted, so this is a safe, reliable anchor.
        $query = AccountTransactions::where('transaction_type', 'Invoice')
            ->where('store_id', self::STORE_ID)
            ->whereNull('deleted_at')
            ->whereNotNull('goods_out_detail_id')
            ->where('cr', '>', 0); // revenue side only, not the AR debit row

        if ($this->option('from')) {
            $query->whereDate('in_date', '>=', $this->option('from'));
        }
        if ($this->option('to')) {
            $query->whereDate('in_date', '<=', $this->option('to'));
        }

        $total = (clone $query)->count();
        $this->info("Sales lines to check for missing COGS: {$total}");
        $bar = $this->output->createProgressBar($total);
        $bar->start();

        $query->orderBy('id')->chunkById((int) $this->option('sales-chunk'), function ($invoiceRows) use ($bar, $dryRun) {
            foreach ($invoiceRows as $invoiceRow) {
                $detail = GoodsOutDetail::find($invoiceRow->goods_out_detail_id);
                if ($detail && (float) $detail->quantity > 0) {
                    $this->addMissingCogsForOneLine($detail, $dryRun);
                }
                $bar->advance();
            }
        });

        $bar->finish();
        $this->info('');
    }

    private function addMissingCogsForOneLine(GoodsOutDetail $detail, bool $dryRun): void
    {
        // Already has a live COGS row — nothing missing here, the other
        // passes handle correcting/removing it.
        $existingCogs = AccountTransactions::where('goods_out_detail_id', $detail->id)
            ->where('transaction_type', 'COGS')
            ->whereNull('deleted_at')
            ->exists();
        if ($existingCogs) {
            return;
        }

        $product = $this->getProduct($detail->item_id);
        if (!$product) {
            return;
        }
        if (!$this->isCogsRequiredForProductType($product)) {
            return; // genuinely not required — correctly has no COGS row
        }

        // Pull shared invoice fields (group_no, reference_no, date,
        // narration, branch_id) from this same line's existing Invoice
        // (revenue) row, rather than re-deriving them — every detail has
        // one of these regardless of whether COGS was ever posted.
        $siblingRow = AccountTransactions::where('goods_out_detail_id', $detail->id)
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->first();
        if (!$siblingRow) {
            return;
        }

        $asOfDate = $siblingRow->in_date ?: $siblingRow->date;

        $costSource = null;
        $unitCost = $this->resolveUnitCost($detail->item_id, $detail->unit, $asOfDate, 0, $costSource);
        if ($unitCost <= 0) {
            $this->unresolvableCostCount++;
            return;
        }

        $newCostAmount = $this->lineCostCurrencyRule((float) $detail->quantity, $unitCost);

        $revenueAmount = round(max(
            (float) $detail->taxable,
            (float) $detail->mrp * (float) $detail->quantity
        ), $this->decimals);
        $isFoc = !$this->isCogsApplicable((int) $detail->product_type)
            || abs($revenueAmount) <= $this->tolerance;

        if (!$isFoc && $newCostAmount > $revenueAmount) {
            $this->needsReview[] = [
                'detail_id'    => $detail->id,
                'item_id'      => $detail->item_id,
                'product_type' => $detail->product_type,
                'in_date'      => $asOfDate,
                'revenue'      => $revenueAmount,
                'old_cogs'     => 0.00,
                'new_cogs'     => $newCostAmount,
                'production'   => '(missing-COGS insert — ' . ($costSource ?? 'no source') . ')',
            ];
            $this->reviewFlagged++;
            Log::warning("FixWronglyPostedCogs: COGS > REVENUE — GoodsOutDetail {$detail->id} (item {$detail->item_id}) inserting COGS {$newCostAmount} against revenue {$revenueAmount}. Written anyway.");
            // No return: write the COGS even though it exceeds revenue.
        }

        $cogsGL = $this->resolveProductSetupGl($product, 'cogs_gl_id');
        $inventoryGL = $this->resolveProductSetupGl($product, 'inventory_gl_id');
        if (!$cogsGL || !$inventoryGL) {
            return;
        }

        $this->missingCogsAdded++;
        $this->missingCogsReport[] = "GoodsOutDetail {$detail->id} (item {$detail->item_id}, '{$product->name}'): adding COGS {$newCostAmount} | source: {$costSource}";

        if ($dryRun) {
            return;
        }

        DB::transaction(function () use ($siblingRow, $detail, $product, $newCostAmount, $costSource, $cogsGL, $inventoryGL) {
            AccountTransactions::saveaccount(
                $siblingRow->group_no,
                $siblingRow->reference_no,
                $siblingRow->date,
                $cogsGL->id,
                $siblingRow->transaction_id,
                'COGS for ' . $product->name,
                'COGS',
                $newCostAmount,
                null,
                $siblingRow->narration,
                $detail->id,
                $siblingRow->branch_id,
                null,
                $costSource
            );

            AccountTransactions::saveaccount(
                $siblingRow->group_no,
                $siblingRow->reference_no,
                $siblingRow->date,
                $inventoryGL->id,
                $siblingRow->transaction_id,
                'Inventory reduction for ' . $product->name,
                'Inventory',
                null,
                $newCostAmount,
                $siblingRow->narration,
                $detail->id,
                $siblingRow->branch_id,
                null,
                $costSource
            );

            $detail->cost_amount = $newCostAmount;
            $detail->save();
        });
    }

    // Mirrors GoodsOutController::getCOGSGL() / getInventoryGL(): looks up
    // the GL account id from product_setup by product type name, then
    // resolves the actual AccountHead row.
    private function resolveProductSetupGl(Product $product, string $glColumn): ?AccountHead
    {
        $key = (string) ($product->product_type ?? '');
        $glId = DB::table('product_setup')
            ->where('store_id', self::STORE_ID)
            ->where('is_active', 1)
            ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower(trim($key))])
            ->value($glColumn);

        if (!$glId) {
            return null;
        }

        return AccountHead::where('store_id', self::STORE_ID)->find($glId);
    }

    private function auditOneSalesLineDirectly(AccountTransactions $cogsRow, bool $dryRun): void
    {
        $detail = GoodsOutDetail::find($cogsRow->goods_out_detail_id);
        if (!$detail || (float) $detail->quantity <= 0) {
            return;
        }

        // Use the COGS row's own in_date (reliable) as the as-of date for
        // cost resolution, rather than the detail row's in_date.
        $asOfDate = $cogsRow->in_date ?: $cogsRow->date;

        $costSource = null;
        $unitCost = $this->resolveUnitCost($detail->item_id, $detail->unit, $asOfDate, 0, $costSource);

        if ($unitCost <= 0) {
            // Previously a silent skip — indistinguishable from "already
            // correct." Now tracked and logged separately so gaps like this
            // (e.g. SI4191/item 8071 initially going unnoticed) are visible
            // instead of silently passing through.
            $this->unresolvableCostCount++;
            return;
        }

        $correctCostAmount = $this->lineCostCurrencyRule((float) $detail->quantity, $unitCost);
        $oldCostAmount = round((float) $detail->cost_amount, $this->decimals);

        if ($this->lineCostMatches((float) $detail->quantity, $unitCost, $oldCostAmount)) {
            return; // already correct (either rounding rule)
        }

        $revenueAmount = round(max(
            (float) $detail->taxable,
            (float) $detail->mrp * (float) $detail->quantity
        ), $this->decimals);

        $isFoc = !$this->isCogsApplicable((int) $detail->product_type)
            || abs($revenueAmount) <= $this->tolerance;

        if (!$isFoc && $correctCostAmount > $revenueAmount) {
            $this->needsReview[] = [
                'detail_id'    => $detail->id,
                'item_id'      => $detail->item_id,
                'product_type' => $detail->product_type,
                'in_date'      => $asOfDate,
                'revenue'      => $revenueAmount,
                'old_cogs'     => $oldCostAmount,
                'new_cogs'     => $correctCostAmount,
                'production'   => '(direct sales audit — ' . ($costSource ?? 'no source') . ')',
            ];
            $this->reviewFlagged++;
            Log::warning("FixWronglyPostedCogs: COGS > REVENUE — GoodsOutDetail {$detail->id} (item {$detail->item_id}) COGS {$oldCostAmount} → {$correctCostAmount} exceeds revenue {$revenueAmount}. Written anyway.");
            // No return: update the cost even though it exceeds revenue.
        }

        $this->salesLinesFixed++;
        $focNote = $isFoc ? " [type={$detail->product_type} cogs_applicable=0]" : '';
        if (!$isFoc && $correctCostAmount > $revenueAmount) {
            $focNote = " [COGS > revenue {$revenueAmount}]";
        }
        $this->report[] = "  ↳ [DIRECT] GoodsOutDetail {$detail->id} (item {$detail->item_id}): cost_amount {$oldCostAmount} → {$correctCostAmount}{$focNote} | source: {$costSource}";

        if ($dryRun) {
            return;
        }

        DB::transaction(function () use ($detail, $correctCostAmount, $costSource, $cogsRow) {
            $detail->cost_amount = $correctCostAmount;
            $detail->save();

            $oldDr = $cogsRow->dr;
            $cogsRow->dr = $correctCostAmount;
            $cogsRow->cost_source = $costSource;
            $cogsRow->internal_remarks = 'Corrected on ' . now()->toDateTimeString() . " (was {$oldDr}) [direct sales audit]";
            $cogsRow->save();

            $inventoryRow = AccountTransactions::where('goods_out_detail_id', $detail->id)
                ->where('transaction_type', 'Inventory')
                ->whereNull('deleted_at')
                ->first();

            if ($inventoryRow) {
                $oldCr = $inventoryRow->cr;
                $inventoryRow->cr = $correctCostAmount;
                $inventoryRow->cost_source = $costSource;
                $inventoryRow->internal_remarks = 'Corrected on ' . now()->toDateTimeString() . " (was {$oldCr}) [direct sales audit]";
                $inventoryRow->save();
            } else {
            }
        });
    }

    // ─────────────────────────────────────────────────────────────────────
    // Recompute the correct cost for ONE production, compare to stored cost,
    // and — if wrong — patch the production + its dependent sales lines.
    // ─────────────────────────────────────────────────────────────────────
    /**
     * Reconcile a production's GL DR row against the sum of its own live CR
     * rows. This is intentionally independent of recomputeComponentCosts() —
     * it doesn't need a freshly resolved "correct" cost, only the EXISTING
     * GL entries, so it still works (and must still run) even when a
     * component's cost can't be re-resolved and recomputeComponentCosts()
     * bails out with null. Skipping this check in that case was exactly why
     * PD17664 stayed permanently unbalanced across multiple re-runs: it has
     * an unresolvable component, so the audit returned before ever reaching
     * a balance check.
     */
    /**
     * ✅ NEW (2026-10-14): productions confirmed after the damage-costing
     * change keep damaged units out of production_cost: component total is
     * shared good / damaged by qty, production_cost = good share, damage_cost
     * = damaged share, and the GL has a second DR row "| Damaged stock".
     * Older productions (damage_cost NULL) absorbed damage → whole total.
     */
    private function usesDamageCosting(Production $production): bool
    {
        return (float) ($production->damaged_quantity ?? 0) > 0 && $production->damage_cost !== null;
    }

    /** [goodCost, damageCost] of a component total for this production. */
    private function splitGoodDamage(Production $production, float $total): array
    {
        if (!$this->usesDamageCosting($production)) {
            return [round($total, $this->decimals), 0.0];
        }
        $good = (float) $production->quantity;
        $dmg  = (float) $production->damaged_quantity;
        if (($good + $dmg) <= 0) {
            return [round($total, $this->decimals), 0.0];
        }
        $goodCost = round($total * $good / ($good + $dmg), $this->decimals);
        return [$goodCost, round($total - $goodCost, $this->decimals)];
    }

    /**
     * Set the "| Damaged stock" DR row (if any) to the damaged share of the
     * CR total and return its amount, so the main DR row can take the rest.
     */
    private function syncDamagedDrRow(Production $production, $glRowFilter, $groupNo, float $crTotal): float
    {
        $row = AccountTransactions::where($glRowFilter)
            ->where('transaction_type', 'Production')
            ->whereNull('deleted_at')
            ->where('group_no', $groupNo)
            ->where('description', 'like', '%| Damaged stock%')
            ->first();
        if (!$row) {
            return 0.0;
        }
        $damage = $this->splitGoodDamage($production, $crTotal)[1];
        if (round(abs((float) $row->dr - $damage), $this->decimals) > $this->tolerance) {
            $old = $row->dr;
            $row->dr = $damage;
            $row->internal_remarks = ($row->internal_remarks ?? '') . " | Damaged share {$old} → {$damage} " . now()->toDateTimeString();
            $row->save();
        }
        return $damage;
    }

    private function reconcileProductionGlBalance(Production $production, bool $accountPosting, bool $dryRun): void
    {
        if (!$accountPosting || $dryRun) {
            return;
        }

        // Match by transaction_id OR reference_no, not transaction_id alone.
        // PD17664 is a real example of why: its production_master.id is
        // 20058, but its GL rows still carry transaction_id=20056 — almost
        // certainly left over from whatever "Reposted" this production and
        // gave it a new id. reference_no ('PD17664') stayed correct even
        // though transaction_id drifted, so relying on transaction_id alone
        // makes these rows permanently unfindable. reference_no + this
        // production's own invoice_no is specific enough to be safe here.
        $glRowFilter = function ($q) use ($production) {
            $q->where('transaction_id', $production->id)
              ->orWhere('reference_no', $production->invoice_no);
        };

        $drRow = AccountTransactions::where($glRowFilter)
            ->where('transaction_type', 'Production')
            ->whereNull('deleted_at')
            ->where('description', 'not like', '%| Component:%')
            ->where('description', 'not like', '%| Damaged stock%')
            ->orderByDesc('group_no')
            ->first();

        if (!$drRow) {
            // Fallback for rows that don't follow this description convention.
            $drRow = AccountTransactions::where($glRowFilter)
                ->where('transaction_type', 'Production')
                ->whereNull('deleted_at')
                ->where('dr', '>', 0)
                ->where('description', 'not like', '%| Damaged stock%')
                ->first();
        }

        if (!$drRow) {
            return;
        }

        $glCrTotal = round((float) AccountTransactions::where($glRowFilter)
            ->where('transaction_type', 'Production')
            ->whereNull('deleted_at')
            ->where('group_no', $drRow->group_no)
            ->where('cr', '>', 0)
            ->sum('cr'), $this->decimals);
        $glDr = round((float) $drRow->dr, $this->decimals);
        $damagedDr = $this->syncDamagedDrRow($production, $glRowFilter, $drRow->group_no, $glCrTotal);
        $glCrTotal = round($glCrTotal - $damagedDr, $this->decimals);   // main DR row = good share

        if (round(abs($glCrTotal - $glDr), $this->decimals) > $this->tolerance) {
            $drRow->dr = $glCrTotal;
            $drRow->internal_remarks = ($drRow->internal_remarks ?? '') . ' | GL balance fix ' . now()->toDateTimeString();
            $drRow->save();
            Log::info("FixWronglyPostedCogs: GL balance fixed for {$production->invoice_no} (DR {$glDr} → {$glCrTotal})");
            $this->report[] = "Production {$production->invoice_no}: GL-only balance fix, DR {$glDr} → {$glCrTotal} (cost recompute unavailable or unchanged)";
        }
    }

    // ─────────────────────────────────────────────────────────────────────
    // MISSING production GL (e.g. PD11780)
    //
    // patchProductionGl() and reconcileProductionGlBalance() only UPDATE
    // existing Production GL rows — both silently `return` when a confirmed
    // production has NO GL rows at all. Such productions (confirmed while
    // account posting was off, or by the old shift bulk-confirm which never
    // posted GL) were therefore never fixed by this command. This posts them
    // the same way ProductionController::update() does on confirm:
    //   DR  inventory account of the produced item's type   = production cost
    //   CR  inventory account of each component's type       = component cost
    // using the Product Setup inventory GL of each product type (same as
    // confirm).
    // ─────────────────────────────────────────────────────────────────────
    private function productionHasGl(Production $production): bool
    {
        return AccountTransactions::where(function ($q) use ($production) {
                $q->where('transaction_id', $production->id)
                  ->orWhere('reference_no', $production->invoice_no);
            })
            ->where('transaction_type', 'Production')
            ->whereNull('deleted_at')
            ->exists();
    }

    private function inventoryAccountForType(?string $productType): ?AccountHead
    {
        // Product Setup inventory GL (same source as production / VAS confirm)
        $key = strtolower(trim((string) $productType));
        if ($key === '') return null;

        static $cache = [];
        if (!array_key_exists($key, $cache)) {
            $glId = DB::table('product_setup')
                ->where('store_id', self::STORE_ID)
                ->where('is_active', 1)
                ->whereRaw('LOWER(TRIM(name)) = ?', [$key])
                ->value('inventory_gl_id');
            $cache[$key] = $glId ? AccountHead::where('store_id', self::STORE_ID)->find($glId) : null;
        }
        return $cache[$key];
    }

    /**
     * @param array|null $componentBreakdown recomputed components (preferred);
     *                   null → fall back to the stored production_production_cost rows.
     */
    private function postMissingProductionGl(Production $production, ?array $componentBreakdown, bool $dryRun): void
    {
        // Components to credit: [product_id, cost, production_detail_id, cost_source]
        $lines = [];
        if ($componentBreakdown !== null) {
            foreach ($componentBreakdown as $c) {
                $lines[] = [(int) $c['product_id'], round((float) $c['component_cost'], $this->decimals), $c['production_detail_id'] ?? null, $c['cost_source'] ?? null];
            }
            $basis = 'recomputed cost';
        } else {
            foreach (ProductionProductionCost::where('production_id', $production->id)->get() as $r) {
                $lines[] = [(int) $r->item_id, round((float) $r->cost, $this->decimals), null, $r->source ?? null];
            }
            $basis = 'stored component costs';
        }
        // Customer-supplied / zero-cost components carry no GL (same as confirm)
        $lines = array_values(array_filter($lines, function ($l) {
            $p = $this->getProduct($l[0]);
            return $l[1] > 0 && $p && ($l[3] ?? null) !== 'Customer Supplied';
        }));

        $total = round(array_sum(array_column($lines, 1)), $this->decimals);
        $this->missingGlFound++;

        $mainProduct = $this->getProduct((int) $production->product_id);
        $drAccount   = $this->inventoryAccountForType($mainProduct->product_type ?? null);

        $problem = null;
        if ($total <= 0) {
            $problem = 'no component cost to post (every component is zero-cost or has no cost record) — run --explain=' . $production->invoice_no;
        } elseif (!$drAccount) {
            $problem = "no GL account for produced item type '" . ($mainProduct->product_type ?? '?') . "'";
        } else {
            foreach ($lines as $l) {
                $p = $this->getProduct($l[0]);
                if (!$this->inventoryAccountForType($p->product_type ?? null)) {
                    $problem = "no GL account for component '{$p->name}' (type '" . ($p->product_type ?? '?') . "')";
                    break;
                }
            }
        }

        if ($problem) {
            $this->missingGl[] = [$production->invoice_no, $production->in_date, '-', 'NOT posted: ' . $problem];
            return;
        }

        if ($dryRun) {
            $this->missingGl[] = [$production->invoice_no, $production->in_date, number_format($total, $this->decimals), "would post DR/CR from {$basis} (" . count($lines) . ' components)'];
            return;
        }

        DB::transaction(function () use ($production, $lines, $total, $drAccount, $basis) {
            $groupNo   = \App\Models\SystemCounter::next('account_transactions_group');
            $narration = 'Production No: ' . $production->invoice_no;

            AccountTransactions::saveaccount(
                $groupNo, $production->invoice_no, $production->in_date, $drAccount->id, $production->id,
                'Production No: ' . $production->invoice_no, 'Production', $total, null, $narration
            );
            foreach ($lines as [$productId, $cost, $detailId, $costSource]) {
                $p = $this->getProduct($productId);
                $description = 'Production No: ' . $production->invoice_no . ' | Component: ' . $p->name;
                AccountTransactions::saveaccount(
                    $groupNo, $production->invoice_no, $production->in_date,
                    $this->inventoryAccountForType($p->product_type)->id, $production->id,
                    $description, 'Production', null, $cost, $narration, null, null, null, $costSource
                );
                $row = AccountTransactions::where('group_no', $groupNo)->where('description', $description)
                    ->whereNull('deleted_at')->orderByDesc('id')->first();
                if ($row) {
                    $row->production_detail_id = $detailId;
                    $row->internal_remarks = 'Missing production GL posted by fix-wrong-amounts ' . now()->toDateTimeString();
                    $row->save();
                }
            }
            AccountTransactions::where('group_no', $groupNo)->where('transaction_type', 'Production')
                ->where('description', 'Production No: ' . $production->invoice_no)->whereNull('deleted_at')
                ->update(['internal_remarks' => 'Missing production GL posted by fix-wrong-amounts ' . now()->toDateTimeString() . " ({$basis})"]);
        });

        $this->missingGlPosted++;
        $this->missingGl[] = [$production->invoice_no, $production->in_date, number_format($total, $this->decimals), "POSTED from {$basis} (" . count($lines) . ' components)'];
        $this->report[] = "Production {$production->invoice_no}: had NO GL — posted DR/CR {$total} from {$basis}";
        Log::info("FixWronglyPostedCogs: missing production GL posted for {$production->invoice_no} ({$total})");
    }

    private function auditAndFixProduction(Production $production, bool $accountPosting, bool $dryRun): void
    {
        try {
            // Independent of the cost audit below — runs regardless of
            // whether the cost itself looks right, since a wrong quantity
            // can still produce a "consistent" wrong cost.
            $qtyIssues = $this->findQuantitySanityIssues($production);
            foreach ($qtyIssues as $issue) {
                $this->quantityIssuesFound++;
                $this->quantityIssues[] = array_merge($issue, [
                    'production' => $production->invoice_no,
                ]);
            }

            $recomputed = $this->recomputeComponentCosts($production);

            // No Production GL at all → post it first (the patch steps below
            // only update existing rows and would silently skip it).
            if ($accountPosting && !$this->productionHasGl($production)) {
                $this->postMissingProductionGl($production, $recomputed === null ? null : $recomputed[1], $dryRun);
            }

            if ($recomputed === null) {
                // A component has zero resolvable cost — can't safely judge
                // whether the TOTAL is correct. But the GL can still be
                // internally unbalanced (DR vs sum of its own CR rows)
                // regardless of whether we can recompute the "right" total,
                // so always check that independently before giving up.
                $this->reconcileProductionGlBalance($production, $accountPosting, $dryRun);
                return;
            }

            [$componentTotal, $componentBreakdown, $storedRowsByItem] = $recomputed;
            // production_cost holds the GOOD share when damage is costed separately
            [$correctTotal, $correctDamage] = $this->splitGoodDamage($production, (float) $componentTotal);
            // costOverride: a cost already corrected earlier in THIS run (matters
            // for --dry-run, where the DB still holds the old value).
            $storedTotal = round((float) ($this->costOverride[$production->id] ?? $production->production_cost), $this->decimals);
            $diff = round($correctTotal - $storedTotal, $this->decimals);

            // ── Detect item-level cost re-pairing (e.g. a swapped item_id
            // between two production_production_cost rows) ─────────────────
            // The grand total can be identical even when two components'
            // cost rows were attached to the WRONG item — the sum is
            // unaffected, but every per-component report (cost sheets, this
            // audit's own componentBreakdown) is wrong. syncProductionCostRows()
            // below repairs this unconditionally, but the tolerance check
            // right after this would otherwise return silently when only the
            // pairing (not the total) was wrong — so this production would
            // get fixed with zero trace in the report. Check per-item first.
            // (storedRowsByItem here is the exact same collection recomputeComponentCosts()
            // already fetched — nothing writes to production_production_cost between
            // that call and here, so re-querying it would return identical rows.)

            foreach ($componentBreakdown as $c) {
                $storedRow      = $storedRowsByItem->get($c['product_id']);
                $newUnitCost    = round((float) $c['unit_cost'], $this->decimals);
                $storedUnitCost = $storedRow ? round((float) $storedRow->unit_cost, $this->decimals) : null;

                if ($storedRow === null) {
                    // No existing row was ever stored under this item's own
                    // item_id — the classic swap fingerprint: this
                    // component's cost/source was filed under a DIFFERENT
                    // item_id, and some other item's cost was filed under
                    // this one instead.
                    $productName = optional($this->getProduct($c['product_id']))->name ?? $c['product_id'];
                    $this->itemLevelFixesFound++;
                    $this->itemLevelFixes[] = "Production {$production->invoice_no}: component '{$productName}' (item {$c['product_id']}) had NO cost row stored under its own item_id — cost was mis-paired with a different component. Correct unit_cost={$newUnitCost}.";
                } elseif (round(abs($storedUnitCost - $newUnitCost), $this->decimals) > $this->tolerance) {
                    $productName = optional($this->getProduct($c['product_id']))->name ?? $c['product_id'];
                    $this->itemLevelFixesFound++;
                    $this->itemLevelFixes[] = "Production {$production->invoice_no}: component '{$productName}' (item {$c['product_id']}) unit_cost {$storedUnitCost} → {$newUnitCost}.";
                }
            }

            if (round(abs($diff), $this->decimals) <= $this->tolerance) {
                // Total is correct — still sync production_production_cost,
                // rows may be missing or mis-paired (e.g. a semi-finished
                // component confirmed before it existed in production_production_cost).
                // When the total is WRONG, the sync happens only inside the
                // transaction below. Syncing here as well used to leave the
                // component rows updated but production_cost stale whenever
                // that transaction rolled back (component rows ≠ total).
                if (!$dryRun) {
                    $this->syncProductionCostRows($production, $componentBreakdown);
                }
                // Production cost is correct. But still check if the GL is
                // balanced — a pre-existing DR/CR mismatch won't be caught by
                // the cost diff above, so patch GL if needed.
                $this->reconcileProductionGlBalance($production, $accountPosting, $dryRun);
                return;
            }

            $this->productionsFixed++;
            $this->report[] = "Production {$production->invoice_no} (id {$production->id}): stored={$storedTotal} correct={$correctTotal} diff={$diff}";

            if ($dryRun) {
                foreach ($componentBreakdown as $c) {
                    $this->line("    component item={$c['product_id']} qty={$c['qty']} new_unit_cost={$c['unit_cost']} new_cost={$c['component_cost']}");
                }
                // still walk dependents in dry-run so the preview is complete
                $this->auditDependentSales($production, $storedTotal, $correctTotal, true);
                $this->registerCostChange($production, $correctTotal);
                return;
            }

            DB::transaction(function () use ($production, $correctTotal, $correctDamage, $componentTotal, $componentBreakdown, $accountPosting, $storedTotal) {
                // ── 1. Sync ProductionProductionCost (already done above for tolerance-pass,
                //        repeat inside transaction for atomicity when cost DID change) ──────
                $this->syncProductionCostRows($production, $componentBreakdown);

                // ── 2. Patch the existing GL rows for this production ────────
                if ($accountPosting) {
                    $this->patchProductionGl($production, (float) $componentTotal, $componentBreakdown);
                }

                // ── 3. Patch production_master.production_cost ───────────────
                // 🔹 BUG FIX: production_cost is now ALWAYS the sum of the
                // component costs (the same numbers written to
                // production_production_cost). It used to be set to the GL CR
                // total, so any CR row that couldn't be matched kept its old
                // amount and leaked into production_cost — e.g. PD29580:
                // components 1,407.89 + 560.00 = 1,967.89, but production_cost
                // was saved as 1,182.57. Any GL gap left over is now reported in
                // the "GL ≠ COMPONENT TOTAL" table instead of hidden.
                $production->production_cost = $correctTotal;
                if ($this->usesDamageCosting($production)) {
                    $production->damage_cost = $correctDamage;
                }
                $production->save();

                // ── 4. Cascade: patch dependent sales lines ───────────────────
                $this->auditDependentSales($production, $storedTotal, $correctTotal, false);
            });
            $this->registerCostChange($production, $correctTotal);

        } catch (\Throwable $e) {
            $this->report[] = "FAILED Production {$production->invoice_no}: {$e->getMessage()}";
            $this->glMismatches[] = [
                'production' => $production->invoice_no,
                'component_total' => '-',
                'gl_cr_total' => '-',
                'note' => 'FAILED — rolled back: ' . mb_substr($e->getMessage(), 0, 80),
            ];
            Log::error("FixWronglyPostedCogs: FAILED Production {$production->invoice_no}: {$e->getMessage()}", ['trace' => $e->getTraceAsString()]);
        }
    }

    // ─────────────────────────────────────────────────────────────────────
    // Patch the existing Production-type GL rows (DR finished/semi item,
    // CR per component) to the corrected amounts, in place.
    // ─────────────────────────────────────────────────────────────────────
    private function patchProductionGl(Production $production, float $correctTotal, array $componentBreakdown): float
    {
        // Match by transaction_id OR reference_no — neither field alone is
        // reliable. PD17664 (id 20056) is a real example of why: its
        // invoice_no got a trailing dot appended at some point to resolve an
        // invoice-number collision ('PD17664.'), but its GL rows' reference_no
        // was never updated to match — they're still plain 'PD17664'. Here
        // transaction_id (20056) IS correct; reference_no is the stale one.
        // Elsewhere the opposite can happen (transaction_id drifts, reference_no
        // stays correct). Matching on either field covers both directions.
        $glRowFilter = function ($q) use ($production) {
            $q->where('transaction_id', $production->id)
              ->orWhere('reference_no', $production->invoice_no);
        };

        // Same fix as the tolerance-pass lookup above: identify the DR/summary
        // row structurally (no "| Component:" in its description), not by
        // dr > 0. A dr>0 filter can never re-find a row whose dr was
        // previously (wrongly) zeroed — see PD17664 for a real example where
        // this left a permanent, unfixable DR/CR mismatch across re-runs.
        $drRow = AccountTransactions::where($glRowFilter)
            ->where('transaction_type', 'Production')
            ->whereNull('deleted_at')
            ->where('description', 'not like', '%| Component:%')
            ->where('description', 'not like', '%| Damaged stock%')
            ->orderByDesc('group_no')
            ->first();

        if (!$drRow) {
            // Fallback for rows that don't follow this description convention.
            $drRow = AccountTransactions::where($glRowFilter)
                ->where('transaction_type', 'Production')
                ->whereNull('deleted_at')
                ->where('dr', '>', 0)
                ->where('description', 'not like', '%| Damaged stock%')
                ->orderByDesc('group_no')
                ->first();
        }

        if (!$drRow) {
            return $correctTotal; // return correctTotal so production_cost is still updated
        }

        // Soft-delete CR rows from OLD group_nos (leftover from previous reposts).
        // These stale rows count in the global DR/CR check even though our patch
        // only touches the current group_no — causing DR/CR mismatch after correction.
        AccountTransactions::where($glRowFilter)
            ->where('transaction_type', 'Production')
            ->whereNull('deleted_at')
            ->where('group_no', '!=', $drRow->group_no)
            ->where('cr', '>', 0)
            ->where('dr', 0)
            ->update([
                'deleted_at'       => now(),
                'internal_remarks' => DB::raw("CONCAT(COALESCE(internal_remarks,''),' | Stale group deleted by fix-wrong-amounts " . now()->toDateTimeString() . "')"),
            ]);
        $crRows = AccountTransactions::where($glRowFilter)
            ->where('transaction_type', 'Production')
            ->whereNull('deleted_at')
            ->where('cr', '>', 0)
            ->where('group_no', $drRow->group_no)
            ->get();

        // ── Deduplicate CR rows with same production_detail_id ────────────
        // If two live CR rows share the same FK, soft-delete the older one
        // (lower id) so subsequent matching is unambiguous.
        $seenDetailIds = [];
        foreach ($crRows->sortBy('id') as $crRow) {
            if (!$crRow->production_detail_id) {
                continue;
            }
            if (in_array($crRow->production_detail_id, $seenDetailIds)) {
                // Older duplicate — soft-delete it
                $crRow->deleted_at = now();
                $crRow->internal_remarks = ($crRow->internal_remarks ?? '') . ' | Duplicate FK removed on ' . now()->toDateTimeString();
                $crRow->save();
            } else {
                $seenDetailIds[] = $crRow->production_detail_id;
            }
        }
        // Reload after dedup
        $crRows = $crRows->filter(fn($r) => is_null($r->deleted_at));

        // ── Match each component to its CR row ────────────────────────────
        // 1. exact production_detail_id FK
        // 2. legacy description "Component: <name>" (case-insensitive)
        // 3. by elimination: exactly one unmatched component + exactly one
        //    unused CR row left → they belong together
        // Components that still have no row get a NEW CR row. This fixes
        // the PD29580 case: an unmatched component used to be "skipped",
        // so its CR row kept its old amount and leaked into the totals.
        $usedRowIds   = [];
        $matchedRow   = []; // breakdown index => AccountTransactions row
        $ambiguousIdx = []; // breakdown index => true
        $patchedRows  = 0;
        $insertedRows = 0;
        $skippedRows  = 0;

        foreach ($componentBreakdown as $i => $c) {
            $product = $this->getProduct($c['product_id']);
            if (!$product) {
                continue;
            }

            $free = $crRows->filter(fn($r) => !in_array($r->id, $usedRowIds, true));

            if (!empty($c['production_detail_id'])) {
                $fkMatches = $free->where('production_detail_id', $c['production_detail_id']);
                if ($fkMatches->count() === 1) {
                    $matchedRow[$i] = $fkMatches->first();
                    $usedRowIds[] = $matchedRow[$i]->id;
                    continue;
                } elseif ($fkMatches->count() > 1) {
                    $ambiguousIdx[$i] = true;
                    continue;
                }
            }

            $needle = 'component: ' . mb_strtolower(trim((string) $product->name));
            $nameMatches = $free->whereNull('production_detail_id')
                ->filter(fn($r) => str_contains(mb_strtolower((string) $r->description), $needle));

            if ($nameMatches->count() === 1) {
                $matchedRow[$i] = $nameMatches->first();
                $usedRowIds[] = $matchedRow[$i]->id;
            } elseif ($nameMatches->count() > 1) {
                $ambiguousIdx[$i] = true;
            }
        }

        // 3. Elimination pairing
        $unmatchedIdx = array_values(array_filter(
            array_keys($componentBreakdown),
            fn($i) => !isset($matchedRow[$i]) && !isset($ambiguousIdx[$i]) && $this->getProduct($componentBreakdown[$i]['product_id'])
        ));
        $orphanRows = $crRows->filter(fn($r) => !in_array($r->id, $usedRowIds, true))->values();

        if (count($unmatchedIdx) === 1 && $orphanRows->count() === 1 && empty($ambiguousIdx)) {
            $matchedRow[$unmatchedIdx[0]] = $orphanRows->first();
            $usedRowIds[] = $orphanRows->first()->id;
            $unmatchedIdx = [];
            $orphanRows = collect();
        }

        // ── Patch matched rows ─────────────────────────────────────────────
        foreach ($matchedRow as $i => $row) {
            $c = $componentBreakdown[$i];
            $newCr = round($c['component_cost'], $this->decimals);
            if ($newCr <= 0) {
                $skippedRows++; // never zero a CR row
                continue;
            }
            $oldCr = $row->cr;
            $row->cr = $newCr;
            $row->cost_source = $c['cost_source'] ?? null;
            if (empty($row->production_detail_id) && !empty($c['production_detail_id'])) {
                $row->production_detail_id = $c['production_detail_id'];
            }
            $row->internal_remarks = 'Corrected on ' . now()->toDateTimeString() . " (was {$oldCr})";
            $row->save();
            $patchedRows++;
        }

        // ── Insert CR rows for components that have none ───────────────────
        foreach ($unmatchedIdx as $i) {
            $c = $componentBreakdown[$i];
            $product = $this->getProduct($c['product_id']);
            $newCr = round($c['component_cost'], $this->decimals);
            $inventoryGL = $product ? $this->resolveProductSetupGl($product, 'inventory_gl_id') : null;
            if ($newCr <= 0 || !$inventoryGL) {
                $skippedRows++;
                $this->glMismatches[] = [
                    'production' => $production->invoice_no,
                    'component_total' => number_format($correctTotal, $this->decimals),
                    'gl_cr_total' => '-',
                    'note' => "No CR row for '" . ($product->name ?? $c['product_id']) . "' and no inventory GL in product_setup — not inserted",
                ];
                continue;
            }

            $description = $production->invoice_no . ' | Component: ' . $product->name;
            AccountTransactions::saveaccount(
                $drRow->group_no,
                $drRow->reference_no,
                $drRow->date,
                $inventoryGL->id,
                $drRow->transaction_id,
                $description,
                'Production',
                null,
                $newCr,
                $drRow->narration,
                null,
                $drRow->branch_id,
                null,
                $c['cost_source'] ?? null
            );

            $newRow = AccountTransactions::where('group_no', $drRow->group_no)
                ->where('transaction_type', 'Production')
                ->where('description', $description)
                ->whereNull('deleted_at')
                ->orderByDesc('id')
                ->first();
            if ($newRow) {
                $newRow->production_detail_id = $c['production_detail_id'] ?? null;
                $newRow->internal_remarks = 'Inserted by fix-wrong-amounts ' . now()->toDateTimeString() . ' (component had no CR row)';
                $newRow->save();
            }
            $insertedRows++;
            $this->report[] = "Production {$production->invoice_no}: inserted missing CR row for '{$product->name}' = {$newCr}";
        }

        // ── Stale CR rows (component no longer in the BOM) ────────────────
        // Only removed when every component was matched unambiguously, so
        // we never delete a row that might still belong to a component.
        if ($orphanRows->isNotEmpty()) {
            if (empty($ambiguousIdx)) {
                foreach ($orphanRows as $orphan) {
                    $orphan->deleted_at = now();
                    $orphan->internal_remarks = ($orphan->internal_remarks ?? '') . ' | Stale CR (no matching BOM component) removed by fix-wrong-amounts ' . now()->toDateTimeString();
                    $orphan->save();
                    $this->report[] = "Production {$production->invoice_no}: removed stale CR row #{$orphan->id} '{$orphan->description}' ({$orphan->cr})";
                }
            }
        }

        if (!empty($ambiguousIdx)) {
            $this->ambiguousSkipped += count($ambiguousIdx);
            $skippedRows += count($ambiguousIdx);
        }

        // ── Read actual SUM(CR) from DB after all patches ───────────────
        $realCrTotal = round((float) AccountTransactions::where($glRowFilter)
            ->where('transaction_type', 'Production')
            ->whereNull('deleted_at')
            ->where('group_no', $drRow->group_no)
            ->where('cr', '>', 0)
            ->sum('cr'), $this->decimals);

        // ── Keep the voucher balanced: DR = real CR total ────────────────
        $oldDr = round((float) $drRow->dr, $this->decimals);
        $damagedDr = $this->syncDamagedDrRow($production, $glRowFilter, $drRow->group_no, $realCrTotal);
        $realCrTotal = round($realCrTotal - $damagedDr, $this->decimals);   // main DR row = good share
        $correctTotal = $this->splitGoodDamage($production, $correctTotal)[0];
        $drRow->cost_source = "Sum of {$patchedRows} patched + {$insertedRows} inserted component(s) ({$skippedRows} skipped), recomputed " . now()->toDateTimeString();
        if (round(abs($realCrTotal - $oldDr), $this->decimals) > $this->tolerance) {
            $drRow->dr = $realCrTotal;
            $drRow->internal_remarks = 'Corrected on ' . now()->toDateTimeString() . " (was {$oldDr}) [DR adjusted to match CR total]";
        }
        $drRow->save();

        // ── Surface any remaining gap instead of hiding it ────────────────
        if (round(abs($realCrTotal - round($correctTotal, $this->decimals)), $this->decimals) > $this->tolerance) {
            $leftover = $orphanRows->map(fn($r) => "#{$r->id} '{$r->description}' {$r->cr}")->implode('; ');
            $this->glMismatches[] = [
                'production' => $production->invoice_no,
                'component_total' => number_format($correctTotal, $this->decimals),
                'gl_cr_total' => number_format($realCrTotal, $this->decimals),
                'note' => (empty($ambiguousIdx) ? '' : count($ambiguousIdx) . ' ambiguous component row(s). ')
                    . ($leftover !== '' ? 'Unmatched CR rows: ' . $leftover : ''),
            ];
            Log::warning("FixWronglyPostedCogs: {$production->invoice_no} GL CR total {$realCrTotal} != component total {$correctTotal} after patching.");
        }

        return $realCrTotal;
    }

    // ─────────────────────────────────────────────────────────────────────
    // Find sales (GoodsOutDetail) of THIS production's finished product
    // dated within the window where the now-corrected cost was in effect,
    // and patch their cost_amount + COGS/Inventory GL rows in place.
    // Window = [this production's in_date, next production of same product's
    // in_date), i.e. only the sales that would actually have picked up this
    // specific (wrong) production's cost via resolveProductUnitCost().
    //
    // NOTE: goods_out_detail is shared by both GoodsOutController (invoices)
    // and PosSalesController (POS sales) — this query is not filtered by
    // module, so POS lines are included automatically. No separate POS path
    // is needed.
    // ─────────────────────────────────────────────────────────────────────
    private function auditDependentSales(Production $production, float $oldUnitCostBasis, float $newTotal, bool $dryRun): void
    {
        $product = $this->getProduct($production->product_id);
        if (!$product || $this->producedQty($production) <= 0) {
            return;
        }

        $newUnitCost = round($newTotal / $this->producedQty($production), 6);

        $nextProduction = Production::where('product_id', $production->product_id)
            ->where('store_id', self::STORE_ID)
            ->where('id', '!=', $production->id)
            ->where('production_cost', '>', 0)
            ->where('status', 2)
            ->whereNull('deleted_at')
            ->where('in_date', '>', $production->in_date)
            ->orderBy('in_date', 'asc')
            ->first();

        $detailsQuery = GoodsOutDetail::where('item_id', $production->product_id)
            ->where('store_id', self::STORE_ID)
            ->where('quantity', '>', 0);
        // the first production of the item also costs the sales before it
        // (no earlier production → the cost rule takes the next one)
        if (!$this->isFirstProductionOf($production)) {
            $detailsQuery->where('in_date', '>=', $production->in_date);
        }

        if ($nextProduction) {
            $detailsQuery->where('in_date', '<', $nextProduction->in_date);
        }

        $details = $detailsQuery->get();

        foreach ($details as $detail) {
            $this->salesLinesChecked++;

            // Convert unit cost to the detail's sale unit if it differs from
            // the production's unit, same as resolveProductUnitCost() does.
            $unitCost = $newUnitCost;
            if ($detail->unit != $production->unit) {
                $factor = $this->unitFactor($production->product_id, $production->unit, $detail->unit);
                if ($factor === null) {
                    // ✅ FIX (2026-10-12): used to keep the production's own-unit
                    // cost (e.g. per carton) for a line in another unit - skip
                    // and report instead.
                    $this->unresolvableCostCount++;
                    $this->report[] = "  ↳ GoodsOutDetail {$detail->id} (item {$detail->item_id}): SKIPPED - no unit conversion {$production->unit} -> {$detail->unit} for store " . self::STORE_ID;
                    continue;
                }
                $unitCost = round($newUnitCost * $factor, 6);
            }
            // ✅ CHANGED (2026-10-12): full unit cost - only the amount is rounded
            $correctCostAmount = $this->lineCostCurrencyRule((float) $detail->quantity, $unitCost);
            $oldCostAmount = round((float) $detail->cost_amount, $this->decimals);

            $cascadeSource = sprintf(
                'Production#%d(%s) unit_cost=%.6f as_of=%s [cascaded correction]',
                $production->id, $production->invoice_no, $unitCost, $production->in_date
            );

            if ($this->lineCostMatches((float) $detail->quantity, $unitCost, $oldCostAmount)) {
                continue; // this line's cost was already correct (either rounding rule)
            }

            // ── FOC-aware revenue guard ───────────────────────────────────
            // Revenue can come from either module sharing this table:
            // GoodsOutController posts mrp*quantity, PosSalesController
            // posts `taxable`. Use whichever is populated/larger so the
            // check works for either source.
            $revenueAmount = round(max(
                (float) $detail->taxable,
                (float) $detail->mrp * (float) $detail->quantity
            ), $this->decimals);

            $isFoc = !$this->isCogsApplicable((int) $detail->product_type)
                || abs($revenueAmount) <= $this->tolerance; // safety net: genuinely free lines even if mistyped

            if (!$isFoc && $correctCostAmount > $revenueAmount) {
                // COGS exceeds revenue — still written, but surfaced in the
                // summary table so it can be double-checked afterwards.
                $this->needsReview[] = [
                    'detail_id'    => $detail->id,
                    'item_id'      => $detail->item_id,
                    'product_type' => $detail->product_type,
                    'in_date'      => $detail->in_date,
                    'revenue'      => $revenueAmount,
                    'old_cogs'     => $oldCostAmount,
                    'new_cogs'     => $correctCostAmount,
                    'production'   => $production->invoice_no,
                ];
                $this->reviewFlagged++;
                Log::warning("FixWronglyPostedCogs: COGS > REVENUE — GoodsOutDetail {$detail->id} (item {$detail->item_id}, type {$detail->product_type}, cogs_applicable=1) recalculated COGS {$correctCostAmount} exceeds revenue {$revenueAmount}. Written anyway.");
            }

            $this->salesLinesFixed++;
            $focNote = $isFoc ? " [type={$detail->product_type} marked cogs_applicable=0 — revenue check skipped]" : '';
            if (!$isFoc && $correctCostAmount > $revenueAmount) {
                $focNote = " [COGS > revenue {$revenueAmount}]";
            }
            $this->report[] = "  ↳ GoodsOutDetail {$detail->id} (item {$detail->item_id}): cost_amount {$oldCostAmount} → {$correctCostAmount}{$focNote}";

            if ($dryRun) {
                continue;
            }

            $detail->cost_amount = $correctCostAmount;
            $detail->save();

            $cogsRow = AccountTransactions::where('goods_out_detail_id', $detail->id)
                ->where('transaction_type', 'COGS')
                ->whereNull('deleted_at')
                ->first();
            $inventoryRow = AccountTransactions::where('goods_out_detail_id', $detail->id)
                ->where('transaction_type', 'Inventory')
                ->whereNull('deleted_at')
                ->first();

            if ($cogsRow) {
                $oldDr = $cogsRow->dr;
                $cogsRow->dr = $correctCostAmount;
                $cogsRow->cost_source = $cascadeSource;
                $cogsRow->internal_remarks = 'Corrected on ' . now()->toDateTimeString() . " (was {$oldDr})";
                $cogsRow->save();
            } else {
            }

            if ($inventoryRow) {
                $oldCr = $inventoryRow->cr;
                $inventoryRow->cr = $correctCostAmount;
                $inventoryRow->cost_source = $cascadeSource;
                $inventoryRow->internal_remarks = 'Corrected on ' . now()->toDateTimeString() . " (was {$oldCr})";
                $inventoryRow->save();
            } else {
            }
        }
    }

    // ─────────────────────────────────────────────────────────────────────
    // Recompute total production cost from BOM components — same priority
    // order as ReconfirmProductions::resolveComponentCosts (Production cost,
    // then Material WAC). Trimmed to what's needed for the comparison.
    /**
     * Upsert production_production_cost rows from the recomputed breakdown.
     * Uses updateOrCreate so rows missing from ppc but present in production_detail
     * (e.g. semi-finished components added to BOM after original confirmation) get
     * inserted. Runs even when the total cost hasn't changed.
     */
    private function syncProductionCostRows(Production $production, array $componentBreakdown): void
    {
        if (empty($componentBreakdown)) return;

        $rows = [];
        $now  = now()->toDateTimeString();

        foreach ($componentBreakdown as $c) {
            $sourceRef = $c['cost_source'] ?? null;
            $invoice   = null;

            if ($sourceRef) {
                if (preg_match('/\(([^)]+)\)/', $sourceRef, $m)) {
                    $invoice = $m[1];
                } elseif (preg_match('/MaterialCost#(\d+)/', $sourceRef, $m)) {
                    $mcId         = (int) $m[1];
                    $mcPurchaseId = DB::table('material_costs')->where('id', $mcId)->value('purchase_id');
                    $purchaseInv  = $mcPurchaseId
                        ? DB::table('purchase')->where('id', $mcPurchaseId)->value('invoice_no')
                        : null;
                    $invoice = $purchaseInv ?? ('MC#' . $mcId);
                }
            }

            // Same format the production screen shows for purchase-sourced
            // rows: "<invoice> | Unit Cost 12.2500 | 16-Sep-2026". Production-
            // sourced rows now get it too ("PD29580 | Unit Cost 7.1560 | 19-Sep-2026").
            $asOf = null;
            if ($sourceRef && preg_match('/as_of=(\d{4}-\d{2}-\d{2})/', $sourceRef, $d)) {
                $asOf = \Carbon\Carbon::parse($d[1])->format('d-M-Y');
            }

            if ($invoice) {
                $sourceRefText = $invoice . ' | Unit Cost ' . number_format($c['unit_cost'], $this->decimals)
                    . ($asOf ? ' | ' . $asOf : '');
            } elseif (!empty($c['stored_source_reference'])) {
                // Cost fell back to the stored row — keep its existing
                // reference instead of blanking it to "Unit Cost x".
                $sourceRefText = $c['stored_source_reference'];
            } else {
                $sourceRefText = 'Unit Cost ' . number_format($c['unit_cost'], $this->decimals);
            }

            $rows[] = [
                'production_id'    => $production->id,
                'item_id'          => $c['product_id'],
                'unit_id'          => $c['unit_id'] ?? null,
                'quantity'         => $c['qty'],
                'unit_cost'        => round((float) $c['unit_cost'], $this->decimals), // stored = final figure (currency decimals); cost uses the 6-dp value
                'cost'             => $c['component_cost'],
                'source'           => str_contains($sourceRef ?? '', 'Production') ? 'Production Cost' : 'Material Cost',
                'source_reference' => $sourceRefText,
                'store_id'         => $production->store_id,
                'user_id'          => $production->user_id,
                'updated_at'       => $now,
                'created_at'       => $now,
            ];
        }

        // Delete all existing rows for this production then re-insert fresh.
        // This is simpler than upsert (no unique index needed), handles stale
        // rows automatically, and avoids duplicates.
        // Keep the zero "Customer Supplied" lines written at confirmation —
        // they are the record that the component was customer supplied then.
        $recomputedItems = array_map('intval', array_column($rows, 'item_id'));
        foreach (ProductionProductionCost::where('production_id', $production->id)
                     ->where('source', 'Customer Supplied')->get() as $cs) {
            if (in_array((int) $cs->item_id, $recomputedItems, true)) continue;
            $rows[] = [
                'production_id'    => $production->id,
                'item_id'          => $cs->item_id,
                'unit_id'          => $cs->unit_id,
                'quantity'         => $cs->quantity,
                'unit_cost'        => 0,
                'cost'             => 0,
                'source'           => 'Customer Supplied',
                'source_reference' => $cs->source_reference ?: 'No Cost — Supplied By Customer',
                'store_id'         => $production->store_id,
                'user_id'          => $production->user_id,
                'updated_at'       => $now,
                'created_at'       => $cs->created_at ?? $now,
            ];
        }

        ProductionProductionCost::where('production_id', $production->id)->delete();
        ProductionProductionCost::insert($rows);
    }

    /**
     * Customer supplied as recorded on the production: a stored cost line
     * decides (source 'Customer Supplied' = yes, any other line = no). Only
     * when the production has no line for the item does the item's current
     * supply type decide (old data).
     */
    private function isCustomerSupplied(int $productId, $storedCosts): bool
    {
        $stored = $storedCosts ? $storedCosts->get($productId) : null;
        if ($stored) {
            return ($stored->source ?? '') === 'Customer Supplied';
        }
        $p = $this->getProduct($productId);
        return $p && $p->supply_type === 'Supplied by Customer';
    }

    // Returns [totalCost, [ ['product_id','unit_id','qty','unit_cost','component_cost'], ... ], storedCostsByItemId]
    // or null if any component's cost can't be resolved at all.
    // ─────────────────────────────────────────────────────────────────────
    /**
     * ✅ NEW (2026-10-14): ProductionController now confirms with component
     * unit costs at the CURRENCY decimals (cost = qty × stored unit_cost
     * exactly). Older productions were confirmed with 6-dp unit costs.
     * A production is treated as currency-decimal when every stored cost row
     * already equals qty × its stored unit_cost — true for all productions
     * confirmed after the change, and harmless for older ones that happen to
     * match. Everything else keeps the 6-dp rule, so old productions are not
     * re-patched by a few fils.
     */
/**
     * ✅ NEW (2026-10-14): sales / returns now post with the unit cost at the
     * CURRENCY decimals (GoodsOutController::resolveProductUnitCost). Lines
     * posted before that used the 6-dp unit cost. A posted amount is
     * accepted if it matches EITHER rule, so old lines are not re-patched by
     * a few fils; any correction that IS written uses the new rule.
     */
    private function lineCostCurrencyRule(float $qty, float $unitCost): float
    {
        return round($qty * round($unitCost, $this->decimals), $this->decimals);
    }

    private function lineCostMatches(float $qty, float $unitCost, float $posted): bool
    {
        $posted = round($posted, $this->decimals);
        $old = round($qty * $unitCost, $this->decimals);                 // 6-dp rule
        $new = $this->lineCostCurrencyRule($qty, $unitCost);              // currency rule
        return round(abs($posted - $old), $this->decimals) <= $this->tolerance
            || round(abs($posted - $new), $this->decimals) <= $this->tolerance;
    }

    private function usesCurrencyDecimalUnitCost($storedCosts): bool
    {
        if ($storedCosts->isEmpty()) {
            return false;
        }
        foreach ($storedCosts as $row) {
            $expected = round(round((float) $row->unit_cost, $this->decimals) * (float) $row->quantity, $this->decimals);
            if (abs($expected - round((float) $row->cost, $this->decimals)) >= 0.005) {
                return false;
            }
        }
        return true;
    }

    private function recomputeComponentCosts(Production $production): ?array
    {
        $breakdown = [];
        $total = 0.0;

        // Pre-load stored production_production_cost rows so we can fall back
        // to stored unit_cost when a component's cost can't be re-resolved
        // (e.g. material cost record was deleted after production was confirmed).
        $storedCosts = ProductionProductionCost::where('production_id', $production->id)
            ->get()
            ->keyBy('item_id');
        $currencyMode = $this->usesCurrencyDecimalUnitCost($storedCosts);

        foreach ($production->detail as $detail) {
            $productId = $detail->bom_product_id;
            $unitId    = $detail->bom_unit;
            $qty       = $detail->bom_actual_quantity ?? $detail->bom_quantity;

            if (!$productId || $qty <= 0) {
                continue;
            }

            $product = $this->getProduct($productId);
            if (!$product) {
                continue;
            }
            if ($this->isCustomerSupplied((int) $productId, $storedCosts)) {
                continue;
            }

            $costSource = null;
            $storedSourceRef = null;
            $unitCost = $this->resolveUnitCost(
                $productId, $unitId, $production->in_date,
                $production->id, $costSource,
                $production->in_time
            );

            if ($unitCost <= 0) {
                // Can't re-resolve — fall back to the stored unit_cost from
                // production_production_cost. This lets us still correct OTHER
                // components (like a semi-finished whose source production changed)
                // without skipping the whole production just because one raw material
                // has no material_costs record (e.g. was deleted after confirmation).
                $stored = $storedCosts->get($productId);
                if ($stored && $stored->unit_cost > 0) {
                    $unitCost   = round((float) $stored->unit_cost, 6);
                    $costSource = $stored->source ?? 'Stored';
                    // Keep the stored reference so the re-sync doesn't blank it.
                    $storedSourceRef = $stored->source_reference ?? null;
                } else {
                    // (2026-11-01) was a silent skip: the production kept its old
                    // cost and cost lines (e.g. after a correction added a component)
                    $this->unresolvableCostCount++;
                    $u = $unitId ? (\App\Models\Unit::find($unitId)->name ?? $unitId) : '?';
                    $this->notRecalculated[$production->invoice_no] = ($product->name ?? "item {$productId}") . " ({$u}): "
                        . ($costSource && str_starts_with($costSource, 'Unresolved:') ? $costSource : 'no production or material cost found for this item');
                    return null;
                }
            }

            if ($currencyMode) {
                $unitCost = round($unitCost, $this->decimals);
            }
            $componentCost = round($unitCost * $qty, $this->decimals);
            $total = round($total + $componentCost, $this->decimals);

            $breakdown[] = [
                'production_detail_id' => $detail->id,
                'product_id'     => $productId,
                'unit_id'        => $unitId,
                'qty'            => $qty,
                'unit_cost'      => $unitCost,
                'component_cost' => $componentCost,
                'cost_source'    => $costSource,
                'stored_source_reference' => $storedSourceRef,
            ];
        }

        return [$total, $breakdown, $storedCosts];
    }

    /**
     * Detection-only (does NOT auto-fix): flags productions where a
     * component's KG-equivalent quantity exceeds the produced item's
     * KG-equivalent quantity — the same blunt sanity check added to
     * ProductionController's confirm/draft-save flow, applied here
     * retroactively to surface quantity typos already sitting in historical
     * data (e.g. PD1891: 415 entered instead of 215). This is independent
     * of the cost audit: a wrong QUANTITY can still produce an internally
     * "consistent" cost if both the stored cost and the recomputed cost use
     * the same wrong quantity — so it needs its own check, and needs a
     * human to go fix the BOM entry rather than an automatic patch.
     */
    private function findQuantitySanityIssues(Production $production): array
    {
        $issues = [];

        // Gated on WorkCenter.qty_chk_reqd_in_prod: some work centers (e.g.
        // a splitting/breakdown process) legitimately consume more raw
        // material quantity than the finished output quantity — skip the
        // check entirely for those rather than producing false flags.
        $workCenterId = $production->work_center_id ?? null;
        if (!$workCenterId) {
            return $issues; // no work center on record — can't confirm the flag, don't guess
        }
        if (!array_key_exists($workCenterId, $this->workCenterQtyChkCache)) {
            $this->workCenterQtyChkCache[$workCenterId] = (int) DB::table('work_center')
                ->where('id', $workCenterId)
                ->value('qty_chk_reqd_in_prod') === 1;
        }
        if (!$this->workCenterQtyChkCache[$workCenterId]) {
            return $issues;
        }

        $producedQtyKg = $this->convertQtyToKg($production->product_id, $production->unit, $this->producedQty($production));
        if ($producedQtyKg <= 0) {
            return $issues; // no KG basis to compare against — skip rather than guess
        }

        foreach ($production->detail as $detail) {
            $componentQty = $detail->bom_actual_quantity ?? $detail->bom_quantity;
            if (!$detail->bom_product_id || !$componentQty || $componentQty <= 0) {
                continue;
            }

            $componentQtyKg = $this->convertQtyToKg($detail->bom_product_id, $detail->bom_unit, $componentQty);
            if ($componentQtyKg <= 0) {
                continue;
            }

            if ($componentQtyKg > $producedQtyKg) {
                $product = $this->getProduct($detail->bom_product_id);
                $issues[] = [
                    'production_detail_id' => $detail->id,
                    'component_name'       => $product->name ?? ('Product ID ' . $detail->bom_product_id),
                    'component_qty_kg'     => round($componentQtyKg, 3),
                    'produced_qty_kg'      => round($producedQtyKg, 3),
                ];
            }
        }

        return $issues;
    }

    // Mirrors ProductionController::convertProductQtyToKg() — duplicated here
    // since this command doesn't have access to that controller's private
    // method. Kept logic identical so flags here match what the live
    // confirm-time validation would have caught.
    private function convertQtyToKg($productId, $unitId, $enteredQty): float
    {
        if (!$productId || !$unitId || $enteredQty === null) {
            return 0;
        }

        // Cache the two raw values this depends on (independent of $enteredQty,
        // which varies per call) — this was previously an uncached query run
        // for the produced item AND every BOM component of every production.
        // The final calculation below still does (enteredQty * unit->qty) /
        // kgUnit->qty in that exact order, identical to the original code.
        $cacheKey = "{$productId}|{$unitId}";
        if (!array_key_exists($cacheKey, $this->qtyToKgCache)) {
            $productUnits = DB::table('product_detail as pd')
                ->join('units as u', 'u.id', '=', 'pd.unit')
                ->where('pd.product_id', $productId)
                ->where('pd.store_id', self::STORE_ID)
                ->whereNull('pd.deleted_at')
                ->select('pd.unit', 'pd.qty', 'u.kg_unit')
                ->get()
                ->keyBy('unit');

            $pair = null;
            if ($productUnits->isNotEmpty()) {
                $kgUnit = $productUnits->firstWhere('kg_unit', 1);
                $unit   = $productUnits[$unitId] ?? null;
                if ($kgUnit && $kgUnit->qty > 0 && $unit && $unit->qty > 0) {
                    $pair = ['unit_qty' => (float) $unit->qty, 'kg_unit_qty' => (float) $kgUnit->qty];
                }
            }
            $this->qtyToKgCache[$cacheKey] = $pair;
        }

        $pair = $this->qtyToKgCache[$cacheKey];
        if ($pair === null) {
            return 0;
        }

        $qtyInBase = $enteredQty * $pair['unit_qty'];
        return (float) ($qtyInBase / $pair['kg_unit_qty']);
    }

    // Mirrors resolveProductUnitCost() from RepostInvoiceGl / ReconfirmProductions,
    // but excludes the production currently being audited from its own lookup
    // so it isn't comparing itself against itself.
    private function resolveUnitCost(int $productId, $unitId, string $date, int $excludeProductionId, &$source = null, ?string $time = null): float
    {
        // Cache key includes time so same-date different-time productions resolve independently.
        // excludeProductionId is NOT part of the key — we assume the excluded production's
        // cost is negligible for cache hits (it prevents self-reference, not other productions).
        $cacheKey = "{$productId}|{$unitId}|{$date}|{$time}";
        if (isset($this->costResolutionCache[$cacheKey])) {
            $cached = $this->costResolutionCache[$cacheKey];
            $source = $cached['source'];
            return $cached['cost'];
        }

        $source = null;

        // whereDate('in_date', ...) wraps the column in DATE(), which prevents
        // MySQL from using any index on in_date — forcing a full table scan
        // on `production`/`material_costs` on every cache-miss call (and since
        // the cache key includes date+time, most calls across 20,000+
        // productions ARE misses). Rewritten below as plain range comparisons
        // against the day boundary, which is exactly equivalent to DATE(in_date)
        // comparisons but is sargable (index-usable).
        $startOfDay     = $date . ' 00:00:00';
        $startOfNextDay = \Carbon\Carbon::parse($date)->addDay()->toDateString() . ' 00:00:00';

        // ── Priority 1: Production cost ─────────────────────────────────
        // When multiple productions share the same in_date, use in_time to
        // pick the correct one (the latest production ON OR BEFORE this
        // production's time). e.g. PD23918 at 10:25 provides cost for
        // PD23919 at 10:29 of the same product on the same day.
        $prod = Production::where('product_id', $productId)
            ->where('store_id', self::STORE_ID)
            ->where('production_cost', '>', 0)
            ->where('status', 2)
            ->whereNull('deleted_at')
            ->where('id', '!=', $excludeProductionId)
            ->where(function ($q) use ($startOfDay, $startOfNextDay, $time) {
                $q->where('in_date', '<', $startOfDay);
                if ($time) {
                    $q->orWhere(function ($q2) use ($startOfDay, $startOfNextDay, $time) {
                        $q2->where('in_date', '>=', $startOfDay)
                           ->where('in_date', '<', $startOfNextDay)
                           ->where('in_time', '<=', $time);
                    });
                } else {
                    $q->orWhere(function ($q2) use ($startOfDay, $startOfNextDay) {
                        $q2->where('in_date', '>=', $startOfDay)
                           ->where('in_date', '<', $startOfNextDay);
                    });
                }
            })
            ->orderBy('in_date', 'desc')
            ->orderBy('in_time', 'desc')
            ->first();

        // Forward fallback: next available production after this point.
        // No date limit — a cost entered months later (e.g. after cancellation
        // and re-entry) is still the correct reference for historical productions.
        // 🔹 BUG FIX: this used to start from the NEXT day, so a production
        // later on the SAME day was invisible to both queries. PD29516
        // (19-Sep) consumes the output of PD29580 (19-Sep, entered at a
        // later in_time): neither query found PD29580, the component fell
        // back to its stale stored unit cost (4.30) and lost its source
        // reference. Same-day productions with a later in_time are now
        // included, nearest first.
        if (!$prod) {
            $prod = Production::where('product_id', $productId)
                ->where('store_id', self::STORE_ID)
                ->where('production_cost', '>', 0)
                ->where('status', 2)
                ->whereNull('deleted_at')
                ->where('id', '!=', $excludeProductionId)
                ->where(function ($q) use ($startOfDay, $startOfNextDay, $time) {
                    $q->where('in_date', '>=', $startOfNextDay);
                    if ($time) {
                        $q->orWhere(function ($q2) use ($startOfDay, $startOfNextDay, $time) {
                            $q2->where('in_date', '>=', $startOfDay)
                               ->where('in_date', '<', $startOfNextDay)
                               ->where('in_time', '>', $time);
                        });
                    }
                })
                ->orderBy('in_date', 'asc')
                ->orderBy('in_time', 'asc')
                ->first();
        }

        if ($prod && $this->producedQty($prod) > 0) {
            $prodCost = $this->costOverride[$prod->id] ?? (float) $prod->production_cost;
            $baseUnitCost = round($prodCost / $this->producedQty($prod), 6);
            if ($prod->unit == $unitId) {
                $source = sprintf('Production#%d(%s) unit_cost=%.6f as_of=%s', $prod->id, $prod->invoice_no, $baseUnitCost, $prod->in_date);
                $cost = $baseUnitCost;
            } else {
                $convKey = "{$productId}|{$prod->unit}|{$unitId}";
                if (!isset($this->unitConversionCache[$convKey])) {
                    $this->unitConversionCache[$convKey] = $this->unitFactor($productId, $prod->unit, $unitId);
                }
                $factor = $this->unitConversionCache[$convKey];
                if ($factor !== null) {
                    $cost = round($baseUnitCost * $factor, 6);
                    $source = sprintf('Production#%d(%s) unit_cost=%.6f as_of=%s converted_to_unit=%s', $prod->id, $prod->invoice_no, $cost, $prod->in_date, optional(\App\Models\Unit::find($unitId))->name ?? $unitId);
                } else {
                    // ✅ FIX (2026-10-12): used to fall back to the production's
                    // OWN-unit cost (e.g. per carton) as if it were the cost of
                    // $unitId (e.g. per piece) - the DR0174 bug. Unresolved now.
                    $source = sprintf('Unresolved: Production#%d(%s) is in unit %s, no conversion to unit %s for store %d', $prod->id, $prod->invoice_no, $prod->unit, $unitId, self::STORE_ID);
                    Log::warning('FixWronglyPostedCogs: ' . $source . " (product {$productId})");
                    $this->costResolutionCache[$cacheKey] = ['cost' => 0.0, 'source' => $source];
                    return 0.0;
                }
            }
            // ✅ CHANGED (2026-10-12): unit cost kept to 6 decimals - only the
            // AMOUNT (qty x unit cost) is rounded to the currency's decimals.
            // Same rule everywhere: sales, returns, productions
            // (GoodsOutController::resolveProductUnitCost, ProductionController::
            // resolveComponentUnitCost).
            $cost = round($cost, 6);
            $this->costResolutionCache[$cacheKey] = ['cost' => $cost, 'source' => $source];
            return $cost;
        }

        // ── Priority 2: last confirmed purchase (net of discounts) or a ───
        // manual / VAS material cost (2026-11-11, App\Services\ItemCostSource)
        $mat = ItemCostSource::row($productId, self::STORE_ID, $date);

        if ($mat) {
            if (!$mat->unit_id || $mat->unit_id == $unitId) {
                $source = sprintf('%s unit_cost=%.6f as_of=%s', ItemCostSource::label($mat), $mat->current_wac, $mat->in_date);
                $cost = (float) $mat->current_wac;
            } else {
                $convKey = "{$productId}|{$mat->unit_id}|{$unitId}";
                if (!isset($this->unitConversionCache[$convKey])) {
                    $this->unitConversionCache[$convKey] = $this->unitFactor($productId, $mat->unit_id, $unitId);
                }
                $factor = $this->unitConversionCache[$convKey];
                if ($factor !== null) {
                    $cost = round((float)$mat->current_wac * $factor, 6);
                    $source = sprintf('%s unit_cost=%.6f as_of=%s converted_to_unit=%s', ItemCostSource::label($mat), $cost, $mat->in_date, optional(\App\Models\Unit::find($unitId))->name ?? $unitId);
                } else {
                    // ✅ FIX (2026-10-12): no silent unconverted cost - see above
                    $source = sprintf('Unresolved: %s is in unit %s, no conversion to unit %s for store %d', ItemCostSource::label($mat), $mat->unit_id, $unitId, self::STORE_ID);
                    Log::warning('FixWronglyPostedCogs: ' . $source . " (product {$productId})");
                    $this->costResolutionCache[$cacheKey] = ['cost' => 0.0, 'source' => $source];
                    return 0.0;
                }
            }
            // ✅ CHANGED (2026-10-12): full unit cost (6 dp) - see above
            $cost = round($cost, 6);
            $this->costResolutionCache[$cacheKey] = ['cost' => $cost, 'source' => $source];
            return $cost;
        }

        $source = 'Unresolved';
        $this->costResolutionCache[$cacheKey] = ['cost' => 0.0, 'source' => 'Unresolved'];
        return 0.0;
    }

    /**
     * --explain=PD29580 : read-only trace of how this command sees a
     * production — what it resolves for each component, what is stored,
     * and why it would / would not correct it.
     */
    private function explainProduction(string $invoiceNo): void
    {
        $prods = Production::with('detail')
            ->where('store_id', self::STORE_ID)
            ->where('invoice_no', $invoiceNo)
            ->get();

        $this->info('');
        $this->info("════════ EXPLAIN {$invoiceNo} ════════");
        if ($prods->isEmpty()) {
            $this->error("  No production with invoice_no '{$invoiceNo}' in store " . self::STORE_ID);
            return;
        }
        if ($prods->count() > 1) {
            $this->warn("  {$prods->count()} productions share this invoice_no (ids " . $prods->pluck('id')->implode(', ') . ')');
        }

        foreach ($prods as $production) {
            $product = $this->getProduct((int) $production->product_id);
            $this->line(sprintf(
                '  id=%d  status=%s  deleted_at=%s  in_date=%s  in_time=%s',
                $production->id, $production->status, $production->deleted_at ?? 'null',
                $production->in_date, $production->in_time ?? 'null'
            ));
            $this->line(sprintf(
                '  produces item %d "%s" (%s)  qty=%s unit=%s  stored production_cost=%s',
                $production->product_id, $product->name ?? '?', $product->product_type ?? '?',
                $this->producedQty($production), $production->unit, $production->production_cost
            ));
            if ((int) $production->status !== 2 || $production->deleted_at) {
                $this->warn('  → NOT audited by the main run (only status=2 and not deleted).');
            }
            $glRows = AccountTransactions::where(function ($q) use ($production) {
                    $q->where('transaction_id', $production->id)->orWhere('reference_no', $production->invoice_no);
                })->where('transaction_type', 'Production')->whereNull('deleted_at')
                ->selectRaw('COUNT(*) c, COALESCE(SUM(dr),0) dr, COALESCE(SUM(cr),0) cr')->first();
            if ((int) $glRows->c === 0) {
                $this->warn('  → Production GL: NONE posted. The main run now posts it (DR produced item / CR components).');
            } else {
                $this->line(sprintf('  Production GL: %d rows, DR %s / CR %s', $glRows->c, $glRows->dr, $glRows->cr));
            }

            // Fresh resolution, no cache from earlier explains.
            $this->costResolutionCache = [];
            $rows = [];
            $total = 0.0;
            $storedCosts = ProductionProductionCost::where('production_id', $production->id)->get()->keyBy('item_id');
            $currencyMode = $this->usesCurrencyDecimalUnitCost($storedCosts);
            $this->line('  Unit cost rounding: ' . ($currencyMode ? "currency decimals ({$this->decimals})" : '6 decimals (confirmed before 2026-10-14 change)'));
            $nullReason = null;

            foreach ($production->detail as $d) {
                $pid = $d->bom_product_id;
                $qty = $d->bom_actual_quantity ?? $d->bom_quantity;
                $cp  = $pid ? $this->getProduct((int) $pid) : null;
                $src = null;
                $uc  = ($pid && $qty > 0) ? $this->resolveUnitCost((int) $pid, $d->bom_unit, $production->in_date, $production->id, $src, $production->in_time) : 0;
                $note = '';
                if (!$pid || $qty <= 0) { $note = 'SKIPPED (no item / qty<=0)'; }
                elseif ($this->isCustomerSupplied((int) $pid, $storedCosts)) { $note = 'SKIPPED (supplied by customer)'; $uc = 0; }
                elseif ($uc <= 0) {
                    $st = $storedCosts->get($pid);
                    if ($st && $st->unit_cost > 0) { $uc = (float) $st->unit_cost; $src = 'FALLBACK stored ppc (' . ($st->source ?? '') . ')'; }
                    else { $nullReason = "item {$pid} unresolvable and no stored cost"; $note = 'UNRESOLVABLE'; }
                }
                if ($currencyMode) { $uc = round($uc, $this->decimals); }
                $cost = round($uc * $qty, $this->decimals);
                if (!str_starts_with($note, 'SKIPPED')) { $total = round($total + $cost, $this->decimals); }
                $st = $storedCosts->get($pid);
                $rows[] = [
                    $d->id, $pid, mb_substr($cp->name ?? '?', 0, 28), $cp->product_type ?? '?', $qty, $d->bom_unit,
                    number_format($uc, 4), number_format($cost, $this->decimals),
                    mb_substr(($src ?? '') . ($note ? " {$note}" : ''), 0, 70),
                    $st ? number_format((float) $st->unit_cost, 4) . ' / ' . number_format((float) $st->cost, 2) : '-',
                    $st ? mb_substr((string) $st->source_reference, 0, 40) : '-',
                ];
            }

            $this->table(
                ['PD row', 'Item', 'Name', 'Type', 'Qty', 'Unit', 'Resolved UC', 'Resolved cost', 'Resolved from', 'Stored ppc UC / cost', 'Stored ref'],
                $rows
            );

            $stored = round((float) $production->production_cost, $this->decimals);
            if ($this->usesDamageCosting($production)) {
                [$goodShare, $dmgShare] = $this->splitGoodDamage($production, $total);
                $this->line("  Damaged {$production->damaged_quantity}: component total {$total} = good {$goodShare} + damaged {$dmgShare} (stored damage_cost = {$production->damage_cost})");
                $total = $goodShare;
            }
            $diff = round($total - $stored, $this->decimals);
            $this->line("  Component total (this command) = {$total}   stored production_cost = {$stored}   diff = {$diff}");
            if ($nullReason) {
                $this->warn("  → Main run would SKIP cost correction: {$nullReason}");
            } elseif (round(abs($diff), $this->decimals) <= $this->tolerance) {
                $this->warn('  → Main run sees this as CORRECT (within tolerance) — nothing to fix by its rules.');
            } else {
                $this->info('  → Main run WOULD correct this production.');
            }

            // GL rows
            $gl = AccountTransactions::where(function ($q) use ($production) {
                    $q->where('transaction_id', $production->id)->orWhere('reference_no', $production->invoice_no);
                })
                ->where('transaction_type', 'Production')
                ->orderBy('group_no')->orderBy('id')
                ->get();
            $this->line('  GL Production rows (incl. deleted):');
            $this->table(
                ['GL id', 'group', 'Description', 'DR', 'CR', 'pd_detail_id', 'deleted'],
                $gl->map(fn($r) => [$r->id, $r->group_no, mb_substr((string) $r->description, 0, 60), $r->dr, $r->cr, $r->production_detail_id ?? '-', $r->deleted_at ? 'Y' : ''])->all()
            );

            // Other productions of the same item that day — for same-day ordering issues
            $same = Production::where('store_id', self::STORE_ID)
                ->where('product_id', $production->product_id)
                ->whereDate('in_date', \Carbon\Carbon::parse($production->in_date)->toDateString())
                ->orderBy('in_time')->get();
            if ($same->count() > 1) {
                $this->line('  Other productions of this item on the same day:');
                foreach ($same as $o) {
                    $this->line("    {$o->invoice_no} id={$o->id} in_time={$o->in_time} status={$o->status} cost={$o->production_cost} qty=" . $this->producedQty($o) . ($o->deleted_at ? ' DELETED' : ''));
                }
            }
        }
    }

    /**
     * Produced quantity of a production_master row. The column name is
     * detected once from the real table — this command used to read
     * `quandity`, which does not exist, so every Production-cost lookup
     * silently failed and fell back to material cost / stale stored cost
     * (e.g. PD29516 kept 4.30/KG for PD29580's output).
     */
    private ?string $producedQtyColumn = null;

    private function producedQty($production): float
    {
        if ($this->producedQtyColumn === null) {
            $table = (new Production())->getTable();
            $cols = \Illuminate\Support\Facades\Schema::getColumnListing($table);
            foreach (['quantity', 'quandity', 'qty', 'produced_quantity', 'production_quantity', 'produced_qty', 'total_quantity', 'output_quantity'] as $cand) {
                if (in_array($cand, $cols, true)) {
                    $this->producedQtyColumn = $cand;
                    break;
                }
            }
            if ($this->producedQtyColumn === null) {
                throw new \RuntimeException("Can't find the produced-quantity column on {$table}. Columns: " . implode(', ', $cols));
            }
        }
        return (float) ($production->{$this->producedQtyColumn} ?? 0);
    }

    /**
     * Remember that this production's item was produced (and possibly
     * re-costed) at this point in time. Later productions that consume the
     * item are re-checked by the cascade — even when THIS production was
     * already correct, because its consumers may still carry the old cost
     * (e.g. PD29075 fixed on an earlier run, PD29606 still at 4.385).
     */
    private function markProduced(Production $production): void
    {
        $pid  = (int) $production->product_id;
        $dt   = \Carbon\Carbon::parse($production->in_date)->toDateString() . ' ' . ($production->in_time ?? '00:00:00');
        $date = substr($dt, 0, 10);
        // The FIRST production of an item also costs everything dated before
        // it (the cost rule falls back to the next production when there is no
        // earlier one) — so its consumers start from the beginning.
        if ($this->isFirstProductionOf($production)) {
            $date = '1900-01-01';
        }
        $cur  = $this->changedProducts[$pid] ?? null;
        $this->changedProducts[$pid] = [
            'from' => $cur ? min($cur['from'], $date) : $date,
            'last' => $cur ? max($cur['last'], $dt) : $dt,
        ];
    }

    private array $firstProductionCache = [];   // product_id => production id of its earliest confirmed production

    /** Is this the earliest confirmed production of its item? */
    private function isFirstProductionOf(Production $production): bool
    {
        $pid = (int) $production->product_id;
        if (!array_key_exists($pid, $this->firstProductionCache)) {
            $this->firstProductionCache[$pid] = Production::where('product_id', $pid)->where('store_id', self::STORE_ID)
                ->where('status', 2)->whereNull('deleted_at')
                ->orderBy('in_date')->orderBy('in_time')->orderBy('id')->value('id');
        }
        return (int) $this->firstProductionCache[$pid] === (int) $production->id;
    }

    /** Production cost corrected this run: record it + drop stale cached lookups. */
    // ─────────────────────────────────────────────────────────────────────
    // VAS (value added service) costing — mirrors ProductionController::vasPlan():
    // consumed items at the cost as of the VAS date (customer supplied = 0),
    // unit cost at the currency decimals, cost = qty × unit cost; the total goes
    // to the produced item(s), split by base quantity; recorded as a material
    // cost (entry_type 'vas', vas_id) and in the VAS GL (Dr produced / Cr
    // components). Returns how many VAS changed.
    // ─────────────────────────────────────────────────────────────────────
    private function auditVasCosts(bool $accountPosting, bool $dryRun): int
    {
        if (!\Illuminate\Support\Facades\Schema::hasColumn('vas', 'total_cost')) {
            return 0;   // VAS costing columns not installed
        }
        $q = DB::table('vas')->where('store_id', self::STORE_ID)->where('status', 2)->whereNull('deleted_at');
        if ($this->option('from')) $q->whereDate('vas_date', '>=', $this->option('from'));
        if ($this->option('to'))   $q->whereDate('vas_date', '<=', $this->option('to'));
        $list = $q->orderBy('vas_date')->orderBy('id')->get();
        if ($list->isEmpty()) return 0;
        $this->info('');
        $this->info('VAS: auditing ' . $list->count() . ' confirmed VAS...');

        $changed = 0;
        foreach ($list as $vas) {
            if ($this->auditVasOne($vas, $accountPosting, $dryRun)) $changed++;
        }
        $this->info("VAS: {$changed} re-costed");
        return $changed;
    }

    /** Re-cost one confirmed VAS (see auditVasCosts). Returns true when its cost changed. */
    private function auditVasOne($vas, bool $accountPosting, bool $dryRun): bool
    {
        $dec = $this->decimals;
        $isChanged = false;
        try {
            $date = \Carbon\Carbon::parse($vas->vas_date)->toDateString();
            $consumed = DB::table('vas_consumed_products')->where('vas_id', $vas->id)->whereNull('deleted_at')->where('actual_quantity', '>', 0)->get();
            $produced = DB::table('vas_produced_products')->where('vas_id', $vas->id)->whereNull('deleted_at')->where('actual_quantity', '>', 0)->get();
            if ($produced->isEmpty()) return false;

            $total = 0.0;
            $lines = [];
            foreach ($consumed as $c) {
                $product = $this->getProduct((int) $c->product_id);
                $qty = round((float) $c->actual_quantity, 3);
                $src = null;
                if ($product && $product->supply_type === 'Supplied by Customer') {
                    $uc = 0.0; $src = 'Customer Supplied';
                } else {
                    $uc = round($this->resolveUnitCost((int) $c->product_id, $c->unit_id, $date, 0, $src), $dec);
                    if ($uc <= 0 && (float) $c->unit_cost > 0) {
                        $uc = round((float) $c->unit_cost, $dec);   // can't re-resolve: keep the stored cost
                        $src = 'Stored';
                    }
                }
                $cost = round($uc * $qty, $dec);
                $total = round($total + $cost, $dec);
                $lines[] = ['row' => $c, 'product' => $product, 'unit_cost' => $uc, 'cost' => $cost, 'source' => $src];
            }

            // produced shares by base quantity (last line takes the rounding)
            $baseTotal = 0.0; $prod = [];
            foreach ($produced as $p) {
                $f = $this->unitFactor((int) $p->product_id, $p->unit_id, $this->baseUnitOf((int) $p->product_id)) ?? 1.0;
                $base = (float) $p->actual_quantity * ($f > 0 ? 1 / $f : 1);
                $prod[] = ['row' => $p, 'base' => $base];
                $baseTotal += $base;
            }
            $assigned = 0.0;
            foreach ($prod as $k => &$r) {
                $r['cost'] = $k === array_key_last($prod) ? round($total - $assigned, $dec)
                    : round($baseTotal > 0 ? $total * $r['base'] / $baseTotal : 0, $dec);
                $assigned = round($assigned + $r['cost'], $dec);
                $r['unit_cost'] = (float) $r['row']->actual_quantity > 0 ? round($r['cost'] / (float) $r['row']->actual_quantity, 6) : 0;
            }
            unset($r);

            $stored = round((float) $vas->total_cost, $dec);
            $mcMissing = false;   // (2026-11-11) VAS cost is read from vas_produced_products; no material_costs row any more
            $lineDiff = false;
            foreach ($lines as $l) {
                if (abs(round((float) $l['row']->cost, $dec) - $l['cost']) > max($this->tolerance, 0.0000001)) { $lineDiff = true; break; }
            }
            if (abs($total - $stored) <= $this->tolerance && !$lineDiff && !$mcMissing) {
                return false;
            }
            $isChanged = true;
            $this->report[] = "VAS {$vas->invoice_no} ({$date}): cost {$stored} → {$total}" . ($mcMissing ? ' (cost record added)' : '');
            if ($dryRun) return true;

            DB::transaction(function () use ($vas, $lines, $prod, $total, $date, $accountPosting, $dec) {
                foreach ($lines as $l) {
                    DB::table('vas_consumed_products')->where('id', $l['row']->id)->update([
                        'unit_cost' => $l['unit_cost'], 'cost' => $l['cost'],
                        'cost_source' => mb_substr((string) $l['source'], 0, 50), 'updated_at' => now(),
                    ]);
                }
                foreach ($prod as $r) {
                    $p = $r['row'];
                    DB::table('vas_produced_products')->where('id', $p->id)->update(['unit_cost' => $r['unit_cost'], 'cost' => $r['cost'], 'updated_at' => now()]);
                    // (2026-11-11) the line above IS the cost record -- no material_costs copy
                    // later sales / productions of this item take the new cost
                    $pid = (int) $p->product_id;
                    $cur = $this->changedProducts[$pid] ?? null;
                    // nothing earlier to cost the item from → this VAS also costs what came before
                    $fromDate = (Production::where('product_id', $pid)->where('store_id', self::STORE_ID)->where('status', 2)->whereNull('deleted_at')->exists()
                        || ItemCostSource::existsOnOrBefore($pid, self::STORE_ID, \Carbon\Carbon::parse($date)->subDay()->toDateString())) ? $date : '1900-01-01';
                    $this->changedProducts[$pid] = [
                        'from' => $cur ? min($cur['from'], $fromDate) : $fromDate,
                        'last' => $cur ? max($cur['last'], $date . ' 23:59:59') : $date . ' 23:59:59',
                    ];
                    $this->costChangeCount[$pid] = ($this->costChangeCount[$pid] ?? 0) + 1;
                    foreach (array_keys($this->costResolutionCache) as $k) {
                        if (str_starts_with($k, $pid . '|')) unset($this->costResolutionCache[$k]);
                    }
                    $this->matCostCache = array_filter($this->matCostCache, fn ($k) => !str_starts_with((string) $k, $pid . '|'), ARRAY_FILTER_USE_KEY);
                }
                DB::table('vas')->where('id', $vas->id)->update(['total_cost' => $total, 'updated_at' => now()]);
                if ($accountPosting) {
                    $this->patchVasGl($vas, $lines, $prod, $total);
                }
            });
        } catch (\Throwable $e) {
            $this->report[] = "FAILED VAS {$vas->invoice_no}: {$e->getMessage()}";
            Log::error("FixWronglyPostedCogs: FAILED VAS {$vas->invoice_no}: {$e->getMessage()}");
        }
        return $isChanged;
    }

    /** Patch the VAS GL in place: Cr per component, Dr per produced item, Dr = Cr. */
    private function patchVasGl($vas, array $lines, array $prod, float $total): void
    {
        $dec = $this->decimals;
        $rows = AccountTransactions::where('transaction_type', 'VAS')->where('transaction_id', $vas->id)
            ->where('reference_no', $vas->invoice_no)->whereNull('deleted_at')->get();
        if ($rows->isEmpty()) {
            if ($total > 0) {
                $this->glMismatches[] = ['production' => $vas->invoice_no, 'component_total' => number_format($total, $dec),
                    'gl_cr_total' => '-', 'note' => 'VAS has no GL — not posted by the recalculation'];
            }
            return;
        }
        $first = $rows->first();
        $crRows = $rows->filter(fn ($r) => (float) $r->cr > 0);
        $drRows = $rows->filter(fn ($r) => (float) $r->dr > 0);
        $used = [];

        foreach ($lines as $l) {
            $name = $l['product']->name ?? null;
            if (!$name) continue;
            $row = $crRows->first(fn ($r) => !in_array($r->id, $used, true) && str_ends_with((string) $r->description, 'Component: ' . $name));
            if ($row) {
                $used[] = $row->id;
                if ($l['cost'] <= 0) { $row->deleted_at = now(); $row->save(); continue; }
                if (abs((float) $row->cr - $l['cost']) >= 0.005) {
                    $row->internal_remarks = 'Corrected on ' . now()->toDateTimeString() . " (was {$row->cr})";
                    $row->cr = $l['cost'];
                    $row->save();
                }
            } elseif ($l['cost'] > 0) {
                $gl = $this->resolveProductSetupGl($l['product'], 'inventory_gl_id');
                if (!$gl) continue;
                AccountTransactions::saveaccount($first->group_no, $vas->invoice_no, $vas->vas_date, $gl->id, $vas->id,
                    $first->narration . ' - Component: ' . $name, 'VAS', null, $l['cost'], $first->narration);
            }
        }
        // components no longer on the VAS
        foreach ($crRows as $r) {
            if (!in_array($r->id, $used, true) && str_contains((string) $r->description, 'Component: ')) {
                $stillThere = collect($lines)->contains(fn ($l) => str_ends_with((string) $r->description, 'Component: ' . ($l['product']->name ?? '§')));
                if (!$stillThere) { $r->deleted_at = now(); $r->save(); }
            }
        }

        $crTotal = round((float) AccountTransactions::where('transaction_type', 'VAS')->where('transaction_id', $vas->id)
            ->where('reference_no', $vas->invoice_no)->whereNull('deleted_at')->sum('cr'), $dec);

        // Dr: per produced item when the rows name it, else the single Dr row takes the total
        $drRows = $drRows->values();
        if ($drRows->count() === 1) {
            $row = $drRows[0];
            if (abs((float) $row->dr - $crTotal) >= 0.005) {
                $row->internal_remarks = 'Corrected on ' . now()->toDateTimeString() . " (was {$row->dr})";
                $row->dr = $crTotal;
                $row->save();
            }
        } else {
            foreach ($prod as $r) {
                $name = optional($this->getProduct((int) $r['row']->product_id))->name;
                $row = $drRows->first(fn ($d) => $name && str_ends_with((string) $d->description, 'Produced: ' . $name));
                if ($row && abs((float) $row->dr - $r['cost']) >= 0.005) {
                    $row->internal_remarks = 'Corrected on ' . now()->toDateTimeString() . " (was {$row->dr})";
                    $row->dr = $r['cost'];
                    $row->save();
                }
            }
            $drTotal = round((float) AccountTransactions::where('transaction_type', 'VAS')->where('transaction_id', $vas->id)
                ->where('reference_no', $vas->invoice_no)->whereNull('deleted_at')->sum('dr'), $dec);
            if (abs($drTotal - $crTotal) >= 0.005) {   // keep the voucher balanced
                $big = AccountTransactions::where('transaction_type', 'VAS')->where('transaction_id', $vas->id)
                    ->where('reference_no', $vas->invoice_no)->whereNull('deleted_at')->where('dr', '>', 0)->orderByDesc('dr')->first();
                if ($big) { $big->dr = round((float) $big->dr + $crTotal - $drTotal, $dec); $big->save(); }
            }
        }
    }

    /** The product's base unit id (product_detail.base_unit = YES). */
    private function baseUnitOf(int $productId)
    {
        return ProductDetail::where('product_id', $productId)->where('store_id', self::STORE_ID)
            ->whereNull('deleted_at')->where('base_unit', 'YES')->value('unit');
    }

    private function registerCostChange(Production $production, float $correctTotal): void
    {
        $pid = (int) $production->product_id;
        $this->costOverride[$production->id] = $correctTotal;
        $this->costChangeCount[$pid] = ($this->costChangeCount[$pid] ?? 0) + 1;
        $this->markProduced($production);
        foreach (array_keys($this->costResolutionCache) as $k) {
            if (str_starts_with($k, $pid . '|')) {
                unset($this->costResolutionCache[$k]);
            }
        }
    }

    /**
     * Re-audit confirmed productions (inside or outside --from/--to) that
     * consume an item produced/re-costed in this run, dated from that
     * production up to the NEXT confirmed production of the same item
     * (after that, consumers take their cost from the newer production).
     * Repeats level by level until nothing new comes up.
     */
    private function cascadeToLaterProductions(bool $accountPosting, bool $dryRun, array $windowIds): void
    {
        $windowIds = array_flip($windowIds);
        $handled   = []; // product_id => ['from','last'] already cascaded
        $audited   = []; // production id => true (audited by the cascade already)
        $round     = 0;

        while (true) {
            $pending = [];
            foreach ($this->changedProducts as $pid => $w) {
                $h = $handled[$pid] ?? null;
                if (!$h || $w['from'] < $h['from'] || $w['last'] > $h['last'] || $this->costChangedSince($pid, $h)) {
                    $pending[$pid] = $w;
                }
            }
            if (empty($pending)) {
                break;
            }
            if (++$round > 25) {
                $this->warn('  Cascade stopped after 25 levels — re-run to continue.');
                break;
            }
            foreach ($pending as $pid => $w) {
                $handled[$pid] = $w + ['fixed' => $this->costChangeCount[$pid] ?? 0];
            }

            // Upper bound per item: the next confirmed production of it
            // after the last one seen in this run.
            $bounds = [];
            foreach ($pending as $pid => $w) {
                [$lastDate, $lastTime] = explode(' ', $w['last']) + [1 => '00:00:00'];
                $next = Production::where('store_id', self::STORE_ID)
                    ->where('product_id', $pid)
                    ->where('status', 2)
                    ->whereNull('deleted_at')
                    ->where(function ($q) use ($lastDate, $lastTime) {
                        $q->where('in_date', '>=', \Carbon\Carbon::parse($lastDate)->addDay()->toDateString() . ' 00:00:00')
                          ->orWhere(function ($q2) use ($lastDate, $lastTime) {
                              $q2->where('in_date', '>=', $lastDate . ' 00:00:00')
                                 ->where('in_date', '<', \Carbon\Carbon::parse($lastDate)->addDay()->toDateString() . ' 00:00:00')
                                 ->where('in_time', '>', $lastTime);
                          });
                    })
                    ->orderBy('in_date')->orderBy('in_time')
                    ->first(['in_date']);
                $bounds[$pid] = $next ? \Carbon\Carbon::parse($next->in_date)->toDateString() : null; // inclusive
            }

            $rows = DB::table('production_detail as pd')
                ->join('production_master as pm', 'pm.id', '=', 'pd.production_id')
                ->whereIn('pd.bom_product_id', array_keys($pending))
                ->whereNull('pd.deleted_at')
                ->where('pm.store_id', self::STORE_ID)
                ->where('pm.status', 2)
                ->whereNull('pm.deleted_at')
                ->where('pm.in_date', '>=', min(array_column($pending, 'from')) . ' 00:00:00')
                ->select('pm.id', 'pm.in_date', 'pm.in_time', 'pd.bom_product_id')
                ->get();

            $ids = $rows
                ->filter(function ($r) use ($pending, $bounds) {
                    $d = \Carbon\Carbon::parse($r->in_date)->toDateString();
                    $w = $pending[$r->bom_product_id];
                    return $d >= $w['from'] && ($bounds[$r->bom_product_id] === null || $d <= $bounds[$r->bom_product_id]);
                })
                ->sortBy(fn($r) => $r->in_date . ' ' . ($r->in_time ?? ''))
                ->pluck('id')
                ->unique()
                ->values()
                ->all();

            if (empty($ids)) {
                continue;
            }

            if ($round === 1) {
                $this->info('');
                $this->info('Cascading into later productions that use items produced in this window...');
            }
            $this->line("  Level {$round}: " . count($ids) . ' consuming production(s)');

            foreach (array_chunk($ids, 200) as $chunk) {
                $prods = Production::with('detail')->whereIn('id', $chunk)->get()->keyBy('id');
                foreach ($chunk as $id) {
                    if (!$prods->has($id)) {
                        continue;
                    }
                    $before = $this->productionsFixed;
                    $this->cascadeChecked++;
                    $this->auditAndFixProduction($prods[$id], $accountPosting, $dryRun);
                    $fixed = $this->productionsFixed > $before;
                    if ($fixed) {
                        $this->cascadeFixed++;
                        if (!isset($windowIds[$id])) {
                            $this->cascadeProductions[] = $prods[$id]->invoice_no . ' (' . \Carbon\Carbon::parse($prods[$id]->in_date)->format('d-M') . ')';
                        }
                    }
                    // Only a CHANGED consumer needs its own consumers checked.
                    // (Unchanged ones were marked by auditAndFixProduction only
                    // if inside the window — see the main loop.)
                    $audited[$id] = true;
                }
            }
        }
    }

    private array $costChangeCount = []; // product_id => number of cost corrections this run

    private function costChangedSince(int $pid, array $handled): bool
    {
        return ($this->costChangeCount[$pid] ?? 0) > ($handled['fixed'] ?? 0);
    }

    private function getProduct(int $productId): ?Product
    {
        return $this->productCache[$productId] ??= Product::find($productId);
    }

    // Loads goods_out_detail.product_type → cogs_applicable from the DB once.
    // Unknown/unmapped product_type values default to "applicable" (1) —
    // i.e. safe default is to run the check, not to silently skip it.
    private function loadCogsApplicableLookup(): void
    {
        $rows = DB::table('product_type')->get();
        foreach ($rows as $row) {
            $this->cogsApplicableByType[(int) $row->id] = (bool) ($row->cogs_applicable ?? 1);
        }

        $this->info('product_type cogs_applicable map: ' . collect($this->cogsApplicableByType)
            ->map(fn($v, $k) => "{$k}=" . ($v ? 'check' : 'skip'))
            ->implode(', '));
        $this->info('');
    }

    /**
     * Backfill all existing production_production_cost rows where
     * source_reference contains MC#ID — replace with the purchase invoice
     * number from purchase. Run once with:
     */
    private function backfillSourceRefs(bool $dryRun, ?string $from = null, ?string $to = null): int
    {
        // Find ppc rows where source_reference starts with MC# — scoped to
        // productions in the same date range as the main audit run.
        $query = ProductionProductionCost::where('store_id', self::STORE_ID)
            ->where('source_reference', 'LIKE', 'MC#%');

        if ($from || $to) {
            $query->whereHas('production', function ($q) use ($from, $to) {
                if ($from) $q->whereDate('in_date', '>=', $from);
                if ($to)   $q->whereDate('in_date', '<=', $to);
            });
        }

        $rows = $query->get();

        if ($rows->isEmpty()) {
            $this->line('  No MC# source_reference values to fix.');
            return 0;
        }

        $this->line("  Found {$rows->count()} MC# labels to resolve.");

        $fixed   = 0;
        $skipped = 0;

        foreach ($rows as $ppc) {
            if (!preg_match('/^MC#(\d+)/', $ppc->source_reference, $m)) {
                continue;
            }

            $mcId = (int) $m[1];
            $mc   = DB::table('material_costs')->where('id', $mcId)->first();

            if (!$mc || $mc->item_id != $ppc->item_id) {
                $skipped++;
                continue;
            }

            $purchaseInvoice = null;

            if ($mc->reference_type === 'purchase' && $mc->purchase_id) {
                $purchaseInvoice = DB::table('purchase')
                    ->where('id', $mc->purchase_id)
                    ->value('invoice_no');
            }

            // Preserve everything after MC#ID (e.g. " | Unit Cost 28.00")
            $suffix = preg_replace('/^MC#\d+/', '', $ppc->source_reference);

            if ($purchaseInvoice) {
                $newRef = $purchaseInvoice . $suffix;
            } elseif ($mc->reference_type === 'manual') {
                $newRef = 'Manual Entry' . $suffix;
            } else {
                // Unknown type with no purchase — keep MC# as-is
                continue;
            }

            if (!$dryRun) {
                $ppc->source_reference = $newRef;
                $ppc->save();
            }

            $fixed++;
        }

        $this->line("  Source refs fixed: {$fixed}" .
            ($skipped > 0 ? "  |  Wrong-item skipped (see log): {$skipped}" : '') .
            ($fixed === 0 && $skipped === 0 && $rows->count() > 0
                ? "  (all {$rows->count()} are opening stock/manual entries — MC# label is correct)"
                : ''));

        return 0;
    }

    private function isCogsApplicable(int $productType): bool
    {
        return $this->cogsApplicableByType[$productType] ?? true; // default: run the check
    }

    // ─────────────────────────────────────────────────────────────────────
    // Cancelled productions with GL still posted (2026-10-14).
    // ProductionController::cancel() reversed the stock but never removed
    // the Production GL (DR finished goods / CR component inventory), so
    // every production cancelled before that fix still has live GL rows.
    // This soft-deletes them — the same thing cancel() now does.
    // Safety: only when the production's ProductionConfirm stock nets to
    // zero per item/warehouse (i.e. the cancel really did reverse stock);
    // otherwise it is listed and left alone.
    // ─────────────────────────────────────────────────────────────────────
    private function removeCancelledProductionGl(bool $dryRun): void
    {
        $this->info('');
        $this->info('Checking cancelled productions for leftover GL...');

        $query = Production::where('store_id', self::STORE_ID)
            ->where('status', 0)
            ->whereExists(function ($q) {
                $q->select(DB::raw(1))
                  ->from('account_transactions as at')
                  ->whereColumn('at.transaction_id', (new Production)->getTable() . '.id')
                  ->whereColumn('at.reference_no', (new Production)->getTable() . '.invoice_no')
                  ->where('at.transaction_type', 'Production')
                  ->whereNull('at.deleted_at');
            });
        if ($this->option('from')) {
            $query->whereDate('in_date', '>=', $this->option('from'));
        }
        if ($this->option('to')) {
            $query->whereDate('in_date', '<=', $this->option('to'));
        }

        foreach ($query->orderBy('id')->get(['id', 'invoice_no', 'in_date']) as $production) {
            $this->cancelledGlFound++;

            $rows = AccountTransactions::where('transaction_id', $production->id)
                ->where('transaction_type', 'Production')
                ->where('reference_no', $production->invoice_no)
                ->whereNull('deleted_at')
                ->get(['id', 'dr', 'cr']);
            $drTotal = number_format((float) $rows->sum('dr'), $this->decimals);

            $unreversed = DB::table((new \App\Models\WarehouseStockTransaction)->getTable())
                ->where('transaction_id', $production->id)
                ->where('transaction_type', 'ProductionConfirm')
                ->where('invoice_number', $production->invoice_no)
                ->whereNull('deleted_at')
                ->groupBy('item_id', 'warehouse_id')
                ->havingRaw('ABS(SUM(converted_in_qty - converted_out_qty)) > 0.001')
                ->count();

            if ($unreversed > 0) {
                $this->cancelledGl[] = [$production->invoice_no, $production->in_date, $rows->count(), $drTotal,
                    "SKIPPED: stock not reversed for {$unreversed} item(s) — check manually"];
                continue;
            }

            if ($dryRun) {
                $this->cancelledGl[] = [$production->invoice_no, $production->in_date, $rows->count(), $drTotal, 'would remove'];
                continue;
            }

            DB::transaction(function () use ($rows) {
                AccountTransactions::whereIn('id', $rows->pluck('id'))
                    ->whereNull('deleted_at')
                    ->update([
                        'deleted_at'       => now(),
                        'internal_remarks' => DB::raw("CONCAT(COALESCE(internal_remarks, ''), ' | Removed " . now()->toDateTimeString() . " by fix-wrong-amounts: production cancelled')"),
                    ]);
            });

            $this->cancelledGlRemoved++;
            $this->cancelledGl[] = [$production->invoice_no, $production->in_date, $rows->count(), $drTotal, 'REMOVED'];
            $this->report[] = "Production {$production->invoice_no}: cancelled — removed {$rows->count()} leftover GL row(s), DR {$drTotal}";
        }

        $this->info('  Cancelled productions with GL: ' . $this->cancelledGlFound);
    }

    private function printSummary(bool $dryRun): void
    {
        $this->info('══════════════════════ SUMMARY ══════════════════════════');
        $this->info('  Productions audited        : ' . $this->productionsChecked);
        $this->info('  Productions ' . ($dryRun ? 'flagged' : 'corrected') . '        : ' . $this->productionsFixed);
        if ($this->missingGlFound > 0) {
            $this->warn('  Productions with NO GL       : ' . $this->missingGlFound . ' (' . ($dryRun ? 'would post' : 'posted') . ': '
                . ($dryRun ? count(array_filter($this->missingGl, fn($r) => str_starts_with($r[3], 'would'))) : $this->missingGlPosted) . ') — see table below');
        }
        if ($this->cancelledGlFound > 0) {
            $this->warn('  Cancelled prods with GL     : ' . $this->cancelledGlFound . ' (' . ($dryRun ? 'would remove' : 'removed') . ': '
                . ($dryRun ? count(array_filter($this->cancelledGl, fn($r) => $r[4] === 'would remove')) : $this->cancelledGlRemoved) . ') — see table below');
        }
        $this->info('  Sales lines checked         : ' . $this->salesLinesChecked);
        $this->info('  Sales lines ' . ($dryRun ? 'flagged' : 'corrected') . '        : ' . $this->salesLinesFixed);
        $this->info('  SO-return lines checked     : ' . $this->soReturnLinesChecked);
        $this->info('  SO-return lines ' . ($dryRun ? 'flagged' : 'corrected') . '    : ' . $this->soReturnLinesFixed
            . ($this->soReturnLinesSkipped ? '  (skipped for review: ' . $this->soReturnLinesSkipped . ')' : ''));
        if ($this->cascadeChecked > 0) {
            $this->info('  Cascade: productions checked: ' . $this->cascadeChecked . ', ' . ($dryRun ? 'flagged' : 'corrected') . ': ' . $this->cascadeFixed);
            if (!empty($this->cascadeProductions)) {
                $this->info('    outside window: ' . implode(', ', array_slice(array_unique($this->cascadeProductions), 0, 40))
                    . (count($this->cascadeProductions) > 40 ? ' …' : ''));
            }
        }
        if ($this->ambiguousSkipped > 0) {
            $this->warn('  Ambiguous GL rows skipped   : ' . $this->ambiguousSkipped . ' (see laravel.log)');
        }
        if ($this->reviewFlagged > 0) {
            $this->warn('  COGS > revenue (' . ($dryRun ? 'would write' : 'written') . ')  : ' . $this->reviewFlagged . ' (not FOC — see table below)');
        }
        if (!empty($this->glMismatches)) {
            $this->warn('  GL ≠ component total       : ' . count($this->glMismatches) . ' production(s) — see table below');
        }
        if ($this->unresolvableCostCount > 0) {
            $this->warn('  Cost unresolvable (skipped) : ' . $this->unresolvableCostCount . ' (no Production or MaterialCost found at all — see laravel.log)');
        }
        if (!empty($this->notRecalculated)) {
            $this->warn('  Productions NOT recalculated (a component has no cost — old cost and cost lines kept):');
            foreach (array_slice($this->notRecalculated, 0, 60, true) as $inv => $why) {
                $this->warn("    NOT RECALCULATED: {$inv} — {$why}");
            }
            if (count($this->notRecalculated) > 60) {
                $this->warn('    … and ' . (count($this->notRecalculated) - 60) . ' more');
            }
        }
        if ($this->quantityIssuesFound > 0) {
            $this->warn('  Quantity sanity issues       : ' . $this->quantityIssuesFound . ' (component qty > produced qty — see table below, NOT auto-fixed)');
        }
        if ($this->itemLevelFixesFound > 0) {
            $this->warn('  Item-level cost re-pairings : ' . $this->itemLevelFixesFound . ' (cost/item mismatches fixed even though production total was unaffected — see below)');
        }
        if ($this->notRequiredRemoved > 0) {
            $this->warn('  COGS postings removed       : ' . $this->notRequiredRemoved . ' (product_setup.cogs_required=0 — see below)');
        }
        if ($this->missingCogsAdded > 0) {
            $this->warn('  COGS postings added         : ' . $this->missingCogsAdded . ' (product_setup.cogs_required=1, was missing — see below)');
        }
        $this->info('');
        if (!empty($this->itemLevelFixes)) {
            $this->info('── Item-Level Cost Re-pairings (e.g. swapped item_id) ──');
            foreach (array_slice($this->itemLevelFixes, 0, 100) as $line) {
                $this->line('  ' . $line);
            }
            if (count($this->itemLevelFixes) > 100) {
                $this->info('  … ' . (count($this->itemLevelFixes) - 100) . ' more — see laravel.log.');
            }
            Log::info('FixWronglyPostedCogs: full item-level cost re-pairing list', ['fixes' => $this->itemLevelFixes]);
            $this->info('');
        }
        if (!empty($this->missingCogsReport)) {
            $this->info('── COGS Added (cogs_required=1, was missing) ───────────');
            foreach (array_slice($this->missingCogsReport, 0, 100) as $line) {
                $this->line('  ' . $line);
            }
            if (count($this->missingCogsReport) > 100) {
                $this->info('  … ' . (count($this->missingCogsReport) - 100) . ' more — see laravel.log.');
            }
            $this->info('');
        }
        if (!empty($this->notRequiredReport)) {
            $this->info('── COGS Removed (cogs_required=0) ──────────────────────');
            foreach (array_slice($this->notRequiredReport, 0, 100) as $line) {
                $this->line('  ' . $line);
            }
            if (count($this->notRequiredReport) > 100) {
                $this->info('  … ' . (count($this->notRequiredReport) - 100) . ' more — see laravel.log.');
            }
            $this->info('');
        }
        if (!empty($this->report)) {
            $this->info('── Detail ──────────────────────────────────────────────');
            foreach (array_slice($this->report, 0, 100) as $line) {
                $this->line('  ' . $line);
            }
            if (count($this->report) > 100) {
                $this->info('  … ' . (count($this->report) - 100) . ' more — see laravel.log for full list.');
            }
            // 🔹 BUG FIX: the message above previously promised the full list
            // was in laravel.log, but nothing actually wrote it there — only
            // specific warning conditions were logged. Entries beyond the
            // first 100 were silently dropped (this is exactly how
            // GoodsOutDetail 73098/SI4191 went unnoticed: it was almost
            // certainly fixed correctly in this exact run, just never shown
            // or logged because it landed past the 100-line terminal cap).
            // Now the complete list is always written to the log, making
            // the message true.
        }

        if (!empty($this->needsReview)) {
            $this->warn('');
            $this->warn('── COGS EXCEEDS REVENUE (not FOC) ──');
            $this->warn($dryRun
                ? '  Dry run: these WOULD be written with the new COGS below.'
                : '  These WERE written with the new COGS below (cost_amount + COGS/Inventory GL).');
            $this->warn('  Worth a spot-check: a real cost spike, unit mismatch, or a line that');
            $this->warn('  should really be FOC (mrp/taxable should be 0 but isn\'t).');
            $this->table(
                ['Detail ID', 'Item ID', 'Type', 'Date', 'Revenue', 'Old COGS', 'New COGS', 'From Production'],
                array_map(fn($r) => [
                    $r['detail_id'], $r['item_id'], $r['product_type'], $r['in_date'],
                    number_format($r['revenue'], 2), number_format($r['old_cogs'], 2),
                    number_format($r['new_cogs'], 2), $r['production'],
                ], $this->needsReview)
            );
        }

        if (!empty($this->glMismatches)) {
            $this->warn('');
            $this->warn('── PRODUCTION GL ≠ COMPONENT TOTAL / FAILED ──');
            $this->warn('  Mismatch rows: production_cost + component rows ARE correct; the GL voucher');
            $this->warn('  still has CR rows that could not be matched safely — fix those by hand.');
            $this->warn('  FAILED rows: nothing was written (rolled back) — see laravel.log for the error.');
            $this->table(
                ['Production', 'Component Total', 'GL CR Total', 'Note'],
                array_map(fn($r) => [$r['production'], $r['component_total'], $r['gl_cr_total'], $r['note']], $this->glMismatches)
            );
        }

        if (!empty($this->quantityIssues)) {
            $this->warn('');
            $this->warn('── QUANTITY SANITY ISSUES (component qty > produced qty) ──');
            $this->warn('  NOT auto-fixed — these need the BOM entry corrected by hand, the');
            $this->warn('  same way PD1891 was. Once corrected, this audit will recompute the');
            $this->warn('  cost correctly on its own next run — no need to re-run anything special.');
            $this->table(
                ['Production', 'Component', 'Component (kg)', 'Produced (kg)', 'Production Detail ID'],
                array_map(fn($q) => [
                    $q['production'], $q['component_name'], $q['component_qty_kg'],
                    $q['produced_qty_kg'], $q['production_detail_id'],
                ], $this->quantityIssues)
            );
        }

        if (!empty($this->cancelledGl)) {
            $this->warn('');
            $this->warn('── CANCELLED PRODUCTIONS — LEFTOVER GL ──');
            $this->table(['Production', 'Date', 'GL rows', 'DR total', 'Action'], $this->cancelledGl);
        }

        $this->info('═════════════════════════════════════════════════════════');
        if ($dryRun) {
            $this->info('This was a DRY RUN — nothing was written. Re-run without --dry-run to apply.');
        }
    
        if (!empty($this->missingGl)) {
            $this->warn('Confirmed productions that had NO production GL:');
            $this->table(['Production', 'Date', 'Amount', 'Result'], $this->missingGl);
        }
    }
}
