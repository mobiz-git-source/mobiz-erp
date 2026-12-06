<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;
use App\Mobile\Models\AccountTransactionsApi;
use App\Mobile\Models\StoreSettings;
use App\Mobile\Models\APISystemCounter;
use App\Mobile\Http\Controllers\AccountTransactionApiController;
class PaymentCollectionApi extends Model
{
    protected $table = 'sales_payment_collection';
protected $fillable = [
    'master_id',
    'customer_id',
    'goods_out_id',
    'invoice_outstanding_id',
    'amount',
    'in_date',
    'in_time',
    'collection_type',
    'bank',
    'cheque_date',
    'cheque_no',
    'voucher_no',
    'invoice_date',
    'invoice_type',
    'invoice_no',
    'user_id',
    'van_id',
    'store_id',
];    use HasFactory,SoftDeletes;
    // REMOVED: protected $dateFormat = 'Y-m-d' - was truncating created_at/updated_at to date-only on save (found + fixed across the codebase 2026-08-08, see PaymentCollectionMasterApi.php)

    /**
     * Cached result of whether cheque_collection_detail has a deleted_at
     * column, so recalculateInvoicePaidFromAllocations() only checks the
     * schema once per request rather than once per invoice in the
     * allocation loop.
     */
    protected static $chequeDetailHasDeletedAt = null;

    /**
     * ✅ FIX (mirrors CustomerGroupController::recalculateInvoicePaidFromAllocations
     * on the web side): self-healing recalculation instead of incrementing
     * $Invoice->paid, which silently perpetuates drift from retried requests,
     * historical bugs, or manual DB edits.
     *
     * Sums CONFIRMED allocations from both known sources, since an invoice
     * can be paid from either the web (cheque/cash receipts) or the app
     * (van collections) against the same shared invoice_outstanding row:
     *   - cheque_collection_detail (joined to cheque_collection_master,
     *     confirmed = status 2) -- web cheque/cash receipts
     *   - sales_payment_collection (joined to payment_collection_master,
     *     confirmed = status 2) -- app/van collections. There is no separate
     *     confirmation step on the app side; status is set to 2 unconditionally
     *     at creation (see create_collection() above), so this matches.
     *
     * 'Advance Allocation' rows in sales_payment_collection reference a
     * GroupChequeCollection.id via master_id, not a payment_collection_master
     * row, so they are summed separately, unjoined.
     *
     * ✅ FIX (2026-10-04): soft-deleted allocation rows are now excluded.
     * These queries use DB::table() (query builder), NOT Eloquent, so the
     * SoftDeletes trait's automatic deleted_at scope never applied here --
     * a soft-deleted allocation was still being summed into paid. Confirmed
     * against io 3020 (SR0199, store 18): three store-16 receipts
     * (sales_payment_collection 14859/15707/18668, 4,000.000 total) were
     * wrongly linked to it and soft-deleted, but would still have been
     * counted on the next recalculation, rewriting paid from -68.41 to
     * 3,931.59.
     *
     * Call this AFTER saving the new allocation detail row for the current
     * transaction, so the sum includes it.
     */
    public static function recalculateInvoicePaidFromAllocations($invoiceOutstandingId)
    {
        if (self::$chequeDetailHasDeletedAt === null) {
            self::$chequeDetailHasDeletedAt = \Illuminate\Support\Facades\Schema::hasColumn('cheque_collection_detail', 'deleted_at');
        }

        // PERFORMANCE (2026-10-30): the five sums below used to be five separate
        // queries, and create_collection() calls this twice per allocated invoice
        // (once for the over-allocation guard, once after saving the line) -- 10
        // round-trips to the remote DB per invoice, ~2.4s for a 12-invoice receipt
        // (collection.post logged 240 queries / 5.5s). They are now ONE statement
        // made of five scalar subqueries; every filter is identical to the five
        // original queries:
        //   web_sum    cheque_collection_detail x cheque_collection_master, confirmed (status 2)
        //   app_sum    sales_payment_collection x payment_collection_master (status 2), excluding
        //              Advance Allocation / PartyOffset lines (summed separately below) and
        //              Employee receipts (invoice_outstanding_id is an emp_outstanding.id there)
        //   adv_sum    'Advance Allocation' lines
        //   po_sum     'PartyOffset' lines
        //   refund_sum live Customer Refund allocations (accounts_payment_allocation)
        $webDeletedClause = self::$chequeDetailHasDeletedAt ? ' AND ccd.deleted_at IS NULL' : '';

        $row = \DB::selectOne(
            "SELECT
                (SELECT COALESCE(SUM(ccd.amount), 0)
                   FROM cheque_collection_detail ccd
                   JOIN cheque_collection_master ccm ON ccm.id = ccd.cheque_collection_master_id
                  WHERE ccd.invoice_id = ? AND ccm.status = 2 AND ccm.deleted_at IS NULL" . $webDeletedClause . ") AS web_sum,
                (SELECT COALESCE(SUM(pc.amount), 0)
                   FROM sales_payment_collection pc
                   JOIN payment_collection_master pcm ON pcm.id = pc.master_id
                  WHERE pc.invoice_outstanding_id = ? AND pc.deleted_at IS NULL
                    AND (pc.collection_type IS NULL OR pc.collection_type NOT IN ('Advance Allocation', 'PartyOffset'))
                    AND pcm.status = 2 AND pcm.deleted_at IS NULL
                    AND (pcm.account_type IS NULL OR pcm.account_type != 'Employee')) AS app_sum,
                (SELECT COALESCE(SUM(amount), 0)
                   FROM sales_payment_collection
                  WHERE invoice_outstanding_id = ? AND collection_type = 'Advance Allocation' AND deleted_at IS NULL) AS adv_sum,
                (SELECT COALESCE(SUM(amount), 0)
                   FROM sales_payment_collection
                  WHERE invoice_outstanding_id = ? AND collection_type = 'PartyOffset' AND deleted_at IS NULL) AS po_sum,
                (SELECT COALESCE(SUM(apa.paid_amount), 0)
                   FROM accounts_payment_allocation apa
                   JOIN accounts_payment ap ON ap.id = apa.accounts_payment_id
                  WHERE apa.transaction_id = ? AND apa.deleted_at IS NULL
                    AND (apa.funding_source_type IS NULL OR apa.funding_source_type = 'accounts_payment')
                    AND ap.account_type = 'Customer' AND ap.status = 2 AND ap.deleted_at IS NULL) AS refund_sum",
            [$invoiceOutstandingId, $invoiceOutstandingId, $invoiceOutstandingId, $invoiceOutstandingId, $invoiceOutstandingId]
        );

        // Round to 6dp only to clean up PHP float noise (see the 2026-08-28 note in
        // the docblock history: no currency here needs more than 3dp, and every summed
        // value was already rounded to its own store's precision when it was saved).
        return round(
            (float) $row->web_sum + (float) $row->app_sum + (float) $row->adv_sum
            + (float) $row->po_sum + (float) $row->refund_sum,
            6
        );
    }

