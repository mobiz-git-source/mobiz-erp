@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<style>

.info-label {
    font-size: 12px;
    color: #6c757d;
    margin-bottom: 3px;
}

.info-value {
    font-weight: 600;
    color: #343a40;
}

.info-box {
    background: #f8f9fa;
    border-radius: 6px;
    padding: 12px;
    margin-bottom: 15px;
}

.section-title {
    font-size: 16px;
    font-weight: 600;
    margin-bottom: 15px;
    color: #343a40;
}

</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Contract Details</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('contracts.index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
        {{-- flash message (restored 2026-11-16) --}}

            @if(session('success'))

                <div class="alert alert-success">

                    {{ session('success') }}

                </div>

            @endif


                    <div class="d-flex justify-content-between align-items-center mb-4">

                        <div>

                             

                            

                        </div>

                        <div>

                          

                            

                        </div>

                    </div>

                    {{-- Party --}}

                    <h5 class="section-title">
                        Party Information
                    </h5>

                    <div class="row">

                        <div class="col-md-4">

                            <div class="info-box">

                                <div class="info-label">
                                    Party Type
                                </div>

                                <div class="info-value">
                                    {{ $contract->party_type }}
                                </div>

                            </div>

                        </div>

                        <div class="col-md-8    ">

                            <div class="info-box">

                                <div class="info-label">
                                    Party
                                </div>

                                <div class="info-value">
                                    {{ $contract->party_name }}
                                </div>

                            </div>

                        </div>

                       

                    </div>

                    {{-- Contract --}}

                    <h5 class="section-title mt-3">
                        Contract Information
                    </h5>

                    <div class="row">

                        <div class="col-md-3">

                            <div class="info-box">

                                <div class="info-label">
                                    Contract Number
                                </div>

                                <div class="info-value">
                                    {{ $contract->contract_number }}
                                </div>

                            </div>

                        </div>

                        <div class="col-md-3">

                            <div class="info-box">

                                <div class="info-label">
                                    Contract Date
                                </div>

                                <div class="info-value">

                                    {{ $contract->contract_date
                                        ? \Carbon\Carbon::parse($contract->contract_date)->format('d-m-Y')
                                        : '-' }}

                                </div>

                            </div>

                        </div>

                        <div class="col-md-3">

                            <div class="info-box">

                                <div class="info-label">
                                    Start Date
                                </div>

                                <div class="info-value">

                                    {{ $contract->start_date
                                        ? \Carbon\Carbon::parse($contract->start_date)->format('d-m-Y')
                                        : '-' }}

                                </div>

                            </div>

                        </div>

                        <div class="col-md-3">

                            <div class="info-box">

                                <div class="info-label">
                                    Expiry Date
                                </div>

                                <div class="info-value">

                                    {{ $contract->expiry_date
                                        ? \Carbon\Carbon::parse($contract->expiry_date)->format('d-m-Y')
                                        : '-' }}

                                </div>

                            </div>

                        </div>

                    </div>

                    <div class="row">

                        <div class="col-md-3">

                            <div class="info-box">

                                <div class="info-label">
                                    Contract Value
                                </div>

                                <div class="info-value">

                                    {{ $contract->contract_value !== null
                                        ? number_format($contract->contract_value,  $currencyDecimals)
                                        : '-' }}

                                </div>

                            </div>

                        </div>

                        <div class="col-md-3">

                            <div class="info-box">

                                <div class="info-label">
                                    Security Deposit
                                </div>

                                <div class="info-value">

                                    {{ $contract->security_deposit !== null
                                        ? number_format($contract->security_deposit,  $currencyDecimals)
                                        : '-' }}

                                </div>

                            </div>

                        </div>

                        <div class="col-md-3">

                            <div class="info-box">

                                <div class="info-label">
                                    Payment Terms
                                </div>

                                <div class="info-value">
                                    {{ $contract->payment_terms ?: '-' }}
                                </div>

                            </div>

                        </div>

                        <div class="col-md-3">

                            <div class="info-box">

                                <div class="info-label">
                                    Status
                                </div>

                                <div class="info-value">

                                    {{ $contract->effective_status }}

                                </div>

                            </div>

                        </div>

                    </div>

                    {{-- Responsible --}}

                    <div class="row">

                        <div class="col-md-6">

                            <div class="info-box">

                                <div class="info-label">
                                    Responsible Person
                                </div>

                                <div class="info-value">

                                    {{ optional($contract->responsiblePerson)->name ?? '-' }}

                                </div>

                            </div>

                        </div>

                        <div class="col-md-6">

                            <div class="info-box">

                                <div class="info-label">
                                    Remarks
                                </div>

                                <div class="info-value">

                                    {{ $contract->remarks ?: '-' }}

                                </div>

                            </div>

                        </div>

                    </div>

                  {{-- Attachments --}}

<h5 class="section-title mt-3">
    Attachments
</h5>

@if($attachments->count())

    <div class="table-responsive">

        <table class="table table-bordered">

            <thead>
                <tr>
                    <th>File Name</th>
                    <th>Type</th>
                    <th>Size</th>
                    <th>Uploaded By</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

                @foreach($attachments as $attachment)

                    <tr>

                        <td>
                            {{ $attachment->file_name }}
                        </td>

                        <td>
                            {{ $attachment->file_type }}
                        </td>

                        <td>
                            {{ $attachment->file_size
                                ? number_format($attachment->file_size / 1024, 2) . ' KB'
                                : '-' }}
                        </td>

                        <td>
                            {{ optional(\App\Models\User::find($attachment->uploaded_by))->name ?? '-' }}
                        </td>

                        <td>
                            <a href="{{ asset('storage/' . $attachment->file_path) }}"
                               target="_blank"
                               class="btn btn-sm btn-primary">
                                <i class="fas fa-eye"></i>
                            </a>
                        </td>

                    </tr>

                @endforeach

            </tbody>

        </table>

    </div>

@else

    <p class="text-muted">
        No attachments.
    </p>

@endif
<!-- 
                    {{-- Security Cheques --}}

                    <h5 class="section-title mt-4">
                        Security Cheques
                    </h5>

                   @if($contract->securityCheques && $contract->securityCheques->count())

                        <div class="table-responsive">

                            <table class="table table-bordered">

                                <thead>

                                    <tr>

                                        <th>Cheque No</th>
                                        <th>Bank</th>
                                        <th>Cheque Date</th>
                                        <th>Amount</th>
                                        <th>Direction</th>
                                        <th>Status</th>

                                    </tr>

                                </thead>

                                <tbody>

                                    @foreach($contract->securityCheques as $cheque)

                                        <tr>

                                            <td>
                                                {{ $cheque->cheque_number }}
                                            </td>

                                            <td>
                                                {{ optional($cheque->bank)->bank_name ?? '-' }}
                                            </td>

                                            <td>

                                                {{ $cheque->cheque_date
                                                    ? \Carbon\Carbon::parse($cheque->cheque_date)->format('d-m-Y')
                                                    : '-' }}

                                            </td>

                                            <td>

                                                {{ number_format(
                                                    (float) $cheque->amount,
                                                     $currencyDecimals
                                                ) }}

                                            </td>

                                            <td>
                                                {{ $cheque->direction }}
                                            </td>

                                            <td>
                                                {{ $cheque->status }}
                                            </td>

                                        </tr>

                                    @endforeach

                                </tbody>

                            </table>

                        </div>

                    @else

                        <p class="text-muted">
                            No security cheques linked to this contract.
                        </p>

                    @endif -->

                   
                 {{-- Amendment History --}}

<h5 class="section-title mt-4">
    Amendment History
</h5>

@if($contract->amendments && $contract->amendments->count())


<div class="table-responsive">

    <table class="table table-bordered table-hover">

        <thead>

            <tr>
                <th>Amendment</th>
                <th>Field</th>
                <th>Old Value</th>
                <th>New Value</th>
                <th>Effective Date</th>
                <th>User</th>
                <th>Created</th>
            </tr>

        </thead>

        <tbody>

            @foreach($contract->amendments as $amendment)

                @if(is_array($amendment->changed_fields))

                    @foreach($amendment->changed_fields as $field => $change)

                        <tr>

                            <td>
                                {{ $amendment->amendment_number }}
                            </td>

                            <td>
                                <strong>
                                    {{ ucwords(str_replace('_', ' ', $field)) }}
                                </strong>
                            </td>

                            <td>
                                @if(is_array($change))

                                    {{ $change['old'] ?? '-' }}

                                @else

                                    -

                                @endif
                            </td>

                            <td>
                                @if(is_array($change))

                                    {{ $change['new'] ?? '-' }}

                                @else

                                    {{ $change }}

                                @endif
                            </td>

                            <td>
                                {{ $amendment->effective_date
                                    ? \Carbon\Carbon::parse($amendment->effective_date)->format('d-m-Y')
                                    : '-' }}
                            </td>

                            <td>
                                {{ optional($amendment->user)->name ?? '-' }}
                            </td>

                            <td>
                                {{ $amendment->created_at
                                    ? $amendment->created_at->format('d-m-Y H:i')
                                    : '-' }}
                            </td>

                        </tr>

                    @endforeach

                @else

                    <tr>

                        <td>
                            {{ $amendment->amendment_number }}
                        </td>

                        <td colspan="3">
                            -
                        </td>

                        <td>
                            {{ $amendment->effective_date
                                ? \Carbon\Carbon::parse($amendment->effective_date)->format('d-m-Y')
                                : '-' }}
                        </td>

                        <td>
                            {{ optional($amendment->user)->name ?? '-' }}
                        </td>

                        <td>
                            {{ $amendment->created_at
                                ? $amendment->created_at->format('d-m-Y H:i')
                                : '-' }}
                        </td>

                    </tr>

                @endif

            @endforeach

        </tbody>

    </table>

</div>


@else


<p class="text-muted">
    No amendments.
</p>


@endif


                    {{-- Renewal --}}

                    @if($contract->previousContract)

                        <div class="alert alert-info mt-4">

                            This contract was renewed from:

                            <a href="{{ route(
                                'contracts.show',
                                $contract->previousContract->id
                            ) }}">

                                {{ $contract->previousContract->contract_number }}

                            </a>

                        </div>

                    @endif

                    @if($contract->renewedContract)

                        <div class="alert alert-success mt-4">

                            This contract was renewed as:

                            <a href="{{ route(
                                'contracts.show',
                                $contract->renewedContract->id
                            ) }}">

                                {{ $contract->renewedContract->contract_number }}

                            </a>

                        </div>

                    @endif

                </div>

            </div>

        </div>

    </div>

</div>

@endsection