@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<style>
    .select2-container {
        width: 100% !important;
    }
    .select2-container .select2-selection--single {
        height: 38px;
        line-height: 38px;
    }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>New asset</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('assets.index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
                @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if ($errors->any())
    <div class="alert alert-danger">
        <strong>There were some problems with your input:</strong>
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

                    
                    <div class="col-md-12 d-flex justify-content-end heading">
                        
                    </div>

                    

                    <form action="{{ route('assets.store') }}" method="POST">
                        @csrf
                        <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

                        <div class="row">
                            <div class="form-group col-md-4">
        <label>Code</label>
        <input type="text" name="code" class="form-control">
    </div>
    <!-- Name -->
    <div class="form-group col-md-4">
        <label>Name</label>
        <input type="text" name="name" class="form-control" required>
    </div>

    <!-- Description -->
    <div class="form-group col-md-4">
        <label>Description</label>
        <input type="text" name="description" class="form-control">
    </div>

       <!-- Original Value -->
    <div class="form-group col-md-4">
        <label>Purchase Reference</label>
        <input type="text" name="purchase_reference" class="form-control" >
    </div>
    <!-- Original Value -->
    <div class="form-group col-md-4">
        <label>Original Value</label>
        <input type="text" name="original_value" class="form-control" required>
    </div>
</div>

             <div class="row">
    <!-- Name -->
    <div class="form-group col-md-4">
        <label>Accumulated Depreciation</label>
        <input type="text" name="accumulated_depreciation" class="form-control" required>
    </div>

    <!-- Description -->
    <div class="form-group col-md-4">
        <label>Net Book Value</label>
        <input type="text" name="net_book_value" class="form-control">
    </div>

    <!-- Original Value -->
    <div class="form-group col-md-4">
        <label>Remaining Life [Months]</label>
        <input type="text" name="remaining_life_cycle" class="form-control" required>
    </div>
</div>

<div class="row">
<div class="form-group col-md-4">
    <label>Life Cycle</label>
    <div class="d-flex" style="gap: 5px;">
        <input type="text" name="life_cycle_value" class="form-control me-1" required style="width: 50%;">
        <select name="life_cycle_type" class="form-control" style="width: 50%;">
            <option value="Years">Years</option>
            <option value="Month">Month</option>
        </select>
    </div>
</div>


    <!-- Residual Value -->
    <div class="form-group col-md-4">
        <label>Residual Value</label>
        <input type="text" name="residual_value" class="form-control">
    </div>

      <!-- Acquisition Date -->
<div class="form-group col-md-4">
        <label>Acquisition Date</label>
        <input type="date" name="acquisition_date" class="form-control">
    </div>
</div>

<div class="row">
  
   

    <!-- Depreciation Method -->
    <div class="form-group col-md-4">
    <label>Depreciation Method</label>
    <select name="depreciation_method" class="form-control" id="depreciation_method">
        <option value="Straight Line">Straight Line | Depreciation Amount Same every year</option>
        <!-- <option value="Reducing Balance">Reducing Balance | Depreciation Amount Higher in early years</option> -->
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
        <input type="text" name="duration" class="form-control">
    </div>
</div>

<div class="row">
   
    <!-- Depreciation Rate -->
    <div class="form-group col-md-4" id="depreciation-rate-field" style="display: none;">
    <label>Depreciation Rate</label>
    <input type="text" name="depreciation_rate" class="form-control">
</div>

 <!-- Depreciation Expense Account -->
     <div class="form-group col-md-4">
        <label>Depreciation Expense Account [Cr]</label>
        <select name="expense_account" class="form-control select2">
            <option value="">Select GL Account</option>
            @foreach($accounts as $account)
            <option value="{{ $account->id }}">{{ $account->name }}</option>
             @endforeach
        </select>
    </div>

    <!-- Accumulated Depreciation Account -->
    <div class="form-group col-md-4">
    <label>Accumulated Depreciation Account [Dr]</label>
    <select name="accumulated_account" class="form-control select2">
        <option value="">Select GL Account</option>
        @foreach($accounts as $account)
            <option value="{{ $account->id }}">{{ $account->name }}</option>
        @endforeach
    </select>
</div>
  <div class="form-group col-md-4">
        <label>GL Gain on Sale of Asset</label>
        <select name="gain_account" class="form-control select2">
            <option value="">Select Gain Account</option>
            @foreach($gainAccounts as $account)
                <option value="{{ $account->id }}">{{ $account->name }} ({{ $account->Code }})</option>
            @endforeach
        </select>
    </div>
</div>

<div class="row">
    <!-- GL Loss on Sale of Asset -->
    <div class="form-group col-md-4">
        <label>GL Loss on Sale of Asset</label>
        <select name="loss_account" class="form-control select2">
            <option value="">Select Loss Account</option>
            @foreach($lossAccounts as $account)
                <option value="{{ $account->id }}">{{ $account->name }} ({{ $account->Code }})</option>
            @endforeach
        </select>
    </div>
</div>
    
</div>
                    <div class="text-end mt-4">
                        <button type="submit" class="btn btn-primary">Submit <i class="fas fa-save"></i></button>                        
                    </div>

                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    $(document).ready(function () {
        const depreciationMethod = $('#depreciation_method');
        const depreciationRateField = $('#depreciation-rate-field');

        function toggleRateField() {
            if (depreciationMethod.val() === 'Reducing Balance') {
                depreciationRateField.show();
            } else {
                depreciationRateField.hide();
            }
        }

        // Initial check
        toggleRateField();

        // On change
        depreciationMethod.on('change', toggleRateField);
    });
</script>



<script>
    $(document).ready(function () {
        $('.select2').select2();
    });
</script>







