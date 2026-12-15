@extends('layouts.layout')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    /* ✅ Card-style info display, matching the reference design (Request
       No / Date / Van / Requested By style cards) -- reused for both the
       header fields and the amount summary fields below. */
    .info-card {
        background: #fff;
        border: 1px solid #eef0f3;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06);
        padding: 14px 18px;
        height: 100%;
    }
    .info-card .info-label {
        display: block;
        font-size: 0.75rem;
        color: #8a92a3;
        margin-bottom: 4px;
        font-weight: 500;
        text-transform: none;
    }
    .info-card .info-value {
        font-size: 1rem;
        font-weight: 700;
        color: #2b2f38;
        margin: 0;
        line-height: 1.3;
    }
    /* Amount cards reuse the same shell but hold a real input/select
       instead of a plain value, so editable fields (Discount, Round Off)
       keep working exactly as before -- only the visual wrapper changes. */
    .info-card .info-value-input {
        border: none;
        background: transparent;
        padding: 0;
        font-size: 1rem;
        font-weight: 700;
        color: #2b2f38;
        width: 100%;
    }
    .info-card .info-value-input:focus {
        outline: none;
        box-shadow: none;
    }
    .info-card .info-value-select {
        font-size: 0.8rem;
        font-weight: 500;
        padding: 2px 6px;
        margin-bottom: 4px;
    }
    /* ✅ Compact summary bar -- copied from create_blade.php's
       .invoice-summary-bar so the edit page matches the create page
       exactly (Total/Discount/SubTotal/Tax/RoundOff/GrandTotal in one row). */
    .invoice-summary-bar {
        display: flex;
        flex-wrap: wrap;
        gap: 14px;
        align-items: flex-end;
        padding: 14px 16px;
        background: #f8f9fc;
        border: 1px solid #e3e6f0;
        border-radius: 6px;
        margin-top: 10px;
        margin-bottom: 16px;
    }
    .invoice-summary-bar .summary-item {
        display: flex;
        flex-direction: column;
        flex: 1 1 120px;
        min-width: 110px;
    }
    .invoice-summary-bar .summary-item label {
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        color: #6c757d;
        font-weight: 600;
        margin-bottom: 4px;
    }
    #componentTable .mrp[readonly],
    .invoice-summary-bar input[readonly],
    .invoice-summary-bar select:disabled {
        background-color: #e9ecef !important;
        opacity: 1;
        cursor: not-allowed;
    }
    .invoice-summary-bar .summary-item input {
        text-align: right;
    }
    .invoice-summary-bar .grand-total-item {
        flex: 1 1 140px;
    }
    .invoice-summary-bar .grand-total-item label {
        color: #3b3bcf;
    }
    .invoice-summary-bar .grand-total-item input {
        font-weight: 700;
        font-size: 15px;
        color: #3b3bcf;
        background-color: #eef0ff !important;
        border-color: #c3c8f5 !important;
    }
    @media (max-width: 768px) {
        .invoice-summary-bar .summary-item {
            flex: 1 1 45%;
        }
    }
</style>

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Sales Return</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                    @if ($errors->any())
          <div class="alert alert-danger">
            <ul>
              @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div><br /> 
          @endif
                    @if($message = Session::get('success'))
                        <div class="alert alert-success">
                            <p>{{ $message }}</p>
                        </div>
                    @endif
                    {{-- ✅ CONFIRMED FIX (2026-08-22): this blade only ever
                         displayed session('success') -- session('error')
                         (set by GoodsOutReturnController::cancel()'s catch
                         block, e.g. when hasConfirmedPaymentAllocation()
                         correctly blocks the cancel) was silently dropped,
                         since nothing here ever rendered it. The
                         validation was working correctly server-side the
                         whole time; the page just showed no visible
                         feedback when it fired. --}}
                    @if($errorMessage = Session::get('error'))
                        <div class="alert alert-danger">
                            <p>{{ $errorMessage }}</p>
                        </div>
                    @endif
                    <form class="form-sample"  action="{{ route('sales-return.update') }}" method="post" enctype="multipart/form-data" id="salesReturnForm" >
                    {{csrf_field()}}
