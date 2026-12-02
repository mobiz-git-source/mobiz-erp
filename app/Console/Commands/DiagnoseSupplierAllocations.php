<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * READ-ONLY diagnostic for the supplier side, extracted from
 * supplier:rebuild-allocations --diagnose into its own standalone command
 * (mirroring customer:diagnose-allocations), so it can be run without ever
 * touching the rebuild machinery (fullResetRebuild, fix-missing-payments,
 * fix-payment-to-payment, fix-payment-paid, etc. all stay in
 * RebuildSupplierAllocations -- this command contains none of them and
 * cannot write to the database).
 *
 * Unlike the customer side (three separate, un-unified write paths -- web
 * group/individual receipts, web advance allocation, app/van collection --
 * see DiagnoseCustomerAllocations's own doc comment), the supplier side
 * already has ONE ledger table, accounts_payment_allocation, as the single
 * source of truth for every allocation (Payment, purchase/Balance/etc
 * invoices, and credit-type funding -- DebitNote/purchase_return/CreditNote,
 * see CREDIT_FUNDING_TYPES below). So these checks are built around that one
 * table instead of three parallel ones, and there is no equivalent here of
 * the customer command's --receipt-vs-master-app / --receipt-vs-applied /
 * cancelled-header-vs-io style checks -- those exist specifically to catch
 * drift BETWEEN parallel tracking tables, a class of bug that cannot occur
 * once everything already funnels through one ledger.
 *
 * Every check below is read-only by construction -- none of these methods
 * perform an INSERT/UPDATE/DELETE.
 */
class DiagnoseSupplierAllocations extends Command
{
    /**
     * CREDIT-TYPE FUNDING: DebitNote, purchase_return, and CreditNote are
     * independent funding sources (same conceptual role as a real cash
     * Payment) that retire purchase debt -- see supplier:rebuild-allocations
     * for the full history/reasoning behind this design. Their `paid` column
     * means capacity CONSUMED (funded out to other invoices, or already
     * netted inside a real receipt), not "amount paid off", so they get
     * their own check (diagnoseCreditFundingRows) rather than being lumped
     * in with ordinary invoice rows (diagnoseInvoiceRows).
     */
    /**
     * CONFIRMED FIX (2026-09-29): 'DebitNote' does NOT belong in this list
     * -- mirrors the identical fix and full reasoning in
     * supplier:rebuild-allocations. A real Supplier Debit Note increases
     * what we owe and is paid down over time by a real future Payment like
     * any ordinary invoice; it is never itself spendable capacity the way
     * purchase_return/CreditNote are. PartyOffsetController's own,
     * unrelated self-settled use of invoice_type='DebitNote' (now migrated
     * to its own 'PartyOffset' type) is what made DebitNote look like
     * spendable capacity in the first place.
     */
    private const CREDIT_FUNDING_TYPES = ['purchase_return', 'CreditNote'];

    /**
     * See supplier:rebuild-allocations's identical constant for the full
     * reasoning: 'PartyOffset' counts as an "already applied" allocation
     * wherever this file checks whether a real invoice is already covered
     * by something other than cash, WITHOUT being reusable capacity itself.
     */
    private const OTHER_APPLIED_SOURCES = ['PartyOffset'];

    /**
     * invoice_type values that never participate in FIFO/allocation
     * diagnostics at all -- a PartyOffset settlement row is fully resolved
     * (paid=amount) the instant it's created. See supplier:rebuild-allocations.
     */
    private const NON_FIFO_TYPES = ['PartyOffset'];

    /**
     * Supplier Refund (2026-10-07): money received back from a supplier,
     * entered from Collections. Its allocations sit in
     * accounts_payment_allocation with funding_source_type='SupplierRefund',
     * funding_source_id = supplier_refund.id, accounts_payment_id = 0, and
     * transaction_id = the supplier row refunded (an advance payment, credit
     * note, purchase return or positive opening balance). Cancelling a
     * refund soft-deletes them, so "live" = deleted_at IS NULL.
     */
    private const REFUND_SOURCES = ['SupplierRefund'];

    protected $signature = 'supplier:diagnose-allocations
                            {--supplier_id= : Specific supplier ID (optional, runs all if not given)}
                            {--store_id=16 : Store ID}
                            {--tolerance=0.01 : Amount difference to treat as a real mismatch}
                            {--to_date= : Cutoff date for the ledger-vs-outstanding reconciliation check (default: today)}
                            {--missing-payments-only : Show ONLY the confirmed "orphaned allocation, no ledger row at all" check -- skips the separate sign/paid-mismatch/over-allocation/payment-to-payment/reconciliation checks, which surface different patterns}
                            {--inspect-payment= : READ-ONLY. Dump every raw accounts_payment_allocation row tied to this accounts_payment.id (Supplier-scoped), to inspect a duplicate-allocation or resave/history pattern directly.}
                            {--inspect-invoice= : READ-ONLY. Dump every raw accounts_payment_allocation row tied to this supplier_outstanding.id (an invoice, Payment, DebitNote, or CreditNote row), same purpose as --inspect-payment but from the invoice side.}';

    protected $description = 'READ-ONLY. Report supplier_outstanding paid/allocation mismatches, payments whose allocations do not sum to the payment amount, sign errors, over-allocation, and cross-supplier misallocations. Never writes -- use supplier:rebuild-allocations for fixes.';

    public function handle()
    {
        $storeId    = $this->option('store_id');
        $supplierId = $this->option('supplier_id');

        if ($this->option('inspect-payment')) {
            return $this->inspectAllocations('accounts_payment_id', (int) $this->option('inspect-payment'));
        }

        if ($this->option('inspect-invoice')) {
            return $this->inspectAllocations('transaction_id', (int) $this->option('inspect-invoice'));
        }

        $toDate = $this->option('to_date') ?: date('Y-m-d');
        return $this->runDiagnostics($storeId, $supplierId, (float) $this->option('tolerance'), $toDate, (bool) $this->option('missing-payments-only'));
    }

    // =====================================================================
    // READ-ONLY DIAGNOSTICS. Writes nothing. Reports where
    // supplier_outstanding.paid disagrees with what accounts_payment_allocation
    // actually says was allocated -- the root cause of SOA "Outstanding" figures
    // drifting from the raw ledger sum(amount).
    //
    // Extracted verbatim from supplier:rebuild-allocations's --diagnose mode
    // (runDiagnostics() and its helper methods) -- see that command's git
    // history for the full incident-by-incident provenance of each check.
    // =====================================================================

    private function runDiagnostics($storeId, $supplierId, $tolerance, $toDate, $missingPaymentsOnly = false)
    {
        $this->info('--- DIAGNOSE (read-only, no writes) ---');
        if ($missingPaymentsOnly) {
            $this->info('Mode: --missing-payments-only (skipping sign/paid-mismatch/reconciliation checks)');
        }
        $this->info("Reconciliation cutoff (to_date): {$toDate}");

        $query = DB::table('suppliers')->where('store_id', $storeId)->where('status', 1);
        if ($supplierId) $query->where('id', $supplierId);
        $suppliers = $query->get();

        if ($suppliers->isEmpty()) {
            $this->error('No matching suppliers found.');
            return;
        }

        $grandTotalInvoiceGap     = 0;
        $grandTotalPaymentGap     = 0;
        $grandTotalSignMismatches = 0;
        $grandTotalFormulaGap     = 0;
        $grandTotalCreditFundingGap = 0;
        $grandMissingPaymentApIds = collect();
        $grandMissingPaymentTotal = 0;
        $grandCrossSupplierApIds  = collect();
        $grandPaymentToPaymentApas = collect();
        $grandOverAllocatedIds    = collect();
        $grandOverAllocatedTotal  = 0;
        $grandUntalliedPaymentIds = collect();
        $grandRefundMismatchIds   = collect();
        $grandUntalliedTotal      = 0;

        foreach ($suppliers as $supplier) {

            $sourceMismatches       = $this->diagnoseAllocationSourceMismatch($supplier, $storeId);
            $paymentToPaymentAllocs = $this->diagnosePaymentToPaymentAllocations($supplier, $storeId);
            $overAllocated          = $this->diagnoseOverAllocatedRows($supplier, $storeId, $tolerance);
            // Temporal-gap check (payment dated before the invoice it settles)
            // removed from the report: in practice these are advances later
            // allocated to the invoice, not data errors. diagnoseTemporalViolations()
            // is kept below in case it is needed again.

            if ($missingPaymentsOnly) {
                // Cheap path: only the confirmed orphaned-allocation check.
                $invoiceMismatches = collect();
                $paymentMismatches = collect();
                $creditFundingMismatches = collect();
                $refundMismatches  = collect();
                $signMismatches    = collect();
                $reconciliation    = null;
                $hasFormulaGap     = false;
            } else {
                $invoiceMismatches = $this->diagnoseInvoiceRows($supplier, $storeId, $tolerance);
                $paymentMismatches = $this->diagnosePaymentRows($supplier, $storeId, $tolerance);
                $creditFundingMismatches = $this->diagnoseCreditFundingRows($supplier, $storeId, $tolerance);
                $refundMismatches  = $this->diagnoseSupplierRefundRows($supplier, $storeId, $tolerance);
                $signMismatches    = $this->diagnoseSignMismatches($supplier, $storeId);
                $reconciliation    = $this->diagnoseReconciliation($supplier, $storeId, $toDate);
                $hasFormulaGap     = abs($reconciliation->buggy_outstanding - $reconciliation->raw_ledger) > $tolerance;
            }

            if ($invoiceMismatches->isEmpty() && $paymentMismatches->isEmpty()
                && $creditFundingMismatches->isEmpty() && $refundMismatches->isEmpty()
                && $signMismatches->isEmpty() && !$hasFormulaGap && $sourceMismatches->isEmpty()
                && $paymentToPaymentAllocs->isEmpty() && $overAllocated->isEmpty()) {
                continue;
            }

            $this->line('');
            $this->info("=== Supplier: {$supplier->name} (id={$supplier->id}) ===");

            if ($overAllocated->isNotEmpty()) {
                $this->warn("OVER-ALLOCATED: rows where |paid| exceeds |amount| — should never happen — "
                    . $overAllocated->count() . ' row(s):');
                $this->table(
                    ['so.id', 'invoice_no', 'invoice_type', 'invoice_date', 'amount', 'paid', 'over_by'],
                    $overAllocated->map(fn($r) => [
                        $r->id, $r->invoice_no, $r->invoice_type, $r->invoice_date,
                        number_format($r->amount, 2), number_format($r->paid, 2), number_format($r->over_by, 2),
                    ])
                );
                $grandOverAllocatedIds   = $grandOverAllocatedIds->merge($overAllocated->pluck('id'));
                $grandOverAllocatedTotal += $overAllocated->sum('over_by');
            }

            if ($paymentToPaymentAllocs->isNotEmpty()) {
                $this->warn("BUG: this rebuild engine created allocation(s) where a payment allocates against ANOTHER Payment row"
                    . " (allocation_source='rebuild' — the engine should never do this itself; user-created 'system' sweeps of"
                    . " unused payment/advance capacity are a valid feature and are not flagged here) — "
                    . $paymentToPaymentAllocs->count() . ' row(s):');
                $this->table(
                    ['apa.id', 'paying voucher (ap)', 'paid_amount', '-> target voucher', 'target so.id',
                     'target ap.status', 'target so.status'],
                    $paymentToPaymentAllocs->map(fn($a) => [
                        $a->apa_id, $a->paying_voucher_no, number_format($a->paid_amount, 2),
                        $a->target_voucher_no, $a->transaction_id,
                        $a->target_ap_status ?? 'NULL', $a->target_so_status ?? 'NULL',
                    ])
                );
                $cancelledTargets = $paymentToPaymentAllocs->filter(fn($a) => (int) $a->target_ap_status === 0);
                if ($cancelledTargets->isNotEmpty()) {
                    $this->line("  -> {$cancelledTargets->count()} of these target payment(s) have accounts_payment.status=0 (CANCELLED).");
                    $this->line('     Per business rule, a cancelled payment should have ZERO allocations —');
                    $this->line('     this allocation row should not exist and needs to be removed/reversed.');
                }
                $grandPaymentToPaymentApas = $grandPaymentToPaymentApas->merge($paymentToPaymentAllocs->pluck('apa_id'));
            }

            if ($sourceMismatches->isNotEmpty()) {
                $this->warn("Allocations on this supplier's invoice/Balance rows that trace to a payment NOT linked back to this supplier — "
                    . $sourceMismatches->count() . ' row(s):');
                $this->table(
                    ['apa.id', 'transaction_id (so.id)', 'paid_amount', 'ap.id', 'ap.store_id', 'ap.voucher_no', 'actual owner of this ap.id'],
                    $sourceMismatches->map(fn($a) => [
                        $a->apa_id, $a->transaction_id, number_format($a->paid_amount, 2),
                        $a->ap_id, $a->ap_store_id, $a->voucher_no, $a->actual_owner,
                    ])
                );
                $this->line('  -> ap.id above exists and is a confirmed Supplier payment, but there is no');
                $this->line('     supplier_outstanding "Payment" row (master_id link) for THIS supplier pointing to it.');
                $this->line('     Total paid_amount traced this way: ' . number_format($sourceMismatches->sum('paid_amount'), 2));

                // Only ap.id's with NO owner at all are auto-fixable via
                // supplier:rebuild-allocations --fix-missing-payments. Cross-supplier
                // ones need manual review — don't count them here.
                $noOwnerAtAll = $sourceMismatches->filter(fn($a) => str_starts_with($a->actual_owner, 'NO supplier_outstanding'));
                if ($noOwnerAtAll->isNotEmpty()) {
                    $apIds = $noOwnerAtAll->pluck('ap_id')->unique();
                    $this->line('  -> ' . $apIds->count() . ' ap.id(s) with NO owner at all are eligible for'
                        . ' `supplier:rebuild-allocations --fix-missing-payments`: ' . $apIds->implode(', '));
                    $grandMissingPaymentApIds = $grandMissingPaymentApIds->merge($apIds);
                    $grandMissingPaymentTotal += $noOwnerAtAll->sum('paid_amount');
                }

                $crossSupplier = $sourceMismatches->filter(fn($a) => !str_starts_with($a->actual_owner, 'NO supplier_outstanding'));
                if ($crossSupplier->isNotEmpty()) {
                    $this->warn('  -> ' . $crossSupplier->pluck('ap_id')->unique()->count()
                        . ' ap.id(s) belong to a DIFFERENT supplier — NOT auto-fixable, needs manual review.');
                    $grandCrossSupplierApIds = $grandCrossSupplierApIds->merge($crossSupplier->pluck('ap_id')->unique());
                }
            }

            if ($missingPaymentsOnly) {
                continue; // skip the other sections entirely in this mode
            }

            if ($hasFormulaGap) {
                $this->warn('Ledger-vs-Outstanding gap (as of ' . $toDate . ') — raw ledger sum(amount) vs current report formula:');
                $this->line("  Raw ledger sum(amount): " . number_format($reconciliation->raw_ledger, 2));
                $this->line("  Current \"Outstanding\" closing (buggy formula): " . number_format($reconciliation->buggy_outstanding, 2));
                $this->line('');
                $this->line('  Breakdown by invoice_type (no formula assumed — for inspection):');
                $this->table(
                    ['invoice_type', 'count', 'sum(amount)', 'sum(paid)', 'sum(amount-paid)', 'sum(amount+paid)', 'buggy formula contribution'],
                    collect($reconciliation->by_type)->map(fn($t) => [
                        $t['type'], $t['count'],
                        number_format($t['sum_amount'], 2), number_format($t['sum_paid'], 2),
                        number_format($t['sum_amount_minus_paid'], 2), number_format($t['sum_amount_plus_paid'], 2),
                        number_format($t['buggy_contribution'], 2),
                    ])
                );
                $formulaGap = $reconciliation->raw_ledger - $reconciliation->buggy_outstanding;
                $this->line("  -> Total gap vs raw ledger: " . number_format($formulaGap, 2));
                if (abs($reconciliation->expected_offset) > $tolerance || abs($reconciliation->pdc_offset) > $tolerance) {
                    $residual = round($formulaGap - $reconciliation->expected_offset - $reconciliation->pdc_offset, 2);
                    if (abs($reconciliation->expected_offset) > $tolerance) {
                        $this->line("     Of which EXPECTED (Payment funding a DebitNote/CreditNote/purchase_return"
                            . " at true capacity-consumed 'paid' — see recalcPaymentRowsPaid() in supplier:rebuild-allocations): "
                            . number_format($reconciliation->expected_offset, 2));
                    }
                    if (abs($reconciliation->pdc_offset) > $tolerance) {
                        $this->line("     Of which EXPECTED (post-dated payment(s) dated after {$toDate} already settling"
                            . " invoices dated on/before it — PDC, not an error): "
                            . number_format($reconciliation->pdc_offset, 2));
                    }
                    $this->line("     RESIDUAL (unexplained — worth investigating): " . number_format($residual, 2));
                } else {
                    $this->line("     RESIDUAL (unexplained — worth investigating): " . number_format($formulaGap, 2));
                }
                $grandTotalFormulaGap += $formulaGap;
            }

            if ($signMismatches->isNotEmpty()) {
                $this->warn("Sign mismatches (paid_amount sign != invoice amount sign) — " . $signMismatches->count() . ' row(s):');
                $this->table(
                    ['apa.id', 'so.id', 'invoice_no', 'so.amount', 'apa.paid_amount'],
                    $signMismatches->map(fn($r) => [$r->apa_id, $r->so_id, $r->invoice_no, $r->amount, $r->paid_amount])
                );
                $grandTotalSignMismatches += $signMismatches->count();
            }

            if ($invoiceMismatches->isNotEmpty()) {
                $this->warn("Non-Payment rows where stored paid != actual allocated — " . $invoiceMismatches->count() . ' row(s):');
                $this->table(
                    ['so.id', 'invoice_no', 'invoice_date', 'type', 'amount', 'stored_paid', 'actual_allocated', 'alloc_rows', 'diff'],
                    $invoiceMismatches->map(fn($r) => [
                        $r->id, $r->invoice_no, $r->invoice_date, $r->invoice_type,
                        number_format($r->amount, 2), number_format($r->stored_paid, 2),
                        number_format($r->actual_allocated, 2), $r->allocation_rows, number_format($r->diff, 2),
                    ])
                );
                $grandTotalInvoiceGap += $invoiceMismatches->sum('diff');
            }

            if ($creditFundingMismatches->isNotEmpty()) {
                $this->warn("Credit-funding rows (purchase_return/CreditNote) where stored paid (capacity consumed) != actual allocated-out — "
                    . $creditFundingMismatches->count() . ' row(s):');
                $this->table(
                    ['so.id', 'invoice_no', 'type', 'invoice_date', 'amount', 'stored_paid', 'actual_consumed', 'diff', 'unused_capacity'],
                    $creditFundingMismatches->map(fn($r) => [
                        $r->id, $r->invoice_no, $r->invoice_type, $r->invoice_date,
                        number_format($r->amount, 2), number_format($r->stored_paid, 2),
                        number_format($r->actual_consumed, 2), number_format($r->diff, 2),
                        number_format($r->unused_capacity, 2),
                    ])
                );
                $grandTotalCreditFundingGap += $creditFundingMismatches->sum('diff');
            }

            if ($refundMismatches->isNotEmpty()) {
                $this->warn("Supplier Refunds NOT TALLYING (allocations != refund amount) and/or stored paid != allocations — "
                    . $refundMismatches->count() . ' row(s):');
                $this->table(
                    ['so.id', 'refund_no', 'date', 'amount', 'sum(allocations)', 'tally_gap', 'stored_paid', 'paid_diff', 'refund status'],
                    $refundMismatches->map(fn($r) => [
                        $r->id, $r->invoice_no, $r->invoice_date,
                        number_format($r->amount, 2), number_format($r->alloc_sum, 2),
                        number_format($r->tally_gap, 2), number_format($r->paid, 2),
                        number_format($r->diff, 2), $r->refund_status ?? 'MISSING',
                    ])
                );
                $grandRefundMismatchIds = $grandRefundMismatchIds->merge($refundMismatches->pluck('id'));
            }

            if ($paymentMismatches->isNotEmpty()) {
                $this->warn("Payment rows NOT TALLYING (signed sum of allocations != payment amount) and/or stored paid != allocated-out — "
                    . $paymentMismatches->count() . ' row(s):');
                $this->table(
                    ['so.id', 'voucher_no', 'invoice_date', 'amount', 'sum(allocations)', 'taken (sweep/refund)', 'tally_gap',
                     'stored_paid', 'actual_allocated_out', 'paid_diff'],
                    $paymentMismatches->map(fn($r) => [
                        $r->id, $r->invoice_no, $r->invoice_date,
                        number_format($r->amount, 2), number_format($r->signed_alloc_sum, 2),
                        number_format($r->taken_by_others, 2),
                        number_format($r->tally_gap, 2),
                        number_format($r->stored_paid, 2), number_format($r->actual_allocated_out, 2),
                        number_format($r->diff, 2),
                    ])
                );
                $grandTotalPaymentGap += $paymentMismatches->sum('diff');
                $untallied = $paymentMismatches->filter(fn($r) => abs($r->tally_gap) > $tolerance);
                $grandUntalliedPaymentIds = $grandUntalliedPaymentIds->merge($untallied->pluck('id'));
                $grandUntalliedTotal     += $untallied->sum(fn($r) => abs($r->tally_gap));
                if ($untallied->isNotEmpty()) {
                    $this->line('  -> tally_gap = |amount| - |signed sum(allocations)| - taken (sweep/refund). A non-zero gap means the payment is');
                    $this->line('     either a genuine unallocated advance, or contains a wrong-signed allocation (e.g. a');
                    $this->line('     Debit/Credit Note applied the wrong way round) that nets against the rest.');
                }

                // Auto-dump the raw allocation rows behind each mismatch —
                // the allocation ROWS themselves are what need investigating.
                // Skip ones already explained by the payment-to-payment check
                // above to avoid repeating.
                $explainedSoIds = $paymentToPaymentAllocs->pluck('transaction_id')->unique();
                foreach ($paymentMismatches as $pm) {
                    if ($explainedSoIds->contains($pm->id)) {
                        $this->line("  so.id={$pm->id} ({$pm->invoice_no}) — already explained by the payment-to-payment anomaly above.");
                        continue;
                    }
                    $this->line('');
                    $this->line("  Raw allocations behind so.id={$pm->id} ({$pm->invoice_no}), accounts_payment_id={$pm->master_id}:");
                    $rawRows = DB::table('accounts_payment_allocation')
                        ->where('accounts_payment_id', $pm->master_id)
                        ->orderBy('id')
                        ->get();
                    if ($rawRows->isEmpty()) {
                        $this->line('    (no allocation rows found at all for this accounts_payment_id)');
                    } else {
                        $this->printAllocationRows($rawRows);
                    }
                }
            }

        }

        $this->line('');
        $this->info('=== SUMMARY ===');
        $this->info('OVER-ALLOCATED rows detected (|paid| > |amount|, should never happen): '
            . $grandOverAllocatedIds->unique()->count() . ' row(s), total over by '
            . number_format($grandOverAllocatedTotal, 2));
        $this->info('Payment-to-Payment allocations created BY THE REBUILD ENGINE (structurally anomalous — user-created system sweeps are excluded): '
            . $grandPaymentToPaymentApas->unique()->count() . ' apa row(s)');
        $this->info('Missing payment ledger rows detected (auto-fixable via supplier:rebuild-allocations --fix-missing-payments): '
            . $grandMissingPaymentApIds->unique()->count() . ' ap.id(s), total '
            . number_format($grandMissingPaymentTotal, 2));
        $this->info('Cross-supplier misallocations detected (NOT auto-fixable, needs manual review): '
            . $grandCrossSupplierApIds->unique()->count() . ' ap.id(s)');

        if (!$missingPaymentsOnly) {
            $this->info('Payments NOT TALLYING (signed sum of allocations != payment amount): '
                . $grandUntalliedPaymentIds->unique()->count() . ' payment(s), total gap '
                . number_format($grandUntalliedTotal, 2));
            $this->info('Supplier Refunds NOT TALLYING: ' . $grandRefundMismatchIds->unique()->count() . ' refund(s)');
            $this->info("Sign mismatches found: {$grandTotalSignMismatches}");
            $this->info('Invoice-row paid discrepancy total: ' . number_format($grandTotalInvoiceGap, 2));
            $this->info('Payment-row paid discrepancy total: ' . number_format($grandTotalPaymentGap, 2));
            $this->info('Credit-funding row (purchase_return/CreditNote) discrepancy total: '
                . number_format($grandTotalCreditFundingGap, 2));
            $this->info('Ledger-vs-Outstanding gap total (raw sum(amount) vs current report formula): '
                . number_format($grandTotalFormulaGap, 2));
            $this->info('Combined discrepancy (roughly what separates SOA Outstanding from raw ledger sum): '
            . number_format($grandTotalInvoiceGap + $grandTotalPaymentGap + $grandTotalCreditFundingGap + $grandTotalFormulaGap, 2));
        }
    }

    private function inspectAllocations($column, $id)
    {
        $this->info('--- INSPECT (read-only, no writes) ---');
        $this->info("Filtering accounts_payment_allocation.{$column} = {$id}");

        $query = DB::table('accounts_payment_allocation as apa')
            ->join('accounts_payment as ap', 'ap.id', '=', 'apa.accounts_payment_id')
            ->where("apa.{$column}", $id)
            ->select('apa.*', 'ap.account_type as ap_account_type');

        if ($column === 'transaction_id') {
            // transaction_id is only meaningful as a supplier_outstanding.id when
            // the owning payment's account_type is 'Supplier' — the SAME numeric
            // id can independently exist in emp_outstanding / invoice_outstanding
            // for Employee/Customer payments (separate auto-increment sequences),
            // which is a false match, not a real relationship to this invoice.
            // This tool is supplier-scoped, so restrict to that context.
            $query->where('ap.account_type', 'Supplier');
            $this->info("(scoped to ap.account_type='Supplier' — transaction_id in other account types refers to a different table's row that may coincidentally share this same numeric id)");
        }

        $rows = $query->orderBy('apa.id')->get();

        if ($rows->isEmpty()) {
            $this->error('No Supplier-scoped allocation rows found for this id.');
            if ($column === 'transaction_id') {
                $anyOtherType = DB::table('accounts_payment_allocation as apa')
                    ->join('accounts_payment as ap', 'ap.id', '=', 'apa.accounts_payment_id')
                    ->where('apa.transaction_id', $id)
                    ->where('ap.account_type', '!=', 'Supplier')
                    ->exists();
                if ($anyOtherType) {
                    $this->line('(Rows DO exist with this transaction_id under a different account_type — but those belong to a');
                    $this->line(' different table entirely, e.g. emp_outstanding, and are NOT related to this supplier invoice.)');
                }
            }
            return;
        }

        $this->printAllocationRows($rows);
    }

    /**
     * Shared printer: given a collection of raw accounts_payment_allocation
     * rows, prints them with human-readable references (invoice_no/voucher_no)
     * and flags exact duplicate rows. Used by both --inspect-payment/
     * --inspect-invoice and the automatic per-mismatch breakdown in the
     * default diagnose run.
     */
    private function printAllocationRows($rows)
    {
        $txIds = $rows->pluck('transaction_id')->unique();
        $apIds = $rows->pluck('accounts_payment_id')->unique();

        $invoices = DB::table('supplier_outstanding')->whereIn('id', $txIds)->get()->keyBy('id');
        $payments = DB::table('accounts_payment')->whereIn('id', $apIds)->get()->keyBy('id');

        $this->table(
            ['apa.id', 'ap.account_type', 'transaction_id', 'invoice_no (so)', 'invoice_type (so)', 'accounts_payment_id', 'voucher_no (ap)',
             'paid_amount', 'doc_amount', 'local_amount', 'created_at', 'updated_at', 'deleted_at'],
            $rows->map(function ($r) use ($invoices, $payments) {
                $apType = $r->ap_account_type ?? ($payments->get($r->accounts_payment_id)->account_type ?? '?');
                // Only trust the supplier_outstanding lookup when this row's
                // payment is actually a Supplier payment — otherwise transaction_id
                // refers to a different table and showing an "invoice_no" here
                // would misleadingly imply a relationship that doesn't exist.
                $invoiceNo = $apType === 'Supplier'
                    ? ($invoices->get($r->transaction_id)->invoice_no ?? '?')
                    : "N/A (not a Supplier row)";
                $invoiceType = $apType === 'Supplier'
                    ? ($invoices->get($r->transaction_id)->invoice_type ?? '?')
                    : 'N/A';
                return [
                    $r->id, $apType, $r->transaction_id, $invoiceNo, $invoiceType,
                    $r->accounts_payment_id, $payments->get($r->accounts_payment_id)->voucher_no ?? '?',
                    number_format((float) $r->paid_amount, 2),
                    number_format((float) ($r->doc_amount ?? 0), 2),
                    number_format((float) ($r->local_amount ?? 0), 2),
                    $r->created_at, $r->updated_at, $r->deleted_at ?? 'NULL',
                ];
            })
        );

        // Literal duplicates: identical (transaction_id, accounts_payment_id, paid_amount)
        // appearing in more than one row — the clearest possible signature of a
        // re-run/double-insert bug rather than a legitimate multi-invoice spread.
        $dupGroups = $rows->groupBy(fn($r) => "{$r->transaction_id}|{$r->accounts_payment_id}|{$r->paid_amount}")
            ->filter(fn($g) => $g->count() > 1);

        if ($dupGroups->isNotEmpty()) {
            $this->warn('Exact duplicate rows found (same transaction_id + accounts_payment_id + paid_amount):');
            foreach ($dupGroups as $key => $g) {
                [$tid, $apid, $amt] = explode('|', $key);
                $this->line("  transaction_id={$tid}, accounts_payment_id={$apid}, paid_amount={$amt} -> apa.id's: "
                    . $g->pluck('id')->implode(', ') . " (appears {$g->count()}x)");
            }
        } else {
            $this->info('No exact duplicate rows found — allocations are spread across distinct transaction_id/accounts_payment_id/paid_amount combinations.');
        }

        $this->line('');
        $this->info('Sum of paid_amount, ALL rows (including soft-deleted): ' . number_format($rows->sum('paid_amount'), 2));
        $this->info('Sum of paid_amount, excluding soft-deleted: ' . number_format($rows->whereNull('deleted_at')->sum('paid_amount'), 2));
        $this->info('Row count: ' . $rows->count() . ' total, ' . $rows->whereNull('deleted_at')->count() . ' not soft-deleted');
    }

    /**
     * A row can never legitimately be paid MORE than it's worth. This is a
     * different question from diagnoseInvoiceRows() below: that check asks
     * "does stored paid match what allocations actually sum to" — this one
     * asks "does the total allocated even make economic sense relative to
     * the invoice's own amount", regardless of whether stored paid and the
     * allocation sum agree with each other. Checks every row regardless of
     * type (including Payment rows, in case one's own paid was ever set
     * larger than its amount).
     */
    private function diagnoseOverAllocatedRows($supplier, $storeId, $tolerance)
    {
        $rows = DB::table('supplier_outstanding')
            ->where('supplier_id', $supplier->id)
            ->where('store_id', $storeId)
            ->where('status', 1)
            ->whereNull('deleted_at')
            ->select('id', 'invoice_no', 'invoice_date', 'invoice_type', 'amount', 'paid')
            ->get();

        return $rows->map(function ($r) {
                $r->amount        = (float) $r->amount;
                $r->paid          = (float) $r->paid;
                $r->over_by       = round(abs($r->paid) - abs($r->amount), 2);
                return $r;
            })
            ->filter(fn($r) => $r->over_by > $tolerance)
            ->values();
    }

    /**
     * Non-Payment rows: is stored `paid` actually backed by allocations?
     * Deliberately NOT restricted to a hardcoded type list — any type other
     * than 'Payment' is checked, so a type like 'Balance' still gets its
     * stored paid verified against real accounts_payment_allocation rows.
     */
    private function diagnoseInvoiceRows($supplier, $storeId, $tolerance)
    {
        // Credit-type rows (purchase_return/CreditNote) excluded — their
        // `paid` means capacity CONSUMED as a funding source, a different
        // check, see diagnoseCreditFundingRows().
        $rows = DB::table('supplier_outstanding as so')
            ->where('so.supplier_id', $supplier->id)
            ->where('so.store_id', $storeId)
            ->where('so.status', 1)
            ->whereNull('so.deleted_at')
            ->whereNotIn('so.invoice_type', array_merge(['Payment'], self::CREDIT_FUNDING_TYPES, self::NON_FIFO_TYPES, self::REFUND_SOURCES))
            ->select('so.id', 'so.invoice_no', 'so.invoice_date', 'so.invoice_type', 'so.amount', 'so.paid')
            ->get();

        if ($rows->isEmpty()) return collect();

        $allocated = DB::table('accounts_payment_allocation as apa')
            ->leftJoin('accounts_payment as ap', 'ap.id', '=', 'apa.accounts_payment_id')
            ->whereNull('apa.deleted_at')
            ->whereIn('apa.transaction_id', $rows->pluck('id'))
            ->where(function ($q) use ($storeId) {
                $q->where(fn($q2) => $q2->where('apa.funding_source_type', 'accounts_payment')
                        ->where('ap.store_id', $storeId)->where('ap.account_type', 'Supplier')
                        ->where('ap.status', 2)->whereNull('ap.deleted_at'))
                  ->orWhereIn('apa.funding_source_type', array_merge(self::CREDIT_FUNDING_TYPES, self::OTHER_APPLIED_SOURCES, self::REFUND_SOURCES));
            })
            ->selectRaw('apa.transaction_id, SUM(apa.paid_amount) as total_allocated, COUNT(*) as alloc_count')
            ->groupBy('apa.transaction_id')
            ->get()
            ->keyBy('transaction_id');

        return $rows->map(function ($r) use ($allocated) {
                $match = $allocated->get($r->id);
                $actual = (float) ($match->total_allocated ?? 0);
                $r->stored_paid       = (float) $r->paid;
                $r->actual_allocated  = $actual;
                $r->allocation_rows   = (int) ($match->alloc_count ?? 0);
                $r->diff              = round($r->stored_paid - $actual, 2);
                return $r;
            })
            ->filter(fn($r) => abs($r->diff) > $tolerance)
            ->values();
    }

    /**
     * Credit-funding rows (purchase_return/CreditNote): is stored `paid`
     * (= capacity consumed, checked bidirectionally — see
     * buildCreditFundingRows() in supplier:rebuild-allocations) actually
     * backed by real allocations?
     */
    private function diagnoseCreditFundingRows($supplier, $storeId, $tolerance)
    {
        $rows = DB::table('supplier_outstanding')
            ->where('supplier_id', $supplier->id)
            ->where('store_id', $storeId)
            ->where('status', 1)
            ->whereNull('deleted_at')
            ->whereIn('invoice_type', self::CREDIT_FUNDING_TYPES)
            ->select('id', 'invoice_no', 'invoice_date', 'invoice_type', 'amount', 'paid', 'master_id')
            ->get();

        if ($rows->isEmpty()) return collect();

        $consumedAsFunder = DB::table('accounts_payment_allocation as apa')
            ->whereIn('apa.funding_source_type', self::CREDIT_FUNDING_TYPES)
            ->whereNull('apa.deleted_at')
            ->selectRaw('apa.funding_source_type, apa.funding_source_id, SUM(ABS(apa.paid_amount)) as consumed')
            ->groupBy('apa.funding_source_type', 'apa.funding_source_id')
            ->get()
            ->keyBy(fn($r) => $r->funding_source_type . ':' . $r->funding_source_id);

        // Consumed by being allocated onto: a real supplier payment netting it,
        // or a Supplier Refund giving its balance back (2026-10-07).
        $consumedAsInvoice = DB::table('accounts_payment_allocation as apa')
            ->leftJoin('accounts_payment as ap', 'ap.id', '=', 'apa.accounts_payment_id')
            ->whereIn('apa.transaction_id', $rows->pluck('id'))
            ->where(function ($q) {
                $q->where(fn($q2) => $q2->where('apa.funding_source_type', 'accounts_payment')
                        ->where('ap.status', 2)
                        ->where('ap.account_type', 'Supplier')
                        ->whereNull('ap.deleted_at'))
                  ->orWhereIn('apa.funding_source_type', self::REFUND_SOURCES);
            })
            ->whereNull('apa.deleted_at')
            ->selectRaw('apa.transaction_id, SUM(ABS(apa.paid_amount)) as consumed')
            ->groupBy('apa.transaction_id')
            ->get()
            ->keyBy('transaction_id');

        return $rows->map(function ($r) use ($consumedAsFunder, $consumedAsInvoice) {
                $key       = $r->invoice_type . ':' . $r->master_id;
                $actualOut = (float) ($consumedAsFunder->get($key)->consumed ?? 0)
                           + (float) ($consumedAsInvoice->get($r->id)->consumed ?? 0);
                $r->stored_paid           = (float) $r->paid;
                $r->actual_consumed       = $actualOut;
                $r->diff                  = round($r->stored_paid - $actualOut, 2);
                $r->unused_capacity       = round(abs((float) $r->amount) - $actualOut, 2);
                return $r;
            })
            ->filter(fn($r) => abs($r->diff) > $tolerance)
            ->values();
    }

    /**
     * Supplier Refund rows (invoice_type='SupplierRefund', 2026-10-07):
     *  - the refund header must exist and be active (status 2),
     *  - its allocations must add up to the refund amount (tally),
     *  - stored paid must equal -(sum of its allocations).
     */
    private function diagnoseSupplierRefundRows($supplier, $storeId, $tolerance)
    {
        $rows = DB::table('supplier_outstanding as so')
            ->leftJoin('supplier_refund as sr', 'sr.id', '=', 'so.master_id')
            ->where('so.supplier_id', $supplier->id)
            ->where('so.store_id', $storeId)
            ->where('so.status', 1)
            ->whereNull('so.deleted_at')
            ->whereIn('so.invoice_type', self::REFUND_SOURCES)
            ->select('so.id', 'so.invoice_no', 'so.invoice_date', 'so.amount', 'so.paid', 'so.master_id',
                     'sr.status as refund_status', 'sr.deleted_at as refund_deleted_at')
            ->get();

        if ($rows->isEmpty()) return collect();

        $sums = DB::table('accounts_payment_allocation')
            ->whereIn('funding_source_type', self::REFUND_SOURCES)
            ->whereIn('funding_source_id', $rows->pluck('master_id'))
            ->whereNull('deleted_at')
            ->selectRaw('funding_source_id, SUM(paid_amount) as s')
            ->groupBy('funding_source_id')
            ->get()
            ->keyBy('funding_source_id');

        return $rows->map(function ($r) use ($sums) {
                $r->alloc_sum = (float) ($sums->get($r->master_id)->s ?? 0);
                $r->tally_gap = round(abs((float) $r->amount) - $r->alloc_sum, 2);
                $r->diff      = round((float) $r->paid + $r->alloc_sum, 2);
                $r->bad_header = $r->refund_status === null || (int) $r->refund_status !== 2 || $r->refund_deleted_at !== null;
                return $r;
            })
            ->filter(fn($r) => $r->bad_header || abs($r->tally_gap) > $tolerance || abs($r->diff) > $tolerance)
            ->values();
    }

    /**
     * Payment rows. Two independent checks, a row is reported if EITHER fails:
     *
     *  1. TALLY (business rule): the SIGNED sum of every allocation made out
     *     of this payment must equal the payment amount. No gross/net
     *     auto-selection here — a wrong-signed allocation (e.g. a Debit Note
     *     wrongly booked as CN0005 inside PM2624) nets against the others and
     *     makes the signed sum fall short, which is exactly what must be
     *     caught. A genuine unallocated advance also shows up here, by design
     *     (the payment does not tally until it is allocated).
     *
     *  2. STORED PAID: is stored `paid` backed by what's been allocated out,
     *     using the same gross-vs-net rule as recalcPaymentRowsPaid() in
     *     supplier:rebuild-allocations, plus anything received as a sweep
     *     target, so this agrees with what actually gets written to `paid`.
     */
    private function diagnosePaymentRows($supplier, $storeId, $tolerance)
    {
        $rows = DB::table('supplier_outstanding as so')
            ->join('accounts_payment as ap', 'ap.id', '=', 'so.master_id')
            ->where('so.supplier_id', $supplier->id)
            ->where('so.store_id', $storeId)
            ->where('so.status', 1)
            ->whereNull('so.deleted_at')
            ->where('so.invoice_type', 'Payment')
            ->where('ap.status', 2)
            ->whereNull('ap.deleted_at')
            ->where('ap.account_type', 'Supplier')
            ->select('so.id', 'so.invoice_no', 'so.invoice_date', 'so.amount', 'so.paid', 'so.master_id', 'ap.round_off')
            ->get();

        if ($rows->isEmpty()) return collect();

        $allocatedOut = DB::table('accounts_payment_allocation as apa')
            ->whereIn('apa.accounts_payment_id', $rows->pluck('master_id'))
            ->whereNull('apa.deleted_at')
            ->selectRaw('apa.accounts_payment_id, SUM(ABS(apa.paid_amount)) as gross_out, ABS(SUM(apa.paid_amount)) as net_out')
            ->groupBy('apa.accounts_payment_id')
            ->get()
            ->keyBy('accounts_payment_id');

        // A Payment row can ALSO be a TARGET: another payment using up its
        // leftover (a sweep, e.g. PM6819 taking PM1350's 0.01), or a
        // Supplier Refund giving its unused balance back. Either way that
        // CONSUMES this payment's capacity.
        $receivedAsTarget = DB::table('accounts_payment_allocation as apa')
            ->leftJoin('accounts_payment as ap2', 'ap2.id', '=', 'apa.accounts_payment_id')
            ->whereIn('apa.transaction_id', $rows->pluck('id'))
            ->whereNull('apa.deleted_at')
            ->where(function ($q) use ($storeId) {
                $q->where(fn($q2) => $q2->where('apa.funding_source_type', 'accounts_payment')
                        ->where('ap2.status', 2)->whereNull('ap2.deleted_at')
                        ->where('ap2.account_type', 'Supplier')->where('ap2.store_id', $storeId))
                  ->orWhereIn('apa.funding_source_type', array_merge(self::CREDIT_FUNDING_TYPES, self::OTHER_APPLIED_SOURCES, self::REFUND_SOURCES));
            })
            ->selectRaw('apa.transaction_id, SUM(apa.paid_amount) as received')
            ->groupBy('apa.transaction_id')
            ->get()
            ->keyBy('transaction_id');

        return $rows->map(function ($r) use ($allocatedOut, $receivedAsTarget) {
                $a = $allocatedOut->get($r->master_id);
                $grossOut = $a ? (float) $a->gross_out : 0;
                $netOut   = $a ? (float) $a->net_out : 0;

                $targetSide = (float) ($receivedAsTarget->get($r->id)->received ?? 0);

                // 1. TALLY: amount = what this payment allocated out (signed
                // sum) + what was taken from it by a sweep or a refund.
                // round_off is NOT subtracted — confirmed on PM2061 that the
                // full amount is what's allocatable.
                // FIX (2026-10-07): the taken-from-it part was previously
                // ADDED to the amount side instead of counted as used, so a
                // payment whose leftover was swept away showed twice the
                // sweep as a gap (Dollar Rent A Car PM1350: 0.02 for a 0.01
                // sweep). A refunded advance would have shown twice the
                // refund.
                $r->signed_alloc_sum = $netOut;
                $r->taken_by_others  = $targetSide;
                $r->tally_gap        = round(abs((float) $r->amount) - $netOut - $targetSide, 2);

                // 2. STORED PAID vs allocated-out (rebuild's own formula).
                $funderSide = $grossOut > abs((float) $r->amount) + 0.01 ? $netOut : $grossOut;
                $actualOut  = $funderSide + $targetSide;
                $r->stored_paid          = (float) $r->paid;
                $r->actual_allocated_out = $actualOut;
                $r->diff                 = round($r->stored_paid - $actualOut, 2);
                return $r;
            })
            ->filter(fn($r) => abs($r->tally_gap) > $tolerance || abs($r->diff) > $tolerance)
            ->values();
    }

    /**
     * Breaks down, per invoice_type, how each row contributes to:
     *  - sum(amount):            the raw ledger figure
     *  - sum(amount - paid):     the CURRENT report formula (applied uniformly)
     *  - sum(amount + paid):     the alternate formula (for comparison only)
     */
    private function diagnoseReconciliation($supplier, $storeId, $toDate)
    {
        $rawLedger = DB::table('supplier_outstanding')
            ->where('supplier_id', $supplier->id)
            ->where('store_id', $storeId)
            ->where('status', 1)
            ->whereNull('deleted_at')
            ->where('invoice_date', '<=', $toDate)
            ->sum('amount');

        $rows = DB::table('supplier_outstanding')
            ->where('supplier_id', $supplier->id)
            ->where('store_id', $storeId)
            ->where('status', 1)
            ->whereNull('deleted_at')
            ->where('invoice_date', '<=', $toDate)
            ->select('invoice_type', 'amount', 'paid')
            ->get()
            ->groupBy('invoice_type');

        $byType = [];
        $buggyOutstanding = 0;

        foreach ($rows as $type => $group) {
            $sumAmount        = $group->sum('amount');
            $sumPaid          = $group->sum('paid');
            $sumAmountMinusPaid = $group->sum(fn($r) => (float)$r->amount - (float)$r->paid);
            $sumAmountPlusPaid  = $group->sum(fn($r) => (float)$r->amount + (float)$r->paid);

            $buggyForType = $group->sum(function ($r) {
                $remaining = (float)$r->amount - (float)$r->paid;
                return round(abs($remaining), 2) > 0.01 ? $remaining : 0;
            });
            $buggyOutstanding += $buggyForType;

            $byType[] = [
                'type'                 => $type,
                'count'                => $group->count(),
                'sum_amount'           => $sumAmount,
                'sum_paid'             => $sumPaid,
                'sum_amount_minus_paid'=> $sumAmountMinusPaid,
                'sum_amount_plus_paid' => $sumAmountPlusPaid,
                'buggy_contribution'   => $buggyForType,
            ];
        }

        // EXPECTED STRUCTURAL OFFSET — see recalcPaymentRowsPaid() in
        // supplier:rebuild-allocations: a gross-formula Payment funding a
        // positive-amount row double-counts that allocation in sum(paid).
        $paymentGrossAmounts = DB::table('supplier_outstanding')
            ->where('supplier_id', $supplier->id)
            ->where('store_id', $storeId)
            ->where('status', 1)
            ->whereNull('deleted_at')
            ->where('invoice_type', 'Payment')
            ->pluck('amount', 'master_id');

        $creditTypeRowIds = DB::table('supplier_outstanding')
            ->where('supplier_id', $supplier->id)
            ->where('store_id', $storeId)
            ->where('status', 1)
            ->whereNull('deleted_at')
            ->where('invoice_type', '!=', 'Payment')
            ->where('amount', '>', 0)
            ->pluck('id');

        $expectedOffset = 0;
        if ($creditTypeRowIds->isNotEmpty() && $paymentGrossAmounts->isNotEmpty()) {
            $byPayment = DB::table('accounts_payment_allocation as apa')
                ->whereIn('apa.accounts_payment_id', $paymentGrossAmounts->keys())
                ->whereIn('apa.transaction_id', $creditTypeRowIds)
                ->whereNull('apa.deleted_at')
                ->selectRaw('apa.accounts_payment_id, SUM(apa.paid_amount) as credit_paid')
                ->groupBy('apa.accounts_payment_id')
                ->get();

            $allGross = DB::table('accounts_payment_allocation as apa')
                ->whereIn('apa.accounts_payment_id', $byPayment->pluck('accounts_payment_id'))
                ->where('apa.funding_source_type', 'accounts_payment')
                ->whereNull('apa.deleted_at')
                ->selectRaw('apa.accounts_payment_id, SUM(ABS(apa.paid_amount)) as gross_out')
                ->groupBy('apa.accounts_payment_id')
                ->get()
                ->keyBy('accounts_payment_id');

            foreach ($byPayment as $bp) {
                $amount = abs((float) ($paymentGrossAmounts->get($bp->accounts_payment_id) ?? 0));
                $gross  = (float) ($allGross->get($bp->accounts_payment_id)->gross_out ?? 0);
                if ($gross <= $amount + 0.01) {
                    $expectedOffset += 2 * (float) $bp->credit_paid;
                }
            }
        }

        // POST-DATED PAYMENTS (PDC): a Payment row dated after $toDate is
        // left out of this as-of reconciliation, but the invoices it already
        // settles (dated on/before $toDate) still carry that `paid`. That
        // shows up as a gap equal to the signed sum of those allocations --
        // expected, not an error (confirmed on ACE Plastic PM7262 -> PI3833,
        // payment dated 2026-10-26).
        $pdcOffset = (float) DB::table('accounts_payment_allocation as apa')
            ->join('supplier_outstanding as pay', function ($j) {
                $j->on('pay.master_id', '=', 'apa.accounts_payment_id')
                  ->where('pay.invoice_type', '=', 'Payment');
            })
            ->join('supplier_outstanding as inv', 'inv.id', '=', 'apa.transaction_id')
            ->where('pay.supplier_id', $supplier->id)
            ->where('pay.store_id', $storeId)
            ->where('pay.status', 1)->whereNull('pay.deleted_at')
            ->where('pay.invoice_date', '>', $toDate)
            ->where('inv.supplier_id', $supplier->id)
            ->where('inv.status', 1)->whereNull('inv.deleted_at')
            ->where('inv.invoice_date', '<=', $toDate)
            ->whereNull('apa.deleted_at')
            ->sum('apa.paid_amount');

        return (object) [
            'raw_ledger'        => (float) $rawLedger,
            'buggy_outstanding' => $buggyOutstanding,
            'by_type'           => $byType,
            'expected_offset'   => round($expectedOffset, 2),
            'pdc_offset'        => round($pdcOffset, 2),
        ];
    }

    /**
     * A payment settling an invoice dated AFTER the payment: MINOR (<= 30
     * days, usually a PDC-style date-label quirk, e.g. NJM's PM0065/PI0032)
     * vs SIGNIFICANT (> 30 days, the kind of gap that indicated genuine
     * misallocation, e.g. NAGARA STEEL's 7-month gaps).
     */
    private function diagnoseTemporalViolations($supplier, $storeId)
    {
        $rows = DB::table('accounts_payment_allocation as apa')
            ->join('accounts_payment as ap', 'ap.id', '=', 'apa.accounts_payment_id')
            ->join('supplier_outstanding as so', 'so.id', '=', 'apa.transaction_id')
            ->where('ap.gl_id', $supplier->id)
            ->where('ap.store_id', $storeId)
            ->where('ap.account_type', 'Supplier')
            ->where('ap.status', 2)
            ->whereNull('ap.deleted_at')
            ->whereNull('apa.deleted_at')
            ->where('so.status', 1)
            ->whereNull('so.deleted_at')
            ->whereColumn('ap.in_date', '<', 'so.invoice_date')
            ->select(
                'apa.id as apa_id', 'ap.voucher_no', 'ap.in_date as payment_date',
                'so.id as so_id', 'so.invoice_no', 'so.invoice_date', 'so.invoice_type',
                'apa.paid_amount'
            )
            ->orderBy('so.invoice_date')
            ->get();

        return $rows->map(function ($r) {
            $r->gap_days = (int) ((strtotime($r->invoice_date) - strtotime($r->payment_date)) / 86400);
            $r->severity = $r->gap_days > 30 ? 'SIGNIFICANT' : 'minor';
            return $r;
        });
    }

    /**
     * Only 'rebuild'-tagged Payment-to-Payment rows are anomalous — user
     * 'system' sweeps of unused capacity (e.g. PM1350->PM6819) are a valid
     * app feature.
     */
    private function diagnosePaymentToPaymentAllocations($supplier, $storeId)
    {
        return collect(DB::table('accounts_payment_allocation as apa')
            ->join('supplier_outstanding as target_so', 'target_so.id', '=', 'apa.transaction_id')
            ->join('accounts_payment as paying_ap', 'paying_ap.id', '=', 'apa.accounts_payment_id')
            ->leftJoin('accounts_payment as target_ap', 'target_ap.id', '=', 'target_so.master_id')
            ->where('target_so.supplier_id', $supplier->id)
            ->where('target_so.store_id', $storeId)
            ->where('target_so.invoice_type', 'Payment')
            ->where('paying_ap.account_type', 'Supplier')
            ->where('paying_ap.status', 2)
            ->where('apa.allocation_source', 'rebuild')
            ->whereNull('paying_ap.deleted_at')
            ->whereNull('apa.deleted_at')
            ->select(
                'apa.id as apa_id', 'apa.transaction_id',
                'target_so.invoice_no as target_voucher_no',
                'apa.accounts_payment_id', 'paying_ap.voucher_no as paying_voucher_no',
                'apa.paid_amount',
                'target_ap.status as target_ap_status',
                'target_so.status as target_so_status'
            )
            ->get());
    }

    /**
     * Traces every accounts_payment-funded allocation on this supplier's
     * non-Payment rows back to its accounts_payment record, and checks it is
     * linked back (via master_id) to a 'Payment' row for THIS supplier.
     * Credit-funded allocations (accounts_payment_id=0) are excluded by the
     * INNER JOIN automatically.
     */
    private function diagnoseAllocationSourceMismatch($supplier, $storeId)
    {
        $targetRowIds = DB::table('supplier_outstanding')
            ->where('supplier_id', $supplier->id)
            ->where('store_id', $storeId)
            ->where('status', 1)
            ->whereNull('deleted_at')
            ->where('invoice_type', '!=', 'Payment')
            ->pluck('id');

        if ($targetRowIds->isEmpty()) return collect();

        $allocations = DB::table('accounts_payment_allocation as apa')
            ->join('accounts_payment as ap', 'ap.id', '=', 'apa.accounts_payment_id')
            ->where('ap.status', 2)
            ->where('ap.account_type', 'Supplier')
            ->whereNull('ap.deleted_at')
            ->whereNull('apa.deleted_at')
            ->whereIn('apa.transaction_id', $targetRowIds)
            ->select('apa.id as apa_id', 'apa.transaction_id', 'apa.paid_amount',
                      'ap.id as ap_id', 'ap.store_id as ap_store_id', 'ap.voucher_no')
            ->get();

        if ($allocations->isEmpty()) return collect();

        $linkedApIds = DB::table('supplier_outstanding')
            ->where('supplier_id', $supplier->id)
            ->where('invoice_type', 'Payment')
            ->where('status', 1)
            ->whereNull('deleted_at')
            ->pluck('master_id')
            ->flip();

        $orphans = $allocations
            ->filter(fn($a) => !$linkedApIds->has($a->ap_id))
            ->values();

        if ($orphans->isEmpty()) return $orphans;

        $apIds = $orphans->pluck('ap_id')->unique();

        $actualOwners = DB::table('supplier_outstanding as so')
            ->join('suppliers as s', 's.id', '=', 'so.supplier_id')
            ->whereIn('so.master_id', $apIds)
            ->where('so.invoice_type', 'Payment')
            ->select('so.master_id as ap_id', 'so.supplier_id', 's.name as supplier_name',
                      'so.status', 'so.deleted_at')
            ->get()
            ->groupBy('ap_id');

        return $orphans->map(function ($a) use ($actualOwners) {
            $owners = $actualOwners->get($a->ap_id, collect());
            $a->actual_owner = $owners->isEmpty()
                ? 'NO supplier_outstanding Payment row exists for this ap.id at all (any supplier, active or deleted)'
                : $owners->map(fn($o) => "{$o->supplier_name} (id={$o->supplier_id}, status={$o->status}, deleted_at="
                    . ($o->deleted_at ?? 'null') . ')')->implode('; ');
            return $a;
        });
    }

    private function diagnoseSignMismatches($supplier, $storeId)
    {
        return collect(DB::select("
            SELECT apa.id as apa_id, so.id as so_id, so.invoice_no, so.amount, apa.paid_amount
            FROM accounts_payment_allocation apa
            JOIN supplier_outstanding so ON so.id = apa.transaction_id
            JOIN accounts_payment ap ON ap.id = apa.accounts_payment_id
                AND ap.status = 2 AND ap.deleted_at IS NULL AND ap.account_type = 'Supplier'
            WHERE apa.deleted_at IS NULL
            AND so.deleted_at IS NULL AND so.status = 1
            AND SIGN(so.amount) != SIGN(apa.paid_amount)
            AND ap.store_id = ?
            AND so.supplier_id = ?
        ", [$storeId, $supplier->id]));
    }
}
