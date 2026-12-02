@extends('layouts.layout')
@section('content')

<div class="main-panel">
    <div class="content-wrapper">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-6 col-md-6 col-sm-6 col-xs-12">
                                <h4 class="card-title">Asset Details</h4>
                            </div>
                            <div class="col-6 col-md-6 col-sm-6 col-xs-12 heading" style="text-align:end;">
                                <a href="{{ route('assets.index') }}" class="btn btn-secondary btn-sm">
                                    <i class="mdi mdi-arrow-left"></i> Back to Assets List
                                </a>
                                @if($asset->status == 1)
                                    <a href="{{ route('asset-master.edit', $asset->id) }}" class="btn btn-primary btn-sm">
                                        <i class="mdi mdi-pencil"></i> Edit
                                    </a>
                                @endif
                            </div>
                        </div>
                        
                        <hr>
                        
                        <!-- Status Badge -->
                        <div class="row mb-4">
                            <div class="col-md-12">
                                @if($asset->status == 1)
                                    <span class="badge badge-warning" style="font-size: 1rem; padding: 8px 15px;">
                                        <i class="mdi mdi-clock"></i> Pending
                                    </span>
                                @elseif($asset->status == 2)
                                    <span class="badge badge-success" style="font-size: 1rem; padding: 8px 15px;">
                                        <i class="mdi mdi-check-circle"></i> Confirmed
                                    </span>
                                @elseif($asset->status == 3)
                                    <span class="badge badge-danger" style="font-size: 1rem; padding: 8px 15px;">
                                        <i class="mdi mdi-close-circle"></i> Disposed
                                    </span>
                                @endif
                            </div>
                        </div>
                        
                        <!-- Basic Information Card -->
                        <div class="card mb-4">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0">Basic Information</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-4">
                                        <label><strong>Asset Name:</strong></label>
                                        <p>{{ $asset->name }}</p>
                                    </div>
                                    <div class="col-md-4">
                                        <label><strong>Description:</strong></label>
                                        <p>{{ $asset->description ?? 'N/A' }}</p>
                                    </div>
                                    <div class="col-md-4">
                                        <label><strong>Purchase Reference:</strong></label>
                                        <p>{{ $asset->purchase_reference ?? 'N/A' }}</p>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-4">
                                        <label><strong>Acquisition Date:</strong></label>
                                        <p>{{ $asset->acquisition_date ? date('d-m-Y', strtotime($asset->acquisition_date)) : 'N/A' }}</p>
                                    </div>
                                    <div class="col-md-4">
                                        <label><strong>Created Date:</strong></label>
                                        <p>{{ $asset->created_at ? date('d-m-Y', strtotime($asset->created_at)) : 'N/A' }}</p>
                                    </div>
                                    <div class="col-md-4">
                                        <label><strong>Last Updated:</strong></label>
                                        <p>{{ $asset->updated_at ? date('d-m-Y H:i:s', strtotime($asset->updated_at)) : 'N/A' }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Financial Information Card -->
                        <div class="card mb-4">
                            <div class="card-header bg-info text-white">
                                <h5 class="mb-0">Financial Information</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-3">
                                        <label><strong>Original Value:</strong></label>
                                        <p>{{ number_format($asset->original_value, 2) }}</p>
                                    </div>
                                    <div class="col-md-3">
                                        <label><strong>Residual Value:</strong></label>
                                        <p>{{ number_format($asset->residual_value, 2) }}</p>
                                    </div>
                                    <div class="col-md-3">
                                        <label><strong>Accumulated Depreciation:</strong></label>
                                        <p>{{ number_format($asset->accumulated_depreciation, 2) }}</p>
                                    </div>
                                    <div class="col-md-3">
                                        <label><strong>Net Book Value:</strong></label>
                                        <p>{{ number_format($asset->net_book_value, 2) }}</p>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-4">
                                        <label><strong>Life Cycle Value:</strong></label>
                                        <p>{{ $asset->life_cycle_value }} {{ $asset->life_cycle_type }}</p>
                                    </div>
                                    <div class="col-md-4">
                                        <label><strong>Remaining Life Cycle:</strong></label>
                                        <p>{{ $asset->remaining_life_cycle ?? 'N/A' }}</p>
                                    </div>
                                    <div class="col-md-4">
                                        <label><strong>Duration:</strong></label>
                                        <p>{{ $asset->duration ?? 'N/A' }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Depreciation Information Card -->
                        <div class="card mb-4">
                            <div class="card-header bg-secondary text-white">
                                <h5 class="mb-0">Depreciation Information</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-3">
                                        <label><strong>Depreciation Method:</strong></label>
                                        <p>{{ ucfirst($asset->depreciation_method) }}</p>
                                    </div>
                                    <div class="col-md-3">
                                        <label><strong>Posting Period:</strong></label>
                                        <p>{{ ucfirst($asset->posting_period) }}</p>
                                    </div>
                                    <div class="col-md-3">
                                        <label><strong>Depreciation Rate:</strong></label>
                                        <p>{{ $asset->depreciation_rate ? $asset->depreciation_rate . '%' : 'N/A' }}</p>
                                    </div>
                                    <div class="col-md-3">
                                        <label><strong>Status:</strong></label>
                                        <p>{{ $statusText }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Account Information Card -->
                        <div class="card mb-4">
                            <div class="card-header bg-dark text-white">
                                <h5 class="mb-0">Account Information</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-3">
                                        <label><strong>Accumulated Account:</strong></label>
                                        <p>
                                            @if($asset->accumulatedAccount)
                                                {{ $asset->accumulatedAccount->name }} ({{ $asset->accumulatedAccount->Code ?? 'N/A' }})
                                            @else
                                                N/A
                                            @endif
                                        </p>
                                    </div>
                                    <div class="col-md-3">
                                        <label><strong>Expense Account:</strong></label>
                                        <p>
                                            @if($asset->expenseAccount)
                                                {{ $asset->expenseAccount->name }} ({{ $asset->expenseAccount->Code ?? 'N/A' }})
                                            @else
                                                N/A
                                            @endif
                                        </p>
                                    </div>
                                    <div class="col-md-3">
                                        <label><strong>Gain Account:</strong></label>
                                        <p>
                                            @if($asset->gainAccount)
                                                {{ $asset->gainAccount->name }} ({{ $asset->gainAccount->Code ?? 'N/A' }})
                                            @else
                                                N/A
                                            @endif
                                        </p>
                                    </div>
                                    <div class="col-md-3">
                                        <label><strong>Loss Account:</strong></label>
                                        <p>
                                            @if($asset->lossAccount)
                                                {{ $asset->lossAccount->name }} ({{ $asset->lossAccount->Code ?? 'N/A' }})
                                            @else
                                                N/A
                                            @endif
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Sale/Disposal Information Card (Only if disposed) -->
                        @if($asset->status == 3)
                        <div class="card mb-4">
                            <div class="card-header bg-danger text-white">
                                <h5 class="mb-0">Disposal Information</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-3">
                                        <label><strong>Sale Type:</strong></label>
                                        <p>{{ $saleTypeText }}</p>
                                    </div>
                                    <div class="col-md-3">
                                        <label><strong>Sale Date:</strong></label>
                                        <p>{{ $asset->sale_date ? date('d-m-Y', strtotime($asset->sale_date)) : 'N/A' }}</p>
                                    </div>
                                    <div class="col-md-3">
                                        <label><strong>Sale Amount:</strong></label>
                                        <p>{{ number_format($asset->sale_amount, 2) }}</p>
                                    </div>
                                    <div class="col-md-3">
                                        <label><strong>VAT Amount:</strong></label>
                                        <p>{{ number_format($asset->vat_amount, 2) }}</p>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-3">
                                        <label><strong>Disposal Difference:</strong></label>
                                        <p>{{ number_format($asset->disposal_difference, 2) }}</p>
                                    </div>
                                    <div class="col-md-3">
                                        <label><strong>Gain Amount:</strong></label>
                                        <p class="text-success">{{ number_format($asset->gain_amount, 2) }}</p>
                                    </div>
                                    <div class="col-md-3">
                                        <label><strong>Loss Amount:</strong></label>
                                        <p class="text-danger">{{ number_format($asset->loss_amount, 2) }}</p>
                                    </div>
                                     <div class="col-md-3">
                                        <label><strong>Customer Name:</strong></label>
                                        <p>
                                            @if($asset->customer)
                                                {{ $asset->customer->name ?? 'N/A' }}
                                            @else
                                                N/A
                                            @endif
                                        </p>
                                    </div>
                                    </div>
                                    
                                
                                <div class="row">
<div class="col-md-3">
                                        <label><strong>Bank Name:</strong></label>
                                        <p>
                                            @if($asset->bankAccount)
                                                {{ $asset->bankAccount->bank_name ?? 'N/A' }}
                                            @else
                                                N/A
                                            @endif
                                        </p>
                                    </div>
                                    <div class="col-md-9">
                                        <label><strong>Disposal Reason:</strong></label>
                                        <p>{{ $asset->disposal_reason ?? 'N/A' }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @endif
                        
                        <!-- Action Buttons -->
                       
                        </div>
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
    // Any JavaScript you need for the view page
});
</script>

<style>
.card-header {
    font-weight: bold;
}

label strong {
    color: #495057;
}

p {
    color: #6c757d;
    padding: 5px 0;
    margin-bottom: 0;
}

.badge {
    font-size: 0.9rem;
    padding: 5px 10px;
}

.badge-warning {
    background-color: #ffc107;
}

.badge-success {
    background-color: #28a745;
}

.badge-danger {
    background-color: #dc3545;
}

.text-success {
    color: #28a745 !important;
    font-weight: bold;
}

.text-danger {
    color: #dc3545 !important;
    font-weight: bold;
}
</style>
@endsection