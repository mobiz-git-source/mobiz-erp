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
                             <div class="wk-head"><h4 class="card-title">Stock Transfer</h4><div class="wk-back">@include('partials.back-link', ['url' => url('bin-shift/list')])</div></div>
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
 
                 <div class="row mb-4">
                   <div class="col-md-6">
        <strong>Reference No:</strong> {{ $bom->invoice_no }}<br>
        <strong>Date:</strong> {{ $bom->in_date}}<br>
    </div>
    <div class="col-md-6">
        <strong>From:</strong> {{ $bom->fromBin->name ?? '-' }}<br>
        <strong>To:</strong> {{ $bom->toBin->name ?? '-' }}<br>
    </div>
   @if($bom->narration)
    <div class="col-md-6">
        <strong>Narration:</strong> {{ $bom->narration }}<br>
    </div>
    @endif
</div>
                
                  <div class="table-responsive">
                    <table class="table table-hover" id="value-table">
                      <thead>
                        <tr>
                   
                          <th>Product</th>
                          <th>Unit</th>
                           <th> Batch</th>
                            <th> Expiry </th>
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
@if($bom->status == 'Approved' || $bom->status == 'Rejected')
<div class="row mb-4">
   <div class="col-md-6">
        <strong>Transferred By:</strong> {{ $bom->user->name ?? '-' }}<br>
        <strong>DateTime:</strong> {{ \Carbon\Carbon::parse($bom->in_date)->format('d-m-Y') ?? '-' }} {{ $bom->in_time ?? '-' }}<br>
    </div>
    <div class="col-md-6">
       <strong>Received By:</strong> {{ $bom->confirmuser->name ?? '-' }}<br>
        <strong>DateTime:</strong> 
        {{ \Carbon\Carbon::parse($bom->confirm_date)->format('d-m-Y') ?? '-' }} 
        {{ $bom->confirm_time ?? '-' }}<br>
    </div>
</div>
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
