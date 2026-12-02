

@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
  .required:after {
    content:" *";
    color: red;
  }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Van transfer request</h1></div><div class="mz-right"></div></div>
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
                            <label class="col-sm-4 col-form-label"> {{$vanrequst->invoice_no}}</label>
                          </div>
                        </div>
                        <div class="col-md-4">
                          <div class="form-group row">
              
                            <label class="col-sm-4 col-form-label"> @foreach($vanrequst->van as $van_detail) {{$van_detail->name}}  @endforeach</label>
                          </div>
                        </div>
                        <div class="col-md-4">
                          <div class="form-group row">
                        
                           
                            <label class="col-sm-4 col-form-label"> @foreach($vanrequst->user as $user) {{$user->name}}  @endforeach</label>
                          
                            
                          </div>
                        </div>
</div>
<form class="form-sample"  action="{{ route('van-transfar.update') }}" method="post" enctype="multipart/form-data"  >
                          {{csrf_field()}}
                   <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                 <input type="hidden" name="vanrequst_id" value="{{$vanrequst->id}}">
                  <p class="card-description">
                
                  </p>
                  <div class="table-responsive">
                    <table class="table table-hover" width="100%">
                      <thead>
                        <tr>
                          <th width="5%">NO</th>
                          <th width="55%">Product</th>
                          <th width="15%">Unit</th>
                          <th width="10%">Qty</th>
                        
                        </tr>
                      </thead>
                      <tbody>
                      @if($vanrequst)
                        @foreach($vanrequst->detail as $key=>$van)
                        <tr id="{{$van->id}}">
                        <td>{{1+$key}}</td>
                        <input type="hidden" class="form-control"  name="van_stock_detail_id[]" value="{{$van->id}}" />
                            <td class="name">{{$van->product_name}} </td>
                            <td class="name"> {{$van->unit}} </td>
                            <td class="name"> {{$van->quantity}} </td>
                      </tr>
                        @endforeach
                        @else
                        <tr><td colspan="2">Sorry, No Records found!</td></tr>
                        @endif
                      </tbody>
                    </table>
                  </div>
                  <div class="submitbutton">
                    <button type="submit" class="btn btn-primary mb-2 submit">Approve<i class="fas fa-save"></i>


</button>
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


     

