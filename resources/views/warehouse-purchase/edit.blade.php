@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('warehouse-purchase._form-style')
<style>
    #componentTable td {
        padding: 0;
    }
    .btn-small {
        font-size: 20px;
        padding: 2px 5px;
    }

    .summary-strip {
        display: flex;
        flex-wrap: wrap;
        gap: 1rem;
        background: #f4f5f9;
        border: 1px solid #e5e7f0;
        border-radius: 6px;
        padding: 1rem 1.25rem;
    }
    .summary-field {
        flex: 1 1 0;
        min-width: 130px;
        display: flex;
        flex-direction: column;
    }
    .summary-field label {
        font-size: 0.7rem;
        font-weight: 600;
        letter-spacing: 0.03em;
        text-transform: uppercase;
        color: #6c7293;
        margin-bottom: 0.35rem;
    }
    .summary-field input.form-control[readonly],
    .summary-field select.form-control[disabled] {
        background-color: #e9eaf1;
    }
    .summary-field-highlight label {
        color: #5b4fd6;
    }
    .summary-field-highlight input.form-control {
        background-color: #eceafb;
        border-color: #c9c3f5;
        color: #5b4fd6;
        font-weight: 600;
    }

    /* Force right alignment on numeric fields regardless of Bootstrap
       version or any global .form-control rule that might otherwise
       win out over the .text-end utility class. */
    #componentTable input.quantity,
    #componentTable input.rate,
    #componentTable input.sa_price,
    #componentTable input.tax_amt,
    #componentTable input.amount,
    .summary-strip input.form-control {
        text-align: right !important;
    }
</style>
<style>
   
    .accrual-btn {
        display: none !important;
    }
    .accrual-btn.show-accrual {
        display: inline-block !important;
    }
      .get-price-btn {
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        flex-shrink: 0;
        padding: 2px;
        border-radius: 4px;
        transition: background-color 0.2s;
        position: absolute;
        right: 8px;
        background: white;
        z-index: 5;
    }
    
    .get-price-btn:hover {
        background-color: rgba(25, 135, 84, 0.1);
    }
    
    /* Ensure select has padding for the icon */
    .product-select {
        padding-right: 30px !important;
    }
    
    /* Container for product select and icon */
    .product-select-wrapper {
        display: flex;
        align-items: center;
        gap: 4px;
        width: 100%;
        position: relative;
    }
</style>

