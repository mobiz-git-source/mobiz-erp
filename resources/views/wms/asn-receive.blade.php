@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('wms.partials-skin')
<style>
  .required:after { content:" *"; color: red; }
  .table th, .table td { padding: 4px; font-size: 12px; }
  .detailTable {
    min-width: 2400px;
  }
  .detailTable th, .detailTable td {
    min-width: 140px;
    white-space: nowrap;
  }
  .detailTable input,
  .detailTable select {
    width: 100%;
  }
  .detailTable th.sno,
  .detailTable td.sno {
    min-width: 50px;
    width: 50px;
    text-align: center;
  }
  .error-text {
    color: red;
    font-size: 12px;
  }
</style>

<div class="main-panel mz-panel wms-skin">
  <div class="content-wrapper">
    @include('wms.partials-nav', ['flash' => ['success', 'info', 'error']])
    <div class="col-12 grid-margin createtable">
      <div class="card">
        <div class="card-body">
          @if ($errors->any())
          <div class="alert alert-danger">
            <ul>
              @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div><br />
          @endif

          {{-- ===== HEADER FORM ===== --}}
          <div class="wk-head"><h4 class="card-title">Receive ASN</h4><div class="wk-back">@include('partials.back-link', ['url' => route('asn.index')])</div></div>
          <form class="form-sample" action="{{ route('asn.storeReceive',$asnHeader->id) }}" method="post" id="asnReceiveForm" enctype="multipart/form-data">
            {{-- (2026-11-18) dimensions are entered in cm (usual) or m; they are saved in cm --}}
            <div style="display:flex;align-items:center;gap:8px;margin:0 0 10px;font-size:.85rem">
              <label for="dimUnit" style="margin:0;font-weight:700">Dimensions in</label>
              <select id="dimUnit" class="form-control" style="width:auto;height:32px;padding:0 8px">
                <option value="cm" selected>cm</option><option value="m">m</option>
              </select>
              <span style="color:#6b7280;font-size:.78rem">Unit CBM = L × W × H <span id="dimHint">÷ 1,000,000</span></span>
            </div>
            @csrf

            {{-- HEADER FIELDS --}}
            <div class="row">
              <div class="col-md-4">
                <label class="required">Customer</label>
                <select name="customer_id" class="form-control searchable-select" required>
                  <option value="">-- Select Customer --</option>
                  @foreach($customers as $customer)
                    <option value="{{ $customer->id }}" {{ $asnHeader->customer_id == $customer->id ? 'selected' : '' }}>
                      {{ $customer->name }}
                    </option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-4">
                <label>Doc Number</label>
                <input type="text" class="form-control" name="doc_number" value="{{ $receiveInvoiceNo }}" readonly>
              </div>
             <div class="col-md-4">
    <label>Customer Reference</label>
    <input type="text" class="form-control @error('reference_no') is-invalid @enderror" 
           name="reference_no" value="{{ old('reference_no', $asnHeader->reference_no) }}">
    @error('reference_no')
      <span class="error-text">{{ $message }}</span>
    @enderror
  </div>
</div>

<div class="row mt-3">
  <div class="col-md-4">
    <label>Our Reference</label>
    <input type="text" class="form-control @error('our_reference') is-invalid @enderror" 
           name="our_reference" value="{{ old('our_reference', $asnHeader->our_reference) }}">
    @error('our_reference')
      <span class="error-text">{{ $message }}</span>
    @enderror
  </div>


  <div class="col-md-4">
    <label class="required">Customs Doc Required</label>
    <select class="form-control @error('customs_doc_required') is-invalid @enderror" 
            name="customs_doc_required" required>
      <option value="Yes" {{ old('customs_doc_required', $asnHeader->customs_doc_required) == 'Yes' ? 'selected' : '' }}>Yes</option>
      <option value="No" {{ old('customs_doc_required', $asnHeader->customs_doc_required) == 'No' ? 'selected' : '' }}>No</option>
    </select>
    @error('customs_doc_required')
      <span class="error-text">{{ $message }}</span>
    @enderror
  </div>
