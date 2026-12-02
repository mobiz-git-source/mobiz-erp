@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Renew Contract</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('contracts.index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">

                    <div class="d-flex justify-content-between align-items-center mb-4">
 @if ($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Validation Error!</strong>
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Error!</strong> {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <strong>Success!</strong> {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif
                        <h5 class="card-title mb-0">

                            <i class="fas fa-sync-alt me-2"></i>

                            Renew Contract

                        </h5>

                         

                    </div>

                    <div class="alert alert-info">

                        Renewing contract:

                        <strong>
                            {{ $contract->contract_number }}
                        </strong>

                    </div>

                    <form method="POST"
                          action="{{ route('contracts.renew', $contract->id) }}">

                        @csrf
    <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

                        <div class="row">

                            <div class="col-md-4 mb-3">

                                <label class="form-label">
                                    Party
                                </label>

                                <input type="text"
                                       class="form-control"
                                       value="{{ $contract->party_name }}"
                                       readonly>

                            </div>

                            <div class="col-md-4 mb-3">

                                <label class="form-label">
                                    New Contract Number
                                </label>

                                <input type="text"
                                       name="contract_number"
                                       class="form-control"
                                       value="{{ old('contract_number') }}"
                                       required>

                            </div>

                            <div class="col-md-4 mb-3">

                                <label class="form-label">
                                    Contract Date
                                </label>

                                <input type="date"
                                       name="contract_date"
                                       class="form-control"
                                       value="{{ old('contract_date', now()->format('Y-m-d')) }}"
                                       required>

                            </div>

                            <div class="col-md-4 mb-3">

                                <label class="form-label">
                                    New Start Date
                                </label>

                                <input type="date"
                                       name="start_date"
                                       class="form-control"
                                       required>

                            </div>

                            <div class="col-md-4 mb-3">

                                <label class="form-label">
                                    New Expiry Date
                                </label>

                                <input type="date"
                                       name="expiry_date"
                                       class="form-control"
                                       required>

                            </div>

                            <div class="col-md-4 mb-3">

                                <label class="form-label">
                                    Contract Value
                                </label>

                                <input type="number"
                                       step="0.01"
                                       min="0"
                                       name="contract_value"
                                       class="form-control"
                                       value="{{ old('contract_value', $contract->contract_value) }}">

                            </div>

                            <div class="col-md-6 mb-3">

                                <label class="form-label">
                                    Payment Terms
                                </label>

                                <input type="text"
                                       name="payment_terms"
                                       class="form-control"
                                       value="{{ old('payment_terms', $contract->payment_terms) }}">

                            </div>

                            <div class="col-md-6 mb-3">

                                <label class="form-label">
                                    Security Deposit
                                </label>

                                <input type="number"
                                       step="0.01"
                                       min="0"
                                       name="security_deposit"
                                       class="form-control"
                                       value="{{ old('security_deposit', $contract->security_deposit) }}">

                            </div>

                            <div class="col-md-12 mb-3">

                                <label class="form-label">
                                    Remarks
                                </label>

                                <textarea name="remarks"
                                          class="form-control"
                                          rows="3">{{ old('remarks') }}</textarea>

                            </div>

                        </div>

                        <div class="text-end">

                          
                            <button type="submit"
                                    class="btn btn-success">

                                <i class="fas fa-sync-alt me-1"></i>

                                Renew Contract

                            </button>

                        </div>

                    </form>

                </div>

            </div>

        </div>

    </div>

</div>

@endsection