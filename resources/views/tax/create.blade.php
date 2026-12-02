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
      <div class="mz-hero"><div><h1>New Tax</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('tax.index')])</div></div>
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
                  <form class="form-sample"  action="{{ route('tax.store') }}" method="post" enctype="multipart/form-data"  >
                          {{csrf_field()}}
                           <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                    <div class="row">
                        
                      <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required">Tax Name</label>
                          <div class="col-sm-9">
                            <input type="text" class="form-control" placeholder="Tax Name" name="name"  required="true" value="{{old('name')}}" />
                          </div>
                        </div>
                      </div>
                      <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required">Percentage</label>
                          <div class="col-sm-9">
                            <input type="number" class="form-control" placeholder="0.00" name="percentage"  required="true" step="any" value="{{old('percentage')}}" />
                          </div>
                        </div>
                      </div>
       

                      <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required">Receivable Gl  </label>
                          <div class="col-sm-9">
                        <select class="form-control select2 form-control-lg" id="receivable_gl" name="receivable_gl">
                          <option value=""></option> 
                          @foreach($accountHeadReceivable as $receivable)
                      <option value="{{$receivable->id}}">{{$receivable->Code}}-{{$receivable->name}}</option>
                   @endforeach
                       </select>
                          </div>
                        </div>
                      </div>


                      <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required">Payble Gl  </label>
                          <div class="col-sm-9">
                        <select class="form-control select2 form-control-lg" id="payable_gl" name="payable_gl">
                          <option value=""></option> 
                          @foreach($accountHeadPayble as $payble)
                      <option value="{{$payble->id}}">{{$payble->Code}}-{{$payble->name}}</option>
                   @endforeach
                       </select>
                          </div>
                        </div>
                      </div>

                      <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label"> Description</label>
                          <div class="col-sm-9">
                            <textarea class="form-control" name="description"></textarea>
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
    $(document).ready(function () {
        $('.select2').select2({
            width: '100%',
            placeholder: "Select an option",
            allowClear: true
        });
    });
</script>
@endsection