</div>
<br>
            {{-- ===== SUB HEADER TABLE ===== --}}
            <h5>Sub Headers</h5>
            <table class="table table-bordered table-responsive" id="subHeaderTable">
              <tbody>
                @foreach($asnHeader->subheaders as $sIndex => $subheader)
                  <tr>
                    <td colspan="11"><strong>Sub Header #{{ $sIndex+1 }}</strong></td>
                  </tr>
                  <tr>
                    <th>Vessel Name</th>
                    <th>Voyage</th>
                    <th>HBL No</th>
                    <th>MBL No</th>
                    <th>BE No</th>
                    <th>BE Date</th>
                    <th>Container Type</th>
                    <th>Container No</th>
                    <th>Seal</th>
                    <th>Action</th>
                  </tr>
                  <tr data-subheader-index="{{ $sIndex }}">
                    <td><input type="text" class="form-control" name="subheaders[{{ $subheader->id }}][vessel_name]" value="{{ $subheader->vessel_name }}"></td>
                    <td><input type="text" class="form-control" name="subheaders[{{ $subheader->id }}][voyage]" value="{{ $subheader->voyage }}"></td>
                    <td><input type="text" class="form-control" name="subheaders[{{ $subheader->id }}][hbl_no]" value="{{ $subheader->hbl_no }}"></td>
                    <td><input type="text" class="form-control" name="subheaders[{{ $subheader->id }}][mbl_no]" value="{{ $subheader->mbl_no }}"></td>
                    <td><input type="text" class="form-control" name="subheaders[{{ $subheader->id }}][be_no]" value="{{ $subheader->be_no }}"></td>
                    <td><input type="date" class="form-control" name="subheaders[{{ $subheader->id }}][be_date]" value="{{ $subheader->be_date }}"></td>
                    <td>
                      <select name="subheaders[{{ $subheader->id }}][container_type_id]" class="form-control ">
                     
                        @foreach($containerMaster as $container)
                          <option value="{{ $container->id }}" {{ $subheader->container_type_id == $container->id ? 'selected' : '' }}>
                            {{ $container->name }}
                          </option>
                        @endforeach
                      </select>
                    </td>
                    <td><input type="text" class="form-control" name="subheaders[{{ $subheader->id }}][container_no]" value="{{ $subheader->container_no }}"></td>
                    <td><input type="text" class="form-control" name="subheaders[{{ $subheader->id }}][seal]" value="{{ $subheader->seal }}"></td>
                    <td>
                      <button type="button" class="btn btn-info btn-sm showDetails">Details</button>
                      <button type="button" class="btn btn-danger btn-sm removeSubHeader">Remove</button>
                    </td>
                  </tr>
                  {{-- DETAILS ROW --}}
                  <tr class="detailRow" data-subheader-index="{{ $sIndex }}">
                    <td colspan="11">
                      <h5>Details</h5>
                      <div style="overflow-x:auto;">
                        <table class="table table-sm table-bordered detailTable">
                          <thead>
                            <tr>
                              <th class="sno">S No</th>
                              <th>Item</th>
                              <th>Unit</th>
                              <th>Description</th>
                              <th>Package Type</th>
                              <th>Qty</th>
                              <th>Receive Qty</th>
                              <th>Excess Flag</th>
                              <th>Damage Flag</th>
                              <th>Damage Remarks</th>
                              <th>COO</th>
                              <th>Currency</th>
                              <th>Price</th>
                              <th>Serial No</th>
                              <th>Pallet ID</th>
                              <th>Unit Weight (kg)</th>
                              <th>Unit CBM</th>
                              <th>Length <span class="dimU">(cm)</span></th>
                              <th>Width <span class="dimU">(cm)</span></th>
                              <th>Height <span class="dimU">(cm)</span></th>
                              <th>Gross Weight (kg)</th>
                              <th>Storage Basis</th>
                              <th>Serial Barcode</th>
                              <th>Warehouse</th>
                              <th>Bin</th>
                              <th>Batch</th>
                              
                              <th>Expiry</th>
                             
                              <th>Action</th>
                            </tr>
                          </thead>
                         <tbody>
    @foreach($subheader->details as $dIndex => $detail)
    <tr>
        <td class="sno">{{ $dIndex+1 }}</td>

        {{-- Product --}}
        <td>
            <select name="subheaders[{{ $subheader->id }}][details][{{ $detail->id }}][item_id]" class="form-control searchable-select">
                <option value="">-- Select Product --</option>
                @foreach($products as $product)
                    <option value="{{ $product->id }}" {{ $detail->item_id == $product->id ? 'selected' : '' }}>
                        {{ $product->name }}
                    </option>
                @endforeach
            </select>
        </td>
                                                                  @php
        $units = $productDetails[$detail->item_id] ?? [];

        // Ensure the selected unit is in the list
        $selectedUnit = ['id' => $detail->unit, 'name' => $detail->unit];
        if (!in_array($selectedUnit, $units)) {
            array_unshift($units, $selectedUnit); // Add selected unit at the beginning
        }
    @endphp
                      <td>
     <select class="form-control unit-select" name="subheaders[{{ $subheader->id }}][details][{{ $detail->id }}][unit]">
       <option value="">-- Select unit --</option>
         @foreach ($units as $unit)
           <option value="{{ $unit['id'] }}" {{ $unit['id'] == $detail->unit ? 'selected' : '' }}>
                {{ $unit['name'] }}
                
            </option>
             @endforeach
    </select>