    public static function create_collection($request, $group_no = null)
    {

         $in_date = Carbon::now()->toDateString();
        $in_time=date('H:i:s');

        // ✅ CONFIRMED FIX (2026-08-26): this entire function previously
        // trusted the client completely -- the master's total_amount, the
        // invoice_outstanding "Receipt" row's amount/paid, AND every
        // individual sales_payment_collection row below were all taken
        // directly from the request with no cross-check against each
        // other. The app's own UI is apparently supposed to enforce
        // "allocation_amount - round_off == sum(individual amounts)"
        // before submitting, but that's a client-side constraint only --
        // trivially bypassed by any rounding difference between the
        // client's own arithmetic and the server's, a direct API call, or
        // a client bug. Confirmed in production: RV3856 saved with
        // allocation_amount=706.00, round_off=-0.640 (net 706.64), but its
        // two individual allocations summed to 706.65 -- a real, silent
        // 0.01 drift that then had to be found and fixed manually. This
        // re-derives the same sum the save loop below will actually
        // produce, using the same != 0 filter, and rejects the whole
        // request up front if it doesn't match -- before the master, the
        // Receipt row, or any allocation detail row gets written, so a
        // rejected request leaves nothing partially saved.
         // 2026-10-12: callers inside DB::transaction() (collection_post) now claim
         // the group number BEFORE opening the transaction and pass it in. Claiming
         // it here, inside their transaction, held the system_counters row lock
         // until the whole collection committed, queuing every other van's
         // collection behind it (21s lock waits, 36-49s requests, app timeouts and
         // retries). Other callers (repostReceipt) still get one claimed here.
         if ($group_no === null) {
             $group_no = APISystemCounter::next('account_transactions_group');
         }
        $requestedAmounts = $request->input('amount', []);
        $sumOfIndividualAllocations = 0;
        foreach ($requestedAmounts as $key => $amt) {
            if ($amt != 0) {
                $sumOfIndividualAllocations += (float) $amt;
            }
        }
        $expectedTotal = (float) $request->allocation_amount - (float) ($request->round_off ?? 0);

        // NEW GUARD (2026-10-21): a receipt must actually pay something. RV9320
        // (cheque 306) and RV9321 (cash 102) were saved with no invoice allocations
        // and round_off equal to the whole amount, so nothing was applied to any
        // invoice, the customer's receivable was credited 0 and the full amount
        // went to the Round Off account. The sum check above cannot catch that
        // (306 - 306 = 0 = sum of no allocations). Net receipt value = allocation_amount
        // - round_off must be non-zero. Reject before anything is written.
        if (abs($expectedTotal) < 0.0005) {
            throw new \Exception('Receipt has no amount allocated to any invoice (net amount is 0). Select the invoices being paid and enter the amounts before saving.');
        }

        // (2026-12-06) EXCESS AS ADVANCE: the app may send excess_as_advance=1 when the customer pays more than
        // the total outstanding (or has nothing outstanding). The allocations may then total LESS than the
        // amount received, never more; what is left stays open on the customer as an advance (a credit row in
        // invoice_outstanding, see below) to be used against later invoices. Same idea as the web receipt's
        // "Excess Amount" option. No round off with an advance (the excess is the customer's money).
        $excessAsAdvance = filter_var($request->input('excess_as_advance', 0), FILTER_VALIDATE_BOOLEAN);
        if ($excessAsAdvance) {
            if ((float) ($request->round_off ?? 0) != 0) {
                throw new \Exception('Round off cannot be used when the excess is kept as advance. Set round off to 0.');
            }
            if ($expectedTotal < 0) {
                throw new \Exception('An advance needs a positive amount received.');
            }
        }

        // ✅ CONFIRMED FIX (2026-08-26): decimal precision is NOT fixed at
        // 3dp -- it varies per store (some use 2dp, some 3dp). Using the
        // same store-specific lookup already established elsewhere in
        // this codebase (see CustomerGroupController's decimal handling)
        // rather than a hardcoded scale.
        $currencyDecimals = \App\Mobile\Models\Currancy::where('store_id', $request->store_id)
            ->where('is_default', 1)
            ->whereNull('deleted_at')
            ->value('no_of_decimals') ?? 2;
        $scale = (int) pow(10, $currencyDecimals);

        // ✅ Exact equality required -- no tolerance window. Both sides are
        // converted to integers at this store's own currency scale before
        // comparing, so this is a plain integer comparison rather than a
        // float comparison -- avoids rejecting a genuinely correct request
        // over PHP float-arithmetic representation noise (e.g. 0.1 + 0.2
        // landing on 0.30000000000000004 rather than exactly 0.3), while
        // still catching any actual currency-level discrepancy (like
        // RV3856's 0.01) exactly, with nothing treated as "close enough".
        $sumScaled = (int) round($sumOfIndividualAllocations * $scale);
        $expectedScaled = (int) round($expectedTotal * $scale);
        if ($excessAsAdvance && $sumScaled > $expectedScaled) {
            throw new \Exception('The allocations (' . round($sumOfIndividualAllocations, $currencyDecimals) . ') are more than the amount received ('
                . round($expectedTotal, $currencyDecimals) . '). Please recheck the amounts before saving.');
        }
        $advanceAmount = $excessAsAdvance ? round(($expectedScaled - $sumScaled) / $scale, $currencyDecimals) : 0.0;
        // (2026-12-06) an advance only when nothing is left owing: every open invoice of the customer (balance > 0)
        // must be paid in full by this receipt, i.e. the customer pays more than the total outstanding. Otherwise
        // the excess belongs on those invoices, not in an advance.
        if ($advanceAmount > 0) {
            $requestedByRow = [];
            foreach ((array) $request->input('invoice_id', []) as $k => $ioId) {
                $requestedByRow[(int) $ioId] = ($requestedByRow[(int) $ioId] ?? 0) + (float) ($requestedAmounts[$k] ?? 0);
            }
            $stillOpen = InvoiceOutstandingApi::CustomerData($request->customer_id)->where('store_id', $request->store_id)
                ->where('status', 1)->whereRaw('(amount - paid) > 0')->get(['id', 'invoice_no', 'amount', 'paid'])
                ->filter(fn ($io) => (int) round(((float) $io->amount - (float) $io->paid) * $scale) > (int) round(($requestedByRow[(int) $io->id] ?? 0) * $scale));
            if ($stillOpen->isNotEmpty()) {
                throw new \Exception('An advance can be kept only when the customer pays more than the total outstanding. Allocate the full balance of '
                    . $stillOpen->pluck('invoice_no')->take(5)->implode(', ') . ($stillOpen->count() > 5 ? ' and ' . ($stillOpen->count() - 5) . ' more' : '')
                    . ' first; only the amount left after that can be kept as advance.');
            }
        }
        if (!$excessAsAdvance && $sumScaled !== $expectedScaled) {
            throw new \Exception(
                'Receipt total does not match the sum of its allocations: '
                . 'allocation_amount (' . $request->allocation_amount . ') - round_off ('
                . ($request->round_off ?? 0) . ') = ' . round($expectedTotal, $currencyDecimals)
                . ', but the individual allocations sum to ' . round($sumOfIndividualAllocations, $currencyDecimals)
                . '. Please recheck the amounts before saving.'
            );
        }

        // NEW GUARD (2026-10-06): a receipt with a round off must have a Round Off
        // GL account (account_heads.is_round_off = 1) for its store, otherwise the
        // round off can't be posted and the GL would be out of balance. Checked
        // BEFORE anything is written, so nothing is saved; the error is written to
        // storage/logs/laravel.log and thrown back to the caller.
        $accountHeadRoundOff = null;
        $preStoreSettings = StoreSettings::where('store_id', $request->store_id)->first();
        if ($preStoreSettings && $preStoreSettings->account_posting == 'Yes' && (float) ($request->round_off ?? 0) != 0) {
            $accountHeadRoundOff = AccountHeadApi::where('store_id', $request->store_id)
                ->where('is_round_off', 1)
                ->first();
            if (!$accountHeadRoundOff) {
                $msg = 'Missing Gl Link: Round Off (no account head with is_round_off = 1 for store ' . $request->store_id . '). Receipt not saved.';
                \Log::error('PaymentCollectionApi::create_collection - ' . $msg, [
                    'store_id'    => $request->store_id,
                    'customer_id' => $request->customer_id,
                    'user_id'     => $request->user_id,
                    'van_id'      => $request->van_id,
                    'round_off'   => $request->round_off,
                    'allocation_amount' => $request->allocation_amount,
                ]);
                throw new \Exception($msg);
            }
        }

        $invoice_no =  ApiInvoiceNumber::ReturnInvoice('receipt_voucher',$request->store_id);
        $total_amount=0;
      //    foreach($request->input('goods_out_id') as $key=>$val)
      //  {
      //     if($request->input('amount')[$key]!=0){
      //           $total_amount=$total_amount+$request->input('amount')[$key];
      //     }
      //  }
            $type= $request->collection_type;
            $master = new PaymentCollectionMasterApi;
            $master->customer_id=$request->customer_id;
            $master->in_date = $in_date;
            $master->in_time=$in_time;
            $master->collection_type=$request->collection_type;;
            $master->voucher_no=$invoice_no;
            $master->user_id=$request->user_id;
            $master->van_id=$request->van_id;
            $master->store_id=$request->store_id;
            $master->total_amount=$request->allocation_amount;
            $master->status = 2;
            
           // Example: In your controller
            $master->round_off = $request->round_off ?? 0; // Default to 0 if round_off is null

            if($type=='cheque')
            {
            $master->bank=$request->bank;
            $master->cheque_no=$request->cheque_no;
            $master->cheque_date=$request->cheque_date;
            }
            else{
            $master->bank='';
            $master->cheque_no='';
            $master->cheque_date='';
            }
            $master->customer_id=$request->customer_id;
            $master->save(); 

            $amountPaid=$request->allocation_amount;
            $round_off=$request->round_off ?? 0;

            $amountInvoice = (float) $amountPaid - (float) $round_off; // ✅ CONFIRMED FIX (2026-07-30): round_off must be SUBTRACTED.
            // Verified against live data: applied_total (SUM of sales_payment_collection actually
            // posted to real invoices) always equals total_amount - round_off, exactly, across every
            // recent receipt with a nonzero round_off. A prior edit here used "+" which was backwards --
            // it caused a systematic 2x round_off drift between this Receipt row and what was actually
            // applied, on every receipt with round_off != 0, not just historical ones. Matches the
            // same convention already confirmed correct on the web-side receipt flow
            // (payment_collection_new_store / cheque_collection_store).

      // (2026-12-06) with an advance the receipt writes two rows under the same voucher: the part applied now
      // (amount = paid, closed) and the advance (amount = -advance, paid = 0, reference 'advance'), which stays
      // open in the customer's outstanding until later receipts allocate it. Its paid is then recomputed from
      // those allocations by recalculateInvoicePaidFromAllocations() like any other row. Cancelling the receipt
      // cancels both (every Receipt row of the master); it is refused once the advance has been used.
      $appliedNow = $advanceAmount > 0 ? round((float) $amountInvoice - $advanceAmount, $currencyDecimals) : (float) $amountInvoice;
      $receiptRows = [];
      if ($advanceAmount <= 0 || abs($appliedNow) >= 0.0005) $receiptRows[] = [$appliedNow, $appliedNow, '', ''];
      if ($advanceAmount > 0) $receiptRows[] = [$advanceAmount, 0, 'Advance', 'advance'];
      foreach ($receiptRows as [$rowAmount, $rowPaid, $rowNarration, $rowReference]) {
      $master_create=new InvoiceOutstandingApi;
      $master_create->customer_id=$request->customer_id;
      $master_create->master_id=$master->id;
      $master_create->invoice_no=$invoice_no;
      $master_create->invoice_date=$in_date;
      $master_create->invoice_type='Receipt';
      // $master_create->amount=-1*$request->allocation_amount;
      // $master_create->paid=-1*$request->allocation_amount;
      $master_create->amount=-1*$rowAmount;
      $master_create->paid=-1*$rowPaid;
      // Use the real van_id (same value already saved on $master above,
      // line 58) instead of hardcoding 0. This receipt was collected by
      // a specific van/route, same as a sale would be - van_id=0 here
      // was silently discarding that, unlike the payment_voucher case in
      // InvoiceOutstandingApi::create_master(), which zeroes it correctly
      // because a voucher genuinely has no van.
      $master_create->van_id=$request->van_id;
      $master_create->store_id=$request->store_id;
      $master_create->user_id=$request->user_id;
      $master_create->narration=$rowNarration;
      $master_create->reference=$rowReference;
      $master_create->transaction_status=0;
      $master_create->save();
      }


            $master =  PaymentCollectionMasterApi::find($master->id);
            // $master =  PaymentCollectionMasterApi::find(84);
            if ($master && strtolower($master->collection_type) === 'cheque') 
            {
                $bankMaster=BankMaster::where('store_id',$master->store_id)->where('is_default','Yes')->first();
                if($bankMaster){
                $bankReconciliation=new BankReconciliation;
                $bankReconciliation->master_id=$master->id;
                $bankReconciliation->payment_type='Receipt';
                $bankReconciliation->transaction_type='sales_payment_collection';
                $bankReconciliation->in_date= $master->in_date;
                $bankReconciliation->bank=$bankMaster->id ?? 0;
               $bankReconciliation->cheque_date = 
    $master->cheque_date 
        ? Carbon::parse($master->cheque_date)->format('Y-m-d') 
        : null;
                $bankReconciliation->cheque_no=$master->cheque_no;
                $bankReconciliation->reference_no=$master->voucher_no;
                $bankReconciliation->amount=$master->total_amount;
                $bankReconciliation->party_id=$master->customer_id;
                $bankReconciliation->party_table='customers';
                $bankReconciliation->store_id = $master->store_id ?? 0;
                $bankReconciliation->user_id = $master->user_id ?? 0;
                $bankReconciliation->mode_of_payment=$master->collection_type;
                $bankReconciliation->from_id= $master->customer_id;
                $bankReconciliation->from_type='Customer';


                $bankReconciliation->save();
                }
            }
         
            // Account Posting (respects store_settings.account_posting, same convention as GoodsOutApi/BankReconciliationApiController)
            $storeSettings = StoreSettings::where('store_id', $master->store_id)->first();
            if ($storeSettings && $storeSettings->account_posting == 'Yes') {
                // (2026-11-18) phase 2: the shared receipt posting (App\Services\ReceiptPosting), the same one the ERP's
                // receipt repost uses. Every account is checked first: nothing is saved when one is missing (the copy below
                // skipped the leg). Switched by MOBILE_SHARED_RECEIPT_POSTING.
                if (config('mobile.shared_receipt_posting')) {
                    \App\Services\ReceiptPosting::post(PaymentCollectionMasterApi::find($master->id), $group_no, ['user_id' => $master->user_id]);
                } else {

                // group no
              
                // $accountHeadRoundOff was looked up and validated at the top of this function.

                if($accountHeadRoundOff) {
                    $roundOff = abs($request->round_off);

                    if($request->round_off > 0) {
                        // ✅ CONFIRMED FIX (2026-07-30): Positive round-off: CREDIT the Round Off account.
                        // Previous code posted $roundOff in the DEBIT argument slot despite this comment --
                        // verified against account_transactions for a live receipt (RV0175) that this was
                        // backwards. Swapped to null (debit), $roundOff (credit) to match the comment's
                        // stated (and correct) intent.
                        AccountTransactionsApi::saveaccount(
                            $group_no,
                            $master->voucher_no,
                            $master->in_date,
                            $accountHeadRoundOff->id,
                            $master->id,
                            null,
                            'PaymentCollection',
                            null,  // No Debit
                            $roundOff,  // Credit
                            'PaymentCollection'.$master->invoice_no,
                            $master->store_id,
                            $master->user_id
                        );
                    }

                    if($request->round_off < 0) {
                        // ✅ CONFIRMED FIX (2026-07-30): negative round-off: DEBIT the Round Off account.
                        // Previous code posted $roundOff in the CREDIT argument slot despite this comment --
                        // same swapped-argument bug as the branch above. Swapped to $roundOff (debit),
                        // null (credit) to match the comment's stated (and correct) intent.
                        AccountTransactionsApi::saveaccount(
                            $group_no,
                            $master->voucher_no,
                            $master->in_date,
                            $accountHeadRoundOff->id,
                            $master->id,
                            null,
                            'PaymentCollection',

                            $roundOff, // Debit
                            null, // No Credit
                            'PaymentCollection'.$master->invoice_no,
                            $master->store_id,
                            $master->user_id
                        );
                    }
                }

                //  Cash
                if ($master->collection_type === 'Cash')
                {
                // DR
                $user=User::find($master->user_id);
                if ($user) {
                AccountTransactionsApi::saveaccount($group_no,$master->voucher_no, $master->in_date, $user->gl_id, $master->id, null, 'PaymentCollection', $master->total_amount, null,'PaymentCollection'.$master->voucher_no,$master->store_id,$master->user_id);
                }
                // CR
                $customer=Customer::find($master->customer_id);
                if ($customer) {
                AccountTransactionsApi::saveaccount($group_no,$master->voucher_no, $master->in_date, $customer->receivable_gl_id, $master->id, null, 'PaymentCollection', null,$master->total_amount - $request->round_off /* ✅ CONFIRMED FIX (2026-07-30): subtract, not add. The earlier '+' was compensating for the round-off account being posted to the WRONG SIDE (see the two branches above, now corrected) -- with both bugs live together the trial balance happened to still sum to zero, which is why '+' looked correct in isolation. With the round-off posting sides now fixed, '-' is what keeps DR=CR AND matches the real amount actually applied to invoice_outstanding/sales_payment_collection. Verified against RV0175, RV0286, RV0287. */,'PaymentCollection'.$master->voucher_no,$master->store_id,$master->user_id);

                }
                }

                //  Bank
                if ($master && strtolower($master->collection_type) === 'cheque')
                {
                // DR
                // (2026-11-18) PDC Receivable = the account ticked "PDC receivable" in the COA (was sub_type)
                $accountHead=AccountHeadApi::where('store_id',$master->store_id)->where('is_pdc_receivable', 1)->whereNull('deleted_at')->first();
                if(!$accountHead)
                {
                    throw new \Exception('GL Link Not Found: PDC Receivable (tick "PDC receivable" on the account in the chart of accounts). Nothing was saved.');
                }
                if($accountHead)
                {
                AccountTransactionsApi::saveaccount($group_no,$master->voucher_no, $master->in_date, $accountHead->id, $master->id, null, 'PaymentCollection', $master->total_amount, null,'PaymentCollection'.$master->voucher_no,$master->store_id,$master->user_id);
                }
                // CR
                $customer=Customer::find($request->customer_id);
                if ($customer) {
                AccountTransactionsApi::saveaccount($group_no,$master->voucher_no, $master->in_date, $customer->receivable_gl_id, $master->id, null, 'PaymentCollection', null,$master->total_amount - $request->round_off /* ✅ CONFIRMED FIX (2026-07-30): subtract, not add. The earlier '+' was compensating for the round-off account being posted to the WRONG SIDE (see the two branches above, now corrected) -- with both bugs live together the trial balance happened to still sum to zero, which is why '+' looked correct in isolation. With the round-off posting sides now fixed, '-' is what keeps DR=CR AND matches the real amount actually applied to invoice_outstanding/sales_payment_collection. Verified against RV0175, RV0286, RV0287. */,'PaymentCollection'.$master->voucher_no,$master->store_id,$master->user_id);
                }

                }

            } // end of the app's own posting (MOBILE_SHARED_RECEIPT_POSTING off)
            } // end account_posting check



             $masterdata=PaymentCollectionMasterApi::find($master->id);
             $receipt_integration=ReceiptIntegration::create_master($masterdata);
            
       foreach((array) $request->input('goods_out_id', []) as $key=>$val)
       {
          if($request->input('amount')[$key]!=0){
            $type= $request->collection_type;
            $invoice_type=$request->input('invoice_type')[$key];
            $invoice_id=$request->input('invoice_id')[$key];

            // NEW GUARD (2026-09-09, confirmed live over-allocation:
            // RV7326 applied 170.500 against RF24901, which only had
            // 170.420 remaining -- 0.080 over). This loop had no check
            // at all against each invoice's own remaining balance before
            // writing the allocation. Uses recalculateInvoicePaidFromAllocations()
            // -- the same trusted, funding-aware recompute already used
            // just below this loop after each save, rather than trusting
            // $Invoice->paid directly, which could itself be stale if
            // anything else ever wrote to it outside this recompute path.
            // Checked once per row, immediately before that row's own
            // write -- each invoice is independent within this loop, so
            // no cross-row snapshot ordering issue like the aggregate
            // guard in AccountsPaymentsController.php needed.
            $invoiceForGuard = InvoiceOutstandingApi::find($invoice_id);
            if ($invoiceForGuard) {
                // NEW GUARD (2026-09-09): reject allocating against an
                // already-cancelled invoice. Same status convention used
                // throughout this codebase (status=1 active, status=0
                // cancelled) -- confirmed relevant here since RF24901
                // (the same invoice the over-allocation guard below was
                // built for) showed status=0 at the time RV7326 was
                // allocated against it.
                if ((int) $invoiceForGuard->status !== 1) {
                    throw new \Exception(
                        "Cannot allocate against invoice " . ($invoiceForGuard->invoice_no ?? $invoice_id) .
                        " -- it is not active (status=" . $invoiceForGuard->status . ")."
                    );
                }

                // NEW GUARD (2026-10-04): an allocation must have the same
                // sign as the invoice it pays -- positive against a sale,
                // negative against a return/voucher. The app was sending
                // small NEGATIVE lines against already-paid sales invoices
                // to make a receipt's lines add up to its total (cents of
                // rounding), which silently un-paid those invoices
                // (confirmed: RV3890 -0.42 on RF0057, RV2473, RV2535,
                // RV3942 and others in store 18). Rounding belongs in
                // round_off, not in a line against an invoice.
                $requestedSigned = (float) $request->input('amount')[$key];
                if ((float) $invoiceForGuard->amount != 0
                    && (((float) $invoiceForGuard->amount > 0) !== ($requestedSigned > 0))) {
                    throw new \Exception(
                        "Allocation of " . $requestedSigned . " against invoice " .
                        ($invoiceForGuard->invoice_no ?? $invoice_id) .
                        " has the wrong sign for that invoice. Put rounding differences in round off instead."
                    );
                }

                // Same value as $currencyDecimals looked up once at the top of this
                // function -- no need to query it again for every allocated invoice.
                $currencyDecimalsForGuard = $currencyDecimals;
                $currentPaid = self::recalculateInvoicePaidFromAllocations($invoice_id);
                $remaining = abs((float) $invoiceForGuard->amount - $currentPaid);
                $requestedAmount = abs((float) $request->input('amount')[$key]);
                $remainingRounded = round($remaining, $currencyDecimalsForGuard);
                $requestedRounded = round($requestedAmount, $currencyDecimalsForGuard);
                $guardTolerance = pow(10, -$currencyDecimalsForGuard);
                if ($requestedRounded > $remainingRounded + $guardTolerance) {
                    throw new \Exception(
                        "Allocation of " . number_format($requestedRounded, $currencyDecimalsForGuard) .
                        " against invoice " . ($invoiceForGuard->invoice_no ?? $invoice_id) .
                        " exceeds its remaining balance of " . number_format($remainingRounded, $currencyDecimalsForGuard) . "."
                    );
                }
            }

            $detail = new self;
            $detail->master_id=$master->id;
            $detail->goods_out_id=$val;
            $detail->invoice_outstanding_id=$invoice_id;
            $detail->customer_id=$request->customer_id;
            $detail->amount=$request->input('amount')[$key];
            $detail->in_date = $in_date;
            $detail->in_time=$in_time;
            $detail->collection_type=$request->collection_type;;
            $detail->voucher_no=$invoice_no;
            $detail->user_id=$request->user_id;
            $detail->van_id=$request->van_id;
            $detail->store_id=$request->store_id;
            if($type=='cheque')
            {
            $detail->bank=$request->bank;
            $detail->cheque_no=$request->cheque_no;
            $detail->cheque_date=$request->cheque_date;
            }
            else{
            $detail->bank='';
            $detail->cheque_no='';
            $detail->cheque_date='';
            }
            $detail->customer_id=$request->customer_id;
            $detail->invoice_type=$invoice_type;
            $detail->invoice_no=$request->input('invoice_no')[$key];
            $detail->invoice_date=$request->input('invoice_date')[$key];
            $detail->save();
            // Reuse the row loaded for the guard above (nothing has touched the invoice
            // row since: only the allocation line was inserted); fall back to a fresh
            // load if the guard found no row.
            $Invoice = $invoiceForGuard ?: InvoiceOutstandingApi::find($invoice_id);
            $Invoice->paid = self::recalculateInvoicePaidFromAllocations($invoice_id);
            $Invoice->save();
         //    if($invoice_type=='sales'){
         //    $GoodsOut=GoodsOutApi::find($val);
         //    $GoodsOut->receipt=$GoodsOut->receipt+$detail->amount;
         //    $GoodsOut->save();
         //    }
         //    if($invoice_type=='salesreturn'){
         //   $GoodsOut=GoodsOutReturnApi::find($val);
         //   $GoodsOut->receipt=$GoodsOut->receipt+$detail->amount;
         //   $GoodsOut->save();
         //       }

         if($invoice_type == 'sales') {
            $GoodsOut = GoodsOutApi::find($val);
            if($GoodsOut) {
                $GoodsOut->receipt = $GoodsOut->receipt + $detail->amount;
                $GoodsOut->save();
            }
        }
        
        if($invoice_type == 'salesreturn') {
            $GoodsOut = GoodsOutReturnApi::find($val);
            if($GoodsOut) {
                $GoodsOut->receipt = $GoodsOut->receipt + $detail->amount;
                $GoodsOut->save();
            }
        }
           if($invoice_type=='payment_voucher'){
        
          $payment=PaymentVoucher::find($val);
          if($payment) {
          $payment->paid_amount=$payment->paid_amount+$detail->amount;
          $payment->save();
            }
          }
          ReceiptIntegrationDetail::create_detail($receipt_integration,$detail);
     }
           
       }
        ApiInvoiceNumber::updateinvoiceNumber('receipt_voucher',$request->store_id);
           //update Account Transaction  
    

        // $request['store_id']=Auth::user()->store_id;
        // self::create($request->all());
    }
   
