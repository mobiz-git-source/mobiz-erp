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
    #componentTable {
    table-layout: fixed;
    width: 100%;
}

#componentTable td {
    overflow: hidden;
    white-space: nowrap;
}
.product-select {
    max-width: 100%;
    overflow: hidden;
    text-overflow: ellipsis;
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

/* Force right alignment on numeric fields regardless of any global
   .form-control rule that might otherwise win out over .text-end. */
#componentTable input.quantity,
#componentTable input.rate,
#componentTable input.tax_amt,
#componentTable input.amount,
.summary-strip input.form-control {
    text-align: right !important;
}
</style>

<div class="main-panel mz-panel">
    <div class="content-wrapper">
        <div class="mz wp-form">
            <div class="mz-hero">
              <div><h1>Confirm {{ $purchase->invoice_no }}</h1><p>Check the lines and totals · confirming posts the stock and the GL</p></div>
              <div class="mz-right">
                <a href="{{ url('warehouse-purchase.view', $purchase->id) }}" class="mz-hb"><i class="mdi mdi-eye-outline"></i> View</a>
                @include('partials.back-link', ['url' => url('warehouse-purchase/pending')])
              </div>
            </div>
            <div class="mz-card">
                <div class="wp-body">
                    {{-- Server-side validation errors --}}
                    @if ($errors->any())
                    <div class="alert alert-danger">
                      <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                    @endif

                    @if (session('error'))
                    <div class="alert alert-danger">
                      <strong>Error:</strong> {{ session('error') }}
                    </div>
                    @endif

                    @if (session('info'))
                    <div class="alert alert-info">
                      {{ session('info') }}
                    </div>
                    @endif

                    @if (session('success'))
                    <div class="alert alert-success">
                      {{ session('success') }}
                    </div>
                    @endif

                    <!-- Form Start -->
                    <form class="form-sample" action="{{ route('warehouse-purchase.confirmation') }}" method="post" id="formId">
                        {{ csrf_field() }}
<input type="hidden" name="purchase_id" value="{{$purchase->id}}">
<!-- FIXED: confirmation() had no idempotency protection at all until now.
     A fresh UUID per page load, checked server-side (see the token guard
     added at the top of confirmation()) to reject a duplicate submit —
     same pattern as purchase_cancel()'s existing idempotency_tokens usage
     elsewhere in this app, applied here for the first time. -->
<input type="hidden" name="idempotency_token" value="{{ \Str::uuid() }}">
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
                                    <input type="date" class="form-control" name="in_date" id="in_date" value="{{$purchase->in_date}}" min="2000-01-01" max="{{ now()->format('Y-m-d') }}" required>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="ref_no" class="required">Ref No:</label>
                                    <input type="text" class="form-control" name="ref_no" id="ref_no" value="{{$purchase->invoice_no}}" readonly style="background-color:#e9eaf1;" title="System-generated purchase number">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="ref_date" class="required">Ref Date:</label>
                                    <input type="date" class="form-control" name="ref_date" id="ref_date"  value="{{$purchase->ref_date}}" min="2000-01-01" max="{{ now()->format('Y-m-d') }}">
                                </div>
                            </div>
                        </div>

                        <!-- Product Stock Table -->
                        <div class="row">
                            <div class="col-md-12">
                                <div class="wp-sec">Items</div>
                                {{-- (2026-11-14) fixed column widths: header and lines line up and fill the full width --}}
                                <style>
                                    #componentTable { table-layout: fixed; width: 100%; }
                                    #componentTable td, #componentTable th { overflow: hidden; }
                                    #componentTable .select2-container { width: 100% !important; max-width: 100%; }
                                </style>
                                <div class="wp-lines"><table class="table" id="componentTable" width="100%">
                                    <colgroup>
                                        <col style="width:26%"><col style="width:10%"><col style="width:9%"><col style="width:10%">
                                        <col style="width:9%"><col style="width:11%"><col style="width:25%">
                                    </colgroup>
                                    <thead>
                                        <tr>
                                            <th>Product</th>
                                            <th>Unit</th>
                                            <th class="text-end">Quantity</th>
                                            <th class="text-end">Rate</th>
                                            <th class="text-end">Vat</th>
                                            <th class="text-end">Total</th>
                                            <th>Description</th>
                                        </tr>
                                    </thead> 
                                    <tbody id="stocks-container">
                                    @if($purchase)
                                    @foreach($purchase->purchaseDetail as $key => $detil)
                                     @php
                                            $productsById = $productsById ?? $products->keyBy('id');   // (2026-11-25) keyed once, not a scan per line
                                            $product = $productsById[$detil->item_id] ?? null;
                                            $productType = $product ? $product->product_type : '';
                                            $accrualName = $product && $product->accrualAccount ? $product->accrualAccount->name : '';
                                            $accrualId = $product ? $product->accrual_gl_id : '';
                                            $assetType = $product ? $product->asset_type : '';
                                             $expenseType = $product ? $product->expense_type : '';
                                            $deductionCode = $product ? $product->deduction_code : '';
                                            $deductionName = $product && $product->allowanceMaster ? $product->allowanceMaster->name : '';
                                        @endphp
                                        {{-- Stored (pre-discount) line figures: the server recalculates the
                                             discount and VAT from exactly these, so the page uses them too. --}}
                                        <tr data-line-id="{{ $detil->id }}" data-taxable="{{ $detil->taxable }}" data-tax-amt="{{ $detil->tax_amt }}">
                                            <td width="40%">
                                                <select name="stocks[0][product_id]" class="form-control product-select" required>
                                                    @if($product)
                                                        <option selected value="{{ $product->id }}"
                                                         data-type="{{ $product->product_type }}"
                                                        data-accrual="{{ $product->accrualAccount->name ?? '' }}"
                                                        data-accrual-id="{{ $product->accrual_gl_id ?? '' }}"
                                                        data-asset-type="{{ $product->asset_type }}"
                                                        data-expense-type="{{ $product->expense_type }}"
                                                        data-deduction-code="{{ $product->deduction_code }}"
                                                        data-deduction-name="{{ $product->allowanceMaster->name ?? '' }}">{{ $product->name }}</option>
                                                    @endif
                                                </select>
                                            </td>
                                            <td width="5%">
                                                <select name="stocks[0][unit_id]" class="form-control unit-select" required>
                                                    <option value="{{$detil->unit}}"> {{$detil->unitData->name}}</option>
                                                </select>
                                            </td>
                                            <td width="5%">
                                                <input type="text" class="form-control quantity text-end" name="stocks[0][quantity]" value="{{$detil->quantity}}" readonly required>
                                            </td>
                                            <td width="10%">
                                                <input type="text" class="form-control rate text-end" name="stocks[0][rate]" value="{{$detil->rate}}" readonly required>
                                            </td>
                                            <td width="10%">
                                                <input type="text" class="form-control tax_amt text-end" name="stocks[0][tax]" value="{{$detil->tax_amt}}" readonly required>
                                            </td>
                                            <td width="10%">
                                                <input type="text" class="form-control amount text-end" name="stocks[0][total]" value="{{$detil->amount}}" required readonly>
                                            </td>
                                               <td width="10%">
                                                <input type="text" class="form-control description" name="stocks[0][description]" value="{{$detil->product_description}}"  readonly>
                                            </td>
                                             <!-- <td width="8%">
                                               <button type="button" class="btn btn-warning accrual-btn" 
        style="display: {{ ($productType == 'Asset') || (in_array($productType, ['Service', 'Expense'], true) && $expenseType == 'Employee') ? 'block' : 'none' }};">
        {{ in_array($productType, ['Service', 'Expense'], true) && $expenseType == 'Employee' ? 'Payroll Deduction' : 'Accrual' }}
    </button>
                                            </td> -->
                                            <!-- <td width="4%">
                                                <button type="button" class="btn btn-danger btn-small remove-row">&times;</button>
                                            </td> -->
                                        </tr>
                                        @endforeach
                                        @endif
                                    </tbody>
                                </table></div>
                                <!-- <button type="button" id="add-row" class="btn btn-primary mt-3">Add Row</button> -->
                            </div>
                        </div>

                        <br>

            <div class="wp-sec" id="advanceHeader" style="display:none;">Advance payments</div>
             <div id="advanceTable" class="wp-lines" style="display:none;">
              <table class="table table-bordered table-sm align-middle">
    <thead class="table-light">
        <tr> 
            <th>Date</th>
            <th>Invoice No</th>
            <th class="text-end">Amount</th>
            <th class="text-end">Paid</th>
            <th class="text-end">Balance</th>
            <th>Reference</th>
            <th>Narration</th>
        </tr>
    </thead>
    <tbody id="paymentTableBody">
        <tr>
            <td colspan="7" class="text-center text-muted">Select a supplier to view advance</td>
        </tr>
    </tbody>
</table>

            </div>

<div class="card mt-4" id="accrualSection" style="{{ ($purchase->accruals && $purchase->accruals->count()) ? 'display:block;' : 'display:none;' }}">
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
                    <th class="text-end">Amount</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $accrualGrandTotal = 0;
                @endphp
                @if($purchase->accruals && $purchase->accruals->count())
                    @foreach($purchase->accruals as $index => $accrual)
                        @php
                            $accrualGrandTotal += $accrual->amount;
                            $product = $products->where('id', $accrual->product_id)->first();
                            $productName = $product ? $product->name : 'N/A';
                            $productType = $product ? $product->product_type : 'N/A';
                            
                            // Get employee name from accrualData if available
                            $employeeName = '-';
                            if(isset($accrualData[$index]) && !empty($accrualData[$index]['employee_name'])) {
                                $employeeName = $accrualData[$index]['employee_name'];
                            }
                        @endphp
                        <tr data-product="{{ $accrual->product_id }}">
                            <td>{{ $index + 1 }}</td>
                            <td>{{ sys_date($accrual->accrual_date) }}</td>
                            <td>{{ $productName }}</td>
                            <td>{{ $productType }}</td>
                            <td>{{ $employeeName }}</td>
                            <td>{{ $accrual->account->name ?? 'N/A' }}</td>
                            <td class="text-end">{{ number_format($accrual->amount, 2) }}</td>
                        </tr>
                    @endforeach
                @endif
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="6" class="text-end">Grand Total</th>
                    <th id="accrualGrandTotal" class="text-end">{{ number_format($accrualGrandTotal, 2) }}</th>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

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
                    <th class="text-end">Amount</th>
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
                            $product = $products->where('id', $deduction->product_id)->first();
                            $productName = $product ? $product->name : 'N/A';
                            $allowance = \App\Models\AllowanceMaster::find($deduction->allowance_id);
                            $allowanceName = $allowance ? $allowance->name : 'N/A';
                            $employee = \App\Models\Payroll::find($deduction->employee_id);
                            $employeeName = $employee ? $employee->name : 'N/A';
                        @endphp
                        <tr data-product="{{ $deduction->product_id }}">
                            <td>{{ $index + 1 }}</td>
                            <td>{{ sys_date($deduction->deduction_date) }}</td>
                            <td>{{ $productName }}</td>
                            <td>{{ $deduction->product_type }}</td>
                            <td>{{ $employeeName }}</td>
                            <td>{{ $allowanceName }}</td>
                            <td class="text-end">{{ number_format($deduction->amount, 2) }}</td>
                            <td>{{ $deduction->narration }}</td>
                        </tr>
                    @endforeach
                @endif
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="6" class="text-end">Grand Total</th>
                    <th id="deductionGrandTotal" class="text-end">{{ number_format($deductionGrandTotal, 2) }}</th>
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
                                    <input type="text" class="form-control text-end" id="total" name="total" value="{{ number_format($purchase->total, $currencyDecimals ?? 2, '.', '') }}" readonly>
                                </div>
                                <div class="summary-field">
                                    <label for="discount_type">Discount Type</label>
                                    {{-- Locked: confirmation always uses the discount saved on the purchase. --}}
                                    <input type="hidden" name="discount_type" value="{{ $purchase->discount_type }}">
                                    <select class="form-control" id="discount_type" disabled>
                                        <option value="1" {{ $purchase->discount_type == 1 ? 'selected' : '' }}>Percentage </option>
                                        <option value="0" {{ $purchase->discount_type == 0 ? 'selected' : '' }}>Amount </option>
                                    </select>
                                </div>
                                <div class="summary-field">
                                    <label for="discount">Discount Value</label>
                                    <input type="text" class="form-control text-end" id="discount"
                                    value="{{ number_format($purchase->discount, $currencyDecimals ?? 2, '.', '') }}" readonly>
                                    <input type="hidden" id="discount_amount" name="discount"
                                    value="{{ $purchase->discounted_amount }}">
                                </div>
                                <div class="summary-field">
                                    <label for="sub_total">Sub Total</label>
                                    <input type="text" class="form-control text-end" id="sub_total" name="sub_total" value="{{ number_format($purchase->total-$purchase->discounted_amount, $currencyDecimals ?? 2, '.', '') }}" readonly>
                                </div>
                                <div class="summary-field">
                                    <label for="total_tax">Total VAT</label>
                                    <input type="text" class="form-control text-end" id="total_tax" name="total_tax" value="{{ number_format($purchase->total_tax, $currencyDecimals ?? 2, '.', '') }}" readonly>
                                </div>
                                <div class="summary-field">
                                    <label for="round_off">Round Off</label>
                                    <input type="text" class="form-control text-end" id="round_off" name="round_off" value="{{ number_format($purchase->round_off, $currencyDecimals ?? 2, '.', '') }}" >
                                </div>
                                <div class="summary-field summary-field-highlight">
                                    <label for="grand_total">Grand Total</label>
                                    <input type="text" class="form-control text-end" id="grand_total" name="grand_total" value="{{ number_format($purchase->grand_total, $currencyDecimals ?? 2, '.', '') }}" readonly>
                                </div>
                            </div>

                            <div class="mt-3">
                                <label for="narration">Narration:</label>
                                <input type="text" class="form-control" id="narration" name="narration" value="{{$purchase->narration}}" >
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
                            <a href="{{ url('warehouse-purchase/pending') }}" class="btn btn-light border">Back</a>
                            <button type="submit" class="btn btn-primary" id="submitBtn">
                                <i class="mdi mdi-check-circle-outline"></i> Confirm and post
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>


@endsection
@section('script')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
  // FIXED: removed a second, uncoordinated submit handler that used to sit
  // here — it unconditionally disabled #submitBtn and set it to
  // "Submitting..." on EVERY submit attempt, running BEFORE the validation
  // handler below ever got a chance to check anything. When that validation
  // handler then caught an underpayment/overpayment and called
  // preventDefault() to show the confirm dialog, the button was already
  // stuck disabled with no code path to re-enable it — clicking Cancel on
  // the dialog left the form completely unusable until a full page reload.
  // The validation handler below already disables the button correctly, as
  // its LAST step, only once every check has actually passed.
</script>
<script>
$(document).ready(function () {
    // Initialize Select2 for existing product dropdowns
    $('.product-select').select2({
        placeholder: '-- Select Product --',
        allowClear: true
    });

    // Initialize existing accrual data
    let existingAccruals = @json($purchase->accruals ?? []);
    window.existingAccrualsByProduct = {};
    
    existingAccruals.forEach(accrual => {
        if (!window.existingAccrualsByProduct[accrual.product_id]) {
            window.existingAccrualsByProduct[accrual.product_id] = [];
        }
        window.existingAccrualsByProduct[accrual.product_id].push(accrual);
    });

    // Show accrual section if there are existing accruals
    if (existingAccruals.length > 0) {
        $("#accrualSection").show();
    }

    // Initialize product data attributes for existing rows
    $('.product-select').each(function() {
        let row = $(this).closest('tr');
        let selectedOption = $(this).find('option:selected');
        let productType = selectedOption.data('type');
        let assetType = selectedOption.data('asset-type');
        let expenseType = selectedOption.data('expense-type');
        
        console.log('Initializing product:', {
            product: selectedOption.text(),
            productType: productType,
            assetType: assetType,
            expenseType: expenseType
        });
        
        row.data("product-type", productType);
        row.data("asset-type", assetType);
        row.data("expense-type", expenseType);
        
        // Show/hide accrual button based on product type
        if (productType === "Asset") {
            row.find(".accrual-btn").show();
        } else if ((productType === "Service" || productType === "Expense") && expenseType === "Employee") {
            row.find(".accrual-btn").show().text("Payroll Deduction");
        } else {
            row.find(".accrual-btn").hide();
        }
    });

    let rowIdx = 1;

    // Function to add a new row
    function addNewRow() {
        const newRow = `
            <tr>
                <td width="40%">
                    <select name="stocks[${rowIdx}][product_id]" class="form-control product-select" required>
                        <option value="">-- Select Product --</option>
                        @foreach($products as $product)
                            <option value="{{ $product->id }}" 
                                    data-type="{{ $product->product_type }}"
                                    data-asset-type="{{ $product->asset_type }}"
                                    data-expense-type="{{ $product->expense_type }}"
                                    data-deduction-code="{{ $product->deduction_code }}"
                                    data-deduction-name="{{ $product->allowanceMaster->name ?? '' }}"
                                    data-accrual="{{ $product->accrualAccount->name ?? '' }}"
                                    data-accrual-id="{{ $product->accrual_gl_id ?? '' }}">
                                {{ $product->name }}
                            </option>
                        @endforeach
                    </select>
                </td>
                <td width="15%">
                    <select name="stocks[${rowIdx}][unit_id]" class="form-control unit-select" required>
                        <option value="">Unit</option>
                    </select>
                </td>
                <td width="10%"> 
                    <input type="text" class="form-control quantity" name="stocks[${rowIdx}][quantity]" value="0" required>
                </td>
                <td width="10%">
                    <input type="text" class="form-control rate" name="stocks[${rowIdx}][rate]" value="0" required>
                </td>
                <td width="10%">
                    <input type="text" class="form-control tax_amt" name="stocks[${rowIdx}][tax]" value="0" required>
                </td>
                <td width="10%">
                    <input type="text" class="form-control amount" name="stocks[${rowIdx}][total]" value="0" readonly>
                </td>
                <td width="10%">
                    <input type="text" class="form-control description" name="stocks[${rowIdx}][description]" placeholder="Description">
                </td>
                <td width="8%">
                    <button type="button" class="btn btn-warning accrual-btn" style="display:none;">
                        Accrual
                    </button>
                </td>
                <td width="4%">
                    <button type="button" class="btn btn-danger btn-small remove-row">&times;</button>
                </td>
            </tr>`;

        $('#stocks-container').append(newRow);

        // Reinitialize Select2 for the new dropdown
        $(`#stocks-container tr:last-child .product-select`).select2({
            placeholder: '-- Select Product --',
            allowClear: true
        });

        rowIdx++;
    }

    // Event binding for adding a new row
    $('#add-row').on('click', addNewRow);

    // Remove row
    $('#stocks-container').on('click', '.remove-row', function () {
        let row = $(this).closest('tr');
        let productId = row.find('.product-select').val();
        
        // Remove accrual entries for this product
        if (window.existingAccrualsByProduct && window.existingAccrualsByProduct[productId]) {
            delete window.existingAccrualsByProduct[productId];
        }
        removeAccrualEntriesForProduct(productId);
        removeDeductionEntriesForProduct(productId);
        
        $(this).closest('tr').remove();
        calculateTotal();
    });

    // When product is selected, show/hide accrual button and set data attributes
    $(document).on("change", ".product-select", function () {
        let selectedOption = $(this).find("option:selected");
        let productType = selectedOption.data("type");
        let assetType = selectedOption.data("asset-type");
        let expenseType = selectedOption.data("expense-type");
        let deductionCode = selectedOption.data("deduction-code");
        let deductionName = selectedOption.data("deduction-name");
        let row = $(this).closest("tr");
        
        console.log('Product changed:', {
            product: selectedOption.text(),
            productType: productType,
            assetType: assetType,
            expenseType: expenseType
        });
        
        // Store data attributes
        row.data("product-type", productType);
        row.data("asset-type", assetType);
        row.data("expense-type", expenseType);
        row.data("deduction-code", deductionCode);
        row.data("deduction-name", deductionName);
        
        // Show/hide accrual button
        if (productType === "Asset") {
            row.find(".accrual-btn").show().text("Accrual");
        } else if ((productType === "Service" || productType === "Expense") && expenseType === "Employee") {
            row.find(".accrual-btn").show().text("Payroll Deduction");
        } else {
            row.find(".accrual-btn").hide();
        }
    });

    // Load units based on selected product
    $('#stocks-container').on('change', '.product-select', function () {
        const productId = $(this).val();
        const row = $(this).closest('tr');

        row.find('.unit-select').html('<option value="">Unit</option>');

        if (productId) {
            $.ajax({
                url: `{{ route('get-units', ':productId') }}`.replace(':productId', productId),
                type: 'GET',
                success: function (response) {
                    if (response.units && response.units.length > 0) {
                        response.units.forEach(function (unit) {
                            row.find('.unit-select').append(`<option value="${unit.id}">${unit.name}</option>`);
                        });
                    }
                },
                error: function () {
                    alert('Failed to load units.');
                }
            });
        }
    });

    // ==========================================================
    // TOTALS — discount first, then VAT on the discounted amount.
    // Mirrors WarehousePurchaseController@confirmation step for step,
    // so the VAT and grand total sent to the server match it exactly
    // (the server check has zero tolerance):
    //   1. round each line's stored taxable to the currency decimals
    //   2. spread the discount by line value, rounding each line;
    //      the leftover cent goes to the largest line
    //   3. VAT per line = discounted taxable x the line's VAT rate,
    //      rounded per line
    //   4. grand total = net lines + VAT + round off
    // ==========================================================
    const PI_DEC            = {{ (int) ($currencyDecimals ?? 2) }};
    const PI_DISCOUNT_TYPE  = {{ (int) $purchase->discount_type }};
    const PI_DISCOUNT_VALUE = {{ (float) $purchase->discount }};
    const PI_STORE_VAT_RATE = {{ (float) ($storeVat ?? 0) }} / 100;
    @php
        // VAT_FIX 2026-10-20: each product's own VAT rate (tax_id -> taxes.percentage),
        // exactly what the server uses at confirmation — same as sales.
        $purchaseTaxRates = \App\Models\Tax::pluck('percentage', 'id');
        $purchaseVatRates = $products->mapWithKeys(fn ($p) => [$p->id => (float) ($purchaseTaxRates[$p->tax_id] ?? 0)]);
    @endphp
    const PRODUCT_VAT = @json($purchaseVatRates);
    function productVatRate($row) {
        const id = $row.find('.product-select').val();
        if (document.getElementById('no_vat') && document.getElementById('no_vat').checked) return 0;   // No VAT on this purchase
        return id && PRODUCT_VAT[id] !== undefined ? (parseFloat(PRODUCT_VAT[id]) || 0) / 100 : 0;
    }

    // Same result as PHP round(): pre-round to 15 significant digits,
    // then round half away from zero (Math.round alone gives 1.005 -> 1.00).
    function phpRound(value, dec) {
        const f = Math.pow(10, dec);
        const x = parseFloat((Number(value) * f).toPrecision(15));
        const r = Math.sign(x) * Math.round(Math.abs(x));
        return (r / f) + 0; // + 0 turns -0 into 0
    }

    // Same rule as the server: a line whose stored VAT is the store rate
    // applied to its full OR its discounted amount (the create page saves
    // the after-discount VAT) uses the store rate exactly; zero VAT stays
    // zero; a VAT typed by hand keeps its own ratio. The band only
    // identifies the rate - the VAT itself is recalculated exactly.
    function lineVatRate(taxable, taxAmt, lineNet) {
        if (taxable == 0 || taxAmt == 0) return 0;
        const unit = 1 / Math.pow(10, Math.min(PI_DEC, 2));
        const band = 0.5 * unit + PI_STORE_VAT_RATE * unit + 1e-9;
        if (PI_STORE_VAT_RATE > 0 && (
            Math.abs(taxAmt - taxable * PI_STORE_VAT_RATE) <= band ||
            Math.abs(taxAmt - lineNet * PI_STORE_VAT_RATE) <= band
        )) {
            return PI_STORE_VAT_RATE;
        }
        return taxAmt / taxable;
    }

    $(document).on('keyup change', '.rate, .quantity, .tax_amt', function () {
        calculateTotal();
    });

function calculateTotal() {
    const lines = [];
    $('#stocks-container tr').each(function () {
        const $row = $(this);
        if (!$row.find('.rate').length) return;

        const storedTaxable = $row.attr('data-taxable');
        const storedTax     = $row.attr('data-tax-amt');
        const qty  = parseFloat($row.find('.quantity').val()) || 0;
        const rate = parseFloat($row.find('.rate').val()) || 0;

        // Use the stored taxable (not qty x rate): the rate column is kept
        // to 3 decimals, so qty x rate can differ from what was saved.
        const taxable = storedTaxable !== undefined ? (parseFloat(storedTaxable) || 0) : qty * rate;
        const taxAmt  = storedTax !== undefined ? (parseFloat(storedTax) || 0) : (parseFloat($row.find('.tax_amt').val()) || 0);

        lines.push({
            $row: $row,
            id: parseInt($row.attr('data-line-id'), 10) || Number.MAX_SAFE_INTEGER,
            taxable: taxable,
            taxAmt: taxAmt,
            gross: phpRound(taxable, PI_DEC),
        });
    });
    lines.sort((a, b) => a.id - b.id); // same order as the server (by line id)

    // 1. Gross taxable
    let grossTaxable = 0;
    lines.forEach(l => { grossTaxable += l.gross; });
    grossTaxable = phpRound(grossTaxable, PI_DEC);

    // 2. Discount, spread across lines
    let headerDiscount = PI_DISCOUNT_TYPE === 1
        ? (grossTaxable * PI_DISCOUNT_VALUE) / 100
        : PI_DISCOUNT_VALUE;
    headerDiscount = phpRound(Math.max(0, Math.min(headerDiscount, grossTaxable)), PI_DEC);

    let allocated = 0;
    let largest = null;
    lines.forEach(l => {
        l.disc = grossTaxable > 0 ? phpRound(headerDiscount * l.gross / grossTaxable, PI_DEC) : 0;
        allocated += l.disc;
        if (largest === null || l.gross > largest.gross) largest = l;
    });
    const remainder = phpRound(headerDiscount - allocated, PI_DEC);
    if (largest && remainder != 0) {
        largest.disc = phpRound(largest.disc + remainder, PI_DEC);
    }

    // 3. VAT on the discounted line amount
    let netTaxable = 0;
    let totalTax   = 0;
    lines.forEach(l => {
        const lineNet = phpRound(l.gross - l.disc, PI_DEC);
        // VAT_FIX 2026-10-20: product rate, not the VAT saved on the line.
        const lineTax = phpRound(lineNet * productVatRate(l.$row), PI_DEC);
        netTaxable += lineNet;
        totalTax   += lineTax;

        l.$row.find('.tax_amt').val(lineTax.toFixed(PI_DEC));
        l.$row.find('.amount').val(phpRound(lineNet + lineTax, PI_DEC).toFixed(PI_DEC));
    });
    netTaxable = phpRound(netTaxable, PI_DEC);
    totalTax   = phpRound(totalTax, PI_DEC);

    // 4. Grand total
    const roundOff   = phpRound(parseFloat(String($('#round_off').val()).replace(/,/g, '')) || 0, PI_DEC);
    const grandTotal = phpRound(netTaxable + totalTax + roundOff, PI_DEC);

    $('#total').val(grossTaxable.toFixed(PI_DEC));
    $('#sub_total').val(netTaxable.toFixed(PI_DEC));
    $('#total_tax').val(totalTax.toFixed(PI_DEC));
    $('#grand_total').val(grandTotal.toFixed(PI_DEC));
}

    // Update round off handler - FIXED
    // BUG FIX (2026-10-01): this handler was computing grand total as
    // sub_total + round_off only, on the mistaken assumption that
    // "#sub_total already includes tax" - it doesn't. #sub_total is set in
    // calculateTotal() (above) to subtotalAfterDiscount, BEFORE VAT is
    // added; VAT lives separately in #total_tax. Omitting it here silently
    // dropped the full VAT amount from grand_total every time the user
    // typed into Round Off, which then made a fully-paid, perfectly
    // balanced invoice look like an overpayment (grand_total understated
    // by the VAT amount) - blocking a valid submit at the client-side
    // "Overpayment Detected" check further down, before it could ever
    // reach the server's own VAT-mismatch validation.
    $('#round_off').on('keyup change', function() {
        calculateTotal();
        refreshPaidInfoDisplay();
    });

    // Refresh paid info display - FIXES -0.00 ISSUE
    // DIAGNOSTIC_SUMMARY_REMOVED: the visible "Grand Total / Paid / Balance / Round Off"
    // line was added for diagnosis only and was disturbing the page layout, so this
    // function now just recomputes the values (still used elsewhere) without rendering
    // the #paid-warning banner.
    function refreshPaidInfoDisplay() {
        let totalPaid = 0;
        $('input[name="paid[]"]').each(function() {
            totalPaid += parseFloat($(this).val()) || 0;
        });

        let grandTotal = parseFloat($('#grand_total').val()) || 0;
        let roundOff = parseFloat($('#round_off').val()) || 0;

        // Calculate balance with proper rounding to avoid -0.00
        let balance = grandTotal - totalPaid;

        // Fix for -0.00 issue: if balance is very close to zero (within 0.009), set to exactly 0
        if (Math.abs(balance) < 0.009) {
            balance = 0;
        }

        $('#paid-warning').remove();
    }

    // Discount type change handler
    $('#discount_type').on('change', function() {
        calculateTotal();
    });

    // Show the after-discount VAT and totals as soon as the page opens
    calculateTotal();

    // Prevent form submission on Enter key press
    document.querySelector('.form-sample').addEventListener('keydown', function (event) {
        if (event.key === 'Enter' && event.target.tagName !== 'TEXTAREA') {
            event.preventDefault();
        }
    });

    // 🔹 Function to load supplier advance payments
    function loadSupplierAdvance(supplierId) {
        if (!supplierId) {
            $('#advanceHeader, #advanceTable').hide();
            $('#paymentTableBody').html('<tr><td colspan="7" class="text-center text-muted">Select a supplier to view records</td></tr>');
            return;
        }

        $.ajax({
            url: "{{ url('/get-supplier-advance') }}/" + supplierId,
            type: "GET",
            success: function(response) {
                let advances = response.advances || [];

                // Always hide before loading
                $('#advanceHeader, #advanceTable').hide();
                $('#paymentTableBody').empty();

                // Remove duplicate advances by invoice_no
                const uniqueAdvances = [];
                const seenAdvNo = new Set();
                advances.forEach(a => {
                    if (!seenAdvNo.has(a.invoice_no)) {
                        uniqueAdvances.push(a);
                        seenAdvNo.add(a.invoice_no);
                    }
                });

                // If no advances found
                if (uniqueAdvances.length === 0) {
                    $('#paymentTableBody').html('<tr><td colspan="7" class="text-center text-muted">No advance payments found</td></tr>');
                    return;
                }

                $('#advanceHeader').show();
                $('#advanceTable').show();

                // Append rows
                uniqueAdvances.forEach(function(adv) {
                    let balance = parseFloat(adv.amount - adv.paid).toFixed(2);
                    $('#paymentTableBody').append(`
                        <tr>
                            <td>${adv.invoice_date || ''}</td>
                            <td>${adv.invoice_no || 'Advance'}</td>
                            <td class="text-end">${parseFloat(adv.amount).toFixed(2)}</td>
                            <td class="text-end">
                                <!-- FIXED (critical): was pre-filled with
                                     adv.paid — the advance's EXISTING,
                                     already-consumed amount, not a fresh
                                     entry field. The controller then does
                                     $advance->paid += $paidAmount, so
                                     submitting this unedited DOUBLED the
                                     advance's recorded paid amount every
                                     time. This field represents "how much
                                     NEW allocation from this advance toward
                                     THIS purchase", so it must start at 0 —
                                     the Balance column already shows what's
                                     available (amount - paid) as reference. -->
                                <input type="hidden" name="advance_id[]" value="${adv.id}">
                                <input type="text" 
                                       class="form-control paid-input text-end" 
                                       name="paid[]" 
                                       data-amount="${parseFloat(adv.amount).toFixed(2)}"
                                       data-existing-paid="${parseFloat(adv.paid || 0).toFixed(2)}"
                                       placeholder="0.00"
                                       value="">
                            </td>
                            <td class="text-end balance-display">${balance}</td>
                            <td>${adv.reference || ''}</td>
                            <td>${adv.narration || ''}</td>
                        </tr>
                    `);
                });

                // Calculate and display total paid and balance on page load.
                // FIXED: with paid[] now starting empty (see fix above),
                // this correctly sums to 0 on load instead of the advances'
                // historical usage — the previous pre-fill bug meant this
                // summary was already wrong the moment the table rendered,
                // before the user even touched anything.
                let totalPaid = 0;
                $('input[name="paid[]"]').each(function() {
                    totalPaid += parseFloat($(this).val()) || 0;
                });
                let grandTotal = parseFloat($('#grand_total').val()) || 0;
                let roundOff = parseFloat($('#round_off').val()) || 0;
                let balance = grandTotal - totalPaid;
                
                // Fix for -0.00 issue
                if (Math.abs(balance) < 0.009) {
                    balance = 0;
                }

                // DIAGNOSTIC_SUMMARY_REMOVED: the visible #paid-warning banner was
                // diagnosis-only and is no longer rendered (see refreshPaidInfoDisplay()).
                $('#paid-warning').remove();
            },
            error: function() {
                alert("❌ Failed to load supplier invoices or advances. Please try again.");
            }
        });
    }

    // 🔹 Load advance table when supplier changes
    $(document).off('change', '#supplier_id').on('change', '#supplier_id', function() {
        let supplierId = $(this).val();
        loadSupplierAdvance(supplierId);
    });

    // 🔹 On page load — if supplier already selected, load its advances automatically
    let preselectedSupplierId = $('#supplier_id').val();
    if (preselectedSupplierId) {
        loadSupplierAdvance(preselectedSupplierId);
    }

    // FORM SUBMIT HANDLER - FIXED VALIDATION
    document.getElementById('formId').addEventListener('submit', function (event) {
        // Check if there are any paid inputs
        let hasPaidInputs = $('input[name="paid[]"]').length > 0;
        
        if (hasPaidInputs) {
            let totalPaid = 0;
            $('input[name="paid[]"]').each(function() {
                totalPaid += parseFloat($(this).val()) || 0;
            });
            let grandTotal = parseFloat($('#grand_total').val()) || 0;
            let roundOff = parseFloat($('#round_off').val()) || 0;
            
            // Calculate balance with proper rounding
            let balance = grandTotal - totalPaid;
            
            // Fix for -0.00 issue - treat very small negative numbers as zero
            if (Math.abs(balance) < 0.009) {
                balance = 0;
            }
            
            // ❌ Overpayment detected
            if (totalPaid > grandTotal + 0.009) {
                event.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'Overpayment Detected',
                    text: `Total Paid (${totalPaid.toFixed(2)}) cannot exceed Grand Total (${grandTotal.toFixed(2)}). Balance would be negative: ${balance.toFixed(2)}. Please adjust the paid amounts or round off value.`,
                    confirmButtonColor: '#d33'
                });
                return false;
            }
            
            // ⚠ Underpayment warning
            if (totalPaid + 0.009 < grandTotal) {
                event.preventDefault();
                Swal.fire({
                    icon: 'warning',
                    title: 'Underpayment',
                    html: `<div style="text-align: left;">
                        <p><strong>Grand Total:</strong> ${grandTotal.toFixed(2)}</p>
                        <p><strong>Total Paid:</strong> ${totalPaid.toFixed(2)}</p>
                        <p><strong>Round Off:</strong> ${roundOff.toFixed(2)}</p>
                        <p><strong>Balance Due:</strong> ${balance.toFixed(2)}</p>
                        <p>Do you want to continue with this underpayment?</p>
                    </div>`,
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Yes, submit anyway',
                    cancelButtonText: 'No, adjust amount'
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Re-submit the form
                        document.getElementById('formId').submit();
                    }
                });
                return false;
            }
        }
        
        // If validation passes, disable submit button
        let submitButton = document.getElementById('submitBtn');
        submitButton.disabled = true;
        submitButton.innerHTML = 'Submitting...';
    });

    // 🔹 Live balance update + paid info display with balance
    $(document).off('input', '.paid-input').on('input', '.paid-input', function() {
        let row = $(this).closest('tr');
        let paid = parseFloat($(this).val()) || 0;
        let amount = parseFloat($(this).data('amount')) || 0;
        // FIXED: was `amount - paid` — ignored the advance's EXISTING
        // consumed amount entirely, so the displayed remaining balance was
        // wrong for any advance with prior history (e.g. amount=1000,
        // already 200 used, typing 300 new showed balance=700 instead of
        // the true 500 remaining). availableBalance is what's actually
        // left to allocate from BEFORE this new entry; balance is what's
        // left AFTER it.
        let existingPaid = parseFloat($(this).data('existing-paid')) || 0;
        let availableBalance = amount - existingPaid;

        // Cap what can be typed to what's actually available — can't
        // allocate more of this advance than genuinely remains.
        if (paid > availableBalance) {
            paid = availableBalance;
            $(this).val(paid.toFixed(2));
        }

        let balance = availableBalance - paid;

        if (balance < 0) balance = 0;
        row.find('.balance-display').text(balance.toFixed(2));

        // Calculate total paid and update display with balance
        let totalPaid = 0;
        let grandTotal = parseFloat($('#grand_total').val()) || 0;
        let roundOff = parseFloat($('#round_off').val()) || 0;
        
        $('input[name="paid[]"]').each(function() {
            totalPaid += parseFloat($(this).val()) || 0;
        });
        
        // Calculate balance with proper rounding to avoid -0.00
        let totalBalance = grandTotal - totalPaid;
        
        // Fix for -0.00 issue
        if (Math.abs(totalBalance) < 0.009) {
            totalBalance = 0;
        }
        
        // DIAGNOSTIC_SUMMARY_REMOVED: the visible #paid-warning banner was
        // diagnosis-only and is no longer rendered.
        $('#paid-warning').remove();
    });

        // Accrual button click handler
        $(document).on("click", ".accrual-btn", function () {
            let row = $(this).closest("tr");
            let quantity = parseFloat(row.find('.quantity').val()) || 0;
            let rate = parseFloat(row.find('.rate').val()) || 0;
            let total = quantity * rate;
            let purchaseDate = $("#in_date").val();
            let assetType = row.data("asset-type");
            let productType = row.data("product-type");
            let productId = row.find(".product-select").val();
            let productName = row.find(".product-select option:selected").text();

            console.log('Accrual button clicked:', {
                assetType: assetType,
                productType: productType,
                productId: productId,
                productName: productName,
                total: total
            });

            if (!purchaseDate) {
                Swal.fire("Please enter Purchase Date first.");
                return;
            }
            
            if (total <= 0) {
                Swal.fire("Please enter valid quantity and rate (amount should be greater than 0).");
                return;
            }

            let accrualName = row.find(".product-select option:selected").data("accrual") || "";
            let accrualId = row.find(".product-select option:selected").data("accrual-id") || "";

            if (!accrualId || !accrualName) {
                Swal.fire("No accrual account found for this product");
                return;
            }

            // Remove any existing accrual entries for THIS product only
            removeAccrualEntriesForProduct(productId);

            // Check if we need employee selection
            if (productType === "Asset" && assetType === "Employee") {
                console.log('Showing employee selection for Employee asset type');
                showEmployeeSelection(total, purchaseDate, accrualId, accrualName, productName, productId, productType);
            } else {
                console.log('Showing month selection for non-Employee asset type:', assetType);
                showMonthSelection(total, purchaseDate, accrualId, accrualName, productName, productId, productType);
            }
        });

        function showEmployeeSelection(total, purchaseDate, accrualId, accrualName, productName, productId, productType) {
            console.log('Loading employees for store:', "{{ auth()->user()->store_id }}");
            
            $.ajax({
                url: "{{ route('get-active-employees') }}",
                type: "GET",
                data: {
                    store_id: "{{ auth()->user()->store_id }}"
                },
                success: function(response) {
                    console.log('Employees response:', response);
                    
                    if (response.employees && response.employees.length > 0) {
                        let employeeOptions = response.employees.map(emp => 
                            `<option value="${emp.id}">${emp.name}</option>`
                        ).join('');
                        
                        Swal.fire({
                            title: "Select Employee",
                            html: `
                                <div style="min-height: 200px;">
                                    <label for="employeeSelect" class="form-label">Select Employee:</label>
                                    <select id="employeeSelect" class="form-control" style="width: 100%;">
                                        <option value="">-- Select Employee --</option>
                                        ${employeeOptions}
                                    </select>
                                </div>
                            `,
                            width: '500px',
                            showCancelButton: true,
                            confirmButtonText: "Next",
                            didOpen: () => {
                                $('#employeeSelect').select2({
                                    placeholder: "Search employee...",
                                    allowClear: true,
                                    dropdownParent: $('.swal2-container'),
                                    width: '100%'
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
                                return {
                                    employeeId: employeeId,
                                    employeeName: $("#employeeSelect option:selected").text()
                                };
                            }
                        }).then(result => {
                            if (result.isConfirmed && result.value) {
                                let employeeId = result.value.employeeId;
                                let employeeName = result.value.employeeName;
                                console.log('Employee selected:', employeeId, employeeName);
                                showMonthSelection(total, purchaseDate, accrualId, accrualName, productName, productId, productType, employeeId, employeeName);
                            }
                        });
                    } else {
                        Swal.fire("No active employees found");
                    }
                },
                error: function(xhr, status, error) {
                    console.error("Error loading employees:", error);
                    console.error("Response text:", xhr.responseText);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Failed to load employees. Please try again.'
                    });
                }
            });
        }

        function showMonthSelection(total, purchaseDate, accrualId, accrualName, productName, productId, productType, employeeId = null, employeeName = null) {
            console.log('showMonthSelection called with:', {
                employeeId: employeeId,
                employeeName: employeeName,
                productType: productType
            });

            // Parse purchase date to get default values
            let parsed = parsePurchaseDate(purchaseDate);
            if (!parsed) {
                Swal.fire("Invalid purchase date format. Use YYYY-MM-DD or DD-MM-YYYY.");
                return;
            }

            let startDate = new Date(parsed.year, parsed.monthIndex, parsed.day);
            let formattedStartDate = formatDateToYMD(startDate);

            Swal.fire({
                title: "Accrual Schedule Details",
                html: `
                    <div class="mb-3">
                        <label class="form-label">Start Date:</label>
                        <input type="date" id="accrualStartDate" class="form-control" value="${formattedStartDate}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Number of Months:</label>
                        <input type="number" id="accrualMonths" class="form-control" value="1" min="1">
                    </div>
                    ${employeeName ? `<div class="mb-2"><strong>Employee: ${employeeName}</strong></div>` : ''}
                    <div class="mb-2">
                        <strong>Total Amount: ${total.toFixed(2)}</strong>
                    </div>
                `,
                width: '500px',
                showCancelButton: true,
                confirmButtonText: "Generate Schedule",
                preConfirm: () => {
                    let startDate = $('#accrualStartDate').val();
                    let months = parseInt($('#accrualMonths').val(), 10);
                    
                    if (!startDate) {
                        Swal.showValidationMessage("Please select a start date");
                        return false;
                    }
                    if (!months || months < 1) {
                        Swal.showValidationMessage("Please enter a valid number of months (>= 1)");
                        return false;
                    }
                    
                    return {
                        startDate: startDate,
                        months: months
                    };
                }
            }).then(result => {
                if (result.isConfirmed && result.value) {
                    let startDate = result.value.startDate;
                    let months = result.value.months;
                    
                    // Show accrual section
                    $("#accrualSection").show();
                    generateAccrualTable(total, startDate, months, accrualId, accrualName, productName, productId, productType, employeeId, employeeName);
                }
            });
        }

        function removeAccrualEntriesForProduct(productId) {
            if (productId) {
                // Remove from table
                $(`#accrualTable tbody tr[data-product="${productId}"]`).remove();
                
                // Remove from JSON data
                let existing = [];
                try {
                    existing = JSON.parse($("#accrual_data").val() || "[]");
                    if (!Array.isArray(existing)) existing = [];
                } catch (e) {
                    existing = [];
                }
                
                existing = existing.filter(item => String(item.product_id) !== String(productId));
                $("#accrual_data").val(JSON.stringify(existing));
                
                updateAccrualGrandTotal();
                
                // Hide accrual section if no entries left
                if ($("#accrualTable tbody tr").length === 0) {
                    $("#accrualSection").hide();
                }
            }
        }

        function parsePurchaseDate(input) {
            if (!input) return null;
            input = input.trim();
            let sep = input.includes("-") ? "-" : (input.includes("/") ? "/" : null);
            if (!sep) return null;
            let parts = input.split(sep).map(p => p.trim());
            if (parts.length !== 3) return null;

            if (parts[0].length === 4) {
                let y = parseInt(parts[0], 10);
                let m = parseInt(parts[1], 10);
                let d = parseInt(parts[2], 10);
                if (isNaN(y) || isNaN(m) || isNaN(d)) return null;
                return { year: y, monthIndex: m - 1, day: d };
            } else {
                let d = parseInt(parts[0], 10);
                let m = parseInt(parts[1], 10);
                let y = parseInt(parts[2], 10);
                if (isNaN(y) || isNaN(m) || isNaN(d)) return null;
                return { year: y, monthIndex: m - 1, day: d };
            }
        }

        function formatDateToYMD(dateObj) {
            let y = dateObj.getFullYear();
            let m = (dateObj.getMonth() + 1).toString().padStart(2, "0");
            let d = dateObj.getDate().toString().padStart(2, "0");
            return `${y}-${m}-${d}`;
        }

       function generateAccrualTable(total, startDateStr, months, accrualId, accrualName, productName, productId, productType, employeeId = null, employeeName = null) {
    let parsed = parsePurchaseDate(startDateStr);
    if (!parsed) {
        Swal.fire("Invalid start date format. Use YYYY-MM-DD or DD-MM-YYYY.");
        return;
    }

    let yearly = parsed.year;
    let monthIndex = parsed.monthIndex;
    let startDay = parsed.day;
    
    // Calculate amounts dynamically
    let equalAmount = Math.ceil((total / months) * 100) / 100;
    let allocatedAmount = equalAmount * (months - 1);
    let lastMonthAmount = parseFloat((total - allocatedAmount).toFixed(2));

    let accrualRows = [];

    // Remove old rows for this specific product
    $(`#accrualTable tbody tr[data-product="${productId}"]`).remove();

    // Remove old JSON entries
    let existing = [];
    try {
        existing = JSON.parse($("#accrual_data").val() || "[]");
        if (!Array.isArray(existing)) existing = [];
    } catch (e) {
        existing = [];
    }
    existing = existing.filter(item => String(item.product_id) !== String(productId));

    for (let i = 0; i < months; i++) {
        let amount = (i === months - 1) ? lastMonthAmount : equalAmount;

        let accrualDate = new Date(yearly, monthIndex + i + 1, 0);
        let formattedAccrualDate = formatDateToYMD(accrualDate);

        $("#accrualTable tbody").append(`
            <tr data-product="${productId}">
                <td>${i + 1}</td>
                <td>${formattedAccrualDate}</td>
                <td>${productName}</td>
                <td>${productType}</td>
                <td>${employeeName || '-'}</td>
                <td>${accrualName}</td>
                <td>${amount.toFixed(2)}</td>
            </tr>
        `);

        accrualRows.push({
            month_no: i + 1,
            accrual_date: formattedAccrualDate,
            product_id: productId,
            product_name: productName,
            product_type: productType,
            accrual_account_id: accrualId,
            accrual_account_name: accrualName,
            amount: amount,
            employee_id: employeeId,
            employee_name: employeeName,
            total_cost: total, // The original total from purchase
            monthly_accrual: equalAmount, // The calculated monthly amount
            start_date: formatDateToYMD(new Date(yearly, monthIndex, startDay)),
            end_date: formatDateToYMD(new Date(yearly, monthIndex + months, 0)),
            asset_type: productType === "Asset" && employeeId ? "Employee" : null
        });
    }

    // Update JSON hidden input
    existing.push(...accrualRows);
    $("#accrual_data").val(JSON.stringify(existing));

    updateAccrualGrandTotal();
}
        function updateAccrualGrandTotal() {
            let sum = 0;
            $("#accrualTable tbody tr").each(function () {
                let amountText = $(this).find("td").eq(6).text().replace(/,/g, '');
                sum += parseFloat(amountText) || 0;
            });
            $("#accrualGrandTotal").text(sum.toFixed(2));
        }
    });
