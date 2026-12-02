@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Active Production Orders</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ url('production-order/create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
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
                          <th>Production No</th>
                          <th>Product</th>
                          <th>Qty</th>
                          <th>Location</th>
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody>
                      @if(count($production))
                        @foreach($production as $key=>$bm)
                        <tr>
                         
                            <td class="name">{{$bm->in_date}}</td>
                            <td class="name">{{$bm->invoice_no}}</td>
                            <td>@foreach($bm->products as $poduct){{$poduct->name}} @endforeach</td>
                            <td>{{$bm->quantity}}</td>
                            <td>@foreach($bm->warehouse as $warehous){{$warehous->name}} @endforeach</td>
                            
                            <td>
                              <!-- <form action="" method="post"> -->
                            <a class="btn btnsmall btn-outline-secondary btn-icon-text" href="{{ url('production-order.view',$bm->id) }}"> View</a>
                            <a class="btn btnsmall btn-outline-danger btn-icon-text" href="{{ url('production-order.close',$bm->id) }}"> Close</a>
                            <!-- @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger"><i class="fa fa-trash"></i></button>
                              </form> -->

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
