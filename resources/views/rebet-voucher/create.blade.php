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
      <div class="mz-hero"><div><h1>New rebate voucher</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('rebet-voucher.index')])</div></div>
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
                  <form class="form-sample"  action="{{ route('rebet-voucher.store') }}" method="post" enctype="multipart/form-data"  >
                          {{csrf_field()}}
                                    <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">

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
                          <label class="col-sm-2 col-form-label required">Customer Group </label>
                          <div class="col-sm-9">
                          <select class="form-control form-control-lg select2" id="customer_id" name="customer_id">
                          @foreach($customer as $customer)
                      <option value="{{$customer->id}}">{{$customer->name}}</option>
                   @endforeach
                       </select>
                          </div>
                        </div>
                      </div>

                           

                      <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required">Narration </label>
                          <div class="col-sm-9">
                          <textarea class="form-control" name="description" rows="4" cols="50"> </textarea>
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
                             <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required"> Vat</label>
                          <div class="col-sm-9">
                            <input type="number" class="form-control" placeholder="Vat" id="vat_amount" name="vat_amount" required="true" step="any"  value="{{old('vat_amount')}}"  />
                          </div>
                        </div>
                      </div>
                      <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required"> Total Amount</label>
                          <div class="col-sm-9">
                            <input type="text" class="form-control" placeholder="Vat" id="total_amount" name="total_amount" required="true"  value="{{old('total_amount')}}"  readonly  />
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
    document.addEventListener('DOMContentLoaded', function() {
        const amountInput = document.getElementById('amount');
        const vatInput = document.getElementById('vat_amount');
        const totalAmountInput = document.getElementById('total_amount');

        function updateTotalAmount() {
            const amount = parseFloat(amountInput.value) || 0;
            const vat = parseFloat(vatInput.value) || 0;
            const total = amount + vat;
            totalAmountInput.value = total.toFixed(2);
        }

        amountInput.addEventListener('input', updateTotalAmount);
        vatInput.addEventListener('input', updateTotalAmount);
    });
</script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function() {
        $('select[name="customer_id"]').select2({
            placeholder: 'Select a product',
            allowClear: true
        });
    });
</script>
@endsection