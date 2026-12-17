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
      <div class="mz-hero"><div><h1>Edit expense type</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('expense-type.index')])</div></div>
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
          {{-- (2026-12-17) the save's own messages: a refused save (e.g. the Expense GL lock) came back to this page
               with no message, so it looked as if the new tax was not kept --}}
          @if (session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
          @if (session('info'))<div class="alert alert-info">{{ session('info') }}</div>@endif
          
        </div>
        <form action="{{ route('expense-type.update', $serviceType->id) }}" method="post">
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
                          <label class="col-sm-2 col-form-label required">Tax </label>
                          <div class="col-sm-9">
                     <select class="form-control form-control-lg gl-select" id="tax_id" name="tax_id" required>
                          @foreach($tax as $tx)
                           <option value="{{ $tx->id }}" {{ $tx->id == $serviceType->tax_id ? 'selected' : '' }}>
          {{ $tx->name }}
        </option>
                   @endforeach
                   {{-- (2026-12-17) No VAT: the company's 0% tax is made on save when it has none --}}
                   @if(!$tax->contains(fn ($x) => (float) $x->percentage == 0))<option value="novat">No VAT (0%)</option>@endif
                       </select>
                          </div>
                        </div>
                      </div>

                      <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required">Expense Gl </label>
                          <div class="col-sm-9">
                        {{-- (2026-12-17) the current GL is always an option (it can be an account no longer in the Expense list;
                             it showed NULL, the save then counted as a GL change and the lock refused it), and once the
                             type has postings the GL is fixed here and sent as it is --}}
                        @php $curGl = $serviceType->expense_gl_id ? \App\Models\AccountHead::find($serviceType->expense_gl_id) : null; @endphp
                        @if(!empty($glLocked))
                          <input type="hidden" name="expense_gl_id" value="{{ $serviceType->expense_gl_id }}">
                          <small class="text-muted d-block mb-1">{{ $glLockMessage }}</small>
                        @endif
                        <select class="form-control form-control-lg gl-select" id="expense_gl_id" {{ !empty($glLocked) ? 'disabled' : 'name=expense_gl_id' }}>
                          <option value="0" {{ empty($serviceType->expense_gl_id) || $serviceType->expense_gl_id == 0 ? 'selected' : '' }}>NULL</option>
    @if($curGl && !$expenseAccounts->contains('id', $curGl->id))
        <option value="{{ $curGl->id }}" selected>{{ $curGl->Code }} - {{ $curGl->name }}</option>
    @endif

    {{-- Account options --}}
    @foreach($expenseAccounts as $account)
        <option value="{{ $account->id }}" {{ $account->id == $serviceType->expense_gl_id ? 'selected' : '' }}>
            {{ $account->Code }} - {{ $account->name }}
        </option>
    @endforeach
                       </select>
                          </div>
                        </div>
                      </div>

                      <!-- <div class="col-md-12">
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
                      </div> -->

              {{-- Expense Type --}}
              <div class="col-md-12">
                <div class="form-group row">
                  <label class="col-sm-2 col-form-label required">Expense Type</label>
                  <div class="col-sm-9">
                    <select class="form-control" name="expense_type" id="expense_type" required>
                      <option value="Employee" {{ $serviceType->expense_type == 'Employee' ? 'selected' : '' }}>Employee</option>
                      <option value="General" {{ $serviceType->expense_type == 'General' ? 'selected' : '' }}>General</option>
                    </select>
                  </div>
                </div>
              </div>

              {{-- Deduction Code (only visible when expense_type is Employee) --}}
              <div class="col-md-12" id="deduction_code_field" style="display: {{ $serviceType->expense_type == 'Employee' ? 'block' : 'none' }};">
                <div class="form-group row">
                  <label class="col-sm-2 col-form-label">Deduction Code</label>
                  <div class="col-sm-9">
                    <select class="form-control form-control-lg gl-select" id="deduction_code" name="deduction_code">
                      <option value="">Select Deduction Code</option>
                      @foreach($deductionCodes as $deduction)
                        <option value="{{ $deduction->id }}" {{ $deduction->id == $serviceType->deduction_code ? 'selected' : '' }}>
                          {{ $deduction->name }}
                        </option>
                      @endforeach
                    </select>
                  </div>
                </div>
              </div>

                      </div>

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