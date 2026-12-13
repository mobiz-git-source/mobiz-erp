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
                      <form class="form-sample prod-form" action="{{ route('production.pending.update', $production->id) }}" method="post">
                        @csrf
                        {{-- Header --}}
                        <div class="pf-header">
                        <div class="pf-grid">
                            <div class="pf-field span-4 pf-wide">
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
                            <div class="pf-field span-1">
                                <label class="required">BOM No</label>
                                <select class="form-control" disabled>
                                    @foreach($bom as $bm)
                                        <option value="{{ $bm->id }}" {{ $bm->id == $production->bom_id ? 'selected' : '' }}>{{ $bm->invoice_no }}</option>
                                    @endforeach
                                </select>
                                <input type="hidden" name="bom_no" value="{{ $production->bom_id }}">
                            </div>
                            <div class="pf-field span-2">
                                <label>Location</label>
                                <input type="text" class="form-control" name="production_store"
                                       value="{{ $production->warehousee->name ?? 'N/A' }}" readonly />
                            </div>
                            <div class="pf-field span-1">
                                <label class="required">Good Qty</label>
                                <input type="text" class="form-control" placeholder="Quantity" name="quantity" required
                                       value="{{ $production->quantity }}" id="mainQuantity" />
                            </div>
                            <div class="pf-field span-1">
                                <label title="Units produced but damaged — they go to this location's damage warehouse on confirm">Damaged</label>
                                <input type="text" class="form-control" name="damaged_quantity" id="damagedQuantity" autocomplete="off"
                                       value="{{ old('damaged_quantity', (float) ($production->damaged_quantity ?? 0)) }}" />
                            </div>
                            <div class="pf-field span-2">
                                <label class="required">PR No</label>
                                <input type="text" class="form-control" name="pro_no" required value="{{ $production->invoice_no }}" readonly />
                            </div>
                            @if(!empty($isPackingWc))
                                {{-- Packing: dates PRINTED on the label instead of the production / expiry date.
                                     Empty = print the normal dates. Changing them also applies to reprints. --}}
                                <div class="pf-field span-2">
                                    <label title="Becomes the production date (label, stock, reports); the system date is kept as original">Label Prod Date</label>
                                    <input type="date" class="form-control" name="label_prod_date" id="label_prod_date"
                                           value="{{ old('label_prod_date', $production->original_prod_date ? \Carbon\Carbon::parse($production->in_date)->toDateString() : '') }}">
                                </div>
                                <div class="pf-field span-2">
                                    <label title="Printed on the label instead of the expiry date">Label Expiry Date</label>
                                    <input type="date" class="form-control" name="label_expiry_date" id="label_expiry_date"
                                           value="{{ old('label_expiry_date', $production->original_expiry_date && $production->expiry_date ? \Carbon\Carbon::parse($production->expiry_date)->toDateString() : '') }}">
                                </div>
                                <div class="pf-field span-2">
                                    <label title="Printed on the label and used for stock instead of batch {{ $production->original_batch_no ?: $production->batch_no }}. Filled from the label prod date; you can change it.">Label Batch No</label>
                                    <input type="text" class="form-control" name="label_batch_no" id="label_batch_no" maxlength="50"
                                           value="{{ old('label_batch_no', $production->original_batch_no ? $production->batch_no : '') }}" placeholder="Set label prod date">
                                </div>
                            @endif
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
                                        <a class="nav-link" id="by-products-tab" data-toggle="tab" href="#labour-cost" role="tab" aria-controls="labour-cost" aria-selected="false">Labour Cost</a>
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
                                            @foreach($production->detail as $detail)
                                                <tr>
                                                    <td>
                                                        {{-- ⚡ PERF: only the selected component is rendered; select2 searches the rest via AJAX --}}
                                                        <select class="form-control component-select" name="bom_product_id[]">
                                                            <option value="{{ $detail->bom_product_id }}" selected>{{ optional($products->get($detail->bom_product_id))->name ?? 'Select Product' }}</option>
                                                        </select>
                                                    </td>
                                                    <td >
                                                        {{-- Selected unit only; the product's full unit list is loaded by get-units after page load --}}
                                                        <select class="form-control" name="bom_unit[]">
                                                            <option value="{{ $detail->bom_unit }}" selected>{{ optional($units->get($detail->bom_unit))->name }}</option>
                                                        </select>
                                                    </td>
                                                    <td>
                                                    <input type="hidden" class="form-control bom_base_quantity" name="bom_base_quantity[]" value="{{ $perUnit['c'][$detail->id] ?? 0 }}" style="border:none;">
                                                        <input type="text" class="form-control bom_quantity" name="bom_quantity[]" value="{{ $detail->bom_quantity }}" readonly>
                                                    </td>
                                                    <td>
                                                        <input type="text" class="form-control" name="bom_actual_quantity[]" value="{{ $detail->bom_actual_quantity }}" style="border:none;">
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
                                            @foreach($production->bydetail as $byDetail)
                                                <tr>
                                                    <td>
                                                        <select class="form-control component-select" name="by_product_id[]">
                                                            <option value="{{ $byDetail->by_product_id }}" selected>{{ optional($products->get($byDetail->by_product_id))->name ?? 'Select Product' }}</option>
                                                        </select>
                                                    </td>
                                                    <td>
                                                        <select class="form-control" name="by_unit[]">
                                                            <option value="{{ $byDetail->by_unit }}" selected>{{ optional($units->get($byDetail->by_unit))->name }}</option>
                                                        </select>
                                                    </td>
                                                    <td>
                                                    <input type="hidden" class="form-control by_base_quantity" name="by_base_quantity[]" value="{{ $perUnit['b'][$byDetail->id] ?? 0 }}" style="border:none;">
                                                        <input type="text" class="form-control by_quantity" name="by_quantity[]" value="{{ $byDetail->by_quantity }}" readonly>
                                                    </td>
                                                    <td>
                                                        <input type="text" class="form-control" name="by_actual_quantity[]" value="{{ $byDetail->by_actual_quantity }}" style="border:none;">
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


                                </div>
                            </div>
                        </div>

                        <!-- Submit Button -->
                        <div class="submitbutton">
                            <button type="submit" class="btn btn-primary mb-2 submit">Update <i class="fas fa-save"></i></button>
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
    // Initialize Select2
    let existingUnitId = "{{ $production->unit }}";
    // ⚡ PERF: select2 loads products on demand (max 30 per search) instead of
    // the page rendering the full product list into every dropdown.
    function ajaxSelect2Options(url, placeholder) {
        return {
            placeholder: placeholder,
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
    function initMainProductSelect2() {
        $('#product_id').select2(ajaxSelect2Options('{{ route("search.products") }}', 'Select a product'));
    }

    // Components and by-products: any stock item. Pass a container to only
    // initialise new rows instead of re-initialising the whole page.
    function initComponentSelect2($scope) {
        ($scope || $(document)).find('select.component-select').each(function () {
            if ($(this).hasClass('select2-hidden-accessible')) return; // already initialised
            $(this).select2(ajaxSelect2Options('{{ route("search.components") }}', 'Select a product'));
        });
    }

    initMainProductSelect2();
    initComponentSelect2();

    // One get-units request per distinct product, shared by every row that
    // uses it (several rows can have the same component).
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

    // Pre-populate component units when page loads (for existing rows)
    function prePopulateComponentUnits() {
        $('#componentTable tbody tr').each(function() {
            let row = $(this);
            let productSelect = row.find('select[name="bom_product_id[]"]');
            let selectedProductId = productSelect.val();
            let selectedUnitId = row.find('select[name="bom_unit[]"]').val();
            
            if (selectedProductId && selectedProductId != 0) {
                fetchUnits(selectedProductId).then(function(response) {
                        let unitSelect = row.find('select[name="bom_unit[]"]');
                        unitSelect.html('<option value="">Select Unit</option>');
                        
                        if (response.units && response.units.length > 0) {
                            response.units.forEach(function(unit) {
                                let selected = (unit.id == selectedUnitId) ? 'selected' : '';
                                unitSelect.append(`<option value="${unit.id}" ${selected}>${unit.name}</option>`);
                            });
                        }
                }, function(xhr) {
                        console.error('Error loading units:', xhr);
                });
            }
        });
    }

    // Pre-populate by-product units when page loads (for existing rows)
    function prePopulateByProductUnits() {
        $('#byProductsTable tbody tr').each(function() {
            let row = $(this);
            let productSelect = row.find('select[name="by_product_id[]"]');
            let selectedProductId = productSelect.val();
            let selectedUnitId = row.find('select[name="by_unit[]"]').val();
            
            if (selectedProductId && selectedProductId != 0) {
                fetchUnits(selectedProductId).then(function(response) {
                        let unitSelect = row.find('select[name="by_unit[]"]');
                        unitSelect.html('<option value="">Select Unit</option>');
                        
                        if (response.units && response.units.length > 0) {
                            response.units.forEach(function(unit) {
                                let selected = (unit.id == selectedUnitId) ? 'selected' : '';
                                unitSelect.append(`<option value="${unit.id}" ${selected}>${unit.name}</option>`);
                            });
                        }
                }, function(xhr) {
                        console.error('Error loading units:', xhr);
                });
            }
        });
    }

    // Call pre-populate functions on page load
    prePopulateComponentUnits();
    prePopulateByProductUnits();

    // Product change handler - for main product
    $('#product_id').change(function() {
        var productId = $(this).val();
        console.log('Selected product ID:', productId);
        
        if(productId != 0) {
            // Load units for main product
            $.ajax({
                url: '{{ route("get-units", ":productId") }}'.replace(':productId', productId),
                type: 'GET',
              success: function(data) {
    $('#unit').empty();
    $('#unit').append('<option value="">Select Unit</option>');

    if (data.units && data.units.length > 0) {
        data.units.forEach(function(unit) {
            let selected = (unit.id == existingUnitId) ? 'selected' : '';
            $('#unit').append(
                `<option value="${unit.id}" ${selected}>${unit.name}</option>`
            );
        });
    }
}
,

                error: function(xhr) {
                    console.error('Error loading units:', xhr);
                }
            });

            // Load BOM details
            $.ajax({
                url: '{{ route("get-product-details", ":productId") }}'.replace(':productId', productId),
                method: 'GET',
                success: function(response) {
                    // Clear previous rows
                    $('#componentTable tbody').empty();
                    $('#byProductsTable tbody').empty();

                    // Populate components
                    if (response.components && response.components.length > 0) {
                        response.components.forEach(function(component) {
                            let row = `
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
                                        <input type="hidden" class="form-control bom_base_quantity" name="bom_base_quantity[]" value="${component.base_quandity || 1}" style="border:none;">
                                        <input type="text" class="form-control bom_quantity" name="bom_quantity[]" value="${component.bom_quantity}" readonly>
                                    </td>
                                    <td>
                                        <input type="text" class="form-control" name="bom_actual_quantity[]" value="0" style="border:none;">
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-danger btn-sm">Remove</button>
                                    </td>
                                </tr>
                            `;
                            $('#componentTable tbody').append(row);
                        });
                    }

                    // Populate by-products
                    if (response.byProducts && response.byProducts.length > 0) {
                        response.byProducts.forEach(function(byProduct) {
                            let row = `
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
                                        <input type="hidden" class="form-control by_base_quantity" name="by_base_quantity[]" value="${byProduct.base_quandity || 1}" style="border:none;">
                                        <input type="text" class="form-control by_quantity" name="by_quantity[]" value="${byProduct.by_quantity}" readonly>
                                    </td>
                                    <td>
                                        <input type="text" class="form-control" name="by_actual_quantity[]" value="0" style="border:none;">
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-danger btn-sm">Remove</button>
                                    </td>
                                </tr>
                            `;
                            $('#byProductsTable tbody').append(row);
                        });
                    }

                    // Initialise Select2 (AJAX) for the new rows only
                    initComponentSelect2($('#componentTable'));
                    initComponentSelect2($('#byProductsTable'));
                    
                    // Pre-populate units for new rows
                    prePopulateComponentUnits();
                    prePopulateByProductUnits();
                },
                error: function(xhr) {
                    console.error('Error loading product details:', xhr);
                    alert('Failed to load product details.');
                }
            });
        } else {
            // Clear units dropdown if no product selected
            $('#unit').empty();
            $('#unit').append('<option value="0">Select Unit</option>');
        }
    });

    // Component table - product change handler
    $('#componentTable').on('change', 'select[name="bom_product_id[]"]', function() {
        let productId = $(this).val();
        let row = $(this).closest('tr');
        let unitSelect = row.find('select[name="bom_unit[]"]');

        // Clear the Unit dropdown
        unitSelect.html('<option value="">Select Unit</option>');

        if (productId && productId != 0) {
            // AJAX request to fetch units based on the selected product
            $.ajax({
                url: '{{ route("get-units", ":productId") }}'.replace(':productId', productId),
                type: 'GET',
                success: function(response) {
                    if (response.units && response.units.length > 0) {
                        response.units.forEach(function(unit) {
                            unitSelect.append(`<option value="${unit.id}">${unit.name}</option>`);
                        });
                    }
                },
                error: function(xhr) {
                    console.error('Error loading units:', xhr);
                    alert('Failed to load units.');
                }
            });
        }
    });

    // By-products table - product change handler
    $('#byProductsTable').on('change', 'select[name="by_product_id[]"]', function() {
        let productId = $(this).val();
        let row = $(this).closest('tr');
        let unitSelect = row.find('select[name="by_unit[]"]');

        // Clear the Unit dropdown
        unitSelect.html('<option value="">Select Unit</option>');

        if (productId && productId != 0) {
            // AJAX request to fetch units based on the selected product
            $.ajax({
                url: '{{ route("get-units", ":productId") }}'.replace(':productId', productId),
                type: 'GET',
                success: function(response) {
                    if (response.units && response.units.length > 0) {
                        response.units.forEach(function(unit) {
                            unitSelect.append(`<option value="${unit.id}">${unit.name}</option>`);
                        });
                    }
                },
                error: function(xhr) {
                    console.error('Error loading units:', xhr);
                    alert('Failed to load units.');
                }
            });
        }
    });

    // Remove row functionality for Component Table
    $('#componentTable').on('click', '.btn-danger', function() {
        $(this).closest('tr').remove();
    });

    // Remove row functionality for By-products Table
    $('#byProductsTable').on('click', '.btn-danger', function() {
        $(this).closest('tr').remove();
    });

    // Add new component row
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
                    <input type="hidden" class="form-control bom_base_quantity" name="bom_base_quantity[]" value="1" style="border:none;">
                    <input type="text" class="form-control bom_quantity" name="bom_quantity[]" value="1" readonly>
                </td>
                <td>
                    <input type="text" class="form-control" name="bom_actual_quantity[]" value="0" style="border:none;">
                </td>
                <td>
                    <button type="button" class="btn btn-danger btn-sm">Remove</button>
                </td>
            </tr>
        `;
        $('#componentTable tbody').append(newRow);
        
        // Initialize Select2 for the new row
        initComponentSelect2($('#componentTable tbody tr:last-child'));
    });

    // Add new by-product row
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
                    <input type="hidden" class="form-control by_base_quantity" name="by_base_quantity[]" value="1" style="border:none;">
                    <input type="text" class="form-control by_quantity" name="by_quantity[]" value="1" readonly>
                </td>
                <td>
                    <input type="text" class="form-control" name="by_actual_quantity[]" value="0" style="border:none;">
                </td>
                <td>
                    <button type="button" class="btn btn-danger btn-sm">Remove</button>
                </td>
            </tr>
        `;
        $('#byProductsTable tbody').append(newRow);
        
        // Initialize Select2 for the new row
        initComponentSelect2($('#byProductsTable tbody tr:last-child'));
    });

    // Main quantity change handler - update component and by-product quantities
    // Label dates: picking a label production date proposes the label expiry
    // with the production's own shelf life (editable).
    $('#label_prod_date').on('change', function () {
        var lp = this.value, $le = $('#label_expiry_date');
        if (!lp || $le.val()) return;
        var days = {{ (($production->original_prod_date ?: $production->in_date) && ($production->original_expiry_date ?: $production->expiry_date)) ? max(1, \Carbon\Carbon::parse($production->original_prod_date ?: $production->in_date)->c2DiffInDays(\Carbon\Carbon::parse($production->original_expiry_date ?: $production->expiry_date))) : 364 }};
        var d = new Date(lp); d.setDate(d.getDate() + days);
        $le.val(d.toISOString().slice(0, 10));
    });
    // Label batch: real batch with the label prod date in place of its date
    // (20261015D + 14-Oct → 20261014D). A value the user typed is kept.
    (function () {
        var batchNo = @json((string) ($production->original_batch_no ?: $production->batch_no)), $lb = $('#label_batch_no');
        var auto = $lb.val();
        var labelBatch = function (b, lp) { var m = /^([A-Za-z]*)(\d{8}|\d{6})([\s\S]*)$/.exec(b || ''); if (!lp || !m) return lp ? (b || '') : ''; var ymd = lp.replace(/-/g, ''); return m[1] + (m[2].length === 8 ? ymd : ymd.slice(2)) + m[3]; };
        $('#label_prod_date').on('change', function () {
            if ($lb.val() && $lb.val() !== auto) return;
            var lp = this.value;
            auto = labelBatch(batchNo, lp);
            $lb.val(auto);
        });
    })();

    // Components are planned for GOOD + DAMAGED units.
    $('#damagedQuantity').on('input', function () { $('#mainQuantity').trigger('input'); });
    $('#mainQuantity').on('input', function() {
        let quantity = ((parseFloat($(this).val()) || 0) + (parseFloat($('#damagedQuantity').val()) || 0)) || 1;
        
        // (2026-12-13) standard = quantity × quantity per 1 unit made (BOM line ÷ BOM header quantity)
        [['.bom_quantity', '.bom_base_quantity'], ['.by_quantity', '.by_base_quantity']].forEach(function (pair) {
            $(pair[0]).each(function() {
                let per = parseFloat($(this).closest('tr').find(pair[1]).val());
                if (!(per > 0)) return;   // per-unit quantity not known: keep the line as it is
                $(this).val((quantity * per).toFixed(3));
            });
        });
    });

    // Shift change handler
    $('#shift_id').change(function() {
        var shiftId = $(this).val();
        if (shiftId != 0) {
            $.ajax({
                url: '{{ route("get-shift-details") }}',
                type: 'GET',
                data: { shift_id: shiftId },
                success: function(response) {
                    $('#shift_hours').val(response.shift_hours);
                    $('#labor_hour_cost').val(response.labor_hour_cost);
                    calculateLaborCost();
                },
                error: function(xhr) {
                    console.error('Error loading shift details:', xhr);
                }
            });
        } else {
            $('#shift_hours').val('');
            $('#labor_hour_cost').val('');
            $('#labor_cost').val('');
        }
    });

    // No of labours input handler
    $('#no_of_labourse').on('input', function() {
        calculateLaborCost();
    });

    // Calculate labor cost
    function calculateLaborCost() {
        var shiftHours = parseFloat($('#shift_hours').val()) || 0;
        var laborHourCost = parseFloat($('#labor_hour_cost').val()) || 0;
        var noOfLabors = parseFloat($('#no_of_labourse').val()) || 0;

        var laborCost = shiftHours * laborHourCost * noOfLabors;
        $('#labor_cost').val(laborCost.toFixed(2));
    }

    // Form validation
    $('form').on('submit', function(e) {
        const shift = $('#shift_id');
        if (shift.val() === "" || shift.val() == "0") {
            e.preventDefault();
            shift.focus();
            alert("Please select a valid shift.");
            return false;
        }
    });
//     if ($('#product_id').val() && $('#product_id').val() != 0) {
//     $('#product_id').trigger('change');
// }
});
</script>
@endsection