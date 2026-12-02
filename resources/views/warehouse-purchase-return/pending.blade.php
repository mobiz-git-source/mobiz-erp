@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Pending Purchase Returns</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ url('warehouse-purchase-return/list') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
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
 
                 
                  <p class="card-description">
                
                  </p>
                  <div class="table-responsive">
                    <table class="table table-hover" id="value-table">
                      <thead>
                        <tr>
                   
                          <th>Date</th>
                          <th>Purchase No</th>
                        
                          <th>Supplier</th>
                          <th class="text-right">Total</th>
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody>
                      @if(count($purchase))
                        @foreach($purchase as $key=>$purchase)
                        <tr>
                         
                            <td class="name">{{sys_date($purchase->in_date)}}</td>
                            <td class="name">{{$purchase->invoice_no}}</td>
                          
                            <td class="name">@foreach($purchase->supplier as $sup){{$sup->name}} @endforeach</td>
                            <td class="text-right">{{$purchase->grand_total}}</td>
                            <td>
                          
                            <a class="btn btnsmall btn-outline-secondary btn-icon-text" href="{{ url('warehouse-purchase-return.view-confirm',$purchase->id) }}"> View & Confirm</a>
                           {{-- POST (was a GET link to a URL that no longer matched any route) --}}
                           <form method="POST" action="{{ route('warhouse-purchase-return/cancel', $purchase->id) }}" style="display:inline"
                                 onsubmit="if(!confirm('Cancel purchase return {{ $purchase->invoice_no }}? This cannot be undone.')) return false; this.querySelector('button').disabled = true;">
                               @csrf
                               <button type="submit" class="btn btnsmall btn-outline-danger btn-icon-text">Cancel</button>
                           </form>
                            </td>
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
