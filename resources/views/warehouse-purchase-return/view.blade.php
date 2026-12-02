@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Purchase Return Detail</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ url('warehouse-purchase-return/list') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     
                    
@if($message = Session::get('success'))
<div class="alert alert-sucess">
  <p>{{$message}}</p>
</div>
@endif

                @if($purchase)
                <!-- Header + Totals (kept together at the top, above the
                     detail lines, since some returns can have many rows) -->
                <div class="card bg-light mb-3">
                    <div class="card-body py-3">
                        <div class="row">
                            <div class="col-md-2">
                                <label class="text-muted mb-0">Warehouse:</label>
                                <p class="font-weight-bold mb-0">@forelse($purchase->warehouse as $wh){{ $wh->name }}@empty N/A @endforelse</p>
                            </div>
                            <div class="col-md-2">
                                <label class="text-muted mb-0">Supplier:</label>
                                <p class="font-weight-bold mb-0">@forelse($purchase->supplier as $sup){{ $sup->name }}@empty N/A @endforelse</p>
                            </div>
                             <div class="col-md-2">
                                     <label class="text-muted mb-0">Purchase Return No:</label>
                                <p class="font-weight-bold mb-0">{{ $purchase->invoice_no ?? 'N/A' }}</p>
                              
                            </div>
                            <div class="col-md-2">
                                <label class="text-muted mb-0">Date:</label>
                                <p class="font-weight-bold mb-0">{{ $purchase->in_date ? sys_date($purchase->in_date) : 'N/A' }}</p>
                            </div>
                            <div class="col-md-2">
                                <label class="text-muted mb-0">Ref No:</label>
                                <p class="font-weight-bold mb-0">{{ $purchase->ref_no ?? 'N/A' }}</p>
                            </div>
                            <div class="col-md-2">
                                <label class="text-muted mb-0">Ref Date:</label>
                                <p class="font-weight-bold mb-0">{{ $purchase->ref_date ? sys_date($purchase->ref_date) : 'N/A' }}</p>
                            </div>
                        </div>
                        <hr class="my-2">
                        <div class="row">
                            <div class="col-md-2">
                                <label class="text-muted mb-0">Total:</label>
                                <p class="font-weight-bold mb-0">{{ $purchase->total }}</p>
                            </div>
                            <div class="col-md-2">
                                <label class="text-muted mb-0">Discount:</label>
                                <p class="font-weight-bold mb-0">{{ $purchase->discounted_amount }}</p>
                            </div>
                            <div class="col-md-2">
                                <label class="text-muted mb-0">Total Vat:</label>
                                <p class="font-weight-bold mb-0">{{ $purchase->total_tax }}</p>
                            </div>
                            <div class="col-md-2">
                                <label class="text-muted mb-0">Round Off:</label>
                                <p class="font-weight-bold mb-0">{{ $purchase->round_off }}</p>
                            </div>
                            <div class="col-md-2">
                                <label class="text-muted mb-0">Grand Total:</label>
                                <p class="font-weight-bold text-primary mb-0">{{ $purchase->grand_total }}</p>
                            </div>
                        </div>
                        @if($purchase->narration)
                        <div class="row">
                            <div class="col-md-12">
                                <label class="text-muted mb-0">Narration:</label>
                                <p class="font-weight-bold mb-0">{{ $purchase->narration }}</p>
                            </div>
                        </div>
                        @endif
                    </div>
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
                          <th>Batch</th>
                          <th>Expiry</th>
                          <th class="text-end" style="text-align:right;">Quantity</th>
                          <th class="text-end" style="text-align:right;">Rate</th>
                          <th class="text-end" style="text-align:right;">Amount</th>
                           <th>Description</th>
                        </tr>
                      </thead>
                      <tbody>
                      @if(count($purchaseDetail))
                        @foreach($purchaseDetail as $key=>$detail)
                        <tr>
                         
                            <td class="name">@foreach($detail->product as $pro){{$pro->name}} @endforeach</td>
                            <td class="name">@foreach($detail->units as $unit){{$unit->name}} @endforeach</td>
                            <td class="name">{{ $detail->batch_code ?? '-' }}</td>
                            <td class="name">{{ $detail->expiry ? sys_date($detail->expiry) : '-' }}</td>
                            <td class="name text-end" style="text-align:right;">{{$detail->quantity}} </td>
                            <td class="name text-end" style="text-align:right;">{{$detail->rate}} </td>
                            <td class="name text-end" style="text-align:right;">{{$detail->amount}} </td>
                             <td class="name">{{$detail->product_description}} </td>
                      </tr>
                        @endforeach
                        @else
                        <tr><td colspan="8">Sorry, No Records found!</td></tr>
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
