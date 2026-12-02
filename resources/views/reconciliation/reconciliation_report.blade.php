{{-- resources/views/reconciliation/reconciliation_report.blade.php --}}
@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

{{-- ══════════════════════════════════════════════════════════════
     PRINT FILENAME  →  bank_reco_mmyy
     Hides the ERP header/sidebar, nav buttons, and company name.
     Sets the browser document title so Save-as-PDF uses it.
══════════════════════════════════════════════════════════════ --}}
@php
    $printTitle = 'bank_reco_' . $session->to_date->format('my');
@endphp

<script>
    // Override document title so the print dialog uses our filename
    document.title = '{{ $printTitle }}';
</script>

<style>
@media print {
    /* Hide all layout chrome: sidebar, navbar, topbar, action buttons */
    .sidebar,
    .sidebar-offcanvas,
    .navbar,
    nav,
    #report-actions,
    .footer,
    .btn,
    .newicon {
        display: none !important;
    }

    /* Strip all wrapper padding/margin so report fills the page */
    html, body {
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
    }
    .main-panel,
    .content-wrapper,
    .col-lg-12,
    .grid-margin,
    .stretch-card,
    .card,
    .card-body {
        margin: 0 !important;
        padding: 0 !important;
        border: none !important;
        box-shadow: none !important;
        width: 100% !important;
        float: none !important;
    }

    /* The report itself */
    #reconciliation-report {
        max-width: 100% !important;
        width: 100% !important;
        margin: 0 !important;
        padding: 4mm !important;
        font-size: 11px !important;
    }

    /* Repeat table header on every printed page */
    thead { display: table-header-group; }
    tfoot { display: table-footer-group; }

    /* Keep total / balance rows from splitting across pages */
    tr.no-break { page-break-inside: avoid; }

    /* Preserve background colours */
    * {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
}
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Reconciliation report</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body" id="report-actions">
                    <div class="d-flex justify-content-between align-items-center">
                        
                        <div>
                            <a href="{{ route('reconciliation.index') }}" class="btn btn-sm btn-secondary">
                                <i class="fa fa-arrow-left"></i> Back
                            </a>
                            <button onclick="printReport()" class="btn btn-sm btn-primary ml-2">
                                <i class="fa fa-print"></i> Print / Save PDF
                            </button>
                        </div>
                    </div>
                </div>

                <div class="card-body">
                    <div id="reconciliation-report" style="font-family: Arial, sans-serif; font-size: 12px; max-width: 960px; margin: 0 auto;">

                        {{-- ── Report title ── --}}
                        <h3 style="text-align:center; font-weight:bold; margin-bottom:14px; font-size:15px;">
                            Bank Reconciliation Report
                        </h3>

                        {{-- ── Bank name + date ── --}}
                        <table style="width:100%; margin-bottom:8px; font-size:12px;">
                            <tr>
                                <td><strong>Name: {{ $session->bankAccount->name ?? 'N/A' }}</strong></td>
                                <td style="text-align:right;">
                                    <strong>Date of Preparation : {{ $session->to_date->format('Y-n-j') }}</strong>
                                </td>
                            </tr>
                        </table>

                        {{-- ══════════════════════════════════════════════════════
                             MAIN RECONCILIATION TABLE
                             Columns: [#] [Bank statement description] [Amount] | [#] [Balance description] [Amount]
                        ══════════════════════════════════════════════════════ --}}
                        <table style="width:100%; border-collapse:collapse; border:1px solid #999; font-size:12px;">

                            {{-- Repeatable header (shows on every printed page) --}}
                            <thead>
                                <tr>
                                    <th style="border:1px solid #999; padding:5px 6px; background:#f0f0f0; width:4%;">#</th>
                                    <th style="border:1px solid #999; padding:5px 6px; background:#f0f0f0; width:38%;">Bank statements</th>
                                    <th style="border:1px solid #999; padding:5px 6px; background:#f0f0f0; width:10%; text-align:right;">Amount</th>
                                    <th style="border:1px solid #999; padding:5px 6px; background:#f0f0f0; width:4%;">#</th>
                                    <th style="border:1px solid #999; padding:5px 6px; background:#f0f0f0; width:34%;">Balance</th>
                                    <th style="border:1px solid #999; padding:5px 6px; background:#f0f0f0; width:10%; text-align:right;">Amount</th>
                                </tr>
                            </thead>

                            <tbody>

                                {{-- ── Opening balances ── --}}
                                <tr class="no-break">
                                    <td style="border:1px solid #999; padding:5px 6px;"></td>
                                    <td style="border:1px solid #999; padding:5px 6px;">Balance before Adjustments</td>
                                    <td style="border:1px solid #999; padding:5px 6px; text-align:right;">
                                        {{ number_format($session->closing_balance,$currencyDecimals ?? 2) }}
                                    </td>
                                    <td style="border:1px solid #999; padding:5px 6px;"></td>
                                    <td style="border:1px solid #999; padding:5px 6px;">Balance Before Adjustments</td>
                                    <td style="border:1px solid #999; padding:5px 6px; text-align:right;">
                                        {{ number_format($glBalance,$currencyDecimals ?? 2) }}
                                    </td>
                                </tr>

                                {{-- ── Section headers: ADD ── --}}
                                <tr>
                                    <td style="border:1px solid #999; padding:5px 6px;" colspan="3">
                                        <u>Add: Received in Ledger but not in Bank</u>
                                    </td>
                                    <td style="border:1px solid #999; padding:5px 6px;" colspan="3">
                                        <u>Add: Received by Bank but not in Ledger</u>
                                    </td>
                                </tr>

                                {{-- ── ADD rows (zip both collections) ── --}}
                                @php
                                    $addCount = max(count($depositInLedgerNotBank), count($depositInBankNotLedger), 5);
                                @endphp
                                @for($i = 0; $i < $addCount; $i++)
                                <tr>
                                    {{-- Left: GL receipt not yet on bank statement --}}
                                    <td style="border:1px solid #999; padding:4px 6px; text-align:center;">{{ $i+1 }}</td>
                                    <td style="border:1px solid #999; padding:4px 6px;">
                                        @if(isset($depositInLedgerNotBank[$i]))
                                            @php
                                                $glDep = $depositInLedgerNotBank[$i];
                                                $glDepDesc = $glDep->description ?? $glDep->narration ?? $glDep->reference_no ?? '';
                                            @endphp
                                            {{ $glDep->reference_no && $glDep->reference_no !== $glDepDesc ? $glDep->reference_no . ' - ' . $glDepDesc : $glDepDesc }}
                                            @if(!empty($glDep->matched_elsewhere_note))
                                                <br><span style="color:#b45309; font-size:11px;">{{ $glDep->matched_elsewhere_note }}</span>
                                            @endif
                                        @endif
                                    </td>
                                    <td style="border:1px solid #999; padding:4px 6px; text-align:right;">
                                        @if(isset($depositInLedgerNotBank[$i]))
                                            {{ number_format($depositInLedgerNotBank[$i]->outstanding_amount,$currencyDecimals ?? 2) }}
                                        @endif
                                    </td>
                                    {{-- Right: Bank deposit not yet in ledger --}}
                                    <td style="border:1px solid #999; padding:4px 6px; text-align:center;">{{ $i+1 }}</td>
                                    <td style="border:1px solid #999; padding:4px 6px;">
                                        @if(isset($depositInBankNotLedger[$i]))
                                            {{ $depositInBankNotLedger[$i]->description ?? '' }}
                                        @endif
                                    </td>
                                    <td style="border:1px solid #999; padding:4px 6px; text-align:right;">
                                        @if(isset($depositInBankNotLedger[$i]))
                                            {{ number_format($depositInBankNotLedger[$i]->display_remaining ?? ($depositInBankNotLedger[$i]->deposit - ($depositInBankNotLedger[$i]->matched_amount ?? 0)),$currencyDecimals ?? 2) }}
                                        @endif
                                    </td>
                                </tr>
                                @endfor

                                {{-- ── ADD totals ── --}}
                                <tr class="no-break">
                                    <td style="border:1px solid #999; padding:5px 6px;" colspan="2"
                                        style="text-align:right; font-weight:bold;">
                                        <strong style="float:right;">Total</strong>
                                    </td>
                                    <td style="border:1px solid #999; padding:5px 6px; text-align:right; font-weight:bold;">
                                        {{ number_format($totalDepositInLedgerNotBank,$currencyDecimals ?? 2) }}
                                    </td>
                                    <td style="border:1px solid #999; padding:5px 6px;" colspan="2">
                                        <strong style="float:right;">Total</strong>
                                    </td>
                                    <td style="border:1px solid #999; padding:5px 6px; text-align:right; font-weight:bold;">
                                        {{ number_format($totalDepositInBankNotLedger,$currencyDecimals ?? 2) }}
                                    </td>
                                </tr>

                                {{-- ── Section headers: LESS ── --}}
                                <tr>
                                    <td style="border:1px solid #999; padding:5px 6px;" colspan="3">
                                        <u>Less: Paid in Ledger, but not in bank</u>
                                    </td>
                                    <td style="border:1px solid #999; padding:5px 6px;" colspan="3">
                                        <u>Less: Paid by bank but not in Ledger</u>
                                    </td>
                                </tr>

                                {{-- ── LESS rows (zip both collections) ── --}}
                                @php
                                    $lessCount = max(count($paymentInLedgerNotBank), count($paymentInBankNotLedger), 10);
                                @endphp
                                @for($i = 0; $i < $lessCount; $i++)
                                <tr>
                                    {{-- Left: GL payment not yet on bank statement --}}
                                    <td style="border:1px solid #999; padding:4px 6px; text-align:center;">{{ $i+1 }}</td>
                                    <td style="border:1px solid #999; padding:4px 6px;">
                                        @if(isset($paymentInLedgerNotBank[$i]))
                                            @php
                                                $glPay = $paymentInLedgerNotBank[$i];
                                                $glPayDesc = $glPay->description ?? $glPay->narration ?? $glPay->reference_no ?? '';
                                            @endphp
                                            {{ $glPay->reference_no && $glPay->reference_no !== $glPayDesc ? $glPay->reference_no . ' - ' . $glPayDesc : $glPayDesc }}
                                            @if(!empty($glPay->matched_elsewhere_note))
                                                <br><span style="color:#b45309; font-size:11px;">{{ $glPay->matched_elsewhere_note }}</span>
                                            @endif
                                        @endif
                                    </td>
                                    <td style="border:1px solid #999; padding:4px 6px; text-align:right;">
                                        @if(isset($paymentInLedgerNotBank[$i]))
                                            {{ number_format($paymentInLedgerNotBank[$i]->outstanding_amount,$currencyDecimals ?? 2) }}
                                        @endif
                                    </td>
                                    {{-- Right: Bank withdrawal not yet in ledger --}}
                                    <td style="border:1px solid #999; padding:4px 6px; text-align:center;">{{ $i+1 }}</td>
                                    <td style="border:1px solid #999; padding:4px 6px;">
                                        @if(isset($paymentInBankNotLedger[$i]))
                                            {{ $paymentInBankNotLedger[$i]->description ?? '' }}
                                        @endif
                                    </td>
                                    <td style="border:1px solid #999; padding:4px 6px; text-align:right;">
                                        @if(isset($paymentInBankNotLedger[$i]))
                                            {{ number_format($paymentInBankNotLedger[$i]->display_remaining ?? ($paymentInBankNotLedger[$i]->withdrawal - ($paymentInBankNotLedger[$i]->matched_amount ?? 0)),$currencyDecimals ?? 2) }}
                                        @endif
                                    </td>
                                </tr>
                                @endfor

                                {{-- ── LESS totals ── --}}
                                <tr class="no-break">
                                    <td style="border:1px solid #999; padding:5px 6px;" colspan="2">
                                        <strong style="float:right;">Total</strong>
                                    </td>
                                    <td style="border:1px solid #999; padding:5px 6px; text-align:right; font-weight:bold;">
                                        {{ number_format($totalPaymentInLedgerNotBank,$currencyDecimals ?? 2) }}
                                    </td>
                                    <td style="border:1px solid #999; padding:5px 6px;" colspan="2">
                                        <strong style="float:right;">Total</strong>
                                    </td>
                                    <td style="border:1px solid #999; padding:5px 6px; text-align:right; font-weight:bold;">
                                        {{ number_format($totalPaymentInBankNotLedger,$currencyDecimals ?? 2) }}
                                    </td>
                                </tr>

                                {{-- ── Balance after Adjustments ── --}}
                                <tr class="no-break bal-row">
                                    <td colspan="2"
                                        style="border:1px solid #999; padding:7px 6px; font-weight:bold; background:#c8f7c5;">
                                        Balance after Adjustments
                                    </td>
                                    <td style="border:1px solid #999; padding:7px 6px; text-align:right; font-weight:bold; background:#c8f7c5;">
                                        {{ number_format($adjustedBankBalance,$currencyDecimals ?? 2) }}
                                    </td>
                                    <td colspan="2"
                                        style="border:1px solid #999; padding:7px 6px; font-weight:bold; background:#c8f7c5;">
                                        Balance after Adjustments
                                    </td>
                                    <td style="border:1px solid #999; padding:7px 6px; text-align:right; font-weight:bold; background:#c8f7c5;">
                                        {{ number_format($adjustedGlBalance,$currencyDecimals ?? 2) }}
                                    </td>
                                </tr>

                            </tbody>
                        </table>

                        {{-- ── Difference / reconciled notice ── --}}
                        @if(abs($adjustedBankBalance - $adjustedGlBalance) > 0.01)
                        <div style="margin-top:10px; padding:7px 12px; background:#fff3cd; border:1px solid #ffc107; border-radius:4px; color:#856404; font-size:12px;">
                            <strong>⚠ Difference: {{ number_format(abs($adjustedBankBalance - $adjustedGlBalance),$currencyDecimals ?? 2) }}</strong>
                            — The two balances do not match. Please review unmatched items.
                        </div>
                        @else
                        <div style="margin-top:10px; padding:7px 12px; background:#d4edda; border:1px solid #28a745; border-radius:4px; color:#155724; font-size:12px;">
                            <strong>✔ Reconciled</strong> — Both balances agree at {{ number_format($adjustedBankBalance,$currencyDecimals ?? 2) }}.
                        </div>
                        @endif

                        {{-- ── Footer meta ── --}}
                        <table style="width:100%; margin-top:14px; font-size:11px; color:#555;">
                            <tr>
                                <td>Period: {{ $session->from_date->format('d-m-Y') }} to {{ $session->to_date->format('d-m-Y') }}</td>
                                <td style="text-align:center;">Status: <strong>{{ ucfirst($session->status) }}</strong></td>
                                <td style="text-align:right;">
                                    @if($session->completed_by)
                                        Completed by: {{ $session->completedBy->name ?? '' }}
                                        on {{ $session->completed_at->format('d-m-Y') }}
                                    @endif
                                </td>
                            </tr>
                        </table>

                    </div>{{-- #reconciliation-report --}}
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function printReport() {
    // Set filename via title, then restore after print dialog closes
    var original = document.title;
    document.title = '{{ $printTitle }}';
    window.print();
    document.title = original;
}
</script>

@endsection
