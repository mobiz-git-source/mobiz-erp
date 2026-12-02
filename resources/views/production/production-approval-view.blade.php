@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
    .info-row {
        display: flex;
        flex-wrap: wrap;
        gap: 1.5rem;
        margin-bottom: 1.25rem;
    }
    .info-row .info-item {
        display: flex;
        align-items: baseline;
        gap: 0.4rem;
    }
    .info-row .info-item strong {
        white-space: nowrap;
    }
    .stat-strip {
        display: flex;
        flex-wrap: wrap;
        gap: 0.75rem;
    }
    .stat-chip {
        flex: 1 1 200px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 0.65rem 1rem;
        border-radius: 0.5rem;
        background: #f8f9fb;
        border-left: 3px solid #6c757d;
    }
    .stat-chip.negative {
        border-left-color: #dc3545;
        background: #fdf3f3;
    }
    .stat-chip .stat-label {
        font-size: 0.72rem;
        font-weight: 600;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: #8a90a2;
        white-space: nowrap;
    }
    .stat-chip .stat-value {
        font-size: 1.05rem;
        font-weight: 700;
        color: #2b2f3a;
    }
    .stat-chip.negative .stat-value {
        color: #dc3545;
    }
</style>

{{-- Same main-panel/content-wrapper wrapper as invoice-approval-view.blade.php -
     without it the card renders at a fixed, narrow width instead of filling
     the page. --}}
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Review Production - {{ $master->invoice_no }}</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    <h4 class="card-title">| Review Production - {{ $master->invoice_no }}</h4>
                    <p class="card-description">
                        Sent for approval because the component cost deviated more than the allowed limit
                        ({{ number_format($limitPct, 0) }}%) from the last confirmed production of this product.
                        Nothing from this submission has been saved or posted yet - approving will run it through
                        exactly as submitted; rejecting discards it and returns the production to Pending so it can
                        be re-confirmed.
                    </p>

                    @if (session('error'))
                        <div class="alert alert-danger"><strong>Error:</strong> {{ session('error') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                        </div>
                    @endif

                    <div class="info-row">
                        <div class="info-item"><strong>Date:</strong> {{ \Carbon\Carbon::parse($master->in_date)->format('d-M-Y') }}</div>
                        <div class="info-item"><strong>Product:</strong> {{ optional($master->product)->name ?? '-' }}</div>
                        <div class="info-item"><strong>Quantity:</strong> {{ number_format($payload['quantity'] ?? $master->quantity, 3) }}</div>
                        <div class="info-item"><strong>PR No:</strong> {{ $master->invoice_no }}</div>
                    </div>

                    <div class="stat-strip mb-4">
                        <div class="stat-chip">
                            <span class="stat-label">Submitted Total Cost</span>
                            <span class="stat-value">{{ number_format($totalCost, 2) }}</span>
                        </div>
                        <div class="stat-chip">
                            <span class="stat-label">Current Unit Cost</span>
                            <span class="stat-value">{{ number_format($currentUnitCost, 4) }}</span>
                        </div>
                        <div class="stat-chip">
                            <span class="stat-label">Previous Unit Cost</span>
                            <span class="stat-value">
                                {{ $previousUnitCost !== null ? number_format($previousUnitCost, 4) : 'N/A (no prior confirmed production)' }}
                            </span>
                        </div>
                        <div class="stat-chip {{ $deviationPct !== null && abs($deviationPct) > $limitPct ? 'negative' : '' }}">
                            <span class="stat-label">Deviation</span>
                            <span class="stat-value">
                                {{ $deviationPct !== null ? number_format($deviationPct, 1) . '%' : 'N/A' }}
                            </span>
                        </div>
                    </div>

                    @if ($previous)
                        <p class="text-muted" style="font-size:0.85em;">
                            Compared against production <strong>{{ $previous->invoice_no }}</strong>
                            ({{ \Carbon\Carbon::parse($previous->in_date)->format('d-M-Y') }}).
                        </p>
                    @endif

                    {{-- Single always-visible field, same approach as invoice-approval-view.blade.php -
                         type remarks here first, then click whichever action applies. The same text
                         is sent as approval_remarks or rejection_reason depending on which button is
                         clicked; only one of the two is ever actually required by the action taken. --}}
                    <div class="form-group mt-4">
                        <label for="approval_remarks_field"><strong>Remarks</strong> (required to Approve or Reject)</label>
                        <textarea id="approval_remarks_field" class="form-control" rows="3"
                                  placeholder="Why is this being approved or rejected?"></textarea>
                    </div>

                    <div class="mt-3">
                        <button type="button" class="btn btn-primary approve-btn"
                                data-production="{{ $master->invoice_no }}"
                                data-url="{{ route('production.approve', $master->id) }}">
                            Approve
                        </button>
                        <button type="button" class="btn btn-danger reject-btn"
                                data-production="{{ $master->invoice_no }}"
                                data-url="{{ route('production.reject', $master->id) }}">
                            Reject
                        </button>
                        <a href="{{ route('production.approval-list') }}" class="btn btn-secondary">Back to List</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<form id="approveForm" method="POST" style="display:none;">
    {{ csrf_field() }}
    <input type="hidden" name="approval_remarks" id="approval_remarks_input">
</form>
<form id="rejectForm" method="POST" style="display:none;">
    {{ csrf_field() }}
    <input type="hidden" name="rejection_reason" id="rejection_reason_input">
</form>

@endsection

@section('script')
{{-- Loaded directly here, same as invoice-approval-view.blade.php, so this
     page doesn't depend on whether some other page's layout happens to
     include SweetAlert2. --}}
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(document).ready(function () {
    function getRemarks() {
        return $('#approval_remarks_field').val().trim();
    }

    $('.approve-btn').on('click', function () {
        var url = $(this).data('url');
        var productionNo = $(this).data('production');
        var remarks = getRemarks();

        if (!remarks) {
            Swal.fire('Remarks required', 'Please enter remarks before approving.', 'warning');
            $('#approval_remarks_field').focus();
            return;
        }

        Swal.fire({
            icon: 'question',
            title: 'Approve ' + productionNo + '?',
            text: 'This will run the original confirm exactly as submitted - posting stock movement and GL entries.',
            showCancelButton: true,
            confirmButtonText: 'Approve & Confirm',
            cancelButtonText: 'Cancel'
        }).then(function (result) {
            if (result.isConfirmed) {
                $('#approveForm').attr('action', url);
                $('#approval_remarks_input').val(remarks);
                $('#approveForm').submit();
            }
        });
    });

    $('.reject-btn').on('click', function () {
        var url = $(this).data('url');
        var productionNo = $(this).data('production');
        var remarks = getRemarks();

        if (!remarks) {
            Swal.fire('Remarks required', 'Please enter a reason before rejecting.', 'warning');
            $('#approval_remarks_field').focus();
            return;
        }

        Swal.fire({
            icon: 'warning',
            title: 'Reject ' + productionNo + '?',
            text: 'This discards the submission and returns the production to Pending so it can be corrected ' +
                  'and re-confirmed. Nothing was ever posted, so there is nothing to reverse.',
            showCancelButton: true,
            confirmButtonText: 'Reject',
            confirmButtonColor: '#dc3545',
            cancelButtonText: 'Cancel'
        }).then(function (result) {
            if (result.isConfirmed) {
                $('#rejectForm').attr('action', url);
                $('#rejection_reason_input').val(remarks);
                $('#rejectForm').submit();
            }
        });
    });
});
</script>
@endsection