</td>

        <td>
            <input type="text" class="form-control" 
                   name="subheaders[{{ $subheader->id }}][details][{{ $detail->id }}][description]" 
                   value="{{ $detail->description }}">
        </td>
        <td>
                                <select class="form-control" name="subheaders[{{ $subheader->id }}][details][{{ $detail->id }}][package_type_id]" required>
                                  <option value="">Select Package </option>
                                  @foreach($packages as $package)
                                    <option value="{{ $package->id }}" {{ $detail->package_type_id == $package->id ? 'selected' : '' }}>
                                      {{ $package->name }}
                                    </option>
                                  @endforeach
                                </select>
                              </td>
        <td>
           <input type="hidden" 
       class="asnQtyField" 
       name="subheaders[{{ $subheader->id }}][details][{{ $detail->id }}][qty]" 
       value="{{ $detail->qty }}">
   <input type="text" class="form-control remainingQtyField" 
       value="{{ $detail->remaining_qty }}" >



        </td>

        {{-- Receive Qty --}}
        <td>
            <input type="number" class="form-control receiveQtyField " 
                   name="subheaders[{{ $subheader->id }}][details][{{ $detail->id }}][receive_qty]" 
                   step="any">
        </td>

        {{-- Excess Flag --}}
        <td>
            <select class="form-control excessFlagField" 
                    name="subheaders[{{ $subheader->id }}][details][{{ $detail->id }}][excess_flag]">
                <option value="No" selected>No</option>
                <option value="Yes">Yes</option>
            </select>
        </td>

    {{-- Damage Flag --}}
<td>
    <select class="form-control damageFlagField"
            name="subheaders[{{ $subheader->id }}][details][{{ $detail->id }}][damage_flag]">
        <option value="No" {{ $detail->damage_flag == 'No' ? 'selected' : '' }}>No</option>
        <option value="Yes" {{ $detail->damage_flag == 'Yes' ? 'selected' : '' }}>Yes</option>
    </select>
     <input type="hidden"
           class="form-control damageQtyField"
           name="subheaders[{{ $subheader->id }}][details][{{ $detail->id }}][damage_qty]"
           value="{{ $detail->damage_qty ?? 0 }}"
           readonly>
</td>


   




        {{-- Damage Remarks --}}
        <td style="min-width:220px">
            {{-- (2026-11-18) damage reason (required when damaged) and photos --}}
            <select class="form-control dmgReason" name="subheaders[{{ $subheader->id }}][details][{{ $detail->id }}][damage_reason]" style="margin-bottom:4px">
              <option value="">Damage reason…</option>
              @foreach(\App\Http\Controllers\WmsController::WMS_DAMAGE_REASONS as $dr)<option value="{{ $dr }}">{{ $dr }}</option>@endforeach
            </select>
            <input type="text" class="form-control" placeholder="Damage remarks"
                   name="subheaders[{{ $subheader->id }}][details][{{ $detail->id }}][damage_remarks]">
            <input type="file" class="form-control dmgPhotos" accept="image/*" capture="environment" multiple
                   name="damage_photos[{{ $subheader->id }}][{{ $detail->id }}][]" style="margin-top:4px;font-size:.75rem" title="Photos of the damage (up to 8)">
        </td>

        {{-- COO --}}
        <td>
            <input type="text" class="form-control" 
                   name="subheaders[{{ $subheader->id }}][details][{{ $detail->id }}][coo]" 
                   value="{{ $detail->coo }}">
        </td>

        {{-- Currency --}}
        <td>
            <input type="text" class="form-control" 
                   name="subheaders[{{ $subheader->id }}][details][{{ $detail->id }}][currency]" 
                   value="{{ $detail->currency }}">
        </td>

        {{-- Price --}}
        <td>
            <input type="text" class="form-control" 
                   name="subheaders[{{ $subheader->id }}][details][{{ $detail->id }}][price]" 
                   value="{{ $detail->price }}">
        </td>

        {{-- Serial No --}}
        <td>
            <input type="text" class="form-control" 
                   name="subheaders[{{ $subheader->id }}][details][{{ $detail->id }}][serial_no]" 
                   value="{{ $detail->serial_no }}">
        </td>

        {{-- Pallet ID --}}
        <td>
            <input type="text" class="form-control" 
                   name="subheaders[{{ $subheader->id }}][details][{{ $detail->id }}][pallet_id]" 
                   value="{{ $detail->pallet_id }}">
        </td>

        {{-- Unit Weight --}}
        <td>
            <input type="text" class="form-control" 
                   name="subheaders[{{ $subheader->id }}][details][{{ $detail->id }}][unit_weight]" 
                   value="{{ $detail->unit_weight }}">
        </td>

        {{-- Unit Volume --}}
        <td>
            <input type="text" class="form-control unitVolume" 
                   name="subheaders[{{ $subheader->id }}][details][{{ $detail->id }}][unit_volume]" 
                   value="{{ $detail->unit_volume }}">
        </td>

        {{-- Length --}}
        <td>
            <input type="text" class="form-control lengthField" 
                   name="subheaders[{{ $subheader->id }}][details][{{ $detail->id }}][length]" 
                   value="{{ $detail->length }}">
        </td>

        {{-- Width --}}
        <td>
            <input type="text" class="form-control widthField" 
                   name="subheaders[{{ $subheader->id }}][details][{{ $detail->id }}][width]" 
                   value="{{ $detail->width }}">
        </td>

        {{-- Height --}}
        <td>
            <input type="text" class="form-control heightField" 
                   name="subheaders[{{ $subheader->id }}][details][{{ $detail->id }}][height]" 
                   value="{{ $detail->height }}">
        </td>
        <td><input type="number" step="0.01" class="form-control" name="subheaders[{{ $subheader->id }}][details][{{ $detail->id }}][gross_weight]" value="{{ $detail->gross_weight }}" value="0.00"></td>


        {{-- Storage Basis --}}
                                <td>
                                <select class="form-control" name="subheaders[{{ $subheader->id }}][details][{{ $detail->id }}][storage_basis]">
                                  <option value="CBM" {{ $detail->storage_basis=='CBM'?'selected':'' }}>CBM</option>
                                  <option value="KG" {{ $detail->storage_basis=='KG'?'selected':'' }}>KG</option>
                                  <option value="MT" {{ $detail->storage_basis=='MT'?'selected':'' }}>MT</option>
                                  <option value="SQM" {{ $detail->storage_basis=='SQM'?'selected':'' }}>SQM</option>
                                  <option value="Each" {{ $detail->storage_basis=='Each'?'selected':'' }}>Each</option>

                                </select>
                              </td>

        {{-- Serial Barcode --}}
        <td>
            <input type="text" class="form-control" 
                   name="subheaders[{{ $subheader->id }}][details][{{ $detail->id }}][serial_barcode]" 
                   value="{{ $detail->serial_barcode }}">
        </td>
       {{-- Warehouse --}}
