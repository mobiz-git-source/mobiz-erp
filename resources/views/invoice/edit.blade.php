@extends('layouts.layout')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .erp-info-row {
        display: flex;
        flex-wrap: wrap;
        gap: 2rem;
        margin-bottom: 1.25rem;
    }
    .erp-info-item .erp-label {
        display: block;
        font-size: .72rem;
        font-weight: 700;
        letter-spacing: .06em;
        text-transform: uppercase;
        color: #8a90a2;
        margin-bottom: .15rem;
    }
    .erp-info-item .erp-value {
        font-size: .98rem;
        font-weight: 600;
        color: #2b2f3a;
    }
    .erp-totals-panel {
        background-color: #f7f8fc;
        border: 1px solid #e4e6ef;
        border-radius: .75rem;
        padding: 1.25rem 1.25rem .75rem;
        margin-top: 1rem;
    }
    .erp-totals-panel .erp-field-label {
        display: block;
        font-size: .7rem;
        font-weight: 700;
        letter-spacing: .05em;
        text-transform: uppercase;
        color: #8a90a2;
        margin-bottom: .35rem;
    }
    .erp-totals-panel .form-control,
    .erp-totals-panel .form-select {
        border-radius: .5rem;
        border: 1px solid #e4e6ef;
        height: calc(1.5em + .75rem + 2px);
        padding: .375rem .75rem;
        font-size: 1rem;
        line-height: 1.5;
        box-sizing: border-box;
    }
    .erp-totals-panel .erp-field-readonly {
        background-color: #eceef5;
        color: #4b5163;
    }
    .erp-totals-panel .erp-field-editable {
        background-color: #fff;
    }
    .erp-field-highlight {
        background-color: #eef0fd !important;
        border-color: #a9b2f5 !important;
        color: #3f3fc7 !important;
        font-weight: 700;
    }
    /* Explicit right-align for all numeric fields - not relying on
       Bootstrap's .text-end/.text-right utility classes, since the
       loaded theme CSS may be a different Bootstrap version than either
       of those, or may override them. */
    .quantity, .mrp, .taxable, .amount,
    .erp-totals-panel input[type="text"],
    .erp-totals-panel input[type="number"] {
        text-align: right !important;
    }
    .erp-totals-panel select {
        text-align: left;
    }
</style>

@section('content')
<div class="main-panel">
    <div class="content-wrapper">
        <div class="col-lg-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-12">
                            <h4 class="card-title">View Detail</h4>
                        </div>
                    </div>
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
                    @if($hasAllocation)
                        <div class="alert alert-danger">
                            <i class="fa fa-lock"></i>
                            A payment has already been allocated against this invoice, so it cannot be edited.
                            Reverse or cancel that payment first if changes are needed.
                            @if($blockingReceiptNo)
                                (Receipt No: {{ $blockingReceiptNo }})
                            @endif
                        </div>
                    @endif
                    <form class="form-sample" action="{{ route('invoice.update', $vansale->id) }}" method="POST" enctype="multipart/form-data">
                    {{csrf_field()}}

                    <input type="hidden" class="form-control" id="invoiceid" name="invoiceid" value="{{$vansale->id}}" readonly>
                    <input type="hidden" class="form-control" id="customer_id" name="customer_id" value="{{$vansale->customer_id}}" readonly>
                    <div class="erp-info-row">
                        <div class="erp-info-item">
                            <span class="erp-label">Invoice No</span>
                            <span class="erp-value">{{ $vansale->invoice_no }}</span>
                        </div>
                        <div class="erp-info-item">
                            <span class="erp-label">Van</span>
                            <span class="erp-value">
                                @foreach($vansale->van as $van_detail)
                                    {{ $van_detail->name }}
                                @endforeach
                            </span>
                        </div>
                        <div class="erp-info-item">
                            <span class="erp-label">User</span>
                            <span class="erp-value">
                                @foreach($vansale->user as $user)
                                    {{ $user->name }}
                                @endforeach
                            </span>
                        </div>
                     </div>
                     <div class="form-group col-md-3">
    <label for="vat_toggle">VAT:</label>
    <!-- <input type="checkbox" id="vat_toggle" name="vat_toggle" checked > -->
    <select class="form-control " name="vat_toggle" id="vat_toggle" @if($hasAllocation) disabled @endif >
                                               @if($vansale->if_vat==1)
                                                <option selected value="1">Vat </option>
                                                <option value="0">No Vat </option>
                                                @else
                                                <option  value="1">Vat </option>
                                                <option selected value="0">No Vat </option>
                                                @endif
                                               
                                                  
                                            </select>
