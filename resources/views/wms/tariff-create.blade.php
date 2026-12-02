@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('wms.partials-skin')
<style>
  .required:after { content:" *"; color: red; }
</style>

<!-- ✅ Include Select2 CSS -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

<div class="main-panel mz-panel wms-skin">
  <div class="content-wrapper">
    @include('wms.partials-nav')
    <div class="col-12 grid-margin createtable">
      <div class="card">
        <div class="card-body">

          <div class="row">
            <div class="col-md-12">
              <div class="wk-head"><h4 class="card-title">New Tariff</h4><div class="wk-back">@include('partials.back-link', ['url' => route('tariff.index')])</div></div>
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
             @if ($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Validation Error!</strong>
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Error!</strong> {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <strong>Success!</strong> {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

          <form action="{{ route('tariff.store') }}" method="post">
            @csrf
              <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
            <div class="row">
               <div class="col-md-6">
                <label>Reference No</label>
                <input type="text" name="reference_no" class="form-control" value="{{$invoice_no}}" readonly>
              </div>
              <div class="col-md-6">
                <label class="required">Customer</label>
                <select name="customer_id" class="form-control customerSelect" required>
                  <option value="">--Select--</option>
                  @foreach($customers as $customer)
                    <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                  @endforeach
                </select>
              </div>
             
              <div class="col-md-6">
                <label>Valid From</label>
                <input type="date" name="valid_from" class="form-control" value="{{ old('valid_from') }}">
              </div>

              <div class="col-md-6">
                <label>Valid To</label>
                <input type="date" name="valid_to" class="form-control" value="{{ old('valid_to') }}">
              </div>
              
              <div class="col-md-6">
                <label class="required">Charge</label>
                <select name="charge_id" class="form-control" required>
                  <option value="">--Select--</option>
                  @foreach($charges as $charge)
                    <option value="{{ $charge->id }}">{{ $charge->name }}</option>
                  @endforeach
                </select>
              </div>

              <div class="col-md-6">
                <label class="">Type</label>
                <select name="type" class="form-control" >
                    <option value="">--Select--</option>
                  <option value="Fixed">Fixed</option>
                  <option value="Variable">Variable</option>
                </select>
              </div>

              <div class="col-md-6">
                <label class="">Basis</label>
                <select name="basis" class="form-control" >
                    <option value="">--Select--</option>
                  <option value="CBM">CBM</option>
                  <option value="KG">KG</option>
                  <option value="MT">MT</option>
                  <option value="WM">W/M — higher of CBM or tonnes (1,000 kg = 1 CBM)</option>
                </select>
              </div>

              <div class="col-md-6">
                <label class="required">Rate</label>
                <input type="number" step="0.01" name="rate" class="form-control" required>
              </div>

              <div class="col-md-6">
                <label class="required"> Storage Type</label>
                <select name="warehouse_id" id="warehouseSelect" class="form-control" required>
                  <option value="">--Select--</option>
                  @foreach($warehouses as $warehouse)
                    <option value="{{ $warehouse->id }}" data-storage="{{ $warehouse->storage_type }}">
                      {{ $warehouse->storage_type }}
                    </option>
                  @endforeach
                </select>
                <input type="hidden" name="storage_type" id="storageTypeInput">
              </div>

              <div class="col-md-6">
                <label class="required">Status</label>
                <select name="status" class="form-control" required>
                  <option value="1">Active</option>
                  <option value="0">Inactive</option>
                </select>
              </div>

            </div>

            <div class="submitbutton mt-3">
              <button type="submit" class="btn btn-primary">Submit <i class="fas fa-save"></i></button>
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

// ✅ Initialize Select2 for Customer
$(document).ready(function() {
    $('.customerSelect').select2({
        placeholder: "Select Customer",
        allowClear: true,
        width: '100%'
    });
});
</script>
@endsection
