@extends('layouts.layout')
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
        margin-bottom: 0.5rem !important; /* Reduced from default 1.5rem */
    }
    .compact-form .col-md-4 {
        padding-left: 8px !important;
        padding-right: 8px !important; /* Reduced from default 15px */
    }
    .compact-form label {
        margin-bottom: 0.25rem !important; /* Reduced margin */
        font-size: 0.9rem; /* Slightly smaller font */
    }
    .compact-form .form-control {
        padding: 0.375rem 0.5rem !important; /* Reduced padding */
        height: calc(1.5em + 0.75rem) !important; /* Reduced height */
    }
    .compact-form .form-control-lg {
        padding: 0.5rem 0.75rem !important; /* Reduced for larger controls */
        font-size: 1rem !important;
    }
    .section-title {
        margin-top: 0.5rem !important;
        margin-bottom: 0.5rem !important;
    }
    /* Reduce space between label and input */
.compact-form .form-group label {
    margin-bottom: 0.1rem !important;
    line-height: 1.1 !important;
}

.compact-form .form-control,
.compact-form .form-control-sm,
.compact-form .form-control-lg {
    margin-top: 0 !important;
}

/* Remove Bootstrap's .col-form-label padding */
.compact-form .col-form-label {
    padding-top: 0 !important;
    padding-bottom: 0 !important;
}

/* Reduce row vertical spacing */
.compact-form .row {
    margin-bottom: 0.25rem !important;
}
/* Fix Select2 height */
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

