@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
    .loss-row {
        background-color: #fdeaea !important;
    }
    .loss-row td {
        color: #b02a37;
        font-weight: 600;
    }
    .loss-badge {
        display: inline-block;
        background-color: #dc3545;
        color: #fff;
        font-size: 0.7rem;
        padding: 2px 6px;
        border-radius: 4px;
        margin-left: 6px;
    }
    /* ✅ Compact modern stat strip, replacing the old tall/padded cards -
       single-line label+value pairs instead of a full Bootstrap .card
       with its own header padding stacked on top of a large value. */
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
    .type-badge {
        display: inline-block;
        font-size: 0.72rem;
        font-weight: 600;
        padding: 2px 8px;
        border-radius: 4px;
        background: #eef0ff;
        color: #3b3bcf;
    }
    .zero-badge {
        display: inline-block;
        background-color: #ffc107;
        color: #212529;
        font-size: 0.7rem;
        padding: 2px 6px;
        border-radius: 4px;
        margin-left: 6px;
    }
    .stat-chip .stat-label .info-tip {
        cursor: help;
        border-bottom: 1px dotted #8a90a2;
    }
</style>

{{-- ✅ FIX: was missing the main-panel/content-wrapper divs the layout's
     CSS expects to size the content area against the sidebar - without
     them the card rendered at a fixed, narrow width instead of filling
     the page. --}}
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Invoice Approval View</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    <h4 class="card-title">| Review Invoice - {{ $master->invoice_no }}
                        @if (($master->bill_type ?? '') === 'POS')<span class="badge badge-info" style="font-size:0.7rem;vertical-align:middle;">POS</span>@endif
                    </h4>
                    @if ($approvalReason === 'discount_exceeds_vat')
                        <p class="card-description">
                            Sent for approval because the discount ({{ number_format($discountAmount, $currencyDecimals ?? 2) }}) exceeds
                            the VAT amount ({{ number_format($vatAmount, $currencyDecimals ?? 2) }}) - see the Discount / VAT figures below.
                            Review the line items before approving or rejecting.
                        </p>
                    @elseif (in_array($approvalReason, ['credit_limit', 'credit_limit_cogs'], true))
                        {{-- ✅ (2026-10-22) credit limit / credit days --}}
                        <p class="card-description">
                            <span class="badge badge-warning">Credit</span>
                            Sent for approval because the customer is over the credit limit or has an invoice older than the credit days.
                            @if ($approvalReason === 'credit_limit_cogs') COGS also exceeds the sale rate on this invoice (loss-making lines are highlighted). @endif
                            Approving posts the invoice and its outstanding.
                        </p>
                        <div class="alert alert-warning py-2">
                            {{ $creditNote ?? 'The customer is now within the credit limit and credit days.' }}
                        </div>
                        {{-- (2026-11-06) customer ageing, same buckets as the Aging Report --}}
                        <div style="margin-top:-6px">@include('partials.customer-aging', ['aging' => $aging ?? null, 'dec' => $currencyDecimals ?? 2])</div>
                    @elseif ($approvalReason === 'scrap_sale')
                        <p class="card-description">
                            <span class="badge badge-warning">Scrap Sale</span>
                            Inventory sold at a loss. On approval the cost is posted to <strong>Inventory Write-off</strong>
                            (instead of COGS) and the sale value to <strong>Scrap Sales</strong> (instead of revenue), plus VAT.
                            Review the line items before approving or rejecting.
                        </p>
                    @else
                        <p class="card-description">
                            Sent for approval because COGS exceeded the sale rate. Review the line items below
                            (loss-making lines are highlighted) before approving or rejecting.
                        </p>
                    @endif

                    @if (session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif
                    @if (session('error'))
                        <div class="alert alert-danger"><strong>Error:</strong> {{ session('error') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                        </div>
                    @endif

                    {{-- ✅ FIX: Grand Total used to be pushed to the far
                         right of its (wide) Bootstrap column via
                         float:right, landing far from its own label. Now
                         sits directly next to it, same as every other
                         label/value pair in this row. --}}
                    <div class="info-row">
                        <div class="info-item"><strong>Date:</strong> {{ sys_date($master->in_date) }}</div>
                        <div class="info-item"><strong>Customer:</strong> {{ optional($master->customers)->name ?? '-' }}</div>
                        @if (($master->bill_type ?? '') !== 'POS')
                            <div class="info-item"><strong>SO Reference:</strong> {{ $master->so_reference ?? '-' }}</div>
                        @endif
                        <div class="info-item"><strong>Grand Total:</strong> {{ number_format($master->grand_total, $currencyDecimals ?? 2) }}</div>
                    </div>

                    {{-- Total Sales / Total Cost / Total Margin summary -
                         compact single-line chips instead of full cards --}}
                    <div class="stat-strip mb-4">
                        @if ($approvalReason === 'discount_exceeds_vat')
                            <div class="stat-chip negative">
                                <span class="stat-label">
                                    <span class="info-tip" title="This invoice was sent for approval because the discount amount exceeds the VAT amount charged on it.">Discount</span>
                                </span>
                                <span class="stat-value">{{ number_format($discountAmount, $currencyDecimals ?? 2) }}</span>
                            </div>
                            <div class="stat-chip">
                                <span class="stat-label">
                                    <span class="info-tip" title="Total VAT amount on this invoice, compared against the discount above.">VAT Amount</span>
                                </span>
                                <span class="stat-value">{{ number_format($vatAmount, $currencyDecimals ?? 2) }}</span>
                            </div>
                        @endif
                        <div class="stat-chip">
                            <span class="stat-label">Total Sales</span>
                            <span class="stat-value">{{ number_format($totalSales, $currencyDecimals ?? 2) }}</span>
                        </div>
                        <div class="stat-chip">
                            <span class="stat-label">Total Cost</span>
                            <span class="stat-value">{{ number_format($totalCost, $currencyDecimals ?? 2) }}</span>
                        </div>
                        <div class="stat-chip {{ $totalMargin < 0 ? 'negative' : '' }}">
                            <span class="stat-label">
                                <span class="info-tip" title="Total Sales minus this invoice's discount ({{ number_format($discountAmount, $currencyDecimals ?? 2) }}), minus Total Cost - i.e. margin on what the customer is actually being charged, not on list price.">Total Margin (after discount)</span>
                            </span>
                            <span class="stat-value">
                                {{ number_format($totalMargin, $currencyDecimals ?? 2) }}
                                @if ($netSales > 0)
                                    <small class="text-muted">({{ number_format(($totalMargin / $netSales) * 100, 1) }}%)</small>
                                @endif
                            </span>
                        </div>
                    </div>

                    <div class="table-responsive" style="width:100%;">
                        <table class="table table-bordered" style="width:100%">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Type</th>
                                    <th class="text-end text-right">Qty</th>
                                    <th class="text-end text-right">Rate</th>
                                    <th class="text-end text-right">Revenue</th>
                                    <th class="text-end text-right">Cost</th>
                                    <th class="text-end text-right">Margin</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($lines as $line)
                                    <tr class="{{ $line['is_loss'] ? 'loss-row' : '' }}">
                                        <td>
                                            {{ $line['name'] }}
                                            @if ($line['is_loss'])
                                                <span class="loss-badge">LOSS</span>
                                            @endif
                                            @if (!empty($line['description']))
                                                <div style="color:#4b5563;font-size:.78rem;margin-top:2px;white-space:pre-line">{{ $line['description'] }}</div>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="type-badge">{{ $line['type'] }}</span>
                                            @if ($line['zero_revenue'])
                                                <span class="zero-badge">RATE 0</span>
                                                {{-- (2026-12-12) fix it here instead of rejecting: a free item -> FOC / Sample --}}
                                                @if (count($freeLineTypes ?? []))
                                                    <form method="POST" action="{{ route('invoice.approval-line-type', $master->id) }}" style="display:flex;gap:4px;margin-top:6px;align-items:center">
                                                        @csrf
                                                        <input type="hidden" name="line_id" value="{{ $line['id'] }}">
                                                        <select name="product_type" class="form-control form-control-sm" style="height:28px;padding:0 6px;font-size:.78rem;width:auto">
                                                            @foreach ($freeLineTypes as $tid => $tname)<option value="{{ $tid }}">{{ $tname }}</option>@endforeach
                                                        </select>
                                                        <button type="submit" class="btn btn-sm btn-primary" style="height:28px;padding:0 10px;font-size:.76rem;white-space:nowrap">Make free</button>
                                                    </form>
                                                @endif
                                            @endif
                                        </td>
                                        <td class="text-end text-right">{{ $line['quantity'] }}</td>
                                        <td class="text-end text-right">{{ number_format($line['mrp'], $currencyDecimals ?? 2) }}</td>
                                        <td class="text-end text-right">{{ number_format($line['revenue'], $currencyDecimals ?? 2) }}</td>
                                        <td class="text-end text-right">{{ number_format($line['cost'], $currencyDecimals ?? 2) }}</td>
                                        <td class="text-end text-right">{{ number_format($line['margin'], $currencyDecimals ?? 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="4" class="text-end text-right">Totals:</th>
                                    <th class="text-end text-right">{{ number_format($totalSales, $currencyDecimals ?? 2) }}</th>
                                    <th class="text-end text-right">{{ number_format($totalCost, $currencyDecimals ?? 2) }}</th>
                                    <th class="text-end text-right">{{ number_format($totalMargin, $currencyDecimals ?? 2) }}</th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    {{-- ✅ FIX: remarks used to only appear inside a popup
                         AFTER clicking Approve/Reject - not visible anywhere
                         on the page itself, which is why it wasn't obvious
                         where to enter them. Now a single, always-visible
                         field: type your remarks here first, then click
                         whichever action applies. The SAME text is used for
                         either action (approval_remarks or rejection_reason
                         server-side, depending which button is clicked) -
                         only one of the two is ever actually required by
                         the action you take. --}}
                    <div class="form-group mt-4">
                        <label for="approval_remarks_field"><strong>Remarks</strong> (required to Approve or Reject)</label>
                        <textarea id="approval_remarks_field" class="form-control" rows="3"
                                  placeholder="Why is this being approved or rejected?"></textarea>
                    </div>

                    {{-- ✅ NEW (2026-10-09): a revenue-Type line at rate 0 can never
                         be posted, even after approval (approval only bypasses
                         COGS > revenue) - so Approve is disabled and the
                         approver is told to Reject instead. --}}
                    @if ($hasZeroRevenueLine ?? false)
                        <div class="alert alert-warning mt-3 mb-0">
                            <strong>Cannot be approved yet:</strong> a line has rate 0 but its Type is a revenue type
                            (e.g. Normal). If the item was given free, change that line to <strong>FOC / Sample</strong>
                            with <strong>Make free</strong> on the line, then approve. If it should have had a price, reject the invoice.
                        </div>
                    @endif

                    <div class="mt-3">
                        <button type="button" class="btn btn-primary approve-btn"
                                @if ($hasZeroRevenueLine ?? false) disabled title="Reject and recreate with the correct Type" @endif
                                data-invoice="{{ $master->invoice_no }}"
                                data-url="{{ route('invoice.approve', $master->id) }}">
                            Approve
                        </button>
                        <button type="button" class="btn btn-danger reject-btn"
                                data-invoice="{{ $master->invoice_no }}"
                                data-url="{{ route('invoice.reject', $master->id) }}">
                            Reject
                        </button>
                        <a href="{{ route('invoice.approval-list') }}" class="btn btn-secondary">Back to List</a>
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
{{-- ✅ FIX: Approve/Reject silently did nothing - browser console showed
     "Uncaught ReferenceError: Swal is not defined". This page's own
     script called Swal.fire() but nothing on the page (or the layout)
     was actually loading SweetAlert2, so the click handler threw before
     ever reaching the form submit - no request ever left the browser,
     which is why nothing showed up in the Laravel log either. Loaded
     directly here so this page doesn't depend on whether some other
     page's layout happens to include it. --}}
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(document).ready(function () {
    var approvalReason = @json($approvalReason);
    var isPos = @json(($master->bill_type ?? '') === 'POS');
    var approveConfirmText = approvalReason === 'discount_exceeds_vat'
        ? 'This will post the invoice to the ledger even though the discount exceeds the VAT amount.'
        : (approvalReason === 'credit_limit' || approvalReason === 'credit_limit_cogs')
            ? 'This will post the invoice and its outstanding even though the customer is over the credit limit / credit days.'
        : approvalReason === 'scrap_sale'
            ? 'This will post the scrap sale: cost to Inventory Write-off, sale value to Scrap Sales.'
            : 'This will post the invoice to the ledger even though COGS exceeds the sale rate.';

    function getRemarks() {
        return $('#approval_remarks_field').val().trim();
    }

    $('.approve-btn').on('click', function () {
        var url = $(this).data('url');
        var invoiceNo = $(this).data('invoice');
        var remarks = getRemarks();

        if (!remarks) {
            Swal.fire('Remarks required', 'Please enter remarks before approving.', 'warning');
            $('#approval_remarks_field').focus();
            return;
        }

        Swal.fire({
            icon: 'question',
            title: 'Approve ' + invoiceNo + '?',
            text: approveConfirmText,
            showCancelButton: true,
            confirmButtonText: 'Approve & Post',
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
        var invoiceNo = $(this).data('invoice');
        var remarks = getRemarks();

        if (!remarks) {
            Swal.fire('Remarks required', 'Please enter a reason before rejecting.', 'warning');
            $('#approval_remarks_field').focus();
            return;
        }

        Swal.fire({
            icon: 'warning',
            title: 'Reject ' + invoiceNo + '?',
            text: isPos
                ? 'This will VOID the POS sale, exactly like a cancelled sale, and return its stock. This cannot be undone.'
                : 'This will VOID the invoice, exactly like a cancelled sale, and release its sales order ' +
                  'lines so a corrected invoice can be created from the same order. This cannot be undone.',
            showCancelButton: true,
            confirmButtonText: 'Reject & Void',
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