</div>
                     <div class="table-responsive">
                        <table class="table table-bordered" id="editable-table">
                            <thead class="thead-light">
                            <tr>
                <th class="text-center" style="width: 5%;">#</th>
                <th class="text-center" style="width: 25%;">Product</th>
                <th class="text-center" style="width: 8%;">Unit</th>
                <th class="text-center" style="width: 10%;">Qty</th>
                <th class="text-center" style="width: 15%;">Rate</th>
                <!-- <th class="text-center" style="width: 15%;">Tax</th> -->
                <th class="text-center" style="width: 15%;">Total</th>
              
            </tr>
                            </thead>
                            <tbody>
                                @if($vansale)
                                    @foreach($vansale->goodsoutdetail as $key => $van)
                                    <tr id="{{ $van->id }}">
                                        <td class="text-center">{{ $key + 1 }}</td>
                                        <td>
                                        {!! nl2br(e(wordwrap($van->prodt->name, 40, "\n", true))) !!}
                                        <!-- <input type="hidden" class="form-control item_id" name="detail_id[]" value="{{ $van->detail_id }}" step="any"/> -->
                                         <input type="hidden" name="detail_id[]" value="{{ $van->id }}">

                                        <input type="hidden" class="form-control item_id" name="item_id[]" value="{{ $van->item_id }}" step="any"/>
                                        </td>
                                        <td>
                                        {{ $van->unitRel->name ?? '-' }}
                                        <input type="hidden" class="form-control unit_id" name="unit_id[]" value="{{ $van->unit_id }}" step="any"/>    
                                        </td>
                                        <td>
                                            <input type="text" class="form-control quantity text-end" name="quantity[]" value="{{ $van->quantity }}" readonly />
                                        </td>

                                            <td> 
                                            <input type="number" class="form-control mrp text-end" name="mrp[]" value="{{$van->mrp}}" step="any" @if($hasAllocation) disabled @endif />
                                            <input type="hidden" class="form-control tax_amt" name="tax_amt[]" value="{{$van->tax_amt}}" step="any">
                                        </td>
                                            

                                            
                                        <td>
                                        <input type="text" class="form-control taxable text-end" name="taxable[]" value="{{ $van->taxable }}"  step="any" readonly />
                                        <input type="hidden" class="form-control amount" name="amount[]" value="{{ $van->amount }}"  step="any" readonly />
                                       </td> 
                                        
                                    </tr>
                                    @endforeach
                                @else
                                    <tr><td colspan="8">Sorry, No Records found!</td></tr>
                                @endif
                            </tbody>
                        </table>
                     </div>

                    
                <div class="erp-totals-panel">
                     <div class="row g-3">
                        <div class="col-6 col-md">
                            <span class="erp-field-label">Total</span>
                            <input type="text" class="form-control erp-field-readonly text-end" id="total" name="total" value="{{ number_format($vansale->total, $currencyDecimals ?? 2) }}" step="any" readonly>
                        </div>

                        <div class="col-6 col-md">
                            <span class="erp-field-label">Discount Type</span>
                            <select class="form-select erp-field-editable" name="discount_type" id="discount_type" @if($hasAllocation) disabled @endif >
                                               @if($vansale->discount_type=='percentage')
                                                <option selected value="percentage">Percentage </option>
                                                <option value="amount">Amount </option>
                                                @else
                                                <option  value="percentage">Percentage </option>
                                                <option selected value="amount"> Amount</option>
                                                @endif

                                            </select>
                        </div>

                        <div class="col-6 col-md">
                            <span class="erp-field-label">Discount Value</span>
                            <input type="text" class="form-control erp-field-editable text-end" id="discount_percentage" name="discount_percentage" value="{{ number_format($vansale->discount_percentage,$currencyDecimals?? 2) }}" step="any" @if($hasAllocation) disabled @endif >
                            <!-- Computed discount amount (Total/Percentage-derived), kept in
                                 sync by calculateTotal() and submitted as goods_out.discount -
                                 no separate visible box needed since Discount Value + Sub Total
                                 already convey it. -->
                            <input type="hidden" id="discount" name="discount" value="{{ number_format($vansale->discount, $currencyDecimals?? 2) }}">
                        </div>

                        @php
                            // Flat discount
                            $subTotal = $vansale->total - $vansale->discount;
                        @endphp
                        <div class="col-6 col-md">
                            <span class="erp-field-label">Sub Total</span>
                            <input type="text" class="form-control erp-field-readonly text-end" id="sub_total" name="sub_total" value="{{ number_format($subTotal,$currencyDecimals?? 2) }}" step="any" readonly>
                        </div>

                        <div class="col-6 col-md">
                            <span class="erp-field-label">Total VAT</span>
                            <input type="text" class="form-control erp-field-readonly text-end" id="total_tax" name="total_tax" value="{{ number_format($vansale->total_tax,$currencyDecimals?? 2) }}" step="any" readonly>
                        </div>

                        <div class="col-6 col-md">
                            <span class="erp-field-label">Round Off</span>
                            <input type="text" class="form-control erp-field-editable text-end" id="round_off" name="round_off" value="{{ number_format($vansale->round_off,$currencyDecimals?? 2) }}" @if($hasAllocation) disabled @endif >
                        </div>

                        <div class="col-6 col-md">
                            <span class="erp-field-label">Grand Total</span>
                            <input type="text" class="form-control erp-field-highlight text-end" id="grand_total" name="grand_total" value="{{ number_format($vansale->grand_total,$currencyDecimals?? 2) }}" readonly>
                        </div>
                     </div>

                     <div class="row g-3 mt-1">
                         <div class="col-md-12">
                             <span class="erp-field-label">Narration</span>
                             <input type="text" class="form-control erp-field-editable" id="narration" name="narration" value="{{ $vansale->narration}}" @if($hasAllocation) disabled @endif >
                         </div>
                         <div class="col-md-12">
                             <span class="erp-field-label">Remarks</span>
                             <input type="text" class="form-control erp-field-editable" id="remarks" name="remarks" value="{{ $vansale->remarks}}" @if($hasAllocation) disabled @endif >
                         </div>
                     </div>
                </div>
                      <div class="submitbutton">
                    <button type="submit" class="btn btn-primary mb-2 submit" @if($hasAllocation) disabled title="Payment allocated - editing disabled" @endif >Submit<i class="fas fa-save"></i>