    // public function detail(){
    //     return $this->hasMany('App\Mobile\Models\GoodsOutDetailApi','goods_out_id')
    //       ->join('products','products.id','=','goods_out_detail.item_id')
    //       ->join('units','units.id','=','goods_out_detail.unit')
    //       ->join('product_type','product_type.id','=','goods_out_detail.product_type')
    //       ->join('taxes','taxes.id','=','products.tax_id')->select('goods_out_detail.*','products.*','units.name as unit','taxes.percentage','product_type.name as product_type');
         
    //  }
     public function customer(){
       
       return $this->hasMany('App\Mobile\Models\Customer','id','customer_id');
    }
      public function sales(){
       
       return $this->hasMany('App\Mobile\Models\GoodsOut','id','goods_out_id')->select(['invoice_no']);
    }
         public function scopeCustomerData($query,$customer)
    {
         return $query->where('customer_id',$customer);
    }
    public function scopeStore($query,$store)
    {
         return $query->where('store_id',$store);
    }
    public function scopeVan($query,$van)
    {
         return $query->where('van_id',$van);
    }
    public function van(){
        
     return $this->hasMany(Van::class,'id','van_id');
  }

  public function user(){
     
     return $this->hasMany(User::class,'id','user_id');
  }
 public function scopeIntwodate($query,$from_date,$to_date)
   {
        return $query->where(function($query)use ($from_date,$to_date) {
                           if ($from_date && $to_date) {
                               $query->whereBetween('in_date', [$from_date, $to_date]);
                           }
                            });
   } 
// ----------------------------repost---------------------------
public function showRepostReceipts()
{
    $store_id = auth()->user()->store_id; // current store
    // 1. Get all active FYs for this store
    $activeFys = \App\Mobile\Models\FinancialYear::where('store_id', $store_id)
        ->where('status', 'Active')
        ->get();

    // 2. Collect receipts within active FYs
    $receipts = \App\Mobile\Models\PaymentCollectionMasterApi::where('status', 2) // unposted
        ->where(function($query) use ($activeFys) {
            foreach ($activeFys as $fy) {
                $query->orWhereBetween('in_date', [$fy->start_date, $fy->end_date]);
            }
        })
        ->orderBy('in_date', 'desc')
        ->get();

    // return view('receipts.repost', compact('receipts', 'activeFys'));
    return view('receipts.repost', [    'appReceipts' => $receipts,    'activeFYs' => $activeFys]);
}
public function repostReceipt($id)
{
    $receipt = \App\Mobile\Models\PaymentCollectionMasterApi::findOrFail($id);

    // Call the existing create_collection logic (from API) but only post accounts
    $request = new \Illuminate\Http\Request();
    $request->replace([
        'store_id' => $receipt->store_id,
        'user_id' => $receipt->user_id,
        'customer_id' => $receipt->customer_id,
        'van_id' => $receipt->van_id,
        'collection_type' => $receipt->collection_type,
        'allocation_amount' => $receipt->total_amount,
        'round_off' => $receipt->round_off ?? 0,
        'goods_out_id' => $receipt->paymentCollection->pluck('goods_out_id')->toArray(),
        'invoice_id' => $receipt->paymentCollection->pluck('invoice_outstanding_id')->toArray(),
        'invoice_no' => $receipt->paymentCollection->pluck('invoice_no')->toArray(),
        'invoice_type' => $receipt->paymentCollection->pluck('invoice_type')->toArray(),
        'invoice_date' => $receipt->paymentCollection->pluck('invoice_date')->toArray(),
        'amount' => $receipt->paymentCollection->pluck('amount')->toArray(),
        'bank' => $receipt->bank,
        'cheque_no' => $receipt->cheque_no,
        'cheque_date' => $receipt->cheque_date,
    ]);

    // Use the PaymentCollection model to repost accounts
    \App\Mobile\Models\PaymentCollectionApi::create_collection($request);

    // Mark as posted
    $receipt->status = 1; // posted
    $receipt->save();

    return redirect()->back()->with('success', 'Receipt reposted successfully.');
}
}
