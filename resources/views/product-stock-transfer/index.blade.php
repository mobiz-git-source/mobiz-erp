@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Stock Transfers</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ url('stock-transfer/create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     
                    
@if($message = Session::get('success'))
<div class="alert alert-success">
  <p>{{$message}}</p>
</div>
@endif
@if($message = Session::get('error'))
<div class="alert alert-danger">
  <p>{{$message}}</p>
</div>
@endif
<form method="GET" action="{{ url('stock-transfer/list') }}" class="mb-3">
    <div class="row mz-filters">

        <div class="col-md-2">
            <label>Transfer No</label>
<input type="text"
                   name="invoice_no"
                   class="form-control"
                   placeholder="Transfer No"
                   value="{{ request('invoice_no') }}">
        </div>

        <div class="col-md-2">
            <label>From Location</label>
<input type="text"
                   name="from_location"
                   class="form-control"
                   placeholder="From Location"
                   value="{{ request('from_location') }}">
        </div>

        <div class="col-md-2">
            <label>To Location</label>
<input type="text"
                   name="to_location"
                   class="form-control"
                   placeholder="To Location"
                   value="{{ request('to_location') }}">
        </div>

        <div class="col-md-2">
            <label>From Date</label>
<input type="date"
                   name="from_date"
                   class="form-control"
                   value="{{ request('from_date', date('Y-m-d')) }}">
        </div>

        <div class="col-md-2">
            <label>To Date</label>
<input type="date"
                   name="to_date"
                   class="form-control"
                   value="{{ request('to_date', date('Y-m-d')) }}">
        </div>

        <div class="col-md-2">
            <button type="submit" class="btn btn-primary">Get</button>
            <a href="{{ url('stock-transfer/list') }}" class="btn btn-secondary">Reset</a>
        </div>

    </div>
</form>

                 
                  <p class="card-description">
                
                  </p>
                  <div class="table-responsive">
                    <table class="table table-hover" id="value-table">
                      <thead>
                        <tr>
                   
                          <th>Date</th>
                          <th>Transfer No</th>
                          <th>From Location</th>
                          <th>To Location</th>
                          <!-- <th>Production No</th> -->
                           <th>Status</th>
                          <th>Narration</th>
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody>
                      @if(count($production))
                        @foreach($production as $key=>$bm)
                        <tr>
                         
                            <td class="name">
                       {{ sys_date($bm->in_date) }}
                         </td>
                            <td class="name">{{$bm->invoice_no}}</td>
                            <td>  {{ $bm->fromLocation ? $bm->fromLocation->name : 'N/A' }}</td>
                            <td>{{ $bm->toLocation ? $bm->toLocation->name : 'N/A' }}</td>
                              <td class="name">{{$bm->status}}</td>
                                <td class="name">{{$bm->narration}}</td>
                            <!-- <td>@foreach($bm->productionOrder as $order){{$order->invoice_no}} @endforeach</td> -->
                            <td> <a class="btn btn-minier btn-info btn-info" href="{{ route('product-stock-transfer.view', $bm->id) }}">View</a>
                            @if( $bm->status ==='Draft')
                            <a class="btn btn-minier btn-warning btn-edit" href="{{ route('product-stock-transfer.edit-stock', $bm->id) }}">Edit</a>
                            @endif
                          <a class="btn btn-minier btn-info btn-edit" href="{{ route('product-stock-transfer.print', $bm->id) }}">Print</a></td>
                      </tr>
                        @endforeach
                        @else
                        <tr><td colspan="2">Sorry, No Records found!</td></tr>
                        @endif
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
     $(document).ready(function () {
    $('#value-table').DataTable({
        paging: false,        // Disable pagination
        info: true,          // Hide "Showing x of y entries"
        lengthChange: true,  // Hide page length dropdown
        ordering: true,       // Keep sorting
        searching: true,      // Show search box
        responsive: true
    });
}); 
</script>

@endsection
