@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('wms.partials-skin')

<div class="main-panel mz-panel wms-skin">
    <div class="content-wrapper">
    @include('wms.partials-nav', ['flash' => ['success', 'info', 'error'], 'flashErrors' => true])
  <div class="col-lg-12 grid-margin stretch-card">
              <div class="card">
                <div class="card-body">
                    
                     <div class="row">
                    <div class="col-6 col-md-6 col-sm-6 col-xs-12" >
                             <div class="wk-head"><h4 class="card-title">Transfer</h4><div class="wk-back">@include('partials.back-link', ['url' => url('bin-shift/list')])</div></div>
                    </div>
                    <div class="col-6 col-md-6 col-sm-6 col-xs-12  heading" style="text-align:end;">
                    <a href="{{ url('product-stock-transfer/create') }}" class="newicon"><i class="mdi mdi-new-box"></i></a>
                    </div>
                       
                    
                </div>
                    
@if($message = Session::get('success'))
<div class="alert alert-sucess">
  <p>{{$message}}</p>
</div>
@endif
 
                 
                
                  <div class="table-responsive">
                    <table class="table table-hover" id="value-table">
                      <thead>
                        <tr>
                   
                          <th>Product</th>
                          <th>Unit</th>
                           <th> Batch</th>
                           <th>Expiry</th>
                          <th> Quantity</th>
                        </tr>
                      </thead>
                      <tbody>
                  
                        @foreach($bom->detail as $key=>$bm)
                        <tr>
                         
                            <td class="name">{{$bm->producName}}</td>
                            <td class="name">{{$bm->unit}}</td>
                             <td>{{$bm->batch_code}}</td>
                              <td>{{$bm->expiry}}</td>
                             
                          <td>{{ number_format($bm->quantity, 3) }}</td>
                           
                      </tr>
                        @endforeach
               
                      </tbody>
                    </table>
                  </div>
<hr>
@if($bom->status == 'Draft') {{-- Only show if not yet approved/rejected --}}
<form action="{{ route('product-stock-transfer.confirm', $bom->id) }}" method="POST">
    @csrf
    <button type="submit" name="action" value="approve" class="btn btn-success">Approve</button>
    <button type="submit" name="action" value="reject" class="btn btn-danger">Reject</button>
</form>
@endif
<br>
     
              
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
