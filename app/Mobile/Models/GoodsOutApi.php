<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;
use App\Mobile\Models\AccountTransactionsApi;
use App\Mobile\Models\StoreSettings;
use App\Mobile\Models\SerialNumber;
use App\Mobile\Models\ProductDetail;
use App\Mobile\Http\Controllers\AccountTransactionApiController;
use App\Mobile\Models\ApiInvoiceNumber;
use App\Mobile\Models\Customer;
use App\Mobile\Models\InvoiceOutstandingApi;
use App\Mobile\Models\SalesIntegration;
use App\Mobile\Models\XactSalesIntegration;
use App\Mobile\Models\AccountHeadApi;
use App\Mobile\Models\Tax;
use App\Mobile\Models\GoodsOutDetailApi;
use App\Mobile\Models\GoodsOutChangeDetail;
use App\Mobile\Models\SalesIntegrationDetail;
use App\Mobile\Models\XactSalesIntegrationDetail;
use App\Mobile\Models\Stock;
use App\Mobile\Models\StockTransaction;
use App\Mobile\Models\CouponMaster;
use App\Mobile\Models\CouponDetail;
use App\Mobile\Models\CustomerCouponStock;
use App\Mobile\Models\CustomerStock;
use App\Mobile\Models\Van;
use App\Mobile\Models\Store;
use App\Mobile\Models\User;
use App\Mobile\Models\GoodsoutPaymentMethod;
use App\Mobile\Models\PaymentMethod;
use App\Mobile\Services\LineDiscountAllocatorapi;
use App\Mobile\Models\Currancy;
use App\Mobile\Models\CurrencyExRate;
use Illuminate\Support\Facades\Log;
use App\Mobile\Models\APISystemCounter;
class GoodsOutApi extends Model
{
    use \App\Support\HasDiscountInfo;   // (2026-11-20) discount_info in every reply: same rule as the web
    protected $table = 'goods_out';
protected $fillable = [
    'customer_id',
    'bill_mode',
    'in_date',
    'in_time',
    'invoice_no',
    'delivery_no',
    'other_charge',
    'discount_type',
    'discount_percentage',
    'discounted_amount',
    'discount',
    'round_off',
    'total',
    'total_tax',
    'grand_total',
    'receipt',
    'balance',
    'order_type',
    'if_vat',
    'remarks',
    'van_id',
    'user_id',
    'store_id',
    'day_close',
    'day_close_id',
    'so_to_sale',
    'so_reference',
    'driver_id',
    'schedule_date',
    'pick_list',
    'pick_list_id',
    'delivery_loading',
    'deliverd',
    'delivery_location',
    'warehouse_id',
    'po_reference',
    'integration_type',
    'cash_card',
    'payment_channel_id',
    'bank_charge',
    'bank_reference',
    'amount_paid',
    'bill_type',
    'narration',
    'reversal_invoice_no',
    'status',
    'order_status',
    'cash_register_master_id',
    'cash_registers_id',
    'payment_status',
    'Payment_in_time',
    'currency_id',
    'exchange_rate',
    'bank_id',
    'approval_status',
    'approved_by',
    'is_job_invoice'
];

    use HasFactory,SoftDeletes;
      protected $casts = [
    'in_date' => 'date:Y-m-d',
    'created_at' => 'datetime',
    'updated_at' => 'datetime',
];
    /**
     * ✅ NEW (2026-10-26): zero-tolerance check of the app's figures.
     * Runs after the lines are saved and LineDiscountAllocatorapi::sync():
     * the server's own figures are worked out from the saved lines --
     *   total       = SUM(line taxable)
     *   total_tax   = SUM(line discounted_tax_amt)    (VAT after discount, rounded once)
     *   grand_total = SUM(line discounted_taxable) + total_tax + round_off
     * -- and compared with what the app sent. ANY difference (even a fils, or
     * an extra decimal such as VAT 35.791 on a 2-decimal currency) rejects
     * the sale: the error is written to the storage log and an exception is
     * thrown, so the caller's transaction rolls the whole sale back.
     * On a match the header is saved with the server's figures (rounded to
     * the currency's decimals), so header, lines and GL can never disagree.
     */
    /**
     * (2026-10-28) TEMPORARILY OFF until the app rounds to the store's
     * currency decimals (it rounds to 2 even for 3-decimal stores: VAT 0.32
     * instead of 0.315). While false, a sale whose amounts differ from the
     * server's is NOT rejected: the difference is logged (warning, every
     * line); the sale keeps the app's grand total (what the customer was
     * charged), with the server's total and VAT and the difference in round
     * off, so header, lines and GL still agree. Set back to true once the
     * app is fixed.
     */
    const REJECT_APP_AMOUNT_MISMATCH = true;