<div class="main-panel mz-panel">
    <div class="content-wrapper">
        <div class="mz wp-form">
            <div class="mz-hero">
              <div><h1>Edit {{ $purchase->invoice_no }}</h1><p>Active invoice · nothing is posted until it is confirmed</p></div>
              <div class="mz-right">
                <a href="{{ url('warehouse-purchase.view', $purchase->id) }}" class="mz-hb"><i class="mdi mdi-eye-outline"></i> View</a>
                @include('partials.back-link', ['url' => url('warehouse-purchase/list')])
              </div>
            </div>
            <div class="mz-card">
                <div class="wp-body">
                    @if (session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @elseif ($errors->any())
                        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                    @endif

                    <!-- Form Start -->
                    <form class="form-sample" action="{{ route('warehouse-purchase.update') }}" method="post" id="formId">
                        {{ csrf_field() }}
                        <input type="hidden" name="purchase_id" value="{{$purchase->id}}">

                        <div class="wp-sec">Invoice</div>
                        <div class="row mb-1">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="supplier" class="required">Select Supplier:</label>
                                    <select name="supplier_id" id="supplier_id" class="form-control product-select" required>
                                        @foreach($supplier as $supplier)
                                        @if($supplier->id==$purchase->supplier_id)
                                        <option selected value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                                        @else
                                            <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                                            @endif
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="in_date" class="required">Date:</label>
                                    <input type="date" class="form-control" name="in_date" id="in_date" value="{{$purchase->in_date}}" required>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="ref_no" class="required">Ref No:</label>
                                    <input type="text" class="form-control" name="ref_no" id="ref_no" value="{{$purchase->ref_no}}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="ref_date" class="required">Ref Date:</label>
                                    <input type="date" class="form-control" name="ref_date" id="ref_date"  value="{{$purchase->ref_date}}">
                                </div>
                            </div>
                        </div>

                        <!-- Product Stock Table -->
                        <div class="row">
                            <div class="col-md-12">
                                <div class="wp-sec">Items</div>
                                <div class="wp-lines"><table class="table" id="componentTable" width="100%">
                                    <thead>
                                        <tr>
                                            <th>Product</th>
                                            <th>Unit</th>
                                            <th class="text-end">Quantity</th>
                                            <th class="text-end">Rate</th>
                                            <th class="text-end" style="color: green;">Selling Rate</th>
                                            <th class="text-end">Vat</th>
                                            <th class="text-end">Total</th>
                                            <th>Description</th>
                                            <th></th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody id="stocks-container">
                                    @php
                                        // (2026-11-27) the product options are built once and reused for every line and for the
                                        // new-line template (they were rebuilt per line: 2 s with the company's whole product list)
                                        $productOptionsHtml = '';
                                        foreach ($products as $pi) {
                                            $productOptionsHtml .= '<option value="' . $pi->id . '" data-type="' . e($pi->product_type) . '" data-accrual="' . e($pi->accrualAccount->name ?? '')
                                                . '" data-accrual-id="' . e($pi->accrual_gl_id ?? '') . '" data-asset-type="' . e($pi->asset_type) . '" data-expense-type="' . e($pi->expense_type)
                                                . '" data-deduction-code="' . e($pi->deduction_code) . '" data-deduction-name="' . e($pi->allowanceMaster->name ?? '') . '">' . e($pi->name) . "</option>\n";
                                        }
                                        $productById = $products->keyBy('id');
                                    @endphp
                                    @if($purchase)
                                    @foreach($purchase->purchasedetail as $key => $detil)
                                        @php
                                            $product = $productById->get($detil->item_id);
                                            $productType = $product ? $product->product_type : '';
                                            $accrualName = $product && $product->accrualAccount ? $product->accrualAccount->name : '';
                                            $accrualId = $product ? $product->accrual_gl_id : '';
                                            $assetType = $product ? $product->asset_type : '';
                                            $expenseType = $product ? $product->expense_type : '';
                                            $deductionCode = $product ? $product->deduction_code : '';
                                            $deductionName = $product && $product->allowanceMaster ? $product->allowanceMaster->name : '';
                                        @endphp
                                        <tr data-row-id="row_existing_{{ $key }}">
                                          <td width="30%">
    <div class="product-select-wrapper">
        <select name="stocks[{{ $key }}][product_id]" class="form-control product-select" required style="flex:1; min-width:0; width:100%; max-width:100%; box-sizing:border-box; padding-right:30px;"
            data-type="{{ $productType }}" 
            data-accrual="{{ $accrualName }}" 
            data-accrual-id="{{ $accrualId }}"
            data-asset-type="{{ $assetType }}"
            data-expense-type="{{ $expenseType }}"
            data-deduction-code="{{ $deductionCode }}"
            data-deduction-name="{{ $deductionName }}">
            {!! str_replace('<option value="' . (int) $detil->item_id . '" ', '<option selected value="' . (int) $detil->item_id . '" ', $productOptionsHtml) !!}
        </select>
        <span class="get-price-btn" title="Check price history" role="button">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#198754" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20.59 13.41 11 3.83A2 2 0 0 0 9.59 3.24L4 3a1 1 0 0 0-1 1l.24 5.59a2 2 0 0 0 .59 1.41l9.58 9.58a2 2 0 0 0 2.83 0l4.35-4.35a2 2 0 0 0 0-2.82Z"></path>
                <circle cx="7.5" cy="7.5" r="1.2" fill="#198754" stroke="none"></circle>
            </svg>
        </span>
    </div>
</td>
                                            <td width="12%">
                                               @php
    $units = $productDetails[$detil->item_id] ?? [];

    $selectedUnit = [
        'id' => $detil->unit,
        'name' => optional($detil->unitData)->name
    ];

    if (!collect($units)->pluck('id')->contains($selectedUnit['id'])) {
        array_unshift($units, $selectedUnit);
    }
@endphp

                                                <select name="stocks[{{ $key }}][unit_id]" class="form-control unit-select" required>
                                                    @foreach ($units as $unit)
                                                        <option value="{{ $unit['id'] }}" {{ $unit['id'] == $detil->unit_id ? 'selected' : '' }}>
                                                            {{ $unit['name'] }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </td>
                                            <td width="5%">
                                                <input type="text" class="form-control quantity text-end" name="stocks[{{ $key }}][quantity]" value="{{$detil->quantity}}" required>
                                            </td>
                                            <td width="10%">
                                                <input type="text" class="form-control rate text-end" name="stocks[{{ $key }}][rate]" value="{{ rtrim(rtrim(number_format($detil->rate, 6, '.', ''), '0'), '.') }}" step="any" required>
                                            </td>
                                            <td width="10%">
                                                @php
                                                    $unitDetail = \App\Models\ProductDetail::where('product_id', $detil->item_id)
                                                        ->where('unit', $detil->unit_id)
                                                        ->first();
                                                    $sellingPrice = $unitDetail ? $unitDetail->price : 0;
                                                @endphp
                                                <input type="text" class="form-control sa_price text-end" name="stocks[{{ $key }}][sa_price]" value="{{ $sellingPrice }}" step="any" style="color: green;">
                                            </td>
                                            <td width="8%">
                                                <input type="text" class="form-control tax_amt text-end" name="stocks[{{ $key }}][tax]" value="{{$detil->tax_amt}}" required>
                                            </td>
                                            <td width="15%">
                                                <input type="hidden" class="form-control taxable" name="stocks[{{ $key }}][taxable]" value="{{$detil->taxable}}" >
                                                <input type="text" class="form-control amount text-end" name="stocks[{{ $key }}][total]" value="{{$detil->amount}}" required readonly>
                                            </td>
                                            <td width="10%">
                                                <input type="text" class="form-control description" name="stocks[{{ $key }}][description]" value="{{$detil->product_description}}" >
                                            </td>
      <td width="8%">
    <button type="button" class="btn btn-warning accrual-btn">
        Accrual
    </button>
</td>
                                            <td width="4%">
                                                <button type="button" class="btn btn-danger btn-small remove-row">&times;</button>
                                            </td>
                                        </tr>
                                        @endforeach
                                        @endif
                                    </tbody>
                                </table></div>
                                <button type="button" id="add-row" class="btn mt-3"><i class="mdi mdi-plus"></i> Add line</button>
                            </div>
                        </div>

<!-- Accrual Schedule Section -->
<!-- Accrual Schedule Section -->
<!-- <div class="card mt-4" id="accrualSection" style="{{ ($purchase->accruals && $purchase->accruals->count()) ? 'display:block;' : 'display:none;' }}"> -->
<div class="card mt-4" id="accrualSection" style="display:none;">
{{-- JS renderAccrualTable() will show it if there's data --}} 
<div class="card-header">
        <h5>Accrual Schedule</h5>
    </div>
    <div class="card-body">
        <table class="table table-bordered" id="accrualTable">
            <thead>
                <tr>
                    <th>S No</th>
                    <th>Date</th>
                    <th>Product</th>
                    <th>Product Type</th>
                    <th>Employee</th>
                    <th>Accrual Account</th>
                    <th>Amount</th>
                </tr>
            </thead>
            <tbody>
    
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="6" class="text-end">Grand Total</th>
                    <th id="accrualGrandTotal">0.00</th>  {{-- JS renderAccrualTable() updates this --}}
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<!-- Hidden field for accrual data -->
<input type="hidden" name="accrual_data" id="accrual_data" value="{{ json_encode($accrualData) }}">

<!-- Payroll Deduction Section -->
<div class="card mt-4" id="deductionSection" style="{{ ($purchasePayrollDeductions && $purchasePayrollDeductions->count()) ? 'display:block;' : 'display:none;' }}">
    <div class="card-header">
        <h5>Purchase Payroll Deductions</h5>
    </div>
    <div class="card-body">
        <table class="table table-bordered" id="deductionTable">
            <thead>
                <tr>
                    <th>S No</th>
                    <th>Date</th>
                    <th>Product</th>
                    <th>Product Type</th>
                    <th>Employee</th>
                    <th>Deduction Type</th>
                    <th>Amount</th>
                    <th>Narration</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $deductionGrandTotal = 0;
                @endphp
                @if($purchasePayrollDeductions && $purchasePayrollDeductions->count())
                    @foreach($purchasePayrollDeductions as $index => $deduction)
                        @php
                            $deductionGrandTotal += $deduction->amount;
                            $product = $productById->get($deduction->product_id);
                            $productName = $product ? $product->name : 'N/A';
                            $allowance = \App\Models\AllowanceMaster::find($deduction->allowance_id);
                            $allowanceName = $allowance ? $allowance->name : 'N/A';
                            $employee = \App\Models\Payroll::find($deduction->employee_id);
                            $employeeName = $employee ? $employee->name : 'N/A';
                        @endphp
                        <tr data-product="{{ $deduction->product_id }}">
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $deduction->deduction_date }}</td>
                            <td>{{ $productName }}</td>
                            <td>{{ $deduction->product_type }}</td>
                            <td>{{ $employeeName }}</td>
                            <td>{{ $allowanceName }}</td>
                            <td>{{ number_format($deduction->amount,$currencyDecimals ?? 2) }}</td>
                            <td>{{ $deduction->narration }}</td>
                        </tr>
                    @endforeach
                @endif
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="6" class="text-end">Grand Total</th>
                    <th id="deductionGrandTotal">{{ number_format($deductionGrandTotal,$currencyDecimals ?? 2) }}</th>
                    <th></th>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<!-- Hidden field to store deduction data for separate table -->
<input type="hidden" name="purchase_payroll_deductions" id="purchase_payroll_deductions" value="{{ $purchasePayrollDeductions ? json_encode($purchasePayrollDeductions->map(function($item) {
    return [
        'product_id' => $item->product_id,
        'product_name' => $item->product->name ?? 'N/A',
        'employee_id' => $item->employee_id,
        'employee_name' => $item->employee->name ?? 'N/A',
        'allowance_id' => $item->allowance_id,
        'allowance_name' => $item->allowance->name ?? 'N/A',
        'date' => $item->deduction_date,
        'amount' => $item->amount,
        'narration' => $item->narration,
        'line_no' => $item->line_no ?? null,
        'product_type' => $item->product_type,
        'expense_type' => $item->expense_type
    ];
})->toArray()) : '' }}">
                        <!-- Summary Section -->
                        <div class="summary-strip mt-4">
                            <div class="summary-field">
                                <label for="total">Total</label>
                                <input type="text" class="form-control text-end" id="total" name="total" value="{{$purchase->total}}" readonly>
                            </div>
                            <div class="summary-field">
                                <label for="discount_type">Discount Type</label>
                                <select class="form-control" name="discount_type" id="discount_type">
                                    <option value="1" {{ $purchase->discount_type == 1 ? 'selected' : '' }}>Percentage</option>
                                    <option value="0" {{ $purchase->discount_type == 0 ? 'selected' : '' }}>Amount</option>
                                </select>
                            </div>
                            <div class="summary-field">
                                <label for="discount">Discount Value</label>
                                <input type="text" class="form-control text-end" id="discount" name="discount"
                                    value="{{ $purchase->discount_type == 1 ? $purchase->discount : $purchase->discounted_amount }}">
                            </div>
                            <div class="summary-field">
                                <label for="sub_total">Sub Total</label>
                                <input type="text" class="form-control text-end" id="sub_total" name="sub_total" value="{{$purchase->total-$purchase->discounted_amount}}" readonly>
                                <input type="hidden" id="" name="discounted_amount" value="{{$purchase->discounted_amount}}">
                            </div>
                            <div class="summary-field">
                                <label for="total_tax">Total VAT</label>
                                <input type="text" class="form-control text-end" id="total_tax" name="total_tax" value="{{$purchase->total_tax}}" readonly>
                            </div>
                            <div class="summary-field">
                                <label for="round_off">Round Off</label>
                                <input type="text" class="form-control text-end" id="round_off" name="round_off" value="{{$purchase->round_off}}">
                            </div>
                            <div class="summary-field summary-field-highlight">
                                <label for="grand_total">Grand Total</label>
                                <input type="text" class="form-control text-end" id="grand_total" name="grand_total" value="{{$purchase->grand_total}}" readonly>
                            </div>
                        </div>

                        <div class="mt-3">
                            <label for="narration">Narration:</label>
                            <input type="text" class="form-control" id="narration" name="narration" value="{{$purchase->narration}}">
                        </div>
                        {{-- (2026-11-14) No VAT on this purchase: every line 0% VAT, reason required --}}
                        @php $wpNoVat = (bool) old('no_vat', $purchase->no_vat ?? false); @endphp
                        <div class="mt-3 wp-novat" style="display:flex;align-items:flex-start;gap:14px;flex-wrap:wrap;padding:10px 12px;border:1px dashed #f0c36d;border-radius:8px;background:#fffbeb">
                            <input type="hidden" name="no_vat" value="0">
                            <label style="display:flex;align-items:center;gap:8px;font-weight:700;margin:0;padding-top:7px;cursor:pointer">
                                <input type="checkbox" name="no_vat" id="no_vat" value="1" {{ $wpNoVat ? 'checked' : '' }}> No VAT on this purchase
                            </label>
                            <div style="flex:1;min-width:260px;{{ $wpNoVat ? '' : 'display:none' }}" id="no_vat_reason_wrap">
                                <input type="text" class="form-control" name="no_vat_reason" id="no_vat_reason" maxlength="150" value="{{ old('no_vat_reason', $purchase->no_vat_reason ?? '') }}" placeholder="Reason (e.g. supplier not VAT registered, no VAT on the bill)" {{ $wpNoVat ? 'required' : '' }}>
                                <small class="text-muted">All lines are taken at 0% VAT for this purchase only; the items keep their VAT setting.</small>
                            </div>
                        </div>


                        <!-- Submit Button -->
                        <div class="wp-foot">
                            {{-- POST via the separate form below (a form cannot sit inside the edit form) --}}
                            <button type="submit" form="cancelPurchaseForm" class="btn btn-danger btn-edit" style="margin-right:auto"
                                onclick="return confirm('Are you sure you want to cancel this purchase? This action cannot be undone.')"><i class="mdi mdi-close-circle-outline"></i> Cancel invoice</button>
                            <button type="submit" class="btn btn-primary" id="submitBtn">
                                <i class="mdi mdi-content-save"></i> Update
                            </button>
                        </div>
                    </form>
                    <form id="cancelPurchaseForm" method="POST" action="{{ route('warhouse-purchase/edit-cancel', $purchase->id) }}">
                        @csrf
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0/dist/css/select2.min.css" rel="stylesheet" /> -->

