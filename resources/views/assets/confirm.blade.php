@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Confirm asset</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
        <div class="card-header bg-primary text-white">
            
        </div>
        <div class="card-body">
           

            @if(session('success'))
                <div class="alert alert-success">
                    {{ session('success') }}
                </div>
            @endif

            <div class="row mb-4">
                <div class="col-md-12">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5>Asset Information</h5>
                    </div>
                </div>
            </div>

            <form action="{{ route('assets.confirm.update', $asset->id) }}" method="POST">
                @csrf
                
                <div class="row">
                      <div class="form-group col-md-4">
                        <label class="fw-bold">Code</label>
                        <div class="form-control-plaintext">{{ $asset->code }}</div>
                    </div>
                    <!-- Asset Name -->
                    <div class="form-group col-md-4">
                        <label class="fw-bold">Asset Name</label>
                        <div class="form-control-plaintext">{{ $asset->name }}</div>
                    </div>

                    <!-- Description -->
                    <div class="form-group col-md-4">
                        <label class="fw-bold">Description</label>
                        <div class="form-control-plaintext">{{ $asset->description ?? 'N/A' }}</div>
                    </div>

                    <!-- Purchase Reference -->
                    <div class="form-group col-md-4">
                        <label class="fw-bold">Purchase Reference</label>
                        <div class="form-control-plaintext">{{ $asset->purchase_reference ?? 'N/A' }}</div>
                    </div>

                     <div class="form-group col-md-4">
                        <label class="fw-bold">Original Value</label>
                        <div class="form-control-plaintext">${{ number_format($asset->original_value, 2) }}</div>
                    </div>

                    <!-- Accumulated Depreciation -->
                    <div class="form-group col-md-4">
                        <label class="fw-bold">Accumulated Depreciation</label>
                        <div class="form-control-plaintext">${{ number_format($asset->accumulated_depreciation, 2) }}</div>
                    </div>
                </div>

                <div class="row">
                    <!-- Original Value -->
                   

                    <!-- Net Book Value -->
                    <div class="form-group col-md-4">
                        <label class="fw-bold">Net Book Value</label>
                        <div class="form-control-plaintext">${{ number_format($asset->net_book_value, 2) }}</div>
                    </div>

                    <div class="form-group col-md-4">
                        <label class="fw-bold">Remaining Life Cycle (Months)</label>
                        <div class="form-control-plaintext">{{ $asset->remaining_life_cycle }}</div>
                    </div>

                    <!-- Life Cycle -->
                    <div class="form-group col-md-4">
                        <label class="fw-bold">Life Cycle</label>
                        <div class="form-control-plaintext">
                            {{ $asset->life_cycle_value }} {{ $asset->life_cycle_type }}
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Remaining Life Cycle -->
                    

                    <!-- Residual Value -->
                    <div class="form-group col-md-4">
                        <label class="fw-bold">Residual Value</label>
                        <div class="form-control-plaintext">${{ number_format($asset->residual_value, 2) }}</div>
                    </div>
                      <div class="form-group col-md-4">
                        <label class="fw-bold">Acquisition Date</label>
                        <div class="form-control-plaintext">{{ $asset->acquisition_date ? date('d M, Y', strtotime($asset->acquisition_date)) : 'N/A' }}</div>
                    </div>

                    <!-- Depreciation Method -->
                    <div class="form-group col-md-4">
                        <label class="fw-bold">Depreciation Method</label>
                        <div class="form-control-plaintext">{{ $asset->depreciation_method }}</div>
                    </div>
                </div>

                <div class="row">
                    <!-- Acquisition Date -->
                  

                    <!-- Posting Period -->
                    <div class="form-group col-md-4">
                        <label class="fw-bold">Posting Period</label>
                        <div class="form-control-plaintext">{{ $asset->posting_period }}</div>
                    </div>

                     <!-- Duration -->
                    <div class="form-group col-md-4">
                        <label class="fw-bold">Duration</label>
                        <div class="form-control-plaintext">{{ $asset->duration ?? 'N/A' }}</div>
                    </div>

                    <!-- Depreciation Rate -->
                    @if($asset->depreciation_method == 'Reducing Balance')
                    <div class="form-group col-md-4">
                        <label class="fw-bold">Depreciation Rate</label>
                        <div class="form-control-plaintext">{{ $asset->depreciation_rate }}%</div>
                    </div>
                    @endif
                </div>

                <div class="row">
                   

                    <!-- Expense Account -->
                    <div class="form-group col-md-4">
                        <label class="fw-bold">Expense Account</label>
                        <div class="form-control-plaintext">
                            {{ $asset->expenseAccount->name ?? 'N/A' }}
                        </div>
                    </div>
                     <div class="form-group col-md-4">
                        <label class="fw-bold">Accumulated Depreciation Account</label>
                        <div class="form-control-plaintext">
                            {{ $asset->accumulatedAccount->name ?? 'N/A' }}
                        </div>
                    </div>

                    <!-- Gain Account -->
                    <div class="form-group col-md-4">
                        <label class="fw-bold">GL Gain on Sale of Asset</label>
                        <div class="form-control-plaintext">
                            {{ $asset->gainAccount->name ?? 'N/A' }}
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Accumulated Account -->
                   

                    <!-- Loss Account -->
                    <div class="form-group col-md-4">
                        <label class="fw-bold">GL Loss on Sale of Asset</label>
                        <div class="form-control-plaintext">
                            {{ $asset->lossAccount->name ?? 'N/A' }}
                        </div>
                    </div>
                </div>

                <div class="row mt-4">
                    <div class="col-md-12">
                        <div class="d-flex justify-content-between">
                          
                            <div>
                              
                                @unless($readOnly ?? false)
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-check"></i> Confirm 
                                </button>
                                @endunless
                            </div>
                        </div>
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

@section('styles')
<style>
    .form-control-plaintext {
        padding: 0.375rem 0;
        margin-bottom: 0;
        line-height: 1.5;
        background-color: transparent;
        border: solid transparent;
        border-width: 1px 0;
        min-height: 38px;
        border-bottom: 1px solid #dee2e6;
    }
    .fw-bold {
        font-weight: 600 !important;
        color: #495057;
    }
</style>
@endsection