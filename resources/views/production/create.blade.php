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
.prod-form .pf-field label.pf-check {
    display: flex !important; align-items: center; gap: 8px;
    height: var(--pf-h, 34px); margin: 0 !important; padding: 0 10px !important;
    border: 1px solid var(--pf-border, #dfe2ea); border-radius: 6px; background: #fff;
    text-transform: none !important; letter-spacing: 0 !important;
    font-size: 13px !important; font-weight: 500 !important; color: var(--pf-text, #1f2937) !important; cursor: pointer;
}
.prod-form .pf-field label.pf-check input { width: 16px; height: 16px; margin: 0; accent-color: var(--pf-accent, #4b49ac); }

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
.prod-form #damagedQuantity,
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
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>New Production</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    <!-- Header body -->
                    <div class="row">
                        <div class="col-6">
                            
                        </div>
                        <div class="col-6 heading" style="text-align:end;">
                            @include('partials.back-link', ['url' => url('list/production')])
                        </div>
                    </div>
                    <!-- End header -->

                    <div class="col-xl-12 col-md-12 col-sm-12 col-12">
                       @if ($errors->any())
<div class="alert alert-danger">
    <strong>Validation Errors:</strong>
    <ul>
        @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif

@if (session('error'))
    <div class="alert alert-danger">
        {{ session('error') }}
    </div>
@endif 

@if (session('success'))
    <div class="alert alert-success">
        {{ session('success') }}
    </div>
@endif
                    </div>
@if(session('jsAlert'))
    <script>
        alert(@json(session('jsAlert')));
        // optional: if you want to automatically focus or scroll to the form:
        // document.getElementById('your-form-id')?.scrollIntoView();
    </script>
@endif
                    <!-- @if ($errors->any())
    <div class="alert alert-danger">
        <strong>There were some issues with your input:</strong>
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif -->

<!-- @if (session('error'))
    <div class="alert alert-danger">
        {{ session('error') }}
    </div>
@endif

@if (session('success'))
    <div class="alert alert-success">
        {{ session('success') }}
    </div>
@endif -->


<!-- close -->
             
                    <hr>
                    <!-- main body -->
                    <form id="invoiceConfirmation" class="form-sample prod-form" action="{{url('production-store')}}" method="post">
                    {{csrf_field()}}

                    <input type="hidden" class="form-control"  name="production_no" required value="{{$productionOrderId}}" id="production_no" />
                    <input type="hidden" class="form-control"  name="shift_date" required value="{{$shift_date}}" id="shift_date" />
                    @if(!empty($lateAdjustment))
                        {{-- Late production (Production Adjustment) for a shift that is already closed --}}
                        <input type="hidden" name="late_adjustment_id" value="{{ $lateAdjustment->id }}">
                        <div class="alert alert-warning" style="margin-bottom:12px;">
                            <strong>Late production · {{ $lateAdjustment->adjustment_no }}</strong> —
                            for {{ sys_date($lateAdjustment->shift_date) }} · {{ optional($cuShift)->name }} (shift already closed).
                            It is saved with today's date and is ready to confirm. Shift items the shift's other productions
                            already used are not taken from stock again.
                        </div>
                    @endif
                    
                    {{-- (2026-11-08) packing BOM in a non-packing unit: production can't be saved from it --}}
                    <div class="alert alert-danger" id="bomProblem" style="margin-bottom:12px; {{ empty($bomProblem) ? 'display:none;' : '' }}">
                        <i class="mdi mdi-block-helper"></i> <strong>This BOM can't be used.</strong>
                        <span id="bomProblemText">{{ $bomProblem ?? '' }}</span>
                        <a id="bomProblemLink" href="{{ !empty($bom) ? route('bom.edit', $bom->id) : '#' }}" target="_blank">Edit the BOM</a>, then reload this page.
                    </div>
                    {{-- Header --}}
                    <div class="pf-header">
                    <div class="pf-grid">
                        <div class="pf-field form-group span-5 pf-wide">
                            <label class="required">Product</label>
                            <select class="form-control" name="product_id" id="product_id">
                                @foreach($products as $product)
                                <option value="{{ $product->id }}"
                                    data-shelf-unit="{{ $product->shelf_life_unit }}"
                                    data-shelf-value="{{ $product->shelf_life_value }}"
                                    data-alternate-name-export="{{ $product->alternate_name_export }}">
                                    {{ $product->name }}
                                </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="pf-field form-group span-1">
                            <label class="required">Unit</label>
                            <select class="form-control" name="unit" id="unit">
                                @foreach($units as $unit)
                                <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="pf-field form-group span-2">
                            <label class="required">BOM No</label>
                            <select class="form-control" name="bom_no" id="bom_no">
                                <option value="">Select BOM</option>
                                @foreach($bomList as $list)
                                    <option value="{{ $list->id }}" {{ isset($bom) && $bom && $bom->id == $list->id ? 'selected' : '' }}>{{ $list->invoice_no }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="pf-field form-group span-2">
                            <label class="required">Good Qty</label>
                            <input type="text" class="form-control" placeholder="0.000" name="quantity" required value="{{ old('quantity') }}" id="mainQuantity" />
                        </div>
                        <div class="pf-field form-group span-2">
                            <label title="Units produced but damaged — they go to this location's damage warehouse">Damaged Qty</label>
                            <input type="text" class="form-control" placeholder="0.000" name="damaged_quantity" value="{{ old('damaged_quantity', 0) }}" id="damagedQuantity" autocomplete="off" />
                        </div>
                        @php $isPackingWc = \App\Http\Controllers\MobizErpController::production_isPackingValue($workCenter->is_packing ?? null); @endphp
                        <div class="pf-field form-group span-2">
                            <label class="required">Work Center</label>
                            <input type="text" class="form-control" name="workCenter" id="workCenter" value="{{ $workCenter->name }}" data-packing="{{ $isPackingWc ? 1 : 0 }}" readonly>
                        </div>

                        <div class="pf-field form-group span-2">
                            <label class="required" title="Set automatically from the shift date and shift. To print a different batch, use Label Batch No.">Batch No</label>
                            <input type="text" class="form-control" name="batch_no" id="batch_no" readonly>
                        </div>
                        <div class="pf-field form-group span-2">
                            <label>Expiry Date</label>
                            {{-- Submitted value stays Y-m-d for the controller; the visible box uses the system date format (sys_date) --}}
                            <input type="hidden" name="expiry_date" id="expiry_date">
                            <input type="text" class="form-control" id="expiry_date_display" readonly>
                        </div>
                        {{-- Label fields: packing work centres only (is_packing = 1 / Yes). Rendered always and
                             toggled by JS, because the work centre can change with the BOM; hidden = disabled,
                             so nothing is sent for non-packing productions. --}}
                            {{-- Packing only: dates to PRINT on the label when they differ from the
                                 real production date (e.g. packing today what was made yesterday).
                                 Leave empty to print the normal production / expiry dates. --}}
                            <div class="pf-field form-group span-2 pack-only {{ $isPackingWc ? '' : 'd-none' }}">
                                <label title="Becomes the production date (label, stock, reports); the system date is kept as original">Label Prod Date</label>
                                <input type="date" class="form-control" name="label_prod_date" id="label_prod_date" value="{{ old('label_prod_date') }}">
                            </div>
                            <div class="pf-field form-group span-2 pack-only {{ $isPackingWc ? '' : 'd-none' }}">
                                <label title="Printed on the label and used for stock (the system expiry is kept as original)">Label Expiry Date</label>
                                <input type="date" class="form-control" name="label_expiry_date" id="label_expiry_date" value="{{ old('label_expiry_date') }}">
                            </div>
                            <div class="pf-field form-group span-2 pack-only {{ $isPackingWc ? '' : 'd-none' }}">
                                <label title="Printed on the label and used for stock instead of the batch no (the system batch is kept as original). Filled from the label prod date; you can change it.">Label Batch No</label>
                                <input type="text" class="form-control" name="label_batch_no" id="label_batch_no" maxlength="50" value="{{ old('label_batch_no') }}" placeholder="Set label prod date">
                            </div>
                        <div class="pf-field form-group span-2 d-none" id="typeWrapper">
                            <label class="col-form-label required">Type</label>
                            <select class="form-control" name="type" id="type">
                                <option value="default">Default</option>
                                <option value="export">Export</option>
                                <option value="private">Private</option>
                                <option value="local">Local</option>
                            </select>
                        </div>
                        {{-- Distributor (only for Export / Private). JS toggles .required on .col-form-label --}}
                        <div class="pf-field form-group span-4 d-none" id="distributorWrapper">
                            <label class="col-form-label">Distributor</label>
                            <select class="form-control select2" name="distributor_id" id="distributor_id">
                                <option value="">-- Select Distributor --</option>
                            </select>
                        </div>
                        {{-- Label option: print our manufacturer details on the label (default yes).
                             Hidden 0 + checkbox 1, so unticking really sends 0. --}}
                        <div class="pf-field form-group span-4 pack-only {{ $isPackingWc ? '' : 'd-none' }}" id="manufacturerWrapper">
                            <label>Label</label>
                            <input type="hidden" name="manufacturer_details_required" value="0">
                            <label class="pf-check" for="manufacturer_details_required">
                                <input type="checkbox" name="manufacturer_details_required" id="manufacturer_details_required" value="1"
                                       {{ (string) old('manufacturer_details_required', '1') === '1' ? 'checked' : '' }}>
                                <span>Print manufacturer details on label</span>
                            </label>
                        </div>
                    </div>
                    </div>
<!-- tab detail -->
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
                <a class="nav-link" id="labour-cost-tab" data-toggle="tab" href="#labour-cost" role="tab" aria-controls="labour-cost" aria-selected="false">Labour Cost</a>
            </li>
        </ul>
        <div class="tab-content">
            <!-- Components Tab -->
            <div class="tab-pane fade show active" id="components" role="tabpanel" aria-labelledby="components-tab">
                <table class="table pf-table" id="componentTable">
                    <thead>
                        <tr>
                            <th>Component</th>
                            <th class="col-unit">Unit</th>
                            <th class="num-col">To Consume</th>
                            <th class="num-col">Actual</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($components as $compone)
                        <tr>
                            <td>
                                <select class="form-control " name="bom_product_id[]">
                                <option value="{{ $compone->bom_product_id }}">{{ $compone->product_name }}</option>
                                </select>
                            </td>
                            <td>
                                <select class="form-control" name="bom_unit[]">
                                <option value="{{ $compone->bom_unit }}">{{ $compone->unit_name }}</option>
                                </select>
                            </td>
                            <td>
                                <input type="hidden" class="form-control bom_base_quantity" name="bom_base_quantity[]" value="{{ $compone->base_quandity }}" style="border:none;">
                                <input type="text" class="form-control bom_quantity" name="bom_quantity[]" value="{{ $compone->bom_quantity }}" readonly>
                            </td>
                            <td>
                                <input type="text" class="form-control bom_actual_quantity" name="bom_actual_quantity[]" value="0" style="border:none;">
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
                            <th class="col-unit">Unit</th>
                            <th class="num-col">To Consume</th>
                            <th class="num-col">Actual</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($byProducts as $byProduct)
                        <tr>
                            <td>
                                <select class="form-control " name="by_product_id[]">
                                <option value="{{ $byProduct->by_product_id }}">{{ $byProduct->product_name }}</option>
                                </select>
                            </td>
                            <td>
                                <select class="form-control" name="by_unit[]">
                                <option value="{{ $byProduct->by_unit }}">{{ $byProduct->unit_name }}</option>
                                </select>
                            </td>
                            <td>
                                <input type="hidden" class="form-control by_base_quantity" name="by_base_quantity[]" value="{{ $byProduct->base_quandity }}" style="border:none;">
                                <input type="text" class="form-control by_quantity" name="by_quantity[]" value="{{ $byProduct->by_quantity }}" readonly>
                            </td>
                            <td>
                                <input type="text" class="form-control by_actual_quantity" name="by_actual_quantity[]" value="0" style="border:none;">
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Labour Cost Tab -->
            <div class="tab-pane fade" id="labour-cost" role="tabpanel" aria-labelledby="labour-cost-tab">
                <table class="table pf-table" id="labour-costTable">
                    <thead>
                        <tr>
                            <th>Shift</th>
                            <th class="num-col">No of Labours</th>
                            <th class="num-col">Shift Hours</th>
                            <!-- <th>Labour Hour Cost</th>
                            <th>Labour Cost</th> -->
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>
                            <input type="hidden" name="shift_name" id="shift_name" value="{{ $cuShift->name ?? '' }}">
                                <select class="form-control" name="shift_id" id="shift_id" required>
                                
                                    @foreach($shift as $shft)
                                        <option value="{{ $shft->id }}" data-name="{{ $shft->name }}">{{ $shft->name }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td>
                                <input type="text" class="form-control" name="no_of_labourse" id="no_of_labourse">
                            </td>
                            <td>
                                <input type="text" class="form-control" name="shift_hours" id="shift_hours" readonly>
                                <input type="hidden" name="labor_hour_cost" id="labor_hour_cost">
                                <input type="hidden" name="labor_cost" id="labor_cost">
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

 <!-- tab end -->
 <div class="submitbutton">
                            <button type="submit" class="btn btn-primary mb-2 submit" id="submitBtn" title="Shortcut: Ctrl+Enter or Ctrl+S">Submit <i class="fas fa-save"></i></button>
                            <span class="text-muted" style="font-size:12px; margin-left:8px;">Ctrl+Enter to submit</span>
                        </div>
                    </form>
                    <!-- main body close -->
                </div>
            </div>
        </div>
    </div>
</div>

@endsection
@section('script')

<script>
    // (2026-11-08) a packing BOM in a non-packing unit blocks the save (the server would refuse it anyway)
    function showBomProblem(msg, url) {
        var box = document.getElementById('bomProblem');
        if (!box) return;
        document.getElementById('bomProblemText').textContent = msg || '';
        if (url) document.getElementById('bomProblemLink').href = url;
        box.style.display = msg ? '' : 'none';
        window.bomBlocked = !!msg;
        var b = document.getElementById('submitBtn');
        if (b) { b.disabled = !!msg; b.title = msg ? 'Fix the BOM first' : 'Shortcut: Ctrl+Enter or Ctrl+S'; }
    }
    document.addEventListener('DOMContentLoaded', function () {
        @if(!empty($bomProblem)) showBomProblem(@json($bomProblem), null); @endif
    });
</script>
<script>
    // work_center.is_packing → '1' / '0' (accepts 1, Yes, true)
    function packingFlag(v) {
        v = String(v == null ? '' : v).trim().toLowerCase();
        return (v === '1' || v === 'yes' || v === 'true') ? '1' : '0';
    }
    // Label fields + manufacturer checkbox: packing work centres only.
    // Hidden inputs are disabled so they aren't submitted.
    function applyPackingVisibility() {
        var isPacking = String($('#workCenter').attr('data-packing')) === '1';
        $('.pack-only').toggleClass('d-none', !isPacking)
            .find('input, select, textarea').prop('disabled', !isPacking);
    }
</script>
<script>
    $(document).ready(function() {
    $('#invoiceConfirmation').on('submit', function(e) {
        console.log('Form submitted');
        
        // Validate required fields
        let isValid = true;
        $('.required').each(function() {
            const field = $(this).closest('.form-group').find('select, input');
            if (!field.val() || field.val() === '') {
                isValid = false;
                field.addClass('is-invalid');
                console.log('Missing required field:', field.attr('name'));
            } else {
                field.removeClass('is-invalid');
            }
        });

        if (!isValid) {
            e.preventDefault();
            alert('Please fill all required fields');
            return false;
        }

        // Disable submit button to prevent double submission
        let submitButton = $('#submitBtn');
        submitButton.prop('disabled', true);
        submitButton.html('Submitting... <i class="fas fa-spinner fa-spin"></i>');
        
        console.log('Form validation passed, submitting...');
    });

    // Remove any existing form submission handlers that might interfere
    $('#invoiceConfirmation').off('submit').on('submit', function(e) {
        // Let the above handler take care of it
    });
    // Work Center change
 checkWorkCenterType();
    
    // Since it's readonly, no change event needed, but if you have a way to change it, keep this:
    $('#workCenter').on('change', function () {
        checkWorkCenterType();
    });
    
    function checkWorkCenterType() {
        let workCenterValue = $('#workCenter').val().toLowerCase();

        // Label fields + manufacturer checkbox: packing work centres only.
        // Hidden inputs are disabled so they aren't submitted.
        applyPackingVisibility();
        
        // Check if it contains "packing" (case-insensitive)
        if (workCenterValue.includes('packing')) {
            $('#typeWrapper').removeClass('d-none');
        } else {
            $('#typeWrapper').addClass('d-none');
            $('#distributorWrapper').addClass('d-none');
            $('#type').val('');
            $('#distributor_id').val('').trigger('change');
        }
    }


// Type change
$('#type').on('change', function () {
    let type = $(this).val();

    if (type === 'export' || type === 'private') {
        $('#distributorWrapper').removeClass('d-none');
    } else {
        $('#distributorWrapper').addClass('d-none');
        $('#distributor_id').val('').trigger('change');
    }
});


});
</script>
<script>
$(document).ready(function () {

    // Format a JS Date exactly like PHP sys_date(). The server renders a known
    // date (31 Jan 2000) through sys_date(); we read the pattern from that
    // sample, so the display always follows the app's configured format.
    const SYS_DATE_SAMPLE = @json(sys_date('2000-01-31'));
    const MONTHS = ['January','February','March','April','May','June','July','August','September','October','November','December'];
    function formatSysDate(d) {
        let pattern = String(SYS_DATE_SAMPLE || '');
        if (!pattern) {
            return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
        }
        pattern = pattern
            .replace('JANUARY', '{MMMMU}').replace('January', '{MMMM}')
            .replace('JAN', '{MMMU}').replace('Jan', '{MMM}')
            .replace('2000', '{YYYY}').replace('31', '{DD}')
            .replace('01', '{MM}').replace('00', '{YY}');
        const full = MONTHS[d.getMonth()];
        return pattern
            .replace('{MMMMU}', full.toUpperCase()).replace('{MMMM}', full)
            .replace('{MMMU}', full.substr(0, 3).toUpperCase()).replace('{MMM}', full.substr(0, 3))
            .replace('{YYYY}', d.getFullYear()).replace('{YY}', String(d.getFullYear()).slice(-2))
            .replace('{DD}', String(d.getDate()).padStart(2, '0'))
            .replace('{MM}', String(d.getMonth() + 1).padStart(2, '0'));
    }

    function calculateExpiryDate() {
        let shiftDate = $('#shift_date').val();
        if (!shiftDate) return;

        let selectedProduct = $('#product_id option:selected');

        let shelfUnit  = selectedProduct.data('shelf-unit');
        let shelfValue = parseFloat(selectedProduct.data('shelf-value'));

        if (!shelfUnit || !shelfValue) {
            $('#expiry_date').val('');
            $('#expiry_date_display').val('');
            return;
        }

        let mfgDate = new Date(shiftDate);
        let expiryDate = new Date(mfgDate);

       if (shelfUnit.toLowerCase() === 'days') {
    expiryDate.setDate(expiryDate.getDate() + shelfValue);
} else if (shelfUnit.toLowerCase() === 'months') {
    expiryDate.setMonth(expiryDate.getMonth() + shelfValue);
} else if (shelfUnit.toLowerCase() === 'years') {
    expiryDate.setMonth(
        expiryDate.getMonth() + (shelfValue * 12)
    );
}


/* 🔥 MINUS 1 DAY AFTER CALCULATION */
expiryDate.setDate(expiryDate.getDate() - 1);


        let yyyy = expiryDate.getFullYear();
        let mm = String(expiryDate.getMonth() + 1).padStart(2, '0');
        let dd = String(expiryDate.getDate()).padStart(2, '0');

        $('#expiry_date').val(`${yyyy}-${mm}-${dd}`);       // submitted (Y-m-d)
        $('#expiry_date_display').val(formatSysDate(expiryDate)); // shown (sys_date format)
    }
    // Shared with the export-check script below, which also calls it on
    // product change (it used to throw "calculateExpiryDate is not defined").
    window.calculateExpiryDate = calculateExpiryDate;

    // ✅ ADD THESE TWO LINES HERE 👇👇
    calculateExpiryDate(); // on page load

    $('#product_id').on('change', function () {
        calculateExpiryDate(); // on product change
    });

});
</script>

<script>
    document.getElementById('invoiceConfirmation').addEventListener('submit', function () {
        let submitButton = document.getElementById('submitBtn');
        submitButton.disabled = true; // Disable the button
        submitButton.innerHTML = 'Submitting... <i class="fas fa-spinner fa-spin"></i>'; // Optional spinner
    });
</script>

<script>
    $(document).ready(function() {
        function initializeSelect2() {
            $('.select2').select2({
                placeholder: 'Select a product',
                allowClear: true,
                width: '100%' 
            });
        }
        initializeSelect2();
   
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
    $(document).on('click', '.start-btn', function () {
    // Get the product ID from the data attribute
    const productId = $(this).data('product-id');
    
    // Trigger AJAX to fetch product details
    $.ajax({
        url: '{{ route("get-product-details", ":productId") }}'.replace(':productId', productId),
        method: 'GET',
        success: function (response) {
            // Clear previous rows
            $('#componentTable tbody').empty();
            $('#byProductsTable tbody').empty();

            // Populate BOM dropdown
            $('#bom_no').empty();
            $('#unit').empty();
            $('#product_id').empty();
            $('#workCenter').val('');
            
            $('#workCenter').val(response.workCenter.name)
                .attr('data-packing', packingFlag(response.workCenter.is_packing));
            applyPackingVisibility();
            $.each(response.bomList, function (index, bom) {
                $('#bom_no').append('<option value="' + bom.id + '">' + bom.invoice_no + '</option>');
            });
 
            // Populate the units dropdown
             $.each(response.units, function(index, unit) {
                        $('#unit').append('<option value="' + unit.id + '">' + unit.name + '</option>');
             });
            $.each(response.products, function(index, product) {
                        $('#product_id').append('<option value="' + product.id + '">' + product.name + '</option>');
            });
            // Populate components
            response.components.forEach(function (component) {
                $('#componentTable tbody').append(`
                    <tr>
                        <td>
                            <select class="form-control select2" name="bom_product_id[]">
                                <option value="${component.bom_product_id}">${component.product_name}</option>
                            </select>
                        </td>
                        <td>
                            <select class="form-control" name="bom_unit[]">
                                <option value="${component.bom_unit}">${component.unit_name}</option>
                            </select>
                        </td>
                        <td>
                            <input type="hidden" class="form-control bom_base_quantity" name="bom_base_quantity[]" value="${component.base_quandity}" style="border:none;">
                            <input type="text" class="form-control bom_quantity" name="bom_quantity[]" value="${component.bom_quantity}" style="border:none;" readonly>
                        </td>
                        <td>
                            <input type="text" class="form-control" name="bom_actual_quantity[]" value="0" style="border:none;">
                        </td>
                    </tr>
                `);
            });

            // Populate by-products
            response.byProducts.forEach(function (byProduct) {
                $('#byProductsTable tbody').append(`
                    <tr>
                        <td>
                            <select class="form-control select2" name="by_product_id[]">
                                <option value="${byProduct.by_product_id}">${byProduct.product_name}</option>
                            </select>
                        </td>
                        <td>
                            <select class="form-control" name="by_unit[]">
                                <option value="${byProduct.by_unit}">${byProduct.unit_name}</option>
                            </select>
                        </td>
                        <td>
                            <input type="hidden" class="form-control by_base_quantity" name="by_base_quantity[]" value="${byProduct.base_quandity}" style="border:none;">
                            <input type="text" class="form-control by_quantity" name="by_quantity[]" value="${byProduct.by_quantity}" style="border:none;" readonly>
                        </td>
                        <td>
                            <input type="text" class="form-control" name="by_actual_quantity[]" value="0" style="border:none;">
                        </td>
                    </tr>
                `);
            });
        },
        error: function (xhr, status, error) {
            console.error('Error fetching product details:', error);
        }
    });
});

$('#bom_no').on('change', function () {

    let bomId = $(this).val();
    let productId = $('#product_id').val();

    if (!bomId) {
        return;
    }

    $.ajax({
        url: '{{ route("get-product-details", ":productId") }}'
                .replace(':productId', productId),
        type: 'GET',
        data: {
            bom_id: bomId
        },
        success: function (response) {

            // Update Work Center
            $('#workCenter').val(
                response.workCenter ? response.workCenter.name : ''
            ).attr('data-packing', packingFlag(response.workCenter ? response.workCenter.is_packing : ''));

            // Update Unit
            $('#unit').empty();
            $.each(response.units, function(index, unit) {
                $('#unit').append(
                    '<option value="' + unit.id + '">' +
                    unit.name +
                    '</option>'
                );
            });

            // Update Components
            $('#componentTable tbody').empty();

            $.each(response.components, function(index, component) {

                $('#componentTable tbody').append(`
                    <tr>
                        <td>
                            <select class="form-control" name="bom_product_id[]">
                                <option value="${component.bom_product_id}">
                                    ${component.product_name}
                                </option>
                            </select>
                        </td>

                        <td>
                            <select class="form-control" name="bom_unit[]">
                                <option value="${component.bom_unit}">
                                    ${component.unit_name}
                                </option>
                            </select>
                        </td>

                        <td>
                            <input type="hidden"
                                   class="bom_base_quantity"
                                   name="bom_base_quantity[]"
                                   value="${component.base_quandity}">
                            <input type="text"
                                   class="form-control bom_quantity"
                                   name="bom_quantity[]"
                                   value="${component.bom_quantity}"
                                   readonly>
                        </td>

                        <td>
                            <input type="text"
                                   class="form-control"
                                   name="bom_actual_quantity[]"
                                   value="0">
                        </td>
                    </tr>
                `);
            });

            // Update By Products
            $('#byProductsTable tbody').empty();

            $.each(response.byProducts, function(index, byProduct) {

                $('#byProductsTable tbody').append(`
                    <tr>
                        <td>
                            <select class="form-control" name="by_product_id[]">
                                <option value="${byProduct.by_product_id}">
                                    ${byProduct.product_name}
                                </option>
                            </select>
                        </td>

                        <td>
                            <select class="form-control" name="by_unit[]">
                                <option value="${byProduct.by_unit}">
                                    ${byProduct.unit_name}
                                </option>
                            </select>
                        </td>

                        <td>
                            <input type="hidden"
                                   class="by_base_quantity"
                                   name="by_base_quantity[]"
                                   value="${byProduct.base_quandity}">
                            <input type="text"
                                   class="form-control by_quantity"
                                   name="by_quantity[]"
                                   value="${byProduct.by_quantity}"
                                   readonly>
                        </td>

                        <td>
                            <input type="text"
                                   class="form-control"
                                   name="by_actual_quantity[]"
                                   value="0">
                        </td>
                    </tr>
                `);
            });

            // Recheck packing type visibility
            checkWorkCenterType();
            showBomProblem(response.bomProblem, response.bomEditUrl);
        }
    });

});
    // $('#componentTable').on('change', 'select[name="bom_product_id[]"]', function() {
    //     let productId = $(this).val();
    //     let row = $(this).closest('tr');

    //     // Clear the Unit dropdown
    //     row.find('select[name="bom_unit[]"]').html('<option value="">Select Unit</option>');

    //     if (productId) {
    //         // AJAX request to fetch units based on the selected product
    //         $.ajax({
    //             url: '{{ route("get-units", ":productId") }}'.replace(':productId', productId),  // Route to the controller function
    //             type: 'GET',
    //             success: function(response) {
    //                 if (response.units.length > 0) {
    //                     response.units.forEach(function(unit) {
    //                         row.find('select[name="bom_unit[]"]').append(`<option value="${unit.id}">${unit.name}</option>`);
    //                     });
    //                 }
    //             },
    //             error: function() {
    //                 alert('Failed to load units.');
    //             }
    //         });
    //     }
    // });

    // Add new row functionality
    // $('#addComponentRowBtn').on('click', function() {
    //     let newRow = `
    //         <tr>
    //             <td>
    //                 <select class="form-control" name="bom_product_id[]">
    //                     <option value="0">Select Product</option>
    //                     @foreach($products as $product)
    //                         <option value="{{ $product->id }}">{{ $product->name }}</option>
    //                     @endforeach
    //                 </select>
    //             </td>
    //             <td>
    //                 <select class="form-control" name="bom_unit[]">
    //                     <option value="">Select Unit</option>
    //                 </select>
    //             </td>
    //             <td>
    //                 <input type="text" name="bom_quantity[]" class="form-control" value="1" >
    //             </td>
    //               <td>
    //                 <input type="text" name="bom_actual_quantity[]" class="form-control" value="1" >
    //             </td>
    //         </tr>
    //     `;
    //     $('#componentTable tbody').append(newRow);
    //     $(`#componentTable tbody tr:last-child .select2`).select2({
    //         placeholder: '-- Select Product --',
    //         allowClear: true
    //     });
    // });
});

</script>
<script>
$(document).ready(function() {
    // $('#byProductsTable').on('change', 'select[name="by_product_id[]"]', function() {
    //     let productId = $(this).val();
    //     let row = $(this).closest('tr');

    //     // Clear the Unit dropdown
    //     row.find('select[name="by_unit[]"]').html('<option value="">Select Unit</option>');

    //     if (productId) {
    //         // AJAX request to fetch units based on the selected product
    //         $.ajax({
    //             url: '{{ route("get-units", ":productId") }}'.replace(':productId', productId),  // Route to the controller function
    //             type: 'GET',
    //             success: function(response) {
    //                 if (response.units.length > 0) {
    //                     response.units.forEach(function(unit) {
    //                         row.find('select[name="by_unit[]"]').append(`<option value="${unit.id}">${unit.name}</option>`);
    //                     });
    //                 }
    //             },
    //             error: function() {
    //                 alert('Failed to load units.');
    //             }
    //         });
    //     }
    // });

    // Add new row functionality
    // $('#addByProductRowBtn').on('click', function() {
    //     let newRow = `
    //         <tr>
    //             <td>
    //                 <select class="form-control" name="by_product_id[]">
    //                     <option value="0">Select Product</option>
    //                     @foreach($products as $product)
    //                         <option value="{{ $product->id }}">{{ $product->name }}</option>
    //                     @endforeach
    //                 </select>
    //             </td>
    //             <td>
    //                 <select class="form-control" name="by_unit[]">
    //                     <option value="">Select Unit</option>
    //                 </select>
    //             </td>
    //             <td>
    //                 <input type="text" name="by_quantity[]" class="form-control" value="1" >
    //             </td>
    //              <td>
    //                 <input type="text" name="by_actual_quantity[]" class="form-control" value="1" >
    //             </td>
    //         </tr>
    //     `;
    //     $('#byProductsTable tbody').append(newRow);
    //     $(`#byProductsTable tbody tr:last-child .select2`).select2({
    //         placeholder: '-- Select Product --',
    //         allowClear: true
    //     });
    // });
    // Components are planned for GOOD + DAMAGED units (damaged ones were
    // produced too, so they consumed material).
    function rescaleForTotalQty() {
        document.getElementById('mainQuantity').dispatchEvent(new Event('input'));
    }
    document.getElementById('damagedQuantity').addEventListener('input', rescaleForTotalQty);
    // Label dates: picking a label production date proposes the label expiry with
// the same shelf life as the normal expiry (editable).
(function () {
    var lp = document.getElementById('label_prod_date'), le = document.getElementById('label_expiry_date');
    if (!lp || !le) return;
    lp.addEventListener('change', function () {
        if (!lp.value || le.value) return;
        var shift = document.getElementById('shift_date'), exp = document.getElementById('expiry_date');
        var days = 364;
        if (shift && shift.value && exp && exp.value) {
            days = Math.round((new Date(exp.value) - new Date(shift.value)) / 86400000) || 364;
        }
        var d = new Date(lp.value); d.setDate(d.getDate() + days);
        le.value = d.toISOString().slice(0, 10);
    });
})();
// Label batch: batch no (YYYYMMDD + shift letter) with the label prod date in
// place of the date, e.g. 20261015D + 14-Oct → 20261014D. Typed values are kept.
(function () {
    var lp = document.getElementById('label_prod_date'), lb = document.getElementById('label_batch_no'),
        bn = document.getElementById('batch_no');
    if (!lp || !lb || !bn) return;
    var auto = '';
    var labelBatch = function (b, lp) { var m = /^([A-Za-z]*)(\d{8}|\d{6})([\s\S]*)$/.exec(b || ''); if (!lp || !m) return lp ? (b || '') : ''; var ymd = lp.replace(/-/g, ''); return m[1] + (m[2].length === 8 ? ymd : ymd.slice(2)) + m[3]; };
    function propose() {
        if (lb.value && lb.value !== auto) return;          // user typed their own
        if (!lp.value) { lb.value = auto = ''; return; }
        auto = labelBatch(bn.value, lp.value);
        lb.value = auto;
    }
    lp.addEventListener('change', propose);
    bn.addEventListener('input', propose);
    var sh = document.getElementById('shift_id');
    if (sh) sh.addEventListener('change', function () { setTimeout(propose, 0); });
})();
document.getElementById('mainQuantity').addEventListener('input', function () {
    // Get the new quantity value, default to 1 if empty or invalid
    let quantity = ((parseFloat(this.value) || 0) + (parseFloat(document.getElementById('damagedQuantity').value) || 0)) || 1;

    // Update BOM component quantities
    document.querySelectorAll('.bom_quantity').forEach(function (input) {
        let baseQuantity = parseFloat(input.closest('tr').querySelector('.bom_base_quantity').value) || 1;
       
        input.value = (quantity * baseQuantity).toFixed(2); // Calculate and set value
    });

    // Update By-product quantities
    document.querySelectorAll('.by_quantity').forEach(function (input) {
        let baseQuantity = parseFloat(input.closest('tr').querySelector('.by_base_quantity').value) || 1;
        input.value = (quantity * baseQuantity).toFixed(2); // Calculate and set value
    });
});
document.getElementById('shift_id').addEventListener('change', function () {
    // Get the shift date from the hidden input field
    const shiftDateInput = document.getElementById('shift_date');
    
    if (!shiftDateInput || !shiftDateInput.value) {
        console.error('Shift date not found');
        return;
    }
    
    // Parse the shift date (assuming format is YYYY-MM-DD)
    const shiftDate = new Date(shiftDateInput.value);
    
    // Extract year, month, and day from shift date
    const year = shiftDate.getFullYear();
    const month = String(shiftDate.getMonth() + 1).padStart(2, '0');
    const day = String(shiftDate.getDate()).padStart(2, '0');
    const formattedDate = `${year}${month}${day}`;

    // Get the first letter of the selected shift name
    const selectedOption = this.options[this.selectedIndex];
    const shiftName = selectedOption.dataset.name || '';
    const firstLetter = shiftName.charAt(0).toUpperCase();

    // Combine shift date and first letter to form batch number
    const batchNo = `${formattedDate}${firstLetter}`;

    // Update the batch_no input field
    document.getElementById('batch_no').value = batchNo;
});
});

</script>
<script>
    const BASE_URL = "{{ url('/') }}";
</script>
<script>
$(document).ready(function () {

    $('#distributor_id').select2({
        placeholder: 'Select Distributor',
        allowClear: true,
        width: '100%',
        minimumInputLength: 1,   // 🔥 start searching after 1 char
        ajax: {
            url: BASE_URL + '/ajax/customers',
            dataType: 'json',
            delay: 250,

            // 🔥 SEND SEARCH TEXT TO BACKEND
            data: function (params) {
                return {
                    q: params.term   // search keyword
                };
            },

            // 🔥 FORMAT RESPONSE FOR SELECT2
            processResults: function (data) {
                return {
                    results: data
                };
            },

            cache: true
        }
    });

});
</script>


<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0/dist/js/select2.min.js"></script>
<script>

</script>
<script>
    document.addEventListener("DOMContentLoaded", function () {
        // Get shift date from hidden input field
        const shiftDateInput = document.getElementById('shift_date');
        
        if (!shiftDateInput || !shiftDateInput.value) {
            console.error('Shift date not found');
            return;
        }
        
        // Parse the shift date (assuming format is YYYY-MM-DD)
        const shiftDate = new Date(shiftDateInput.value);
        const year = shiftDate.getFullYear();
        const month = String(shiftDate.getMonth() + 1).padStart(2, '0');
        const day = String(shiftDate.getDate()).padStart(2, '0');
        const formattedDate = `${year}${month}${day}`;

        // Get shift name from hidden input field
        const shiftName = document.getElementById('shift_name').value;
        const firstLetter = shiftName ? shiftName.charAt(0).toUpperCase() : '';

        // Combine shift date and first letter to form batch number
        const batchNo = `${formattedDate}${firstLetter}`;

        // Update the batch_no input field
        document.getElementById('batch_no').value = batchNo;
    });
</script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
$(document).ready(function() {
    $('.form-sample').on('keydown', function(event) {
        // Plain Enter is blocked (stops accidental submits, e.g. from a scanner).
        // Ctrl+Enter (Cmd+Enter on Mac) submits instead.
        if (event.key === "Enter" && !(event.ctrlKey || event.metaKey)) {
            event.preventDefault();
            return false;
        }
    });
    // Submit shortcuts: Ctrl+Enter or Ctrl+S. Clicks the Submit button, so all the
    // normal checks run and a disabled button (e.g. export name missing) still blocks it.
    $(document).on('keydown', function (e) {
        var isEnter = e.key === 'Enter', isS = (e.key || '').toLowerCase() === 's';
        if (!(e.ctrlKey || e.metaKey) || !(isEnter || isS)) return;
        e.preventDefault();
        if ($('.swal2-container').length) return;            // an alert is open
        var $btn = $('#submitBtn');
        if (!$btn.prop('disabled')) $btn.trigger('click');
    });

    // Function to check if product has export name and show SweetAlert
    function checkProductExportNameWithAlert() {
        const selectedProduct = $('#product_id option:selected');
        const productName = selectedProduct.text();
        const exportName = selectedProduct.data('alternate-name-export');
        const selectedType = $('#type').val();
        
        console.log('Checking export name:', {selectedType, exportName, productName}); // Debug log
        
        // If Export type is selected and product has no alternate_name_export
        if (selectedType === 'export' && (!exportName || exportName.trim() === '')) {
            // Show SweetAlert error
            Swal.fire({
                icon: 'error',
                title: 'Export Name Required',
                html: `Product "<strong>${productName}</strong>" does not have an Export Name defined.<br><br>
                       Please update the product with an export name before proceeding with export production.`,
                confirmButtonText: 'OK',
                confirmButtonColor: '#d33'
            });
            
            // Disable submit button
            $('#submitBtn').prop('disabled', true);
            return false;
        } else {
            // Enable submit button (unless the BOM is blocked)
            $('#submitBtn').prop('disabled', !!window.bomBlocked);
            return true;
        }
    }

    // Type change event
    $('#type').on('change', function() {
        let type = $(this).val();
        console.log('Type changed to:', type); // Debug log

        if (type === 'export' || type === 'private') {
            $('#distributorWrapper').removeClass('d-none');
            // Make distributor required for export/private
            if (type === 'private') {
                $('#distributorWrapper .col-form-label').addClass('required');
            }
            // Check export name when type is changed to export
            if (type === 'export') {
                checkProductExportNameWithAlert();
            }
        } else {
            $('#distributorWrapper').addClass('d-none');
            // Remove required class when hidden
            $('#distributorWrapper .col-form-label').removeClass('required');
            $('#distributor_id').val('').trigger('change');
            $('#submitBtn').prop('disabled', !!window.bomBlocked);
        }
    });

    // Product change event
    $('#product_id').on('change', function() {
        console.log('Product changed, current type:', $('#type').val()); // Debug log
        if ($('#type').val() === 'export') {
            checkProductExportNameWithAlert();
        }
        if (window.calculateExpiryDate) window.calculateExpiryDate();
    });

    // Form submission validation
    $('#invoiceConfirmation').on('submit', function(e) {
        if (window.bomBlocked) { e.preventDefault(); e.stopImmediatePropagation(); document.getElementById('bomProblem').scrollIntoView({ behavior: 'smooth', block: 'center' }); return false; }
        console.log('Form submission triggered'); // Debug log
        
        // Check export name validation
        if ($('#type').val() === 'export') {
            const selectedProduct = $('#product_id option:selected');
            const productName = selectedProduct.text();
            const exportName = selectedProduct.data('alternate-name-export');
            
            console.log('Export validation:', {exportName, productName}); // Debug log
            
            if (!exportName || exportName.trim() === '') {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'Validation Error',
                    html: `Product "<strong>${productName}</strong>" requires an Export Name for export production.<br><br>
                           Please update the product or change the production type.`,
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#d33'
                });
                return false;
            }
        }
        
        // Validate required fields - ONLY VISIBLE ONES
        let isValid = true;
        let missingFields = [];
        
        $('.required').each(function() {
            const $label = $(this);
            const $formGroup = $label.closest('.form-group');
            const $field = $formGroup.find('select, input');
            const $parentCol = $label.closest('.col-md-4, .col-md-6, .col-lg-3, .col-md-3, .col-sm-9');
            
            // Check if the field or its parent containers are hidden
            let isVisible = true;
            
            // Check if the field itself is hidden
            if ($field.is(':hidden')) {
                isVisible = false;
            }
            
            // Check if any parent has d-none class
            if ($label.closest('.d-none').length > 0) {
                isVisible = false;
            }
            
            // Check if the form group is hidden
            if ($formGroup.closest('.d-none').length > 0) {
                isVisible = false;
            }
            
            // Check if the parent column has d-none
            if ($parentCol.length && $parentCol.hasClass('d-none')) {
                isVisible = false;
            }
            
            // Only validate visible fields
            if (isVisible) {
                const fieldValue = $field.val();
                if (!fieldValue || fieldValue === '') {
                    isValid = false;
                    $field.addClass('is-invalid');
                    missingFields.push($label.text().replace(':', ''));
                } else {
                    $field.removeClass('is-invalid');
                }
            }
        });

        if (!isValid) {
            e.preventDefault();
            const errorMessage = missingFields.length > 0 
                ? `Please fill all required fields: ${missingFields.join(', ')}`
                : 'Please fill all required fields';
            
            Swal.fire({
                icon: 'error',
                title: 'Required Fields Missing',
                text: errorMessage,
                confirmButtonText: 'OK'
            });
            return false;
        }

        // Disable submit button to prevent double submission
        let submitButton = $('#submitBtn');
        submitButton.prop('disabled', true);
        submitButton.html('Submitting... <i class="fas fa-spinner fa-spin"></i>');
    });
    
    // Initial check if type is already export on page load
    if ($('#type').val() === 'export') {
        checkProductExportNameWithAlert();
    }
});
</script>
@endsection