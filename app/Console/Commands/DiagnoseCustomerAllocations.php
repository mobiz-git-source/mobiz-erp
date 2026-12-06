<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * READ-ONLY diagnostic for the customer side, mirroring supplier:rebuild-allocations --diagnose.
 *
 * Why this needs its own command instead of reusing the supplier logic:
 * customer allocations do NOT have a single allocation ledger the way
 * accounts_payment_allocation is for suppliers. invoice_outstanding.paid is
 * incremented directly ($invoice->paid = $invoice->paid + $amount) from FOUR
 * separate write paths, each with its own "tracking" table that is NOT the
 * source of truth and can drift from it:
 *
 *   1. Web group/individual receipts  -> CustomerGroupController::cheque_collection_store()
 *                                         and payment_collection_new_store()
 *                                         write cheque_collection_detail (invoice_id, amount),
 *                                         confirmed via cheque_collection_master.status = 2.
 *   2. Web advance allocation         -> CustomerGroupController::advance_collection_new_store()
 *                                         writes sales_payment_collection (invoice_outstanding_id, amount),
 *                                         master_id -> payment_collection_master.status = 2.
 *   3. App / van collection           -> GoodsOutApiController::collection_post()
 *                                         -> PaymentCollection::create_collection() (model, not
 *                                         inspected here) also writes sales_payment_collection rows
 *                                         against payment_collection_master.status = 2.
 *
 *   4. Customer Refund (2026-10-07) -> AccountsPaymentsController (Payments, account_type='Customer')
 *                                         writes accounts_payment_allocation (transaction_id =
 *                                         invoice_outstanding.id, paid_amount signed like the target
 *                                         row), live = accounts_payment.status 2 and not deleted. The
 *                                         refund's own ledger row is invoice_type 'Payment' with
 *                                         master_id = accounts_payment.id; its paid should equal
 *                                         -SUM(paid_amount) of its allocations. So
 *                                         accounts_payment_allocation is no longer supplier-only:
 *                                         every query against it must filter ap.account_type.
 *
 * NOTE: the model is named PaymentCollection but its table is `sales_payment_collection`
 * (confirmed via SHOW TABLES against mobiz_van) -- model/table names diverge here.
 *
 * Three independent checks live in this command (pick one via flags):
 *
 *   (default)          paid-vs-allocation: recompute invoice_outstanding.paid from
 *                       confirmed cheque_collection_detail + sales_payment_collection rows.
 *   --self-consistency credit-side rows (Receipt etc.) should always have amount == paid
 *                       by construction; a drift here silently skews running balances
 *                       without ever showing up in the default check.
 *   --receipt-vs-master a Receipt row's total should equal
 *                       cheque_collection_master.amount - round_off (round_off is stored
 *                       with the sign already meaning "apply this adjustment"; confirmed
 *                       against live data that the existing code's amount - round_off is
 *                       correct, so this check currently exists to catch a genuine drift
 *                       elsewhere, not the sign hypothesis originally suspected).
 *
 * This does NOT rebuild/fix anything yet -- diagnose only, on purpose, so the
 * mismatch pattern(s) can be confirmed before any write logic is written.
 */
class DiagnoseCustomerAllocations extends Command
{
    protected $signature = 'customer:diagnose-allocations
                            {--customer_id= : Specific customer ID (optional, runs all if not given)}
                            {--store_id=16 : Store ID}
                            {--tolerance=0 : Amount difference to treat as a real mismatch. CONFIRMED FIX (2026-08-05): default changed from 0.01 to 0 -- every real bug found in this whole investigation (the RV0193 round_off case, the RV0303 over-application case) was exactly 0.01, precisely the size the old default silently excluded. A default tolerance the same size as the class of bug it exists to catch means forgetting to override it (easy to do, since it was never required) systematically misses exactly that bug. Override explicitly with a nonzero value only if you deliberately want to ignore sub-cent noise.}
                            {--details : Also dump the raw cheque_collection_detail / sales_payment_collection rows for each mismatched invoice}
                            {--self-consistency : READ-ONLY. Instead of the paid-vs-allocation check, verify that credit-side rows (Receipt/GR/DR/RV -- anything NOT a debit invoice) have amount == paid, which should always hold by construction since those rows are created with both set equal at the moment of collection. A drift here throws off running-balance totals without ever showing up in the paid-vs-allocation check.}
                            {--debit-types=sales,Balance,purchase,salesreturn,payment_voucher : Comma-separated invoice_type values treated as debit/invoice-side rows (things that get paid down via allocations); everything else is treated as credit-side and checked for amount == paid. Confirmed distinct types so far (customer 4600): Balance, Receipt, sales, salesreturn. payment_voucher added 2026-10-04: a voucher starts unpaid and is settled later by a receipt, so an unpaid voucher (e.g. PV0601, customer 5711) is normal, not drift -- adjust this list if other stores/customers use additional types.}
                            {--receipt-vs-master : READ-ONLY. For each cheque_collection_master (a confirmed receipt), sum the ABS(amount) of every invoice_outstanding "Receipt" row tied to it and compare against master.amount - master.round_off (round_off sign convention confirmed against live data -- amount - round_off is correct, not amount + round_off).}
                            {--receipt-to-receipt : READ-ONLY. CONFIRMED (customer 4339, GR0041/GR0653): finds any allocation (web cheque_collection_detail or app/van sales_payment_collection) whose TARGET is itself a Receipt-type invoice_outstanding row belonging to a DIFFERENT master -- i.e. one receipt allocated directly against another receipt own row, rather than against a real sales/Balance/etc invoice. Confirmed distinct from --receipt-vs-applied: that check only validates a master against its OWN detail rows and correctly finds nothing wrong when round_off is accounted for -- it was never designed to see a LATER, separate receipt targeting the first receipt row. No confirmed business feature for this exists on the AR/web side (unlike the deliberate, tagged "allocate against payment" sweep on the AP side) -- every occurrence is flagged for manual review, not auto-excluded.}
                            {--receipt-vs-applied : READ-ONLY. Runs TWO checks: (1) web/cheque path -- for each cheque_collection_master, compare the receipt row(s) own |paid| total against SUM(cheque_collection_detail.amount) actually applied to real invoices under that same master. (2) app/van path (added 2026-08-05 after a confirmed production case, RV0303/SI3516: payment_collection_master.total_amount-round_off=17400.59, but sales_payment_collection actually applied 17400.60 to SI3516 -- invisible to every other check, since SI3516.paid matched its own allocation row exactly) -- compares payment_collection_master.total_amount-round_off against SUM(sales_payment_collection.amount) for that master. These come from independently-supplied values with no server-side check that they agree -- this is the leading suspect for a sub-cent aggregate drift that does not show up in any single-row check.}
                            {--receipt-vs-master-app : READ-ONLY. Same idea as --receipt-vs-master, but for the APP/VAN collection path (GoodsOutApiController::collection_post -> PaymentCollection::create_collection). Unlike the web path, invoice_outstanding.master_id links DIRECTLY to payment_collection_master.id (no cheque_receipt_id indirection). CONFIRMED BUG (customer 4600, receipts RV0286/RV0287): the app path writes the Receipt row using total_amount alone, never subtracting round_off -- exact root cause of a 0.56 aggregate drift, reproduced to the cent. Compares ABS(invoice_outstanding.amount) against payment_collection_master.total_amount - round_off.}
                            {--fix-receipt-vs-master-app : Preview (or, with --apply, correct) app-path Receipt rows whose invoice_outstanding.amount/paid does not match SUM(sales_payment_collection.amount) actually applied to real invoices under that same payment_collection_master. Root cause confirmed and already fixed going forward in PaymentCollection::create_collection() (2026-07-30, "- round_off" not "+ round_off") -- this backfills rows written before that fix. Sets amount = paid = -(confirmed applied total). Rows with NO confirmed allocation at all are skipped and listed separately for manual review (different problem -- an orphan, not a formula drift). Preview by default -- pass --apply to write.}
                            {--apply : Used with --fix-receipt-vs-master-app. Actually perform the write. Without this flag, only previews.}
                            {--max-diff=25 : Used with --fix-receipt-vs-master-app. Safety ceiling -- rows whose |diff| exceeds this are NEVER auto-corrected (even with --apply), regardless of tolerance. Every round_off-driven diff confirmed so far has been under a few dollars; a diff far above that (e.g. hundreds or thousands) is a strong signal of a different, unrelated data problem -- such as a sales_payment_collection row misattributed to the wrong master -- where blindly applying this formula could overwrite a correct number with a coincidentally-matching wrong one. Such rows are listed separately for manual review and are never written, with or without --apply.}
                            {--cancelled-with-allocation : READ-ONLY. Confirmed in production (SI15136 / invoice_outstanding.id=81174, cancelled while cheque_collection_detail.cheque_receipt_id=3328 / GR2543 was still allocated against it -- GoodsOutController::cancel_confirm()/soSaleCancel() never checked this before flipping status=0, now fixed there and with DB triggers as a backstop). This finds every invoice_outstanding row with status=0 that STILL has a confirmed allocation against it (web cheque_collection_detail, app/van sales_payment_collection, or advance-allocation sales_payment_collection), across ALL customers for the given store_id (or all stores if --store_id is omitted). Does not fix anything -- correction depends on a business decision per case (reverse the cancellation? free the payment as unallocated credit? reapply elsewhere?) that this command cannot make on its own.}
                            {--stale-allocation-details : READ-ONLY. Confirmed in production (sales_payment_collection.id=19955, RV0180/SI0392) -- reverseAllocationsForReceipt() now soft-deletes an allocation detail row the moment its receipt is reversed/cancelled, so going forward this cannot recur, but historical rows reversed/cancelled BEFORE that fix was deployed are still sitting with deleted_at=NULL, indistinguishable from a live allocation to anyone querying the raw table directly -- exactly the confusion that surfaced this row in the first place. Finds every case across all three paths (app/sales_payment_collection via payment_collection_master.status=0, web/cheque_collection_detail via cheque_collection_master.status=0, and advance-allocation sales_payment_collection via cheque_collection_group_customer.status=0) where the master is reversed/cancelled but the detail row itself was never marked. Highlights only -- does not write anything; use --apply-stale-fix to actually mark them.}
                            {--apply-stale-fix : LIVE WRITE. Used with --stale-allocation-details. Soft-deletes (sets deleted_at) every row --stale-allocation-details finds, exactly matching what reverseAllocationsForReceipt() does for new reversals going forward. Safe to run at any time -- only ever touches rows whose master is definitively status=0, and only ever sets deleted_at on rows that currently have none.}
                            {--cancelled-balance-tally : READ-ONLY. Confirmed in production (customer 4744, ZAFRAN HAFEZ GENERAL TR LLC): invoice_outstanding.id=16841 (SI0078, invoice_type=Balance, narration="Opening Balance Tally", amount=230.75) has status=0 (cancelled), but the receipt that originally settled it -- id=22727, RV0044, invoice_type=Receipt, amount=paid=-230.75 -- is still status=1 (active), so it still counts toward the customer running balance. Unlike --cancelled-with-allocation, this pairing has NO row in cheque_collection_detail or sales_payment_collection at all (it is a historical bulk opening-balance migration that zeroed out old debits directly against matching receipts, never through a formal allocation table) -- so --cancelled-with-allocation structurally cannot see it. Matching here is heuristic (customer_id + store_id + ABS(amount) between a cancelled Balance row and an active Receipt row, since no FK links them) -- every match is flagged for manual review, not auto-excluded or auto-corrected; verify narration/dates before acting on any result.}
                            {--cancelled-receipt-with-live-allocation : READ-ONLY. Confirmed in production (customer 4310, RV0556/SI4639): invoice_outstanding.id for RV0556 (invoice_type=Receipt) is status=0 (cancelled), but its OWN payment_collection_master (id=4063) is still status=2 (confirmed) and its sales_payment_collection row (id=6136, amount=441.00, deleted_at=NULL) is still live and applied against SI4639 (invoice_outstanding.id=25833, amount=paid=441.00, status=1 -- healthy in isolation). Distinct from --cancelled-with-allocation (which looks at the TARGET invoice being cancelled -- SI4639 is not) and --stale-allocation-details (which looks at the MASTER being cancelled -- pcm.status here is 2, not 0). This is a third, previously-uncovered case: the RECEIPTS OWN invoice_outstanding row was cancelled without that cancellation ever cascading to reverse the money it had already applied elsewhere. Checks both the app/van path (invoice_outstanding.master_id -> payment_collection_master.id directly) and the web path (invoice_outstanding.master_id -> cheque_collection_master.cheque_receipt_id). Flagged for manual review only -- does not write anything.}
                            {--cancelled-receipt-header-live-io : READ-ONLY. Confirmed in production (customer 4311, GR0024): cheque_collection_group_customer.id=121 (invoice_no GR0024) has status=0 (cancelled at the RECEIPT HEADER level), but invoice_outstanding.id=20021 (GR0024 itself) is still status=1 (active) with paid=-116.00 fully counted -- and, unlike every other confirmed case today, there is NO allocation row at all (no cheque_collection_detail, no sales_payment_collection) backing it either way. This is the mirror image of --cancelled-receipt-with-live-allocation: there the RECEIPT io row was cancelled while its header/application stayed live; here the HEADER (cheque_collection_group_customer for web, payment_collection_master for app/van) was cancelled while the receipts own io row and paid were never touched. Invisible to every allocation-based check in this file because there is no allocation to key off of -- the only signal is the header/io status disagreement itself. Flagged for manual review only -- does not write anything.}
                            {--paid-balance : READ-ONLY. Per customer, the sum of paid across all active invoice_outstanding rows should be zero -- every amount marked paid on an invoice/return/voucher must be matched by the same amount marked used on a receipt or credit row. Catches gaps every per-row check misses (confirmed 2026-10-04: GR0478 line 16200 / customer 5060 had no Receipt row, 98.07; SR1308 / customer 694 ledger row soft-deleted while still offset in GR0116, 361.20). Lists each unbalanced customer, then which receipts do not balance for them.}
                            {--allocation-without-receipt-row : READ-ONLY. Confirmed in production (customer 2029 and ~50 others, receipt GR0003, cheque_collection_master.id=91, posted 2025-05-12): 85 live, confirmed cheque_collection_detail rows exist -- correctly recording money applied to real invoice_outstanding rows (e.g. detail id=1693, invoice_id=18850/24OS6634, customer_id=2029, amount=1386.00) -- but NOT ONE Receipt-type invoice_outstanding row was ever created for GR0003, for ANY of the ~50 customers it paid. The allocation and the paid-side update both happened correctly; only the credit-side ledger entry recording "this customer received money from GR0003" is missing. Confirmed via CustomerGroupController::payment_collection_new_store() -- the current code (line ~1658, customer_type != Individual branch) DOES create one Receipt-type invoice_outstanding row per allocation, and a same-day cross-check (GR2671, 2026-08-21, 19 customers) confirmed that code path works correctly today -- so this is an isolated pre-fix historical gap, not an active bug. This is the inverse of --cancelled-with-allocation (which finds an allocation against a row that is cancelled): this finds an allocation with NO Receipt row at all, cancelled or otherwise. Checks both the web path (cheque_collection_detail/cheque_collection_group_customer, excluding customer_type=Group rebate rows, which correctly never get their own Receipt row -- see confirmed GR2671/RB0001 pattern) and the app/van path (sales_payment_collection/payment_collection_master). Flagged for manual review only -- does not write anything.}';

    protected $description = 'READ-ONLY. Report invoice_outstanding paid/amount mismatches for customers (paid-vs-allocation, credit-row self-consistency, receipt-vs-master round_off check, or receipt-to-receipt allocation).';

    public function handle()
    {
        $storeId    = (int) $this->option('store_id');
        $customerId = $this->option('customer_id');
        $tolerance  = (float) $this->option('tolerance');
        $showDetails = (bool) $this->option('details');

        if ($this->option('self-consistency')) {
            $debitTypes = array_map('trim', explode(',', $this->option('debit-types')));
            return $this->runSelfConsistency($storeId, $customerId, $tolerance, $debitTypes);
        }

        if ($this->option('receipt-vs-master')) {
            return $this->runReceiptVsMaster($storeId, $customerId, $tolerance);
        }

        if ($this->option('receipt-to-receipt')) {
            return $this->runReceiptToReceiptAllocations($storeId, $customerId);
        }

        if ($this->option('receipt-vs-applied')) {
            $this->runReceiptVsApplied($storeId, $customerId, $tolerance);
            $this->line('');
            return $this->runReceiptVsAppliedApp($storeId, $customerId, $tolerance);
        }

        if ($this->option('receipt-vs-master-app')) {
            return $this->runReceiptVsMasterApp($storeId, $customerId, $tolerance);
        }

        if ($this->option('fix-receipt-vs-master-app')) {
            return $this->runFixReceiptVsMasterApp($storeId, $customerId, $tolerance, (bool) $this->option('apply'), (float) $this->option('max-diff'));
        }

        if ($this->option('cancelled-with-allocation')) {
            return $this->runCancelledWithAllocation($storeId, $customerId);
        }

        if ($this->option('stale-allocation-details')) {
            return $this->runStaleAllocationDetails($storeId, $customerId);
        }

        if ($this->option('cancelled-balance-tally')) {
            return $this->runCancelledBalanceTally($storeId, $customerId);
        }

        if ($this->option('cancelled-receipt-with-live-allocation')) {
            return $this->runCancelledReceiptWithLiveAllocation($storeId, $customerId);
        }

        if ($this->option('cancelled-receipt-header-live-io')) {
            return $this->runCancelledReceiptHeaderLiveIo($storeId, $customerId);
        }

        if ($this->option('paid-balance')) {
            return $this->runPaidBalance($storeId, $customerId, $tolerance);
        }

        if ($this->option('allocation-without-receipt-row')) {
            return $this->runAllocationWithoutReceiptRow($storeId, $customerId);
        }

        // ✅ CONFIRMED FIX (2026-08-05): per store owner -- running one
        // check at a time across several separate command invocations was
        // tedious. When no specific mode flag is given, this now runs
        // EVERY read-only check in sequence in one go, each clearly
        // separated, instead of just the original default paid-vs-
        // allocation check alone. Write-mode flags
        // (--fix-receipt-vs-master-app, --apply-stale-fix) are
        // deliberately never part of this -- those still require an
        // explicit, individual invocation, since they modify data.
        $debitTypes = array_map('trim', explode(',', $this->option('debit-types')));

        $this->runDefaultPaidVsAllocations($storeId, $customerId, $tolerance, $showDetails);
        $this->line('');
        $this->runSelfConsistency($storeId, $customerId, $tolerance, $debitTypes);
        $this->line('');
        $this->runReceiptVsApplied($storeId, $customerId, $tolerance);
        $this->line('');
        $this->runReceiptVsAppliedApp($storeId, $customerId, $tolerance);
        $this->line('');
        $this->runReceiptVsMasterApp($storeId, $customerId, $tolerance);
        $this->line('');
        $this->runReceiptVsMaster($storeId, $customerId, $tolerance);
        $this->line('');
        $this->runReceiptToReceiptAllocations($storeId, $customerId);
        $this->line('');
        $this->runCancelledWithAllocation($storeId, $customerId);
        $this->line('');
        $this->runStaleAllocationDetails($storeId, $customerId);
        $this->line('');
        $this->runCancelledBalanceTally($storeId, $customerId);
        $this->line('');
        $this->runCancelledReceiptWithLiveAllocation($storeId, $customerId);
        $this->line('');
        $this->runCancelledReceiptHeaderLiveIo($storeId, $customerId);
        $this->line('');
        $this->runAllocationWithoutReceiptRow($storeId, $customerId);
        $this->line('');
        $this->runPaidBalance($storeId, $customerId, $tolerance);
    }