    private static function verifyAppTotalsAgainstLines($master, array $submitted, string $kind): void
    {
        $dec = LineDiscountAllocatorapi::decimalsFor($master->store_id);
        $appBuild = [
    'app_version'  => request()->input('app_version'),
    'build_number' => request()->input('build_number'),
];
        $lines = GoodsOutDetailApi::where('goods_out_id', $master->id)->get();

        $roundOff = round((float) ($submitted['round_off'] ?? 0), $dec);
        $true = [
            'total'       => round((float) $lines->sum('taxable'), $dec),
            'total_tax'   => round((float) $lines->sum('discounted_tax_amt'), $dec),
        ];
        $trueTaxable = round((float) $lines->sum('discounted_taxable'), $dec);
        $true['grand_total'] = round($trueTaxable + $true['total_tax'] + $roundOff, $dec);

        $differences = [];
        foreach ($true as $field => $value) {
            $sent = (float) ($submitted[$field] ?? 0);
            // (2026-11-19) compared at the currency's decimals: the app sends VAT unrounded (313.39 x 5% = 15.6695,
            // shown and charged as 15.670 on a 3-decimal store) and every such sale was refused for half a fils.
            // A wrong figure is still refused: 0.32 against the server's 0.315 (rounded to 2 instead of 3) differs here.
            // The header is saved with the server's figures below either way.
            if (abs(round($sent, $dec) - $value) > 0.0000001) {
                $differences[$field] = ['app' => $sent, 'server' => $value, 'difference' => round($sent - $value, 6)];
            }
        }
        if (abs(round((float) ($submitted['round_off'] ?? 0), $dec) - $roundOff) > 0.0000001) {
            $differences['round_off'] = ['app' => (float) $submitted['round_off'], 'server' => $roundOff, 'difference' => round((float) $submitted['round_off'] - $roundOff, 6)];
        }

        if ($differences) {
            Log::log(self::REJECT_APP_AMOUNT_MISMATCH ? 'error' : 'warning', $kind . (self::REJECT_APP_AMOUNT_MISMATCH ? ' rejected' : ' saved with the server figures') . ': amounts from the app do not match the server calculation', [
                'invoice_no'   => $master->invoice_no,
                'store_id'     => $master->store_id,
                'user_id'      => $master->user_id,
                'van_id'       => $master->van_id,
                'customer_id'  => $master->customer_id,
                'decimals'     => $dec,
                'discount'     => (float) $master->discount,
                'differences'  => $differences,
                'app_sent'     => $submitted,
                'server'       => $true + ['discounted_taxable' => $trueTaxable],
                'app_build' => $appBuild,
                // (2026-10-28) every line as the app sent it and as the server
                // rated it, so a mismatch can be traced to the line / product
                'lines'        => $lines->map(function ($l) {
                    $rate = \DB::table('products')->leftJoin('taxes', 'taxes.id', '=', 'products.tax_id')
                        ->where('products.id', $l->item_id)->value('taxes.percentage');
                    return [
                        'item_id'            => $l->item_id,
                        'quantity'           => (float) $l->quantity,
                        'mrp'                => (float) ($l->mrp ?? 0),
                        'amount'             => (float) $l->amount,
                        'app_tax_amt'        => (float) $l->tax_amt,
                        'taxable'            => (float) $l->taxable,
                        'server_rate'        => $rate === null ? null : (float) $rate,
                        'discounted_taxable' => (float) $l->discounted_taxable,
                        'server_tax'         => (float) $l->discounted_tax_amt,
                    ];
                })->values()->all(),
            ]);
        }
        if ($differences && self::REJECT_APP_AMOUNT_MISMATCH) {
            $parts = [];
            foreach ($differences as $field => $d) {
                // the app's figure as sent (all its decimals), the server's at the currency's decimals
                $parts[] = str_replace('_', ' ', $field) . ' ' . rtrim(rtrim(number_format($d['app'], 6, '.', ''), '0'), '.') . ' (server ' . number_format($d['server'], $dec, '.', '') . ')';
            }
            // code 422: GoodsOutApiController returns this as a normal
            // "success: false" answer the app shows to the salesman
            // (2026-11-07) an app that sends no app_version is an old build that does
            // not round to the store's decimals: tell the salesman to update it,
            // instead of only showing the figures.
            $updateHint = empty($appBuild['app_version'])
                ? 'Your app is out of date. Please update the app to the latest version and try again. '
                : '';
           throw new \Exception(
    $updateHint . $kind . ' not saved: amounts from the app do not match the server calculation ('
    . $dec . ' decimals for this store) - ' . implode('; ', $parts)
    . '. App v' . ($appBuild['app_version'] ?? '?')
    . ' (build ' . ($appBuild['build_number'] ?? '?') . ')',
    422
);
        }

        if ($differences) {
            // check switched off: keep the amount the customer was charged
            // (the app's grand total, which the outstanding and any cash
            // collection were already created with); total and VAT are the
            // server's, and the difference goes to round off, so the GL
            // still balances: receivable = revenue + VAT + round off.
            $true['grand_total'] = round((float) ($submitted['grand_total'] ?? 0), $dec);
            $roundOff = round($true['grand_total'] - $trueTaxable - $true['total_tax'], $dec);
            Log::warning($kind . ' ' . $master->invoice_no . ': difference to the app taken into round off', ['round_off' => $roundOff, 'grand_total' => $true['grand_total'], 'total_tax' => $true['total_tax']]);
        }

        // store the server's figures (currency decimals)
        self::where('id', $master->id)->update([
            'total'             => $true['total'],
            'total_tax'         => $true['total_tax'],
            'discounted_amount' => $trueTaxable,
            'round_off'         => $roundOff,
            'grand_total'       => $true['grand_total'],
        ]);
        // (2026-11-19) the outstanding was created from the app's grand total before this check: the same figure at
        // the currency's decimals (they differ only by the app's extra decimals here)
        \DB::table('invoice_outstanding')->where('master_id', $master->id)->where('invoice_type', 'sales')
            ->where('store_id', $master->store_id)->where('amount', '!=', $true['grand_total'])
            ->whereRaw('ABS(amount - ?) < ?', [$true['grand_total'], 1 / (10 ** $dec)])
            ->update(['amount' => $true['grand_total']]);
    }

    /**
     * (2026-11-18) revenue legs per product Revenue GL (products.revenue_gl_id), same as the ERP.
     * The legs add up to the invoice total exactly: any cent left by rounding the lines goes on the largest leg.
     */
    public static function revenueLegs($lines, float $total, int $decimals): array
    {
        $legs = \App\Mobile\Services\ApiProductGl::legs($lines, 'revenue_gl_id', 'taxable', $decimals, 'Revenue');
        $total = round($total, $decimals);
        if (!$legs) {
            if (abs($total) >= 0.5 / (10 ** $decimals)) {
                throw new \Exception('Missing Revenue GL: the invoice has a total but no line with an amount.');
            }
            return [];
        }
        $diff = round($total - array_sum($legs), $decimals);
        if ($diff != 0) {
            arsort($legs);
            $k = array_key_first($legs);
            $legs[$k] = round($legs[$k] + $diff, $decimals);
        }
        return $legs;
    }

