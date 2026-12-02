<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

use App\Models\Production;
use App\Models\ProductionIntegration;
use App\Models\InvoiceNumber;

class FixDuplicateProductionInvoices extends Command
{
    /**
     * php artisan production:fix-duplicate-invoices --dry-run
     * php artisan production:fix-duplicate-invoices
     * php artisan production:fix-duplicate-invoices --store=16
     *
     * Root cause: ProductionController::store() previously called the
     * deprecated InvoiceNumber::ReturnInvoice() (unlocked read, no
     * increment) instead of InvoiceNumber::nextInvoiceNumber() (atomic,
     * locked). That has been fixed going forward. This command repairs
     * the historical duplicates that bug already produced.
     *
     * For every (store_id, invoice_no) group in production_master with
     * more than one row: the EARLIEST row (lowest id) keeps its existing
     * invoice_no untouched. Every other row in the group gets a freshly
     * claimed, atomic invoice_no via InvoiceNumber::nextInvoiceNumber().
     *
     * Nothing is ever deleted. Blast radius handled per renumbered row:
     *   - production_detail            : FK by production_id, no invoice_no copy — untouched.
     *   - production_production_cost   : FK by production_id, invoice_no always NULL — untouched.
     *   - production_integration       : only exists for status=2 (confirmed) rows,
     *                                     matched by production_no + in_date + in_time +
     *                                     store_code (no FK exists) — production_no updated.
     *   - account_transactions         : matched by transaction_id + transaction_type
     *                                     ='Production' + reference_no — reference_no updated
     *                                     if any rows are found (none were found for the
     *                                     known duplicate set at time of writing, but this
     *                                     is still checked per-row rather than assumed).
     */
    protected $signature = 'production:fix-duplicate-invoices
                            {--dry-run       : Preview only — no DB writes}
                            {--store=16      : Store ID to process}
                            ';

    protected $description = 'Repair historical duplicate invoice_no values in production_master by renumbering all but the earliest row in each group.';

    private int $groupsProcessed = 0;
    private int $rowsRenumbered  = 0;
    private int $integrationRowsUpdated = 0;
    private int $accountTxRowsUpdated   = 0;
    private array $changeLog = [];

    public function handle(): int
    {
        $storeId = (int) $this->option('store');
        $dryRun  = (bool) $this->option('dry-run');

        $this->info('');
        $this->info('╔══════════════════════════════════════════════════════╗');
        $this->info('║   Fix Duplicate Production Invoice Numbers            ║');
        $this->info('╚══════════════════════════════════════════════════════╝');
        $this->info("Store   : {$storeId}");
        $this->info('Dry-run : ' . ($dryRun ? 'YES — no writes' : 'NO'));
        $this->info('');

        // Find every invoice_no in this store that appears on more than one row.
        $duplicateInvoiceNumbers = DB::table('production_master')
            ->select('invoice_no')
            ->where('store_id', $storeId)
            ->groupBy('invoice_no')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('invoice_no');

        $this->info("Duplicate invoice_no groups found: {$duplicateInvoiceNumbers->count()}");
        $this->info('');

        if ($duplicateInvoiceNumbers->isEmpty()) {
            $this->info('Nothing to do.');
            return 0;
        }

        $bar = $this->output->createProgressBar($duplicateInvoiceNumbers->count());
        $bar->start();

        foreach ($duplicateInvoiceNumbers as $invoiceNo) {
            $this->fixGroup($invoiceNo, $storeId, $dryRun);
            $bar->advance();
        }

        $bar->finish();
        $this->info('');
        $this->info('');
        $this->info('══════════════════════ SUMMARY ══════════════════════════');
        $this->info("  Groups processed          : {$this->groupsProcessed}");
        $this->info("  Rows renumbered            : {$this->rowsRenumbered}");
        $this->info("  production_integration hit : {$this->integrationRowsUpdated}");
        $this->info("  account_transactions hit   : {$this->accountTxRowsUpdated}");
        $this->info('═════════════════════════════════════════════════════════');

        // Always write the full change log to a file for audit/reference,
        // regardless of dry-run — this is your paper trail either way.
        $logPath = storage_path('logs/production_invoice_fix_' . now()->format('Ymd_His') . '.log');
        file_put_contents($logPath, implode("\n", $this->changeLog));
        $this->info("Full change log written to: {$logPath}");
        $this->info('');

        return 0;
    }

