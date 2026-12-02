@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('wms.partials-skin')
<style>
  .required:after {
    content:" *";
    color: red;
  }
  .label-bold {
    font-weight: bold;
  }
</style>
<div class="main-panel mz-panel wms-skin">
  <div class="content-wrapper">
    @include('wms.partials-nav', ['flash' => ['success', 'info', 'error'], 'flashErrors' => true])
    <div class="col-12 grid-margin createtable">
      <div class="card">
        <div class="card-body">

          <div class="row mb-3">
            <div class="col-md-12">
              <div class="wk-head"><h4 class="card-title">View Customs Document</h4><div class="wk-back">@include('partials.back-link', ['url' => route('customer-document.index')])</div></div>
            </div>
             </div>

          <!-- Document Master Data -->
          <div class="row mb-3">
                        <div class="col-md-4"><span class="label-bold">Gate Pass No:</span> {{ $document->gate_pass_no }}</div>
            <div class="col-md-4"><span class="label-bold">Document No:</span> {{ $document->doc_number }}</div>
            <div class="col-md-4"><span class="label-bold">Document Date:</span> {{ $document->document_date }}</div>
            <div class="col-md-4"><span class="label-bold">Customer:</span> {{ $document->customer->name ?? '-' }}</div>
            <div class="col-md-4"><span class="label-bold">Bill Type:</span> {{ $document->bill_type }}</div>
            <div class="col-md-4"><span class="label-bold">Currency:</span> {{ $document->currency->currency ?? '-' }}</div>
            <div class="col-md-4"><span class="label-bold">Status:</span> {{ $document->status == 1 ? 'ACTIVE' : 'INACTIVE' }}</div>
            <div class="col-md-4"><span class="label-bold">Agent Code:</span> {{ $document->agent_code }}</div>
            <div class="col-md-4"><span class="label-bold">Markup Value:</span> {{ $document->markup_value }}</div>
            <div class="col-md-4"><span class="label-bold">Markup Type:</span> {{ $document->markup_type }}</div>
            <div class="col-md-4"><span class="label-bold">Destination:</span> {{ $document->destination->name ?? '-' }}</div>
            <div class="col-md-4"><span class="label-bold">Description:</span> {{ $document->description }}</div>
            <div class="col-md-4"><span class="label-bold">Port of Loading:</span> {{ $document->port_of_loading }}</div>
            <div class="col-md-4"><span class="label-bold">Delivery Basis:</span> {{ $document->delivery_basis }}</div>
            <div class="col-md-4"><span class="label-bold">Release To:</span> {{ $document->release_to }}</div>
            <div class="col-md-4"><span class="label-bold">DA Number:</span> {{ $document->da_number }}</div>
            <div class="col-md-4"><span class="label-bold">Ex Rate:</span> {{ $document->ex_rate }}</div>

            <div class="col-md-4"><span class="label-bold">Operation Type:</span> {{ $document->operation_type }}</div>
            <div class="col-md-4"><span class="label-bold">Gate in For:</span> {{ $document->gate_in_for }}</div>
            <div class="col-md-4"><span class="label-bold">Mode Of Transport:</span> {{ $document->mode_of_transport }}</div>
            <div class="col-md-4"><span class="label-bold">Export Date:</span> {{ $document->export_date }}</div>
            <div class="col-md-4"><span class="label-bold">Exit Point:</span> {{ $document->exit_point }}</div>
            <div class="col-md-4"><span class="label-bold">Marks:</span> {{ $document->marks }}</div>
            <div class="col-md-4"><span class="label-bold">Exit Date:</span> {{ $document->exit_date }}</div>
          </div>

          <hr>

          <!-- Document Details Table -->
         
<h4>Item Details</h4>
<table class="table table-bordered mt-2">
    <thead>
        <tr>
            <th>No. of Packages</th>
            <th>Volume</th>
            <th>Volume Unit</th>
            <th>Gross Weight</th>
            <th>Gross Weight Unit</th>
            <th>Net Weight</th>
            <th>Net Weight Unit</th>
            <th>Consignee</th>
            <th>Consignee Address</th>
        </tr>
    </thead>
    <tbody>
        @forelse($document->details as $detail)
        <tr>
            <td>{{ $detail->no_of_packages ?? '-' }}</td>
            <td>{{ $detail->volume ?? '-' }}</td>
            <td>{{ $detail->volume_unit ?? '-' }}</td>
            <td>{{ $detail->gross_weight ?? '-' }}</td>
            <td>{{ $detail->gross_weight_unit ?? '-' }}</td>
            <td>{{ $detail->net_weight ?? '-' }}</td>
            <td>{{ $detail->net_weight_unit ?? '-' }}</td>
            <td>{{ $detail->consignee ?? '-' }}</td>
            <td>{{ $detail->consignee_address ?? '-' }}</td>
        </tr>
        @empty
        <tr>
            <td colspan="9" class="text-center">No Details Found</td>
        </tr>
        @endforelse
    </tbody>
</table>


        </div>
      </div>
    </div>
  </div>
</div>
@endsection
