@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('wms.partials-skin')
<div class="main-panel mz-panel wms-skin">
  <div class="content-wrapper">
    @include('wms.partials-nav', ['flash' => ['success', 'info', 'error'], 'flashErrors' => true])
    <div class="card">
      <div class="card-body">
        <h4 class="card-title">ASN Receive Report</h4>

        <form action="{{ url('receive-asn-report') }}" method="get">
          <div class="row">
            <div class="col-md-4">
              <input type="date" name="from_date" class="form-control" value="{{ $from_date }}">
            </div>
            <div class="col-md-4">
              <input type="date" name="to_date" class="form-control" value="{{ $to_date }}">
            </div>
            <div class="col-md-2">
              <button type="submit" class="btn btn-primary">Get</button>
            </div>
          </div>
        </form>

        <div class="table-responsive mt-3">
          <table class="table table-hover" id="value-table">
            <thead>
              <tr>
                <th>Date</th>
                <th>Doc No</th>
                <th>Customer</th>
                <th>User</th>
                <th>Reference No</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
            @foreach($results as $res)
              <tr>
                <td>{{ $res->created_at->format('Y-m-d') }}</td>
                <td>{{ $res->doc_number }}</td>
                <td>{{ $res->customer->name ?? '-' }}</td>
                <td>{{ $res->user->name ?? '-' }}</td>
                <td>{{ $res->reference_no }}</td>
                
              
                <td>
                  <a href="{{ url('receive-asn/'.$res->id.'/view') }}" class="btn btn-sm btn-info">View</a>
                  <a href="{{ url('receive-asn/'.$res->id.'/print') }}" class="btn btn-sm btn-primary">Print</a>
                </td>
              </tr>
            @endforeach
            </tbody>
          </table>
        </div>

      </div>
    </div>
  </div>
</div>
@endsection