<td>
    <select name="subheaders[{{ $subheader->id }}][details][{{ $detail->id }}][warehouse_id]" 
            class="form-control warehouseSelect" required>
        <option value="">Select Warehouse</option>
        @foreach($warehouses->where('parent_id', 0) as $warehouse) 
            <option value="{{ $warehouse->id }}" 
                {{ $detail->warehouse_id == $warehouse->id ? 'selected' : '' }}>
                {{ $warehouse->name }}
            </option>
        @endforeach
    </select>
</td>

{{-- Bin (filtered by warehouse) --}}
<td>
    <select name="subheaders[{{ $subheader->id }}][details][{{ $detail->id }}][bin_id]" 
            class="form-control binSelect" required>
        <option value="">Select Bin</option>
        @if($detail->warehouse_id)
            @foreach($warehouses->where('parent_id', $detail->warehouse_id) as $bin)
                <option value="{{ $bin->id }}" 
                    {{ $detail->bin_id == $bin->id ? 'selected' : '' }}>
                    {{ $bin->name }}
                </option>
            @endforeach
        @endif
    </select>
</td>


        {{-- Batch --}}
        <td>
            <input type="text" class="form-control" 
                   name="subheaders[{{ $subheader->id }}][details][{{ $detail->id }}][batch]" 
                   value="{{ $detail->batch }}">
        </td>

        {{-- Expiry Date --}}
        <td>
            <input type="date" class="form-control" 
                   name="subheaders[{{ $subheader->id }}][details][{{ $detail->id }}][expiry]" 
                   value="{{ $detail->expiry }}">
        </td>

        

        <td>
            <button type="button" class="btn btn-danger btn-sm removeDetail">Remove</button>
        </td>

        {{-- Hidden Field to track ASN detail ID --}}
        <input type="hidden" 
               name="subheaders[{{ $subheader->id }}][details][{{ $detail->id }}][subheader_detail_id]" 
               value="{{ $detail->id }}">
    </tr>
    @endforeach
</tbody>

                        </table>
                      </div>
                      <button type="button" class="btn btn-sm btn-secondary addDetail">+ Add Detail</button>
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>

            <button type="button" class="btn btn-sm btn-success" id="addSubHeader">+ Add Subheader</button>

            <hr>

            <div class="submitbutton mt-3">
              <button type="submit" id="submitBtn" class="btn btn-primary">Submit <i class="fas fa-save"></i></button>
            </div>
            {{-- (2026-11-18) live CBM / weight of what is being received (unit CBM x receive qty) --}}
            <div id="rcvCbm" style="margin:10px 0 0;padding:10px 14px;border:1px solid #e0e7ff;background:#f8f9ff;border-radius:10px;font-size:.85rem">
              Receiving: <b id="rcvCbmVal">0</b> CBM
              <span style="color:#6b7280;font-size:.78rem"> — length / width / height in cm give the unit CBM (L×W×H ÷ 1,000,000)</span>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

{{-- ===== JS SCRIPT ===== --}}

<script>
// (2026-11-18) damage reasons for lines added on this screen
var DMG_REASONS = @json(\App\Http\Controllers\WmsController::WMS_DAMAGE_REASONS);
</script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
document.addEventListener("DOMContentLoaded", function () {
   document.addEventListener('input', function(e) {
  if (e.target.classList.contains('receiveQtyField')) {
    let row = e.target.closest('tr');
    if (!row) return;

    let originalQty = parseFloat(row.querySelector('.asnQtyField').value) || 0;
    let rcv = parseFloat(e.target.value) || 0;

    let remaining = originalQty - rcv;
    if (remaining < 0) remaining = 0;

    row.querySelector('.remainingQtyField').value = remaining;

    // Excess flag logic
    let flag = row.querySelector('.excessFlagField');
    if (rcv > originalQty && flag.value === "No") {
      alert("Please change the Excess Flag to Yes");
      flag.value = "Yes";
    } else if (rcv <= originalQty && flag.value === "Yes") {
      flag.value = "No";
    }
  }
});

});
</script>
<script>
  $(document).ready(function() {
    $('.searchable-select').select2({
      width: '100%',
      placeholder: '-- Select --',
      allowClear: true
    });
  });
