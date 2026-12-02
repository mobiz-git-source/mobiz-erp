@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('wms.partials-skin')
<style>
  .required:after { content:" *"; color: red; }
</style>

<div class="main-panel mz-panel wms-skin">
  <div class="content-wrapper">
    @include('wms.partials-nav', ['flash' => ['success', 'info', 'error']])
    <div class="col-12 grid-margin createtable">
      <div class="card">
        <div class="card-body">

          <div class="row">
            <div class="col-md-12">
              <div class="wk-head"><h4 class="card-title">Edit Tariff</h4><div class="wk-back">@include('partials.back-link', ['url' => route('tariff.index')])</div></div>
            </div>
            <div class="col-md-12 text-right">
              
            </div>
          </div>

          @if ($errors->any())
            <div class="alert alert-danger">
              <ul>
                @foreach ($errors->all() as $error)
                  <li>{{ $error }}</li>
                @endforeach
              </ul>
            </div>
          @endif

           <form action="{{ route('tariff.update', $tariff->id) }}" method="post">           
             @csrf @method('PUT')
               <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
            <div class="row">

              <div class="col-md-6">
                <label>Reference No</label>
                <input type="text" name="reference_no" class="form-control" 
                       value="{{ $tariff->reference_no }}" readonly>
              </div>

              <div class="col-md-6">
                <label class="required">Customer</label>
                <select name="customer_id" class="form-control customerSelect" required>
                  <option value="">--Select--</option>
                  @foreach($customers as $customer)
                    <option value="{{ $customer->id }}" 
                      {{ $tariff->customer_id == $customer->id ? 'selected' : '' }}>
                      {{ $customer->name }}
                    </option>
                  @endforeach
                </select>
              </div>

              <div class="col-md-6">
                <label>Valid From</label>
                <input type="date" name="valid_from" class="form-control" 
                       value="{{ $tariff->valid_from }}">
              </div>

              <div class="col-md-6">
                <label>Valid To</label>
                <input type="date" name="valid_to" class="form-control" 
                       value="{{ $tariff->valid_to }}">
              </div>

              <div class="col-md-6">
                <label class="required">Charge</label>
                <select name="charge_id" class="form-control" required>
                  <option value="">--Select--</option>
                  @foreach($charges as $charge)
                    <option value="{{ $charge->id }}" 
                      {{ $tariff->charge_id == $charge->id ? 'selected' : '' }}>
                      {{ $charge->name }}
                    </option>
                  @endforeach
                </select>
              </div>

              <div class="col-md-6">
                <label>Type</label>
                <select name="type" class="form-control">
                  <option value="">--Select--</option>
                  <option value="Fixed" {{ $tariff->type == 'Fixed' ? 'selected' : '' }}>Fixed</option>
                  <option value="Variable" {{ $tariff->type == 'Variable' ? 'selected' : '' }}>Variable</option>
                </select>
              </div>

              <div class="col-md-6">
                <label>Basis</label>
                <select name="basis" class="form-control">
                  <option value="">--Select--</option>
                  <option value="CBM" {{ $tariff->basis == 'CBM' ? 'selected' : '' }}>CBM</option>
                  <option value="KG" {{ $tariff->basis == 'KG' ? 'selected' : '' }}>KG</option>
                  <option value="MT" {{ $tariff->basis == 'MT' ? 'selected' : '' }}>MT</option>
                  <option value="WM" {{ $tariff->basis == 'WM' ? 'selected' : '' }}>W/M — higher of CBM or tonnes (1,000 kg = 1 CBM)</option>
                </select>
              </div>

              <div class="col-md-6">
                <label class="required">Rate</label>
                <input type="number" step="0.01" name="rate" class="form-control" 
                       value="{{ $tariff->rate }}" required>
              </div>

              <div class="col-md-6">
                <label class="required">Storage Type</label>
                <select name="warehouse_id" id="warehouseSelect" class="form-control" required>
                  <option value="">--Select--</option>
                  @foreach($warehouses as $warehouse)
                    <option value="{{ $warehouse->id }}" data-storage="{{ $warehouse->storage_type }}" 
                      {{ $tariff->warehouse_id == $warehouse->id ? 'selected' : '' }}>
                      {{ $warehouse->storage_type }}
                    </option>
                  @endforeach
                </select>
                <input type="hidden" name="storage_type" id="storageTypeInput" 
                       value="{{ $tariff->storage_type }}">
              </div>

              <div class="col-md-6">
                <label class="required">Status</label>
                <select name="status" class="form-control" required>
                  <option value="1" {{ $tariff->status == 1 ? 'selected' : '' }}>Active</option>
                  <option value="0" {{ $tariff->status == 0 ? 'selected' : '' }}>Inactive</option>
                </select>
              </div>

            </div>

            <div class="submitbutton mt-3">
              <button type="submit" class="btn btn-primary">Update <i class="fas fa-save"></i></button>
            </div>
          </form>

        </div>
      </div>
    </div>
  </div>
</div>
<!-- ✅ Include Select2 JS -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
document.getElementById('warehouseSelect').addEventListener('change', function() {
    var selected = this.options[this.selectedIndex];
    var storageType = selected.getAttribute('data-storage');
    document.getElementById('storageTypeInput').value = storageType;
});
$(document).ready(function() {
    $('.customerSelect').select2({
        placeholder: "Select Customer",
        allowClear: true,
        width: '100%'
    });
});
</script>
@endsection
