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

    .form-control,
    .form-select,
    .select2-container .select2-selection--single {
        min-height: 38px;
    }

    .select2-container {
        width: 100% !important;
    }

    .select2-container .select2-selection--single {
        height: 38px !important;
        border: 1px solid #ced4da !important;
        border-radius: 0.25rem !important;
        display: flex !important;
        align-items: center !important;
    }

    .select2-container--default
    .select2-selection--single
    .select2-selection__rendered {
        line-height: 36px !important;
        padding-left: 12px !important;
        color: #495057 !important;
    }

    .select2-container--default
    .select2-selection--single
    .select2-selection__arrow {
        height: 36px !important;
    }

    .section-title {
        font-size: 15px;
        font-weight: 600;
        margin-bottom: 15px;
        padding-bottom: 8px;
        border-bottom: 1px solid #e9ecef;
    }

    .direction-box {
        background: #f8f9fa;
        border: 1px solid #dee2e6;
        border-radius: 5px;
        padding: 9px 12px;
        min-height: 38px;
        font-weight: 600;
    }

    .security-badge {
        display: inline-block;
        padding: 5px 12px;
        background: #f1f3f5;
        border-radius: 20px;
        font-size: 13px;
        font-weight: 600;
    }

    .card-footer {
        background: #fff;
        border-top: 1px solid #eee;
    }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>New security cheque</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('security-cheques.index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">

                    {{-- Header --}} <div class="d-flex justify-content-between align-items-center mb-4">

                        <div> 

                          </div>

                        

                    </div>

                    {{-- Validation Errors --}}
                    @if ($errors->any()) <div class="alert alert-danger">
                            <strong>Please correct the following errors:</strong>

                            <ul class="mb-0 mt-2"> @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach </ul>
                        </div>
                    @endif

                    {{-- Success --}}
                    @if(session('success')) <div class="alert alert-success alert-dismissible fade show">
                            {{ session('success') }}

                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    {{-- Error --}}
                    @if(session('error')) <div class="alert alert-danger alert-dismissible fade show">
                            {{ session('error') }}

                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    <form action="{{ route('security-cheques.store') }}" method="POST"
                          enctype="multipart/form-data"
                          id="securityChequeForm">

                        @csrf

                        {{-- IMPORTANT:
                             Idempotency token is NOT stored in security_cheques.
                             It is only stored in idempotency_tokens table.
                        --}}
                        <input type="hidden" name="idempotency_token" value="{{ $idempotencyToken }}">

                        {{-- =====================================================
                             PARTY DETAILS
                        ====================================================== --}}

                       
                        <div class="row">

                            {{-- Party Type --}} <div class="col-md-4 mb-3">

                                <label class="form-label required">
                                    Party Type
                                </label>

                                <select name="party_type" id="party_type" class="form-control" required>

                                    <option value="">Select Party Type</option>

                                    <option value="Customer"
                                        {{ old('party_type') == 'Customer' ? 'selected' : '' }}>
                                        Customer
                                    </option>

                                    <option value="Supplier"
                                        {{ old('party_type') == 'Supplier' ? 'selected' : '' }}>
                                        Supplier
                                    </option>

                                </select>

                            </div>

                            {{-- Party --}} <div class="col-md-4 mb-3">

                                <label class="form-label required">
                                    Party
                                </label>

                                <select name="party_id" id="party_id" class="form-control" required>

                                    <option value="">
                                        Select Party
                                    </option>

                                </select>

                                <small class="text-muted">
                                    Select party type first
                                </small>

                            </div>

                            {{-- Direction --}} <div class="col-md-4 mb-3">

                                <label class="form-label">
                                    Direction
                                </label>

                                <div class="direction-box" id="directionDisplay">

                                    <span class="text-muted">
                                        Select party type
                                    </span>

                                </div>

                                <input type="hidden" name="direction" id="direction"
                                       value="{{ old('direction') }}">

                            </div>

                        </div>

                        {{-- =====================================================
                             CHEQUE DETAILS
                        ====================================================== --}}


                        <div class="row">

                            {{-- Cheque Number --}} <div class="col-md-4 mb-3">

                                <label class="form-label required">
                                    Cheque Number
                                </label>

                                <input type="text" name="cheque_number" id="cheque_number" class="form-control"
                                       value="{{ old('cheque_number') }}"
                                       maxlength="100"
                                       placeholder="Enter cheque number"
                                       required>

                            </div>

                            {{-- Bank --}} <div class="col-md-4 mb-3">

                                <label class="form-label">
                                    Bank
                                </label>

                                <select name="bank_id" id="bank_id" class="form-control">

                                    <option value="">
                                        Select Bank
                                    </option>

                                    @foreach($banks as $bank)

                                        <option value="{{ $bank->id }}"
                                            {{ old('bank_id') == $bank->id ? 'selected' : '' }}>

                                            {{ $bank->bank_name }}

                                        </option>

                                    @endforeach

                                </select>

                            </div>

                            {{-- Cheque Date --}} <div class="col-md-4 mb-3">

                                <label class="form-label required">
                                    Cheque Date
                                </label>

                                <input type="date" name="cheque_date" id="cheque_date" class="form-control"
                                       value="{{ old('cheque_date', date('Y-m-d')) }}"
                                       required>

                            </div>

                            {{-- Amount --}} <div class="col-md-4 mb-3">

                                <label class="form-label required">
                                    Amount
                                </label>

                                <input type="number" name="amount" id="amount" class="form-control"
                                       value="{{ old('amount') }}"
                                      
                                       step="any"
                                      
                                       required>

                            </div>

                            {{-- Cheque Type --}} <div class="col-md-4 mb-3">

                                <label class="form-label required">
                                    Cheque Type
                                </label>

                                <div class="direction-box"> <span class="security-badge">
                                        Security
                                    </span> </div>

                                <input type="hidden" name="cheque_type" value="Security">

                            </div>

                            {{-- Status (read-only, set automatically from Party Type) --}}
<div class="col-md-4 mb-3">

    <label class="form-label">
        Status
    </label>

    <input type="text"
           id="status_display"
           class="form-control"
           value="{{ old('party_type') === 'Customer'
                        ? 'Received / Held'
                        : (old('party_type') === 'Supplier'
                            ? 'Issued / Held'
                            : 'Select Party Type First') }}"
           readonly
           style="background-color:#e9ecef; cursor:not-allowed;">

  

