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
      <div class="mz-hero"><div><h1>Update Tax</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('tax.index')])</div></div>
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
                  <form class="form-sample"  action="{{ route('tax.update',$tax->id) }}" method="post" enctype="multipart/form-data"  >
                          {{csrf_field()}}
                          @method('PUT')
                           <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                    <div class="row">
                        
                      <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required">Tax Name</label>
                          <div class="col-sm-9">
                            <input type="text" class="form-control" placeholder="Tax Name" name="name" value="{{$tax->name}}"  required  />
                          </div>
                        </div>
                      </div>
         
              
                      <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required">Percentage</label>
                          <div class="col-sm-9">
                            <input type="number" class="form-control" placeholder="0.00" name="percentage"  required="true" step="any" value="{{$tax->percentage}}"/>
                          </div>
                        </div>
                      </div>
       
                      <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required">Receivable Gl  </label>
                          <div class="col-sm-9">
                        <select class="form-control select2 form-control-lg" id="receivable_gl" name="receivable_gl">
                        <option value="0" {{ empty($tax->receivable_gl) || $tax->receivable_gl == 0 ? 'selected' : '' }}>NULL</option>
                          @foreach($accountHeadReceivable as $receivable)
                          @if($receivable->id==$tax->receivable_gl)
                      <option selected value="{{$receivable->id}}">{{$receivable->Code}}-{{$receivable->name}}</option>
                      @else
                      <option value="{{$receivable->id}}">{{$receivable->Code}}-{{$receivable->name}}</option>
                      @endif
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
                           <option value="0" {{ empty($tax->payable_gl) || $tax->payable_gl == 0 ? 'selected' : '' }}>NULL</option>
                          @foreach($accountHeadPayble as $payble)
                          @if($payble->id==$tax->payable_gl)
                      <option selected value="{{$receivable->id}}">{{$payble->Code}}-{{$payble->name}}</option>
                      @else
                      <option value="{{$payble->id}}">{{$payble->Code}}-{{$payble->name}}</option>
                      @endif
                      @endforeach
                       </select>
                          </div>
                        </div>
                      </div>  
<div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required">Is Default</label>
                          <div class="col-sm-9">
                            <select class="form-control form-control-lg" id="is_default" name="is_default" required>
                              <option value="1" {{ (old('is_default', $tax->is_default) == '1') ? 'selected' : '' }}>Yes</option>
                              <option value="0"  {{ (old('is_default', $tax->is_default) == '0')  ? 'selected' : '' }}>No</option>
                            </select>
                          </div>
                        </div>
                      </div>
                      <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label"> Description</label>
                          <div class="col-sm-9">
                            <textarea class="form-control" name="description">{{$tax->description}}</textarea>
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