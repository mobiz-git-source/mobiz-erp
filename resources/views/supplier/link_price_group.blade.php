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
      <div class="mz-hero"><div><h1>Link price group to supplier</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('customer.index')])</div></div>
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
        <form action="{{ route('customers.linkPriceGroup') }}" method="POST">
    @csrf
    <input type="hidden" name="customer_id" value="{{ $customer->id }}">
    <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required"> Select Price Group:</label>
                          <div class="col-sm-9">
                          <select name="price_group_id" class="form-control">
        @foreach($priceGroups as $priceGroup)
            <option value="{{ $priceGroup->id }}">{{ $priceGroup->name }}</option>
        @endforeach
    </select>
                          </div>
                        </div>
                      </div>
                      <div class="submitbutton">
                    <button type="submit" class="btn btn-primary mb-2 submit">Link Price Group<i class="fas fa-save"></i>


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
<script src="{{url('front-end/assets/js/jquery-3.3.1.js')}}"></script>
<script type="text/javascript">
         $('#payment_terms').change(function(){
         if($(this).val() == 'CREDIT'){
           
             document.getElementById("credit").style.display = "block";
       
        }
        else{
          document.getElementById("credit").style.display = "none";
          // $('#credit').style.display="none";
       
        }


    });
  </script>
@endsection