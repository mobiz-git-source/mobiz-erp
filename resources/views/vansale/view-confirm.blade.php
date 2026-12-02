@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')




<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>View & Confirm</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     
                    
@if($message = Session::get('success'))
<div class="alert alert-sucess">
  <p>{{$message}}</p>
</div>
@endif
<div class="row">
                        
                        <div class="col-md-4">
                          <div class="form-group row">
                            <label class="col-sm-4 col-form-label"> {{$vansale->invoice_no}}</label>
                          </div>
                        </div>
                        <div class="col-md-4">
                          <div class="form-group row">
              
                            <label class="col-sm-4 col-form-label"> @foreach($vansale->van as $van_detail) {{$van_detail->name}}  @endforeach</label>
                          </div>
                        </div>
                        <div class="col-md-4">
                          <div class="form-group row">
                        
                           
                            <label class="col-sm-4 col-form-label"> @foreach($vansale->user as $user) {{$user->name}}  @endforeach</label>
                          
                            
                          </div>
                        </div>
</div>

<form class="form-sample" action="{{ route('pending-sales.update') }}" method="post" enctype="multipart/form-data">
    {{ csrf_field() }}
    <input type="hidden" name="vanpanding_sale_id" value="{{ $vansale->id }}">

    <p class="card-description"></p>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>NO</th>
                    <th>Product</th>
                    <th>Unit</th>
                    <th>Qty</th>
                </tr>
            </thead>
            <tbody>
                @if($vansale)
                    @foreach($detail as $key => $van)
                        <tr id="{{ $van->id }}">
                            <td>{{ 1 + $key }}</td>
                            <input type="hidden" class="form-control" name="van_pending_sale_detail_id[]" value="{{ $van->id }}" />
                            <td class="name">@foreach($van->product as $pro){{ $pro->name }}@endforeach</td>
                            <td class="name">@foreach($van->units as $uni){{ $uni->name }}@endforeach</td>
                            <td class="name">{{ $van->quantity }}</td>
                            <td class="name"><input type="text" class="form-control" name="approved_qty[]" value="{{ $van->quantity }}" width="50%" /></td>
                        </tr>
                    @endforeach
                @else
                    <tr><td colspan="2">Sorry, No Records found!</td></tr>
                @endif
            </tbody>
        </table>
    </div>
    <div class="submitbutton">
        <button type="submit" class="btn btn-primary mb-2 submit">Submit <i class="fas fa-save"></i></button>
    </div>
</form>
                    
                    
        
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


     

