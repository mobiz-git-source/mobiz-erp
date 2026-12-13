@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
/* ═══════════ Production form — modern compact styling (scoped to .prod-form) ═══════════ */
.prod-form {
    --pf-accent: #4b49ac;
    --pf-accent-soft: #eeedfb;
    --pf-border: #dfe2ea;
    --pf-line: #eef0f4;
    --pf-muted: #6b7280;
    --pf-text: #1f2937;
    --pf-readonly: #f4f5f9;
    --pf-h: 34px;
    color: var(--pf-text);
}

/* ── Header panel ── */
.prod-form .pf-header {
    background: #fafbfd;
    border: 1px solid var(--pf-line);
    border-radius: 10px;
    padding: 14px 16px 4px;
    margin-bottom: 18px;
}
.prod-form .pf-grid {
    display: grid;
    grid-template-columns: repeat(12, minmax(0, 1fr));
    column-gap: 12px;
}
.prod-form .pf-field { margin-bottom: 10px; min-width: 0; }
.prod-form .span-1 { grid-column: span 1; }
.prod-form .span-2 { grid-column: span 2; }
.prod-form .span-3 { grid-column: span 3; }
.prod-form .span-4 { grid-column: span 4; }
.prod-form .span-5 { grid-column: span 5; }
.prod-form .span-6 { grid-column: span 6; }
@media (max-width: 1199px) {
    .prod-form .pf-grid { grid-template-columns: repeat(6, minmax(0, 1fr)); }
    .prod-form .pf-field { grid-column: span 2; }
    .prod-form .pf-field.pf-wide { grid-column: span 6; }
}
@media (max-width: 575px) {
    .prod-form .pf-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .prod-form .pf-field { grid-column: span 1; }
    .prod-form .pf-field.pf-wide { grid-column: span 2; }
}
.prod-form .pf-field label {
    display: block;
    float: none !important;
    width: auto !important;
    max-width: none !important;
    padding: 0 !important;
    margin: 0 0 4px !important;
    text-align: left !important;
    font-size: 11px;
    font-weight: 600;
    letter-spacing: .04em;
    text-transform: uppercase;
    color: var(--pf-muted);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.prod-form .pf-field label.required::after { content: ' *'; color: #e11d48; }

/* ── Inputs ── */
.prod-form .form-control {
    height: var(--pf-h) !important;
    padding: 4px 10px !important;
    font-size: 13px !important;
    line-height: 1.4;
    color: var(--pf-text);
    background-color: #fff;
    border: 1px solid var(--pf-border) !important;
    border-radius: 6px !important;
    box-shadow: none !important;
    transition: border-color .15s, box-shadow .15s;
}
.prod-form .form-control:focus {
    border-color: var(--pf-accent) !important;
    box-shadow: 0 0 0 3px rgba(75, 73, 172, .12) !important;
}
.prod-form .form-control[readonly],
.prod-form .form-control:disabled {
    background-color: var(--pf-readonly) !important;
    color: #4b5563 !important;
    opacity: 1;
    cursor: default;
}
.prod-form select.form-control:disabled {
    -webkit-appearance: none;
    -moz-appearance: none;
    appearance: none;
    background-image: none !important;
}
.prod-form .form-control.pf-highlight {
    background-color: var(--pf-accent-soft) !important;
    border-color: #b9b8ea !important;
    color: #2a2878 !important;
    font-weight: 600;
}

/* Quantities right-aligned (also covers rows rebuilt by AJAX) */
.prod-form #mainQuantity,
.prod-form input[name="bom_quantity[]"],
.prod-form input[name="bom_actual_quantity[]"],
.prod-form input[name="by_quantity[]"],
.prod-form input[name="by_actual_quantity[]"],
.prod-form #no_of_labourse,
.prod-form #shift_hours,
.prod-form #labor_hour_cost,
.prod-form #labor_cost {
    text-align: right;
    font-variant-numeric: tabular-nums;
}

/* ── select2 ── */
.prod-form .select2-container { width: 100% !important; }
.prod-form .select2-container .select2-selection--single {
    position: relative;
    height: var(--pf-h) !important;
    min-height: var(--pf-h) !important;
    padding: 0 !important;
    display: flex;
    align-items: center;
    background: #fff;
    border: 1px solid var(--pf-border) !important;
    border-radius: 6px !important;
}
.prod-form .select2-container--focus .select2-selection--single,
.prod-form .select2-container--open .select2-selection--single {
    border-color: var(--pf-accent) !important;
    box-shadow: 0 0 0 3px rgba(75, 73, 172, .12);
}
.prod-form .select2-container .select2-selection__rendered {
    flex: 1;
    min-width: 0;
    line-height: calc(var(--pf-h) - 2px) !important;
    padding-left: 10px !important;
    padding-right: 48px !important;
    font-size: 13px;
    color: var(--pf-text) !important;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.prod-form .select2-container .select2-selection__arrow {
    position: absolute !important;
    right: 4px !important;
    top: 0 !important;
    height: calc(var(--pf-h) - 2px) !important;
}
.prod-form .select2-container .select2-selection__clear {
    position: absolute !important;
    right: 26px !important;
    left: auto !important;
    top: 50% !important;
    transform: translateY(-50%);
    float: none !important;
    margin: 0 !important;
    padding: 0 4px !important;
    height: auto !important;
    line-height: 1 !important;
    background: transparent !important;
    border: 0 !important;
    color: #9ca3af !important;
    font-size: 16px;
    z-index: 2;
}
.prod-form .select2-container .select2-selection__clear:hover { color: #e11d48 !important; }

/* ── Tabs: underline style ── */
.prod-form .nav-tabs {
    border-bottom: 1px solid #e5e7eb !important;
    gap: 4px;
}
.prod-form .nav-tabs .nav-item { margin: 0 !important; border: 0 !important; }
.prod-form .nav-tabs .nav-link {
    border: 0 !important;
    border-bottom: 2px solid transparent !important;
    border-radius: 0 !important;
    background: transparent !important;
    color: var(--pf-muted) !important;
    font-size: 13px;
    font-weight: 500;
    padding: 9px 14px !important;
    margin-bottom: -1px;
}
.prod-form .nav-tabs .nav-link:hover { color: var(--pf-text) !important; }
.prod-form .nav-tabs .nav-link.active {
    color: var(--pf-accent) !important;
    border-bottom-color: var(--pf-accent) !important;
    font-weight: 600;
}
.prod-form .tab-content {
    border: 0 !important;
    padding: 0 !important;
    background: transparent !important;
}

/* ── Tables ── */
.prod-form .pf-table {
    width: 100%;
    table-layout: fixed;
    margin: 14px 0 0 !important;
    background: #fff;
    border: 1px solid #e6e8ef !important;
    border-radius: 8px;
    border-collapse: separate !important;
    border-spacing: 0;
    overflow: hidden;
    font-size: 13px;
}
.prod-form .pf-table thead th {
    background: #f5f6fa !important;
    color: #4b5563 !important;
    font-size: 11px !important;
    font-weight: 600 !important;
    letter-spacing: .04em;
    text-transform: uppercase;
    padding: 9px 10px !important;
    border: 0 !important;
    border-bottom: 1px solid #e6e8ef !important;
    vertical-align: middle !important;
    white-space: nowrap;
}
.prod-form .pf-table tbody td {
    padding: 5px 10px !important;
    border: 0 !important;
    border-bottom: 1px solid #f0f1f5 !important;
    vertical-align: middle !important;
    background: #fff !important;
    color: var(--pf-text);
}
.prod-form .pf-table tbody tr:last-child td { border-bottom: 0 !important; }
.prod-form .pf-table tbody tr:hover td { background: #fafaff !important; }
.prod-form .pf-table tfoot th {
    background: #f9fafb !important;
    padding: 9px 10px !important;
    border: 0 !important;
    border-top: 1px solid #e6e8ef !important;
    font-weight: 700;
}
.prod-form .pf-table .num-col { text-align: right !important; font-variant-numeric: tabular-nums; }
.prod-form .pf-table th.col-unit { width: 130px; }
.prod-form .pf-table th.col-type { width: 130px; }
.prod-form .pf-table th.num-col  { width: 140px; }

/* Read-only quantities inside rows read as plain numbers, not grey boxes */
.prod-form .pf-table input.form-control[readonly] {
    background-color: transparent !important;
    border-color: transparent !important;
    color: var(--pf-text) !important;
    padding-right: 0 !important;   /* line the number up with its column header */
}

/* Soft pill badges */
.prod-form .pf-table .badge {
    display: inline-block;
    padding: 3px 9px !important;
    border-radius: 999px !important;
    background: var(--pf-accent-soft) !important;
    color: var(--pf-accent) !important;
    font-size: 11px !important;
    font-weight: 600 !important;
    line-height: 1.4;
}
.prod-form .pf-table .badge.bg-info { background: #e0f2fe !important; color: #0369a1 !important; }

/* ── Footer buttons ── */
.prod-form .submitbutton {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-top: 16px;
    padding-top: 14px;
    border-top: 1px solid var(--pf-line);
}
.prod-form .submitbutton .btn {
    height: 36px;
    padding: 0 16px;
    margin: 0 !important;
    border-radius: 7px;
    font-size: 13px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

/* ── Equal heights: select2 vs inputs (higher specificity than the theme) ── */
.prod-form .pf-field .select2-container,
.prod-form .pf-table .select2-container {
    display: block;
    height: var(--pf-h) !important;
    margin: 0 !important;
    vertical-align: top;
}
.prod-form .pf-field .select2-container.select2-container--default .select2-selection--single,
.prod-form .pf-table .select2-container.select2-container--default .select2-selection--single,
.prod-form .pf-field .select2-container .select2-selection,
.prod-form .pf-table .select2-container .select2-selection {
    box-sizing: border-box !important;
    height: var(--pf-h) !important;
    min-height: var(--pf-h) !important;
    max-height: var(--pf-h) !important;
    border-width: 1px !important;
}
.prod-form .form-control {
    box-sizing: border-box !important;
    border-width: 1px !important;
    outline: none !important;
}
.prod-form .pf-table th.num-col { padding-right: 10px !important; }
/* Labour cost: shift column fixed, the four number columns share the rest */
.prod-form #labour-costTable th:first-child { width: 320px; }
.prod-form #labour-costTable th.num-col { width: auto; }

/* Stock Consumption tab: room for the component name */
.prod-form .pf-table.pf-stock { table-layout: fixed; width: 100%; }
.prod-form .pf-table.pf-stock th:nth-child(1) { width: 38%; }
.prod-form .pf-table.pf-stock th:nth-child(2) { width: 110px; }
.prod-form .pf-table.pf-stock th:nth-child(3) { width: 70px; }
.prod-form .pf-table.pf-stock th:nth-child(4) { width: 120px; }
.prod-form .pf-table.pf-stock th:nth-child(5) { width: 110px; }
.prod-form .pf-table.pf-stock th:nth-child(6),
.prod-form .pf-table.pf-stock th:nth-child(7) { width: 120px; }
.prod-form .pf-table.pf-stock td:nth-child(1) { white-space: normal !important; line-height: 1.35; }

/* Production Cost tab: room for the component name, compact numbers */
.prod-form .pf-table.pf-cost th:nth-child(1) { width: 30%; }
.prod-form .pf-table.pf-cost td:nth-child(1) { white-space: normal !important; line-height: 1.35; }
.prod-form .pf-table.pf-cost th:nth-child(2) { width: 120px; }
.prod-form .pf-table.pf-cost th:nth-child(3) { width: 70px; }
.prod-form .pf-table.pf-cost th:nth-child(4) { width: 100px; }
.prod-form .pf-table.pf-cost th:nth-child(5) { width: 95px; }
.prod-form .pf-table.pf-cost th:nth-child(6) { width: 110px; }
.prod-form .pf-table.pf-cost th:nth-child(7) { width: 125px; }
.prod-form .pf-table.pf-cost th:nth-child(8) { width: 22%; }
.prod-form .pf-table.pf-cost td:nth-child(8) { font-size: 11.5px !important; color: #6b7280 !important; line-height: 1.35; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Update Production</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    <div class="row">
                        <div class="col-6">
                            
                        </div>
                        <div class="col-6 heading" style="text-align:end;">
                            <!-- Empty div, you can add content here if needed -->
                            @include('partials.back-link', ['url' => url('list/production')])
                        </div>
                    </div>
                    
                  <div class="col-xl-12 col-md-12 col-sm-12 col-12">
           
  
@if ($errors->has('material_cost'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <strong>Error:</strong> {{ $errors->first('material_cost') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif
  {{-- update() returns several errors as session('error') (cost deviation,
       financial year, approver) — without this block the page just reloaded --}}
  @if (session('error'))
           <div class="alert alert-danger" style="white-space:pre-line;">{{ session('error') }}</div>
  @endif
  @if ($errors->any())
           <div class="alert alert-danger">
             <ul>
               @foreach ($errors->all() as $error)
               <li>{{ $error }}</li>
               @endforeach
             </ul>
           </div><br />
           @endif

         </div>
                      <form class="form-sample prod-form" action="{{ route('production.update', $production->id) }}" method="post">
                        @csrf

                        {{-- Product type lookup map for all tabs --}}
                        @php $productMap = $products->keyBy('id'); @endphp

                        {{-- Header --}}
                        <div class="pf-header">
                        <div class="pf-grid">
                            <div class="pf-field span-6 pf-wide">
                                <label class="required">Product</label>
                                {{-- ⚡ PERF: only the selected product is rendered; select2 searches the rest via AJAX --}}
                                <select class="form-control main-product-select" name="product_id" id="product_id">
                                    @if($products->has($production->product_id))
                                        <option value="{{ $production->product_id }}" selected>{{ $products[$production->product_id]->name }}</option>
                                    @else
                                        <option value="0">Select Product</option>
                                    @endif
                                </select>
                            </div>
                            <div class="pf-field span-1">
                                <label class="required">Unit</label>
                                <select class="form-control" disabled>
                                    <option value="{{ $production->unit }}" selected>{{ optional($units->get($production->unit))->name }}</option>
                                </select>
                                <input type="hidden" name="unit" value="{{ $production->unit }}">
                            </div>
                            <div class="pf-field span-2">
                                <label class="required">BOM No</label>
                                <select class="form-control" disabled>
                                    @foreach($bom as $bm)
                                        <option value="{{ $bm->id }}" {{ $bm->id == $production->bom_id ? 'selected' : '' }}>{{ $bm->invoice_no }}</option>
                                    @endforeach
                                </select>
                                <input type="hidden" name="bom_no" value="{{ $production->bom_id }}">
                            </div>
                            <div class="pf-field span-2">
                                <label class="required">Workcenter</label>
                                <select class="form-control" disabled>
                                    @foreach($workcenterr as $center)
                                        @if($center->id == $production->work_center_id)
                                            <option value="{{ $center->id }}" selected>{{ $center->name }}</option>
                                        @endif
                                    @endforeach
                                </select>
                                <input type="hidden" name="work_center_id" value="{{ $production->work_center_id }}">
                            </div>
                            <div class="pf-field span-1">
                                <label class="required">Shift</label>
                                <input type="text" class="form-control" value="{{ $production->shiftt->name ?? '' }}" readonly />
                            </div>
                            <div class="pf-field span-2">
                                <label class="required">Location</label>
                                <input type="text" class="form-control" name="production_store"
                                       value="{{ $production->warehousee->name ?? 'N/A' }}" readonly />
                            </div>
                            <div class="pf-field span-2">
                                <label class="required">Created Date</label>
                                {{-- Hidden field always submits Y-m-d so controller/financial year validation works --}}
                                <input type="hidden" name="created_at" value="{{ $production->created_at->format('Y-m-d') }}" />
                                <input type="text" class="form-control" value="{{ sys_date($production->created_at) }}" readonly />
                            </div>
                            <div class="pf-field span-2">
                                <label>Prod Date</label>
                                <input type="text" class="form-control pf-highlight" value="{{ sys_date($production->in_date) }}" readonly />
                            </div>
                            <div class="pf-field span-1">
                                <label class="required">Good Qty</label>
                                <input type="text" class="form-control" placeholder="Quantity" name="quantity" required
                                       value="{{ $production->quantity }}" id="mainQuantity" data-damaged="{{ (float) ($production->damaged_quantity ?? 0) }}" />
                            </div>
                            <div class="pf-field span-1">
                                <label title="Goes to the damage warehouse on confirm. Change it on the production edit page.">Damaged</label>
                                <input type="text" class="form-control" value="{{ (float) ($production->damaged_quantity ?? 0) }}" readonly style="text-align:right;" />
                            </div>
                            <div class="pf-field span-2">
                                <label class="required">PR No</label>
                                <input type="text" class="form-control" name="pro_no" required value="{{ $production->invoice_no }}" readonly />
                            </div>
                            <div class="pf-field span-2">
                                <label class="required">Expiry</label>
                                <input type="text" class="form-control" name="expiry_date" required
                                       value="{{ sys_date($production->expiry_date) }}" readonly />
                            </div>
                        </div>
                        </div>

                        <!-- Tabs for Components and By-products -->
                        <div class="row">
                            <div class="col-md-12">
                                <ul class="nav nav-tabs" role="tablist">
                                    <li class="nav-item">
                                        <a class="nav-link active" id="components-tab" data-toggle="tab" href="#components" role="tab" aria-controls="components" aria-selected="true">Components</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link" id="by-products-tab" data-toggle="tab" href="#by-products" role="tab" aria-controls="by-products" aria-selected="false">By-products</a>
                                    </li>

                                    <li class="nav-item">
    <a class="nav-link" id="production-cost-tab" data-toggle="tab"
       href="#production-cost" role="tab">
        Production Cost
    </a>
</li>

<li class="nav-item">
    <a class="nav-link" id="stock-preview-tab"
       data-toggle="tab"
       href="#stock-preview"
       role="tab">
       Stock Consumption
    </a>
</li>

                                </ul>
                                <div class="tab-content">
                                    <!-- Components Tab -->
                                    <div class="tab-pane fade show active" id="components" role="tabpanel" aria-labelledby="components-tab">
                                        <table class="table pf-table" id="componentTable">
                                            <thead>
                                                <tr>
                                                    <th>Component</th>
                                                    <th class="col-type">Type</th>
                                                    <th class="col-unit">Unit</th>
                                                    <th class="num-col">To Consume</th>
                                                    <th class="num-col">Actual</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                            @foreach($production->detail as $details)
                                                <tr>
                                                    <td>
                                                        {{-- ⚡ PERF: only the selected component is rendered; select2 searches the rest via AJAX --}}
                                                        <select class="form-control component-select" name="bom_product_id[]">
                                                            <option value="{{ $details->bom_product_id }}" selected>{{ optional($productMap->get($details->bom_product_id))->name ?? 'Select Product' }}</option>
                                                        </select>
                                                    </td>
                                                    <td style="white-space:nowrap;">
                                                        @php $btype = $productMap->get($details->bom_product_id); @endphp
                                                        <span class="badge" style="background:#5c6bc0;color:#fff;font-size:10px;">{{ $btype->product_type ?? '-' }}</span>
                                                    </td>
                                                    <td >
                                                        {{-- Selected unit only; the product's full unit list is loaded by get-units after page load --}}
                                                        <select class="form-control" name="bom_unit[]">
                                                            <option value="{{ $details->bom_unit }}" selected>{{ optional($units->get($details->bom_unit))->name }}</option>
                                                        </select>
                                                    </td>
                                                    <td>
                                                    <input type="hidden" class="form-control bom_base_quantity" name="bom_base_quantity[]" value="{{ $perUnit['c'][$details->id] ?? 0 }}" style="border:none;">
                                                        <input type="text" class="form-control bom_quantity" name="bom_quantity[]" value="{{ $details->bom_quantity }}" readonly style="text-align:right;">
                                                    </td>
                                                    <td>
                                                        <input type="text" class="form-control" name="bom_actual_quantity[]" value="{{ $details->bom_actual_quantity }}" style="border:none; text-align:right;">
                                                    </td>
                                                    
                                                </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                        <!-- <button type="button" class="btn btn-primary" id="addComponentRowBtn">Add New Row</button> -->
                                    </div>

                                    <!-- By-products Tab -->
                                    <div class="tab-pane fade" id="by-products" role="tabpanel" aria-labelledby="by-products-tab">
                                        <table class="table pf-table" id="byProductsTable">
                                            <thead>
                                                <tr>
                                                    <th>By-products</th>
                                                    <th class="col-type">Type</th>
                                                    <th class="col-unit">Unit</th>
                                                    <th class="num-col">To Consume</th>
                                                    <th class="num-col">Actual</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                            @foreach($production->bydetail as $byDetail)
                                                <tr>
                                                    <td>
                                                        <select class="form-control component-select" name="by_product_id[]">
                                                            <option value="{{ $byDetail->by_product_id }}" selected>{{ optional($productMap->get($byDetail->by_product_id))->name ?? 'Select Product' }}</option>
                                                        </select>
                                                    </td>
                                                    <td style="white-space:nowrap;">
                                                        @php $bytype = $productMap->get($byDetail->by_product_id); @endphp
                                                        <span class="badge" style="background:#5c6bc0;color:#fff;font-size:10px;">{{ $bytype->product_type ?? '-' }}</span>
                                                    </td>
                                                    <td>
                                                        <select class="form-control" name="by_unit[]">
                                                            <option value="{{ $byDetail->by_unit }}" selected>{{ optional($units->get($byDetail->by_unit))->name }}</option>
                                                        </select>
                                                    </td>
                                                    <td>
                                                    <input type="hidden" class="form-control by_base_quantity" name="by_base_quantity[]" value="{{ $perUnit['b'][$byDetail->id] ?? 0 }}" style="border:none;">
                                                        <input type="text" class="form-control by_quantity" name="by_quantity[]" value="{{ $byDetail->by_quantity }}" readonly style="text-align:right;">
                                                    </td>
                                                    <td>
                                                        <input type="text" class="form-control" name="by_actual_quantity[]" value="{{ $byDetail->by_actual_quantity }}" style="border:none; text-align:right;">
                                                    </td>
                                                    
                                                </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                        <!-- <button type="button" class="btn btn-primary" id="addByProductRowBtn">Add New Row</button> -->
                                    </div>

<!-- Labour Cost -->
                                    <div class="tab-pane fade " id="labour-cost" role="tabpanel" aria-labelledby="labour-cost-tab">
                                        <table class="table pf-table" id="labour-costTable">
                                            <thead>
                                                <tr>
                                                <th>Shift</th>
                                                    <th class="num-col">No of Labours</th>
                                                    <th class="num-col">Shift Hours</th>
                                                    <th class="num-col">Labour Hour Cost</th>
                                                    <th class="num-col">Labour Cost</th>
                                                   
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr>
                                                <td>
                                     <select class="form-control" name="shift_id" id="shift_id">
                                              @if ($errors->has('shift_id'))
                                             <div class="alert alert-danger">
                                              {{ $errors->first('shift_id') }}
                                             </div>
                                             @endif
                                             @foreach($shift as $sh)
                                                 <option value="{{ $sh->id }}" {{ $sh->id == $production->shift_id ? 'selected' : '' }}>
                                                   {{ $sh->name }}
                                                </option>
                                             @endforeach
                                     </select>
                                                    </td>
                                                <td>
                                                        <input type="text" class="form-control" name="no_of_labourse" id="no_of_labourse" value="{{ $production->no_of_labourse }}">
                                                    </td>
                                                    <td>
                                                        <input type="text" class="form-control" name="shift_hours" id="shift_hours" value="{{ $production->shift_hours }}"  readonly>
                                                    </td>
                                                    <td>
                                                        <input type="text" class="form-control" name="labor_hour_cost" id="labor_hour_cost" value="{{ $production->labor_hour_cost }}" readonly>
                                                    </td>
                                                    <td>
                                                        <input type="text" class="form-control" name="labor_cost" id="labor_cost" value="{{ $production->labor_cost }}" readonly>
                                                    </td>
                                                  
                                                </tr>
                                            </tbody>
                                        </table>
                                       
                                    </div>

<div class="tab-pane fade" id="production-cost" role="tabpanel">
    <div class="pf-sub confirm-preview-state" style="margin:4px 0 6px;"></div>
    <table class="table pf-table pf-cost">
        <thead>
            <tr>
                <th>Component</th>
                <th class="col-type">Type</th>
                <th class="col-unit">Unit</th>
                <th class="num-col">Quantity</th>
                <th class="num-col">Unit Cost</th>
                <th class="num-col">Cost</th>
                <th>Source</th>
                <th>Source Reference</th>
            </tr>
        </thead>
        <tbody id="confirmCostBody">
@include('production.partials.confirm-cost-rows')
</tbody>
<tfoot id="confirmCostFoot">
@include('production.partials.confirm-cost-foot')
</tfoot>

    </table>
</div>
<!--  -->
<div class="tab-pane fade" id="stock-preview" role="tabpanel">
    <div class="pf-sub confirm-preview-state" style="margin:4px 0 6px;"></div>

<table class="table pf-table pf-stock">
<thead>
<tr>
<th>Component</th>
<th class="col-type">Type</th>
<th class="col-unit">Unit</th>
<th>Batch</th>
<th>Expiry</th>
<th class="num-col">Available Qty</th>
<th class="num-col">Will Consume</th>
</tr>
</thead>

<tbody id="confirmStockBody">
@include('production.partials.confirm-stock-rows')
</tbody>

</table>

</div>
<!--  -->


                                </div>
                            </div>
                        </div>

                        {{-- Cost deviation above the limit: send this exact submission to an approver --}}
                        @if (session('cost_approval_available'))
                            <div class="alert alert-warning" style="display:flex; flex-wrap:wrap; gap:10px; align-items:flex-end;">
                                <div style="flex:1 1 260px;">
                                    <strong>Needs approval.</strong> The cost differs too much from the last confirmed production of this product.
                                    Check the quantities; if they are right, send it to an approver — nothing is posted until it is approved.
                                </div>
                                <div style="min-width:220px;">
                                    <label style="font-size:12px; margin-bottom:2px;">Approver</label>
                                    <select name="approver_id" id="approver_id" class="form-control form-control-sm">
                                        <option value="">Select approver</option>
                                        @foreach (session('approvers', []) as $ap)
                                            <option value="{{ $ap->id }}" {{ (string) old('approver_id') === (string) $ap->id ? 'selected' : '' }}>{{ $ap->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <input type="hidden" name="send_for_approval" id="send_for_approval" value="0">
                                <button type="submit" class="btn btn-warning btn-sm"
                                        onclick="if (!document.getElementById('approver_id').value) { alert('Select an approver.'); return false; } document.getElementById('send_for_approval').value = 1;">
                                    <i class="mdi mdi-send"></i> Send for approval
                                </button>
                            </div>
                        @endif

                        <!-- Submit Button -->
                        <div class="submitbutton d-flex align-items-center" style="gap:8px;">
                            <button type="submit" class="btn btn-primary submit">Update and Confirm <i class="fas fa-save"></i></button>
                            @if($production->status == 1)
    <a href="{{ route('production.cancel.pending', $production->id) }}" 
       class="btn btn-danger " 
       title="Cancel Pending Production"
       onclick="return confirm('Are you sure you want to cancel this production?')">
        <i class="mdi mdi-close-circle"></i> Cancel 
    </a>
@endif
                        </div>
                       
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection
@section('script')
<script>
    $(document).ready(function() {

        // Remove Button
        $('#componentTable').on('click', '.btn-danger', function() {
        // Remove the row containing the clicked button
        $(this).closest('tr').remove();
    });

    // Remove button functionality for By-products Table
    $('#byProductsTable').on('click', '.btn-danger', function() {
        // Remove the row containing the clicked button
        $(this).closest('tr').remove();
    });

    // ..........................
    $('#product_id').change(function() {
        var productId = $(this).val();
        console.log(productId);
        if(productId != 0) {
            if (productId != 0) {
            $.ajax({
                url: '{{ route("get-units", ":productId") }}'.replace(':productId', productId),
                type: 'GET',
                success: function(data) {
                    // Clear the units dropdown
                    $('#unit').empty();
                    $('#unit').append('<option value="0">Select Unit</option>');
                    
                    // Populate the units dropdown
                    $.each(data.units, function(index, unit) {
                        $('#unit').append('<option value="' + unit.id + '">' + unit.name + '</option>');
                    });
                },
                error: function(xhr) {
                    console.error(xhr);
                }
            });
        } else {
            // Clear the units dropdown if no product is selected
            $('#unit').empty();
            $('#unit').append('<option value="0">Select Unit</option>');
        }

            $.ajax({
                url: '{{ route("get-product-details", ":productId") }}'.replace(':productId', productId),  // Route to the controller function
         
                method: 'GET',
                success: function(response) {
                    // Clear previous rows
                    $('#componentTable tbody').empty();
                    $('#byProductsTable tbody').empty();

                    // Populate components
                   
                    response.components.forEach(function(component) {
                        $('#componentTable tbody').append(`
                            <tr>
                                <td>
                                    <select class="form-control component-select" name="bom_product_id[]">
                                        <option value="${component.bom_product_id}" selected>${component.product_name}</option>
                                    </select>
                                </td>
                                <td>
                                    <select class="form-control" name="bom_unit[]">
                                        <option value="${component.bom_unit}">${component.unit_name}</option>
                                    </select>
                                </td>
                                <td>
                                 <input type="hidden" class="form-control bom_base_quantity" name="bom_base_quantity[]" value="${component.base_quandity}" style="border:none;">
                                    <input type="text" class="form-control bom_quantity" name="bom_quantity[]" value="${component.bom_quantity}" style="border:none;">
                                </td>
                                <td>
                            <input type="text" class="form-control" name="bom_actual_quantity[]" value="0" style="border:none;">
                            </td>
                                <td>
                                    <button type="button" class="btn btn-danger">Remove</button>
                                </td>
                            </tr>
                        `);
                    });

                    // Populate by-products
                    response.byProducts.forEach(function(byProduct) {
                        $('#byProductsTable tbody').append(`
                            <tr>
                                <td>
                                    <select class="form-control component-select" name="by_product_id[]">
                                        <option value="${byProduct.by_product_id}" selected>${byProduct.product_name}</option>
                                    </select>
                                </td>
                                <td>
                                    <select class="form-control" name="by_unit[]">
                                        <option value="${byProduct.by_unit}">${byProduct.unit_name}</option>
                                    </select>
                                </td>
                                <td>
                                 <input type="hidden" class="form-control by_base_quantity" name="by_base_quantity[]" value="${byProduct.base_quandity}" style="border:none;">
                                    <input type="text" class="form-control by_quantity" name="by_quantity[]" value="${byProduct.by_quantity}" style="border:none;">
                                </td>
                                 <td>
                            <input type="text" class="form-control" name="by_actual_quantity[]" value="0" style="border:none;">
                            </td>
                                <td>
                                    <button type="button" class="btn btn-danger">Remove</button>
                                </td>
                            </tr>
                        `);
                    });

                    // Initialise AJAX select2 on the rebuilt rows
                    window.initComponentSelect2 && window.initComponentSelect2($('#componentTable'));
                    window.initComponentSelect2 && window.initComponentSelect2($('#byProductsTable'));
                }
            });
        }
    });
    $('#shift_id').change(function() {
        var shiftId = $(this).val();
        if (shiftId != 0) {
            $.ajax({
                url: '{{ route("get-shift-details") }}',
                type: 'GET',
                data: { shift_id: shiftId },
                success: function(response) {
                    // Populate shift hours and labor hour cost
                    $('#shift_hours').val(response.shift_hours);
                    $('#labor_hour_cost').val(response.labor_hour_cost);
                    calculateLaborCost();
                }
            });
        } else {
            $('#shift_hours').val('');
            $('#labor_hour_cost').val('');
            $('#labor_cost').val('');
        }
    });
    $('#no_of_labourse').on('input', function() {
        calculateLaborCost();
    });

    function calculateLaborCost() {
        var shiftHours = parseFloat($('#shift_hours').val()) || 0;
        var laborHourCost = parseFloat($('#labor_hour_cost').val()) || 0;
        var noOfLabors = parseFloat($('#no_of_labourse').val()) || 0;

        var laborCost = shiftHours * laborHourCost * noOfLabors;
        $('#labor_cost').val(laborCost.toFixed(2)); // Update the labor cost field
    }
});

$(document).ready(function() {
    $('#componentTable').on('change', 'select[name="bom_product_id[]"]', function() {
        let productId = $(this).val();
        let row = $(this).closest('tr');

        // Clear the Unit dropdown
        row.find('select[name="bom_unit[]"]').html('<option value="">Select Unit</option>');

        if (productId) {
            // AJAX request to fetch units based on the selected product
            $.ajax({
                url: '{{ route("get-units", ":productId") }}'.replace(':productId', productId),  // Route to the controller function
                type: 'GET',
                success: function(response) {
                    if (response.units.length > 0) {
                        response.units.forEach(function(unit) {
                            row.find('select[name="bom_unit[]"]').append(`<option value="${unit.id}">${unit.name}</option>`);
                        });
                    }
                },
                error: function() {
                    alert('Failed to load units.');
                }
            });
        }
    });

    // Add new row functionality
    $('#addComponentRowBtn').on('click', function() {
        let newRow = `
            <tr>
                <td>
                    <select class="form-control component-select" name="bom_product_id[]">
                        <option value="0">Select Product</option>
                    </select>
                </td>
                <td>
                    <select class="form-control" name="bom_unit[]">
                        <option value="">Select Unit</option>
                    </select>
                </td>
                <td>
                    <input type="text" name="bom_quantity[]" class="form-control" value="1" >
                </td>
                  <td>
                    <input type="text" name="bom_actual_quantity[]" class="form-control" value="1" >
                </td>
            </tr>
        `;
        $('#componentTable tbody').append(newRow);
        window.initComponentSelect2($('#componentTable tbody tr:last-child'));
    });
});

</script>
<!-- <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.1.0-beta.1/js/select2.min.js"></script> -->
<!-- <link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.1.0-beta.1/css/select2.min.css" rel="stylesheet" /> -->
<script>


$(document).ready(function() {
    // ⚡ PERF: select2 loads products on demand (max 30 per search) instead of
    // the page rendering the full product list into every dropdown.
    function ajaxSelect2Options(url) {
        return {
            placeholder: 'Select a product',
            allowClear: true,
            width: '100%',
            minimumInputLength: 2,
            ajax: {
                url: url,
                dataType: 'json',
                delay: 250,
                data: function (params) { return { q: params.term }; },
                processResults: function (data) { return { results: data }; },
                cache: true
            }
        };
    }

    // Main product: Finished / Semi-Finished only
    $('#product_id').select2(ajaxSelect2Options('{{ route("search.products") }}'));

    // Components and by-products: any stock item. Pass a container to only
    // initialise new rows instead of re-initialising the whole page.
    window.initComponentSelect2 = function ($scope) {
        ($scope || $(document)).find('select.component-select').each(function () {
            if ($(this).hasClass('select2-hidden-accessible')) return; // already initialised
            $(this).select2(ajaxSelect2Options('{{ route("search.components") }}'));
        });
    };
    window.initComponentSelect2();

    // Fill each row's unit dropdown with that product's units, keeping the
    // saved unit selected. One request per distinct product, shared by rows.
    let unitRequestCache = {};
    function fetchUnits(productId) {
        if (!unitRequestCache[productId]) {
            unitRequestCache[productId] = $.ajax({
                url: '{{ route("get-units", ":productId") }}'.replace(':productId', productId),
                type: 'GET'
            });
        }
        return unitRequestCache[productId];
    }
    function prePopulateUnits(tableSel, productName, unitName) {
        $(tableSel + ' tbody tr').each(function () {
            let row = $(this);
            let productId = row.find('select[name="' + productName + '"]').val();
            let unitSelect = row.find('select[name="' + unitName + '"]');
            let selectedUnitId = unitSelect.val();
            if (!productId || productId == 0) return;
            fetchUnits(productId).then(function (response) {
                if (!response.units || !response.units.length) return; // keep the saved unit as-is
                unitSelect.html('<option value="">Select Unit</option>');
                response.units.forEach(function (unit) {
                    let selected = (unit.id == selectedUnitId) ? 'selected' : '';
                    unitSelect.append(`<option value="${unit.id}" ${selected}>${unit.name}</option>`);
                });
            }, function (xhr) {
                console.error('Error loading units:', xhr);
            });
        });
    }
    prePopulateUnits('#componentTable', 'bom_product_id[]', 'bom_unit[]');
    prePopulateUnits('#byProductsTable', 'by_product_id[]', 'by_unit[]');
    $('#byProductsTable').on('change', 'select[name="by_product_id[]"]', function() {
        let productId = $(this).val();
        let row = $(this).closest('tr');

        // Clear the Unit dropdown
        row.find('select[name="by_unit[]"]').html('<option value="">Select Unit</option>');

        if (productId) {
            // AJAX request to fetch units based on the selected product
            $.ajax({
                url: '{{ route("get-units", ":productId") }}'.replace(':productId', productId),  // Route to the controller function
                type: 'GET',
                success: function(response) {
                    if (response.units.length > 0) {
                        response.units.forEach(function(unit) {
                            row.find('select[name="by_unit[]"]').append(`<option value="${unit.id}">${unit.name}</option>`);
                        });
                    }
                },
                error: function() {
                    alert('Failed to load units.');
                }
            });
        }
    });

    // Add new row functionality
    $('#addByProductRowBtn').on('click', function() {
        let newRow = `
            <tr>
                <td>
                    <select class="form-control component-select" name="by_product_id[]">
                        <option value="0">Select Product</option>
                    </select>
                </td>
                <td>
                    <select class="form-control" name="by_unit[]">
                        <option value="">Select Unit</option>
                    </select>
                </td>
                <td>
                    <input type="text" name="by_quantity[]" class="form-control" value="1" >
                </td>
                 <td>
                    <input type="text" name="by_actual_quantity[]" class="form-control" value="1" >
                </td>
            </tr>
        `;
        $('#byProductsTable tbody').append(newRow);
        window.initComponentSelect2($('#byProductsTable tbody tr:last-child'));
    });
    document.getElementById('mainQuantity').addEventListener('input', function() {
    // (2026-12-13) standard = (good + damaged) × quantity per 1 unit made (BOM line ÷ BOM header quantity)
    let quantity = ((parseFloat(this.value) || 0) + (parseFloat(this.dataset.damaged) || 0)) || 1;
    [['.bom_quantity', '.bom_base_quantity'], ['.by_quantity', '.by_base_quantity']].forEach(function (pair) {
        document.querySelectorAll(pair[0]).forEach(function(input) {
            let base = input.closest('tr').querySelector(pair[1]);
            let per = base ? parseFloat(base.value) : NaN;
            if (!(per > 0)) return;   // per-unit quantity not known: keep the line as it is
            input.value = (quantity * per).toFixed(3);
        });
    });
});

});

(document.querySelector('form.form-sample') || document.createElement('form')).addEventListener('submit', function (e) {
    const shift = document.getElementById('shift_id');
    if (shift.value === "") {
        e.preventDefault(); // Prevent form submission
        shift.setCustomValidity("Please select a valid shift.");
    } else {
        shift.setCustomValidity(""); // Reset the custom validity
    }
});




</script>

<!-- <script>
    $(document).ready(function() {
        $('select[name="bom_product_id[]"]').select2({
            placeholder: 'Select a product',
            allowClear: true
        });

        
    });
</script> -->
@include('production.partials.batch-picker', ['production' => $production ?? null])
<script>
/* Live Production Cost + Stock Consumption: follows component quantities, the
   main quantity and the batch selection on this page (nothing is saved). */
(function () {
    var url = @json(route('production.confirm-preview', $production->id));
    var $form = $('#confirmCostBody').closest('form');
    if (!$form.length) return;
    var sel = '[name="quantity"],[name="bom_product_id[]"],[name="bom_unit[]"],[name="bom_actual_quantity[]"],[name^="bom_batches["]';
    var last = null, timer = null, xhr = null;

    function sig() {
        return $form.find(sel).map(function () { return this.name + '=' + $(this).val(); }).get().join('&');
    }
    function state(html) { $('.confirm-preview-state').html(html); }

    function refresh() {
        if (xhr) xhr.abort();
        var data = $form.find(sel).serializeArray();
        data.push({ name: '_token', value: $form.find('[name="_token"]').val() || $('meta[name="csrf-token"]').attr('content') });
        state('<i class="mdi mdi-loading mdi-spin"></i> Updating for the quantities on screen…');
        xhr = $.post(url, $.param(data)).done(function (r) {
            if (!r || !r.success) { state('<span style="color:#be123c">' + ((r && r.message) || 'Could not update the preview.') + '</span>'); return; }
            $('#confirmCostBody').html(r.cost_body);
            $('#confirmCostFoot').html(r.cost_foot);
            $('#confirmStockBody').html(r.stock_body);
            var t = new Date();
            var msg = 'Updated ' + t.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' }) + ' — follows the quantities and batches on screen.';
            if (r.warnings && r.warnings.length) msg += '<div style="color:#be123c;margin-top:2px;"><i class="mdi mdi-alert-outline"></i> ' + r.warnings.map(function (w) { return $('<i>').text(w).html(); }).join('<br>') + '</div>';
            state(msg);
        }).fail(function (x, s) {
            if (s !== 'abort') state('<span style="color:#be123c">Could not update the preview — the tabs show the quantities from when the page was opened.</span>');
        });
    }

    // Quantities are also changed by the page's own scripts (main qty → components)
    // and the batch picker writes hidden fields without events, so watch the values.
    setInterval(function () {
        var s = sig();
        if (last === null) { last = s; return; }
        if (s !== last) { last = s; clearTimeout(timer); timer = setTimeout(refresh, 500); }
    }, 600);
})();
</script>
@endsection