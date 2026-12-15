<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;
use App\Mobile\Models\AccountTransactionsApi;
use App\Mobile\Http\Controllers\AccountTransactionApiController;
use App\Mobile\Models\APISystemCounter;    
use Illuminate\Support\Facades\DB;


class GoodsOutReturnApi extends Model
{
    use \App\Support\HasDiscountInfo;   // (2026-11-20) discount_info in every reply: same rule as the web
    protected $table = 'goods_out_return';
  protected $fillable = [
        'id', 'customer_id', 'bill_mode', 'in_date', 'in_time', 
        'invoice_no', 'delivery_no', 'other_charge', 'discount', 
        'round_off', 'total', 'total_tax', 'grand_total', 'receipt', 
        'balance', 'order_type', 'if_vat', 'van_id', 'user_id', 
        'store_id', 'status', 'discount_amount', 'discount_type'
    ];     use HasFactory, SoftDeletes;

    // REMOVED: protected $dateFormat = 'Y-m-d'
    // This was stripping the time from created_at/updated_at, producing
    // '2026-05-23 00:00:00'. Eloquent's default 'Y-m-d H:i:s' is correct.

 public static function create_van_sales_return($request)
{
    try {
          $group_no = APISystemCounter::next('account_transactions_group');

        \DB::beginTransaction();

        // ------------------------------------------------------------
        // IDEMPOTENCY GUARD - stops duplicate submits (network retry,
        // double-tap) from creating duplicate sales-return invoices.
        // Same pattern as GoodsOutController's invoice_reversal()/
        // cancel_confirm() - the van app is expected to generate one
        // token per return attempt and resend the same token on retry.
        // ------------------------------------------------------------
        $idempotencyToken = $request->input('idempotency_token');
        if ($idempotencyToken) {
            $inserted = DB::table('idempotency_tokens')->insertOrIgnore([
                'token'      => $idempotencyToken,
                'form_type'  => 'sales_return',
                'store_id'   => $request->store_id,
                'user_id'    => $request->user_id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($inserted === 0) {
                // Token already exists -> this exact submission already
                // went through (or is currently in flight).
                $existing = DB::table('idempotency_tokens')->where('token', $idempotencyToken)->first();
                throw new \App\Exceptions\DuplicateSubmissionException(
                    $existing && $existing->result_invoice_no
                        ? 'This return was already submitted (invoice: ' . $existing->result_invoice_no . ').'
                        : 'This return is already being processed.'
                );
            }
        } else {
            // ------------------------------------------------------------
            // FALLBACK: the van app does not currently send an
            // idempotency_token on returns (confirmed 2026-09-17), so the
            // guard above is a no-op for every real submission today.
            // Until the client is updated to send one (the preferred,
            // reliable fix - see block above), detect duplicates
            // server-side by hashing the return's actual content. An
            // identical payload (same store/van/customer/items/units/
            // quantities/total) arriving again within a short window is
            // almost certainly a network retry or double-tap of the same
            // attempt, not a second genuine return.
            //
            // Window is intentionally short (30s): a real duplicate
            // return placed later (a customer genuinely returns the same
            // basket again tomorrow) must NOT be blocked, so this only
            // catches retries that land close together in time. This is
            // strictly weaker than a real client-generated token -
            // remove this branch once the app sends idempotency_token.
            $contentHash = hash('sha256', json_encode([
                'store_id'    => $request->store_id,
                'van_id'      => $request->van_id,
                'customer_id' => $request->customer_id,
                'item_id'     => $request->input('item_id'),
                'unit'        => $request->input('unit'),
                'quantity'    => $request->input('quantity'),
                'grand_total' => $request->input('grand_total'),
            ]));

            $duplicateWindowSeconds = 30;
            $recentMatch = DB::table('idempotency_tokens')
                ->where('token', $contentHash)
                ->where('form_type', 'sales_return_content_hash')
                ->where('created_at', '>=', now()->subSeconds((float) ($duplicateWindowSeconds)))
                ->first();

            if ($recentMatch) {
                throw new \App\Exceptions\DuplicateSubmissionException(
                    $recentMatch->result_invoice_no
                        ? 'This return was already submitted seconds ago (invoice: ' . $recentMatch->result_invoice_no . ').'
                        : 'This return is already being processed.'
                );
            }

            // Reuse the same hash "slot" across attempts outside the
            // window (insertOrIgnore + refresh on conflict), rather than
            // inserting a fresh row every time - the same content hash
            // recurring next week should NOT permanently collide with a
            // unique-token constraint.
            $inserted = DB::table('idempotency_tokens')->insertOrIgnore([
                'token'      => $contentHash,
                'form_type'  => 'sales_return_content_hash',
                'store_id'   => $request->store_id,
                'user_id'    => $request->user_id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($inserted === 0) {
                // Row exists from an earlier, now-expired attempt with
                // identical content - refresh it for this new attempt.
                DB::table('idempotency_tokens')
                    ->where('token', $contentHash)
                    ->where('form_type', 'sales_return_content_hash')
                    ->update([
                        'store_id'   => $request->store_id,
                        'user_id'    => $request->user_id,
                        'created_at' => now(),
                        'updated_at' => now(),
                        'result_invoice_no' => null,
                    ]);
            }

            // Reuse $idempotencyToken as the lookup key for the
            // result-invoice-number update below, same as the
            // client-token path.
            $idempotencyToken = $contentHash;
        }

        $now = Carbon::now(); // single source of truth for all timestamps this transaction
        
        // Validate customer exists
        $customer = Customer::find($request->customer_id);
        if (!$customer) {
            throw new \Exception('Customer not found with ID: ' . $request->customer_id);
        }
        
        // Validate store exists
        $store = Store::find($request->store_id);
        if (!$store) {
            throw new \Exception('Store not found with ID: ' . $request->store_id);
        }
        
        // Prepare request data
        $request['in_date'] = $now->toDateString();
        $request['in_time'] = $now->toTimeString();
        $invoice_no = ApiInvoiceNumber::ReturnInvoice('sales_return', $request->store_id);
        $request['invoice_no'] = $invoice_no;

        if ($idempotencyToken) {
            DB::table('idempotency_tokens')->where('token', $idempotencyToken)
                ->update(['result_invoice_no' => $invoice_no, 'updated_at' => now()]);
        }

        $request['status'] = 1;
        $request['bill_mode'] = $customer->payment_terms;
        // (2026-12-15) The app sends discount_type 'percentage' / 'amount', but every return screen, the allocator
        // and the posting read it as 1 / 0. Stored as sent, (int) 'percentage' is 0, so a 10% discount was taken as
        // 10.00 and round_off swallowed the difference (SR5818: 10% of 36.25, round off 6.37). Store 1 / 0.
        $request['discount_type'] = \App\Support\Discount::isPercentType($request->discount_type) ? 1 : 0;
        
        // Create master record
        $master = self::create($request->all());
        
        // Check if master was created successfully
        if (!$master || !$master->id) {
            throw new \Exception('Failed to create sales return master record');
        }
        
        // Reload master to get all attributes
        $master = self::find($master->id);
        if (!$master) {
            throw new \Exception('Failed to retrieve created sales return record');
        }
        
        // ----------------------------------------------------------------
        // ✅ FIX: reconcile header totals server-side, store-aware
        // ----------------------------------------------------------------
        // total, total_tax, grand_total, discount, and round_off all arrive
        // independently from the frontend via the mass-assignment above
        // (self::create($request->all())), with no cross-check that they
        // actually agree. round_off exists precisely to absorb any residual
        // gap, but it was only ever set to whatever the frontend happened
        // to send, not derived from the other figures. Recompute it here so
        // the header is internally self-consistent
        // (total - discount + total_tax + round_off = grand_total) before
        // anything downstream reads it.
        //
        // IMPORTANT: discount must be part of this equation. It was
        // previously left out (reconciledRoundOff = grandTotal - (total +
        // totalTax)), which silently folded the entire discount amount into
        // round_off - e.g. total=29.00, discount=5.00, total_tax=1.20,
        // grand_total=15.20 (a genuinely correct submission, since
        // 29 - 5 + 1.2 - 10 = 15.20) was getting its round_off rewritten
        // from the user's real entry of -10.00 to -15.00, because the old
        // formula attributed the discount's -5.00 effect to round_off
        // instead. See SR0096 for the exact numbers that surfaced this.
        //
        // No cap/rejection on the size of the gap - whatever value the
        // user's entry implies for round_off on a return is accepted
        // as-is and persisted, same as it would be if they'd typed it
        // directly.
        $decimals = \App\Mobile\Services\LineDiscountAllocatorapi::decimalsFor($master->store_id);

        $total = round($master->total ?? 0, $decimals);
        $discount = round($master->discount ?? 0, $decimals);
        $totalTax = round($master->total_tax ?? 0, $decimals);
        $grandTotal = round($master->grand_total ?? 0, $decimals);
        // discount_type 1 = Percentage: `discount` holds the PERCENT (e.g. 10),
        // the real money amount is discount_amount. Everything below that
        // does money math must use $discountAmount, never the raw $discount
        // (SR5424: 10% of 88.70 is 8.87, not 10.00).
        $discountType = \App\Support\Discount::isPercentType($master->discount_type) ? 1 : 0;
        $discountAmount = ($discountType === 1)
            ? round(($total * $discount) / 100, $decimals)
            : $discount;
        $reconciledRoundOff = round($grandTotal - (($total - $discountAmount) + $totalTax), $decimals);

        // ✅ FIX: discount_amount was never being (re)computed here, only
        // whatever self::create($request->all()) happened to mass-assign
        // from the request - if the van app doesn't send a discount_amount
        // field at all (confirmed via SR0101: discount=30.000, discount_type
        // =0/Amount, but discount_amount saved as 0.000), it silently stays
        // at the column's 0.000 default. discount_type follows the same
        // convention as GoodsOutReturnController::update()'s identical
        // computation: 1 = Percentage (discount is a % of total), anything
        // else = Amount (discount IS the amount already).

        $master->total = $total;
        $master->discount = $discount;
        $master->discount_amount = $discountAmount;
        $master->total_tax = $totalTax;
        $master->grand_total = $grandTotal;
        $master->round_off = $reconciledRoundOff;
        $master->save();

        // Process items
        foreach ($request->input('item_id') as $key => $val) {
            $qty = $request->input('quantity')[$key];
            $mrp = $request->input('mrp')[$key];
            $taxable = ($qty * $mrp);
            
            if ($master->if_vat == 1) {
                $product = Product::find($val);
                if (!$product) {
                    throw new \Exception('Product not found with ID: ' . $val);
                }
                $percentage = $product->tax_percentage;
                $tax_amount = $taxable * $percentage / 100;
                $payble = $taxable + $tax_amount;
            } else {
                $taxable = 0;
                $tax_amount = 0;
                $payble = $taxable;
            }
            
            // ------------------------------------------------------------
            // VALIDATION: the submitted unit must actually be a real unit
            // for this item in THIS store. Previously nothing checked
            // this - unit came straight from the client with no
            // cross-check against product_detail, so a stale/incorrect
            // cached unit (e.g. from another store, see SR5298/unit 149
            // belonging to store 16 while this return was for store 18)
            // was written through unchanged. Reject rather than silently
            // store bad data.
            // ------------------------------------------------------------
            $unitForItem = $request->input('unit')[$key];
            $validProductDetail = ProductDetail::where('product_id', $val)
                ->where('unit', $unitForItem)
                ->where('store_id', $request->store_id)
                ->exists();

            if (!$validProductDetail) {
                \Log::warning('Sales return submitted with unit not valid for this item/store', [
                    'item_id' => $val,
                    'unit' => $unitForItem,
                    'store_id' => $request->store_id,
                    'van_id' => $request->van_id,
                ]);
                throw new \Exception("Invalid unit {$unitForItem} for product {$val} in store {$request->store_id}");
            }

            // ------------------------------------------------------------
            // VALIDATION: the submitted product_type (return_type id) must
            // actually belong to THIS store. ReturnType::find() is a plain
            // primary-key lookup with no store scoping, so an id that is
            // valid for a different store (e.g. product_type=1, which is
            // store 10's "Damage" row) was being accepted and saved as-is.
            // That row's `name` and `type` columns can disagree (e.g.
            // name="Damage" but type="Normal"), so depending on which
            // downstream column later code reads, the same bad id can look
            // "correct" in one place and wrong in another - see OL6311 /
            // goods_out_id 5760. Reject rather than silently store bad data,
            // same as the unit check directly above.
            // ------------------------------------------------------------
            $productTypeForItem = $request->input('product_type')[$key];
            $validReturnType = ReturnType::where('id', $productTypeForItem)
                ->where('store_id', $request->store_id)
                ->exists();

            if (!$validReturnType) {
                \Log::warning('Sales return submitted with product_type not valid for this store', [
                    'item_id' => $val,
                    'product_type' => $productTypeForItem,
                    'store_id' => $request->store_id,
                    'van_id' => $request->van_id,
                ]);
                throw new \Exception("Invalid product type {$productTypeForItem} for store {$request->store_id}");
            }

            $detail = new GoodsOutReturnDetailApi();
            $detail->goods_out_id = $master->id;
            $detail->item_id = $val;
            $detail->unit = $unitForItem;
            $detail->quantity = $request->input('quantity')[$key];
            $detail->product_type = $productTypeForItem;
            $detail->mrp = $request->input('mrp')[$key];
            $detail->taxable = $taxable;
            $detail->tax_amt = $tax_amount;
            $detail->amount = $payble;
            $detail->convert_qty = 0;
            $detail->van_id = $request->van_id;
            $detail->user_id = $request->user_id;
            $detail->store_id = $request->store_id;
            $detail->status = 1;
            
            if (!$detail->save()) {
                throw new \Exception('Failed to save item detail for product ID: ' . $val);
            }
        }
        
        // Persist each line's ACTUAL post-discount taxable/tax/amount once,
        // here, at the source - so no report or GL posting below ever
        // needs to re-derive it. See App\Mobile\Services\LineDiscountAllocatorapi.
        // Must run after $master->discount/total/discount are finalized
        // above (the header reconciliation block) and after every detail
        // row above is saved, since this reads both.
        \App\Mobile\Services\LineDiscountAllocatorapi::syncReturn($master->id);
        
        // Update invoice number
        ApiInvoiceNumber::updateinvoiceNumber('sales_return', $request->store_id);
        
        // ----------------------------------------------------------------
        // invoice_outstanding — idempotency guard
        // ----------------------------------------------------------------
        $alreadyExists = \DB::table('invoice_outstanding')
            ->where('master_id', $master->id)
            ->where('invoice_no', $master->invoice_no)
            ->where('invoice_type', 'salesreturn')
            ->where('store_id', $request->store_id)
            ->exists();
        
        if (!$alreadyExists) {
            $insertData = [
                'customer_id' => $master->customer_id,
                'master_id' => $master->id,
                'invoice_no' => $master->invoice_no,
                'invoice_date' => $now->toDateString(),
                'invoice_type' => 'salesreturn',
                'amount' => -$master->grand_total,
                'paid' => -$master->receipt,
                'store_id' => $master->store_id,
                'van_id' => $master->van_id,
                'user_id' => $master->user_id,
                'transaction_status' => 0,
                'narration' => '',
                'reference' => '',
                'other_reference' => null,
                'status' => 1,
                'deleted_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            
            if (!\DB::table('invoice_outstanding')->insert($insertData)) {
                throw new \Exception('Failed to create invoice outstanding record');
            }
        }
        
        // ----------------------------------------------------------------
        // Account Posting Section - FIXED with 0 instead of null for dr/cr
        // ----------------------------------------------------------------
        $storeSettings = StoreSettings::where('store_id', $request->store_id)->first();
        
        if ($storeSettings && $storeSettings->account_posting == 'Yes') {
            // Double check master exists (safety check)
            if (!$master) {
                throw new \Exception('Master record is null during account posting');
            }
            
            // ✅ NEW: verify the submitted header totals actually reconcile
            // with the REAL line items that were just created and synced
            // above (syncReturn() near the top of this function) - mirrors
            // the identical check added to GoodsOutApi::create_van_sale()/
            // create_pos_sale() for the same reason: previously nothing
            // here ever checked that $master->total/total_tax/grand_total
            // were actually TRUE, only that they were internally
            // consistent with each other (which the header reconciliation
            // above already guarantees by construction - that alone can't
            // catch a submission where the app itself computed the wrong
            // figures in the first place, only a mismatch BETWEEN the
            // figures it did submit).
            $syncedReturnDetails = \App\Mobile\Models\GoodsOutReturnDetailApi::where('goods_out_id', $master->id)->get();
            $trueRevenueTotal = round((float) $syncedReturnDetails->sum('taxable'), $decimals);
            $trueDiscountedTaxable = round((float) $syncedReturnDetails->sum('discounted_taxable'), $decimals);
            $trueDiscountedTax = round((float) $syncedReturnDetails->sum('discounted_tax_amt'), $decimals);
            $trueGrandTotal = round($trueDiscountedTaxable + $trueDiscountedTax + (float) $master->round_off, $decimals);

            // Zero tolerance, rounded to the store's own decimal precision -
            // same pattern as the dr/cr balance check further down. Every
            // value compared here is already round(..., $decimals), which
            // eliminates float representation noise at that precision, so
            // no additional flat-number tolerance (e.g. 0.05) is layered on
            // top - any nonzero difference after rounding is a real
            // mismatch between what was submitted and what the actual line
            // items say, regardless of whether this store uses 2dp or 3dp.
            $revenueDiff = round($trueRevenueTotal - (float) $master->total, $decimals);
            $taxDiff = round($trueDiscountedTax - (float) $master->total_tax, $decimals);
            $totalDiff = round($trueGrandTotal - (float) $master->grand_total, $decimals);

            if ($revenueDiff != 0 || $taxDiff != 0 || $totalDiff != 0) {
                \Log::error('Sales return submitted totals do not match real line items', [
                    'invoice_no' => $master->invoice_no,
                    'store_id' => $master->store_id,
                    'submitted_total' => $master->total,
                    'true_total' => $trueRevenueTotal,
                    'submitted_total_tax' => $master->total_tax,
                    'true_total_tax' => $trueDiscountedTax,
                    'submitted_grand_total' => $master->grand_total,
                    'true_grand_total' => $trueGrandTotal,
                    'revenue_diff' => $revenueDiff,
                    'tax_diff' => $taxDiff,
                    'total_diff' => $totalDiff,
                ]);
                throw new \Exception(
                    'Accounting validation failed for ' . $master->invoice_no .
                    ': submitted totals do not match the actual line items ' .
                    '(revenue diff ' . $revenueDiff . ', tax diff ' . $taxDiff . ', total diff ' . $totalDiff . ').'
                );
            }
            
            // Validate customer exists
            $customer = Customer::find($master->customer_id);
            if (!$customer) {
                \Log::error('Customer not found for sales return #' . $master->invoice_no);
                throw new \Exception('Customer not found: ' . $master->customer_id);
            }
            
            // Check customer GL link
            if ($customer->receivable_gl_id === null || $customer->receivable_gl_id == 0) {
                \Log::error('Missing GL Link: Customer for sales return #' . $master->invoice_no);
                throw new \Exception('Customer GL link not configured');
            }

            // (2026-11-18) phase 2: the shared van return posting (App\Services\SalesReturnPosting), the same one the ERP
            // uses when it approves the return. Money legs only now; Inventory / COGS are posted at approval, when the
            // goods are back in stock. Switched by MOBILE_SHARED_RETURN_POSTING.
            if (config('mobile.shared_return_posting')) {
                \App\Services\SalesReturnPosting::post(self::find($master->id), $group_no, $master->user_id, false);
            } else {
            
            // (2026-11-18) the return goes to each product's Return GL (products.return_gl_id), as in the ERP
            // (was one "Sales Revenue" account found by sub_type). Legs add up to the return total exactly.
            try {
                $returnLegs = \App\Mobile\Services\ApiProductGl::legs($syncedReturnDetails, 'return_gl_id', 'taxable', $decimals, 'Return');
            } catch (\Exception $glErr) {
                \Log::error('Missing GL Link: Return GL for sales return #' . $master->invoice_no, ['error' => $glErr->getMessage()]);
                throw $glErr;
            }
            $returnTotal = round((float) ($master->total ?? 0), $decimals);
            if ($returnLegs) {
                $legDiff = round($returnTotal - array_sum($returnLegs), $decimals);
                if ($legDiff != 0) { arsort($returnLegs); $k = array_key_first($returnLegs); $returnLegs[$k] = round($returnLegs[$k] + $legDiff, $decimals); }
            } elseif (abs($returnTotal) >= 0.5 / (10 ** $decimals)) {
                throw new \Exception('Missing Return GL: the return has a total but no line with an amount.');
            }
            
            // Get Tax account with store_id from request
            $tax = Tax::where('store_id', $request->store_id)->first();
            if (!$tax || $tax->payable_gl === null || $tax->payable_gl == 0) {
                \Log::error('Missing GL Link: Tax Payable for sales return #' . $master->invoice_no);
                throw new \Exception('Tax GL account not configured for store: ' . $request->store_id);
            }
            
            // Get Round Off account with store_id from request - required
            // whenever this return actually carries a round_off, same
            // reasoning as the Discount leg below: previously this was
            // only a warning, so a nonzero round_off with no GL account
            // configured would silently skip that leg and leave the
            // return's books unbalanced by exactly that amount, with
            // nothing blocking the save - only the balance check further
            // down would notice, and even that only LOGGED the mismatch
            // rather than stopping it (see that check's own fix below).
            $accountHeadRoundOff = AccountHeadApi::where('store_id', $request->store_id)
                ->where('is_round_off', 1)
                ->first();
            
            if (round($master->round_off ?? 0, $decimals) != 0 && !$accountHeadRoundOff) {
                \Log::error('Missing GL Link: Round Off for sales return #' . $master->invoice_no);
                throw new \Exception('Round Off GL account not found for store: ' . $request->store_id);
            }
            
            // Get Sales Discount account with store_id from request - only
            // required when this return actually carries a discount.
            // Without this leg, a discounted return has no GL entry to
            // reverse the discount that was originally debited on the sale,
            // so Debits (Revenue + Tax) end up short of Credits (AR +
            // Round Off) by exactly the discount amount. This used to go
            // unnoticed because round_off was, before the fix above,
            // silently absorbing the discount as a balancing plug - now
            // that round_off reflects the real user entry, this leg is
            // required to keep the books balanced.
            $accountHeadDiscount = null;
            if (round($master->discount_amount ?? 0, $decimals) > 0) {
                $accountHeadDiscount = AccountHeadApi::where('store_id', $request->store_id)
                    ->where('is_sales_discount', 1)
                    ->first();
                
                if (!$accountHeadDiscount) {
                    \Log::error('Missing GL Link: Sales Discount for sales return #' . $master->invoice_no);
                    throw new \Exception('Sales Discount GL account not found for store: ' . $request->store_id);
                }
            }
            
            // Generate group no
          
            
            // Running totals to verify the full entry balances (dr == cr)
            // once all legs have been posted below.
            $totalDrPosted = 0;
            $totalCrPosted = 0;
            
            // 1. Accounts Receivable (Credit - Sales Return reduces receivable)
            // FIXED: Use 0 instead of null for dr
            if ($customer && $customer->receivable_gl_id !== null && $customer->receivable_gl_id != 0) {
                $result = AccountTransactionsApi::saveaccount(
                    $group_no,
                    $master->invoice_no,
                    $master->in_date,
                    $customer->receivable_gl_id,
                    $master->id,
                    $master->remarks ?? 'Sales Return',
                    'Invoice',
                    0, // dr = 0 (debit is 0 for credit entry)
                    $master->grand_total,// credit amount (reduces receivable)
                    'Sales Return ' . $master->invoice_no,
                    $master->store_id,
                    $master->user_id
                );
                
                if ($result !== null && is_string($result)) {
                    throw new \Exception('Failed to save receivable account transaction: ' . $result);
                }
                
                $totalCrPosted += $master->grand_total;
            }
            
            // 2. Sales Revenue (Debit - Sales Return reverses revenue)
            // FIXED: Use 0 instead of null for cr
            foreach ($returnLegs as $returnGl => $debitAmount) {
                $result = AccountTransactionsApi::saveaccount(
                    $group_no,
                    $master->invoice_no,
                    $master->in_date,
                    $returnGl,
                    $master->id,
                    $master->remarks ?? 'Sales Return',
                    'Invoice',
                    $debitAmount, // debit amount (reduces revenue)
                    0, // cr = 0 (credit is 0 for debit entry)
                    'Sales Return ' . $master->invoice_no,
                    $master->store_id,
                    $master->user_id
                );
                
                if ($result !== null && is_string($result)) {
                    throw new \Exception('Failed to save revenue account transaction: ' . $result);
                }
                
                $totalDrPosted += $debitAmount;
            }
            
            // 3. Sales Tax (Debit - Sales Return reverses tax liability)
            // FIXED: Use 0 instead of null for cr
            if ($tax && $tax->payable_gl !== null && $tax->payable_gl != 0) {
                $result = AccountTransactionsApi::saveaccount(
                    $group_no,
                    $master->invoice_no,
                    $master->in_date,
                    $tax->payable_gl,
                    $master->id,
                    $master->remarks ?? 'Sales Return',
                    'Invoice',
                    $master->total_tax ?? 0, // debit amount (reduces tax liability)
                    0, // cr = 0 (credit is 0 for debit entry)
                    'Sales Return ' . $master->invoice_no,
                    $master->store_id,
                    $master->user_id
                );
                
                if ($result !== null && is_string($result)) {
                    throw new \Exception('Failed to save tax account transaction: ' . $result);
                }
                
                $totalDrPosted += ($master->total_tax ?? 0);
            }
            
            // 4. Round Off handling
            // FIXED: Use 0 instead of null for dr/cr
            if ($accountHeadRoundOff) {
                $round_off = $master->round_off ?? 0;
                $roundOff = abs($round_off);
                
                if ($round_off > 0) {
                    $result = AccountTransactionsApi::saveaccount(
                        $group_no,
                        $master->invoice_no,
                        $master->in_date,
                        $accountHeadRoundOff->id,
                        $master->id,
                        null,
                        'Invoice',
                        $roundOff, // debit
                        0, // cr = 0 (credit is 0 for debit entry)
                        'Sales Return ' . $master->invoice_no,
                        $master->store_id,
                        $master->user_id
                    );
                    
                    if ($result !== null && is_string($result)) {
                        throw new \Exception('Failed to save round off (debit) account transaction: ' . $result);
                    }
                    
                    $totalDrPosted += $roundOff;
                }
                
                if ($round_off < 0) {
                    $result = AccountTransactionsApi::saveaccount(
                        $group_no,
                        $master->invoice_no,
                        $master->in_date,
                        $accountHeadRoundOff->id,
                        $master->id,
                        null,
                        'Invoice',
                        0, // dr = 0 (debit is 0 for credit entry)
                        $roundOff, // credit
                        'Sales Return ' . $master->invoice_no,
                        $master->store_id,
                        $master->user_id
                    );
                    
                    if ($result !== null && is_string($result)) {
                        throw new \Exception('Failed to save round off (credit) account transaction: ' . $result);
                    }
                    
                    $totalCrPosted += $roundOff;
                }
            }
            
            // 5. Sales Discount (Credit - Sales Return reverses the discount
            // that was originally debited on the sale). A sale debits Sales
            // Discount to reduce net revenue by the discount amount; the
            // return must credit it back by the same amount to fully
            // reverse that entry. Without this leg the books are short by
            // exactly the discount (Revenue + Tax debits > AR + Round Off
            // credits) - see the comment where $accountHeadDiscount is
            // resolved above for the full history of why this was missing.
            if ($accountHeadDiscount) {
                $discountAmount = round($master->discount_amount ?? 0, $decimals);
                
                $result = AccountTransactionsApi::saveaccount(
                    $group_no,
                    $master->invoice_no,
                    $master->in_date,
                    $accountHeadDiscount->id,
                    $master->id,
                    $master->remarks ?? 'Sales Return',
                    'Invoice',
                    0, // dr = 0 (debit is 0 for credit entry)
                    $discountAmount, // credit (reverses the original discount debit)
                    'Sales Return ' . $master->invoice_no,
                    $master->store_id,
                    $master->user_id
                );
                
                if ($result !== null && is_string($result)) {
                    throw new \Exception('Failed to save discount account transaction: ' . $result);
                }
                
                $totalCrPosted += $discountAmount;
            }
            
            // ----------------------------------------------------------------
            // ✅ FIX: decimal-precision-aware dr/cr balance check, zero tolerance
            // ----------------------------------------------------------------
            // The header reconciliation above guarantees total + total_tax +
            // round_off = grand_total in the source data, and every leg's GL
            // account is now confirmed to exist before posting begins (see
            // the checks above - Round Off and Discount used to be allowed
            // to silently skip posting if unconfigured, which is exactly
            // what could make this check fail). This is now a genuine
            // backstop against a bug in the posting logic ITSELF (e.g. a
            // leg posted with the wrong sign or amount) rather than the
            // primary defense - the TRUTH-reconciliation check above
            // already caught a bad submission before any posting started.
            //
            // Rounding to the store's own decimal precision (not a fixed
            // number of places) before comparing correctly handles both a
            // 2dp store and a 3dp (OMR) store's genuine smallest unit -
            // round() already eliminates float representation noise at
            // that precision, so no additional tolerance is applied on top:
            // any nonzero difference after rounding is a real mismatch.
            $balanceDiff = round($totalDrPosted - $totalCrPosted, $decimals);
            
            if ($balanceDiff != 0) {
                \Log::error('Sales return GL posting is unbalanced (dr != cr)', [
                    'invoice_no' => $master->invoice_no,
                    'store_id' => $master->store_id,
                    'decimals' => $decimals,
                    'total_dr_posted' => $totalDrPosted,
                    'total_cr_posted' => $totalCrPosted,
                    'difference' => $balanceDiff,
                    'round_off_on_header' => $master->round_off,
                    'round_off_gl_account_configured' => (bool) $accountHeadRoundOff,
                ]);
                // FIX: this used to only log the mismatch and then continue
                // straight through to \DB::commit() below - an unbalanced
                // return could complete successfully with nothing to show
                // for it except a log line nobody would see until someone
                // went looking. Now actually stops the save, matching
                // every other required-GL-account check in this function.
                throw new \Exception(
                    'Accounting validation failed for ' . $master->invoice_no .
                    ': debits (' . $totalDrPosted . ') do not equal credits (' . $totalCrPosted . ').'
                );
            }
            } // end of the app's own posting (MOBILE_SHARED_RETURN_POSTING off)
        }
        
        // Commit transaction
        \DB::commit();
        
        // Return the created record
        return self::find($master->id);
        
    } catch (\App\Exceptions\DuplicateSubmissionException $e) {
        // Rollback transaction on error
        \DB::rollBack();

        \Log::warning('Sales Return duplicate submission blocked', [
            'error' => $e->getMessage(),
            'store_id' => $request->store_id ?? null,
            'customer_id' => $request->customer_id ?? null,
        ]);

        // Re-throw unchanged so the controller can distinguish this from
        // a real failure (e.g. show it as "already submitted" rather
        // than a generic error).
        throw $e;

    } catch (\Exception $e) {
        // Rollback transaction on error
        \DB::rollBack();
        
        // Log the error with context
        \Log::error('Sales Return Creation Failed', [
            'error' => $e->getMessage(),
            'store_id' => $request->store_id ?? null,
            'customer_id' => $request->customer_id ?? null,
            'invoice_no' => $invoice_no ?? null,
            'trace' => $e->getTraceAsString()
        ]);
        
        // Re-throw exception
        throw new \Exception('Failed to create sales return: ' . $e->getMessage());
    }
}

    public static function update_goods_out($request, $goods_out)
    {
        $request['store_id'] = Auth::user()->store_id;
        $goods_out->update($request->all());
    }

    public function scopeActive($query)
    {
        return $query->where('status', 1)->orderBy('id', 'asc');
    }

    public function detail()
    {
        return $this->hasMany('App\Mobile\Models\GoodsOutReturnDetailApi', 'goods_out_id')
            ->join('products', 'products.id', '=', 'goods_out_return_detail.item_id')
            ->join('units', 'units.id', '=', 'goods_out_return_detail.unit')
            ->join('return_type', 'return_type.id', '=', 'goods_out_return_detail.product_type')
            ->join('taxes', 'taxes.id', '=', 'products.tax_id')
            ->select(
                'goods_out_return_detail.*',
                'products.*',
                'units.name as unit',
                'taxes.percentage',
                'return_type.name as product_type'
            )
            ->orderBy('goods_out_return_detail.id', 'asc');
    }

    public function collection()
    {
        return $this->hasMany('App\Mobile\Models\PaymentCollectionApi', 'goods_out_id');
    }

    public function customer()
    {
        return $this->hasMany('App\Mobile\Models\Customer', 'id', 'customer_id');
    }

    public function scopeStore($query, $store)
    {
        return $query->where('store_id', $store);
    }

    public function scopeCustomerData($query, $customer)
    {
        return $query->where('customer_id', $customer);
    }

    public function scopeIndate($query, $date)
    {
        return $query->where('in_date', $date);
    }

    public function scopeVan($query, $van)
    {
        return $query->where('van_id', $van);
    }

    public function scopeUser($query, $user)
    {
        return $query->where('user_id', $user);
    }

    public function van()
    {
        return $this->hasMany(Van::class, 'id', 'van_id');
    }

    public function store()
    {
        return $this->hasMany(Store::class, 'id', 'store_id');
    }

    public function user()
    {
        return $this->hasMany(User::class, 'id', 'user_id');
    }

    public function scopeInVan($query)
    {
        return $query->where('in_van', 0)->orderBy('id', 'asc');
    }

    public function getStatusTextAttribute()
    {
        return [
            0 => 'Cancel',
            1 => 'Pending',
            2 => 'Confirm',
        ][$this->status] ?? 'Unknown';
    }

    protected $appends = ['status_text'];
}
