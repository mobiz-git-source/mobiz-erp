@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
  .required:after {
    content: " *";
    color: red;
  }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Edit asset type</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('asset-type.index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">

          

          <div class="row mt-3"></div>

          <div class="col-xl-12 col-md-12 col-sm-12 col-12">
            @if ($errors->any())
              <div class="alert alert-danger">
                <ul>
                  @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                  @endforeach
                </ul>
              </div>
            @endif
          </div>

          <form action="{{ route('asset-type.update', $assetType->id) }}" method="post" id="assetTypeForm">
            {{ csrf_field() }}
            @method('PUT')
<input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
            {{-- (2026-12-17) once the type has postings its GLs and kind are fixed (the server refuses a change too) --}}
            @php $lk = !empty($glLocked); @endphp
            @if($lk)
              <div class="alert alert-warning py-2"><i class="mdi mdi-lock-outline"></i> {{ $glLockMessage }} Name, unit and tax can still change.</div>
              <input type="hidden" name="assetAccounts_gl_id" value="{{ $assetType->assetAccounts_gl_id }}">
              <input type="hidden" name="accrual_gl_id" value="{{ $assetType->accrual_gl_id }}">
              <input type="hidden" name="asset_type" value="{{ $assetType->asset_type }}">
            @endif
            <div class="row">

              {{-- Name --}}
              <div class="col-md-12">
                <div class="form-group row">
                  <label class="col-sm-2 col-form-label required">Name</label>
                  <div class="col-sm-9">
                    <input type="text" class="form-control" name="name" value="{{ $assetType->name }}" required />
                  </div>
                </div>
              </div>

              {{-- Unit --}}
              <div class="col-md-12">
                <div class="form-group row">
                  <label class="col-sm-2 col-form-label required">Unit</label>
                  <div class="col-sm-9">
                    <select class="form-control form-control-lg gl-select" id="base_unit_id" name="base_unit_id" required>
                      @foreach($unit as $uni)
                        <option value="{{ $uni->id }}" {{ $uni->id == $assetType->base_unit_id ? 'selected' : '' }}>
                          {{ $uni->name }}
                        </option>
                      @endforeach
                    </select>
                  </div>
                </div>
              </div>

              {{-- Tax --}}
              <div class="col-md-12">
                <div class="form-group row">
                  <label class="col-sm-2 col-form-label required">Tax</label>
                  <div class="col-sm-9">
                    <select class="form-control form-control-lg gl-select" id="tax_id" name="tax_id" required>
                      @foreach($tax as $tx)
                        <option value="{{ $tx->id }}" {{ $tx->id == $assetType->tax_id ? 'selected' : '' }}>
                          {{ $tx->name }}
                        </option>
                      @endforeach
                      @if(!$tax->contains(fn ($x) => (float) $x->percentage == 0))<option value="novat">No VAT (0%)</option>@endif
                    </select>
                  </div>
                </div>
              </div>

              {{-- Asset GL --}}
              <div class="col-md-12">
                <div class="form-group row">
                  <label class="col-sm-2 col-form-label required">Asset GL</label>
                  <div class="col-sm-9">
                    <select class="form-control form-control-lg gl-select" id="assetAccounts_gl_id" {{ $lk ? 'disabled' : 'name=assetAccounts_gl_id required' }}>
                      <option value="">Select</option>
                      @foreach($assetAccounts as $account)
                        <option value="{{ $account->id }}" {{ $account->id == $assetType->assetAccounts_gl_id ? 'selected' : '' }}>
                          {{ $account->Code }} - {{ $account->name }}
                        </option>
                      @endforeach
                    </select>
                  </div>
                </div>
              </div>
   {{-- Asset Type --}}
              <div class="col-md-12">
                <div class="form-group row">
                  <label class="col-sm-2 col-form-label required">Asset Type</label>
                  <div class="col-sm-9">
                    <select class="form-control" id="asset_type" {{ $lk ? 'disabled' : 'name=asset_type required' }}>
                      <option value="Current" {{ $assetType->asset_type == 'Current' ? 'selected' : '' }}>Current</option>
                      <option value="Non Current" {{ $assetType->asset_type == 'Non Current' ? 'selected' : '' }}>Non Current</option>
                      <option value="Employee" {{ $assetType->asset_type == 'Employee' ? 'selected' : '' }}>Employee</option>
                      <option value="General" {{ $assetType->asset_type == 'General' ? 'selected' : '' }}>General</option>
                    </select>
                  </div>
                </div>
              </div>
              {{-- Accrual GL --}}
              <div class="col-md-12">
                <div class="form-group row">
                  <label class="col-sm-2 col-form-label required" id="accrualLabel">Expense GL</label>
                  <div class="col-sm-9">
                    <select class="form-control form-control-lg gl-select" id="accrual_gl_id" {{ $lk ? 'disabled' : 'name=accrual_gl_id required' }}>
                      <option value="">Select</option>
                      @foreach($accrualAccounts as $acc)
                        <option value="{{ $acc->id }}" {{ $acc->id == $assetType->accrual_gl_id ? 'selected' : '' }}>
                          {{ $acc->Code }} - {{ $acc->name }}
                        </option>
                      @endforeach
                    </select>
                  </div>
                </div>
              </div>
                <div class="col-md-12">
                <div class="form-group row">
                  <label class="col-sm-2 col-form-label required" id="accrualLabel">Revenue GL</label>
                  <div class="col-sm-9">
                    <select class="form-control form-control-lg gl-select select2" id="revenue_gl_id" name="revenue_gl_id">
                          <option value="0" {{ empty($assetType->revenue_gl_id) ? 'selected' : '' }}>NULL</option>

                            {{-- Account options --}}
                            @foreach($revenueAccounts as $account)
                           <option value="{{ $account->id }}" {{ $account->id == $assetType->revenue_gl_id ? 'selected' : '' }}>
                          {{ $account->Code }} - {{ $account->name }}
                          </option>
                            @endforeach
                       </select>
                  </div>
                </div>
              </div>
           
 <div class="col-md-12">
                <div class="form-group row">
                  <label class="col-sm-2 col-form-label " id="liability_gl_id">Liability  GL(Deferred Revenue)</label>
                  <div class="col-sm-9">
                    <select class="form-control form-control-lg gl-select" id="liability_gl_id" name="liability_gl_id" >
                       <option value="0" {{ empty($assetType->liability_gl_id) ? 'selected' : '' }}>NULL</option>
                      <option value="">Select</option>
                     @foreach($liabilityAccounts as $acc)
  <option value="{{ $acc->id }}"
    {{ $acc->id == $assetType->liability_gl_id ? 'selected' : '' }}>
    {{ $acc->Code }} - {{ $acc->name }}
  </option>
@endforeach

                    </select>
                  </div>
                </div>
              </div>
            </div>

            <div class="submitbutton ">
              <button type="submit" class="btn btn-primary mb-2 submit">
                Update <i class="fas fa-save"></i>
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
    width: '100%',
    placeholder: 'Select option',
    allowClear: true
  });

  // Function to toggle Accrual GL required status
  function toggleAccrualRequired() {
    const assetType = $('#asset_type').val();
    const accrualSelect = $('#accrual_gl_id');
    const accrualLabel = $('#accrualLabel');
    
    if (assetType === 'General') {
      // Remove required attribute and asterisk for General asset type
      accrualSelect.removeAttr('required');
      accrualLabel.removeClass('required');
    } else {
      // Add required attribute and asterisk for other asset types
      accrualSelect.attr('required', 'required');
      accrualLabel.addClass('required');
    }
  }

  // Initial check on page load
  toggleAccrualRequired();

  // Check when asset type changes
  $('#asset_type').change(function() {
    toggleAccrualRequired();
  });

  // Form submission validation
  $('#assetTypeForm').submit(function(e) {
    const assetType = $('#asset_type').val();
    const accrualValue = $('#accrual_gl_id').val();
    
    if (assetType !== 'General' && !accrualValue && !$('#accrual_gl_id').prop('disabled')) {
      e.preventDefault();
      alert('Accrual GL is required for selected asset type');
      $('#accrual_gl_id').focus();
      return false;
    }
  });
});
</script>
@endsection