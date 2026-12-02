@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Replace security cheque</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
        {{-- flash messages (restored 2026-11-16) --}}

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-circle me-2"></i>
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i>
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif


                    {{-- Header --}}
                    <div class="d-flex justify-content-between align-items-center mb-4">

                        <div>
                            

                            <small class="text-muted">
                                Replace cheque #{{ $securityCheque->cheque_number }}
                            </small>
                        </div>

                        <a href="{{ route('security-cheques.show', $securityCheque->id) }}"
                           class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-1"></i>
                            Back
                        </a>

                    </div>


                    {{-- Original Cheque Information --}}
                    <div class="alert alert-warning mb-4">

                        <div class="row">

                            <div class="col-md-3">
                                <strong>Original Cheque</strong><br>
                                {{ $securityCheque->cheque_number }}
                            </div>

                            <div class="col-md-3">
                                <strong>Party Type</strong><br>
                                {{ $securityCheque->party_type }}
                            </div>

                            <div class="col-md-3">
                                <strong>Amount</strong><br>
                                {{ number_format((float)$securityCheque->amount, 2) }}
                            </div>

                            <div class="col-md-3">
                                <strong>Current Status</strong><br>
                                {{ $securityCheque->status }}
                            </div>

                        </div>

                    </div>


                    <form action="{{ route('security-cheques.replace', $securityCheque->id) }}"
                          method="POST"
                          enctype="multipart/form-data"
                          id="replaceSecurityChequeForm">

                        @csrf

                        <input type="hidden"
                               name="idempotency_token"
                               value="{{ $idempotencyToken }}">


                        <div class="row">


                            <!-- {{-- Party Type --}}
                            <div class="col-md-6 mb-3">

                                <label class="form-label">
                                    Party Type
                                </label>

                                <input type="text"
                                       class="form-control"
                                       value="{{ $securityCheque->party_type }}"
                                       readonly>

                            </div>


                            {{-- Party --}}
                            <div class="col-md-6 mb-3">

                                <label class="form-label">
                                    Party
                                </label>

                                <input type="hidden"
                                       name="party_id"
                                       value="{{ $securityCheque->party_id }}">

                                <select class="form-control"
                                        disabled>

                                    <option value="{{ $securityCheque->party_id }}"
                                            selected>

                                        Loading...

                                    </option>

                                </select>

                            </div> -->


                            {{-- Cheque Number --}}
                            <div class="col-md-6 mb-3">

                                <label class="form-label required">
                                    New Cheque Number
                                </label>

                                <input type="text"
                                       name="cheque_number"
                                       class="form-control @error('cheque_number') is-invalid @enderror"
                                       value="{{ old('cheque_number') }}"
                                       required>

                                @error('cheque_number')
                                    <div class="invalid-feedback">
                                        {{ $message }}
                                    </div>
                                @enderror

                            </div>


                            {{-- Bank --}}
                            <div class="col-md-6 mb-3">

                                <label class="form-label">
                                    Bank
                                </label>

                                <select name="bank_id"
                                        id="bank_id"
                                        class="form-control">

                                    <option value="">
                                        Select Bank
                                    </option>

                                    @foreach($banks as $bank)

                                        <option value="{{ $bank->id }}"
                                            {{ old('bank_id', $securityCheque->bank_id) == $bank->id ? 'selected' : '' }}>

                                            {{ $bank->bank_name }}

                                        </option>

                                    @endforeach

                                </select>

                            </div>


                            {{-- Cheque Date --}}
                            <div class="col-md-4 mb-3">

                                <label class="form-label required">
                                    Cheque Date
                                </label>

                                <input type="date"
                                       name="cheque_date"
                                       class="form-control @error('cheque_date') is-invalid @enderror"
                                       value="{{ old('cheque_date', $securityCheque->cheque_date ? \Carbon\Carbon::parse($securityCheque->cheque_date)->format('Y-m-d') : '') }}"
                                       required>

                                @error('cheque_date')
                                    <div class="invalid-feedback">
                                        {{ $message }}
                                    </div>
                                @enderror

                            </div>


                            {{-- Amount --}}
                            <div class="col-md-4 mb-3">

                                <label class="form-label required">
                                    Amount
                                </label>

                                <input type="number"
                                       step="0.01"
                                       min="0.01"
                                       name="amount"
                                       class="form-control @error('amount') is-invalid @enderror"
                                       value="{{ old('amount', $securityCheque->amount) }}"
                                       required>

                                @error('amount')
                                    <div class="invalid-feedback">
                                        {{ $message }}
                                    </div>
                                @enderror

                            </div>


                            {{-- Direction --}}
                            <div class="col-md-4 mb-3">

                                <label class="form-label">
                                    Direction
                                </label>

                                <input type="text"
                                       class="form-control"
                                       value="{{ $securityCheque->direction }}"
                                       readonly>

                            </div>


                            {{-- Purpose --}}
                            <div class="col-md-6 mb-3">

                                <label class="form-label">
                                    Purpose
                                </label>

                                <input type="text"
                                       name="purpose"
                                       class="form-control"
                                       value="{{ old('purpose', $securityCheque->purpose) }}">

                            </div>


                            {{-- Contract --}}
                            <div class="col-md-6 mb-3">

                                <label class="form-label">
                                    Contract ID
                                </label>

                                <input type="number"
                                       name="contract_id"
                                       class="form-control"
                                       value="{{ old('contract_id', $securityCheque->contract_id) }}">

                            </div>


                            {{-- Received / Issued Date --}}
                            <div class="col-md-6 mb-3">

                                <label class="form-label required">
                                    Received / Issued Date
                                </label>

                                <input type="date"
                                       name="received_issued_date"
                                       class="form-control"
                                       value="{{ old('received_issued_date', $securityCheque->received_issued_date ? \Carbon\Carbon::parse($securityCheque->received_issued_date)->format('Y-m-d') : '') }}"
                                       required>

                            </div>


                            {{-- Maturity / Deposit Date --}}
                            <div class="col-md-6 mb-3">

                                <label class="form-label">
                                    Maturity / Deposit Date
                                </label>

                                <input type="date"
                                       name="maturity_deposit_date"
                                       class="form-control"
                                       value="{{ old('maturity_deposit_date', $securityCheque->maturity_deposit_date ? \Carbon\Carbon::parse($securityCheque->maturity_deposit_date)->format('Y-m-d') : '') }}">

                            </div>


                            {{-- Remarks --}}
                            <div class="col-md-12 mb-3">

                                <label class="form-label">
                                    Remarks
                                </label>

                                <textarea name="remarks"
                                          class="form-control"
                                          rows="3">{{ old('remarks', $securityCheque->remarks) }}</textarea>

                            </div>


                            <!-- {{-- Attachment --}}
                            <div class="col-md-12 mb-3">

                                <label class="form-label">
                                    Attachment
                                </label>

                                @if($securityCheque->attachment)

                                    <div class="mb-2">

                                        <a href="{{ asset('storage/' . $securityCheque->attachment) }}"
                                           target="_blank"
                                           class="btn btn-outline-info btn-sm">

                                            <i class="fas fa-paperclip me-1"></i>
                                            View Existing Attachment

                                        </a>

                                    </div>

                                @endif

                                <input type="file"
                                       name="attachment"
                                       class="form-control"
                                       accept=".jpg,.jpeg,.png,.pdf">

                                <small class="text-muted">
                                    Leave empty to keep the existing attachment.
                                </small>

                            </div>

                        </div> -->


                        <hr class="my-4">


                        <div class="d-flex justify-content-end gap-2">