    /**
     * ✅ CONFIRMED FIX (2026-08-26): every diff/comparison in this file was
     * hardcoded to round(x, 2) -- but currency decimal precision is NOT
     * fixed at 2dp across stores; it's set per store (some use 2dp, some
     * 3dp), per the same store-specific Currancy lookup already
     * established in CustomerGroupController and PaymentCollectionApi.
     * A store using 3dp could have a genuine 0.001-scale drift silently
     * rounded away by a hardcoded round(x, 2) here, exactly the kind of
     * "tolerance the same size as the bug it exists to catch" problem
     * already called out for the old default --tolerance=0.01 above.
     */
    private $decimalsCache = [];

    private function getStoreDecimals($storeId)
    {
        if (!array_key_exists($storeId, $this->decimalsCache)) {
            $this->decimalsCache[$storeId] = (int) (\App\Models\Currancy::where('store_id', $storeId)
                ->where('is_default', 1)
                ->whereNull('deleted_at')
                ->value('no_of_decimals') ?? 2);
        }
        return $this->decimalsCache[$storeId];
    }

    private function runDefaultPaidVsAllocations($storeId, $customerId, $tolerance, $showDetails)
    {
        $decimals = $this->getStoreDecimals($storeId);
        $this->info('--- DIAGNOSE CUSTOMER ALLOCATIONS (read-only, no writes) ---');
        $this->info("Store: {$storeId}" . ($customerId ? " | Customer: {$customerId}" : ' | All customers'));
        $this->info("Tolerance: {$tolerance}");
        $this->line('');

        $mismatches = $this->diagnosePaidVsAllocations($storeId, $customerId, $tolerance);

        if ($mismatches->isEmpty()) {
            $this->info('No mismatches found within tolerance.');
            return;
        }

        $orphaned = $mismatches->filter(fn($m) => $m->flag === 'ORPHANED');
        $realMismatch = $mismatches->filter(fn($m) => $m->flag === 'MISMATCH');

        if ($orphaned->isNotEmpty()) {
            $this->warn("ORPHANED: paid is non-zero but NO confirmed allocation row exists (web, app or customer refund) -- {$orphaned->count()} row(s):");
            $this->table(
                ['io.id', 'invoice_no', 'invoice_type', 'customer_id', 'amount', 'stored_paid'],
                $orphaned->map(fn($m) => [
                    $m->id, $m->invoice_no, $m->invoice_type, $m->customer_id,
                    number_format($m->amount, $decimals), number_format($m->stored_paid, $decimals),
                ])
            );
            $this->line('  -> paid was set with no traceable allocation row at all. Likely a direct/manual');
            $this->line('     update, a bypassed write path, or an allocation whose master record got');
            $this->line('     cancelled/deleted after paid was already incremented.');
            $this->line('');
        }

        if ($realMismatch->isNotEmpty()) {
            $this->warn("MISMATCH: stored paid != recomputed sum(web + app + customer refund allocations) -- {$realMismatch->count()} row(s):");
            $this->table(
                ['io.id', 'invoice_no', 'invoice_type', 'customer_id', 'amount', 'stored_paid', 'web_alloc', 'app_alloc', 'refund', 'computed_paid', 'diff'],
                $realMismatch->map(fn($m) => [
                    $m->id, $m->invoice_no, $m->invoice_type, $m->customer_id,
                    number_format($m->amount, $decimals), number_format($m->stored_paid, $decimals),
                    number_format($m->web_allocated, $decimals), number_format($m->app_allocated, $decimals),
                    number_format($m->refund_allocated, $decimals),
                    number_format($m->computed_paid, $decimals), number_format($m->diff, $decimals),
                ])
            );
            $this->line('  -> positive diff: paid is HIGHER than what confirmed allocations justify');
            $this->line('     (over-stated payment -- customer looks like they paid more than they did).');
            $this->line('  -> negative diff: paid is LOWER than what confirmed allocations justify');
            $this->line('     (under-stated payment -- customer looks like they owe more than they do).');
            $this->line('');
        }

        $this->info('Totals:');
        $this->line('  Orphaned rows: ' . $orphaned->count() . ', paid total: ' . number_format($orphaned->sum('stored_paid'), $decimals));
        $this->line('  Mismatched rows: ' . $realMismatch->count() . ', net diff: ' . number_format($realMismatch->sum('diff'), $decimals));

        if ($showDetails) {
            $this->line('');
            $this->info('--- Raw allocation rows for each mismatched/orphaned invoice ---');
            foreach ($mismatches as $m) {
                $this->line('');
                $this->line("io.id = {$m->id} ({$m->invoice_no}, type={$m->invoice_type}, customer_id={$m->customer_id})");
                $this->dumpRawAllocations($m->id, $decimals);
            }
        }
    }

