@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

{{-- ✅ FIX: was missing the main-panel/content-wrapper divs the layout's
     CSS expects - without them the content rendered at a fixed, narrow
     width instead of filling the page (same fix as invoice-approval-view). --}}
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Invoice Approvals</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    <h4 class="card-title">| Invoice Approvals</h4>
                    <p class="card-description">
                        Invoices (SO and POS) sent for your approval because COGS exceeded the sale rate, or because the
                        discount applied exceeds the VAT amount. Nothing is posted until approved. Only invoices where you were specifically selected as the
                        approver appear here. Open an invoice to review it in full before approving or rejecting.
                    </p>

                    @if (session('error'))
                        <div class="alert alert-danger">
                            <strong>Error:</strong> {{ session('error') }}
                        </div>
                    @endif

                    @if (session('success'))
                        <div class="alert alert-success">
                            {{ session('success') }}
                        </div>
                    @endif

                    <div class="table-responsive" style="width:100%;">
                        <table class="table" id="approvalTable" style="width:100%">
                            <thead>
                                <tr>
                                    <th>Invoice No</th>
                                    <th>Type</th>
                                    <th>Date</th>
                                    <th>Customer</th>
                                    <th>SO Reference</th>
                                    <th>Reason</th>
                                    <th class="text-end text-right">Grand Total</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($pending as $invoice)
                                    <tr>
                                        <td>{{ $invoice->invoice_no }}</td>
                                        <td>
                                            @if (($invoice->bill_type ?? '') === 'POS')
                                                <span class="badge badge-info">POS</span>
                                            @else
                                                <span class="badge badge-secondary">SO</span>
                                            @endif
                                        </td>
                                        <td data-order="{{ $invoice->in_date }}">{{ sys_date($invoice->in_date) }}</td>
                                        <td>{{ optional($invoice->customers)->name ?? '-' }}</td>
                                        <td>{{ $invoice->so_reference ?? '-' }}</td>
                                        <td>
                                            {{-- ✅ NEW: older invoices sent for approval before approval_reason
                                                 existed default to the original COGS framing. --}}
                                            @php $reason = $invoice->approval_reason ?? 'cogs_exceeds_revenue'; @endphp
                                            @if ($reason === 'discount_exceeds_vat')
                                                Discount &gt; VAT
                                            @elseif ($reason === 'credit_limit')
                                                <span class="badge badge-warning">Credit limit / days</span>
                                            @elseif ($reason === 'credit_limit_cogs')
                                                <span class="badge badge-warning">Credit limit / days</span> + COGS &gt; Revenue
                                            @elseif ($reason === 'scrap_sale')
                                                <span class="badge badge-warning">Scrap Sale</span>
                                            @else
                                                COGS &gt; Revenue
                                            @endif
                                        </td>
                                        <td class="text-end text-right">{{ number_format((float) $invoice->grand_total, $currencyDecimals ?? 2) }}</td>
                                        <td>
                                            <a href="{{ route('invoice.approval-view', $invoice->id) }}" class="btn btn-sm btn-primary">
                                                View
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center">No invoices are currently awaiting approval.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection
