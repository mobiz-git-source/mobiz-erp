<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SalesMarginReportService
{
    // ─────────────────────────────────────────────────────────────────────
    // Core query. Unchanged from before except it now takes plain scalars
    // instead of a Request, so it can be called from both the controller
    // and a queued Job (which cannot carry a Request object).
    //
    // customerId / groupCustomerIds / salesExecutiveUserId mirror the
    // Customer / Customer Group / Sales Executive filters in
    // VanSaleReportController::sales_summary(): a group filter resolves to
    // a list of customer ids (the controller passes that list in, same as
    // sales_summary()'s $groupIds), and a sales-executive filter matches
    // via that user's assigned routes (route_assign.user_id ->
    // customers.route_id) since goods_out has no salesman column of its
    // own — a user with no routes assigned yields zero rows, same
    // whereRaw('0=1') short-circuit sales_summary() uses.
    // ─────────────────────────────────────────────────────────────────────
  public function buildQuery(
      int $storeId,
      ?string $fromDate,
      ?string $toDate,
      ?string $search,
      ?string $reportType = 'detail',
      ?int $customerId = null,
      ?Collection $groupCustomerIds = null,
      ?int $salesExecutiveUserId = null
  )
{
    $query = DB::table('goods_out as go')
        ->join('goods_out_detail as gdo', function ($j) {
            $j->on('gdo.goods_out_id', '=', 'go.id')
              ->whereNull('gdo.deleted_at');
        })
        ->join('products as p', function ($j) {
            $j->on('p.id', '=', 'gdo.item_id')
              ->whereNull('p.deleted_at');
        })
        ->join('product_setup as ps', function ($j) use ($storeId) {
            $j->on('ps.store_id', '=', 'go.store_id')
              ->where('ps.is_active', 1)
              ->where('ps.cogs_required', 1)
              ->whereRaw(
                  'LOWER(TRIM(ps.name COLLATE utf8mb4_unicode_ci)) = LOWER(TRIM(p.product_type COLLATE utf8mb4_unicode_ci))'
              );
        })
        ->leftJoin('account_transactions as at', function ($j) {
            $j->on('at.goods_out_detail_id', '=', 'gdo.id')
              ->whereNull('at.deleted_at')
              ->whereIn('at.transaction_type', ['Invoice', 'COGS']);
        })
         ->leftJoin('units as u', 'u.id', '=', 'gdo.unit')
         ->leftJoin('customers as cust', 'cust.id', '=', 'go.customer_id')
        ->whereNull('go.deleted_at')
        ->where('go.store_id', $storeId)
        ->where('go.status', 2); // confirmed invoices only (1=Draft, 2=Confirm, 3=Cancel)

    // (2026-11-28) plain range instead of whereDate(): DATE(go.in_date) could not use the date index (5 s per run)
    if (!empty($fromDate)) {
        $query->where('go.in_date', '>=', Carbon::parse($fromDate)->toDateString());
    }
    if (!empty($toDate)) {
        $query->where('go.in_date', '<=', Carbon::parse($toDate)->toDateString() . ' 23:59:59');
    }
    if (!empty($search)) {
        $query->where(function ($q) use ($search) {
            $q->where('go.invoice_no', 'LIKE', "%{$search}%")
              ->orWhere('p.name', 'LIKE', "%{$search}%");
        });
    }

    if (!empty($customerId)) {
        $query->where('go.customer_id', $customerId);
    }

    if ($groupCustomerIds !== null && $groupCustomerIds->isNotEmpty()) {
        $query->whereIn('go.customer_id', $groupCustomerIds);
    }

    if (!empty($salesExecutiveUserId)) {
        $routeIds = DB::table('route_assign')
            ->where('user_id', $salesExecutiveUserId)
            ->pluck('route_id');

        $routeIds->isNotEmpty()
            ? $query->whereIn('cust.route_id', $routeIds)
            : $query->whereRaw('0=1');
    }

    // Determine GROUP BY based on report type
    if ($reportType === 'summary') {
        // Summary: group by product only (remove date and invoice_no)
        $query->groupBy(
            'go.store_id',
            'gdo.item_id',
            'p.id',
            'p.name',
            'gdo.unit',
            'u.name'
        );
    } else {
        // Detail: group by everything (default)
        $query->groupBy(
            'go.store_id',
            'go.id',
            'go.invoice_no',
            'go.in_date',
            'gdo.id',
            'gdo.quantity',
            'gdo.item_id',
            'gdo.unit',
            'p.id',
            'p.name',
             'u.name'
        );
    }

    // Order by
    if ($reportType === 'summary') {
        $query->orderBy('p.name');
    } else {
        $query->orderBy('go.in_date', 'desc')
              ->orderBy('go.invoice_no');
    }

    // Select fields - for summary, we don't need invoice_no and in_date in the select
    if ($reportType === 'summary') {
        $query->select(
            DB::raw("'' AS in_date"),  // Empty date for summary
            DB::raw("'' AS invoice_no"), // Empty invoice for summary
            'p.name as product_name',
            DB::raw("u.name as unit"),
            DB::raw("COALESCE(SUM(CASE WHEN at.transaction_type='Invoice' AND at.cr IS NOT NULL THEN at.cr ELSE 0 END),0) AS sales_revenue"),
            DB::raw("COALESCE(SUM(CASE WHEN at.transaction_type='COGS'    AND at.dr IS NOT NULL THEN at.dr ELSE 0 END),0) AS cogs"),
            DB::raw("COALESCE(SUM(CASE WHEN at.transaction_type='Invoice' THEN at.cr ELSE 0 END),0)
                    - COALESCE(SUM(CASE WHEN at.transaction_type='COGS'   THEN at.dr ELSE 0 END),0) AS margin"),
            DB::raw("CASE
                WHEN COALESCE(SUM(CASE WHEN at.transaction_type='Invoice' THEN at.cr ELSE 0 END),0) = 0
                THEN NULL
                ELSE ROUND(
                    (COALESCE(SUM(CASE WHEN at.transaction_type='Invoice' THEN at.cr ELSE 0 END),0)
                     - COALESCE(SUM(CASE WHEN at.transaction_type='COGS'  THEN at.dr ELSE 0 END),0))
                    / COALESCE(SUM(CASE WHEN at.transaction_type='Invoice' THEN at.cr ELSE 0 END),0) * 100
                , 2)
            END AS margin_pct"),
            DB::raw("SUM(gdo.quantity) AS quantity"),
            DB::raw("MAX(CASE WHEN at.transaction_type='COGS' THEN at.cost_source END) AS posted_source"),
            DB::raw("COUNT(DISTINCT CASE WHEN at.transaction_type='COGS' THEN at.cost_source END) AS posted_source_count"),
            DB::raw("gdo.item_id AS product_id"),
            DB::raw("gdo.unit AS sold_unit_id")
        );
    } else {
        $query->select(
            'go.in_date',
            'go.invoice_no',
            'p.name as product_name',
            DB::raw("u.name as unit"),
            DB::raw("COALESCE(SUM(CASE WHEN at.transaction_type='Invoice' AND at.cr IS NOT NULL THEN at.cr ELSE 0 END),0) AS sales_revenue"),
            DB::raw("COALESCE(SUM(CASE WHEN at.transaction_type='COGS'    AND at.dr IS NOT NULL THEN at.dr ELSE 0 END),0) AS cogs"),
            DB::raw("COALESCE(SUM(CASE WHEN at.transaction_type='Invoice' THEN at.cr ELSE 0 END),0)
                    - COALESCE(SUM(CASE WHEN at.transaction_type='COGS'   THEN at.dr ELSE 0 END),0) AS margin"),
            DB::raw("CASE
                WHEN COALESCE(SUM(CASE WHEN at.transaction_type='Invoice' THEN at.cr ELSE 0 END),0) = 0
                THEN NULL
                ELSE ROUND(
                    (COALESCE(SUM(CASE WHEN at.transaction_type='Invoice' THEN at.cr ELSE 0 END),0)
                     - COALESCE(SUM(CASE WHEN at.transaction_type='COGS'  THEN at.dr ELSE 0 END),0))
                    / COALESCE(SUM(CASE WHEN at.transaction_type='Invoice' THEN at.cr ELSE 0 END),0) * 100
                , 2)
            END AS margin_pct"),
            DB::raw("gdo.quantity AS quantity"),
            DB::raw("MAX(CASE WHEN at.transaction_type='COGS' THEN at.cost_source END) AS posted_source"),
            DB::raw("1 AS posted_source_count"),
            DB::raw("gdo.item_id AS product_id"),
            DB::raw("gdo.unit AS sold_unit_id")
        );
    }

    return $query;
}
    // ─────────────────────────────────────────────────────────────────────
    // Batched replacement for the old per-row resolveWeightedAvgCogs().
    // Instead of hitting production_master / material_costs / product_detail
    // / units / purchase once PER ROW (the N+1 that was causing the 524),
    // this pulls all candidate data for the involved products in ~5 queries
    // total, then resolves each row's cost in memory.
    //
    // Logic is identical to the original per-row version:
    //   1. Latest confirmed production on/before the sale date → cost/qty
    //   2. Fallback: next production after the date
    //   3. Final fallback: last purchase (net) / manual material cost
    //   Unit conversion via product_detail when sold unit != source unit.
    // ─────────────────────────────────────────────────────────────────────
    public function attachWeightedAvgCogs(iterable $rows, int $storeId): Collection
    {
        $rows = collect($rows)->values();

        if ($rows->isEmpty()) {
            return $rows;
        }

        $productIds = $rows->pluck('product_id')->map(fn ($v) => (int) $v)->unique()->values()->all();

        // ---- Preload production_master, grouped per product, sorted by date ----
        $productionByProduct = DB::table('production_master')
            ->whereIn('product_id', $productIds)
            ->where('store_id', $storeId)
            ->where('status', 2)
            ->whereNull('deleted_at')
            ->where('production_cost', '>', 0)
            ->orderBy('in_date')
            ->get(['product_id', 'invoice_no', 'unit', 'production_cost', 'quantity', 'in_date'])
            ->groupBy('product_id');

        // ---- Preload costs, grouped per product, oldest first (2026-11-11) ----
        // Confirmed purchase lines (net of discounts) + manual / VAS
        // material costs -- App\Services\ItemCostSource.
        $materialByProduct = ItemCostSource::preload($productIds, $storeId);

        // ---- Preload product_detail unit->qty map per product ----
        $unitQtyByProduct = DB::table('product_detail')
            ->whereIn('product_id', $productIds)
            ->whereNull('deleted_at')
            ->get(['product_id', 'unit', 'qty'])
            ->groupBy('product_id')
            ->map(fn ($items) => $items->pluck('qty', 'unit'));

        // ---- Preload unit names ----
        $unitNames = DB::table('units')->pluck('name', 'id');

        // ---- Pass 1: resolve cost per row from in-memory maps ----
        $purchaseIds = [];
        $resolved    = [];

        foreach ($rows as $idx => $row) {
            $productId  = (int) $row->product_id;
            $soldUnitId = $row->sold_unit_id;
            $saleDate   = Carbon::parse($row->in_date)->toDateString();
            $qtyMap     = $unitQtyByProduct->get($productId) ?? collect();

            $prodMatch = $this->findNearestMatch($productionByProduct->get($productId), $saleDate);

            if ($prodMatch && $prodMatch->quantity > 0) {
                $baseUnitCost = $prodMatch->production_cost / $prodMatch->quantity;
                $unitCost     = $baseUnitCost;
                $converted    = false;

                if ($prodMatch->unit != $soldUnitId) {
                    $fromQty = $qtyMap->get($prodMatch->unit);
                    $toQty   = $qtyMap->get($soldUnitId);
                    if ($fromQty && $toQty && $fromQty > 0) {
                        $unitCost  = ($baseUnitCost / $fromQty) * $toQty;
                        $converted = true;
                    }
                }

                $unitCostRounded = round($unitCost, 4);
                $soldUnitName    = $unitNames->get($soldUnitId) ?? $soldUnitId;

                $resolved[$idx] = [
                    'unit_cost' => $unitCostRounded,
                    'source'    => $prodMatch->invoice_no . ' | Unit Cost ' . number_format($unitCostRounded, 4)
                        . ' | Unit ' . $soldUnitName . ($converted ? ' (converted)' : ''),
                ];
                continue;
            }

            // Material cost WAC fallback
            $matMatch = $this->findNearestMatch($materialByProduct->get($productId), $saleDate);

            if ($matMatch) {
                $unitCost  = $matMatch->current_wac;
                $converted = false;

                if ($matMatch->unit_id && $matMatch->unit_id != $soldUnitId) {
                    $fromQty = $qtyMap->get($matMatch->unit_id);
                    $toQty   = $qtyMap->get($soldUnitId);
                    if ($fromQty && $toQty && $fromQty > 0) {
                        $unitCost  = ($matMatch->current_wac / $fromQty) * $toQty;
                        $converted = true;
                    }
                }

                if ($matMatch->reference_type === 'purchase' && $matMatch->purchase_id) {
                    $purchaseIds[] = $matMatch->purchase_id;
                }

                $resolved[$idx] = [
                    'unit_cost'      => round($unitCost, 4),
                    'source_pending' => true,
                    'match'          => $matMatch,
                    'sold_unit_name' => $unitNames->get($soldUnitId) ?? $soldUnitId,
                    'converted'      => $converted,
                ];
                continue;
            }

            $resolved[$idx] = ['unit_cost' => null, 'source' => 'No cost source found'];
        }

        // ---- Batch-resolve purchase invoice numbers referenced above ----
        $purchaseInvoices = empty($purchaseIds)
            ? collect()
            : DB::table('purchase')->whereIn('id', array_unique($purchaseIds))->pluck('invoice_no', 'id');

        // ---- Pass 2: finalize the "pending" material-cost sources ----
        foreach ($resolved as $idx => $r) {
            if (empty($r['source_pending'])) {
                continue;
            }

            $m = $r['match'];
            if ($m->reference_type === 'purchase' && $m->purchase_id) {
                $ref = $purchaseInvoices->get($m->purchase_id) ?? ($m->invoice_no ?? ('MC#' . $m->id));
            } elseif ($m->reference_type === 'vas') {
                $ref = $m->invoice_no ?: 'VAS';
            } elseif ($m->reference_type === 'manual') {
                $ref = 'Manual Entry';
            } else {
                $ref = 'MC#' . $m->id;
            }

            $resolved[$idx] = [
                'unit_cost' => $r['unit_cost'],
                'source'    => $ref . ' | Unit Cost ' . number_format($r['unit_cost'], 4)
                    . ' | Unit ' . $r['sold_unit_name'] . ($r['converted'] ? ' (converted)' : ''),
            ];
        }

        // ---- Purchase invoices of material costs named in the POSTED sources ----
        $mcIds = [];
        foreach ($rows as $row) {
            if (preg_match('/(?:MaterialCost#|MC#)(\d+)/', (string) ($row->posted_source ?? ''), $m)) $mcIds[] = (int) $m[1];
        }
        $materialRefs = empty($mcIds) ? collect() : DB::table('material_costs as mc')
            ->leftJoin('purchase as pu', 'pu.id', '=', 'mc.purchase_id')
            ->whereIn('mc.id', array_unique($mcIds))
            ->get(['mc.id', 'mc.reference_type', 'pu.invoice_no'])
            ->keyBy('id');

        // ---- Attach results to the row objects ----
        foreach ($rows as $idx => $row) {
            $unitCost                     = $resolved[$idx]['unit_cost'];
            $row->weighted_avg_cogs       = $unitCost;
            $row->weighted_avg_cogs_total = ($unitCost !== null && $row->quantity > 0)
                ? round($unitCost * $row->quantity, 3)
                : null;
            // (2026-11-01) Cost Reference = where the POSTED COGS came from (the COGS GL
            // row's cost_source). The recalculated weighted-average reference is kept
            // separately as wtd_cost_reference.
            $row->wtd_cost_reference = $resolved[$idx]['source'];
            $row->cost_reference     = $this->postedReference($row, $unitNames, $materialRefs);
        }

        return $rows;
    }

    /**
     * Readable reference of the posted COGS: its source document (PD / purchase
     * invoice), the unit cost actually posted (COGS ÷ qty) and the unit sold.
     */
    private function postedReference($row, $unitNames, $materialRefs): string
    {
        $raw  = trim((string) ($row->posted_source ?? ''));
        $qty  = (float) ($row->quantity ?? 0);
        $cogs = (float) ($row->cogs ?? 0);
        $unit = $unitNames->get($row->sold_unit_id) ?? '';
        $posted = $qty > 0 ? ' | Posted ' . number_format($cogs / $qty, 4) . ($unit ? ' / ' . $unit : '') : '';

        if ($cogs == 0.0 && $raw === '') {
            // no revenue either: the invoice has no GL at all (e.g. before account posting started)
            return (float) ($row->sales_revenue ?? 0) == 0.0 ? 'Not posted to accounts' : 'No COGS posted';
        }
        if ($raw === '') {
            return 'Source not recorded' . $posted;
        }

        $doc = null;
        if (preg_match('/\b(PD\d+)\b/', $raw, $m)) {
            $doc = $m[1];
        } elseif (preg_match('/(?:MaterialCost#|MC#)(\d+)/', $raw, $m)) {
            $mc  = $materialRefs->get((int) $m[1]);
            $doc = $mc ? ($mc->invoice_no ?: ($mc->reference_type === 'manual' ? 'Manual Entry' : 'MC#' . $m[1])) : 'MC#' . $m[1];
        } elseif (preg_match('/\b(PI\d+)\b/', $raw, $m)) {
            $doc = $m[1];
        }
        $label = $doc ?? mb_substr($raw, 0, 40);
        if ((int) ($row->posted_source_count ?? 1) > 1) {
            $label .= ' +' . ((int) $row->posted_source_count - 1) . ' more';
        }
        return $label . $posted;
    }

    /**
     * Given a collection of candidate rows for one product (already sorted
     * ascending by in_date) and a sale date, return:
     *   - the LAST row with in_date <= saleDate, if any, else
     *   - the FIRST row with in_date > saleDate.
     * Single linear pass, breaks as soon as it can decide — this replaces
     * two separate DB queries (ORDER BY ... DESC/ASC LIMIT 1) per row.
     */
    private function findNearestMatch(?Collection $sorted, string $saleDate)
    {
        if (!$sorted || $sorted->isEmpty()) {
            return null;
        }

        $best = null;
        foreach ($sorted as $r) {
            $d = substr((string) $r->in_date, 0, 10);
            if ($d <= $saleDate) {
                $best = $r; // keep updating; ascending order means last wins
                continue;
            }
            // First row past the sale date.
            return $best ?? $r;
        }

        return $best;
    }
}
