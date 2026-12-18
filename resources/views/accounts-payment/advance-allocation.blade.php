@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('accounts-payment._style')
<style>
  .required:after { 
    content:" *";
    color: red;
  }
  .available-badge {
    background-color: #28a745;
    color: white;
    padding: 3px 8px;
    border-radius: 4px;
    font-size: 12px;
  }
  .allocation-row {
    background-color: #f8f9fa;
  }
  .text-right {
    text-align: right;
  }
  /* (2026-11-20) party summary as equal tiles (label above value, all aligned), and equal-size action buttons */
  .ap-sum { display:grid; grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); gap:10px; margin-bottom:18px; }
  .ap-sum > div { background:#fff; border:1px solid var(--line, #e5e7eb); border-radius:12px; padding:10px 14px; min-width:0; }
  .ap-sum > div:first-child { border-left:4px solid var(--accent, #4f46e5); }
  .ap-sum span { display:block; font-size:.68rem; font-weight:700; letter-spacing:.04em; text-transform:uppercase; color:#6b7280; margin-bottom:3px; }
  .ap-sum b { display:block; font-size:1rem; color:var(--ink, #111827); font-variant-numeric:tabular-nums; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
  .ap-sum .num b { text-align:right; }
  .ap-sum .good b { color:#047857; }
  .ap-actions { gap:10px; }
  .ap-actions .btn { height:46px; min-width:150px; padding:0 22px !important; display:inline-flex !important; align-items:center; justify-content:center; gap:6px;
                     font-size:.92rem !important; line-height:1 !important; border-radius:10px !important; margin:0 !important; }
  .party-info {
    background-color: #e9ecef;
    padding: 15px;
    border-radius: 5px;
    margin-bottom: 20px;
    border-left: 4px solid #007bff;
  }
  .info-label {
    font-weight: 600;
    color: #495057;
  }
  .info-value {
    font-weight: 500;
    color: #007bff;
  }
  .table th {
    background-color: #f8f9fa;
    font-weight: 600;
  }
  .select2-container {
    width: 100% !important;
  }
  .btn-filter {
    background-color: #6c757d;
    color: white;
    padding: 8px 20px;
  }
  .btn-filter:hover {
    background-color: #5a6268;
    color: white;
  }
  .total-row {
    background-color: #e9ecef;
    font-weight: 600;
  }
  .allocated-badge {
    background-color: #17a2b8;
    color: white;
    padding: 3px 8px;
    border-radius: 4px;
    font-size: 11px;
    margin-left: 5px;
  }
  .invoice-row-allocated {
    background-color: #d4edda;
  }
  .summary-card {
    border-left: 4px solid #28a745;
    background-color: #f8f9fa;
    padding: 15px;
    border-radius: 5px;
    margin-bottom: 20px;
  }
  .loading-spinner {
    display: inline-block;
    width: 1rem;
    height: 1rem;
    border: 2px solid #f3f3f3;
    border-top: 2px solid #3498db;
    border-radius: 50%;
    animation: spin 1s linear infinite;
  }
  @keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
  }
  .negative-allowed {
    border-left: 3px solid #ffc107;
  }
  .info-icon {
    cursor: help;
    margin-left: 5px;
    color: #6c757d;
  }
  .allocated-info {
    font-size: 12px;
    margin-top: 5px;
    padding: 5px;
    background-color: #e9ecef;
    border-radius: 3px;
  }
  .invoice-allocate-amount {
    transition: all 0.2s;
  }
  .invoice-allocate-amount.allocated {
    background-color: #e9ecef;
    border-color: #28a745;
  }
  /* Dr/Cr badges — same pattern used on the payment-allocation and receipt
     screens, so this reads the same way: an unsigned figure with a small
     Dr/Cr badge instead of a raw +/- sign. Accounts Payable/Receivable are
     credit/debit-normal per party type, but the convention here matches the
     other two screens exactly: a row that INCREASES what's owed shows CR,
     a row that DECREASES it (e.g. a refund/credit-type allocation) shows DR. */
  .badge-dr, .badge-cr {
    display: inline-block;
    font-size: 0.64rem;
    font-weight: 700;
    padding: 0.12rem 0.4rem;
    border-radius: 4px;
    margin-left: 0.4rem;
    letter-spacing: 0.03em;
    vertical-align: middle;
  }
  .badge-dr { background: #eef2ff; color: #4338ca; }
  .badge-cr { background: #fef2f2; color: #b91c1c; }
  .amount-figure {
    font-variant-numeric: tabular-nums;
    font-weight: 500;
  }
  /* Allocate Amount: magnitude-only input (min=0) with a fixed Dr/Cr
     direction badge — the user never types a sign, same UX as Collected
     Amount / Paid on the other two screens. */
  .allocate-amount-wrap {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    justify-content: flex-end;
    width: 100%;
  }
  .allocate-direction-badge {
    display: inline-block;
    font-size: 0.64rem;
    font-weight: 700;
    padding: 0.12rem 0.4rem;
    border-radius: 4px;
    letter-spacing: 0.03em;
    flex-shrink: 0;
  }
  input[type=number].invoice-allocate-amount::-webkit-outer-spin-button,
  input[type=number].invoice-allocate-amount::-webkit-inner-spin-button {
    -webkit-appearance: none;
    margin: 0;
  }
  input[type=number].invoice-allocate-amount {
    -moz-appearance: textfield;
  }
  .ap-filter { background:var(--soft); border:1px solid var(--line); border-radius:12px; padding:14px 16px 4px; }
  .ap-form .party-info { background:#fff; border:1px solid var(--line); border-left:4px solid var(--accent); border-radius:12px; }
  .ap-form .info-value { color:var(--accent); font-weight:700; }
  .ap-form .summary-card { background:#fff; border:1px solid var(--line); border-left:4px solid var(--good); border-radius:12px; }
  .ap-form h5 { font-size:.9rem; font-weight:700; }
  .ap-form .available-badge { background:var(--good-soft); color:var(--good); font-weight:700; border-radius:999px; }
  .ap-form .invoice-row-allocated td { background:#effaf4 !important; }
  .backicon {
    font-size: 1.4rem;
    color: #6c757d;
    line-height: 1;
  }
  .backicon:hover { color: #343a40; }

  /* (2026-11-20) modern look: numbered step headings with a chip, tables in rounded frames, chips readable (shared tokens) */
  .ap-form .ap-step { display:flex; align-items:center; flex-wrap:wrap; gap:10px; margin:22px 0 10px; font-size:.95rem; font-weight:700; color:var(--mz-ink); }
  .ap-form .ap-step .n { width:26px; height:26px; border-radius:50%; background:var(--mz-accent); color:#fff; display:inline-flex; align-items:center; justify-content:center; font-size:.78rem; flex:none; }
  .ap-form .ap-step .ap-chip { margin-left:auto; }
  .ap-form .ap-chip { display:inline-flex; align-items:center; gap:6px; padding:5px 12px; border-radius:999px; font-size:.78rem; font-weight:700;
                      background:var(--mz-info-soft); color:var(--mz-info); font-variant-numeric:tabular-nums; white-space:nowrap; }
  .ap-form .ap-chip.good { background:var(--mz-good-soft); color:var(--mz-good); }
  .ap-form .ap-chip.mute { background:var(--mz-neutral-soft); color:var(--mz-neutral); }
  .ap-form .ap-chip .text-warning { color:var(--mz-amber) !important; }
  .ap-form .ap-chip b { font-weight:800; }
  .ap-form .ap-chip.bg-success { background:var(--mz-good-soft) !important; color:var(--mz-good) !important; }
  .ap-form .ap-chip.bg-secondary, .ap-form .ap-chip.bg-info { background:var(--mz-neutral-soft) !important; color:var(--mz-neutral) !important; }
  .ap-form .table-responsive.ap-frame { margin-top:0 !important; }
  .ap-form .advance-radio { width:17px; height:17px; accent-color:var(--mz-accent); cursor:pointer; }
  .ap-form #advancesTable tbody tr:has(.advance-radio:checked) td { background:var(--mz-info-soft) !important; }
  .ap-form .ap-total { background:var(--mz-soft); border:1px solid var(--mz-line); border-radius:12px; padding:12px 16px; }
  .ap-form .ap-total label { margin-bottom:4px; }
  .ap-form .ap-total #total_allocated_amount { border:0 !important; background:transparent !important; padding:0 !important; height:auto;
                      font-size:1.35rem; font-weight:800; color:var(--mz-ink); font-variant-numeric:tabular-nums; }
  .ap-form .summary-card h6 { font-size:.8rem; font-weight:700; color:var(--mz-ink); }
  .ap-form .badge-dr { background:var(--mz-info-soft); color:var(--mz-info); border-radius:999px; }
  .ap-form .badge-cr { background:var(--mz-bad-soft); color:var(--mz-bad); border-radius:999px; }
  .ap-form .available-badge { padding:3px 10px; font-size:.78rem; }
  .ap-form .ap-sum span { color:var(--mz-label-color); }
  .ap-form .ap-sum .good b { color:var(--mz-good); }
</style>

<div class="main-panel mz-panel">
    <div class="content-wrapper">
        <div class="mz ap-form">
            <div class="mz-hero">
                <div><h1>Allocate an advance</h1><p>Use a {{ strtolower($accountType ?? 'supplier') }} advance payment against open bills</p></div>
                <div class="mz-right">
                    <a href="{{ url('accounts-payment/create') }}" class="mz-hb"><i class="mdi mdi-plus"></i> New payment</a>
                    @include('partials.back-link', ['url' => url('accounts-payment')])
                </div>
            </div>
            <div class="mz-card">
                <div class="ap-body">

                    <!-- Filter Form -->
                    <div class="filter-section ap-filter mb-3">
                        <form id="advanceFilterForm" method="GET" action="{{ url('accounts-payment-advance-allocation') }}">
                            @if(($b0 = (string) request('back')) !== '' && str_starts_with($b0, '/') && !str_starts_with($b0, '//'))<input type="hidden" name="back" value="{{ $b0 }}">@endif
                            @csrf
                            <div class="row">
                                <!-- Party Type -->
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="required">Party Type</label>
                                        <select class="form-control" id="account_type" name="account_type" required>
                                            <option value="">Select Type</option>
                                            <option value="Supplier" {{ request('account_type') == 'Supplier' ? 'selected' : '' }}>Supplier</option>
                                            <option value="Employee" {{ request('account_type') == 'Employee' ? 'selected' : '' }}>Employee</option>
                                        </select>
                                    </div>
                                </div>

                                <!-- Party -->
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="required">Party</label>
                                        <select class="form-control select2" id="party_id" name="party_id" required>
                                            <option value="">Select {{ ucfirst(request('account_type', 'Party')) }}</option>
                                            @forelse((collect($parties ?? [])->sortBy(fn($p) => strtolower($p->name ?? ''))->values()) as $party)
                                                <option value="{{ $party->id }}" 
                                                    {{ request('party_id') == $party->id ? 'selected' : '' }}>
                                                    {{ $party->name }}
                                                    @if(isset($party->code) && $party->code)
                                                        ({{ $party->code }})
                                                    @endif
                                                </option>
                                            @empty
                                                <option value="" disabled>No parties found</option>
                                            @endforelse
                                        </select>
                                    </div>
                                </div>

                                <!-- Filter Button -->
                                <div class="col-md-4 d-flex align-items-end">
                                    <div class="form-group w-100">
                                        <button type="submit" class="btn btn-primary w-100" id="filterBtn">
                                            <i class="mdi mdi-filter"></i> Filter
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>

                    <!-- Display Messages -->
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="mdi mdi-check-circle"></i> {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @if(session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="mdi mdi-alert-circle"></i> {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @if(isset($advances) && count($advances) > 0 && $partyId)
                                                <!-- (2026-11-20) party summary -->
                        <div class="ap-sum">
                            <div class=""><span>Party</span><b>{{ $partyName ?? 'N/A' }}</b></div>
                            <div class="num"><span>Total advances</span><b>{{ number_format($totalAdvances ?? 0, $currencyDecimals ?? 2) }}</b></div>
                            <div class="num"><span>Used advances</span><b>{{ number_format($usedAdvances ?? 0, $currencyDecimals ?? 2) }}</b></div>
                            <div class="num"><span>Available balance</span><b>{{ number_format($availableBalance ?? 0, $currencyDecimals ?? 2) }}</b></div>
                        </div>

                        <!-- Main Allocation Form -->
                        @php $apBack = (($b = (string) request('back')) !== '' && str_starts_with($b, '/') && !str_starts_with($b, '//')) ? $b : null; @endphp
                        <form action="{{ route('accounts-payment.store-advance-allocation') }}" method="POST" id="allocationForm">
                            @if($apBack)<input type="hidden" name="back" value="{{ $apBack }}">@endif
                            @csrf
                            <input type="hidden" name="account_type" value="{{ $accountType }}">
                            <input type="hidden" name="party_id" value="{{ $partyId }}">
                            <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

                            <!-- FIXED: no idempotency protection existed on this
                                 form at all, unlike the sibling payment-create
                                 form (create_blade.php). Same pattern here — a
                                 fresh UUID per page load, checked server-side
                                 against a short-lived cache key in
                                 storeAdvanceAllocation() to reject an accidental
                                 double-submit (double-click, back-button resubmit,
                                 network retry). -->

                            <!-- Allocation Details -->
                            <div class="row mb-4">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="required">Allocation Date</label>
                                        <input type="date" class="form-control" name="allocation_date" 
                                               required value="{{ date('Y-m-d') }}" max="{{ date('Y-m-d') }}">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label>Reference No</label>
                                        <input type="text" class="form-control" name="reference_no" 
                                               placeholder="Enter reference if any">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label>Narration</label>
                                        <input type="text" class="form-control" name="narration" 
                                               placeholder="Enter remarks" maxlength="255">
                                    </div>
                                </div>
                            </div>

                            <!-- Section 1: Advances Table -->
                            <div class="ap-step"><span class="n">1</span> Pick what to use: advance payments <span class="ap-chip good"><i class="mdi mdi-wallet-outline"></i> Total available <b>{{ number_format($availableBalance ?? 0,$currencyDecimals ??  2) }}</b></span></div>
                            <div class="table-responsive ap-frame">
                                <table class="table table-bordered table-hover" id="advancesTable">
                                    <thead class="table-light">
                                      
                                            <th width="5%">Select</th>
                                            <th width="15%">Voucher No</th>
                                            <th width="10%">Date</th>
                                            <th width="12%" class="text-right">Original Amount</th>
                                            <th width="12%" class="text-right">Used Amount</th>
                                            <th width="12%" class="text-right">Available Balance</th>
                                            <th width="34%" class="text-right">Selected Advance Amount</th>
                                        </tr>
                                    </thead>
                                   <tbody>
    @php $totalAvailable = 0; @endphp
    @forelse($advances as $advance)
        @php
            $available = $advance->amount - $advance->used_amount;
            // Skip if available is 0 or less
            if ($available <= 0) continue;
            $totalAvailable += $available;
        @endphp
        <tr class="advance-row" data-advance-id="{{ $advance->id }}" data-available="{{ $available }}">
            <td class="text-center">
                <input type="radio" class="advance-radio" 
                    name="selected_advance" 
                    value="{{ $advance->id }}"
                    data-available="{{ $available }}"
                    data-voucher="{{ $advance->voucher_no }}">
            </td>
            <td>
                <strong>{{ $advance->voucher_no }}</strong>
            </td>
            <td>{{ \Carbon\Carbon::parse($advance->in_date)->format('d-m-Y') }}</td>
            <td class="text-right">{{ number_format($advance->amount,$currencyDecimals ?? 2) }}</td>
            <td class="text-right">{{ number_format($advance->used_amount,$currencyDecimals ?? 2) }}</td>
            <td class="text-right">
                <span class="available-badge">{{ number_format($available,$currencyDecimals ?? 2) }}</span>
            </td>
            <td class="text-right">
                <input type="text" 
                    class="form-control form-control-sm selected-advance-amount text-right" 
                    id="advance-amount-{{ $advance->id }}"
                    data-advance-id="{{ $advance->id }}"
                    data-max="{{ $available }}"
                    readonly
                    value="{{ number_format($available,$currencyDecimals ?? 2) }}">
                <small class="text-muted">Remaining Balance</small>
            </td>
        </tr>
    @empty
        <tr>
            <td colspan="7" class="text-center text-muted py-3">
                No advance payments found for this party
            </td>
        </tr>
    @endforelse
</tbody>
                                </table>
                            </div>

                            <!-- Section 2: Outstanding Invoices for Allocation -->
                            <div class="ap-step"><span class="n">2</span> Allocate to open invoices <span class="ap-chip mute" id="selectedAdvanceInfo">No advance selected</span></div>
                            <div class="table-responsive ap-frame">
                                
                                <table class="table table-bordered table-hover" id="outstandingInvoicesTable">
                                    <thead class="table-light">
                                        <tr>
                                            <th width="12%">Invoice No</th>
                                            <th width="8%">Date</th>
                                            <th width="10%" class="text-right">Invoice Amount</th>
                                            <th width="10%" class="text-right">Paid Amount</th>
                                            <th width="10%" class="text-right">Balance</th>
                                            <th width="20%" class="text-right">Allocate Amount</th>
                                            <th width="30%">Allocation Details</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @php
                                            // Renders a signed amount as an unsigned figure + Dr/Cr badge instead
                                            // of a raw +/- sign — matches create_blade.php / new_blade.php exactly.
                                            // Accounts Payable/Receivable convention: a row that INCREASES what's
                                            // owed shows CR, one that DECREASES it (e.g. a refund/credit-type
                                            // allocation) shows DR. Defined here, OUTSIDE the @if below, since
                                            // the tfoot further down uses it unconditionally regardless of
                                            // whether $openInvoices is set/non-empty.
                                            $drCr = function ($value) {
                                                $formatted = number_format(abs($value), $currencyDecimals ?? 2);
                                                $isCredit = $value < 0;
                                                $badgeClass = $isCredit ? 'badge-cr' : 'badge-dr';
                                                $badgeText = $isCredit ? 'CR' : 'DR';
                                                return '<span class="amount-figure">' . $formatted . '</span><span class="' . $badgeClass . '">' . $badgeText . '</span>';
                                            };
                                        @endphp
                                        @if(isset($openInvoices) && count($openInvoices) > 0)
                                            @foreach($openInvoices as $invoice)
                                                @php
                                                    // FIXED: was abs($invoice->amount) - abs($invoice->paid), which is
                                                    // always non-negative regardless of the invoice's own sign — lost
                                                    // the Dr/Cr distinction entirely and mismatched the AJAX-loaded
                                                    // version's calculation (invoice.amount - invoice.paid, signed).
                                                    // Now computed identically on both paths.
                                                    $balance = $invoice->amount - $invoice->paid;
                                                @endphp
                                                <tr id="invoice-row-{{ $invoice->id }}" class="invoice-row">
                                                    <td>
                                                        <strong>{{ $invoice->invoice_no }}</strong>
                                                        <input type="hidden" class="invoice-id" value="{{ $invoice->id }}">
                                                        <input type="hidden" class="invoice-balance-hidden" value="{{ $balance }}">
                                                    </td>
                                                    <td>{{ \Carbon\Carbon::parse($invoice->invoice_date)->format('d-m-Y') }}</td>
                                                    <td class="text-right">{!! $drCr($invoice->amount) !!}</td>
                                                    <td class="text-right paid-amount-display" id="paid-display-{{ $invoice->id }}" data-original-paid="{{ $invoice->paid }}">
                                                        {!! $drCr($invoice->paid) !!}
                                                    </td>
                                                    <td class="text-right invoice-balance" data-balance="{{ $balance }}" data-original-balance="{{ $balance }}">
                                                        <span class="balance-display">{!! $drCr($balance) !!}</span>
                                                    </td>
                                                    <td class="text-right">
                                                        <!-- Magnitude-only input (min=0) with a fixed Dr/Cr direction
                                                             badge — same UX as Paid on the payment-allocation screen and
                                                             Collected Amount on the receipt screen: the user never types
                                                             a sign. Underlying handler (attachInvoiceEventHandlers)
                                                             already derives the correct sign from this row's own
                                                             balance regardless of what's typed, so this is purely a
                                                             display/UX change, not a logic change. -->
                                                        <div class="allocate-amount-wrap">
                                                            <span class="{{ $balance < 0 ? 'badge-cr' : 'badge-dr' }} allocate-direction-badge">{{ $balance < 0 ? 'CR' : 'DR' }}</span>
                                                            <input type="number" 
                                                                   step="0.01" 
                                                                   min="0"
                                                                   class="form-control form-control-sm invoice-allocate-amount text-right" 
                                                                   id="amount-{{ $invoice->id }}"
                                                                   data-invoice-id="{{ $invoice->id }}"
                                                                   data-invoice-balance="{{ $balance }}"
                                                                   placeholder="Enter amount"
                                                                   value="0"
                                                                   disabled>
                                                        </div>
                                                    </td>
                                                    <td class="allocation-details" id="allocation-details-{{ $invoice->id }}">
                                                        <span class="badge bg-secondary">Pending</span>
                                                    </td>
                                                </tr>
                                                
                                                <!-- Hidden row for form submission -->
                                                <tr id="allocation-hidden-{{ $invoice->id }}" class="allocation-hidden-row" style="display: none;">
                                                    <td colspan="7">
                                                        <input type="hidden" name="invoice_advance[{{ $invoice->id }}]" class="hidden-advance-id" value="">
                                                        <input type="hidden" name="invoice_amount[{{ $invoice->id }}]" class="hidden-amount" value="0">
                                                        <input type="hidden" name="allocation_type[{{ $invoice->id }}]" class="hidden-allocation-type" value="">
                                                    </td>
                                                </tr>
                                            @endforeach
                                        @else
                                            <tr>
                                                <td colspan="7" class="text-center text-muted py-3">
                                                    Select a party to view outstanding invoices
                                                </td>
                                            </tr>
                                        @endif
                                    </tbody>
                                    <tfoot class="table-light">
                                        <tr>
                                            <th colspan="2" class="text-end">Total Outstanding:</th>
                                            <th class="text-right">{!! isset($openInvoices) ? $drCr($openInvoices->sum('amount')) : '<span class="amount-figure">0.00</span><span class="badge-dr">DR</span>' !!}</th>
                                            <th class="text-right">{!! isset($openInvoices) ? $drCr($openInvoices->sum('paid')) : '<span class="amount-figure">0.00</span><span class="badge-dr">DR</span>' !!}</th>
                                            <th class="text-right total-balance">{!! $drCr($totalOutstanding ?? 0) !!}</th>
                                            <th colspan="2"></th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>

                            <!-- Allocation Summary Card -->
                            <div class="summary-card mt-4" id="allocationSummary" style="display: none;">
                                <div class="row">
                                    <div class="col-md-12">
                                        <h6><i class="mdi mdi-information"></i> Current Allocations Summary</h6>
                                        <div id="allocationSummaryContent"></div>
                                    </div>
                                </div>
                            </div>

                            <!-- Total and Submit -->
                            <div class="row mt-4 pt-3 border-top">
                                <div class="col-md-6">
                                    <div class="form-group ap-total">
                                        <label class="font-weight-bold">Total Allocation Amount</label>
                                        <div class="input-group">
                                            <!-- FIXED: was a plain text input showing the raw signed total
                                                 (e.g. "-500.00" for a net refund) — no way to embed a badge
                                                 inside an <input>'s own value, so this is now magnitude-only
                                                 with a companion badge span, same convention as every other
                                                 amount on this page. The input keeps its name/id and still
                                                 gets submitted — updateTotalAllocation() now writes the
                                                 magnitude here and the sign into the hidden
                                                 total_allocation_direction field alongside it, matching the
                                                 magnitude+type-string pattern this file already uses for
                                                 per-invoice allocations (hidden-amount/hidden-allocation-type). -->
                                            <input type="text" class="form-control form-control-lg font-weight-bold" 
                                                   id="total_allocation" name="total_allocation" readonly value="0">
                                            <span class="input-group-text total-allocation-badge badge-dr" id="total_allocation_badge">DR</span>
                                            <input type="hidden" id="total_allocation_direction" name="total_allocation_direction" value="DR">
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 text-end d-flex align-items-end justify-content-end ap-actions">
                                    <button type="submit" class="btn btn-success btn-lg" id="submitBtn" disabled>
                                        <i class="mdi mdi-check"></i> Confirm Allocation
                                    </button>
                                    <a href="{{ $apBack ?: url('accounts-payment') }}" class="btn btn-secondary btn-lg">
                                        <i class="mdi mdi-cancel"></i> Cancel
                                    </a>
                                </div>
                            </div>
                        </form>

                    @elseif(request()->has('party_id') && request()->party_id != '')
                        <div class="alert alert-info text-center py-4">
                            <i class="mdi mdi-information-outline" style="font-size: 48px;"></i>
                            <h5 class="mt-3">No advance payments found for this party</h5>
                            <p class="mb-0">Please check another party or create a new advance payment first.</p>
                        </div>
                    @elseif(request()->has('account_type') && request()->account_type != '')
                        <div class="alert alert-warning text-center py-4">
                            <i class="mdi mdi-alert" style="font-size: 48px;"></i>
                            <h5 class="mt-3">Please select a party</h5>
                            <p class="mb-0">Choose a party from the dropdown to view available advances.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script>
       const currencyDecimals = {{ $currencyDecimals ?? 2 }};

// Helper function to format currency
function formatCurrency(value) {
    if (isNaN(value) || value === null) return '0.' + '0'.repeat(currencyDecimals);
    return value.toFixed(currencyDecimals);
}
$(document).ready(function() {
    // Initialize Select2 for party dropdown
    if ($.fn.select2) {
        $('.select2').select2({
            placeholder: 'Select an option',
            allowClear: true,
            width: '100%'
        });
    }

    // FIXED: the Party dropdown (#party_id) is entirely server-rendered
    // from $parties, built once per full page load from request('account_type')
    // — it never refreshed just from switching this dropdown, only a real
    // form submission (the "Filter" button) ever re-queried the right
    // parties. Switching types without submitting left whatever party list
    // came from the LAST full load sitting there under a mismatched label
    // (confirmed: selecting Supplier still showed Employees from a
    // previous load). Now auto-submits the filter form on a genuine user
    // change, so the party list actually refreshes — matching what
    // clicking "Filter" already did, just automatic. Guarded against
    // resubmitting on the initial .trigger('change') below (which fires
    // once at page-ready purely to set the enable/disable state) by
    // comparing against the value the page was actually loaded with.
    const initialAccountType = '{{ request('account_type') }}';
    $('#account_type').on('change', function() {
        if ($(this).val()) {
            $('#party_id').prop('disabled', false);
        } else {
            $('#party_id').prop('disabled', true).val('').trigger('change');
        }
        if ($(this).val() !== initialAccountType) {
            $('#advanceFilterForm').submit();
        }
    }).trigger('change');

    // ============ ADVANCE SELECTION HANDLER ============
    let selectedAdvanceId = null;
    let selectedAdvanceAmount = 0;
    let selectedAdvanceVoucher = '';
    let totalAllocatedAmount = 0;
    let isInvoiceSelected = false;

    // Function to update total allocation display
    function updateTotalAllocation() {
        let total = 0;       // magnitude only, for the input's own value/validation
        let signedTotal = 0; // for the DR/CR badge — see note below
        
        // Sum all allocated amounts from hidden fields
        $('.hidden-amount').each(function() {
            const magnitude = parseFloat($(this).val()) || 0;
            total += magnitude;

            // .hidden-amount always stores a MAGNITUDE (see the canonical
            // input handler — absoluteAmount, never signed); the actual
            // direction lives separately in the sibling .hidden-allocation-
            // type field ('payment' or 'refund'). A naive sum of
            // .hidden-amount alone can never be negative, so the badge
            // would always show DR even for a pure refund allocation —
            // pairing with .hidden-allocation-type here gives the correct
            // sign for display.
            const type = $(this).closest('tr').find('.hidden-allocation-type').val();
            signedTotal += (type === 'refund') ? -magnitude : magnitude;
        });
        
        totalAllocatedAmount = total;
        
        // Update the total allocation field — magnitude only (matches every
        // other amount on this page now), with its own badge + hidden
        // direction field alongside it (see the input's markup above).
        $('#total_allocation').val(total.toFixed(currencyDecimals));
        const isCredit = signedTotal < 0;
        $('#total_allocation_badge')
            .removeClass('badge-dr badge-cr')
            .addClass(isCredit ? 'badge-cr' : 'badge-dr')
            .text(isCredit ? 'CR' : 'DR');
        $('#total_allocation_direction').val(isCredit ? 'CR' : 'DR');
        
        // Calculate and update remaining balance
        if (selectedAdvanceId) {
            const remainingBalance = selectedAdvanceAmount - totalAllocatedAmount;
            $(`#advance-amount-${selectedAdvanceId}`).val(remainingBalance.toFixed(currencyDecimals));
            
            // If remaining balance is 0, disable further allocations
            if (remainingBalance <= 0.01) { // Small tolerance for floating point
                $('#selectedAdvanceInfo').html(`
                    <i class="mdi mdi-bank"></i> 
                    Selected: ${selectedAdvanceVoucher} | 
                    <span class="text-warning">Fully Utilized (0.00)</span>
                `);
                
                // FIXED: this used to disable EVERY currently-enabled field
                // with no exclusion — including the field the user is
                // actively typing into right now. Since typing/autofilling
                // the full allocated amount commonly consumes the ENTIRE
                // remaining advance on the very first keystroke,
                // remainingBalance hit 0 immediately and this locked the
                // field mid-edit, before the user could ever adjust or
                // finish typing it. Now excludes any field that currently
                // holds a real allocation (non-zero value) — that's the
                // field responsible for consuming the advance, and the user
                // needs to keep being able to adjust it (e.g. reduce it to
                // free up remaining advance for another invoice, or fix a
                // typo). Only fields that are STILL at zero (never touched)
                // get locked out once there's nothing left to give them.
                $('.invoice-allocate-amount:not(:disabled)').each(function() {
                    const currentValue = parseFloat($(this).val()) || 0;
                    if (currentValue === 0 && !$(this).prop('disabled')) {
                        $(this).prop('disabled', true);
                    }
                });
                
                $(`#advance-amount-${selectedAdvanceId}`).addClass('bg-warning');
            } else {
                // Update remaining balance info
                $('#selectedAdvanceInfo').html(`
                    <i class="mdi mdi-bank"></i> 
                    Selected: ${selectedAdvanceVoucher} | 
                    Remaining: ${remainingBalance.toFixed(currencyDecimals)}
                `);
            }
        }
        
        const remainingBalance = selectedAdvanceAmount - totalAllocatedAmount;

    // FIXED: was `Math.abs(remainingBalance) > 0.01` — required the ENTIRE
    // selected advance to be consumed before Submit ever enabled. A
    // disabled button suppresses the click/submit event completely in the
    // browser, so a valid partial allocation (using only part of the
    // advance, leaving the rest for later) produced zero visible feedback
    // and nothing reached the server or the logs — confirmed exactly this
    // symptom. Now enabled as soon as there's a real (non-zero) allocation,
    // regardless of whether the full advance is used.
    $('#submitBtn').prop('disabled', totalAllocatedAmount <= 0.01);
        
        // Update allocation summary
        updateAllocationSummary();
    }

    // Handle advance selection via radio button
    $('.advance-radio').on('change', function() {
        if ($(this).is(':checked')) {
            selectedAdvanceId = $(this).val();
            selectedAdvanceAmount = parseFloat($(this).data('available'));
            selectedAdvanceVoucher = $(this).data('voucher');
            
            // Reset total allocated amount when selecting new advance
            totalAllocatedAmount = 0;
            
            // Update info display
            $('#selectedAdvanceInfo').html(`
                <i class="mdi mdi-bank"></i> 
                Selected: ${selectedAdvanceVoucher} | 
                Remaining: ${selectedAdvanceAmount.toFixed(currencyDecimals)}
            `).removeClass('bg-secondary').addClass('bg-success');
            
            // Reset all allocation hidden fields
            $('.hidden-amount').val(0);
            $('.hidden-advance-id').val('');
            $('.hidden-allocation-type').val('');
            
            // Reset all invoice displays
            $('.invoice-row').removeClass('invoice-row-allocated');
            $('.invoice-allocate-amount').each(function() {
                const invoiceBalance = parseFloat($(this).data('invoice-balance'));
                const invoiceId = $(this).data('invoice-id');
                
                $(this).prop('disabled', false)
                       .val(0)
                       .removeClass('bg-light allocated')
                       .prop('readonly', false);
                
                // Reset allocation details
                $(`#allocation-details-${invoiceId}`).html('<span class="badge bg-secondary">Pending</span>');
                
                // Reset paid display — FIXED: was .text(plain formatted
                // number), which strips the Dr/Cr badge entirely. This
                // reset path (advance radio selection) is separate from the
                // one inside attachInvoiceEventHandlers() and was missed
                // when the badge work was done there. Now uses drCrHtml()
                // + .html() like every other amount display on this page.
                const originalPaid = parseFloat($(this).closest('tr').find('.paid-amount-display').data('original-paid')) || 
                                    parseFloat($(this).closest('tr').find('.paid-amount-display').text().replace(/,/g, ''));
                $(`#paid-display-${invoiceId}`).html(drCrHtml(originalPaid));
                
                // Reset balance display — same fix as paid display above.
                const originalBalance = parseFloat($(this).data('invoice-balance'));
                $(`#invoice-row-${invoiceId}`).find('.balance-display').html(drCrHtml(originalBalance));
                $(this).data('invoice-balance', originalBalance);
            });
            
            // Update total allocation display — also reset the badge (was
            // left showing a stale DR/CR from before this reset otherwise).
            $('#total_allocation').val('0');
            $('#total_allocation_badge').removeClass('badge-cr').addClass('badge-dr').text('DR');
            $('#total_allocation_direction').val('DR');
            updateAllocationSummary();
        } else {
            // Clear selection
            selectedAdvanceId = null;
            selectedAdvanceAmount = 0;
            selectedAdvanceVoucher = '';
            totalAllocatedAmount = 0;
            $('#selectedAdvanceInfo').html('No advance selected').removeClass('bg-success').addClass('bg-secondary');
            
            // Disable all invoice allocation fields
            $('.invoice-allocate-amount').each(function() {
                $(this).prop('disabled', true)
                       .attr('placeholder', 'Select advance first')
                       .val(0);
            });
            
            $('#total_allocation').val('0');
            $('#total_allocation_badge').removeClass('badge-cr').addClass('badge-dr').text('DR');
            $('#total_allocation_direction').val('DR');
            updateAllocationSummary();
        }
    });

    // NOTE: the duplicate "Auto-allocate when amount is entered" input
    // handler that used to live here was removed — it diverged from the
    // canonical logic in attachInvoiceEventHandlers() below (it derived
    // refund-vs-payment from the SIGN THE USER TYPED, while the canonical
    // version derives it from the row's own balance sign, which is what the
    // Dr/Cr badge now displays and what the focus-autofill below relies on).
    // Having two different interpretations of the same input bound
    // simultaneously was a real risk. attachInvoiceEventHandlers() is now
    // called once below (after the initial-load check) so it also covers
    // any server-rendered static rows, not just AJAX-loaded ones — single
    // source of truth for both paths.
$(document).on('focus', '.invoice-allocate-amount', function() {
    if (!selectedAdvanceId) return;

    // If already one invoice selected, block others
    if (isInvoiceSelected && $(this).val() == 0) {
        $(this).blur();
        return;
    }

    const invoiceId = $(this).data('invoice-id');
    const invoiceBalance = parseFloat($(this).data('invoice-balance'));

    // FIXED (again): was still writing the SIGNED value into the visible
    // input despite the badge sitting right next to it — e.g. a negative-
    // balance row would show "-30.00" in the box AND a "CR" badge next to
    // it, which is exactly the confusing half-fixed state reported. The
    // badge was added but the input was never actually converted to
    // magnitude-only. Now writes ONLY the capped magnitude — the badge
    // alone conveys direction, matching create_blade.php's Paid input
    // exactly. The row's fixed sign is still applied internally by the
    // canonical input handler below when it builds the hidden-amount/
    // hidden-allocation-type pair used for submission — nothing about the
    // actual saved data changes, only what's shown in the box.
    const remainingAdvance = selectedAdvanceAmount - totalAllocatedAmount;
    const cappedMagnitude = Math.min(remainingAdvance, Math.abs(invoiceBalance));

    // Set value — magnitude only
    $(this).val(cappedMagnitude.toFixed(currencyDecimals)).trigger('input');

    // Mark as selected
    isInvoiceSelected = true;

    // Disable all other inputs
    $('.invoice-allocate-amount').not(this).prop('disabled', true);
});
    // NOTE: the duplicate "Format on blur" handler that used to live here
    // was removed for the same reason as the input handler above — it's now
    // the single copy inside attachInvoiceEventHandlers() below.

    function updateAllocationSummary() {
        let allocations = [];
        let hasAllocations = false;
        
        $('.hidden-amount').each(function() {
            const amount = parseFloat($(this).val()) || 0;
            if (amount > 0) {
                hasAllocations = true;
                const nameAttr = $(this).attr('name');
                const match = nameAttr.match(/\[(.*?)\]/);
                if (match) {
                    const invoiceId = match[1];
                    const advanceId = $(`#allocation-hidden-${invoiceId}`).find('.hidden-advance-id').val();
                    const allocationType = $(`#allocation-hidden-${invoiceId}`).find('.hidden-allocation-type').val();
                    const invoiceNo = $(`#invoice-row-${invoiceId}`).find('td:first').text().trim();
                    
                    allocations.push({
                        invoice: invoiceNo,
                        amount: amount,
                        type: allocationType
                    });
                }
            }
        });
        
        if (hasAllocations) {
            let html = '<table class="table table-sm table-bordered mt-2">';
            html += '<thead><tr><th>Invoice</th><th class="text-right">Amount</th></tr></thead><tbody>';
            
            allocations.forEach(a => {
                html += `<tr>
                    <td>${a.invoice}</td>
                    <td class="text-right ${a.type === 'refund' ? 'text-danger' : 'text-success'}">${a.amount.toFixed(currencyDecimals)}</td>
                </tr>`;
            });
            
            html += `<tr class="table-active">
                <td><strong>Total Allocated</strong></td>
                <td class="text-right"><strong>${parseFloat($('#total_allocation').val()).toFixed(currencyDecimals)}</strong></td>
                <td></td>
            </tr>`;
            html += '</tbody></table>';
            $('#allocationSummaryContent').html(html);
            $('#allocationSummary').show();
        } else {
            $('#allocationSummary').hide();
        }
    }

    function formatDate(dateString) {
        if (!dateString) return '';
        const date = new Date(dateString);
        const day = String(date.getDate()).padStart(2, '0');
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const year = date.getFullYear();
        return `${day}-${month}-${year}`;
    }

    function formatNumber(number) {
        return parseFloat(number || 0).toFixed(currencyDecimals).replace(/\d(?=(\d{3})+\.)/g, '$&,');
    }

    // Renders a signed amount as an unsigned figure + Dr/Cr badge instead of
    // a raw +/- sign — JS equivalent of the $drCr PHP closure used in the
    // static block above, needed here because these rows are built
    // client-side from the AJAX response. Same convention: negative = CR
    // (decreases what's owed — e.g. a refund/credit-type row), positive = DR.
    function drCrHtml(value) {
        var v = parseFloat(value) || 0;
        var isCredit = v < 0;
        var badgeClass = isCredit ? 'badge-cr' : 'badge-dr';
        var badgeText = isCredit ? 'CR' : 'DR';
        return '<span class="amount-figure">' + Math.abs(v).toFixed(currencyDecimals) + '</span>'
             + '<span class="' + badgeClass + '">' + badgeText + '</span>';
    }

    function updateTotalOutstandingFooter(totalAmount, totalPaid, totalBalance) {
        if ($('#outstandingInvoicesTable tfoot').length) {
            // FIXED: was .text(formatNumber(...)) — raw signed number, still
            // showing +/-. Switched to .html(drCrHtml(...)) for the badge —
            // .text() would have printed the badge's HTML tags as literal
            // text, so both the function AND the jQuery method needed to
            // change together.
            $('#outstandingInvoicesTable tfoot th:eq(1)').html(drCrHtml(totalAmount));
            $('#outstandingInvoicesTable tfoot th:eq(2)').html(drCrHtml(totalPaid));
            $('#outstandingInvoicesTable tfoot th:eq(3)').html(drCrHtml(totalBalance));
        }
    }

    // Form submission validation
    $('#allocationForm').on('submit', function(e) {
        e.preventDefault();
        
        const totalAllocation = parseFloat($('#total_allocation').val()) || 0;
        
        if (totalAllocation === 0) {
            alert('Please allocate at least one amount (positive or negative)');
            return;
        }
        
        let hasAllocations = false;
        $('.hidden-amount').each(function() {
            if (parseFloat($(this).val()) > 0) {
                hasAllocations = true;
            }
        });
        
        if (!hasAllocations) {
            alert('Please allocate amounts to invoices');
            return;
        }
        
        let confirmationMessage = `Are you sure you want to allocate ${totalAllocation.toFixed(currencyDecimals)}?\n\n`;
        confirmationMessage += `This will process payments/refunds using the selected advance.\n`;
        confirmationMessage += `Remaining advance balance: ${(selectedAdvanceAmount - totalAllocatedAmount).toFixed(currencyDecimals)}`;
        
        if (confirm(confirmationMessage)) {
            $('#submitBtn').prop('disabled', true).html('<span class="loading-spinner"></span> Processing...');
            if (window.mzPackAllocations) window.mzPackAllocations(this);
            this.submit();
        }
    });

    // Load invoices when party is selected
    $('#party_id').on('change', function() {
        const partyId = $(this).val();
        const accountType = $('#account_type').val();
        
        if (partyId && accountType) {
            $('.advance-radio').prop('checked', false);
            selectedAdvanceId = null;
            selectedAdvanceAmount = 0;
            selectedAdvanceVoucher = '';
            totalAllocatedAmount = 0;
            $('#selectedAdvanceInfo').html('No advance selected');
            
            loadOutstandingInvoices(accountType, partyId);
        } else {
            $('#outstandingInvoicesTable tbody').html('<tr><td colspan="7" class="text-center text-muted py-3">Select a party to view outstanding invoices</td></tr>');
        }
    }); 

    function loadOutstandingInvoices(type, id) {
        let url = '';
        
        // Set URL based on party type
        if (type === 'Supplier') {
            url = '{{ url("/get-supplier-advance-invoices") }}/' + id;
        } else if (type === 'Employee') {
            url = '{{ url("/get-employee-invoices") }}/' + id;
        }
        
        if (url) {
            // Show loading state
            $('#outstandingInvoicesTable tbody').html('<tr><td colspan="7" class="text-center py-3"><span class="loading-spinner"></span> Loading invoices...</td></tr>');
            
            $.ajax({
                url: url,
                type: 'GET',
                dataType: 'json',
                success: function(data) {
                    if (data && data.length > 0) {
                        updateOutstandingTable(data, type);
                    } else {
                        $('#outstandingInvoicesTable tbody').html('}<tr><td colspan="7" class="text-center text-muted py-3">No outstanding invoices found for this ' + type + '</td></tr>');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Error loading invoices:', error);
                    $('#outstandingInvoicesTable tbody').html('<tr><td colspan="7" class="text-center text-danger py-3">Error loading invoices. Please try again.</td></tr>');
                }
            });
        }
    }

    function updateOutstandingTable(invoices, type) {
        let html = '';
        let totalAmount = 0;
        let totalPaid = 0;
        let totalBalance = 0;
        
        invoices.forEach(function(invoice) {
            const balance = parseFloat(invoice.amount) - parseFloat(invoice.paid);
            totalAmount += parseFloat(invoice.amount);
            totalPaid += parseFloat(invoice.paid);
            totalBalance += balance;
            
            html += `<tr id="invoice-row-${invoice.id}" class="invoice-row">
                <td>
                    <strong>${invoice.invoice_no}</strong>
                    <input type="hidden" class="invoice-id" value="${invoice.id}">
                    <input type="hidden" class="invoice-balance-hidden" value="${balance.toFixed(currencyDecimals)}">
                </td>
                <td>${formatDate(invoice.invoice_date)}</td>
                <td class="text-right">${drCrHtml(invoice.amount)}</td>
                <td class="text-right paid-amount-display" id="paid-display-${invoice.id}" data-original-paid="${invoice.paid}">
                    ${drCrHtml(invoice.paid)}
                </td>
                <td class="text-right invoice-balance" data-balance="${balance.toFixed(currencyDecimals)}" data-original-balance="${balance.toFixed(currencyDecimals)}">
                    <span class="balance-display">${drCrHtml(balance)}</span>
                </td>
                <td class="text-right">
                    <!-- Magnitude-only input (min=0) with a fixed Dr/Cr direction
                         badge — same UX as the static block above and the
                         payment-allocation/receipt screens. The underlying
                         handler (attachInvoiceEventHandlers) already derives
                         the correct sign from this row's own balance
                         regardless of what's typed, so this is purely
                         display/UX, not a logic change. -->
                    <div class="allocate-amount-wrap">
                        <span class="${balance < 0 ? 'badge-cr' : 'badge-dr'} allocate-direction-badge">${balance < 0 ? 'CR' : 'DR'}</span>
                        <input type="number" 
                               step="0.01" 
                               min="0"
                               class="form-control form-control-sm invoice-allocate-amount text-right" 
                               id="amount-${invoice.id}"
                               data-invoice-id="${invoice.id}"
                               data-invoice-balance="${balance.toFixed(currencyDecimals)}"
                               placeholder="${selectedAdvanceId ? 'Enter amount' : 'Select advance first'}"
                               value="0"
                               ${!selectedAdvanceId ? 'disabled' : ''}>
                    </div>
                </td>
                <td class="allocation-details" id="allocation-details-${invoice.id}">
                    <span class="badge bg-secondary">Pending</span>
                </td>
            </tr>
            
            <tr id="allocation-hidden-${invoice.id}" class="allocation-hidden-row" style="display: none;">
                <td colspan="7">
                    <input type="hidden" name="invoice_advance[${invoice.id}]" class="hidden-advance-id" value="">
                    <input type="hidden" name="invoice_amount[${invoice.id}]" class="hidden-amount" value="0">
                    <input type="hidden" name="allocation_type[${invoice.id}]" class="hidden-allocation-type" value="">
                </td>
            </tr>`;
        });
        
        // Update table
        $('#outstandingInvoicesTable tbody').html(html);
        
        // Update total outstanding display (.total-balance IS tfoot
        // th:eq(3) — updateTotalOutstandingFooter() below updates it with
        // the Dr/Cr badge; no separate write needed here)
        updateTotalOutstandingFooter(totalAmount, totalPaid, totalBalance);
        
        // Re-attach event handlers
        attachInvoiceEventHandlers();
        
        // If an advance is selected, enable fields
        if (selectedAdvanceId) {
            $('.invoice-allocate-amount').prop('disabled', false);
        }
    }

    function attachInvoiceEventHandlers() {
        // Attach input handler for auto-allocation
   $('.invoice-allocate-amount').off('input').on('input', function () {

    if (!selectedAdvanceId) return;

    // Treat whatever's in the box as a magnitude, defensively — the field
    // is meant to be magnitude-only (min=0, badge shows direction), but
    // nothing stops a negative from being typed via keyboard despite that.
    let inputAmount = Math.abs(parseFloat($(this).val()) || 0);
    const invoiceId = $(this).data('invoice-id');
    let invoiceBalance = parseFloat($(this).data('invoice-balance'));
    const remainingAdvance = selectedAdvanceAmount - totalAllocatedAmount;

    let amount = inputAmount; // will become SIGNED below, for internal bookkeeping only — never written back into the visible input
    let isValid = true;

    // ===============================
    // 🔥 AUTO NEGATIVE / POSITIVE LOGIC
    // ===============================
    if (invoiceBalance < 0) {
        // Force NEGATIVE allocation
        amount = -Math.abs(inputAmount);

        // Limit to invoice negative balance
        if (Math.abs(amount) > Math.abs(invoiceBalance)) {
            amount = invoiceBalance;
            isValid = false;
        }

        // Limit to remaining advance
        if (Math.abs(amount) > remainingAdvance) {
            amount = -remainingAdvance;
            isValid = false;
        }

        // Highlight negative field
        $(this).addClass('negative-allowed');

    } else {
        // Force POSITIVE allocation
        amount = Math.abs(inputAmount);

        // Limit to invoice balance
        if (amount > invoiceBalance) {
            amount = invoiceBalance;
            isValid = false;
        }

        // Limit to remaining advance
        if (amount > remainingAdvance) {
            amount = remainingAdvance;
            isValid = false;
        }

        $(this).removeClass('negative-allowed');
    }

    // FIXED (again): this used to write the SIGNED `amount` back into the
    // visible input on clamp (e.g. -30.00 for a negative-balance row) —
    // still producing the raw +/- sign in the box despite the badge next
    // to it, exactly the "-30.00, should show 30 with flag" symptom. The
    // visible input must ALWAYS hold only the magnitude; `amount` (signed)
    // is for the hidden fields and paid/balance math below, never for
    // display. Also still only rewrites on clamp or blur, not every
    // keystroke — see the create_blade.php syncPaidAmount() note.
    if (!isValid) {
        $(this).val(Math.abs(amount).toFixed(currencyDecimals));
    }

    // FIXED (critical): `allocationType` was being derived from `isNegative`
    // (amount<0), which reflects the AUTO NEGATIVE/POSITIVE bookkeeping
    // logic above — forced negative purely because THIS INVOICE'S OWN
    // balance is negative (the normal case for any Supplier purchase
    // invoice), not because the user intends a refund. That meant EVERY
    // ordinary Supplier payment through this UI was being labeled 'refund'.
    // Harmless while the server ignored the label, but once the server was
    // fixed to respect it (flip direction for genuine refunds), this
    // silently flipped every normal payment backwards — confirmed
    // concretely: allocating 20 against a balance of 30 produced 50
    // instead of 10. This magnitude-only input (min=0, no way to type a
    // sign) has no mechanism left for a user to actually request a refund
    // — that capability doesn't exist in this UI — so allocationType is
    // always 'payment' here. isNegative itself stays correct and unchanged
    // for the display math below (paid/balance deltas), which genuinely
    // does need to know the invoice's own sign.
    const absoluteAmount = Math.abs(amount);
    const isNegative = amount < 0;
    const allocationType = 'payment';

    // ===============================
    // STORE VALUES
    // ===============================
    if (amount !== 0) {

        const $hiddenRow = $(`#allocation-hidden-${invoiceId}`);
        $hiddenRow.find('.hidden-advance-id').val(selectedAdvanceId);
        $hiddenRow.find('.hidden-amount').val(absoluteAmount);
        $hiddenRow.find('.hidden-allocation-type').val(allocationType);

        const $row = $(`#invoice-row-${invoiceId}`);
        const $paidDisplay = $(`#paid-display-${invoiceId}`);

        // FIXED: was reading currentPaid from the LIVE display text, which
        // compounds error across repeated input events (and reads through
        // whatever HTML/badge is currently rendered). Read from the
        // ORIGINAL paid value + the CURRENT (not-yet-applied) allocation
        // instead — same original-value anchoring used by the reset branch
        // below, so both stay consistent with each other.
        const originalPaid = parseFloat($paidDisplay.data('original-paid')) || 0;
        const originalBalance = parseFloat($row.find('.invoice-balance').data('original-balance')) || 0;

        let newPaid = isNegative ? (originalPaid - absoluteAmount) : (originalPaid + absoluteAmount);
        let newBalance = isNegative ? (originalBalance + absoluteAmount) : (originalBalance - absoluteAmount);

        // Update UI — Dr/Cr badge instead of a raw formatted number
        // (previously these two specific displays were the only ones on
        // the page still showing a raw +/- sign during live editing).
        $paidDisplay.html(drCrHtml(newPaid));
        $row.find('.balance-display').html(drCrHtml(newBalance));

        $(this).data('invoice-balance', newBalance);

        // Allocation Details — Dr/Cr badge instead of a raw signed number,
        // consistent with every other amount display on this page now.
        const displayAmount = isNegative ? -absoluteAmount : absoluteAmount;

        $(`#allocation-details-${invoiceId}`).html(`
            <div class="allocated-info">
                <small>
                    <strong>Advance:</strong> ${selectedAdvanceVoucher}<br>
                    <strong>Amount:</strong> ${drCrHtml(displayAmount)}<br>
                    <strong>Status:</strong> 
                    <span class="badge bg-success">Allocated</span>
                </small>
            </div>
        `);

        $row.addClass('invoice-row-allocated');
        $(this).addClass('allocated');

    } else {

        // RESET — FIXED: this used to only clear the hidden fields and the
        // allocation-details badge, leaving the paid/balance displays at
        // whatever the LAST non-zero allocation had set them to (e.g.
        // clearing a 30 allocation back to 0 still showed paid=100 instead
        // of reverting to the true original paid=70). Now reverts both
        // displays back to their ORIGINAL values (data-original-paid /
        // data-original-balance, set once at render time and never
        // mutated), and resets the cached invoice-balance back to match.
        const $hiddenRow = $(`#allocation-hidden-${invoiceId}`);
        $hiddenRow.find('.hidden-advance-id').val('');
        $hiddenRow.find('.hidden-amount').val('0');
        $hiddenRow.find('.hidden-allocation-type').val('');

        const $row = $(`#invoice-row-${invoiceId}`);
        const $paidDisplay = $(`#paid-display-${invoiceId}`);
        const originalPaid = parseFloat($paidDisplay.data('original-paid')) || 0;
        const originalBalance = parseFloat($row.find('.invoice-balance').data('original-balance')) || 0;

        $paidDisplay.html(drCrHtml(originalPaid));
        $row.find('.balance-display').html(drCrHtml(originalBalance));
        $(this).data('invoice-balance', originalBalance);

        $(`#allocation-details-${invoiceId}`).html('<span class="badge bg-secondary">Pending</span>');
        $(`#invoice-row-${invoiceId}`).removeClass('invoice-row-allocated');
        $(this).removeClass('allocated');
    }

    // ===============================
    // UPDATE TOTAL
    // ===============================
    updateTotalAllocation();
});
        
        // Attach blur handler for formatting
        $('.invoice-allocate-amount').off('blur').on('blur', function() {
            let amount = parseFloat($(this).val()) || 0;
            if (amount !== 0) {
                $(this).val(amount.toFixed(currencyDecimals));
            }
        });

        // FIXED: scrolling over a focused type="number" input silently
        // increments/decrements its value — a browser default that's
        // independent of whether the spin-button arrows are visually
        // hidden (they already are, via CSS above). Blurring on wheel
        // stops the accidental change; same protection already used on
        // create_blade.php's Paid input. Delegated on $(document) since
        // these rows get replaced wholesale on every AJAX reload.
        $(document).off('wheel', '.invoice-allocate-amount').on('wheel', '.invoice-allocate-amount', function () {
            $(this).blur();
        });

        // Also block ArrowUp/ArrowDown, which likewise nudge a number
        // input's value up/down by the step regardless of spinner visibility.
        $(document).off('keydown', '.invoice-allocate-amount').on('keydown', '.invoice-allocate-amount', function (e) {
            if (e.key === 'ArrowUp' || e.key === 'ArrowDown') {
                e.preventDefault();
            }
        });
    }

    // Bind the canonical handlers to any rows already present at page load
    // (server-rendered static rows) — same function used after every AJAX
    // reload, so there's exactly one implementation either way. Safe to
    // call unconditionally even when loadOutstandingInvoices() also fires
    // right below and replaces the table: attachInvoiceEventHandlers()
    // uses .off().on(), so it's idempotent regardless of how many times or
    // on which rows it runs.
    attachInvoiceEventHandlers();

    // Trigger initial load if party is pre-selected
    const selectedParty = $('#party_id').val();
    const selectedType = $('#account_type').val();
    if (selectedParty && selectedType) {
        loadOutstandingInvoices(selectedType, selectedParty);
    }
    $(document).on('dblclick', '.invoice-allocate-amount', function() {
    // Reset everything
    isInvoiceSelected = false;

    $('.invoice-allocate-amount').prop('disabled', false).val(0);
    $('.hidden-amount').val(0);
    $('.hidden-advance-id').val('');
    $('.hidden-allocation-type').val('');
    $('.invoice-row').removeClass('invoice-row-allocated');

    updateTotalAllocation();
});
    
});
<script>
// (2026-12-18) hundreds of open lines posted 3 fields each: past PHP's max_input_vars (1000) the rest was cut off.
// Only the lines with an advance and an amount are sent, as one field (allocations_json). Runs after the checks.
$(function () {
    // called by the submit handler above, right before the form is sent
    window.mzPackAllocations = function (form) {
        var pack = { invoice_advance: {}, invoice_amount: {}, allocation_type: {}, allocate_amount: {} }, $f = $(form);
        $f.find('[name^="invoice_advance["]').each(function () {
            var id = String(this.name).slice(16, -1), adv = $(this).val(), amt = parseFloat($f.find('[name="invoice_amount[' + id + ']"]').val()) || 0;
            if (!adv || !amt) return;
            pack.invoice_advance[id] = adv;
            pack.invoice_amount[id] = $f.find('[name="invoice_amount[' + id + ']"]').val();
            var t = $f.find('[name="allocation_type[' + id + ']"]').val(); if (t) pack.allocation_type[id] = t;
        });
        $f.find('[name^="allocate_amount["]').each(function () {
            if (parseFloat($(this).val()) || 0) pack.allocate_amount[String(this.name).slice(16, -1)] = $(this).val();
        });
        $f.find('input[name="allocations_json"]').remove();
        $('<input type="hidden" name="allocations_json">').val(JSON.stringify(pack)).appendTo(form);
        $f.find('[name^="invoice_advance["], [name^="invoice_amount["], [name^="allocation_type["], [name^="allocate_amount["]').prop('disabled', true).attr('data-packed', '1');
    };
    window.addEventListener('pageshow', function () {
        $('#allocationForm [data-packed]').prop('disabled', false).removeAttr('data-packed');
        $('#allocationForm input[name="allocations_json"]').remove();
    });
});
</script>
@endsection