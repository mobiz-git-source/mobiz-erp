@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('wms.partials-skin')

<div class="main-panel mz-panel wms-skin">
  <div class="content-wrapper">
    @include('wms.partials-nav')
    <div class="col-lg-12 grid-margin stretch-card">
      <div class="card">
        <div class="card-body">
          <div class="wk-head"><h4 class="card-title">Create Delivery</h4><div class="wk-back">@include('partials.back-link', ['url' => route('delivery.index')])</div></div>
          <div class="col-6 col-md-6 col-sm-6 col-xs-12 heading" style="text-align:end;">
            
          </div>

          @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
          @endif
          @if(session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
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

          <form action="{{ route('delivery.store') }}" method="POST">
            @csrf

            {{-- Master Fields --}}
            <div class="row">
              <div class="col-md-3">
                <label>Delivery Reference</label>
                <input type="text" name="delivery_reference" value="{{ $invoice_no }}" class="form-control" required readonly>
              </div>

              <div class="col-md-3">
                <label>Loading Type</label>
                <select name="loading_type" id="loading_type" class="form-control" required>
                  <option value="">-- Select Loading Type --</option>
                  <option value="Truck">Truck</option>
                  <option value="Container">Container</option>
                </select>
              </div>

              <div class="col-md-3">
                <label>Vehicle No</label>
                <input type="text" name="vehicle_no" class="form-control">
              </div>

              <div class="col-md-3 container-fields">
                <label>Container</label>
                <select name="container_id" class="form-control">
                  <option value="">-- Select Container --</option>
                  @foreach($containers as $c)
                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                  @endforeach
                </select>
              </div>
            </div>

            <div class="row mt-3">
              <div class="col-md-3 container-fields">
                <label>Container No</label>
                <input type="text" name="container_number" class="form-control">
              </div>

              <div class="col-md-3">
                <label>Driver</label>
                <input type="text" name="driver" class="form-control">
              </div>

              <div class="col-md-3">
                <label>Mobile No</label>
                <input type="text" name="mobile_no" class="form-control">
              </div>

              <div class="col-md-3">
                <label>ID Number</label>
                <input type="text" name="id_number" class="form-control">
              </div>
            </div>

            <hr>
            <h5>Order Details</h5>
            <table class="table table-bordered">
              <thead>
                <tr>
                  <th>Order No</th>
                  <th>Type</th>
                  <th>Carton / Item / Pallet</th>
                  <th>Qty</th>
                  <th>
                    <button type="button" class="btn btn-sm btn-success" id="addRow">+</button>
                  </th>
                </tr>
              </thead>
              <tbody id="detailBody">
                <tr>
                  <td>
                    <select name="details[0][order_id]" class="form-control orderSelect" required>
                      <option value="">-- Select Order --</option>
                      @foreach($orders as $o)
                        <option value="{{ $o->id }}" data-doc="{{ $o->doc_number }}">
                          {{ $o->doc_number }}
                        </option>
                      @endforeach
                    </select>
                    <input type="hidden" name="details[0][doc_number]" class="doc_number">
                  </td>
                  <td>
                    <select name="details[0][type]" class="form-control typeSelect" required>
                      <option value="">-- Select Type --</option>
                      <option value="pallet">Pallet</option>
                      <option value="carton">Carton</option>
                      <option value="item">Item (loose)</option>
                    </select>
                  </td>
                  <td class="dynamicSelectTd"></td>
                  <td>
                    <input type="number" name="details[0][qty]" class="form-control qtyInput" min="1" required>
                  </td>
                  <td>
                    <button type="button" class="btn btn-sm btn-danger removeRow">x</button>
                  </td>
                </tr>
              </tbody>
            </table>

            <button type="submit" class="btn btn-primary">Save</button>
          </form>

        </div>
      </div>
    </div>
  </div>
</div>
@endsection
@section('script')
{{-- Select2 & Script --}}
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0/dist/js/select2.min.js"></script>
@include('wms.partials-avail-js')

<script>
function initSelect2(el){
    $(el).select2({ width: '100%' });
}

$(document).ready(function(){

    // Toggle container fields
    function toggleContainerFields(){
        if($("#loading_type").val() === "Truck"){
            $(".container-fields").hide();
            $(".container-fields input, .container-fields select").val(""); // clear values
        } else {
            $(".container-fields").show();
        }
    }

    // Run on page load
    toggleContainerFields();

    // Run on change
    $("#loading_type").on("change", function(){
        toggleContainerFields();
    });

    // only orders with something left to deliver
    document.querySelectorAll('#detailBody .orderSelect').forEach(function (sel) { wmsOrderOptions(sel); });
    // Init first row select2
    initSelect2($('.orderSelect, .typeSelect'));

    // Add new row
    $("#addRow").click(function(){
        let idx = $("#detailBody tr").length;
        let newRow = `
          <tr>
            <td>
              <select name="details[${idx}][order_id]" class="form-control orderSelect" required>
                <option value="">-- Select Order --</option>
                @foreach($orders as $o)
                  <option value="{{ $o->id }}" data-doc="{{ $o->doc_number }}">{{ $o->doc_number }}</option>
                @endforeach
              </select>
              <input type="hidden" name="details[${idx}][doc_number]" class="doc_number">
            </td>
            <td>
              <select name="details[${idx}][type]" class="form-control typeSelect" required>
                <option value="">-- Select Type --</option>
                <option value="pallet">Pallet</option>
                <option value="carton">Carton</option>
                <option value="item">Item (loose)</option>
              </select>
            </td>
            <td class="dynamicSelectTd"></td>
            <td><input type="number" name="details[${idx}][qty]" class="form-control qtyInput" min="1" required></td>
            <td><button type="button" class="btn btn-sm btn-danger removeRow">x</button></td>
          </tr>
        `;
        $("#detailBody").append(newRow);
        wmsOrderOptions($("#detailBody tr:last .orderSelect")[0]);
        initSelect2($("#detailBody tr:last .orderSelect, #detailBody tr:last .typeSelect"));
    });

    // Remove row
    $("#detailBody").on("click", ".removeRow", function(){
        $(this).closest("tr").remove();
    });

    // Order change → set doc_number
    $("#detailBody").on("change", ".orderSelect", function(){
        let row = $(this).closest("tr");
        let doc = $(this).find(":selected").data("doc");
        row.find(".doc_number").val(doc);
        row.find(".typeSelect").trigger("change");
    });
    // reference picked → qty defaults to what is left, and can't exceed it
    $("#detailBody").on("change", ".wmsRef", function(){
        var max = parseFloat($(this).find(":selected").data("max")) || 0, q = $(this).closest("tr").find(".qtyInput");
        if (max) { q.attr("max", max).attr("min", 0).attr("step", "any"); if (!q.val() || parseFloat(q.val()) > max) q.val(max); }
    });

    // Type change → build proper select
    $("#detailBody").on("change", ".typeSelect", function(){
        let row = $(this).closest("tr");
        let td = row.find(".dynamicSelectTd");

        let nameAttr = row.find(".orderSelect").attr("name");
        let match = nameAttr.match(/details\[(\d+)\]/);
        let idx = match ? match[1] : 0;

        var t = $(this).val(), oid = row.find(".orderSelect").val();
        var field = {carton: 'carton_barcode', item: 'item_id', pallet: 'pallet_id'}[t];
        td.html(field ? wmsRefSelect(oid, t, 'details[' + idx + '][' + field + ']') : '');
        if (t === 'pallet') row.find('.qtyInput').val(1).attr('max', 1);
        initSelect2(td.find(".referenceSelect"));
    });

    // Auto-fill qty when selecting item
    $("#detailBody").on("change", ".notPackedSelect", function(){
        let remaining = $(this).find(":selected").data("remaining");
        let row = $(this).closest("tr");
        row.find(".qtyInput").val(remaining);
    });

});
</script>
@endsection
