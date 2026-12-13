@extends('layouts.layout')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .totals-summary {
        background-color: #f4f6fb;
        border: 1px solid #e7eaf3;
        border-radius: 8px;
        padding: 1.25rem;
    }
    .totals-summary .totals-label {
        display: block;
        font-size: 11px;
        font-weight: 600;
        letter-spacing: .03em;
        color: #6b7280;
        text-transform: uppercase;
        margin-bottom: 6px;
    }
    .totals-summary .totals-label-highlight {
        color: #4f46e5;
    }
    .totals-summary .form-control,
    .totals-summary .form-select {
        background-color: #fff;
    }
    .totals-summary .totals-readonly {
        background-color: #e9ecef;
    }
    .totals-summary .grand-total-box {
        background-color: #eef0ff;
        border-color: #c7ccf7;
        color: #1f2937;
        font-weight: 600;
    }
    .totals-summary input.form-control {
        text-align: right !important;
    }

    /* Compact row height for the line-items table — the admin theme's
       default table/cell padding (and select2's own default sizing) was
       adding a lot of vertical whitespace per row, making a 6-row table
       tall enough to force page scroll. Scoped to #editable-table only. */
    #editable-table th,
    #editable-table td {
        padding: 0.5rem 0.6rem;
        vertical-align: middle;
    }
    #editable-table .form-control,
    #editable-table select.form-control {
        padding: 0.375rem 0.6rem;
        height: 38px;
        line-height: 1.5;
    }
    #editable-table .select2-container {
        width: 100% !important;
    }
    #editable-table .select2-container .select2-selection--single {
        height: 38px;
        display: flex;
        align-items: center;
        padding: 0 0.6rem;
        border: 1px solid #ced4da;
        border-radius: 0.375rem;
    }
    #editable-table .select2-container .select2-selection--single .select2-selection__rendered {
        padding: 0;
        line-height: normal;
    }
    #editable-table .select2-container .select2-selection--single .select2-selection__arrow {
        height: 36px;
        right: 8px;
    }

    /* Right-align Qty, Rate and Amount, overriding any theme default that
       otherwise beats the Bootstrap text-end utility class. */
    #editable-table input.quantity,
    #editable-table input.mrp,
    #editable-table input.amount {
        text-align: right !important;
    }
</style>

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
@php
    // VAT % per product (products.tax_id -> taxes.percentage), same rate the server uses
    $soRetTaxRates = \App\Models\Tax::pluck('percentage', 'id');
@endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Edit Sales Return - {{ $soreturn->invoice_no }}</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                     
                    
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    
                    @if(session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Error!</strong> {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif
                    
                    <form class="form-sample" action="{{ url('so-return/update/'.$soreturn->id) }}" method="post" enctype="multipart/form-data" id="salesReturnForm">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="idempotency_token" id="salesReturnFormToken" value="">
                        
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="in_date"> Date</label>
                                <input type="date" class="form-control" name="in_date" id="in_date" value="{{ $soreturn->in_date }}" required>
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label for="vat_toggle">Customer</label>
                                <select class="form-control customer-select" name="customer_id">
                                    <option value="">Select Customer</option>
                                    @foreach($customers as $customer)
                                        <option value="{{ $customer->id }}" {{ $soreturn->customer_id == $customer->id ? 'selected' : '' }}>{{ $customer->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label for="vat_toggle">Store Location</label>
                                <select class="form-control" name="warehouse_id" id="warehouse_id">
                                    @foreach($warehouse as $warehous)
                                        <option value="{{$warehous->id}}" {{ $soreturn->warehouse_id == $warehous->id ? 'selected' : '' }}>{{$warehous->name}}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        
                        <div class="table-responsive">
                            <table class="table table-bordered" id="editable-table">
                                <thead class="thead-light">
                                    <tr>
                                        <th class="text-center" style="width: 5%;">#</th>
                                        <th class="text-center" style="width: 32%;">Product</th>
                                        <th class="text-center" style="width: 10%;">Unit</th>
                                        <th class="text-end" style="width: 10%;">Qty</th>
                                        <th class="text-center" style="width: 15%;">Type</th>
                                        <th class="text-end" style="width: 11%;">Rate</th>
                                        <th class="text-end" style="width: 12%;">Amount</th>
                                        <th class="text-center" style="width: 5%;"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($soreturn->soreturndetail as $index => $detail)
                                    <tr>
                                            <input type="hidden" name="detail_id[]" value="{{ $detail->id }}">

                                        <td class="text-center">{{ $index + 1 }}</td>
                                        <td>
                                            <select class="form-control item-select" name="item_id[]">
                                                <option value="">Select Product</option>
                                                @foreach($products as $product)
                                                    <option value="{{ $product->id }}" data-tax="{{ $soRetTaxRates[$product->tax_id] ?? 0 }}" {{ $detail->item_id == $product->id ? 'selected' : '' }}>{{ $product->name }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                      
                          <td width="12%">
    @php
        $units = $productDetails[$detail->item_id] ?? [];

        $selectedUnit = [
            'id' => $detail->unit_id,
            'name' => optional($detail->unitData)->name
        ];

        if (!collect($units)->pluck('id')->contains($selectedUnit['id'])) {
            array_unshift($units, $selectedUnit);
        }
    @endphp

    <select name="unit_id[]" class="form-control unit-select" required>
        @foreach ($units as $unit)
            <option value="{{ $unit['id'] }}" {{ $unit['id'] == $detail->unit_id ? 'selected' : '' }}>
                {{ $unit['name'] }}
            </option>
        @endforeach
    </select>
</td>
<td>
                                            <input type="text" class="form-control quantity text-end" name="quantity[]" value="{{ $detail->quantity }}" />
                                        </td>
                                        <td>
                                            <select class="form-control new_type" name="new_type[]">
                                                @foreach($returnType as $type)
                                                    <option value="{{ $type->id }}" {{ $detail->product_type == $type->id ? 'selected' : '' }}>
                                                        {{ $type->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td>
                                            <input type="number" class="form-control mrp text-end" name="mrp[]" value="{{ $detail->mrp }}" step="any"/>
                                            <input type="hidden" class="form-control tax_amt" name="tax_amt[]" value="{{ $detail->tax_amt }}" step="any"/>
                                        </td>
                                        <td>
                                            <input type="hidden" class="form-control taxable" name="taxable[]" value="{{ $detail->taxable }}" step="any" />
                                            <input type="text" class="form-control amount text-end" name="amount[]" value="{{ $detail->amount }}" step="any" readonly />
                                        </td>
                                        <td>
                                            <button class="btn btn-danger btn-sm delete-row"><i class="fas fa-trash"></i></button>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <button class="btn btn-primary mt-3" id="add-row">Add Row</button>
                        
                        <div class="totals-summary mt-4">
                            <div class="row g-3">
                                <div class="col">
                                    <label class="totals-label" for="total">Total</label>
                                    <input type="text" class="form-control text-end totals-readonly" id="total" name="total" value="{{ $soreturn->total }}" step="any" readonly>
                                </div>

                                <div class="col">
                                    <label class="totals-label" for="discount_type">Discount Type</label>
                                    <select class="form-control" name="discount_type" id="discount_type">
                                        <option value="1" {{ $soreturn->discount_type == 1 ? 'selected' : '' }}>Percentage</option>
                                        <option value="0" {{ $soreturn->discount_type == 0 ? 'selected' : '' }}>Amount</option>
                                    </select>
                                </div>

                                <div class="col">
                                    <label class="totals-label" for="discount">Discount Value</label>
                                    <input type="text" class="form-control text-end" id="discount" name="discount" value="{{ (int) $soreturn->discount_type === 1 ? (float) $soreturn->discount_percentage : (float) $soreturn->discount }}" step="any">
                                </div>

                                <div class="col">
                                    <label class="totals-label" for="sub_total">Sub Total</label>
                                    <input type="text" class="form-control text-end totals-readonly" id="sub_total" name="sub_total" value="{{ $soreturn->discounted_amount }}" step="any" readonly>
                                </div>

                                <div class="col">
                                    <label class="totals-label" for="total_tax">Total VAT</label>
                                    <input type="text" class="form-control text-end totals-readonly" id="total_tax" name="total_tax" value="{{ $soreturn->total_tax }}" step="any" readonly>
                                </div>

                                <div class="col">
                                    <label class="totals-label" for="round_off">Round Off</label>
                                    <input type="text" class="form-control text-end" id="round_off" name="round_off" value="{{ $soreturn->round_off }}">
                                </div>

                                <div class="col">
                                    <label class="totals-label totals-label-highlight" for="grand_total">Grand Total</label>
                                    <input type="text" class="form-control text-end grand-total-box" id="grand_total" name="grand_total" value="{{ $soreturn->grand_total }}" readonly>
                                </div>
                            </div>
                        </div>

                        <div class="mt-3 mb-2">
                            <label for="narration">Narration:</label>
                            <input type="text" class="form-control" id="narration" name="narration" value="{{ $soreturn->narration }}">
                        </div>
                        
                        <div class="submitbutton">
                            <button type="submit" class="btn btn-warning mb-2" id="updateBtn">Update </button>
                            <button type="button" class="btn btn-success mb-2" id="confirmBtn" onclick="confirmReturn()">Confirm</button>
                            <a href="{{ url('so-return') }}" class="btn btn-danger mb-2">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@include('partials.discount-hint')   {{-- (2026-11-20) live "10% of 253.75 = 25.38" under the discount box --}}
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function () {
    const taxRate = 0.05;

    // Initialize select2 for item selection
    $('.item-select').select2({
        placeholder: "Select a product",
        allowClear: true
    });
    $('.customer-select').select2({
        placeholder: "Select a Customer",
        allowClear: true
    });

    // Prevent form submission on Enter key press
    $(document).on('keydown', '.form-sample', function (event) {
        if (event.key === 'Enter' && event.target.tagName !== 'TEXTAREA') {
            event.preventDefault();
        }
    });

    // Disable Update button on normal form submission (the Confirm path
    // handles its own disabling in confirmReturn() since it reassigns the
    // form's action/method before submitting).
    $('#salesReturnForm').on('submit', function () {
        $('#updateBtn').prop('disabled', true).text('Updating...');
        $('#confirmBtn').prop('disabled', true);
    });

    // Add a new row
    $('#add-row').on('click', function (event) {
        event.preventDefault();
        const newRow = `
        <tr>
            <input type="hidden" name="detail_id[]" value="">

            <td>#</td>
            <td>
                <select class="form-control item-select" name="item_id[]">
                    <option value="">Select Product</option>
                    @foreach($products as $product)
                        <option value="{{ $product->id }}" data-tax="{{ $soRetTaxRates[$product->tax_id] ?? 0 }}">{{ $product->name }}</option>
                    @endforeach
                </select>
            </td>
            <td>
                <select class="form-control unit-select" name="unit_id[]"></select>
            </td>
            <td><input type="text" class="form-control quantity text-end" name="quantity[]" step="any" /></td>
            <td>
                <select class="form-control new_type" name="new_type[]">
                    @foreach($returnType as $type)
                        <option value="{{ $type->id }}">{{ $type->name }}</option>
                    @endforeach
                </select>
            </td>
            <td><input type="text" class="form-control mrp text-end" name="mrp[]" step="any" />
                <input type="hidden" class="form-control tax_amt" name="tax_amt[]" step="any"/>
            </td>
            <td>
                <input type="hidden" class="form-control taxable" name="taxable[]" step="any" />
                <input type="text" class="form-control amount text-end" name="amount[]" step="any" readonly />
            </td>
            <td><button class="btn btn-danger btn-sm delete-row"><i class="fas fa-trash"></i></button></td>
        </tr>`;
        
        $('#editable-table tbody').append(newRow);
        updateRowNumbers();
       $('#editable-table tbody tr:last .item-select').select2();
    });

    // Delete a row
    $(document).on('click', '.delete-row', function () {
        $(this).closest('tr').remove();
        updateRowNumbers();
        calculateTotal();
    });

    // Update row numbers
    function updateRowNumbers() {
        $('#editable-table tbody tr').each(function (index) {
            $(this).find('td:first').text(index + 1);
        });
    }
    
    // Totals: see soRetCalcTotals() below (server-matching calculation)
    function calculateTotal() { soRetCalcTotals(); }

    // Handle product change to fetch units
    $(document).on('change', '.item-select', function () {
        const selectedProductId = $(this).val();
        const $unitSelect = $(this).closest('tr').find('.unit-select');
        $unitSelect.empty();

        if (selectedProductId) {
            $.ajax({
                url: '{{ route("get-product-units") }}',
                method: 'GET',
                data: { product_id: selectedProductId },
                success: function (response) {
                    $unitSelect.empty();
                    $unitSelect.append(`<option value="">Select Unit</option>`);
                    
                    if (response.units && response.units.length > 0) {
                        response.units.forEach(unit => {
                            $unitSelect.append(`<option value="${unit.id}">${unit.name}</option>`);
                        });
                        
                        if (response.units.length === 1) {
                            $unitSelect.val(response.units[0].id).trigger('change');
                        }
                    }
                }
            });
        }
    });
});

function generateIdempotencyToken() {
    if (window.crypto && crypto.randomUUID) {
        return crypto.randomUUID();
    }
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
        let r = Math.random() * 16 | 0;
        let v = c === 'x' ? r : (r & 0x3 | 0x8);
        return v.toString(16);
    });
}

function confirmReturn() {
    if (confirm('Are you sure you want to confirm this sales return? This will post accounting entries and cannot be edited after confirmation.')) {
        var confirmBtn = document.getElementById('confirmBtn');
        var updateBtn = document.getElementById('updateBtn');

        // Disable both buttons immediately - this form is shared between
        // Update and Confirm, so a stray double-click (or a click on
        // Update right after Confirm) could otherwise fire a second
        // submission before the page navigates away.
        if (confirmBtn) { confirmBtn.disabled = true; confirmBtn.textContent = 'Confirming...'; }
        if (updateBtn) { updateBtn.disabled = true; }

        var form = document.getElementById('salesReturnForm');
        form.action = '{{ url("so-return/confirm/".$soreturn->id) }}';
        form.method = 'POST';

        // Fresh token per confirm attempt (this is a single edit page, not
        // a reused modal, but generating it here rather than once on page
        // load also covers the case where the same page is left open and
        // Confirm is clicked more than once across separate attempts).
        document.getElementById('salesReturnFormToken').value = generateIdempotencyToken();

        var methodInput = document.createElement('input');
        methodInput.type = 'hidden';
        methodInput.name = '_method';
        methodInput.value = 'POST';
        form.appendChild(methodInput);
        
        form.submit();
    }
}
</script>
<script>
// ============================================================
// ✅ FIX (2026-10-15): totals calculated EXACTLY like the server
// (GoodsOutController::soReturnApplyHeaderFromLines), zero tolerance:
//   line taxable = round(qty x rate)        (currency decimals)
//   line VAT     = round(taxable x product VAT %)
//   total        = sum of the rounded line taxables
//   discount     = % of total (rounded) or the amount entered
//   discount spread line by line, leftover on the largest line
//   VAT          = discounted lines x each product's VAT %, rounded ONCE
//   grand total  = sub total + VAT + round off
// The old code used a flat 5% and added unrounded lines, so the screen
// could be 0.01 off the server (e.g. 422.89 vs 422.90) and was rejected.
// ============================================================
var soRetDec = {{ (int) (\App\Models\Currancy::Store()->where('is_default', 1)->whereNull('deleted_at')->value('no_of_decimals') ?? 2) }};

function soRetRound(v, d) {
    var n = Number(v);
    if (!isFinite(n)) return 0;
    var f = Math.pow(10, d);
    var x = Number((Math.abs(n) * f).toPrecision(15));
    return (n < 0 ? -1 : 1) * Math.round(x) / f;
}
function soRetNum(v) {
    var n = parseFloat(String(v === undefined || v === null ? '' : v).replace(/,/g, ''));
    return isNaN(n) ? 0 : n;
}
function soRetRate($row) {
    return soRetNum($row.find('.item-select option:selected').data('tax'));
}
function soRetCalcRow($row) {
    var d = soRetDec;
    var taxable = soRetRound(soRetNum($row.find('.quantity').val()) * soRetNum($row.find('.mrp').val()), d);
    var tax = soRetRound(taxable * soRetRate($row) / 100, d);
    $row.find('.taxable').val(taxable.toFixed(d));
    $row.find('.tax_amt').val(tax.toFixed(d));
    $row.find('.amount').val(soRetRound(taxable + tax, d).toFixed(d));
}
function soRetCalcTotals() {
    var d = soRetDec, lines = [];
    $('#editable-table tbody tr').each(function () {
        var $row = $(this);
        if (!$row.find('.taxable').length) return;
        lines.push({ t: soRetRound(soRetNum($row.find('.taxable').val()), d), rate: soRetRate($row) });
    });
    var total = soRetRound(lines.reduce(function (a, l) { return a + l.t; }, 0), d);
    var disc = soRetNum($('#discount').val());
    var discount = (parseInt($('#discount_type').val(), 10) === 1)
        ? soRetRound(total * disc / 100, d)
        : soRetRound(disc, d);
    var sub = soRetRound(total - discount, d);

    var allocSum = 0, largest = -1;
    lines.forEach(function (l, i) {
        var share = total > 0 ? soRetRound(discount * l.t / total, d) : 0;
        l.alloc = soRetRound(l.t - share, d);
        allocSum += l.alloc;
        if (largest < 0 || l.t > lines[largest].t) largest = i;
    });
    var residual = soRetRound(sub - allocSum, d);
    if (largest >= 0 && residual !== 0) lines[largest].alloc = soRetRound(lines[largest].alloc + residual, d);

    var vat = soRetRound(lines.reduce(function (a, l) { return a + l.alloc * l.rate / 100; }, 0), d);
    var grand = soRetRound(sub + vat + soRetNum($('#round_off').val()), d);

    $('#total').val(total.toFixed(d));
    $('#sub_total').val(sub.toFixed(d));
    $('#total_tax').val(vat.toFixed(d));
    $('#grand_total').val(grand.toFixed(d));
}
// Event wiring - replaces the old per-row / total / round-off handlers
$(document).on('keyup change', '#editable-table .quantity, #editable-table .mrp', function () {
    soRetCalcRow($(this).closest('tr'));
    soRetCalcTotals();
});
$(document).on('change', '#editable-table .item-select', function () {
    soRetCalcRow($(this).closest('tr'));
    soRetCalcTotals();
});
$(document).on('keyup change', '#discount, #discount_type, #round_off', soRetCalcTotals);
$(document).on('click', '.delete-row', function () { setTimeout(soRetCalcTotals, 0); });

// recompute once on load so the screen shows the server's figures
$(function () { $('#editable-table tbody tr').each(function () { soRetCalcRow($(this)); }); soRetCalcTotals(); });
</script>
@endsection