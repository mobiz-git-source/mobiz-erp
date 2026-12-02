@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
@php
    // Formats a unitTransactionSummary counts array (e.g.
    // ['Sales Invoice' => 3, 'Van Stock' => 2, ...]) into a short readable
    // string like "3 Sales Invoice, 2 Van Stock" for display next to a
    // locked unit's badge and in the top-of-page warning alert. Skips
    // categories with 0. Defined once at the top since it's used both in
    // the summary alert and later next to each unit's badge.
    $formatUnitSummary = function ($counts) {
        if (empty($counts)) {
            return '';
        }
        $parts = [];
        foreach ($counts as $label => $count) {
            if ($count > 0) {
                $parts[] = "{$count} {$label}";
            }
        }
        return implode(', ', $parts);
    };
@endphp
<style>
    input.largerCheckbox {
        width: 80px;
        height: 40px;
    }
    .required:after {
        content:" *"; 
        color: red;
    }
    /* Reduced spacing styles */
    .compact-form .form-group {
        margin-bottom: 0.5rem !important; 
    }
    .compact-form .col-md-4 {
        padding-left: 8px !important;
        padding-right: 8px !important;
    }
    .compact-form label {
        margin-bottom: 0.25rem !important;
        font-size: 0.9rem;
    }
    .compact-form .form-control {
        padding: 0.375rem 0.5rem !important;
        height: calc(1.5em + 0.75rem) !important;
    }
    .compact-form .form-control-lg {
        padding: 0.5rem 0.75rem !important;
        font-size: 1rem !important;
    }
    .section-title {
        margin-top: 0.5rem !important;
        margin-bottom: 0.5rem !important;
    }
    .compact-form .form-group label {
        margin-bottom: 0.1rem !important;
        line-height: 1.1 !important;
    }
    .compact-form .form-control,
    .compact-form .form-control-sm,
    .compact-form .form-control-lg {
        margin-top: 0 !important;
    }
    .compact-form .col-form-label {
        padding-top: 0 !important;
        padding-bottom: 0 !important;
    }
    .compact-form .row {
        margin-bottom: 0.25rem !important;
    }
    /* Unit table styles */
    .unit-row td {
        vertical-align: middle;
    }
    .additional-row td:first-child {
        text-align: center;
    }
    .compact-form .select2-container {
    width: 100% !important;
}

.compact-form .select2-container .select2-selection--single {
height: 38px !important;    border: 1px solid #ced4da;
}

.compact-form .select2-container .select2-selection--single .select2-selection__rendered {
height: 38px !important;   
}

.compact-form .select2-container .select2-selection--single .select2-selection__arrow {
height: 38px !important;}
/* Style for inactive units */
.unit-row.active-no {
    opacity: 0.7;
    background-color: #f5f5f5;
}

.unit-row.active-no td {
    border-bottom-color: #ddd;
}

/* Sellable column specific width */
.unit-row td:last-child,
.unit-row td:nth-last-child(2) {
    min-width: 80px;
}

/* For the sellable dropdown in the table */
.unit-row td select[name*="[is_sellable]"] {
    min-width: 65px;
    width: 100%;
}

/* Optional: Add a visual indicator for inactive units */
.unit-row.active-no .badge-active {
    background-color: #dc3545;
    color: white;
    font-size: 0.7rem;
    padding: 2px 8px;
    border-radius: 10px;
}

