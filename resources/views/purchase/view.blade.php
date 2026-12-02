@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Purchase Detail</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     
                    
@if($message = Session::get('success'))
<div class="alert alert-sucess">
  <p>{{$message}}</p>
</div>
@endif
 
                 
                  <p class="card-description">
                  Purchase Detail
                  </p>
                  <div class="table-responsive">
                    <table class="table table-hover" id="value-table">
                      <thead>
                        <tr>
                   
                          <th>Item</th>
                          <th>Rate</th>
                          <th>Unit</th>
                          <th>Actual Quantity</th>
                          <th>Billed Quantity</th>
                        </tr>
                      </thead>
                      <tbody>
                  
                        @foreach($purchaseDetail as $key=>$detail)
                        <tr>
                         
                            <td class="name">{{$detail->stock_item_name}}</td>
                            <td class="name">{{$detail->rate}}</td>
                            <td class="name">{{$detail->unit}}</td>
                            <td>{{$detail->actual_qty}}</td>
                            <td>{{$detail->billed_qty}}</td>
                           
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
