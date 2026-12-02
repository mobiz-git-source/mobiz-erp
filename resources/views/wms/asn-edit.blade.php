@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('wms.partials-skin')
<style>
  .required:after { content:" *"; color: red; }
  .table th, .table td { padding: 4px; font-size: 12px; }
  .detailTable { min-width: 2000px; }
  .detailTable th, .detailTable td { min-width: 140px; white-space: nowrap; }
  .detailTable input, .detailTable select { width: 100%; }
  .detailTable th.sno, .detailTable td.sno { min-width: 50px; width: 50px; text-align: center; }
  .error-text { color: red; font-size: 12px; }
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
          <div class="wk-head"><h4 class="card-title">Edit ASN</h4><div class="wk-back">@include('partials.back-link', ['url' => route('asn.index')])</div></div>
           <form class="form-sample" action="{{ route('asn.update', $asn->id) }}" method="post" id="asnForm">
            {{-- (2026-11-18) dimensions are entered in cm (usual) or m; they are saved in cm --}}
            <div style="display:flex;align-items:center;gap:8px;margin:0 0 10px;font-size:.85rem">
              <label for="dimUnit" style="margin:0;font-weight:700">Dimensions in</label>
              <select id="dimUnit" class="form-control" style="width:auto;height:32px;padding:0 8px">
                <option value="cm" selected>cm</option><option value="m">m</option>
              </select>
              <span style="color:#6b7280;font-size:.78rem">Unit CBM = L × W × H <span id="dimHint">÷ 1,000,000</span></span>
            </div>
            @csrf
            @method('PUT')

            {{-- HEADER FIELDS --}}
           <div class="row">
  <div class="col-md-4">
    <label class="required">Customer</label>
    <select class="form-control @error('customer_id') is-invalid @enderror" name="customer_id" required>
      <option value="">-- Select Customer --</option>
      @foreach($customers as $customer)
        <option value="{{ $customer->id }}" {{ $asn->customer_id == $customer->id ? 'selected' : '' }}>
          {{ $customer->name }}
        </option>
      @endforeach
    </select>
    @error('customer_id')
      <span class="error-text">{{ $message }}</span>
    @enderror
  </div>

  <div class="col-md-4">
    <label>Doc Number</label>
    <input type="text" class="form-control" name="doc_number" value="{{ $asn->doc_number }}" readonly>
  </div>

  <div class="col-md-4">
    <label>Customer Reference</label>
    <input type="text" class="form-control @error('reference_no') is-invalid @enderror" 
           name="reference_no" value="{{ old('reference_no', $asn->reference_no) }}">
    @error('reference_no')
      <span class="error-text">{{ $message }}</span>
    @enderror
  </div>
</div>

