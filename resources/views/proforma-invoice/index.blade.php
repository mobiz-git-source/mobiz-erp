@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Proforma invoices</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ url('proforma-invoice/create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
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
                          <th>Invoice No</th>
                          <th>Customer</th>
                          <th>Total</th>
                          <th>Status</th>
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody>
                      @if(count($PosSales))
                        @foreach($PosSales as $key=>$posSale)
                        <tr>
                         
                            <td class="name">{{$posSale->in_date}} </td>
                            <td class="name">{{$posSale->invoice_no}}</td>
                            <td class="name">@foreach($posSale->customer as $cust){{$cust->name}} @endforeach</td>
                            <td class="name">{{$posSale->grand_total}}</td>
                            <td>
                            @if($posSale->status==0) <label class="badge badge-danger">Cancelled</label>@elseif($posSale->status==1) <label class="badge badge-warning">Active</label> @else<lable class="badge badge-success">Confirm</label> @endif</td>
               <td>
                            <a class="btn btnsmall btn-outline-secondary btn-icon-text" href="{{ url('proforma-invoice.view',$posSale->id) }}"> View</a>
                            @if($posSale->status==1)
<form method="POST"
      action="{{ route('proforma-invoice.cancel', $posSale->id) }}"
      style="display:inline-block"
      onsubmit="if(!confirm('Cancel this Proforma Invoice?')) return false;
                this.querySelector('button').disabled = true;">
    @csrf
    <input type="hidden" name="idempotency_token"
           value="{{ (string) \Illuminate\Support\Str::uuid() }}">
    <button type="submit" class="btn btn-minier btn-danger">Cancel</button>
</form>                            <a href="{{ url('proforma-invoice/' . $posSale->id . '/edit') }}" class="btn btn-warning btn-minier btn-sm detail-btn pull-left">Edit</a>
                            @endif
                            <a href="{{ url('proforma-invoice/' . $posSale->id . '/print_logo') }}" target="_blank" class="btn btn-info btn-minier btn-sm detail-btn pull-left">Print</a>
                            <a href="{{ url('proforma-invoice/' . $posSale->id . '/print_without_logo') }}" target="_blank" class="btn btn-info btn-minier btn-sm detail-btn pull-left">Print Without Logo</a>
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
