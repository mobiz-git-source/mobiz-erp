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

    .status-action-card {
        border: 1px solid #dee2e6;
        border-radius: 8px;
        background: #f8f9fa;
    }

    .locked-field {
        background-color: #e9ecef !important;
        cursor: not-allowed !important;
    }

    .status-badge-current {
        display: inline-block;
        padding: 5px 12px;
        border-radius: 15px;
        font-size: 12px;
        font-weight: 600;
        background: #fff3cd;
        color: #856404;
    }
</style>

@php
    $isHeld = in_array($securityCheque->status, ['Received / Held', 'Issued / Held']);

    $lockInput  = $isHeld ? '' : 'readonly';
    $lockStyle  = $isHeld ? '' : 'background-color:#e9ecef; cursor:not-allowed;';
    $lockSelect = $isHeld ? '' : 'disabled';

    // Status action mapping
    $statusActions = [];

    if ($securityCheque->party_type === 'Customer') {
        if ($securityCheque->status === 'Received / Held') {
            $statusActions = ['Deposited'];
        } elseif ($securityCheque->status === 'Deposited') {
            $statusActions = ['Cleared', 'Returned', 'Bounced'];
        }
    } else {
        if ($securityCheque->status === 'Issued / Held') {
            $statusActions = ['Presented'];
        } elseif ($securityCheque->status === 'Presented') {
            $statusActions = ['Cleared', 'Returned', 'Cancelled'];
        }
    }
