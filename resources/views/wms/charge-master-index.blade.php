@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('wms.partials-skin')

<div class="main-panel mz-panel wms-skin">
  <div class="content-wrapper">
    @include('wms.partials-nav', ['flashErrors' => true])
    <div class="col-12 grid-margin">
      <div class="card">
        <div class="card-body">

          <div class="row">
            <div class="col-md-6">
              <h4 class="card-title">Charge Masters</h4>
            </div>
            <div class="col-md-6 text-right">
              <a href="{{ route('charge-masters.create') }}" class="newicon"><i class="mdi mdi-new-box"></i></a>
            </div>
          </div>

        @if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

@if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif

          <div class="table-responsive">
            <table class="table" id="value-table">
              <thead>
                <tr>
                  <th>No</th>
                  <th>Charge Name</th>
                  <th>GL Account</th>
                 
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($charges as $index => $charge)
                <tr>
                  <td>{{ $index + 1 }}</td>
                  <td>{{ $charge->name }}</td>
                  <td>{{ $charge->glAccount->name ?? '-' }}</td>
                
                  <td>
                    <a href="{{ route('charge-masters.edit', $charge->id) }}" class="btn btn-warning btn-sm">Edit</a>
                    
                    <form action="{{ route('charge-masters.destroy', $charge->id) }}" method="POST" style="display:inline;">
                      @csrf @method('DELETE')
                          <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

                      <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Delete this Charge Master?')">Delete</button>
                    </form>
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

<style>
  .table-responsive {
    overflow-x: auto;
  }
  .table th, .table td {
    padding: 5px;
    text-align: center;
  }
  .btn-sm {
    padding: 3px 6px;
    font-size: 10px;
  }
  .newicon i {
    font-size: 30px;
  }
</style>
@endsection
@section('script')
<script>
$(document).ready( function () {
    $('#value-table').DataTable();
});
</script>
@endsection