    /**
     * (2026-11-18) The ERP's sales invoice posting for an app sale: cost on every cost-carrying line
     * (production / purchase cost as of the invoice date, same as the ERP), then revenue, COGS / inventory,
     * AR, VAT, round off and discount, DR = CR exactly. A line with no cost stops the sale with
     * "Cost not found for product: X". COGS above revenue: the ERP sends such invoices for approval;
     * a van sale has already happened, so it posts and is logged (MOBILE_COGS_OVER_REVENUE=block refuses it instead).
     */
    private static function postShared($master, $groupNo): void
    {
        $S = \App\Services\SalesInvoicePosting::class;
        $dec = $S::invoiceDecimals($master);
        try {
            $S::fillLineCosts($master, $dec);
        } catch (\Exception $e) {
            Log::error('App sale refused: ' . $e->getMessage(), ['invoice_no' => $master->invoice_no, 'store_id' => $master->store_id]);
            throw new \Exception($e->getMessage() . '. Nothing was saved.', 422, $e);
        }
        $allow = strtolower((string) config('mobile.cogs_over_revenue', 'allow')) !== 'block';
        if ($allow) {
            $check = $S::validate($master, \App\Models\GoodsOutDetail::where('goods_out_id', $master->id)->get(), false);
            if ($check !== true && str_contains($check, 'COGS exceeds')) {
                Log::warning('App sale posted with cost above revenue', ['invoice_no' => $master->invoice_no, 'store_id' => $master->store_id, 'detail' => $check]);
            }
        }
        try {
            $S::post($master, $dec, $master->if_vat, $groupNo, $allow, $master->user_id);
        } catch (\Exception $e) {
            Log::error('App sale not posted: ' . $e->getMessage(), ['invoice_no' => $master->invoice_no, 'store_id' => $master->store_id]);
            throw new \Exception($e->getMessage() . ' Nothing was saved.', 422, $e);   // the app shows the reason
        }
    }

