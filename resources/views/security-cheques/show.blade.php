@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Security cheque</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('security-cheques.index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
        {{-- Flash Messages --}}
        @foreach(['success' => 'check-circle', 'error' => 'exclamation-circle', 'info' => 'info-circle'] as $key => $icon)
            @if(session($key))
                <div class="alert alert-{{ $key === 'error' ? 'danger' : $key }} alert-dismissible fade show" role="alert">
                    <i class="fas fa-{{ $icon }} me-2"></i>
                    {{ session($key) }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
        @endforeach


        {{-- Page Header --}}
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <div>
                
                
            </div>

            <div class="d-flex gap-2">
               

                
            </div>
        </div>


        {{-- Party + Cheque Information --}}
        <div class="row g-3 mb-3">

            {{-- Party Information --}}
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-user me-2"></i>Party Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label class="detail-label">Party Type</label>
                                <div>
                                    @if($securityCheque->party_type === 'Customer')
                                        <span class="party-badge party-customer">Customer</span>
                                    @else
                                        <span class="party-badge party-supplier">Supplier</span>
                                    @endif
                                </div>
                            </div>

                            

                            <div class="col-6">
                                <label class="detail-label">Party Name</label>
                                <div class="detail-value">
                                    @if($securityCheque->party_type === 'Customer')
                                        {{ optional(\App\Models\Customer::find($securityCheque->party_id))->name ?? '-' }}
                                    @elseif($securityCheque->party_type === 'Supplier')
                                        {{ optional(\App\Models\Supplier::find($securityCheque->party_id))->name ?? '-' }}
                                    @else
                                        -
                                    @endif
                                </div>
                            </div>

                            <div class="col-sm-6">
                                <label class="detail-label">Direction</label>
                                <div>
                                    @if($securityCheque->direction === 'Received')
                                        <span class="direction-received">
                                            <i class="fas fa-arrow-down me-1"></i>Received
                                        </span>
                                    @else
                                        <span class="direction-issued">
                                            <i class="fas fa-arrow-up me-1"></i>Issued
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="col-sm-6">
                                <label class="detail-label">Cheque Type</label>
                                <div class="detail-value">{{ $securityCheque->cheque_type ?? '-' }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>


            {{-- Cheque Information --}}
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-money-check me-2"></i>Cheque Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label class="detail-label">Cheque Number</label>
                                <div class="detail-value">{{ $securityCheque->cheque_number ?? '-' }}</div>
                            </div>

                            <div class="col-sm-6">
                                <label class="detail-label">Bank</label>
                                <div class="detail-value">{{ optional($securityCheque->bank)->bank_name ?? '-' }}</div>
                            </div>

                            <div class="col-sm-6">
                                <label class="detail-label">Amount</label>
                                <div class="amount-value">
                                    {{ number_format((float)$securityCheque->amount, $currencyDecimals) }}
                                </div>
                            </div>

                            <div class="col-sm-6">
                                <label class="detail-label">Status</label>
                                <div>
                                    @php
                                        $statusClass = 'status-held';
                                        if (in_array($securityCheque->status, ['Deposited', 'Presented'])) {
                                            $statusClass = 'status-deposited';
                                        } elseif ($securityCheque->status === 'Cleared') {
                                            $statusClass = 'status-cleared';
                                        } elseif (in_array($securityCheque->status, ['Returned', 'Bounced', 'Cancelled'])) {
                                            $statusClass = 'status-returned';
                                        }
                                    @endphp
                                    <span class="status-badge {{ $statusClass }}">
                                        {{ $securityCheque->status }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>


        {{-- Dates + Additional Information --}}
        <div class="row g-3 mb-3">

            {{-- Dates --}}
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-calendar-alt me-2"></i>Dates</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label class="detail-label">Cheque Date</label>
                                <div class="detail-value">
                                   {{ $securityCheque->cheque_date ? sys_date($securityCheque->cheque_date) : '-' }}

                                </div>
                            </div>

                            <div class="col-sm-6">
                                <label class="detail-label">Received / Issued Date</label>
                                <div class="detail-value">
                                    {{ $securityCheque->received_issued_date ? sys_date($securityCheque->received_issued_date) : '-' }}
                                </div>
                            </div>

                            <div class="col-sm-6">
                                <label class="detail-label">Maturity / Deposit Date</label>
                                <div class="detail-value">
                                   {{ $securityCheque->maturity_deposit_date ? sys_date($securityCheque->maturity_deposit_date) : '-' }}

                                </div>
                            </div>

                            <div class="col-sm-6">
                                <label class="detail-label">Contract ID</label>
                                <div class="detail-value">{{ $securityCheque->contract_id ?? '-' }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>


            {{-- Additional Information --}}
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-file-alt me-2"></i>Additional Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="detail-label">Purpose</label>
                            <div class="detail-value">{{ $securityCheque->purpose ?? '-' }}</div>
                        </div>

                        <div>
                            <label class="detail-label">Remarks</label>
                            <div class="detail-value remarks-box">
                                {{ $securityCheque->remarks ?? '-' }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>


        {{-- Attachment --}}
        <div class="row g-3 mb-3">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-paperclip me-2"></i>Attachment</h5>
                    </div>
                    <div class="card-body">
                        @if($securityCheque->attachment)
                            <a href="{{ asset('storage/' . $securityCheque->attachment) }}"
                               target="_blank"
                               class="btn btn-outline-primary">
                                <i class="fas fa-paperclip me-1"></i> View Attachment
                            </a>
                        @else
                            <span class="text-muted">No attachment uploaded.</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>


        {{-- Replacement Information --}}
        @if($securityCheque->original_cheque_id || $securityCheque->replacements->count())
            <div class="row g-3 mb-3">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-sync-alt me-2"></i>Replacement Information</h5>
                        </div>
                        <div class="card-body">

                            @if($securityCheque->original_cheque_id)
                                <div class="mb-3">
                                    <label class="detail-label">Original Cheque</label>
                                    <div>
                                        <a href="{{ route('security-cheques.show', $securityCheque->original_cheque_id) }}"
                                           class="btn btn-outline-secondary btn-sm">
                                            <i class="fas fa-external-link-alt me-1"></i> View Original Cheque
                                        </a>
                                    </div>
                                </div>
                            @endif

                            @if($securityCheque->replacements->count())
                                <div>
                                    <label class="detail-label">Replacement Cheques</label>
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-hover mb-0">
                                            <thead>
                                                <tr>
                                                    <th>#</th>
                                                    <th>Cheque No.</th>
                                                    <th>Cheque Date</th>
                                                    <th class="text-end">Amount</th>
                                                    <th>Status</th>
                                                    <th class="text-center">Action</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($securityCheque->replacements as $replacement)
                                                    <tr>
                                                        <td>{{ $loop->iteration }}</td>
                                                        <td>{{ $replacement->cheque_number }}</td>
                                                        <td>
                                                            {{ $replacement->cheque_date
                                                                ? \Carbon\Carbon::parse($replacement->cheque_date)->format('d-m-Y')
                                                                : '-' }}
                                                        </td>
                                                        <td class="text-end">
                                                            {{ number_format((float)$replacement->amount, $currencyDecimals) }}
                                                        </td>
                                                        <td>{{ $replacement->status }}</td>
                                                        <td class="text-center">
                                                            <a href="{{ route('security-cheques.show', $replacement->id) }}"
                                                               class="btn btn-info btn-sm">
                                                                <i class="fas fa-eye"></i>
                                                            </a>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @endif

                        </div>
                    </div>
                </div>
            </div>
        @endif


        {{-- Audit History --}}
        @if($securityCheque->audits && $securityCheque->audits->count())
            <div class="row g-3 mb-3">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-history me-2"></i>Audit History</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Date &amp; Time</th>
                                            <th>Action</th>
                                            <th>Field</th>
                                            <th>Old Value</th>
                                            <th>New Value</th>
                                            <th>User</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($securityCheque->audits as $audit)
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td>
                                                    {{ $audit->created_at
                                                        ? $audit->created_at->format('d-m-Y H:i:s')
                                                        : '-' }}
                                                </td>
                                                <td>
                                                    <span class="">{{ $audit->action }}</span>
                                                </td>
                                                <td>{{ $audit->field_name ?? '-' }}</td>
                                                <td>{{ $audit->old_value ?? '-' }}</td>
                                                <td>{{ $audit->new_value ?? '-' }}</td>
                                                <td>{{ optional($audit->user)->name ?? '-' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif


        {{-- System Information --}}
        <div class="row g-3 mb-3">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>System Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-3 col-sm-6">
                                <label class="detail-label">Security Cheque ID</label>
                                <div class="detail-value">{{ $securityCheque->id }}</div>
                            </div>

                            <div class="col-md-3 col-sm-6">
                                <label class="detail-label">Created By</label>
                                <div class="detail-value">{{ optional($securityCheque->user)->name ?? '-' }}</div>
                            </div>

                            <div class="col-md-3 col-sm-6">
                                <label class="detail-label">Created At</label>
                                <div class="detail-value">
                                    {{ $securityCheque->created_at
                                        ? $securityCheque->created_at->format('d-m-Y H:i:s')
                                        : '-' }}
                                </div>
                            </div>

                            <div class="col-md-3 col-sm-6">
                                <label class="detail-label">Updated At</label>
                                <div class="detail-value">
                                    {{ $securityCheque->updated_at
                                        ? $securityCheque->updated_at->format('d-m-Y H:i:s')
                                        : '-' }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>
   </div>
        </div>
           </div>
       

<style>
    .card {
        border-radius: 10px;
        border: 1px solid #e5e7eb;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
    }

    .card-header {
        background: #f8fafc;
        border-bottom: 1px solid #e5e7eb;
        padding: 14px 18px;
    }

    .card-header h5 {
        font-weight: 600;
        color: #374151;
        font-size: 15px;
    }

    .card-body {
        padding: 18px;
    }

    .detail-label {
        display: block;
        font-size: 11.5px;
        font-weight: 600;
        color: #6b7280;
        margin-bottom: 5px;
        text-transform: uppercase;
        letter-spacing: 0.4px;
    }

    .detail-value {
        font-size: 14px;
        font-weight: 500;
        color: #111827;
        word-break: break-word;
    }

    .amount-value {
        font-size: 16px;
        font-weight: 700;
        color: #111827;
    }

    .remarks-box {
        min-height: 70px;
        padding: 10px 12px;
        background: #f9fafb;
        border: 1px solid #e5e7eb;
        border-radius: 6px;
        white-space: pre-wrap;
        font-weight: 400;
    }

    .party-badge {
        display: inline-block;
        padding: 5px 10px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }

    .party-customer { background: #e0f2fe; color: #0369a1; }
    .party-supplier { background: #fef3c7; color: #92400e; }

    .direction-received,
    .direction-issued {
        display: inline-block;
        padding: 5px 10px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }

    .direction-received { background: #dcfce7; color: #166534; }
    .direction-issued   { background: #fee2e2; color: #991b1b; }

    .status-badge {
        display: inline-block;
        padding: 5px 11px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }

    .status-held      { background: #fef3c7; color: #92400e; }
    .status-deposited { background: #dbeafe; color: #1d4ed8; }
    .status-cleared   { background: #dcfce7; color: #166534; }
    .status-returned  { background: #fee2e2; color: #991b1b; }

    .table th {
        background: #f8fafc;
        font-size: 12px;
        font-weight: 600;
        color: #4b5563;
        white-space: nowrap;
    }

    .table td {
        font-size: 13px;
        vertical-align: middle;
    }
</style>

@endsection