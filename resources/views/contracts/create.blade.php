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

.card-header-custom {
    background: #f8f9fa;
    border-bottom: 1px solid #dee2e6;
    padding: 15px 20px;
}

.section-title {
    font-weight: 600;
    color: #495057;
}

/* .select2-container .select2-selection--single {
    height: 38px !important;
    padding: 5px 10px !important;
    border: 1px solid #ced4da !important;
    border-radius: 4px !important;
}

.select2-container--default
.select2-selection--single
.select2-selection__arrow {
    height: 36px !important;
} */

</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Create Contract</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('contracts.index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">

                        

                        


                <div class="card-body">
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
                          action="{{ route('contracts.store') }}"
                          enctype="multipart/form-data">

                        @csrf
    <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

                        <div class="row">

                            {{-- Party Type --}}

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
                                        {{ old('party_type') == 'Customer' ? 'selected' : '' }}>
                                        Customer
                                    </option>

                                    <option value="Supplier"
                                        {{ old('party_type') == 'Supplier' ? 'selected' : '' }}>
                                        Supplier
                                    </option>

                                </select>

                                @error('party_type')
                                    <span class="text-danger">
                                        {{ $message }}
                                    </span>
                                @enderror

                            </div>

                            {{-- Party --}}

                            <div class="col-md-8 mb-3">

                                <label class="form-label required">
                                    Party
                                </label>

                                <select name="party_id"
                                        id="party_id"
                                        class="form-control"
                                        required>

                                    <option value="">
                                        Select Party
                                    </option>

                                </select>

                                @error('party_id')
                                    <span class="text-danger">
                                        {{ $message }}
                                    </span>
                                @enderror

                            </div>

                            {{-- Contract Number --}}

                            <div class="col-md-4 mb-3">

                                <label class="form-label required">
                                    Contract Number
                                </label>

                                <input type="text"
                                       name="contract_number"
                                       class="form-control"
                                       value="{{ old('contract_number') }}"
                                       required>

                                @error('contract_number')
                                    <span class="text-danger">
                                        {{ $message }}
                                    </span>
                                @enderror

                            </div>

                            {{-- Contract Date --}}

                            <div class="col-md-4 mb-3">

                                <label class="form-label required">
                                    Contract Date
                                </label>

                                <input type="date"
                                       name="contract_date"
                                       class="form-control"
                                       value="{{ old('contract_date') }}"
                                       required>

                            </div>

                            {{-- Start Date --}}

                            <div class="col-md-4 mb-3">

                                <label class="form-label required">
                                    Start Date
                                </label>

                                <input type="date"
                                       name="start_date"
                                       class="form-control"
                                       value="{{ old('start_date') }}"
                                       required>

                            </div>

                            {{-- Expiry Date --}}

                            <div class="col-md-4 mb-3">

                                <label class="form-label required">
                                    Expiry Date
                                </label>

                                <input type="date"
                                       name="expiry_date"
                                       class="form-control"
                                       value="{{ old('expiry_date') }}"
                                       required>

                            </div>

                            {{-- Contract Value --}}

                            <div class="col-md-4 mb-3">

                                <label class="form-label">
                                    Contract Value
                                </label>

                                <input type="number"
                                       step="0.01"
                                       min="0"
                                       name="contract_value"
                                       class="form-control"
                                       value="{{ old('contract_value') }}">

                            </div>

                            {{-- Security Deposit --}}

                            <div class="col-md-4 mb-3">

                                <label class="form-label">
                                    Security Deposit
                                </label>

                                <input type="number"
                                       step="0.01"
                                       min="0"
                                       name="security_deposit"
                                       class="form-control"
                                       value="{{ old('security_deposit') }}">

                            </div>

                            {{-- Payment Terms --}}

                            <div class="col-md-6 mb-3">

                                <label class="form-label">
                                    Payment Terms
                                </label>

                                <input type="text"
                                       name="payment_terms"
                                       class="form-control"
                                       value="{{ old('payment_terms') }}">

                            </div>

                            {{-- Responsible Person --}}

                            <div class="col-md-6 mb-3">

                                <label class="form-label">
                                    Responsible Person
                                </label>

                                <select name="responsible_person" id="responsible_person"
                                        class="form-control select2">

                                    <option value="">
                                        Select Responsible Person
                                    </option>

                                    @foreach($users as $user)

                                        <option value="{{ $user->id }}"
                                            {{ old('responsible_person') == $user->id ? 'selected' : '' }}>

                                            {{ $user->name }}

                                        </option>

                                    @endforeach

                                </select>

                            </div>

                            {{-- Status --}}

                            <div class="col-md-4 mb-3">

                                <label class="form-label required">
                                    Status
                                </label>

                                <select name="status"
                                        class="form-control"
                                        required>

                                    <option value="Draft"
                                        {{ old('status', 'Draft') == 'Draft' ? 'selected' : '' }}>
                                        Draft
                                    </option>

                                  

                                </select>

                            </div>

                            {{-- Remarks --}}

                            <div class="col-md-8 mb-3">

                                <label class="form-label">
                                    Remarks
                                </label>

                                <textarea name="remarks"
                                          class="form-control"
                                          rows="2">{{ old('remarks') }}</textarea>

                            </div>

                            {{-- Attachments --}}

                            <div class="col-md-12 mb-3">

                                <label class="form-label">
                                    Attachments
                                </label>

                                <input type="file"
                                       name="attachments[]"
                                       class="form-control"
                                       multiple>

                                <small class="text-muted">
                                    PDF, JPG, PNG, DOC, DOCX, XLS, XLSX.
                                    Maximum 10 MB per file.
                                </small>

                            </div>

                        </div>

                        <hr>

                        <div class="text-end">

                           

                            <button type="submit"
                                    class="btn btn-primary">

                                <i class="fas fa-save me-1"></i>
                                Save Contract

                            </button>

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
        width: '100%',
        placeholder: 'Select Party Type'
    });

    $('#party_id').select2({
        width: '100%',
        placeholder: 'Select Party'
    });

     $('#responsible_person').select2({
        width: '100%',
        placeholder: 'Select '
    });

    $('#party_type').on('change', function () {

        let partyType = $(this).val();

        $('#party_id')
            .empty()
            .append(
                '<option value="">Select Party</option>'
            )
            .trigger('change');

        if (!partyType) {
            return;
        }

        let url = '';

        if (partyType === 'Customer') {

            url = "{{ route('contracts.customer-list') }}";

        } else if (partyType === 'Supplier') {

            url = "{{ route('contracts.supplier-list') }}";
        }

        $.ajax({

            url: url,

            type: 'GET',

            dataType: 'json',

            success: function (response) {

                $.each(
                    response.data,
                    function (index, item) {

                        $('#party_id').append(
                            new Option(
                                item.name,
                                item.id,
                                false,
                                false
                            )
                        );

                    }
                );

                $('#party_id').trigger('change');
            },

            error: function () {

                Swal.fire(
                    'Error',
                    'Unable to load party list.',
                    'error'
                );

            }

        });

    });

});

</script>

@endpush