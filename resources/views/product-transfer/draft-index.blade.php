@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Stock transfers - drafts</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ url('product-stock-transfer/create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     
                    
@if($message = Session::get('success'))
<div class="alert alert-sucess">
  <p>{{$message}}</p>
</div>
@endif
 
                 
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
                            <!-- <td>@foreach($bm->productionOrder as $order){{$order->invoice_no}} @endforeach</td> -->
                            <td> <a class="btn btn-minier btn-warning btn-edit" href="{{ route('product-stock-transfer.edit', $bm->id) }}">Confirm</a></td>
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
