@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Coupons</h1><p>Free-coupon books issued against products</p></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('coupons.create') }}"><i class="mdi mdi-plus"></i> New coupon</a></div></div>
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
                          <th>Product</th>
                          <th>Product Serial</th>
                          <th>Start Serial Code</th>
                          <th>No. of Coupons</th>
                          <th>No. of Free Coupons</th>
                          <th>Status</th>
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody>
                      @if(count($coupons))
                        @foreach($coupons as $key=>$coupon)
                        <tr id="{{$coupon->id}}">
                            <td>{{1+$key}}  </td>
                            <td class="name">@foreach($coupon->product as $cou){{$cou->name}} @endforeach</td>
                            <td class="name">{{$coupon->product_serial}}</td>
            
                            <td class="name">{{$coupon->start_serial}}</td>
                            <td class="name">{{$coupon->no_of_coupons}}</td>
                            <td class="name">{{$coupon->no_of_free_coupons}}</td>
                            <td class="name">
                            @if($coupon->status == 'Available')
                        <span class="badge badge-success">Available</span>
                    @elseif($coupon->status == 'Sold')
                        <span class="badge badge-danger">Sold</span>
                    @else
                        <span class="badge badge-secondary">{{ $coupon->status }}</span>
                    @endif
                             
                            </td>
                            <td><a class="btn btn-minier btn-warning btn-edit" href="{{ url('coupon/' . $coupon->id . '/view') }}">View</a></td>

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
