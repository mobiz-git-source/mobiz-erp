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

.select2-container .select2-selection--single {
    height: 38px !important;
    padding: 5px 10px !important;
    border: 1px solid #ced4da !important;
    border-radius: 4px !important;
}

</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Edit Contract</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('contracts.index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">

                    <div class="d-flex justify-content-between align-items-center mb-4">
 
                        

                        

                    </div>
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
                    <form method="POST"
                          action="{{ route('contracts.update', $contract->id) }}"
                          enctype="multipart/form-data">

                        @csrf

                        @method('PUT')
    <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

                        <div class="row">

                            <div class="col-md-4 mb-3">

                                <label class="form-label required">
                                    Party Type
                                </label>

                                <select name="party_type"
                                        id="party_type"
                                        class="form-control"
                                        required>

                                    <option value="">
                                        Select Party Type
                                    </option>

                                    <option value="Customer"
                                        {{ old('party_type', $contract->party_type) == 'Customer' ? 'selected' : '' }}>
                                        Customer
                                    </option>

                                    <option value="Supplier"
                                        {{ old('party_type', $contract->party_type) == 'Supplier' ? 'selected' : '' }}>
                                        Supplier
                                    </option>

                                </select>

                            </div>

                            <div class="col-md-8 mb-3">

                                <label class="form-label required">
                                    Party
                                </label>

                                <select name="party_id"
                                        id="party_id"
                                        class="form-control"
                                        required>

                                </select>

                            </div>

                            <div class="col-md-4 mb-3">

                                <label class="form-label required">
                                    Contract Number
                                </label>

                                <input type="text"
                                       name="contract_number"
                                       class="form-control"
                                       value="{{ old('contract_number', $contract->contract_number) }}"
                                       required>

                            </div>

                            <div class="col-md-4 mb-3">

                                <label class="form-label required">
                                    Contract Date
                                </label>

                                <input type="date"
                                       name="contract_date"
                                       class="form-control"
                                       value="{{ old('contract_date', $contract->contract_date ? \Carbon\Carbon::parse($contract->contract_date)->format('Y-m-d') : '') }}"
                                       required>

                            </div>

                            <div class="col-md-4 mb-3">

                                <label class="form-label required">
                                    Start Date
                                </label>

                                <input type="date"
                                       name="start_date"
                                       class="form-control"
                                       value="{{ old('start_date', $contract->start_date ? \Carbon\Carbon::parse($contract->start_date)->format('Y-m-d') : '') }}"
                                       required>

                            </div>

                            <div class="col-md-4 mb-3">

                                <label class="form-label required">
                                    Expiry Date
                                </label>

                                <input type="date"
                                       name="expiry_date"
                                       class="form-control"
                                       value="{{ old('expiry_date', $contract->expiry_date ? \Carbon\Carbon::parse($contract->expiry_date)->format('Y-m-d') : '') }}"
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

                            <div class="col-md-4 mb-3">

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
                                    Responsible Person
                                </label>

                                <select name="responsible_person"
                                        class="form-control">

                                    <option value="">
                                        Select Responsible Person
                                    </option>

                                    @foreach($users as $user)

                                        <option value="{{ $user->id }}"
                                            {{ old('responsible_person', $contract->responsible_person) == $user->id ? 'selected' : '' }}>

                                            {{ $user->name }}

                                        </option>

                                    @endforeach

                                </select>

                            </div>

     <div class="col-md-4 mb-3">

    <label class="form-label">
        Status
    </label>

    <input type="text"
           class="form-control"
           value="{{ $contract->status }}"
           readonly
           style="background-color:#e9ecef; cursor:not-allowed;">

</div>

                            <div class="col-md-8 mb-3">

                                <label class="form-label">
                                    Remarks
                                </label>

                                <textarea name="remarks"
                                          class="form-control"
                                          rows="2">{{ old('remarks', $contract->remarks) }}</textarea>

                            </div>

                            <div class="col-md-12 mb-3">

                                <label class="form-label">
                                    Add Attachments
                                </label>

                                <input type="file"
                                       name="attachments[]"
                                       class="form-control"
                                       multiple>

                            </div>

                        </div>

                        <div class="text-end">

   

    <button type="submit"
            name="action"
            value="save"
            class="btn btn-primary">
        <i class="fas fa-save me-1"></i>
        Update Contract
    </button>

    @if($contract->status === 'Draft')
        <button type="submit"
                name="action"
                value="confirm"
                class="btn btn-success"
                onclick="return confirm('Confirm this contract and activate it? This action will change the status to Active.');">
            <i class="fas fa-check-circle me-1"></i>
            Confirm & Activate
        </button>
    @endif

</div>

                    </form>

                </div>

            </div>

        </div>

    </div>

</div>

@endsection

@push('scripts')

<script>

$(document).ready(function () {

    $('#party_type').select2({
        width: '100%'
    });

    $('#party_id').select2({
        width: '100%'
    });

    let currentPartyId =
        "{{ old('party_id', $contract->party_id) }}";

    let currentPartyType =
        "{{ old('party_type', $contract->party_type) }}";

    function loadParty(
        partyType,
        selectedId
    ) {

        $('#party_id')
            .empty()
            .append(
                '<option value="">Select Party</option>'
            );

        if (!partyType) {
            return;
        }

        let url = '';

        if (partyType === 'Customer') {

            url =
                "{{ route('contracts.customer-list') }}";

        } else {

            url =
                "{{ route('contracts.supplier-list') }}";
        }

        $.ajax({

            url: url,

            type: 'GET',

            dataType: 'json',

            success: function (response) {

                $.each(
                    response.data,
                    function (index, item) {

                        let selected =
                            item.id == selectedId;

                        $('#party_id').append(
                            new Option(
                                item.name,
                                item.id,
                                selected,
                                selected
                            )
                        );

                    }
                );

                $('#party_id').trigger('change');

            }

        });

    }

    loadParty(
        currentPartyType,
        currentPartyId
    );

    $('#party_type').on(
        'change',
        function () {

            loadParty(
                $(this).val(),
                ''
            );

        }
    );

});

</script>

@endpush