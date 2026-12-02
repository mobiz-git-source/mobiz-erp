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
      <div class="mz-hero"><div><h1>Edit revenue type</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('service-type.index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
           
                  
                        
                    
                    <div class="row">
                    <br>
                   </div>
                
                  <div class="col-xl-12 col-md-12 col-sm-12 col-12">
           
          @if ($errors->any())
          <div class="alert alert-danger">
            <ul>
              @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div><br />
          @endif
          
        </div>
        <form action="{{ route('service-type.update', $serviceType->id) }}" method="post">
          {{csrf_field()}}
          
        @method('PUT')
       <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                    <div class="row">
                        
                      

                          <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required">Name</label>
                          <div class="col-sm-9">
                            <input type="text" class="form-control"  name="name" value="{{$serviceType->name}}"  required  />
                          </div>
                        </div>
                      </div>

                       <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required">Unit </label>
                          <div class="col-sm-9">
                     <select class="form-control form-control-lg gl-select" id="base_unit_id" name="base_unit_id" required>
                           <option value="">-- Null --</option> 
                     @foreach($unit as $uni)
                            <option value="{{ $uni->id }}" {{ $uni->id == $serviceType->base_unit_id ? 'selected' : '' }}>
          {{ $uni->name }}
        </option>
                     
                   @endforeach
                       </select>
                          </div>
                        </div>
                      </div>

                         <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label ">Tax </label>
                          <div class="col-sm-9">
                     <select class="form-control form-control-lg gl-select" id="tax_id" name="tax_id" >
                      <option value="0">Select </option> 
                          @foreach($tax as $tx)
                           <option value="{{ $tx->id }}" {{ $tx->id == $serviceType->tax_id ? 'selected' : '' }}>
          {{ $tx->name }}
        </option> 
                    
                   @endforeach
                       </select>
                          </div>
                        </div>
                      </div>

                 

                      
                      <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required">Revenue Gl </label>
                          <div class="col-sm-9">
                        <select class="form-control form-control-lg gl-select" id="revenue_gl_id" name="revenue_gl_id">
                          <option value="0" {{ empty($serviceType->revenue_gl_id) || $serviceType->gl_id == 0 ? 'selected' : '' }}>NULL</option>

    {{-- Account options --}}
    @foreach($revenueAccounts as $account)
        <option value="{{ $account->id }}" {{ $account->id == $serviceType->revenue_gl_id ? 'selected' : '' }}>
            {{ $account->Code }} - {{ $account->name }}
        </option>
    @endforeach
                       </select>
                          </div>
                        </div>
                      </div>

     

                      </div>

                
                <div class="submitbutton">
                    <button type="submit" class="btn btn-primary mb-2 submit">Submit<i class="fas fa-save"></i>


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
$(function () {
    $('.gl-select').select2({
        width: '100%',          // keeps Bootstrap styling
        placeholder: 'Select …', // optional
        allowClear: true        // shows an “x” to clear
    });
});
</script>
@endsection