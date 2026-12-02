<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class RebuildSupplierAllocations extends Command
{
    /**
     * CREDIT-TYPE FUNDING (v2, Aug 2026): DebitNote, purchase_return, and
     * CreditNote are independent funding sources — same conceptual role as
     * a Payment (real cash) — that retire purchase debt in date order,
     * alongside Payments, via buildCreditFundingRows(). This was tried
     * once before and briefly retired; both the original version and the
     * retirement were each half-right, and this is the merge of both
     * findings:
     *
     * ORIGINAL FINDING (confirmed on supplier 37): a DebitNote/
     * purchase_return/CreditNote sitting in the INVOICE queue lets real
     * cash get spent "paying off" a credit document instead of real debt —
     * stranding both the cash and the credit's own value. Fix: pull these
     * types OUT of the invoice queue and into their own funding queue.
     *
     * RETIREMENT FINDING (confirmed on PM6488, same supplier): the live
     * app ALSO settles a return/note directly, netted in the SAME batch as
     * real invoices, under one real accounts_payment_id (mixed-sign
     * allocations, funding_source_type='accounts_payment' throughout —
     * e.g. apa ids 5642-5653, PR0140/PR0146 netted against PM6488's
     * invoices). The original buildCreditFundingRows()'s "already
     * consumed" check only looked for funding_source_id-keyed consumption
     * (its own rebuild-assigned allocations) and never checked whether the
     * document had ALREADY been consumed the PM6488 way — so PR0140/PR0146
     * got double-spent: once for real inside PM6488, once again by the
     * rebuild against unrelated invoices (apa ids 8502/8503, ap_id=0).
     *
     * THE ACTUAL FIX (this version): keep credit types in their own
     * funding queue (original finding stands), but make "already consumed"
     * check BOTH directions — (1) funding_source_type=<this type>,
     * funding_source_id=<this doc's own id> (rebuild-assigned consumption,
     * as before), AND (2) transaction_id=<this doc's own so.id>,
     * funding_source_type='accounts_payment' (already netted inside a real
     * receipt, PM6488-style). A document consumed either way is excluded
     * from available funding capacity.
     *
     * Allocations funded via buildCreditFundingRows() are tagged
     * accounts_payment_allocation.funding_source_type = the invoice_type
     * string (not 'accounts_payment'), funding_source_id = the source
     * table's own id (supplier_debit_note.id / purchase_return.id /
     * supplier_credit_note.id) — NOT accounts_payment.id, since none of
     * these have a real accounts_payment row. accounts_payment_id is
     * stored as 0 for these rows for backward compat with the NOT NULL
     * column.
     *
     * debit_note/credit_note query supplier_debit_note/supplier_credit_note
     * directly (split from the old shared customer+supplier tables;
     * type='Supplier' kept as defensive redundancy). purchase_return was
     * never shared.
     *
     * Only allocation_source='rebuild' rows are subject to being
     * wiped/reassigned by --full-reset-rebuild; allocation_source='system'
     * rows (e.g. PM6488's own history) are always preserved untouched.
     *
     * NOTE: fixMissingPayments(), fixPaymentToPaymentAllocations(),
     * fixPaymentPaid(), inspectAllocations()/printAllocationRows() still
     * assume accounts_payment is the only funding source and have NOT been
     * extended here — see diagnoseAllocationSourceMismatch() for the
     * pattern to follow if those need to cover credit-funded allocations.
     *
     * CONFIRMED FIX (2026-09-29): 'DebitNote' REMOVED from this list.
     * Confirmed directly by the store owner: a Supplier Debit Note
     * increases what we owe the supplier (it's a claim they have against
     * us) and is settled the same way a purchase invoice is -- paid down
     * over time by a real future Payment via ordinary FIFO. It is NEVER
     * itself spent as capacity to fund/reduce a DIFFERENT invoice, unlike
     * purchase_return and CreditNote (which genuinely are "we have credit,
     * spend it against whatever we owe"). Putting DebitNote in this list
     * was built on top of the OLD (confirmed wrong) sign convention, where
     * a Debit Note's amount was stored positive -- the SAME direction as a
     * purchase_return/CreditNote -- making it look like spendable capacity
     * when it structurally never was. Since DebitNoteSupplierController and
     * SupplierInvoiceOutstanding::create_debit_note() were fixed to store a
     * NEGATIVE amount (2026-09-29, matching "debit note credits supplier"),
     * a DebitNote row now simply flows through the ordinary invoice queue
     * in processSupplier() like any other purchase-type debt -- no special
     * handling needed once it's out of this list.
     *
     * IMPORTANT EXCEPTION: PartyOffsetController::applyConfirm() ALSO
     * creates a supplier_outstanding row with invoice_type='DebitNote' (its
     * own AP-side settlement leg of a supplier/customer balance offset) --
     * but with the OPPOSITE, pre-fix semantics: positive amount, fully
     * self-settled at creation (paid=amount immediately), functioning
     * exactly like the old "spendable capacity" case this fix just removed
     * for real Debit Notes. PartyOffsetController.php and any historical
     * rows it created (e.g. OFF0001) are being migrated to their own
     * invoice_type='PartyOffset' / funding_source_type='PartyOffset' (see
     * PartyOffsetController.php's own patch notes) specifically so this
     * class never again has to tell "real Debit Note" and "PartyOffset
     * settlement" apart by anything other than invoice_type itself.
     * 'PartyOffset' is deliberately NOT added to CREDIT_FUNDING_TYPES below
     * (it's a one-time, fully-consumed settlement, not reusable capacity)
     * but IS recognized alongside CREDIT_FUNDING_TYPES wherever this class
     * checks "does a confirmed non-cash allocation already cover this" --
     * see processSupplier()'s $existingAllocations, sumPaidForTransaction(),
     * and diagnoseInvoiceRows() below, each of which now also treats
     * funding_source_type='PartyOffset' as a valid, already-applied
     * allocation (so a real invoice PartyOffset settled is never
     * double-allocated against by a later real Payment), while a
     * 'PartyOffset'-type supplier_outstanding row itself is excluded
     * entirely from both the invoice and funding queues (see
     * NON_FIFO_TYPES below) since there's nothing left for FIFO to do with
     * it -- it was fully resolved the moment it was created.
     */
    private const CREDIT_FUNDING_TYPES = ['purchase_return', 'CreditNote'];

    /**
     * Allocation-source strings that count as "already applied" wherever
     * this class checks how much of an invoice/Payment has been covered by
     * something other than a real accounts_payment row, WITHOUT being
     * themselves spendable/reusable capacity the way CREDIT_FUNDING_TYPES
     * is. Currently just 'PartyOffset' -- see the CREDIT_FUNDING_TYPES doc
     * comment above for the full reasoning.
     */
    private const OTHER_APPLIED_SOURCES = ['PartyOffset'];

    /**
     * supplier_outstanding.invoice_type values that never participate in
     * FIFO at all -- neither as something needing to be paid (the invoice
     * queue) nor as something that pays down other things (the funding
     * queue, CREDIT_FUNDING_TYPES). A PartyOffset settlement row is fully
     * resolved (paid=amount) the instant it's created and should never be
     * touched again by rebuild/recompute logic.
     */
    private const NON_FIFO_TYPES = ['PartyOffset'];

    protected $signature = 'supplier:rebuild-allocations
                            {--supplier_id= : Specific supplier ID (optional, runs all if not given)}
                            {--store_id=16 : Store ID}
                            {--dry-run : Preview without saving}
                            {--diagnose : READ-ONLY. Report paid/allocation mismatches; does not rebuild or write anything}
                            {--missing-payments-only : Used with --diagnose. Show ONLY the confirmed "orphaned allocation, no ledger row at all" check — skips the separate sign/paid-mismatch/reconciliation checks, which surface a different (duplicate-allocation) pattern not yet addressed}
                            {--tolerance=0.01 : Used with --diagnose. Amount difference to treat as a real mismatch}
                            {--to_date= : Used with --diagnose. Cutoff date for the ledger-vs-outstanding reconciliation check (default: today)}
                            {--fix-missing-payments : Preview (or, with --apply, insert) the missing supplier_outstanding "Payment" row for allocations whose accounts_payment record has no ledger row at all. Does NOT touch cross-supplier misallocations — those need manual review.}
                            {--apply : Used with --fix-missing-payments / --fix-payment-to-payment / --full-reset-rebuild. Actually perform the write. Without this flag, these modes only preview.}
                            {--inspect-payment= : READ-ONLY. Dump every raw accounts_payment_allocation row tied to this ap.id, to inspect the duplicate-allocation pattern directly.}
                            {--inspect-invoice= : READ-ONLY. Dump every raw accounts_payment_allocation row tied to this supplier_outstanding.id (invoice/so.id), same purpose as --inspect-payment but from the invoice side.}
                            {--fix-payment-to-payment : Confirmed root cause from an earlier rebuild bug: a payment allocated against another Payment row instead of a real invoice. Deletes ALL allocation rows for the affected paying ap.id, recalculates paid on any invoice that loses coverage, then re-runs the FIFO rebuild for that supplier so the freed funds get correctly reallocated. Preview by default — pass --apply to write.}
                            {--full-reset-rebuild : REQUIRES --supplier_id (single supplier only, for safety). Wipes ALL existing allocations and resets paid=0 on every non-Payment row for this supplier, then rebuilds strictly oldest-first from scratch. Use when historical allocations were made before a type (e.g. Balance) was ever in FIFO scope, so old money is stuck on newer invoices ahead of older unpaid ones. Preview by default — pass --apply to write.}
                            {--trace-fifo : READ-ONLY. Prints the CURRENT invoice queue and payment queue (as processSupplier() would build them right now, in the exact order it walks them) plus a step-by-step simulation of the two-pointer matching, so a stall/leftover can be seen directly instead of inferred. REQUIRES --supplier_id.}
                            {--fix-payment-paid : Sets a Payment row\'s paid to equal its amount, ONLY when that is unambiguous: exactly ONE live allocation exists, it matches the payment\'s amount within tolerance, and there is no round_off/is_advance on the accounts_payment record. Skips (and lists) anything with more than one allocation, a round-off/advance, or a mismatch — those need manual review, per the confirmed rule that paid should equal amount unless round-off/advance applies. Preview by default — pass --apply to write.}
                            {--order-by=created_at : Used by the live rebuild, --full-reset-rebuild, and --trace-fifo. FIFO queue ordering, DEFAULT "created_at" (created_at order, with id as tiebreak since some records never got created_at populated — confirmed the most reliable option across suppliers checked so far, e.g. PIMCO/53, since it reflects true entry time directly). Other options: "id" (insertion order — was correct on NJM/82 where invoice_date is backdated/PDC-style but created_at wasn\'t reliably tracked either) or "date" (invoice_date order). Always worth a --trace-fifo check under more than one option for a new supplier, since none is universally right.}';

    protected $description = 'Rebuild supplier payment allocations using FIFO method (or --diagnose to report mismatches, --fix-missing-payments to backfill missing ledger rows, --fix-payment-to-payment to correct payment-to-payment misallocations, --full-reset-rebuild to fully re-run FIFO from scratch for one supplier, --trace-fifo to step through the matching logic, --fix-payment-paid to stamp paid on unambiguous single-allocation payments, --inspect-payment/--inspect-invoice to dump raw allocation rows)';

    public function handle()
    {
        $storeId    = $this->option('store_id');
        $supplierId = $this->option('supplier_id');
        $dryRun     = $this->option('dry-run');
        $orderBy    = in_array($this->option('order-by'), ['id', 'date']) ? $this->option('order-by') : 'created_at';

        if ($this->option('diagnose')) {
            $toDate = $this->option('to_date') ?: date('Y-m-d');
            return $this->runDiagnostics($storeId, $supplierId, (float) $this->option('tolerance'), $toDate, (bool) $this->option('missing-payments-only'));
        }

        if ($this->option('fix-missing-payments')) {
            return $this->fixMissingPayments($storeId, $supplierId, (bool) $this->option('apply'));
        }

        if ($this->option('inspect-payment')) {
            return $this->inspectAllocations('accounts_payment_id', (int) $this->option('inspect-payment'));
        }

        if ($this->option('inspect-invoice')) {
            return $this->inspectAllocations('transaction_id', (int) $this->option('inspect-invoice'));
        }

        if ($this->option('fix-payment-to-payment')) {
            return $this->fixPaymentToPaymentAllocations($storeId, $supplierId, (bool) $this->option('apply'));
        }

        if ($this->option('full-reset-rebuild')) {
            return $this->fullResetRebuild($storeId, $supplierId, (bool) $this->option('apply'), $orderBy);
        }

        if ($this->option('trace-fifo')) {
            return $this->traceFifo($storeId, $supplierId, $orderBy);
        }

        if ($this->option('fix-payment-paid')) {
            return $this->fixPaymentPaid($storeId, $supplierId, (bool) $this->option('apply'), (float) $this->option('tolerance'));
        }

        $this->info($dryRun ? '--- DRY RUN ---' : '--- LIVE RUN ---');
        $this->info("order-by: {$orderBy}");

        // Get suppliers to process
        $query = DB::table('suppliers')->where('store_id', $storeId)->where('status', 1);
        if ($supplierId) $query->where('id', $supplierId);
        $suppliers = $query->get();

        $totalAllocations = 0;
        $totalAmount      = 0;

        foreach ($suppliers as $supplier) {
            $result = $this->processSupplier($supplier, $storeId, $dryRun, $orderBy);
            $totalAllocations += $result['allocations'];
            $totalAmount      += $result['amount'];
        }

        // ✅ Fix wrong-sign allocations (paid_amount sign must match invoice amount sign)
        if (!$dryRun) {
            $this->info('Fixing allocation sign mismatches...');

            // accounts_payment (ap) is the master record for supplier_id/store_id —
            // scope the fix there so a targeted --supplier_id run doesn't touch
            // every other supplier/store in the system.
            $sql = "
                UPDATE accounts_payment_allocation apa
                JOIN supplier_outstanding so ON so.id = apa.transaction_id
                JOIN accounts_payment ap ON ap.id = apa.accounts_payment_id
                    AND ap.status = 2 AND ap.deleted_at IS NULL AND ap.account_type = 'Supplier'
                SET apa.paid_amount  = -apa.paid_amount,
                    apa.doc_amount   = -apa.doc_amount,
                    apa.local_amount = -apa.local_amount
                WHERE apa.deleted_at IS NULL
                AND so.deleted_at IS NULL AND so.status = 1
                AND SIGN(so.amount) != SIGN(apa.paid_amount)
                AND ap.store_id = ?
            ";
            $bindings = [$storeId];

            if ($supplierId) {
                // accounts_payment has no supplier_id column — so (supplier_outstanding,
                // already joined via apa.transaction_id) is the reliable link to the supplier.
                $sql .= " AND so.supplier_id = ?";
                $bindings[] = $supplierId;
            }

            DB::statement($sql, $bindings);
            $this->info('Sign fix complete.');
        }

        // ✅ Recalculate paid for all invoice rows from allocations
        if (!$dryRun) {
            $this->info('Recalculating paid column from allocations...');
            // Regular invoice-type rows (funded BY something — Payment or a
            // credit-type source): paid = SUM(paid_amount) keyed on
            // transaction_id, funding-source-aware (see sumPaidForTransaction()).
            $rows = DB::table('supplier_outstanding')
                ->where('store_id', $storeId)
                ->where('status', 1)
                ->whereNull('deleted_at')
                ->whereNotIn('invoice_type', array_merge(['Payment'], self::CREDIT_FUNDING_TYPES, self::NON_FIFO_TYPES))
                ->when($supplierId, fn($q) => $q->where('supplier_id', $supplierId))
                ->pluck('id');

            $updated = 0;
            foreach ($rows as $id) {
                $totalPaid = $this->sumPaidForTransaction($id, $storeId);
                DB::table('supplier_outstanding')
                    ->where('id', $id)
                    ->update(['paid' => $totalPaid ?? 0]);
                $updated++;
            }
            $this->info("Paid column updated for {$updated} rows.");

            // Credit-type rows (DebitNote/purchase_return/CreditNote): paid
            // means capacity CONSUMED, checked bidirectionally — see
            // buildCreditFundingRows()'s doc comment.
            $creditRows = DB::table('supplier_outstanding')
                ->where('store_id', $storeId)
                ->where('status', 1)
                ->whereNull('deleted_at')
                ->whereIn('invoice_type', self::CREDIT_FUNDING_TYPES)
                ->when($supplierId, fn($q) => $q->where('supplier_id', $supplierId))
                ->select('id', 'invoice_type', 'master_id')
                ->get();

            if ($creditRows->isNotEmpty()) {
                $consumedAsFunder = DB::table('accounts_payment_allocation as apa')
                    ->whereIn('apa.funding_source_type', self::CREDIT_FUNDING_TYPES)
                    ->whereNull('apa.deleted_at')
                    ->selectRaw('apa.funding_source_type, apa.funding_source_id, SUM(ABS(apa.paid_amount)) as consumed')
                    ->groupBy('apa.funding_source_type', 'apa.funding_source_id')
                    ->get()
                    ->keyBy(fn($r) => $r->funding_source_type . ':' . $r->funding_source_id);

                $consumedAsInvoice = DB::table('accounts_payment_allocation as apa')
                    ->join('accounts_payment as ap', 'ap.id', '=', 'apa.accounts_payment_id')
                    ->whereIn('apa.transaction_id', $creditRows->pluck('id'))
                    ->where('apa.funding_source_type', 'accounts_payment')
                    ->where('ap.status', 2)
                    ->where('ap.account_type', 'Supplier')
                    ->whereNull('ap.deleted_at')
                    ->whereNull('apa.deleted_at')
                    ->selectRaw('apa.transaction_id, SUM(ABS(apa.paid_amount)) as consumed')
                    ->groupBy('apa.transaction_id')
                    ->get()
                    ->keyBy('transaction_id');

                foreach ($creditRows as $cr) {
                    $key      = $cr->invoice_type . ':' . $cr->master_id;
                    $consumed = ($consumedAsFunder->get($key)->consumed ?? 0)
                              + ($consumedAsInvoice->get($cr->id)->consumed ?? 0);
                    DB::table('supplier_outstanding')->where('id', $cr->id)->update(['paid' => $consumed]);
                    $updated++;
                }
                $this->info("Credit-funding rows (DebitNote/purchase_return/CreditNote) updated: {$creditRows->count()}.");
            }

            $this->info('Stamping paid=amount on Payment rows fully consumed by their allocations (including is_advance=1 when consumption is exact)...');
            $totalStamped = 0;
            foreach ($suppliers as $supplier) {
                $stamped = $this->stampFullyConsumedPaymentPaid($supplier, $storeId);
                $totalStamped += $stamped->count();
            }
            $this->info("Payment rows stamped: {$totalStamped}.");
        }

        $this->info("Done. Total allocations: {$totalAllocations}, Total amount: " . number_format($totalAmount, 2));
    }

    private function processSupplier($supplier, $storeId, $dryRun, $orderBy = 'created_at'): array
    {
        // ── 1. Get all invoice/return/CN/Balance/etc rows ordered by date (FIFO) ──
        // Was previously hardcoded to ['purchase', 'purchase_return', 'CreditNote'],
        // which silently excluded any other real (non-Payment) transaction type —
        // confirmed missing 'Balance' rows (and would equally miss 'DebitNote' or
        // any future type) from ever being matched against available payments,
        // regardless of how much payment capacity existed. Widened to match every
        // non-Payment type, mirroring the same fix already applied to the
        // read-only --diagnose checks (see diagnoseInvoiceRows()).
        //
        // Ordering is configurable ($orderBy): 'id' (default) uses insertion
        // order — confirmed correct on NJM/82 where invoice_date on payment
        // rows can be backdated (PDC-style) but id reliably reflects true
        // chronology. 'date' uses invoice_date — confirmed correct on
        // PIMCO/53, where OLD opening-balance invoices were entered LATE
        // (high id, early date), so id order would wrongly push them to the
        // back of the queue. There is no single default that's right for
        // every supplier — check --trace-fifo under both before choosing.
        $sortColumn = match ($orderBy) {
            'date'       => 'so.invoice_date',
            'created_at' => 'so.created_at',
            default      => 'so.id',
        };
        // Credit-type rows (DebitNote/purchase_return/CreditNote) are now
        // FUNDING sources (see CREDIT_FUNDING_TYPES note above), not invoices
        // needing to be funded — excluded here, added to the payment queue below.
        $invoices = DB::table('supplier_outstanding as so')
            ->where('so.supplier_id', $supplier->id)
            ->where('so.store_id', $storeId)
            ->where('so.status', 1)           // 1=active, 0=cancelled
            ->whereNull('so.deleted_at')      // not soft-deleted
            ->whereNotIn('so.invoice_type', array_merge(['Payment'], self::CREDIT_FUNDING_TYPES, self::NON_FIFO_TYPES))
            ->orderBy($sortColumn)
            ->when(in_array($orderBy, ['date', 'created_at']), fn($q) => $q->orderBy('so.id'))
            ->select('so.id', 'so.invoice_no', 'so.invoice_date', 'so.amount')
            ->get();

        if ($invoices->isEmpty()) return ['allocations' => 0, 'amount' => 0];

        // ── 2. Get existing allocations per invoice (already allocated) ───
        // Funding-source-aware: an invoice can now be funded either by a real
        // accounts_payment (Payment) row OR by a credit-type funding row
        // (DebitNote/purchase_return/CreditNote — funding_source_type set,
        // accounts_payment_id=0). Plain join on accounts_payment_id would
        // silently drop credit-funded allocations, overstating outstanding
        // and causing duplicate/over allocation on rebuild.
        $existingAllocations = DB::table('accounts_payment_allocation as apa')
            ->leftJoin('accounts_payment as ap', 'ap.id', '=', 'apa.accounts_payment_id')
            ->whereNull('apa.deleted_at')     // allocation not soft-deleted
            ->whereIn('apa.transaction_id', $invoices->pluck('id'))
            ->where(function ($q) use ($storeId) {
                $q->where(fn($q2) => $q2->where('apa.funding_source_type', 'accounts_payment')
                        ->where('ap.store_id', $storeId)
                        ->where('ap.account_type', 'Supplier')
                        ->where('ap.status', 2)
                        ->whereNull('ap.deleted_at'))
                  ->orWhereIn('apa.funding_source_type', array_merge(self::CREDIT_FUNDING_TYPES, self::OTHER_APPLIED_SOURCES));
            })
            ->selectRaw('apa.transaction_id, SUM(apa.paid_amount) as total_allocated')
            ->groupBy('apa.transaction_id')
            ->get()
            ->keyBy('transaction_id');

        // Build invoice outstanding balances (what still needs to be paid)
        $invoiceBalances = [];
        foreach ($invoices as $inv) {
            $allocated      = $existingAllocations->get($inv->id);
            $alreadyPaid    = $allocated ? abs((float) $allocated->total_allocated) : 0;
            // Outstanding = ABS(amount) - ABS(already_allocated) — always positive
            $outstanding    = round(abs($inv->amount) - $alreadyPaid, 2);
            if ($outstanding > 0.01) {
                $invoiceBalances[] = [
                    'id'           => $inv->id,
                    'invoice_no'   => $inv->invoice_no,
                    'invoice_date' => $inv->invoice_date,
                    'amount'       => (float) $inv->amount,
                    'outstanding'  => $outstanding, // always positive
                ];
            }
        }

        if (empty($invoiceBalances)) return ['allocations' => 0, 'amount' => 0];

        // ── 3. Get all payments ordered by date (FIFO) ───────────────────
        // CHANGED (confirmed wrong on Zurich International/69): previously
        // ALL is_advance=1 payments were tried as a hard block BEFORE every
        // non-advance payment, regardless of actual date — so a chronologically
        // LATER advance (e.g. PM5497, 2026-05-19) could consume invoice need
        // ahead of an EARLIER real payment (PM0254/255/256, 2025-06-13),
        // leaving the older real payment sitting with a leftover balance
        // while a newer advance shows as allocated — backwards from the true
        // timeline. Now sorted purely chronologically by $sortColumn across
        // BOTH advance and non-advance together — the two-pointer FIFO match
        // then naturally gives an advance priority over later payments only
        // when it's genuinely chronologically earlier (i.e. any pending debt
        // dated before the advance gets claimed by whichever payment — advance
        // or not — comes first; otherwise the advance simply lands in its own
        // normal date slot funding whatever's next). is_advance is still
        // fetched/carried through for display and for other diagnostics, just
        // no longer used to reorder the queue.
        $payments = DB::table('supplier_outstanding as so')
            ->join('accounts_payment as ap', function($j) use ($storeId) {
                $j->on('ap.voucher_no', '=', 'so.invoice_no')
                  ->where('ap.store_id', $storeId)
                  ->where('ap.account_type', 'Supplier')
                  ->where('ap.status', 2)     // 2=confirmed
                  ->whereNull('ap.deleted_at'); // not soft-deleted
            })
            ->where('so.supplier_id', $supplier->id)
            ->where('so.store_id', $storeId)
            ->where('so.status', 1)           // 1=active, 0=cancelled
            ->whereNull('so.deleted_at')      // not soft-deleted
            ->where('so.invoice_type', 'Payment')
            // Sort column configurable — see note above the invoice queue query.
            ->orderBy($sortColumn)
            ->when(in_array($orderBy, ['date', 'created_at']), fn($q) => $q->orderBy('so.id'))
            ->select('so.id as so_id', 'so.invoice_no', 'so.invoice_date', 'so.created_at',
                     'so.amount', 'ap.id as ap_id', 'ap.round_off', 'ap.is_advance')
            ->get();

        // NOTE: no early-return here even if $payments is empty — a supplier
        // can have credit-funding capacity (DebitNote/purchase_return/
        // CreditNote) with zero real cash Payments, and that capacity should
        // still be usable. See CREDIT_FUNDING_TYPES note.

        // Build payment available balances (deduct already allocated amounts)
        $paymentIds = collect($payments)->pluck('ap_id')->toArray();

        // Get existing outgoing allocations FROM each payment.
        // CORRECTED (was previously SUM(paid_amount) signed, then abs() of
        // the net — that was wrong, confirmed concretely on Dollar Rent A Car
        // supplier 37's PM5915: a legitimate purchase_return (PR0140, +2,677.50)
        // allocated alongside negative purchase invoices got NETTED against
        // them by the signed-sum formula, making a fully-consumed payment
        // look like it had 5,355.00 (= 2x the return) of phantom leftover
        // capacity. processSupplier()'s OWN matching logic always treats
        // invoiceNeed/paymentAvailable as positive magnitudes regardless of
        // sign (`abs($inv->amount) - alreadyPaid`), meaning settling a credit-
        // type row (return/CreditNote/DebitNote) consumes payment capacity
        // in the SAME direction as settling a debt invoice — so the correct
        // measure of "already consumed" is SUM(ABS(paid_amount)), matching
        // that same logic, not a signed net.
        // The earlier signed-sum change was motivated by the AirBall/PM2041
        // case, but that was actually a payment-to-payment MISALLOCATION bug
        // (PM2041 wrongly pointing at PM2040), not a formula problem — it now
        // has its own dedicated detector (diagnosePaymentToPaymentAllocations())
        // and doesn't need a formula workaround that breaks legitimate cases.
        $existingPaymentAllocations = DB::table('accounts_payment_allocation as apa')
            ->whereIn('apa.accounts_payment_id', $paymentIds)
            ->whereNull('apa.deleted_at')
            ->selectRaw('apa.accounts_payment_id, SUM(ABS(apa.paid_amount)) as total_out')
            ->groupBy('apa.accounts_payment_id')
            ->get()
            ->keyBy('accounts_payment_id');

        $paymentBalances = [];
        foreach ($payments as $pm) {
            $existingOut = $existingPaymentAllocations->get($pm->ap_id);
            $alreadyOut  = $existingOut ? (float) $existingOut->total_out : 0;
            // NOTE: round_off is NOT subtracted here. Confirmed on PM2061
            // (amount=30,422.91, round_off=-0.91): the full amount should be
            // allocatable, not amount-minus-round_off. round_off is a
            // cosmetic/rounding display value on the payment, not an
            // indication that part of the payment's capacity is unusable.
            $available   = round((float) $pm->amount - $alreadyOut, 2);
            if ($available > 0.01) {
                $paymentBalances[] = [
                    'so_id'               => $pm->so_id,
                    'ap_id'               => $pm->ap_id,
                    'funding_source_type' => 'accounts_payment',
                    'funding_source_id'   => $pm->ap_id,
                    'invoice_no'          => $pm->invoice_no,
                    'invoice_date'        => $pm->invoice_date,
                    'sort_key'            => $orderBy === 'date' ? $pm->invoice_date : ($orderBy === 'id' ? $pm->so_id : $pm->created_at),
                    'is_advance'          => (bool) ($pm->is_advance ?? false),
                    'available'           => $available,
                ];
            }
        }

        // Add credit-type funding rows (DebitNote/purchase_return/CreditNote)
        // — see CREDIT_FUNDING_TYPES note at top of class. Never advances.
        foreach ($this->buildCreditFundingRows($supplier, $storeId, $orderBy) as $cf) {
            $cf['is_advance'] = false;
            $paymentBalances[] = $cf;
        }

        // Sort the merged funding queue purely chronologically — advance and
        // non-advance together. See note above the $payments query for why
        // is_advance no longer forces a block-sort.
        usort($paymentBalances, fn($a, $b) => $a['sort_key'] <=> $b['sort_key']);

        // ── 4. FIFO matching ─────────────────────────────────────────────
        $newAllocations = [];
        $invIdx = 0;
        $pmIdx  = 0;

        while ($invIdx < count($invoiceBalances) && $pmIdx < count($paymentBalances)) {
            $inv = &$invoiceBalances[$invIdx];
            $pm  = &$paymentBalances[$pmIdx];

            // Invoice outstanding is negative (money owed), payment is positive
            $invoiceNeed = $inv['outstanding']; // always positive (remaining to pay)
            $paymentHave = $pm['available'];      // always positive (remaining payment)

            if ($invoiceNeed < 0.01) { $invIdx++; continue; }
            if ($paymentHave < 0.01) { $pmIdx++;  continue; }

            $allocateAmt = min($invoiceNeed, $paymentHave);

            // paid_amount sign follows the invoice amount sign
            // purchases: negative amount → negative paid_amount
            // returns/CN: positive amount → positive paid_amount
            $paidAmount = $inv['amount'] < 0 ? -$allocateAmt : $allocateAmt;

            $newAllocations[] = [
                'accounts_payment_id' => $pm['ap_id'], // 0 for credit-type funding (no real ap row)
                'funding_source_type' => $pm['funding_source_type'],
                'funding_source_id'   => $pm['funding_source_id'],
                'transaction_id'      => $inv['id'],
                'paid_amount'         => round($paidAmount, 2),
                'doc_amount'          => round($paidAmount, 2),
                'local_amount'        => round($paidAmount, 2),
                'balance'             => 0,
                'store_id'            => $storeId,
                'user_id'             => 121,
                // Every row the rebuild engine writes is tagged 'rebuild' —
                // fullResetRebuild()'s wipe step (see there) only ever
                // touches rows with this tag, never rows created through
                // the live app or manually restored (default 'system').
                // Confirmed necessary concretely on supplier 37/PM6488: a
                // correct, manually-entered allocation was silently
                // overwritten by a later --full-reset-rebuild with no way
                // to tell the two apart before this flag existed.
                'allocation_source'   => 'rebuild',
                'created_at'          => now(),
                'updated_at'          => now(),
            ];

            // Reduce remaining outstanding and payment available
            $inv['outstanding'] -= $allocateAmt;
            $pm['available']    -= $allocateAmt;

            if ($inv['outstanding'] < 0.01) $invIdx++;
            if ($pm['available']    < 0.01) $pmIdx++;
        }

        if (empty($newAllocations)) return ['allocations' => 0, 'amount' => 0];

        $this->info("Supplier: {$supplier->name} — " . count($newAllocations) . " allocations to create");

        if (!$dryRun) {
            DB::table('accounts_payment_allocation')->insert($newAllocations);

            // Update paid column on invoice rows from allocations —
            // funding-source-aware (see note on $existingAllocations above).
            foreach ($invoices as $inv) {
                $newPaid = $this->sumPaidForTransaction($inv->id, $storeId);

                DB::table('supplier_outstanding')
                    ->where('id', $inv->id)
                    ->update(['paid' => $newPaid]);
            }

            // Update 'paid' on the credit-funding rows themselves — now
            // represents capacity CONSUMED (funded out to other invoices,
            // OR already netted inside a real receipt), same semantic as a
            // Payment row's own paid. Stored positive (matches amount's own
            // positive sign). Keyed on funding_source_id/transaction_id +
            // type together, mirroring buildCreditFundingRows()'s
            // bidirectional "already consumed" check.
            $creditRows = DB::table('supplier_outstanding')
                ->where('supplier_id', $supplier->id)
                ->where('store_id', $storeId)
                ->where('status', 1)
                ->whereNull('deleted_at')
                ->whereIn('invoice_type', self::CREDIT_FUNDING_TYPES)
                ->select('id', 'invoice_type', 'master_id')
                ->get();

            if ($creditRows->isNotEmpty()) {
                $consumedAsFunder = DB::table('accounts_payment_allocation as apa')
                    ->whereIn('apa.funding_source_type', self::CREDIT_FUNDING_TYPES)
                    ->whereNull('apa.deleted_at')
                    ->selectRaw('apa.funding_source_type, apa.funding_source_id, SUM(ABS(apa.paid_amount)) as consumed')
                    ->groupBy('apa.funding_source_type', 'apa.funding_source_id')
                    ->get()
                    ->keyBy(fn($r) => $r->funding_source_type . ':' . $r->funding_source_id);

                $consumedAsInvoice = DB::table('accounts_payment_allocation as apa')
                    ->join('accounts_payment as ap', 'ap.id', '=', 'apa.accounts_payment_id')
                    ->whereIn('apa.transaction_id', $creditRows->pluck('id'))
                    ->where('apa.funding_source_type', 'accounts_payment')
                    ->where('ap.status', 2)
                    ->where('ap.account_type', 'Supplier')
                    ->whereNull('ap.deleted_at')
                    ->where('ap.store_id', $storeId)
                    ->whereNull('apa.deleted_at')
                    ->selectRaw('apa.transaction_id, SUM(ABS(apa.paid_amount)) as consumed')
                    ->groupBy('apa.transaction_id')
                    ->get()
                    ->keyBy('transaction_id');

                foreach ($creditRows as $cr) {
                    $key      = $cr->invoice_type . ':' . $cr->master_id;
                    $consumed = ($consumedAsFunder->get($key)->consumed ?? 0)
                              + ($consumedAsInvoice->get($cr->id)->consumed ?? 0);
                    DB::table('supplier_outstanding')->where('id', $cr->id)->update(['paid' => $consumed]);
                }
            }


        } else {
            foreach ($newAllocations as $a) {
                $this->line("  AP#{$a['accounts_payment_id']} → SO#{$a['transaction_id']} amount={$a['paid_amount']}");
            }
        }

        // Sum each allocation's OWN absolute value — NOT sum(signed) then abs().
        // paid_amount's sign follows the invoice's own amount sign, so a run
        // that allocates against both a positive-amount row (e.g. Balance) and
        // a negative-amount row (e.g. purchase) in the same pass would have
        // those cancel out under the old formula, understating (sometimes
        // wildly) the true total actually written — even though every
        // individual allocation was correct. This only affected the reported
        // summary line, never the actual database writes.
        $total = array_sum(array_map('abs', array_column($newAllocations, 'paid_amount')));
        return ['allocations' => count($newAllocations), 'amount' => $total];
    }

    /**
     * Sum of paid_amount for a given supplier_outstanding.id (transaction_id),
     * funding-source-aware: counts allocations funded by a real, confirmed
     * Supplier accounts_payment row, OR by a credit-type funding row
     * (DebitNote/purchase_return/CreditNote). See CREDIT_FUNDING_TYPES note.
     * Use this instead of a plain apa sum anywhere paid needs recalculating,
     * or credit-funded contributions will be silently dropped.
     */
    private function sumPaidForTransaction($transactionId, $storeId)
    {
        return DB::table('accounts_payment_allocation as apa')
            ->leftJoin('accounts_payment as ap', 'ap.id', '=', 'apa.accounts_payment_id')
            ->where('apa.transaction_id', $transactionId)
            ->whereNull('apa.deleted_at')
            ->where(function ($q) use ($storeId) {
                $q->where(fn($q2) => $q2->where('apa.funding_source_type', 'accounts_payment')
                        ->where('ap.status', 2)
                        ->where('ap.account_type', 'Supplier')
                        ->whereNull('ap.deleted_at')
                        ->where('ap.store_id', $storeId))
                  ->orWhereIn('apa.funding_source_type', array_merge(self::CREDIT_FUNDING_TYPES, self::OTHER_APPLIED_SOURCES));
            })
            ->sum('apa.paid_amount') ?? 0;
    }

    /**
     * Builds funding-queue rows for this supplier's confirmed
     * DebitNote/purchase_return/CreditNote rows — same shape as the real
     * Payment queue entries in processSupplier(), so they merge into one
     * FIFO-matchable list. See CREDIT_FUNDING_TYPES note at top of class.
     *
     * "Already consumed" is checked BOTH ways (this is the fix over the
     * original version, which only checked #1 and double-spent PR0140/
     * PR0146 as a result):
     *   1. funding_source_type=<this type>, funding_source_id=<this doc's
     *      own id> — consumption assigned BY this rebuild engine.
     *   2. transaction_id=<this doc's own so.id>, funding_source_type=
     *      'accounts_payment' — the document already netted directly
     *      inside a real receipt (PM6488-style, allocation_source='system').
     * A document consumed either way has that amount excluded from
     * available capacity.
     */
    private function buildCreditFundingRows($supplier, $storeId, $orderBy = 'created_at'): array
    {
        // 'DebitNote' REMOVED (2026-09-29) — see CREDIT_FUNDING_TYPES doc
        // comment at top of class: a real Supplier Debit Note is never
        // spendable capacity, only PartyOffset's unrelated, self-settled
        // use of the same invoice_type ever looked like it was, and that's
        // being migrated to its own invoice_type/funding_source_type
        // ('PartyOffset') instead.
        $sources = [
            'purchase_return' => ['table' => 'purchase_return',      'statusCol' => 'status', 'typeCol' => null],
            'CreditNote'      => ['table' => 'supplier_credit_note', 'statusCol' => 'status', 'typeCol' => 'type'],
        ];

        $result = [];

        foreach ($sources as $invoiceType => $cfg) {
            $query = DB::table('supplier_outstanding as so')
                ->join("{$cfg['table']} as src", 'src.id', '=', 'so.master_id')
                ->where('so.supplier_id', $supplier->id)
                ->where('so.store_id', $storeId)
                ->where('so.status', 1)
                ->whereNull('so.deleted_at')
                ->whereNull('src.deleted_at')
                ->where('so.invoice_type', $invoiceType)
                ->where("src.{$cfg['statusCol']}", 2); // 2 = confirmed

            if ($cfg['typeCol']) {
                $query->where("src.{$cfg['typeCol']}", 'Supplier');
            }

            $rows = $query->select('so.id as so_id', 'so.invoice_no', 'so.created_at', 'so.invoice_date',
                                    'so.amount', 'src.id as src_id')
                ->get();

            if ($rows->isEmpty()) continue;

            // Check #1: consumption assigned by this rebuild engine, keyed
            // by funding_source_id.
            $consumedAsFunder = DB::table('accounts_payment_allocation as apa')
                ->where('apa.funding_source_type', $invoiceType)
                ->whereIn('apa.funding_source_id', $rows->pluck('src_id'))
                ->whereNull('apa.deleted_at')
                ->selectRaw('apa.funding_source_id, SUM(ABS(apa.paid_amount)) as total_out')
                ->groupBy('apa.funding_source_id')
                ->get()
                ->keyBy('funding_source_id');

            // Check #2: already netted directly inside a real receipt
            // (PM6488-style), keyed by the document's OWN transaction_id.
            $consumedAsInvoice = DB::table('accounts_payment_allocation as apa')
                ->join('accounts_payment as ap', 'ap.id', '=', 'apa.accounts_payment_id')
                ->whereIn('apa.transaction_id', $rows->pluck('so_id'))
                ->where('apa.funding_source_type', 'accounts_payment')
                ->where('ap.status', 2)
                ->where('ap.account_type', 'Supplier')
                ->whereNull('ap.deleted_at')
                ->where('ap.store_id', $storeId)
                ->whereNull('apa.deleted_at')
                ->selectRaw('apa.transaction_id, SUM(ABS(apa.paid_amount)) as total_out')
                ->groupBy('apa.transaction_id')
                ->get()
                ->keyBy('transaction_id');

            foreach ($rows as $r) {
                $outAsFunder  = $consumedAsFunder->get($r->src_id);
                $outAsInvoice = $consumedAsInvoice->get($r->so_id);
                $consumed     = ($outAsFunder ? (float) $outAsFunder->total_out : 0)
                              + ($outAsInvoice ? (float) $outAsInvoice->total_out : 0);
                $available    = round((float) $r->amount - $consumed, 2);
                if ($available > 0.01) {
                    $result[] = [
                        'so_id'               => $r->so_id,
                        'ap_id'               => 0, // no real accounts_payment row
                        'funding_source_type' => $invoiceType,
                        'funding_source_id'   => $r->src_id,
                        'invoice_no'          => $r->invoice_no,
                        'invoice_date'        => $r->invoice_date,
                        'sort_key'            => $orderBy === 'date' ? $r->invoice_date : ($orderBy === 'id' ? $r->so_id : $r->created_at),
                        'available'           => $available,
                    ];
                }
            }
        }

        return $result;
    }

    // =====================================================================
    // READ-ONLY DIAGNOSTICS (--diagnose). Writes nothing. Reports where
    // supplier_outstanding.paid disagrees with what accounts_payment_allocation
    // actually says was allocated — the root cause of SOA "Outstanding" figures
    // drifting from the raw ledger sum(amount).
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
        $grandTemporalViolationIds = collect();

        foreach ($suppliers as $supplier) {

            $sourceMismatches       = $this->diagnoseAllocationSourceMismatch($supplier, $storeId);
            $paymentToPaymentAllocs = $this->diagnosePaymentToPaymentAllocations($supplier, $storeId);
            $overAllocated          = $this->diagnoseOverAllocatedRows($supplier, $storeId, $tolerance);
            $temporalViolations     = $this->diagnoseTemporalViolations($supplier, $storeId);

            if ($missingPaymentsOnly) {
                // Cheap path: only the confirmed orphaned-allocation check.
                $invoiceMismatches = collect();
                $paymentMismatches = collect();
                $creditFundingMismatches = collect();
                $signMismatches    = collect();
                $reconciliation    = null;
                $hasFormulaGap     = false;
            } else {
                $invoiceMismatches = $this->diagnoseInvoiceRows($supplier, $storeId, $tolerance);
                $paymentMismatches = $this->diagnosePaymentRows($supplier, $storeId, $tolerance);
                $creditFundingMismatches = $this->diagnoseCreditFundingRows($supplier, $storeId, $tolerance);
                $signMismatches    = $this->diagnoseSignMismatches($supplier, $storeId);
                $reconciliation    = $this->diagnoseReconciliation($supplier, $storeId, $toDate);
                $hasFormulaGap     = abs($reconciliation->buggy_outstanding - $reconciliation->raw_ledger) > $tolerance;
            }

            if ($invoiceMismatches->isEmpty() && $paymentMismatches->isEmpty()
                && $creditFundingMismatches->isEmpty()
                && $signMismatches->isEmpty() && !$hasFormulaGap && $sourceMismatches->isEmpty()
                && $paymentToPaymentAllocs->isEmpty() && $overAllocated->isEmpty()
                && $temporalViolations->isEmpty()) {
                continue;
            }

            $this->line('');
            $this->info("=== Supplier: {$supplier->name} (id={$supplier->id}) ===");

            if ($temporalViolations->isNotEmpty()) {
                $significant = $temporalViolations->filter(fn($t) => $t->severity === 'SIGNIFICANT');
                $minor       = $temporalViolations->filter(fn($t) => $t->severity === 'minor');

                if ($significant->isNotEmpty()) {
                    $this->warn("SIGNIFICANT temporal gap (>30 days) — payment likely settled the WRONG invoice, worth tracing — "
                        . $significant->count() . ' row(s):');
                    $this->table(
                        ['apa.id', 'voucher_no', 'payment_date', 'so.id', 'invoice_no', 'invoice_type', 'invoice_date', 'gap_days', 'paid_amount'],
                        $significant->map(fn($t) => [
                            $t->apa_id, $t->voucher_no, $t->payment_date, $t->so_id, $t->invoice_no,
                            $t->invoice_type, $t->invoice_date, $t->gap_days, number_format($t->paid_amount, 2),
                        ])
                    );
                }
                if ($minor->isNotEmpty()) {
                    $this->line("Minor temporal gap (<=30 days) — likely just a PDC-style date-label quirk, not a real error "
                        . "(confirmed correct on NJM's PM0065/PI0032) — " . $minor->count() . ' row(s):');
                    $this->table(
                        ['apa.id', 'voucher_no', 'payment_date', 'so.id', 'invoice_no', 'gap_days', 'paid_amount'],
                        $minor->map(fn($t) => [
                            $t->apa_id, $t->voucher_no, $t->payment_date, $t->so_id, $t->invoice_no,
                            $t->gap_days, number_format($t->paid_amount, 2),
                        ])
                    );
                }
                $grandTemporalViolationIds = $grandTemporalViolationIds->merge($significant->pluck('apa_id'));
            }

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

                // Only ap.id's with NO owner at all are auto-fixable via --fix-missing-payments.
                // Cross-supplier ones need manual review — don't count them here.
                $noOwnerAtAll = $sourceMismatches->filter(fn($a) => str_starts_with($a->actual_owner, 'NO supplier_outstanding'));
                if ($noOwnerAtAll->isNotEmpty()) {
                    $apIds = $noOwnerAtAll->pluck('ap_id')->unique();
                    $this->line('  -> ' . $apIds->count() . ' ap.id(s) with NO owner at all are eligible for --fix-missing-payments: '
                        . $apIds->implode(', '));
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
                if (abs($reconciliation->expected_offset) > $tolerance) {
                    $residual = round($formulaGap - $reconciliation->expected_offset, 2);
                    $this->line("     Of which EXPECTED (Payment funding a DebitNote/CreditNote/purchase_return"
                        . " at true capacity-consumed 'paid' — see recalcPaymentRowsPaid()): "
                        . number_format($reconciliation->expected_offset, 2));
                    $this->line("     RESIDUAL (unexplained — worth investigating): " . number_format($residual, 2));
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
                $this->warn("Credit-funding rows (DebitNote/purchase_return/CreditNote) where stored paid (capacity consumed) != actual allocated-out — "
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

            if ($paymentMismatches->isNotEmpty()) {
                $this->warn("Payment rows where stored paid != actual allocated-out — " . $paymentMismatches->count() . ' row(s):');
                $this->table(
                    ['so.id', 'voucher_no', 'invoice_date', 'amount', 'round_off', 'stored_paid', 'actual_allocated_out', 'diff', 'unallocated_remainder'],
                    $paymentMismatches->map(fn($r) => [
                        $r->id, $r->invoice_no, $r->invoice_date,
                        number_format($r->amount, 2), number_format($r->round_off, 2),
                        number_format($r->stored_paid, 2), number_format($r->actual_allocated_out, 2),
                        number_format($r->diff, 2), number_format($r->unallocated_remainder, 2),
                    ])
                );
                $grandTotalPaymentGap += $paymentMismatches->sum('diff');

                // Auto-dump the raw allocation rows behind each mismatch — per
                // supplier's guidance, paid is not the thing to correct here
                // (it's meant to equal amount); the allocation ROWS themselves
                // are what need investigating. Skip ones already explained by
                // the payment-to-payment check above to avoid repeating.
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
        $this->info('SIGNIFICANT temporal gaps detected (payment >30 days before the invoice it settles — likely wrong match): '
            . $grandTemporalViolationIds->unique()->count() . ' apa row(s)');
        $this->info('OVER-ALLOCATED rows detected (|paid| > |amount|, should never happen): '
            . $grandOverAllocatedIds->unique()->count() . ' row(s), total over by '
            . number_format($grandOverAllocatedTotal, 2));
        $this->info('Payment-to-Payment allocations created BY THIS REBUILD ENGINE (structurally anomalous — user-created system sweeps are excluded): '
            . $grandPaymentToPaymentApas->unique()->count() . ' apa row(s)');
        $this->info('Missing payment ledger rows detected (auto-fixable via --fix-missing-payments): '
            . $grandMissingPaymentApIds->unique()->count() . ' ap.id(s), total '
            . number_format($grandMissingPaymentTotal, 2));
        $this->info('Cross-supplier misallocations detected (NOT auto-fixable, needs manual review): '
            . $grandCrossSupplierApIds->unique()->count() . ' ap.id(s)');

        if (!$missingPaymentsOnly) {
            $this->info("Sign mismatches found: {$grandTotalSignMismatches}");
            $this->info('Invoice-row paid discrepancy total: ' . number_format($grandTotalInvoiceGap, 2));
            $this->info('Payment-row paid discrepancy total: ' . number_format($grandTotalPaymentGap, 2));
            $this->info('Credit-funding row (DebitNote/purchase_return/CreditNote) discrepancy total: '
                . number_format($grandTotalCreditFundingGap, 2));
            $this->info('Ledger-vs-Outstanding gap total (raw sum(amount) vs current report formula): '
                . number_format($grandTotalFormulaGap, 2));
            $this->info('Combined discrepancy (roughly what separates SOA Outstanding from raw ledger sum): '
            . number_format($grandTotalInvoiceGap + $grandTotalPaymentGap + $grandTotalCreditFundingGap + $grandTotalFormulaGap, 2));
        }
    }

    // =====================================================================
    // --fix-missing-payments : backfill a missing supplier_outstanding
    // "Payment" ledger row for an accounts_payment record that has real
    // allocations but was never itself posted to the ledger.
    //
    // Only handles the "NO supplier_outstanding Payment row exists for this
    // ap.id at all" case surfaced by --diagnose. Cross-supplier misallocations
    // (linked to a DIFFERENT supplier's Payment row) are skipped and must be
    // reviewed manually — inserting a second row for those would double-count.
    //
    // Preview-only by default. Pass --apply to actually insert.
    // =====================================================================

    private function fixMissingPayments($storeId, $supplierId, $apply)
    {
        $this->info($apply ? '--- FIX MISSING PAYMENTS (LIVE — will insert) ---' : '--- FIX MISSING PAYMENTS (preview only, use --apply to insert) ---');

        $query = DB::table('suppliers')->where('store_id', $storeId)->where('status', 1);
        if ($supplierId) $query->where('id', $supplierId);
        $suppliers = $query->get();

        if ($suppliers->isEmpty()) {
            $this->error('No matching suppliers found.');
            return;
        }

        $totalFixed = 0;

        foreach ($suppliers as $supplier) {
            $orphans = $this->diagnoseAllocationSourceMismatch($supplier, $storeId)
                ->filter(fn($a) => str_starts_with($a->actual_owner, 'NO supplier_outstanding'));

            if ($orphans->isEmpty()) continue;

            $this->line('');
            $this->info("=== Supplier: {$supplier->name} (id={$supplier->id}) ===");

            foreach ($orphans->groupBy('ap_id') as $apId => $rowsForThisAp) {

                $ap = DB::table('accounts_payment')->where('id', $apId)->first();
                if (!$ap) {
                    $this->error("  ap.id={$apId} not found — skipping.");
                    continue;
                }

                // Use an existing real 'Payment' row for this SAME supplier as a
                // structural template, so we don't have to guess at every column
                // name in supplier_outstanding — only override what we can verify.
                $template = DB::table('supplier_outstanding')
                    ->where('supplier_id', $supplier->id)
                    ->where('invoice_type', 'Payment')
                    ->where('status', 1)
                    ->whereNull('deleted_at')
                    ->orderBy('id', 'desc')
                    ->first();

                if (!$template) {
                    $this->error("  No existing 'Payment' row found for supplier {$supplier->id} to use as a template — skipping ap.id={$apId}. Needs manual insert.");
                    continue;
                }

                // Total actually allocated against this supplier's invoice/Balance
                // rows from this ap.id (signed, matching invoice side) — the
                // Payment row's own 'paid' is stored as a positive magnitude
                // (confirmed by --diagnose's payment-row check).
                $allocatedTotal = abs((float) $rowsForThisAp->sum('paid_amount'));

                $apVars = (array) $ap;

                $newRow = (array) $template;
                unset($newRow['id']);

                $newRow['supplier_id'] = $supplier->id;
                $newRow['store_id']    = $ap->store_id ?? $storeId;
                $newRow['invoice_no']  = $ap->voucher_no ?? $newRow['invoice_no'] ?? "AP-{$apId}";
                $newRow['master_id']   = $ap->id;
                $newRow['status']      = 1;
                $newRow['deleted_at']  = null;

                // amount: prefer accounts_payment's own amount column if present,
                // else fall back to the allocated total (safe since this payment
                // is fully consumed by its allocations, per the diagnose check).
                $newRow['amount'] = isset($apVars['amount']) ? abs((float) $apVars['amount']) : $allocatedTotal;
                $newRow['paid']   = $allocatedTotal;

                // invoice_date: try common column names on accounts_payment;
                // fall back to the template's own date with a loud warning,
                // since a wrong date here affects opening/closing period cutoffs.
                $dateCandidates = ['voucher_date', 'payment_date', 'date', 'created_at'];
                $dateSource = null;
                foreach ($dateCandidates as $col) {
                    if (!empty($apVars[$col])) { $dateSource = $apVars[$col]; break; }
                }
                if ($dateSource) {
                    $newRow['invoice_date'] = date('Y-m-d', strtotime($dateSource));
                } else {
                    $this->warn("  Could not find a date column on accounts_payment (tried: " . implode(', ', $dateCandidates)
                        . ") — keeping template's invoice_date ({$newRow['invoice_date']}). VERIFY THIS before applying.");
                }

                if (isset($newRow['created_at'])) $newRow['created_at'] = now();
                if (isset($newRow['updated_at'])) $newRow['updated_at'] = now();

                // narration is customer-visible — leave it untouched (copied as-is
                // from the template). The backfill note goes in internal_remarks
                // instead, which is staff-only.
                $newRow['internal_remarks'] = trim(($newRow['internal_remarks'] ?? '')
                    . " [Backfilled: missing ledger row for ap.id={$ap->id} voucher={$newRow['invoice_no']}, originally skipped on entry]");

                $this->line("  ap.id={$apId} (voucher {$newRow['invoice_no']}) — proposed supplier_outstanding row:");
                $this->table(['column', 'value'], collect($newRow)->map(fn($v, $k) => [$k, is_null($v) ? 'NULL' : $v])->values());

                if ($apply) {
                    $newId = DB::table('supplier_outstanding')->insertGetId($newRow);
                    $this->info("  -> Inserted supplier_outstanding.id={$newId}");
                } else {
                    $this->line('  -> PREVIEW ONLY — re-run with --apply to insert this row.');
                }

                $totalFixed++;
            }
        }

        $this->line('');
        $this->info($apply
            ? "Done. Inserted {$totalFixed} missing payment ledger row(s)."
            : "Preview complete. {$totalFixed} row(s) would be inserted. Re-run with --apply to insert.");
    }

    // =====================================================================
    // --fix-payment-to-payment
    // Confirmed root cause (per supplier's own explanation): an earlier rebuild
    // mistakenly allocated a payment against ANOTHER Payment row instead of a
    // real invoice, which also means the "real" allocation(s) that same paying
    // payment made are wrong too (they were stretched to cover more than the
    // payment's own amount). Fix: delete ALL allocation rows for the affected
    // paying ap.id, recalculate `paid` on any real invoice that loses coverage
    // as a result, then re-run the normal FIFO rebuild for that supplier so the
    // freed-up payment gets correctly reallocated against real outstanding
    // invoices from scratch.
    //
    // Wrapped in a real DB transaction even during preview: the delete +
    // recalculation + FIFO rebuild all run for real inside the transaction so
    // the preview reflects the TRUE end state, then the transaction is rolled
    // back unless --apply was passed (in which case it's committed).
    // =====================================================================

    private function fixPaymentToPaymentAllocations($storeId, $supplierId, $apply)
    {
        $this->info($apply
            ? '--- FIX PAYMENT-TO-PAYMENT (LIVE — will write) ---'
            : '--- FIX PAYMENT-TO-PAYMENT (preview only, use --apply to write) ---');

        $query = DB::table('suppliers')->where('store_id', $storeId)->where('status', 1);
        if ($supplierId) $query->where('id', $supplierId);
        $suppliers = $query->get();

        if ($suppliers->isEmpty()) {
            $this->error('No matching suppliers found.');
            return;
        }

        $totalFixed = 0;

        foreach ($suppliers as $supplier) {
            $anomalies = $this->diagnosePaymentToPaymentAllocations($supplier, $storeId);
            if ($anomalies->isEmpty()) continue;

            $payingApIds = $anomalies->pluck('accounts_payment_id')->unique();

            $this->line('');
            $this->info("=== Supplier: {$supplier->name} (id={$supplier->id}) ===");
            $this->line('Affected paying ap.id(s): ' . $payingApIds->implode(', '));

            DB::beginTransaction();
            try {
                foreach ($payingApIds as $payingApId) {

                    $existingRows = DB::table('accounts_payment_allocation')
                        ->where('accounts_payment_id', $payingApId)
                        ->whereNull('deleted_at')
                        ->get();

                    $voucherNo = DB::table('accounts_payment')->where('id', $payingApId)->value('voucher_no');

                    $this->line("  ap.id={$payingApId} ({$voucherNo}) — current allocations (ALL will be deleted, not just the anomalous one):");
                    $this->printAllocationRows($existingRows);

                    // Real invoices (non-Payment targets) that lose coverage and
                    // need their `paid` recalculated once these rows are gone.
                    $affectedInvoiceIds = DB::table('accounts_payment_allocation as apa')
                        ->join('supplier_outstanding as so', 'so.id', '=', 'apa.transaction_id')
                        ->where('apa.accounts_payment_id', $payingApId)
                        ->whereNull('apa.deleted_at')
                        ->where('so.invoice_type', '!=', 'Payment')
                        ->pluck('apa.transaction_id')
                        ->unique();

                    // Delete ALL allocation rows for this payment (soft-delete).
                    DB::table('accounts_payment_allocation')
                        ->where('accounts_payment_id', $payingApId)
                        ->whereNull('deleted_at')
                        ->update(['deleted_at' => now()]);

                    // Recalculate paid on each affected real invoice — same
                    // formula the controller itself uses (sum of remaining,
                    // non-deleted allocations from confirmed Supplier payments).
                    foreach ($affectedInvoiceIds as $invId) {
                        $totalPaid = DB::table('accounts_payment_allocation as apa')
                            ->join('accounts_payment as ap', 'ap.id', '=', 'apa.accounts_payment_id')
                            ->where('apa.transaction_id', $invId)
                            ->where('ap.status', 2)
                            ->where('ap.account_type', 'Supplier')
                            ->whereNull('ap.deleted_at')
                            ->whereNull('apa.deleted_at')
                            ->sum('apa.paid_amount');

                        DB::table('supplier_outstanding')
                            ->where('id', $invId)
                            ->update(['paid' => $totalPaid ?? 0]);

                        $this->line("    Recalculated paid for supplier_outstanding.id={$invId}: " . number_format($totalPaid ?? 0, 2));
                    }
                }

                // Re-run the normal FIFO rebuild for this supplier so the
                // now-freed payment(s) and now-more-outstanding invoice(s) get
                // correctly matched from scratch.
                $this->line('  Re-running FIFO rebuild for this supplier...');
                $result = $this->processSupplier($supplier, $storeId, false);
                $this->line("  FIFO rebuild created {$result['allocations']} new allocation(s) totaling " . number_format($result['amount'], 2));

                if ($apply) {
                    DB::commit();
                    $this->info('  -> Committed.');
                } else {
                    DB::rollBack();
                    $this->line('  -> PREVIEW ONLY (rolled back) — re-run with --apply to make this permanent.');
                }

                $totalFixed += $payingApIds->count();

            } catch (\Exception $e) {
                DB::rollBack();
                $this->error("  Error processing supplier {$supplier->id}: " . $e->getMessage());
            }
        }

        $this->line('');
        $this->info($apply
            ? "Done. Fixed {$totalFixed} paying ap.id(s)."
            : "Preview complete. {$totalFixed} paying ap.id(s) would be fixed. Re-run with --apply to make permanent.");
    }

    // =====================================================================
    // --full-reset-rebuild (REQUIRES --supplier_id)
    // For a supplier where historical allocations were made before a type
    // (e.g. 'Balance') was ever in FIFO scope: old payment capacity may be
    // sitting on newer invoices while genuinely older debt remains untouched.
    // Topping up leftover capacity (--fix-payment-to-payment, or a plain
    // rebuild) can't undo that — it only allocates what's still free. This
    // wipes EVERY existing allocation for the supplier's confirmed Supplier
    // payments, resets paid=0 on every non-Payment row, then re-runs FIFO
    // from a clean slate so strict oldest-first ordering applies across the
    // supplier's ENTIRE history at once.
    //
    // Preview-first via a real transaction (same pattern as
    // fixPaymentToPaymentAllocations): everything happens for real inside the
    // transaction so the preview reflects the true end state, then rolls back
    // unless --apply was passed.
    // =====================================================================

    private function fullResetRebuild($storeId, $supplierId, $apply, $orderBy = 'created_at')
    {
        if (!$supplierId) {
            $this->error('--full-reset-rebuild requires --supplier_id (single supplier only, for safety).');
            return;
        }

        $supplier = DB::table('suppliers')->where('id', $supplierId)->where('store_id', $storeId)->first();
        if (!$supplier) {
            $this->error("Supplier {$supplierId} not found in store {$storeId}.");
            return;
        }

        $this->info($apply
            ? '--- FULL RESET REBUILD (LIVE — will write) ---'
            : '--- FULL RESET REBUILD (preview only, use --apply to write) ---');
        $this->info("Supplier: {$supplier->name} (id={$supplier->id}), order-by: {$orderBy}");

        DB::beginTransaction();
        try {
            // All this supplier's confirmed Supplier payment ap.id's.
            $payingApIds = DB::table('supplier_outstanding')
                ->where('supplier_id', $supplier->id)
                ->where('store_id', $storeId)
                ->where('invoice_type', 'Payment')
                ->whereNotNull('master_id')
                ->pluck('master_id');

            // Credit-type funding source ids (debit_note/purchase_return/
            // credit_note .id, NOT accounts_payment.id) — see
            // CREDIT_FUNDING_TYPES note. Their allocations live under
            // funding_source_type/funding_source_id, not accounts_payment_id
            // (which is 0 for these), so they need a separate wipe query.
            $creditFundingIds = DB::table('supplier_outstanding')
                ->where('supplier_id', $supplier->id)
                ->where('store_id', $storeId)
                ->whereIn('invoice_type', self::CREDIT_FUNDING_TYPES)
                ->whereNotNull('master_id')
                ->select('invoice_type', 'master_id')
                ->get();

            // NOTE: a separate archive-before-wipe step used to live here,
            // copying every row about to be wiped into a dedicated
            // accounts_payment_allocation_archive table first. Removed —
            // redundant now that allocation_source distinguishes protected
            // ('system') from wipeable ('rebuild') rows, and the wipe below
            // already soft-deletes (sets deleted_at) rather than hard-
            // deleting, so a wiped row's full data still exists and is
            // recoverable exactly the way PM6488's original rows were
            // (ids 5642-5653, restored by clearing deleted_at, not by
            // reading from a separate archive copy).

            $existingAllocCount = DB::table('accounts_payment_allocation')
                ->whereIn('accounts_payment_id', $payingApIds)
                ->where('funding_source_type', 'accounts_payment')
                ->where('allocation_source', 'rebuild')
                ->whereNull('deleted_at')
                ->count();

            $existingCreditAllocCount = 0;
            foreach ($creditFundingIds->groupBy('invoice_type') as $type => $group) {
                $existingCreditAllocCount += DB::table('accounts_payment_allocation')
                    ->where('funding_source_type', $type)
                    ->whereIn('funding_source_id', $group->pluck('master_id'))
                    ->where('allocation_source', 'rebuild')
                    ->whereNull('deleted_at')
                    ->update(['deleted_at' => now()]);
            }

            $this->line("Wiping {$existingAllocCount} existing Payment-funded allocation row(s) across " . $payingApIds->count() . ' payment(s), plus '
                . "{$existingCreditAllocCount} credit-funded allocation row(s) (DebitNote/purchase_return/CreditNote)... "
                . "(rows tagged allocation_source='system' — e.g. live-app or manually-restored allocations — are left untouched)");

            DB::table('accounts_payment_allocation')
                ->whereIn('accounts_payment_id', $payingApIds)
                ->where('funding_source_type', 'accounts_payment')
                ->where('allocation_source', 'rebuild')
                ->whereNull('deleted_at')
                ->update(['deleted_at' => now()]);

            $resetCount = DB::table('supplier_outstanding')
                ->where('supplier_id', $supplier->id)
                ->where('store_id', $storeId)
                ->where('invoice_type', '!=', 'Payment')
                ->whereNull('deleted_at')
                ->count();

            // FIXED: was `->update(['paid' => 0])` — correct when EVERY
            // allocation gets wiped unconditionally, but wrong now that
            // 'system'-tagged rows survive the wipe above. An invoice fully
            // covered by a surviving 'system' allocation has zero
            // remaining need, so processSupplier()'s FIFO invoice queue
            // (built from outstanding = amount - already-allocated)
            // excludes it entirely — it would never get revisited to
            // correct a blind zero-reset back up to the truth. Recomputes
            // from the live allocations directly instead (same
            // funding-source-aware helper already used elsewhere in this
            // file), so a row with a surviving 'system' allocation keeps
            // its correct paid immediately, and a row with nothing
            // surviving correctly lands on 0 anyway.
            $this->line("Recomputing paid on {$resetCount} non-Payment row(s) from surviving live allocations...");

            $nonPaymentIds = DB::table('supplier_outstanding')
                ->where('supplier_id', $supplier->id)
                ->where('store_id', $storeId)
                ->whereNotIn('invoice_type', array_merge(['Payment'], self::CREDIT_FUNDING_TYPES, self::NON_FIFO_TYPES))
                ->whereNull('deleted_at')
                ->pluck('id');

            foreach ($nonPaymentIds as $rowId) {
                $truePaid = $this->sumPaidForTransaction($rowId, $storeId);
                DB::table('supplier_outstanding')->where('id', $rowId)->update(['paid' => $truePaid ?? 0]);
            }

            // Credit-type rows need the bidirectional check (funder-keyed +
            // transaction_id-keyed) — sumPaidForTransaction() alone only
            // covers the transaction_id side. See buildCreditFundingRows().
            $creditRowsForReset = DB::table('supplier_outstanding')
                ->where('supplier_id', $supplier->id)
                ->where('store_id', $storeId)
                ->whereIn('invoice_type', self::CREDIT_FUNDING_TYPES)
                ->whereNull('deleted_at')
                ->select('id', 'invoice_type', 'master_id')
                ->get();

            foreach ($creditRowsForReset as $cr) {
                $consumedAsFunder = DB::table('accounts_payment_allocation')
                    ->where('funding_source_type', $cr->invoice_type)
                    ->where('funding_source_id', $cr->master_id)
                    ->whereNull('deleted_at')
                    ->sum(DB::raw('ABS(paid_amount)'));
                $consumedAsInvoice = DB::table('accounts_payment_allocation as apa')
                    ->join('accounts_payment as ap', 'ap.id', '=', 'apa.accounts_payment_id')
                    ->where('apa.transaction_id', $cr->id)
                    ->where('apa.funding_source_type', 'accounts_payment')
                    ->where('ap.status', 2)
                    ->where('ap.account_type', 'Supplier')
                    ->whereNull('ap.deleted_at')
                    ->whereNull('apa.deleted_at')
                    ->sum(DB::raw('ABS(apa.paid_amount)'));
                DB::table('supplier_outstanding')->where('id', $cr->id)
                    ->update(['paid' => (float) $consumedAsFunder + (float) $consumedAsInvoice]);
            }

            // Payment-type rows' own `paid` was NEVER reset or recomputed by
            // this command before — only stampFullyConsumedPaymentPaid()
            // touched it, and only when consumption was EXACT and FULL.
            // Confirmed concretely on Zurich International/69: PM5497 kept a
            // stale paid=3,480.00 (its full amount) from a PRIOR run, even
            // though this fresh FIFO pass only actually allocated 1,740.00
            // of it — nothing ever pulled the stale value back down when
            // consumption became partial. Reset here too, so it's rebuilt
            // from the real, current allocations below, same as every other
            // row type.
            //
            // NOTE: unlike the non-Payment reset just above, this blind
            // zero-then-recompute IS still safe as-is even with
            // 'system'-tagged rows now surviving the wipe —
            // recalcPaymentRowsPaid() (called after processSupplier()
            // below) sums from EVERY live allocation regardless of
            // allocation_source, so a Payment row funding a surviving
            // 'system' allocation gets its correct paid restored
            // unconditionally, not just when it happens to overlap with
            // something processSupplier()'s FIFO queue revisits.
            $paymentRowCount = DB::table('supplier_outstanding')
                ->where('supplier_id', $supplier->id)
                ->where('store_id', $storeId)
                ->where('invoice_type', 'Payment')
                ->whereNull('deleted_at')
                ->count();

            $this->line("Resetting paid=0 on {$paymentRowCount} Payment row(s)...");

            DB::table('supplier_outstanding')
                ->where('supplier_id', $supplier->id)
                ->where('store_id', $storeId)
                ->where('invoice_type', 'Payment')
                ->whereNull('deleted_at')
                ->update(['paid' => 0]);

            $this->line('Re-running FIFO rebuild strictly oldest-first from scratch...');
            $this->line('');
            $this->info('--- Step-by-step trace of the matching that is about to run (reflects the TRUE post-reset state) ---');
            $this->runFifoTrace($supplier, $storeId, $orderBy);
            $this->line('');

            $result = $this->processSupplier($supplier, $storeId, false, $orderBy);
            $this->line("FIFO rebuild created {$result['allocations']} allocation(s) totaling " . number_format($result['amount'], 2));

            // Recompute EVERY Payment row's paid from its real, live outgoing
            // allocations — partial consumption included, not just the
            // exact-full-match case stampFullyConsumedPaymentPaid() below
            // still additionally verifies/stamps. This is what actually
            // fixes the PM5497-style stale value.
            $paidUpdated = $this->recalcPaymentRowsPaid($supplier, $storeId);
            if ($paidUpdated->isNotEmpty()) {
                $this->line('');
                $this->info('Recomputed paid on Payment rows from live allocations (partial consumption included):');
                $this->table(
                    ['so.id', 'voucher_no', 'amount', 'was paid', 'now paid (actual consumed)'],
                    $paidUpdated->map(fn($p) => [$p->id, $p->invoice_no, number_format($p->amount, 2),
                        number_format($p->old_paid, 2), number_format($p->new_paid, 2)])
                );
            }

            $stamped = $this->stampFullyConsumedPaymentPaid($supplier, $storeId);
            if ($stamped->isNotEmpty()) {
                $this->line('');
                $this->info('Stamping paid=amount on Payment rows fully consumed by their allocations (including is_advance=1 — confirmed safe when consumption is exact, e.g. THE GATE/194 PM2062+PM3377):');
                $this->table(
                    ['so.id', 'voucher_no', 'amount', 'was paid', 'now paid'],
                    $stamped->map(fn($s) => [$s->id, $s->invoice_no, number_format($s->amount, 2), number_format($s->old_paid, 2), number_format($s->amount, 2)])
                );
            }

            if ($apply) {
                DB::commit();
                $this->info('-> Committed.');
            } else {
                DB::rollBack();
                $this->line('-> PREVIEW ONLY (rolled back) — re-run with --apply to make this permanent.');
            }
        } catch (\Exception $e) {
            DB::rollBack();
            $this->error('Error during full reset rebuild: ' . $e->getMessage());
        }
    }

    /**
     * Recomputes `paid` on EVERY confirmed Payment row for this supplier
     * from its real, live outgoing allocations (SUM(ABS(paid_amount)) —
     * same convention as processSupplier()'s own capacity accounting),
     * partial consumption included. Unlike stampFullyConsumedPaymentPaid()
     * below (which only ever writes paid=amount, and only for the exact-
     * full-match case), this always writes the TRUE current total, whatever
     * it is — including 0 for a payment with no live allocation at all.
     *
     * Added after confirming on Zurich International/69: PM5497 kept a
     * stale paid=3,480.00 through a --full-reset-rebuild that only actually
     * allocated 1,740.00 of it — nothing previously reset or recomputed a
     * Payment row's OWN paid, only the invoice-side rows got reset. Call
     * this after processSupplier() in fullResetRebuild() (and anywhere else
     * Payment-row paid needs to be trustworthy after allocations change).
     */
    private function recalcPaymentRowsPaid($supplier, $storeId)
    {
        $paymentRows = DB::table('supplier_outstanding as so')
            ->join('accounts_payment as ap', 'ap.id', '=', 'so.master_id')
            ->where('so.supplier_id', $supplier->id)
            ->where('so.store_id', $storeId)
            ->where('so.status', 1)
            ->whereNull('so.deleted_at')
            ->where('so.invoice_type', 'Payment')
            ->where('ap.status', 2)
            ->whereNull('ap.deleted_at')
            ->where('ap.account_type', 'Supplier')
            ->select('so.id', 'so.invoice_no', 'so.amount', 'so.paid', 'so.master_id')
            ->get();

        if ($paymentRows->isEmpty()) return collect();

        // A Payment's allocations can be mixed-sign for two DIFFERENT
        // reasons, needing DIFFERENT formulas:
        //
        // (a) One deliberately net-settled receipt (e.g. PM6488, all
        //     allocation_source='system'): the accountant picked several
        //     invoices AND a return/note in one receipt and the payment's
        //     own `amount` was entered as the NET figure. Here SUM(ABS())
        //     overstates consumption (PM6488: SUM(ABS())=12,585.78 against
        //     amount=5,088.78 — impossible, since a payment can't allocate
        //     more than 2x its own amount). ABS(SUM()) is correct: exactly
        //     5,088.78.
        //
        // (b) Independent allocations that happen to share one payment
        //     (e.g. PM5915, allocation_source='rebuild'): the FIFO engine
        //     additively drew on the SAME payment to settle both real
        //     purchase debt AND a separate DebitNote row, unrelated to any
        //     single netting decision — `amount` was entered as gross cash
        //     paid. Here ABS(SUM()) UNDERSTATES consumption (PM5915:
        //     ABS(SUM())=13,306.83, a full 2,205.00 — exactly 2x DN0008's
        //     own 1,102.50 — short of the true 15,511.83 consumed, which is
        //     exactly SUM(ABS()) AND exactly equal to ap.amount). Confirmed
        //     concretely: this is precisely why the FIFO engine's own
        //     capacity tracking (processSupplier()'s $existingPaymentAllocations,
        //     same SUM(ABS()) formula) correctly saw PM5915 as fully
        //     consumed and moved on to PM5995, while ABS(SUM()) would
        //     wrongly leave it looking like it had 2,205.00 of unused
        //     capacity.
        //
        // No allocation_source tag reliably distinguishes these (a payment
        // could in principle mix 'system' and 'rebuild' rows), so instead:
        // the FIFO engine itself NEVER lets SUM(ABS()) exceed a payment's
        // own amount for allocations it creates (allocateAmt is always
        // capped at remaining `available`). So if SUM(ABS()) > amount, that
        // overshoot is only possible because `amount` was already a net
        // figure (case a) — use ABS(SUM()). Otherwise SUM(ABS()) is
        // consistent with amount and is the correct gross consumption
        // (case b, and the ordinary same-sign case, where both formulas
        // agree anyway).
        $consumed = DB::table('accounts_payment_allocation as apa')
            ->whereIn('apa.accounts_payment_id', $paymentRows->pluck('master_id'))
            ->where('apa.funding_source_type', 'accounts_payment')
            ->whereNull('apa.deleted_at')
            ->selectRaw('apa.accounts_payment_id, SUM(ABS(apa.paid_amount)) as gross_out, ABS(SUM(apa.paid_amount)) as net_out')
            ->groupBy('apa.accounts_payment_id')
            ->get()
            ->keyBy('accounts_payment_id');

        // A Payment row can ALSO be a TARGET — another payment sweeping
        // unused capacity into it (see CREDIT_FUNDING_TYPES /
        // Payment-to-Payment note; confirmed concretely: PM6819 swept
        // +0.01 into PM1350). That is a SEPARATE contribution from the
        // funder-side consumption above, not an alternative to it — PM1350
        // is simultaneously funding 13 real invoices (13,733.79) AND has
        // received a top-up as a target (0.01); paid must be the SUM of
        // both (13,733.80), not just the funder side alone. Missing this
        // was a real bug: it silently discarded the received-as-target
        // contribution, leaving exactly this class of 1-cent-or-so gap
        // sitting undetected at the edge of --diagnose's tolerance.
        $receivedAsTarget = DB::table('accounts_payment_allocation as apa')
            ->leftJoin('accounts_payment as ap2', 'ap2.id', '=', 'apa.accounts_payment_id')
            ->whereIn('apa.transaction_id', $paymentRows->pluck('id'))
            ->whereNull('apa.deleted_at')
            ->where(function ($q) use ($storeId) {
                $q->where(fn($q2) => $q2->where('apa.funding_source_type', 'accounts_payment')
                        ->where('ap2.status', 2)->whereNull('ap2.deleted_at')
                        ->where('ap2.account_type', 'Supplier')->where('ap2.store_id', $storeId))
                  ->orWhereIn('apa.funding_source_type', array_merge(self::CREDIT_FUNDING_TYPES, self::OTHER_APPLIED_SOURCES));
            })
            ->selectRaw('apa.transaction_id, SUM(apa.paid_amount) as received')
            ->groupBy('apa.transaction_id')
            ->get()
            ->keyBy('transaction_id');

        $updated = collect();
        foreach ($paymentRows as $pr) {
            $c = $consumed->get($pr->master_id);
            $grossOut = $c ? (float) $c->gross_out : 0;
            $netOut   = $c ? (float) $c->net_out : 0;
            $funderSide = $grossOut > abs((float) $pr->amount) + 0.01 ? $netOut : $grossOut;
            $targetSide = (float) ($receivedAsTarget->get($pr->id)->received ?? 0);
            $newPaid    = $funderSide + $targetSide;
            $oldPaid  = (float) $pr->paid;
            if (round($newPaid - $oldPaid, 2) != 0) {
                DB::table('supplier_outstanding')->where('id', $pr->id)->update(['paid' => $newPaid]);
                $pr->old_paid = $oldPaid;
                $pr->new_paid = $newPaid;
                $updated->push($pr);
            }
        }

        return $updated;
    }

    /**
     * Stamps paid=amount on Payment-type rows whose allocations EXACTLY and
     * FULLY consume the payment (within tolerance), regardless of is_advance.
     *
     * --fix-payment-paid deliberately skips any row with is_advance=1, since
     * "advance" usually means genuine leftover/unused capacity. But confirmed
     * concretely on THE GATE PACKAGING (194): PM2062 and PM3377 are both
     * "Advance PDC Cheque" narrations, is_advance=1, yet each has exactly ONE
     * allocation that fully matches the payment's own amount with zero
     * leftover — i.e. the "advance" describes HOW the cheque was originally
     * given (in advance of the invoice arriving), not that any capacity
     * remains unused today. Full, exact consumption is the real safety
     * signal here, more reliable than the flag alone. Still skips anything
     * with more than one allocation or a real remainder — those stay
     * ambiguous and go through --fix-payment-paid's manual-review path.
     */
    private function stampFullyConsumedPaymentPaid($supplier, $storeId, $tolerance = 0.01)
    {
        $paymentRows = DB::table('supplier_outstanding')
            ->where('supplier_id', $supplier->id)
            ->where('store_id', $storeId)
            ->where('invoice_type', 'Payment')
            ->where('status', 1)
            ->whereNull('deleted_at')
            ->get();

        $stamped = collect();

        foreach ($paymentRows as $pm) {
            $rawAllocs = DB::table('accounts_payment_allocation')
                ->where('accounts_payment_id', $pm->master_id)
                ->whereNull('deleted_at')
                ->get();

            if ($rawAllocs->count() !== 1) continue;

            $fullyConsumed = round(abs((float) $rawAllocs->first()->paid_amount) - abs((float) $pm->amount), 2);
            if (abs($fullyConsumed) > $tolerance) continue; // not an exact full match — leave for manual review

            if (round(abs(abs((float) $pm->paid) - abs((float) $pm->amount)), 2) <= $tolerance) continue; // already correct

            DB::table('supplier_outstanding')->where('id', $pm->id)->update(['paid' => $pm->amount]);

            $stamped->push((object) ['id' => $pm->id, 'invoice_no' => $pm->invoice_no, 'amount' => (float) $pm->amount, 'old_paid' => (float) $pm->paid]);
        }

        return $stamped;
    }

    // =====================================================================
    // --trace-fifo (REQUIRES --supplier_id)
    // READ-ONLY. Builds the EXACT same invoice queue and payment queue that
    // processSupplier() would build right now (same filters, same existing-
    // allocation lookups, same ordering), then step-by-step simulates the
    // two-pointer FIFO matching — printing every match/skip/advance — so a
    // stall or leftover can be SEEN directly instead of inferred from
    // aggregate numbers. Writes nothing.
    // =====================================================================

    private function traceFifo($storeId, $supplierId, $orderBy = 'created_at')
    {
        if (!$supplierId) {
            $this->error('--trace-fifo requires --supplier_id.');
            return;
        }

        $supplier = DB::table('suppliers')->where('id', $supplierId)->where('store_id', $storeId)->first();
        if (!$supplier) {
            $this->error("Supplier {$supplierId} not found in store {$storeId}.");
            return;
        }

        $this->info('--- TRACE FIFO (read-only, no writes) ---');
        $this->info("Supplier: {$supplier->name} (id={$supplier->id}), order-by: {$orderBy}");
        $this->runFifoTrace($supplier, $storeId, $orderBy);
    }

    /**
     * Builds the EXACT same invoice/payment queues processSupplier() would
     * build against whatever the CURRENT database state is at the moment
     * this is called, then simulates and prints the two-pointer matching.
     *
     * IMPORTANT: this reflects whatever is committed/visible in the current
     * transaction at call time. Called standalone (--trace-fifo), that's
     * just live data. Called from inside fullResetRebuild() AFTER the wipe/
     * reset but BEFORE commit/rollback, it reflects the TRUE reset state —
     * which is the only way to actually see what that reset's FIFO pass
     * does internally, since a rolled-back preview leaves no trace behind
     * for a separate --trace-fifo run to observe afterward.
     */
    private function runFifoTrace($supplier, $storeId, $orderBy = 'created_at')
    {
        $sortColumn = match ($orderBy) {
            'date'       => 'so.invoice_date',
            'created_at' => 'so.created_at',
            default      => 'so.id',
        };

        // ── Build invoice queue — SAME query/filters as processSupplier() ──
        // Sort column configurable — see note in processSupplier(). Credit
        // types excluded — see CREDIT_FUNDING_TYPES note at top of class.
        $invoices = DB::table('supplier_outstanding as so')
            ->where('so.supplier_id', $supplier->id)
            ->where('so.store_id', $storeId)
            ->where('so.status', 1)
            ->whereNull('so.deleted_at')
            ->whereNotIn('so.invoice_type', array_merge(['Payment'], self::CREDIT_FUNDING_TYPES, self::NON_FIFO_TYPES))
            ->orderBy($sortColumn)
            ->when(in_array($orderBy, ['date', 'created_at']), fn($q) => $q->orderBy('so.id'))
            ->select('so.id', 'so.invoice_no', 'so.invoice_type', 'so.invoice_date', 'so.amount')
            ->get();

        // Funding-source-aware — same as processSupplier()'s $existingAllocations.
        $existingAllocations = DB::table('accounts_payment_allocation as apa')
            ->leftJoin('accounts_payment as ap', 'ap.id', '=', 'apa.accounts_payment_id')
            ->whereNull('apa.deleted_at')
            ->whereIn('apa.transaction_id', $invoices->pluck('id'))
            ->where(function ($q) use ($storeId) {
                $q->where(fn($q2) => $q2->where('apa.funding_source_type', 'accounts_payment')
                        ->where('ap.store_id', $storeId)->where('ap.account_type', 'Supplier')
                        ->where('ap.status', 2)->whereNull('ap.deleted_at'))
                  ->orWhereIn('apa.funding_source_type', array_merge(self::CREDIT_FUNDING_TYPES, self::OTHER_APPLIED_SOURCES));
            })
            ->selectRaw('apa.transaction_id, SUM(apa.paid_amount) as total_allocated')
            ->groupBy('apa.transaction_id')->get()->keyBy('transaction_id');

        $invoiceQueue = [];
        foreach ($invoices as $inv) {
            $allocated   = $existingAllocations->get($inv->id);
            $alreadyPaid = $allocated ? abs((float) $allocated->total_allocated) : 0;
            $outstanding = round(abs((float) $inv->amount) - $alreadyPaid, 2);
            if ($outstanding > 0.01) {
                $invoiceQueue[] = (object) [
                    'id' => $inv->id, 'invoice_no' => $inv->invoice_no, 'type' => $inv->invoice_type,
                    'date' => $inv->invoice_date, 'outstanding' => $outstanding,
                ];
            }
        }

        // ── Build payment queue — SAME query/filters as processSupplier() ──
        $payments = DB::table('supplier_outstanding as so')
            ->join('accounts_payment as ap', function ($j) use ($storeId) {
                $j->on('ap.voucher_no', '=', 'so.invoice_no')
                  ->where('ap.store_id', $storeId)->where('ap.account_type', 'Supplier')
                  ->where('ap.status', 2)->whereNull('ap.deleted_at');
            })
            ->where('so.supplier_id', $supplier->id)->where('so.store_id', $storeId)
            ->where('so.status', 1)->whereNull('so.deleted_at')->where('so.invoice_type', 'Payment')
            // No more is_advance-first block-sort — see note in processSupplier().
            ->orderBy($sortColumn)
            ->when(in_array($orderBy, ['date', 'created_at']), fn($q) => $q->orderBy('so.id'))
            ->select('so.id as so_id', 'so.invoice_no', 'so.invoice_date', 'so.created_at', 'so.amount', 'ap.id as ap_id', 'ap.round_off', 'ap.is_advance')
            ->get();

        $paymentIds = $payments->pluck('ap_id')->toArray();
        // CORRECTED to SUM(ABS()) — see note in processSupplier().
        $existingPaymentAllocations = DB::table('accounts_payment_allocation as apa')
            ->whereIn('apa.accounts_payment_id', $paymentIds)->whereNull('apa.deleted_at')
            ->selectRaw('apa.accounts_payment_id, SUM(ABS(apa.paid_amount)) as total_out')
            ->groupBy('apa.accounts_payment_id')->get()->keyBy('accounts_payment_id');

        $paymentQueue = [];
        foreach ($payments as $pm) {
            $existingOut = $existingPaymentAllocations->get($pm->ap_id);
            $alreadyOut  = $existingOut ? (float) $existingOut->total_out : 0;
            // round_off NOT subtracted — see note in processSupplier().
            $available   = round((float) $pm->amount - $alreadyOut, 2);
            if ($available > 0.01) {
                $paymentQueue[] = (object) [
                    'ap_id' => $pm->ap_id, 'invoice_no' => $pm->invoice_no,
                    'date' => $pm->invoice_date, 'available' => $available,
                    'is_advance' => (bool) ($pm->is_advance ?? 0),
                    'funding_source_type' => 'accounts_payment',
                    'sort_key' => $orderBy === 'date' ? $pm->invoice_date : ($orderBy === 'id' ? $pm->so_id : $pm->created_at),
                ];
            }
        }

        // Credit-type funding rows — see CREDIT_FUNDING_TYPES note.
        foreach ($this->buildCreditFundingRows($supplier, $storeId, $orderBy) as $cf) {
            $paymentQueue[] = (object) [
                'ap_id' => 0, 'invoice_no' => $cf['invoice_no'],
                'date' => $cf['invoice_date'], 'available' => $cf['available'],
                'is_advance' => false,
                'funding_source_type' => $cf['funding_source_type'],
                'sort_key' => $cf['sort_key'],
            ];
        }

        // Sorted purely chronologically — see note in processSupplier() on
        // why is_advance no longer forces a block-sort.
        usort($paymentQueue, fn($a, $b) => $a->sort_key <=> $b->sort_key);

        $this->line('');
        $this->info('Invoice queue: ' . count($invoiceQueue) . ' pending row(s), total need '
            . number_format(collect($invoiceQueue)->sum('outstanding'), 2));
        $this->info('Payment queue: ' . count($paymentQueue) . ' pending row(s), total capacity '
            . number_format(collect($paymentQueue)->sum('available'), 2));
        $this->line('');

        // ── Simulate the exact two-pointer matching, logging every step ──
        $invIdx = 0; $pmIdx = 0; $step = 0;
        $traceRows = [];

        while ($invIdx < count($invoiceQueue) && $pmIdx < count($paymentQueue)) {
            $inv = $invoiceQueue[$invIdx];
            $pm  = $paymentQueue[$pmIdx];

            if ($inv->outstanding < 0.01) { $invIdx++; continue; }
            if ($pm->available < 0.01)    { $pmIdx++;  continue; }

            $allocateAmt = min($inv->outstanding, $pm->available);
            $step++;
            $traceRows[] = [
                $step, $inv->id, $inv->invoice_no, $inv->type, $inv->date,
                $pm->funding_source_type, $pm->ap_id, $pm->invoice_no, $pm->is_advance ? 'YES' : '', $pm->date,
                number_format($allocateAmt, 2),
            ];

            $inv->outstanding -= $allocateAmt;
            $pm->available    -= $allocateAmt;

            if ($inv->outstanding < 0.01) $invIdx++;
            if ($pm->available    < 0.01) $pmIdx++;
        }

        $this->table(
            ['#', 'inv.so_id', 'invoice_no', 'type', 'inv.date', 'funding_source', 'pay.ap_id', 'voucher_no', 'is_advance', 'pay.date', 'allocated'],
            $traceRows
        );

        $this->line('');
        $this->info("Loop ended: invIdx={$invIdx}/" . count($invoiceQueue) . ", pmIdx={$pmIdx}/" . count($paymentQueue));

        if ($invIdx < count($invoiceQueue) && $pmIdx >= count($paymentQueue)) {
            $remaining = collect(array_slice($invoiceQueue, $invIdx))->sum('outstanding');
            $this->warn("Payment queue exhausted FIRST — {$remaining} of invoice need remains unmatched (expected, given a real capacity shortfall).");
        }

        if ($pmIdx < count($paymentQueue) && $invIdx >= count($invoiceQueue)) {
            $leftoverPayments = collect(array_slice($paymentQueue, $pmIdx))->filter(fn($p) => $p->available > 0.01);
            $this->warn('INVOICE queue exhausted while payment(s) still have capacity — this is the leftover-capacity signature:');
            $this->table(
                ['ap_id', 'voucher_no', 'date', 'leftover available'],
                $leftoverPayments->map(fn($p) => [$p->ap_id, $p->invoice_no, $p->date, number_format($p->available, 2)])
            );
        }
    }

    // =====================================================================
    // --fix-payment-paid
    // Confirmed, unambiguous case (per supplier's own rule): a Payment row's
    // `paid` should equal its `amount` unless round-off or advance applies.
    // Restricted narrowly to only the safe shape: exactly ONE live allocation
    // exists, its amount matches the payment's own amount within tolerance,
    // and the accounts_payment record has no round_off/is_advance. Anything
    // with more than one allocation, a mismatch, or round-off/advance is
    // listed but skipped — those need manual review, same as we've done for
    // every ambiguous case this session (Sayed advance, PY0041/PY0112, etc.).
    // Preview-first, same pattern as the other fix modes.
    // =====================================================================

    private function fixPaymentPaid($storeId, $supplierId, $apply, $tolerance)
    {
        $this->info($apply
            ? '--- FIX PAYMENT PAID (LIVE — will write) ---'
            : '--- FIX PAYMENT PAID (preview only, use --apply to write) ---');

        $query = DB::table('suppliers')->where('store_id', $storeId)->where('status', 1);
        if ($supplierId) $query->where('id', $supplierId);
        $suppliers = $query->get();

        if ($suppliers->isEmpty()) {
            $this->error('No matching suppliers found.');
            return;
        }

        $totalFixed  = 0;
        $totalSkipped = 0;

        foreach ($suppliers as $supplier) {

            $mismatches = $this->diagnosePaymentRows($supplier, $storeId, $tolerance);
            if ($mismatches->isEmpty()) continue;

            $fixable = collect();
            $skipped = collect();

            foreach ($mismatches as $pm) {
                $rawAllocs = DB::table('accounts_payment_allocation')
                    ->where('accounts_payment_id', $pm->master_id)
                    ->whereNull('deleted_at')
                    ->get();

                $ap = DB::table('accounts_payment')->where('id', $pm->master_id)->first();
                $roundOff  = abs((float) ($ap->round_off ?? 0));
                $isAdvance = (bool) ($ap->is_advance ?? 0);

                $safe = $rawAllocs->count() === 1
                    && $roundOff <= $tolerance
                    && !$isAdvance
                    && round(abs((float) $rawAllocs->first()->paid_amount) - abs((float) $pm->amount), 2) <= $tolerance;

                if ($safe) {
                    $fixable->push((object) ['pm' => $pm, 'ap' => $ap, 'alloc' => $rawAllocs->first()]);
                } else {
                    $skipped->push((object) ['pm' => $pm, 'alloc_count' => $rawAllocs->count(), 'round_off' => $roundOff, 'is_advance' => $isAdvance]);
                }
            }

            if ($fixable->isEmpty() && $skipped->isEmpty()) continue;

            $this->line('');
            $this->info("=== Supplier: {$supplier->name} (id={$supplier->id}) ===");

            if ($fixable->isNotEmpty()) {
                $this->line('Safe to fix (single clean allocation, exact match, no round-off/advance):');
                $this->table(
                    ['so.id', 'voucher_no', 'amount', 'current paid', 'will become'],
                    $fixable->map(fn($f) => [
                        $f->pm->id, $f->pm->invoice_no, number_format($f->pm->amount, 2),
                        number_format($f->pm->stored_paid, 2), number_format($f->pm->amount, 2),
                    ])
                );
                if ($apply) {
                    foreach ($fixable as $f) {
                        DB::table('supplier_outstanding')->where('id', $f->pm->id)->update(['paid' => $f->pm->amount]);
                    }
                }
                $totalFixed += $fixable->count();
            }

            if ($skipped->isNotEmpty()) {
                $this->warn('Skipped — needs manual review (not a single clean match):');
                $this->table(
                    ['so.id', 'voucher_no', 'alloc_count', 'round_off', 'is_advance', 'reason'],
                    $skipped->map(fn($s) => [
                        $s->pm->id, $s->pm->invoice_no, $s->alloc_count,
                        number_format($s->round_off, 2), $s->is_advance ? 'yes' : 'no',
                        $s->alloc_count !== 1 ? "{$s->alloc_count} allocations, not 1"
                            : ($s->round_off > $tolerance ? 'has round-off' : ($s->is_advance ? 'is_advance=1' : 'amount mismatch')),
                    ])
                );
                $totalSkipped += $skipped->count();
            }
        }

        $this->line('');
        $this->info($apply
            ? "Done. Fixed {$totalFixed} row(s), skipped {$totalSkipped} row(s) needing manual review."
            : "Preview complete. {$totalFixed} row(s) would be fixed, {$totalSkipped} row(s) would be skipped. Re-run with --apply to write.");
    }

    // =====================================================================
    // --inspect-payment=<ap_id> / --inspect-invoice=<so_id>
    // READ-ONLY. Dumps every raw accounts_payment_allocation row tied to the
    // given ap.id or so.id, to see directly whether allocations are literal
    // duplicate rows (same transaction_id + accounts_payment_id + paid_amount
    // inserted more than once) or genuinely spread across distinct invoices.
    // =====================================================================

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
     * --inspect-invoice and the automatic per-mismatch breakdown in --diagnose.
     */
    private function printAllocationRows($rows)
    {
        $txIds = $rows->pluck('transaction_id')->unique();
        $apIds = $rows->pluck('accounts_payment_id')->unique();

        $invoices = DB::table('supplier_outstanding')->whereIn('id', $txIds)->get()->keyBy('id');
        $payments = DB::table('accounts_payment')->whereIn('id', $apIds)->get()->keyBy('id');

        $this->table(
            ['apa.id', 'ap.account_type', 'transaction_id', 'invoice_no (so)', 'accounts_payment_id', 'voucher_no (ap)',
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
                return [
                    $r->id, $apType, $r->transaction_id, $invoiceNo,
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
     * different question from diagnoseInvoiceRows() above: that check asks
     * "does stored paid match what allocations actually sum to" — this one
     * asks "does the total allocated even make economic sense relative to
     * the invoice's own amount", regardless of whether stored paid and the
     * allocation sum agree with each other. A row can pass the first check
     * (stored paid genuinely equals a real allocation total) and still be
     * wrong here, if too much was allocated against it in absolute terms —
     * e.g. multiple payments over-covering the same invoice. Checks every
     * row regardless of type (including Payment rows, in case one's own
     * paid was ever set larger than its amount).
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
     * Deliberately NOT restricted to a hardcoded type list (purchase/
     * purchase_return/CreditNote) — any type other than 'Payment' is checked,
     * so a type like 'Balance' (never touched by the FIFO rebuild's own
     * ->whereIn(['purchase','purchase_return','CreditNote']) query) still gets
     * its stored paid verified against real accounts_payment_allocation rows.
     */
    private function diagnoseInvoiceRows($supplier, $storeId, $tolerance)
    {
        // Credit-type rows (DebitNote/purchase_return/CreditNote) excluded —
        // their `paid` now means capacity CONSUMED as a funding source, a
        // different check, see diagnoseCreditFundingRows(). See
        // CREDIT_FUNDING_TYPES note at top of class.
        $rows = DB::table('supplier_outstanding as so')
            ->where('so.supplier_id', $supplier->id)
            ->where('so.store_id', $storeId)
            ->where('so.status', 1)
            ->whereNull('so.deleted_at')
            ->whereNotIn('so.invoice_type', array_merge(['Payment'], self::CREDIT_FUNDING_TYPES, self::NON_FIFO_TYPES))
            ->select('so.id', 'so.invoice_no', 'so.invoice_date', 'so.invoice_type', 'so.amount', 'so.paid')
            ->get();

        if ($rows->isEmpty()) return collect();

        // Funding-source-aware — an invoice can be funded by a real
        // accounts_payment row OR a credit-type funding row. See note on
        // processSupplier()'s $existingAllocations.
        $allocated = DB::table('accounts_payment_allocation as apa')
            ->leftJoin('accounts_payment as ap', 'ap.id', '=', 'apa.accounts_payment_id')
            ->whereNull('apa.deleted_at')
            ->whereIn('apa.transaction_id', $rows->pluck('id'))
            ->where(function ($q) use ($storeId) {
                $q->where(fn($q2) => $q2->where('apa.funding_source_type', 'accounts_payment')
                        ->where('ap.store_id', $storeId)->where('ap.account_type', 'Supplier')
                        ->where('ap.status', 2)->whereNull('ap.deleted_at'))
                  ->orWhereIn('apa.funding_source_type', array_merge(self::CREDIT_FUNDING_TYPES, self::OTHER_APPLIED_SOURCES));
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
     * Credit-funding rows (DebitNote/purchase_return/CreditNote): is stored
     * `paid` (= capacity consumed, checked bidirectionally — see
     * buildCreditFundingRows()) actually backed by real allocations?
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

        $consumedAsInvoice = DB::table('accounts_payment_allocation as apa')
            ->join('accounts_payment as ap', 'ap.id', '=', 'apa.accounts_payment_id')
            ->whereIn('apa.transaction_id', $rows->pluck('id'))
            ->where('apa.funding_source_type', 'accounts_payment')
            ->where('ap.status', 2)
            ->where('ap.account_type', 'Supplier')
            ->whereNull('ap.deleted_at')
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
     * Payment rows: is stored `paid` actually backed by what's been allocated OUT
     * of that payment? Also surface any unallocated remainder (potential advance) —
     * paid on a Payment row is expected to equal amount (minus round_off) unless
     * it's a genuine advance still sitting unallocated.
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

        // Same gross-vs-net question as recalcPaymentRowsPaid() (see there
        // for the full PM6488-vs-PM5915 reasoning) — a Payment's mixed-sign
        // allocations can mean either a deliberately net-settled receipt
        // (amount already net, e.g. PM6488) or independent FIFO-assigned
        // consumption sharing one payment (amount is gross, e.g. PM5915).
        // Use whichever formula is consistent with the payment's own
        // amount, same rule, so this diagnostic agrees with what actually
        // gets written to `paid`.
        $allocatedOut = DB::table('accounts_payment_allocation as apa')
            ->whereIn('apa.accounts_payment_id', $rows->pluck('master_id'))
            ->whereNull('apa.deleted_at')
            ->selectRaw('apa.accounts_payment_id, SUM(ABS(apa.paid_amount)) as gross_out, ABS(SUM(apa.paid_amount)) as net_out')
            ->groupBy('apa.accounts_payment_id')
            ->get()
            ->keyBy('accounts_payment_id');

        // See recalcPaymentRowsPaid() — a Payment row can ALSO be a
        // TARGET (another payment sweeping unused capacity into it, e.g.
        // PM6819->PM1350). Must be ADDED to the funder-side consumption
        // above, not used as an alternative to it, or this diagnostic
        // will disagree with what actually gets written.
        $receivedAsTarget = DB::table('accounts_payment_allocation as apa')
            ->leftJoin('accounts_payment as ap2', 'ap2.id', '=', 'apa.accounts_payment_id')
            ->whereIn('apa.transaction_id', $rows->pluck('id'))
            ->whereNull('apa.deleted_at')
            ->where(function ($q) use ($storeId) {
                $q->where(fn($q2) => $q2->where('apa.funding_source_type', 'accounts_payment')
                        ->where('ap2.status', 2)->whereNull('ap2.deleted_at')
                        ->where('ap2.account_type', 'Supplier')->where('ap2.store_id', $storeId))
                  ->orWhereIn('apa.funding_source_type', array_merge(self::CREDIT_FUNDING_TYPES, self::OTHER_APPLIED_SOURCES));
            })
            ->selectRaw('apa.transaction_id, SUM(apa.paid_amount) as received')
            ->groupBy('apa.transaction_id')
            ->get()
            ->keyBy('transaction_id');

        return $rows->map(function ($r) use ($allocatedOut, $receivedAsTarget) {
                $a = $allocatedOut->get($r->master_id);
                $grossOut = $a ? (float) $a->gross_out : 0;
                $netOut   = $a ? (float) $a->net_out : 0;
                $funderSide = $grossOut > abs((float) $r->amount) + 0.01 ? $netOut : $grossOut;
                $targetSide = (float) ($receivedAsTarget->get($r->id)->received ?? 0);
                $actualOut  = $funderSide + $targetSide;
                $r->stored_paid            = (float) $r->paid;
                $r->actual_allocated_out   = $actualOut;
                $r->diff                   = round($r->stored_paid - $actualOut, 2);
                // What's left of the payment's full amount after actual allocations —
                // should be ~0 for a fully-used payment; non-zero = advance or a gap.
                // round_off is NOT subtracted — confirmed on PM2061 that the full
                // amount (not amount-minus-round_off) is what's allocatable.
                $r->unallocated_remainder  = round(abs((float) $r->amount) - $actualOut, 2);
                return $r;
            })
            ->filter(fn($r) => abs($r->diff) > $tolerance)
            ->values();
    }

    /**
     * Breaks down, per invoice_type, how each row contributes to:
     *  - sum(amount):            the raw ledger figure
     *  - sum(amount - paid):     the CURRENT report formula (applied uniformly)
     *  - sum(amount + paid):     the alternate formula (for comparison only)
     * This does NOT assume which formula is "correct" per type — it just shows
     * the numbers broken out so the actual pattern can be read off, since the
     * first flip-Payment-rows guess did not reconcile.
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

            // Current (buggy) report formula, applied the same way regardless of type,
            // only counting rows individually unresolved (matches actual report behavior).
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

        // EXPECTED STRUCTURAL OFFSET: when a Payment's own `paid` is computed
        // via the gross formula (SUM(ABS()), see recalcPaymentRowsPaid()) AND
        // that same payment funds a positive-amount row (DebitNote/
        // CreditNote/purchase_return/positive Balance), that allocation's
        // value gets counted TWICE in sum(paid) across all rows — once on
        // the funded row itself (positive, same sign as its own amount) and
        // once on the Payment (also positive, since gross never nets by
        // sign). This is a deterministic, known consequence of choosing
        // capacity-accuracy over reconciliation-cleanliness for `paid` (see
        // ask_user_input discussion) — NOT a new error. Computed here so the
        // reported gap separates "expected" from "residual" (real, worth
        // chasing) discrepancy.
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

            // Only offsets payments where gross was the SELECTED formula
            // (gross <= amount) — net-selected payments (e.g. PM6488) don't
            // double-count, since net already absorbs the positive-signed
            // contribution before summing.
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

        return (object) [
            'raw_ledger'        => (float) $rawLedger,
            'buggy_outstanding' => $buggyOutstanding,
            'by_type'           => $byType,
            'expected_offset'   => round($expectedOffset, 2),
        ];
    }

    /**
     * A payment can never legitimately settle an invoice dated AFTER the
     * payment itself in the extreme (confirmed concretely: PM0065 dated
     * 2025-05-22 was once found allocated against PI3896 dated 2026-07-13,
     * over a year later — a genuine FIFO artifact from date-based queue
     * ordering). Switching processSupplier()'s queues to ORDER BY so.id
     * (see processSupplier()) fixed that class of error.
     *
     * BUT: a small residual is expected and NOT necessarily wrong — confirmed
     * concretely on NJM (supplier 82): PM0065 (2025-05-22) correctly settles
     * PI0032 (2025-05-23), a 1-day "inversion" that is actually the true,
     * correct real-world pairing (verified via id/insertion order). The
     * underlying `invoice_date` field on some payment rows appears to be
     * entered a few days early (PDC-style), independent of allocation
     * correctness. So this reports a `gap_days` and buckets into MINOR
     * (<= 30 days, almost certainly this labeling quirk, not a real error)
     * vs SIGNIFICANT (> 30 days, the kind of gap that indicated genuine
     * misallocation in the original bug — e.g. NAGARA STEEL's 7-month gaps).
     * The threshold is a heuristic, not a certainty — always worth a look
     * for a NEW significant gap, but minor ones don't need chasing.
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
     * Payments are only supposed to allocate against purchase invoices,
     * purchase returns, credit notes, or debit notes — NEVER against another
     * Payment-type row. Finds any accounts_payment_allocation row whose
     * transaction_id points to a supplier_outstanding row with
     * invoice_type = 'Payment' — a structurally anomalous pattern
     * (e.g. PM2041 allocating against PM2040) that should not occur.
     */
    /**
     * A payment allocating against ANOTHER Payment row is normally
     * structurally anomalous — BUT the live app deliberately allows this as
     * a real feature: a user can manually sweep unused capacity from one
     * payment/advance into another (save is only permitted when amounts
     * reconcile exactly). Confirmed on PM6819 (supplier 37): a 0.01 leftover
     * on PM1350 — the same rounding remainder flagged earlier as
     * "unexplained" — was later swept into PM6819 by a user, tagged
     * allocation_source='system'. That's valid and should NOT be flagged.
     *
     * The rebuild engine itself should NEVER create this pattern — its
     * queues never put a Payment row into the invoice/target side (only
     * real purchase/Balance/credit-type rows are targets) — so a
     * 'rebuild'-tagged Payment-to-Payment row would mean something is
     * actually wrong (a bug, not a user action) and IS worth flagging.
     * Only 'rebuild'-tagged rows are treated as anomalous here.
     */
    private function diagnosePaymentToPaymentAllocations($supplier, $storeId)
    {
        return collect(DB::table('accounts_payment_allocation as apa')
            ->join('supplier_outstanding as target_so', 'target_so.id', '=', 'apa.transaction_id')
            ->join('accounts_payment as paying_ap', 'paying_ap.id', '=', 'apa.accounts_payment_id')
            // target_so.master_id links back to the TARGET payment's own
            // accounts_payment record — its status tells us directly whether
            // this "target" payment was cancelled/reversed (status=0), which
            // per business rule should mean it has ZERO allocations at all.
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
     * Traces every accounts_payment_allocation row sitting on this supplier's
     * non-Payment rows (invoices, Balance, etc.) back to its accounts_payment
     * record, and checks whether that payment is properly linked back to a
     * supplier_outstanding 'Payment' row (via master_id) for THIS SAME supplier.
     * If it isn't, the allocation's "paid" contribution has no corresponding
     * entry in this supplier's own Payment-row total — which is exactly the
     * kind of gap that would separate raw ledger sum(amount) from the
     * Outstanding view, even though each side's own paid/allocated check
     * passes in isolation.
     */
    /**
     * NOTE: the INNER JOIN to accounts_payment below naturally scopes this
     * check to accounts_payment-funded allocations only — a credit-funded
     * allocation has accounts_payment_id=0, which matches no real ap.id, so
     * it's excluded automatically (correct: those are legitimately not
     * accounts_payment-funded — see CREDIT_FUNDING_TYPES note at top of
     * class). This means this check still does exactly what it should: it
     * flags a real Payment mistakenly funding a DebitNote/purchase_return/
     * CreditNote row's transaction_id directly (bypassing
     * buildCreditFundingRows() entirely) — which is a different, real
     * anomaly worth catching, distinct from the normal PM6488-style
     * same-batch netting (which funds the credit doc's OWN transaction_id,
     * not another unrelated invoice's).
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

        // Payments that ARE properly linked back to this supplier via a
        // supplier_outstanding 'Payment' row's master_id.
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

        // For each orphaned ap.id, find out who (if anyone) it IS linked to —
        // tells us whether it's a cross-supplier misallocation (linked to a
        // DIFFERENT supplier's Payment row) or a dangling link (not linked to
        // any supplier's Payment row at all, active or deleted).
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