</button>

                      </form>
            </div>
      
        </div>
    </div>
</div>
@include('partials.discount-hint')   {{-- (2026-11-20) live "10% of 253.75 = 25.38" under the discount box --}}
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
var currencyDecimals = {{ $currencyDecimals ?? 2 }};

$(document).ready(function () {
    $('#discount_type').on('change', function () {
        calculateDiscount(); // Recalculate on discount type change
        calculateTotal();
    });

    $('#discount_percentage').on('keyup', function () {
        calculateDiscount(); // Recalculate on percentage value change
        calculateTotal();
    });
    // Recalculate row amounts and taxes when quantity changes
    $(document).on('keyup change', '.quantity', function () {
        var $row = $(this).closest('tr'); // Get the current row
        var quantity = parseFloat($row.find('.quantity').val()) || 0; // Get quantity
        var mrp = parseFloat($row.find('.mrp').val()) || 0; // Get MRP
     
       var vat= $('#vat_toggle').val();
       var taxRate = 0.05;
        if(vat==1){ var taxRate = 0.05;} else{ var taxRate = 0;}
        // Example tax rate (5%)

        // Calculate row amount and tax
        var rowAmount = quantity * mrp; // Calculate row amount
        var taxAmount = rowAmount * taxRate; // Calculate tax

        // Update tax amount and total amount for the row
        $row.find('.tax_amt').val(taxAmount.toFixed(currencyDecimals));
        
        $row.find('.taxable').val((rowAmount).toFixed(currencyDecimals));
        $row.find('.amount').val((rowAmount + taxAmount).toFixed(currencyDecimals));


        // Recalculate the overall totals
        calculateTotal();
    });


    $(document).on('keyup change', '.mrp', function () {
        var $row = $(this).closest('tr'); // Get the current row
        var quantity = parseFloat($row.find('.quantity').val()) || 0; // Get quantity
        var mrp = parseFloat($row.find('.mrp').val()) || 0; // Get MRP
      
       var vat= $('#vat_toggle').val();
       var taxRate = 0.05;
        if(vat==1){ var taxRate = 0.05;} else{ var taxRate = 0;}

        // Calculate row amount and tax
        var rowAmount = quantity * mrp; // Calculate row amount
        var taxAmount = rowAmount * taxRate; // Calculate tax

        // Update tax amount and total amount for the row
        $row.find('.tax_amt').val(taxAmount.toFixed(currencyDecimals));
        $row.find('.taxable').val((rowAmount).toFixed(currencyDecimals));
        $row.find('.amount').val((rowAmount + taxAmount).toFixed(currencyDecimals));

        // Recalculate the overall totals
        calculateTotal();
    });
    function calculateTax() {
    // Get VAT toggle value and subtotal
   
       var vat= $('#vat_toggle').val();
    var subTotal = parseFloat($('#sub_total').val()) || 0;

    // Set tax rate based on VAT toggle
    var taxRate = (vat == 1) ? 0.05 : 0;

    // Calculate total tax
    var totalTax = subTotal * taxRate;

    // Set total tax value with 2 decimal places
    $('#total_tax').val(totalTax.toFixed(currencyDecimals));
}

    function calculateDiscount() {
        let total = parseFloat($('#total').val().replace(/,/g, '')) || 0; // Parse total value
        let discountValue = parseFloat($('#discount_percentage').val()) || 0; // Parse discount percentage
        let discountType = $('#discount_type').val(); // Get selected discount type

        if (discountType === 'percentage') {
            // Calculate discount as percentage
            let calculatedDiscount = (total * discountValue) / 100;
            $('#discount').val(calculatedDiscount.toFixed(2)); // Update discount field
        } else if (discountType === 'amount') {
            // Use discount percentage field value directly as amount
            $('#discount').val(discountValue.toFixed(currencyDecimals));
        }
    }
    // Function to calculate totals and update summary fields
    function calculateTotal() {
    var total = 0.00; // Initialize total
    var totalTax = 0.00; // Initialize total tax

    // Calculate total from all rows
    $('.taxable').each(function () {
        total += parseFloat($(this).val()) || 0;
    });

    $('#total').val(total.toFixed(currencyDecimals)); // Update total

    // Get discount details
    var discountType = $('[name="discount_type"]').val(); // 'percentage' or 'amount'
    var discount_percentage=parseFloat($('#discount_percentage').val()) || 0; // Discount value
    var discountAmt = 0.000; // Initialize discount amount

    // Calculate discount amount directly from discount_percentage/discountType
    // every time - NOT from the (readonly) #discount field's existing value.
    // #discount is submitted to the server as goods_out.discount, so it must
    // always be recomputed and written back here, not just when the
    // discount_type/discount_percentage inputs themselves change - otherwise
    // editing MRP/quantity (or toggling VAT) while on Percentage mode leaves
    // #discount showing/submitting a stale figure that doesn't match the
    // sub_total/grand_total actually being saved for this invoice.
    if (discountType === 'percentage') {
        discountAmt = (total * discount_percentage) / 100; // Percentage discount
    } else if (discountType === 'amount') {
        discountAmt = discount_percentage; // Fixed amount discount
    }
    $('#discount').val(discountAmt.toFixed(currencyDecimals)); // Keep submitted value in sync

    // Calculate subtotal after discount
    var subTotal = total - discountAmt;
    $('#sub_total').val(subTotal.toFixed(currencyDecimals)); // Update subtotal

    // Calculate tax based on VAT toggle
   
    var vat = parseInt($('#vat_toggle').val()) || 0;

    var taxRate = (vat === 1) ? 0.05 : 0; // Tax rate: 5% if VAT enabled, else 0%
    totalTax = subTotal * taxRate; // Calculate total tax

    $('#total_tax').val(totalTax.toFixed(currencyDecimals)); // Update total tax

    // Calculate grand total
    var grandTotal = subTotal + totalTax;
    $('#grand_total').val(grandTotal.toFixed(currencyDecimals)); // Update grand total

    // Apply round-off adjustment
    applyRoundOff();
}

    // Function to handle round-off adjustment
    function applyRoundOff() {
        var grandTotal = parseFloat($('#grand_total').val()) || 0;
        var roundOff = parseFloat($('#round_off').val()) || 0;
        var adjustedGrandTotal = grandTotal + roundOff;

        $('#grand_total').val(adjustedGrandTotal.toFixed(currencyDecimals)); // Update adjusted grand total
    }

    // Trigger recalculation when the round-off value changes
    $('#round_off').on('keyup change', function () {
        var subTotal = parseFloat($('#sub_total').val()) || 0;
        var taxAmount = parseFloat($('#total_tax').val()) || 0;
        var roundOff = parseFloat($('#round_off').val()) || 0;

        var grandTotal = subTotal + taxAmount;
        var adjustedGrandTotal = grandTotal + roundOff;

        $('#grand_total').val(adjustedGrandTotal.toFixed(currencyDecimals));
    });
    $('#discount_type').on('change', function() {
    calculateTotal();
});
$('#vat_toggle').on('change', function() {
    calculateTotal();
});
$('#discount').on('keyup', function() {
    calculateTotal();
});
    // Prevent form submission on Enter key
    document.querySelector('.form-sample').addEventListener('keydown', function (event) {
        if (event.key === 'Enter' && event.target.tagName !== 'TEXTAREA') {
            event.preventDefault();
        }
    });

    // Initialize totals on page load
    calculateTotal();
});

</script>
@endsection
