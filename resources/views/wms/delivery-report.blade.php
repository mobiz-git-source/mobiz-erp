@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('wms.partials-skin')
<div class="main-panel mz-panel wms-skin">
  <div class="content-wrapper">
    @include('wms.partials-nav', ['flash' => ['success', 'info', 'error'], 'flashErrors' => true])
    <div class="card">
      <div class="card-body">
        <h4 class="card-title">Delivery Report</h4>

        <form action="{{ url('delivery-report') }}" method="get">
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
          <table class="table table-hover">
            <thead>
              <tr>
                <th>Gatepass No</th>
                <th>Date</th>
                <th>Customer</th>
                <th>User</th>
                <th>Total Qty</th>
              
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
            @foreach($results as $res)
              <tr>
                <td>{{ $res->delivery_reference }}</td>
                <td>{{ $res->created_at }}</td>
                <td>{{ $res->customer->name ?? '-' }}</td>
                <td>{{ $res->user->name ?? '-' }}</td>
                <td>{{ $res->details->sum('qty') }}</td>
              
                <td>
                  <a href="{{ url('delivery/'.$res->id.'/view') }}" class="btn btn-info btn-sm">View</a>
                  <a href="{{ url('delivery/'.$res->id.'/print') }}" class="btn btn-primary btn-sm">Print</a>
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
