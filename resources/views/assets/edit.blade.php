@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); content and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Edit asset</h1></div><div class="mz-right mz-hero-acts"></div></div>
      <div class="skin-plain">
    

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('assets.update') }}" method="POST">
        @csrf
     
<input type="hidden" name="id" value="{{$assets->id}}">
<input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

 <div class="row">
     <div class="form-group col-md-4">
            <label for="name">Code</label>
             <input type="text" name="code" class="form-control" value="{{ old('name', $assets->code) }}">
        </div>
          <div class="form-group col-md-4">
            <label for="name">Asset Name</label>
            <input type="text" name="name" class="form-control" value="{{ old('name', $assets->name) }}" required>
        </div>
  <!-- Description -->
    <div class="form-group col-md-4">
        <label>Description</label>
        <input type="text" name="description" class="form-control" value="{{ old('description', $assets->description) }}">
    </div>

       <!-- Original Value -->
    <div class="form-group col-md-4">
        <label>Purchase Reference</label>
        <input type="text" name="purchase_reference" class="form-control" value="{{ old('purchase_reference', $assets->purchase_reference) }}" >
    </div>
    <!-- Original Value -->
    <div class="form-group col-md-4">
        <label>Original Value</label>
        <input type="text" name="original_value" class="form-control"  value="{{ old('original_value', $assets->original_value) }}" required>
    </div>
          
</div>
             <div class="row">
    <!-- Name -->
    <div class="form-group col-md-4">
        <label>Accumulated Depreciation</label>
        <input type="text" name="accumulated_depreciation" class="form-control" value="{{ old('accumulated_depreciation', $assets->accumulated_depreciation) }}" required>
    </div>

    <!-- Description -->
    <div class="form-group col-md-4">
        <label>Net Book Value</label>
        <input type="text" name="net_book_value" value="{{ old('net_book_value', $assets->net_book_value) }}" class="form-control">
    </div>

    <!-- Original Value -->
    <div class="form-group col-md-4">
        <label>Remaining Life [Months]</label>
        <input type="text" name="remaining_life_cycle" class="form-control" value="{{ old('remaining_life_cycle', $assets->remaining_life_cycle) }}" required>
    </div>
</div>
<div class="row">
                            <!-- Life Cycle - FIXED with proper values -->
                            <div class="form-group col-md-4">
                                <label>Life Cycle</label>
                                <div class="d-flex" style="gap: 5px;">
                                    <input type="text" name="life_cycle_value" class="form-control me-1" required style="width: 50%;" value="{{ old('life_cycle_value', $assets->life_cycle_value) }}">
                                    <select name="life_cycle_type" class="form-control" style="width: 50%;">
                                        <option value="Years" {{ old('life_cycle_type', $assets->life_cycle_type) == 'Years' ? 'selected' : '' }}>Years</option>
                                        <option value="Month" {{ old('life_cycle_type', $assets->life_cycle_type) == 'Month' ? 'selected' : '' }}>Month</option>
                                    </select>
                                </div>
                            </div>


    <!-- Residual Value -->
    <div class="form-group col-md-4">
        <label>Residual Value</label>
        <input type="text" name="residual_value" class="form-control" value="{{ old('residual_value', $assets->residual_value) }}">
    </div>

      <!-- Acquisition Date -->
<div class="form-group col-md-4">
        <label>Acquisition Date</label>
        <input type="date" name="acquisition_date" class="form-control" value="{{ old('acquisition_date', $assets->acquisition_date) }}" >
    </div>
</div>
 <div class="row">
 

         <div class="form-group col-md-4">
            <label for="depreciation_method">Depreciation Method</label>
            <select name="depreciation_method" id="depreciation_method" class="form-control">
                <option value="Straight Line" {{ old('depreciation_method', $assets->depreciation_method) == 'Straight Line' ? 'selected' : '' }}>
                    Straight Line | Depreciation Amount Same every year
                </option>
                <option value="Reducing Balance" {{ old('depreciation_method', $assets->depreciation_method) == 'Reducing Balance' ? 'selected' : '' }}>
                    Reducing Balance | Depreciation Amount Higher in early years
                </option>
            </select>
        </div>
            <!-- Posting Period -->
    <div class="form-group col-md-4">
        <label>Posting Period</label>
        <select name="posting_period" class="form-control">
               <option value="Monthly">Monthly</option>
            <!-- <option value="Yearly">Yearly</option> -->
         
        </select>
    </div>
     <!-- Duration -->
     <div class="form-group col-md-4">
        <label>Duration</label>
        <input type="text" name="duration" class="form-control" value="{{ old('duration', $assets->duration) }}">
    </div>
</div>

 <div class="row">
          <div class="form-group col-md-4" id="rate_field" style="display: {{ old('depreciation_method', $assets->depreciation_method) == 'Reducing Balance' ? 'block' : 'none' }};">
            <label for="depreciation_rate">Depreciation Rate (%)</label>
            <input type="number" name="depreciation_rate" class="form-control" value="{{ old('depreciation_rate', $assets->depreciation_rate) }}">
        </div>

         <div class="form-group col-md-4">
            <label for="expense_account">Expense Account</label>
            <select name="expense_account" class="form-control select2">
                <option value="">Select GL Account</option>
                @foreach($accounts as $account)
                    <option value="{{ $account->id }}" {{ old('expense_account', $assets->expense_account) == $account->id ? 'selected' : '' }}>
                        {{ $account->name }}
                    </option>
                @endforeach
            </select>
        </div>

     <div class="form-group col-md-4">
            <label for="accumulated_account">Accumulated Depreciation Account</label>
            <select name="accumulated_account" class="form-control select2">
                <option value="">Select GL Account</option>
                @foreach($accounts as $account)
                    <option value="{{ $account->id }}" {{ old('accumulated_account', $assets->accumulated_account) == $account->id ? 'selected' : '' }}>
                        {{ $account->name }}
                    </option>
                @endforeach
            </select>
        </div>
         <div class="form-group col-md-4">
                                <label>GL Gain on Sale of Asset</label>
                                <select name="gain_account" class="form-control select2">
                                    <option value="">Select Gain Account</option>
                                    @foreach($gainAccounts as $account)
                                    <option value="{{ $account->id }}" {{ old('gain_account', $assets->gain_account) == $account->id ? 'selected' : '' }}>
                                        {{ $account->name }} ({{ $account->Code }})
                                    </option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- GL Loss on Sale of Asset -->
                            <div class="form-group col-md-4">
                                <label>GL Loss on Sale of Asset</label>
                                <select name="loss_account" class="form-control select2">
                                    <option value="">Select Loss Account</option>
                                    @foreach($lossAccounts as $account)
                                    <option value="{{ $account->id }}" {{ old('loss_account', $assets->loss_account) == $account->id ? 'selected' : '' }}>
                                        {{ $account->name }} ({{ $account->Code }})
                                    </option>
                                    @endforeach
                                </select>
                            </div>
                        
</div>
        <button type="submit" class="btn btn-primary">Update Asset</button>
    </form>
</div>
    </div>
  </div>
</div>
@endsection

@section('scripts')
<script>
    document.getElementById('depreciation_method').addEventListener('change', function () {
        var rateField = document.getElementById('rate_field');
        if (this.value === 'Reducing Balance') {
            rateField.style.display = 'block';
        } else {
            rateField.style.display = 'none';
        }
    });
</script>

{{-- Optional: Initialize Select2 --}}
<script>
    $(document).ready(function() {
        $('.select2').select2();
    });
</script>
@endsection