<input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
                    <input type="hidden" class="form-control" id="salesReturnid" name="salesReturnid" value="{{$vansale->id}}" readonly>
                    <input type="hidden" class="form-control" id="customer_id" name="customer_id" value="{{$vansale->customer_id}}" readonly>
                    <div class="row mb-4">
                        <div class="col-md-3 col-sm-6 mb-3">
                            <div class="info-card">
                                <span class="info-label">Return No</span>
                                <p class="info-value">{{ $vansale->invoice_no }}</p>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6 mb-3">
                            <div class="info-card">
                                <span class="info-label">Date</span>
                                <p class="info-value">{{ sys_date($vansale->in_date) }}</p>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6 mb-3">
                            <div class="info-card">
                                <span class="info-label">Van</span>
                                <p class="info-value">
                                    @foreach($vansale->van as $van_detail)
                                        {{ $van_detail->name }}
                                    @endforeach
                                </p>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6 mb-3">
                            <div class="info-card">
                                <span class="info-label">Requested By</span>
                                <p class="info-value">
                                    @foreach($vansale->user as $user)
                                        {{ $user->name }}
                                    @endforeach
                                </p>
                            </div>
                        </div>
                     </div>

                     <div class="table-responsive">
                        <table class="table table-bordered" id="editable-table">
                            <thead class="thead-light">
                            <tr>
                <th class="text-center" style="width: 5%;">#</th>
                <th class="text-center" style="width: 25%;">Product</th>
                <th class="text-center" style="width: 10%;">Unit</th>
                <th class="text-center" style="width: 10%;">Type</th>
               
                <th class="text-center" style="width: 10%;">Qty</th>
                <th class="text-center" style="width: 10%;">New Qty</th>
                <th class="text-center" style="width: 15%;">New Type</th>

                <th class="text-center" style="width: 15%;">Rate</th>
              
            </tr>
                            </thead>
                            <tbody>
                                @if($vansale)
                                    @foreach($vansale->detail as $key => $van)
                                    <tr id="{{ $van->id }}">
                                        <td class="text-center">{{ $key + 1 }}</td>
                                        <td>
                                        {!! nl2br(e(wordwrap($van->name, 40, "\n", true))) !!}
                                        <input type="hidden" class="form-control item_id" name="item_id[]" value="{{ $van->item_id }}" step="any"/>
                                        </td>
                                        <td>
                                        {{ $van->unit}}
                                        <input type="hidden" class="form-control unit_id" name="unit_id[]" value="{{ $van->unit_id }}" step="any"/>    
                                        </td>
                                        <td>
                                        {{ $van->product_type}}
                                        <input type="hidden" class="form-control product_type" name="product_type[]" value="{{ $van->product_type_id }}" step="any"/> 
                                        </td>
                                        <td>
                                       
                                            <input type="hidden" class="form-control quantity" name="quantity[]" value="{{ $van->quantity }}" readonly/>
                                            <input type="text" class="form-control ded_quantity" name="ded_quantity[]" value="{{ $van->quantity }}" />
                                        </td>
                                        <td><input type="text" class="form-control stock" name="stock[]" /></td>
                                            <td>
<select class="form-control new_type_display" style="pointer-events:none; background-color:#e9ecef; opacity:1;">
    @foreach($returnType as $type)
        <option value="{{ $type->id }}" @selected($type->id == $van->product_type_id)>
            {{ $type->name }}
        </option>
    @endforeach
</select>
<input type="hidden" class="new_type_hidden" name="new_type[]" value="{{ $van->product_type_id }}" />

                                        <td><input type="number" class="form-control mrp" name="mrp[]" value="{{ $van->mrp }}" step="any" readonly/>
                                        
                                        <input type="hidden" class="form-control tax_amt" name="tax_amt[]" value="{{ $van->tax_amt }}" step="any"/>
                                        <input type="hidden" class="form-control taxable" name="taxable[]" value="{{ $van->taxable }}" step="any"/>
                                    </td>
                                        {{-- VAT rate % of this product (products.tax_id -> taxes.percentage), from the controller --}}
                                        <input type="hidden" class="tax_rate" value="{{ $taxRates[$van->item_id] ?? 0 }}"/>
                                        <input type="hidden" class="form-control amount" name="amount[]" value="{{ $van->amount }}"  step="any"/>
                                    </tr>
                                    @endforeach
                                @else
                                    <tr><td colspan="8">Sorry, No Records found!</td></tr>
                                @endif
                            </tbody>
                        </table>
                     </div>

                    
                      <div class="row mt-4">
                        <div class="col-12">
                            <div class="invoice-summary-bar">
                                <div class="summary-item">
                                    <label for="total">Total</label>
                                    <input type="text" class="form-control" id="total" name="total" value="{{ number_format($vansale->total,$currencyDecimals?? 2) }}" step="any" readonly>
                                </div>
                                <div class="summary-item">
                                    <label for="discount_type">Discount Type</label>
                                    <select class="form-control" id="discount_type" disabled>
                                        @php $isPct = \App\Support\Discount::isPercentType($vansale->discount_type); @endphp
                                        @if($isPct)
                                            <option selected value="1">Percentage</option>
                                            <option value="0">Amount</option>
                                        @else
                                            <option value="1">Percentage</option>
                                            <option selected value="0">Amount</option>
                                        @endif
                                    </select>
                                    <input type="hidden" name="discount_type" value="{{ $isPct ? 1 : 0 }}">
                                </div>
                                <div class="summary-item">
                                    <label for="discount">Discount Value</label>
                                    <input type="text" class="form-control" id="discount" name="discount" value="{{ number_format($vansale->discount,$currencyDecimals?? 2) }}" step="any" readonly>
                                </div>
                                <div class="summary-item">
                                    <label for="sub_total">Sub Total</label>
                                    @php
                                        if ($isPct) {
                                            $discountAmt = round(($vansale->total * $vansale->discount) / 100, $currencyDecimals ?? 2);
                                            $subTotal = $vansale->total - $discountAmt;
                                        } else {
                                            $subTotal = $vansale->total - $vansale->discount;
                                        }
                                    @endphp
                                    <input type="text" class="form-control" id="sub_total" name="sub_total"
                                           value="{{ number_format($subTotal,$currencyDecimals?? 2) }}" step="any" readonly>
                                </div>
                                <div class="summary-item">
                                    <label for="total_tax">Total Vat</label>
                                    <input type="text" class="form-control" id="total_tax" name="total_tax" value="{{ number_format($vansale->total_tax,$currencyDecimals?? 2) }}" step="any" readonly>
                                </div>
                                <div class="summary-item">
                                    <label for="round_off">Round Off</label>
                                    <input type="text" class="form-control" id="round_off" name="round_off" value="{{ number_format($vansale->round_off,$currencyDecimals?? 2) }}" readonly>
                                </div>
                                <div class="summary-item grand-total-item">
                                    <label for="grand_total">Grand Total</label>
                                    <input type="text" class="form-control" id="grand_total" name="grand_total" value="{{ number_format($vansale->grand_total,$currencyDecimals?? 2) }}" readonly>
                                </div>
                            </div>
                        </div>
                     </div>

                     <div class="row">
                        <div class="col-md-12 mb-3">
                            <label for="narration">Narration:</label>
                            <input type="text" class="form-control" id="narration" name="narration" value="{{ $vansale->narration ?? '' }}">
                        </div>
                     </div>

                      </div>
                      <div class="submitbutton">
                    <button type="submit" class="btn btn-primary mb-2 submit" id="submitBtn">Submit<i class="fas fa-save"></i>


</button>
{{-- ✅ CONFIRMED FIX (2026-08-22): Cancel button removed -- cancellation
     now lives only on the report page (van-salesreturn-report), backed by
     VanSaleReturnReportController::cancel(), which correctly handles both
     pending and confirmed returns in one consistent flow. --}}



                      </form>
            </div>
      
        </div>
    </div>
</div>
{{-- ✅ CONFIRMED FIX (2026-08-22): pre-existing bug, unrelated to the
     cancel/error-display fix above -- <div class="main-panel"> (line 5)
     was never closed anywhere in this file. Confirmed via a stack-based
     scan of every <div>/</div> in the file; this was the only one left
     unclosed. Harmless in most browsers (they auto-correct malformed
     nesting when rendering), but incorrect markup nonetheless. --}}
</div>
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>

      const currencyDecimals = {{ $currencyDecimals ?? 2 }};

// Helper function to format currency
function formatCurrency(value) {
    if (isNaN(value) || value === null) return '0.' + '0'.repeat(currencyDecimals);
    return value.toFixed(currencyDecimals);
}
    // On load: all new_type dropdowns are visually locked (pointer-events none via inline style)
    // They become interactive only when stock qty > 0
    window.addEventListener('load', function () {
        // nothing to disable — handled via CSS pointer-events
    });
</script>
{{-- ✅ CONFIRMED FIX (2026-08-22): removed the Cancel button's pre-check
     script along with the button itself -- see the comment near the
     removed button markup above. --}}
<script>

