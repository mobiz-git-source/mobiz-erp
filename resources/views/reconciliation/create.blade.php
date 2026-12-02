{{-- resources/views/reconciliation/create.blade.php --}}
@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); content and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>New Bank Reconciliation</h1></div><div class="mz-right mz-hero-acts"></div></div>
      <div class="skin-plain">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('reconciliation.store') }}">
                        @csrf
                          <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label>Bank Account</label>
                                <select name="bank_account_id" class="form-control @error('bank_account_id') is-invalid @enderror" required>
                                    <option value="">Select Account</option>
                                    @foreach($bankAccounts as $account)
                                        <option value="{{ $account->id }}" {{ old('bank_account_id') == $account->id ? 'selected' : '' }}>
                                            {{ $account->name }} 
                                        </option>
                                    @endforeach
                                </select>
                                @error('bank_account_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-3 mb-3">
                                <label>From Date</label>
                                <input type="date" name="from_date" class="form-control @error('from_date') is-invalid @enderror" 
                                       value="{{ old('from_date') }}" required>
                                @error('from_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            
                            <div class="col-md-3 mb-3">
                                <label>To Date</label>
                                <input type="date" name="to_date" class="form-control @error('to_date') is-invalid @enderror" 
                                       value="{{ old('to_date') }}" required>
                                @error('to_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-3 mb-3">
                                <label>Opening Balance</label>
                                <input type="number" step="0.01" name="opening_balance" 
                                       class="form-control @error('opening_balance') is-invalid @enderror" 
                                       value="{{ old('opening_balance') }}" required>
                                @error('opening_balance')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            
                            <div class="col-md-3 mb-3">
                                <label>Closing Balance (as per bank)</label>
                                <input type="number" step="0.01" name="closing_balance" 
                                       class="form-control @error('closing_balance') is-invalid @enderror" 
                                       value="{{ old('closing_balance') }}" required>
                                @error('closing_balance')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group">
                            <button type="submit" class="btn btn-primary">Create Session</button>
                            <a href="{{ route('reconciliation.index') }}" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
    </div>
  </div>
</div>
@endsection