</script>
<script>

document.addEventListener("DOMContentLoaded", function() {
  // === Add Subheader ===
  document.getElementById("addSubHeader").addEventListener("click", function() {
    let tbody = document.querySelector("#subHeaderTable tbody");
    let subIndex = tbody.querySelectorAll("tr[data-subheader-index]").length;

    // Insert heading row
    let headingRow = document.createElement("tr");
    headingRow.innerHTML = `<td colspan="11"><strong>Sub Header #${subIndex+1}</strong></td>`;
    tbody.appendChild(headingRow);

    // Insert column headings
    let columnHeading = document.createElement("tr");
    columnHeading.innerHTML = `
      <th>Vessel Name</th>
      <th>Voyage</th>
      <th>HBL No</th>
      <th>MBL No</th>
      <th>BE No</th>
      <th>BE Date</th>
      <th>Container Type</th>
      <th>Container No</th>
      <th>Seal</th>
      <th>Action</th>
    `;
    tbody.appendChild(columnHeading);

    // Insert subheader row
    let formRow = document.createElement("tr");
    formRow.setAttribute("data-subheader-index", subIndex);
    formRow.innerHTML = `
      <td><input type="text" class="form-control" name="new_subheaders[${subIndex}][vessel_name]"></td>
      <td><input type="text" class="form-control" name="new_subheaders[${subIndex}][voyage]"></td>
      <td><input type="text" class="form-control" name="new_subheaders[${subIndex}][hbl_no]"></td>
      <td><input type="text" class="form-control" name="new_subheaders[${subIndex}][mbl_no]"></td>
      <td><input type="text" class="form-control" name="new_subheaders[${subIndex}][be_no]"></td>
      <td><input type="date" class="form-control" name="new_subheaders[${subIndex}][be_date]"></td>
      <td>
        <select name="new_subheaders[${subIndex}][container_type_id]" class="form-control">
          <option value="">-- Select Type --</option>
          @foreach($containerMaster as $container)
            <option value="{{ $container->id }}">{{ $container->name }}</option>
          @endforeach
        </select>
      </td>
      <td><input type="text" class="form-control" name="new_subheaders[${subIndex}][container_no]"></td>
      <td><input type="text" class="form-control" name="new_subheaders[${subIndex}][seal]"></td>
      <td>
        <button type="button" class="btn btn-info btn-sm showDetails">Details</button>
        <button type="button" class="btn btn-danger btn-sm removeSubHeader">Remove</button>
      </td>
    `;
    tbody.appendChild(formRow);
  });

  // === Show Details dynamically ===
  document.addEventListener("click", function(e) {
    if (e.target.classList.contains("showDetails")) {
      let subRow = e.target.closest("tr");
      let subIndex = subRow.getAttribute("data-subheader-index");

      if (subRow.nextElementSibling && subRow.nextElementSibling.classList.contains("detailRow")) {
        subRow.nextElementSibling.classList.toggle("d-none");
        return;
      }

      let detailRow = document.createElement("tr");
      detailRow.classList.add("detailRow");
      detailRow.setAttribute("data-subheader-index", subIndex);

    detailRow.innerHTML = `
  <td colspan="11">
    <h5>Details</h5>
    <div style="overflow-x:auto;">
      <table class="table table-sm table-bordered detailTable">
        <thead>
          <tr>
            <th class="sno">S No</th>
                              <th>Item</th>
                              <th>Unit</th>
                              <th>Description</th>
                              <th>Package Type</th>
                              <th>Qty</th>
                              <th>Receive Qty</th>
                              <th>Excess Flag</th>
                              <th>Damage Flag</th>
                              <th>Damage Remarks</th>
                              <th>COO</th>
                              <th>Currency</th>
                              <th>Price</th>
                              <th>Serial No</th>
                              <th>Pallet ID</th>
                              <th>Unit Weight (kg)</th>
                              <th>Unit CBM</th>
                              <th>Length <span class="dimU">(cm)</span></th>
                              <th>Width <span class="dimU">(cm)</span></th>
                              <th>Height <span class="dimU">(cm)</span></th>
                              <th>Gross Weight (kg)</th>
                              <th>Storage Basis</th>
                              <th>Serial Barcode</th>
                              <th>Warehouse</th>
                              <th>Bin</th>
                              <th>Batch</th>
                              
                              <th>Expiry</th>
           
            <th>Action</th>
          </tr>
        </thead>
        <tbody></tbody>
      </table>
    </div>
    <button type="button" class="btn btn-sm btn-secondary addDetail">+ Add Detail</button>
  </td>
`;

      subRow.insertAdjacentElement("afterend", detailRow);
    }

    // === Add Detail Row dynamically ===
    if (e.target.classList.contains("addDetail")) {
      let tbody = e.target.closest("td").querySelector("tbody");
      let dIndex = tbody.querySelectorAll("tr").length;
      let subIndex = e.target.closest(".detailRow").getAttribute("data-subheader-index");

     let tr = document.createElement("tr");
tr.innerHTML = `
  <td class="sno">${dIndex+1}</td>

  {{-- Product --}}
  <td>
    <select name="new_subheaders[${subIndex}][details][${dIndex}][item_id]" class="form-control item-select">
      <option value="">-- Select Product --</option>
      @foreach($products as $product)
        <option value="{{ $product->id }}">{{ $product->name }}</option>
      @endforeach
    </select>
  </td>


         <td>
   <select class="form-control unit-select" name="new_subheaders[${subIndex}][details][${dIndex}][unit]" >
       <option value="">-- Select unit --</option>
           
    </select>
  </td>
  {{-- Description --}}
  <td><input type="text" class="form-control" name="new_subheaders[${subIndex}][details][${dIndex}][description]"></td>

  {{-- Package Type --}}
  <td>
    <select class="form-control" name="new_subheaders[${subIndex}][details][${dIndex}][package_type_id]">
      <option value="">Select Package</option>
      @foreach($packages as $package)
        <option value="{{ $package->id }}">{{ $package->name }}</option>
      @endforeach
    </select>
  </td>

  {{-- Qty --}}
  <td>
    <input type="number" class="form-control qtyField" 
           name="new_subheaders[${subIndex}][details][${dIndex}][qty]">
  </td>

  {{-- Receive Qty --}}
  <td>
    <input type="number" class="form-control receiveQtyField" 
           name="new_subheaders[${subIndex}][details][${dIndex}][receive_qty]">
  </td>

  {{-- Excess Flag --}}
  <td>
    <select class="form-control excessFlagField" 
            name="new_subheaders[${subIndex}][details][${dIndex}][excess_flag]">
      <option value="No">No</option>
      <option value="Yes">Yes</option>
    </select>
  </td>

  {{-- Damage Flag --}}
  <td>
    <select class="form-control damageFlagField"
            name="new_subheaders[${subIndex}][details][${dIndex}][damage_flag]">
      <option value="No">No</option>
      <option value="Yes">Yes</option>
    </select>
    <input type="hidden" class="damageQtyField"
           name="new_subheaders[${subIndex}][details][${dIndex}][damage_qty]" value="0">
  </td>

  {{-- Damage Remarks --}}
  <td style="min-width:220px">
    <select class="form-control dmgReason" name="new_subheaders[${subIndex}][details][${dIndex}][damage_reason]" style="margin-bottom:4px">
      <option value="">Damage reason…</option>${DMG_REASONS.map(r => `<option value="${r}">${r}</option>`).join('')}
    </select>
    <input type="text" class="form-control" placeholder="Damage remarks"
             name="new_subheaders[${subIndex}][details][${dIndex}][damage_remarks]">
    <input type="file" class="form-control dmgPhotos" accept="image/*" capture="environment" multiple
             name="new_damage_photos[${subIndex}][${dIndex}][]" style="margin-top:4px;font-size:.75rem" title="Photos of the damage (up to 8)">
  </td>

  {{-- COO --}}
  <td><input type="text" class="form-control" 
             name="new_subheaders[${subIndex}][details][${dIndex}][coo]"></td>

  {{-- Currency --}}
  <td><input type="text" class="form-control" 
             name="new_subheaders[${subIndex}][details][${dIndex}][currency]"></td>

  {{-- Price --}}
  <td><input type="text" class="form-control" 
             name="new_subheaders[${subIndex}][details][${dIndex}][price]"></td>

  {{-- Serial No --}}
  <td><input type="text" class="form-control" 
             name="new_subheaders[${subIndex}][details][${dIndex}][serial_no]"></td>

  {{-- Pallet ID --}}
  <td><input type="text" class="form-control" 
             name="new_subheaders[${subIndex}][details][${dIndex}][pallet_id]"></td>

  {{-- Unit Weight --}}
  <td><input type="text" class="form-control" 
             name="new_subheaders[${subIndex}][details][${dIndex}][unit_weight]"></td>

  {{-- Unit Volume --}}
  <td><input type="text" class="form-control unitVolume" 
             name="new_subheaders[${subIndex}][details][${dIndex}][unit_volume]"></td>

  {{-- Length --}}
  <td><input type="text" class="form-control lengthField" 
             name="new_subheaders[${subIndex}][details][${dIndex}][length]"></td>

  {{-- Width --}}
  <td><input type="text" class="form-control widthField" 
             name="new_subheaders[${subIndex}][details][${dIndex}][width]"></td>

  {{-- Height --}}
  <td><input type="text" class="form-control heightField" 
             name="new_subheaders[${subIndex}][details][${dIndex}][height]"></td>

  {{-- Gross Weight --}}
  <td><input type="number" step="0.01" class="form-control" 
             name="new_subheaders[${subIndex}][details][${dIndex}][gross_weight]" value="0.00"></td>

  {{-- Storage Basis --}}
  <td>
    <select class="form-control" 
            name="new_subheaders[${subIndex}][details][${dIndex}][storage_basis]">
      <option value="CBM">CBM</option>
      <option value="KG">KG</option>
      <option value="MT">MT</option>
      <option value="SQM">SQM</option>
      <option value="Each">Each</option>
    </select>
  </td>

  {{-- Serial Barcode --}}
  <td><input type="text" class="form-control" 
             name="new_subheaders[${subIndex}][details][${dIndex}][serial_barcode]"></td>

  {{-- Warehouse --}}
  <td>
    <select name="new_subheaders[${subIndex}][details][${dIndex}][warehouse_id]" 
            class="form-control warehouseSelect" required>
      <option value="">Select Warehouse</option>
      @foreach($warehouses->where('parent_id', 0) as $warehouse)
        <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
      @endforeach
    </select>
  </td>

  {{-- Bin --}}
  <td>
    <select name="new_subheaders[${subIndex}][details][${dIndex}][bin_id]" 
            class="form-control binSelect" required>
      <option value="">Select Bin</option>
    </select>
  </td>

  {{-- Batch --}}
  <td><input type="text" class="form-control" 
             name="new_subheaders[${subIndex}][details][${dIndex}][batch]"></td>

  {{-- Expiry --}}
  <td><input type="date" class="form-control" 
             name="new_subheaders[${subIndex}][details][${dIndex}][expiry]"></td>

  {{-- Action --}}
  <td><button type="button" class="btn btn-danger btn-sm removeDetail">Remove</button></td>
`;

 
      tbody.appendChild(tr);
    }

    // === Remove Subheader ===
    if (e.target.classList.contains("removeSubHeader")) {
      let tr = e.target.closest("tr");
      let headingRow = tr.previousElementSibling;
      let detailRow = tr.nextElementSibling;
      if (headingRow) headingRow.remove();
      tr.remove();
      if (detailRow && detailRow.classList.contains("detailRow")) detailRow.remove();
    }



    // === Remove Detail ===
    if (e.target.classList.contains("removeDetail")) {
      e.target.closest("tr").remove();
    }
  });




   // (2026-11-18) total CBM being received
   function rcvTotals() {
     let cbm = 0;
     document.querySelectorAll('input[name$="[receive_qty]"]').forEach(function (q) {
       const row = q.closest('tr'); if (!row) return;
       const qty = parseFloat(q.value) || 0;
       const uv = row.querySelector('.unitVolume');
       cbm += qty * (parseFloat(uv && uv.value) || 0);
     });
     const c = document.getElementById('rcvCbmVal');
     if (c) c.textContent = (+cbm.toFixed(4)).toLocaleString();
   }
   document.addEventListener("input", function () { setTimeout(rcvTotals, 0); });
   document.addEventListener("DOMContentLoaded", rcvTotals);

   document.addEventListener("input", function(e) {
    if (e.target.classList.contains("lengthField") ||
        e.target.classList.contains("widthField") ||
        e.target.classList.contains("heightField")) {
      let row = e.target.closest("tr");
      let l = parseFloat(row.querySelector(".lengthField").value) || 0;
      let w = parseFloat(row.querySelector(".widthField").value) || 0;
      let h = parseFloat(row.querySelector(".heightField").value) || 0;
      let unitVolume = row.querySelector(".unitVolume");
      unitVolume.value = (l && w && h) ? String(+((l*w*h)/((document.getElementById("dimUnit")||{}).value === "m" ? 1 : 1000000)).toFixed(6)) : "";
    }

    if (e.target.classList.contains("unitVolume")) {
      let row = e.target.closest("tr");
      if (e.target.value > 0) {
        row.querySelector(".lengthField").value = "";
        row.querySelector(".widthField").value = "";
        row.querySelector(".heightField").value = "";
      }
    }
  });

  // Prevent double submit
  document.getElementById("asnReceiveForm").addEventListener("submit", function() {
    let btn = document.getElementById("submitBtn");
    btn.disabled = true;
    btn.innerHTML = "Submitting...";
  });
});
</script>
<script>
document.addEventListener("DOMContentLoaded", function () {

  // 1) Ensure every qty field has its original qty saved
  document.querySelectorAll('.qtyField').forEach(function(el) {
    if (!el.getAttribute('data-original-qty')) {
      el.setAttribute('data-original-qty', el.value || '0');
    }
  });

  // 2) Central input handler for receiveQty (updates remaining qty and excess flag)
  document.addEventListener('input', function(e) {
    if (!e.target.classList) return;

    // --- RECEIVE QTY handling ---
    if (e.target.classList.contains('receiveQtyField')) {
      let row = e.target.closest('tr');
      if (!row) return;

      let qtyField = row.querySelector('.qtyField');
      if (!qtyField) return;

      // read original qty from data-original-qty (fall back to current value)
      let originalQty = parseFloat(qtyField.getAttribute('data-original-qty'));
      if (isNaN(originalQty)) originalQty = parseFloat(qtyField.value) || 0;

      // read receive qty (empty => treat as 0)
      let rcv = parseFloat(e.target.value);
      if (isNaN(rcv)) rcv = 0;

      // update visible remaining qty field (original - receive)
      let newQty = originalQty - rcv;
      if (newQty < 0) newQty = 0;
      qtyField.value = newQty;

      // excess flag logic: compare against ORIGINAL qty (not the mutated remaining qty)
      let flag = row.querySelector('.excessFlagField');
      if (!flag) return;

      // Only act when flag actually needs changing to avoid repeated alerts
      if (rcv > originalQty && flag.value === "No") {
        alert("Please change the Excess Flag to Yes");
        flag.value = "Yes";
      } else if (rcv < originalQty && flag.value === "Yes") {
        alert("Please change the Excess Flag to No");
        flag.value = "No";
      }
      // if rcv === originalQty -> do nothing (keeps current flag)
    }

    // --- VOLUME/ DIMENSION logic (keep your existing logic) ---
    if (e.target.classList.contains("lengthField") ||
        e.target.classList.contains("widthField") ||
        e.target.classList.contains("heightField")) {
      let row = e.target.closest("tr");
      let l = parseFloat(row.querySelector(".lengthField").value) || 0;
      let w = parseFloat(row.querySelector(".widthField").value) || 0;
      let h = parseFloat(row.querySelector(".heightField").value) || 0;
      let unitVolume = row.querySelector(".unitVolume");
      if (unitVolume) unitVolume.value = (l && w && h) ? String(+((l*w*h)/((document.getElementById("dimUnit")||{}).value === "m" ? 1 : 1000000)).toFixed(6)) : "";
    }

    if (e.target.classList.contains("unitVolume")) {
      let row = e.target.closest("tr");
      if (parseFloat(e.target.value) > 0) {
        row.querySelector(".lengthField").value = "";
        row.querySelector(".widthField").value = "";
        row.querySelector(".heightField").value = "";
      }
    }
  });


});
</script>
<script>
document.addEventListener("change", function(e) {
    if (e.target.classList.contains("warehouseSelect")) {
        let warehouseId = e.target.value;
        let row = e.target.closest("tr");
        let binSelect = row.querySelector(".binSelect");

        // Clear bins
        binSelect.innerHTML = '<option value="">Select Bin</option>';

        if (warehouseId) {
            // Use Laravel's base URL
            fetch("{{ url('/warehouses') }}/" + warehouseId + "/bins")
                .then(res => res.json())
                .then(data => {
                    data.forEach(bin => {
                        let opt = document.createElement("option");
                        opt.value = bin.id;
                        opt.textContent = bin.name;
                        binSelect.appendChild(opt);
                    });
                });
        }
    }
});
</script>
<script>
document.addEventListener("input", function(e) {
    if (e.target.classList.contains("receiveQtyField")) {
        let row = e.target.closest("tr");
        let damageFlag = row.querySelector(".damageFlagField")?.value;
        let damageQtyInput = row.querySelector(".damageQtyField");

        if (damageFlag === "Yes") {
            damageQtyInput.value = e.target.value || 0;
        } else {
            damageQtyInput.value = 0;
        }
    }
});

