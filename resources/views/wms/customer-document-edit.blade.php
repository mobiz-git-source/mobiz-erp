@extends('layouts.layout')

@section('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
@endsection
<style>

  .required:after { content:" *"; color: red; }
</style>
@section('content')
@include('partials.mz-style')
@include('wms.partials-skin')
<div class="main-panel mz-panel wms-skin">
  <div class="content-wrapper">
    @include('wms.partials-nav', ['flash' => ['success', 'info', 'error']])
    <div class="col-12 grid-margin createtable">
      <div class="card">
        <div class="card-body">

          <div class="wk-head"><h4 class="card-title">Edit Customs Document</h4><div class="wk-back">@include('partials.back-link', ['url' => route('customer-document.index')])</div></div>
            <div class="col-xl-12 col-md-12 col-sm-12 col-12">
            @if ($errors->any())
              <div class="alert alert-danger">
                <ul>
                  @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                  @endforeach
                </ul>
              </div><br />
            @endif
          </div>

          <form action="{{ route('customer-document.update', $document->id) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="row">
               <div class="col-md-3">
                <label class="required">Gate Pass </label>
                <input type="text" name="gate_pass_no" class="form-control" required value="{{ old('gate_pass_no', $document->gate_pass_no) }}" readonly>
              </div>
              <!-- Document No -->
              <div class="col-md-3">
                <label class="required">Document No</label>
                <input type="text" name="doc_number" value="{{ old('doc_number', $document->doc_number) }}" class="form-control" required readonly>
              </div>

              <!-- Document Date -->
              <div class="col-md-3">
                <label class="required">Document Date</label>
                <input type="date" name="document_date" value="{{ old('document_date', $document->document_date) }}" class="form-control" required>
              </div>

              <!-- Customer -->
              <div class="col-md-3">
                <label class="required">Customer</label>
                <select name="customer_id" class="form-control select2" required>
                  <option value="">Select</option>
                  @foreach($customers as $customer)
                    <option value="{{ $customer->id }}" {{ old('customer_id', $document->customer_id) == $customer->id ? 'selected' : '' }}>
                      {{ $customer->name }}
                    </option>
                  @endforeach
                </select>
              </div>

              <!-- Importer Code -->
              <div class="col-md-3">
                <label>Importer Code</label>
                <input type="text" name="importer_code" value="{{ old('importer_code', $document->importer_code) }}" class="form-control">
              </div>

              <!-- Bill Type -->
              <div class="col-md-3">
                <label class="required">Bill Type</label>
                <select name="bill_type" class="form-control select2" required>
                  <option value="">Select</option>
                  @foreach($billTypes as $key => $val)
                    <option value="{{ $key }}" {{ old('bill_type', $document->bill_type) == $key ? 'selected' : '' }}>
                      {{ $val }}
                    </option>
                  @endforeach
                </select>
              </div>

              <!-- Agent Code -->
              <div class="col-md-3">
                <label>Agent Code</label>
                <input type="text" name="agent_code" value="{{ old('agent_code', $document->agent_code) }}" class="form-control">
              </div>

              <!-- Markup Value -->
              <div class="col-md-3">
                <label>Markup Value</label>
                <input type="number" step="0.01" name="markup_value" value="{{ old('markup_value', $document->markup_value) }}" class="form-control">
              </div>

              <!-- Markup Type -->
              <div class="col-md-3">
                <label>Markup Type</label>
                <select name="markup_type" class="form-control select2">
                  @foreach($markupTypes as $key => $val)
                    <option value="{{ $key }}" {{ old('markup_type', $document->markup_type) == $key ? 'selected' : '' }}>
                      {{ $val }}
                    </option>
                  @endforeach
                </select>
              </div>

              <!-- Destination -->
              <div class="col-md-3">
                <label class="required">Destination</label>
                <select name="destination_id" class="form-control select2" required>
                  <option value="">Select</option>
                  @foreach($destinations as $destination)
                    <option value="{{ $destination->id }}" {{ old('destination_id', $document->destination_id) == $destination->id ? 'selected' : '' }}>
                      {{ $destination->name }}
                    </option>
                  @endforeach
                </select>
              </div>

              <!-- Description -->
              <div class="col-md-3">
                <label>Description</label>
                <input type="text" name="description" value="{{ old('description', $document->description) }}" class="form-control">
              </div>

              <!-- Currency -->
              <div class="col-md-3">
                <label class="required">Currency</label>
                <select name="currency_id" class="form-control select2" required>
                  <option value="">Select</option>
                  @foreach($currencies as $currency)
                    <option value="{{ $currency->id }}" {{ old('currency_id', $document->currency_id) == $currency->id ? 'selected' : '' }}>
                      {{ $currency->currency }}
                    </option>
                  @endforeach
                </select>
              </div>

              <!-- Export BE No -->
              <div class="col-md-3">
                <label>Export BE No</label>
                <input type="text" name="export_be_no" value="{{ old('export_be_no', $document->export_be_no) }}" class="form-control">
              </div>

              <!-- Release To -->
              <div class="col-md-3">
                <label>Release To</label>
                <input type="text" name="release_to" value="{{ old('release_to', $document->release_to) }}" class="form-control">
              </div>

              <!-- Carrier Agent -->
              <div class="col-md-3">
                <label>Carrier Agent</label>
                <input type="text" name="carrier_agent" value="{{ old('carrier_agent', $document->carrier_agent) }}" class="form-control">
              </div>

              <!-- Delivery Basis -->
              <div class="col-md-3">
                <label class="required">Delivery Basis</label>
                <select name="delivery_basis" class="form-control select2" required>
                  @foreach($deliveryBasis as $key => $val)
                    <option value="{{ $key }}" {{ old('delivery_basis', $document->delivery_basis) == $key ? 'selected' : '' }}>
                      {{ $val }}
                    </option>
                  @endforeach
                </select>
              </div>

              <!-- Port of Loading -->
              <div class="col-md-3">
                <label>Port of Loading</label>
                <select name="port_of_loading" class="form-control select2">
                  <option value="">Select</option>
                  @foreach($ports as $port)
                    <option value="{{ $port->id }}" {{ old('port_of_loading', $document->port_of_loading) == $port->id ? 'selected' : '' }}>
                      {{ $port->name }}
                    </option>
                  @endforeach
                </select>
              </div>

              <!-- DA Number -->
              <div class="col-md-3">
                <label>DA Number</label>
                <input type="text" name="da_number" value="{{ old('da_number', $document->da_number) }}" class="form-control">
              </div>

              <!-- Ex Rate -->
              <div class="col-md-3">
                <label>Ex Rate</label>
                <input type="number" step="0.01" name="ex_rate" value="{{ old('ex_rate', $document->ex_rate) }}" class="form-control">
              </div>

              <!-- Export Date -->
              <div class="col-md-3">
                <label>Export Date</label>
                <input type="date" name="export_date" value="{{ old('export_date', $document->export_date) }}" class="form-control">
              </div>

              <!-- Exit Point -->
              <div class="col-md-3">
                <label>Exit Point</label>
                <select name="exit_point" class="form-control select2">
                  <option value="">Select</option>
                  @foreach($ports as $port)
                    <option value="{{ $port->id }}" {{ old('exit_point', $document->exit_point) == $port->id ? 'selected' : '' }}>
                      {{ $port->name }}
                    </option>
                  @endforeach
                </select>
              </div>

              <!-- Marks -->
              <div class="col-md-3">
                <label>Marks</label>
                <input type="text" name="marks" value="{{ old('marks', $document->marks) }}" class="form-control">
              </div>

              <!-- Status -->
              <div class="col-md-3">
                <label>Status</label>
                <select name="status" class="form-control">
                  <option value="1" {{ old('status', $document->status) == 1 ? 'selected' : '' }}>ACTIVE</option>
                  <option value="0" {{ old('status', $document->status) == 0 ? 'selected' : '' }}>INACTIVE</option>
                </select>
              </div>

              <!-- Exit Date -->
              <div class="col-md-3">
                <label>Exit Date</label>
                <input type="date" name="exit_date" value="{{ old('exit_date', $document->exit_date) }}" class="form-control">
              </div>

              <!-- Operation Type -->
<div class="col-md-3">
    <label class="required">Operation Type</label>
    <select name="operation_type" class="form-control " required>
        <option value="">Select</option>
        <option value="Import" {{ old('operation_type', $document->operation_type) == 'Import' ? 'selected' : '' }}>Import</option>
        <option value="Export" {{ old('operation_type', $document->operation_type) == 'Export' ? 'selected' : '' }}>Export</option>
    </select>
</div>

<!-- Gate In For -->
<div class="col-md-3">
    <label class="required">Gate In For</label>
    <select name="gate_in_for" class="form-control " required>
        <option value="">Select</option>
        <option value="Destuff" {{ old('gate_in_for', $document->gate_in_for) == 'Destuff' ? 'selected' : '' }}>Destuff</option>
        <option value="Stuff" {{ old('gate_in_for', $document->gate_in_for) == 'Stuff' ? 'selected' : '' }}>Stuff</option>
    </select>
</div>
<div class="col-md-3">
    <label class="required">Mode Of Transport</label>
    <select name="mode_of_transport" class="form-control" required>
        <option value="">Select</option>
        <option value="Sea" {{ old('mode_of_transport', $document->mode_of_transport) == 'Sea' ? 'selected' : '' }}>Sea</option>
        <option value="Air" {{ old('mode_of_transport', $document->mode_of_transport) == 'Air' ? 'selected' : '' }}>Air</option>
        <option value="Rail" {{ old('mode_of_transport', $document->mode_of_transport) == 'Rail' ? 'selected' : '' }}>Rail</option>
        <option value="Road" {{ old('mode_of_transport', $document->mode_of_transport) == 'Road' ? 'selected' : '' }}>Road</option>
        <option value="Courier" {{ old('mode_of_transport', $document->mode_of_transport) == 'Courier' ? 'selected' : '' }}>Courier</option>
    </select>
</div>


            </div>

            <br>
           <h5>Item Details</h5>

@foreach($document->details as $index => $detail)
<div class="row mb-2">

    <!-- No. of Packages -->
    <div class="col-md-3">
        <label>No. of Packages</label>
        <input type="number" step="0.01" name="details[{{ $index }}][no_of_packages]" 
               value="{{ old('details.'.$index.'.no_of_packages', $detail->no_of_packages) }}" class="form-control">
    </div>

    <!-- Volume -->
    <div class="col-md-4">
        <label>Volume</label>
        <div class="input-group">
            <input type="number" step="0.01" name="details[{{ $index }}][volume]" 
                   value="{{ old('details.'.$index.'.volume', $detail->volume) }}" class="form-control">
            <select name="details[{{ $index }}][volume_unit]" class="form-select" style="max-width: 150px;">
                <option value="">Select Unit</option>
                @foreach($units as $unit)
                    <option value="{{ $unit->id }}" {{ old('details.'.$index.'.volume_unit', $detail->volume_unit) == $unit->id ? 'selected' : '' }}>
                        {{ $unit->name }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    <!-- Gross Weight -->
    <div class="col-md-4">
        <label>Gross Weight</label>
        <div class="input-group">
            <input type="number" step="0.01" name="details[{{ $index }}][gross_weight]" 
                   value="{{ old('details.'.$index.'.gross_weight', $detail->gross_weight) }}" class="form-control">
            <select name="details[{{ $index }}][gross_weight_unit]" class="form-select" style="max-width: 150px;">
                <option value="">Select Unit</option>
                @foreach($units as $unit)
                    <option value="{{ $unit->id }}" {{ old('details.'.$index.'.gross_weight_unit', $detail->gross_weight_unit) == $unit->id ? 'selected' : '' }}>
                        {{ $unit->name }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    <!-- Net Weight -->
    <div class="col-md-4">
        <label>Net Weight</label>
        <div class="input-group">
            <input type="number" step="0.01" name="details[{{ $index }}][net_weight]" 
                   value="{{ old('details.'.$index.'.net_weight', $detail->net_weight) }}" class="form-control">
            <select name="details[{{ $index }}][net_weight_unit]" class="form-select" style="max-width: 150px;">
                <option value="">Select Unit</option>
                @foreach($units as $unit)
                    <option value="{{ $unit->id }}" {{ old('details.'.$index.'.net_weight_unit', $detail->net_weight_unit) == $unit->id ? 'selected' : '' }}>
                        {{ $unit->name }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    <!-- Consignee -->
    <div class="col-md-4">
        <label>Consignee</label>
        <input type="text" name="details[{{ $index }}][consignee]" 
               value="{{ old('details.'.$index.'.consignee', $detail->consignee) }}" class="form-control">
    </div>

    <!-- Consignee Address -->
    <div class="col-md-4">
        <label>Consignee Address</label>
        <textarea name="details[{{ $index }}][consignee_address]" class="form-control">{{ old('details.'.$index.'.consignee_address', $detail->consignee_address) }}</textarea>
    </div>
            </div>
            @endforeach

            <br>
            <button type="submit" class="btn btn-primary">Update Document</button>
          </form>

        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
  $(document).ready(function() {
    $('.select2').select2({
      placeholder: "Select an option",
      allowClear: true,
      width: '100%'
    });
  });
</script>
@endsection
