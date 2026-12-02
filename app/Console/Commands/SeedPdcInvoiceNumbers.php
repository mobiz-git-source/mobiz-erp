<?php

namespace App\Console\Commands;

use App\Models\InvoiceNumber;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * NEW (2026-09-25): seeds the invoice_numbers rows the PDC module needs.
 *
 * WHY THIS IS NEEDED: InvoiceNumber::ReturnInvoice($bill_mode, $store_id) and
 * ::nextInvoiceNumber()/::updateinvoiceNumber() all do a bare
 * self::where('bill_mode', $bill_mode)->where('store_id', $store_id)->first()
 * and then dereference the result directly ($invoice_no->bill_no) with no
 * null check. PdcController calls these for FIVE bill_modes that never
 * existed before this module: 'PdcClear', 'PdcBounce', 'PdcReturn' (the
 * return-narration number, separate from the new voucher below),
 * 'ChequeReturn' (the new voucher this module creates when returning a
 * cheque to the customer/supplier), and 'pdc_reversal' (Cancel). If a store
 * has no invoice_numbers row for one of these, the very first
 * Clear/Bounce/Return/Cancel on that store will hit "Attempt to read
 * property 'bill_no' on null" and roll back. ('PdcReturn' was missed in the
 * first version of this command -- added after that exact crash was
 * reported live on Return.)
 *
 * WHAT THIS DOES: for every store that already has at least one
 * invoice_numbers row (i.e. every real, active store -- new/test stores
 * with no invoice_numbers rows at all are skipped, since there's nothing
 * to safely copy financial_year/format conventions from), inserts a
 * bill_no=0 row for each of the five new bill_modes, UNLESS that
 * (bill_mode, store_id) pair already exists (safe to re-run).
 *
 * bill_no starts at 0 (not 1) to match this table's own convention --
 * ReturnInvoice()/nextInvoiceNumber() both compute bill_no + 1 before
 * formatting, so a fresh row must start one below the first number you
 * actually want issued.
 *
 * financial_year is copied from that store's own 'BankReco' row (the
 * closest existing analog -- old PDC realization used that bill_mode), or
 * failing that, from any other existing row for that store, so the new
 * rows follow whatever convention this store already uses instead of a
 * guessed format.
 *
 * Usage:
 *   php artisan pdc:seed-invoice-numbers --dry-run
 *   php artisan pdc:seed-invoice-numbers --dry-run --store_id=16
 *   php artisan pdc:seed-invoice-numbers --store_id=16
 *   php artisan pdc:seed-invoice-numbers
 */
class SeedPdcInvoiceNumbers extends Command
{
    protected $signature = 'pdc:seed-invoice-numbers
                            {--store_id= : Only seed this store_id}
                            {--dry-run : Show what would be inserted without writing anything}';

    protected $description = 'Seed invoice_numbers rows for the PDC module\'s new bill_modes (PdcClear, PdcBounce, PdcReturn, ChequeReturn, pdc_reversal) so Clear/Bounce/Return/Cancel don\'t fail on stores that never had these configured.';

    /**
     * bill_mode => bill_prefix. Change the prefixes here before running if
     * you want different ones -- these are only a sensible starting point,
     * not something baked into the module's logic.
     */
    private array $billModes = [
        'PdcClear'     => 'PDCC',
        'PdcBounce'    => 'PDCB',
        'PdcReturn'    => 'PDCT',
        'ChequeReturn' => 'CHQR',
        'pdc_reversal' => 'PDCR',
    ];

    public function handle()
    {
        $storeIdOption = $this->option('store_id');
        $dryRun = (bool) $this->option('dry-run');

        $this->info($dryRun ? '=== DRY RUN — no changes will be written ===' : '=== LIVE RUN — changes WILL be written ===');

        $storeIds = DB::table('invoice_numbers')
            ->when($storeIdOption, fn ($q) => $q->where('store_id', $storeIdOption))
            ->distinct()
            ->orderBy('store_id')
            ->pluck('store_id');

        if ($storeIds->isEmpty()) {
            $this->error($storeIdOption
                ? "No existing invoice_numbers rows found for store_id {$storeIdOption} -- nothing to copy financial_year/conventions from. Add this store's numbering manually first."
                : 'No existing invoice_numbers rows found at all.');
            return;
        }

        $this->info('Stores to check: ' . $storeIds->implode(', '));

        $inserted = 0;
        $skippedExisting = 0;

        foreach ($storeIds as $storeId) {
            // Prefer copying the financial_year convention from this
            // store's own 'BankReco' row (closest existing analog to PDC
            // realization); fall back to any row for the store.
            $template = DB::table('invoice_numbers')->where('store_id', $storeId)->where('bill_mode', 'BankReco')->first()
                ?? DB::table('invoice_numbers')->where('store_id', $storeId)->first();

            foreach ($this->billModes as $billMode => $prefix) {
                $exists = DB::table('invoice_numbers')->where('store_id', $storeId)->where('bill_mode', $billMode)->exists();

                if ($exists) {
                    $skippedExisting++;
                    continue;
                }

                $row = [
                    'bill_type' => 'PDC',
                    'bill_mode' => $billMode,
                    'bill_no' => 0,
                    'bill_prefix' => $prefix,
                    'store_id' => $storeId,
                    'financial_year' => $template->financial_year ?? null,
                ];

                $this->line('  store ' . $storeId . " -> insert bill_mode='{$billMode}' prefix='{$prefix}' financial_year=" . ($row['financial_year'] ?? 'NULL'));

                if (!$dryRun) {
                    // Via the Eloquent model (not a raw DB::table insert) so
                    // created_at/updated_at are handled exactly the way the
                    // rest of the app already relies on for this table.
                    InvoiceNumber::create($row);
                }
                $inserted++;
            }
        }

        $this->newLine();
        $this->info(($dryRun ? 'Would insert' : 'Inserted') . ": {$inserted}");
        $this->info("Already existed (skipped): {$skippedExisting}");

        if ($dryRun) {
            $this->newLine();
            $this->comment('This was a dry run. Re-run without --dry-run to actually write these rows.');
        }
    }
}
