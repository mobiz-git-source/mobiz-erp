@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Pending GRNs</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ url('purchase-grn/create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     
                    
@if($message = Session::get('success'))
<div class="alert alert-sucess">
  <p>{{$message}}</p>
</div>
@endif
<!-- id="value-table" -->
                 
                  <p class="card-description">
                
                  </p>
                  <div class="table-responsive">
                    <table class="table table-hover" >
                      <thead>
                        <tr>
                   
                          <th>Date</th>
                          <th>GRN No</th>
                          <th>Ref No</th>
                          <th>Supplier</th>
                           <th> Warehouse</th>
                          <th>Total</th>
                          <th>Action</th>
                          <th>Narration</th>
                        </tr>
                      </thead>
                      <tbody>
                      @if(count($purchase))
                        @foreach($purchase as $key=>$purchase)
                        <tr>
                         
                            <td class="name">{{$purchase->in_date}} {{$purchase->in_time}}</td>
                            <td class="name">{{$purchase->invoice_no}}</td>
                            <td class="name">{{$purchase->ref_no}}</td>
                            <td class="name">@foreach($purchase->supplier as $sup){{$sup->name}} @endforeach</td>
                           <td class="name">@foreach($purchase->warehouse as $wh){{$wh->name}} @endforeach</td>
                            <td class="name">{{$purchase->grand_total}}</td>
                         
                          <td>
                            <a class="btn btnsmall btn-outline-secondary btn-icon-text" href="{{ url('purchase-grn.view',$purchase->id) }}"> View</a>
<a class="btn btnsmall btn-outline-secondary btn-icon-text" href="{{ url('purchase-grn.view-confirm',$purchase->id) }}"> View & Confirm</a>
                            </td>
                             <td class="name">{{$purchase->narration}}</td>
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
    $(document).ready( function () {
    $('#value-table').DataTable();
} );
</script>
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
