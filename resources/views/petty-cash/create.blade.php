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
      <div class="mz-hero"><div><h1>New petty cash</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('petty-cash.index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
           
                  
                        
                    
                    <div class="row">
                    <br>
                   </div>
                
                  <div class="col-xl-12 col-md-12 col-sm-12 col-12">
           
{{-- Success message --}}
@if (session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
@endif

{{-- Error message --}}
@if (session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        {{ session('error') }}
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
@endif

{{-- Validation errors --}}
@if ($errors->any())
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
@endif


          
        </div>
                  <form class="form-sample"  action="{{ route('petty-cash.store') }}" method="post" enctype="multipart/form-data"  >
                          {{csrf_field()}}
                                                        <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

                    <div class="row">
                        
                      <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required"> Date</label>
                          <div class="col-sm-9">
                            <input type="date" class="form-control"  name="in_date"  required="true" value="{{old('in_date')}}" />
                          </div>
                        </div>
                      </div>

                        <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required">Bank </label>
                          <div class="col-sm-9">
                          <select class="form-control form-control-lg" id="bank_id" name="bank_id">
                          @foreach($bankMaster as $bank)
                      <option value="{{$bank->id}}">{{$bank->bank_name}}</option>
                   @endforeach
                       </select>
                          </div>
                        </div>
                      </div>

                    <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required">Sales Executive</label>
                          <div class="col-sm-9">
                          <select class="form-control form-control-lg" id="salesman_id" name="salesman_id">
                          @foreach($customer as $customer)
                      <option value="{{$customer->id}}">{{$customer->name}}</option>
                   @endforeach
                       </select>
                          </div>
                        </div>
                      </div>
                           

                      <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required">Description </label>
                          <div class="col-sm-9">
                          <textarea class="form-control" name="w3review" rows="4" cols="50"> </textarea>
                          </div>
                        </div>
                      </div>
             
          
                      <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required"> Amount</label>
                          <div class="col-sm-9">
                            <input type="number" class="form-control" placeholder="amount" id="amount" name="amount" required="true" step="any"  value="{{old('amount')}}"  />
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

</script>
@endsection