</div>

                        </div>

                       

                        <div class="row">

                            {{-- Purpose --}} <div class="col-md-4 mb-3">

                                <label class="form-label">
                                    Purpose
                                </label>

                                <select name="purpose" id="purpose" class="form-control">

                                    <option value="">
                                        Select Purpose
                                    </option>

                                    <option value="Credit Security"
                                        {{ old('purpose') == 'Credit Security' ? 'selected' : '' }}>
                                        Credit Security
                                    </option>

                                    <option value="Contract Security"
                                        {{ old('purpose') == 'Contract Security' ? 'selected' : '' }}>
                                        Contract Security
                                    </option>

                                    <option value="Other" {{ old('purpose') == 'Other' ? 'selected' : '' }}>
                                        Other
                                    </option>

                                </select>

                            </div>

                            {{-- Contract --}} <div class="col-md-4 mb-3">

                                <label class="form-label">
                                    Contract
                                </label>

                                <input type="text" name="contract_id" id="contract_id" class="form-control"
                                       value="{{ old('contract_id') }}"
                                       placeholder="Contract">

                            </div>

                            {{-- Received / Issued Date --}} <div class="col-md-4 mb-3">

                                <label class="form-label required" id="receivedIssuedDateLabel">

                                    Received / Issued Date

                                </label>

                                <input type="date" name="received_issued_date" id="received_issued_date"
                                       class="form-control"
                                       value="{{ old('received_issued_date', date('Y-m-d')) }}"
                                       required>

                            </div>

                            {{-- Maturity / Deposit Date --}} <div class="col-md-4 mb-3">

                                <label class="form-label">
                                    Maturity / Deposit Date
                                </label>

                                <input type="date" name="maturity_deposit_date" id="maturity_deposit_date"
                                       class="form-control"
                                       value="{{ old('maturity_deposit_date') }}">

                            </div>

                            {{-- Remarks --}} <div class="col-md-8 mb-3">

                                <label class="form-label">
                                    Remarks
                                </label>

                                <textarea name="remarks" id="remarks" class="form-control" rows="3"
                                          maxlength="1000"
                                          placeholder="Enter remarks">{{ old('remarks') }}</textarea>

                            </div>

                        </div>


                        <div class="row">

                            <div class="col-md-6 mb-3">

                                <label class="form-label">
                                    Scanned Cheque / Supporting Document
                                </label>

                                <input type="file" name="attachment" id="attachment" class="form-control"
                                       accept=".jpg,.jpeg,.png,.pdf">

                                <small class="text-muted">
                                    Allowed: JPG, JPEG, PNG, PDF
                                </small>

                            </div>

                        </div>

                        {{-- =====================================================
                             FORM BUTTONS
                        ====================================================== --}}

                       <div class="d-flex justify-content-start gap-2">

                            <div class="d-flex justify-content-end gap-2">

                              
                                <button type="submit" class="btn btn-primary" id="saveButton">

                                    <i class="fas fa-save me-1"></i>
                                    Save Security Cheque

                                </button>

                            </div>

                        </div>

                    </form>

                </div> </div>
        </div>

    </div> </div>

