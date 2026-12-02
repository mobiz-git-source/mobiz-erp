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
          <div class="wk-head"><h4 class="card-title">Edit Delivery</h4><div class="wk-back">@include('partials.back-link', ['url' => route('delivery.index')])</div></div>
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

          <form action="{{ route('delivery.update',$delivery->id) }}" method="POST">
            @csrf
            @method('POST')

            {{-- Master Fields --}}
            <div class="row">
              <div class="col-md-3">
                <label>Delivery Reference</label>
                <input type="text" name="delivery_reference" class="form-control"
                       value="{{ old('delivery_reference',$delivery->delivery_reference) }}" required readonly>
              </div>

              <div class="col-md-3">
                <label>Loading Type</label>
                <select name="loading_type" id="loading_type" class="form-control" required>
                  <option value="">-- Select Loading Type --</option>
                  <option value="Truck" {{ $delivery->loading_type == 'Truck' ? 'selected' : '' }}>Truck</option>
                  <option value="Container" {{ $delivery->loading_type == 'container' ? 'selected' : '' }}>Container</option>
                </select>
              </div>

              <div class="col-md-3">
                <label>Vehicle No</label>
                <input type="text" name="vehicle_no" class="form-control"
                       value="{{ old('vehicle_no',$delivery->vehicle_no) }}">
              </div>

              <div class="col-md-3 container-fields">
                <label>Container</label>
                <select name="container_id" class="form-control">
                  <option value="">-- Select Container --</option>
                  @foreach($containers as $c)
                    <option value="{{ $c->id }}" {{ $delivery->container_id == $c->id ? 'selected' : '' }}>
                      {{ $c->name }}
                    </option>
                  @endforeach
                </select>
              </div>
            </div>

            <div class="row mt-3">
              <div class="col-md-3 container-fields">
                <label>Container No</label>
                <input type="text" name="container_number" class="form-control"
                       value="{{ old('container_number',$delivery->container_number) }}">
              </div>

              <div class="col-md-3">
                <label>Driver</label>
                <input type="text" name="driver" class="form-control"
                       value="{{ old('driver',$delivery->driver) }}">
              </div>

              <div class="col-md-3">
                <label>Mobile No</label>
                <input type="text" name="mobile_no" class="form-control"
                       value="{{ old('mobile_no',$delivery->mobile_no) }}">
              </div>

              <div class="col-md-3">
                <label>ID Number</label>
                <input type="text" name="id_number" class="form-control"
                       value="{{ old('id_number',$delivery->id_number) }}">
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
                    @if($delivery->status == 1)
                      <button type="button" class="btn btn-sm btn-success" id="addRow">+</button>
                    @endif
                  </th>
                </tr>
              </thead>
              <tbody id="detailBody">
                @foreach($delivery->details as $i => $d)
                  <tr>
                    <td>
                      <select name="details[{{ $i }}][order_id]" class="form-control orderSelect" required>
                        <option value="">-- Select Order --</option>
                        @foreach($orders as $o)
                          <option value="{{ $o->id }}" data-doc="{{ $o->doc_number }}"
                            {{ $d->order_id == $o->id ? 'selected' : '' }}>
                            {{ $o->doc_number }}
                          </option>
                        @endforeach
                      </select>
                      <input type="hidden" name="details[{{ $i }}][doc_number]" class="doc_number"
                             value="{{ $d->doc_number }}">
                    </td>
                    <td>
                      <select name="details[{{ $i }}][type]" class="form-control typeSelect" required>
                        <option value="">-- Select Type --</option>
                        <option value="carton" {{ $d->type=='carton'?'selected':'' }}>Carton</option>
                        <option value="item" {{ $d->type=='item'?'selected':'' }}>Item</option>
                        <option value="pallet" {{ $d->type=='pallet'?'selected':'' }}>Pallet</option>
                      </select>
                    </td>
                    <td class="dynamicSelectTd">
                      {{-- same as your existing code for carton/item/pallet --}}
                      @if($d->type=='carton')
                        <select name="details[{{ $i }}][carton_barcode]" class="form-control referenceSelect" required>
                          <option value="">-- Select Carton --</option>
                          @foreach($cartons as $c)
                            <option value="{{ $c->cartoon_barcode }}"
                              {{ $d->carton_barcode==$c->cartoon_barcode?'selected':'' }}>
                              {{ $c->cartoon_barcode }}
                            </option>
                          @endforeach
                        </select>
                      @elseif($d->type=='item')
                        <select name="details[{{ $i }}][item_id]" class="form-control referenceSelect notPackedSelect" required>
                          <option value="">-- Select Item --</option>
                          @foreach($notPackedItems as $np)
                            @php
                              $packed = \App\Models\WmsPackingDetail::where('item_id',$np->item_id)
                                        ->whereHas('packingMaster', function($q) use ($np){
                                            $q->where('picking_master_id',$np->picking_master_id);
                                        })->sum('qty');
                              $remaining = $np->qty - $packed;
                            @endphp
                            <option value="{{ $np->item_id }}" data-remaining="{{ $remaining }}"
                              {{ $d->item_id==$np->item_id?'selected':'' }}>
                              {{ $np->item->name ?? ("Item #" . $np->item_id) }} (Remaining: {{ $remaining }})
                            </option>
                          @endforeach
                        </select>
                      @elseif($d->type=='pallet')
                        <select name="details[{{ $i }}][pallet_id]" class="form-control referenceSelect" required>
                          <option value="">-- Select Pallet --</option>
                          @foreach($pallets as $pl)
                            <option value="{{ $pl->id }}" {{ $d->pallet_id==$pl->id?'selected':'' }}>
                              {{ $pl->pallet_no }}
                            </option>
                          @endforeach
                        </select>
                      @endif
                    </td>
                    <td>
                      <input type="number" name="details[{{ $i }}][qty]" class="form-control qtyInput"
                             value="{{ $d->qty }}" min="1" required>
                    </td>
                    <td>
                      @if($delivery->status == 1)
                        <button type="button" class="btn btn-sm btn-danger removeRow">x</button>
                      @endif
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>

            @if($delivery->status == 1)
              <button type="submit" class="btn btn-primary">Update</button>
            @else
              <div class="alert alert-info">This delivery is completed and cannot be edited.</div>
            @endif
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
                <option value="carton">Carton</option>
                <option value="item">Item</option>
                <option value="pallet">Pallet</option>
              </select>
            </td>
            <td class="dynamicSelectTd"></td>
            <td><input type="number" name="details[${idx}][qty]" class="form-control qtyInput" min="1" required></td>
            <td><button type="button" class="btn btn-sm btn-danger removeRow">x</button></td>
          </tr>
        `;
        $("#detailBody").append(newRow);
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
    });

    // Type change → build proper select
    $("#detailBody").on("change", ".typeSelect", function(){
        let row = $(this).closest("tr");
        let td = row.find(".dynamicSelectTd");

        let nameAttr = row.find(".orderSelect").attr("name");
        let match = nameAttr.match(/details\[(\d+)\]/);
        let idx = match ? match[1] : 0;

        if($(this).val() === "carton"){
            td.html(`
                <select name="details[${idx}][carton_barcode]" class="form-control referenceSelect" required>
                    <option value="">-- Select Carton --</option>
                    @foreach($cartons as $c)
                        <option value="{{ $c->cartoon_barcode }}">{{ $c->cartoon_barcode }}</option>
                    @endforeach
                </select>
            `);
        } 
        else if($(this).val() === "item"){
            td.html(`
                <select name="details[${idx}][item_id]" class="form-control referenceSelect notPackedSelect" required>
                    <option value="">-- Select Item --</option>
                    @foreach($notPackedItems as $np)
                        @php
                          $packed = \App\Models\WmsPackingDetail::where('item_id',$np->item_id)
                                    ->whereHas('packingMaster', function($q) use ($np){
                                        $q->where('picking_master_id', $np->picking_master_id);
                                    })
                                    ->sum('qty');
                          $remaining = $np->qty - $packed;
                        @endphp
                        <option value="{{ $np->item_id }}" data-remaining="{{ $remaining }}">
                            {{ $np->item->name ?? ("Item #" . $np->item_id) }} 
                        </option>
                    @endforeach
                </select>
            `);
        }
        else if($(this).val() === "pallet"){
            td.html(`
                <select name="details[${idx}][pallet_id]" class="form-control referenceSelect" required>
                    <option value="">-- Select Pallet --</option>
                    @foreach($pallets as $pl)
                        <option value="{{ $pl->id }}">{{ $pl->pallet_no }}</option>
                    @endforeach
                </select>
            `);
        } 
        else {
            td.html('');
        }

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