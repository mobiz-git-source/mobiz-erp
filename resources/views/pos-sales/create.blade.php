@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
    /* The accrual button must default to hidden and only be shown via the
       .show-accrual class. Some admin themes apply `.btn { display: ... !important }`
       globally, which beats a plain inline style="display:none" - so we
       fight !important with !important here, scoped to this specific class. */
    .deferred-revenue-btn {
        display: none !important;
    }
    .deferred-revenue-btn.show-accrual {
        display: inline-block !important;
    }

    #submitBtn:disabled {
    cursor: not-allowed;
    opacity: 0.7;
}

#submitBtn.btn-danger {
    background-color: #dc3545 !important;
    border-color: #dc3545 !important;
}

.is-invalid {
    border-color: #dc3545;
    background-color: #fff0f0;
}

.stock-warning {
    font-size: 11px;
    margin-top: 4px;
    color: #dc3545;
}
    /* ===== Main product table (value-table1) ===== */
    #componentTable {
        table-layout: fixed;
        width: 100%;
    }
    #componentTable th,
    #componentTable td {
        white-space: normal;
        word-wrap: break-word;
        vertical-align: middle;
        padding: 8px 6px;
    }
    #componentTable .form-control {
        width: 100%;
        box-sizing: border-box;
    }
    #componentTable th:nth-child(1), #componentTable td:nth-child(1) { width: 36%; }
    #componentTable th:nth-child(2), #componentTable td:nth-child(2) { width: 9%; }
    #componentTable th:nth-child(3), #componentTable td:nth-child(3) { width: 7%; }
    #componentTable th:nth-child(4), #componentTable td:nth-child(4) { width: 8%; }
    #componentTable th:nth-child(5), #componentTable td:nth-child(5) { width: 8%; }
    #componentTable th:nth-child(6), #componentTable td:nth-child(6) { width: 8%; }
    #componentTable th:nth-child(7), #componentTable td:nth-child(7) { width: 8%; }
    #componentTable th:nth-child(8), #componentTable td:nth-child(8) { width: 8%; }
    #componentTable th:nth-child(9), #componentTable td:nth-child(9) { width: 8%; }

    /* Actual Qty header: keep label on one line */
    #componentTable th:nth-child(6) {
        white-space: nowrap;
    }

    /* Actual Quantity cell: input and warning stacked tightly */
    #componentTable .actual-qty-cell {
        display: flex;
        flex-direction: column;
        align-items: stretch;
        gap: 3px;
    }
    #componentTable .actual-qty-cell .quantity {
        text-align: right;
    }
    #componentTable .stock-warning {
        font-size: 11px;
        line-height: 1.2;
        text-align: right;
        margin: 0;
    }
    #componentTable .stock-display {
        display: inline-block;
        white-space: nowrap;
    }

    /* Right-align numeric columns */
    #componentTable td:nth-child(5),
    #componentTable td:nth-child(6),
    #componentTable td:nth-child(7),
    #componentTable td:nth-child(8),
    #componentTable td:nth-child(9) {
        text-align: right !important;
    }
    #componentTable td:nth-child(5) { padding-right: 16px; }
    #componentTable td:nth-child(9) { padding-right: 16px; }
    #componentTable td:nth-child(6) input,
    #componentTable td:nth-child(7) input,
    #componentTable td:nth-child(8) input,
    #componentTable td:nth-child(9) input {
        text-align: right !important;
    }
    #componentTable th:nth-child(5),
    #componentTable th:nth-child(6),
    #componentTable th:nth-child(7),
    #componentTable th:nth-child(8),
    #componentTable th:nth-child(9) {
        text-align: right !important;
    }

    /* Required field indicator */
    .required:after {
        content: " *";
        color: red;
    }

    /* Stock display styling */
    .stock-display {
        font-size: 12px;
        padding: 5px 10px;
        min-width: 60px;
        display: inline-block;
        text-align: center;
        border-radius: 4px;
    }
    
    .stock-display.stock-high {
        background-color: #28a745 !important;
        color: #fff;
    }
    
    .stock-display.stock-medium {
        background-color: #ffc107 !important;
        color: #000;
    }
    
    .stock-display.stock-low {
        background-color: #fd7e14 !important;
        color: #fff;
    }
    
    .stock-display.stock-out {
        background-color: #dc3545 !important;
        color: #fff;
    }
    
    .quantity.is-invalid {
        border-color: #dc3545;
        background-color: #fff0f0;
    }
    
    .stock-warning {
        font-size: 11px;
        margin-top: 4px;
        color: #dc3545;
    }
    
    /* Alert styling for insufficient stock */
    .insufficient-stock-alert {
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 9999;
        min-width: 300px;
        animation: slideIn 0.3s ease-out;
    }
    
    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }

    /* Compact summary bar: Total/Discount/SubTotal/Tax/RoundOff/GrandTotal in one row */
    .invoice-summary-bar {
        display: flex;
        flex-wrap: wrap;
        gap: 14px;
        align-items: flex-end;
        padding: 14px 16px 20px;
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
        position: relative;
    }
    /* Positioned out of flow so it doesn't add height to the flex item -
       .invoice-summary-bar uses align-items: flex-end, so any item that
       grows taller than its siblings pushes ALL of their labels down with
       it (they're bottom-aligned to the tallest item in the row). */
    .invoice-summary-bar .summary-item .field-hint {
        position: absolute;
        top: 100%;
        left: 0;
        margin-top: 3px;
        font-size: 11px;
        white-space: nowrap;
    }
    .invoice-summary-bar .summary-item label {
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        color: #6c757d;
        font-weight: 600;
        margin-bottom: 4px;
    }
    .invoice-summary-bar .summary-item input {
        text-align: right;
    }
    /* Remove the native up/down spinner on the Discount amount field (and
       any other number input in this summary bar) - Chrome/Safari/Edge use
       the -webkit- pseudo-elements, Firefox uses the appearance property. */
    .invoice-summary-bar .summary-item input[type="number"]::-webkit-outer-spin-button,
    .invoice-summary-bar .summary-item input[type="number"]::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    .invoice-summary-bar .summary-item input[type="number"] {
        -moz-appearance: textfield;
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

    /* Top header fields: equal widths */
    .header-fields-row {
        display: flex;
        flex-wrap: wrap;
        gap: 14px;
    }
    .header-fields-row .header-field-col {
        flex: 1 1 0;
        max-width: none;
        min-width: 0;
    }
    @media (max-width: 768px) {
        .header-fields-row .header-field-col {
            flex: 1 1 45%;
        }
    }
    @media (max-width: 480px) {
        .header-fields-row .header-field-col {
            flex: 1 1 100%;
        }
    }
/* ✅ NEW (2026-10-13): Scrap sale toggle - settings-row style switch */
.scrap-toggle-card {
    display: flex; align-items: center; justify-content: space-between; gap: 16px;
    width: 100%; max-width: 620px; margin: 0; padding: 14px 18px;
    background: #fff; border: 1px solid #e3e6f0; border-radius: 10px;
    cursor: pointer; transition: border-color .15s, background-color .15s, box-shadow .15s;
}
.scrap-toggle-card:hover { border-color: #c9cdf2; }
.scrap-toggle-text { display: flex; flex-direction: column; gap: 2px; min-width: 0; }
.scrap-toggle-title { font-weight: 600; font-size: 0.95rem; color: #2b2f38; }
.scrap-toggle-desc { font-size: 0.8rem; color: #6c757d; }
.scrap-switch { position: relative; flex: 0 0 auto; width: 44px; height: 24px; }
.scrap-switch input { position: absolute; opacity: 0; width: 100%; height: 100%; margin: 0; cursor: pointer; z-index: 1; }
.scrap-slider {
    position: absolute; inset: 0; border-radius: 999px; background: #d1d5db;
    transition: background-color .2s;
}
.scrap-slider::before {
    content: ""; position: absolute; top: 3px; left: 3px; width: 18px; height: 18px;
    border-radius: 50%; background: #fff; box-shadow: 0 1px 2px rgba(0,0,0,.25);
    transition: transform .2s;
}
.scrap-switch input:checked + .scrap-slider { background: #d97706; }
.scrap-switch input:checked + .scrap-slider::before { transform: translateX(20px); }
.scrap-switch input:focus-visible + .scrap-slider { box-shadow: 0 0 0 3px rgba(217,119,6,.35); }
.scrap-toggle-card:has(input:checked) { border-color: #f5c27a; background: #fffaf2; }
.scrap-toggle-card:has(input:checked) .scrap-toggle-title::after {
    content: "ON"; margin-left: 8px; padding: 1px 7px; border-radius: 999px;
    font-size: 0.7rem; font-weight: 700; color: #92400e; background: #fde68a; vertical-align: middle;
}
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>New POS Sale</h1></div><div class="mz-right">@include('partials.back-link', ['url' => url('pos-sales/list')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
                    <!-- Header Section -->
                    <div class="row mb-4 position-relative">
                        <div class="col-md-6">
                            
                        </div>
                        <div class="col-md-6">
                            <div style="position:absolute; top:0; right:0; left:auto; display:inline-flex; align-items:center; gap:8px;">
                                <button type="button" id="copy_invoice_trigger" title="Copy from Previous Invoice"
                                        data-bs-toggle="modal" data-bs-target="#copyInvoiceModal"
                                        style="display:inline-flex; align-items:center; justify-content:center; width:32px; height:32px; border-radius:6px; border:1px solid #dee2e6; background:#f8f9fa; color:#4b3fd6; cursor:pointer;">
                                    <i class="mdi mdi-content-copy" style="font-size:16px;"></i>
                                </button>
                                
                            </div>
                        </div>
                    </div>

                    @if ($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Validation Error!</strong>
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Error!</strong> {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                        {{-- ✅ FIX: the server DOES flash this (PosSalesController@store's
                             catch(\Throwable) block sets session('error') and redirects back
                             with withInput()), and the banner above does render it - but on a
                             long form it can land above the fold scroll position or just get
                             missed, so from the customer's side a failed save can look like
                             nothing happened. A SweetAlert popup (already used everywhere else
                             on this page) makes the same message impossible to miss. Wrapped in
                             DOMContentLoaded so it still fires correctly regardless of where the
                             SweetAlert2 <script> tag sits relative to this block. --}}
                        @if (!session('cogs_approval_available'))
                        <script>
                            document.addEventListener('DOMContentLoaded', function () {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Could not save POS sale',
                                    text: @json(session('error')),
                                    confirmButtonText: 'OK'
                                });
                            });
                        </script>
                        @endif
                    @endif

                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <strong>Success!</strong> {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if (session('warning'))
                        <div class="alert alert-warning alert-dismissible fade show" role="alert">
                            <strong>Warning!</strong> {{ session('warning') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    <!-- Form Start -->
                    <form class="form-sample" action="{{ route('pos-sales/store') }}" method="post" id="posSalesForm">
                        {{ csrf_field() }}
                        <input type="hidden" name="deferred_revenue_data" id="deferred_revenue_data" value="{{ old('deferred_revenue_data') }}">
                        <input type="hidden" name="idempotency_token" id="idempotency_token" value="">
                        {{-- Set only by the "Send for Approval" prompt below (COGS exceeds revenue). --}}
                        <input type="hidden" name="send_for_approval" id="send_for_approval" value="0">
                        <input type="hidden" name="approver_id" id="approver_id" value="">

                        <!-- Warehouse, Supplier, Date, and Ref No Section -->
                        <div class="row header-fields-row mb-3">
                            <div class="col-md-3 header-field-col">
                                <div class="form-group">
                                    <label for="sale_to" class="required">Sale To:</label>
                                    <select name="sale_to" id="sale_to" class="form-control">
                                        <option value="customer" @selected(old('sale_to', 'customer') == 'customer')>Customer</option>
                                        <option value="employee" @selected(old('sale_to') == 'employee')>Employee</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3 header-field-col" id="customer_field_wrapper">
                                <div class="form-group">
                                    <label for="customer_id" class="required">Select Customer:</label>
                                    <select name="customer_id" id="customer_id" class="form-control select2">
                                        <option value="">-- Select Customer --</option>
                                        @foreach($customer as $custom)
                                            <option value="{{$custom->id}}" @selected(old('customer_id') == $custom->id)>{{$custom->name}}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3 header-field-col" id="employee_field_wrapper" style="display:none;">
                                <div class="form-group">
                                    <label for="employee_id" class="required">Select Employee:</label>
                                    <select name="employee_id" id="employee_id" class="form-control select2">
                                        <option value="">-- Select Employee --</option>
                                        @foreach($employees as $emp)
                                            <option value="{{$emp->id}}" @selected(old('employee_id') == $emp->id)>{{$emp->name}}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3 header-field-col">
                                <div class="form-group">
                                    <label for="in_date" class="required">Date:</label>
                                    {{-- ✅ FIX: was unconditionally readonly/locked to today. Now editable
                                         when $allowBackDateEditable (store's allow_back_date = 'Yes', or the
                                         logged-in user is an admin - PosSalesController@create computes this
                                         the same way @store enforces it). When it's false, stays locked to
                                         today exactly as before. The backend is the real enforcement either
                                         way (PosSalesController@store's INVOICE DATE GUARD), since a readonly
                                         attribute alone can still be edited via devtools. --}}
                                    @if($allowBackDateEditable ?? false)
                                        <input type="date" class="form-control" name="in_date" id="in_date" required
                                               value="{{ date('Y-m-d') }}">
                                    @else
                                        <input type="date" class="form-control" name="in_date" id="in_date" required readonly
                                               value="{{ date('Y-m-d') }}" style="background-color: #e9ecef; cursor: not-allowed;">
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-3 header-field-col">
                                <div class="form-group">
                                    <label for="ref_no" class="required">Vat:</label>
                                    <select class="form-control" name="vat_toggle" id="vat_toggle">
                                        <option value="1" @selected(old('vat_toggle', 1) == 1)>Vat</option>
                                        <option value="0" @selected(old('vat_toggle', 1) == 0)>No Vat</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3 header-field-col">
                                <div class="form-group">
                                    <label for="ref_date" class="required">Warehouse:</label>
                                    {{-- No auto-selected default (was silently pre-picking the
                                         is_default='Yes' warehouse) - starts blank so the user has
                                         to actively choose one. Submit is blocked client-side (see
                                         script below) and re-checked server-side
                                         (PosSalesController@store's $needsWarehouse check) whenever
                                         any line item actually needs inventory tracking. --}}
                                    <select class="form-control" name="warehouse_id" id="warehouse_id">
                                        <option value="" {{ old('warehouse_id') ? '' : 'selected' }}>-- Select Warehouse --</option>
                                        @foreach($warehouse as $warehous)
                                            <option value="{{$warehous->id}}" @selected(old('warehouse_id') == $warehous->id)>{{$warehous->name}}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        {{-- (2026-11-06) ageing of the selected credit customer, filled on customer select --}}
                        <div id="posCustomerAging"></div>

                        <!-- Product Stock Table -->
                        <div class="row">
                            <div class="col-md-12">
                                <div style="overflow-x:auto; width:100%;">
                                    <table class="table table-striped mt-3" id="componentTable" width="100%">
                                        <thead>
                                            <tr>
                                                <th width="36%">Product <button type="button" id="posProductsRefresh" class="btn btn-link btn-sm p-0 ms-1" title="Reload the product list (after adding or editing a product)"><i class="fas fa-sync-alt"></i></button> <small id="posProductsMsg" class="text-muted fw-normal"></small></th>
                                                <th width="9%">Unit</th>
                                                <th width="7%">Stock</th>
                                                <th width="8%">Type</th>
                                                <th width="8%">Quantity</th>
                                                <th width="8%">Rate</th>
                                                <th width="8%">Vat</th>
                                                <th width="8%">Total</th>
                                                <th width="8%">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody id="stocks-container">
                                            <tr>
                                                <td width="36%">
                                                    <div class="d-flex align-items-center" style="gap: 6px;">
                                                        <button type="button" class="btn btn-success btn-sm add-product-btn" style="flex: 0 0 auto;">+</button>
                                                        <div style="flex: 1 1 auto; min-width: 0;">
                                                            <select name="stocks[0][product_id]" class="form-control product-select" required>
                                                                <option value="">-- Select Product --</option>
                                                                @foreach($products as $product)
                                                                    <option value="{{ $product->id }}"
                                                                        data-type="{{ $product->product_type }}"
                                                                        data-accrual="{{ $product->LibilityAccount->name ?? '' }}"
                                                                        data-inventory="{{ $product->inventory_required ?? 0 }}"
                                                                        data-accrual-id="{{ $product->liability_gl_id ?? '' }}"
                                                                        data-asset-type="{{ $product->asset_type }}"
                                                                        data-tax="{{ $product->tax_percentage ?? 0 }}">{{ $product->name }}
                                                                    </option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <input type="text" class="form-control product-description mt-1" name="stocks[0][description]" placeholder="Description" style="display: none;">
                                                </td>
                                                <td width="9%">
                                                    <select name="stocks[0][unit_id]" class="form-control unit-select" required>
                                                        <option value="">Unit</option>
                                                    </select>
                                                </td>
                                               <td width="7%" class="stock-column">
    <span class="stock-display badge bg-secondary"
        style="font-size:12px;padding:5px 10px; display:none;">
        0
    </span>

    <input type="hidden" class="stock-value" value="0">
</td>
                                                <td width="8%">
                                                    <select class="form-control product_type" name="stocks[0][product_type]">
                                                        @foreach($productType as $type)
                                                            <option value="{{ $type->id }}">{{ $type->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </td>
                                                <td width="8%" style="text-align: right !important; padding-right: 16px;">
                                                    <input type="text" class="form-control quantity" name="stocks[0][quantity]" value="0" required style="text-align: right !important;">
                                                </td>
                                                <td width="8%" style="text-align: right !important; padding-right: 16px;">
                                                    <input type="text" class="form-control rate" name="stocks[0][rate]" value="0" required style="text-align: right !important;">
                                                </td>
                                                <td width="8%" style="text-align: right !important; padding-right: 16px;">
                                                    <input type="text" class="form-control tax_amt" name="stocks[0][tax]" value="0" required readonly style="text-align: right !important;">
                                                </td>
                                                <td width="8%" style="text-align: right !important; padding-right: 16px;">
                                                    <input type="hidden" class="form-control taxable" name="stocks[0][taxable]" value="0">
                                                    <input type="text" class="form-control amount" name="stocks[0][total]" value="0" required readonly style="text-align: right !important;">
                                                </td>
                                                <td width="8%">
                                                    <button type="button" class="btn btn-info deferred-revenue-btn">Accrual</button>
                                                    <button type="button" class="btn btn-danger btn-small remove-row">&times;</button>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                    <button type="button" id="add-row" class="btn btn-primary mt-3">Add Row</button>
                                </div>
                            </div>
                        </div>

                        <!-- Deferred Revenue Accrual Section -->
                        <div class="card mt-4" id="deferredRevenueSection" style="display: none;">
                            <div class="card-header">
                                <h5>Deferred Revenue Schedule</h5>
                            </div>
                            <div class="card-body">
                                <table class="table table-bordered" id="deferredRevenueTable">
                                    <thead>
                                        <tr>
                                            <th>S No</th>
                                            <th>Date</th>
                                            <th>Product</th>
                                            <th>Product Type</th>
                                            <th>Amount</th>
                                            <th>Narration</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                    <tfoot>
                                        <tr>
                                            <th colspan="4" class="text-end">Total Revenue to Recognize</th>
                                            <th id="deferredRevenueTotal">0.00</th>
                                            <th></th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>

                        <!-- Summary Section -->
                        <div class="card mt-4">
                            <div class="card-body">
                                <!-- Compact Summary Bar -->
                                <div class="invoice-summary-bar">
                                    <div class="summary-item">
                                        <label for="total">Total</label>
                                        <input type="text" class="form-control" id="total" name="total" readonly>
                                    </div>
                                    <div class="summary-item">
                                        <label for="discount_type">Discount Type</label>
                                        <select class="form-control" name="discount_type" id="discount_type">
                                            <option value="1" @selected(old('discount_type', 1) == 1)>Percentage</option>
                                            <option value="0" @selected(old('discount_type', 1) == 0)>Amount</option>
                                        </select>
                                    </div>
                                    <div class="summary-item">
                                        <label for="discount">Discount Value</label>
                                        <input type="number" class="form-control" id="discount" name="discount" step="any" min="0" value="{{ old('discount') }}">
                                        <small id="discount_cap_hint" class="field-hint text-muted" style="display:none;">Capped at 15% for employees</small>
                                    </div>
                                    <div class="summary-item">
                                        <label for="sub_total">Sub Total</label>
                                        <input type="text" class="form-control" id="sub_total" name="sub_total" readonly>
                                    </div>
                                    <div class="summary-item">
                                        <label for="total_tax">Total Vat</label>
                                        <input type="text" class="form-control" id="total_tax" name="total_tax" readonly>
                                    </div>
                                    <div class="summary-item">
                                        <label for="round_off">Round Off</label>
                                        <input type="text" class="form-control" id="round_off" name="round_off" value="{{ old('round_off') }}">
                                    </div>
                                    <div class="summary-item grand-total-item">
                                        <label for="grand_total">Grand Total</label>
                                        <input type="text" class="form-control" id="grand_total" name="grand_total" readonly>
                                    </div>
                                </div>

                                <!-- Bottom fields -->
                                <div class="row">
                                    <div class="col-md-12 mb-3">
                                        <label for="narration">Narration:</label>
                                        <input type="text" class="form-control" id="narration" name="narration" value="{{ old('narration') }}">
                                    </div>
                                </div>

                                <!-- Collection Section - shown for both Customer and Employee
                                     sales. For an employee sale, Cash/Card posts to the employee's
                                     outstanding ledger as already settled; Credit is recovered via
                                     payroll deduction instead (see PosSalesController@store). -->
                                <div class="row" id="collection_section">
                                    {{-- ✅ NEW (2026-10-13): Scrap sale - credit customer sale of
                                         inventory at a loss. Sent for approval; on approval it posts
                                         Dr Inventory Write-off / Cr Inventory and
                                         Dr Customer / Cr Scrap Sales (+ VAT). --}}
                                    <div class="col-12 mb-3" id="scrap_sale_wrapper">
                                        <label class="scrap-toggle-card" for="scrap_sale">
                                            <span class="scrap-toggle-text">
                                                <span class="scrap-toggle-title">Scrap sale</span>
                                                <span class="scrap-toggle-desc">Sell stock below cost. Saved as a credit sale and posted only after management approval.</span>
                                            </span>
                                            <span class="scrap-switch">
                                                <input type="checkbox" id="scrap_sale" name="scrap_sale" value="1" role="switch" @checked(old('scrap_sale'))>
                                                <span class="scrap-slider" aria-hidden="true"></span>
                                            </span>
                                        </label>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label for="cash_card">Payment Mode:</label>
                                        <select class="form-control" name="cash_card" id="cash_card" required>
                                            <option value="" @selected(old('cash_card') == '')>-- Select Payment Mode --</option>
                                            <option value="Cash" @selected(old('cash_card') == 'Cash')>Cash</option>
                                            <option value="Card" @selected(old('cash_card') == 'Card')>Card</option>
                                            <option value="Credit" @selected(old('cash_card') == 'Credit')>Credit</option>
                                        </select>
                                    </div>


                                    <div class="col-md-6 mb-3" id="bank_calculation" style="display:{{ old('cash_card') == 'Card' ? 'block' : 'none' }}">
                                        <div class="row">
                                            <!-- ✅ Bank Charge hidden from the cashier — no longer collected
                                                 from the customer (business decision). Still computed by JS
                                                 and submitted with the form: it feeds
                                                 CardReconciliation.commission_amount internally for later
                                                 card reconciliation, it's just not customer-facing anymore. -->
                                            <input type="hidden" id="bank_charge" name="bank_charge" value="0">
                                            <div class="col-md-6 mb-3" id="payment_channel_wrapper" style="display:{{ old('cash_card') == 'Card' ? 'block' : 'none' }}">
                                                <label for="payment_channel_id" class="required">Payment Channel:</label>
                                                <select class="form-control" id="payment_channel_id" name="payment_channel_id">
                                                    <option value="">-- Select Payment Channel --</option>
                                                    @foreach($paymentChannels as $channel)
                                                        <option value="{{ $channel->id }}" @selected(old('payment_channel_id') == $channel->id)>
                                                            {{ $channel->channel_name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label for="bank_reference" id="bank_reference_label">Bank Reference:</label>
                                                <input type="text" class="form-control" id="bank_reference" name="bank_reference" value="{{ old('bank_reference') }}">
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-md-3 mb-3">
                                        <label for="amount_paid">Amount Paid:</label>
                                        <input type="text" class="form-control" id="amount_paid" name="amount_paid" readonly>
                                    </div>
                                </div>

                                <!-- Submit Button -->
                                <div class="text-end mt-4">
                                   <button type="submit" class="btn btn-primary" id="submitBtn">
    Submit <i class="fas fa-save"></i>
</button>
                                </div>
                            </div>
                        </div>
                    </form>

                    <!-- Copy from Previous Invoice Modal -->
                    <div class="modal fade" id="copyInvoiceModal" tabindex="-1" aria-labelledby="copyInvoiceModalLabel" aria-hidden="true">
                        <div class="modal-dialog modal-lg modal-dialog-centered">
                            <div class="modal-content" style="border-radius:10px; overflow:hidden; border:none;">
                                <div class="modal-header" style="background:#4b3fd6; color:#fff; border-bottom:none;">
                                    <h5 class="modal-title" id="copyInvoiceModalLabel" style="display:flex; align-items:center; gap:8px;">
                                        <i class="mdi mdi-content-copy"></i> Copy from Previous Invoice
                                    </h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body pt-4 pb-4">
                                    <div class="row align-items-end">
                                        <div class="col-md-5">
                                            <label style="font-weight:600;">
                                                <span style="display:inline-flex; align-items:center; justify-content:center; width:20px; height:20px; border-radius:50%; background:#6c757d; color:#fff; font-size:11px; margin-right:6px;">1</span>
                                                Select Customer
                                            </label>
                                            <select class="form-control" id="copy_customer_id" style="width:100%;">
                                                <option value="">-- Select Customer --</option>
                                                @foreach($customer as $custom)
                                                    <option value="{{$custom->id}}">{{$custom->name}}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-5">
                                            <label style="font-weight:600;">
                                                <span style="display:inline-flex; align-items:center; justify-content:center; width:20px; height:20px; border-radius:50%; background:#6c757d; color:#fff; font-size:11px; margin-right:6px;">2</span>
                                                Select Invoice
                                            </label>
                                            <select class="form-control" id="copy_invoice_id" style="width:100%;" disabled>
                                                <option value="">-- Select customer first --</option>
                                            </select>
                                        </div>
                                        <div class="col-md-2">
                                            <button type="button" class="btn btn-success w-100" id="copy_invoice_btn" disabled>
                                                <i class="mdi mdi-content-copy"></i> Copy
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@include('partials.discount-hint')   {{-- (2026-11-20) live "10% of 253.75 = 25.38" under the discount box --}}
@endsection

@section('script')
<script>
// (2026-12-12) a line at rate 0 whose Type expects revenue (Normal) cannot be approved or posted: stop before saving,
// ahead of every other submit handler (capture on window). The server checks the same.
(function () {
  const revenueTypes = @json(\Illuminate\Support\Facades\DB::table('product_type')->where(fn ($q) => $q->where('cogs_applicable', 1)->orWhereNull('cogs_applicable'))->pluck('id')->map(fn ($v) => (string) $v));
  window.addEventListener('submit', function (e) {
    const form = e.target;
    if (!form || form.id !== 'posSalesForm') return;
    let bad = null;
    form.querySelectorAll('#stocks-container tr').forEach(function (tr) {
      if (bad) return;
      const q = parseFloat(String(tr.querySelector('.quantity')?.value || '0').replace(/,/g, '')) || 0;
      const r = parseFloat(String(tr.querySelector('.rate')?.value || '0').replace(/,/g, '')) || 0;
      const t = tr.querySelector('.product_type');
      if (!t || q <= 0 || q * r > 0 || !revenueTypes.includes(String(t.value))) return;
      bad = { tr, type: t.options[t.selectedIndex]?.text || 'Normal', name: (tr.querySelector('.product_id option:checked, select[name*="[product_id]"] option:checked')?.text || 'An item').trim() };
    });
    if (!bad) return;
    e.preventDefault();
    e.stopImmediatePropagation();
    alert(bad.name + ': the rate is 0 but its Type is ' + bad.type + '.\n\nFor a free item choose Type FOC or Sample; otherwise enter the rate.');
    bad.tr.querySelector('.product_type')?.focus();
  }, true);
})();
</script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    const stockCheckEnabled = @json($stockCheckEnabled === 'yes');

    // The store's real currency precision (2 for AED, but 3 for some Gulf
    // currencies e.g. KWD/BHD/OMR) - see PosSalesController@create. Every
    // total/discount/tax/round-off figure below must round to THIS many
    // decimals, not a hardcoded 2, because the backend
    // (validatePosSalesAccountingPosting) recomputes the same figures at
    // this store's actual precision and rejects the save if they don't
    // match to the last digit.
    const currencyDecimals = @json((int) ($currencyDecimals ?? 2));

    // .toFixed() rounds via floating-point binary representation, which
    // gets values like 9.975 wrong (rounds DOWN to "9.97" instead of
    // "9.98", because 9.975 isn't exactly representable as a double) -
    // the classic JS toFixed() bug. roundTo() corrects for that using the
    // string-exponent trick before rounding, matching PHP's round()
    // (round-half-away-from-zero) which is what the backend uses.
    // ✅ FIX (2026-10-13): the string-exponent trick returned NaN for tiny
    // values JS prints in exponent form (e.g. 5.6e-17 -> "5.6e-17e2"), which
    // floating-point residuals produce. Same PHP round() result, no strings.
    function roundTo(value, decimals) {
        const num = Number(value);
        if (!isFinite(num)) return 0;
        const f = Math.pow(10, decimals);
        const x = Number((Math.abs(num) * f).toPrecision(15));
        return (num < 0 ? -1 : 1) * Math.round(x) / f;
    }
</script>

<script>
    document.getElementById('discount').addEventListener('input', function (e) {
        if (parseFloat(this.value) < 0) {
            this.value = 0;
        }
    });
    
    // Update the cash_card change event
    document.getElementById('cash_card').addEventListener('change', function() {
        const bankSection = document.getElementById('bank_calculation');
        const bankChargeField = document.getElementById('bank_charge');
        const paymentChannelWrapper = document.getElementById('payment_channel_wrapper');
        const paymentChannelSelect = $('#payment_channel_id');
        const grandTotal = parseFloat($('#grand_total').val()) || 0;

        if (!this.value) {
            bankSection.style.display = 'none';
            paymentChannelWrapper.style.display = 'none';
            bankChargeField.value = '0';
            $('#amount_paid').val('');
            return;
        }

        if (this.value === 'Card') {
            bankSection.style.display = 'block';
            paymentChannelWrapper.style.display = 'block';
            // ✅ FIX: removed bank charge calculation — not collected from
            // the customer (business decision), and card-reconciliation
            // uses its own manually-entered commission_amount at settlement
            // time regardless of this estimate, so there's nothing to
            // meaningfully compute here anymore.
            bankChargeField.value = '0';
            paymentChannelSelect.prop('required', true);
        } else {
            bankSection.style.display = 'none';
            paymentChannelWrapper.style.display = 'none';
            bankChargeField.value = '0';
            paymentChannelSelect.prop('required', false);
        }

        if (this.value === 'Credit') {
            $('#amount_paid').val('0');
        } else {
            $('#amount_paid').val(roundTo(grandTotal, currencyDecimals).toFixed(currencyDecimals));
        }
    });

    // Add form validation for Card payment
    $('form').on('submit', function(e) {
        const cashCard = $('#cash_card').val();
        const paymentChannel = $('#payment_channel_id').val();

        if (cashCard === 'Card' && !paymentChannel) {
            e.preventDefault();
            Swal.fire({
                icon: 'error',
                title: 'Validation Error',
                text: 'Please select a payment channel for card payment.',
                confirmButtonColor: '#3085d6'
            });
            $('#payment_channel_id').focus();
            return false;
        }
    });
    
    // Update bank charge when payment channel changes
    $('#payment_channel_id').on('change', function() {
        const channelId = $(this).val();
        const cashCard = $('#cash_card').val();
        if (cashCard === 'Card') {
            const grandTotal = parseFloat($('#grand_total').val()) || 0;
            // ✅ FIX: removed bank charge calculation — see cash_card handler
            // above for the full explanation.
            $('#bank_charge').val('0');
            $('#amount_paid').val(roundTo(grandTotal, currencyDecimals).toFixed(currencyDecimals));
        }
    });
</script>

<script>
// (2026-11-22) Product list kept in the page and refreshed from pos-sales/products when the visitor comes back
// to this tab (e.g. after adding / editing a product in another tab), or with the refresh button. New rows use
// the latest list; rows already filled keep their product and get its latest name / VAT % / type.
@php
    $posProductsJs = $products->map(function ($p) {
        return [
            'id' => $p->id, 'name' => $p->name, 'type' => $p->product_type, 'accrual' => $p->LibilityAccount->name ?? '',
            'inventory' => (int) ($p->inventory_required ?? 0), 'accrual_id' => $p->liability_gl_id ?? '',
            'asset_type' => $p->asset_type, 'tax' => $p->tax_percentage ?? 0,
        ];
    })->values();
@endphp
window.POS_PRODUCTS = @json($posProductsJs);
function posEsc(v) { return String(v == null ? '' : v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }
function posProductOptionsHtml() {
    return '<option value="">-- Select Product --</option>' + window.POS_PRODUCTS.map(function (p) {
        return '<option value="' + posEsc(p.id) + '" data-type="' + posEsc(p.type) + '" data-accrual="' + posEsc(p.accrual)
            + '" data-inventory="' + posEsc(p.inventory) + '" data-accrual-id="' + posEsc(p.accrual_id)
            + '" data-asset-type="' + posEsc(p.asset_type) + '" data-tax="' + posEsc(p.tax) + '">' + posEsc(p.name) + '</option>';
    }).join('');
}
var posProductsLoading = false, posProductsLoadedAt = Date.now();
function posRefreshProducts(manual) {
    if (posProductsLoading) return;
    if (!manual && Date.now() - posProductsLoadedAt < 15000) return;   // not more than every 15 s on tab switches
    posProductsLoading = true;
    var $btn = $('#posProductsRefresh').prop('disabled', true);
    $('#posProductsMsg').removeClass('text-danger').text(manual ? 'Refreshing…' : '');
    $.ajax({ url: @json(route('pos-sales.products')), dataType: 'json', cache: false })
        .done(function (res) {
            if (!res || !res.success) {
                $('#posProductsMsg').addClass('text-danger').text('Product list not refreshed: ' + ((res && res.message) || 'unexpected reply'));
                return;
            }
            var before = window.POS_PRODUCTS.length;
            window.POS_PRODUCTS = res.products;
            posProductsLoadedAt = Date.now();
            var byId = {}; res.products.forEach(function (p) { byId[String(p.id)] = p; });
            $('#stocks-container .product-select').each(function () {
                var $sel = $(this), val = $sel.val();
                $sel.html(posProductOptionsHtml());
                if (val) {
                    if (!byId[String(val)]) {   // product deleted meanwhile: keep it in this row so the row is not lost
                        $sel.append($('<option>', { value: val, text: '(no longer available) #' + val }));
                    }
                    $sel.val(val);   // no change event: the row keeps its unit, rate and quantity
                }
                $sel.trigger('change.select2');
            });
            var added = res.products.length - before;
            $('#posProductsMsg').text('Product list updated ' + new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })
                + (added > 0 ? ' · ' + added + ' new' : ''));
        })
        .fail(function (xhr) {
            var m = (xhr.responseJSON && xhr.responseJSON.message) || ('HTTP ' + xhr.status);
            $('#posProductsMsg').addClass('text-danger').text('Product list not refreshed: ' + m);
            console.error('pos-sales/products', xhr.status, xhr.responseText);
        })
        .always(function () { posProductsLoading = false; $btn.prop('disabled', false); });
}
document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'visible') posRefreshProducts(false); });
window.addEventListener('focus', function () { posRefreshProducts(false); });

$(document).ready(function () {
    $(document).on('click', '#posProductsRefresh', function () { posRefreshProducts(true); });
    // Initialize Select2 for existing product dropdowns
    $('.product-select').select2({
        placeholder: '-- Select Product --',
        allowClear: true
    });

    let rowIdx = 1;

    // Function to get stock for a product
function validateRowStock(row) {
    let qty = parseFloat(row.find('.quantity').val()) || 0;
    let stock = parseFloat(row.find('.stock-value').val()) || 0;

    let inventoryRequired =
        parseInt(row.find('.product-select option:selected').data('inventory')) || 0;

    row.find('.stock-warning').remove();
    row.find('.quantity').removeClass('is-invalid');

    // Only validate inventory products
    if (inventoryRequired == 1 && qty > 0) {

        if (qty > stock && stock > 0) {

            row.find('.quantity').addClass('is-invalid');

            row.find('.quantity').after(`
                <small class="stock-warning text-danger d-block">
                    ⚠️ Stock only ${stock}
                </small>
            `);

            updateSubmitButton();
            return false;

        } else if (stock <= 0) {

            row.find('.quantity').addClass('is-invalid');

            row.find('.quantity').after(`
                <small class="stock-warning text-danger d-block">
                    ⚠️ Out of stock
                </small>
            `);

            updateSubmitButton();
            return false;
        }
    }

    updateSubmitButton();
    return true;
}

// Function to update submit button state
function updateSubmitButton() {

    let hasInvalid = false;

    $('#stocks-container tr').each(function() {

        let row = $(this);

        let qty =
            parseFloat(row.find('.quantity').val()) || 0;

        let stock =
            parseFloat(row.find('.stock-value').val()) || 0;

        let inventoryRequired =
            parseInt(
                row.find('.product-select option:selected')
                    .data('inventory')
            ) || 0;

        // Validate ONLY inventory items
        if (inventoryRequired == 1) {

            if (qty > stock || stock <= 0 && qty > 0) {

                hasInvalid = true;
            }
        }
    });

    if (hasInvalid) {

        $('#submitBtn')
            .prop('disabled', true)
            .removeClass('btn-primary')
            .addClass('btn-danger')
            .html('Stock Out');

    } else {

        $('#submitBtn')
            .prop('disabled', false)
            .removeClass('btn-danger')
            .addClass('btn-primary')
            .html('Submit <i class="fas fa-save"></i>');
    }
}

// Function to get stock for a product
function getProductStock(productId, warehouseId, unitId, row, showAlert = false) {
    if (!productId || !warehouseId || !unitId) {
        row.find('.stock-display').text('0').removeClass().addClass('stock-display badge bg-secondary');
        row.find('.stock-value').val(0);
        updateSubmitButton();
        return;
    }
    
    row.find('.stock-display').text('Loading...').removeClass().addClass('stock-display badge bg-info');
    
    $.ajax({
        url: '{{ route("pos.get-product-stock") }}',
        type: 'GET',
        data: {
            product_id: productId,
            warehouse_id: warehouseId,
            unit_id: unitId
        },
        success: function(response) {
            if (response.success) {
                let stock = response.stock;
                let stockDisplay = row.find('.stock-display');
                let stockInput = row.find('.stock-value');
                
                stockDisplay.text(stock);
                stockInput.val(stock);
                
                stockDisplay.removeClass('bg-secondary bg-info bg-success bg-warning bg-danger');
                
                if (stock <= 0) {
                    stockDisplay.addClass('bg-danger');
                    stockDisplay.text('Out');
                    if (showAlert) {
                        showStockAlert('danger', `Product is out of stock!`);
                    }
                } else if (stock < 5) {
                    stockDisplay.addClass('bg-warning');
                    stockDisplay.css('color', '#000');
                    if (showAlert) {
                        showStockAlert('warning', `Low stock alert! Only ${stock} units available.`);
                    }
                } else if (stock < 10) {
                    stockDisplay.addClass('bg-info');
                } else {
                    stockDisplay.addClass('bg-success');
                }
                
                // Validate quantity against stock
                validateRowStock(row);
            }
        },
        error: function(xhr) {
            console.error('Stock fetch error:', xhr);
            row.find('.stock-display').text('Error').removeClass().addClass('stock-display badge bg-danger');
            if (showAlert) {
                showStockAlert('danger', 'Failed to fetch stock information.');
            }
        }
    });
}

// Function to show stock alerts
function showStockAlert(type, message) {
    $('.insufficient-stock-alert').remove();
    
    let alertClass = type === 'danger' ? 'alert-danger' : 'alert-warning';
    let icon = type === 'danger' ? '❌' : '⚠️';
    
    let alertHtml = `
        <div class="alert ${alertClass} alert-dismissible fade show insufficient-stock-alert" role="alert" style="position: fixed; top: 20px; right: 20px; z-index: 9999; min-width: 300px; animation: slideIn 0.3s ease-out;">
            <strong>${icon} Stock Alert!</strong> ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    `;
    
    $('body').append(alertHtml);
    
    setTimeout(function() {
        $('.insufficient-stock-alert').fadeOut('slow', function() {
            $(this).remove();
        });
    }, 5000);
}
    
    // Function to show quantity warning
    function showQuantityWarning(row, requested, available) {
        let warningSpan = row.find('.stock-warning');
        if (warningSpan.length === 0) {
            row.find('.quantity').after(`<small class="stock-warning text-danger d-block">⚠️ Stock only ${available}</small>`);
        } else {
            warningSpan.html(`⚠️ Stock only ${available}`);
        }
    }
    
    // Function to hide quantity warning
    function hideQuantityWarning(row) {
        row.find('.stock-warning').remove();
    }

    // Function to add a new row
   // Function to add a new row
function addNewRow() {
    const newRow = `
        <tr>
            <td width="36%">
                <div class="d-flex align-items-center" style="gap: 6px;">
                    <button type="button" class="btn btn-success btn-sm add-product-btn" style="flex: 0 0 auto;">+</button>
                    <div style="flex: 1 1 auto; min-width: 0;">
                        <select name="stocks[${rowIdx}][product_id]" class="form-control product-select" required>
                            ${posProductOptionsHtml()}
                        </select>
                    </div>
                </div>
                <input type="text" class="form-control product-description mt-1" name="stocks[${rowIdx}][description]" placeholder="Description" style="display: none;">
            </td>
            <td width="9%">
                <select name="stocks[${rowIdx}][unit_id]" class="form-control unit-select" required>
                    <option value="">Unit</option>
                </select>
            </td>
            <td width="7%">
                <span class="stock-display badge bg-secondary" style="font-size:12px;padding:5px 10px; display:none;">0</span>
                <input type="hidden" class="stock-value" value="0">
            </td>
            <td width="8%">
                <select class="form-control product_type" name="stocks[${rowIdx}][product_type]">
                    @foreach($productType as $type)
                        <option value="{{ $type->id }}">{{ $type->name }}</option>
                    @endforeach
                </select>
            </td>
            <td width="8%" style="text-align: right !important; padding-right: 16px;">
                <input type="text" class="form-control quantity" name="stocks[${rowIdx}][quantity]" value="0" required style="text-align: right !important;">
            </td>
            <td width="8%" style="text-align: right !important; padding-right: 16px;">
                <input type="text" class="form-control rate" name="stocks[${rowIdx}][rate]" value="0" required style="text-align: right !important;">
            </td>
            <td width="8%" style="text-align: right !important; padding-right: 16px;">
                <input type="text" class="form-control tax_amt" name="stocks[${rowIdx}][tax]" value="0" required readonly style="text-align: right !important;">
            </td>
            <td width="8%" style="text-align: right !important; padding-right: 16px;">
                <input type="hidden" class="form-control taxable" name="stocks[${rowIdx}][taxable]" value="0">
                <input type="text" class="form-control amount" name="stocks[${rowIdx}][total]" value="0" readonly style="text-align: right !important;">
            </td>
            <td width="8%">
                <button type="button" class="btn btn-info deferred-revenue-btn">Accrual</button>
                <button type="button" class="btn btn-danger btn-small remove-row">&times;</button>
            </td>
        </tr>`;

    $('#stocks-container').append(newRow);

    // Reinitialize Select2 for the new dropdown
    const newSelect = $(`#stocks-container tr:last-child .product-select`);
    newSelect.select2({
        placeholder: '-- Select Product --',
        allowClear: true
    });

    // Store the row index for this row
    const currentRowIdx = rowIdx;
    
    // After adding the row, trigger a change event on the product select if it has a value
    // But since it's empty by default, we don't need to fetch stock immediately
    // However, we should ensure the stock display is visible when a product is selected

    rowIdx++;
}

    // addNewRow (and rowIdx via closure) are declared inside this ready
    // callback, so they were never reachable from the separate "restore
    // cart after a failed submission" ready callback further down the
    // page - calling addNewRow() there threw a silent ReferenceError right
    // after the table had already been cleared, leaving it permanently
    // empty. Exposing them here (still closing over the real rowIdx)
    // makes them callable from that other scope too.
    window.addNewRow = addNewRow;
    window.resetRowIdx = function() { rowIdx = 0; };

    // Event binding for adding a new row
    $('#add-row').on('click', addNewRow);

    // Toggle the per-line description field. Delegated on the container
    // (not bound directly to .add-product-btn) so it also works for rows
    // added later by addNewRow() - a direct .on('click') here would only
    // ever see the static first row.
    $('#stocks-container').on('click', '.add-product-btn', function() {
        $(this).closest('td').find('.product-description').toggle();
    });

    // Remove row
    $('#stocks-container').on('click', '.remove-row', function () {
        $(this).closest('tr').remove();
        calculateTotal();
    });

    // Load units based on selected product
 // Load units based on selected product
$('#stocks-container').on('change', '.product-select', function () {
    const productId = $(this).val();
    const row = $(this).closest('tr');
    const warehouseId = $('#warehouse_id').val();

    let inventoryRequired =
        parseInt($(this).find('option:selected').data('inventory')) || 0;

    // Reset unit dropdown
    row.find('.unit-select').html('<option value="">Unit</option>');

    // RESET AND SHOW STOCK DISPLAY
    const stockDisplay = row.find('.stock-display');
    stockDisplay.show(); // Make sure it's visible
    
    if (inventoryRequired == 0) {
        // Non inventory item
        stockDisplay
            .text('-')
            .removeClass()
            .addClass('stock-display badge bg-secondary');

        row.find('.stock-value').val(999999);

        // Remove validations
        row.find('.quantity').removeClass('is-invalid');
        row.find('.stock-warning').remove();

        // Enable submit button
        $('#submitBtn')
            .prop('disabled', false)
            .removeClass('btn-danger')
            .addClass('btn-primary')
            .html('Submit <i class="fas fa-save"></i>');

    } else {
        // Inventory item
        stockDisplay
            .text('0')
            .removeClass()
            .addClass('stock-display badge bg-secondary');

        row.find('.stock-value').val(0);
    }

    // LOAD UNITS
    if (productId) {
        $.ajax({
            url: `{{ route('get-units', ':productId') }}`
                .replace(':productId', productId),
            type: 'GET',
            success: function (response) {
                if (response.units && response.units.length > 0) {
                    response.units.forEach(function (unit) {
                        row.find('.unit-select').append(
                            `<option value="${unit.id}">
                                ${unit.name}
                            </option>`
                        );
                    });
                }

                // Auto fetch stock if inventory item
                if (inventoryRequired == 1) {
                    const unitId = row.find('.unit-select option:first').val();
                    if (unitId && warehouseId) {
                        row.find('.unit-select').val(unitId);
                        getProductStock(
                            productId,
                            warehouseId,
                            unitId,
                            row,
                            true
                        );
                    }
                }
            },
            error: function () {
                alert('Failed to load units.');
            }
        });
    }

    // Final button update
    updateSubmitButton();
});
    // Load stock when unit is selected
   $('#stocks-container').on('change', '.unit-select', function () {

    const row = $(this).closest('tr');

    const productId = row.find('.product-select').val();
    const unitId = $(this).val();
    const warehouseId = $('#warehouse_id').val();

    let inventoryRequired =
        parseInt(
            row.find('.product-select option:selected')
                .data('inventory')
        ) || 0;

    // NON INVENTORY PRODUCT
    if (inventoryRequired == 0) {

        row.find('.stock-display')
            .text('-')
            .show()
            .removeClass()
            .addClass('stock-display badge bg-secondary');

        row.find('.stock-value').val(999999);

        return;
    }

    // INVENTORY PRODUCT
    if (productId && unitId && warehouseId) {

        getProductStock(
            productId,
            warehouseId,
            unitId,
            row,
            true
        );
    }
});
    
    // Load stock when warehouse changes
 $('#warehouse_id').on('change', function() {

    const warehouseId = $(this).val();

    $('#stocks-container tr').each(function() {

        const row = $(this);

        const productId = row.find('.product-select').val();
        const unitId = row.find('.unit-select').val();

        let inventoryRequired =
            parseInt(
                row.find('.product-select option:selected')
                    .data('inventory')
            ) || 0;

        // Skip non inventory products
        if (inventoryRequired == 0) {

            row.find('.stock-display')
                .text('-')
                .show()
                .removeClass()
                .addClass('stock-display badge bg-secondary');

            row.find('.stock-value').val(999999);

            return;
        }

        if (productId && unitId && warehouseId) {

            getProductStock(
                productId,
                warehouseId,
                unitId,
                row,
                true
            );
        }
    });
});
    
    // Validate quantity against stock on input
$(document).on('keyup change', '.quantity', function() {
    const row = $(this).closest('tr');
    const quantity = parseFloat($(this).val()) || 0;
    const availableStock = parseFloat(row.find('.stock-value').val()) || 0;
    const productName = row.find('.product-select option:selected').text();
  const inventoryRequired =
    parseInt(row.find('.product-select option:selected').data('inventory')) || 0;
    
    // Validate stock for physical products
   if (inventoryRequired == 1 && quantity > 0) {
        if (quantity > availableStock && availableStock > 0) {
            $(this).addClass('is-invalid');
            showQuantityWarning(row, quantity, availableStock);
            showStockAlert('danger', `"${productName}" - Insufficient stock! Requested: ${quantity}, Available: ${availableStock}`);
        } else if (availableStock <= 0 && quantity > 0) {
            $(this).addClass('is-invalid');
            showQuantityWarning(row, quantity, availableStock);
            showStockAlert('danger', `"${productName}" - Product is out of stock!`);
        } else {
            $(this).removeClass('is-invalid');
            hideQuantityWarning(row);
        }
    } else {
        $(this).removeClass('is-invalid');
        hideQuantityWarning(row);
    }
    
    // Validate and update button
    validateRowStock(row);
    
    calculateRowTotal(row);
    calculateTotal();
});

    // Calculate row total
   function calculateRowTotal(row) {

    const quantity = parseFloat(row.find('.quantity').val()) || 0;

    let inventoryRequired =
        parseInt(row.find('.product-select option:selected').data('inventory')) || 0;

    let rate = 0;

    if (inventoryRequired == 1) {
        rate = parseFloat(row.find('.rate').val()) || 0;
    } else {
        rate = parseFloat(row.find('.rate').val()) || 0;
    }

    // ✅ FIX: was a hardcoded flat 5% applied to every product regardless
    // of its actual configured tax rate. The backend (PosSalesController@store)
    // authoritatively validates each line's tax against
    // Product::tax_percentage and rejects the whole sale if they don't
    // match ("VAT mismatch detected") — so any product with a 0% or
    // otherwise non-5% rate (e.g. exempt/zero-rated items) was being
    // over/under-charged here and then bounced by that validation.
    // Now reads the same per-product rate the backend checks against.
    const productTaxPercent = parseFloat(row.find('.product-select option:selected').data('tax')) || 0;

    var vat = $('#vat_toggle').val();

    let taxRate = (vat == 1) ? (productTaxPercent / 100) : 0;

    // Same as the server's line check: VAT = round(round(qty x rate) x product rate)
    const rowAmount = roundTo(quantity * rate, currencyDecimals);
    const taxable = rowAmount;
    const taxAmount = roundTo(rowAmount * taxRate, currencyDecimals);

    row.find('.tax_amt').val(roundTo(taxAmount, currencyDecimals).toFixed(currencyDecimals));
    row.find('.taxable').val(roundTo(taxable, currencyDecimals).toFixed(currencyDecimals));
    row.find('.amount').val(roundTo(rowAmount + taxAmount, currencyDecimals).toFixed(currencyDecimals));
}

    // Event for recalculating total amounts and tax
    $(document).on('keyup change', '.rate, .quantity', function () {
        const $row = $(this).closest('tr');
        calculateRowTotal($row);
        calculateTotal();

        // If this row already has an accrual schedule set up, the amount
        // it was based on just changed - that schedule is now stale/wrong.
        // Remove it and visually flag the Accrual button so the user is
        // forced to regenerate it against the new (correct) amount.
        const productId = $row.find('.product-select').val();
        if (productId) {
            let existing = [];
            try {
                existing = JSON.parse($('#deferred_revenue_data').val() || '[]');
                if (!Array.isArray(existing)) existing = [];
            } catch (e) {
                existing = [];
            }
            const hadSchedule = existing.some(item => String(item.product_id) === String(productId));
            if (hadSchedule) {
                removeDeferredRevenueEntriesForProduct(productId);
                $row.find('.deferred-revenue-btn')
                    .removeClass('btn-info').addClass('btn-warning')
                    .text('Accrual (update needed)');
            }
        }
    });
    
    $(document).on('change', '.product_type', function () {
        const $row = $(this).closest('tr');
        calculateRowTotal($row);
        calculateTotal();
    });
    
    // NOTE: manual .tax_amt editing has been intentionally removed - VAT
    // is not allowed to be overridden per line. .tax_amt is now readonly
    // and always derived from rate * quantity * taxRate in
    // calculateRowTotal(), same as .taxable and .amount.
    
    // Validate all stock before form submission
  $('form').on('submit', function(e) {
    let hasInsufficientStock = false;
    let insufficientProducts = [];
    
    $('#stocks-container tr').each(function() {
        const row = $(this);
        const quantity = parseFloat(row.find('.quantity').val()) || 0;
        const availableStock = parseFloat(row.find('.stock-value').val()) || 0;
        const productName = row.find('.product-select option:selected').text();
       const inventoryRequired =
    parseInt(row.find('.product-select option:selected').data('inventory')) || 0;
        
        if (inventoryRequired  == 1 && quantity > 0 && quantity > availableStock) {
            hasInsufficientStock = true;
            insufficientProducts.push(`${productName} (Requested: ${quantity}, Available: ${availableStock})`);
        }
        if (inventoryRequired  == 1 && quantity > 0 && availableStock <= 0) {
            hasInsufficientStock = true;
            insufficientProducts.push(`${productName} (Out of stock!)`);
        }
    });
    
    if (hasInsufficientStock) {
        e.preventDefault();
        Swal.fire({
            icon: 'error',
            title: 'Insufficient Stock',
            html: `The following products have insufficient stock:<br><br>${insufficientProducts.join('<br>')}`,
            confirmButtonColor: '#3085d6'
        });
        return false;
    }
});

    // Warehouse is only mandatory once at least one line item actually
    // needs inventory tracking - same rule the backend enforces
    // ($needsWarehouse in PosSalesController@store). Mirrored here so the
    // user gets an immediate message instead of a round trip to the server.
    $('form').on('submit', function(e) {
        let needsWarehouse = false;

        $('#stocks-container tr').each(function() {
            const row = $(this);
            const quantity = parseFloat(row.find('.quantity').val()) || 0;
            const inventoryRequired =
                parseInt(row.find('.product-select option:selected').data('inventory')) || 0;

            if (quantity > 0 && inventoryRequired == 1) {
                needsWarehouse = true;
            }
        });

        if (needsWarehouse && !$('#warehouse_id').val()) {
            e.preventDefault();
            Swal.fire({
                icon: 'error',
                title: 'Warehouse Required',
                text: 'Please select a warehouse - one or more items on this invoice are inventory-tracked.',
                confirmButtonColor: '#3085d6'
            });
            $('#warehouse_id').focus();
            return false;
        }
    });

    // Calculate overall totals
    function calculateTotal() {
        let total = 0.00;
        let taxAmount = 0.00;
        $('.taxable').each(function () {
            total += parseFloat($(this).val()) || 0;
        });

        $('#total').val(roundTo(total, currencyDecimals).toFixed(currencyDecimals));

        const discountType = parseInt($('[name="discount_type"]').val()) || 0;
        const discount = parseFloat($('#discount').val()) || 0;
        let discountAmt = 0;

        if (discountType === 1) {
            discountAmt = (total * discount) / 100;
        } else {
            discountAmt = discount;
        }

        // Not rounded here on purpose - mirrors the backend, which also
        // keeps discount/sub-total at full precision (LineDiscountAllocator's
        // scaleFactor math) and only rounds at the very end, to
        // currencyDecimals. Rounding this intermediate value early is
        // exactly what caused the "Round Off Mismatch" errors.
        // ✅ FIX (2026-10-13): exactly the server's calculation
        // (LineDiscountAllocator::sync): discount allocated line by line in
        // currency decimals (residual on the largest line), then VAT on the
        // discounted lines at each product's rate, ADDED UNROUNDED and
        // rounded ONCE. Summing per-line rounded VAT gave 10.42 where the
        // server's 10.41 is correct, and zero tolerance rejected the sale.
        const d = currencyDecimals;
        const lines = [];
        $('#stocks-container tr').each(function () {
            const row = $(this);
            if (!row.find('.taxable').length) return;
            const base = roundTo(parseFloat(row.find('.taxable').val()) || 0, d);
            const lineTax = parseFloat(row.find('.tax_amt').val()) || 0;
            const pct = parseFloat(row.find('.product-select option:selected').data('tax')) || 0;
            lines.push({ base: base, rate: lineTax > 0 ? pct : 0 });
        });
        const baseSum = roundTo(lines.reduce(function (a, l) { return a + l.base; }, 0), d);
        const discountRounded = roundTo(discountAmt, d);
        const subTotal = roundTo(baseSum - discountRounded, d);
        let allocSum = 0, largest = -1;
        lines.forEach(function (l, i) {
            l.alloc = baseSum > 0 ? roundTo(l.base * subTotal / baseSum, d) : l.base;
            allocSum += l.alloc;
            if (largest < 0 || l.base > lines[largest].base) largest = i;
        });
        const allocResidual = roundTo(subTotal - allocSum, d);
        if (largest >= 0 && allocResidual !== 0) {
            lines[largest].alloc = roundTo(lines[largest].alloc + allocResidual, d);
        }
        const headerVat = roundTo(lines.reduce(function (a, l) { return a + l.alloc * l.rate / 100; }, 0), d);

        $('#sub_total').val(subTotal.toFixed(d));

        const cashCard = document.getElementById('cash_card').value;
        const bankChargeField = document.getElementById('bank_charge');
        var vat = parseInt($('#vat_toggle').val()) || 0;

        taxAmount = headerVat;

        // ✅ VAT IS CALCULATED AFTER DISCOUNT (business rule, same as
        // GoodsOutController). The per-line .tax_amt values stay PRE-discount
        // on purpose - they are what's saved on each goods_out_detail row and
        // what LineDiscountAllocator scales down afterwards - but the HEADER
        // Total Vat (and so Grand Total) is that pre-discount sum scaled by
        // the same factor the discount scales the taxable base by:
        //   header VAT = Σ line VAT × (subTotal / total)
        // which equals Σ(each line's post-discount taxable × its own rate),
        // so mixed-rate / zero-rated lines are handled correctly. The server
        // (PosSalesController@store) re-derives this same figure from the
        // saved lines and rejects the sale if they differ.
        // (An earlier version removed this scaling so the header would match
        // the old pre-discount server check - that check was changed with this.)

        $('#total_tax').val(roundTo(taxAmount, currencyDecimals).toFixed(currencyDecimals));

        // ✅ FIX: grand_total (and, from it, amount_paid) was being set
        // here from subTotal + taxAmount alone, with round_off folded in
        // only afterwards by the separate applyRoundOff() call below -
        // which updated #grand_total a second time but never touched
        // #amount_paid. So right after editing Discount (or Tax/VAT toggle
        // - anything that runs through calculateTotal()), amount_paid was
        // left stale, out of sync with grand_total by exactly the
        // round-off amount, until something else (e.g. re-touching the
        // Round Off field itself) happened to resync it. Folding round_off
        // in here directly means both fields are always computed from the
        // same final total, in one pass.
        const roundOff = parseFloat($('#round_off').val()) || 0;
        const grandTotal = roundTo(roundTo(subTotal + taxAmount, d) + roundOff, d);

        // ✅ FIX: removed bank charge calculation — see cash_card change
        // handler earlier in this file for the full explanation.
        bankChargeField.value = '0';

        $('#grand_total').val(roundTo(grandTotal, currencyDecimals).toFixed(currencyDecimals));

        if (cashCard === 'Credit') {
            $('#amount_paid').val(0);
        } else {
            $('#amount_paid').val(roundTo(grandTotal, currencyDecimals).toFixed(currencyDecimals));
        }
    }

    // calculateRowTotal and calculateTotal are declared inside this same
    // ready callback closure as addNewRow was - same reachability problem:
    // the restore-after-error script (a separate, later ready callback)
    // calls both of these too, and without exposing them the same way,
    // it hit a second silent ReferenceError right after rows were
    // successfully rebuilt - which is why the totals block (amount,
    // sub total, tax, grand total) still came back empty even once the
    // row-restore itself started working.
    window.calculateRowTotal = calculateRowTotal;
    window.calculateTotal = calculateTotal;

    // Trigger recalculation when the round-off value changes
    $('#round_off').on('keyup change', function () {
        var subTotal = parseFloat($('#sub_total').val()) || 0;
        var taxAmount = parseFloat($('#total_tax').val()) || 0;
        var roundOff = parseFloat($('#round_off').val()) || 0;
        var grandTotal = subTotal + taxAmount;
        var adjustedGrandTotal = grandTotal + roundOff;
        $('#grand_total').val(roundTo(adjustedGrandTotal, currencyDecimals).toFixed(currencyDecimals));

        // ✅ FIX: was setting amount_paid = adjustedGrandTotal
        // unconditionally, even on Credit - where nothing is collected at
        // the counter and amount_paid must stay 0 (same rule calculateTotal()
        // and the cash_card change handler already both follow).
        var cashCard = document.getElementById('cash_card').value;
        if (cashCard === 'Credit') {
            $('#amount_paid').val(0);
        } else {
            $('#amount_paid').val(roundTo(adjustedGrandTotal, currencyDecimals).toFixed(currencyDecimals));
        }
    });

    $('#discount_type').on('change', function() {
        calculateTotal();
    });
    
    $('#discount').on('keyup', function () {
        calculateTotal();
    });

    $('#vat_toggle').on('change', function() {
        calculateTotal();
        $('.rate, .quantity').trigger('change');
    });
    

    // Prevent form submission on Enter key press
    document.querySelector('.form-sample').addEventListener('keydown', function (event) {
        if (event.key === 'Enter' && event.target.tagName !== 'TEXTAREA') {
            event.preventDefault();
        }
    });
});
</script>

<script>
    function updateCardFields() {
        const cashCard = $('#cash_card').val();
        const bankChargeInput = $('#bank_charge');
        const bankReferenceInput = $('#bank_reference');
        const amountPaidInput = $('#amount_paid');
        const grandTotal = parseFloat($('#grand_total').val()) || 0;
        const bankChargePercent = parseFloat(bankChargeInput.val()) || 0;

        if (cashCard === 'Cash') {
            bankChargeInput.prop('disabled', true);
            bankReferenceInput.prop('disabled', true);
            amountPaidInput.val('');
            amountPaidInput.val(roundTo(grandTotal, currencyDecimals).toFixed(currencyDecimals));
        }
        else if (cashCard === 'Credit') {
            bankChargeInput.prop('disabled', true);
            bankReferenceInput.prop('disabled', true);
            amountPaidInput.val('');
            amountPaidInput.val((0).toFixed(currencyDecimals));
        }
        else {
            bankChargeInput.prop('disabled', false);
            bankReferenceInput.prop('disabled', false);
            const chargeAmount = 0;
            amountPaidInput.val(roundTo(grandTotal + chargeAmount, currencyDecimals).toFixed(currencyDecimals));
        }
    }

    $('#cash_card').on('change', updateCardFields);

    $('#bank_charge').on('input', function () {
        if ($('#cash_card').val() === 'Card') {
            updateCardFields();
        }
    });

    $(document).ready(function () {
        updateCardFields();
    });
</script>

<script>
$(document).ready(function() {
    $('#customer_id').select2({
        placeholder: "-- Select Customer --",
        allowClear: true,
        width: '100%'
    });

    $('#employee_id').select2({
        placeholder: "-- Select Employee --",
        allowClear: true,
        width: '100%'
    });
});
</script>

<script>
// ============================================
// COPY FROM PREVIOUS INVOICE
// Two endpoints on PosSalesController:
//   GET pos-sales/by-customer?customer_id=X  -> compact list of that
//     customer's past POS invoices, for the dropdown
//   GET pos-sales/for-copy/{id}              -> full header + line items
//     for the chosen invoice, used to pre-fill this form
// ============================================
$(document).ready(function () {
    // The modal's own Customer/Invoice selects are independent of the main
    // form's #customer_id - a user can copy an old invoice from any
    // customer to seed a new sale for a different one, without touching
    // the form until they hit "Copy". attach to the modal via
    // dropdownParent so select2's popup doesn't get clipped by the
    // modal's overflow.
    $('#copy_customer_id').select2({
        placeholder: "-- Select Customer --",
        allowClear: true,
        width: '100%',
        dropdownParent: $('#copyInvoiceModal')
    });

    $('#copy_invoice_id').select2({
        placeholder: "-- Select customer first --",
        allowClear: true,
        width: '100%',
        dropdownParent: $('#copyInvoiceModal')
    });

    function resetCopyInvoiceDropdown(placeholder) {
        $('#copy_invoice_id').empty()
            .append(new Option(placeholder, '', false, false))
            .prop('disabled', true)
            .trigger('change');
        $('#copy_invoice_btn').prop('disabled', true);
    }

    function loadInvoicesForCopy(customerId) {
        if (!customerId) {
            resetCopyInvoiceDropdown('-- Select customer first --');
            return;
        }

        resetCopyInvoiceDropdown('Loading...');

        $.ajax({
            url: '{{ url("pos-sales/by-customer") }}',
            type: 'GET',
            data: { customer_id: customerId },
            success: function (response) {
                const invoices = (response && response.invoices) || [];
                resetCopyInvoiceDropdown(invoices.length ? '-- Select Invoice --' : '-- No Previous Invoices --');
                $('#copy_invoice_id').prop('disabled', false);
                invoices.forEach(function (inv) {
                    $('#copy_invoice_id').append(new Option(inv.label, inv.id, false, false));
                });
                $('#copy_invoice_id').trigger('change');
            },
            error: function () {
                resetCopyInvoiceDropdown('-- Failed to Load --');
            }
        });
    }

    $('#copy_customer_id').on('change', function () {
        loadInvoicesForCopy($(this).val());
    });

    // Reset both steps every time the modal is (re)opened, so it doesn't
    // silently carry over a stale selection from an earlier visit.
    $('#copyInvoiceModal').on('show.bs.modal', function () {
        $('#copy_customer_id').val(null).trigger('change');
        resetCopyInvoiceDropdown('-- Select customer first --');
    });

    $('#copy_invoice_id').on('change', function () {
        $('#copy_invoice_btn').prop('disabled', !$(this).val());
    });

    $('#copy_invoice_btn').on('click', function () {
        const invoiceId = $('#copy_invoice_id').val();
        if (!invoiceId) return;

        const $btn = $(this);
        $btn.prop('disabled', true).text('Copying...');

        $.ajax({
            url: '{{ url("pos-sales/for-copy") }}/' + invoiceId,
            type: 'GET',
            success: function (data) {
                if (!data || !data.success) {
                    Swal.fire('Error', 'Could not load that invoice.', 'error');
                    return;
                }

                $('#copyInvoiceModal').modal('hide');

                // Header fields. in_date is never touched (locked to today
                // - see the Date field above). sale_to is forced to
                // 'customer' since the modal only ever deals in customer
                // invoices, then customer_id is set to whichever customer
                // this invoice actually belongs to (the backend's own
                // record, not just whatever was picked in step 1 - they'll
                // always match, but this is the authoritative source).
                if ($('#sale_to').val() !== 'customer') {
                    $('#sale_to').val('customer').trigger('change');
                }
                if (data.customer_id) {
                    $('#customer_id').val(data.customer_id).trigger('change');
                }
                if (data.warehouse_id) {
                    $('#warehouse_id').val(data.warehouse_id).trigger('change');
                }
                // NOTE: compare numerically, not by JS truthiness - the
                // string "0" is truthy in JS, so `data.vat_toggle ? ... `
                // would wrongly treat a No-VAT invoice as VAT-on.
                $('#vat_toggle').val(parseInt(data.vat_toggle) === 1 ? '1' : '0');
                $('#narration').val(data.narration || '');
                $('#discount_type').val(data.discount_type);
                $('#discount').val(data.discount || 0);
                if (data.cash_card && $('#sale_to').val() !== 'employee') {
                    $('#cash_card').val(data.cash_card).trigger('change');
                }

                // Rebuild the product rows the same way the "restore after
                // failed submission" block below does: addNewRow() per
                // line, then set product/unit/quantity/rate once the
                // unit dropdown has actually loaded (it's populated via its
                // own AJAX call triggered by the product-select change).
                $('#stocks-container').empty();
                if (typeof resetRowIdx === 'function') {
                    resetRowIdx();
                }

                const lines = data.lines || [];
                if (lines.length === 0) {
                    addNewRow();
                    calculateTotal();
                    Swal.fire('Copied', 'Invoice header copied (it had no line items).', 'success');
                    return;
                }

                let pending = lines.length;
                lines.forEach(function (line) {
                    addNewRow();
                    const row = $('#stocks-container tr:last-child');

                    row.find('.product-select').val(line.product_id).trigger('change');

                    let attempts = 0;
                    const waitForUnits = setInterval(function () {
                        attempts++;
                        const unitSelect = row.find('.unit-select');

                        if (unitSelect.find('option[value="' + line.unit_id + '"]').length > 0 || attempts > 40) {
                            clearInterval(waitForUnits);

                            if (line.unit_id) {
                                unitSelect.val(line.unit_id).trigger('change');
                            }
                            if (line.product_type) {
                                row.find('.product_type').val(line.product_type);
                            }
                            row.find('.quantity').val(line.quantity ?? 0);
                            row.find('.rate').val(line.rate ?? 0);
                            if (line.description) {
                                row.find('.product-description').val(line.description).show();
                            }

                            calculateRowTotal(row);

                            pending--;
                            if (pending === 0) {
                                calculateTotal();
                                Swal.fire('Copied', 'Invoice copied - please review before submitting.', 'success');
                            }
                        }
                    }, 100);
                });
            },
            error: function () {
                Swal.fire('Error', 'Could not load that invoice.', 'error');
            },
            complete: function () {
                $btn.prop('disabled', !$('#copy_invoice_id').val()).text('Copy');
            }
        });
    });
});
</script>

<script>
// "Sale to Employee" toggle. Employee sales:
//  - use the Employee select instead of Customer
//  - Cash/Card/Credit works exactly as it does for a customer sale: Cash or
//    Card means the employee paid at the counter (posted to the employee's
//    outstanding ledger as already settled), Credit means nothing was
//    collected and the amount is recovered via payroll deduction instead
//    (see PosSalesController@store, OUTSTANDING MANAGEMENT / EMPLOYEE
//    PAYROLL DEDUCTION blocks) - so the Cash/Card collection UI stays
//    visible and required for employee sales too, same as for a customer.
$(document).ready(function() {
    function toggleSaleTo() {
        const saleTo = $('#sale_to').val();

        if (saleTo === 'employee') {
            $('#customer_field_wrapper').hide();
            $('#customer_id').prop('required', false).val(null).trigger('change');

            $('#employee_field_wrapper').show();
            $('#employee_id').prop('required', true);

            $('#cash_card').prop('required', true);
            $('#collection_section').show();

            // "Copy from Previous Invoice" only ever copies a customer
            // invoice (pos-sales/by-customer takes a customer_id, there's
            // no employee equivalent) and switches sale_to back to
            // 'customer' when used - hide the trigger for employee sales
            // rather than let it silently flip the form out of Employee
            // mode.
            $('#copy_invoice_trigger').hide();
        } else {
            $('#employee_field_wrapper').hide();
            $('#employee_id').prop('required', false).val(null).trigger('change');

            $('#customer_field_wrapper').show();
            $('#customer_id').prop('required', true);

            $('#cash_card').prop('required', true);
            $('#collection_section').show();

            $('#copy_invoice_trigger').show();
        }

        if (typeof calculateTotal === 'function') {
            calculateTotal();
        }
    }

    $('#sale_to').on('change', toggleSaleTo);
    toggleSaleTo();
});
</script>

<script>
// Employee sales are capped at a 15% discount (server-enforced too, in
// PosSalesController@store - this is just the UI-side mirror so the user
// finds out before submitting instead of after). Works the same whether
// Discount Type is Percentage or Amount: an Amount is converted against
// the invoice's own Total to an equivalent percentage before comparing.
const EMPLOYEE_DISCOUNT_CAP_PERCENT = 15;

function enforceEmployeeDiscountCap() {
    const isEmployeeSale = $('#sale_to').val() === 'employee';
    $('#discount_cap_hint').toggle(isEmployeeSale);

    if (!isEmployeeSale) return;

    const discountType = parseInt($('#discount_type').val()) || 0;
    const total = parseFloat($('#total').val()) || 0;
    let discountValue = parseFloat($('#discount').val()) || 0;

    const discountPercent = discountType === 1
        ? discountValue
        : (total > 0 ? (discountValue / total) * 100 : 0);

    if (discountPercent > EMPLOYEE_DISCOUNT_CAP_PERCENT) {
        const cappedValue = discountType === 1
            ? EMPLOYEE_DISCOUNT_CAP_PERCENT
            : roundTo(total * EMPLOYEE_DISCOUNT_CAP_PERCENT / 100, currencyDecimals);

        $('#discount').val(cappedValue);

        Swal.fire({
            icon: 'warning',
            title: 'Discount Capped',
            text: 'Employee sales cannot exceed a 15% discount - the value has been adjusted.',
            confirmButtonColor: '#3085d6'
        });

        if (typeof calculateTotal === 'function') {
            calculateTotal();
        }
    }
}

$(document).ready(function () {
    $('#discount').on('blur', enforceEmployeeDiscountCap);
    $('#discount_type').on('change', enforceEmployeeDiscountCap);
    $('#sale_to').on('change', enforceEmployeeDiscountCap);

    // Final safety net at submit time - covers any path that sets #discount
    // programmatically without going through blur/change (e.g. a future
    // change to the Copy-from-Previous-Invoice flow).
    $('form').on('submit', function (e) {
        if ($('#sale_to').val() !== 'employee') return;

        const discountType = parseInt($('#discount_type').val()) || 0;
        const total = parseFloat($('#total').val()) || 0;
        const discountValue = parseFloat($('#discount').val()) || 0;
        const discountPercent = discountType === 1
            ? discountValue
            : (total > 0 ? (discountValue / total) * 100 : 0);

        if (discountPercent > EMPLOYEE_DISCOUNT_CAP_PERCENT) {
            e.preventDefault();
            Swal.fire('Discount Too High', 'Employee sales cannot exceed a 15% discount.', 'error');
            return false;
        }
    });
});
</script>

<script>
$(document).ready(function() {
    let storeVat = 0.05;
    
    // Force every accrual button to a known hidden state on load,
    // regardless of any selected value from a previous render.
    $('.deferred-revenue-btn').removeClass('show-accrual');

    function updateAccrualButtonVisibility(row) {
        const selectedOption = row.find('.product-select option:selected');
        const productType = selectedOption.data('type');
        const accrualGlId = selectedOption.data('accrual-id');
        const hasProduct = !!row.find('.product-select').val();

        if (hasProduct && productType === 'Asset' && accrualGlId) {
            row.find('.deferred-revenue-btn').addClass('show-accrual');
        } else {
            row.find('.deferred-revenue-btn').removeClass('show-accrual');
        }
    }

    $('.product-select').each(function() {
        let row = $(this).closest('tr');
        let productId = $(this).val();
        if (productId) {
            row.data("current-product-id", productId);
        }
        updateAccrualButtonVisibility(row);
    });

    // Bind to plain change AND select2's own events, since select2 doesn't
    // always reliably bubble a native 'change' in every version/config.
    $(document).on("change select2:select select2:unselect", ".product-select", function () {
        let selectedOption = $(this).find("option:selected");
        let productType = selectedOption.data("type");
        let accrualGlId = selectedOption.data("accrual-id");
        let row = $(this).closest("tr");

        let oldProductId = row.data("current-product-id");

        if (oldProductId) {
            removeDeferredRevenueEntriesForProduct(oldProductId);
        }

        let newProductId = $(this).val();
        row.data("current-product-id", newProductId);

        updateAccrualButtonVisibility(row);

        if (!(productType === "Asset" && accrualGlId) && newProductId) {
            removeDeferredRevenueEntriesForProduct(newProductId);
        }

        row.data("product-type", productType);
        row.data("product-name", selectedOption.text());
    });

    $(document).on("click", ".deferred-revenue-btn", function (e) {
        e.preventDefault();
        e.stopPropagation();
        
        console.log("Deferred revenue button clicked");
        
        let row = $(this).closest('tr');

        // Strip thousand-separator commas before parsing - this app displays
        // numeric values with commas (e.g. "93,600"), and parseFloat() alone
        // silently truncates at the comma (parseFloat("93,600") === 93),
        // which was producing wildly wrong monthly accrual amounts.
        function toNumber(val) {
            return parseFloat(String(val || '0').replace(/,/g, '')) || 0;
        }

        let quantity = toNumber(row.find('.quantity').val());
        let rate = toNumber(row.find('.rate').val());

        // Use the same taxable amount the backend actually posts to
        // account_transactions for this line (Revenue/Liability GL), so the
        // accrual schedule total always matches the posted GL amount exactly.
        // Fall back to quantity*rate only if taxable isn't populated yet.
        let taxableVal = toNumber(row.find('.taxable').val());
        let total = taxableVal > 0 ? taxableVal : (quantity * rate);

        let saleDate = $("#in_date").val();
        let productId = row.find(".product-select").val();
        let productName = row.find(".product-select option:selected").text();

        console.log("Product ID:", productId, "Total:", total);

        if (!saleDate) {
            Swal.fire("Error", "Please enter Sale Date first.", "error");
            return;
        }
        if (total <= 0) {
            Swal.fire("Error", "Please enter valid quantity and rate (amount should be greater than 0).", "error");
            return;
        }

        // Accrual schedule display only (customer_id/customer_name here are
        // cosmetic labels inside deferred_revenue_data, not read by the
        // backend's GL posting) - use whichever party this sale is actually
        // for, Customer or Employee.
        const isEmployeeSaleForAccrual = $('#sale_to').val() === 'employee';
        let customerId = isEmployeeSaleForAccrual ? $("#employee_id").val() : $("#customer_id").val();
        let customerName = isEmployeeSaleForAccrual ? $("#employee_id option:selected").text() : $("#customer_id option:selected").text();

        if (!customerId) {
            Swal.fire("Error", isEmployeeSaleForAccrual ? "Please select an employee first." : "Please select a customer first.", "error");
            return;
        }

        removeDeferredRevenueEntriesForProduct(productId);

        showDeferredRevenueSetup(total, saleDate, productId, productName, customerId, customerName);
    });

    function showDeferredRevenueSetup(total, saleDate, productId, productName, customerId, customerName) {
        let parsed = parseDate(saleDate);
        if (!parsed) {
            Swal.fire("Error", "Invalid date format. Use YYYY-MM-DD or DD-MM-YYYY.", "error");
            return;
        }

        let startDate = new Date(parsed.year, parsed.monthIndex, parsed.day);
        let formattedStartDate = formatDateToYMD(startDate);

        Swal.fire({
            title: "Deferred Revenue Recognition Schedule",
            html: `
                <div style="min-height: 300px;">
                    <div class="mb-3">
                        <label class="form-label">Customer:</label>
                        <input type="text" class="form-control" value="${customerName}" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Product:</label>
                        <input type="text" class="form-control" value="${productName}" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Total Sale Amount:</label>
                        <input type="text" class="form-control" value="${total.toFixed(2)}" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Revenue Recognition Start Date:</label>
                        <input type="date" id="revenueStartDate" class="form-control" value="${formattedStartDate}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Number of Months:</label>
                        <input type="number" id="revenueMonths" class="form-control" value="12" min="1">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Narration:</label>
                        <input type="text" id="revenueNarration" class="form-control" value="${productName} - Deferred Revenue Recognition">
                    </div>
                </div>
            `,
            width: '600px',
            showCancelButton: true,
            confirmButtonText: "Generate Schedule",
            preConfirm: () => {
                let startDate = $('#revenueStartDate').val();
                let months = parseInt($('#revenueMonths').val(), 10);
                let narration = $('#revenueNarration').val();
                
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
                    months: months,
                    narration: narration
                };
            }
        }).then(result => {
            if (result.isConfirmed && result.value) {
                let startDate = result.value.startDate;
                let months = result.value.months;
                let narration = result.value.narration;
                
                $("#deferredRevenueSection").show();
                generateDeferredRevenueTable(total, startDate, months, productId, productName, 
                    customerId, customerName, narration);
            }
        });
    }

    function generateDeferredRevenueTable(total, startDateStr, months, productId, productName, 
            customerId, customerName, narration) {
        
        let parsed = parseDate(startDateStr);
        if (!parsed) {
            Swal.fire("Invalid start date format.");
            return;
        }

        let yearly = parsed.year;
        let monthIndex = parsed.monthIndex;
        
        let roundedTotal = Math.ceil(total * 100) / 100;
        
        let equalAmount = parseFloat((roundedTotal / months).toFixed(2));
        let allocatedAmount = parseFloat((equalAmount * (months - 1)).toFixed(2));
        let lastMonthAmount = parseFloat((roundedTotal - allocatedAmount).toFixed(2));

        $(`#deferredRevenueTable tbody tr[data-product="${productId}"]`).remove();

        let existing = [];
        try {
            existing = JSON.parse($("#deferred_revenue_data").val() || "[]");
            if (!Array.isArray(existing)) existing = [];
        } catch (e) {
            existing = [];
        }
        existing = existing.filter(item => String(item.product_id) !== String(productId));

        let deferredRows = [];
        let runningTotal = 0;

        for (let i = 0; i < months; i++) {
            let amount;
            if (i === months - 1) {
                amount = parseFloat((roundedTotal - runningTotal).toFixed(2));
            } else {
                amount = equalAmount;
            }
            
            amount = parseFloat(amount.toFixed(2));
            runningTotal = parseFloat((runningTotal + amount).toFixed(2));

            let revenueDate = new Date(yearly, monthIndex + i + 1, 0);
            let formattedRevenueDate = formatDateToYMD(revenueDate);

            $("#deferredRevenueTable tbody").append(`
                <tr data-product="${productId}">
                    <td>${i + 1}</td>
                    <td>${formattedRevenueDate}</td>
                    <td>${productName}</td>
                    <td>Asset</td>
                    <td class="text-end">${amount.toFixed(2)}</td>
                    <td>${narration} - Month ${i + 1}</td>
                </tr>
            `);

            deferredRows.push({
                month_no: i + 1,
                recognition_date: formattedRevenueDate,
                product_id: productId,
                product_name: productName,
                customer_id: customerId,
                customer_name: customerName,
                amount: amount,
                narration: `${narration} - Month ${i + 1}`,
                original_amount: total,
                rounded_amount: roundedTotal,
                monthly_amount: equalAmount,
                start_date: formatDateToYMD(new Date(yearly, monthIndex, 1)),
                end_date: formatDateToYMD(new Date(yearly, monthIndex + months, 0))
            });
        }

        existing.push(...deferredRows);
        $("#deferred_revenue_data").val(JSON.stringify(existing));

        // Schedule is fresh now - restore the button's normal appearance.
        $(`#stocks-container tr`).each(function () {
            const row = $(this);
            if (String(row.find('.product-select').val()) === String(productId)) {
                row.find('.deferred-revenue-btn')
                    .removeClass('btn-warning').addClass('btn-info')
                    .text('Accrual');
            }
        });

        updateDeferredRevenueTotal();
    }

    function updateDeferredRevenueTotal() {
        let sum = 0;
        $("#deferredRevenueTable tbody tr").each(function () {
            let amount = parseFloat($(this).find("td").eq(4).text()) || 0;
            sum += amount;
        });
        $("#deferredRevenueTotal").text(sum.toFixed(2));
    }

    function removeDeferredRevenueEntriesForProduct(productId) {
        if (productId) {
            $(`#deferredRevenueTable tbody tr[data-product="${productId}"]`).remove();
            
            let existing = [];
            try {
                existing = JSON.parse($("#deferred_revenue_data").val() || "[]");
                if (!Array.isArray(existing)) existing = [];
            } catch (e) {
                existing = [];
            }
            
            existing = existing.filter(item => String(item.product_id) !== String(productId));
            $("#deferred_revenue_data").val(JSON.stringify(existing));
            
            updateDeferredRevenueTotal();
            
            if ($("#deferredRevenueTable tbody tr").length === 0) {
                $("#deferredRevenueSection").hide();
            }
        }
    }

    function parseDate(input) {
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

    $('#stocks-container').on('click', '.remove-row', function () {
        let row = $(this).closest('tr');
        let productId = row.find(".product-select").val();
        removeDeferredRevenueEntriesForProduct(productId);
        $(this).closest('tr').remove();
        calculateTotal();
    });

    // Generate a fresh idempotency token for this form load.
    function generateUUID() {
        if (window.crypto && crypto.randomUUID) {
            return crypto.randomUUID();
        }
        // Fallback UUIDv4 generator for older browsers
        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
            const r = Math.random() * 16 | 0;
            const v = c === 'x' ? r : (r & 0x3 | 0x8);
            return v.toString(16);
        });
    }
    $('#idempotency_token').val(generateUUID());

    $('form#posSalesForm').on('submit', function(e) {
        let deferredRevenueData = $('#deferred_revenue_data').val();
        console.log('Deferred Revenue Data:', deferredRevenueData);

        let parsedData = [];
        if (deferredRevenueData) {
            try {
                parsedData = JSON.parse(deferredRevenueData);
                console.log('Parsed Deferred Revenue Data:', parsedData);
            } catch (error) {
                console.error('Error parsing deferred revenue data:', error);
            }
        }

        // ============================================
        // MANDATORY ACCRUAL CHECK
        // Any row whose product is Asset + has an accrual/liability GL
        // MUST have a corresponding deferred-revenue schedule entry.
        // ============================================
        let missingAccrualProducts = [];

        $('#stocks-container tr').each(function () {
            const row = $(this);
            const selectedOption = row.find('.product-select option:selected');
            const productId = row.find('.product-select').val();
            const productType = selectedOption.data('type');
            const accrualGlId = selectedOption.data('accrual-id');

            if (productId && productType === 'Asset' && accrualGlId) {
                const hasEntry = parsedData.some(function (item) {
                    return String(item.product_id) === String(productId);
                });

                if (!hasEntry) {
                    missingAccrualProducts.push(selectedOption.text().trim());
                }
            }
        });

        if (missingAccrualProducts.length > 0) {
            e.preventDefault();
            Swal.fire(
                'Accrual Required',
                'Please click the "Accrual" button and set up the recognition schedule for: ' + missingAccrualProducts.join(', '),
                'error'
            );
            return false;
        }

        // Prevent double submission (double-click / double-tap)
        $('#submitBtn').prop('disabled', true).html('Submitting... <i class="fas fa-spinner fa-spin"></i>');
    });
});

// ✅ (2026-10-22) the Save button must never stay on "Submitting...":
//  - a later check (stock, warehouse, outstanding customer...) can stop the
//    save after the button was disabled - re-enable it then;
//  - coming back to this page with the browser Back button restores it
//    from the cache exactly as it was left (disabled, spinning).
(function () {
    var submitHtml = null;
    function resetSubmit() {
        var $b = $('#submitBtn');
        if (!$b.length) return;
        if (submitHtml === null) submitHtml = $b.data('idle-html') || null;
        $b.prop('disabled', false);
        if (submitHtml !== null) $b.html(submitHtml);
    }
    $(function () { $('#submitBtn').data('idle-html', $('#submitBtn').html()); submitHtml = $('#submitBtn').html(); });
    // delegated on document = runs after every handler bound on the form
    $(document).on('submit', '#posSalesForm', function (e) {
        if (e.isDefaultPrevented()) { setTimeout(resetSubmit, 0); }
    });
    window.addEventListener('pageshow', function (e) {
        if (e.persisted) {
            resetSubmit();
            $('#send_for_approval').val('0');
            $('#approver_id').val('');
            if (window.Swal && Swal.isVisible()) { Swal.close(); }
        }
    });
})();

// ============================================
// SCRAP SALE (2026-10-13) - credit customer sale, always sent for approval.
// Runs in the capture phase so it stops the save BEFORE any other submit
// handler (button disabling, accrual check) - the form is re-submitted
// with send_for_approval = 1 once an approver is picked.
// ============================================
(function () {
    var scrapApprovers = @json($scrapApprovers ?? []);

    $(document).on('change', '#scrap_sale', function () {
        if (this.checked && $('#cash_card').val() !== 'Credit') {
            $('#cash_card').val('Credit').trigger('change');
        }
    });
    $(document).on('change', '#cash_card', function () {
        if ($(this).val() !== 'Credit' && $('#scrap_sale').is(':checked')) {
            $('#scrap_sale').prop('checked', false);
        }
    });
    $(document).on('change', '#sale_to', function () {
        var isCustomer = $(this).val() === 'customer';
        $('#scrap_sale_wrapper').toggle(isCustomer);
        if (!isCustomer) { $('#scrap_sale').prop('checked', false); }
    });
    $(function () { $('#scrap_sale_wrapper').toggle($('#sale_to').val() === 'customer'); });

    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form || form.id !== 'posSalesForm') return;
        if (!$('#scrap_sale').is(':checked') || $('#send_for_approval').val() === '1') return;

        e.preventDefault();
        e.stopImmediatePropagation();

        if ($('#sale_to').val() !== 'customer') {
            Swal.fire('Scrap sale', 'A scrap sale can only be made to a customer.', 'error'); return;
        }
        if ($('#cash_card').val() !== 'Credit') {
            Swal.fire('Scrap sale', 'A scrap sale must be a Credit sale - collect payment with a receipt after approval.', 'error'); return;
        }
        var deferredEntries = [];
        try { deferredEntries = JSON.parse($('#deferred_revenue_data').val() || '[]') || []; } catch (err) { deferredEntries = []; }
        if (Array.isArray(deferredEntries) && deferredEntries.length > 0) {
            Swal.fire('Scrap sale', 'A scrap sale cannot have deferred revenue.', 'error'); return;
        }
        if (!scrapApprovers.length) {
            Swal.fire('Scrap sale', 'No one has the Management role at this store, so a scrap sale cannot be sent for approval.', 'error'); return;
        }

        var optionsHtml = '<option value="">Select approver...</option>';
        scrapApprovers.forEach(function (a) {
            optionsHtml += '<option value="' + a.id + '">' + $('<div>').text(a.name).html() + '</option>';
        });
        Swal.fire({
            icon: 'question',
            title: 'Send scrap sale for approval',
            html: '<p style="margin-bottom:6px;">The sale is saved now (stock is reduced) and posted once approved: ' +
                  'cost to Inventory Write-off, sale value to Scrap Sales.</p>' +
                  '<select id="swal-scrap-approver" class="form-control">' + optionsHtml + '</select>',
            showCancelButton: true,
            confirmButtonText: 'Send for Approval',
            focusConfirm: false,
            preConfirm: function () {
                var id = document.getElementById('swal-scrap-approver').value;
                if (!id) { Swal.showValidationMessage('Please select an approver'); return false; }
                return id;
            }
        }).then(function (result) {
            if (!result.isConfirmed) return;
            $('#send_for_approval').val('1');
            $('#approver_id').val(result.value);
            $('#posSalesForm').trigger('submit');
        });
    }, true);
})();

@if (session('cogs_approval_available'))
// ============================================
// SEND FOR APPROVAL - COGS exceeds revenue (e.g. scrap sale), 2026-10-12
// ============================================
// Same as the SO invoice confirmation screen and the same approvers. The
// server only offers this for CREDIT customer sales. On "Send for
// Approval" the sale is saved (invoice + stock) with nothing posted, and
// waits in the invoice approval list; approving posts it like an SO
// invoice. The cart is rebuilt asynchronously after the failed save, so
// the form is only re-submitted once that has finished.
$(document).ready(function () {
    var approvers  = @json(session('approvers'));
    var errorMsg   = @json(session('error'));
    var escapedMsg = $('<div>').text(errorMsg || '').html().replace(/\n/g, '<br>');

    if (!approvers || !approvers.length) {
        Swal.fire({
            icon: 'error',
            title: 'This sale requires approval',
            html: '<div style="text-align:left;font-size:0.9em;">' + escapedMsg + '</div>' +
                  '<p>No one has the Management role at this store, so it cannot be sent for approval. ' +
                  'Contact your admin, or correct the sale.</p>'
        });
        return;
    }

    var optionsHtml = '<option value="">Select approver...</option>';
    approvers.forEach(function (a) {
        optionsHtml += '<option value="' + a.id + '">' + $('<div>').text(a.name).html() + '</option>';
    });

    Swal.fire({
        icon: 'warning',
        title: 'This sale requires approval',
        html: '<div style="text-align:left;font-size:0.9em;margin-bottom:12px;">' + escapedMsg + '</div>' +
              '<p style="margin-bottom:6px;">If the sale should go ahead (e.g. a scrap sale, or a credit customer over the limit / credit days), send it for approval. ' +
              'It is saved now and posted once approved.</p>' +
              '<select id="swal-approver-select" class="form-control">' + optionsHtml + '</select>',
        showCancelButton: true,
        confirmButtonText: 'Send for Approval',
        cancelButtonText: "No, I'll fix it",
        focusConfirm: false,
        preConfirm: function () {
            var id = document.getElementById('swal-approver-select').value;
            if (!id) { Swal.showValidationMessage('Please select an approver'); return false; }
            return id;
        }
    }).then(function (result) {
        if (!result.isConfirmed) {
            return;
        }
        $('#send_for_approval').val('1');
        $('#approver_id').val(result.value);

        var submitNow = function () { $('#posSalesForm').trigger('submit'); };
        if (window.posCartRestored || !@json((bool) old('stocks'))) {
            submitNow();
        } else {
            Swal.fire({ title: 'Preparing the sale...', allowOutsideClick: false, didOpen: function () { Swal.showLoading(); } });
            var waited = setTimeout(function () {
                // ✅ (2026-10-22) never spin forever if the cart could not be rebuilt
                $(document).off('pos:cart-restored.approval');
                Swal.fire('Not sent', 'The sale lines could not be restored. Check the lines and save again.', 'error');
                $('#send_for_approval').val('0');
            }, 8000);
            $(document).one('pos:cart-restored.approval', function () { clearTimeout(waited); Swal.close(); submitNow(); });
        }
    });
});
@endif

@if(old('stocks'))
// ============================================
// RESTORE CART AFTER A FAILED SUBMISSION
// ============================================
// If the backend rejected the sale (e.g. the VAT mismatch check) and sent
// the user back, old('stocks') carries everything they had entered. The
// dynamic cart rows below aren't plain Blade-rendered inputs, so Laravel's
// ->withInput() alone doesn't restore them — this rebuilds each row via
// the existing addNewRow()/unit-loading logic, then lets calculateRowTotal()
// and calculateTotal() recompute tax/totals fresh from the restored
// quantity/rate, rather than trusting the old computed tax_amt values
// (which may be exactly what triggered the rejection in the first place).
$(document).ready(function () {
    const oldStocks = @json(old('stocks'));

    // Remove the single empty starter row before restoring the real ones.
    $('#stocks-container').empty();
    resetRowIdx();

    let pending = oldStocks.length;

    oldStocks.forEach(function (stock) {
        addNewRow();
        const row = $('#stocks-container tr:last-child');

        row.find('.product-select').val(stock.product_id).trigger('change');

        // Unit options load asynchronously (AJAX) after the product-select
        // change above, and the existing handler auto-selects the FIRST
        // unit by default. Poll briefly until the real options exist, then
        // override with the unit the user actually had selected.
        let attempts = 0;
        const waitForUnits = setInterval(function () {
            attempts++;
            const unitSelect = row.find('.unit-select');

            if (unitSelect.find('option[value="' + stock.unit_id + '"]').length > 0 || attempts > 40) {
                clearInterval(waitForUnits);

                if (stock.unit_id) {
                    unitSelect.val(stock.unit_id).trigger('change');
                }

                if (stock.product_type) {
                    row.find('.product_type').val(stock.product_type);
                }
                row.find('.quantity').val(stock.quantity ?? 0);
                row.find('.rate').val(stock.rate ?? 0);

                if (stock.description) {
                    row.find('.product-description').val(stock.description).show();
                }

                // Recompute tax/taxable/amount fresh from the restored
                // quantity/rate, rather than trusting old computed values.
                calculateRowTotal(row);

                pending--;
                if (pending === 0) {
                    calculateTotal();
                    window.posCartRestored = true;
                    $(document).trigger('pos:cart-restored');

                    // Card field visibility (bank_calculation's own display,
                    // and payment_channel_wrapper's display, is already
                    // handled server-side via Blade above); this just
                    // restores the "required" validation state.
                    if ($('#cash_card').val() === 'Card') {
                        $('#payment_channel_id').prop('required', true);
                    }
                }
            }
        }, 100); // poll every 100ms, up to ~4s per row
    });
});
@endif
</script>
{{-- ✅ (2026-10-22) alert on customer select: cash / bill-to-bill customer
     with an outstanding (blocked), credit customer over limit / days (approval) --}}
@include('partials.customer-outstanding-check')
<script>
// (2026-11-18) stop a sale with a 0 quantity line before it is sent (server refuses it too)
document.addEventListener('submit', function (e) {
  var f = e.target; if (!f || f.id !== 'posSalesForm') return;
  var bad = [];
  f.querySelectorAll('#stocks-container tr').forEach(function (tr) {
    var sel = tr.querySelector('.product-select'), q = tr.querySelector('.quantity');
    if (!sel || !q || !sel.value) return;
    if (!(parseFloat(q.value) > 0)) bad.push((sel.options[sel.selectedIndex] || {}).text || 'item');
  });
  if (bad.length) {
    e.preventDefault(); e.stopImmediatePropagation();
    alert('Quantity must be more than 0 for:\n- ' + bad.join('\n- ') + '\n\nEnter the quantity or remove the line.');
  }
}, true);
</script>
@endsection