<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0/dist/js/select2.min.js"></script>

@php
    // VAT_FIX 2026-10-20: each product's own VAT rate (tax_id -> taxes.percentage),
    // the same source the server checks against — same as sales.
    $purchaseTaxRates  = \App\Models\Tax::pluck('percentage', 'id');
    $purchaseVatRates  = $products->mapWithKeys(fn ($p) => [$p->id => (float) ($purchaseTaxRates[$p->tax_id] ?? 0)]);
@endphp
<script>
    const PRODUCT_VAT = @json($purchaseVatRates);
    // VAT rate (as a fraction) of the product selected on a row; 0 until a product is chosen.
    function productVatRate($row) {
        const id = $row.find('.product-select').val();
        if (document.getElementById('no_vat') && document.getElementById('no_vat').checked) return 0;   // No VAT on this purchase
        return id && PRODUCT_VAT[id] !== undefined ? (parseFloat(PRODUCT_VAT[id]) || 0) / 100 : 0;
    }
</script>
<script>
       const currencyDecimals = {{ $currencyDecimals ?? 2 }};

// Helper function to format currency
function formatCurrency(value) {
    if (isNaN(value) || value === null) return '0.' + '0'.repeat(currencyDecimals);
    return value.toFixed(currencyDecimals);
}

// ========== PRICE CHECK POPUP ==========
// Click handler for price check icon
$(document).on('click', '.get-price-btn', function(e) {
    e.stopPropagation();
    e.preventDefault();
    
    let row = $(this).closest('tr');
    let product_id = row.find('.product-select').val();
    let supplier_id = $('#supplier_id').val();
    let report_type = 'All';

    if (product_id) {
        // Show loading indicator
        // Swal.fire({
        //     title: 'Loading...',
        //     text: 'Fetching price history...',
        //     allowOutsideClick: false,
        //     showConfirmButton: false,
        //     didOpen: () => {
        //         Swal.showLoading();
        //     }
        // });
        
        $.ajax({
            url: "{{ route('price_check_popup') }}",
            type: "GET",
            data: {
                supplier_id: supplier_id,
                product_id: product_id,
                report_type: report_type
            },
            success: function(response) {
                Swal.close();
                
                if (response.results && response.results.length > 0) {
                    let table = '<div><table class="table table-bordered table-striped" style="font-size:13px;"><thead><tr>' +
                        '<th>Date</th><th>Supplier</th><th>Type</th><th>Invoice No</th><th>Unit</th><th>Rate</th><th>Qty</th><th>Amount</th><th>User</th>' +
                        '</tr></thead><tbody>';

                    response.results.forEach(function(item) {
                        table += `<tr>
                            <td>${item.master?.[0]?.in_date || ''}</td>
                            <td>${item.customer?.[0]?.name || ""}</td>
                            <td>${item.type}</td>
                            <td>${item.master?.[0]?.invoice_no || ''}</td>
                            <td>${item.units?.[0]?.name || ''}</td>
                            <td class="text-end">${item.display_rate ?? ''}</td>
                            <td class="text-end">${item.quantity}</td>
                            <td class="text-end">${item.amount}</td>
                            <td>${item.user?.[0]?.name || ''}</td>
                        </tr>`;
                    });

                    table += '</tbody></table></div>';

                    Swal.fire({
                        title: 'Price Check',
                        html: table,
                        width: '85%',
                        confirmButtonText: 'Close',
                       
                    });
                } else {
                    Swal.fire({
                        icon: 'info',
                        title: 'No Data Found',
                        text: 'No price history found for this product.',
                        confirmButtonText: 'OK'
                    });
                }
            },
            error: function(xhr) {
                Swal.close();
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Failed to fetch price history. Please try again.',
                    confirmButtonText: 'OK'
                });
                console.error('Price check error:', xhr.responseText);
            }
        });
    } else {
        Swal.fire({
            icon: 'warning',
            title: 'No Product Selected',
            text: 'Please select a product first.',
            confirmButtonText: 'OK'
        });
    }
});

