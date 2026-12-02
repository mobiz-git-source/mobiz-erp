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
      <div class="mz-hero"><div><h1>New payment voucher</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('payment-voucher.index')])</div></div>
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
                  <form class="form-sample"  action="{{ route('payment-voucher.store') }}" method="post" enctype="multipart/form-data"  >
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
                          <label class="col-sm-2 col-form-label required">Customer </label>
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
                          <label class="col-sm-2 col-form-label required">Type </label>
                          <div class="col-sm-9">
                          <select class="form-control form-control-lg select2" id="expense_id" name="expense_id">
                          @foreach($expenseMaster as $expense)
                      <option value="{{$expense->id}}">{{$expense->name}}</option>
                   @endforeach
                       </select>
                          </div>
                        </div>
                      </div>
                           

                      <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required">Description </label>
                          <div class="col-sm-9">
                          <textarea class="form-control" name="description" rows="4" cols="50"> </textarea>
                          </div>
                        </div>
                      </div>
             
          
                      <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required"> Amount</label>
                          <div class="col-sm-9">
<input type="text"
       class="form-control decimal-field"
       placeholder="Amount"
       id="amount"
       name="amount"
       required
       autocomplete="off"
       value="{{ old('amount', number_format(0, $decimalPlaces, '.', '')) }}"
       data-decimals="{{ $decimalPlaces }}" />                          </div>
                        </div>
                      </div>      
                             <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required"> Vat</label>
                          <div class="col-sm-9">
<input type="text"
       class="form-control decimal-field"
       placeholder="Vat"
       id="vat_amount"
       name="vat_amount"
       required
       autocomplete="off"
       value="{{ old('vat_amount', number_format(0, $decimalPlaces, '.', '')) }}"
       data-decimals="{{ $decimalPlaces }}" />                          </div>
                        </div>
                      </div>
                      <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required"> Total Amount</label>
                          <div class="col-sm-9">
<input type="text"
       class="form-control"
       placeholder="Total Amount"
       id="total_amount"
       name="total_amount"
       required
       readonly
       value="{{ old('total_amount', number_format(0, $decimalPlaces, '.', '')) }}" />                          </div>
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
document.addEventListener('DOMContentLoaded', function () {

    const decimalPlaces = parseInt(document.getElementById('amount').dataset.decimals);

    const amountInput = document.getElementById('amount');
    const vatInput = document.getElementById('vat_amount');
    const totalAmountInput = document.getElementById('total_amount');

    // Format value with fixed decimals
    function formatDecimal(value) {

        value = parseFloat(value);

        if (isNaN(value)) {
            value = 0;
        }

        return value.toFixed(decimalPlaces);
    }

    // Validate decimal count
    function validateDecimalInput(input) {

        input.addEventListener('input', function () {

            let value = this.value;

            // Allow only numbers and decimal
            value = value.replace(/[^0-9.]/g, '');

            // Prevent multiple dots
            let parts = value.split('.');

            if (parts.length > 2) {
                value = parts[0] + '.' + parts[1];
            }

            // Restrict decimal length
            if (parts[1] !== undefined) {

                if (parts[1].length > decimalPlaces) {
                    parts[1] = parts[1].substring(0, decimalPlaces);
                }

                value = parts[0] + '.' + parts[1];
            }

            this.value = value;

            updateTotalAmount();
        });

        // Auto format on blur
        input.addEventListener('blur', function () {

            let value = this.value;

            if (value === '' || isNaN(value)) {
                value = 0;
            }

            this.value = formatDecimal(value);

            updateTotalAmount();
        });
    }

    // Calculate total
    function updateTotalAmount() {

        const amount = parseFloat(amountInput.value) || 0;
        const vat = parseFloat(vatInput.value) || 0;

        const total = amount + vat;

        totalAmountInput.value = total.toFixed(decimalPlaces);
    }

    validateDecimalInput(amountInput);
    validateDecimalInput(vatInput);

    // Initial formatting
    amountInput.value = formatDecimal(amountInput.value);
    vatInput.value = formatDecimal(vatInput.value);

    updateTotalAmount();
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