<div class="row mt-3">
  <div class="col-md-4">
    <label>Our Reference</label>
    <input type="text" class="form-control @error('our_reference') is-invalid @enderror" 
           name="our_reference" value="{{ old('our_reference', $asn->our_reference) }}">
    @error('our_reference')
      <span class="error-text">{{ $message }}</span>
    @enderror
  </div>

  <div class="col-md-4">
    <label class="required">Customs Doc Required</label>
    <select class="form-control @error('customs_doc_required') is-invalid @enderror" 
            name="customs_doc_required" required>
      <option value="Yes" {{ old('customs_doc_required', $asn->customs_doc_required) == 'Yes' ? 'selected' : '' }}>Yes</option>
      <option value="No" {{ old('customs_doc_required', $asn->customs_doc_required) == 'No' ? 'selected' : '' }}>No</option>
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
                @foreach($asn->subheaders as $sIndex => $subheader)
                  {{-- Heading --}}
                  <tr><td colspan="14"><strong>Sub Header #{{ $sIndex+1 }}</strong></td></tr>
                  {{-- Column headings --}}
                  <tr>
                    <th>Vessel Name</th>
                    <th>Voyage</th>
      <th>Shipping line</th>
      <th>Port of loading</th>
      <th>Port of discharge</th>
      <th>ETA</th>
                    <th>HBL No</th>
                    <th>MBL No</th>
                    <th>BE No</th>
                    <th>BE Date</th>
                    <th>Container Type</th>
                    <th>Container No</th>
                    <th>Seal</th>
                    <th>Action</th>
                  </tr>
                  {{-- Subheader values --}}
                  <tr data-subheader-index="{{ $sIndex }}">
                    <td><input type="text" name="subheaders[{{ $sIndex }}][vessel_name]" value="{{ $subheader->vessel_name }}" class="form-control" required></td>
                    <td><input type="text" name="subheaders[{{ $sIndex }}][voyage]" value="{{ $subheader->voyage }}" class="form-control"></td>
                    <td><input type="text" name="subheaders[{{ $sIndex }}][shipping_line]" value="{{ $subheader->shipping_line }}" class="form-control" maxlength="120"></td>
                    <td><input type="text" name="subheaders[{{ $sIndex }}][pol]" value="{{ $subheader->pol }}" class="form-control" maxlength="150" data-std-loc></td>
                    <td><input type="text" name="subheaders[{{ $sIndex }}][pod]" value="{{ $subheader->pod }}" class="form-control" maxlength="150" data-std-loc></td>
                    <td><input type="date" name="subheaders[{{ $sIndex }}][eta]" value="{{ $subheader->eta ? \Carbon\Carbon::parse($subheader->eta)->toDateString() : '' }}" class="form-control"></td>
                    <td><input type="text" name="subheaders[{{ $sIndex }}][hbl_no]" value="{{ $subheader->hbl_no }}" class="form-control"></td>
                    <td><input type="text" name="subheaders[{{ $sIndex }}][mbl_no]" value="{{ $subheader->mbl_no }}" class="form-control"></td>
                    <td><input type="text" name="subheaders[{{ $sIndex }}][be_no]" value="{{ $subheader->be_no }}" class="form-control"></td>
                    <td><input type="date" name="subheaders[{{ $sIndex }}][be_date]" value="{{ $subheader->be_date }}" class="form-control"></td>
                    <td>
                      <select class="form-control" name="subheaders[{{ $sIndex }}][container_type_id]" required>
                        <option value="">-- Select Container Type --</option>
                        @foreach($containerMaster as $container)
                          <option value="{{ $container->id }}" {{ $subheader->container_type_id == $container->id ? 'selected' : '' }}>
                            {{ $container->name }}
                          </option>
                        @endforeach
                      </select>
                    </td>
                    <td><input type="text" name="subheaders[{{ $sIndex }}][container_no]" value="{{ $subheader->container_no }}" class="form-control"></td>
                    <td><input type="text" name="subheaders[{{ $sIndex }}][seal]" value="{{ $subheader->seal }}" class="form-control"></td>
                    <td>
                      <button type="button" class="btn btn-info btn-sm showDetails">Details</button>
                      <button type="button" class="btn btn-danger btn-sm removeSubHeader">Remove</button>
                    </td>
                  </tr>

                  {{-- DETAILS --}}
                  <tr class="detailRow" data-subheader-index="{{ $sIndex }}">
                    <td colspan="14">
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
                              <th>Batch</th>
                              <th>Expiry</th>
                              <th>Action</th>
                            </tr>
                          </thead>
                          <tbody>
                            @foreach($subheader->details as $dIndex => $detail)
                            <tr>
                              <td class="sno">{{ $dIndex+1 }}</td>
                              <td>
                                <select class="form-control item-select" name="details[{{ $sIndex }}][{{ $dIndex }}][item_id]" required>
                                  <option value="">-- Select Item --</option>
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
        $selectedUnit = ['id' => $detail->unit_id, 'name' => $detail->unit];
        if (!in_array($selectedUnit, $units)) {
            array_unshift($units, $selectedUnit); // Add selected unit at the beginning
        }
    @endphp
                      <td>
     <select class="form-control unit-select" name="details[{{ $sIndex }}][{{ $dIndex }}][unit]">
       <option value="">-- Select unit --</option>
         @foreach ($units as $unit)
           <option value="{{ $unit['id'] }}" {{ $unit['id'] == $detail->unit ? 'selected' : '' }}>
                {{ $unit['name'] }}
                
            </option>
             @endforeach
    </select>