    private function fixGroup(string $invoiceNo, int $storeId, bool $dryRun): void
    {
        // Lock and fetch every row in this duplicate group, ordered so the
        // earliest-created row (lowest id) is first — that row keeps its
        // current invoice_no; every subsequent row gets renumbered.
        $rows = Production::where('store_id', $storeId)
            ->where('invoice_no', $invoiceNo)
            ->orderBy('id', 'asc')
            ->get();

        if ($rows->count() < 2) {
            return; // race with itself / already resolved since the scan
        }

        $this->groupsProcessed++;
        $keeper = $rows->first();
        $this->changeLog[] = "GROUP {$invoiceNo} — keeping id={$keeper->id} (production_order_id={$keeper->production_order_id}) unchanged.";

        foreach ($rows->skip(1) as $row) {
            $this->renumberRow($row, $storeId, $dryRun);
        }
    }

    private function renumberRow($row, int $storeId, bool $dryRun): void
    {
        $oldInvoiceNo = $row->invoice_no;

        if ($dryRun) {
            // Preview only — do not actually claim a number (that would
            // burn a real counter increment even in dry-run mode).
            $this->changeLog[] = "  [DRY-RUN] id={$row->id} (production_order_id={$row->production_order_id}, status={$row->status}) would be renumbered from {$oldInvoiceNo} -> <next available>.";
            $this->rowsRenumbered++;
            return;
        }

        DB::transaction(function () use ($row, $storeId, $oldInvoiceNo) {

            // Re-fetch and lock the row itself so nothing else touches it
            // mid-update, and re-verify it's still duplicated (paranoia
            // check in case a previous run already fixed it).
            $freshRow = Production::where('id', $row->id)->lockForUpdate()->first();
            if (!$freshRow || $freshRow->invoice_no !== $oldInvoiceNo) {
                $this->changeLog[] = "  SKIP id={$row->id} — invoice_no changed since scan, skipping to avoid double-processing.";
                return;
            }

            $newInvoiceNo = InvoiceNumber::nextInvoiceNumber('production', $storeId);

            // ── production_master ────────────────────────────────────────
            $freshRow->invoice_no = $newInvoiceNo;
            $freshRow->save();
            $this->rowsRenumbered++;

            $logLine = "  id={$freshRow->id} (production_order_id={$freshRow->production_order_id}, status={$freshRow->status}) renumbered {$oldInvoiceNo} -> {$newInvoiceNo}";

            // ── production_integration ───────────────────────────────────
            // Only confirmed (status=2) rows ever get one of these, and
            // there's no FK — match by the same fields the app used when
            // it created the row: production_no + in_date + in_time + store_code.
            if ($freshRow->status == 2) {
                $store = \App\Models\Store::find($storeId);
                $storeCode = $store->code ?? null;

                $integrationMatches = ProductionIntegration::where('production_no', $oldInvoiceNo)
                    ->where('in_date', $freshRow->in_date)
                    ->where('in_time', $freshRow->in_time)
                    ->where('store_code', $storeCode)
                    ->get();

                if ($integrationMatches->count() === 1) {
                    $integrationMatches->first()->update(['production_no' => $newInvoiceNo]);
                    $this->integrationRowsUpdated++;
                    $logLine .= " | production_integration id={$integrationMatches->first()->id} updated";
                } elseif ($integrationMatches->count() > 1) {
                    // Ambiguous match — do NOT guess. Flag for manual review.
                    $ids = $integrationMatches->pluck('id')->implode(',');
                    $logLine .= " | ⚠️  AMBIGUOUS production_integration match (ids: {$ids}) — NOT updated, needs manual review";
                    Log::warning("FixDuplicateProductionInvoices: ambiguous production_integration match for production id={$freshRow->id}, old invoice {$oldInvoiceNo}, candidate integration ids: {$ids}");
                } else {
                    $logLine .= " | no production_integration row found (ok if never synced)";
                }
            }

            // ── account_transactions ─────────────────────────────────────
            $accountTxMatches = DB::table('account_transactions')
                ->where('transaction_id', $freshRow->id)
                ->where('transaction_type', 'Production')
                ->where('reference_no', $oldInvoiceNo)
                ->get();

            if ($accountTxMatches->count() > 0) {
                DB::table('account_transactions')
                    ->where('transaction_id', $freshRow->id)
                    ->where('transaction_type', 'Production')
                    ->where('reference_no', $oldInvoiceNo)
                    ->update(['reference_no' => $newInvoiceNo]);
                $this->accountTxRowsUpdated += $accountTxMatches->count();
                $logLine .= " | account_transactions: {$accountTxMatches->count()} row(s) updated";
            }

            $this->changeLog[] = $logLine;
            Log::info("FixDuplicateProductionInvoices: {$logLine}");
        });
    }
}