@endsection
@section('script') <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

{{-- Select2 --}} <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

{{-- SweetAlert2 --}} <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>

$(document).ready(function () {

    /*
    |--------------------------------------------------------------------------
    | Select2
    |--------------------------------------------------------------------------
    */

    $('#party_type').select2({
        width: '100%',
        placeholder: 'Select Party Type',
        allowClear: true
    });

    $('#party_id').select2({
        width: '100%',
        placeholder: 'Select Party',
        allowClear: true
    });

    $('#bank_id').select2({
        width: '100%',
        placeholder: 'Select Bank',
        allowClear: true
    });

    $('#purpose').select2({
        width: '100%',
        placeholder: 'Select Purpose',
        allowClear: true
    });

    $('#status').select2({
        width: '100%',
        placeholder: 'Select Status',
        allowClear: false
    });

    /*
    |--------------------------------------------------------------------------
    | Party Type Change
    |--------------------------------------------------------------------------
    */

  $('#party_type').on('change', function () {

    let partyType = $(this).val();

    if (partyType === 'Customer') {

        $('#direction').val('Received');
        $('#directionDisplay').html('<span class="text-success">Received</span>');
        $('#receivedIssuedDateLabel').text('Received Date');
        $('#status_display').val('Received / Held');

    } else if (partyType === 'Supplier') {

        $('#direction').val('Issued');
        $('#directionDisplay').html('<span class="text-danger">Issued</span>');
        $('#receivedIssuedDateLabel').text('Issued Date');
        $('#status_display').val('Issued / Held');

    } else {

        $('#direction').val('');
        $('#directionDisplay').html('<span class="text-muted">Select party type</span>');
        $('#receivedIssuedDateLabel').text('Received / Issued Date');
        $('#status_display').val('Select Party Type First');

    }

    loadParty(partyType);

});
  

    /*
    |--------------------------------------------------------------------------
    | Load Customer / Supplier
    |--------------------------------------------------------------------------
    |
    | Change the URLs below if your project uses different routes.
    |
    */

    function loadParty(partyType) {

        $('#party_id')
            .empty()
            .append('<option value="">Loading...</option>')
            .trigger('change');

        if (!partyType) {

            $('#party_id')
                .empty()
                .append('<option value="">Select Party</option>')
                .trigger('change');

            return;
        }

        let url = '';

        if (partyType === 'Customer') {

            url = "{{ url('/customers/get-customer-list') }}";

        } else if (partyType === 'Supplier') {

            url = "{{ url('/suppliers/get-supplier-list') }}";

        }

        if (!url) {
            return;
        }

        $.ajax({

            url: url,

            type: 'GET',

            dataType: 'json',

            success: function (response) {

                $('#party_id').empty();

                $('#party_id').append(
                    '<option value="">Select Party</option>'
                );

                /*
                |--------------------------------------------------------------------------
                | Support different response formats
                |--------------------------------------------------------------------------
                */

                let data = response.data ?? response;

                if (Array.isArray(data)) {

                    $.each(data, function (index, party) {

                        let id =
                            party.id ??
                            party.value;

                        let name =
                            party.name ??
                            party.customer_name ??
                            party.supplier_name ??
                            party.party_name;

                        if (id && name) {

                            $('#party_id').append(
                                $('<option>', {
                                    value: id,
                                    text: name
                                })
                            );

                        }

                    });

                }

                /*
                |--------------------------------------------------------------------------
                | Restore old party
                |--------------------------------------------------------------------------
                */

                @if(old('party_id'))

                    $('#party_id')
                        .val(@json(old('party_id')))
                        .trigger('change');

                @endif

            },

            error: function (xhr) {

                console.log(xhr.responseText);

                $('#party_id')
                    .empty()
                    .append(
                        '<option value="">Unable to load party</option>'
                    )
                    .trigger('change');

                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Unable to load customer/supplier.'
                });

            }

        });

    }

    /*
    |--------------------------------------------------------------------------
    | Restore Party Type on Validation Error
    |--------------------------------------------------------------------------
    */

    @if(old('party_type'))

        $('#party_type').trigger('change');

    @endif

    /*
    |--------------------------------------------------------------------------
    | Amount Validation
    |--------------------------------------------------------------------------
    */

    $('#amount').on('input', function () {

        let value = parseFloat($(this).val());

        if (value < 0) {
            $(this).val('');
        }

    });

    /*
    |--------------------------------------------------------------------------
    | Form Submit Protection
    |--------------------------------------------------------------------------
    |
    | The actual duplicate protection is handled by the server-side
    | idempotency_tokens table.
    |
    | This only prevents double-clicking the Save button.
    |
    */

    $('#securityChequeForm').on('submit', function (e) {

        let partyType = $('#party_type').val();
        let partyId = $('#party_id').val();
        let chequeNumber = $('#cheque_number').val();
        let chequeDate = $('#cheque_date').val();
        let amount = $('#amount').val();
        let receivedIssuedDate = $('#received_issued_date').val();
        let direction = $('#direction').val();

        /*
        |--------------------------------------------------------------------------
        | Party Type
        |--------------------------------------------------------------------------
        */

        if (!partyType) {

            e.preventDefault();

            Swal.fire({
                icon: 'warning',
                title: 'Party Type Required',
                text: 'Please select Customer or Supplier.'
            });

            return false;
        }

        /*
        |--------------------------------------------------------------------------
        | Party
        |--------------------------------------------------------------------------
        */

        if (!partyId) {

            e.preventDefault();

            Swal.fire({
                icon: 'warning',
                title: 'Party Required',
                text: 'Please select a party.'
            });

            return false;
        }

        /*
        |--------------------------------------------------------------------------
        | Direction
        |--------------------------------------------------------------------------
        */

        if (!direction) {

            e.preventDefault();

            Swal.fire({
                icon: 'warning',
                title: 'Direction Missing',
                text: 'Please select party type again.'
            });

            return false;
        }

        /*
        |--------------------------------------------------------------------------
        | Cheque Number
        |--------------------------------------------------------------------------
        */

        if (!chequeNumber.trim()) {

            e.preventDefault();

            Swal.fire({
                icon: 'warning',
                title: 'Cheque Number Required',
                text: 'Please enter cheque number.'
            });

            $('#cheque_number').focus();

            return false;
        }

        /*
        |--------------------------------------------------------------------------
        | Cheque Date
        |--------------------------------------------------------------------------
        */

        if (!chequeDate) {

            e.preventDefault();

            Swal.fire({
                icon: 'warning',
                title: 'Cheque Date Required',
                text: 'Please select cheque date.'
            });

            return false;
        }

        /*
        |--------------------------------------------------------------------------
        | Amount
        |--------------------------------------------------------------------------
        */

        if (!amount || parseFloat(amount) <= 0) {

            e.preventDefault();

            Swal.fire({
                icon: 'warning',
                title: 'Invalid Amount',
                text: 'Please enter an amount greater than zero.'
            });

            $('#amount').focus();

            return false;
        }

        /*
        |--------------------------------------------------------------------------
        | Received / Issued Date
        |--------------------------------------------------------------------------
        */

        if (!receivedIssuedDate) {

            e.preventDefault();

            Swal.fire({
                icon: 'warning',
                title: 'Date Required',
                text: 'Please select received/issued date.'
            });

            return false;
        }

        /*
        |--------------------------------------------------------------------------
        | Disable button after submit
        |--------------------------------------------------------------------------
        */

        $('#saveButton')
            .prop('disabled', true)
            .html(
                '<i class="fas fa-spinner fa-spin me-1"></i> Saving...'
            );

    });

});

</script>

@endsection