</td>

                 
                              <td><input type="text" class="form-control" name="details[{{ $sIndex }}][{{ $dIndex }}][description]" value="{{ $detail->description }}"></td>
                              <td>
                                <select class="form-control" name="details[{{ $sIndex }}][{{ $dIndex }}][package_type_id]" required>
                                  <option value="">Select Package </option>
                                  @foreach($packages as $package)
                                    <option value="{{ $package->id }}" {{ $detail->package_type_id == $package->id ? 'selected' : '' }}>
                                      {{ $package->name }}
                                    </option>
                                  @endforeach
                                </select>
                              </td>
                              <td><input type="number" class="form-control" name="details[{{ $sIndex }}][{{ $dIndex }}][qty]" step="any" value="{{ $detail->qty }}"></td>
                              <td><input type="text" class="form-control" name="details[{{ $sIndex }}][{{ $dIndex }}][coo]" value="{{ $detail->coo }}"></td>
                              <td><input type="text" class="form-control" name="details[{{ $sIndex }}][{{ $dIndex }}][currency]" value="{{ $detail->currency }}"></td>
                              <td><input type="number" step="0.01" class="form-control" name="details[{{ $sIndex }}][{{ $dIndex }}][price]" value="{{ $detail->price }}"></td>
                              <td><input type="text" class="form-control" name="details[{{ $sIndex }}][{{ $dIndex }}][serial_no]" value="{{ $detail->serial_no }}"></td>
                              <td><input type="text" class="form-control" name="details[{{ $sIndex }}][{{ $dIndex }}][pallet_id]" value="{{ $detail->pallet_id }}"></td>
                              <td><input type="number" step="any" class="form-control" name="details[{{ $sIndex }}][{{ $dIndex }}][unit_weight]" value="{{ $detail->unit_weight }}"></td>
                              <td><input type="number" step="any" class="form-control unitVolume" name="details[{{ $sIndex }}][{{ $dIndex }}][unit_volume]" value="{{ $detail->unit_volume }}"></td>
                              <td><input type="number" step="0.01" class="form-control lengthField" name="details[{{ $sIndex }}][{{ $dIndex }}][length]" value="{{ $detail->length }}"></td>
                              <td><input type="number" step="0.01" class="form-control widthField" name="details[{{ $sIndex }}][{{ $dIndex }}][width]" value="{{ $detail->width }}"></td>
                              <td><input type="number" step="0.01" class="form-control heightField" name="details[{{ $sIndex }}][{{ $dIndex }}][height]" value="{{ $detail->height }}"></td>
                               <td><input type="number" step="0.01" class="form-control" name="details[{{ $sIndex }}][{{ $dIndex }}][gross_weight]" value="{{ $detail->gross_weight }}" value="0.00"></td>

                              <td>
                                <select class="form-control" name="details[{{ $sIndex }}][{{ $dIndex }}][storage_basis]">
                                  <option value="CBM" {{ $detail->storage_basis=='CBM'?'selected':'' }}>CBM</option>
                                  <option value="KG" {{ $detail->storage_basis=='KG'?'selected':'' }}>KG</option>
                                  <option value="MT" {{ $detail->storage_basis=='MT'?'selected':'' }}>MT</option>
                                  <option value="SQM" {{ $detail->storage_basis=='SQM'?'selected':'' }}>SQM</option>
                                  <option value="Each" {{ $detail->storage_basis=='Each'?'selected':'' }}>Each</option>

                                </select>
                              </td>
                              <td><input type="text" class="form-control" name="details[{{ $sIndex }}][{{ $dIndex }}][serial_barcode]" value="{{ $detail->serial_barcode }}"></td>
                              <td><input type="text" class="form-control" name="details[{{ $sIndex }}][{{ $dIndex }}][batch]" value="{{ $detail->batch }}"></td>
                              <td><input type="date" class="form-control" name="details[{{ $sIndex }}][{{ $dIndex }}][expiry]" value="{{ $detail->expiry }}"></td>
                              <td><button type="button" class="btn btn-danger btn-sm removeDetail">Remove</button></td>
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

            <button type="button" class="btn btn-sm btn-success" id="addSubHeader">+ Add Sub Header</button>

            <hr>
            <div class="submitbutton mt-3">
              <button type="submit" id="submitBtn" class="btn btn-primary">Update <i class="fas fa-save"></i></button>
            </div>
          </form>

        </div>
      </div>
    </div>
  </div>
</div>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0/dist/js/select2.min.js"></script>

