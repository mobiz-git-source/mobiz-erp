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

    /* Force right alignment on numeric fields regardless of any global
       .form-control rule that might otherwise win out over .text-end. */
    #componentTable input.quantity,
    #componentTable input.rate,
    #componentTable input.sa_price,
    #componentTable input.tax_amt,
    #componentTable input.amount,
    .summary-strip input.form-control {
        text-align: right !important;
    }
    /* Price check icon styling */
.get-price-btn {
    cursor: pointer;
    display: inline-block;
    vertical-align: middle;
    margin-left: 4px;
    padding: 2px;
    border-radius: 4px;
    transition: background-color 0.2s;
}

.get-price-btn:hover {
    background-color: rgba(25, 135, 84, 0.1);
}

.get-price-btn svg {
    width: 16px;
    height: 16px;
}
</style>
<style>

    .accrual-btn {
        display: none !important;
    }
    .accrual-btn.show-accrual {
        display: inline-block !important;
    }
</style>


<div class="main-panel mz-panel">
    <div class="content-wrapper">
        <div class="mz wp-form">
            <div class="mz-hero">
              <div><h1>New purchase invoice</h1><p>Saved as Active · confirming it posts the stock and the GL</p></div>
              <div class="mz-right">
                <button type="button" id="openCopyPanelBtn" class="mz-hb" title="Copy from a previous purchase invoice" data-bs-toggle="tooltip" data-bs-placement="left"><i class="mdi mdi-content-copy"></i> Copy previous</button>
                @include('partials.back-link', ['url' => url('warehouse-purchase/list')])
              </div>
            </div>
            <div class="mz-card">
                <div class="wp-body">
                    @if ($errors->any())
    <div class="alert alert-danger">
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
                    <!-- Form Start -->
                    <form class="form-sample" action="{{ route('warehouse-purchase.store') }}" method="post" id="formId" enctype="multipart/form-data">
                        {{ csrf_field() }}

                        <!-- ── Copy from Previous PI Modal ──────────────────────── -->
                        <div class="modal fade" id="copyPanelModal" tabindex="-1" aria-labelledby="copyPanelModalLabel" aria-hidden="true">
                            <div class="modal-dialog modal-lg modal-dialog-centered">
                                <div class="modal-content">
                                    <div class="modal-header bg-primary text-white">
                                        <h5 class="modal-title" id="copyPanelModalLabel">
                                            <i class="mdi mdi-content-copy me-1"></i> Copy from Previous Purchase Invoice
                                        </h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="row align-items-end" style="row-gap:12px;">

                                            {{-- Step 1: pick supplier --}}
                                            <div class="col-md-4">
                                                <label class="form-label fw-semibold mb-1">
                                                    <span class="badge bg-secondary me-1">1</span> Select Supplier
                                                </label>
                                                <select id="copySupplierSelect" class="form-control" style="width:100%;">
                                                    <option value="">-- Select Supplier --</option>
                                                    @foreach($supplier as $s)
                                                        <option value="{{ $s->id }}">{{ $s->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            {{-- Step 2: pick PI --}}
                                            <div class="col-md-5">
                                                <label class="form-label fw-semibold mb-1">
                                                    <span class="badge bg-secondary me-1">2</span> Select Purchase Invoice
                                                </label>
                                                <select id="copyPISelect" class="form-control" style="width:100%;" disabled>
                                                    <option value="">-- Select supplier first --</option>
                                                </select>
                                                <small id="copyPILoading" class="text-muted" style="display:none;">
                                                    <i class="mdi mdi-loading mdi-spin"></i> Loading…
                                                </small>
                                            </div>

                                            {{-- Step 3: copy button --}}
                                            <div class="col-md-3 d-flex gap-2 align-items-end">
                                                <button type="button" id="copyPIBtn" class="btn btn-success flex-grow-1" disabled>
                                                    <i class="mdi mdi-content-copy"></i> Copy
                                                </button>
                                                <button type="button" id="clearCopyBtn" class="btn btn-outline-secondary" title="Clear copy">
                                                    <i class="mdi mdi-close"></i>
                                                </button>
                                            </div>
                                        </div>

                                        <div id="copyNotice" class="alert alert-info mt-3 mb-0" style="display:none;">
                                            <i class="mdi mdi-information-outline"></i>
                                            <span id="copyNoticeText"></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- ── End Copy Panel Modal ────────────────────────────────── -->


                        <div class="wp-sec">Invoice</div>
                        <div class="row mb-1">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="supplier" class="required">Select Supplier:</label>
                                    <select name="supplier_id" id="supplier_id" class="form-control product-select" required>
                                        <option value="">-- Select Supplier --</option>
                                        @foreach($supplier as $s)
                                            <option value="{{ $s->id }}">{{ $s->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="in_date" class="required">Date:</label>
                                  <input type="date"
       class="form-control"
       name="in_date"
       id="in_date"
       value="{{ now()->format('Y-m-d') }}"
       min="2000-01-01"
       max="{{ now()->format('Y-m-d') }}"
       required>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="ref_no" class="required">Ref No:</label>
                                    <input type="text" class="form-control" name="ref_no" id="ref_no">
                                    <span id="ref_no_error" class="text-danger"></span>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="ref_date" class="required">Ref Date:</label>
                                    <input type="date" class="form-control" name="ref_date" id="ref_date" min="2000-01-01" max="{{ now()->format('Y-m-d') }}">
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
                                        <tr>
     <td width="28%">
    <div style="display:flex; align-items:center; gap:4px; width:100%; position:relative;">
        <select name="stocks[0][product_id]" class="form-control product-select" required style="flex:1; min-width:0; width:100%; max-width:100%; box-sizing:border-box; padding-right:30px;">
            <option value="">-- Select Product --</option>
            @foreach($products as $product)
            <option 
                value="{{ $product->id }}" 
                data-type="{{ $product->product_type }}"
                data-accrual="{{ $product->accrualAccount->name ?? '' }}"
                data-accrual-id="{{ $product->accrual_gl_id ?? '' }}"
                data-asset-type="{{ $product->asset_type }}"
                data-expense-type="{{ $product->expense_type }}"
                data-deduction-code="{{ $product->deduction_code }}"
                data-deduction-name="{{ $product->allowanceMaster->name ?? '' }}" >
                {{ $product->name }}
            </option>
            @endforeach
        </select>
        <span class="get-price-btn" title="Check price history" role="button" style="cursor:pointer;display:inline-flex;align-items:center;flex-shrink:0;padding:2px;border-radius:4px;transition:background-color 0.2s;position:absolute;right:8px;background:white;z-index:5;">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#198754" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20.59 13.41 11 3.83A2 2 0 0 0 9.59 3.24L4 3a1 1 0 0 0-1 1l.24 5.59a2 2 0 0 0 .59 1.41l9.58 9.58a2 2 0 0 0 2.83 0l4.35-4.35a2 2 0 0 0 0-2.82Z"></path>
                <circle cx="7.5" cy="7.5" r="1.2" fill="#198754" stroke="none"></circle>
            </svg>
        </span>
    </div>
</td>
                                            <td width="12%">
                                                <select name="stocks[0][unit_id]" class="form-control unit-select" required>
                                                    <option value=""> Unit</option>
                                                </select>
                                            </td>
                                            <td width="5%">
                                                <input type="text" class="form-control quantity text-end" name="stocks[0][quantity]" value="0" required>
                                            </td>
                                            <td width="10%">
                                                <input type="text" class="form-control rate text-end" name="stocks[0][rate]" value="0" step="any" required>
                                            </td>
                                            <td width="10%">
                                                <input type="text" class="form-control sa_price text-end" name="stocks[0][sa_price]"  step="any"  style="color: green;">
                                            </td>
                                           <td width="8%">
                                           <input type="text" class="form-control tax_amt text-end" name="stocks[0][tax]" value="0" required  >
                                           </td>

                                            <td width="15%">
                                            <input type="hidden" class="form-control taxable" name="stocks[0][taxable]" value="0" >
                                                <input type="text" class="form-control amount text-end" name="stocks[0][total]" value="0" required readonly>
                                            </td>
                                          
                                              <td width="10%">
                                                <input type="text" class="form-control description" name="stocks[0][description]" >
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
                                    </tbody>
                                </table></div>
                                <button type="button" id="add-row" class="btn mt-3"><i class="mdi mdi-plus"></i> Add line</button>
                            </div>
                        </div>
<!-- Accrual Schedule Section -->
<div class="card mt-4" id="accrualSection" style="display:none;">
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
    <tbody></tbody>
    <tfoot>
        <tr>
            <th colspan="6" class="text-end">Grand Total</th>
            <th id="accrualGrandTotal">0.00</th>
        </tr>
    </tfoot>
</table>

    </div>
</div>
<!-- Payroll Deduction Section -->
<!-- Payroll Deduction Section -->
<div class="card mt-4" id="deductionSection" style="display: none;">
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
            <tbody></tbody>
            <tfoot>
                <tr>
                    <th colspan="6" class="text-end">Grand Total</th>
                    <th id="deductionGrandTotal">0.00</th>
                    <th></th>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<!-- Hidden field to store deduction data for separate table -->
<input type="hidden" name="purchase_payroll_deductions" id="purchase_payroll_deductions" value="">
        
                        <!-- Summary Section -->
                        <div class="summary-strip mt-4">
                            <div class="summary-field">
                                <label for="total">Total</label>
                                <input type="text" class="form-control text-end" id="total" name="total" readonly>
                            </div>
                            <div class="summary-field">
                                <label for="discount_type">Discount Type</label>
                                <select class="form-control" name="discount_type" id="discount_type">
                                    <option value="1" selected>Percentage</option>
                                    <option value="0">Amount</option>
                                </select>
                            </div>
                            <div class="summary-field">
                                <label for="discount">Discount Value</label>
                                <input type="text" class="form-control text-end" id="discount" name="discount">
                            </div>
                            <div class="summary-field">
                                <label for="sub_total">Sub Total</label>
                                <input type="text" class="form-control text-end" id="sub_total" name="sub_total" readonly>
                            </div>
                            <div class="summary-field">
                                <label for="total_tax">Total VAT</label>
                                <input type="text" class="form-control text-end" id="total_tax" name="total_tax" readonly>
                            </div>
                            <div class="summary-field">
                                <label for="round_off">Round Off</label>
                                <input type="text" class="form-control text-end" id="round_off" name="round_off">
                            </div>
                            <div class="summary-field summary-field-highlight">
                                <label for="grand_total">Grand Total</label>
                                <input type="text" class="form-control text-end" id="grand_total" name="grand_total" readonly>
                            </div>
                        </div>

                        <div class="mt-3">
                            <label for="narration">Narration:</label>
                            <input type="text" class="form-control" id="narration" name="narration">
                        </div>
                        {{-- (2026-12-13) files on the purchase: supplier invoice, policy, contract... (more can be added later on the purchase page) --}}
                        <div class="mt-3">
                            <label for="wpFiles">Attach documents <small class="text-muted">(supplier invoice, policy, contract; PDF, pictures, Word, Excel; up to 10 files, 20 MB each)</small></label>
                            <input type="file" class="form-control" id="wpFiles" name="files[]" multiple accept=".pdf,.jpg,.jpeg,.png,.webp,.gif,.doc,.docx,.xls,.xlsx,.csv,.txt,.eml,.msg">
                            <small class="text-muted">Renewing an insurance, rent or licence? After saving, the purchase page asks for its new document (reference and expiry) so the expiry alerts move to the new date.</small>
                        </div>
                        {{-- (2026-11-14) No VAT on this purchase: every line 0% VAT, reason required --}}
                        @php $wpNoVat = (bool) old('no_vat', false); @endphp
                        <div class="mt-3 wp-novat" style="display:flex;align-items:flex-start;gap:14px;flex-wrap:wrap;padding:10px 12px;border:1px dashed #f0c36d;border-radius:8px;background:#fffbeb">
                            <input type="hidden" name="no_vat" value="0">
                            <label style="display:flex;align-items:center;gap:8px;font-weight:700;margin:0;padding-top:7px;cursor:pointer">
                                <input type="checkbox" name="no_vat" id="no_vat" value="1" {{ $wpNoVat ? 'checked' : '' }}> No VAT on this purchase
                            </label>
                            <div style="flex:1;min-width:260px;{{ $wpNoVat ? '' : 'display:none' }}" id="no_vat_reason_wrap">
                                <input type="text" class="form-control" name="no_vat_reason" id="no_vat_reason" maxlength="150" value="{{ old('no_vat_reason', '') }}" placeholder="Reason (e.g. supplier not VAT registered, no VAT on the bill)" {{ $wpNoVat ? 'required' : '' }}>
                                <small class="text-muted">All lines are taken at 0% VAT for this purchase only; the items keep their VAT setting.</small>
                            </div>
                        </div>

<input type="hidden" name="accrual_data" id="accrual_data" value="">

                        <!-- Submit Button -->
                        <div class="wp-foot">
                            <a href="{{ url('warehouse-purchase/list') }}" class="btn btn-light border">Cancel</a>
                            <button type="submit" class="btn btn-primary" id="submitBtn">
                                <i class="mdi mdi-content-save"></i> Save purchase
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
 // When unit is selected → auto-fill sa_price
$(document).on('change', '.unit-select', function() {
    let row = $(this).closest('tr');
    let price = $(this).find(':selected').data('price') || 0;
    row.find('.sa_price').val(price);
});

</script>
<script>
    document.getElementById("formId").addEventListener("submit", function (e) {
        // ← DEBUG
            let data = JSON.parse($('#accrual_data').val() || '[]');
            console.log('Accrual data on submit:', JSON.stringify(data.map(d => ({
                product_id: d.product_id,
                row_id: d.row_id,
                stock_row_index: d.stock_row_index,
                month_no: d.month_no
            }))));
            // ← END DEBUG
        let supplier = document.getElementById("supplier_id").value;
        if (!supplier) {
            e.preventDefault(); // stop form from submitting
            alert("Please select a supplier.");
            return false;
        }
    }); 
</script>
<script>
    let storeVat = {{ $storeVat }} / 100;
     let useManualVat = false;
</script>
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
        document.getElementById('formId').addEventListener('submit', function () {
            // ← ADD THIS DEBUG
            let data = JSON.parse($('#accrual_data').val() || '[]');
            console.log('Accrual data on submit:', data.map(d => ({
                product_id: d.product_id,
                row_id: d.row_id,
                stock_row_index: d.stock_row_index,
                month_no: d.month_no
            })));
            // ← END DEBUG
            
        let submitButton = document.getElementById('submitBtn');
        submitButton.disabled = true; // Disable the button
        submitButton.innerHTML = 'Submitting...'; // Optional: Change button text
    });
   $(document).ready(function () {
    // Initialize Select2 for existing product dropdowns
    $('.product-select').select2({
        placeholder: '-- Select  --',
        allowClear: true
    });

    let rowIdx = 1;

    // Function to add a new row
    function addNewRow() {
        const newRow = `
            <tr>
              <td width="28%">
                <div style="display:flex; align-items:center; gap:4px; width:100%; position:relative;">
                    <select name="stocks[${rowIdx}][product_id]" class="form-control product-select" required style="flex:1; min-width:0; width:100%; max-width:100%; box-sizing:border-box; padding-right:30px;">
                        <option value="">-- Select Product --</option>
                        @foreach($products as $product)
                        <option 
                            value="{{ $product->id }}" 
                            data-type="{{ $product->product_type }}"
                            data-accrual="{{ $product->accrualAccount->name ?? '' }}"
                            data-accrual-id="{{ $product->accrual_gl_id ?? '' }}"
                            data-asset-type="{{ $product->asset_type }}"
                            data-expense-type="{{ $product->expense_type }}"
                            data-deduction-code="{{ $product->deduction_code }}"
                            data-deduction-name="{{ $product->allowanceMaster->name ?? '' }}" >
                            {{ $product->name }}
                        </option>
                        @endforeach
                    </select>
                    <span class="get-price-btn" title="Check price history" role="button" style="cursor:pointer;display:inline-flex;align-items:center;flex-shrink:0;padding:2px;border-radius:4px;transition:background-color 0.2s;position:absolute;right:8px;background:white;z-index:5;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#198754" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20.59 13.41 11 3.83A2 2 0 0 0 9.59 3.24L4 3a1 1 0 0 0-1 1l.24 5.59a2 2 0 0 0 .59 1.41l9.58 9.58a2 2 0 0 0 2.83 0l4.35-4.35a2 2 0 0 0 0-2.82Z"></path>
                            <circle cx="7.5" cy="7.5" r="1.2" fill="#198754" stroke="none"></circle>
                        </svg>
                    </span>
                </div>
            </td>

                <td width="15%">
                    <select name="stocks[${rowIdx}][unit_id]" class="form-control unit-select" required>
                        <option value="">Unit</option>
                    </select>
                </td>
                <td width="5%"> 
                    <input type="text" class="form-control quantity text-end" name="stocks[${rowIdx}][quantity]" value="0" required>
                </td>
                <td width="10%">
                    <input type="text" class="form-control rate text-end" name="stocks[${rowIdx}][rate]" value="0" step="any" required>
                </td>
                <td width="10%">
                    <input type="text" class="form-control sa_price text-end" name="stocks[${rowIdx}][sa_price]" value="0" step="any" style="color: green;" >
                </td>
              
                <td width="5%">
    <input type="text" class="form-control tax_amt text-end" name="stocks[${rowIdx}][tax]" value="0" reaonly required >
</td>

              
                <td width="15%">
                <input type="hidden" class="form-control taxable" name="stocks[${rowIdx}][taxable]" value="0" >
                    <input type="text" class="form-control amount text-end" name="stocks[${rowIdx}][total]" value="0" readonly>
                </td>
                   <td width="10%">
                     <input type="text" class="form-control description" name="stocks[${rowIdx}][description]" >
                     </td>
          <td width="8%">
    <button type="button" class="btn btn-warning accrual-btn">
        Accrual
    </button>
</td>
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
        $(this).closest('tr').remove();
        calculateTotal(); // Recalculate totals after a row removal
    });

    // Load units based on selected product.
    // The copy routine sets data-copy-loading="1" on the row before triggering
    // change.select2 so we can skip the duplicate unit AJAX here and let the
    // copy's own AJAX (which also sets the correct selected unit) do the work.
    $('#stocks-container').on('change', '.product-select', function () {
        const $sel = $(this);
        const productId = $sel.val();
        const row = $sel.closest('tr');

        // Skip if the copy routine is already handling this row's unit load
        if (row.data('copy-loading')) return;

        row.find('.unit-select').html('<option value="">Unit</option>');

        if (productId) {
            $.ajax({
                url: `{{ route('get-units', ':productId') }}`.replace(':productId', productId),
                type: 'GET',
                success: function (response) {
                    if (response.units && response.units.length > 0) {
                        response.units.forEach(function (unit) {
                            row.find('.unit-select').append(`<option value="${unit.id}" data-price="${unit.price}">${unit.name}</option>`);
                        });
                    }
                },
                error: function () {
                    alert('Failed to load units.');
                }
            });
        }
    });

  

// check ref no exist
$('#ref_no').on('input', function () {
            let refNo = $(this).val();

            if (refNo.length > 0) {
                $.ajax({
                    url: "{{ route('check.refno') }}",
                    type: "GET",
                    data: { ref_no: refNo },
                    success: function (response) {
                        if (response.exists) {
                
                            $('#ref_no_error').text("This reference number is already added.");
                        } else {
                            $('#ref_no_error').text("");
                         }
                    }
                });
            } else {
                $('#ref_no_error').text("");
            }
        }); 
// Event for recalculating total amounts and tax
// Event for recalculating total amounts and tax
// Update the tax calculation event handler
$(document).on('keyup change', '.rate, .quantity, .tax_amt', function () {
    const $row = $(this).closest('tr');
    const quantity = parseFloat($row.find('.quantity').val()) || 0;
    const rate = parseFloat($row.find('.rate').val()) || 0;
    const manualTax = parseFloat($row.find('.tax_amt').val()) || 0;

    // Calculate row amount with proper rounding
    const rowAmount = Math.round((quantity * rate + Number.EPSILON) * 100) / 100;
    
    // Always allow manual VAT entry, even zero
    if ($(this).hasClass('tax_amt')) {
        // Use manual VAT (can be 0 or any value)
        const totalAmount = Math.round((rowAmount + manualTax + Number.EPSILON) * 100) / 100;
        
        $row.find('.taxable').val(rowAmount.toFixed(2));
        $row.find('.amount').val(totalAmount.toFixed(2));
        useManualVat = true;
    } else {
        // Use calculated VAT from store rate only when not manually editing
        if (!useManualVat) {
            const taxAmount = Math.round((rowAmount * storeVat + Number.EPSILON) * 100) / 100;
            const totalAmount = Math.round((rowAmount + taxAmount + Number.EPSILON) * 100) / 100;

            $row.find('.tax_amt').val(taxAmount.toFixed(2));
            $row.find('.taxable').val(rowAmount.toFixed(2));
            $row.find('.amount').val(totalAmount.toFixed(2));
        }
    }

    calculateTotal();
});

$(document).on('keyup change', '#round_off', function() {
    calculateTotal();
});

// Reset to store VAT only when manual VAT field is completely empty
$(document).on('keyup', '.tax_amt', function() {
    const manualTax = $(this).val();
    const $row = $(this).closest('tr');
    const quantity = parseFloat($row.find('.quantity').val()) || 0;
    const rate = parseFloat($row.find('.rate').val()) || 0;
    const rowAmount = quantity * rate;

    if (manualTax === '' || manualTax === null) {
        // Reset to store VAT calculation when field is empty
        const taxAmount = rowAmount * storeVat;
        const totalAmount = rowAmount + taxAmount;

        $row.find('.tax_amt').val(taxAmount.toFixed(2));
        $row.find('.taxable').val(rowAmount.toFixed(2));
        $row.find('.amount').val(totalAmount.toFixed(2));
        
        useManualVat = true;
        calculateTotal();
    }
});

 


    $('#discount_type').on('change', function() {
    calculateTotal();
});
 $('#discount').on('keyup change', function() {
    const discountValue = parseFloat($(this).val()) || 0;
    const discountType = parseInt($('#discount_type').val()) || 0;
    
    // Remove any existing discount message
    $('.discount-message').remove();
    
    if (discountValue > 0) {
        let message = '';
        const totalAmount = parseFloat($('#total').val()) || 0;
        const currentVat = parseFloat($('#total_tax').val()) || 0;
        
        if (discountType === 1) {
            // Percentage discount
            if (discountValue > 100) {
                message = '<small class="text-danger discount-message">Discount percentage cannot exceed 100%</small>';
            } else {
                const discountAmt = (totalAmount * discountValue) / 100;
                const originalVat = totalAmount * storeVat;
                const newVat = (totalAmount - discountAmt) * storeVat;
                const vatReduction = originalVat - newVat;
                
                if (discountValue > 50) {
                    message = `<small class="text-warning discount-message">
                        High discount applied: ${discountValue}% (${discountAmt.toFixed(2)})<br>
                        VAT reduced by: ${vatReduction.toFixed(2)} (${(vatReduction/originalVat*100).toFixed(1)}%)
                    </small>`;
                } else {
                    message = `<small class="text-success discount-message">
                        Discount applied: ${discountValue}% (${discountAmt.toFixed(2)})<br>
                        VAT reduced by: ${vatReduction.toFixed(2)}
                    </small>`;
                }
            }
        } else {
            // Amount discount
            if (discountValue > totalAmount) {
                message = '<small class="text-danger discount-message">Discount amount cannot exceed total amount</small>';
            } else {
                const originalVat = totalAmount * storeVat;
                const newVat = (totalAmount - discountValue) * storeVat;
                const vatReduction = originalVat - newVat;
                const discountPercentage = (discountValue / totalAmount * 100).toFixed(1);
                
                if (discountValue > (totalAmount * 0.5)) {
                    message = `<small class="text-warning discount-message">
                        High discount applied: ${discountValue.toFixed(2)} (${discountPercentage}%)<br>
                        VAT reduced by: ${vatReduction.toFixed(2)} (${(vatReduction/originalVat*100).toFixed(1)}%)
                    </small>`;
                } else {
                    message = `<small class="text-success discount-message">
                        Discount applied: ${discountValue.toFixed(2)} (${discountPercentage}%)<br>
                        VAT reduced by: ${vatReduction.toFixed(2)}
                    </small>`;
                }
            }
        }
        
        // Add message after discount input
        $(this).after(message);
    } else {
        // Show message when discount is removed
        const totalAmount = parseFloat($('#total').val()) || 0;
        const originalVat = totalAmount * storeVat;
        message = `<small class="text-info discount-message">
            No discount applied<br>
            Standard VAT: ${originalVat.toFixed(2)}
        </small>`;
        $(this).after(message);
    }
    
    calculateTotal();
});


 


    // Prevent form submission on Enter key press
    document.querySelector('.form-sample').addEventListener('keydown', function (event) {
        if (event.key === 'Enter' && event.target.tagName !== 'TEXTAREA') {
            event.preventDefault();
        }
    });
});

function updateAccrualButtonVisibility(row) {
    const selectedOption = row.find('.product-select option:selected');
    const productType = selectedOption.data('type');
    const expenseType = selectedOption.data('expense-type');
    const accrualBtn = row.find('.accrual-btn');
    const hasProduct = !!row.find('.product-select').val();

    if (hasProduct && productType === 'Asset') {
        accrualBtn.addClass('show-accrual').text('Accrual');
    } else if (hasProduct && (productType === 'Service' || productType === 'Expense') && expenseType === 'Employee') {
        accrualBtn.addClass('show-accrual').text('Payroll Deduction');
    } else {
        accrualBtn.removeClass('show-accrual');
    }
}
// ==========================================================
// TOTALS — discount first, then VAT on the discounted amount.
// Same steps as WarehousePurchaseController@confirmation (and the
// confirm page), so the figures saved here are the figures confirmed:
//   1. each line = qty x rate, rounded to the currency decimals
//   2. discount spread by line value, rounded per line; the leftover
//      cent goes to the largest line
//   3. VAT per line = discounted line x store VAT, rounded per line.
//      A VAT typed by hand is that line's VAT BEFORE discount: the
//      discount reduces it in the same proportion as the line.
//   4. grand total = net lines + VAT + round off
// ==========================================================
const PI_DEC = {{ (int) ($currencyDecimals ?? 2) }};

// Same result as PHP round(): pre-round to 15 significant digits,
// then round half away from zero.
function phpRound(value, dec) {
    const f = Math.pow(10, dec);
    const x = parseFloat((Number(value) * f).toPrecision(15));
    const r = Math.sign(x) * Math.round(Math.abs(x));
    return (r / f) + 0;
}

function calculateTotal() {
    const lines = [];
    $('#stocks-container tr').each(function (i) {
        const $row = $(this);
        if (!$row.find('.rate').length) return;
        const qty  = parseFloat($row.find('.quantity').val()) || 0;
        const rate = parseFloat($row.find('.rate').val()) || 0;
        const raw  = qty * rate; // what store() saves as `taxable`
        const $tax = $row.find('.tax_amt');
        // VAT_FIX 2026-10-20: VAT is never typed or copied - always the product's rate.
        $tax.prop('readonly', true).data('manual', false);
        lines.push({
            $row: $row, $tax: $tax, order: i, raw: raw,
            gross: phpRound(raw, PI_DEC),
        });
    });

    // 1. Gross
    let grossTaxable = 0;
    lines.forEach(l => { grossTaxable += l.gross; });
    grossTaxable = phpRound(grossTaxable, PI_DEC);

    // 2. Discount
    const discountType  = parseInt($('#discount_type').val()) || 0;
    const discountValue = parseFloat(String($('#discount').val()).replace(/,/g, '')) || 0;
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

    // 3. VAT after discount
    let netTaxable = 0;
    let totalTax   = 0;
    lines.forEach(l => {
        const lineNet = phpRound(l.gross - l.disc, PI_DEC);
        const lineRate = productVatRate(l.$row);
        const lineTax = phpRound(lineNet * lineRate, PI_DEC);

        l.$tax.val(lineTax.toFixed(PI_DEC));
        l.$row.find('.taxable').val(l.gross.toFixed(PI_DEC));
        l.$row.find('.amount').val(phpRound(lineNet + lineTax, PI_DEC).toFixed(PI_DEC));

        netTaxable += lineNet;
        totalTax   += lineTax;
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

// VAT_FIX 2026-10-20: a new product means a new VAT rate.
$(document).on('change', '.product-select', function () {
    setTimeout(calculateTotal, 0);
});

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
            tax: parseFloat(String($row.find('.tax_amt').val()).replace(/,/g, '')) || 0,
        });
    });
    const totalBefore = parseFloat(String($('#total_tax').val()).replace(/,/g, '')) || 0;

    calculateTotal();

    const problems = [];
    before.forEach(function (b) {
        const now = parseFloat(b.$row.find('.tax_amt').val()) || 0;
        if (phpRound(now - b.tax, PI_DEC) !== 0) {
            problems.push(b.name + ': VAT ' + b.tax.toFixed(PI_DEC) + ', should be ' + now.toFixed(PI_DEC)
                + ' (' + (productVatRate(b.$row) * 100) + '%)');
        }
    });
    const totalNow = parseFloat($('#total_tax').val()) || 0;
    if (phpRound(totalNow - totalBefore, PI_DEC) !== 0) {
        problems.push('Total VAT: ' + totalBefore.toFixed(PI_DEC) + ', should be ' + totalNow.toFixed(PI_DEC));
    }

    if (problems.length) {
        e.preventDefault();
        e.stopImmediatePropagation();
        const msg = 'VAT did not match the products\' VAT rates, so it has been corrected:\n\n'
            + problems.join('\n') + '\n\nPlease check the totals and save again.';
        if (typeof Swal !== 'undefined') {
            Swal.fire({ icon: 'error', title: 'VAT mismatch', html: msg.replace(/\n/g, '<br>') });
        } else {
            alert(msg);
        }
    }
}, true);

// Add this helper function for proper rounding
function roundToTwo(num) {
    return Math.round((num + Number.EPSILON) * 100) / 100;
}


$(document).on('input', '.tax_amt', function () {
    $(this).data('manual', true);
    calculateTotal();
});
$(document).on('blur', '.tax_amt', function () {
    if ($(this).val() === '') {
        $(this).data('manual', false);
        calculateTotal();
    }
});

function distributeVatToRows(totalAmount, totalVat) {
    if (totalAmount <= 0) return;

    $('tr').each(function() {
        const $row = $(this);
        const taxable = parseFloat($row.find('.taxable').val()) || 0;
        const hasManualTax = parseFloat($row.find('.tax_amt').val()) > 0;
        
        // Only update rows that don't have manual tax
        if (taxable > 0 && !hasManualTax) {
            const rowVat = (taxable / totalAmount) * totalVat;
            const rowTotal = taxable + rowVat;
            
            $row.find('.tax_amt').val(rowVat.toFixed(2));
            $row.find('.amount').val(rowTotal.toFixed(2));
        }
    });
}
 
</script>
<script>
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
function removeAccrualEntriesForProduct(productId, rowId) {
    if (productId) {
        if (rowId) {
            $(`#accrualTable tbody tr[data-row-id="${rowId}"]`).remove();
        } else {
            $(`#accrualTable tbody tr[data-product="${productId}"]`).remove();
        }

        let existing = [];
        try {
            existing = JSON.parse($("#accrual_data").val() || "[]");
            if (!Array.isArray(existing)) existing = [];
        } catch (e) { existing = []; }

        if (rowId) {
            existing = existing.filter(item => String(item.row_id) !== String(rowId));
        } else {
            existing = existing.filter(item => String(item.product_id) !== String(productId));
        }

        $("#accrual_data").val(JSON.stringify(existing));
        updateAccrualGrandTotal();

        if ($("#accrualTable tbody tr").length === 0) {
            $("#accrualSection").hide();
        }
    }
}



function removeAccrualEntriesForRow(row) {
    let productId = row.find(".product-select").val();
    let rowId = row.attr('data-row-id');
    removeAccrualEntriesForProduct(productId, rowId);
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



function updateAccrualGrandTotal() {
    let sum = 0;
    $("#accrualTable tbody tr").each(function () {
        let v = parseFloat($(this).find("td").eq(6).text()) || 0; // Amount is now in 6th column
        sum += v;
    });
    $("#accrualGrandTotal").text(sum.toFixed(2));
}

// Also remove accrual entries when a row is removed
$('#stocks-container').on('click', '.remove-row', function () {
    let row = $(this).closest('tr');
    removeAccrualEntriesForRow(row);
    $(this).closest('tr').remove();
    calculateTotal();
});

// Initialize product IDs on existing rows when page loads
$(document).ready(function() {
    $('.product-select').each(function() {
        let row = $(this).closest('tr');
        let productId = $(this).val();
        if (productId) {
            row.data("current-product-id", productId);
        }
    });
});
</script>
<script>
// Page-scoped row counter — must be outside any ready() block so all
// closures (copy handler, accrual handler, etc.) share the same variable.
var rowCounter = 0;

$(document).ready(function() {
    // Assign unique row IDs to all existing rows
    assignUniqueRowIds();
    
    // Initialize product data on existing rows
    $('.product-select').each(function() {
        let row = $(this).closest('tr');
        let productId = $(this).val();
        if (productId) {
            row.data("current-product-id", productId);
        }
    });

    function assignUniqueRowIds() {
        $('#stocks-container tr').each(function(index) {
            if (!$(this).attr('data-row-id')) {
                rowCounter++;
                $(this).attr('data-row-id', 'row_' + Date.now() + '_' + rowCounter + '_' + Math.random().toString(36).substr(2, 6));
            }
        });
    }

    // Handle product selection change
  // Handle product selection change
$(document).on("change", ".product-select", function () {
    let row = $(this).closest("tr");

    // Skip elements not inside a table row (e.g. #supplier_id, #copySupplierSelect)
    if (!row.length) return;

    let productType   = $(this).find("option:selected").data("type");
    let expenseType   = $(this).find("option:selected").data("expense-type");
    let deductionCode = $(this).find("option:selected").data("deduction-code");
    let deductionName = $(this).find("option:selected").data("deduction-name");
    let assetType     = $(this).find("option:selected").data("asset-type");

    // Ensure row has unique ID
    if (!row.attr('data-row-id')) {
        rowCounter++;
        row.attr('data-row-id', 'row_' + Date.now() + '_' + rowCounter + '_' + Math.random().toString(36).substr(2, 6));
    }
    
    // Store the row ID for tracking
    let rowId = row.attr('data-row-id');
    let oldProductId = row.data("current-product-id");
    
    // Remove old accrual entries when product changes
    if (oldProductId) {
        removeAccrualEntriesForProduct(oldProductId, rowId);
    }
    row.data("current-row-id", rowId);
    
    // Store product info with row context
    let newProductId = $(this).val();
    row.data("current-product-id", newProductId);
    row.data("deduction-code", deductionCode);
    row.data("deduction-name", deductionName);
    row.data("asset-type", assetType);
    row.data("product-type", productType);
    row.data("expense-type", expenseType);

    // Update accrual button visibility using the new function
    updateAccrualButtonVisibility(row);
});

    // Handle accrual button click
    $(document).on("click", ".accrual-btn", function () {
        let row = $(this).closest("tr");
        let productType = row.data("product-type");
        let expenseType = row.data("expense-type");
        
        // Ensure row has unique ID
        if (!row.attr('data-row-id')) {
            rowCounter++;
            row.attr('data-row-id', 'row_' + Date.now() + '_' + rowCounter + '_' + Math.random().toString(36).substr(2, 6));
            row.data("current-row-id", row.attr('data-row-id'));
        }
        
        if (productType === "Asset") {
            showAccrualSetupForRow(row);
        } else if ((productType === "Service" || productType === "Expense") && expenseType === "Employee") {
            showPayrollDeductionSetup(row);
        }
    });

    // Main function to show accrual setup
    function showAccrualSetupForRow(row) {
        let quantity = parseFloat(row.find('.quantity').val()) || 0;
        let rate = parseFloat(row.find('.rate').val()) || 0;
        let total = quantity * rate;
        let purchaseDate = $("#in_date").val();
        let assetType = row.data("asset-type");
        let productType = row.data("product-type");
        let productId = row.find(".product-select").val();
        let rowId = row.attr('data-row-id');
        // let rowIndex = $('#stocks-container tr').index($(`#stocks-container tr[data-row-id="${rowId}"]`));
        let stockInputName = row.find('.product-select').attr('name'); // e.g. "stocks[0][product_id]"
        let rowIndex = parseInt(stockInputName.match(/stocks\[(\d+)\]/)?.[1] ?? -1);
        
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
        let productName = row.find(".product-select option:selected").text();

        if (!accrualId || !accrualName) {
            Swal.fire("No accrual account found for this product");
            return;
        }

        // DO NOT remove existing entries - allow multiple accruals for same product
        // Just check if this specific row already has accrual and ask user
        let existingRowAccrual = checkIfRowHasAccrual(rowId);
        
        if (existingRowAccrual) {
            Swal.fire({
                title: 'Accrual Already Exists',
                text: 'This row already has an accrual schedule. Do you want to replace it or add another?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Replace',
                cancelButtonText: 'Add Another',
                showDenyButton: true,
                denyButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Replace existing
                    removeAccrualEntriesForRowId(rowId);
                    proceedWithAccrual(total, purchaseDate, accrualId, accrualName, productName, productId, productType, assetType, rowId, null, null, rowIndex);
                    // proceedWithAccrual(total, purchaseDate, accrualId, accrualName, productName, productId, productType, assetType, rowId, null, null);
                } else if (result.dismiss === Swal.DismissReason.cancel) {
                    // Add another - generate new unique row ID for this accrual
                    let newAccrualId = rowId + '_accrual_' + Date.now();
                    proceedWithAccrual(total, purchaseDate, accrualId, accrualName, productName, productId, productType, assetType, newAccrualId, null, null, rowIndex);
                    // proceedWithAccrual(total, purchaseDate, accrualId, accrualName, productName, productId, productType, assetType, newAccrualId, null, null);
                }
            });
        } else {
            proceedWithAccrual(total, purchaseDate, accrualId, accrualName, productName, productId, productType, assetType, rowId, null, null, rowIndex);    
            // proceedWithAccrual(total, purchaseDate, accrualId, accrualName, productName, productId, productType, assetType, rowId, null, null);
        }
    }
    
    function checkIfRowHasAccrual(rowId) {
        return $(`#accrualTable tbody tr[data-row-id="${rowId}"]`).length > 0;
    }
    
    // function proceedWithAccrual(total, purchaseDate, accrualId, accrualName, productName, productId, productType, assetType, accrualRowId, employeeId, employeeName) {
        function proceedWithAccrual(total, purchaseDate, accrualId, accrualName, productName, productId, productType, assetType, accrualRowId, employeeId, employeeName, stockRowIndex) {
        if (productType === "Asset" && assetType === "Employee") {
            // showEmployeeSelection(total, purchaseDate, accrualId, accrualName, productName, productId, productType, accrualRowId);
            showEmployeeSelection(total, purchaseDate, accrualId, accrualName, productName, productId, productType, accrualRowId, stockRowIndex);
        } else {
            // showMonthSelection(total, purchaseDate, accrualId, accrualName, productName, productId, productType, null, null, accrualRowId);
            showMonthSelection(total, purchaseDate, accrualId, accrualName, productName, productId, productType, null, null, accrualRowId, stockRowIndex);
        }
    }

    // Show employee selection for employee-type assets
    // function showEmployeeSelection(total, purchaseDate, accrualId, accrualName, productName, productId, productType, accrualRowId) {
    function showEmployeeSelection(total, purchaseDate, accrualId, accrualName, productName, productId, productType, accrualRowId, stockRowIndex) {    
        $.ajax({
            url: "{{ route('get-active-employees') }}",
            type: "GET",
            data: {
                store_id: "{{ auth()->user()->store_id }}"
            },
            success: function(response) {
                if (response.employees && response.employees.length > 0) {
                    let employeeOptions = response.employees.map(emp => 
                        `<option value="${emp.id}">${emp.name}</option>`
                    ).join('');
                    
                    Swal.fire({
                        title: "Select Employee",
                        html: `
                            <div style="min-height: 200px;">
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
                            return employeeId;
                        }
                    }).then(result => {
                        if (result.isConfirmed && result.value) {
                            let employeeId = result.value;
                            let employeeName = $("#employeeSelect option:selected").text();
                            showMonthSelection(total, purchaseDate, accrualId, accrualName, productName, productId, productType, employeeId, employeeName, accrualRowId, stockRowIndex);
                            // showMonthSelection(total, purchaseDate, accrualId, accrualName, productName, productId, productType, employeeId, employeeName, accrualRowId);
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

    // Show month selection popup
    function showMonthSelection(total, purchaseDate, accrualId, accrualName, productName, productId, productType, employeeId = null, employeeName = null, accrualRowId = null, stockRowIndex = null) {
    // function showMonthSelection(total, purchaseDate, accrualId, accrualName, productName, productId, productType, employeeId = null, employeeName = null, accrualRowId = null) {
        // Parse purchase date
        let parsed = parsePurchaseDate(purchaseDate);
        if (!parsed) {
            Swal.fire("Invalid purchase date format. Use YYYY-MM-DD.");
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
                
                $("#accrualSection").show();
                generateAccrualTableForRow(total, startDate, months, accrualId, accrualName, productName, productId, productType, employeeId, employeeName, accrualRowId, stockRowIndex);
                // generateAccrualTableForRow(total, startDate, months, accrualId, accrualName, productName, productId, productType, employeeId, employeeName, accrualRowId);
            }
        });
    }

    // Generate accrual table for a specific row
    function generateAccrualTableForRow(total, startDateStr, months, accrualId, accrualName, productName, productId, productType, employeeId = null, employeeName = null, accrualRowId = null, stockRowIndex = null) {
    // function generateAccrualTableForRow(total, startDateStr, months, accrualId, accrualName, productName, productId, productType, employeeId = null, employeeName = null, accrualRowId = null) {
        if (!accrualRowId) {
            accrualRowId = 'accrual_' + Date.now() + '_' + Math.random().toString(36).substr(2, 6);
        }
        
        let parsed = parsePurchaseDate(startDateStr);
        if (!parsed) {
            Swal.fire("Invalid start date format. Use YYYY-MM-DD.");
            return;
        }

        let yearly = parsed.year;
        let monthIndex = parsed.monthIndex;
        let startDay = parsed.day;
        
        let roundedTotal = Math.ceil(total * 100) / 100;
        let equalAmount = parseFloat((roundedTotal / months).toFixed(2));
        
        let startDate = new Date(yearly, monthIndex, startDay);
        let endDate = new Date(yearly, monthIndex + months, 0);

        // Get existing data
        let existing = [];
        try {
            existing = JSON.parse($("#accrual_data").val() || "[]");
            if (!Array.isArray(existing)) existing = [];
        } catch (e) {
            existing = [];
        }

        let accrualRows = [];
        let runningTotal = 0;
        
        // Get the next serial number for display
        let existingRowsCount = $("#accrualTable tbody tr").length;

        for (let i = 0; i < months; i++) {
            let amount;
            if (i === months - 1) {
                amount = parseFloat((roundedTotal - runningTotal).toFixed(2));
            } else {
                amount = equalAmount;
            }
            
            amount = parseFloat(amount.toFixed(2));
            runningTotal = parseFloat((runningTotal + amount).toFixed(2));

            let accrualDate = new Date(yearly, monthIndex + i + 1, 0);
            let formattedAccrualDate = formatDateToYMD(accrualDate);
            
            let displayNumber = existingRowsCount + i + 1;

            $("#accrualTable tbody").append(`
                <tr data-product="${productId}" data-row-id="${accrualRowId}" data-accrual-index="${i}">
                    <td class="text-center">${displayNumber}</td>
                    <td class="text-center">${formattedAccrualDate}</td>
                    <td>${productName}</td>
                    <td>${productType}</td>
                    <td>${employeeName || '-'}</td>
                    <td>${accrualName}</td>
                    <td class="text-end">${amount.toFixed(2)}</td>
                </tr>
            `);

            accrualRows.push({
                month_no: i + 1,
                accrual_date: formattedAccrualDate,
                product_id: productId,
                row_id: accrualRowId,
                stock_row_index: stockRowIndex,  // ← now correctly passed in
                product_name: productName,
                product_type: productType,
                accrual_account_id: accrualId,
                accrual_account_name: accrualName,
                amount: amount,
                employee_id: employeeId,
                employee_name: employeeName,
                original_cost: total,
                rounded_cost: roundedTotal,
                monthly_accrual: equalAmount,
                start_date: formatDateToYMD(startDate),
                end_date: formatDateToYMD(endDate),
                asset_type: productType === "Asset" && employeeId ? "Employee" : null
            });
        }

        // Add new accrual rows to existing data (don't filter by product ID)
        existing.push(...accrualRows);
        $("#accrual_data").val(JSON.stringify(existing));
        console.log('Accrual data saved:', $("#accrual_data").val());
        updateAccrualGrandTotal();
        
        // Show success message
        Swal.fire({
            icon: 'success',
            title: 'Success',
            text: `Accrual schedule generated for ${productName}`,
            timer: 2000,
            showConfirmButton: false
        });
    }

    // Remove accrual entries for a specific row ID
    function removeAccrualEntriesForRowId(rowId) {
        if (rowId) {
            // Remove from table
            $(`#accrualTable tbody tr[data-row-id="${rowId}"]`).remove();
            
            // Remove from JSON data
            let existing = [];
            try {
                existing = JSON.parse($("#accrual_data").val() || "[]");
                if (!Array.isArray(existing)) existing = [];
            } catch (e) {
                existing = [];
            }
            
            existing = existing.filter(item => String(item.row_id) !== String(rowId));
            $("#accrual_data").val(JSON.stringify(existing));
            
            // Renumber the remaining rows
            renumberAccrualTableRows();
            updateAccrualGrandTotal();
            
            // Hide accrual section if no entries left
            if ($("#accrualTable tbody tr").length === 0) {
                $("#accrualSection").hide();
            }
        }
    }
    
    // Renumber the serial numbers in accrual table
    function renumberAccrualTableRows() {
        $("#accrualTable tbody tr").each(function(index) {
            $(this).find("td:first").text(index + 1);
        });
    }

    // Remove accrual entries for a row element
    function removeAccrualEntriesForRow(row) {
        let rowId = row.attr('data-row-id');
        if (rowId) {
            // Ask user if they want to remove all accruals for this row
            let accrualsForRow = $(`#accrualTable tbody tr[data-row-id^="${rowId}"]`);
            if (accrualsForRow.length > 0) {
                Swal.fire({
                    title: 'Remove Accruals?',
                    text: `This row has ${accrualsForRow.length} accrual schedule(s). Do you want to remove them?`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, remove',
                    cancelButtonText: 'No, keep'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $(`#accrualTable tbody tr[data-row-id^="${rowId}"]`).remove();
                        
                        let existing = [];
                        try {
                            existing = JSON.parse($("#accrual_data").val() || "[]");
                            if (!Array.isArray(existing)) existing = [];
                        } catch (e) {
                            existing = [];
                        }
                        
                        existing = existing.filter(item => !String(item.row_id).startsWith(String(rowId)));
                        $("#accrual_data").val(JSON.stringify(existing));
                        
                        renumberAccrualTableRows();
                        updateAccrualGrandTotal();
                        
                        if ($("#accrualTable tbody tr").length === 0) {
                            $("#accrualSection").hide();
                        }
                    }
                });
            }
        }
    }

    // Update accrual grand total
    function updateAccrualGrandTotal() {
        let sum = 0;
        $("#accrualTable tbody tr").each(function () {
            let v = parseFloat($(this).find("td").eq(6).text()) || 0;
            sum += v;
        });
        $("#accrualGrandTotal").text(sum.toFixed(2));
    }

    // Helper function to parse purchase date
    function parsePurchaseDate(input) {
        if (!input) return null;
        input = input.trim();
        
        // Handle YYYY-MM-DD format
        if (input.match(/^\d{4}-\d{2}-\d{2}$/)) {
            let parts = input.split('-');
            let y = parseInt(parts[0], 10);
            let m = parseInt(parts[1], 10);
            let d = parseInt(parts[2], 10);
            if (isNaN(y) || isNaN(m) || isNaN(d)) return null;
            return { year: y, monthIndex: m - 1, day: d };
        }
        
        // Handle DD-MM-YYYY format
        if (input.match(/^\d{2}-\d{2}-\d{4}$/)) {
            let parts = input.split('-');
            let d = parseInt(parts[0], 10);
            let m = parseInt(parts[1], 10);
            let y = parseInt(parts[2], 10);
            if (isNaN(y) || isNaN(m) || isNaN(d)) return null;
            return { year: y, monthIndex: m - 1, day: d };
        }
        
        return null;
    }

    // Helper function to format date to YYYY-MM-DD
    function formatDateToYMD(dateObj) {
        let y = dateObj.getFullYear();
        let m = (dateObj.getMonth() + 1).toString().padStart(2, "0");
        let d = dateObj.getDate().toString().padStart(2, "0");
        return `${y}-${m}-${d}`;
    }

    // Remove accrual entries when a row is removed
    $('#stocks-container').on('click', '.remove-row', function () {
        let row = $(this).closest('tr');
        removeAccrualEntriesForRow(row);
        removeDeductionEntriesForRow(row);
        $(this).closest('tr').remove();
        calculateTotal();
    });

    // Function to add new row with unique ID
    window.addNewRow = function() {
        rowCounter++;
        const rowId = 'row_' + Date.now() + '_' + rowCounter;
        // ... rest of your addNewRow function
    };

    // Payroll Deduction Functions (keep as is)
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

        // Guaranteed-clean base narration, regardless of any stray whitespace
        // in the source product/deduction name - trim() defends against
        // exactly the bug that caused "Employee Fines         -Purchase..."
        // in saved records (the product's own name field has trailing
        // whitespace in the database).
        let cleanProductName = (productName || '').trim();
        let baseNarration = `${cleanProductName} - Purchase Invoice Payroll Deduction`;

        Swal.fire({
            title: "Payroll Deduction Setup",
            html: `
                <div class="pd-modal-body">
                    <div class="pd-field">
                        <label class="pd-label">Select Employee</label>
                        <select id="employeeSelect" class="pd-input" style="width: 100%;" required>
                            <option value="">-- Select Employee --</option>
                            ${employeeOptions}
                        </select>
                    </div>
                    <div class="pd-row">
                        <div class="pd-field">
                            <label class="pd-label">Deduction Date</label>
                            <input type="date" id="deductionDate" class="pd-input" value="{{ now()->format('Y-m-d') }}" required>
                        </div>
                        <div class="pd-field">
                            <label class="pd-label">Total Amount</label>
                            <input type="text" id="totalAmount" class="pd-input pd-input-readonly" value="${total.toFixed(2)}" readonly>
                        </div>
                    </div>
                    <div class="pd-field">
                        <label class="pd-label">Deduction Type</label>
                        <input type="text" id="deductionNameDisplay" class="pd-input pd-input-readonly" value="${deductionName || 'No deduction name'}" readonly>
                        <span class="pd-hint">Deduction Code ID: ${deductionCode}</span>
                    </div>
                    <div class="pd-field">
                        <label class="pd-label">Narration <span class="pd-hint-inline">(auto-generated, always included)</span></label>
                        <div class="pd-locked-narration">${baseNarration}</div>
                    </div>
                    <div class="pd-field">
                        <label class="pd-label">Additional Remarks <span class="pd-hint-inline">(optional)</span></label>
                        <input type="text" id="deductionRemarks" class="pd-input" placeholder="e.g. damaged 3 units, confirmed by supervisor">
                    </div>
                </div>
                <style>
                    .pd-modal-body { min-height: 380px; text-align: left; font-family: 'Nunito', Arial, sans-serif; }
                    .pd-row { display: flex; gap: 12px; }
                    .pd-row .pd-field { flex: 1; }
                    .pd-field { margin-bottom: 16px; }
                    .pd-label {
                        display: block; font-size: 12px; font-weight: 700; text-transform: uppercase;
                        letter-spacing: 0.03em; color: #6b6885; margin-bottom: 5px;
                    }
                    .pd-hint-inline { text-transform: none; font-weight: 500; color: #a3a0b8; letter-spacing: normal; }
                    .pd-input {
                        width: 100%; padding: 9px 12px; border: 1px solid #e2e0ee; border-radius: 8px;
                        font-family: 'Nunito', Arial, sans-serif; font-size: 14px; color: #2a2740;
                        box-sizing: border-box; transition: border-color .15s ease;
                    }
                    .pd-input:focus { outline: none; border-color: #4f46c7; box-shadow: 0 0 0 3px rgba(79,70,199,0.12); }
                    .pd-input-readonly { background: #f5f4fa; color: #6b6885; }
                    .pd-locked-narration {
                        padding: 9px 12px; border: 1px dashed #d6d3e8; border-radius: 8px;
                        background: #f8f7fc; color: #4f46c7; font-weight: 600; font-size: 13.5px;
                    }
                    .pd-hint { display: block; margin-top: 4px; font-size: 11.5px; color: #a3a0b8; }
                </style>
            `,
            width: '560px',
            showCancelButton: true,
            confirmButtonText: "Add to Payroll Deduction",
            confirmButtonColor: '#4f46c7',
            cancelButtonColor: '#8b899e',
            customClass: { popup: 'pd-swal-popup' },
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

                // Locked base narration + optional trimmed remarks, cleanly
                // joined - the identifying part can never be missing or
                // corrupted by stray whitespace, remarks are purely additive.
                let remarks = ($('#deductionRemarks').val() || '').trim();
                let finalNarration = remarks ? `${baseNarration} - ${remarks}` : baseNarration;

                return {
                    employeeId: employeeId,
                    deductionDate: deductionDate,
                    narration: finalNarration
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
        $("#deductionSection").show();
        
        let rowId = 'deduction_' + Date.now() + '_' + productId + '_' + employeeId;
        $(`#deductionTable tbody tr[data-row-id="${rowId}"]`).remove();

        let existingRows = $("#deductionTable tbody tr").length;
        let newRowNumber = existingRows + 1;

        $("#deductionTable tbody").append(`
            <tr data-product="${productId}" data-employee="${employeeId}" data-row-id="${rowId}">
                <td class="text-center">${newRowNumber}</td>
                <td class="text-center">${deductionDate}</td>
                <td>${productName}</td>
                <td>Service</td>
                <td>${employeeName}</td>
                <td>${deductionName || 'N/A'}</td>
                <td class="text-end">${total.toFixed(2)}</td>
                <td>${narration}</td>
            </tr>
        `);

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
            expense_type: "Employee",
            row_id: rowId
        };

        updateDeductionHiddenField(rowId, deductionData);
        updateDeductionGrandTotal();
        
        Swal.fire({
            icon: 'success',
            title: 'Success',
            text: `Payroll deduction added for ${productName}`,
            timer: 2000,
            showConfirmButton: false
        });
    }

    function updateDeductionHiddenField(rowId, newData) {
        let existing = [];
        try {
            existing = JSON.parse($("#purchase_payroll_deductions").val() || "[]");
            if (!Array.isArray(existing)) existing = [];
        } catch (e) {
            existing = [];
        }
        
        existing = existing.filter(item => String(item.row_id) !== String(rowId));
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
    }

    function removeDeductionEntriesForProduct(productId) {
        if (productId) {
            $(`#deductionTable tbody tr[data-product="${productId}"]`).remove();
            
            let existing = [];
            try {
                existing = JSON.parse($("#purchase_payroll_deductions").val() || "[]");
                if (!Array.isArray(existing)) existing = [];
            } catch (e) {
                existing = [];
            }
            
            existing = existing.filter(item => String(item.product_id) !== String(productId));
            $("#purchase_payroll_deductions").val(JSON.stringify(existing));
            
            // Renumber remaining rows
            $("#deductionTable tbody tr").each(function(index) {
                $(this).find("td:first").text(index + 1);
            });
            
            updateDeductionGrandTotal();
            
            if ($("#deductionTable tbody tr").length === 0) {
                $("#deductionSection").hide();
            }
        }
    }

    function removeDeductionEntriesForRow(row) {
        let productId = row.find(".product-select").val();
        if (productId) {
            removeDeductionEntriesForProduct(productId);
        }
    }
});

$(document).on('submit', '#formId', function(e) {
    let raw = $('#accrual_data').val();
    console.log('RAW accrual_data:', raw);
    
    let data = [];
    try { data = JSON.parse(raw || '[]'); } catch(ex) {}
    
    console.log('Accrual count:', data.length);
    data.forEach(function(d, i) {
        console.log('Item ' + i + ':', 
            'product_id=' + d.product_id,
            'row_id=' + d.row_id, 
            'stock_row_index=' + d.stock_row_index,
            'month_no=' + d.month_no
        );
    });
});


// ── Copy from Previous PI ──────────────────────────────────────────────────────

// Open copy modal via icon button
$('#openCopyPanelBtn').on('click', function () {
    var modal = new bootstrap.Modal(document.getElementById('copyPanelModal'));
    modal.show();
});

// Init Select2 inside modal after it is shown (needed for proper width)
document.getElementById('copyPanelModal').addEventListener('shown.bs.modal', function () {
    $('#copySupplierSelect').select2({ placeholder: '-- Select Supplier --', allowClear: true, width: '100%', dropdownParent: $('#copyPanelModal') });
    $('#copyPISelect').select2({ placeholder: '-- Select supplier first --', allowClear: true, width: '100%', dropdownParent: $('#copyPanelModal') });
});

// Step 1 – supplier chosen → load that supplier's PI list
$('#copySupplierSelect').on('change', function () {
    const supplierId = $(this).val();
    const $piSelect  = $('#copyPISelect');
    const $btn       = $('#copyPIBtn');

    $piSelect.prop('disabled', true).html('<option value="">-- Loading… --</option>');
    $btn.prop('disabled', true);
    $('#copyPILoading').show();
    hideCopyNotice();

    if (!supplierId) {
        $piSelect.html('<option value="">-- Select supplier first --</option>');
        $('#copyPILoading').hide();
        return;
    }

    $.ajax({
        url  : '{{ url("warehouse-purchase/by-supplier") }}',
        type : 'GET',
        data : { supplier_id: supplierId },
        success: function (res) {
            $('#copyPILoading').hide();
            if (res.purchases && res.purchases.length > 0) {
                let opts = '<option value="">-- Select PI --</option>';
                res.purchases.forEach(function (p) {
                    opts += `<option value="${p.id}">${p.label}</option>`;
                });
                $piSelect.html(opts).prop('disabled', false);
                $piSelect.select2({ placeholder: '-- Select PI --', allowClear: true, width: '100%' });
            } else {
                $piSelect.html('<option value="">No PIs found for this supplier</option>');
            }
        },
        error: function () {
            $('#copyPILoading').hide();
            $piSelect.html('<option value="">Error loading PIs</option>');
        }
    });
});

// PI chosen → enable Copy button
$('#copyPISelect').on('change', function () {
    $('#copyPIBtn').prop('disabled', !$(this).val());
    hideCopyNotice();
});

// Copy button clicked
$('#copyPIBtn').on('click', function () {
    var piId = $('#copyPISelect').val();
    if (!piId) return;

    var $btn = $(this);
    $btn.prop('disabled', true).html('<i class="mdi mdi-loading mdi-spin"></i> Copying...');

    $.ajax({
        url  : '{{ url("warehouse-purchase/for-copy") }}/' + piId,
        type : 'GET',
        success: function (res) {
            try {
                if (!res.success) {
                    showCopyNotice('danger', 'Could not load the selected PI. Please try again.');
                    $btn.prop('disabled', false).html('<i class="mdi mdi-content-copy"></i> Copy');
                    return;
                }

                var lines = res.lines;
                if (!lines || lines.length === 0) {
                    showCopyNotice('warning', 'The selected PI has no line items.');
                    $btn.prop('disabled', false).html('<i class="mdi mdi-content-copy"></i> Copy');
                    return;
                }

                // Snapshot product options BEFORE emptying the table
                var productOptionsHtml = $('#stocks-container .product-select').first().html() || '';

                // Set supplier value silently - avoid triggering any change event
                // which would fire the document-level .product-select handler
                $('#supplier_id').val(res.supplier_id);
                if ($('#supplier_id').data('select2')) {
                    var selectedText = $('#supplier_id option[value="' + res.supplier_id + '"]').text();
                    $('#supplier_id').data('select2').$selection.find('.select2-selection__rendered')
                        .text(selectedText).attr('title', selectedText);
                }

                // Fill other header fields
                $('#ref_no').val('');
                $('#ref_date').val(res.ref_date || '');
                $('#narration').val(res.narration || '');
                $('#discount').val(res.discount || '');
                if (res.discount_type !== undefined && res.discount_type !== null) {
                    $('#discount_type').val(res.discount_type);
                }

                // Clear existing rows
                $('#stocks-container').empty();

                // Append all rows synchronously and fill values
                $.each(lines, function (idx, line) {
                    var rowHtml = buildCopyRow(idx, line, productOptionsHtml);
                    $('#stocks-container').append(rowHtml);

                    var $row = $('#stocks-container tr').eq(idx);

                    // Init Select2 and set value without triggering the full 'change'
                    // handler (that would re-fire the units AJAX call, which we already
                    // handle below with the correct data). We still need to manually
                    // restore the row's product/expense-type data and refresh the
                    // Accrual/Payroll Deduction button, since those normally only get
                    // set inside that 'change' handler.
                    var $sel = $row.find('.product-select');
                    $sel.select2({ placeholder: '-- Select Product --', allowClear: true });
                    $sel.val(line.product_id);
                    $sel.trigger('change.select2');

                    var $selectedOpt = $sel.find('option:selected');
                    $row.data('current-product-id', line.product_id);
                    $row.data('product-type', $selectedOpt.data('type'));
                    $row.data('expense-type', $selectedOpt.data('expense-type'));
                    $row.data('deduction-code', $selectedOpt.data('deduction-code'));
                    $row.data('deduction-name', $selectedOpt.data('deduction-name'));
                    $row.data('asset-type', $selectedOpt.data('asset-type'));
                    updateAccrualButtonVisibility($row);

                    // Fill unit dropdown directly from API data
                    var $unitSel = $row.find('.unit-select');
                    $unitSel.empty().append('<option value="">Unit</option>');
                    if (line.unit_id) {
                        $unitSel.append('<option value="' + line.unit_id + '" selected>' + (line.unit_name || '') + '</option>');
                    }

                    // Fill all numeric/text fields
                    $row.find('.quantity').val(line.quantity);
                    $row.find('.rate').val(formatRatePrecise(line.rate));
                    $row.find('.sa_price').val(parseFloat(line.sa_price || 0).toFixed(2));
                    $row.find('.tax_amt').val(parseFloat(line.tax_amt || 0).toFixed(2));
                    $row.find('.tax_amt').data('manual', true);
                    $row.find('.taxable').val(parseFloat(line.taxable || 0).toFixed(2));
                    $row.find('.amount').val(parseFloat(line.amount || 0).toFixed(2));
                    $row.find('.description').val(line.description || '');
                });

                // All rows filled - update totals and re-enable button
                calculateTotal();
                rowIdx = lines.length;
                showCopyNotice('success', 'Copied ' + lines.length + ' line(s) from PI. Please enter a new Ref No before saving.');
                $btn.prop('disabled', false).html('<i class="mdi mdi-content-copy"></i> Copy');

                // Close modal after a short delay so user sees the success notice
                setTimeout(function () {
                    var modalEl = document.getElementById('copyPanelModal');
                    var modalInstance = bootstrap.Modal.getInstance(modalEl);
                    if (modalInstance) { modalInstance.hide(); }
                }, 1200);

                // Background: load full unit option lists (does not block button)
                $.each(lines, function (idx, line) {
                    if (!line.product_id) return;
                    var $row = $('#stocks-container tr').eq(idx);
                    $.ajax({
                        url: '{{ url("get-units") }}/' + line.product_id,
                        type: 'GET',
                        success: function (unitRes) {
                            if (unitRes.units && unitRes.units.length > 0) {
                                var $u = $row.find('.unit-select');
                                $u.empty().append('<option value="">Unit</option>');
                                $.each(unitRes.units, function (i, u) {
                                    var sel = (u.id == line.unit_id) ? ' selected' : '';
                                    $u.append('<option value="' + u.id + '" data-price="' + u.price + '"' + sel + '>' + u.name + '</option>');
                                });
                            }
                        }
                    });
                });

            } catch (e) {
                console.error('[COPY ERROR]', e.message, e.stack);
                showCopyNotice('danger', 'Copy failed: ' + e.message);
                $btn.prop('disabled', false).html('<i class="mdi mdi-content-copy"></i> Copy');
            }
        },
        error: function () {
            showCopyNotice('danger', 'Server error while fetching PI details. Please try again.');
            $btn.prop('disabled', false).html('<i class="mdi mdi-content-copy"></i> Copy');
        }
    });
});

// Clear / reset copy panel
$('#clearCopyBtn').on('click', function () {
    $('#copySupplierSelect').val('').trigger('change');
    $('#copyPISelect').html('<option value="">-- Select supplier first --</option>').prop('disabled', true);
    $('#copyPIBtn').prop('disabled', true);
    hideCopyNotice();
});

// ── Helpers ───────────────────────────────────────────────────────────────────

function showCopyNotice(type, msg) {
    const colours = { success:'alert-success', info:'alert-info', warning:'alert-warning', danger:'alert-danger' };
    $('#copyNotice').removeClass('alert-success alert-info alert-warning alert-danger')
                   .addClass(colours[type] || 'alert-info')
                   .show();
    $('#copyNoticeText').text(msg);
}
function hideCopyNotice() {
    $('#copyNotice').hide();
    $('#copyNoticeText').text('');
}

/**
 * Format a rate value for display without losing precision.
 * toFixed(2) was silently truncating low-value, high-volume rates
 * (e.g. 0.0075 -> 0.01) when copying line items from another purchase,
 * which then throws off downstream GL debit/credit totals at scale.
 * This keeps up to 6 decimal places (matching the DB column precision)
 * and trims trailing zeros for a clean display value.
 */
function formatRatePrecise(value) {
    var n = parseFloat(value);
    if (isNaN(n)) {
        return '0';
    }
    return n.toFixed(6).replace(/0+$/, '').replace(/\.$/, '');
}

/**
 * Build a table-row HTML string for a copied line.
 * Mirrors the addNewRow() template exactly.
 *
 * @param {number} idx           Row index (for input name attributes)
 * @param {object} line          Line data from the API response
 * @param {string} optionsHtml   Pre-captured innerHTML of a product <select>
 *                               (must be snapshotted BEFORE stocks-container is emptied)
 */
function buildCopyRow(idx, line, optionsHtml) {
    // optionsHtml is passed in from the caller who captured it before emptying
    // the table — do NOT re-query the DOM here, the table is already empty.

    return `
    <tr>
        <td width="28%">
            <select name="stocks[${idx}][product_id]" class="form-control product-select" required
                    style="width:100%;max-width:100%;box-sizing:border-box;">
                ${optionsHtml}
            </select>
        </td>
        <td width="12%">
            <select name="stocks[${idx}][unit_id]" class="form-control unit-select" required>
                <option value="">Unit</option>
            </select>
        </td>
        <td width="5%">
            <input type="text" class="form-control quantity text-end" name="stocks[${idx}][quantity]" value="0" required>
        </td>
        <td width="10%">
            <input type="text" class="form-control rate text-end" name="stocks[${idx}][rate]" value="0" step="any" required>
        </td>
        <td width="10%">
            <input type="text" class="form-control sa_price text-end" name="stocks[${idx}][sa_price]" value="0" step="any" style="color:green;">
        </td>
        <td width="8%">
            <input type="text" class="form-control tax_amt text-end" name="stocks[${idx}][tax]" value="0" required>
        </td>
        <td width="15%">
            <input type="hidden" class="form-control taxable" name="stocks[${idx}][taxable]" value="0">
            <input type="text"   class="form-control amount text-end"  name="stocks[${idx}][total]"   value="0" required readonly>
        </td>
        <td width="10%">
            <input type="text" class="form-control description" name="stocks[${idx}][description]">
        </td>
        <td width="8%">
            <button type="button" class="btn btn-warning accrual-btn">Accrual</button>
        </td>
        <td width="4%">
            <button type="button" class="btn btn-danger btn-small remove-row">&times;</button>
        </td>
    </tr>`;
}
// ── End Copy from Previous PI ─────────────────────────────────────────────────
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