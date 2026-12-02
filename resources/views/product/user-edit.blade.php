@extends('layouts.layout')
@section('content')
{{-- (2026-11-22) Limited product edit, rebuilt: the editable fields first (code, names, product type, picture), the
     rest shown as read-only values instead of greyed-out dropdowns, and the units with their barcodes. The picture
     can now be changed here too: it used to be commented out, so users without the full Edit could not attach one.
     Posted fields are the same as before (product.limited-update). --}}
@include('partials.mz-style')
@include('partials.mz-skin')
@php
  $pick = fn ($list, $id, $field = 'name') => optional($list->firstWhere('id', $id))->{$field};
  $gl = function ($list, $id) {
      if (empty($id)) return null;
      $a = $list->firstWhere('id', $id);
      return $a ? trim(($a->Code ?? $a->code ?? '') . ' – ' . $a->name, ' –') : null;
  };
  $ro = [
      'Category'          => $pick($category, $product->category_id),
      'Sub category'      => $pick($subCategory, $product->sub_category_id),
      'Brand'             => $pick($brand, $product->brand_id),
      'Supplier'          => $pick($supplier, $product->supplier_id),
      'Tax'               => $pick($tax, $product->tax_id),
      'Revenue GL'        => $gl($revenueAccounts, $product->revenue_gl_id),
      'Return GL'         => $gl($returnAccounts, $product->return_gl_id),
      'Supply type'       => $product->supply_type,
      'Status'            => $product->status == 1 ? 'Active' : 'Inactive',
      'Rate change'       => $product->rate_change_allowed,
      'Shelf life'        => $product->shelf_life_value ? rtrim(rtrim(number_format((float) $product->shelf_life_value, 2, '.', ''), '0'), '.') . ' ' . $product->shelf_life_unit : null,
      'Serial barcode'    => $product->serial_barcode_required,
      'Batch code'        => $product->batch_code_required,
      'Expiry'            => $product->expiry_required,
  ];
  $imgUrl = ($product->pro_image && $product->pro_image !== 'default.jpg' && file_exists(public_path('uploads/product/' . $product->pro_image)))
      ? url('/uploads/product/' . $product->pro_image) : null;
  $existingUnits = $product->displayexistingproduct;
  $baseUnit = $existingUnits->where('base_unit', 'YES')->first();
  $additionalUnits = $existingUnits->where('base_unit', 'NO')->sortBy('id');
  $unitName = fn ($id) => optional($unit->firstWhere('id', $id))->name;
