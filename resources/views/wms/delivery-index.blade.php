@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('wms.partials-skin')

<div class="main-panel mz-panel wms-skin">
  <div class="content-wrapper">
    @include('wms.partials-nav')
    <div class="col-12 grid-margin">
      <div class="card">
        <div class="card-body">

          <div class="row">
            <div class="col-md-6">
              <h4 class="card-title">Deliveries</h4>
            </div>
            <div class="col-md-6 text-right">
              <a href="{{ route('delivery.create') }}" class="newicon"><i class="mdi mdi-new-box"></i></a>
            </div>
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

          <div class="table-responsive">
            <table class="table table-hover" id="value-table">
              <thead>
                <tr>
                  <th>No</th>
                  <th>Reference</th>
                  <th>Loading Type</th>
                  <th>Vehicle</th>
                  <th>Container</th>
                  <th>Driver</th>
                  <th>Status</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($deliveries as $index => $delivery)
                <tr>
                  <td>{{ $index + 1 }}</td>
                  <td>{{ $delivery->delivery_reference }}</td>
                  <td>{{ $delivery->loading_type }}</td>
                  <td>{{ $delivery->vehicle_no }}</td>
                  <td>  {{ $delivery->container ? $delivery->container->name : '-' }}</td>
                  <td>{{ $delivery->driver }}</td>
                  <td>
                    @if($delivery->status == 1)
                      <span class="badge badge-warning">Pending</span>
                    @else
                      <span class="badge badge-success">Completed</span>
                    @endif
                  </td>
                  <td>
<a href="{{ url('delivery/'.$delivery->id.'/view') }}" class="btn btn-info btn-sm">View</a>
                    <a href="{{ route('wms.print.delivery', $delivery->id) }}" target="_blank" class="btn btn-light btn-sm" title="Delivery note / gate pass"><i class="mdi mdi-printer"></i> Gate pass</a>

                    @if($delivery->status == 1)
                     <form action="{{ route('delivery.destroy', $delivery->id) }}" method="POST" style="display:inline-block;">
                        @csrf @method('DELETE')
                        <button class="btn btn-danger btn-sm" onclick="return confirm('Are you sure?')">Delete</button>
                      </form>
                      <a href="{{ route('delivery.edit', $delivery->id) }}" class="btn btn-warning btn-sm">Edit</a>

                     

                      <a href="{{ route('delivery.complete', $delivery->id) }}" class="btn btn-success btn-sm">Complete</a>
                    @endif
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
</div>

@endsection
@section('script')
<script>
$(document).ready( function () {
    $('#value-table').DataTable();
});
</script>
@endsection