@endphp

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Edit security cheque</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('security-cheques.index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">

                    {{-- Header --}}

                    <div class="d-flex justify-content-between align-items-center mb-4">

                        <div>
                            
                        </div>

                        

                    </div>


                    {{-- Validation Errors --}}

                    @if ($errors->any())

                        <div class="alert alert-danger">

                            <strong>Please correct the following errors:</strong>

                            <ul class="mb-0 mt-2">

                                @foreach ($errors->all() as $error)

                                    <li>{{ $error }}</li>

                                @endforeach

                            </ul>

                        </div>

                    @endif


                    {{-- Success --}}

                    @if(session('success'))

                        <div class="alert alert-success alert-dismissible fade show">

                            {{ session('success') }}

                            <button type="button"
                                    class="btn-close"
                                    data-bs-dismiss="alert">
                            </button>

                        </div>

                    @endif


                    {{-- Error --}}

                    @if(session('error'))

                        <div class="alert alert-danger alert-dismissible fade show">

                            {{ session('error') }}

                            <button type="button"
                                    class="btn-close"
                                    data-bs-dismiss="alert">
                            </button>

                        </div>

                    @endif


                    {{-- Locked Notice --}}

                    @if(!$isHeld)

                        <div class="alert alert-warning">

                            <i class="fas fa-lock me-2"></i>

                            <strong>This cheque is no longer in Held status.</strong>
                            Critical fields are locked. Only Remarks and Attachment can be updated.

                        </div>

                    @endif


                    <form action="{{ route('security-cheques.update', $securityCheque->id) }}"
                          method="POST"
                          enctype="multipart/form-data"
                          id="securityChequeForm">

                        @csrf

                        @method('PUT')

                        <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">


                        {{-- =====================================================
                             PARTY DETAILS
                        ====================================================== --}}

                        <div class="row">

                            {{-- Party Type --}}

                            <div class="col-md-4 mb-3">

                                <label class="form-label required">
                                    Party Type
                                </label>

                                <select name="party_type"
                                        id="party_type"
                                        class="form-control"
                                        required
                                        {{ $lockSelect }}>

                                    <option value="">
                                        Select Party Type
                                    </option>

                                    <option value="Customer"
                                        {{ old('party_type', $securityCheque->party_type) == 'Customer' ? 'selected' : '' }}>
                                        Customer
                                    </option>

                                    <option value="Supplier"
                                        {{ old('party_type', $securityCheque->party_type) == 'Supplier' ? 'selected' : '' }}>
                                        Supplier
                                    </option>

                                </select>

                                @if(!$isHeld)
                                    <input type="hidden" name="party_type" value="{{ $securityCheque->party_type }}">
                                @endif

                            </div>


                            {{-- Party --}}

                            <div class="col-md-4 mb-3">

                                <label class="form-label required">
                                    Party
                                </label>

                                <select name="party_id"
                                        id="party_id"
                                        class="form-control"
                                        required
                                        {{ $lockSelect }}>

                                    <option value="">
                                        Select Party
                                    </option>

                                </select>

                                @if(!$isHeld)
                                    <input type="hidden" name="party_id" value="{{ $securityCheque->party_id }}">
                                @endif

                                <small class="text-muted">
                                    Select party type first
                                </small>

                            </div>


                            {{-- Direction --}}

                            <div class="col-md-4 mb-3">

                                <label class="form-label">
                                    Direction
                                </label>

                                <div class="direction-box"
                                     id="directionDisplay">

                                    @if($securityCheque->direction == 'Received')

                                        <span class="text-success">
                                            Received
                                        </span>

                                    @elseif($securityCheque->direction == 'Issued')

                                        <span class="text-danger">
                                            Issued
                                        </span>

                                    @else

                                        <span class="text-muted">
                                            Select party type
                                        </span>

                                    @endif

                                </div>

                                <input type="hidden"
                                       name="direction"
                                       id="direction"
                                       value="{{ old('direction', $securityCheque->direction) }}">

                            </div>

                        </div>


                        {{-- =====================================================
                             CHEQUE DETAILS
                        ====================================================== --}}

                        <div class="row">

                            {{-- Cheque Number --}}

                            <div class="col-md-4 mb-3">

                                <label class="form-label required">
                                    Cheque Number
                                </label>

                                <input type="text"
                                       name="cheque_number"
                                       id="cheque_number"
                                       class="form-control"
                                       value="{{ old('cheque_number', $securityCheque->cheque_number) }}"
                                       maxlength="100"
                                       placeholder="Enter cheque number"
                                       {{ $lockInput }}
                                       style="{{ $lockStyle }}"
                                       required>

                            </div>


                            {{-- Bank --}}

                            <div class="col-md-4 mb-3">

                                <label class="form-label">
                                    Bank
                                </label>

                                <select name="bank_id"
                                        id="bank_id"
                                        class="form-control"
                                        {{ $lockSelect }}>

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

                                @if(!$isHeld)
                                    <input type="hidden" name="bank_id" value="{{ $securityCheque->bank_id }}">
                                @endif

                            </div>


                            {{-- Cheque Date --}}

                            <div class="col-md-4 mb-3">

                                <label class="form-label required">
                                    Cheque Date
                                </label>

                                <input type="date"
                                       name="cheque_date"
                                       id="cheque_date"
                                       class="form-control"
                                       value="{{ old('cheque_date', $securityCheque->cheque_date ? \Carbon\Carbon::parse($securityCheque->cheque_date)->format('Y-m-d') : '') }}"
                                       {{ $lockInput }}
                                       style="{{ $lockStyle }}"
                                       required>

                            </div>


                            {{-- Amount --}}

                            <div class="col-md-4 mb-3">

                                <label class="form-label required">
                                    Amount
                                </label>

                                <input type="number"
                                       name="amount"
                                       id="amount"
                                       class="form-control"
                                       value="{{ old('amount', number_format($securityCheque->amount, $currencyDecimals, '.', '')) }}"
                                       step="any"
                                       {{ $lockInput }}
                                       style="{{ $lockStyle }}"
                                       required>

                            </div>


                            {{-- Cheque Type --}}

                            <div class="col-md-4 mb-3">

                                <label class="form-label required">
                                    Cheque Type
                                </label>

                                <div class="direction-box">

                                    <span class="security-badge">
                                        Security
                                    </span>

                                </div>

                                <input type="hidden"
                                       name="cheque_type"
                                       value="Security">

                            </div>


                            {{-- Status (Read Only) --}}

                            <div class="col-md-4 mb-3">

                                <label class="form-label">
                                    Status
                                </label>

                                <input type="text"
                                       id="status_display"
                                       class="form-control locked-field"
                                       value="{{ $securityCheque->status }}"
                                       readonly>

                                <small class="text-muted">
                                    Use status buttons below to change.
                                </small>

                            </div>

                        </div>


                        {{-- =====================================================
                             OTHER DETAILS
                        ====================================================== --}}

                        <div class="row">

                            {{-- Purpose --}}

                            <div class="col-md-4 mb-3">

                                <label class="form-label">
                                    Purpose
                                </label>

                                <select name="purpose"
                                        id="purpose"
                                        class="form-control"
                                        {{ $lockSelect }}>

                                    <option value="">
                                        Select Purpose
                                    </option>

                                    <option value="Credit Security"
                                        {{ old('purpose', $securityCheque->purpose) == 'Credit Security' ? 'selected' : '' }}>
                                        Credit Security
                                    </option>

                                    <option value="Contract Security"
                                        {{ old('purpose', $securityCheque->purpose) == 'Contract Security' ? 'selected' : '' }}>
                                        Contract Security
                                    </option>

                                    <option value="Other"
                                        {{ old('purpose', $securityCheque->purpose) == 'Other' ? 'selected' : '' }}>
                                        Other
                                    </option>

                                </select>

                                @if(!$isHeld)
                                    <input type="hidden" name="purpose" value="{{ $securityCheque->purpose }}">
                                @endif

                            </div>


                            {{-- Contract --}}

                            <div class="col-md-4 mb-3">

                                <label class="form-label">
                                    Contract
                                </label>

                                <input type="text"
                                       name="contract_id"
                                       id="contract_id"
                                       class="form-control"
                                       value="{{ old('contract_id', $securityCheque->contract_id) }}"
                                       placeholder="Contract"
                                       {{ $lockInput }}
                                       style="{{ $lockStyle }}">

                            </div>


                            {{-- Received / Issued Date --}}

                            <div class="col-md-4 mb-3">

                                <label class="form-label required"
                                       id="receivedIssuedDateLabel">

                                    @if($securityCheque->party_type == 'Customer')
                                        Received Date
                                    @elseif($securityCheque->party_type == 'Supplier')
                                        Issued Date
                                    @else
                                        Received / Issued Date
                                    @endif

                                </label>

                                <input type="date"
                                       name="received_issued_date"
                                       id="received_issued_date"
                                       class="form-control"
                                       value="{{ old('received_issued_date', $securityCheque->received_issued_date ? \Carbon\Carbon::parse($securityCheque->received_issued_date)->format('Y-m-d') : '') }}"
                                       {{ $lockInput }}
                                       style="{{ $lockStyle }}"
                                       required>

                            </div>


                            {{-- Maturity / Deposit Date --}}

                            <div class="col-md-4 mb-3">

                                <label class="form-label">
                                    Maturity / Deposit Date
                                </label>

                                <input type="date"
                                       name="maturity_deposit_date"
                                       id="maturity_deposit_date"
                                       class="form-control"
                                       value="{{ old('maturity_deposit_date', $securityCheque->maturity_deposit_date ? \Carbon\Carbon::parse($securityCheque->maturity_deposit_date)->format('Y-m-d') : '') }}"
                                       {{ $lockInput }}
                                       style="{{ $lockStyle }}">

                            </div>


                            {{-- Remarks (always editable) --}}

                            <div class="col-md-8 mb-3">

                                <label class="form-label">
                                    Remarks
                                </label>

                                <textarea name="remarks"
                                          id="remarks"
                                          class="form-control"
                                          rows="3"
                                          maxlength="1000"
                                          placeholder="Enter remarks">{{ old('remarks', $securityCheque->remarks) }}</textarea>

                            </div>

                        </div>


                        {{-- =====================================================
                             ATTACHMENT (always editable)
                        ====================================================== --}}

                        <div class="row">

                            <div class="col-md-6 mb-3">

                                <label class="form-label">
                                    Scanned Cheque / Supporting Document
                                </label>

                                <input type="file"
                                       name="attachment"
                                       id="attachment"
                                       class="form-control"
                                       accept=".jpg,.jpeg,.png,.pdf">

                                <small class="text-muted">
                                    Allowed: JPG, JPEG, PNG, PDF
                                </small>

                            </div>

                        </div>

<div class="d-flex align-items-center mt-3 flex-wrap" style="gap: 40px;">

    {{-- Update button --}}

    <button type="submit"
            class="btn btn-primary"
            id="saveButton">

        <i class="fas fa-save me-1"></i>
        Update Security Cheque

    </button>


    {{-- Status action buttons --}}

   @if(!empty($statusActions))

    <div class="d-flex align-items-center gap-3 flex-wrap">
        {{-- gap-1 = 4px, gap-2 = 8px, gap-3 = 16px, gap-4 = 24px, gap-5 = 48px --}}

        @foreach($statusActions as $action)

            @php
                $btnClass = match($action) {
                    'Cleared'                    => 'success',
                    'Returned', 'Bounced',
                    'Cancelled'                  => 'danger',
                    default                      => 'primary',
                };

                $iconClass = match($action) {
                    'Deposited'  => 'fa-arrow-down',
                    'Presented'  => 'fa-arrow-up',
                    'Cleared'    => 'fa-check-circle',
                    'Returned'   => 'fa-undo',
                    'Bounced'    => 'fa-times-circle',
                    'Cancelled'  => 'fa-ban',
                    default      => 'fa-arrow-right',
                };
            @endphp

            <button type="button"
                    class="btn btn-{{ $btnClass }} change-status-action-btn"
                    data-status="{{ $action }}">

                <i class="fas {{ $iconClass }} me-1"></i>
                {{ $action }}

            </button>

        @endforeach


            <small class="text-muted ms-2">
                <i class="fas fa-info-circle me-1"></i>
                Once status changes, critical fields will be locked.
            </small>

        </div>

    @endif

</div>

</form>

                </div>

            </div>

        </div>

    </div>

</div>

@endsection


@section('script')

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>


<script>

$(document).ready(function () {

    /*
    |--------------------------------------------------------------------------
    | Existing Values
    |--------------------------------------------------------------------------
    */

    let existingPartyType = @json(old('party_type', $securityCheque->party_type));
    let existingPartyId   = @json(old('party_id', $securityCheque->party_id));
    let isHeld            = @json($isHeld);


    /*
    |--------------------------------------------------------------------------
    | Select2
    |--------------------------------------------------------------------------
    */

    $('#party_type').select2({
        width: '100%',
        placeholder: 'Select Party Type',
        allowClear: true,
        disabled: !isHeld
    });

    $('#party_id').select2({
        width: '100%',
        placeholder: 'Select Party',
        allowClear: true,
        disabled: !isHeld
    });

    $('#bank_id').select2({
        width: '100%',
        placeholder: 'Select Bank',
        allowClear: true,
        disabled: !isHeld
    });

    $('#purpose').select2({
        width: '100%',
        placeholder: 'Select Purpose',
        allowClear: true,
        disabled: !isHeld
    });


    /*
    |--------------------------------------------------------------------------
    | Party Type Change
    |--------------------------------------------------------------------------
    */

    $('#party_type').on('change', function () {

        if (!isHeld) return;

        let partyType = $(this).val();

        if (partyType === 'Customer') {

            $('#direction').val('Received');
            $('#directionDisplay').html('<span class="text-success">Received</span>');
            $('#receivedIssuedDateLabel').text('Received Date');

        } else if (partyType === 'Supplier') {

            $('#direction').val('Issued');
            $('#directionDisplay').html('<span class="text-danger">Issued</span>');
            $('#receivedIssuedDateLabel').text('Issued Date');

        } else {

            $('#direction').val('');
            $('#directionDisplay').html('<span class="text-muted">Select party type</span>');
            $('#receivedIssuedDateLabel').text('Received / Issued Date');

        }

        loadParty(partyType);

    });


    /*
    |--------------------------------------------------------------------------
    | Load Customer / Supplier
    |--------------------------------------------------------------------------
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

        if (!url) return;

        $.ajax({

            url: url,
            type: 'GET',
            dataType: 'json',

            success: function (response) {

                $('#party_id').empty();
                $('#party_id').append('<option value="">Select Party</option>');

                let data = response.data ?? response;

                if (Array.isArray(data)) {

                    $.each(data, function (index, party) {

                        let id = party.id ?? party.value;
                        let name = party.name ?? party.customer_name ?? party.supplier_name ?? party.party_name;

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

                if (existingPartyId) {

                    $('#party_id').val(existingPartyId).trigger('change');

                }

            },

            error: function (xhr) {

                console.log(xhr.responseText);

                $('#party_id')
                    .empty()
                    .append('<option value="">Unable to load party</option>')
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
    | Load Existing Party Type
    |--------------------------------------------------------------------------
    */

    if (existingPartyType) {

        $('#party_type').val(existingPartyType).trigger('change');

    }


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
    | Form Submit — Update Cheque (only remarks / attachment if not Held)
    |--------------------------------------------------------------------------
    */

    $('#securityChequeForm').on('submit', function (e) {

        // Validation only matters when Held (all fields editable)
        if (isHeld) {

            let partyType         = $('#party_type').val();
            let partyId           = $('#party_id').val();
            let chequeNumber      = $('#cheque_number').val();
            let chequeDate        = $('#cheque_date').val();
            let amount            = $('#amount').val();
            let receivedIssuedDate= $('#received_issued_date').val();
            let direction         = $('#direction').val();

            if (!partyType) {
                e.preventDefault();
                Swal.fire({ icon: 'warning', title: 'Party Type Required', text: 'Please select Customer or Supplier.' });
                return false;
            }

            if (!partyId) {
                e.preventDefault();
                Swal.fire({ icon: 'warning', title: 'Party Required', text: 'Please select a party.' });
                return false;
            }

            if (!direction) {
                e.preventDefault();
                Swal.fire({ icon: 'warning', title: 'Direction Missing', text: 'Please select party type again.' });
                return false;
            }

            if (!chequeNumber || !chequeNumber.trim()) {
                e.preventDefault();
                Swal.fire({ icon: 'warning', title: 'Cheque Number Required', text: 'Please enter cheque number.' });
                $('#cheque_number').focus();
                return false;
            }

            if (!chequeDate) {
                e.preventDefault();
                Swal.fire({ icon: 'warning', title: 'Cheque Date Required', text: 'Please select cheque date.' });
                return false;
            }

            if (!amount || parseFloat(amount) <= 0) {
                e.preventDefault();
                Swal.fire({ icon: 'warning', title: 'Invalid Amount', text: 'Please enter an amount greater than zero.' });
                $('#amount').focus();
                return false;
            }

            if (!receivedIssuedDate) {
                e.preventDefault();
                Swal.fire({ icon: 'warning', title: 'Date Required', text: 'Please select received/issued date.' });
                return false;
            }

        }

        $('#saveButton')
            .prop('disabled', true)
            .html('<i class="fas fa-spinner fa-spin me-1"></i> Updating...');

    });


    /*
    |--------------------------------------------------------------------------
    | Status Action Buttons
    |--------------------------------------------------------------------------
    */

   $(document).on('click', '.change-status-action-btn', function () {

    let newStatus = $(this).data('status');
    let chequeId  = {{ $securityCheque->id }};

    // Map each action to a formal confirmation phrase
    let actionText = {
        'Deposited' : 'deposit this cheque',
        'Presented' : 'present this cheque to the bank',
        'Cleared'   : 'mark this cheque as cleared',
        'Returned'  : 'mark this cheque as returned',
        'Bounced'   : 'mark this cheque as bounced',
        'Cancelled' : 'cancel this cheque'
    }[newStatus] || 'update this cheque';

    Swal.fire({
        title: 'Please Confirm',
        html:
            'Are you sure you want to <strong>' + actionText + '</strong>?' +
            '<br><small class="text-muted">This action cannot be undone.</small>',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Yes, Proceed',
        cancelButtonText: 'Cancel',
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#6c757d',
        reverseButtons: true
    }).then(function (result) {

        if (!result.isConfirmed) return;

        // Generate UUID for idempotency
        let uuid = 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
            const r = Math.random() * 16 | 0;
            const v = c === 'x' ? r : (r & 0x3 | 0x8);
            return v.toString(16);
        });

        $.ajax({

            url: "{{ url('security-cheques') }}/" + chequeId + "/status",

            type: 'POST',

            data: {
                _token: '{{ csrf_token() }}',
                status: newStatus,
                idempotency_token: uuid
            },

            success: function (response) {

                Swal.fire({
                    icon: 'success',
                    title: 'Done',
                    text: response.message ?? 'The cheque has been updated successfully.',
                    timer: 1500,
                    showConfirmButton: false
                }).then(function () {
                    window.location.reload();
                });

            },

            error: function (xhr) {

                let message = 'Unable to complete the request.';

                if (xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                } else if (xhr.responseJSON && xhr.responseJSON.errors) {
                    message = Object.values(xhr.responseJSON.errors).flat().join('\n');
                }

                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: message
                });

            }

        });

    });

});

});

</script>

@endsection