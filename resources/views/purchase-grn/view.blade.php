@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>GRN Detail</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ url('purchase-grn/list') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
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
                            <th>Product</th>
                            <th>Unit</th>
                            <th>Quantity</th>
                            <th>Batch</th>
                            <th>Expiry</th>
                            <th>Rate</th>
                            <th>Amount</th>
                        </tr>
                      </thead>
                      <tbody>
                      @if(count($purchaseDetail))
                        @foreach($purchaseDetail as $key=>$detail)
                        <tr>
                         
                            <td class="name">@foreach($detail->product as $pro){{$pro->name}} @endforeach</td>
                            <td class="name">@foreach($detail->units as $unit){{$unit->name}} @endforeach</td>
                            <td class="name">{{$detail->quantity}}</td>
                            <td class="name">
                                @if(!empty($detail->batch_code))
                                    <span class="badge badge-info">{{ $detail->batch_code }}</span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="name">
                                @if(!empty($detail->expiry) && $detail->expiry !== '1900-01-01')
                                    {{ \Carbon\Carbon::parse($detail->expiry)->format('d-m-Y') }}
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="name">{{$detail->rate}}</td>
                            <td class="name">{{$detail->amount}}</td>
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
