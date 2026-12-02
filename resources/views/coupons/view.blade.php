@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Coupon</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('coupons.index')])</div></div>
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
                          <th>Serial No</th>
                          <th>Barcode</th>
                          <th>Type</th>
                          <th>Status</th>
                        
                        </tr>
                      </thead>
                      <tbody>
                      @if(count($coupons))
                        @foreach($coupons as $key=>$coupon)
                        <tr id="{{$coupon->id}}">
                            <td>{{1+$key}}  </td>
                            <td class="name">{{$coupon->serial_no}}</td>
                            <td class="name">{{$coupon->barcode}}</td>
                            <td class="name">{{$coupon->coupen_type}}</td>
                            <td class="name">
                            @if($coupon->status == 'Available')
                        <span class="badge badge-success">Available</span>
                    @elseif($coupon->status == 'Redeemed')
                        <span class="badge badge-danger">Redeemed</span>
                    @else
                        <span class="badge badge-secondary">{{ $coupon->status }}</span>
                    @endif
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
@endsection