    /**
     * Leading suspect for the aggregate sub-cent drift: for an Individual
     * customer, payment_collection_new_store creates ONE lump "Receipt" row
     * with paid = -1 * request->allocated_amount (a value supplied directly
     * by the frontend, never validated server-side) -- while the REAL money
     * movement against actual invoices happens in a separate loop over
     * request->collected_amount[], which increments each invoice's paid and
     * writes cheque_collection_detail rows using its own $detail values.
     *
     * Nothing in the backend checks that allocated_amount actually equals
     * sum(collected_amount[]). If the frontend ever sends a slightly
     * different allocated_amount than what it actually submitted per-invoice
     * (stale value, different rounding point, etc.), the Receipt row's paid
     * silently disagrees with what was really applied -- invisible to every
     * other check here, since paid-vs-allocation skips Receipt rows and
     * self-consistency only checks the Receipt row against its own amount.
     *
     * For Group receipts this gap structurally cannot occur (each invoice
     * gets its own mirrored per-invoice Receipt row using the exact same
     * $detail variable as its cheque_collection_detail row), so a real drift
     * here should concentrate on Individual-type receipts.
     */
    private function runReceiptVsApplied($storeId, $customerId, $tolerance)
    {
        $decimals = $this->getStoreDecimals($storeId);
        $this->info('--- RECEIPT TOTAL vs ACTUALLY-APPLIED cheque_collection_detail (read-only, no writes) ---');
        $this->info("Store: {$storeId}" . ($customerId ? " | Customer: {$customerId}" : ' | All customers'));
        $this->line('');

        // Two clean steps rather than one query with a left-joined ccd fan-out
        // (which would inflate SUM(io.paid) once per matching detail row).
        $receiptTotals = DB::table('invoice_outstanding as io')
            ->join('cheque_collection_master as ccm', function ($j) use ($storeId) {
                $j->on('ccm.cheque_receipt_id', '=', 'io.master_id')
                  ->where('ccm.store_id', $storeId)
                  ->where('ccm.status', 2);
            })
            // ✅ CONFIRMED FIX (2026-08-04): io.master_id is just an
            // autoincrement int -- without confirming the match positively,
            // an APP-path Receipt row (master_id = a payment_collection_master
            // .id) can coincidentally equal some WEB-path
            // cheque_collection_master.cheque_receipt_id, getting silently
            // pulled into that unrelated receipt's totals here. Confirmed in
            // production: RV0193 (payment_collection_master.id=3183, an
            // app-path receipt) coincidentally shares its number with
            // cheque_collection_master.cheque_receipt_id=3183 (a different,
            // genuinely web-path GroupChequeCollection) -- meaning the
            // "801.00 diff" this check reported for that web receipt may be
            // partly or entirely contaminated by RV0193's own, unrelated
            // paid value being folded in. Fixed by joining through to the
            // receipt's own invoice_no (cheque_collection_group_customer,
            // reached via ccm.cheque_receipt_id) and requiring io.invoice_no
            // to match it -- a positive, reliable confirmation instead of
            // trusting the join alone.
            ->join('cheque_collection_group_customer as gcc', 'gcc.id', '=', 'ccm.cheque_receipt_id')
            ->whereColumn('io.invoice_no', 'gcc.invoice_no')
            ->where('io.store_id', $storeId)
            ->where('io.status', 1)
            ->whereNull('io.deleted_at')
            ->where('io.invoice_type', 'Receipt')
            ->when($customerId, fn($q) => $q->where('io.customer_id', $customerId))
            // ✅ CONFIRMED FIX (2026-08-05): changed from SUM(ABS(io.paid))
            // to ABS(SUM(io.paid)) -- see full explanation on the matching
            // change to applied_total below.
            ->selectRaw('ccm.id as ccm_id, ccm.cheque_receipt_id, ccm.amount as master_amount,
                         ccm.round_off, ABS(SUM(io.paid)) as receipt_paid_total,
                         GROUP_CONCAT(DISTINCT io.customer_id) as customer_ids')
            ->groupBy('ccm.id', 'ccm.cheque_receipt_id', 'ccm.amount', 'ccm.round_off')
            ->get()
            ->keyBy('ccm_id');

        // ✅ CONFIRMED FIX (2026-08-05): this query previously had NO
        // customer_id filter at all, even when $customerId was provided --
        // confirmed in production for customer 4468 (ccm.id=752, a
        // Group-type receipt shared by ~25 customers): receipt_paid_total
        // correctly showed just 4468's own 261.68, but applied_total
        // summed EVERY customer's cheque_collection_detail rows under this
        // shared master, producing a wildly wrong -399,501.53. Scoping
        // this to the same customer_id filter as $receiptTotals above
        // fixes it -- for a single-customer receipt this filter is a
        // no-op (nothing else shares the master), so this doesn't change
        // any of the individual-customer results already fixed today.
        //
        // ✅ CONFIRMED FIX (2026-08-05), second issue on the same
        // customer: changed from SUM(ccd.amount) to ABS(SUM(ccd.amount)).
        // Confirmed in production: customer 4468's one allocation row
        // under this master (id=6537) is amount=-261.68, tied to what
        // looks like a rebate/adjustment-style invoice (invoive_no='27'),
        // while receipt_paid_total is naturally positive (261.68). Taking
        // ABS() per-row before summing would be wrong if a receipt
        // genuinely has offsetting positive/negative entries meant to net
        // against each other -- so the sum happens first (preserving real
        // netting), and only the FINAL total is made sign-consistent with
        // the other side of the comparison.
        // ✅ CONFIRMED FIX (2026-08-27): missing whereNull('ccd.deleted_at')
        // -- same gap and same root cause confirmed in diagnosePaidVsAllocations()
        // above (store 10, SI1066/RV1274-1276), a soft-deleted allocation
        // was still being summed into applied_total.
        $appliedTotals = DB::table('cheque_collection_detail as ccd')
            ->whereIn('ccd.cheque_collection_master_id', $receiptTotals->pluck('ccm_id'))
            ->whereNull('ccd.deleted_at')
            ->when($customerId, fn($q) => $q->where('ccd.customer_id', $customerId))
            ->selectRaw('ccd.cheque_collection_master_id, ABS(SUM(ccd.amount)) as applied_total')
            ->groupBy('ccd.cheque_collection_master_id')
            ->get()
            ->keyBy('cheque_collection_master_id');

        $mismatches = collect();
        foreach ($receiptTotals as $ccmId => $r) {
            $applied = $appliedTotals->get($ccmId);
            $appliedTotal = $applied ? (float) $applied->applied_total : 0.0;
            $receiptTotal = (float) $r->receipt_paid_total;
            $diff = round($receiptTotal - $appliedTotal, $decimals);
            if (abs($diff) > $tolerance) {
                $mismatches->push((object) [
                    'ccm_id' => $r->ccm_id, 'cheque_receipt_id' => $r->cheque_receipt_id,
                    'customer_ids' => $r->customer_ids, 'receipt_paid_total' => $receiptTotal,
                    'applied_total' => $appliedTotal, 'diff' => $diff,
                ]);
            }
        }

        if ($mismatches->isEmpty()) {
            $this->info('No receipt-vs-applied drift found within tolerance.');
            return;
        }

        $this->warn("Receipts where Receipt row(s) |paid| total != actually-applied cheque_collection_detail total -- {$mismatches->count()} row(s):");
        $this->table(
            ['ccm.id', 'cheque_receipt_id', 'customer_id(s)', 'receipt_paid_total', 'applied_total', 'diff'],
            $mismatches->map(fn($m) => [
                $m->ccm_id, $m->cheque_receipt_id, $m->customer_ids,
                number_format($m->receipt_paid_total, $decimals), number_format($m->applied_total, $decimals),
                number_format($m->diff, $decimals),
            ])
        );
        $this->line('  -> positive diff: the Receipt row claims MORE money received than was actually');
        $this->line('     applied to real invoices via cheque_collection_detail (likely an advance/excess');
        $this->line('     amount folded into allocated_amount without a matching invoice line -- check');
        $this->line('     whether isExcessAmount/isadvanceAmount was set on this receipt).');
        $this->line('  -> negative diff: LESS was claimed as received than was actually applied to invoices');
        $this->line('     -- this would understate paid and directly explain a positive-side SUM(amount-paid) drift.');
        $this->line('  Net diff across these receipts: ' . number_format($mismatches->sum('diff'), $decimals));
    }

    /**
     * ✅ CONFIRMED FIX (2026-08-05): app/van-path equivalent of
     * runReceiptVsApplied() above -- that check only ever covered the
     * web/cheque path (cheque_collection_detail vs cheque_collection_master).
     * There was no equivalent for sales_payment_collection vs
     * payment_collection_master, which is exactly the gap that let a real
     * bug through every other check: RV0303 (payment_collection_master.id
     * =3421, total_amount=17400.00, round_off=-0.59) correctly represents
     * 17400.59 -- confirmed correct by --receipt-vs-master-app, since its
     * OWN invoice_outstanding Receipt row shows amount=-17400.59 exactly.
     * But the amount actually applied to SI3516 (sales_payment_collection
     * .id=5260) was 17400.60 -- a full cent MORE than the receipt itself
     * represents. The default paid-vs-allocation check couldn't catch
     * this because SI3516's paid (17400.60) exactly matches its own
     * allocation row (17400.60) -- internally consistent, but wrong
     * relative to what the receipt that supposedly created it actually
     * totals. This check compares the receipt's own total directly against
     * the sum of everything applied from it, which is the only place this
     * specific discrepancy is visible at all.
     *
     * Simpler than the cheque-path version above -- no id-collision
     * disambiguation needed here, since this compares
     * payment_collection_master directly against sales_payment_collection
     * via master_id (a real, direct foreign key for non-advance rows),
     * without needing to go through invoice_outstanding at all.
     */
    private function runReceiptVsAppliedApp($storeId, $customerId, $tolerance)
    {
        $decimals = $this->getStoreDecimals($storeId);
        $this->info('--- RECEIPT TOTAL vs ACTUALLY-APPLIED sales_payment_collection (app/van path, read-only, no writes) ---');
        $this->info("Store: {$storeId}" . ($customerId ? " | Customer: {$customerId}" : ' | All customers'));
        $this->line('');

        // REVERTED (2026-09-02): briefly changed this to derive each
        // contribution's sign from the target invoice_outstanding.amount
        // (negative = credit-type, subtract) rather than trusting
        // pc.amount's own stored sign, based on customer 5780's RV3342/
        // DR0114 case showing a return contribution stored as +710.00
        // instead of -710.00.
        //
        // CONFIRMED ROOT CAUSE (same investigation, traced further): that
        // was a ONE-OFF bad data entry, not a systemic write-side bug --
        // RV3401's own allocation against the SAME DR0114 was correctly
        // stored as -8,690.00. The write path clearly can and normally
        // does sign return-type contributions correctly; RV3342's +710.00
        // entry was confirmed erroneous and has been corrected/removed at
        // the data level.
        //
        // Deriving the sign here instead of trusting pc.amount would
        // permanently blind this check to any FUTURE occurrence of the
        // exact same mistake -- it would silently re-derive the "expected"
        // sign every time instead of comparing against what's actually
        // recorded, which is precisely what let this incident surface and
        // get fixed. A diagnostic's job is to flag a stored value that
        // disagrees with reality, not to quietly compute around it.
        // Restored to the original, simple signed sum.
        //
        // ✅ CONFIRMED FIX (2026-09-02, customer 4744, RV0044/SI0078): this
        // query used to start FROM sales_payment_collection with an INNER
        // join to payment_collection_master and whereNull('pc.deleted_at')
        // -- so a master whose ONLY application row got soft-deleted later
        // (confirmed: sales_payment_collection.id=4427, linking master 2893
        // /RV0044 to invoice_outstanding.id=16841/SI0078, deleted_at=
        // 2026-08-14) had ZERO qualifying rows left to GROUP BY on, and
        // therefore never appeared in the result AT ALL -- not "diff was
        // within tolerance", structurally invisible, regardless of what
        // pcm.total_amount - round_off said. Same invisible-via-inner-join
        // bug class already confirmed and fixed once before in
        // runCancelledWithAllocation()'s $goodsOutCases (2026-08-04) --
        // meanwhile RV0044.paid was still -230.75, still counted in the
        // customer's running balance, backed by nothing live.
        //
        // Fixed the same way that earlier case was fixed: anchor on the
        // receipt's own confirmed identity (invoice_outstanding, invoice_
        // type='Receipt') instead of on the downstream application table,
        // and LEFT JOIN sales_payment_collection so a master with zero live
        // rows still surfaces with applied_total=0 (a real, visible diff)
        // instead of disappearing. Customer scoping now goes through
        // io.customer_id (the receipt's own row) rather than pc.customer_id,
        // since pc may not exist at all for the master being checked.
        // ✅ CONFIRMED FIX (2026-09-03, customer 4577, RV0329/pcm=3473): the
        // previous version of this query joined invoice_outstanding
        // directly (io.master_id = pcm.id) in order to scope by customer,
        // then LEFT JOINed sales_payment_collection on pcm.id. That's fine
        // when exactly one io row shares a given master_id -- but a grouped
        // receipt legitimately has SEVERAL io rows under one master_id
        // (confirmed same day: GR0207/master_id=385 has 5 rows, one per
        // invoice it settled). Whenever that happens, the join fans out:
        // each matching io row duplicates the SAME sales_payment_collection
        // row in the joined result, and SUM(pc.amount) counts it once per
        // duplicate. RV0329 (pcm.id=3473) has exactly ONE live application
        // (id=5335, amount=304.50) but 4 invoice_outstanding rows sharing
        // master_id=3473 -- so the old query reported applied_total=
        // 1,218.00 (304.50 x 4), a pure artifact of the join, not a real
        // 913.50 discrepancy. Fixed by summing sales_payment_collection
        // independently in a subquery (which cannot multiply), and using
        // invoice_outstanding only as an EXISTS-style scope -- plus the
        // invoice_no=voucher_no identity safeguard already established
        // elsewhere in this file, since master_id/cheque_receipt_id-style
        // ids are confirmed reused across unrelated rows/stores.
        $pcSums = DB::table('sales_payment_collection as pc')
            ->whereNull('pc.deleted_at')
            ->where(function ($q) {
                $q->whereNull('pc.collection_type')
                  ->orWhereNotIn('pc.collection_type', ['Advance Allocation', 'PartyOffset']);
            })
            ->groupBy('pc.master_id')
            ->selectRaw('pc.master_id, SUM(pc.amount) as applied_total');

        $appliedTotals = DB::table('payment_collection_master as pcm')
            ->leftJoinSub($pcSums, 'ps', 'ps.master_id', '=', 'pcm.id')
            ->where('pcm.store_id', $storeId)
            ->where('pcm.status', 2)
            ->whereExists(function ($q) use ($customerId) {
                $q->select(DB::raw(1))
                  ->from('invoice_outstanding as io')
                  ->whereColumn('io.master_id', 'pcm.id')
                  ->whereColumn('io.invoice_no', 'pcm.voucher_no')
                  ->where('io.invoice_type', 'Receipt')
                  ->whereNull('io.deleted_at')
                  ->when($customerId, fn($qq) => $qq->where('io.customer_id', $customerId));
            })
            ->selectRaw('pcm.id as pcm_id, pcm.voucher_no, pcm.total_amount, pcm.round_off,
                         COALESCE(ps.applied_total, 0) as applied_total,
                         (SELECT GROUP_CONCAT(DISTINCT io2.customer_id) FROM invoice_outstanding io2
                          WHERE io2.master_id = pcm.id AND io2.invoice_no = pcm.voucher_no
                            AND io2.invoice_type = \'Receipt\' AND io2.deleted_at IS NULL) as customer_ids')
            ->get();

        $mismatches = collect();
        foreach ($appliedTotals as $r) {
            $expectedTotal = round((float) $r->total_amount - (float) $r->round_off, $decimals);
            $appliedTotal = round((float) $r->applied_total, $decimals);
            $diff = round($expectedTotal - $appliedTotal, $decimals);
            if (abs($diff) > $tolerance) {
                $mismatches->push((object) [
                    'pcm_id' => $r->pcm_id, 'voucher_no' => $r->voucher_no,
                    'customer_ids' => $r->customer_ids, 'expected_total' => $expectedTotal,
                    'applied_total' => $appliedTotal, 'diff' => $diff,
                ]);
            }
        }

        if ($mismatches->isEmpty()) {
            $this->info('No receipt-vs-applied (app/van path) drift found within tolerance.');
            return;
        }

        $this->warn("Receipts where (total_amount - round_off) != actually-applied sales_payment_collection total -- {$mismatches->count()} row(s):");
        $this->table(
            ['pcm.id', 'voucher_no', 'customer_id(s)', 'expected_total', 'applied_total', 'diff'],
            $mismatches->map(fn($m) => [
                $m->pcm_id, $m->voucher_no, $m->customer_ids,
                number_format($m->expected_total, $decimals), number_format($m->applied_total, $decimals),
                number_format($m->diff, $decimals),
            ])
        );
        $this->line('  -> positive diff: the receipt represents MORE money than was actually applied to');
        $this->line('     real invoices via sales_payment_collection.');
        $this->line('  -> negative diff: MORE was applied to invoices than the receipt itself represents --');
        $this->line('     confirmed case (RV0303/SI3516): a real invoice ends up looking more paid than the');
        $this->line('     receipt that supposedly paid it actually supports.');
        $this->line('  Net diff across these receipts: ' . number_format($mismatches->sum('diff'), $decimals));
    }

    /**
     * CONFIRMED BUG (found and reproduced to the cent against customer 4600,
     * store 16 -- receipts RV0286/RV0287, 2026-07-30):
     *
     * The app/van collection path writes its Receipt-side invoice_outstanding
     * row (voucher prefix "RV" observed here) using payment_collection_master
     * .total_amount alone -- it never subtracts round_off, unlike the
     * (confirmed correct) web-side formula amount - round_off. This directly
     * caused a 0.56 aggregate drift in this customer's outstanding balance
     * that no single-row check could see, because:
     *   - the Receipt row's own amount == paid (self-consistency: clean)
     *   - the real invoices' paid exactly matched confirmed allocations
     *     (paid-vs-allocation: clean)
     *   - invoice_outstanding.master_id for these rows does NOT match any
     *     cheque_collection_master row at all (a totally different linkage:
     *     master_id here points DIRECTLY at payment_collection_master.id,
     *     not via a cheque_receipt_id indirection) -- so --receipt-vs-master
     *     and --receipt-vs-applied, both built around the web convention,
     *     silently excluded these rows via their inner joins.
     *
     * This check targets that path specifically. The actual code fix belongs
     * in PaymentCollection::create_collection() (model, not in the two
     * controller files originally reviewed) -- it should compute
     * -(total_amount - round_off), matching the web-side convention.
     */
    private function runReceiptVsMasterApp($storeId, $customerId, $tolerance)
    {
        $decimals = $this->getStoreDecimals($storeId);
        $this->info('--- RECEIPT AMOUNT vs APP MASTER (total_amount - round_off) (read-only, no writes) ---');
        $this->info("Store: {$storeId}" . ($customerId ? " | Customer: {$customerId}" : ' | All customers'));
        $this->line('');

        $rows = DB::table('invoice_outstanding as io')
            ->join('payment_collection_master as pcm', 'pcm.id', '=', 'io.master_id')
            ->where('io.store_id', $storeId)
            ->where('io.status', 1)
            ->whereNull('io.deleted_at')
            ->where('io.invoice_type', 'Receipt')
            ->where('pcm.status', 2)
            // ✅ CONFIRMED FIX (2026-08-04): master_id is just an autoincrement
            // int -- it can coincidentally match a payment_collection_master.id
            // even for a genuinely web-path row (whose master_id is really a
            // GroupChequeCollection id from a totally different sequence).
            // This USED to guard against that by excluding any row whose
            // master_id ALSO happened to match some cheque_collection_master
            // .cheque_receipt_id elsewhere -- but that's an absence-based
            // guess, and it backfired in production: RV0193 (a genuine
            // app-path receipt, payment_collection_master.id=3183) was
            // silently excluded from this check because store 16 ALSO
            // happens to have an UNRELATED cheque_collection_master
            // .cheque_receipt_id=3183 (a different, coincidentally-numbered
            // web-path receipt), hiding a real 0.10 round_off drift on RV0193
            // that this check exists specifically to catch.
            //
            // Fixed by confirming the match POSITIVELY instead: io.invoice_no
            // must equal pcm.voucher_no. That's a direct, reliable signal
            // this IS the same receipt, regardless of what unrelated id
            // might coincidentally exist elsewhere -- no more guessing from
            // absence.
            ->whereColumn('io.invoice_no', 'pcm.voucher_no')
            // (2026-12-06) receipts that kept an excess as advance have two Receipt rows (applied + advance),
            // each different from the master total by design: not drift, left out here.
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('invoice_outstanding as adv')
                ->whereColumn('adv.master_id', 'pcm.id')->whereColumn('adv.invoice_no', 'pcm.voucher_no')
                ->where('adv.invoice_type', 'Receipt')->where('adv.reference', 'advance'))
            ->when($customerId, fn($q) => $q->where('io.customer_id', $customerId))
            ->selectRaw('io.id as io_id, io.invoice_no, io.customer_id, io.amount as io_amount,
                         pcm.id as pcm_id, pcm.voucher_no, pcm.total_amount, pcm.round_off,
                         (pcm.total_amount - pcm.round_off) as expected_total')
            // ✅ CONFIRMED FIX (2026-09-24): was ABS(ABS(io_amount) -
            // (total_amount - round_off)) -- taking ABS() of io_amount
            // before comparing strips its sign, so a Receipt row written
            // with the CORRECT magnitude but WRONG sign produces diff = 0
            // and is invisible. Confirmed in production: customer 497/
            // RV8102 (pcm.id=12670, total_amount=0, round_off=-0.020,
            // io.amount=+0.020) -- the write-path convention is
            // io.amount = -(total_amount - round_off), so the correct
            // signed target here is -expected_total, not ABS(io_amount)
            // vs expected_total's own magnitude. This only matters
            // (produces a different verdict than the old ABS-based check)
            // when total_amount and the wrongly-signed io.amount end up
            // with the same magnitude -- which happens exactly when
            // total_amount = 0, the same "round-off only" receipt shape
            // RV8102 is. Any row this check used to catch (a genuine
            // magnitude mismatch, e.g. RV0303/RV0286/RV0287) still gets
            // caught here too, since a magnitude difference shows up in
            // this signed comparison just as loudly.
            ->havingRaw('ABS(io_amount + (total_amount - round_off)) > ?', [$tolerance])
            ->get();

        if ($rows->isEmpty()) {
            $this->info('No receipt-vs-master-app (total_amount - round_off) drift found within tolerance.');
            return;
        }

        $this->warn("App-path Receipt rows where amount != -(total_amount - round_off) -- {$rows->count()} row(s):");
        $this->table(
            ['io.id', 'invoice_no', 'customer_id', 'io.amount', 'pcm.total_amount', 'round_off', 'expected (signed)', 'diff'],
            $rows->map(function ($r) use ($decimals) {
                $expectedSigned = -1 * (float) $r->expected_total;
                $diff = round((float) $r->io_amount - $expectedSigned, $decimals);
                return [
                    $r->io_id, $r->invoice_no, $r->customer_id,
                    number_format($r->io_amount, $decimals), number_format($r->total_amount, $decimals),
                    number_format($r->round_off, $decimals), number_format($expectedSigned, $decimals),
                    number_format($diff, $decimals),
                ];
            })
        );
        $this->line('  -> confirmed root cause: the Receipt row was written using total_amount alone (or');
        $this->line('     with round_off added instead of subtracted), instead of -(total_amount - round_off).');
        $this->line('     Fix belongs in PaymentCollection::create_collection().');
        $this->line('  -> a diff here can be a pure sign flip (io.amount right magnitude, wrong sign -- most');
        $this->line('     visible when total_amount = 0, so round_off alone determines magnitude) as well as');
        $this->line('     a genuine magnitude mismatch; check the sign of io.amount vs expected (signed) above.');
        $this->line('  Net diff across these receipts: ' . number_format(
            $rows->sum(function ($r) use ($decimals) {
                return round((float) $r->io_amount - (-1 * (float) $r->expected_total), $decimals);
            }), $decimals
        ));
    }

    /**
     * Backfill for the confirmed create_collection() bug (fixed going forward
     * 2026-07-30): corrects app-path Receipt rows whose invoice_outstanding
     * amount/paid was computed with the wrong round_off sign before the fix
     * shipped.
     *
     * Ground truth used here is payment_collection_master.total_amount - round_off
     * -- i.e. exactly what create_collection() should have written in the
     * first place, matching the confirmed-correct formula now in the code.
     * Deliberately NOT based on SUM(sales_payment_collection.amount): an
     * earlier version of this method used that as the target, which meant it
     * would "fix" a row like RV0285 (round_off = 0, so no round_off bug
     * exists at all) by overwriting it to match a sales_payment_collection
     * total that disagreed with the master for a completely different reason
     * (a stale/wrong total_amount on the master itself, confirmed by manual
     * trace -- 8 distinct real invoices summing to 11,434.00 against a master
     * total_amount of 10,909.00). That is a different bug and must not be
     * silently folded into this round_off-specific correction. Basing the
     * fix strictly on the master's own total_amount/round_off means a row
     * with round_off = 0 naturally shows zero diff and is correctly left
     * alone, regardless of what sales_payment_collection happens to sum to.
     *
     * Rows with NO confirmed allocation at all under their master are a
     * different problem (an orphan -- same shape as the orphan case in
     * diagnosePaidVsAllocations) and are deliberately NOT touched here; they
     * are listed separately so they get manual review instead of a guessed fix.
     */
    private function runFixReceiptVsMasterApp($storeId, $customerId, $tolerance, $apply, $maxDiff)
    {
        $decimals = $this->getStoreDecimals($storeId);
        $this->info($apply ? '--- FIX RECEIPT vs MASTER (APP PATH, total_amount - round_off) -- LIVE WRITE ---' : '--- FIX RECEIPT vs MASTER (APP PATH, total_amount - round_off) -- PREVIEW (pass --apply to write) ---');
        $this->info("Store: {$storeId}" . ($customerId ? " | Customer: {$customerId}" : ' | All customers'));
        $this->info("Max auto-fix diff ceiling: {$maxDiff} (rows above this are NEVER auto-written, listed separately -- likely a different problem, not round_off)");
        $this->line('');

        $rows = DB::table('invoice_outstanding as io')
            ->join('payment_collection_master as pcm', 'pcm.id', '=', 'io.master_id')
            ->where('io.store_id', $storeId)
            ->where('io.status', 1)
            ->whereNull('io.deleted_at')
            ->where('io.invoice_type', 'Receipt')
            ->where('pcm.status', 2)
            // ✅ CONFIRMED FIX (2026-08-04): see the identical fix and full
            // explanation in runReceiptVsMasterApp() above -- the old
            // whereNotExists guard silently excluded a genuine app-path row
            // (RV0193) because of an unrelated, coincidentally-numbered
            // web-path cheque_receipt_id. Replaced with a positive
            // invoice_no = voucher_no match.
            ->whereColumn('io.invoice_no', 'pcm.voucher_no')
            // (2026-12-06) receipts that kept an excess as advance have two Receipt rows (applied + advance),
            // each different from the master total by design: not drift, left out here.
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('invoice_outstanding as adv')
                ->whereColumn('adv.master_id', 'pcm.id')->whereColumn('adv.invoice_no', 'pcm.voucher_no')
                ->where('adv.invoice_type', 'Receipt')->where('adv.reference', 'advance'))
            ->when($customerId, fn($q) => $q->where('io.customer_id', $customerId))
            ->select('io.id', 'io.invoice_no', 'io.customer_id', 'io.amount', 'io.paid',
                     'io.master_id', 'pcm.voucher_no', 'pcm.total_amount', 'pcm.round_off')
            ->get();

        if ($rows->isEmpty()) {
            $this->info('No app-path Receipt rows found in scope.');
            return;
        }

        // Still checked, and still listed separately -- NOT part of the fix
        // basis, but a row with zero confirmed allocation at all is its own
        // distinct red flag worth surfacing alongside the round_off fix.
        $masterIds = $rows->pluck('master_id')->unique();
        // FIX (2026-10-04): exclude soft-deleted allocations. This feeds the
        // --apply write path, so a soft-deleted row (e.g. the store-16
        // receipts unlinked from io 3020) must not count as "applied".
        $appliedTotals = DB::table('sales_payment_collection')
            ->whereIn('master_id', $masterIds)
            ->whereNull('deleted_at')
            ->selectRaw('master_id, SUM(amount) as total')
            ->groupBy('master_id')
            ->get()
            ->keyBy('master_id');

        $toFix = collect();
        $tooLarge = collect();
        $orphans = collect();

        foreach ($rows as $r) {
            if (!$appliedTotals->has($r->master_id)) {
                $orphans->push($r);
                continue;
            }

            $expected      = round((float) $r->total_amount - (float) $r->round_off, $decimals);
            $currentAmount = round((float) $r->amount, $decimals);
            $diff          = round(abs($currentAmount) - $expected, $decimals);

            if (abs($diff) <= $tolerance) continue;

            $r->new_amount = -$expected;
            $r->expected   = $expected;
            $r->diff       = $diff;

            if (abs($diff) > $maxDiff) {
                $tooLarge->push($r);
            } else {
                $toFix->push($r);
            }
        }

        if ($orphans->isNotEmpty()) {
            $this->warn("SKIPPED (no confirmed allocation at all -- different problem, needs manual review) -- {$orphans->count()} row(s):");
            $this->table(
                ['io.id', 'invoice_no', 'customer_id', 'amount', 'paid', 'master_id'],
                $orphans->map(fn($r) => [
                    $r->id, $r->invoice_no, $r->customer_id,
                    number_format($r->amount, $decimals), number_format($r->paid, $decimals), $r->master_id,
                ])
            );
            $this->line('');
        }

        if ($tooLarge->isNotEmpty()) {
            $this->warn("NEEDS MANUAL REVIEW (|diff| > {$maxDiff} vs master.total_amount - round_off -- NOT auto-corrected) -- {$tooLarge->count()} row(s):");
            $this->table(
                ['io.id', 'invoice_no', 'customer_id', 'old_amount', 'total_amount', 'round_off', 'expected', 'diff'],
                $tooLarge->map(fn($r) => [
                    $r->id, $r->invoice_no, $r->customer_id,
                    number_format($r->amount, $decimals), number_format($r->total_amount, $decimals),
                    number_format($r->round_off, $decimals), number_format($r->expected, $decimals),
                    number_format($r->diff, $decimals),
                ])
            );
            $this->line('  -> these were NEVER written, with or without --apply. A diff this large against');
            $this->line('     the MASTER (not just sales_payment_collection) means round_off is not the');
            $this->line('     explanation -- investigate individually (e.g. compare against');
            $this->line('     SUM(sales_payment_collection.amount) for this master_id to see if total_amount');
            $this->line('     itself is stale/wrong).');
            $this->line('');
        }

        if ($toFix->isEmpty()) {
            $this->info('No auto-fixable rows within the max-diff ceiling (see above lists for anything skipped).');
            return;
        }

        $this->warn(($apply ? 'CORRECTING' : 'WOULD CORRECT') . " {$toFix->count()} row(s) (within max-diff ceiling):");
        $this->table(
            ['io.id', 'invoice_no', 'customer_id', 'old_amount', 'old_paid', 'total_amount', 'round_off', 'new_amount/paid', 'diff'],
            $toFix->map(fn($r) => [
                $r->id, $r->invoice_no, $r->customer_id,
                number_format($r->amount, $decimals), number_format($r->paid, $decimals),
                number_format($r->total_amount, $decimals), number_format($r->round_off, $decimals),
                number_format($r->new_amount, $decimals), number_format($r->diff, $decimals),
            ])
        );
        $this->line('  Net correction to SUM(amount-paid): ' . number_format($toFix->sum('diff'), $decimals));

        if (!$apply) {
            $this->line('');
            $this->info('Preview only -- pass --apply to write these changes.');
            return;
        }

        DB::transaction(function () use ($toFix) {
            foreach ($toFix as $r) {
                DB::table('invoice_outstanding')
                    ->where('id', $r->id)
                    ->update(['amount' => $r->new_amount, 'paid' => $r->new_amount]);
            }
        });

        $this->info("Done. Corrected {$toFix->count()} row(s).");
    }

    /**
     * NOTE ON SIGN CONVENTION (confirmed against live data 2026-07-30):
     * round_off is stored with the sign already meaning "apply this
     * adjustment" -- a NEGATIVE round_off is meant to INCREASE the posted
     * total. So the correct expected total is (master.amount - master.round_off),
     * NOT (master.amount + master.round_off). An earlier version of this
     * check used +round_off and flagged 17 receipts for customer 4600 that
     * were, on inspection, all correct: diff was exactly -2x round_off in
     * every case, which is the signature of the expected-formula sign being
     * backwards, not a real code bug. Confirmed: payment_collection_new_store's
     * (amount - round_off) is correct as written.
     *
     * This sums ABS(amount) across every invoice_outstanding "Receipt" row
     * tied to a given cheque_collection_master (there's exactly one master
     * per receipt, whether Individual or Group -- customer_group_id is the
     * group's own id for Group receipts, not per-member) and compares that
     * total to master.amount - master.round_off. Kept as a live check (not
     * deleted) in case a different store/customer uses a different sign
     * convention or a genuine drift shows up elsewhere.
     */
    private function runReceiptVsMaster($storeId, $customerId, $tolerance)
    {
        $decimals = $this->getStoreDecimals($storeId);
        $this->info('--- RECEIPT AMOUNT vs MASTER (amount - round_off) (read-only, no writes) ---');
        $this->info("Store: {$storeId}" . ($customerId ? " | Customer: {$customerId}" : ' | All customers'));
        $this->line('');

        // ✅ CONFIRMED FIX (2026-08-05): master.amount - round_off is the
        // WHOLE receipt's total across every customer sharing it on a
        // Group-type receipt -- round_off is a property of the receipt as
        // a whole, not divisible per customer. Comparing that whole-group
        // expected_total against just one customer's own io.amount (which
        // IS correctly scoped by the customer_id filter above) is an
        // apples-to-oranges comparison whenever the receipt spans more
        // than one customer. Confirmed in production for customer 4468
        // (ccm.id=752, shared by ~25 customers): this produced a
        // nonsensical "-52,695.95 diff" that was really just "4468's own
        // 261.68 share isn't the group's 52,957.63 total" -- true by
        // definition, not a bug. Fixed by counting the receipt's TRUE
        // total customer count (unfiltered by $customerId) and excluding
        // any receipt where that count is more than 1 whenever a specific
        // customer_id filter is active -- this check is only meaningful
        // for single-customer (Individual) receipts, or for the
        // store-wide, no-customer-filter view of a Group receipt's true
        // total.
        $rows = DB::table('invoice_outstanding as io')
            ->join('cheque_collection_master as ccm', function ($j) use ($storeId) {
                $j->on('ccm.cheque_receipt_id', '=', 'io.master_id')
                  ->where('ccm.store_id', $storeId)
                  ->where('ccm.status', 2);
            })
            // ✅ CONFIRMED FIX (2026-08-04): see the identical fix and full
            // explanation in runReceiptVsApplied() above -- io.master_id can
            // coincidentally match an unrelated web-path
            // cheque_collection_master.cheque_receipt_id, silently pulling
            // an app-path Receipt row into that receipt's totals. Fixed the
            // same way: positive confirmation via the receipt's own
            // invoice_no, not the join alone.
            ->join('cheque_collection_group_customer as gcc', 'gcc.id', '=', 'ccm.cheque_receipt_id')
            ->whereColumn('io.invoice_no', 'gcc.invoice_no')
            ->where('io.store_id', $storeId)
            ->where('io.status', 1)
            ->whereNull('io.deleted_at')
            ->where('io.invoice_type', 'Receipt')
            ->when($customerId, fn($q) => $q->where('io.customer_id', $customerId))
            ->selectRaw('ccm.id as ccm_id, ccm.cheque_receipt_id, ccm.amount as master_amount,
                         ccm.round_off, SUM(io.amount) as actual_total_signed,
                         (ccm.amount - ccm.round_off) as expected_total,
                         GROUP_CONCAT(DISTINCT io.customer_id) as customer_ids,
                         (SELECT COUNT(DISTINCT io2.customer_id)
                          FROM invoice_outstanding io2
                          WHERE io2.master_id = ccm.cheque_receipt_id
                            AND io2.store_id = ccm.store_id
                            AND io2.status = 1
                            AND io2.deleted_at IS NULL
                            AND io2.invoice_type = "Receipt") as true_customer_count')
            ->groupBy('ccm.id', 'ccm.cheque_receipt_id', 'ccm.amount', 'ccm.round_off')
            // ✅ CONFIRMED FIX (2026-09-24, supersedes an earlier attempted
            // fix that never actually made it into the deployed file):
            // TWO separate bugs in the old
            // `ABS(SUM(ABS(io.amount)) - (ccm.amount - ccm.round_off))
            // having clause:
            //   1. SUM(ABS(io.amount)) double-counts a Group receipt that
            //      legitimately nets mixed-sign targets (confirmed on
            //      GR0036/customer 572: rows -636.56 and +25.46 net to
            //      -611.10, but summing their absolute values gives 662.02
            //      -- a false 50.92 "diff" on a perfectly correct receipt).
            //   2. Even after summing signed (ABS(SUM(io.amount))), taking
            //      the outer ABS() on the actual side throws the sign away
            //      again -- so a receipt with exactly ONE Receipt row
            //      (the common case) whose sign is flipped but whose
            //      magnitude happens to match master.amount - round_off
            //      is invisible either way. This is the exact web-side
            //      counterpart of the app-path bug confirmed on RV8102
            //      (see runReceiptVsMasterApp above) -- same root
            //      convention (io.amount = -(target amount)), same blind
            //      spot from comparing magnitudes instead of signed
            //      values. Comparing the raw signed SUM(io.amount) against
            //      -(ccm.amount - ccm.round_off) catches both: a real
            //      magnitude mismatch still shows up just as loudly, and a
            //      pure sign flip (same magnitude, wrong sign) now shows
            //      up too.
            ->having(DB::raw('ABS(SUM(io.amount) + (ccm.amount - ccm.round_off))'), '>', $tolerance)
            ->get()
            ->when($customerId, fn($rows) => $rows->filter(fn($r) => (int) $r->true_customer_count <= 1)->values());

        if ($rows->isEmpty()) {
            $this->info('No receipt-vs-master (amount - round_off) drift found within tolerance.');
            return;
        }

        $this->warn("Receipts where sum(Receipt row amounts) != -(master.amount - master.round_off) -- {$rows->count()} row(s):");
        $this->table(
            ['ccm.id', 'cheque_receipt_id', 'customer_id(s)', 'master.amount', 'round_off', 'expected (signed)', 'actual (signed)', 'diff'],
            $rows->map(function ($r) use ($decimals) {
                $expectedSigned = -1 * (float) $r->expected_total;
                $diff = round((float) $r->actual_total_signed - $expectedSigned, $decimals);
                return [
                    $r->ccm_id, $r->cheque_receipt_id, $r->customer_ids,
                    number_format($r->master_amount, $decimals), number_format($r->round_off, $decimals),
                    number_format($expectedSigned, $decimals), number_format($r->actual_total_signed, $decimals),
                    number_format($diff, $decimals),
                ];
            })
        );
        $this->line('  -> a genuine drift here (magnitude OR sign) may indicate a missing Receipt row, a');
        $this->line('     partial write, a receipt whose round_off changed after the Receipt row was');
        $this->line('     created, or (if magnitude matches but sign is flipped) the same round_off-sign');
        $this->line('     write bug confirmed on the app-side path -- check the write path for this store.');
        $this->line('  Net diff across these receipts: ' . number_format(
            $rows->sum(function ($r) use ($decimals) {
                return round((float) $r->actual_total_signed - (-1 * (float) $r->expected_total), $decimals);
            }), $decimals
        ));
    }

    /**
     * Per-customer paid balance (added 2026-10-04).
     *
     * Every allocation moves paid on BOTH sides: the invoice/return/voucher
     * it pays (paid toward its amount) and the receipt or credit that funds
     * it (its own Receipt row's paid, or a return's paid). So across one
     * customer's active rows, SUM(paid) must be zero. A non-zero sum means
     * money is recorded as applied on one side only -- a Receipt row that
     * was never created, is on another customer, or was cancelled/deleted
     * on its own, or a paid value set with nothing behind it. Every
     * per-row check in this command can pass while this fails.
     *
     * For each unbalanced customer, also lists the receipts whose amount
     * applied to that customer's active rows doesn't match what that
     * customer's own Receipt rows record -- usually the exact cause.
     */
    private function runPaidBalance($storeId, $customerId, $tolerance)
    {
        $decimals = $this->getStoreDecimals($storeId);
        $this->info('--- CUSTOMER PAID BALANCE: SUM(paid) per customer should be 0 (read-only, no writes) ---');
        $this->info("Store: {$storeId}" . ($customerId ? " | Customer: {$customerId}" : ' | All customers'));
        $this->line('');

        $customers = DB::table('invoice_outstanding as o')
            ->where('o.store_id', $storeId)
            ->where('o.status', 1)
            ->whereNull('o.deleted_at')
            ->when($customerId, fn($q) => $q->where('o.customer_id', $customerId))
            ->groupBy('o.customer_id')
            ->selectRaw('o.customer_id, SUM(o.paid) as unbalanced, SUM(o.amount) as ledger_total,
                         SUM(o.amount) - SUM(o.paid) as outstanding_total')
            ->havingRaw('ABS(SUM(o.paid)) > ?', [max($tolerance, pow(10, -$decimals) / 2)])
            ->orderByRaw('ABS(SUM(o.paid)) DESC')
            ->get();

        if ($customers->isEmpty()) {
            $this->info('Every customer\'s paid balances to zero.');
            return;
        }

        $this->warn("Customers whose paid does not net to zero -- {$customers->count()} customer(s):");
        $this->table(
            ['customer_id', 'unbalanced paid', 'ledger total (sum amount)', 'outstanding (sum amount - paid)'],
            $customers->map(fn($c) => [
                $c->customer_id,
                number_format($c->unbalanced, $decimals),
                number_format($c->ledger_total, $decimals),
                number_format($c->outstanding_total, $decimals),
            ])
        );
        $this->line('  -> positive: more is marked paid on invoices than any receipt row records as used.');
        $this->line('  -> negative: receipt/credit rows record more as used than the invoices show as paid.');
        $this->line('');

        foreach ($customers as $c) {
            $web = DB::table('cheque_collection_detail as ccd')
                ->join('cheque_collection_master as ccm', 'ccm.id', '=', 'ccd.cheque_collection_master_id')
                ->join('cheque_collection_group_customer as gcc', 'gcc.id', '=', 'ccm.cheque_receipt_id')
                ->join('invoice_outstanding as io', 'io.id', '=', 'ccd.invoice_id')
                ->where('ccm.status', 2)
                ->whereNull('ccd.deleted_at')
                ->where('io.store_id', $storeId)
                ->where('io.customer_id', $c->customer_id)
                ->where('io.status', 1)
                ->whereNull('io.deleted_at')
                ->groupBy('gcc.invoice_no')
                ->selectRaw("'web' as src, gcc.invoice_no as receipt, SUM(ccd.amount) as applied")
                ->get();

            $app = DB::table('sales_payment_collection as pc')
                ->join('payment_collection_master as pcm', 'pcm.id', '=', 'pc.master_id')
                ->join('invoice_outstanding as io', 'io.id', '=', 'pc.invoice_outstanding_id')
                ->where('pcm.status', 2)
                ->where(function ($q) {
                    $q->whereNull('pcm.account_type')->orWhere('pcm.account_type', '!=', 'Employee');
                })
                ->where(function ($q) {
                    $q->whereNull('pc.collection_type')
                      ->orWhereNotIn('pc.collection_type', ['Advance Allocation', 'PartyOffset']);
                })
                ->whereNull('pc.deleted_at')
                ->where('io.store_id', $storeId)
                ->where('io.customer_id', $c->customer_id)
                ->where('io.status', 1)
                ->whereNull('io.deleted_at')
                ->groupBy('pcm.voucher_no')
                ->selectRaw("'app' as src, pcm.voucher_no as receipt, SUM(pc.amount) as applied")
                ->get();

            $mismatches = $web->merge($app)->map(function ($r) use ($storeId, $c) {
                $receiptRowIds = DB::table('invoice_outstanding')
                    ->where('store_id', $storeId)
                    ->where('customer_id', $c->customer_id)
                    ->where('invoice_type', 'Receipt')
                    ->where('invoice_no', $r->receipt)
                    ->where('status', 1)
                    ->whereNull('deleted_at')
                    ->pluck('paid', 'id');
                // Customer Refund (2026-10-07): the part of these Receipt
                // rows' paid that was refunded from Payments is balanced by
                // the refund's own 'Payment' row, not by this receipt's
                // applications -- take it out before comparing.
                $refunded = $receiptRowIds->isEmpty() ? 0.0 : (float) DB::table('accounts_payment_allocation as apa')
                    ->join('accounts_payment as ap', 'ap.id', '=', 'apa.accounts_payment_id')
                    ->whereIn('apa.transaction_id', $receiptRowIds->keys())
                    ->whereNull('apa.deleted_at')
                    ->where(fn($q) => $q->whereNull('apa.funding_source_type')->orWhere('apa.funding_source_type', 'accounts_payment'))
                    ->where('ap.account_type', 'Customer')
                    ->where('ap.status', 2)
                    ->whereNull('ap.deleted_at')
                    ->sum('apa.paid_amount');
                $r->receipt_rows = -1 * ((float) $receiptRowIds->sum() - $refunded);
                $r->gap = (float) $r->applied - $r->receipt_rows;
                return $r;
            })->filter(fn($r) => abs($r->gap) >= pow(10, -$decimals) / 2)->values();

            $this->line("Customer {$c->customer_id}: unbalanced by " . number_format($c->unbalanced, $decimals));
            if ($mismatches->isEmpty()) {
                $this->line('  No receipt-level gap found -- look for a row with paid set and nothing behind it,');
                $this->line('  or a return/voucher offset in a receipt whose own ledger row is cancelled or deleted.');
            } else {
                $this->table(
                    ['src', 'receipt', 'applied to this customer', "this customer's Receipt rows", 'gap'],
                    $mismatches->map(fn($r) => [
                        $r->src, $r->receipt,
                        number_format($r->applied, $decimals),
                        number_format($r->receipt_rows, $decimals),
                        number_format($r->gap, $decimals),
                    ])
                );
            }
            $this->line('');
        }

        $this->line('No data was changed. Typical causes and fixes:');
        $this->line('  1. Group receipt line with no Receipt row (added from the receipt view page before');
        $this->line('     2026-09-11): create the Receipt row for that cheque_collection_detail line.');
        $this->line('  2. A return/voucher ledger row deleted or cancelled while still offset in a receipt:');
        $this->line('     restore it if the document itself is still active.');
        $this->line('  3. paid set on a row with no allocation behind it: set paid back to what its');
        $this->line('     allocations support.');
    }

    /**
     * Credit-side rows (Receipt, and whatever other non-debit types this store
     * uses -- GR, DR, RV, etc.) are created with paid set equal to amount at
     * the moment of collection (see payment_collection_new_store: both
     * $master_create->amount and ->paid are set from the same value in the
     * same statement). They should NEVER drift apart afterwards -- there is
     * no legitimate code path that re-collects against a receipt/return row
     * itself. Any drift here silently throws off the customer's running
     * balance without ever showing up in the paid-vs-allocation check, since
     * that check only looks at debit-side invoice rows being paid down.
     */
    private function runSelfConsistency($storeId, $customerId, $tolerance, array $debitTypes)
    {
        $decimals = $this->getStoreDecimals($storeId);
        $this->info('--- CUSTOMER SELF-CONSISTENCY (read-only, no writes) ---');
        $this->info("Store: {$storeId}" . ($customerId ? " | Customer: {$customerId}" : ' | All customers'));
        $this->info('Debit-side types (excluded from this check): ' . implode(', ', $debitTypes));
        $this->line('');

        $rows = DB::table('invoice_outstanding as io')
            ->where('io.store_id', $storeId)
            ->where('io.status', 1)
            ->whereNull('io.deleted_at')
            ->whereNotIn('io.invoice_type', $debitTypes)
            ->when($customerId, fn($q) => $q->where('io.customer_id', $customerId))
            ->selectRaw('io.id, io.invoice_no, io.invoice_type, io.customer_id, io.amount, io.paid,
                         ABS(io.amount - io.paid) as drift')
            ->having('drift', '>', $tolerance)
            ->orderBy('io.customer_id')
            ->orderBy('io.invoice_date')
            ->get();

        if ($rows->isEmpty()) {
            $this->info('No credit-side amount/paid drift found within tolerance.');
            return;
        }

        $this->warn("Credit-side rows where amount != paid -- {$rows->count()} row(s):");
        $this->table(
            ['io.id', 'invoice_no', 'invoice_type', 'customer_id', 'amount', 'paid', 'drift'],
            $rows->map(fn($r) => [
                $r->id, $r->invoice_no, $r->invoice_type, $r->customer_id,
                number_format($r->amount, $decimals), number_format($r->paid, $decimals), number_format($r->drift, $decimals),
            ])
        );
        $this->line('  -> each of these will throw off that customer\'s running balance by exactly its drift amount.');
        $this->line('  Net drift across these rows: ' . number_format($rows->sum(fn($r) => $r->amount - $r->paid), $decimals));
    }

    /**
     * Recompute paid from confirmed allocation rows on both known write paths
     * and compare against the stored invoice_outstanding.paid column.
     *
     * Scope: excludes invoice_type = 'Receipt' rows themselves -- those are the
     * PAYMENT side (paid is set directly at creation to mirror amount), not the
     * side that cheque_collection_detail.invoice_id / sales_payment_collection.invoice_outstanding_id
     * point at. This check is about invoices/sales/returns being paid down.
     */
    private function diagnosePaidVsAllocations($storeId, $customerId, $tolerance)
    {
        $decimals = $this->getStoreDecimals($storeId);
        $invoices = DB::table('invoice_outstanding as io')
            ->where('io.store_id', $storeId)
            ->where('io.status', 1)
            ->whereNull('io.deleted_at')
            ->where('io.invoice_type', '!=', 'Receipt')
            ->when($customerId, fn($q) => $q->where('io.customer_id', $customerId))
            ->select('io.id', 'io.invoice_no', 'io.invoice_type', 'io.invoice_date',
                     'io.customer_id', 'io.amount', 'io.paid', 'io.master_id')
            ->get();

        if ($invoices->isEmpty()) return collect();

        $ids = $invoices->pluck('id');
        // goods_out ids for sales-type invoices -- master_id means
        // different things for other invoice_types, and the fallback below
        // is specifically for the goods_out/sales_payment_collection link.
        //
        // ✅ CONFIRMED FIX (2026-09-24): widened from 'sales' only to
        // ['sales', 'salesreturn'] -- confirmed in production (customer
        // 339, store 18): RV0016 (a Receipt) settled BOTH RF0082 (sales,
        // 182.70) AND SR0023 (salesreturn, -20.32) together in one
        // receipt. RF0082's application row linked correctly, but
        // SR0023's (sales_payment_collection.id=441) has
        // invoice_outstanding_id=0 -- the same broken-link write-path gap
        // already known for 'sales' rows, just landing on a return this
        // time. Its goods_out_id=204 correctly matches SR0023's own
        // io.master_id, exactly the same shape the 'sales'-only fallback
        // was built for -- so this invoice_type restriction was the only
        // thing hiding it from every check in this file (paid=0 matched
        // computed_paid=0 with no live allocation counted, since neither
        // the primary path nor the fallback ever looked for it). NOT
        // widened to 'purchase' or 'Balance' here -- no confirmed evidence
        // yet that those types share the same goods_out_id convention;
        // widen further only once a concrete case confirms it, per this
        // file's established discipline of fixing confirmed shapes rather
        // than guessing ahead of the evidence.
        $salesGoodsOutIds = $invoices->whereIn('invoice_type', ['sales', 'salesreturn'])->pluck('master_id')->filter()->unique();
        $invoiceNos = $invoices->pluck('invoice_no')->unique();

        // Web-side: cheque_collection_detail -> cheque_collection_master, confirmed = status 2
        // ✅ CONFIRMED FIX (2026-08-27): missing whereNull('ccd.deleted_at')
        // -- confirmed in production (store 10, SI1066/io.id=87405): a
        // soft-deleted allocation (sales_payment_collection.id=21821,
        // 0.003, deleted_at=2026-08-28) was still being summed into
        // app_alloc, inflating computed_paid past the correct value and
        // reporting a false mismatch. Same gap existed across all six
        // allocation-summing queries in this function -- fixed in all of
        // them below.
        $webAlloc = DB::table('cheque_collection_detail as ccd')
            ->join('cheque_collection_master as ccm', 'ccm.id', '=', 'ccd.cheque_collection_master_id')
            ->where('ccm.status', 2)
            ->whereNull('ccd.deleted_at')
            ->whereIn('ccd.invoice_id', $ids)
            ->selectRaw('ccd.invoice_id, SUM(ccd.amount) as total')
            ->groupBy('ccd.invoice_id')
            ->get()
            ->keyBy('invoice_id');

        // App/advance-side: sales_payment_collection -> payment_collection_master, confirmed = status 2
        // (table is `sales_payment_collection`, NOT `payment_collection` -- confirmed via
        // SHOW TABLES LIKE '%payment_collection%' against mobiz_van; the model name and
        // table name diverge here.)
        //
        // ✅ CONFIRMED FIX (2026-08-04): this used to join ALL
        // sales_payment_collection rows to payment_collection_master via
        // master_id, unconditionally. But master_id means two different
        // things depending on collection_type -- for 'Advance Allocation'
        // rows (written by advance_collection_new_store) it's actually a
        // GroupChequeCollection.id, a completely separate auto-increment
        // sequence, NOT a payment_collection_master.id. Joining it as if it
        // always were risked either (a) silently excluding a real advance
        // allocation entirely (no coincidental match, INNER JOIN drops the
        // row -- understating computed_paid and reporting a false
        // MISMATCH), or (b) matching an unrelated payment_collection_master
        // row that coincidentally shares the same numeric id (the same
        // collision class found in runReceiptVsApplied/runReceiptVsMaster
        // above) and pulling in the wrong confirmed-status check entirely.
        // Split into two separate queries instead, exactly matching the
        // already-correct pattern used in
        // CustomerGroupController::recalculateInvoicePaidFromAllocations()
        // and runCancelledWithAllocation() below.
        //
        // ✅ FIX (2026-08-31): added collection_type='PartyOffset' as a
        // THIRD non-standard-master case, same reasoning as 'Advance
        // Allocation' above -- PartyOffsetController writes master_id as
        // the CreditNote's own invoice_outstanding.id, not a real
        // payment_collection_master.id. Without this, every
        // PartyOffset-touched invoice shows up here as a false
        // ORPHANED/MISMATCH.
        // FIX (2026-10-04): exclude employee receipts. For
        // payment_collection_master.account_type = 'Employee',
        // sales_payment_collection.invoice_outstanding_id holds an
        // emp_outstanding.id, not an invoice_outstanding.id -- any match
        // against a customer invoice here is a coincidental id collision
        // (confirmed: ER0005-ER0007 / RV3665 landing on RF3999, io 8303).
        $appAllocRegular = DB::table('sales_payment_collection as pc')
            ->join('payment_collection_master as pcm', 'pcm.id', '=', 'pc.master_id')
            ->where('pcm.status', 2)
            ->where(function ($q) {
                $q->whereNull('pcm.account_type')->orWhere('pcm.account_type', '!=', 'Employee');
            })
            ->whereNull('pc.deleted_at')
            ->where(function ($q) {
                $q->whereNull('pc.collection_type')
                  ->orWhereNotIn('pc.collection_type', ['Advance Allocation', 'PartyOffset']);
            })
            ->whereIn('pc.invoice_outstanding_id', $ids)
            ->selectRaw('pc.invoice_outstanding_id, SUM(pc.amount) as total')
            ->groupBy('pc.invoice_outstanding_id')
            ->get()
            ->keyBy('invoice_outstanding_id');

        $appAllocAdvance = DB::table('sales_payment_collection as pc')
            ->where('pc.collection_type', 'Advance Allocation')
            ->whereNull('pc.deleted_at')
            ->whereIn('pc.invoice_outstanding_id', $ids)
            ->selectRaw('pc.invoice_outstanding_id, SUM(pc.amount) as total')
            ->groupBy('pc.invoice_outstanding_id')
            ->get()
            ->keyBy('invoice_outstanding_id');

        $appAllocPartyOffset = DB::table('sales_payment_collection as pc')
            ->where('pc.collection_type', 'PartyOffset')
            ->whereNull('pc.deleted_at')
            ->whereIn('pc.invoice_outstanding_id', $ids)
            ->selectRaw('pc.invoice_outstanding_id, SUM(pc.amount) as total')
            ->groupBy('pc.invoice_outstanding_id')
            ->get()
            ->keyBy('invoice_outstanding_id');

        $appAlloc = $appAllocRegular->keys()
            ->merge($appAllocAdvance->keys())
            ->merge($appAllocPartyOffset->keys())
            ->unique()
            ->mapWithKeys(function ($id) use ($appAllocRegular, $appAllocAdvance, $appAllocPartyOffset) {
                $regular = $appAllocRegular->get($id);
                $advance = $appAllocAdvance->get($id);
                $partyOffset = $appAllocPartyOffset->get($id);
                $total = ($regular ? (float) $regular->total : 0.0)
                       + ($advance ? (float) $advance->total : 0.0)
                       + ($partyOffset ? (float) $partyOffset->total : 0.0);
                return [$id => (object) ['invoice_outstanding_id' => $id, 'total' => $total]];
            });

        // ✅ CONFIRMED FIX (2026-08-04): fallback checks via goods_out_id/
        // invoice_no directly -- confirmed in production that
        // sales_payment_collection.invoice_outstanding_id can be 0 (a
        // broken link, e.g. SI9638/RV2336: a genuine, confirmed 567.00
        // payment that was completely invisible to the checks above and
        // got reported as "ORPHANED" instead of correctly matched).
        // Filtered to invoice_outstanding_id <= 0 specifically, so these
        // fallback sums can ONLY ever pick up rows the primary path above
        // couldn't have counted -- never double-counting a correctly-linked
        // row through both paths at once.
        // ✅ CONFIRMED FIX (2026-09-24): invoice_no is not guaranteed unique
        // across stores (numbering can restart per store), so this fallback
        // -- like its goods_out_id sibling above -- must be scoped to
        // ccm.store_id, or a same-numbered invoice in a different store
        // could get its broken-link allocation credited here by mistake.
        $webAllocByInvoiceNo = DB::table('cheque_collection_detail as ccd')
            ->join('cheque_collection_master as ccm', 'ccm.id', '=', 'ccd.cheque_collection_master_id')
            ->where('ccm.status', 2)
            ->whereNull('ccd.deleted_at')
            ->when($storeId > 0, fn($q) => $q->where('ccm.store_id', $storeId))
            ->where(function ($q) { $q->where('ccd.invoice_id', 0)->orWhereNull('ccd.invoice_id'); })
            ->whereIn('ccd.invoive_no', $invoiceNos)
            ->selectRaw('ccd.invoive_no, SUM(ccd.amount) as total')
            ->groupBy('ccd.invoive_no')
            ->get()
            ->keyBy('invoive_no');

        $appAllocByGoodsOut = collect();
        if ($salesGoodsOutIds->isNotEmpty()) {
            // ✅ CONFIRMED FIX (2026-09-24): goods_out_id is NOT globally
            // unique across stores (the same master_id/id-reuse collision
            // already hardened against elsewhere in this file -- e.g.
            // runReceiptVsApplied, --cancelled-receipt-with-live-allocation).
            // Without a store_id filter here, a broken-link
            // (invoice_outstanding_id = 0) sales_payment_collection row
            // belonging to a completely different store could be summed
            // into appTotal just because its goods_out_id numerically
            // matched this store's invoice -- silently inflating
            // computed_paid and masking a real drift (confirmed in
            // production: customer 497/RF24894/RV7323, store 18, a genuine
            // 0.02 drift was hidden because a stray other-store row landed
            // on the same goods_out_id). sales_payment_collection has its
            // own store_id column (used correctly elsewhere, e.g.
            // recalcInvoicePaidLive/runStale*), so scope to it explicitly.
            $regularByGoodsOut = DB::table('sales_payment_collection as pc')
                ->join('payment_collection_master as pcm', 'pcm.id', '=', 'pc.master_id')
                ->where('pcm.status', 2)
                ->where(function ($q) {
                    $q->whereNull('pcm.account_type')->orWhere('pcm.account_type', '!=', 'Employee');
                })
                ->whereNull('pc.deleted_at')
                ->when($storeId > 0, fn($q) => $q->where('pc.store_id', $storeId))
                ->where(function ($q) {
                    $q->whereNull('pc.collection_type')
                      ->orWhereNotIn('pc.collection_type', ['Advance Allocation', 'PartyOffset']);
                })
                ->where(function ($q) { $q->where('pc.invoice_outstanding_id', 0)->orWhereNull('pc.invoice_outstanding_id'); })
                ->whereIn('pc.goods_out_id', $salesGoodsOutIds)
                ->selectRaw('pc.goods_out_id, SUM(pc.amount) as total')
                ->groupBy('pc.goods_out_id')
                ->get()
                ->keyBy('goods_out_id');

            $advanceByGoodsOut = DB::table('sales_payment_collection as pc')
                ->where('pc.collection_type', 'Advance Allocation')
                ->whereNull('pc.deleted_at')
                ->when($storeId > 0, fn($q) => $q->where('pc.store_id', $storeId))
                ->where(function ($q) { $q->where('pc.invoice_outstanding_id', 0)->orWhereNull('pc.invoice_outstanding_id'); })
                ->whereIn('pc.goods_out_id', $salesGoodsOutIds)
                ->selectRaw('pc.goods_out_id, SUM(pc.amount) as total')
                ->groupBy('pc.goods_out_id')
                ->get()
                ->keyBy('goods_out_id');

            $appAllocByGoodsOut = $regularByGoodsOut->keys()->merge($advanceByGoodsOut->keys())->unique()
                ->mapWithKeys(function ($id) use ($regularByGoodsOut, $advanceByGoodsOut) {
                    $regular = $regularByGoodsOut->get($id);
                    $advance = $advanceByGoodsOut->get($id);
                    $total = ($regular ? (float) $regular->total : 0.0) + ($advance ? (float) $advance->total : 0.0);
                    return [$id => (object) ['goods_out_id' => $id, 'total' => $total]];
                });
        }

        // Customer Refund (2026-10-07): live refund allocations ONTO these
        // rows (an advance/return/credit balance paid back from Payments),
        // signed like the target row -- same filter as
        // CustomerOutstandingPaid::customerRefundOnto().
        $refundOnto = DB::table('accounts_payment_allocation as apa')
            ->join('accounts_payment as ap', 'ap.id', '=', 'apa.accounts_payment_id')
            ->whereIn('apa.transaction_id', $ids)
            ->whereNull('apa.deleted_at')
            ->where(fn($q) => $q->whereNull('apa.funding_source_type')->orWhere('apa.funding_source_type', 'accounts_payment'))
            ->where('ap.account_type', 'Customer')
            ->where('ap.status', 2)
            ->whereNull('ap.deleted_at')
            ->selectRaw('apa.transaction_id, SUM(apa.paid_amount) as total')
            ->groupBy('apa.transaction_id')
            ->get()
            ->keyBy('transaction_id');

        // ...and the refund's OWN ledger row (invoice_type 'Payment',
        // master_id = accounts_payment.id): its paid is the opposite of what
        // it allocated, so the customer's paid still nets to zero. Matched on
        // gl_id = customer_id too, so a supplier/employee payment sharing the
        // numeric id can never be picked up.
        $refundPaymentRows = $invoices->where('invoice_type', 'Payment')->filter(fn($r) => $r->master_id);
        $refundOwn = collect();
        if ($refundPaymentRows->isNotEmpty()) {
            $refundOwn = DB::table('accounts_payment_allocation as apa')
                ->join('accounts_payment as ap', 'ap.id', '=', 'apa.accounts_payment_id')
                ->whereIn('ap.id', $refundPaymentRows->pluck('master_id')->unique())
                ->whereNull('apa.deleted_at')
                ->where(fn($q) => $q->whereNull('apa.funding_source_type')->orWhere('apa.funding_source_type', 'accounts_payment'))
                ->where('ap.account_type', 'Customer')
                ->where('ap.status', 2)
                ->whereNull('ap.deleted_at')
                ->selectRaw('ap.id, ap.gl_id, SUM(apa.paid_amount) as total')
                ->groupBy('ap.id', 'ap.gl_id')
                ->get()
                ->keyBy('id');
        }

        $mismatches = collect();

        foreach ($invoices as $inv) {
            $web = $webAlloc->get($inv->id);
            $app = $appAlloc->get($inv->id);
            $webTotal = $web ? (float) $web->total : 0.0;
            $appTotal = $app ? (float) $app->total : 0.0;

            // Fallback sums -- only ever contribute for rows the primary
            // path above found nothing for, since the fallback queries
            // themselves are filtered to invoice_outstanding_id <= 0.
            $webFallback = $webAllocByInvoiceNo->get($inv->invoice_no);
            $webTotal += $webFallback ? (float) $webFallback->total : 0.0;

            if (in_array($inv->invoice_type, ['sales', 'salesreturn'], true) && $inv->master_id) {
                $appFallback = $appAllocByGoodsOut->get($inv->master_id);
                $appTotal += $appFallback ? (float) $appFallback->total : 0.0;
            }

            $refundTotal = 0.0;
            $onto = $refundOnto->get($inv->id);
            $refundTotal += $onto ? (float) $onto->total : 0.0;
            if ($inv->invoice_type === 'Payment' && $inv->master_id) {
                $own = $refundOwn->get($inv->master_id);
                if ($own && (int) $own->gl_id === (int) $inv->customer_id) {
                    $refundTotal += -1 * (float) $own->total;
                }
            }

            $computedPaid = round($webTotal + $appTotal + $refundTotal, $decimals);
            $storedPaid   = round((float) $inv->paid, $decimals);
            $diff         = round($storedPaid - $computedPaid, $decimals);

            if (abs($diff) <= $tolerance) continue;

            // ✅ CONFIRMED FIX (2026-08-26, revised per explicit
            // requirement): no tolerance window -- must be EXACTLY zero,
            // not "close enough". Both sides scaled to integers at this
            // store's own currency precision before comparing, so this is
            // a plain integer comparison rather than a float comparison --
            // avoids a false negative from PHP float-arithmetic
            // representation noise (e.g. a sum landing on
            // 0.000000000000001 instead of exactly 0), while still
            // requiring true equality, nothing rounded away.
            $scale = (int) pow(10, $decimals);
            $webTotalScaled = (int) round($webTotal * $scale);
            $appTotalScaled = (int) round($appTotal * $scale);
            $refundTotalScaled = (int) round($refundTotal * $scale);
            $isOrphan = abs($storedPaid) > $tolerance && $webTotalScaled === 0 && $appTotalScaled === 0 && $refundTotalScaled === 0;

            $mismatches->push((object) [
                'id'            => $inv->id,
                'invoice_no'    => $inv->invoice_no,
                'invoice_type'  => $inv->invoice_type,
                'customer_id'   => $inv->customer_id,
                'amount'        => (float) $inv->amount,
                'stored_paid'   => $storedPaid,
                'web_allocated' => $webTotal,
                'app_allocated' => $appTotal,
                'refund_allocated' => $refundTotal,
                'computed_paid' => $computedPaid,
                'diff'          => $diff,
                'flag'          => $isOrphan ? 'ORPHANED' : 'MISMATCH',
            ]);
        }

        return $mismatches;
    }

    /**
     * Dump every raw web + app allocation row tied to this invoice_outstanding.id,
     * regardless of master status, so a cancelled/orphaned master can be seen directly.
     */
    /**
     * ✅ CONFIRMED FIX (2026-08-02): finds every invoice_outstanding row
     * cancelled (status = 0) while a confirmed payment allocation still
     * exists against it -- the exact production case for SI15136
     * (invoice_outstanding.id = 81174, cheque_collection_detail
     * .cheque_receipt_id = 3328 / GR2543). GoodsOutController::
     * cancel_confirm()/soSaleCancel() never checked this before flipping
     * status; now fixed there (hasConfirmedPaymentAllocation()) and backed
     * by DB triggers as a hard backstop. This command is purely to
     * establish the FULL scope across existing data before deciding how to
     * correct each case -- read-only, writes nothing.
     *
     * NOTE ON THE COLUMN BUG THIS REPLACES: cheque_collection_master has
     * NO invoice_no column at all -- the receipt's own invoice_no (e.g.
     * "GR2543") lives on cheque_collection_group_customer, reached via
     * ccm.cheque_receipt_id (which equals cheque_collection_group_customer
     * .id, matching the same linkage already established and used
     * elsewhere in this file, e.g. runReceiptVsApplied()'s
     * ccm.cheque_receipt_id = io.master_id join).
     *
     * --store_id=0 checks ALL stores (this command's other checks default
     * to a single store; this one is meant to establish full scope, so 0
     * is treated as "no store filter" here specifically).
     */
    private function runCancelledWithAllocation($storeId, $customerId)
    {
        $this->info('--- CANCELLED INVOICES WITH A CONFIRMED ALLOCATION STILL AGAINST THEM (read-only, no writes) ---');
        $this->info($storeId > 0 ? "Store: {$storeId}" : 'All stores');
        $this->line('');

        $webCases = DB::table('invoice_outstanding as io')
            ->join('cheque_collection_detail as ccd', 'ccd.invoice_id', '=', 'io.id')
            ->join('cheque_collection_master as ccm', 'ccm.id', '=', 'ccd.cheque_collection_master_id')
            ->join('cheque_collection_group_customer as gcc', 'gcc.id', '=', 'ccm.cheque_receipt_id')
            ->where('io.status', 0)
            ->where('ccm.status', 2)
            ->whereNull('ccd.deleted_at')
            ->when($storeId > 0, fn($q) => $q->where('io.store_id', $storeId))
            ->when($customerId, fn($q) => $q->where('io.customer_id', $customerId))
            ->select(
                'io.id as invoice_outstanding_id', 'io.invoice_no', 'io.customer_id', 'io.store_id',
                'io.amount as invoice_amount', 'io.paid as invoice_paid',
                'ccd.id as detail_id', 'ccd.amount as allocated_amount',
                'gcc.invoice_no as receipt_no', 'ccm.cheque_receipt_id'
            )
            ->get();

        $this->renderAllocationTable('Web (cheque/cash) allocations against cancelled invoices', $webCases,
            ['invoice_outstanding_id', 'invoice_no', 'customer_id', 'store_id', 'invoice_amount', 'invoice_paid', 'allocated_amount', 'receipt_no']);

        $advanceCases = DB::table('invoice_outstanding as io')
            ->join('sales_payment_collection as spc', 'spc.invoice_outstanding_id', '=', 'io.id')
            ->where('io.status', 0)
            ->where('spc.collection_type', 'Advance Allocation')
            ->whereNull('spc.deleted_at')
            ->when($storeId > 0, fn($q) => $q->where('io.store_id', $storeId))
            ->when($customerId, fn($q) => $q->where('io.customer_id', $customerId))
            ->select(
                'io.id as invoice_outstanding_id', 'io.invoice_no', 'io.customer_id', 'io.store_id',
                'io.amount as invoice_amount', 'io.paid as invoice_paid',
                'spc.id as detail_id', 'spc.amount as allocated_amount',
                'spc.master_id as advance_group_cheque_collection_id'
            )
            ->get();

        $this->renderAllocationTable('Advance-allocation payments against cancelled invoices', $advanceCases,
            ['invoice_outstanding_id', 'invoice_no', 'customer_id', 'store_id', 'invoice_amount', 'invoice_paid', 'allocated_amount', 'advance_group_cheque_collection_id']);

        $appCases = DB::table('invoice_outstanding as io')
            ->join('sales_payment_collection as spc', 'spc.invoice_outstanding_id', '=', 'io.id')
            ->join('payment_collection_master as pcm', 'pcm.id', '=', 'spc.master_id')
            ->where('io.status', 0)
            ->where(function ($q) {
                $q->whereNull('pcm.account_type')->orWhere('pcm.account_type', '!=', 'Employee');
            })
            ->where(function ($q) {
                $q->whereNull('spc.collection_type')
                  ->orWhereNotIn('spc.collection_type', ['Advance Allocation', 'PartyOffset']);
            })
            ->where('pcm.status', 2)
            ->whereNull('spc.deleted_at')
            ->when($storeId > 0, fn($q) => $q->where('io.store_id', $storeId))
            ->when($customerId, fn($q) => $q->where('io.customer_id', $customerId))
            ->select(
                'io.id as invoice_outstanding_id', 'io.invoice_no', 'io.customer_id', 'io.store_id',
                'io.amount as invoice_amount', 'io.paid as invoice_paid',
                'spc.id as detail_id', 'spc.amount as allocated_amount',
                'pcm.voucher_no as receipt_voucher_no'
            )
            ->get();

        $this->renderAllocationTable('App/Van collections against cancelled invoices', $appCases,
            ['invoice_outstanding_id', 'invoice_no', 'customer_id', 'store_id', 'invoice_amount', 'invoice_paid', 'allocated_amount', 'receipt_voucher_no']);

        // Same non-standard-master reasoning as the 'Advance Allocation'
        // case above -- master_id here is a PartyOffset's own CreditNote's
        // invoice_outstanding.id, not a real payment_collection_master.id,
        // so it needs its own dedicated check rather than being excluded
        // from $appCases and left uncaught entirely.
        $partyOffsetCases = DB::table('invoice_outstanding as io')
            ->join('sales_payment_collection as spc', 'spc.invoice_outstanding_id', '=', 'io.id')
            ->where('io.status', 0)
            ->where('spc.collection_type', 'PartyOffset')
            ->whereNull('spc.deleted_at')
            ->when($storeId > 0, fn($q) => $q->where('io.store_id', $storeId))
            ->when($customerId, fn($q) => $q->where('io.customer_id', $customerId))
            ->select(
                'io.id as invoice_outstanding_id', 'io.invoice_no', 'io.customer_id', 'io.store_id',
                'io.amount as invoice_amount', 'io.paid as invoice_paid',
                'spc.id as detail_id', 'spc.amount as allocated_amount',
                'spc.master_id as party_offset_credit_note_invoice_outstanding_id'
            )
            ->get();

        $this->renderAllocationTable('PartyOffset allocations against cancelled invoices', $partyOffsetCases,
            ['invoice_outstanding_id', 'invoice_no', 'customer_id', 'store_id', 'invoice_amount', 'invoice_paid', 'allocated_amount', 'party_offset_credit_note_invoice_outstanding_id']);

        // ✅ CONFIRMED FIX (2026-08-04): the three checks above all rely on
        // sales_payment_collection.invoice_outstanding_id being correctly
        // populated to find the cancelled invoice_outstanding row -- but
        // confirmed in production that this field is sometimes 0 (a broken/
        // missing link), which makes those rows structurally INVISIBLE to
        // an invoice_outstanding-based join: there's no invoice_outstanding
        // .id = 0 to match against, so the row silently never appears,
        // regardless of whether the underlying sale was cancelled.
        //
        // This section sidesteps that entirely by joining straight to
        // goods_out.status = 0 via goods_out_id instead, which doesn't
        // depend on invoice_outstanding_id being valid at all. Deliberately
        // does NOT filter by payment_collection_master.status here (unlike
        // the checks above) -- the underlying sale being cancelled is a real
        // problem regardless of the collection master's own confirmation
        // status, and pcm_status is shown as a column so you can judge that
        // for yourself per row rather than have it silently filtered out.
        // ✅ CONFIRMED FIX (2026-08-05): filtered to spc.invoice_type = 'sales'
        // only. Confirmed in production: SI3310 (customer 4197,
        // invoice_outstanding.invoice_type='Balance', an opening-balance
        // entry, not a real goods_out-backed sale) was flagged here as
        // "tied to a cancelled goods_out" purely because its
        // sales_payment_collection.goods_out_id happened to coincidentally
        // match a genuinely-cancelled goods_out.id from an entirely
        // unrelated sale -- SI3310 itself was perfectly healthy
        // (amount=paid=446.25 exactly). Same coincidental cross-table id
        // collision class found repeatedly throughout this codebase.
        // Restricting to invoice_type='sales' matches the same convention
        // already used for goods_out-based checks elsewhere (e.g.
        // GoodsOutController::hasConfirmedPaymentAllocation()).
        $goodsOutCases = DB::table('sales_payment_collection as spc')
            ->join('goods_out as go', 'go.id', '=', 'spc.goods_out_id')
            ->leftJoin('payment_collection_master as pcm', 'pcm.id', '=', 'spc.master_id')
            ->where('go.status', 0)
            ->where('spc.invoice_type', 'sales')
            ->where('spc.store_id', $storeId)
            ->whereNull('spc.deleted_at')
            ->when($customerId, fn($q) => $q->where('spc.customer_id', $customerId))
            ->select(
                'spc.id as detail_id', 'spc.goods_out_id', 'spc.invoice_outstanding_id',
                'spc.invoice_no', 'spc.customer_id', 'spc.store_id', 'spc.amount as allocated_amount',
                'spc.voucher_no as receipt_voucher_no', 'go.status as goods_out_status',
                'pcm.status as pcm_status'
            )
            ->get();

        $this->renderAllocationTable('sales_payment_collection tied to a cancelled goods_out (direct join, catches broken invoice_outstanding_id links the checks above cannot see)', $goodsOutCases,
            ['detail_id', 'goods_out_id', 'invoice_outstanding_id', 'invoice_no', 'customer_id', 'store_id', 'allocated_amount', 'receipt_voucher_no', 'pcm_status']);

        if ($goodsOutCases->isNotEmpty()) {
            $brokenLink = $goodsOutCases->filter(fn($r) => (int) $r->invoice_outstanding_id === 0);
            if ($brokenLink->isNotEmpty()) {
                $this->warn("{$brokenLink->count()} of these row(s) have invoice_outstanding_id = 0 -- a broken link, invisible to every other check in this file. These need investigating on their own terms (why is the link missing?) before deciding on a correction.");
                $this->line('');
            }
        }

        $totalRows = $webCases->count() + $advanceCases->count() + $appCases->count() + $goodsOutCases->count();
        $affectedInvoices = collect()
            ->merge($webCases->pluck('invoice_outstanding_id'))
            ->merge($advanceCases->pluck('invoice_outstanding_id'))
            ->merge($appCases->pluck('invoice_outstanding_id'))
            ->merge($goodsOutCases->pluck('goods_out_id'))
            ->unique();

        $this->line('');
        $this->info("Total allocation rows found: {$totalRows}, across {$affectedInvoices->count()} distinct cancelled invoice/sale(s).");
        $this->info('No data was changed. Correction depends on a business decision per case:');
        $this->line('  1. Reverse the cancellation (invoice was legitimate, cancelled by mistake).');
        $this->line('  2. Free the payment up as unallocated credit (invoice really should be');
        $this->line('     cancelled, but the money is still owed back to the customer somehow).');
        $this->line('  3. Reapply the payment to a different, correct invoice.');
    }

    /**
     * CONFIRMED (2026-09-02, customer 4744, ZAFRAN HAFEZ GENERAL TR LLC):
     * invoice_outstanding.id=16841 (invoice_no SI0078, invoice_type='Balance',
     * narration='Opening Balance Tally', amount=230.75) has status=0
     * (cancelled), but its paired settling receipt -- id=22727, invoice_no
     * RV0044, invoice_type='Receipt', amount=paid=-230.75 -- is still
     * status=1 (active) and still counts toward the customer's running
     * balance.
     *
     * Unlike every other check in this file, this pairing has NO row in
     * cheque_collection_detail or sales_payment_collection at all -- it's a
     * historical bulk "Opening Balance Tally" migration that zeroed out old
     * debits directly against matching receipts, without ever writing a
     * formal allocation record. That means --cancelled-with-allocation
     * structurally cannot see this: it only looks for a LIVE allocation row
     * pointing at a cancelled invoice_outstanding row, and none exists here.
     * The only surviving signal is the coincidental customer+store+
     * ABS(amount) match between the two rows.
     *
     * Confirmed via the aggregate check:
     *   SELECT o.customer_id, SUM(o.amount) - SUM(o.paid), SUM(o.amount)
     *   FROM invoice_outstanding o WHERE o.store_id = 16 AND o.status = 1
     *   AND o.deleted_at IS NULL GROUP BY o.customer_id
     *   HAVING SUM(o.amount) - SUM(o.paid) <> SUM(o.amount);
     * -- customer 4744 nets to (0.000, -230.750): SUM(paid) alone is
     * nonzero even though the customer's active-row SUM(amount) is zero,
     * meaning the true outstanding balance is understated by 230.75,
     * because the Balance-side debit that receipt was meant to settle no
     * longer counts (status=0) but the receipt itself still does (status=1).
     * NOTE: that aggregate query on its own is NOT a reliable drift
     * detector for other customers -- it flags any customer with
     * SUM(paid) != 0, i.e. essentially every customer who has ever
     * received a payment. It only meant something here because the 230.75
     * was independently traced back to this specific cancelled/active pair.
     *
     * Matching below is heuristic (customer_id + store_id + ABS(amount),
     * since no FK links a Balance-type tally row to the Receipt that
     * settled it) -- every match is flagged for manual review, not
     * auto-corrected. A customer with two unrelated Balance/Receipt rows
     * that happen to share the same amount would appear here as a false
     * positive; check narration and dates before acting on any result.
     */
    private function runCancelledBalanceTally($storeId, $customerId)
    {
        $this->info('--- CANCELLED OPENING-BALANCE TALLY ROWS WITH A STILL-ACTIVE OFFSETTING RECEIPT (read-only, no writes) ---');
        $this->info(($storeId > 0 ? "Store: {$storeId}" : 'All stores') . ($customerId ? " | Customer: {$customerId}" : ' | All customers'));
        $this->line('');

        $cases = DB::table('invoice_outstanding as bal')
            ->join('invoice_outstanding as rec', function ($j) {
                $j->on('rec.customer_id', '=', 'bal.customer_id')
                  ->on('rec.store_id', '=', 'bal.store_id')
                  ->whereRaw('ABS(rec.amount) = bal.amount');
            })
            ->where('bal.invoice_type', 'Balance')
            ->where('bal.status', 0)
            ->where('rec.invoice_type', 'Receipt')
            ->where('rec.status', 1)
            ->whereNull('bal.deleted_at')
            ->whereNull('rec.deleted_at')
            ->when($storeId > 0, fn($q) => $q->where('bal.store_id', $storeId))
            ->when($customerId, fn($q) => $q->where('bal.customer_id', $customerId))
            ->select(
                'bal.id as balance_id', 'bal.invoice_no as balance_invoice_no', 'bal.amount as balance_amount',
                'bal.narration', 'bal.customer_id', 'bal.store_id',
                'rec.id as receipt_id', 'rec.invoice_no as receipt_invoice_no',
                'rec.amount as receipt_amount', 'rec.paid as receipt_paid'
            )
            ->get();

        $this->renderAllocationTable('Cancelled Balance rows with a still-active offsetting Receipt', $cases,
            ['balance_id', 'balance_invoice_no', 'balance_amount', 'customer_id', 'receipt_id', 'receipt_invoice_no', 'receipt_amount', 'receipt_paid']);

        $this->line('');
        $this->info("Total case(s) found: {$cases->count()}.");
        if ($cases->isNotEmpty()) {
            $this->warn('Matching is heuristic (customer + store + ABS(amount) only, no formal FK) -- verify narration/dates before acting on any row.');
            $this->info('No data was changed. Correction depends on a business decision per case:');
            $this->line('  1. Reverse the Balance-row cancellation (it was cancelled by mistake).');
            $this->line('  2. Reduce the offsetting Receipt\'s amount/paid so it no longer overstates');
            $this->line('     money actually collected for this customer.');
        }
    }

    /**
     * CONFIRMED (2026-09-02, customer 4310): RV0556's OWN invoice_outstanding
     * row (invoice_type='Receipt') is status=0 (cancelled). Its master,
     * payment_collection_master id=4063, is still status=2 (confirmed) --
     * NOT cancelled -- and the sales_payment_collection row it wrote (id=6136,
     * amount=441.00, collection_type='Cash', deleted_at=NULL) is still live
     * and still applied against SI4639 (invoice_outstanding.id=25833,
     * amount=paid=441.00, status=1). SI4639 looks completely healthy in
     * isolation -- amount==paid, status=1, no orphaned or stale rows -- so
     * nothing about SI4639 itself hints at a problem. The actual defect is
     * entirely on RV0556's side: whatever cancelled it never checked (or
     * cascaded to) the confirmed application it had already made.
     *
     * This is a THIRD distinct shape, not covered by either existing
     * cancellation check:
     *   - --cancelled-with-allocation looks for the TARGET invoice
     *     (io.status=0) with a live allocation still against it. Here the
     *     target (SI4639) is perfectly active; it's the FUNDING receipt
     *     that's cancelled.
     *   - --stale-allocation-details looks for the MASTER (pcm/ccm/gcc)
     *     being status=0 with its detail row not marked. Here the master
     *     (pcm 4063) is status=2 -- confirmed -- so that check's own
     *     condition is false and it correctly does not fire.
     *   Neither check inspects the RECEIPT'S OWN invoice_outstanding.status
     *   at all. This check does exactly that: find Receipt-type io rows
     *   that are cancelled while their own master is still confirmed and
     *   still has a live application on the books.
     *
     * Checks both money paths, mirroring the master-linkage conventions
     * already established elsewhere in this file:
     *   - App/van: invoice_outstanding.master_id -> payment_collection_master.id
     *     directly (per --receipt-vs-master-app's confirmed convention).
     *   - Web: invoice_outstanding.master_id -> cheque_collection_master
     *     .cheque_receipt_id (per --receipt-vs-applied's confirmed convention).
     *
     * Flagged for manual review only -- correction is a business decision
     * (was RV0556 cancelled by mistake and should be reinstated? or was it
     * correctly cancelled and SI4639's paid needs to be rolled back by the
     * allocated amount?), not something this command decides on its own.
     */
    private function runCancelledReceiptWithLiveAllocation($storeId, $customerId)
    {
        $this->info('--- CANCELLED RECEIPTS WITH A STILL-LIVE, CONFIRMED APPLICATION (read-only, no writes) ---');
        $this->info(($storeId > 0 ? "Store: {$storeId}" : 'All stores') . ($customerId ? " | Customer: {$customerId}" : ' | All customers'));
        $this->line('');

        $appCases = DB::table('invoice_outstanding as io')
            ->join('payment_collection_master as pcm', 'pcm.id', '=', 'io.master_id')
            ->join('sales_payment_collection as spc', function ($j) {
                $j->on('spc.master_id', '=', 'pcm.id')
                  ->whereNull('spc.deleted_at')
                  ->where(function ($q) {
                      $q->whereNull('spc.collection_type')
                        ->orWhereNotIn('spc.collection_type', ['Advance Allocation', 'PartyOffset']);
                  });
            })
            // ✅ CONFIRMED FIX (2026-09-02): payment_collection_master.id is
            // reused/overloaded the same way cheque_collection_master
            // .cheque_receipt_id is elsewhere in this file -- confirmed
            // pcm.id=1032 is shared by SIX unrelated invoice_outstanding
            // rows across different stores (RF2415/store 18, SR0702,
            // SI0755, RV0619, PI0968, GR0733/store 16) and PCM 1032's real
            // owner is RV0619 (pcm.voucher_no='RV0619'), not GR0733. A bare
            // pcm.id = io.master_id join silently matched the wrong,
            // coincidentally-numbered row (GR0733, a completely unrelated
            // -69.30 receipt) instead of finding nothing. Fixed exactly the
            // way the equivalent web-path bug was fixed elsewhere in this
            // file: require io.invoice_no = pcm.voucher_no as a positive
            // identity match, AND require the master's own store_id to
            // equal the receipt's store_id -- an overloaded id can
            // (and did) collide across store boundaries.
            ->whereColumn('io.invoice_no', 'pcm.voucher_no')
            ->whereColumn('pcm.store_id', 'io.store_id')
            ->where('io.invoice_type', 'Receipt')
            ->where('io.status', 0)
            ->where('pcm.status', 2)
            ->when($storeId > 0, fn($q) => $q->where('io.store_id', $storeId))
            ->when($customerId, fn($q) => $q->where('io.customer_id', $customerId))
            ->select(
                'io.id as receipt_io_id', 'io.invoice_no as receipt_invoice_no', 'io.customer_id', 'io.store_id',
                'pcm.id as pcm_id', 'pcm.voucher_no',
                'spc.id as detail_id', 'spc.invoice_no as target_invoice_no', 'spc.amount as allocated_amount'
            )
            ->get();

        $this->renderAllocationTable('App/Van: cancelled Receipt io row, master still confirmed, application still live', $appCases,
            ['receipt_io_id', 'receipt_invoice_no', 'customer_id', 'store_id', 'pcm_id', 'detail_id', 'target_invoice_no', 'allocated_amount']);

        // Same overloaded-id risk applies to the web path's
        // ccm.cheque_receipt_id indirection (already confirmed elsewhere in
        // this file, e.g. the --receipt-vs-applied and --cancelled-with-
        // allocation web queries) -- require the same positive identity
        // match via cheque_collection_group_customer.invoice_no, plus a
        // store match on ccm itself, not just a filter on io.
        $webCases = DB::table('invoice_outstanding as io')
            ->join('cheque_collection_master as ccm', function ($j) {
                $j->on('ccm.cheque_receipt_id', '=', 'io.master_id')
                  ->whereColumn('ccm.store_id', 'io.store_id');
            })
            ->join('cheque_collection_group_customer as gcc', 'gcc.id', '=', 'ccm.cheque_receipt_id')
            ->whereColumn('io.invoice_no', 'gcc.invoice_no')
            ->join('cheque_collection_detail as ccd', function ($j) {
                $j->on('ccd.cheque_collection_master_id', '=', 'ccm.id')
                  ->whereNull('ccd.deleted_at');
            })
            ->where('io.invoice_type', 'Receipt')
            ->where('io.status', 0)
            ->where('ccm.status', 2)
            ->when($storeId > 0, fn($q) => $q->where('io.store_id', $storeId))
            ->when($customerId, fn($q) => $q->where('io.customer_id', $customerId))
            ->select(
                'io.id as receipt_io_id', 'io.invoice_no as receipt_invoice_no', 'io.customer_id', 'io.store_id',
                'ccm.id as ccm_id',
                'ccd.id as detail_id', 'ccd.invoice_id as target_io_id', 'ccd.amount as allocated_amount'
            )
            ->get();

        $this->renderAllocationTable('Web: cancelled Receipt io row, master still confirmed, application still live', $webCases,
            ['receipt_io_id', 'receipt_invoice_no', 'customer_id', 'store_id', 'ccm_id', 'detail_id', 'target_io_id', 'allocated_amount']);

        $total = $appCases->count() + $webCases->count();
        $this->line('');
        $this->info("Total case(s) found: {$total}.");
        if ($total > 0) {
            $this->info('No data was changed. Correction depends on a business decision per case:');
            $this->line('  1. Reverse the receipt\'s cancellation (it was cancelled by mistake, the');
            $this->line('     application is legitimate).');
            $this->line('  2. Confirm the cancellation was correct, then roll back the target');
            $this->line('     invoice\'s paid by the allocated amount and mark the detail row');
            $this->line('     deleted_at, since the money it represents should not count.');
        }
    }

    /**
     * CONFIRMED (2026-09-02, customer 4339): GR0041 (cheque_collection_master
     * id=148, total_amount=2900.00, round_off=-0.01) correctly applied its
     * full 2900.01 (total_amount - round_off) against SI4105 -- that part
     * is fine, matches the --receipt-vs-master convention exactly. Four
     * months later, a SEPARATE receipt (GR0653, master id=923) allocated
     * 0.01 directly against GR0041's OWN invoice_outstanding row
     * (invoice_id=23419, invoice_type='Receipt') -- i.e. GR0041 was
     * targeted as if it were a normal invoice needing settlement, by a
     * completely different receipt. No existing check looks for this:
     * --receipt-vs-applied only checks a master against its OWN detail
     * rows (correctly found nothing wrong with GR0041 in isolation), and
     * nothing else checks whether a Receipt-type invoice_outstanding row
     * is EVER a valid allocation target at all.
     *
     * Unlike the confirmed, deliberate "allocate against payment" feature
     * on the AP side (PM6819 sweeping into PM1350, tagged
     * allocation_source='system' and explicitly excluded from
     * diagnosePaymentToPaymentAllocations()), there is no confirmed
     * business feature on the AR/web-receipt side for one receipt to
     * target another receipt's own row -- until that's confirmed, EVERY
     * occurrence here is flagged for manual review, not auto-excluded.
     * If it turns out to be an intentional feature, narrow this the same
     * way the AP-side check was narrowed (e.g. by an equivalent
     * allocation_source/tag once one exists).
     */

    /**
     * CONFIRMED (2026-09-03, customer 4311): cheque_collection_group_customer
     * .id=121 (invoice_no GR0024) is status=0 -- cancelled at the RECEIPT
     * HEADER level -- but invoice_outstanding.id=20021 (GR0024's own row,
     * invoice_type='Receipt') is still status=1 (active), with
     * amount=paid=-116.00 fully counted toward the customer's balance.
     * Unlike every other confirmed case today, there is NO allocation row
     * of any kind here -- no cheque_collection_detail, no
     * sales_payment_collection -- so this isn't a case of an allocation
     * surviving a cancellation; the cancellation simply never propagated to
     * the receipt's own invoice_outstanding row at all.
     *
     * This is the mirror image of --cancelled-receipt-with-live-allocation:
     *   - There: the RECEIPT's own io row was cancelled while its header
     *     and application both stayed live.
     *   - Here: the HEADER was cancelled while the receipt's own io row
     *     (and its paid) were never touched.
     * Every other check in this file keys off a live *allocation* as the
     * anomaly signal (a cheque_collection_detail row, a sales_payment_
     * collection row). This case has none -- the only signal available is
     * the header/io status disagreement itself, which is why it was
     * invisible to everything built earlier today.
     *
     * Checks both money paths using the same identity/store safeguards
     * established elsewhere in this file (an id like master_id/
     * cheque_receipt_id can be reused across stores -- confirmed earlier
     * today with pcm.id=1032 -- so invoice_no=voucher_no/invoice_no plus a
     * store match are both required, not just a bare id join):
     *   - Web: invoice_outstanding.master_id -> cheque_collection_group_
     *     customer.id directly (per this customer's own confirmed data:
     *     io.master_id=121 = gcc.id=121).
     *   - App/van: invoice_outstanding.master_id -> payment_collection_
     *     master.id directly (per --receipt-vs-master-app's confirmed
     *     convention), using payment_collection_master.status=0 as the
     *     equivalent "header cancelled" signal for that path.
     *
     * Flagged for manual review only -- correction is a business decision
     * (was the header cancelled by mistake, and should be reinstated? or
     * was the cancellation correct, and should the receipt's own paid be
     * rolled back to 0?), not something this command decides on its own.
     */
    private function runCancelledReceiptHeaderLiveIo($storeId, $customerId)
    {
        $this->info('--- CANCELLED RECEIPT HEADERS WITH A STILL-ACTIVE invoice_outstanding ROW (read-only, no writes) ---');
        $this->info(($storeId > 0 ? "Store: {$storeId}" : 'All stores') . ($customerId ? " | Customer: {$customerId}" : ' | All customers'));
        $this->line('');

        $webCases = DB::table('invoice_outstanding as io')
            ->join('cheque_collection_group_customer as gcc', function ($j) {
                $j->on('gcc.id', '=', 'io.master_id')
                  ->whereColumn('gcc.store_id', 'io.store_id');
            })
            ->whereColumn('io.invoice_no', 'gcc.invoice_no')
            ->where('io.invoice_type', 'Receipt')
            ->where('io.status', 1)
            ->where('gcc.status', 0)
            ->whereNull('io.deleted_at')
            ->when($storeId > 0, fn($q) => $q->where('io.store_id', $storeId))
            ->when($customerId, fn($q) => $q->where('io.customer_id', $customerId))
            ->select(
                'io.id as receipt_io_id', 'io.invoice_no as receipt_invoice_no', 'io.customer_id', 'io.store_id',
                'io.amount as receipt_amount', 'io.paid as receipt_paid',
                'gcc.id as gcc_id', 'gcc.status as gcc_status'
            )
            ->get();

        $this->renderAllocationTable('Web: cancelled cheque_collection_group_customer header, io row still active', $webCases,
            ['receipt_io_id', 'receipt_invoice_no', 'customer_id', 'store_id', 'receipt_amount', 'receipt_paid', 'gcc_id']);

        $appCases = DB::table('invoice_outstanding as io')
            ->join('payment_collection_master as pcm', function ($j) {
                $j->on('pcm.id', '=', 'io.master_id')
                  ->whereColumn('pcm.store_id', 'io.store_id');
            })
            ->whereColumn('io.invoice_no', 'pcm.voucher_no')
            ->where('io.invoice_type', 'Receipt')
            ->where('io.status', 1)
            ->where('pcm.status', 0)
            ->whereNull('io.deleted_at')
            ->when($storeId > 0, fn($q) => $q->where('io.store_id', $storeId))
            ->when($customerId, fn($q) => $q->where('io.customer_id', $customerId))
            ->select(
                'io.id as receipt_io_id', 'io.invoice_no as receipt_invoice_no', 'io.customer_id', 'io.store_id',
                'io.amount as receipt_amount', 'io.paid as receipt_paid',
                'pcm.id as pcm_id', 'pcm.status as pcm_status'
            )
            ->get();

        $this->renderAllocationTable('App/Van: cancelled payment_collection_master header, io row still active', $appCases,
            ['receipt_io_id', 'receipt_invoice_no', 'customer_id', 'store_id', 'receipt_amount', 'receipt_paid', 'pcm_id']);

        $total = $webCases->count() + $appCases->count();
        $this->line('');
        $this->info("Total case(s) found: {$total}.");
        if ($total > 0) {
            $this->info('No data was changed. Correction depends on a business decision per case:');
            $this->line('  1. Reverse the header cancellation (it was cancelled by mistake, the');
            $this->line('     receipt is legitimate).');
            $this->line('  2. Confirm the cancellation was correct, then set the receipt\'s own');
            $this->line('     paid (and amount, if appropriate) to 0 and status to 0 to match.');
        }
    }

    /**
     * CONFIRMED (2026-09-03, customer 2029 and ~50 others, receipt GR0003,
     * cheque_collection_master.id=91, posted 2025-05-12): 85 live, confirmed
     * cheque_collection_detail rows exist under this master, correctly
     * recording money applied to real invoice_outstanding rows (e.g. detail
     * id=1693 -> invoice_id=18850/24OS6634, customer_id=2029, amount=
     * 1386.00) -- but NOT ONE Receipt-type invoice_outstanding row was ever
     * created for GR0003, for ANY of the ~50 customers it paid. The
     * allocation itself and the target invoice's paid update both happened
     * correctly; only the credit-side ledger entry -- "this customer
     * received money from GR0003" -- never got written.
     *
     * This is the inverse of --cancelled-with-allocation (an allocation
     * against a row that IS cancelled): this finds an allocation with NO
     * Receipt row at all, cancelled or otherwise, so no existing check in
     * this file could see it.
     *
     * Traced to CustomerGroupController::payment_collection_new_store():
     * the current code's customer_type != 'Individual' branch (~line 1658)
     * creates one Receipt-type invoice_outstanding row per allocation, and
     * a same-day cross-check on the most recent Group receipt with a rebate
     * line (GR2671, 2026-08-21, 19 customers, 32 allocations) confirmed
     * every single Receipt row exists correctly today. That means this is
     * an isolated PRE-FIX historical gap (GR0003 predates that code path
     * existing), not a currently-active bug -- a follow-up sweep of every
     * other historical Group receipt for the same store found none
     * (Total case(s) found: 0 across the rest of the customer base at time
     * of writing), so no code change was made here, only this diagnostic.
     *
     * Matching uses invoice_no (web: cheque_collection_group_customer.
     * invoice_no; app/van: payment_collection_master.voucher_no) plus
     * customer_id plus store_id -- NOT master_id alone, per the id-reuse
     * risk already confirmed multiple times today. customer_type='Group'
     * rebate rows (e.g. RB0001 under GR0003) are deliberately excluded --
     * per this controller's own comment (a customer_group is not a
     * billable entity with its own ledger) and confirmed by GR2671's own
     * rebate row also correctly having no Receipt-type io row -- so
     * excluding them here matches the system's own correct behavior rather
     * than flagging a non-issue.
     *
     * Flagged for manual review only -- correction is a backfill decision
     * (create the missing Receipt row(s) from the existing, already-
     * confirmed allocation rows, as done for GR0003), not something this
     * command writes on its own.
     */
    private function runAllocationWithoutReceiptRow($storeId, $customerId)
    {
        $this->info('--- CONFIRMED ALLOCATIONS WITH NO MATCHING Receipt-TYPE invoice_outstanding ROW (read-only, no writes) ---');
        $this->info(($storeId > 0 ? "Store: {$storeId}" : 'All stores') . ($customerId ? " | Customer: {$customerId}" : ' | All customers'));
        $this->line('');

        $webCases = DB::table('cheque_collection_detail as ccd')
            ->join('cheque_collection_master as ccm', 'ccm.id', '=', 'ccd.cheque_collection_master_id')
            ->join('cheque_collection_group_customer as gcc', 'gcc.id', '=', 'ccm.cheque_receipt_id')
            ->where('ccm.status', 2)
            ->whereNull('ccd.deleted_at')
            ->where(function ($q) {
                $q->whereNull('ccd.customer_type')->orWhere('ccd.customer_type', '!=', 'Group');
            })
            ->when($storeId > 0, fn($q) => $q->where('ccd.store_id', $storeId))
            ->when($customerId, fn($q) => $q->where('ccd.customer_id', $customerId))
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                  ->from('invoice_outstanding as io')
                  ->whereColumn('io.invoice_no', 'gcc.invoice_no')
                  ->whereColumn('io.customer_id', 'ccd.customer_id')
                  ->whereColumn('io.store_id', 'ccd.store_id')
                  ->where('io.invoice_type', 'Receipt')
                  ->whereNull('io.deleted_at');
            })
            ->groupBy('ccd.customer_id', 'gcc.invoice_no', 'gcc.id', 'ccm.id')
            ->selectRaw('ccd.customer_id, gcc.invoice_no, gcc.id as gcc_id, ccm.id as ccm_id,
                         COUNT(*) as allocation_rows, SUM(ccd.amount) as allocated_amount')
            ->get();

        $this->renderAllocationTable('Web: confirmed cheque_collection_detail allocation, no Receipt-type io row for this customer', $webCases,
            ['customer_id', 'invoice_no', 'gcc_id', 'ccm_id', 'allocation_rows', 'allocated_amount']);

        $appCases = DB::table('sales_payment_collection as spc')
            ->join('payment_collection_master as pcm', 'pcm.id', '=', 'spc.master_id')
            ->where('pcm.status', 2)
            // Employee receipts get an emp_outstanding row, never a
            // customer Receipt-type invoice_outstanding row -- excluding
            // them stops every employee receipt being flagged here.
            ->where(function ($q) {
                $q->whereNull('pcm.account_type')->orWhere('pcm.account_type', '!=', 'Employee');
            })
            ->whereNull('spc.deleted_at')
            ->where(function ($q) {
                $q->whereNull('spc.collection_type')
                  ->orWhereNotIn('spc.collection_type', ['Advance Allocation', 'PartyOffset']);
            })
            ->when($storeId > 0, fn($q) => $q->where('pcm.store_id', $storeId))
            ->when($customerId, fn($q) => $q->where('spc.customer_id', $customerId))
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                  ->from('invoice_outstanding as io')
                  ->whereColumn('io.invoice_no', 'pcm.voucher_no')
                  ->whereColumn('io.customer_id', 'spc.customer_id')
                  ->whereColumn('io.store_id', 'pcm.store_id')
                  ->where('io.invoice_type', 'Receipt')
                  ->whereNull('io.deleted_at');
            })
            ->groupBy('spc.customer_id', 'pcm.voucher_no', 'pcm.id')
            ->selectRaw('spc.customer_id, pcm.voucher_no, pcm.id as pcm_id,
                         COUNT(*) as allocation_rows, SUM(spc.amount) as allocated_amount')
            ->get();

        $this->renderAllocationTable('App/Van: confirmed sales_payment_collection allocation, no Receipt-type io row for this customer', $appCases,
            ['customer_id', 'voucher_no', 'pcm_id', 'allocation_rows', 'allocated_amount']);

        $total = $webCases->count() + $appCases->count();
        $this->line('');
        $this->info("Total case(s) found: {$total}.");
        if ($total > 0) {
            $this->info('No data was changed. Correction is a backfill: create the missing');
            $this->info('Receipt-type invoice_outstanding row(s) for each customer/invoice_no pair');
            $this->info('above, using the amounts already confirmed by the live allocation rows.');
        }
    }

    private function runReceiptToReceiptAllocations($storeId, $customerId)
    {
        $this->info('--- RECEIPT-TO-RECEIPT ALLOCATIONS (read-only, no writes) ---');

        // Web path: cheque_collection_detail targeting another receipt's
        // own invoice_outstanding row.
        //
        // BUG FIX (2026-09-02, confirmed customer 4339 GR0041/GR0653):
        // was joining target_ccm.id = target_io.master_id directly -- but
        // invoice_outstanding.master_id for a Receipt row is actually
        // cheque_collection_group_customer.id, NOT cheque_collection_master
        // .id (confirmed via runReceiptVsApplied's own join above, and
        // directly: GR0041's io.master_id=149 is cheque_collection_master
        // .cheque_receipt_id, while cheque_collection_master.id=148 is its
        // real master row). This inner join on the wrong key meant the
        // check could only match by coincidence (a real
        // cheque_collection_master.id sharing GR0041's master_id value) or,
        // far more commonly, matched NOTHING at all -- exactly why running
        // this against the very case its own docblock says it was built
        // for ("CONFIRMED customer 4339, GR0041/GR0653") reported zero
        // rows. Fixed to the same proven-correct linkage as
        // runReceiptVsApplied, including its same positive invoice_no
        // confirmation to guard against the id-collision this file has
        // already documented once before (RV0193 case).
        $webRows = DB::table('cheque_collection_detail as ccd')
            ->join('invoice_outstanding as target_io', 'target_io.id', '=', 'ccd.invoice_id')
            ->join('cheque_collection_master as target_ccm', 'target_ccm.cheque_receipt_id', '=', 'target_io.master_id')
            ->join('cheque_collection_group_customer as target_gcc', 'target_gcc.id', '=', 'target_ccm.cheque_receipt_id')
            ->whereColumn('target_io.invoice_no', 'target_gcc.invoice_no')
            ->where('target_io.invoice_type', 'Receipt')
            ->whereNull('ccd.deleted_at')
            ->when($storeId > 0, fn($q) => $q->where('ccd.store_id', $storeId))
            ->when($customerId, fn($q) => $q->where('ccd.customer_id', $customerId))
            // Excludes a receipt's detail row referencing ITS OWN Receipt
            // row, if that pattern ever legitimately occurs -- only flags
            // when the funding master is genuinely DIFFERENT from the
            // target receipt's own master (compare real master ids, not
            // the funding row's master_id against the target's raw
            // master_id, which is a different id-space entirely per the
            // fix above).
            ->whereColumn('ccd.cheque_collection_master_id', '!=', 'target_ccm.id')
            ->select(
                'ccd.id as detail_id', 'ccd.cheque_collection_master_id as funding_master_id',
                'ccd.invoice_id as target_invoice_outstanding_id', 'target_io.invoice_no as target_receipt_voucher',
                'ccd.amount', 'target_io.amount as target_receipt_amount', 'target_io.paid as target_receipt_paid',
                'ccd.store_id'
            )
            ->get();

        $this->renderAllocationTable('Web: another receipt allocated against this receipt\'s own row', $webRows,
            ['detail_id', 'funding_master_id', 'target_invoice_outstanding_id', 'target_receipt_voucher', 'amount', 'target_receipt_amount', 'target_receipt_paid', 'store_id']);

        // NEW CHECK: a receipt being targeted by another receipt is
        // ALLOWED (confirmed) -- but the combined total across BOTH roles
        // (what it funded out to real invoices, AS WELL AS what it
        // received as a target from elsewhere) must not exceed its own
        // real capacity (master.amount - master.round_off). Each role
        // alone can look perfectly fine in isolation -- as GR0041 did,
        // funder-side matching its capacity exactly -- while the combined
        // total silently exceeds it. This is the AR-side mirror of
        // RebuildSupplierAllocations/AccountsPaymentsController's
        // combined funder+target paid formula for Payment rows
        // (confirmed on PM1350) -- same root cause, same fix shape.
        if ($webRows->isNotEmpty()) {
            // Re-derive the actual TARGETED masters (the receipt being
            // swept INTO, not the one doing the sweeping) directly from
            // $webRows' own target_invoice_outstanding_id, joined back to
            // its real master -- clearer than reusing $webRows'
            // funding_master_id (that's the OTHER side).
            $targetedMasters = DB::table('invoice_outstanding as io')
                ->join('cheque_collection_master as ccm', 'ccm.cheque_receipt_id', '=', 'io.master_id')
                ->join('cheque_collection_group_customer as gcc', 'gcc.id', '=', 'ccm.cheque_receipt_id')
                ->whereColumn('io.invoice_no', 'gcc.invoice_no')
                ->whereIn('io.id', $webRows->pluck('target_invoice_outstanding_id')->unique())
                ->select('io.id as io_id', 'ccm.id as ccm_id', 'ccm.amount as master_amount', 'ccm.round_off')
                ->get()
                ->keyBy('io_id');

            $overAllocated = collect();
            foreach ($targetedMasters as $ioId => $m) {
                $funderTotal = (float) DB::table('cheque_collection_detail')
                    ->where('cheque_collection_master_id', $m->ccm_id)
                    ->whereNull('deleted_at')
                    ->sum(DB::raw('ABS(amount)'));
                $targetTotal = (float) $webRows->where('target_invoice_outstanding_id', $ioId)
                    ->sum(fn($r) => abs((float) $r->amount));
                $combined = round($funderTotal + $targetTotal, 2);
                $capacity = round((float) $m->master_amount - (float) $m->round_off, 2);
                if ($combined > $capacity + 0.01) {
                    $overAllocated->push((object) [
                        'io_id' => $ioId, 'ccm_id' => $m->ccm_id,
                        'funder_total' => $funderTotal, 'target_total' => $targetTotal,
                        'combined' => $combined, 'capacity' => $capacity,
                        'over_by' => round($combined - $capacity, 2),
                    ]);
                }
            }

            if ($overAllocated->isNotEmpty()) {
                $this->warn("Receipts OVER-ALLOCATED when funder + target roles are combined -- {$overAllocated->count()} row(s):");
                $this->table(
                    ['io.id', 'ccm.id', 'funder_total (funded out)', 'target_total (received as target)', 'combined', 'real capacity', 'over_by'],
                    $overAllocated->map(fn($r) => [
                        $r->io_id, $r->ccm_id, number_format($r->funder_total, 2), number_format($r->target_total, 2),
                        number_format($r->combined, 2), number_format($r->capacity, 2), number_format($r->over_by, 2),
                    ])
                );
                $this->line('  -> each role individually may look correct (as GR0041\'s funder-side did, matching');
                $this->line('     --receipt-vs-applied exactly) -- the over-allocation only appears when BOTH');
                $this->line('     roles are summed together against the receipt\'s real capacity.');
            } else {
                $this->info('No combined funder+target over-allocation found among the receipt-to-receipt cases above.');
            }
        }

        // App/van path: sales_payment_collection targeting another
        // receipt's own invoice_outstanding row. master_id here links
        // directly to payment_collection_master.id (no cheque_receipt_id
        // indirection, per the app-path convention already established
        // elsewhere in this file) -- excludes the known non-standard
        // master_id collection_types (Advance Allocation, PartyOffset),
        // same reasoning as everywhere else those appear.
        $appRows = DB::table('sales_payment_collection as pc')
            ->join('invoice_outstanding as target_io', 'target_io.id', '=', 'pc.invoice_outstanding_id')
            ->join('payment_collection_master as target_pcm', 'target_pcm.id', '=', 'target_io.master_id')
            ->where('target_io.invoice_type', 'Receipt')
            ->whereNull('pc.deleted_at')
            ->where(fn($q) => $q->whereNull('pc.collection_type')->orWhereNotIn('pc.collection_type', ['Advance Allocation', 'PartyOffset']))
            ->when($storeId > 0, fn($q) => $q->where('pc.store_id', $storeId))
            ->when($customerId, fn($q) => $q->where('pc.customer_id', $customerId))
            ->whereColumn('pc.master_id', '!=', 'target_io.master_id')
            ->select(
                'pc.id as detail_id', 'pc.master_id as funding_master_id',
                'pc.invoice_outstanding_id as target_invoice_outstanding_id', 'target_io.invoice_no as target_receipt_voucher',
                'pc.amount', 'target_io.amount as target_receipt_amount', 'target_io.paid as target_receipt_paid',
                'pc.store_id'
            )
            ->get();

        $this->renderAllocationTable('App/Van: another receipt allocated against this receipt\'s own row', $appRows,
            ['detail_id', 'funding_master_id', 'target_invoice_outstanding_id', 'target_receipt_voucher', 'amount', 'target_receipt_amount', 'target_receipt_paid', 'store_id']);

        $total = $webRows->count() + $appRows->count();
        $this->info("Total receipt-to-receipt allocations found: {$total}" . ($total > 0 ? ' -- needs manual review, see note above.' : ''));
        $this->line('');
    }

    private function renderAllocationTable($label, $rows, $columns)
    {
        $this->info("--- {$label} ---");
        if ($rows->isEmpty()) {
            $this->info('None found.');
            $this->line('');
            return;
        }

        // ✅ CONFIRMED FIX (2026-08-26): this is shared by callers that can
        // span ALL stores at once (runCancelledWithAllocation/
        // runStaleAllocationDetails when --store_id is omitted), and every
        // row here already carries its own store_id column -- so a single
        // hardcoded precision (or even one precision for the whole table)
        // would be wrong whenever rows from different stores with
        // different decimal setups appear together. Looked up per row
        // instead, using the memoized getStoreDecimals() so repeated rows
        // from the same store don't re-query.
        $this->table($columns, $rows->map(function ($r) use ($columns) {
            $rowDecimals = isset($r->store_id) ? $this->getStoreDecimals($r->store_id) : 2;
            return collect($columns)->map(function ($col) use ($r, $rowDecimals) {
                $val = $r->{$col} ?? null;
                return is_numeric($val) && str_contains($col, 'amount') ? number_format((float) $val, $rowDecimals) : $val;
            })->all();
        })->all());
        $this->line('');
    }

    /**
     * ✅ CONFIRMED FIX (2026-08-05): finds allocation detail rows whose
     * master is reversed/cancelled (status=0) but the detail row itself
     * was never marked deleted_at -- confirmed in production
     * (sales_payment_collection.id=19955, RV0180/SI0392, discovered
     * because the user directly inspected the raw table and reasonably
     * assumed a live-looking row meant a live allocation).
     *
     * PaymentCollectionReportController::reverseAllocationsForReceipt()
     * now soft-deletes these the moment a receipt is reversed, so this
     * cannot recur for anything reversed AFTER that fix -- this command
     * exists purely to find and (optionally) correct historical rows from
     * before it existed.
     */
    private function runStaleAllocationDetails($storeId, $customerId = null)
    {
        $this->info('--- STALE ALLOCATION DETAILS (master reversed/cancelled, detail row not marked) ---');
        $this->info($storeId > 0 ? "Store: {$storeId}" : 'All stores');
        // ✅ CONFIRMED FIX (2026-08-05): this had no customer_id parameter
        // at all -- confirmed in production that running the consolidated
        // "run all" mode scoped to one customer still dumped all 124 stale
        // rows for the ENTIRE STORE in this section, ignoring the
        // --customer_id filter every other check in the same run correctly
        // respected.
        if ($customerId) {
            $this->info("Customer: {$customerId}");
        }
        $apply = (bool) $this->option('apply-stale-fix');
        $this->line('');

        // Path 1: app/van -- sales_payment_collection, master =
        // payment_collection_master.id (regular, non-advance,
        // non-PartyOffset rows only).
        $appRows = DB::table('sales_payment_collection as pc')
            ->join('payment_collection_master as pcm', 'pcm.id', '=', 'pc.master_id')
            ->where('pcm.status', 0)
            ->whereNull('pc.deleted_at')
            ->where(function ($q) {
                $q->whereNull('pc.collection_type')
                  ->orWhereNotIn('pc.collection_type', ['Advance Allocation', 'PartyOffset']);
            })
            ->when($storeId > 0, fn($q) => $q->where('pc.store_id', $storeId))
            ->when($customerId, fn($q) => $q->where('pc.customer_id', $customerId))
            ->select('pc.id as detail_id', 'pc.master_id', 'pc.voucher_no', 'pc.invoice_no',
                     'pc.amount', 'pc.store_id')
            ->get();

        $this->renderAllocationTable('App/Van (sales_payment_collection, regular)', $appRows,
            ['detail_id', 'master_id', 'voucher_no', 'invoice_no', 'amount', 'store_id']);

        // Path 2: web -- cheque_collection_detail, master =
        // cheque_collection_master.id.
        $webRows = DB::table('cheque_collection_detail as ccd')
            ->join('cheque_collection_master as ccm', 'ccm.id', '=', 'ccd.cheque_collection_master_id')
            ->where('ccm.status', 0)
            ->whereNull('ccd.deleted_at')
            ->when($storeId > 0, fn($q) => $q->where('ccd.store_id', $storeId))
            ->when($customerId, fn($q) => $q->where('ccd.customer_id', $customerId))
            ->select('ccd.id as detail_id', 'ccd.cheque_collection_master_id as master_id',
                     'ccd.invoive_no as invoice_no', 'ccd.amount', 'ccd.store_id')
            ->get();

        $this->renderAllocationTable('Web (cheque_collection_detail)', $webRows,
            ['detail_id', 'master_id', 'invoice_no', 'amount', 'store_id']);

        // Path 3: advance-allocation -- sales_payment_collection, master =
        // cheque_collection_group_customer.id (a DIFFERENT table's id than
        // path 1 -- same column, different meaning, per collection_type).
        $advanceRows = DB::table('sales_payment_collection as pc')
            ->join('cheque_collection_group_customer as gcc', 'gcc.id', '=', 'pc.master_id')
            ->where('gcc.status', 0)
            ->whereNull('pc.deleted_at')
            ->where('pc.collection_type', 'Advance Allocation')
            ->when($storeId > 0, fn($q) => $q->where('pc.store_id', $storeId))
            ->when($customerId, fn($q) => $q->where('pc.customer_id', $customerId))
            ->select('pc.id as detail_id', 'pc.master_id', 'pc.voucher_no', 'pc.invoice_no',
                     'pc.amount', 'pc.store_id')
            ->get();

        $this->renderAllocationTable('Advance Allocation (sales_payment_collection)', $advanceRows,
            ['detail_id', 'master_id', 'voucher_no', 'invoice_no', 'amount', 'store_id']);

        // Path 4: PartyOffset -- sales_payment_collection, master =
        // invoice_outstanding.id (the CreditNote's OWN row -- see
        // PartyOffsetController::confirm()). "Master reversed" here means
        // that CreditNote's own invoice_outstanding row was itself set to
        // status=0 (via PartyOffsetController::destroyWithReason()) without
        // this detail row getting cleaned up alongside it.
        $partyOffsetRows = DB::table('sales_payment_collection as pc')
            ->join('invoice_outstanding as creditnote_io', 'creditnote_io.id', '=', 'pc.master_id')
            ->where('creditnote_io.status', 0)
            ->whereNull('pc.deleted_at')
            ->where('pc.collection_type', 'PartyOffset')
            ->when($storeId > 0, fn($q) => $q->where('pc.store_id', $storeId))
            ->when($customerId, fn($q) => $q->where('pc.customer_id', $customerId))
            ->select('pc.id as detail_id', 'pc.master_id', 'pc.invoice_outstanding_id',
                     'pc.amount', 'pc.store_id')
            ->get();

        $this->renderAllocationTable('PartyOffset (sales_payment_collection)', $partyOffsetRows,
            ['detail_id', 'master_id', 'invoice_outstanding_id', 'amount', 'store_id']);

        $total = $appRows->count() + $webRows->count() + $advanceRows->count() + $partyOffsetRows->count();
        $this->line('');
        $this->info("Total stale row(s) found: {$total}.");

        if ($total === 0) {
            return;
        }

        if (!$apply) {
            $this->info('Read-only -- nothing written. Re-run with --apply-stale-fix to mark these deleted_at.');
            return;
        }

        $now = now();
        $updated = 0;

        if ($appRows->isNotEmpty()) {
            $updated += DB::table('sales_payment_collection')
                ->whereIn('id', $appRows->pluck('detail_id'))
                ->whereNull('deleted_at')
                ->update(['deleted_at' => $now]);
        }
        if ($webRows->isNotEmpty()) {
            $updated += DB::table('cheque_collection_detail')
                ->whereIn('id', $webRows->pluck('detail_id'))
                ->whereNull('deleted_at')
                ->update(['deleted_at' => $now]);
        }
        if ($advanceRows->isNotEmpty()) {
            $updated += DB::table('sales_payment_collection')
                ->whereIn('id', $advanceRows->pluck('detail_id'))
                ->whereNull('deleted_at')
                ->update(['deleted_at' => $now]);
        }
        if ($partyOffsetRows->isNotEmpty()) {
            $updated += DB::table('sales_payment_collection')
                ->whereIn('id', $partyOffsetRows->pluck('detail_id'))
                ->whereNull('deleted_at')
                ->update(['deleted_at' => $now]);
        }

        $this->info("Marked {$updated} row(s) as deleted_at = {$now}.");
        $this->info('Note: this only marks the detail rows -- it does NOT recalculate any invoice_outstanding.paid affected by them. Re-run the default diagnose check afterward to see whether any invoice now needs its paid corrected as a result.');
    }

    private function dumpRawAllocations($invoiceOutstandingId, $decimals = 2)
    {
        $web = DB::table('cheque_collection_detail as ccd')
            ->leftJoin('cheque_collection_master as ccm', 'ccm.id', '=', 'ccd.cheque_collection_master_id')
            ->where('ccd.invoice_id', $invoiceOutstandingId)
            ->select('ccd.id as ccd_id', 'ccd.amount', 'ccd.cheque_collection_master_id',
                     'ccm.status as master_status', 'ccd.created_at')
            ->get();

        $app = DB::table('sales_payment_collection as pc')
            ->leftJoin('payment_collection_master as pcm', 'pcm.id', '=', 'pc.master_id')
            ->where('pc.invoice_outstanding_id', $invoiceOutstandingId)
            ->select('pc.id as pc_id', 'pc.amount', 'pc.master_id',
                     'pcm.status as master_status', 'pc.created_at')
            ->get();

        if ($web->isEmpty() && $app->isEmpty()) {
            $this->line('  (no rows found in cheque_collection_detail or sales_payment_collection at all)');
            return;
        }

        if ($web->isNotEmpty()) {
            $this->line('  Web (cheque_collection_detail):');
            $this->table(
                ['ccd.id', 'amount', 'master_id', 'master.status', 'created_at'],
                $web->map(fn($r) => [
                    $r->ccd_id, number_format($r->amount, $decimals), $r->cheque_collection_master_id,
                    $r->master_status ?? 'NULL (master missing)', $r->created_at,
                ])
            );
        }

        if ($app->isNotEmpty()) {
            $this->line('  App/Advance (sales_payment_collection):');
            $this->table(
                ['pc.id', 'amount', 'master_id', 'master.status', 'created_at'],
                $app->map(fn($r) => [
                    $r->pc_id, number_format($r->amount, $decimals), $r->master_id,
                    $r->master_status ?? 'NULL (master missing)', $r->created_at,
                ])
            );
        }
    }
}