<script>
document.addEventListener("DOMContentLoaded", function() {
  let subHeaderIndex = 0;

  // === Function to add subheader row ===
  function addSubHeader() {
    let tbody = document.querySelector("#subHeaderTable tbody");

    // Subheader heading
    let headingRow = document.createElement("tr");
    headingRow.innerHTML = `<td colspan="14"><strong>Sub Header #${subHeaderIndex + 1}</strong></td>`;
    tbody.appendChild(headingRow);

    // Column headings
    let headingCols = document.createElement("tr");
    headingCols.innerHTML = `
      <th>Vessel Name</th>
      <th>Voyage</th>
      <th>Shipping line</th>
      <th>Port of loading</th>
      <th>Port of discharge</th>
      <th>ETA</th>
      <th>HBL No</th>
      <th>MBL No</th>
      <th>BE No</th>
      <th>BE Date</th>
      <th>Container Type</th>
      <th>Container No</th>
      <th>Seal</th>
      <th>Action</th>
    `;
    tbody.appendChild(headingCols);

    // Subheader input row
    let row = document.createElement("tr");
    row.setAttribute("data-subheader-index", subHeaderIndex);
    row.innerHTML = `
      <td><input type="text" name="subheaders[${subHeaderIndex}][vessel_name]" class="form-control" required></td>
      <td><input type="text" name="subheaders[${subHeaderIndex}][voyage]" class="form-control"></td>
      <td><input type="text" name="subheaders[${subHeaderIndex}][shipping_line]" class="form-control" maxlength="120"></td>
      <td><input type="text" name="subheaders[${subHeaderIndex}][pol]" class="form-control" maxlength="150" data-std-loc></td>
      <td><input type="text" name="subheaders[${subHeaderIndex}][pod]" class="form-control" maxlength="150" data-std-loc></td>
      <td><input type="date" name="subheaders[${subHeaderIndex}][eta]" class="form-control"></td>
      <td><input type="text" name="subheaders[${subHeaderIndex}][hbl_no]" class="form-control"></td>
      <td><input type="text" name="subheaders[${subHeaderIndex}][mbl_no]" class="form-control"></td>
      <td><input type="text" name="subheaders[${subHeaderIndex}][be_no]" class="form-control"></td>
      <td><input type="date" name="subheaders[${subHeaderIndex}][be_date]" class="form-control"></td>
      <td>
        <select class="form-control" name="subheaders[${subHeaderIndex}][container_type_id]" required>
          <option value="">-- Select Container Type --</option>
          @foreach($containerMaster as $container)
            <option value="{{ $container->id }}">{{ $container->name }}</option>
          @endforeach
        </select>
      </td>
      <td><input type="text" name="subheaders[${subHeaderIndex}][container_no]" class="form-control"></td>
      <td><input type="text" name="subheaders[${subHeaderIndex}][seal]" class="form-control"></td>
      <td>
        <button type="button" class="btn btn-info btn-sm showDetails">Details</button>
        <button type="button" class="btn btn-danger btn-sm removeSubHeader">Remove</button>
      </td>
    `;
    tbody.appendChild(row);

    subHeaderIndex++;
  }

  // === Function to create a detail row container ===
  function createDetailRow(subHeaderIndex) {
    let detailRow = document.createElement("tr");
    detailRow.classList.add("detailRow");
    detailRow.setAttribute("data-subheader-index", subHeaderIndex);
    detailRow.innerHTML = `
      <td colspan="14">
        <h5>Details</h5>
        <div style="overflow-x:auto;">
          <table class="table table-sm table-bordered detailTable">
            <thead>
              <tr>
                <th class="sno">S No</th>
                <th>Item</th>
                <th>Unit</th>
                <th>Description</th>
                <th>Qty</th>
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
                <th>Storage Basis</th>
                <th>Serial Barcode</th>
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
    return detailRow;
  }

  // Add Sub Header
  document.getElementById("addSubHeader").addEventListener("click", function() {
    addSubHeader();
  });

 
  // === Event Delegation ===
  document.addEventListener("click", function(e) {
    // Toggle / create details
    if (e.target.classList.contains("showDetails")) {
      let tr = e.target.closest("tr");
      let subHeaderIndex = tr.getAttribute("data-subheader-index");
      let nextTr = tr.nextElementSibling;

      if (!nextTr || !nextTr.classList.contains("detailRow")) {
        // Create detail row if not exists
        let detailRow = createDetailRow(subHeaderIndex);
        tr.parentNode.insertBefore(detailRow, tr.nextSibling);
      } else {
        // Toggle visibility
        nextTr.style.display = (nextTr.style.display === "none") ? "table-row" : "none";
      }
    }

    // Remove SubHeader
    if (e.target.classList.contains("removeSubHeader")) {
      let tr = e.target.closest("tr");
      let prevHeading = tr.previousElementSibling.previousElementSibling; // heading row
      let prevHeadingCols = tr.previousElementSibling; // column headings
      let nextTr = tr.nextElementSibling;
      prevHeading.remove();
      prevHeadingCols.remove();
      tr.remove();
      if (nextTr && nextTr.classList.contains("detailRow")) {
        nextTr.remove();
      }
    }

    // Add detail row
    if (e.target.classList.contains("addDetail")) {
      let detailRow = e.target.closest("tr.detailRow");
      let parentSubHeaderIndex = detailRow.getAttribute("data-subheader-index");
      let detailTable = detailRow.querySelector("tbody");
      let currentCount = detailTable.querySelectorAll("tr").length + 1;
      let detailIndex = detailTable.querySelectorAll("tr").length;

      let row = document.createElement("tr");
      row.innerHTML = `
        <td class="sno">${currentCount}</td>
        <td>
          <select class="form-control item-select" name="details[${parentSubHeaderIndex}][${detailIndex}][item_id]" required>
            <option value="">-- Select Item --</option>
            @foreach($products as $product)
              <option value="{{ $product->id }}">{{ $product->name }}</option>
            @endforeach
          </select>
        </td>
        <td>
   <select class="form-control unit-select" name="details[${parentSubHeaderIndex}][${detailIndex}][unit]" >
       <option value="">-- Select unit --</option>
           
    </select>
  </td>
        <td><input type="text" class="form-control" name="details[${parentSubHeaderIndex}][${detailIndex}][description]"></td>
         <td>
          <select class="form-control" name="details[${parentSubHeaderIndex}][${detailIndex}][package_type_id]" required>
            <option value="">Select Package Type</option>
            @foreach($packages as $package)
              <option value="{{ $package->id }}">{{ $package->name }}</option>
            @endforeach
          </select>
        </td>
        <td><input type="number" class="form-control" name="details[${parentSubHeaderIndex}][${detailIndex}][qty]" step="any" required></td>
        <td><input type="text" class="form-control" name="details[${parentSubHeaderIndex}][${detailIndex}][coo]"></td>
        <td><input type="text" class="form-control" name="details[${parentSubHeaderIndex}][${detailIndex}][currency]"></td>
        <td><input type="number" step="0.01" class="form-control" name="details[${parentSubHeaderIndex}][${detailIndex}][price]"></td>
        <td><input type="text" class="form-control" name="details[${parentSubHeaderIndex}][${detailIndex}][serial_no]"></td>
        <td><input type="text" class="form-control" name="details[${parentSubHeaderIndex}][${detailIndex}][pallet_id]"></td>
        <td><input type="number" step="any" class="form-control" name="details[${parentSubHeaderIndex}][${detailIndex}][unit_weight]"></td>
        <td><input type="number" step="any" class="form-control unitVolume" name="details[${parentSubHeaderIndex}][${detailIndex}][unit_volume]"></td>
        <td><input type="number" step="0.01" class="form-control lengthField" name="details[${parentSubHeaderIndex}][${detailIndex}][length]"></td>
        <td><input type="number" step="0.01" class="form-control widthField" name="details[${parentSubHeaderIndex}][${detailIndex}][width]"></td>
        <td><input type="number" step="0.01" class="form-control heightField" name="details[${parentSubHeaderIndex}][${detailIndex}][height]"></td>
        <td><input type="number" step="0.01" class="form-control" name="details[${parentSubHeaderIndex}][${detailIndex}][gross_weight]"></td>

        <td>
          <select class="form-control" name="details[${parentSubHeaderIndex}][${detailIndex}][storage_basis]">
            <option value="CBM">CBM</option>
            <option value="KG">KG</option>
            <option value="MT">MT</option>
          </select>
        </td>
        <td><input type="text" class="form-control" name="details[${parentSubHeaderIndex}][${detailIndex}][serial_barcode]"></td>
        <td><input type="text" class="form-control" name="details[${parentSubHeaderIndex}][${detailIndex}][batch]"></td>
        <td><input type="date" class="form-control" name="details[${parentSubHeaderIndex}][${detailIndex}][expiry]"></td>
        <td><button type="button" class="btn btn-danger btn-sm removeDetail">Remove</button></td>
      `;
      detailTable.appendChild(row);
    }

    // Remove detail
    if (e.target.classList.contains("removeDetail")) {
      let tr = e.target.closest("tr");
      tr.remove();
    }
  });

  // Auto calculate Unit Volume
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
  document.getElementById("asnForm").addEventListener("submit", function() {
    let btn = document.getElementById("submitBtn");
    btn.disabled = true;
    btn.innerHTML = "Submitting...";
  });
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
  var sel = document.getElementById('dimUnit'), form = document.getElementById('asnForm');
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
@include('partials.std-locations')   {{-- (2026-11-21) port of loading / discharge: standard codes as you type --}}
@endsection