@endphp
<style>
  .ue-grid { display:grid; grid-template-columns: minmax(0,1fr) 260px; gap:12px; align-items:start; }
  @media (max-width: 991px) { .ue-grid { grid-template-columns: minmax(0,1fr); } }
  .ue-card { background:#fff; border:1px solid var(--line); border-radius:14px; margin-bottom:12px; }
  .ue-card-h { display:flex; align-items:center; justify-content:space-between; gap:8px; padding:11px 16px; border-bottom:1px solid var(--line); }
  .ue-card-h h3 { margin:0; font-size:.9rem; font-weight:800; }
  .ue-card-b { padding:14px 16px; }
  .ue-tag { font-size:.66rem; font-weight:800; letter-spacing:.04em; text-transform:uppercase; border-radius:999px; padding:3px 9px; }
  .ue-tag.edit { background:var(--good-soft); color:var(--good); }
  .ue-tag.lock { background:#f1f3f8; color:var(--muted); }
  .ue-fields { display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:4px 14px; }
  .ue-ro { display:grid; grid-template-columns:repeat(auto-fit, minmax(170px, 1fr)); gap:10px 14px; }
  .ue-ro div { min-width:0; }
  .ue-ro span { display:block; font-size:.64rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--muted); }
  .ue-ro b { display:block; font-size:.84rem; font-weight:600; color:inherit; overflow-wrap:anywhere; }
  .ue-ro b.none { color:#b4b9c6; font-weight:500; }
  .ue-desc { margin-top:12px; padding-top:10px; border-top:1px dashed var(--line); font-size:.82rem; }
  .ue-pic { display:flex; flex-direction:column; align-items:center; gap:10px; }
  .ue-pic-box { width:100%; aspect-ratio:1/1; max-width:220px; border:1.5px dashed #cfd5e2; border-radius:14px; background:#f8f9fc;
    display:flex; align-items:center; justify-content:center; overflow:hidden; cursor:pointer; position:relative; }
  .ue-pic-box img { width:100%; height:100%; object-fit:contain; background:#fff; }
  .ue-pic-box .ph { text-align:center; color:var(--muted); font-size:.78rem; padding:10px; }
  .ue-pic-box .ph i { font-size:2rem; display:block; color:#b4b9c6; }
  .ue-pic-box.drag { border-color:var(--accent); background:#f3f6ff; }
  .ue-pic-btns { display:flex; gap:6px; flex-wrap:wrap; justify-content:center; }
  .ue-pic small { color:var(--muted); font-size:.7rem; text-align:center; }
  .ue-pic .ue-new { display:none; font-size:.72rem; font-weight:700; color:var(--good); text-align:center; overflow-wrap:anywhere; }
  .ue-units td .form-control { height:32px; min-height:32px; }
  .ue-units .bc { min-width:170px; }
  .ue-units .muted { color:var(--muted); font-size:.74rem; }
  .ue-foot { display:flex; justify-content:flex-end; gap:8px; position:sticky; bottom:0; background:rgba(255,255,255,.96);
    border-top:1px solid var(--line); padding:10px 0 4px; margin-top:4px; z-index:5; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero">
        <div><h1>{{ $product->name }}</h1><div class="mz-sub" style="color:rgba(255,255,255,.8)">Update product · {{ $product->code ?: 'no code' }}</div></div>
        <div class="mz-right">@include('partials.back-link', ['url' => route('product.index')])</div>
      </div>

      @if ($errors->any())
        <div class="alert alert-danger py-2 mb-2"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
      @endif
      @if(session('error'))<div class="alert alert-danger py-2 mb-2">{{ session('error') }}</div>@endif

      <form class="form-sample" id="ueForm" action="{{ route('product.limited-update', $product->id) }}" method="post" enctype="multipart/form-data">
        {{ csrf_field() }}
        @method('PUT')
        {{-- unchanged values still posted, as before --}}
        <input type="hidden" name="category_id" value="{{ $product->category_id }}">
        <input type="hidden" name="sub_category_id" value="{{ $product->sub_category_id }}">
        <input type="hidden" name="brand_id" value="{{ $product->brand_id }}">
        <input type="hidden" name="supplier_id" value="{{ $product->supplier_id }}">
        <input type="hidden" name="tax_id" value="{{ $product->tax_id }}">
        <input type="hidden" name="rate_change_allowed" value="{{ $product->rate_change_allowed }}">
        <input type="hidden" name="status" value="{{ $product->status }}">
        <input type="hidden" name="description" value="{{ $product->description }}">
        <input type="hidden" name="revenue_gl_id" value="{{ $product->revenue_gl_id }}">
        <input type="hidden" name="return_gl_id" value="{{ $product->return_gl_id }}">
        <input type="hidden" name="supply_type" value="{{ $product->supply_type }}">
        <input type="hidden" name="shelf_life_unit" value="{{ $product->shelf_life_unit }}">
        <input type="hidden" name="shelf_life_value" value="{{ $product->shelf_life_value }}">
        <input type="hidden" name="serial_barcode_required" value="{{ $product->serial_barcode_required }}">
        <input type="hidden" name="batch_code_required" value="{{ $product->batch_code_required }}">
        <input type="hidden" name="expiry_required" value="{{ $product->expiry_required }}">

        <div class="ue-grid">
          <div>
            <div class="ue-card">
              <div class="ue-card-h"><h3>Product details</h3><span class="ue-tag edit">Editable</span></div>
              <div class="ue-card-b ue-fields">
                <div class="form-group">
                  <label for="ue_code">Product code</label>
                  <input type="text" class="form-control" id="ue_code" name="code" value="{{ old('code', $product->code) }}" placeholder="Product code">
                </div>
                <div class="form-group">
                  <label for="ue_name" class="required">Name</label>
                  <input type="text" class="form-control" id="ue_name" name="name" value="{{ old('name', $product->name) }}" placeholder="Product name" required>
                </div>
                <div class="form-group">
                  <label for="ue_alt">Alternate name</label>
                  <input type="text" class="form-control" id="ue_alt" name="alternate_name" value="{{ old('alternate_name', $product->alternate_name) }}" placeholder="Alternate name">
                </div>
                <div class="form-group">
                  <label for="ue_alt_exp">Alternate name – export</label>
                  <input type="text" class="form-control" id="ue_alt_exp" name="alternate_name_export" value="{{ old('alternate_name_export', $product->alternate_name_export) }}" placeholder="Alternate name for export">
                </div>
                <div class="form-group">
                  <label for="product_type">Product type</label>
                  <select class="form-control" id="product_type" name="product_type">
                    <option value="">-- Select product type --</option>
                    @foreach($productsetups as $setup)
                      <option value="{{ $setup->name }}" @selected(old('product_type', $product->product_type) == $setup->name)>{{ $setup->name }}</option>
                    @endforeach
                  </select>
                </div>
              </div>
            </div>

            <div class="ue-card">
              <div class="ue-card-h"><h3>Classification, accounts &amp; settings</h3><span class="ue-tag lock"><i class="mdi mdi-lock-outline"></i> Read-only</span></div>
              <div class="ue-card-b">
                <div class="ue-ro">
                  @foreach($ro as $label => $value)
                    <div><span>{{ $label }}</span>@if($value !== null && $value !== '')<b>{{ $value }}</b>@else<b class="none">–</b>@endif</div>
                  @endforeach
                </div>
                @if($product->description)
                  <div class="ue-desc"><span class="mz-sub" style="font-weight:800;text-transform:uppercase;letter-spacing:.05em">Description</span><div>{{ $product->description }}</div></div>
                @endif
              </div>
            </div>
          </div>

          <div class="ue-card">
            <div class="ue-card-h"><h3>Picture</h3><span class="ue-tag edit">Editable</span></div>
            <div class="ue-card-b ue-pic">
              <label class="ue-pic-box" id="uePicBox" for="ue_image" title="Choose a picture">
                @if($imgUrl)
                  <img src="{{ $imgUrl }}" alt="{{ $product->name }}" id="uePicImg">
                @else
                  <img src="" alt="" id="uePicImg" style="display:none">
                  <span class="ph" id="uePicPh"><i class="mdi mdi-image-plus"></i>No picture yet<br>Click or drop one here</span>
                @endif
              </label>
              <input type="file" name="image" id="ue_image" accept="image/png,image/jpeg,image/webp,image/gif" style="display:none">
              <div class="ue-new" id="uePicNew"></div>
              <div class="ue-pic-btns">
                <label for="ue_image" class="btn btn-sm btn-outline-primary mb-0"><i class="mdi mdi-upload"></i> {{ $imgUrl ? 'Change picture' : 'Select picture' }}</label>
                <button type="button" class="btn btn-sm btn-light" id="uePicUndo" style="display:none">Keep current</button>
              </div>
              <small>JPG, PNG, WEBP or GIF, up to 5 MB. Saved with the product when you press Update.</small>
            </div>
          </div>
        </div>

        <div class="ue-card">
          <div class="ue-card-h"><h3>Units &amp; barcodes</h3><span class="ue-tag edit">Barcodes editable</span></div>
          <div class="mz-scroll">
            <table class="table table-hover ue-units mb-0" id="unitTable">
              <thead>
                <tr><th style="width:70px">#</th><th>Unit</th><th class="text-right">Qty</th><th>Converts to</th><th class="text-right">Rate</th><th class="text-right">Minimum rate</th><th>Barcode</th><th>Stock</th></tr>
              </thead>
              <tbody id="unitTableBody">
                <tr class="unit-row" data-row-type="base">
                  <td>
                    <span class="badge badge-primary">Base</span>
                    <input type="hidden" name="unit_rows[0][is_base]" value="1">
                    <input type="hidden" name="unit_rows[0][if_base_unit]" value="1">
                    @if($baseUnit)
                      <input type="hidden" name="unit_rows[0][detail_id]" value="{{ $baseUnit->id }}">
                      <input type="hidden" name="unit_rows[0][base_unit_id]" value="{{ $baseUnit->unit }}">
                    @endif
                  </td>
                  <td><b>{{ $baseUnit ? $unitName($baseUnit->unit) : '–' }}</b></td>
                  <td class="text-right">1</td>
                  <td>{{ $baseUnit ? $unitName($baseUnit->unit) : '' }}</td>
                  <td class="text-right">{{ $baseUnit ? $baseUnit->price : '' }}</td>
                  <td class="text-right">{{ $baseUnit->minimum_rate ?? 0 }}</td>
                  <td class="bc">
                    <input type="text" class="form-control" placeholder="Barcode" name="unit_rows[0][base_unit_barcode]"
                           value="{{ old('unit_rows.0.base_unit_barcode', $baseUnit ? $baseUnit->barcode : '') }}">
                  </td>
                  <td class="muted">{{ $baseUnit ? ($unitStocks[$baseUnit->id] ?? 0) : '' }}</td>
                </tr>
                @foreach($additionalUnits as $additionalUnit)
                  @php $i = $loop->iteration; @endphp
                  <tr class="unit-row additional-row existing-unit" data-row-type="additional" data-unit-id="{{ $additionalUnit->id }}">
                    <td>
                      {{ $i }}
                      <input type="hidden" name="unit_rows[{{ $i }}][unit_id]" value="{{ $additionalUnit->unit }}">
                      <input type="hidden" name="unit_rows[{{ $i }}][detail_id]" value="{{ $additionalUnit->id }}">
                      <input type="hidden" name="unit_rows[{{ $i }}][if_unit]" value="1">
                      <input type="hidden" name="unit_rows[{{ $i }}][unit_qty]" value="{{ $additionalUnit->qty ?? 1 }}">
                      <input type="hidden" name="unit_rows[{{ $i }}][unit_price]" value="{{ $additionalUnit->price ?? 0 }}">
                      <input type="hidden" name="unit_rows[{{ $i }}][unit_discount]" value="{{ $additionalUnit->minimum_rate ?? 0 }}">
                    </td>
                    <td><b>{{ $unitName($additionalUnit->unit) }}</b></td>
                    <td class="text-right">{{ $additionalUnit->qty ?? 0 }}</td>
                    <td>{{ $baseUnit ? $unitName($baseUnit->unit) : '' }}</td>
                    <td class="text-right">{{ $additionalUnit->price ?? 0 }}</td>
                    <td class="text-right">{{ $additionalUnit->minimum_rate ?? 0 }}</td>
                    <td class="bc">
                      <input type="text" class="form-control" placeholder="Barcode" name="unit_rows[{{ $i }}][unit_barcode]"
                             value="{{ old('unit_rows.' . $i . '.unit_barcode', $additionalUnit->barcode) }}">
                    </td>
                    <td class="muted">{{ $unitStocks[$additionalUnit->id] ?? 0 }}</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        </div>

        <div class="ue-foot">
          <a href="{{ route('product.index') }}" class="btn btn-light">Cancel</a>
          <button type="submit" class="btn btn-primary submit" id="ueSave"><i class="mdi mdi-content-save-outline"></i> Update</button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection
@section('script')
<script>
(function () {
  var form = document.getElementById('ueForm');
  var input = document.getElementById('ue_image');
  var box = document.getElementById('uePicBox');
  var img = document.getElementById('uePicImg');
  var ph = document.getElementById('uePicPh');
  var note = document.getElementById('uePicNew');
  var undo = document.getElementById('uePicUndo');
  var original = img.getAttribute('src');
  var MAX = 5 * 1024 * 1024, TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

  function reset() {
    input.value = '';
    note.style.display = 'none';
    undo.style.display = 'none';
    if (original) { img.src = original; img.style.display = ''; }
    else { img.style.display = 'none'; if (ph) ph.style.display = ''; }
  }
  function show(file) {
    if (!file) return reset();
    if (TYPES.indexOf(file.type) === -1) { alert('Please choose a JPG, PNG, WEBP or GIF picture.'); return reset(); }
    if (file.size > MAX) { alert('The picture is larger than 5 MB. Please choose a smaller one.'); return reset(); }
    img.src = URL.createObjectURL(file);
    img.style.display = '';
    if (ph) ph.style.display = 'none';
    note.textContent = 'New picture: ' + file.name + ' (saved when you press Update)';
    note.style.display = 'block';
    undo.style.display = '';
  }
  input.addEventListener('change', function () { show(input.files[0]); });
  undo.addEventListener('click', reset);
  ['dragenter', 'dragover'].forEach(function (ev) { box.addEventListener(ev, function (e) { e.preventDefault(); box.classList.add('drag'); }); });
  ['dragleave', 'drop'].forEach(function (ev) { box.addEventListener(ev, function (e) { e.preventDefault(); box.classList.remove('drag'); }); });
  box.addEventListener('drop', function (e) {
    var f = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
    if (!f) return;
    try { var dt = new DataTransfer(); dt.items.add(f); input.files = dt.files; } catch (err) { /* older browser: preview only */ }
    show(f);
  });

  // Enter in a barcode box (scanners send Enter) must not submit the form
  form.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && e.target.tagName === 'INPUT') { e.preventDefault(); }
  });
  form.addEventListener('submit', function () {
    var b = document.getElementById('ueSave');
    b.disabled = true; b.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i> Saving…';
  });
})();
</script>
@endsection
