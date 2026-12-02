@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Van stock request</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     <div class="row">
                    <div class="col-6 col-md-6 col-sm-6 col-xs-12" >
                             
                    </div>
                    <div class="col-6 col-md-6 col-sm-6 col-xs-12 text-right">
                        <a href="{{ url('vanstock-request-report/' . $vansale->id . '/print') }}" target="_blank" class="btn btn-outline-danger btn-sm">Print</a>
                    </div>
                </div>
                    
@if($message = Session::get('success'))
<div class="alert alert-sucess">
  <p>{{$message}}</p>
</div>
@endif

@php
    $statusBadges = [
        0 => '<label class="badge badge-danger">Canceled</label>',
        1 => '<label class="badge badge-warning">Pending</label>',
        2 => '<label class="badge badge-info">Approved</label>',
    ];
    $statusBadge = $statusBadges[$vansale->status] ?? '<label class="badge badge-success">Confirm</label>';
@endphp

<div style="display:flex; flex-wrap:wrap; gap:16px; margin-bottom:20px;">
    <div class="card card-body py-2" style="flex:1; min-width:180px;">
        <small class="text-muted d-block">Request No</small>
        <h5 class="mb-0">{{ $vansale->invoice_no }}</h5>
    </div>
    <div class="card card-body py-2" style="flex:1; min-width:180px;">
        <small class="text-muted d-block">Date</small>
        <h5 class="mb-0">{{ sys_date($vansale->in_date) }}</h5>
    </div>
    <div class="card card-body py-2" style="flex:1; min-width:180px;">
        <small class="text-muted d-block">Van</small>
        <h5 class="mb-0">@foreach($vansale->van as $van_detail){{ $van_detail->name }}@endforeach</h5>
    </div>
    <div class="card card-body py-2" style="flex:1; min-width:180px;">
        <small class="text-muted d-block">Requested By</small>
        <h5 class="mb-0">@foreach($vansale->user as $user){{ $user->name }}@endforeach</h5>
    </div>
    <div class="card card-body py-2" style="flex:1; min-width:180px;">
        <small class="text-muted d-block">Status</small>
        <h5 class="mb-0">{!! $statusBadge !!}</h5>
    </div>
</div>

                  <p class="card-description">
                
                  </p>
                  <div class="table-responsive">
                    <table class="table table-hover" id="value-table">
                      <thead>
                        <tr>
                          <th>NO</th>
                          
                          <th>Product</th>
                           <th>Unit</th>
                          <th class="text-right">Qty</th>
                          <th class="text-right">Approved Qty</th>

                        </tr>
                      </thead>
                      <tbody>
                      @if($vansale)
                        @foreach($vansale->detail as $key=>$van)
                        <tr id="{{$van->id}}">
                        <td>{{1+$key}}</td>
                       
                            <td class="name">{{$van->product_name}} </td>
                            <td class="name"> {{ $van->unitMaster->name ?? '' }} </td>
                            <td class="name text-right"> {{$van->quantity}} </td>
                            <td class="name text-right"> {{$van->approved_quantity}} </td>
                      </tr>
                        @endforeach
                        @else
                        <tr><td colspan="5">Sorry, No Records found!</td></tr>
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
    $('#value-table').DataTable({
        paging: false,
        searching: false
    });
} );
</script>
@endsection


     
