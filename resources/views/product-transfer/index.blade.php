@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Stock transfers</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ url('product-transfer/create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     
                    
@if($message = Session::get('success'))
<div class="alert alert-sucess">
  <p>{{$message}}</p>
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
<form method="GET" action="{{ url('product-transfer/list') }}" class="mb-3">
    <div class="row mz-filters">
        <div class="col-md-3">
            <label>From Location</label>
<input type="text" name="from_location" class="form-control" placeholder="From Location"
                value="{{ request('from_location') }}">
        </div>
        <div class="col-md-3">
            <label>To Location</label>
<input type="text" name="to_location" class="form-control" placeholder="To Location"
                value="{{ request('to_location') }}">
        </div>
        <div class="col-md-2">
            <label>From Date</label>
<input type="date" name="from_date" class="form-control"
                value="{{ request('from_date') }}">
        </div>
        <div class="col-md-2">
            <label>To Date</label>
<input type="date" name="to_date" class="form-control"
                value="{{ request('to_date') }}">
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-primary">Get</button>
            <a href="{{ url('product-transfer/list') }}" class="btn btn-secondary">Reset</a>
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
                         
                            <td class="name">{{$bm->in_date}}</td>
                            <td class="name">{{$bm->invoice_no}}</td>
                            <td>  {{ $bm->fromLocation ? $bm->fromLocation->name : 'N/A' }}</td>
                            <td>{{ $bm->toLocation ? $bm->toLocation->name : 'N/A' }}</td>
<td class="name">
    @if($bm->status === 2)
        Draft
    @elseif($bm->status === 0)
        Cancel
    @else
        Confirm
    @endif
</td>
                                <td class="name">{{$bm->narration}}</td>
                            <td> <a class="btn btn-minier btn-info btn-info" href="{{ route('product-transfer.view', $bm->id) }}">View</a>
                            @if( $bm->status ===2)
                            <a href="{{ route('product-transfer.edit', $bm->id) }}" class="btn btn-minier btn-warning btn-sucess" type="button">Edit</a>
<form method="POST"
      action="{{ route('product-transfer.confirm-stock', $bm->id) }}"
      style="display:inline-block"
      onsubmit="if(!confirm('Confirm this transfer?')) return false;
                this.querySelector('button').disabled = true;">
    @csrf
    <input type="hidden" name="idempotency_token"
           value="{{ (string) \Illuminate\Support\Str::uuid() }}">
    <button type="submit" class="btn btn-minier btn-warning btn-sucess">Confirm</button>
</form>                            @endif
                        <a class="btn btn-minier btn-info btn-info" 
     href="{{ url('product-transfer-print', $bm->id) }}" 
     target="_blank">
      Print
    </a>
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
<!-- <script>
    $(document).ready( function () {
    $('#value-table').DataTable();
} );
</script> -->
<!-- <script>
    $(document).ready(function () {
        var t = $('#value-table').DataTable({
            "columnDefs": [{
                "searchable": false,
                "orderable": false,
                "targets": 0 // target the first column for serial numbers
            }],
            "order": [[1, 'asc']], // order by the second column (Code)
        });

        // Add serial number index in the first column
        t.on('order.dt search.dt', function () {
            t.column(0, { search: 'applied', order: 'applied' }).nodes().each(function (cell, i) {
                cell.innerHTML = i + 1;
            });
        }).draw();
    });
</script> -->
@endsection