.unit-row:not(.active-no) .badge-active {
    background-color: #28a745;
    color: white;
    font-size: 0.7rem;
    padding: 2px 8px;
    border-radius: 10px;
}
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      {{-- (2026-11-22) rebuilt in sections like New Product / User Edit; field names and ids are unchanged, so the
           unit, rate-matrix and locking scripts below still work. --}}
      <style>
        .pc-grid { display:grid; grid-template-columns:minmax(0,1fr) 260px; gap:12px; align-items:start; }
        @media (max-width: 991px) { .pc-grid { grid-template-columns:minmax(0,1fr); } }
        .pc-card { background:#fff; border:1px solid var(--line); border-radius:14px; margin-bottom:12px; }
        .pc-card-h { display:flex; align-items:center; justify-content:space-between; gap:8px; padding:11px 16px; border-bottom:1px solid var(--line); }
        .pc-card-h h3 { margin:0; font-size:.9rem; font-weight:800; }
        .pc-card-h small { color:var(--muted); font-size:.72rem; }
        .pc-card-b { padding:14px 16px 4px; }
        .pc-fields { display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:0 14px; }
        .pc-pic { display:flex; flex-direction:column; align-items:center; gap:10px; padding-bottom:14px; }
        .pc-pic-box { width:100%; aspect-ratio:1/1; max-width:220px; border:1.5px dashed #cfd5e2; border-radius:14px; background:#f8f9fc;
          display:flex; align-items:center; justify-content:center; overflow:hidden; cursor:pointer; margin:0; text-transform:none !important; letter-spacing:0 !important; }
        .pc-pic-box img { width:100%; height:100%; object-fit:contain; background:#fff; display:none; }
        .pc-pic-box .ph { text-align:center; color:var(--muted); font-size:.78rem; font-weight:500; padding:10px; }
        .pc-pic-box .ph i { font-size:2rem; display:block; color:#b4b9c6; }
        .pc-pic-box.drag { border-color:var(--accent); background:#f3f6ff; }
        .pc-pic small { color:var(--muted); font-size:.7rem; text-align:center; }
        .pc-pic .pc-new { display:none; font-size:.72rem; font-weight:700; color:var(--good); text-align:center; overflow-wrap:anywhere; }
        .pc-units .table-responsive { border:0 !important; border-radius:0 !important; }
        .pc-foot { display:flex; justify-content:flex-end; gap:8px; position:sticky; bottom:0; background:rgba(255,255,255,.96);
          border-top:1px solid var(--line); padding:10px 0 4px; z-index:5; }
      </style>
      @php
        $pcImg = ($product->pro_image && !in_array($product->pro_image, ['default.jpg', 'defalut.jpg'], true) && file_exists(public_path('uploads/product/' . $product->pro_image)))
            ? url('/uploads/product/' . $product->pro_image) : null;
      @endphp
      <div class="mz-hero">
        <div><h1>{{ $product->name }}</h1><div class="mz-sub" style="color:rgba(255,255,255,.8)">Update product · {{ $product->code ?: 'no code' }}</div></div>
        <div class="mz-right">@include('partials.back-link', ['url' => route('product.index')])</div>
      </div>

      @if ($errors->any())
        <div class="alert alert-danger py-2 mb-2"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
      @endif
      @if(session('error'))<div class="alert alert-danger py-2 mb-2">{{ session('error') }}</div>@endif

      <form class="form-sample" id="pcForm" action="{{ route('product.update', $product->id) }}" method="post" enctype="multipart/form-data">
        {{ csrf_field() }}
        @method('PUT')
        <div class="pc-grid">
          <div>
            <div class="pc-card">
              <div class="pc-card-h"><h3>Product details</h3></div>
              <div class="pc-card-b pc-fields">
                <div class="form-group">
                  <label for="pc_code">Product code</label>
                  <input type="text" class="form-control" id="pc_code" placeholder="Product code" name="code" value="{{ old('code', $product->code) }}">
                </div>
                <div class="form-group">
                  <label for="pc_name" class="required">Name</label>
                  <input type="text" class="form-control" id="pc_name" placeholder="Product name" name="name" required value="{{ old('name', $product->name) }}">
                </div>
                <div class="form-group">
                  <label for="pc_alt">Alternate name</label>
                  <input type="text" class="form-control" id="pc_alt" placeholder="Alternate name" name="alternate_name" value="{{ old('alternate_name', $product->alternate_name) }}">
                </div>
                <div class="form-group">
                  <label for="pc_alt_exp">Alternate name – export</label>
                  <input type="text" class="form-control" id="pc_alt_exp" placeholder="Alternate name for export" name="alternate_name_export" value="{{ old('alternate_name_export', $product->alternate_name_export) }}">
                </div>
                <div class="form-group">
                  <label for="product_type" class="required">Product type</label>
                  <select class="form-control" id="product_type" name="product_type">
                    <option value="">-- Select product type --</option>
                    @foreach($productsetups as $setup)
                      <option value="{{ $setup->name }}" @selected(old('product_type', $product->product_type) == $setup->name)>{{ $setup->name }}</option>
                    @endforeach
                    {{-- (2026-11-16) the product's own type stays selectable even when it is not (or no longer) in Product Setup --}}
                    @if($product->product_type && !$productsetups->contains('name', $product->product_type))
                      <option value="{{ $product->product_type }}" @selected(old('product_type', $product->product_type) == $product->product_type)>{{ $product->product_type }} (not in Product Setup)</option>
                    @endif
                  </select>
                  @if($productsetups->isEmpty())
                    <small class="text-danger d-block mt-1">No product types are set up for this store. Add them in Product Setup first.</small>
                  @endif
                </div>
                <div class="form-group">
                  <label for="status" class="required">Status</label>
                  <select class="form-control" id="status" name="status">
                    <option value="1" @selected(old('status', $product->status) == 1)>Active</option>
                    <option value="0" @selected(old('status', $product->status) == 0)>Inactive</option>
                  </select>
                </div>
              </div>
            </div>

            <div class="pc-card">
              <div class="pc-card-h"><h3>Classification</h3></div>
              <div class="pc-card-b pc-fields">
                <div class="form-group">
                  <label for="category_id" class="required">Category</label>
                  <select class="form-control" id="category_id" name="category_id">
                    <option value="0">Select</option>
                    @foreach($category as $cat)
                      <option value="{{ $cat->id }}" @selected(old('category_id', $product->category_id) == $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="form-group">
                  <label for="sub_category_id" class="required">Sub category</label>
                  <select class="form-control" id="sub_category_id" name="sub_category_id">
                    <option value="0">Select</option>
                    @foreach($subCategory as $subCat)
                      <option value="{{ $subCat->id }}" @selected(old('sub_category_id', $product->sub_category_id) == $subCat->id)>{{ $subCat->name }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="form-group">
                  <label for="brand_id" class="required">Brand</label>
                  <select class="form-control" id="brand_id" name="brand_id">
                    @foreach($brand as $br)
                      <option value="{{ $br->id }}" @selected(old('brand_id', $product->brand_id) == $br->id)>{{ $br->name }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="form-group">
                  <label for="supplier_id" class="required">Supplier</label>
                  <select class="form-control select2s" id="supplier_id" name="supplier_id">
                    <option value="">-- Select supplier --</option>
                    @foreach($supplier as $sup)
                      <option value="{{ $sup->id }}" @selected(old('supplier_id', $product->supplier_id) == $sup->id)>{{ $sup->name }}</option>
                    @endforeach
                  </select>
                </div>
              </div>
            </div>

            <div class="pc-card">
              <div class="pc-card-h"><h3>Tax, accounts &amp; pricing</h3></div>
              <div class="pc-card-b pc-fields">
                <div class="form-group">
                  <label for="tax_id" class="required">Tax</label>
                  <select class="form-control" id="tax_id" name="tax_id">
                    @foreach($tax as $tx)
                      <option value="{{ $tx->id }}" @selected(old('tax_id', $product->tax_id) == $tx->id)>{{ $tx->name }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="form-group">
                  <label for="revenue_gl_id" class="required">Revenue GL</label>
                  <select class="form-control gl-select select2" id="revenue_gl_id" name="revenue_gl_id">
                    <option value="0" @selected(empty(old('revenue_gl_id', $product->revenue_gl_id)))>NULL</option>
                    @foreach($revenueAccounts as $account)
                      <option value="{{ $account->id }}" @selected(old('revenue_gl_id', $product->revenue_gl_id) == $account->id)>{{ $account->Code }} - {{ $account->name }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="form-group">
                  <label for="return_gl_id" class="required">Return GL</label>
                  <select class="form-control gl-select select2" id="return_gl_id" name="return_gl_id">
                    <option value="0" @selected(empty(old('return_gl_id', $product->return_gl_id)))>NULL</option>
                    @foreach($returnAccounts as $account)
                      <option value="{{ $account->id }}" @selected(old('return_gl_id', $product->return_gl_id) == $account->id)>{{ $account->Code }} - {{ $account->name }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="form-group">
                  <label for="supply_type" class="required">Supply type</label>
                  <select class="form-control" id="supply_type" name="supply_type">
                    @foreach(['Purchased', 'Supplied by Customer', 'Produced'] as $st)
                      <option value="{{ $st }}" @selected(old('supply_type', $product->supply_type) == $st)>{{ $st }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="form-group">
                  <label for="rate_change_allowed" class="required">Rate change allowed</label>
                  <select class="form-control" id="rate_change_allowed" name="rate_change_allowed">
                    <option value="YES" @selected(old('rate_change_allowed', $product->rate_change_allowed) == 'YES')>YES</option>
                    <option value="NO" @selected(old('rate_change_allowed', $product->rate_change_allowed) == 'NO')>NO</option>
                  </select>
                </div>
              </div>
            </div>

            <div class="pc-card">
              <div class="pc-card-h"><h3>Shelf life &amp; tracking</h3></div>
              <div class="pc-card-b pc-fields">
                <div class="form-group">
                  <label for="shelf_life_value" class="required">Shelf life</label>
                  <input type="number" step="0.01" min="0" class="form-control" id="shelf_life_value" name="shelf_life_value" value="{{ old('shelf_life_value', $product->shelf_life_value) }}">
                </div>
                <div class="form-group">
                  <label for="shelf_life_unit" class="required">Shelf life unit</label>
                  <select class="form-control" id="shelf_life_unit" name="shelf_life_unit">
                    <option value="">Select</option>
                    @foreach(['Days', 'Months', 'Years'] as $u)
                      <option value="{{ $u }}" @selected(old('shelf_life_unit', $product->shelf_life_unit) == $u)>{{ $u }}</option>
                    @endforeach
                  </select>
                </div>
                @foreach(['serial_barcode_required' => 'Serial barcode required', 'batch_code_required' => 'Batch code required', 'expiry_required' => 'Expiry required'] as $fld => $lbl)
                  <div class="form-group">
                    <label for="{{ $fld }}" class="required">{{ $lbl }}</label>
                    <select class="form-control" id="{{ $fld }}" name="{{ $fld }}">
                      <option value="YES" @selected(old($fld, $product->$fld) == 'YES')>YES</option>
                      <option value="NO" @selected(old($fld, $product->$fld) == 'NO')>NO</option>
                    </select>
                  </div>
                @endforeach
              </div>
            </div>
          </div>

          <div class="pc-card">
            <div class="pc-card-h"><h3>Picture</h3><small>optional</small></div>
            <div class="pc-card-b pc-pic">
              <label class="pc-pic-box" id="pcPicBox" for="pc_image" title="Choose a picture">
                <img src="{{ $pcImg ?? '' }}" alt="{{ $product->name }}" id="pcPicImg" @if($pcImg) style="display:block" @endif>
                <span class="ph" id="pcPicPh" @if($pcImg) style="display:none" @endif><i class="mdi mdi-image-plus"></i>Click or drop a picture here</span>
              </label>
              <input type="file" name="image" id="pc_image" accept="image/png,image/jpeg,image/webp,image/gif" style="display:none">
              <div class="pc-new" id="pcPicNew"></div>
              <div style="display:flex;gap:6px">
                <label for="pc_image" class="btn btn-sm btn-outline-primary mb-0" style="text-transform:none;letter-spacing:0;font-size:.76rem !important"><i class="mdi mdi-upload"></i> {{ $pcImg ? 'Change picture' : 'Select picture' }}</label>
                <button type="button" class="btn btn-sm btn-light" id="pcPicClear" style="display:none">Keep current</button>
              </div>
              <small>JPG, PNG, WEBP or GIF, up to 5 MB. Kept in its own proportions.</small>
            </div>
          </div>
        </div>

        <div class="pc-card pc-units">
            <!-- Unit Table Section - UPDATED -->
            <div class="table-responsive" style="padding:12px 16px">
                <div class="row mb-2">
                    <div class="col-md-6">
                        <h5 class="section-title mb-0">Unit Configuration</h5>
                    </div>
                    <div class="col-md-6 text-right">
                        <button type="button" class="btn btn-sm btn-success add-unit-row" id="addUnitRow">
                            <i class="fas fa-plus mr-1"></i> Add Unit
                        </button>
                    </div>
                </div>
                
                <table class="table table-hover mb-2" width="100%" id="unitTable">
                   <thead>
    <tr>
        <th width="5%">#</th>
        <th width="12%">Unit</th>
        <th width="8%">Qty</th>
        <th width="12%">Convertable Unit</th>
        <th width="10%">Conversion</th>
        <th width="12%">Rate</th>
        <th width="12%">Minimum Rate</th>
        <th width="15%">Barcode</th>
        <th width="12%">Rate Matrix</th>
         <th width="8%">Sellable</th>
        <th width="5%">Action</th>
    </tr>
</thead>
                    <tbody id="unitTableBody">
                        @php
                            $existingUnits = $product->displayexistingproduct;
                            $baseUnit = $existingUnits->where('base_unit', 'YES')->first();
                            $additionalUnits = $existingUnits->where('base_unit', 'NO')->sortBy('id');
                            $unitCounter = 0;
                        @endphp
                        
                       <!-- Base Unit (Always Present) - UPDATED with lock functionality -->
<!-- Base Unit (Always Present) - UPDATED with proper lock functionality -->
<!-- Base Unit (Always Present) -->
@php
    $baseHasTransaction = false;
    
    if(isset($anyUnitHasTransactions) && $anyUnitHasTransactions) {
        $baseHasTransaction = true;
    }
    if(isset($baseUnit) && $baseUnit) {
        $baseHasTransaction = ($unitHasTransactions[$baseUnit->id] ?? false) || $anyUnitHasTransactions;
    }
@endphp

<tr class="unit-row {{ $baseHasTransaction ? 'transaction-locked' : '' }}" 
    data-row-type="base" 
    data-row-index="0"
    data-has-transaction="{{ $baseHasTransaction ? 'true' : 'false' }}"
    data-transaction-reason="{{ ($baseUnit && !empty($unitTransactionSummary[$baseUnit->id] ?? [])) ? $formatUnitSummary($unitTransactionSummary[$baseUnit->id]) : ($anyUnitHasTransactions ? 'another unit of this product has transactions' : '') }}">
    
    <td>
        <span class="badge badge-primary">Base</span>
        @if($baseHasTransaction)
            <br>
            <span class="badge badge-warning" 
                  @if($baseUnit && !empty($unitTransactionSummary[$baseUnit->id] ?? []))
                  title="{{ $formatUnitSummary($unitTransactionSummary[$baseUnit->id]) }}"
                  @endif>
                <i class="fas fa-lock"></i> Transaction Locked
            </span>
            @if($baseUnit && !empty($unitTransactionSummary[$baseUnit->id] ?? []))
                <br>
                <small class="text-muted d-block" style="font-size: 0.72rem; line-height: 1.2; max-width: 160px;">
                    {{ $formatUnitSummary($unitTransactionSummary[$baseUnit->id]) }}
                </small>
            @elseif($anyUnitHasTransactions)
                <br>
                <small class="text-muted d-block" style="font-size: 0.72rem; line-height: 1.2; max-width: 160px;">
                    Locked because another unit of this product has transactions
                </small>
            @endif
        @endif
        <input type="hidden" name="unit_rows[0][is_base]" value="1">
        <input type="hidden" name="unit_rows[0][if_base_unit]" value="1">
        @if($baseUnit)
            <input type="hidden" name="unit_rows[0][detail_id]" value="{{ $baseUnit->id }}">
        @endif
    </td>
    <td>
        <select class="form-control form-control-sm unit-select base-unit-select" 
                name="unit_rows[0][base_unit_id]" 
                required 
                data-row-index="0"
                {{ $baseHasTransaction ? 'disabled' : '' }}>
            <option value="">Select Base Unit</option>
            @foreach($unit as $uni)
            <option value="{{$uni->id}}" 
                    data-name="{{$uni->name}}"
                    {{ ($baseUnit && $baseUnit->unit == $uni->id) ? 'selected' : '' }}>
                {{$uni->name}}
            </option>
            @endforeach
        </select>
        @if($baseHasTransaction && $baseUnit)
            <input type="hidden" name="unit_rows[0][base_unit_id]" value="{{ $baseUnit->unit }}">
            <input type="hidden" name="unit_rows[0][base_unit_qty]" value="1">
            <input type="hidden" name="unit_rows[0][price]" value="{{ $baseUnit->price ?? '' }}">
            <input type="hidden" name="unit_rows[0][base_unit_discount]" value="{{ $baseUnit->minimum_rate ?? 0 }}">
            <input type="hidden" name="unit_rows[0][base_unit_barcode]" value="{{ $baseUnit->barcode ?? '' }}">
        @endif
    </td>
    <td>
        <input type="number" class="form-control form-control-sm" value="1" 
               name="unit_rows[0][base_unit_qty]" readonly step="any" min="1"
               {{ $baseHasTransaction ? 'disabled' : '' }}>
    </td>
    <td>
        <input type="text" class="form-control form-control-sm convertable-unit base-convertable-unit" 
               name="unit_rows[0][convertableUnit]" data-row-index="0" readonly
               {{ $baseHasTransaction ? 'disabled' : '' }}>
    </td>
    <td>
        <span class="conversion-text" data-row-index="0"></span>
    </td>
    <td>
        <input type="number" class="form-control form-control-sm price-input base-price" 
               placeholder="0.00" name="unit_rows[0][price]" step="any" min="0"
               data-row-index="0" required 
               value="{{ $baseUnit ? $baseUnit->price : old('unit_rows.0.price', '') }}"
               {{ ($baseHasTransaction && !$canChangeRate) ? 'readonly disabled' : '' }}
               {{ !$canChangeRate ? 'readonly' : '' }}>
    </td>
    <td>
        <input type="number" class="form-control form-control-sm discount-input base-discount" 
               placeholder="0.00" name="unit_rows[0][base_unit_discount]" 
               step="any" min="0" data-row-index="0"
               value="{{ $baseUnit->minimum_rate ?? old('unit_rows.0.base_unit_discount', 0) }}"
               {{ $baseHasTransaction ? 'readonly disabled' : '' }}>
    </td>
    <td>
        <input type="text" class="form-control form-control-sm" 
               placeholder="barcode" 
               name="unit_rows[0][base_unit_barcode]"
               value="{{ $baseUnit ? $baseUnit->barcode : old('unit_rows.0.base_unit_barcode', '') }}">
    </td>
    <td>
        @php
            $baseRateMatrix = $product->getRateMatrixForUnit($baseUnit ? $baseUnit->unit : 0, 'base');
        @endphp
        <button type="button" class="btn btn-sm btn-info rate-matrix-btn" 
                data-unit-id="{{ $baseUnit ? $baseUnit->unit : '' }}"
                data-unit-name="{{ $baseUnit ? $baseUnit->unitName : '' }}"
                data-unit-type="base"
                data-row-index="0"
                data-product-id="{{ $product->id }}"
               >
          Rate Matrix
        </button>
       
    </td>
        <!-- Base Unit Row - Add this after the Rate Matrix cell -->
<td>
    <select class="form-control form-control-sm" 
            name="unit_rows[0][is_sellable]" 
            title="Controls whether this unit can be sold — the base unit itself stays active for conversions either way"
           >
        <option value="1" {{ (!$baseUnit || $baseUnit->is_sellable == 1) ? 'selected' : '' }}>Yes</option>
        <option value="0" {{ ($baseUnit && $baseUnit->is_sellable == 0) ? 'selected' : '' }}>No</option>
    </select>
</td>
    <td>
        @if($baseHasTransaction)
            <span class="badge badge-secondary">Locked</span>
        @else
            <span class="text-muted"><i class="fas fa-lock"></i></span>
        @endif
    </td>
</tr>
                        
                      
<!-- Replace your existing additional units loop with this: -->
<!-- Additional Units -->
@php
    $uniqueUnits = [];
    foreach ($additionalUnits as $additionalUnit) {
        $uniqueUnits[$additionalUnit->id] = $additionalUnit;
    }
    $rowIndex = 1;
@endphp

@foreach($uniqueUnits as $additionalUnit)
    @php
        $hasTransaction = $unitHasTransactions[$additionalUnit->id] ?? false;
        $canDelete = !$hasTransaction;
        $unitRateMatrix = $product->getRateMatrixForUnit($additionalUnit->unit, 'second');
    @endphp
    
    <tr class="unit-row additional-row existing-unit {{ $hasTransaction ? 'transaction-locked' : '' }}" 
        data-row-type="additional" 
        data-row-index="{{ $rowIndex }}" 
        data-unit-id="{{ $additionalUnit->id }}"
        data-has-transaction="{{ $hasTransaction ? 'true' : 'false' }}"
        data-transaction-reason="{{ !empty($unitTransactionSummary[$additionalUnit->id] ?? []) ? $formatUnitSummary($unitTransactionSummary[$additionalUnit->id]) : '' }}">
        
        <td>
            {{ $rowIndex }}
            @if($hasTransaction)
                <br>
                <span class="badge badge-warning"
                      @if(!empty($unitTransactionSummary[$additionalUnit->id] ?? []))
                      title="{{ $formatUnitSummary($unitTransactionSummary[$additionalUnit->id]) }}"
                      @endif>
                    <i class="fas fa-lock"></i> Transaction Locked
                </span>
                @if(!empty($unitTransactionSummary[$additionalUnit->id] ?? []))
                    <br>
                    <small class="text-muted d-block" style="font-size: 0.72rem; line-height: 1.2; max-width: 160px;">
                        {{ $formatUnitSummary($unitTransactionSummary[$additionalUnit->id]) }}
                    </small>
                @endif
            @endif
        </td>
        <td>
            <select class="form-control form-control-sm unit-select" 
                    name="unit_rows[{{ $rowIndex }}][unit_id]" 
                    required 
                    data-row-index="{{ $rowIndex }}"
                    {{ $hasTransaction ? 'disabled' : '' }}>
                <option value="">Select Unit</option>
                @foreach($unit as $uni)
                <option value="{{$uni->id}}" 
                        data-name="{{$uni->name}}"
                        {{ $additionalUnit->unit == $uni->id ? 'selected' : '' }}>
                    {{$uni->name}}
                </option>
                @endforeach
            </select>
            <input type="hidden" name="unit_rows[{{ $rowIndex }}][detail_id]" value="{{ $additionalUnit->id }}">
            <input type="hidden" name="unit_rows[{{ $rowIndex }}][delete_unit]" value="0">
            <input type="hidden" name="unit_rows[{{ $rowIndex }}][if_unit]" value="1">
            @if($hasTransaction)
                <input type="hidden" name="unit_rows[{{ $rowIndex }}][unit_id]" value="{{ $additionalUnit->unit }}">
                <input type="hidden" name="unit_rows[{{ $rowIndex }}][unit_qty]" value="{{ $additionalUnit->qty }}">
                <input type="hidden" name="unit_rows[{{ $rowIndex }}][unit_price]" value="{{ $additionalUnit->price }}">
                <input type="hidden" name="unit_rows[{{ $rowIndex }}][unit_discount]" value="{{ $additionalUnit->minimum_rate }}">
                <input type="hidden" name="unit_rows[{{ $rowIndex }}][unit_barcode]" value="{{ $additionalUnit->barcode }}">
            @endif
        </td>
        <td>
            <input type="number" class="form-control form-control-sm"
                   value="{{ $additionalUnit->qty ?? 1 }}"
                   name="unit_rows[{{ $rowIndex }}][unit_qty]"
                   step="any"
                   min="0.001"
                   title="Must be greater than 1 (base unit quantity is always 1)"
                   required
                   {{ $hasTransaction ? 'readonly' : '' }}>
        </td>
        <td>
            <input type="text" class="form-control form-control-sm convertable-unit" 
                   name="unit_rows[{{ $rowIndex }}][convertableUnit]" 
                   data-row-index="{{ $rowIndex }}" 
                   readonly
                   {{ $hasTransaction ? 'disabled' : '' }}>
        </td>
        <td>
            <span class="conversion-text" data-row-index="{{ $rowIndex }}"></span>
        </td>
        <td>
            <input type="number" 
                   class="form-control form-control-sm price-input" 
                   placeholder="0.00"
                   name="unit_rows[{{ $rowIndex }}][unit_price]"
                   step="any"
                   min="0"
                   data-row-index="{{ $rowIndex }}"
                   required
                   value="{{ $additionalUnit->price ?? 0 }}"
                   {{ ($hasTransaction && !$canChangeRate) ? 'readonly disabled' : '' }}
                   {{ !$canChangeRate ? 'readonly' : '' }}>
        </td>
        <td>
            <input type="number" class="form-control form-control-sm discount-input" 
                   placeholder="0.00" 
                   name="unit_rows[{{ $rowIndex }}][unit_discount]" 
                   step="any" 
                   min="0"
                   data-row-index="{{ $rowIndex }}"
                   value="{{ $additionalUnit->minimum_rate ?? 0 }}"
                   {{ $hasTransaction ? 'readonly disabled' : '' }}>
        </td>
        <td>
            <input type="text" class="form-control form-control-sm" 
                   placeholder="barcode" 
                   name="unit_rows[{{ $rowIndex }}][unit_barcode]"
                   value="{{ $additionalUnit->barcode }}">
        </td>
        <td>
            @php
                $unitRateMatrix = $product->getRateMatrixForUnit($additionalUnit->unit, 'second');
            @endphp
            <button type="button" class="btn btn-sm btn-info rate-matrix-btn" 
                    data-unit-id="{{ $additionalUnit->unit }}"
                    data-unit-name="{{ $additionalUnit->unitName }}"
                    data-unit-type="additional"
                    data-row-index="{{ $rowIndex }}"
                    data-product-id="{{ $product->id }}">
               Rate Matrix
            </button>
        </td>
        <!-- SELLABLE COLUMN -->
        <td>
            <select class="form-control form-control-sm" 
                    name="unit_rows[{{ $rowIndex }}][is_sellable]" 
                   >
                <option value="1" {{ ($additionalUnit->is_sellable == 1) ? 'selected' : '' }}>Yes</option>
                <option value="0" {{ ($additionalUnit->is_sellable == 0) ? 'selected' : '' }}>No</option>
            </select>
        </td>
        <td>
            @if($canDelete)
                <button type="button" class="btn btn-sm btn-danger remove-unit-row" 
                        data-unit-id="{{ $additionalUnit->id }}">
                    <i class="fas fa-trash"></i>
                </button>
            @else
                <span class="badge badge-secondary">Locked</span>
            @endif
        </td>
    </tr>
    @php $rowIndex++; @endphp
@endforeach

@php $unitCounter = $rowIndex - 1; @endphp
                        
                        <!-- New Additional Unit Rows (for adding more) -->
                     <!-- New Additional Unit Rows (for adding more) -->
<!-- New Additional Unit Rows (for adding more) -->
@for($i = $unitCounter + 1; $i <= $unitCounter + 2; $i++)
    <tr class="unit-row additional-row new-unit-row" data-row-type="additional" data-row-index="{{ $i }}" style="display: none;">
        <td>{{ $i }}</td>
        <td>
            <select class="form-control form-control-sm unit-select" 
                    name="unit_rows[{{ $i }}][unit_id]" data-row-index="{{ $i }}">
                <option value="">Select Unit</option>
                @foreach($unit as $uni)
                <option value="{{$uni->id}}" data-name="{{$uni->name}}">{{$uni->name}}</option>
                @endforeach
            </select>
            <input type="hidden" name="unit_rows[{{ $i }}][if_unit]" value="0">
            <input type="hidden" name="unit_rows[{{ $i }}][delete_unit]" value="0">
        </td>
        <td>
            <input type="number" class="form-control form-control-sm" 
                   value="" name="unit_rows[{{ $i }}][unit_qty]" 
                   step="any" min="0.001" title="Must be greater than 1 (base unit quantity is always 1)" placeholder="e.g. 12">
        </td>
        <td>
            <input type="text" class="form-control form-control-sm convertable-unit" 
                   name="unit_rows[{{ $i }}][convertableUnit]" 
                   data-row-index="{{ $i }}" readonly>
        </td>
        <td>
            <span class="conversion-text" data-row-index="{{ $i }}"></span>
        </td>
        <td>
            <input type="number" class="form-control form-control-sm price-input" 
                   placeholder="0.00" name="unit_rows[{{ $i }}][unit_price]" 
                   step="any" min="0" data-row-index="{{ $i }}"
                   {{ !$canChangeRate ? 'readonly' : '' }}>
            @if(!$canChangeRate)
                <small class="text-muted">(Read-only)</small>
            @endif
        </td>
        <td>
            <input type="number" class="form-control form-control-sm discount-input" 
                   placeholder="0.00" name="unit_rows[{{ $i }}][unit_discount]" 
                   step="any" min="0" data-row-index="{{ $i }}">
        </td>
        <td>
            <input type="text" class="form-control form-control-sm" 
                   placeholder="barcode" name="unit_rows[{{ $i }}][unit_barcode]">
        </td>
        <td>
            <button type="button" class="btn btn-sm btn-info rate-matrix-btn" 
                    data-unit-id=""
                    data-unit-name=""
                    data-unit-type="additional"
                    data-row-index="{{ $i }}"
                    data-product-id="{{ $product->id }}">
     </i> Rate Matrix
            </button>
        </td>
        <td>
            <select class="form-control form-control-sm" 
                    name="unit_rows[{{ $i }}][is_sellable]">
                <option value="1" selected>Yes</option>
                <option value="0">No</option>
            </select>
        </td>
        <td>
            <button type="button" class="btn btn-sm btn-danger remove-unit-row">
                <i class="fas fa-trash"></i>
            </button>
        </td>
    </tr>
@endfor
                    </tbody>
                </table>
                <div class="alert alert-info py-1 mb-2">
                    <small><i class="fas fa-info-circle mr-1"></i> 
                        Base unit is always required. You can add up to 2 additional units. 
                        Each additional unit's quantity must be greater than 1 (base unit qty is always 1), and no two units can share the same conversion quantity. 
                        Units with stock cannot be deleted.
                    </small>
                </div>
            </div>
            
        </div>

        <div class="pc-foot">
          <a href="{{ route('product.index') }}" class="btn btn-light">Cancel</a>
          <button type="submit" class="btn btn-primary submit"><i class="mdi mdi-content-save-outline"></i> Update</button>
        </div>

            <!-- Rate Matrix Modal -->
<div class="modal fade" id="rateMatrixModal" tabindex="-1" role="dialog" aria-labelledby="rateMatrixModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="rateMatrixModalLabel">
                    <i class="fas fa-table mr-2"></i> Rate Matrix - <span id="rateMatrixUnitName"></span>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <!-- Unit Info Display -->
                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="card bg-light">
                            <div class="card-body py-2">
                                <small><strong>Unit:</strong> <span id="modalUnitName"></span></small><br>
                                <!-- <small><strong>Unit Type:</strong> <span id="modalUnitType"></span></small> -->
                                <small><strong>Product:</strong> <span id="modalProductName">{{ $product->name }}</span></small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 text-right">
                        <button type="button" class="btn btn-sm btn-success" id="addRateMatrixRow">
                            <i class="fas fa-plus mr-1"></i> Add Row
                        </button>
                    </div>
                </div>

                <!-- Rate Matrix Table -->
                <div class="table-responsive">
                    <table class="table table-bordered table-hover" id="rateMatrixTable">
                        <thead class="thead-light">
                            <tr>
                                <th width="5%">#</th>
                                <th width="25%">Min Qty</th>
                                <th width="25%">Rate</th>
                                <th width="25%">Min Rate</th>
                                <th width="20%">Action</th>
                            </tr>
                        </thead>
                        <tbody id="rateMatrixBody">
                            <!-- Rows will be dynamically added here -->
                        </tbody>
                    </table>
                </div>

                <!-- Hidden fields to store the unit reference -->
                <input type="hidden" id="rateMatrixUnitId" value="">
                <input type="hidden" id="rateMatrixRowIndex" value="">
                <input type="hidden" id="rateMatrixUnitType" value="">
                <input type="hidden" id="rateMatrixProductId" value="{{ $product->id }}">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="saveRateMatrixBtn">
                    <i class="fas fa-save mr-1"></i> Save Rate Matrix
                </button>
            </div>
        </div>
    </div>
</div>
            
      </form>
    </div> 
  </div>
</div>

@endsection
<style>
    /* Add to your existing styles */
.transaction-locked {
    background-color: #f8f9fa !important;
    opacity: 0.9;
}

.transaction-locked input:read-only,
.transaction-locked input:disabled,
.transaction-locked select:disabled {
    background-color: #e9ecef !important;
    border-color: #ced4da !important;
    cursor: not-allowed;
    color: #6c757d;
}

.transaction-locked .badge-warning {
    background-color: #ffc107;
    color: #212529;
    font-size: 0.7rem;
    padding: 3px 6px;
    margin-top: 3px;
}

/* Tooltip on hover */
.transaction-locked:hover {
    cursor: not-allowed;
}

.transaction-locked td {
    position: relative;
}

.transaction-locked:hover::after {
    content: "This unit has transaction history and cannot be modified";
    position: absolute;
    background: #333;
    color: white;
    padding: 5px 10px;
    border-radius: 4px;
    font-size: 12px;
    bottom: 100%;
    left: 50%;
    transform: translateX(-50%);
    white-space: nowrap;
    z-index: 1000;
    pointer-events: none;
}
/* Add to your existing CSS */
.unit-row[data-row-index="0"].transaction-locked {
    background-color: #f8f9fa !important;
    border-left: 3px solid #ffc107;
}

.unit-row[data-row-index="0"].transaction-locked .badge-primary {
    opacity: 0.7;
}

.unit-row[data-row-index="0"].transaction-locked:hover::after {
    content: "Base unit has transaction history and cannot be modified";
}
 input[type=number]::-webkit-inner-spin-button,
  input[type=number]::-webkit-outer-spin-button {
    -webkit-appearance: none;
    margin: 0;
  }
  input[type=number] {
    -moz-appearance: textfield;
  } 
</style>

@section('script')

<script src="{{url('front-end/assets/js/jquery-3.3.1.js')}}"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function () {

    // Get the canChangeRate value from PHP
    var canChangeRate = {{ $canChangeRate ? 'true' : 'false' }};

    /* =====================================================
       NON-ADMIN: Make all rate fields readonly
    ===================================================== */
    @if(!$canChangeRate)
        // Only for non-admin users - make all rate fields readonly
        $('.price-input, .discount-input').each(function() {
            $(this).attr('readonly', true).addClass('bg-light');
            $(this).attr('title', 'Rate changes are not allowed for your user role');
        });
        
        // Show warning message
        $('#unitTable').before(
           
        );
    @endif

    /* =====================================================
       INITIAL VARIABLES
    ===================================================== */
    let activeAdditionalRows = {{ count($uniqueUnits ?? $additionalUnits) }};
    const maxAdditionalRows = 2;
    let nextNewRowIndex = {{ $unitCounter + 1 }};

    /* =====================================================
       CONVERSION FUNCTION
    ===================================================== */
    function updateConversion(rowIndex) {
        const row = $('tr[data-row-index="' + rowIndex + '"]');
        const baseUnit = $('.base-unit-select option:selected').data('name') || '';
        const unitName = row.find('.unit-select option:selected').data('name') || '';
        const qty = row.find('input[name*="[unit_qty]"]').val() || 
                    row.find('input[name*="[base_unit_qty]"]').val() || 1;

        let text = '';
        if (rowIndex == 0) {
            if (baseUnit) {
                text = '1 ' + baseUnit + ' = 1 ' + baseUnit;
            }
        } else {
            if (unitName && baseUnit && qty) {
                text = '1 ' + unitName + ' = ' + qty + ' ' + baseUnit;
            }
        }
        row.find('.conversion-text').text(text);
    }

/* =====================================================
   LOCK BASE UNIT - ONLY RATE, MINIMUM RATE, AND SELLABLE ARE EDITABLE FOR ADMINS
===================================================== */
if ($('.unit-row[data-row-index="0"][data-has-transaction="true"]').length) {
    var $baseRow = $('.unit-row[data-row-index="0"]');
    
    if (canChangeRate) {
        // ADMIN: Lock everything EXCEPT Rate, Minimum Rate, and Sellable fields
        $baseRow.find('select.unit-select, input[name*="base_unit_qty"]')
            .prop('disabled', true)
            .prop('readonly', true);
        
        // ONLY Rate, Minimum Rate, and Sellable fields remain editable for Admin
        $baseRow.find('.price-input, .discount-input, select[name*="[is_sellable]"]')
            .prop('disabled', false)
            .prop('readonly', false)
            .removeClass('bg-light')
            .css('background-color', '#fff');
        
        // Remove any lock icon from rate and discount columns
        $baseRow.find('td:eq(5) .badge-secondary, td:eq(6) .badge-secondary').remove();
        
    } else {
        // NON-ADMIN: Disable EVERYTHING in the row
        $baseRow.find('input, select, textarea, button').prop('disabled', true);
        $baseRow.find('input[type="text"], input[type="number"]').prop('readonly', true);
        $baseRow.addClass('transaction-locked');
    }
}

/* =====================================================
   PROCESS TRANSACTION-LOCKED ADDITIONAL ROWS
   ONLY RATE, MINIMUM RATE (DISCOUNT), AND SELLABLE FIELDS ARE EDITABLE FOR ADMINS
===================================================== */
$('.unit-row[data-has-transaction="true"]').each(function() {
    var $row = $(this);
    
    if (canChangeRate) {
        // ADMIN: Lock everything EXCEPT Rate, Minimum Rate, and Sellable fields
        $row.find('select.unit-select')
            .prop('disabled', true);
        
        // Keep qty readonly
        $row.find('input[name*="[unit_qty]"], input[name*="[base_unit_qty]"]')
            .prop('readonly', true);
        
        // ONLY Rate, Minimum Rate (discount), and Sellable fields remain editable for Admin
        $row.find('.price-input, .discount-input, select[name*="[is_sellable]"]')
            .prop('disabled', false)
            .prop('readonly', false)
            .removeClass('bg-light')
            .css('background-color', '#fff');
        
        // Remove any lock badge from rate and minimum rate columns
        $row.find('td:eq(5) .badge-secondary, td:eq(6) .badge-secondary').remove();
        
    } else {
        // NON-ADMIN: Disable EVERYTHING in the row
        $row.find('input, select, textarea, button').not('.remove-unit-row').prop('disabled', true);
        $row.find('input[type="text"], input[type="number"]').prop('readonly', true);
        $row.addClass('transaction-locked');
    }
    
    // Remove delete button for everyone (can't delete units with transactions)
    $row.find('.remove-unit-row').remove();
});


/* =====================================================
   PREVENT CLICK ON LOCKED FIELDS
   ALLOW RATE + MINIMUM RATE (DISCOUNT) + ACTIVE + BARCODE FIELD FOR ADMINS
===================================================== */
$(document).on('mousedown focus', '.transaction-locked input, .transaction-locked select, .transaction-locked textarea', function(e) {

    // Allow rate field
    if ($(this).hasClass('price-input')) {
        return true;
    }

    // Allow minimum rate (discount) field
    if ($(this).hasClass('discount-input')) {
        return true;
    }

    // ALLOW SELLABLE FIELD (select dropdown)
    if ($(this).attr('name') && $(this).attr('name').includes('[is_sellable]')) {
        return true;
    }

    // Allow barcode field
    if ($(this).attr('name')?.includes('barcode')) {
        return true;
    }

    e.preventDefault();
    e.stopPropagation();
    $(this).blur();
    return false;
});


/* =====================================================
   OVERRIDE ANY ATTEMPTS TO EDIT NON-ALLOWED FIELDS
===================================================== */
$(document).on('change keyup', '.transaction-locked input, .transaction-locked select', function(e) {

    // Allow rate field
    if ($(this).hasClass('price-input')) {
        return true;
    }

    // Allow minimum rate (discount) field
    if ($(this).hasClass('discount-input')) {
        return true;
    }

    // ALLOW SELLABLE FIELD (select dropdown)
    if ($(this).attr('name') && $(this).attr('name').includes('[is_sellable]')) {
        return true;
    }

    // Allow barcode field
    if ($(this).attr('name')?.includes('barcode')) {
        return true;
    }

    e.preventDefault();
    var reason = $(this).closest('.transaction-locked').data('transaction-reason');
    alert(reason
        ? 'This field cannot be edited because this unit has existing transactions: ' + reason + '.'
        : 'This field cannot be edited because the unit has transaction history.');
    return false;
});
/* =====================================================
   ADD TOOLTIP FOR LOCKED ROWS
===================================================== */
$('.transaction-locked').each(function() {
    var $row = $(this);
    var rowIndex = $row.data('row-index');
    var title = '';
    
    if (canChangeRate) {
        title = 'Only Rate, Minimum Rate, and Sellable fields can be edited by Admin. Other fields are locked due to transaction history.';
    } else {
        title = rowIndex === 0 ? 
            'Base unit is locked because this product has transaction history.' : 
            'This unit is locked because it has transaction history.';
    }
    $row.attr('title', title);
});

    /* =====================================================
       INITIALIZE CONVERSION ON PAGE LOAD
    ===================================================== */
    $('.unit-row').each(function () {
        updateConversion($(this).data('row-index'));
    });

    /* =====================================================
       BASE UNIT CHANGE
    ===================================================== */
    $(document).on('change', '.base-unit-select', function () {
        const baseUnitName = $(this).find('option:selected').data('name') || '';
        $('.base-convertable-unit').val(baseUnitName);
        $('.convertable-unit').val(baseUnitName);
        $('.unit-row').each(function () {
            updateConversion($(this).data('row-index'));
        });
    });

    /* =====================================================
       INITIALIZE BASE CONVERTABLE ON PAGE LOAD
    ===================================================== */
    function initializeBaseConvertable() {
        const baseUnitName = $('.base-unit-select option:selected').data('name') || '';
        $('.base-convertable-unit').val(baseUnitName);
        $('.convertable-unit').val(baseUnitName);
        $('.unit-row').each(function () {
            updateConversion($(this).data('row-index'));
        });
    }
    initializeBaseConvertable();

    /* =====================================================
       UNIT OR QTY CHANGE
    ===================================================== */
    $(document).on('change keyup', '.unit-select, input[name*="[unit_qty]"]', function () {
        const row = $(this).closest('tr');
        updateConversion(row.data('row-index'));
    });

    /* =====================================================
       COLLECT CURRENTLY ACTIVE UNIT ROWS
       (base + additional rows that are not deleted / not
        hidden "new" rows that haven't been added yet)
    ===================================================== */
    function getActiveUnitRows() {
        const rows = [];

        $('.unit-row').each(function () {
            const $row = $(this);

            // Skip rows the user marked for deletion
            const deleteFlag = $row.find('input[name*="[delete_unit]"]').val();
            if (deleteFlag === '1') return;

            // Skip "add unit" template rows that are still hidden/unused
            if ($row.hasClass('new-unit-row') && !$row.is(':visible')) return;

            // Unit id can come from an enabled <select>, or from a hidden
            // input when the row is locked due to transaction history
            let unitId = $row.find('select.unit-select').val();
            if (!unitId) {
                unitId = $row.find('input[type="hidden"][name*="[unit_id]"]').val()
                      || $row.find('input[type="hidden"][name*="[base_unit_id]"]').val();
            }

            // Conversion qty (1 unit = qty base units). Base row's field is
            // named differently (base_unit_qty) and is always fixed to 1.
            let qtyRaw = $row.find('input[name*="[unit_qty]"]').val();
            if (qtyRaw === undefined || qtyRaw === '') {
                qtyRaw = $row.find('input[name*="[base_unit_qty]"]').val();
            }
            const qty = parseFloat(qtyRaw);

            if (unitId) {
                rows.push({ $row: $row, unitId: String(unitId), qty: qty, rowIndex: $row.data('row-index') });
            }
        });

        return rows;
    }

    /* =====================================================
       BLOCK DUPLICATE UNIT SELECTION IN REAL TIME
       Two rows (base or additional) cannot use the same
       unit, since that would create a duplicate/ambiguous
       conversion for the same product.
    ===================================================== */
    $(document).on('change', '.unit-select', function () {
        const $changed = $(this);
        const selectedId = $changed.val();
        if (!selectedId) return;

        const activeRows = getActiveUnitRows();
        const duplicateCount = activeRows.filter(r => r.unitId === String(selectedId)).length;

        if (duplicateCount > 1) {
            alert('This unit is already assigned to another row. Each unit can only be used once per product.');
            $changed.val('');
            const $row = $changed.closest('tr');
            $row.find('.conversion-text').text('');
            $row.find('.convertable-unit').val('');
        }
    });

    /* =====================================================
       BLOCK DUPLICATE CONVERSION QTY BETWEEN DIFFERENT UNITS
       Even if two additional units are different (e.g. CTN
       and BOX), they cannot both convert to the same number
       of base units (e.g. both = 1.000 PCS), since that makes
       the conversion ambiguous/incorrect.
    ===================================================== */
    $(document).on('change', 'input[name*="[unit_qty]"]', function () {
        const $changed = $(this);
        const $row = $changed.closest('tr');
        const rowIndex = $row.data('row-index');

        // Base row's qty is fixed at 1 and isn't part of this check
        if (rowIndex == 0) return;

        const qtyVal = parseFloat($changed.val());
        if (isNaN(qtyVal)) return;

        // Base unit qty is always 1, so any additional unit must convert
        // to MORE than 1 base unit - a qty of 1 (or less) is not allowed.
        if (qtyVal <= 1) {
            alert('Unit quantity must be greater than 1, since the base unit quantity is always 1.');
            $changed.val('');
            updateConversion(rowIndex);
            return;
        }

        const conflictingRow = getActiveUnitRows().find(function (r) {
            return r.rowIndex != 0 && r.rowIndex != rowIndex && r.qty === qtyVal;
        });

        if (conflictingRow) {
            alert('Another unit already has the same conversion (' + qtyVal + '). Two different units cannot share the same conversion quantity.');
            $changed.val('');
            updateConversion(rowIndex);
        }
    });

    /* =====================================================
       ADD UNIT ROW
    ===================================================== */
    $('#addUnitRow').on('click', function () {
        if (activeAdditionalRows >= maxAdditionalRows) {
            alert('Maximum ' + maxAdditionalRows + ' additional units allowed.');
            return;
        }

        const nextRow = $('.new-unit-row[data-row-index="' + nextNewRowIndex + '"]');

        if (nextRow.length) {
            nextRow.show();
            nextRow.find('input[name*="if_unit"]').val('1');
            nextRow.find('input[name*="delete_unit"]').val('0');

            const baseUnitText = $('.base-convertable-unit').val();
            nextRow.find('.convertable-unit').val(baseUnitText);

            activeAdditionalRows++;
            nextNewRowIndex++;

            if (activeAdditionalRows >= maxAdditionalRows) {
                $('#addUnitRow')
                    .prop('disabled', true)
                    .removeClass('btn-success')
                    .addClass('btn-secondary');
            }

            updateConversion(nextRow.data('row-index'));
        }
    });

    /* =====================================================
       REMOVE UNIT ROW
    ===================================================== */
    $(document).on('click', '.remove-unit-row', function (e) {
        e.preventDefault();
        
        const row = $(this).closest('tr');
        const rowType = row.data('row-type');
        const unitId = row.data('unit-id');
        const hasTransaction = row.data('has-transaction');
        
        // Prevent deletion if has any transactions
        if(hasTransaction === true || hasTransaction === 'true') {
            const reason = row.data('transaction-reason');
            alert(reason
                ? 'This unit cannot be deleted because it has existing transactions: ' + reason + '.'
                : 'This unit cannot be deleted because it has transaction history.');
            return;
        }
        
        if (rowType === 'base') {
            alert('Base unit cannot be removed.');
            return;
        }
        
        if (!confirm('Are you sure you want to remove this unit?')) {
            return;
        }
        
        if (unitId) {
            // Existing row without transactions
            row.find('input[name*="delete_unit"]').val('1');
            row.find('input[name*="if_unit"]').val('0');
            row.find('select, input[type="text"], input[type="number"]').prop('disabled', true);
            row.addClass('table-danger');
            $(this).replaceWith('<span class="badge badge-danger">To Delete</span>');
        } else {
            // New row
            row.find('select').val('');
            row.find('input[type="text"], input[type="number"]').val('');
            row.find('input[name*="if_unit"]').val('0');
            row.find('input[name*="delete_unit"]').val('0');
            row.hide();
        }
        
        activeAdditionalRows--;
        if (activeAdditionalRows < maxAdditionalRows) {
            $('#addUnitRow')
                .prop('disabled', false)
                .removeClass('btn-secondary')
                .addClass('btn-success');
        }
    });

    /* =====================================================
       DISABLE ADD UNIT BUTTON IF PRODUCT HAS ANY TRANSACTIONS
    ===================================================== */
    @if(isset($hasTransactions) && $hasTransactions)
        // $('#addUnitRow').prop('disabled', true)
        //     .removeClass('btn-success')
        //     .addClass('btn-secondary')
        //     .attr('title', 'Cannot add units to a product with transaction history');
    @endif

    /* =====================================================
       PREVENT DUPLICATE detail_id
    ===================================================== */
    $('.form-sample').on('submit', function (e) {
        const detailIds = [];
        let hasDuplicate = false;

        $('input[name*="detail_id"]').each(function () {
            const detailId = $(this).val();
            if (detailId && detailId !== '0') {
                if (detailIds.includes(detailId)) {
                    alert('Error: Duplicate unit found in the form.');
                    hasDuplicate = true;
                    return false;
                }
                detailIds.push(detailId);
            }
        });

        if (hasDuplicate) {
            e.preventDefault();
            return false;
        }

        /* =====================================================
           VALIDATE UNIT ROWS:
           - no two rows can share the same unit (same conversion)
           - conversion qty must be greater than 0
           - rate / minimum rate cannot be negative
        ===================================================== */
        const activeRows = getActiveUnitRows();
        const unitIdCounts = {};

        activeRows.forEach(function (r) {
            unitIdCounts[r.unitId] = (unitIdCounts[r.unitId] || 0) + 1;
        });

        const duplicateUnitUsed = Object.values(unitIdCounts).some(count => count > 1);
        if (duplicateUnitUsed) {
            alert('Error: The same unit is selected in more than one row. Each unit (and its conversion) can only be added once.');
            e.preventDefault();
            return false;
        }

        // Two different additional units cannot share the same conversion qty
        // (e.g. CTN = 1.000 PCS and BOX = 1.000 PCS is ambiguous/incorrect)
        const qtyCounts = {};
        activeRows
            .filter(r => r.rowIndex != 0 && !isNaN(r.qty))
            .forEach(function (r) {
                qtyCounts[r.qty] = (qtyCounts[r.qty] || 0) + 1;
            });
        const duplicateConversionUsed = Object.values(qtyCounts).some(count => count > 1);
        if (duplicateConversionUsed) {
            alert('Error: Two different units cannot have the same conversion quantity. Each unit must convert to a distinct number of base units.');
            e.preventDefault();
            return false;
        }

        let invalidQty = false;
        let invalidAmount = false;

        activeRows.forEach(function (r) {
            const $row = r.$row;

            // Base row's qty is always fixed to 1, so only validate
            // the conversion qty on additional unit rows. Since the base
            // unit is always 1, any additional unit must convert to MORE
            // than 1 base unit (qty of 1 or less is not a real conversion).
            if (r.rowIndex != 0) {
                const qtyVal = parseFloat($row.find('input[name*="[unit_qty]"]').val());
                if (isNaN(qtyVal) || qtyVal <= 1) {
                    invalidQty = true;
                }
            }

            const priceVal = parseFloat($row.find('.price-input').val());
            if (!isNaN(priceVal) && priceVal < 0) {
                invalidAmount = true;
            }

            const discountVal = parseFloat($row.find('.discount-input').val());
            if (!isNaN(discountVal) && discountVal < 0) {
                invalidAmount = true;
            }
        });

        if (invalidQty) {
            alert('Error: Unit conversion quantity must be greater than 1 (base unit quantity is always 1).');
            e.preventDefault();
            return false;
        }

        if (invalidAmount) {
            alert('Error: Rate and Minimum Rate cannot be negative.');
            e.preventDefault();
            return false;
        }

        return true;
    });

    /* =====================================================
       CATEGORY → SUB CATEGORY AJAX
    ===================================================== */
    $('#category_id').change(function(){
        var category_id = $(this).val();
        $.ajax({
            type:"GET",
            url:"{{url('/get-sub-category')}}?category_id="+category_id,
            success:function(res){
                if(res){
                    $("#sub_category_id").empty();
                    $("#sub_category_id").append('<option value="0">Select Sub category</option>');
                    $.each(res, function (id, value){
                        $("#sub_category_id").append(
                            '<option style="text-transform: uppercase;" value="'+id+'">'+value+'</option>'
                        );
                    });
                } else {
                    $("#sub_category_id").empty();
                }
            }
        });
    });

    /* =====================================================
       SELECT2
    ===================================================== */
    $('.select2').select2({
        placeholder: "Select an Account",
        allowClear: true,
        width: '100%'
    });

     $('.select2s').select2({
        placeholder: "Select Supplier",
        allowClear: true,
        width: '100%'
    });

    /* =====================================================
       PREVENT ENTER KEY SUBMIT
    ===================================================== */
    $('.form-sample').on('keypress', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            return false;
        }
    });

    /* =====================================================
       PREVENT DOUBLE SPACES IN PRODUCT NAME
    ===================================================== */
    $(document).on('input', 'input[name="name"]', function () {
        let value = $(this).val();
        if (value.includes('  ')) {
            alert('Product Name cannot have double space');
            value = value.replace(/\s{2,}/g, ' ');
            $(this).val(value);
        }
    });

  /* =====================================================
   UPDATE RATE FIELD STATUS BASED ON RATE CHANGE ALLOWED DROPDOWN
===================================================== */
$('#rate_change_allowed').on('change', function() {
    var isRateChangeAllowed = $(this).val() === 'YES';
    
    // Only apply if user is admin
    if (canChangeRate) {
        $('.price-input, .discount-input').each(function() {
            var $field = $(this);
            var $row = $field.closest('tr');
            var hasTransaction = $row.data('has-transaction');
            
            // If row has transactions, rate and minimum rate are always editable for admin
            // regardless of dropdown
            if (hasTransaction === 'true' || hasTransaction === true) {
                // Keep rate and minimum rate editable for admin
                $field.prop('disabled', false)
                     .prop('readonly', false)
                     .css('background-color', '#fff');
            } else {
                // For rows without transactions, follow dropdown
                if (isRateChangeAllowed) {
                    $field.prop('disabled', false)
                         .prop('readonly', false)
                         .css('background-color', '#fff');
                } else {
                    $field.prop('disabled', true)
                         .prop('readonly', true)
                         .css('background-color', '#e9ecef');
                }
            }
        });
    }
});

});

/* =====================================================
   REAL-TIME BARCODE VALIDATION
   - Checks on blur (when user leaves the barcode field)
   - Warns instantly if barcode is already used by another product
   - Also warns if the same barcode is entered in two unit rows of THIS product
===================================================== */
const PRODUCT_ID = {{ $product->id }};

function getAllBarcodeInputs() {
    return $('input[name*="barcode"]').not(':hidden');
}

function getOtherBarcodes($self) {
    const others = [];
    getAllBarcodeInputs().each(function () {
        if (this !== $self[0]) {
            const v = $(this).val().trim();
            if (v) others.push(v);
        }
    });
    return others;
}

function showBarcodeError($input, msg) {
    let $feedback = $input.next('.barcode-feedback');
    if (!$feedback.length) {
        $feedback = $('<div class="barcode-feedback" style="font-size:11px;margin-top:3px;"></div>');
        $input.after($feedback);
    }
    $feedback.html(msg).css('color', '#c0392b');
    $input.css('border-color', '#c0392b');
}

function clearBarcodeError($input) {
    $input.next('.barcode-feedback').remove();
    $input.css('border-color', '');
}

function showBarcodeOk($input) {
    let $feedback = $input.next('.barcode-feedback');
    if (!$feedback.length) {
        $feedback = $('<div class="barcode-feedback" style="font-size:11px;margin-top:3px;"></div>');
        $input.after($feedback);
    }
    $feedback.html('&#10003; Available').css('color', '#27ae60');
    $input.css('border-color', '#27ae60');
}

function validateBarcode($input) {
    const barcode = $input.val().trim();

    if (!barcode) {
        clearBarcodeError($input);
        return;
    }

    // 1. Within-form duplicate check (instant, no network)
    const others = getOtherBarcodes($input);
    if (others.includes(barcode)) {
        showBarcodeError($input,
            '\u26a0 This barcode is already entered in another unit row of this product.');
        return;
    }

    // 2. Server-side duplicate check
    $.ajax({
        url: "{{ route('product.check-barcode') }}",
        method: 'POST',
        data: {
            _token: '{{ csrf_token() }}',
            barcode: barcode,
            product_id: PRODUCT_ID,
            other_barcodes: others,
        },
        success: function (res) {
            if (res.available) {
                showBarcodeOk($input);
            } else {
                let where = res.unit
                    ? res.product + ' \u2014 ' + res.unit
                    : res.product;
                showBarcodeError($input,
                    '\u26a0 Barcode already used by: <strong>' + where + '</strong>');
            }
        },
        error: function () {
            // Don't block the user on network error — just clear
            clearBarcodeError($input);
        }
    });
}

// Validate on blur (leaving the field)
$(document).on('blur', 'input[name*="barcode"]:not([type="hidden"])', function () {
    validateBarcode($(this));
});

// Re-validate all barcode fields when any one changes
// (covers the case where User A typed barcode X, then User B typed barcode X in another row)
$(document).on('change', 'input[name*="barcode"]:not([type="hidden"])', function () {
    getAllBarcodeInputs().each(function () {
        const $this = $(this);
        if ($this.val().trim()) validateBarcode($this);
    });
});

// Run validation on page load for pre-filled values
$(document).ready(function () {
    getAllBarcodeInputs().each(function () {
        const $this = $(this);
        if ($this.val().trim()) validateBarcode($this);
    });
});

// Block form submit if any barcode error is visible
$('form').on('submit', function (e) {
    const hasError = $('.barcode-feedback').filter(function () {
        return $(this).css('color') === 'rgb(192, 57, 43)'; // #c0392b
    }).length;
    if (hasError) {
        e.preventDefault();
        alert('Please fix the barcode errors before saving.');
    }
});


</script>
<script>
    // Rate Matrix functionality
$(document).ready(function() {
    let rateMatrixRows = 0;
    let currentUnitData = {};
    
    // Store rate matrix data in a global object
    window.rateMatrixData = {};

    // Open Rate Matrix Modal
    $(document).on('click', '.rate-matrix-btn:not(:disabled)', function() {
        const $btn = $(this);
        const rowIndex = $btn.data('row-index');
        const unitType = $btn.data('unit-type');
        const unitId = $btn.data('unit-id');
        const productId = $btn.data('product-id');
        const hasTransaction = $btn.data('has-transaction') === 'true';
        
        // Check if this button is on a locked row
        if (hasTransaction) {
            alert('This unit has transaction history and cannot be modified.');
            return;
        }
        
        let unitName = '';

        // Get unit name from the select dropdown
        if (unitType === 'base') {
            unitName = $('.base-unit-select option:selected').data('name') || 'Not Selected';
        } else {
            const $select = $(`.additional-row[data-row-index="${rowIndex}"] .unit-select`);
            unitName = $select.find('option:selected').data('name') || 'Not Selected';
        }

        // Update modal with unit info
        $('#rateMatrixUnitId').val(unitId);
        $('#rateMatrixRowIndex').val(rowIndex);
        $('#rateMatrixUnitType').val(unitType);
        $('#rateMatrixProductId').val(productId);
        $('#modalUnitName').text(unitName || 'Not Selected');
        $('#rateMatrixUnitName').text(unitName || 'Unit');
        
        let typeLabel = unitType === 'base' ? 'Base Unit' : 'Additional Unit ' + rowIndex;
        $('#modalUnitType').text(typeLabel);

        // Generate a unique key for this unit's rate matrix
        const dataKey = `${unitType}_${rowIndex}`;
        
        // Clear existing rows
        $('#rateMatrixBody').empty();
        rateMatrixRows = 0;

        // Load existing rate matrix data
        loadRateMatrixData(rowIndex, unitType, dataKey, productId);

        // Show modal
        $('#rateMatrixModal').modal('show');
    });
    // Helper function to format numbers to 2 decimal places
function formatNumber(value) {
    if (value === null || value === undefined || value === '') {
        return '';
    }
    const num = parseFloat(value);
    if (isNaN(num)) {
        return value;
    }
    // Format to 2 decimal places
    return num.toFixed(2);
}

    // Load existing rate matrix data
    function loadRateMatrixData(rowIndex, unitType, dataKey, productId) {
        // Check if we have saved data in our global object
        if (window.rateMatrixData[dataKey] && window.rateMatrixData[dataKey].length > 0) {
            const savedData = window.rateMatrixData[dataKey];
            savedData.forEach(function(row) {
                addRateMatrixRowWithData(row.min_qty, row.rate, row.min_rate);
            });
            return;
        }
        
        // Try to load from server via AJAX
        $.ajax({
            url: "{{ route('product.rate-matrix.load') }}",
            method: 'GET',
            data: {
                product_id: productId,
                unit_id: $('#rateMatrixUnitId').val(),
                unit_type: unitType
            },
            success: function(response) {
                if (response.success && response.data.length > 0) {
                    window.rateMatrixData[dataKey] = response.data;
                    response.data.forEach(function(row) {
                        addRateMatrixRowWithData(row.min_qty, row.rate, row.min_rate);
                    });
                } else {
                    // If no data exists, start with one empty row
                    addRateMatrixRow();
                }
            },
            error: function() {
                // If server fails, start with one empty row
                addRateMatrixRow();
            }
        });
    }

    // Add Rate Matrix Row with pre-filled data
 // Add Rate Matrix Row with pre-filled data
function addRateMatrixRowWithData(minQty, rate, minRate) {
    rateMatrixRows++;
    const rowHtml = `
        <tr class="rate-matrix-row" data-row-id="${rateMatrixRows}">
            <td class="text-center">${rateMatrixRows}</td>
            <td>
                <input type="number" class="form-control form-control-sm min-qty-input" 
                       placeholder="Min Qty" step="any" min="0" required 
                       value="${formatNumber(minQty)}">
            </td>
            <td>
                <input type="number" class="form-control form-control-sm rate-input" 
                       placeholder="Rate" step="any" min="0" required 
                       value="${formatNumber(rate)}">
            </td>
            <td>
                <input type="number" class="form-control form-control-sm min-rate-input" 
                       placeholder="Min Rate" step="any" min="0" required 
                       value="${formatNumber(minRate)}">
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-danger remove-rate-row">
                    <i class="fas fa-trash"></i>
                </button>
            </td>
        </tr>
    `;
    $('#rateMatrixBody').append(rowHtml);
}

    // Add Rate Matrix Row (empty)
    function addRateMatrixRow() {
        rateMatrixRows++;
        const rowHtml = `
            <tr class="rate-matrix-row" data-row-id="${rateMatrixRows}">
                <td class="text-center">${rateMatrixRows}</td>
                <td>
                    <input type="number" class="form-control form-control-sm min-qty-input" 
                           placeholder="Min Qty" step="any" min="0" required>
                </td>
                <td>
                    <input type="number" class="form-control form-control-sm rate-input" 
                           placeholder="Rate" step="any" min="0" required>
                </td>
                <td>
                    <input type="number" class="form-control form-control-sm min-rate-input" 
                           placeholder="Min Rate" step="any" min="0" required>
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-sm btn-danger remove-rate-row">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        `;
        $('#rateMatrixBody').append(rowHtml);
    }

    // Add Rate Matrix Row (button click)
    $('#addRateMatrixRow').on('click', function() {
        addRateMatrixRow();
    });

    // Remove Rate Matrix Row
    $(document).on('click', '.remove-rate-row', function() {
        if ($('.rate-matrix-row').length > 1) {
            $(this).closest('tr').remove();
            renumberRateRows();
        } else {
            alert('At least one row is required.');
        }
    });

    // Renumber rate rows
    function renumberRateRows() {
        $('.rate-matrix-row').each(function(index) {
            $(this).find('td:first').text(index + 1);
            $(this).data('row-id', index + 1);
        });
    }

    // Validate rate vs min rate
   // Validate rate vs min rate
$(document).on('change', '.rate-input, .min-rate-input', function() {
    const row = $(this).closest('tr');
    const rate = parseFloat(row.find('.rate-input').val()) || 0;
    const minRate = parseFloat(row.find('.min-rate-input').val()) || 0;

    if (rate > 0 && minRate > 0 && minRate > rate) {
        alert('Minimum Rate cannot be greater than Rate');
        if ($(this).hasClass('rate-input')) {
            row.find('.rate-input').val(minRate.toFixed(2));
        } else {
            row.find('.min-rate-input').val(rate.toFixed(2));
        }
    }
});

    // Save Rate Matrix
// Save Rate Matrix
$('#saveRateMatrixBtn').off('click').on('click', function() {
    const rows = [];
    let isValid = true;

    $('.rate-matrix-row').each(function() {
        const minQty = parseFloat($(this).find('.min-qty-input').val());
        const rate = parseFloat($(this).find('.rate-input').val());
        const minRate = parseFloat($(this).find('.min-rate-input').val());

        if (isNaN(minQty) || minQty < 0) {
            isValid = false;
            alert('Please enter a valid Minimum Quantity (must be 0 or greater)');
            return false;
        }
        if (isNaN(rate) || rate < 0) {
            isValid = false;
            alert('Please enter a valid Rate (must be 0 or greater)');
            return false;
        }
        if (isNaN(minRate) || minRate < 0) {
            isValid = false;
            alert('Please enter a valid Minimum Rate (must be 0 or greater)');
            return false;
        }
        if (minRate > rate) {
            isValid = false;
            alert('Minimum Rate cannot exceed Rate');
            return false;
        }

        // Store values with 2 decimal places
        rows.push({ 
            min_qty: parseFloat(minQty.toFixed(2)), 
            rate: parseFloat(rate.toFixed(2)), 
            min_rate: parseFloat(minRate.toFixed(2)) 
        });
    });

    if (!isValid) {
        return;
    }

    if (rows.length === 0) {
        alert('Please add at least one rate row.');
        return;
    }

    const rowIndex = $('#rateMatrixRowIndex').val();
    const unitType = $('#rateMatrixUnitType').val();
    
    // Generate unique key for this unit
    const dataKey = `${unitType}_${rowIndex}`;
    
    // Store in global object for persistence across modal opens
    window.rateMatrixData[dataKey] = rows;

    // Store the rate matrix data in hidden input
    const hiddenInputName = `unit_rows[${rowIndex}][rate_matrix]`;
    
    // Remove existing hidden input if any
    $(`input[name="${hiddenInputName}"]`).remove();

    // Create hidden input to store JSON data
    const $hiddenInput = $(`<input type="hidden" name="${hiddenInputName}" value='${JSON.stringify(rows)}'>`);
    $(`tr[data-row-index="${rowIndex}"]`).append($hiddenInput);

    // Update the button to show saved status
    const $btn = $(`.rate-matrix-btn[data-row-index="${rowIndex}"]`);
    $btn.removeClass('btn-info').addClass('btn-success');
    $btn.html('<i class="fas fa-check mr-1"></i> Saved');

    // Simple alert for success
    alert('Rate matrix saved successfully!');

    // Close modal after a short delay
    setTimeout(function() {
        $('#rateMatrixModal').modal('hide');
    }, 500);
});

    // Reset modal when closed
    $('#rateMatrixModal').on('hidden.bs.modal', function() {
        $('#rateMatrixBody').empty();
        rateMatrixRows = 0;
    });
});
</script>


<script>
// (2026-11-22) picture preview on product Edit (Keep current restores the saved picture)
(function () {
  var input = document.getElementById('pc_image'), box = document.getElementById('pcPicBox'), img = document.getElementById('pcPicImg'),
      ph = document.getElementById('pcPicPh'), note = document.getElementById('pcPicNew'), clr = document.getElementById('pcPicClear');
  if (!input) return;
  var MAX = 5 * 1024 * 1024, TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
  var orig = img.getAttribute('src');
  function reset() { input.value = ''; note.style.display = 'none'; clr.style.display = 'none';
    if (orig) { img.src = orig; img.style.display = 'block'; ph.style.display = 'none'; } else { img.style.display = 'none'; img.src = ''; ph.style.display = ''; } }
  function show(f) {
    if (!f) return reset();
    if (TYPES.indexOf(f.type) === -1) { alert('Please choose a JPG, PNG, WEBP or GIF picture.'); return reset(); }
    if (f.size > MAX) { alert('The picture is larger than 5 MB. Please choose a smaller one.'); return reset(); }
    img.src = URL.createObjectURL(f); img.style.display = 'block'; ph.style.display = 'none';
    note.textContent = f.name; note.style.display = 'block'; clr.style.display = '';
  }
  input.addEventListener('change', function () { show(input.files[0]); });
  clr.addEventListener('click', reset);
  ['dragenter', 'dragover'].forEach(function (ev) { box.addEventListener(ev, function (e) { e.preventDefault(); box.classList.add('drag'); }); });
  ['dragleave', 'drop'].forEach(function (ev) { box.addEventListener(ev, function (e) { e.preventDefault(); box.classList.remove('drag'); }); });
  box.addEventListener('drop', function (e) {
    var f = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
    if (!f) return;
    try { var dt = new DataTransfer(); dt.items.add(f); input.files = dt.files; } catch (err) {}
    show(f);
  });
})();
</script>
@endsection
