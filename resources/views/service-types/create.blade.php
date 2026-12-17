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
      <div class="mz-hero"><div><h1>New expense type</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('expense-type.index')])</div></div>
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
              <form action="{{ route('expense-type.store') }}" method="post">
                          {{csrf_field()}}
                           <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                    <div class="row">
                        
                      <div class="col-md-12">


<div class="col-md-12">
  <div class="form-group row">
    <label class="col-sm-2 col-form-label required">Name</label>
    <div class="col-sm-9">
      <input type="text" class="form-control" placeholder="Expense type name" name="name" required value="{{ old('name') }}" />
    </div>
  </div>
</div>

<div class="col-md-12">
  <div class="form-group row">
    <label class="col-sm-2 col-form-label required">Unit</label>
    <div class="col-sm-9">
      <select class="form-control form-control-lg gl-select" id="base_unit_id" name="base_unit_id" required>
        <option value="">Select</option> 
        @foreach($unit as $uni)
          <option value="{{ $uni->id }}">{{ $uni->name }}</option>
        @endforeach
      </select>
    </div>
  </div>
</div>

<div class="col-md-12">
  <div class="form-group row">
    <label class="col-sm-2 col-form-label required">Tax</label>
    <div class="col-sm-9">
      <select class="form-control form-control-lg gl-select" id="tax_id" name="tax_id" required>
        @foreach($tax as $tx)
          <option value="{{ $tx->id }}">{{ $tx->name }}</option>
        @endforeach
        {{-- (2026-12-17) No VAT: the company's 0% tax is made on save when it has none --}}
        @if(!$tax->contains(fn ($x) => (float) $x->percentage == 0))<option value="novat">No VAT (0%)</option>@endif
      </select>
    </div>
  </div>
</div>



<div class="col-md-12">
  <div class="form-group row">
    <label class="col-sm-2 col-form-label required">Expense GL</label>
    <div class="col-sm-9">
      <select class="form-control form-control-lg gl-select" id="expense_gl_id" name="expense_gl_id" required>
        <option value="" disabled selected>Select</option>
        @foreach($expenseAccounts as $account)
          <option value="{{ $account->id }}">{{ $account->Code }} - {{ $account->name }}</option>
        @endforeach
      </select>
    </div>
  </div>
</div>

                      </div>

              {{-- Expense Type --}}
              <div class="col-md-12">
                <div class="form-group row">
                  <label class="col-sm-2 col-form-label required">Expense Type</label>
                  <div class="col-sm-9">
                    <select class="form-control" name="expense_type" id="expense_type" required>
                      <option value="">Select Type</option>
                      <option value="Employee">Employee</option>
                      <option value="General">General</option>
                    </select>
                  </div>
                </div>
              </div>

              {{-- Deduction Code (only visible when expense_type is Employee) --}}
              <div class="col-md-12" id="deduction_code_field" style="display: none;">
                <div class="form-group row">
                  <label class="col-sm-2 col-form-label">Deduction Code</label>
                  <div class="col-sm-9">
                    <select class="form-control form-control-lg gl-select" id="deduction_code" name="deduction_code">
                      <option value="">Select Deduction Code</option>
                      @foreach($deductionCodes as $deduction)
                        <option value="{{ $deduction->id }}">{{ $deduction->name }}</option>
                      @endforeach
                    </select>
                  </div>
                </div>
              </div>
            </div>{{-- (2026-11-16) closes the field row (was left open) --}}

                <div class="submitbutton">
                    <button type="submit" class="btn btn-primary mb-2 submit">Submit<i class="fas fa-save"></i></button>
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
        width: '100%',        
        placeholder: 'Select',
        allowClear: true       
    });

    // Show/hide deduction code field based on expense type
    $('#expense_type').change(function() {
        if ($(this).val() === 'Employee') {
            $('#deduction_code_field').show();
            $('#deduction_code').prop('required', true);
        } else {
            $('#deduction_code_field').hide();
            $('#deduction_code').prop('required', false);
            $('#deduction_code').val('').trigger('change');
        }
    });

    // Trigger change on page load in case there's a previously selected value
    $('#expense_type').trigger('change');
});
</script>
@endsection