@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('wms.partials-skin')
<style>
  .required:after {
    content:" *";
    color: red;
  }
</style>
<div class="main-panel mz-panel wms-skin">
  <div class="content-wrapper">
    @include('wms.partials-nav', ['flash' => ['success', 'info', 'error']])
    <div class="col-12 grid-margin createtable">
      <div class="card">
        <div class="card-body">
          <div class="row">
            <div class="col-md-12">
              <div class="wk-head"><h4 class="card-title">Create Outbound</h4><div class="wk-back">@include('partials.back-link', ['url' => route('outbound.index')])</div></div>
            </div>
            <div class="col-md-6 heading">
              
            </div>
            <div class="col-md-6"></div>
          </div>

          @if ($errors->any())
          <div class="alert alert-danger">
            <ul>
              @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div><br />
          @endif

          <form action="{{ route('outbound.store') }}" method="POST">
            @csrf
    <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

            <!-- Master Section -->
             
            <div class="row">
  <div class="form-group col-md-4">
    <label for="doc_number">Doc Number</label>
    <input type="text" name="doc_number" id="doc_number" 
           value="{{ $invoice_no }}" 
           class="form-control" required readonly>
  </div>

  <div class="form-group col-md-4">
    <label class="required">Customer</label>
    <select name="customer_id" class="form-control" required>
      <option value="">--Select Customer--</option>
      @foreach($customers as $customer)
        <option value="{{ $customer->id }}">{{ $customer->name }}</option>
      @endforeach
    </select>
  </div>

  <div class="form-group col-md-4">
    <label for="reference">Reference</label>
    <input type="text" name="reference_no" id="reference" 
           class="form-control">
  </div>
</div>


            <!-- Details Section -->
            <h5>Details</h5>
            <table class="table table-sm table-bordered" id="detailsTable">
              <thead>
                <tr>
                  <th>S No</th>
                  <th>Item Code</th>
                  <th>Qty</th>
                  <th>COO</th>
                  <th>BE Number</th>
                  <th>Serial Barcode</th>
                  <th>Batch</th>
                  <th>Expiry</th>
                  <th>Pallet</th>
                  <th>
                    <button type="button" class="btn btn-sm btn-success" onclick="addRow()">+</button>
                  </th>
                </tr>
              </thead>
              <tbody>
                <!-- First row will be added automatically by JS -->
              </tbody>
            </table>

            <button type="submit" class="btn btn-primary">Submit</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
let rowIdx = {{ isset($master) ? count($master->details) : 0 }};

function addRow() {
  let table = document.querySelector('#detailsTable tbody');
  let row = `<tr>
    <td>${rowIdx+1}</td>
    <td>
      <select class="form-control" name="rows[${rowIdx}][item_id]" >
        <option value="">-- Select Item --</option>
        @foreach($products as $product)
          <option value="{{ $product->id }}">{{ $product->name }}</option>
        @endforeach
      </select>
    </td>
    <td><input type="number" name="rows[${rowIdx}][qty]" class="form-control"></td>
    <td><input type="text" name="rows[${rowIdx}][coo]" class="form-control"></td>
    <td><input type="text" name="rows[${rowIdx}][be_number]" class="form-control"></td>
    <td><input type="text" name="rows[${rowIdx}][serial_barcode]" class="form-control"></td>
    <td><input type="text" name="rows[${rowIdx}][batch]" class="form-control"></td>
    <td><input type="date" name="rows[${rowIdx}][expiry]" class="form-control"></td>
    <td><input type="text" name="rows[${rowIdx}][pallet_id]" class="form-control"></td>
    <td><button type="button" class="btn btn-sm btn-danger" onclick="removeRow(this)">x</button></td>
  </tr>`;
  table.insertAdjacentHTML('beforeend', row);
  rowIdx++;
}

function removeRow(btn) {
  btn.closest('tr').remove();
}

// Add first row automatically on page load
document.addEventListener("DOMContentLoaded", function() {
  addRow();
});
</script>
@endsection