</style>

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      {{-- (2026-11-22) rebuilt in sections like User Edit: details, classification, accounts, shelf life and tracking,
           picture (with preview) and the units. Field names and ids are unchanged, so the scripts below still work. --}}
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
      <div class="mz-hero">
        <div><h1>New Product</h1><div class="mz-sub" style="color:rgba(255,255,255,.8)">Fill the details, add the units, then press Save</div></div>
        <div class="mz-right">
          <button type="button" class="mz-hb" data-toggle="modal" data-target="#uploadProductModal"><i class="fas fa-file-upload"></i> Upload from Excel</button>
          @include('partials.back-link', ['url' => route('product.index')])
        </div>
      </div>

      @if ($errors->any())
        <div class="alert alert-danger py-2 mb-2"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
      @endif
      @if(session('error'))<div class="alert alert-danger py-2 mb-2">{{ session('error') }}</div>@endif

      <form class="form-sample" id="pcForm" action="{{ route('product.store') }}" method="post" enctype="multipart/form-data">
        {{ csrf_field() }}
        <div class="pc-grid">
          <div>
            <div class="pc-card">
              <div class="pc-card-h"><h3>Product details</h3></div>
              <div class="pc-card-b pc-fields">
                <div class="form-group">
                  <label for="pc_code">Product code</label>
                  <input type="text" class="form-control" id="pc_code" placeholder="Product code" name="code" value="{{ old('code') }}">
                </div>
                <div class="form-group">
                  <label for="pc_name" class="required">Name</label>
                  <input type="text" class="form-control" id="pc_name" placeholder="Product name" name="name" required value="{{ old('name') }}">
                </div>
                <div class="form-group">
                  <label for="pc_alt">Alternate name</label>
                  <input type="text" class="form-control" id="pc_alt" placeholder="Alternate name" name="alternate_name" value="{{ old('alternate_name') }}">
                </div>
                <div class="form-group">
                  <label for="pc_alt_exp">Alternate name – export</label>
                  <input type="text" class="form-control" id="pc_alt_exp" placeholder="Alternate name for export" name="alternate_name_export" value="{{ old('alternate_name_export') }}">
                </div>
                <div class="form-group">
                  <label for="product_type" class="required">Product type</label>
                  <select class="form-control" id="product_type" name="product_type" required>
                    <option value="">-- Select product type --</option>
                    @foreach($productsetups as $setup)
                      <option value="{{ $setup->name }}" @selected(old('product_type') == $setup->name)>{{ $setup->name }}</option>
                    @endforeach
                  </select>
                  @if($productsetups->isEmpty())
                    <small class="text-danger d-block mt-1">No product types are set up for this store. Add them in Product Setup first.</small>
                  @endif
                </div>
                <div class="form-group">
                  <label for="status" class="required">Status</label>
                  <select class="form-control" id="status" name="status">
                    <option value="1" @selected(old('status', '1') == '1')>Active</option>
                    <option value="0" @selected(old('status') === '0')>Inactive</option>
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
                      <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="form-group">
                  <label for="sub_category_id" class="required">Sub category</label>
                  <select class="form-control" id="sub_category_id" name="sub_category_id">
                    <option value="0">Select</option>
                  </select>
                </div>
                <div class="form-group">
                  <label for="brand_id" class="required">Brand</label>
                  <select class="form-control" id="brand_id" name="brand_id">
                    <option>Select</option>
                    @foreach($brand as $br)
                      <option value="{{ $br->id }}" {{ old('brand_id') == $br->id ? 'selected' : '' }}>{{ $br->name }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="form-group">
                  <label for="supplier_id" class="required">Supplier</label>
                  <select class="form-control select2" id="supplier_id" name="supplier_id">
                    <option>Select</option>
                    @foreach($supplier as $sup)
                      <option value="{{ $sup->id }}" {{ old('supplier_id') == $sup->id ? 'selected' : '' }}>{{ $sup->name }}</option>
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
                  <select class="form-control" id="tax_id" name="tax_id" required>
                    @foreach($tax as $tx)
                      <option value="{{ $tx->id }}" {{ old('tax_id') == $tx->id ? 'selected' : '' }}>{{ $tx->name }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="form-group">
                  <label for="revenue_gl_id" class="required">Revenue GL</label>
                  <select class="form-control select2" id="revenue_gl_id" name="revenue_gl_id" required>
                    <option value="0">Select</option>
                    @foreach($revenueAccounts as $account)
                      <option value="{{ $account->id }}" @selected(old('revenue_gl_id') == $account->id)>{{ $account->Code }} - {{ $account->name }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="form-group">
                  <label for="return_gl_id" class="required">Return GL</label>
                  <select class="form-control select2" id="return_gl_id" name="return_gl_id" required>
                    <option value="0">Select</option>
                    @foreach($returnAccounts as $account)
                      <option value="{{ $account->id }}" @selected(old('return_gl_id') == $account->id)>{{ $account->Code }} - {{ $account->name }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="form-group">
                  <label for="supply_type" class="required">Supply type</label>
                  <select class="form-control" id="supply_type" name="supply_type">
                    @foreach(['Purchased', 'Supplied by Customer', 'Produced'] as $st)
                      <option value="{{ $st }}" @selected(old('supply_type', 'Purchased') == $st)>{{ $st }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="form-group">
                  <label for="rate_change_allowed" class="required">Rate change allowed</label>
                  <select class="form-control" id="rate_change_allowed" name="rate_change_allowed">
                    <option value="YES" @selected(old('rate_change_allowed', 'YES') == 'YES')>YES</option>
                    <option value="NO" @selected(old('rate_change_allowed') == 'NO')>NO</option>
                  </select>
                </div>
              </div>
            </div>

            <div class="pc-card">
              <div class="pc-card-h"><h3>Shelf life &amp; tracking</h3></div>
              <div class="pc-card-b pc-fields">
                <div class="form-group">
                  <label for="pc_shelf_value" class="required">Shelf life</label>
                  <input type="number" step="0.01" min="0" class="form-control" id="pc_shelf_value" name="shelf_life_value" value="{{ old('shelf_life_value') }}" required>
                </div>
                <div class="form-group">
                  <label for="pc_shelf_unit" class="required">Shelf life unit</label>
                  <select class="form-control" id="pc_shelf_unit" name="shelf_life_unit" required>
                    <option value="">Select</option>
                    @foreach(['Days', 'Months', 'Years'] as $u)
                      <option value="{{ $u }}" {{ old('shelf_life_unit') == $u ? 'selected' : '' }}>{{ $u }}</option>
                    @endforeach
                  </select>
                </div>
                @foreach(['serial_barcode_required' => 'Serial barcode required', 'batch_code_required' => 'Batch code required', 'expiry_required' => 'Expiry required'] as $fld => $lbl)
                  <div class="form-group">
                    <label for="{{ $fld }}" class="required">{{ $lbl }}</label>
                    <select class="form-control" id="{{ $fld }}" name="{{ $fld }}">
                      <option value="YES" @selected(old($fld) == 'YES')>YES</option>
                      <option value="NO" @selected(old($fld, 'NO') == 'NO')>NO</option>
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
                <img src="" alt="" id="pcPicImg">
                <span class="ph" id="pcPicPh"><i class="mdi mdi-image-plus"></i>Click or drop a picture here</span>
              </label>
              <input type="file" name="image" id="pc_image" accept="image/png,image/jpeg,image/webp,image/gif" style="display:none">
              <div class="pc-new" id="pcPicNew"></div>
              <div style="display:flex;gap:6px">
                <label for="pc_image" class="btn btn-sm btn-outline-primary mb-0" style="text-transform:none;letter-spacing:0;font-size:.76rem !important"><i class="mdi mdi-upload"></i> Select picture</label>
                <button type="button" class="btn btn-sm btn-light" id="pcPicClear" style="display:none">Remove</button>
              </div>
              <small>JPG, PNG, WEBP or GIF, up to 5 MB. Kept in its own proportions.</small>
            </div>
          </div>
        </div>

        <div class="pc-card pc-units">
<!-- Unit Table Section -->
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
                <th width="12%">Rate</th>
                <th width="12%">Minimum Rate</th>
                <th width="15%">Barcode</th>
                <th width="12%">Rate Matrix</th>
                 <th width="8%">Sellable</th> 
                <th width="5%">Action</th>
            </tr>
        </thead>
        <tbody id="unitTableBody">
            <!-- Base Unit Row (Always Present) -->
            <tr class="unit-row" data-row-type="base" data-row-index="0">
                <td>
                    <span class="badge badge-primary">Base</span>
                    <input type="hidden" name="unit_rows[0][is_base]" value="1">
                    <input type="hidden" name="unit_rows[0][if_base_unit]" value="1">
                </td>
                <td>
                    <select class="form-control form-control-sm unit-select base-unit-select" 
                            name="unit_rows[0][base_unit_id]" required data-row-index="0">
                        <option value="">Select Base Unit</option>
                        @foreach($unit as $uni)
                        <option value="{{$uni->id}}" 
                                data-name="{{$uni->name}}"
                                {{ old('unit_rows.0.base_unit_id', '') == $uni->id ? 'selected' : '' }}>
                            {{$uni->name}}
                        </option>
                        @endforeach
                    </select>
                </td>
                <td>
                    <input type="number" class="form-control form-control-sm" value="1" 
                           name="unit_rows[0][base_unit_qty]" readonly step="any" min="1">
                </td>
                <td>
                    <input type="text" class="form-control form-control-sm convertable-unit base-convertable-unit" 
                           name="unit_rows[0][convertableUnit]" data-row-index="0" readonly>
                </td>
                <td>
                    <input type="number" class="form-control form-control-sm price-input base-price" 
                           placeholder="0.00" name="unit_rows[0][price]" step="any" 
                           data-row-index="0" required 
                           value="{{ old('unit_rows.0.price', '') }}">
                </td>
                <td>
                    <input type="number" class="form-control form-control-sm discount-input base-discount" 
                           placeholder="0.00" name="unit_rows[0][base_unit_discount]" 
                           step="any" data-row-index="0"
                           value="{{ old('unit_rows.0.base_unit_discount', '') }}">
                </td>
                <td>
                    <input type="text" class="form-control form-control-sm" 
                           placeholder="barcode" name="unit_rows[0][base_unit_barcode]"
                           value="{{ old('unit_rows.0.base_unit_barcode', '') }}">
                </td>
                <td>
                    <button type="button" class="btn btn-sm btn-info rate-matrix-btn" 
                            data-unit-id="{{ old('unit_rows.0.base_unit_id', '') }}"
                            data-unit-name="" 
                            data-unit-type="base"
                            data-row-index="0">
                        Rate Matrix
                    </button>
                </td>
                   <td>
        <select class="form-control form-control-sm" 
                name="unit_rows[0][is_sellable]"
                title="Controls whether this unit can be sold — the base unit itself stays active for conversions either way">
            <option value="1" {{ old('unit_rows.0.is_sellable', '1') == '1' ? 'selected' : '' }}>Yes</option>
            <option value="0" {{ old('unit_rows.0.is_sellable', '1') == '0' ? 'selected' : '' }}>No</option>
        </select>
    </td>
                <td>
                    <span class="text-muted"><i class="fas fa-lock"></i></span>
                </td>
            </tr>
            
            <!-- Additional Unit Row 1 -->
            <tr class="unit-row additional-row" data-row-type="additional" data-row-index="1" style="display: none;">
                <td>1</td>
                <td>
                    <select class="form-control form-control-sm unit-select" 
                            name="unit_rows[1][second_unit_id]" data-row-index="1">
                        <option value="">Select Unit</option>
                        @foreach($unit as $uni)
                        <option value="{{$uni->id}}" data-name="{{$uni->name}}">{{$uni->name}}</option>
                        @endforeach
                    </select>
                    <input type="hidden" name="unit_rows[1][if_second_unit]" value="0">
                </td>
                <td>
                    <input type="number" class="form-control form-control-sm" 
                           value="" name="unit_rows[1][second_unit_qty]" 
                           step="any" min="0.001" 
                           title="Must be greater than 1 (base unit quantity is always 1)"
                           placeholder="e.g. 12">
                </td>
                <td>
                    <input type="text" class="form-control form-control-sm convertable-unit" 
                           name="unit_rows[1][second_convertableUnit]" 
                           data-row-index="1" readonly>
                </td>
                <td>
                    <input type="number" class="form-control form-control-sm price-input" 
                           placeholder="0.00" name="unit_rows[1][second_unit_price]" 
                           step="any" data-row-index="1" value="0">
                </td>
                <td>
                    <input type="number" class="form-control form-control-sm discount-input" 
                           placeholder="0.00" name="unit_rows[1][second_unit_discount]" 
                           step="any" data-row-index="1" value="0">
                </td>
                <td>
                    <input type="text" class="form-control form-control-sm" 
                           placeholder="barcode" name="unit_rows[1][second_unit_barcode]">
                </td>
                <td>
                    <button type="button" class="btn btn-sm btn-info rate-matrix-btn" 
                            data-unit-id=""
                            data-unit-name=""
                            data-unit-type="additional"
                            data-row-index="1">
                        Rate Matrix
                    </button>
                </td>
                   <td>
        <select class="form-control form-control-sm" 
                name="unit_rows[1][is_sellable]">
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
            
            <!-- Additional Unit Row 2 -->
            <tr class="unit-row additional-row" data-row-type="additional" data-row-index="2" style="display: none;">
                <td>2</td>
                <td>
                    <select class="form-control form-control-sm unit-select" 
                            name="unit_rows[2][third_unit_id]" data-row-index="2">
                        <option value="">Select Unit</option>
                        @foreach($unit as $uni)
                        <option value="{{$uni->id}}" data-name="{{$uni->name}}">{{$uni->name}}</option>
                        @endforeach
                    </select>
                    <input type="hidden" name="unit_rows[2][if_third_unit]" value="0">
                </td>
                <td>
                    <input type="number" class="form-control form-control-sm" 
                           value="" name="unit_rows[2][third_unit_qty]" 
                           step="any" min="0.001" 
                           title="Must be greater than 1 (base unit quantity is always 1)"
                           placeholder="e.g. 24">
                </td>
                <td>
                    <input type="text" class="form-control form-control-sm convertable-unit" 
                           name="unit_rows[2][third_convertableUnit]" 
                           data-row-index="2" readonly>
                </td>
                <td>
                    <input type="number" class="form-control form-control-sm price-input" 
                           placeholder="0.00" name="unit_rows[2][third_unit_price]" 
                           step="any" data-row-index="2" value="0">
                </td>
                <td>
                    <input type="number" class="form-control form-control-sm discount-input" 
                           placeholder="0.00" name="unit_rows[2][third_unit_discount]" 
                           step="any" data-row-index="2" value="0">
                </td>
                <td>
                    <input type="text" class="form-control form-control-sm" 
                           placeholder="barcode" name="unit_rows[2][third_unit_barcode]">
                </td>
                <td>
                    <button type="button" class="btn btn-sm btn-info rate-matrix-btn" 
                            data-unit-id=""
                            data-unit-name=""
                            data-unit-type="additional"
                            data-row-index="2">
                         Rate Matrix
                    </button>
                </td>
                 <td>
        <select class="form-control form-control-sm" 
                name="unit_rows[2][is_sellable]">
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
        </tbody>
    </table>
    <div class="alert alert-info py-1 mb-2">
        <small><i class="fas fa-info-circle mr-1"></i> Base unit is always required. You can add up to 2 additional units. Each additional unit's quantity must be greater than 1 (base unit qty is always 1), and no two units can share the same conversion quantity.</small>
    </div>
</div>
                        
        </div>

        <div class="pc-foot">
          <a href="{{ route('product.index') }}" class="btn btn-light">Cancel</a>
          <button type="submit" class="btn btn-primary submit"><i class="mdi mdi-content-save-outline"></i> Save product</button>
        </div>
      </form>
        </div>
    </div>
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

<!-- Upload Products Modal -->
<!-- Upload Products Modal -->
<div class="modal fade" id="uploadProductModal" tabindex="-1" role="dialog" aria-labelledby="uploadProductModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="uploadProductModalLabel">Upload Products</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <form action="{{ route('product.import') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="modal-body">
          <p class="mb-2">
            Upload an Excel file matching the columns in the template below.
          </p>
          <p class="mb-3">
            <a href="{{ route('product.import.template') }}" class="btn btn-link p-0" id="downloadProductTemplateBtn">
              <i class="fas fa-download"></i> Download Template
            </a>
          </p>

          <div class="form-group">
            <label for="productImportFile">Select Excel File</label>
            <input type="file" class="form-control-file" id="productImportFile" name="file" accept=".xlsx,.xls,.csv" required />
            <small class="form-text text-muted">Accepted formats: .xlsx, .xls, .csv (max 5 MB)</small>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">
            <i class="fas fa-upload"></i> Upload
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

@endsection

@section('script')
<script src="{{url('front-end/assets/js/jquery-3.3.1.js')}}"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(document).ready(function() {
    let activeAdditionalRows = 0;
    const maxAdditionalRows = 2;
    const totalAdditionalRows = 2; // Pre-defined rows
    
    // Initialize base unit
    updateBaseUnitConvertable();
    
    // Add Row Functionality
    $('#addUnitRow').click(function() {
        if (activeAdditionalRows >= maxAdditionalRows) {
            alert('Maximum ' + maxAdditionalRows + ' additional units allowed.');
            return;
        }
        
        // Show the next hidden additional row
        const nextRowIndex = activeAdditionalRows + 1;
        const nextRow = $(`.additional-row[data-row-index="${nextRowIndex}"]`);
        
        if (nextRow.length) {
            nextRow.show();
            
            // Update the hidden checkbox value to indicate this unit is active
            nextRow.find('input[type="hidden"][name*="if_"]').val('1');

            // Populate the Convertable Unit column immediately with the
            // base unit's name, instead of leaving it blank until the user
            // manually changes the unit dropdown.
            const baseUnitText = $('.base-convertable-unit').val();
            if (baseUnitText) {
                nextRow.find('.convertable-unit').val(baseUnitText);
            }

            activeAdditionalRows++;
            
            // Disable add button if max reached
            if (activeAdditionalRows >= maxAdditionalRows) {
                $('#addUnitRow').prop('disabled', true).addClass('btn-secondary').removeClass('btn-success');
            }
        }
    });
    
    // Remove Row Functionality
    $(document).on('click', '.remove-unit-row', function() {
        const row = $(this).closest('tr');
        const rowIndex = row.data('row-index');
        const rowType = row.data('row-type');
        
        if (rowType === 'base') {
            alert('Base unit cannot be removed.');
            return;
        }
        
        // Hide the row instead of removing it
        row.hide();
        
        // Reset the form fields
        row.find('select').val('').trigger('change');
        row.find('input[type="number"]').val('');
        row.find('input[type="text"]').val('');
        
        // Update the hidden checkbox value to indicate this unit is inactive
        row.find('input[type="hidden"][name*="if_"]').val('0');
        
        activeAdditionalRows--;
        
        // Re-enable add button
        $('#addUnitRow').prop('disabled', false).addClass('btn-success').removeClass('btn-secondary');
        
        // Renumber visible rows
        renumberAdditionalRows();
    });
    
    // Renumber visible additional rows
    function renumberAdditionalRows() {
        let visibleCount = 0;
        
        $('.additional-row:visible').each(function(index) {
            visibleCount++;
            $(this).find('td:first').text(visibleCount);
        });
    }
    
    // Update base unit convertable field
    function updateBaseUnitConvertable() {
        const baseUnitSelect = $('.base-unit-select');
        const selectedOption = baseUnitSelect.find('option:selected');
        
        if (selectedOption.length > 0) {
            const selectedText = selectedOption.data('name');
            $('.base-convertable-unit').val(selectedText);
            
            // Update all additional unit convertable fields
            $('.convertable-unit:not(.base-convertable-unit)').each(function() {
                $(this).val(selectedText);
            });
        }
    }
    
    // When base unit changes
    $(document).on('change', '.base-unit-select', function() {
        updateBaseUnitConvertable();
    });
    
    // When additional unit select changes
    $(document).on('change', '.unit-select:not(.base-unit-select)', function() {
        const rowIndex = $(this).data('row-index');
        const selectedText = $(this).find('option:selected').data('name');
        
        // Get base unit value for convertable unit
        const baseUnitText = $('.base-convertable-unit').val();
        if (baseUnitText) {
            $(this).closest('tr').find('.convertable-unit').val(baseUnitText);
        }
    });

    /* =====================================================
       BLOCK DUPLICATE UNIT SELECTION IN REAL TIME
       Applies to base, second, and third unit selects - the
       same unit cannot be used in more than one row.
    ===================================================== */
    $(document).on('change', '.unit-select', function () {
        const $changed = $(this);
        const selectedId = $changed.val();
        if (!selectedId) return;

        let duplicateFound = false;
        $('.unit-select').each(function () {
            if (this === $changed[0]) return;
            const $tr = $(this).closest('tr');
            if (!$tr.is(':visible')) return;
            if ($(this).val() && String($(this).val()) === String(selectedId)) {
                duplicateFound = true;
            }
        });

        if (duplicateFound) {
            alert('This unit is already used in another row. Each unit can only be used once per product.');
            $changed.val('');
            $changed.closest('tr').find('.convertable-unit').val('');
            if ($changed.hasClass('base-unit-select')) {
                $('.convertable-unit').val('');
            }
        }
    });

    /* =====================================================
       BLOCK DUPLICATE CONVERSION QTY BETWEEN DIFFERENT UNITS
       Second and Third units cannot both convert to the same
       number of base units (e.g. both = 12.000 PCS).
    ===================================================== */
    $(document).on('change', 'input[name="unit_rows[1][second_unit_qty]"], input[name="unit_rows[2][third_unit_qty]"]', function () {
        const $changed = $(this);
        const qtyVal = parseFloat($changed.val());
        if (isNaN(qtyVal)) return;

        // Base unit qty is always 1, so any additional unit must convert
        // to MORE than 1 base unit.
        if (qtyVal <= 1) {
            alert('Unit quantity must be greater than 1, since the base unit quantity is always 1.');
            $changed.val('');
            return;
        }

        const isSecond = $changed.attr('name').indexOf('second_unit_qty') !== -1;
        const otherName = isSecond ? 'unit_rows[2][third_unit_qty]' : 'unit_rows[1][second_unit_qty]';
        const $otherField = $('input[name="' + otherName + '"]');
        const $otherRow = $otherField.closest('tr');

        if ($otherRow.is(':visible')) {
            const otherQty = parseFloat($otherField.val());
            if (!isNaN(otherQty) && otherQty === qtyVal) {
                alert('Another unit already has the same conversion (' + qtyVal + '). Two different units cannot share the same conversion quantity.');
                $changed.val('');
            }
        }
    });
    
    // Price validation for all rows
    $(document).on('change', '.price-input, .discount-input', function(e) {
        const row = $(this).closest('tr');
        const priceInput = row.find('.price-input');
        const discountInput = row.find('.discount-input');
        
        const price = parseFloat(priceInput.val()) || 0;
        const discount = parseFloat(discountInput.val()) || 0;
        
        if (discount > price) {
            if ($(this).is('.price-input')) {
                alert("Price must be greater than Minimum Price");
                priceInput.val(discount);
            }
            if ($(this).is('.discount-input')) {
                alert("Minimum Price must be less than Price");
                discountInput.val(price);
            }
        }
    });
    
    // Base unit price validation (special case)
    $(document).on('change', '.base-price, .base-discount', function(e) {
        const price = parseFloat($('.base-price').val()) || 0;
        const discount = parseFloat($('.base-discount').val()) || 0;
        
        if (discount > price) {
            if ($(this).is('.base-price')) {
                alert("Price must be greater than Minimum Price");
                $('.base-price').val(discount);
            }
            if ($(this).is('.base-discount')) {
                alert("Minimum Price must be less than Price");
                $('.base-discount').val(price);
            }
        }
    });
    function initializeBaseUnit() {
        // Check if there's an old value from validation
        const oldBaseUnitId = "{{ old('unit_rows.0.base_unit_id', '') }}";
        const oldPrice = "{{ old('unit_rows.0.price', '') }}";
        const oldDiscount = "{{ old('unit_rows.0.base_unit_discount', '') }}";
        const oldBarcode = "{{ old('unit_rows.0.base_unit_barcode', '') }}";
        
        if (oldBaseUnitId) {
            $('.base-unit-select').val(oldBaseUnitId).trigger('change');
        } else {
            // Set a default value if none exists
            $('.base-unit-select').val($('.base-unit-select option:first').val()).trigger('change');
        }
        
        if (oldPrice) {
            $('.base-price').val(oldPrice);
        }
        
        if (oldDiscount) {
            $('.base-discount').val(oldDiscount);
        }
        
        if (oldBarcode) {
            $('input[name="unit_rows[0][base_unit_barcode]"]').val(oldBarcode);
        }
    }
    
    // Call initialization
    initializeBaseUnit();
    
    // Form validation before submission
  // Form validation before submission
$('.form-sample').on('submit', function(e) {
    const productName = $('input[name="name"]').val();

    if (productName.includes('  ')) {
        e.preventDefault();
        alert('Product Name cannot have double space');
        return false;
    }
    
    let isValid = true;
    let errorMessage = '';
    
    // Check base unit selection
    const baseUnitId = $('.base-unit-select').val();
    if (!baseUnitId) {
        isValid = false;
        errorMessage = 'Base Unit is required';
    }
    
    // Check base unit price
    const basePrice = $('.base-price').val();
    if (!basePrice || parseFloat(basePrice) <= 0) {
        isValid = false;
        errorMessage = 'Price is required and must be greater than 0';
    }

    // Which additional rows are currently active
    const secondActive = $('.additional-row[data-row-index="1"]').is(':visible');
    const thirdActive = $('.additional-row[data-row-index="2"]').is(':visible');

    // ---- Duplicate unit selection (base + second + third) ----
    if (isValid) {
        const activeUnitIds = [];
        if (baseUnitId) activeUnitIds.push(String(baseUnitId));
        if (secondActive) {
            const v = $('select[name="unit_rows[1][second_unit_id]"]').val();
            if (v) activeUnitIds.push(String(v));
        }
        if (thirdActive) {
            const v = $('select[name="unit_rows[2][third_unit_id]"]').val();
            if (v) activeUnitIds.push(String(v));
        }
        const uniqueUnitIds = new Set(activeUnitIds);
        if (uniqueUnitIds.size !== activeUnitIds.length) {
            isValid = false;
            errorMessage = 'The same unit cannot be selected in more than one row.';
        }
    }

    // ---- Conversion qty must be > 1 for active additional units ----
    let secondQty = null;
    let thirdQty = null;

    if (isValid && secondActive) {
        secondQty = parseFloat($('input[name="unit_rows[1][second_unit_qty]"]').val());
        if (isNaN(secondQty) || secondQty <= 0) {
            isValid = false;
            errorMessage = 'Second unit quantity must be greater than 0';
        } else if (secondQty <= 1) {
            isValid = false;
            errorMessage = 'Second unit quantity must be greater than 1, since the base unit quantity is always 1';
        }
    }

    if (isValid && thirdActive) {
        thirdQty = parseFloat($('input[name="unit_rows[2][third_unit_qty]"]').val());
        if (isNaN(thirdQty) || thirdQty <= 0) {
            isValid = false;
            errorMessage = 'Third unit quantity must be greater than 0';
        } else if (thirdQty <= 1) {
            isValid = false;
            errorMessage = 'Third unit quantity must be greater than 1, since the base unit quantity is always 1';
        }
    }

    // ---- No duplicate conversion qty between second and third ----
    if (isValid && secondActive && thirdActive && secondQty !== null && thirdQty !== null && secondQty === thirdQty) {
        isValid = false;
        errorMessage = 'Second unit and Third unit cannot have the same conversion quantity. Each unit must convert to a distinct number of base units.';
    }

    // ---- Rate / minimum rate cannot be negative ----
    if (isValid) {
        const priceFields = [
            { label: 'Base', price: $('.base-price'), discount: $('.base-discount') }
        ];
        if (secondActive) {
            priceFields.push({
                label: 'Second',
                price: $('input[name="unit_rows[1][second_unit_price]"]'),
                discount: $('input[name="unit_rows[1][second_unit_discount]"]')
            });
        }
        if (thirdActive) {
            priceFields.push({
                label: 'Third',
                price: $('input[name="unit_rows[2][third_unit_price]"]'),
                discount: $('input[name="unit_rows[2][third_unit_discount]"]')
            });
        }

        for (const f of priceFields) {
            const priceVal = parseFloat(f.price.val());
            const discountVal = parseFloat(f.discount.val());

            if (!isNaN(priceVal) && priceVal < 0) {
                isValid = false;
                errorMessage = f.label + ' rate cannot be negative';
                break;
            }
            if (!isNaN(discountVal) && discountVal < 0) {
                isValid = false;
                errorMessage = f.label + ' minimum rate cannot be negative';
                break;
            }
        }
    }
    
    if (!isValid) {
        e.preventDefault();
        alert(errorMessage);
        return false;
    }
    
    // Update hidden checkbox values for active additional units
    $('.additional-row:visible').each(function() {
        const rowIndex = $(this).data('row-index');
        const checkboxName = rowIndex === 1 ? 'if_second_unit' : 'if_third_unit';
        $(this).find(`input[name="unit_rows[${rowIndex}][${checkboxName}]"]`).val('1');
    });
    
    // Update hidden checkbox values for hidden additional units
    $('.additional-row:hidden').each(function() {
        const rowIndex = $(this).data('row-index');
        const checkboxName = rowIndex === 1 ? 'if_second_unit' : 'if_third_unit';
        $(this).find(`input[name="unit_rows[${rowIndex}][${checkboxName}]"]`).val('0');
    });
    
    return true;
});
});
</script>
<script type="text/javascript">
    $(document).ready(function(){
      function updateConvertableUnits() {
            var selectedText = $("#base_unit_id option:selected").data("name"); // Get selected unit name
            $("#third_convertableUnit").val(selectedText);
            $("#second_convertableUnit").val(selectedText);
            $("#convertableUnit").val(selectedText);
        }

        updateConvertableUnits(); // Set initial values when the page loads

        $("#base_unit_id").change(function () {
            updateConvertableUnits(); // Update values when selection changes
        }); 

      $('#category_id').change(function(){
        var category_id=$(this).val();

$.ajax({
         type:"GET",
         url:"{{url('/get-sub-category')}}?category_id="+category_id,
         success:function(res){  

console.log(res);

 if(res){
   $("#sub_category_id").empty();

              $("#sub_category_id").append('<option value="0">Select Sub category</option>');
              $.each(res, function (id, value)  
              {  

                   $("#sub_category_id").append('<option style="text-transform: uppercase;" value="'+id+'">'+value+'</option>'); 
              });  
         
          }else{
             $("#sub_category_id").empty();
          }

         }

       });
      });
 
    });

    
    $(document).ready(function() {

      
      $("#base_unit_discount, #price").change(function (e) {
    var lil = parseFloat($("#base_unit_discount").val(), 10);
    var big = parseFloat($("#price").val(), 10);
    $('#lil').text(lil);
    $('#big').text(big);
    if (lil > big) {
        var targ = $(e.target);
        if (targ.is("#price")) {
            alert("Price must be greater than Minimum Price");
            $('#price').val(lil);
        }
        if (targ.is("#base_unit_discount")) {
            alert("Minimum Price must be less than Price");
            $('#base_unit_discount').val(big);
        }
    }
});

      $("#third_unit_discount, #third_unit_price").change(function (e) {
    var lil = parseFloat($("#third_unit_discount").val(), 10);
    var big = parseFloat($("#third_unit_price").val(), 10);
    $('#lil').text(lil);
    $('#big').text(big);
    if (lil > big) {
        var targ = $(e.target);
        if (targ.is("#third_unit_price")) {
            alert("Price must be greater than Minimum Price");
            $('#third_unit_price').val(lil);
        }
        if (targ.is("#third_unit_discount")) {
            alert("Minimum Price must be less than Price");
            $('#third_unit_discount').val(big);
        }
    }
});

      $("#second_unit_discount, #second_unit_price").change(function (e) {
    var lil = parseFloat($("#second_unit_discount").val(), 10);
    var big = parseFloat($("#second_unit_price").val(), 10);
    $('#lil').text(lil);
    $('#big').text(big);
    if (lil > big) {
        var targ = $(e.target);
        if (targ.is("#second_unit_price")) {
            alert("Price must be greater than Minimum Price");
            $('#second_unit_price').val(lil);
        }
        if (targ.is("#second_unit_discount")) {
            alert("Minimum Price must be less than Price");
            $('#second_unit_discount').val(big);
        }
    }
});


});

      </script>
      <script>
        
// Rate Matrix functionality
$(document).ready(function() {
    let rateMatrixRows = 0;
    let currentUnitData = {};
    
    // Store rate matrix data in a global object
    window.rateMatrixData = {};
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


    // Open Rate Matrix Modal
    $(document).on('click', '.rate-matrix-btn', function() {
        const $btn = $(this);
        const rowIndex = $btn.data('row-index');
        const unitType = $btn.data('unit-type');
        const unitId = $btn.data('unit-id');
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
        loadRateMatrixData(rowIndex, unitType, dataKey);

        // Show modal
        $('#rateMatrixModal').modal('show');
    });

    // Load existing rate matrix data
    function loadRateMatrixData(rowIndex, unitType, dataKey) {
        // Check if we have saved data in our global object
        if (window.rateMatrixData[dataKey] && window.rateMatrixData[dataKey].length > 0) {
            // Load from stored data
            const savedData = window.rateMatrixData[dataKey];
            savedData.forEach(function(row) {
                addRateMatrixRowWithData(row.min_qty, row.rate, row.min_rate);
            });
        } else {
            // Check if there's a hidden input with data
            const hiddenInputName = unitType === 'base' 
                ? `unit_rows[${rowIndex}][rate_matrix]` 
                : `unit_rows[${rowIndex}][rate_matrix]`;
            
            const existingHidden = $(`input[name="${hiddenInputName}"]`);
            if (existingHidden.length > 0 && existingHidden.val()) {
                try {
                    const parsedData = JSON.parse(existingHidden.val());
                    if (Array.isArray(parsedData) && parsedData.length > 0) {
                        // Store in global object
                        window.rateMatrixData[dataKey] = parsedData;
                        parsedData.forEach(function(row) {
                            addRateMatrixRowWithData(row.min_qty, row.rate, row.min_rate);
                        });
                        return;
                    }
                } catch(e) {
                    console.error('Error parsing rate matrix data:', e);
                }
            }
            
            // If no data exists, start with one empty row
            addRateMatrixRow();
        }
    }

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
    $('#saveRateMatrixBtn').on('click', function() {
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
        
        // Store the data on the button as well
        $btn.data('saved-data', rows);

        // Show success message
        Swal.fire({
            icon: 'success',
            title: 'Rate Matrix Saved',
            text: 'Rate matrix has been saved successfully!',
            timer: 1500,
            showConfirmButton: false
        });

        // Close modal after a short delay
        setTimeout(function() {
            $('#rateMatrixModal').modal('hide');
        }, 500);
    });

    // Reset modal when closed (but keep the data in global object)
    $('#rateMatrixModal').on('hidden.bs.modal', function() {
        // Don't clear rateMatrixData here - we want to keep it
        // Only clear the modal fields
        $('#rateMatrixBody').empty();
        rateMatrixRows = 0;
        // Don't clear the hidden fields or global data
    });

    // When unit select changes, update the rate matrix button and clear saved data
    $(document).on('change', '.unit-select', function() {
        const row = $(this).closest('tr');
        const rowIndex = row.data('row-index');
        const unitName = $(this).find('option:selected').data('name');
        const unitId = $(this).val();

        const $btn = row.find('.rate-matrix-btn');
        $btn.data('unit-id', unitId);
        $btn.data('unit-name', unitName || '');
        
        // Reset button if unit changed
        if (unitId) {
            $btn.removeClass('btn-success').addClass('btn-info');
            $btn.html('<i class="fas fa-table"></i> Rate Matrix');
            
            // Clear saved data for this unit since it changed
            const dataKey = `${$btn.data('unit-type')}_${rowIndex}`;
            delete window.rateMatrixData[dataKey];
            
            // Remove hidden input
            const hiddenInputName = `unit_rows[${rowIndex}][rate_matrix]`;
            $(`input[name="${hiddenInputName}"]`).remove();
        }
    });

    // Initialize rate matrix buttons on page load
    function initializeRateMatrixButtons() {
        $('.unit-row').each(function() {
            const $row = $(this);
            const $btn = $row.find('.rate-matrix-btn');
            const $select = $row.find('.unit-select');
            
            if ($select.length) {
                const unitId = $select.val();
                const unitName = $select.find('option:selected').data('name');
                $btn.data('unit-id', unitId || '');
                $btn.data('unit-name', unitName || '');
                
                // Check if there's already saved data
                const rowIndex = $row.data('row-index');
                const unitType = $btn.data('unit-type');
                const dataKey = `${unitType}_${rowIndex}`;
                const hiddenInputName = `unit_rows[${rowIndex}][rate_matrix]`;
                const existingHidden = $(`input[name="${hiddenInputName}"]`);
                
                if (existingHidden.length > 0 && existingHidden.val()) {
                    try {
                        const parsedData = JSON.parse(existingHidden.val());
                        if (Array.isArray(parsedData) && parsedData.length > 0) {
                            window.rateMatrixData[dataKey] = parsedData;
                            $btn.removeClass('btn-info').addClass('btn-success');
                            $btn.html('<i class="fas fa-check mr-1"></i> Saved');
                        }
                    } catch(e) {
                        console.error('Error parsing rate matrix data:', e);
                    }
                }
            }
        });
    }

    initializeRateMatrixButtons();
});
      </script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function () {

    $('.select2').select2({
        placeholder: "Select an Account",
        allowClear: true,
        width: '100%'
    });

    $('.form-sample').on('keypress', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            return false;
        }
    });
    // Prevent double spaces in Product Name
$(document).on('input', 'input[name="name"]', function () {
    let value = $(this).val();

    if (value.includes('  ')) {
        alert('Product Name cannot have double space');
        
        // Replace multiple spaces with single space
        value = value.replace(/\s{2,}/g, ' ');
        $(this).val(value);
    }
});


});
</script>

<script>
$(document).ready(function () {
    // Reset the modal each time it's opened
    $('#uploadProductModal').on('show.bs.modal', function () {
        $('#productImportFile').val('');
    });

    // Download Template
    $('#downloadProductTemplateBtn').on('click', function(e) {
        e.preventDefault();
        window.location.href = $(this).attr('href');
    });
});
</script>


<script>
// (2026-11-22) picture preview on New Product
(function () {
  var input = document.getElementById('pc_image'), box = document.getElementById('pcPicBox'), img = document.getElementById('pcPicImg'),
      ph = document.getElementById('pcPicPh'), note = document.getElementById('pcPicNew'), clr = document.getElementById('pcPicClear');
  if (!input) return;
  var MAX = 5 * 1024 * 1024, TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
  function reset() { input.value = ''; img.style.display = 'none'; img.src = ''; ph.style.display = ''; note.style.display = 'none'; clr.style.display = 'none'; }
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