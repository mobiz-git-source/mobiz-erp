@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Edit payment channel</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                    <a href="{{ route('payment-channels.index') }}" class="btn btn-secondary btn-sm float-right">
                        <i class="fa fa-arrow-left"></i> Back
                    </a>
                </div>
                <div class="card-body">
                    <form action="{{ route('payment-channels.update', $paymentChannel->id) }}" method="POST">
                        @csrf
                        @method('PUT')
                            <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="channel_name">Channel Name *</label>
                                    <input type="text" class="form-control @error('channel_name') is-invalid @enderror" 
                                           id="channel_name" name="channel_name" 
                                           value="{{ old('channel_name', $paymentChannel->channel_name) }}" required>
                                    @error('channel_name')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="channel_type">Channel Type *</label>
                                    <select class="form-control select2 @error('channel_type') is-invalid @enderror" 
                                            id="channel_type" name="channel_type" required>
                                        <option value="">Select Type</option>
                                        @foreach($channelTypes as $type)
                                            <option value="{{ $type }}" 
                                                {{ old('channel_type', $paymentChannel->channel_type) == $type ? 'selected' : '' }}>
                                                {{ $type }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('channel_type')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="provider_name">Provider Name</label>
                                    <input type="text" class="form-control @error('provider_name') is-invalid @enderror" 
                                           id="provider_name" name="provider_name" 
                                           value="{{ old('provider_name', $paymentChannel->provider_name) }}">
                                    @error('provider_name')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="supplier_id">Supplier</label>
                                    <select class="form-control select2 @error('supplier_id') is-invalid @enderror" 
                                            id="supplier_id" name="supplier_id">
                                        <option value="">Select Supplier</option>
                                        @foreach($suppliers as $supplier)
                                            <option value="{{ $supplier->id }}" 
                                                {{ old('supplier_id', $paymentChannel->supplier_id) == $supplier->id ? 'selected' : '' }}>
                                                {{ $supplier->name }} 
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('supplier_id')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="bank_id">Bank</label>
                                    <select class="form-control select2 @error('bank_id') is-invalid @enderror" 
                                            id="bank_id" name="bank_id">
                                        <option value="">Select Bank</option>
                                        @foreach($banks as $bank)
                                            <option value="{{ $bank->id }}" 
                                                {{ old('bank_id', $paymentChannel->bank_id) == $bank->id ? 'selected' : '' }}>
                                                {{ $bank->bank_name }} 
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('bank_id')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6 mt-4" >
                             
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" 
                                       id="is_active" name="is_active" value="1" 
                                       {{ old('is_active', $paymentChannel->is_active) ? 'checked' : '' }}>
                                <label class="form-check-label" for="is_active">Active</label>
                            </div>
                        </div>
                       
                           
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="commission_percent">Commission Percentage</label>
                                    <div class="input-group">
                                        <input type="number" step="0.01" min="0" max="100" 
                                               class="form-control @error('commission_percent') is-invalid @enderror" 
                                               id="commission_percent" name="commission_percent" 
                                               value="{{ old('commission_percent', $paymentChannel->commission_percent) }}">
                                        <div class="input-group-append">
                                            <span class="input-group-text">%</span>
                                        </div>
                                    </div>
                                    @error('commission_percent')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="merchant_id">Merchant ID</label>
                                    <input type="text" class="form-control @error('merchant_id') is-invalid @enderror" 
                                           id="merchant_id" name="merchant_id" 
                                           value="{{ old('merchant_id', $paymentChannel->merchant_id) }}">
                                    @error('merchant_id')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="terminal_id">Terminal ID</label>
                                    <input type="text" class="form-control @error('terminal_id') is-invalid @enderror" 
                                           id="terminal_id" name="terminal_id" 
                                           value="{{ old('terminal_id', $paymentChannel->terminal_id) }}">
                                    @error('terminal_id')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>
                        
                      
                        
                        <div class="form-group">
                            <button type="submit" class="btn btn-primary">Update</button>
                            <a href="{{ route('payment-channels.index') }}" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
@section('script')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0/dist/js/select2.min.js"></script>


<script>
    $(document).ready(function () {
        $('.select2').select2({
            placeholder: 'Select ',
            allowClear: true,
            width: '100%'
        });
    });
</script>

@endsection