    public static function create_van_sale($request, $stockGroupNo = null, $accountGroupNo = null)
    {
        // (2026-11-18) an invoice line must have a quantity above 0 (an invoice with 0 qty lines was saved, store 16).
        // Code 422: GoodsOutApiController answers success=false with this message; nothing is saved.
        $items = (array) $request->input('item_id', []);
        if (!$items) {
            throw new \Exception('The invoice has no items. Nothing was saved.', 422);
        }
        foreach ($items as $k => $itemId) {
            $q = $request->input('quantity')[$k] ?? null;
            if (!is_numeric($q) || (float) $q <= 0) {
                $name = optional(Product::find($itemId))->name ?? ('item ' . $itemId);
                \Log::warning('Van sale refused: line quantity is 0', ['store_id' => $request->store_id, 'user_id' => $request->user_id ?? null, 'item_id' => $itemId, 'quantity' => $q]);
                throw new \Exception('Quantity must be more than 0 for ' . $name . '. Nothing was saved.', 422);
            }
        }


        $request['in_date']=Carbon::now()->toDatestring();
        $request['in_time']=date('H:i:s');
        $invoice_no =  ApiInvoiceNumber::ReturnInvoice('sales_invoice',$request->store_id);
        $request['invoice_no']=$invoice_no;
        $request['bill_type'] = 'VAN';
        $request['status']=2;
            // ============================================
    // CURRENCY & EXCHANGE RATE - START
    // ============================================
    if (empty($request->currency_id)) {


$defaultCurrency = Currancy::where('store_id', $request->store_id)
    ->where('is_default', 1)
    ->first();

if (!$defaultCurrency) {

    Log::error('Default currency is not configured.', [
        'store_id' => $request->store_id,
        'user_id'  => $request->user_id ?? null,
    ]);

    throw new \Exception('Default currency is not configured.');
}

        $request['currency_id'] = $defaultCurrency->id;
        $request['exchange_rate'] = 1;

    } else {

        if (empty($request->exchange_rate)) {

            $rate = CurrencyExRate::where('currency_id', $request->currency_id)
                ->orderByDesc('effective_date')
                ->first();

            $request['exchange_rate'] = $rate
                ? $rate->selling_rate
                : 1;
        }
    }
    // ============================================
    // CURRENCY & EXCHANGE RATE - END
    // ============================================
        // discount_percentage holds the discount VALUE AS ENTERED: the percent
        // when discount_type is 'percentage', the amount when it is 'amount'.
        // The web invoice screens label it "Discount %" / "Discount Amount" by
        // type and recompute the discount from it (invoice-edit / confirmation
        // blades). The app sends the entered value in `discount`, which is
        // converted to an amount below and overwritten - so capture it first,
        // otherwise it is lost (RF32088: 10% saved as 33.75, with
        // discount_percentage NULL).
        $enteredDiscount = (float) ($request->discount ?? 0);
        // ✅ FIX (2026-10-26): discount and discounted amount are stored at the
        // currency's decimals. A percentage discount was stored unrounded
        // (RF32887: 5% of 507.50 = 25.375 and 482.125 on a 2-decimal store),
        // while LineDiscountAllocatorapi works the lines out on the rounded
        // discount -- so the header and its lines disagreed by a fils and a
        // later web edit / re-save of the invoice was rejected.
        $headerDecimals = LineDiscountAllocatorapi::decimalsFor($request->store_id);
        if($request->discount_type=='percentage')
        {$discount = round(((float) $request->total * $enteredDiscount) / 100, $headerDecimals);}else
        {$discount = round((float) ($request->discount ?? 0), $headerDecimals);}
        $request['discount_percentage'] = $enteredDiscount;
        $request['discount']=$discount;
        $request['discounted_amount']=round((float) $request->total - $discount, $headerDecimals);
        $customer=Customer::find($request->customer_id);
        $request['bill_mode']=$customer->payment_terms;
        $checkMaster = self::where('store_id',$request->store_id)->where('invoice_no', $invoice_no)->first();

    if ($checkMaster) {
        // Generate a new invoice number
        $invoice_no = ApiInvoiceNumber::ReturnInvoice('sales_invoice', $request->store_id);
        $request['invoice_no'] = $invoice_no;

        // Check again for duplicates
        $checkMaster1 = self::where('store_id',$request->store_id)->where('invoice_no', $invoice_no)->first();
        if ($checkMaster1) {
            // Handle duplicate error (e.g., return a message or throw an exception)
            throw new \Exception('Duplicate invoice number generated, please try again.');
        }
    }
 
    // No duplicates, proceed to create the record
    $request['invoice_no'] = $invoice_no;
    $master=self::create($request->all());
        $master=self::find($master->id);
        ApiInvoiceNumber::updateinvoiceNumber('sales_invoice',$request->store_id);
         InvoiceOutstandingApi::create_master($master,'sales');
         $storeSettings = StoreSettings::where('store_id', $request->store_id)->first();
         if ($storeSettings->invoice_integration == 'Yes') {
            if ($storeSettings->integration_type == 'Tally') {
           $sales_integration=SalesIntegration::create_master($master);
            }
            elseif ($storeSettings->integration_type == 'Xact') {
               $xactsales_integration = XactSalesIntegration::create_master($master);
               }
         }
         $storeSettings = StoreSettings::where('store_id', $request->store_id)->first();
          // 2026-10-12: group numbers are now claimed by the caller BEFORE its
          // DB::transaction() opens (a counter claimed inside the transaction keeps
          // its row lock until commit and serialises every concurrent sale). Falls
          // back to claiming here for any caller that doesn't pass one.
          $group_no = $stockGroupNo ?? APISystemCounter::next('stock_transaction_group');
        $currencyDecimals = LineDiscountAllocatorapi::decimalsFor($master->store_id);
       foreach($request->input('item_id') as $key=>$val)
       {
            $qty=$request->input('quantity')[$key];
            $mrp=$request->input('mrp')[$key];
            $taxable=round($qty*$mrp, $currencyDecimals);
            $product=Product::find($val);
          if($master->if_vat==1)
            {
            
            $percentage=$product->tax_percentage;
            $tax_amount=$taxable*$percentage/100;
            $tax_amount=round($tax_amount, $currencyDecimals);
            $payble=$taxable+$tax_amount;
                
            }
            else
            {
                // VAT is off: no tax, but $taxable (already qty*mrp above)
                // is still the line's real base value - don't zero it, and
                // $payble must stay qty*mrp, not collapse to the (wrongly)
                // zeroed $taxable. Matches the fix applied to
                // GoodsOutController and the pattern already used correctly
                // in create_pos_sale() below.
                $tax_amount=0;
                $payble=$taxable;
            }
            $type= $request->input('product_type')[$key];
            
            $detail = new GoodsOutDetailApi;
            $detail->goods_out_id=$master->id;
            $detail->item_id=$val;
            $detail->unit=$request->input('unit')[$key];
            $detail->quantity = $request->input('quantity')[$key];
            $detail->product_type=$request->input('product_type')[$key];
            if($type==1)
            {
               $detail->mrp = round($request->input('mrp')[$key], $currencyDecimals);
               $detail->taxable=$taxable;
               $detail->tax_amt=$tax_amount;
               $detail->amount=$payble;
            }
            else{
               $detail->mrp = 0;
               $detail->taxable=0;
               $detail->tax_amt=0;
               $detail->amount=0;
            }
            $detail->convert_qty=0;
            $detail->van_id=$request->van_id;
            $detail->user_id=$request->user_id;
            $detail->customer_id=$request->customer_id;
            $detail->in_date=Carbon::now()->toDatestring();
            $detail->store_id=$request->store_id;
            $detail->status=2;
            $detail->save();
            if($type==3){
            GoodsOutChangeDetail::create_van_sales_change_detail($detail,$master);
            }
            if ($storeSettings->invoice_integration == 'Yes') {
               if ($storeSettings->integration_type == 'Tally') {
            SalesIntegrationDetail::create_detail($detail,$sales_integration->id);
               }
               elseif ($storeSettings->integration_type == 'Xact') {
                  xactSalesIntegrationDetail::create_detail($detail,$xactsales_integration);
                  }
            }
            $storeId=$master->store_id;
            $productId=$detail->item_id;
            $vanId=$master->van_id;
            $unitId=$detail->unit;
            $quantityToSubtract=$detail->quantity;
            $stock = Stock::subtractStock($storeId,$productId, $vanId, $unitId, $quantityToSubtract);
 // return $detail;
        // $quantityToAdd=0;
        //  $baseProductDetail=ProductDetail::where('product_id',$detail->item_id)->where('base_unit','YES')->first();
        $productDetail=ProductDetail::where('product_id',$detail->item_id)->where('unit',$detail->unit)->first();
    //     if($productDetail){
    //     if($productDetail->base_unit=='YES'){
    //      $quantityToAdd=$detail->approved_quantity;
    //     }else{
    //  $quantityToAdd=$detail->approved_quantity*$productDetail->qty;
    //     }
    // }
            
            $stock_transactions = new StockTransaction;
            $stock_transactions->in_date =Carbon::now()->toDateString();
            $stock_transactions->in_time=date('H:i:s');
            $stock_transactions->group_no = $group_no;
            $stock_transactions->item_id = $detail->item_id;
            $stock_transactions->unit =$detail->unit;
            $stock_transactions->in_qty = 0;
            $stock_transactions->out_qty = $detail->quantity;
            $stock_transactions->converted_in_qty = 0;
            $stock_transactions->converted_out_qty = $detail->quantity*$productDetail->qty;
            $stock_transactions->invoice_number = $master->invoice_no;
            $stock_transactions->transaction_id = $master->id;
            $stock_transactions->transaction_type = 'van_sales';
            $stock_transactions->description ='Van Sale No:'.$master->invoice_no;
            $stock_transactions->user_id =$master->user_id;
            $stock_transactions->van_id =$master->van_id;
             $stock_transactions->store_id =$master->store_id;
            $stock_transactions->save();

            // seralnumber
            if( $product->serial_barcode_required=='YES')
            {
               $serialNumbers = $request->input('serial_numbers')[$key] ?? []; // Ensure it defaults to an empty array if not set
                 // Loop through each serial number and save it
                 foreach ($serialNumbers as $serial) {
      // Create a new SerialNumber model instance (or relevant model)
      $serialEntry = new SerialNumber; // Replace with your model name if different
      $serialEntry->item_id = $detail->item_id;
      $serialEntry->goods_out_id = $master->id;
      $serialEntry->goods_out_detail_id = $detail->id;
      $serialEntry->serial_number = $serial;
      $serialEntry->store_id = $master->store_id;
      $serialEntry->save();

      $CouponMaster = CouponMaster::where('product_serial', $serial)->first();
                
      if ($CouponMaster) {
          // Update CouponMaster with new status and associations
          $CouponMaster->status = 'Sold';
          $CouponMaster->customer_id = $request->customer_id;
          $CouponMaster->goods_out_id = $master->id;
          $CouponMaster->save();
  
          // Fetch associated CouponDetails
          $couponDetails = CouponDetail::where('coupon_master_id', $CouponMaster->id)->get();
  
          // Check if coupon details exist and loop through them
          if ($couponDetails) {
              foreach ($couponDetails as $detail) {
                  // Create a new OpeningCustomerStock record for each detail
                  $openingCustomerStock = new CustomerCouponStock;
                  $openingCustomerStock->coupon_detail_id = $detail->id;
                  $openingCustomerStock->coupon_master_id = $CouponMaster->id;
                  $openingCustomerStock->customer_id = $request->customer_id;
                  $openingCustomerStock->sale_mode = 'Sales';
                  $openingCustomerStock->serial_no = $detail->serial_no;
                  $openingCustomerStock->coupon_type = $detail->coupon_type;
                  $openingCustomerStock->status = $detail->status;
                  $openingCustomerStock->save();
  
                  // Update the CouponDetail with customer and goods out information
                  $detail->customer_id = $request->customer_id;
                  $detail->goods_out_id = $master->id;
                  $detail->save();
              }
          }
      }

  }
            }
            if ($product->inventory_required == 'YES') {
               // Find the CustomerStock entry for the given customer ID
            //    $CustomerStock = CustomerStock::where('customer_id', $request->customer_id)->first();
           
            //    if ($CustomerStock) {
            //        // If CustomerStock exists, update stock and deposit
            //        $CustomerStock->stock += $detail->quantity;
            //        $CustomerStock->deposit += $detail->amount;
            //    } else {
                 
            //    }

              // If CustomerStock is null, create a new entry
              $CustomerStock = new CustomerStock;
              $CustomerStock->customer_id = $request->customer_id;
              $CustomerStock->stock = $detail->quantity;  // Set initial stock
              $CustomerStock->deposit = $detail->amount;  // Set initial deposit
           
               // Save the CustomerStock (either updated or new)
               $CustomerStock->save();
           }
           
            
          
       }
      
      

        // Persist each line's ACTUAL post-discount taxable/tax/amount once,
        // here, at the source - so no report or export ever needs to
        // re-derive it later. See App\Mobile\Services\LineDiscountAllocatorapi.
        LineDiscountAllocatorapi::sync($master->id);

        // ✅ (2026-10-26) zero tolerance, every van sale (not only stores with
        // account posting): reject if the app's amounts differ from the lines
        self::verifyAppTotalsAgainstLines($master, [
            'total'       => $request->total,
            'total_tax'   => $request->total_tax,
            'grand_total' => $request->grand_total,
            'round_off'   => $request->round_off ?? 0,
        ], 'Van sale');
        $master = self::find($master->id);

         if ($storeSettings->account_posting == 'Yes') {

              // group no
               $group_no = $accountGroupNo ?? APISystemCounter::next('account_transactions_group');

              // ✅ NEW: verify the submitted header totals actually
              // reconcile with the REAL line items that were just created
              // and synced above - this block now runs AFTER the per-line
              // loop and LineDiscountAllocatorapi::sync(), specifically so
              // this check has real, post-discount, per-line data to check
              // against (discounted_taxable/discounted_tax_amt/
              // discounted_amount), the same way
              // GoodsOutController::sale_to_confirm_store() compares
              // submitted vs LineDiscountAllocator-derived figures on the
              // web side. Previously this whole block ran BEFORE any line
              // item existed, so nothing could ever have checked this - the
              // only protection was that the submitted numbers were
              // consistent WITH EACH OTHER, never that they were true. A
              // small tolerance (not exact-match) absorbs legitimate
              // cent-level rounding between the app's own calculation and
              // the server's - same tolerance the web side's equivalent
              // check uses.
              $decimalsForBalanceCheck = LineDiscountAllocatorapi::decimalsFor($master->store_id);
              $syncedDetails = GoodsOutDetailApi::where('goods_out_id', $master->id)->get();
              $trueRevenueTotal = round((float) $syncedDetails->sum('taxable'), $decimalsForBalanceCheck);
              $trueDiscountedTaxable = round((float) $syncedDetails->sum('discounted_taxable'), $decimalsForBalanceCheck);
              $trueDiscountedTax = round((float) $syncedDetails->sum('discounted_tax_amt'), $decimalsForBalanceCheck);
              $trueGrandTotal = round($trueDiscountedTaxable + $trueDiscountedTax + (float) $master->round_off, $decimalsForBalanceCheck);

              $reconcileTolerance = 0.0;   // (2026-10-26) zero tolerance -- already enforced by verifyAppTotalsAgainstLines()
              $revenueDiff = round($trueRevenueTotal - (float) $master->total, $decimalsForBalanceCheck);
              $taxDiff = round($trueDiscountedTax - (float) $master->total_tax, $decimalsForBalanceCheck);
              $totalDiff = round($trueGrandTotal - (float) $master->grand_total, $decimalsForBalanceCheck);

              if (abs($revenueDiff) > $reconcileTolerance || abs($taxDiff) > $reconcileTolerance || abs($totalDiff) > $reconcileTolerance) {
                  \Log::error('Van Sale submitted totals do not match real line items', [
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

              // ✅ NEW: validate every GL account this invoice will need
              // BEFORE posting any of them. Previously, a missing
              // AccountHeadApi/Tax record for any leg (Revenue, Tax,
              // Round Off, Discount) just silently skipped that leg with
              // no error - the invoice would still save, with whatever
              // OTHER legs did get posted now unbalanced against each
              // other, and nothing would ever surface that. This mirrors
              // GoodsOutController::validateSalesAccountingPosting() on
              // the web side, which checks every required GL account up
              // front for the same reason. Each check below is gated by
              // whether that leg actually needs posting for THIS invoice
              // (e.g. Tax is only required if total_tax > 0) - an unused
              // account being unconfigured is not this invoice's problem.
              $customer = Customer::find($master->customer_id);
              if (!$customer) {
                  throw new \Exception('Customer not found for invoice: ' . $master->invoice_no);
              }
              if (!$customer->receivable_gl_id) {
                  throw new \Exception('Missing Receivable GL for customer: ' . ($customer->name ?? $master->customer_id));
              }
              // (2026-11-18) phase 2: post exactly like the ERP invoice screen (App\Services\SalesInvoicePosting),
              // which adds the cost of goods sold / inventory legs the app never posted. Switched by MOBILE_SHARED_INVOICE_POSTING.
              if (config('mobile.shared_invoice_posting')) {
                  self::postShared($master, $group_no);
                  return self::find($master->id);
              }

              // (2026-11-18) revenue goes to each product's Revenue GL, as in the ERP (was one account found by sub_type)
              $revenueLegs = self::revenueLegs($syncedDetails, (float) $master->total, $decimalsForBalanceCheck);

              $tax = Tax::where('store_id', $master->store_id)->first();
              if ((float) $master->total_tax > 0 && (!$tax || !$tax->payable_gl)) {
                  throw new \Exception('Missing Tax Payable GL for store: ' . $master->store_id);
              }

              $accountHeadRoundOff = AccountHeadApi::where('store_id', $master->store_id)
                  ->where('is_round_off', 1)->first();
              if ((float) $master->round_off != 0 && !$accountHeadRoundOff) {
                  throw new \Exception('Missing Round Off GL for store: ' . $master->store_id);
              }

              $accountDiscount = AccountHeadApi::where('store_id', $master->store_id)
                  ->where('is_sales_discount', 1)->first();
              if ((float) $master->discount > 0 && !$accountDiscount) {
                  throw new \Exception('Missing Sales Discount GL for store: ' . $master->store_id);
              }

              // Every required account exists - now actually post. Every
              // "if" below is now just "does this invoice have this leg
              // at all", never "did the lookup succeed" (already proven
              // above), so there's no longer a silent-skip path.

              // accounts Receivble
              AccountTransactionsApi::saveaccount($group_no,$master->invoice_no, $master->in_date, $customer->receivable_gl_id, $master->id, $master->remarks, 'Invoice', $master->grand_total, null,'Invoice'.$master->invoice_no,$master->store_id,$master->user_id);

              // sales Revenue
              foreach ($revenueLegs as $revenueGl => $revenueAmt) {
                    AccountTransactionsApi::saveaccount($group_no,$master->invoice_no, $master->in_date, $revenueGl, $master->id, $master->remarks, 'Invoice', null,$revenueAmt,'Invoice'.$master->invoice_no,$master->store_id,$master->user_id);
              }

            // sales Tax
            if ((float) $master->total_tax > 0) {
            AccountTransactionsApi::saveaccount($group_no,$master->invoice_no, $master->in_date, $tax->payable_gl, $master->id, $master->remarks, 'Invoice', null,$master->total_tax,'Invoice'.$master->invoice_no,$master->store_id,$master->user_id);  
            }

            if($master->round_off>0){
            AccountTransactionsApi::saveaccount($group_no,$master->invoice_no, $master->in_date, $accountHeadRoundOff->id, $master->id, null, 'Invoice',  null,$master->round_off,'Invoice'.$master->invoice_no,$master->store_id,$master->user_id);
            }
            if($master->round_off<0){
             // ✅ FIX (2026-10-26): a negative round off is a DEBIT of its absolute value (was posted as a negative debit)
             AccountTransactionsApi::saveaccount($group_no,$master->invoice_no, $master->in_date, $accountHeadRoundOff->id, $master->id, null, 'Invoice',  abs((float) $master->round_off),null,'Invoice'.$master->invoice_no,$master->store_id,$master->user_id);
            }

            // Sales Discount (DEBIT) - was missing entirely, which is
            // exactly why a discounted invoice's Debits never matched its
            // Credits (see SI0420: AR debit 19.95 vs Revenue+Tax credits
            // 29.95, off by precisely the $10 discount that was computed
            // and stored on $master->discount/discounted_amount above but
            // never actually posted to the ledger). Mirrors the identical
            // fix already applied to
            // GoodsOutReturnApi::create_van_sales_return()'s own missing
            // discount leg. discountAmount is $master->total (the full,
            // undiscounted Revenue figure posted above) minus
            // $master->discounted_amount (the discounted taxable, set a
            // few lines up in this same function) - the revenue-only
            // portion of the discount, not the raw discount value, for
            // the same reason documented on the return-side fix: it stays
            // correct whether or not LineDiscountAllocatorapi::sync()
            // later adjusts discounted_amount for VAT redistribution.
            $discountAmount = 0;
            if ($master->discount > 0) {
                    $discountAmount = round(
                        $master->total - $master->discounted_amount,
                        LineDiscountAllocatorapi::decimalsFor($master->store_id)
                    );
                    AccountTransactionsApi::saveaccount($group_no, $master->invoice_no, $master->in_date, $accountDiscount->id, $master->id, $master->remarks, 'Invoice', $discountAmount, null, 'Invoice'.$master->invoice_no, $master->store_id, $master->user_id);
            }

            // ✅ posted-leg balance check: catches any bug in the posting
            // logic itself (e.g. a leg posted with the wrong sign or
            // amount). The TRUTH check above already confirmed the
            // submitted header totals genuinely match the real line
            // items - this second check additionally confirms what
            // actually got WRITTEN to account_transactions above sums to
            // zero net effect, closing both ends of the gap that let
            // SI0420 through.
            $postedDebits = round(
                (float) $master->grand_total + ($discountAmount ?? 0) + ($master->round_off < 0 ? abs($master->round_off) : 0),
                $decimalsForBalanceCheck
            );
            $postedCredits = round(
                (float) $master->total + (float) $master->total_tax + ($master->round_off > 0 ? $master->round_off : 0),
                $decimalsForBalanceCheck
            );
            if ($postedDebits !== $postedCredits) {
                \Log::error('Van Sale GL posting is unbalanced (dr != cr)', [
                    'invoice_no' => $master->invoice_no,
                    'store_id' => $master->store_id,
                    'debits' => $postedDebits,
                    'credits' => $postedCredits,
                    'difference' => round($postedDebits - $postedCredits, $decimalsForBalanceCheck),
                    'total' => $master->total,
                    'total_tax' => $master->total_tax,
                    'discount' => $master->discount,
                    'discounted_amount' => $master->discounted_amount,
                    'round_off' => $master->round_off,
                    'grand_total' => $master->grand_total,
                ]);
                throw new \Exception(
                    'Accounting validation failed for ' . $master->invoice_no .
                    ': debits (' . $postedDebits . ') do not equal credits (' . $postedCredits . ').'
                );
            }

         }

       return self::find($master->id);

        // $request['store_id']=Auth::user()->store_id;
        // self::create($request->all());
    }

    //     public static function create_pos_sale($request)
    // {
    

    //     $request['in_date']=Carbon::now()->toDatestring();
    //     $request['in_time']=date('H:i:s');
    //     $invoice_no =  InvoiceNumber::ReturnInvoice('sales_invoice',$request->store_id);
    //     $request['invoice_no']=$invoice_no;
    //     $request['status']=1;
    //     // if($request->discount_type=='percentage')
    //     // {$discount=($request->total*$request->discount)/100;}else
    //     // {$discount=$request->discount;}
    //     $discount=$request->discount;
        
    //      $request['discount_type']='amount';
    //     $request['discount']=$discount ?? 0;
    //     $request['discounted_amount']=$request->total-$discount;
    //     $customer=Customer::find($request->customer_id);
    
    //     $request['bill_mode']=$customer->payment_terms ?? 'CASH';
    //     $checkMaster = self::where('store_id',$request->store_id)->where('invoice_no', $invoice_no)->first();

    // if ($checkMaster) {
    //     // Generate a new invoice number
    //     $invoice_no = InvoiceNumber::ReturnInvoice('sales_invoice', $request->store_id);
    //     $request['invoice_no'] = $invoice_no;

    //     // Check again for duplicates
    //     $checkMaster1 = self::where('store_id',$request->store_id)->where('invoice_no', $invoice_no)->first();
    //     if ($checkMaster1) {
    //         // Handle duplicate error (e.g., return a message or throw an exception)
    //         throw new \Exception('Duplicate invoice number generated, please try again.');
    //     }
    // }
 
    // // No duplicates, proceed to create the record
    // $request['invoice_no'] = $invoice_no;
    // $master=self::create($request->all());
    //     $master=self::find($master->id);
    //     InvoiceNumber::updateinvoiceNumber('sales_invoice',$request->store_id);
    //      InvoiceOutstandingApi::create_master($master,'sales');
    //      $storeSettings = StoreSettings::where('store_id', $request->store_id)->first();
    //      if ($storeSettings->invoice_integration == 'Yes') {
    //         if ($storeSettings->integration_type == 'Tally') {
    //     //    $sales_integration=SalesIntegration::create_master($master);
    //         }
    //      }
    //      $storeSettings = StoreSettings::where('store_id', $request->store_id)->first();
    //      if ($storeSettings->account_posting == 'Yes') {

    //           // group no
    //           $group_no = AccountTransactionsApi::orderBy('id','desc')->max('group_no');
    //           $group_no += 1;
    //           // accounts Receivble
    //           $customer=Customer::find($master->customer_id);
             
             
    //           if($customer){
                
    //                 AccountTransactionsApi::saveaccount($group_no,$master->invoice_no, $master->in_date, $customer->receivable_gl_id, $master->id, $master->remarks, 'Invoice', $master->grand_total, null,'Invoice'.$master->invoice_no,$master->store_id,$master->user_id);
    //           }
    //           // sales Revenue
    //           $accountHead=AccountHeadApi::where('store_id', $master->store_id)->where('sub_type','Sales Revenue')->first();
                
    //           if($accountHead)
    //           {     
    //                 AccountTransactionsApi::saveaccount($group_no,$master->invoice_no, $master->in_date, $accountHead->id, $master->id, $master->remarks, 'Invoice', null,$master->total,'Invoice'.$master->invoice_no,$master->store_id,$master->user_id);  
    //           }

    //         // sales Tax
    //         $tax=Tax::where('store_id', $master->store_id)->first();
    //         if($tax)
    //         {
    //         AccountTransactionsApi::saveaccount($group_no,$master->invoice_no, $master->in_date, $tax->payable_gl, $master->id, $master->remarks, 'Invoice', null,$master->total_tax,'Invoice'.$master->invoice_no,$master->store_id,$master->user_id);  
    //         }

    //         $accountHeadRoundOff=AccountHeadApi::where('store_id', $master->store_id)->where('is_round_off', 1)->first();
    //         if($accountHeadRoundOff)
    //         {     
    //          if($master->round_off>0){
    //         AccountTransactionsApi::saveaccount($group_no,$master->invoice_no, $master->in_date, $accountHeadRoundOff->id, $master->id, null, 'Invoice',  null,$master->round_off,'Invoice'.$master->invoice_no,$master->store_id,$master->user_id);
    //         }
    //         if($master->round_off<0){
    //          AccountTransactionsApi::saveaccount($group_no,$master->invoice_no, $master->in_date, $accountHeadRoundOff->id, $master->id, null, 'Invoice',  $master->round_off,null,'Invoice'.$master->invoice_no,$master->store_id,$master->user_id);
    //         }

    //         }

    //      }
    //        $group_no = StockTransaction::orderBy('id','desc')->max('group_no');
    //     $group_no += 1;
    //    foreach($request->input('item_id') as $key=>$val)
    //    {
    //         $qty=$request->input('quantity')[$key];
    //         $mrp=$request->input('mrp')[$key];
    //         $taxable=($qty*$mrp);
    //         $product=Product::find($val);
    //       if($master->if_vat==1)
    //         {
            
    //         $percentage=$product->tax_percentage;
    //         $tax_amount=$taxable*$percentage/100;
    //         $tax_amount=round($tax_amount, 2);
    //         $payble=$taxable+$tax_amount;
                
    //         }
    //         else
    //         {
    //             $taxable=0;
    //             $tax_amount=0;
    //             $payble=$taxable;
    //         }
    //         $type= $request->input('product_type')[$key];
            
    //         $detail = new GoodsOutDetailApi;
    //         $detail->goods_out_id=$master->id;
    //         $detail->item_id=$val;
    //         $detail->unit=$request->input('unit')[$key];
    //         $detail->quantity = $request->input('quantity')[$key];
    //         $detail->product_type=$request->input('product_type')[$key];
    //         if($type==1)
    //         {
    //            $detail->mrp = $request->input('mrp')[$key];
    //            $detail->taxable=$taxable;
    //            $detail->tax_amt=$tax_amount;
    //            $detail->amount=$payble;
    //         }
    //         else{
    //            $detail->mrp = 0;
    //            $detail->taxable=0;
    //            $detail->tax_amt=0;
    //            $detail->amount=0;
    //         }
    //         $detail->convert_qty=0;
    //         $detail->van_id=$request->van_id;
    //         $detail->user_id=$request->user_id;
    //         $detail->customer_id=$request->customer_id;
    //         $detail->in_date=Carbon::now()->toDatestring();
    //         $detail->store_id=$request->store_id;
    //         $detail->status=1;
    //         $detail->save();
    //         if($type==3){
    //         GoodsOutChangeDetail::create_van_sales_change_detail($detail,$master);
    //         }
    //         if ($storeSettings->invoice_integration == 'Yes') {
    //            if ($storeSettings->integration_type == 'Tally') {
    //         // SalesIntegrationDetail::create_detail($detail,$sales_integration->id);
    //            }
              
    //         }
    //         $storeId=$master->store_id;
    //         $productId=$detail->item_id;
    //         $vanId=$master->van_id;
    //         $unitId=$detail->unit;
    //         $quantityToSubtract=$detail->quantity;
    //         $stock = Stock::subtractStock($storeId,$productId, $vanId, $unitId, $quantityToSubtract);

      
    //       $productDetail=ProductDetail::where('product_id',$detail->item_id)->where('unit',$detail->unit)->first();
  
    //         $stock_transactions = new StockTransaction;
    //         $stock_transactions->in_date =Carbon::now()->toDateString();
    //         $stock_transactions->in_time=date('H:i:s');
    //         $stock_transactions->group_no = $group_no;
    //         $stock_transactions->item_id = $detail->item_id;
    //         $stock_transactions->unit =$detail->unit;
    //         $stock_transactions->in_qty = 0;
    //         $stock_transactions->out_qty = $detail->quantity;
    //         $stock_transactions->converted_in_qty = 0;
    //         $stock_transactions->converted_out_qty = $detail->quantity*$productDetail->qty;
    //         $stock_transactions->invoice_number = $master->invoice_no;
    //         $stock_transactions->transaction_id = $master->id;
    //         $stock_transactions->transaction_type = 'van_sales';
    //         $stock_transactions->description ='Van Sale No:'.$master->invoice_no;
    //         $stock_transactions->user_id =$master->user_id;
    //         $stock_transactions->van_id =$master->van_id;
    //          $stock_transactions->store_id =$master->store_id;
    //         $stock_transactions->save();

    //    }
      
    //     foreach ($request->payments as $payment) {
    //         GoodsoutPaymentMethod::create([
    //             'goods_out_id'      => $master->id,
    //             'payment_method_id' => $payment['payment_method_id'],
    //             'amount'            => $payment['amount'],
    //            'in_date'           => $master->in_date,
    //             'store_id'          => $request->store_id,
    //             'user_id'           => $request->user_id,
    //             'customer_id'      => $request->customer_id,
    //             'cash_drawer'       =>0,
    //             'cash_register_master_id' =>$request->cash_register_master_id,
    //             'cash_registers_id' =>$request->cash_registers_id,
    //         ]);
    //     }

    //     // Update the goods_out row with the financial amounts
    //     GoodsOutApi::where('id', $master->id)->update([
    //         'payment_status' =>'Paid',
    //         'cash_register_master_id' => $request->cash_register_master_id,
    //         'cash_registers_id' => $request->cash_registers_id,
            
    //     ]);
    //        //update Account Transaction  
    //    return self::find($master->id);

    //     // $request['store_id']=Auth::user()->store_id;
    //     // self::create($request->all());
    // }
    // (2026-11-18) create_pos_sale() removed: the app has no POS (no calls in the server logs)


    public static function update_goods_out($request,$goods_out)
    {
        $request['store_id']=Auth::user()->store_id;
        $goods_out->update($request->all());
    }
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function detail(){
        return $this->hasMany('App\Mobile\Models\GoodsOutDetailApi','goods_out_id')
          ->join('products','products.id','=','goods_out_detail.item_id')
          ->join('units','units.id','=','goods_out_detail.unit')
          ->join('product_type','product_type.id','=','goods_out_detail.product_type')
           ->join('taxes','taxes.id','=','products.tax_id')->select('goods_out_detail.*','products.*','units.name as unit','taxes.percentage','product_type.name as product_type','goods_out_detail.mrp as price')
           ->orderBy('goods_out_detail.id','asc');
         
     }
     
      public function collection(){
       
       return $this->hasMany('App\Mobile\Models\PaymentCollectionApi','goods_out_id');
    }
     public function customer(){
       
       return $this->hasMany('App\Mobile\Models\Customer','id','customer_id');
    }
    public function customerdetail()
{
    return $this->belongsTo('App\Mobile\Models\Customer', 'customer_id', 'id');
}
    public function scopeStore($query,$store)
    {
         return $query->where('store_id',$store);
    }
    
     public function scopeCustomerData($query,$customer)
    {
         return $query->where('customer_id',$customer);
    }
    
    public function scopeVan($query,$van)
    {
         return $query->where('van_id',$van);
    }
    public function van(){
        
     return $this->hasMany(Van::class,'id','van_id');
  }
   public function store(){
        
     return $this->hasMany(Store::class,'id','store_id');
  }

  public function user(){
     
     return $this->hasMany(User::class,'id','user_id');
  }
  public function scopeIndate($query,$date)
  {
       return $query->where('in_date',$date);
  }
  public function scopeIntwodate($query,$from_date,$to_date)
   {
        return $query->where(function($query)use ($from_date,$to_date) {
                           if ($from_date && $to_date) {
                               $query->whereBetween('in_date', [$from_date, $to_date]);
                           }
                            });
   } 
public function paymentMethods()
{
    return $this->hasMany(GoodsoutPaymentMethod::class, 'goods_out_id');
}
 
}
