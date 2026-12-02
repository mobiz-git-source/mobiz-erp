@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Sell / dispose asset</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
      <div>
        <div class="skin-body">
                        <div class="row">
                            <div class="col-6 col-md-6 col-sm-6 col-xs-12">
                                
                            </div>
                            <div class="col-6 col-md-6 col-sm-6 col-xs-12 heading" style="text-align:end;">
                                <a href="{{ route('assets.sales') }}" class="btn btn-secondary btn-sm">
                                    <i class="mdi mdi-arrow-left"></i> Back to Sales List
                                </a>
                            </div>
                        </div>
                        
                        <hr>
                        
                        <!-- Asset Details Card -->
                        <div class="card mb-4">
                            <div class="card-header bg-light">
                                <h5 class="mb-0">Asset Details</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-3">
                                        <label><strong>Asset Name:</strong></label>
                                        <p>{{ $asset->name }}</p>
                                    </div>
                                    <div class="col-md-3">
                                        <label><strong>Description:</strong></label>
                                        <p>{{ $asset->description }}</p>
                                    </div>
                                    <div class="col-md-3">
                                        <label><strong>Original Cost:</strong></label>
                                        <p id="original_cost">{{ number_format($asset->original_value, 2) }}</p>
                                    </div>
                                    <div class="col-md-3">
                                        <label><strong>Current NBV:</strong></label>
                                        <p id="current_nbv">{{ number_format($asset->net_book_value, 2) }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Sale Form -->
                        <form action="{{ route('assets.sale.process', $asset->id) }}" method="POST" id="saleForm">
                            <input type="hidden" name="gain_account" value="{{$asset->gain_account}}">
                           <input type="hidden" name="loss_account" value="{{$asset->loss_account}}">
<input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">


                            @csrf
                             @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    
    <!-- Add this to display session messages -->
    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif
    
    @if(session('error'))
        <div class="alert alert-danger">
            {{ session('error') }}
        </div>
    @endif
    
                            <div class="row">
                                <!-- Sale Type Section -->
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="sale_type">Sale Type *</label>
                                        <select class="form-control" id="sale_type" name="sale_type" required>
                                            <option value="">Select Sale Type</option>
                                            <option value="customer">Customer</option>
                                            <option value="direct">Direct </option>
                                            <option value="scrap">Scrap</option>
                                        </select>
                                    </div>
                                </div> 
                                
                                <!-- Customer Section (Initially Hidden) -->
                                <div class="col-md-6" id="customer_section" style="display: none;">
                                    <div class="form-group">
                                        <label for="customer_id">Customer *</label>
                                        <select class="form-control" id="customer_id" name="customer_id">
                                            <option value="">Select Customer</option>
                                            <!-- You would populate this from your customers table -->
                                            @foreach($customers ?? [] as $customer)
                                                <option value="{{ $customer->id }}">{{ $customer->name }} </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                
                                <!-- Bank Section (Initially Hidden) -->
                                <div class="col-md-6" id="bank_section" style="display: none;">
                                    <div class="form-group">
                                        <label for="bank_account_id">Bank Account *</label>
                                        <select class="form-control" id="bank_account_id" name="bank_account_id">
                                            <option value="">Select Bank Account</option>
                                            <!-- You would populate this from your bank accounts -->
                                            @foreach($bankAccounts ?? [] as $bank)
                                                <option value="{{ $bank->id }}">{{ $bank->bank_name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <hr>
                            
                            <!-- Calculation Section -->
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="asset_cost">Asset Cost (AC)</label>
                                        <input type="number" class="form-control" id="asset_cost" name="asset_cost" 
                                               value="{{ $asset->original_value }}" readonly>
                                    </div>
                                </div>
                                
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="accumulated_depreciation">Accumulated Depreciation till Sale Date (AD)</label>
                                        <input type="number" class="form-control" id="accumulated_depreciation" 
                                               name="accumulated_depreciation" value="{{ $asset->accumulated_depreciation }}" readonly>
                                    </div>
                                </div>
                                
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="net_book_value">Net Book Value (NBV) = AC - AD</label>
                                        <input type="number" class="form-control" id="net_book_value" 
                                               name="net_book_value" value="{{ $asset->net_book_value }}" readonly>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Sale Details -->
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="sale_date">Sale Date *</label>
                                        <input type="date" class="form-control" id="sale_date" name="sale_date" 
                                               value="{{ date('Y-m-d') }}" required>
                                    </div>
                                </div>
                                
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="sale_amount">Sale Amount *</label>
                                       <input type="number" step="0.01" class="form-control" id="sale_amount" 
       name="sale_amount" value="{{ old('sale_amount', 0) }}" required>
                                    </div>
                                </div>
                                
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="vat_amount">VAT Amount</label>
                                        <input type="number" step="0.01" class="form-control" id="vat_amount" 
                                               name="vat_amount" value="0">
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Gain/Loss Calculation -->
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="disposal_difference">Disposal Difference (DD)</label>
                                        <input type="number" step="0.01" class="form-control" id="disposal_difference" 
                                               name="disposal_difference" value="0" readonly>
                                    </div>
                                </div>
                                
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="gain_amount">Gain on Disposal</label>
                                        <input type="number" step="0.01" class="form-control" id="gain_amount" 
                                               name="gain_amount" value="0" readonly style="background-color: #d4edda;">
                                    </div>
                                </div>
                                
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="loss_amount">Loss on Disposal</label>
                                        <input type="number" step="0.01" class="form-control" id="loss_amount" 
                                               name="loss_amount" value="0" readonly style="background-color: #f8d7da;">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label for="reason">Reason for Sale</label>
                                        <textarea class="form-control" id="reason" name="reason" rows="3"></textarea>
                                    </div>
                                </div>
                            </div>
                            
                           
                            
                            <div class="row mt-4">
                                <div class="col-md-12 text-ledt">
                                    <button type="submit" class="btn btn-success" id="submitBtn">
                                        <i class="mdi mdi-check"></i> Complete Sale
                                    </button>
                                    <a href="{{ route('assets.sales') }}" class="btn btn-secondary">
                                        <i class="mdi mdi-close"></i> Cancel
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('script')
<script>
$(document).ready(function() {

    const assetCost = parseFloat("{{ $asset->original_value }}");
    const accumulatedDepreciation = parseFloat("{{ $asset->accumulated_depreciation }}");
    const netBookValue = Math.max(0, assetCost - accumulatedDepreciation);

    $('#sale_amount, #vat_amount').on('input', calculateGainLoss);

    $('#sale_type').change(function() {
        const saleType = $(this).val();

        $('#customer_section, #bank_section').hide();
        $('#customer_id, #bank_account_id').prop('required', false);
        $('#sale_amount, #vat_amount').prop('readonly', false);

        if (saleType === 'customer') {
            $('#customer_section').show();
            $('#customer_id').prop('required', true);
        } 
        else if (saleType === 'direct') {
            $('#bank_section').show();
            $('#bank_account_id').prop('required', true);
        } 
        else if (saleType === 'scrap') {
            $('#sale_amount').val(0).prop('readonly', true);
            $('#vat_amount').val(0).prop('readonly', true);
        }

        calculateGainLoss();
    });

    function calculateGainLoss() {
        const saleAmount = parseFloat($('#sale_amount').val()) || 0;

        const disposalDifference = saleAmount - netBookValue;

        $('#disposal_difference').val(disposalDifference.toFixed(2));

        if (disposalDifference > 0) {
            $('#gain_amount').val(disposalDifference.toFixed(2));
            $('#loss_amount').val(0);
        } else if (disposalDifference < 0) {
            $('#gain_amount').val(0);
            $('#loss_amount').val(Math.abs(disposalDifference).toFixed(2));
        } else {
            $('#gain_amount').val(0);
            $('#loss_amount').val(0);
        }
    }

    calculateGainLoss();
});
</script>

<style>
.form-control[readonly] {
    background-color: #f8f9fa;
    cursor: not-allowed;
}

.card-header.bg-light {
    background-color: #f8f9fa !important;
}

#gain_amount {
    color: #155724;
    font-weight: bold;
}

#loss_amount {
    color: #721c24;
    font-weight: bold;
}

#disposal_difference {
    font-weight: bold;
}
</style>
@endsection