// Tab key on quantity field - trigger price check
$(document).on('keydown', '.quantity', function(e) {
    if (e.key === 'Tab') {
        e.preventDefault();
        let row = $(this).closest('tr');
        let product_id = row.find('.product-select').val();
        let supplier_id = $('#supplier_id').val();
        let report_type = 'All';

        if (product_id) {
            $.ajax({
                url: "{{ route('price_check_popup') }}",
                type: "GET",
                data: {
                    supplier_id: supplier_id,
                    product_id: product_id,
                    report_type: report_type
                },
                success: function(response) {
                    if (response.results && response.results.length > 0) {
                        let table = '<div><table class="table table-bordered table-striped" style="font-size:13px;"><thead><tr>' +
                            '<th>Date</th><th>Supplier</th><th>Type</th><th>Invoice No</th><th>Unit</th><th>Rate</th><th>Qty</th><th>Amount</th><th>User</th>' +
                            '</tr></thead><tbody>';

                        response.results.forEach(function(item) {
                            table += `<tr>
                                <td>${item.master?.[0]?.in_date || ''}</td>
                                <td>${item.customer?.[0]?.name || ""}</td>
                                <td>${item.type}</td>
                                <td>${item.master?.[0]?.invoice_no || ''}</td>
                                <td>${item.units?.[0]?.name || ''}</td>
                                <td class="text-end">${item.display_rate ?? ''}</td>
                                <td class="text-end">${item.quantity}</td>
                                <td class="text-end">${item.amount}</td>
                                <td>${item.user?.[0]?.name || ''}</td>
                            </tr>`;
                        });

                        table += '</tbody></table></div>';

                        Swal.fire({
                            title: 'Price Check',
                            html: table,
                            width: '85%',
                            confirmButtonText: 'Close',
                        });
                    } else {
                        Swal.fire({
                            icon: 'info',
                            title: 'No Data Found',
                            text: 'No price history found for this product.',
                            confirmButtonText: 'OK'
                        });
                    }
                },
                error: function(xhr) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Failed to fetch price history.',
                        confirmButtonText: 'OK'
                    });
                }
            });
        }
    }
});
</script>
<script>
$(document).ready(function() {
    // ========== ACCRUAL DATA MANAGEMENT ==========
    // Load existing accrual data from hidden field
    let accrualData = [];
    try {
        let accrualDataStr = $('#accrual_data').val();
        if (accrualDataStr && accrualDataStr !== '[]') {
            accrualData = JSON.parse(accrualDataStr);
            if (!Array.isArray(accrualData)) accrualData = [];
        }
    } catch(e) {
        accrualData = [];
    }
    
    window.accrualData = accrualData;

    window.accrualData = window.accrualData.map((item, index) => {

        return {
            ...item,

            // Sync with purchase row IDs
            row_id: item.row_id || 'row_existing_' + index,

            accrual_unique_id:
                item.accrual_unique_id ||
                'old_' + index
        };

    });

    renderAccrualTable();
    // Call after page loads and existing rows are rendered
    recalculateStockRowIndexes();

    // After renderAccrualTable(); call on page load, add:
    function recalculateStockRowIndexes() {
        // Build a map of row_id => DOM index
        let rowIdToIndex = {};
        $('#stocks-container tr').each(function(index) {
            let rowId = $(this).attr('data-row-id');
            if (rowId) {
                rowIdToIndex[rowId] = index;
            }
        });

        // Update stock_row_index for all accrual items
        window.accrualData = window.accrualData.map(item => {
            let rowId = item.row_id;
            if (rowId && rowIdToIndex.hasOwnProperty(rowId)) {
                item.stock_row_index = rowIdToIndex[rowId];
            }
            return item;
        });

        saveAccrualData();
    }



    function renderAccrualTable() {
        let tbody = $("#accrualTable tbody");
        tbody.empty();

        let total = 0;

        window.accrualData.forEach((item, index) => {
            total += parseFloat(item.amount) || 0;

            tbody.append(`
                <tr 
                    data-row-id="${item.row_id}" 
                    data-accrual-id="${item.accrual_unique_id}"
                    data-product="${item.product_id}">
                    <td>${index + 1}</td>
                    <td>${item.accrual_date}</td>
                    <td>${item.product_name}</td>
                    <td>${item.product_type}</td>
                    <td>${item.employee_name || '-'}</td>
                    <td>${item.accrual_account_name}</td>
                    <td>${parseFloat(item.amount).toFixed(currencyDecimals)}</td>
                    <td>
                        <button type="button" class="btn btn-danger btn-sm delete-accrual-btn" data-accrual-id="${item.accrual_unique_id}">
                            Delete
                        </button>
                    </td>
                </tr>
            `);
        });

        $("#accrualGrandTotal").text(total.toFixed(currencyDecimals));

        if (window.accrualData.length > 0) {
            $("#accrualSection").show();
        } else {
            $("#accrualSection").hide();
        }
    }

    let storeVat = {{ $storeVat }} / 100;
    let rowCounter = $('#stocks-container tr').length;
    
    // Initialize Select2
    $('.product-select').select2({
        placeholder: '-- Select Product --',
        allowClear: true
    });
    
    // Function to save accrual data to hidden field
    function saveAccrualData() {
        $('#accrual_data').val(JSON.stringify(window.accrualData));
        updateAccrualGrandTotal();
    }
    
    // Function to update accrual grand total
    function updateAccrualGrandTotal() {
        let sum = 0;
        $("#accrualTable tbody tr").each(function() {
            let amount = parseFloat($(this).find("td").eq(6).text()) || 0;
            sum += amount;
        });
        $("#accrualGrandTotal").text(sum.toFixed(currencyDecimals));
        
        if ($("#accrualTable tbody tr").length > 0) {
            $("#accrualSection").show();
        } else {
            $("#accrualSection").hide();
        }
    }
    
    // ========== ADD NEW ROW FUNCTION ==========
    $('#add-row').click(function() {
        const newRowId = 'row_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
        const newRow = `
            <tr data-row-id="${newRowId}">
               <td width="30%">
                <div class="product-select-wrapper">
                    <select name="stocks[${rowCounter}][product_id]" class="form-control product-select" required style="flex:1; min-width:0; width:100%; max-width:100%; box-sizing:border-box; padding-right:30px;">
                        <option value="">-- Select Product --</option>
                        {!! str_replace(['`', '${'], ['&#96;', '&#36;{'], $productOptionsHtml) !!}
                    </select>
                    <span class="get-price-btn" title="Check price history" role="button">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#198754" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20.59 13.41 11 3.83A2 2 0 0 0 9.59 3.24L4 3a1 1 0 0 0-1 1l.24 5.59a2 2 0 0 0 .59 1.41l9.58 9.58a2 2 0 0 0 2.83 0l4.35-4.35a2 2 0 0 0 0-2.82Z"></path>
                            <circle cx="7.5" cy="7.5" r="1.2" fill="#198754" stroke="none"></circle>
                        </svg>
                    </span>
                </div>
            </td>
                <td width="12%"><select name="stocks[${rowCounter}][unit_id]" class="form-control unit-select" required><option value="">Unit</option></select></td>
                <td width="5%"><input type="text" class="form-control quantity text-end" name="stocks[${rowCounter}][quantity]" value="0" required></td>
                <td width="10%"><input type="text" class="form-control rate text-end" name="stocks[${rowCounter}][rate]" value="0" step="any" required></td>
                <td width="10%"><input type="text" class="form-control sa_price text-end" name="stocks[${rowCounter}][sa_price]" value="0" step="any" style="color: green;"></td>
                <td width="8%"><input type="text" class="form-control tax_amt text-end" name="stocks[${rowCounter}][tax]" value="0" required></td>
                <td width="15%"><input type="hidden" class="form-control taxable" name="stocks[${rowCounter}][taxable]" value="0"><input type="text" class="form-control amount text-end" name="stocks[${rowCounter}][total]" value="0" readonly></td>
                <td width="10%"><input type="text" class="form-control description" name="stocks[${rowCounter}][description]"></td>
<td width="8%"><button type="button" class="btn btn-warning accrual-btn">Accrual</button></td>           
     <td width="4%"><button type="button" class="btn btn-danger btn-small remove-row">&times;</button></td>
            </tr>`;
        
        $('#stocks-container').append(newRow);
        $(`#stocks-container tr:last-child .product-select`).select2({ placeholder: '-- Select Product --', allowClear: true });
        rowCounter++;
        calculateTotal();
    });
    
    // ========== PRODUCT SELECT HANDLER ==========
// ========== PRODUCT SELECT HANDLER ==========
$(document).on("change", ".product-select", function() {
    let productType = $(this).find("option:selected").data("type");
    let assetType = $(this).find("option:selected").data("asset-type");
    let expenseType = $(this).find("option:selected").data("expense-type");
    let deductionCode = $(this).find("option:selected").data("deduction-code");
    let deductionName = $(this).find("option:selected").data("deduction-name");
    let row = $(this).closest("tr");
    let button = row.find(".accrual-btn");
    
    // Ensure row has unique ID
    if (!row.attr('data-row-id')) {
        row.attr('data-row-id', 'row_' + Date.now() + '_' + Math.random());
    }
    
    // Store product info
    let newProductId = $(this).val();
    row.data("current-product-id", newProductId);
    row.data("deduction-code", deductionCode);
    row.data("deduction-name", deductionName);
    row.data("expense-type", expenseType);
    row.data("product-type", productType);
    row.data("asset-type", assetType);
    
    // Update accrual button visibility using the new function
    updateAccrualButtonVisibility(row);
    
    // Load units
    row.find('.unit-select').html('<option value="">Unit</option>');
    if (newProductId) {
        $.ajax({
            url: `{{ route('get-units', ':productId') }}`.replace(':productId', newProductId),
            type: 'GET',
            success: function(response) {
                if (response.units && response.units.length > 0) {
                    response.units.forEach(function(unit) {
                        row.find('.unit-select').append(`<option value="${unit.id}" data-price="${unit.price}">${unit.name}</option>`);
                    });
                }
            }
        });
    }
    
    calculateRowTotal(row);
    calculateTotal();
});

    // Function to update accrual button visibility
function updateAccrualButtonVisibility(row) {
    const selectedOption = row.find('.product-select option:selected');
    const productType = selectedOption.data('type');
    const expenseType = selectedOption.data('expense-type');
    const accrualBtn = row.find('.accrual-btn');
    const hasProduct = !!row.find('.product-select').val();

    // Clear any existing classes
    accrualBtn.removeClass('show-accrual');

    if (hasProduct && productType === 'Asset') {
        accrualBtn.addClass('show-accrual').text('Accrual');
    } else if (hasProduct && (productType === 'Service' || productType === 'Expense') && expenseType === 'Employee') {   // (2026-12-18) as on create: Expense products too
        accrualBtn.addClass('show-accrual').text('Payroll Deduction');
    } else {
        // Button remains hidden (default state)
        accrualBtn.text('Accrual');
    }
}
    
    // ==========================================================
    // TOTALS — discount first, then VAT on the discounted amount.
    // Same steps as the create page, the confirm page and
    // WarehousePurchaseController@confirmation, so what is saved here is
    // exactly what will be confirmed and posted:
    //   1. each line = qty x rate, rounded to the currency decimals
    //   2. discount spread by line value, rounded per line; the leftover
    //      cent goes to the largest line
    //   3. VAT per line = discounted line x store VAT, rounded per line.
    //      A VAT typed by hand is that line's VAT BEFORE discount: the
    //      discount reduces it in the same proportion as the line.
    //   4. grand total = net lines + VAT + round off
    // ==========================================================
    const PI_DEC = parseInt(currencyDecimals, 10) || 2;
    let vatModesInitialised = false;

    // Same result as PHP round(): pre-round to 15 significant digits,
    // then round half away from zero.
    function phpRound(value, dec) {
        const f = Math.pow(10, dec);
        const x = parseFloat((Number(value) * f).toPrecision(15));
        const r = Math.sign(x) * Math.round(Math.abs(x));
        return (r / f) + 0;
    }

    function toNumber(v) {
        return parseFloat(String(v ?? '').replace(/,/g, '')) || 0;
    }

    // Kept for the product-select handler; the totals below do all the work.
    function calculateRowTotal(row) {}

    // Qty / rate changed: recalculate everything
    $(document).on('keyup change', '.rate, .quantity', function() {
        calculateTotal();
    });

    // VAT typed by hand: keep it for this line (empty it to go back to store VAT)
    $(document).on('keyup change', '.tax_amt', function() {
        $(this).data('manual', $(this).val() !== '');
        calculateTotal();
    });
    $(document).on('blur', '.tax_amt', function() {
        if ($(this).val() === '') {
            $(this).data('manual', false);
            calculateTotal();
        }
    });

    function calculateTotal() {
        const lines = [];
        $('#stocks-container tr').each(function() {
            const $row = $(this);
            if (!$row.find('.rate').length) return;
            const qty  = toNumber($row.find('.quantity').val());
            const rate = toNumber($row.find('.rate').val());
            const raw  = qty * rate; // what update() saves as `taxable`
            lines.push({ $row: $row, $tax: $row.find('.tax_amt'), raw: raw, gross: phpRound(raw, PI_DEC) });
        });

        // 1. Gross
        let grossTaxable = 0;
        lines.forEach(l => { grossTaxable += l.gross; });
        grossTaxable = phpRound(grossTaxable, PI_DEC);

        // 2. Discount
        const discountType  = parseInt($('#discount_type').val()) || 0;
        const discountValue = toNumber($('#discount').val());
        let headerDiscount = discountType === 1 ? (grossTaxable * discountValue) / 100 : discountValue;
        headerDiscount = phpRound(Math.max(0, Math.min(headerDiscount, grossTaxable)), PI_DEC);

        let allocated = 0;
        let largest = null;
        lines.forEach(l => {
            l.disc = grossTaxable > 0 ? phpRound(headerDiscount * l.gross / grossTaxable, PI_DEC) : 0;
            allocated += l.disc;
            if (largest === null || l.gross > largest.gross) largest = l;
        });
        const remainder = phpRound(headerDiscount - allocated, PI_DEC);
        if (largest && remainder != 0) largest.disc = phpRound(largest.disc + remainder, PI_DEC);
        lines.forEach(l => { l.net = phpRound(l.gross - l.disc, PI_DEC); });

        // 3. VAT after discount
        let netTaxable = 0;
        let totalTax   = 0;
        lines.forEach(l => {
            // VAT_FIX 2026-10-20: VAT is never typed or copied - always the product's rate.
            l.$tax.prop('readonly', true).data('manual', false);
            const lineTax = phpRound(l.net * productVatRate(l.$row), PI_DEC);
            l.$tax.val(lineTax.toFixed(PI_DEC));
            l.$row.find('.taxable').val(l.gross.toFixed(PI_DEC));
            l.$row.find('.amount').val(phpRound(l.net + lineTax, PI_DEC).toFixed(PI_DEC));

            netTaxable += l.net;
            totalTax   += lineTax;
        });
        netTaxable = phpRound(netTaxable, PI_DEC);
        totalTax   = phpRound(totalTax, PI_DEC);

        // 4. Grand total
        const roundOff   = phpRound(toNumber($('#round_off').val()), PI_DEC);
        const grandTotal = phpRound(netTaxable + totalTax + roundOff, PI_DEC);

        $('#total').val(grossTaxable.toFixed(PI_DEC));
        $('#sub_total').val(netTaxable.toFixed(PI_DEC));
        $('#total_tax').val(totalTax.toFixed(PI_DEC));
        $('#grand_total').val(grandTotal.toFixed(PI_DEC));
    }

    $('#discount_type, #discount, #round_off').on('change keyup', function() { calculateTotal(); });

    // VAT_FIX 2026-10-20: before saving, recalculate every line's VAT from its
    // product's rate. If anything on screen differed, block the save and say which.
    document.addEventListener('submit', function (e) {
        if (!e.target || e.target.id !== 'formId') return;

        const before = [];
        $('#stocks-container tr').each(function () {
            const $row = $(this);
            if (!$row.find('.rate').length || !$row.find('.product-select').val()) return;
            before.push({
                $row: $row,
                name: $.trim($row.find('.product-select option:selected').text()),
                tax: toNumber($row.find('.tax_amt').val()),
            });
        });
        const totalBefore = toNumber($('#total_tax').val());

        calculateTotal();

        const problems = [];
        before.forEach(function (b) {
            const now = toNumber(b.$row.find('.tax_amt').val());
            if (phpRound(now - b.tax, PI_DEC) !== 0) {
                problems.push(b.name + ': VAT ' + b.tax.toFixed(PI_DEC) + ', should be ' + now.toFixed(PI_DEC)
                    + ' (' + (productVatRate(b.$row) * 100) + '%)');
            }
        });
        const totalNow = toNumber($('#total_tax').val());
        if (phpRound(totalNow - totalBefore, PI_DEC) !== 0) {
            problems.push('Total VAT: ' + totalBefore.toFixed(PI_DEC) + ', should be ' + totalNow.toFixed(PI_DEC));
        }

        if (problems.length) {
            e.preventDefault();
            e.stopImmediatePropagation();
            Swal.fire({
                icon: 'error',
                title: 'VAT mismatch',
                html: 'VAT did not match the products\' VAT rates, so it has been corrected:<br><br>'
                    + problems.join('<br>') + '<br><br>Please check the totals and save again.'
            });
        }
    }, true);

    // ========== REMOVE ROW HANDLER ==========
    // $('#stocks-container').on('click', '.remove-row', function() {
    //     let row = $(this).closest('tr');
    //     let productId = row.find(".product-select").val();
    //     let rowId = row.attr('data-row-id');
        
    //     // Remove accruals for this row
    //     if (rowId) {
    //         // removeAccrualEntriesForRowId(rowId);
    //         removeAccrualEntriesForRowId(rowId, productId);
    //     }
        
    //     // Remove deductions
    //     if (productId) {
    //         removeDeductionEntriesForProduct(productId);
    //     }
        
    //     row.remove();
    //     calculateTotal();
    // });


    $('#stocks-container').on('click', '.remove-row', function() {

        let row = $(this).closest('tr');

        let productId =
            row.find(".product-select").val();

        let rowId =
            row.attr('data-row-id');

        if (rowId || productId) {

            removeAccrualEntriesForRowId(
                rowId,
                productId
            );

        }

        if (productId) {

            removeDeductionEntriesForProduct(
                productId
            );

        }

        row.remove();

        calculateTotal();

    });
    

    function removeAccrualEntriesForRowId(rowId, productId) {
    if (!rowId && !productId) return;

    // Remove from memory by row_id only — not product_id
    // (multiple rows can have same product)
    if (rowId) {
        window.accrualData = window.accrualData.filter(item =>
            String(item.row_id) !== String(rowId)
        );
    }

    // Remove from table UI by row_id only
    $("#accrualTable tbody tr").each(function () {
        let trRowId = $(this).attr("data-row-id");
        if (String(trRowId) === String(rowId)) {
            $(this).remove();
        }
    });

    saveAccrualData();
    renderAccrualTable();
}
    
    function removeDeductionEntriesForProduct(productId) {
        $(`#deductionTable tbody tr[data-product="${productId}"]`).remove();
        
        let existingDeductions = [];
        try {
            let dedStr = $("#purchase_payroll_deductions").val();
            if (dedStr && dedStr !== '[]') {
                existingDeductions = JSON.parse(dedStr);
                if (!Array.isArray(existingDeductions)) existingDeductions = [];
            }
        } catch(e) { existingDeductions = []; }
        
        existingDeductions = existingDeductions.filter(item => String(item.product_id) !== String(productId));
        $("#purchase_payroll_deductions").val(JSON.stringify(existingDeductions));
        
        updateDeductionGrandTotal();
        
        if ($("#deductionTable tbody tr").length === 0) {
            $("#deductionSection").hide();
        }
    }
    
    function updateDeductionGrandTotal() {
        let sum = 0;
        $("#deductionTable tbody tr").each(function() {
            sum += parseFloat($(this).find("td").eq(6).text()) || 0;
        });
        $("#deductionGrandTotal").text(sum.toFixed(currencyDecimals));
        
        $("#deductionTable tbody tr").each(function(index) {
            $(this).find("td:first").text(index + 1);
        });
    }
    
    // ========== ACCRUAL BUTTON CLICK HANDLER ==========
    $(document).on("click", ".accrual-btn", function() {
        let row = $(this).closest("tr");
        
        if (!row.attr("data-row-id")) {
            let newRowId = 'row_' + Date.now() + '_' + Math.floor(Math.random() * 1000);
            row.attr("data-row-id", newRowId);
        }
        
        let rowId = row.attr("data-row-id");
        
        // (2026-11-27) on this page the Payroll Deduction button opened the accrual setup ("No accrual account found")
        if ($(this).text().trim() === 'Payroll Deduction' && typeof window.pdSetup === 'function') {
            window.pdSetup(row);
            return;
        }
        showAccrualSetup(row, rowId);
    });
    
    // ========== ACCRUAL SETUP FUNCTIONS ==========
    function showAccrualSetup(row, rowId) {
        let productId = row.find(".product-select").val(); // ← restore this line
        let stockInputName = row.find('.product-select').attr('name');
        let stockRowIndex = parseInt(stockInputName.match(/stocks\[(\d+)\]/)?.[1] ?? -1);
        
        if (!productId) {
            Swal.fire("Please select a product first.");
            return;
        }
        
        let quantity = parseFloat(row.find('.quantity').val()) || 0;
        let rate = parseFloat(row.find('.rate').val()) || 0;
        let total = quantity * rate;
        
        let purchaseDate = $("#in_date").val();
        let productName = row.find(".product-select option:selected").text();
        let accrualId = row.find(".product-select option:selected").data("accrual-id");
        let accrualName = row.find(".product-select option:selected").data("accrual");
        
        if (!purchaseDate) {
            Swal.fire("Please enter Purchase Date first.");
            return;
        }
        
        if (total <= 0) {
            Swal.fire("Enter valid quantity & rate.");
            return;
        }
        
        if (!accrualId) {
            Swal.fire("No accrual account found");
            return;
        }
        
        // let uniqueId = productId + '_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
        let uniqueId =
            rowId + '_' +
            Date.now() + '_' +
            Math.random().toString(36).substr(2, 9);
        
        let productType = row.data("product-type");
        let assetType = row.data("asset-type");
        
        if (productType === "Asset" && assetType === "Employee") {
             showEmployeeSelection(total, purchaseDate, accrualId, accrualName, productName, productId, productType, uniqueId, rowId, stockRowIndex);
        } else {
            showMonthSelection(total, purchaseDate, accrualId, accrualName, productName, productId, productType, null, null, uniqueId, rowId, stockRowIndex);
        }
    }
    

    // Keep all your existing accrual functions here
    function showEmployeeSelection(
    total, purchaseDate, accrualId, accrualName,
    productName, productId, productType,
    uniqueId, rowId, stockRowIndex
) {
    $.ajax({
        url: "{{ route('get-active-employees') }}",
        type: "GET",
        data: { store_id: "{{ auth()->user()->store_id }}" },
        success: function(response) {
            if (response.employees && response.employees.length > 0) {
                let employeeOptions = response.employees.map(emp => `<option value="${emp.id}">${emp.name}</option>`).join('');
                
                Swal.fire({
                    title: "Select Employee",
                    html: `
                        <div style="min-height: 300px;">
                            <div class="mb-3">
                                <select id="employeeSelect" class="form-control" style="width: 100%; min-height: 200px; font-size: 16px;" size="10">
                                    <option value="">-- Select Employee --</option>
                                    ${employeeOptions}
                                </select>
                            </div>
                        </div>
                    `,
                    width: '600px',
                    showCancelButton: true,
                    confirmButtonText: "Next",
                    didOpen: () => {
                        // Initialize Select2 for better search
                        $('#employeeSelect').select2({
                            placeholder: "Search employee...",
                            allowClear: true,
                            dropdownParent: $('.swal2-container'),
                            width: '100%',
                            dropdownAutoWidth: true
                        });
                    },
                    willClose: () => {
                        if ($('#employeeSelect').hasClass('select2-hidden-accessible')) {
                            $('#employeeSelect').select2('destroy');
                        }
                    },
                    preConfirm: () => {
                        let employeeId = $('#employeeSelect').val();
                        if (!employeeId) {
                            Swal.showValidationMessage("Please select an employee");
                            return false;
                        }
                        return employeeId;
                    }
                }).then(result => {
                    if (result.isConfirmed && result.value) {
                        let employeeId = result.value;
                        let employeeName = $("#employeeSelect option:selected").text();
                        showMonthSelection(total, purchaseDate, accrualId, accrualName, productName, productId, productType, employeeId, employeeName, uniqueId, rowId, stockRowIndex); // ← pass stockRowIndex
                    }
                });
            } else {
                Swal.fire("No active employees found");
            }
        },
        error: function(xhr, status, error) {
            console.error("Error details:", xhr.responseText);
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Failed to load employees. Please check console for details.'
            });
        }
    });
}
    
    
    // ===== DATE HELPER FUNCTIONS =====

    // Parse date YYYY-MM-DD
    function parsePurchaseDate(dateStr) {

        if (!dateStr) return null;

        let parts = dateStr.split('-');

        if (parts.length !== 3) return null;

        let year = parseInt(parts[0]);
        let month = parseInt(parts[1]);
        let day = parseInt(parts[2]);

        return {
            year: year,
            monthIndex: month - 1,
            day: day
        };
    }


    // Format JS Date → YYYY-MM-DD
    function formatDateToYMD(date) {

        let year = date.getFullYear();

        let month =
            String(date.getMonth() + 1)
            .padStart(2, '0');

        let day =
            String(date.getDate())
            .padStart(2, '0');

        return `${year}-${month}-${day}`;
    }


    // Optional helper (safe month end)
    function getLastDayOfMonth(year, monthIndex) {

        return new Date(year, monthIndex + 1, 0).getDate();

    }
  // Date helper ends 
    function showMonthSelection(total, purchaseDate, accrualId, accrualName, productName, productId, productType, employeeId = null, employeeName = null, uniqueId = null, rowId = null, stockRowIndex = null) {
            let parsed = parsePurchaseDate(purchaseDate);
            if (!parsed) {
                Swal.fire("Invalid purchase date format.");
                return;
            }
            
            let startDate = new Date(parsed.year, parsed.monthIndex, parsed.day);
            let formattedStartDate = formatDateToYMD(startDate);
            
            Swal.fire({
                title: "Accrual Schedule Details",
                html: `
                    <div class="mb-3"><label>Start Date:</label><input type="date" id="accrualStartDate" class="form-control" value="${formattedStartDate}"></div>
                    <div class="mb-3"><label>Number of Months:</label><input type="number" id="accrualMonths" class="form-control" value="1" min="1"></div>
                    <div class="mb-2"><strong>Total Amount: ${total.toFixed(currencyDecimals)}</strong></div>
                `,
                width: '500px',
                showCancelButton: true,
                confirmButtonText: "Generate Schedule",
                preConfirm: () => {
                    let startDate = $('#accrualStartDate').val();
                    let months = parseInt($('#accrualMonths').val(), 10);
                    if (!startDate || !months || months < 1) {
                        Swal.showValidationMessage("Please enter valid values");
                        return false;
                    }
                    return { startDate: startDate, months: months };
                }
            }).then(result => {
                if (result.isConfirmed && result.value) {
                    generateAccrualTable(total, result.value.startDate, result.value.months, accrualId, accrualName, productName, productId, productType, employeeId, employeeName, uniqueId, rowId, stockRowIndex); // ← pass stockRowIndex
                }
            });
        }

        function generateAccrualTable(total, startDateStr, months, accrualId, accrualName, productName, productId, productType, employeeId, employeeName, uniqueId, rowId, stockRowIndex) { // ← add stockRowIndex
            let parsed = parsePurchaseDate(startDateStr);
            if (!parsed) return;
            
            let yearly = parsed.year;
            let monthIndex = parsed.monthIndex;
            let roundedTotal = Math.ceil(total * 100) / 100;
            let equalAmount = parseFloat((roundedTotal / months).toFixed(currencyDecimals));
            let startDate = new Date(yearly, monthIndex, parsed.day);
            let endDate = new Date(yearly, monthIndex + months, 0);
            
            let formattedStartDate = formatDateToYMD(startDate);
            let formattedEndDate = formatDateToYMD(endDate);
            
            let accrualRows = [];
            let runningTotal = 0;

            for (let i = 0; i < months; i++) {
                let amount = (i === months - 1) ? parseFloat((roundedTotal - runningTotal).toFixed(currencyDecimals)) : equalAmount;
                amount = parseFloat(amount.toFixed(currencyDecimals));
                runningTotal = parseFloat((runningTotal + amount).toFixed(currencyDecimals));
                
                let accrualDate = new Date(yearly, monthIndex + i + 1, 0);
                let formattedAccrualDate = formatDateToYMD(accrualDate);
                
                // ← NO DOM append here — renderAccrualTable() handles all rendering
                
                accrualRows.push({
                    month_no: i + 1,
                    accrual_date: formattedAccrualDate,
                    product_id: productId,
                    accrual_unique_id: uniqueId,
                    product_name: productName,
                    product_type: productType,
                    accrual_account_id: accrualId,
                    accrual_account_name: accrualName,
                    amount: amount,
                    row_id: rowId,
                    stock_row_index: stockRowIndex, // ← now correctly passed in
                    employee_id: employeeId,
                    employee_name: employeeName,
                    original_cost: total,
                    rounded_cost: roundedTotal,
                    monthly_accrual: equalAmount,
                    start_date: formattedStartDate,
                    end_date: formattedEndDate,
                    asset_type: productType === "Asset" && employeeId ? "Employee" : null
                });
            }
            
            // 1. Remove existing accruals for this row (user confirmed replacement)
            window.accrualData = window.accrualData.filter(item =>
                String(item.row_id) !== String(rowId)
            );

            // 2. Add new accrual rows to memory
            window.accrualData.push(...accrualRows); // ← was commented out — CRITICAL fix

            // 3. Save and re-render
            saveAccrualData();
            renderAccrualTable();

            Swal.fire({
                icon: 'success',
                title: 'Success',
                text: `Accrual schedule generated for ${productName}`,
                timer: 2000,
                showConfirmButton: false
            });
        }
    
    
    // ========== DELETE ACCRUAL BUTTON ==========
    $(document).on('click', '.delete-accrual-btn', function(e) {
        e.stopPropagation();
        e.preventDefault();
        let uniqueId = $(this).data('accrual-id');
        let productName = $(this).closest('tr').find('td:eq(2)').text();
        
        Swal.fire({
            title: 'Remove Accrual?',
            text: `Are you sure you want to remove the accrual schedule for ${productName}?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, remove it!'
        }).then((result) => {
            if (result.isConfirmed) {
                removeAccrualByUniqueId(uniqueId);
            }
        });
    });
    
    function removeAccrualByUniqueId(uniqueId) {
        if (!uniqueId) return;
        
        let itemToRemove = window.accrualData.find(item => 
            String(item.accrual_unique_id) === String(uniqueId)
        );
        
        if (itemToRemove) {
            let rowId = itemToRemove.row_id;
            window.accrualData = window.accrualData.filter(item =>
                String(item.row_id) !== String(rowId)
            );
        }
        
        saveAccrualData();
        renderAccrualTable();
        
        Swal.fire({
            icon: 'success',
            title: 'Removed',
            text: 'Accrual schedule removed',
            timer: 1200,
            showConfirmButton: false
        });
    }
    
    // ========== INITIALIZE EXISTING DATA ==========
    function initializeExistingData() {

        // Ensure all existing rows have unique row_id
        $('#stocks-container tr').each(function(index) {

            let row = $(this);

            if (!row.attr('data-row-id')) {

                let newId = 'row_existing_' + index;

                row.attr('data-row-id', newId);
            }

        });

        // Initialize product metadata
        $('.product-select').each(function() {

            let row = $(this).closest('tr');
            let productId = $(this).val();

            if (productId) {

                row.data("current-product-id", productId);

                let selected = $(this).find('option:selected');

                let productType = selected.data('type');
                let expenseType = selected.data('expense-type');
                let assetType = selected.data('asset-type');

             
             // Update button visibility using the new function
updateAccrualButtonVisibility(row);

                row.data("product-type", productType);
                row.data("expense-type", expenseType);
                row.data("asset-type", assetType);

                row.data(
                    "deduction-code",
                    selected.data('deduction-code')
                );

                row.data(
                    "deduction-name",
                    selected.data('deduction-name')
                );

            }

        });

        calculateTotal();
    }
    
    initializeExistingData();
    
    // ========== FORM SUBMIT HANDLER ==========
    document.getElementById('formId').addEventListener('submit', function(e) {
        let supplier = document.getElementById('supplier_id').value;
        if (!supplier) {
            e.preventDefault();
            alert("Please select a supplier.");
            return false;
        }
        let submitButton = document.getElementById('submitBtn');
        submitButton.disabled = true;
        submitButton.innerHTML = 'Updating...';
    });
    
    
    $(document).on('change', '.unit-select', function() {
        let row = $(this).closest('tr');
        let price = $(this).find(':selected').data('price') || 0;
        row.find('.sa_price').val(price);
    });
});
</script>

<script>
    // (2026-11-14) "No VAT on this purchase": every line's VAT rate is 0
    (function () {
        var cb = document.getElementById('no_vat'); if (!cb) return;
        var wrap = document.getElementById('no_vat_reason_wrap'), reason = document.getElementById('no_vat_reason');
        if (cb.checked && window.jQuery) { jQuery(function () { setTimeout(function () { jQuery('#stocks-container .rate').first().trigger('change'); if (typeof window.calculateTotal === 'function') window.calculateTotal(); }, 0); }); }
        cb.addEventListener('change', function () {
            wrap.style.display = cb.checked ? '' : 'none';
            reason.required = cb.checked;
            if (cb.checked) reason.focus();
            // recalc through the page's own handlers (calculateTotal is not global on every page)
            if (window.jQuery) { jQuery('#stocks-container .rate').first().trigger('change'); }
            if (typeof window.calculateTotal === 'function') window.calculateTotal();
        });
    })();
</script>
{{-- (2026-11-27) payroll deductions follow the lines' qty / rate; amounts editable --}}
@include('warehouse-purchase.partials.deduction-sync')
@include('warehouse-purchase.partials.line-cols', ['cols' => [24, 8, 6, 8, 8, 7, 9, 20, 8, 2]])
@endsection