document.addEventListener("change", function(e) {
    if (e.target.classList.contains("damageFlagField")) {
        let row = e.target.closest("tr");
        let receiveQtyInput = row.querySelector(".receiveQtyField");
        let damageQtyInput = row.querySelector(".damageQtyField");

        if (e.target.value === "Yes") {
            damageQtyInput.value = receiveQtyInput.value || 0;
        } else {
            damageQtyInput.value = 0;
        }
    }
});

</script>

<script>
 function initSelect2(context) {
    let $ctx = context ? $(context) : $(document);
    $ctx.find('.item-select').select2({placeholder: "-- Select Item --", allowClear: true, width: '100%'});
    $ctx.find('.unit-select').select2({placeholder: "-- Select Unit --", allowClear: true, width: '100%'});
  }

  // Run Select2 for initial page load
  initSelect2();

  // --- Populate units via AJAX per row ---
  $(document).on('change', '.item-select', function () {
    let $this = $(this);
    let productId = $this.val();
    let $row = $this.closest('tr');
    let $unitSelect = $row.find('.unit-select');

    $unitSelect.html('<option value="">-- Select Unit --</option>');

    if (!productId) return;

    $.ajax({
      url: "{{ route('asn.getUnits') }}",
      type: 'GET',
      data: { product_id: productId },
      success: function (response) {
        let units = response.units || [];
        units.forEach(function (u) {
          $unitSelect.append('<option value="'+u.id+'">'+u.name+'</option>');
        });
        $unitSelect.trigger('change'); // refresh select2
      },
      error: function (err) {
        console.error('Failed to load units', err);
      }
    });
  });


</script>






<script>
// (2026-11-18) cm / m for the dimensions: labels follow the choice; metres are saved as cm (x 100)
(function () {
  var sel = document.getElementById('dimUnit'), form = document.getElementById('asnReceiveForm');
  if (!sel || !form) return;
  sel.addEventListener('change', function () {
    document.querySelectorAll('.dimU').forEach(function (e) { e.textContent = '(' + sel.value + ')'; });
    var h = document.getElementById('dimHint'); if (h) h.textContent = sel.value === 'm' ? '(m³)' : '÷ 1,000,000';
  });
  form.addEventListener('submit', function () {
    if (sel.value !== 'm') return;
    form.querySelectorAll('.lengthField, .widthField, .heightField').forEach(function (i) {
      var v = parseFloat(i.value); if (!isNaN(v) && v > 0) i.value = +(v * 100).toFixed(3);
    });
  });
})();
</script>
@endsection
