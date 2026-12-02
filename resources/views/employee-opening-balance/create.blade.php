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
      <div class="mz-hero"><div><h1>New employee opening balance</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('employee-opening-balance.index')])</div></div>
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

                  <form class="form-sample"  action="{{ route('employee-opening-balance.store') }}" method="post" enctype="multipart/form-data"  >
                          {{csrf_field()}}
                              <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

                    <div class="row">
                        
                      <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required"> Date</label>
                          <div class="col-sm-9">
                            <input type="date" class="form-control"  name="invoice_date"  required="true" min="1900-01-01" max="{{ date('Y-m-d') }}" value="{{old('invoice_date')}}" />
                          </div>
                        </div>
                      </div>

                    <div class="col-md-12" id="customerSection">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required">Employee </label>
                          <div class="col-sm-9">
                          <select class="form-control form-control-lg searchable-dropdown" id="employee_id" name="employee_id">
                          @foreach($employees as $employee)
                      <option value="{{$employee->id}}">{{$employee->name}}</option>
                   @endforeach
                       </select>
                          </div>
                        </div>
                      </div>

        
                           
                      <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required">Invoice Number</label>
                          <div class="col-sm-9">
                            <input type="text" class="form-control" placeholder="Invoice Number" id="invoice_no" name="invoice_no" required="true"   value="{{old('invoice_no')}}"  />
                          </div>
                        </div>
                      </div>      

                   
                             <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required"> Balance Amount</label>
                          <div class="col-sm-9">
                            <input type="number" class="form-control" placeholder="balance_amount" id="balance_amount" name="balance_amount" required="true" step="any"  value="{{old('balance_amount')}}"  />
                          </div>
                        </div>
                      </div>
                   
                              <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required">Narration</label>
                          <div class="col-sm-9">
                            <input type="text" class="form-control" placeholder="Narration" id="narration" name="narration" required="true"   value="{{old('narration')}}"  />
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
<!-- Include Select2 CSS -->

<!-- Include Select2 JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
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
<script>
    $(document).ready(function() {
        $('.searchable-dropdown').select2({
            placeholder: "Select a customer",
            allowClear: true
        });
    });
</script>
<script>
  $(document).ready(function () {
    $('#invoice_type').on('change', function () {
      var selected = $(this).val();
      if (selected === 'Sales') {
        $('#customerSection').show();
        $('#supplierSection').hide();
      } else {
        $('#customerSection').hide();
        $('#supplierSection').show();
      }
    }).trigger('change'); // Trigger on load
  });
</script>

@endsection