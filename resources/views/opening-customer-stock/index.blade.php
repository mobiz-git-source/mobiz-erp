@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Opening customer stock</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('opening-customer-stock.create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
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
                          <th>No</th>
                          <th>Date</th>
                          <th>Customer</th>
                          <th>Product</th>
                          <th>Unit</th>
                          <th>Qty</th>
                          <th>Deposit</th>
                          <th>Serial Number</th>
                          <th>Status</th>
                        </tr>
                      </thead>
                      <tbody>
                      @if(count($invoice))
                        @foreach($invoice as $key=>$pay)
                        <tr id="">
                            <td>{{1+$key}}</td>
                            <td class="name">{{$pay->date}}</td>
                            <td class="name"> @foreach($pay->customer as $cust){{$cust->name}} @endforeach</td>
                            <td class="name"> @foreach($pay->product as $pro){{$pro->name}} @endforeach</td>
                            <td class="name"> @foreach($pay->unit as $uni){{$uni->name}} @endforeach</td>
                            <td class="name">{{$pay->stock}}</td>
                            <td class="name">{{$pay->deposit_amount}}</td>
                            <td class="name">{{$pay->product_serial}}</td>
                            <td class="name">{{$pay->status}}</td>
                     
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
@endsection