$(document).ready(function () {
    // Parse numbers that may carry thousands separators ("1,234.50").
    function num(v) {
        var n = parseFloat(String(v === undefined || v === null ? '' : v).replace(/,/g, ''));
        return isNaN(n) ? 0 : n;
    }

    // Row value = (remaining qty + New Qty) x rate, i.e. the full returned
    // quantity - splitting a line into two return types must not change what
    // the return is worth. VAT uses this product's own rate (hidden
    // .tax_rate, from products.tax_id -> taxes.percentage); this is the
    // UNDISCOUNTED tax, the discount is applied once in calculateTotal(),
    // exactly as the server recomputes it on submit.
    function calculateRowAmounts($row) {
        var qty  = num($row.find('.ded_quantity').val()) + num($row.find('.stock').val());
        var mrp  = num($row.find('.mrp').val());
        var rate = num($row.find('.tax_rate').val()) / 100;

        // ✅ FIX (2026-10-13): line values are kept at 6 decimals. They used
        // to be rounded to the currency here, so the header VAT became a sum
        // of per-line rounded VAT (e.g. 14.58 instead of 14.59 on SR5459) and
        // the server - which calculates VAT once on the total - rejected it.
        var rowAmount = rnd(qty * mrp, 6);
        var taxAmount = rnd(rowAmount * rate, 6);

        $row.find('.tax_amt').val(taxAmount.toFixed(6));
        $row.find('.taxable').val(rowAmount.toFixed(6));
        $row.find('.amount').val(rnd(rowAmount + taxAmount, 6).toFixed(6));
    }

    // Same rounding as PHP round(): half away from zero, after trimming
    // binary noise (1.005 * 100 = 100.49999... must still round up).
    function rnd(v, d) {
        var f = Math.pow(10, d);
        var x = Number((Math.abs(v) * f).toPrecision(15));
        return (v < 0 ? -1 : 1) * Math.round(x) / f;
    }

    $(document).on('keyup change', '.stock, .ded_quantity', function () {
        var $row = $(this).closest('tr');
        calculateRowAmounts($row);
        calculateTotal();
    });

    $(document).on('keyup', '.stock', function(){
        var stock = parseFloat($(this).val()) || 0;
        var quantity = parseFloat($(this).closest('tr').find('.quantity').val()) || 0;
        var ded_quantity = $(this).closest('tr').find('.ded_quantity');
        var newTypeDisplay = $(this).closest('tr').find('.new_type_display');
        var newTypeHidden = $(this).closest('tr').find('.new_type_hidden');

        if (stock > 0) {
            newTypeDisplay.css('pointer-events', 'auto').css('background-color', '').css('opacity', '1');
        } else {
            newTypeDisplay.css('pointer-events', 'none').css('background-color', '#e9ecef');
        }

        if(stock > quantity){
            alert('New quantity cannot be greater than Qty');
            $(this).val(0);
            stock = 0;
            newTypeDisplay.css('pointer-events', 'none').css('background-color', '#e9ecef');
        }

        // Sync hidden input whenever display select changes
        newTypeDisplay.off('change.sync').on('change.sync', function(){
            newTypeHidden.val($(this).val());
        });

        var exqty = quantity - stock;
        ded_quantity.val(exqty);

        calculateRowAmounts($(this).closest('tr'));
        calculateTotal();
    });

    // discount_type / discount / round_off are locked (read-only / disabled)
    // on the edit page -- no user input to react to here.

    function calculateTotal() {
        var totalTaxable = 0.00;
        var rawTax = 0.00;   // undiscounted VAT at each product's own rate

        $('#editable-table tbody tr').each(function() {
            // Unrounded, line by line, the same way the server adds them up.
            var mrp  = num($(this).find('.mrp').val());
            var rate = num($(this).find('.tax_rate').val());
            [num($(this).find('.ded_quantity').val()), num($(this).find('.stock').val())].forEach(function (q) {
                if (q > 0) {
                    var t = q * mrp;
                    totalTaxable += t;
                    rawTax       += t * rate / 100;
                }
            });
        });

        // Exactly the server's calculation (salesReturnUpdate): every step
        // rounded to the currency decimals, VAT worked out once on the total.
        var total = rnd(totalTaxable, currencyDecimals);
        $('#total').val(total.toFixed(currencyDecimals));

        var discountType = parseInt($('#discount_type').val()) || 0;
        var discount = num($('#discount').val());
        var discountAmt = (discountType === 1) ? rnd((total * discount) / 100, currencyDecimals) : discount;

        var subTotal = rnd(total - discountAmt, currencyDecimals);
        $('#sub_total').val(subTotal.toFixed(currencyDecimals));

        // VAT after discount: the undiscounted VAT scaled by (sub total / total).
        var vat = total > 0 ? rnd(rawTax * subTotal / total, currencyDecimals) : 0;
        $('#total_tax').val(vat.toFixed(currencyDecimals));

        var roundOff = num($('#round_off').val());
        var grandTotal = rnd(subTotal + vat + roundOff, currencyDecimals);
        $('#grand_total').val(grandTotal.toFixed(currencyDecimals));
    }

    // Recompute every row from its own product rate before the first total
    $('#editable-table tbody tr').each(function () { calculateRowAmounts($(this)); });

    // Initial calculation
    calculateTotal();
});

</script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Select the form by its class name
        const form = document.querySelector('.form-sample');

        // Add a keydown event listener to the form
        form.addEventListener('keydown', function (event) {
            // Check if the pressed key is "Enter" (key code 13)
            if (event.key === 'Enter') {
                // Prevent the default action (form submission)
                event.preventDefault();
            }
        });
    });
</script>
<script>
    document.getElementById('salesReturnForm').addEventListener('submit', function () {
        let submitButton = document.getElementById('submitBtn');
        submitButton.disabled = true; // Disable the button
        submitButton.innerHTML = 'Submitting...'; // Optional: Change button text
    });
</script>
@endsection