</script>



<script>
    // Payroll Deduction Script for Edit Page
    $(document).ready(function() {
        // Initialize product data on existing rows for payroll deduction
        initializePayrollDeductionForExistingRows();
        
        // Handle product selection change for deduction
        $(document).on("change", ".product-select", function () {
            let productType = $(this).find("option:selected").data("type");
            let expenseType = $(this).find("option:selected").data("expense-type");
            let deductionCode = $(this).find("option:selected").data("deduction-code");
            let deductionName = $(this).find("option:selected").data("deduction-name");
            let row = $(this).closest("tr");
            let button = row.find(".accrual-btn");
            
            // Get the OLD product ID before it changes
            let oldProductId = row.data("current-product-id");
            
            // Remove only the OLD product's deduction entries
            if (oldProductId) {
                removeDeductionEntriesForProduct(oldProductId);
            }
            
            // Update the current product ID
            let newProductId = $(this).val();
            row.data("current-product-id", newProductId);

            // Store deduction code and name in row data
            row.data("deduction-code", deductionCode);
            row.data("deduction-name", deductionName);

            // Show/hide deduction button based on product type and expense type
            if ((productType === "Service" || productType === "Expense") && expenseType === "Employee") {
                button.show().text("Payroll Deduction");
            } else {
                button.hide();
                // If product type doesn't support deduction, remove any existing entries
                if (newProductId) {
                    removeDeductionEntriesForProduct(newProductId);
                }
            }
            
            // Store expense type and product type in row data
            row.data("expense-type", expenseType);
            row.data("product-type", productType);
        });

        // Handle deduction button click
        $(document).on("click", ".accrual-btn", function () {
            let row = $(this).closest('tr');
            let productType = row.data("product-type");
            let expenseType = row.data("expense-type");
            let buttonText = $(this).text();
            
            if ((productType === "Service" || productType === "Expense") && expenseType === "Employee") {
                showPayrollDeductionSetup(row);
            }
        });

        // Remove deduction entries when a row is removed
        $('#stocks-container').on('click', '.remove-row', function () {
            let row = $(this).closest('tr');
            removeDeductionEntriesForRow(row);
            $(this).closest('tr').remove();
            calculateTotal();
        });
    });

    // Initialize payroll deduction for existing rows on page load
    function initializePayrollDeductionForExistingRows() {
        $('.product-select').each(function() {
            let row = $(this).closest('tr');
            let productId = $(this).val();
            let productType = $(this).find('option:selected').data('type');
            let expenseType = $(this).find('option:selected').data('expense-type');
            let button = row.find('.accrual-btn');
            
            if (productId) {
                row.data("current-product-id", productId);
                
                // Set button visibility and text for existing rows
                if ((productType === "Service" || productType === "Expense") && expenseType === "Employee") {
                    button.show().text("Payroll Deduction");
                }
                
                // Store data attributes
                row.data("deduction-code", $(this).find('option:selected').data('deduction-code'));
                row.data("deduction-name", $(this).find('option:selected').data('deduction-name'));
                row.data("expense-type", expenseType);
                row.data("product-type", productType);
            }
        });
    }

    function showPayrollDeductionSetup(row) {
        let quantity = parseFloat(row.find('.quantity').val()) || 0;
        let rate = parseFloat(row.find('.rate').val()) || 0;
        let total = quantity * rate;
        let productId = row.find(".product-select").val();
        let productName = row.find(".product-select option:selected").text();
        let deductionCode = row.data("deduction-code");
        let deductionName = row.data("deduction-name");

        if (total <= 0) {
            Swal.fire("Please enter valid quantity and rate (amount should be greater than 0).");
            return;
        }

        if (!deductionCode) {
            Swal.fire("This product does not have a deduction code configured.");
            return;
        }

        // Fetch active employees
        $.ajax({
            url: "{{ route('get-active-employees') }}",
            type: "GET",
            data: {
                store_id: "{{ auth()->user()->store_id }}"
            },
            success: function(response) {
                if (response.employees && response.employees.length > 0) {
                    showEmployeeAndDateSelection(total, productId, productName, deductionCode, deductionName, response.employees, row);
                } else {
                    Swal.fire("No active employees found");
                }
            },
            error: function(xhr, status, error) {
                console.error("Error loading employees:", error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Failed to load employees. Please try again.'
                });
            }
        });
    }

    function showEmployeeAndDateSelection(total, productId, productName, deductionCode, deductionName, employees, row) {
        let employeeOptions = employees.map(emp => 
            `<option value="${emp.id}">${emp.name}</option>`
        ).join('');

        Swal.fire({
            title: "Payroll Deduction Setup",
            html: `
                <div style="min-height: 350px;">
                    <div class="mb-3">
                        <label class="form-label">Select Employee:</label>
                        <select id="employeeSelect" class="form-control" style="width: 100%;" required>
                            <option value="">-- Select Employee --</option>
                            ${employeeOptions}
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Deduction Date:</label>
                        <input type="date" id="deductionDate" class="form-control" value="{{ now()->format('Y-m-d') }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Total Amount:</label>
                        <input type="text" id="totalAmount" class="form-control" value="${total.toFixed(2)}" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Deduction Type:</label>
                        <input type="text" id="deductionNameDisplay" class="form-control" value="${deductionName || 'No deduction name'}" readonly>
                        <small class="text-muted">Deduction Code ID: ${deductionCode}</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Narration:</label>
                        <input type="text" id="deductionNarration" class="form-control" value="${productName}-Payroll Deduction" placeholder="Enter narration">
                    </div>
                </div>
            `,
            width: '600px',
            showCancelButton: true,
            confirmButtonText: "Add to Payroll Deduction",
            didOpen: () => {
                $('#employeeSelect').select2({
                    placeholder: "Search employee...",
                    allowClear: true,
                    dropdownParent: $('.swal2-container'),
                    width: '100%'
                });
            },
            willClose: () => {
                if ($('#employeeSelect').hasClass('select2-hidden-accessible')) {
                    $('#employeeSelect').select2('destroy');
                }
            },
            preConfirm: () => {
                let employeeId = $('#employeeSelect').val();
                let deductionDate = $('#deductionDate').val();
                
                if (!employeeId) {
                    Swal.showValidationMessage("Please select an employee");
                    return false;
                }
                if (!deductionDate) {
                    Swal.showValidationMessage("Please select a deduction date");
                    return false;
                }
                
                return {
                    employeeId: employeeId,
                    deductionDate: deductionDate,
                    narration: $('#deductionNarration').val() || `${productName} - Payroll Deduction`
                };
            }
        }).then(result => {
            if (result.isConfirmed && result.value) {
                let employeeId = result.value.employeeId;
                let deductionDate = result.value.deductionDate;
                let narration = result.value.narration;
                let employeeName = $("#employeeSelect option:selected").text();
                
                addToPayrollDeductionTable(total, productId, productName, deductionCode, deductionName, employeeId, employeeName, deductionDate, narration);
            }
        });
    }

    function addToPayrollDeductionTable(total, productId, productName, deductionCode, deductionName, employeeId, employeeName, deductionDate, narration) {
        // Show deduction section
        $("#deductionSection").show();
        
        // Remove any existing entries for this product
        $(`#deductionTable tbody tr[data-product="${productId}"]`).remove();

        // Get next serial number
        let nextSerial = $("#deductionTable tbody tr").length + 1;

        // Add to table
        $("#deductionTable tbody").append(`
            <tr data-product="${productId}">
                <td>${nextSerial}</td>
                <td>${deductionDate}</td>
                <td>${productName}</td>
                <td>Service</td>
                <td>${employeeName}</td>
                <td>${deductionName || 'N/A'}</td>
                <td>${total.toFixed(2)}</td>
                <td>${narration}</td>
            </tr>
        `);

        // Store in hidden field for form submission
        let deductionData = {
            product_id: productId,
            product_name: productName,
            employee_id: employeeId,
            employee_name: employeeName,
            allowance_id: deductionCode,
            allowance_name: deductionName,
            date: deductionDate,
            amount: total,
            narration: narration,
            product_type: "Service",
            expense_type: "Employee"
        };

        updateDeductionHiddenField(productId, deductionData);
        updateDeductionGrandTotal();
        
        Swal.fire({
            icon: 'success',
            title: 'Payroll Deduction Added',
            text: 'Deduction has been added to the payroll deduction table.',
            timer: 2000,
            showConfirmButton: false
        });
    }

    function updateDeductionHiddenField(productId, newData) {
        let existing = [];
        try {
            existing = JSON.parse($("#purchase_payroll_deductions").val() || "[]");
            if (!Array.isArray(existing)) existing = [];
        } catch (e) {
            existing = [];
        }
        
        // Remove existing entry for this product
        existing = existing.filter(item => String(item.product_id) !== String(productId));
        
        // Add new entry
        existing.push(newData);
        
        $("#purchase_payroll_deductions").val(JSON.stringify(existing));
    }

    function updateDeductionGrandTotal() {
        let sum = 0;
        $("#deductionTable tbody tr").each(function () {
            let amount = parseFloat($(this).find("td").eq(6).text()) || 0;
            sum += amount;
        });
        $("#deductionGrandTotal").text(sum.toFixed(2));
        
        // Update serial numbers
        $("#deductionTable tbody tr").each(function(index) {
            $(this).find('td:first').text(index + 1);
        });
    }

    function removeDeductionEntriesForProduct(productId) {
        if (productId) {
            // Remove from table
            $(`#deductionTable tbody tr[data-product="${productId}"]`).remove();
            
            // Remove from JSON data
            let existing = [];
            try {
                existing = JSON.parse($("#purchase_payroll_deductions").val() || "[]");
                if (!Array.isArray(existing)) existing = [];
            } catch (e) {
                existing = [];
            }
            
            existing = existing.filter(item => String(item.product_id) !== String(productId));
            $("#purchase_payroll_deductions").val(JSON.stringify(existing));
            
            updateDeductionGrandTotal();
            
            // Hide deduction section if no entries left
            if ($("#deductionTable tbody tr").length === 0) {
                $("#deductionSection").hide();
            }
        }
    }

    function removeDeductionEntriesForRow(row) {
        let productId = row.find(".product-select").val();
        removeDeductionEntriesForProduct(productId);
    }

    // Function to edit existing payroll deduction
    function editPayrollDeduction(productId) {
        let existing = [];
        try {
            existing = JSON.parse($("#purchase_payroll_deductions").val() || "[]");
        } catch (e) {
            existing = [];
        }
        
        let deduction = existing.find(item => String(item.product_id) === String(productId));
        if (deduction) {
            showEmployeeAndDateSelectionForEdit(deduction);
        }
    }

    // Function to delete payroll deduction
    function deletePayrollDeduction(productId) {
        Swal.fire({
            title: 'Are you sure?',
            text: "This will remove the payroll deduction for this product.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, remove it!'
        }).then((result) => {
            if (result.isConfirmed) {
                removeDeductionEntriesForProduct(productId);
                Swal.fire(
                    'Removed!',
                    'Payroll deduction has been removed.',
                    'success'
                );
            }
        });
    }

    // Enhanced version for editing existing deductions
    function showEmployeeAndDateSelectionForEdit(deduction) {
        $.ajax({
            url: "{{ route('get-active-employees') }}",
            type: "GET",
            data: {
                store_id: "{{ auth()->user()->store_id }}"
            },
            success: function(response) {
                if (response.employees && response.employees.length > 0) {
                    let employeeOptions = response.employees.map(emp => 
                        `<option value="${emp.id}" ${emp.id == deduction.employee_id ? 'selected' : ''}>${emp.name}</option>`
                    ).join('');

                    Swal.fire({
                        title: "Edit Payroll Deduction",
                        html: `
                            <div style="min-height: 350px;">
                                <div class="mb-3">
                                    <label class="form-label">Select Employee:</label>
                                    <select id="employeeSelect" class="form-control" style="width: 100%;" required>
                                        <option value="">-- Select Employee --</option>
                                        ${employeeOptions}
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Deduction Date:</label>
                                    <input type="date" id="deductionDate" class="form-control" value="${deduction.date}" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Total Amount:</label>
                                    <input type="text" id="totalAmount" class="form-control" value="${deduction.amount}" readonly>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Deduction Type:</label>
                                    <input type="text" id="deductionNameDisplay" class="form-control" value="${deduction.allowance_name || 'No deduction name'}" readonly>
                                    <small class="text-muted">Deduction Code ID: ${deduction.allowance_id}</small>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Narration:</label>
                                    <input type="text" id="deductionNarration" class="form-control" value="${deduction.narration}" placeholder="Enter narration">
                                </div>
                            </div>
                        `,
                        width: '600px',
                        showCancelButton: true,
                        confirmButtonText: "Update Deduction",
                        showDenyButton: true,
                        denyButtonText: "Delete Deduction",
                        didOpen: () => {
                            $('#employeeSelect').select2({
                                placeholder: "Search employee...",
                                allowClear: true,
                                dropdownParent: $('.swal2-container'),
                                width: '100%'
                            });
                        },
                        willClose: () => {
                            if ($('#employeeSelect').hasClass('select2-hidden-accessible')) {
                                $('#employeeSelect').select2('destroy');
                            }
                        },
                        preConfirm: () => {
                            let employeeId = $('#employeeSelect').val();
                            let deductionDate = $('#deductionDate').val();
                            
                            if (!employeeId) {
                                Swal.showValidationMessage("Please select an employee");
                                return false;
                            }
                            if (!deductionDate) {
                                Swal.showValidationMessage("Please select a deduction date");
                                return false;
                            }
                            
                            return {
                                employeeId: employeeId,
                                deductionDate: deductionDate,
                                narration: $('#deductionNarration').val() || `${deduction.product_name} - Payroll Deduction`
                            };
                        }
                    }).then(result => {
                        if (result.isConfirmed && result.value) {
                            // Update deduction
                            let employeeId = result.value.employeeId;
                            let deductionDate = result.value.deductionDate;
                            let narration = result.value.narration;
                            let employeeName = $("#employeeSelect option:selected").text();
                            
                            updatePayrollDeduction(deduction.product_id, employeeId, employeeName, deductionDate, narration);
                        } else if (result.isDenied) {
                            // Delete deduction
                            deletePayrollDeduction(deduction.product_id);
                        }
                    });
                } else {
                    Swal.fire("No active employees found");
                }
            },
            error: function(xhr, status, error) {
                console.error("Error loading employees:", error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Failed to load employees. Please try again.'
                });
            }
        });
    }

    function updatePayrollDeduction(productId, employeeId, employeeName, deductionDate, narration) {
        let existing = [];
        try {
            existing = JSON.parse($("#purchase_payroll_deductions").val() || "[]");
        } catch (e) {
            existing = [];
        }
        
        let deductionIndex = existing.findIndex(item => String(item.product_id) === String(productId));
        if (deductionIndex !== -1) {
            existing[deductionIndex].employee_id = employeeId;
            existing[deductionIndex].employee_name = employeeName;
            existing[deductionIndex].date = deductionDate;
            existing[deductionIndex].narration = narration;
            
            $("#purchase_payroll_deductions").val(JSON.stringify(existing));
            
            // Update table row
            $(`#deductionTable tbody tr[data-product="${productId}"]`).html(`
                <td>${deductionIndex + 1}</td>
                <td>${deductionDate}</td>
                <td>${existing[deductionIndex].product_name}</td>
                <td>Service</td>
                <td>${employeeName}</td>
                <td>${existing[deductionIndex].allowance_name}</td>
                <td>${existing[deductionIndex].amount.toFixed(2)}</td>
                <td>${narration}</td>
            `);
            
            updateDeductionGrandTotal();
            
            Swal.fire({
                icon: 'success',
                title: 'Deduction Updated',
                text: 'Payroll deduction has been updated successfully.',
                timer: 2000,
                showConfirmButton: false
            });
        }
    }

    // Add click handler for deduction table rows for editing
    $(document).on('dblclick', '#deductionTable tbody tr', function() {
        let productId = $(this).data('product');
        editPayrollDeduction(productId);
    });

    // Add tooltip for deduction table
    $(document).on('mouseenter', '#deductionTable tbody tr', function() {
        $(this).attr('title', 'Double-click to edit this deduction');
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
@include('warehouse-purchase.partials.line-cols', ['cols' => [30, 8, 7, 9, 8, 10, 28]])
@endsection