<!-- 
                            <a href="{{ route('security-cheques.show', $securityCheque->id) }}"
                               class="btn btn-secondary">

                                <i class="fas fa-times me-1"></i>
                                Cancel

                            </a> -->

                            <button type="submit"
                                    class="btn btn-danger"
                                    id="replaceBtn">

                                <i class="fas fa-sync-alt me-1"></i>
                                Replace Cheque

                            </button>

                        </div>

                    </form>

                </div>

            </div>

        </div>

    </div>
</div>


<style>

    .required:after {
        content: " *";
        color: red;
    }

    .card {
        border-radius: 10px;
        border: 1px solid #e5e7eb;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
    }

    .card-body {
        padding: 24px;
    }

    .form-label {
        font-weight: 600;
        font-size: 13px;
        color: #374151;
        margin-bottom: 6px;
    }

    .form-control {
        min-height: 40px;
    }

</style>


<script>

$(document).ready(function () {

    /*
    |--------------------------------------------------------------------------
    | Load Party Name
    |--------------------------------------------------------------------------
    */

    let partyType = @json($securityCheque->party_type);
    let partyId   = @json($securityCheque->party_id);

    let url = '';

    if (partyType === 'Customer') {

        url = "{{ url('/customers/get-customer-list') }}";

    } else if (partyType === 'Supplier') {

        url = "{{ url('/suppliers/get-supplier-list') }}";

    }

    if (url) {

        $.ajax({

            url: url,
            type: 'GET',

            success: function (response) {

                let partySelect = $('select[disabled]');

                partySelect.empty();

                partySelect.append(
                    '<option value="">Select Party</option>'
                );

                let data = response.data || [];

                $.each(data, function (index, party) {

                    partySelect.append(
                        $('<option>', {
                            value: party.id,
                            text: party.name
                        })
                    );

                });

                partySelect.val(partyId);

            },

            error: function () {

                console.log('Unable to load party list.');

            }

        });

    }


    /*
    |--------------------------------------------------------------------------
    | Prevent Double Submit
    |--------------------------------------------------------------------------
    */

    $('#replaceSecurityChequeForm').on('submit', function () {

        $('#replaceBtn')
            .prop('disabled', true)
            .html(
                '<i class="fas fa-spinner fa-spin me-1"></i> Processing...'
            );

    });

});

</script>

@endsection