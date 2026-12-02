@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Stock Transfer Detail</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ url('stock-transfer/create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     
                    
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
        <strong>From:</strong> {{ $bom->fromLocation->name ?? '-' }}<br>
        <strong>To:</strong> {{ $bom->toLocation->name ?? '-' }}<br>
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
                            <th>Remarks</th>
                          <th> Quantity</th>
                          <th>Transferred Quantity</th>
                        </tr>
                      </thead>
                      <tbody>
                  
                        @foreach($bom->detail as $key=>$bm)
                        <tr>
                         
                            <td class="name">{{$bm->producName}}</td>
                            <td class="name">{{$bm->unit}}</td>
                             <td>{{$bm->batch_code}}</td>
                               <td>{{$bm->expiry}}</td>
                               <td>{{$bm->remarks}}</td>
                          <td>{{ number_format($bm->quantity, 3) }}</td>
                          <td>{{ number_format($bm->transferred_quantity, 3) }} </td>
                           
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
