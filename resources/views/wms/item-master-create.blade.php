@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('wms.partials-skin')
<style>

  .required:after { content:" *"; color: red; }
</style>
<div class="main-panel mz-panel wms-skin">
  <div class="content-wrapper">
    @include('wms.partials-nav')
    <div class="col-lg-12 grid-margin stretch-card">
      <div class="card">
        <div class="card-body">
          <div class="wk-head"><h4 class="card-title">Create Item Master</h4><div class="wk-back">@include('partials.back-link', ['url' => route('item-master.index')])</div></div>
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
          <form action="{{ route('item-master.store') }}" method="POST">
            @csrf

            {{-- First Row --}}
            <div class="form-row">
              <div class="form-group col-md-3">
                <label class="required">Customer</label>
                <select name="supplier_id" class="form-control" required>
                  <option value="">--Select Customer--</option>
                  @foreach($customers as $customer)
                    <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                  @endforeach
                </select>
              </div>
              <div class="form-group col-md-3">
                <label class="required">Item name</label>
                <input type="text" name="name" class="form-control" required>
              </div>
              <div class="form-group col-md-3">
                <label>Description</label>
                <input type="text" name="description" class="form-control">
              </div>
              <div class="form-group col-md-3">
                <label>Global Code</label>
                <input type="text" name="global_code" class="form-control">
              </div>
            </div>

            {{-- Second Row --}}
            <div class="form-row">
              <div class="form-group col-md-3">
                <label>Status</label>
                <select name="status" class="form-control">
                  <option value="1">Active</option>
                  <option value="0">Non Active</option>
                </select>
              </div>
              <div class="form-group col-md-3">
                <label class="required">Category</label>
                <select id="category_id" name="category_id" class="form-control" required>
                  <option value="">--Select Category--</option>
                  @foreach($categories as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                  @endforeach
                </select>
              </div>
              <div class="form-group col-md-3">
                <label class="required">Sub Category</label>
                <select id="sub_category_id" name="sub_category_id" class="form-control" required>
                  <option value="">--Select Sub Category--</option>
                </select>
              </div>
              <div class="form-group col-md-3">
                <label>Pick Type</label>
                <select name="pick_type" class="form-control">
                  <option value="FIFO">FIFO</option>
                  <option value="FEFO">FEFO</option>
                </select>
              </div>
            </div>

            {{-- Third Row --}}
            <div class="form-row">
              <div class="form-group col-md-3">
                <label>Inventory Required</label>
                <select name="inventory_equired" class="form-control">
                  <option value="YES">YES</option>
                  <option value="NO" selected>NO</option>
                </select>
              </div>
              <div class="form-group col-md-3">
                <label>Serial Barcode Required</label>
                <select name="serial_barcode_required" class="form-control">
                  <option value="YES">YES</option>
                  <option value="NO" selected>NO</option>
                </select>
              </div>
              <div class="form-group col-md-3">
                <label>Batch Code Required</label>
                <select name="batch_code_required" class="form-control">
                  <option value="YES">YES</option>
                  <option value="NO" selected>NO</option>
                </select>
              </div>
              <div class="form-group col-md-3">
                <label>Expiry Required</label>
                <select name="expiry_required" class="form-control">
                  <option value="YES">YES</option>
                  <option value="NO" selected>NO</option>
                </select>
              </div>
            </div>

            {{-- Fourth Row --}}
            <div class="form-row">
              <div class="form-group col-md-3">
                <label>Temperature Controlled</label>
                <select name="temperature_controlled" class="form-control">
                  <option value="Y">Yes</option>
                  <option value="N">No</option>
                </select>
              </div>
              <div class="form-group col-md-3">
                <label>IMCO</label>
                <select name="imco" class="form-control">
                  <option value="Y">Yes</option>
                  <option value="N">No</option>
                </select>
              </div>
              <div class="form-group col-md-3">
                <label>HS Code</label>
                <input type="text" name="hs_code" class="form-control">
              </div>
               <div class="form-group col-md-3">
                <label>Weight</label>
                <div class="input-group">
                  <input type="number" step="0.01" name="weight" class="form-control">
                  <select name="weight_unit" class="form-control">
                    <option value="">--Unit--</option>
                    @foreach($units as $unit)
                      <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                    @endforeach
                  </select>
                </div>
            </div>

            {{-- Fifth Row (Weight + Volume with Units inline) --}}
           
              <div class="form-group col-md-3">
                <label>Volume</label>
                <div class="input-group">
                  <input type="number" step="0.01" name="volume" class="form-control">
                  <select name="volume_unit" class="form-control">
                    <option value="">--Unit--</option>
                    @foreach($units as $unit)
                      <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                    @endforeach
                  </select>
                </div>
              </div>
               <div class="form-group col-md-3">
                <label>Length</label>
                <input type="number" step="0.01" name="length" class="form-control" value='0'>
              </div>
              <div class="form-group col-md-3">
                <label>Width</label>
                <input type="number" step="0.01" name="width" class="form-control" value='0'>
              </div>
              <div class="form-group col-md-3">
                <label>Height</label>
                <input type="number" step="0.01" name="height" class="form-control" value='0'>
              </div>
              <div class="form-group col-md-3">
                <label class="required">UOM</label>
                <select name="base_unit_id" class="form-control" required>
                  <option value="">--select unit--</option>
                  @foreach($units as $unit)
                    <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                  @endforeach
                </select>
              </div>
            </div>

           

            <button type="submit" class="btn btn-primary mt-3">Submit</button>
          </form>

        </div>
      </div>
    </div>
  </div>
</div>

@endsection
@section('script')
<script>
$(document).ready(function () {
  $('#category_id').change(function(){
    var category_id = $(this).val();
    if(category_id){
      $.ajax({
        type:"GET",
        url:"{{ url('/get-sub-category') }}?category_id="+category_id,
        success:function(res){  
          if(res){
            $("#sub_category_id").empty();
            $("#sub_category_id").append('<option value="">Select Sub Category</option>');
            $.each(res, function (id, value){
              $("#sub_category_id").append('<option value="'+id+'">'+value+'</option>');
            });
          } else {
            $("#sub_category_id").empty();
          }
        }
      });
    } else {
      $("#sub_category_id").empty();
    }
  });
});
</script>
@endsection