@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('accounts-payment._style')
<style>
  .ap-filter { background:var(--soft); border:1px solid var(--line); border-radius:12px; padding:14px 16px 4px; }
  .ap-form .party-info { background:#fff !important; border:1px solid var(--line); border-left:4px solid var(--accent) !important; border-radius:12px !important; }
  .ap-form .info-value { color:var(--accent) !important; font-weight:700; }
  .ap-form .summary-card { background:#fff !important; border:1px solid var(--line); border-left:4px solid var(--good) !important; border-radius:12px !important; }
  .ap-form h5 { font-size:.9rem; font-weight:700; }
  .ap-form .available-badge { background:var(--good-soft) !important; color:var(--good) !important; font-weight:700; border-radius:999px !important; }
  .ap-form .invoice-row-allocated td { background:#effaf4 !important; }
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
    text-align: right !important;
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
  /* ✅ CONFIRMED FIX (2026-08-02): spinner-removal was missing entirely for
     this input class -- present in group-cheque-collection/new.blade.php
     but never added here. */
  input[type=number].invoice-allocate-amount::-webkit-outer-spin-button,
  input[type=number].invoice-allocate-amount::-webkit-inner-spin-button {
    -webkit-appearance: none;
    margin: 0;
  }
  input[type=number].invoice-allocate-amount {
    -moz-appearance: textfield;
  }
  .invoice-allocate-amount.allocated {
    background-color: #e9ecef;
    border-color: #28a745;
  }
  .advance-radio:checked + label {
    font-weight: bold;
    color: #007bff;
  }
  /* ✅ CONFIRMED FIX (2026-08-01): same Dr/Cr badge design as
     group-cheque-collection/new.blade.php -- underlying signed values are
     unchanged, this only changes how they're displayed and entered. */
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
  .allocate-amount-wrap {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    justify-content: flex-end;
    width: 100%;
  }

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
                <div><h1>Allocate advances &amp; credits</h1><p>Settle a customer's open invoices from an advance receipt, a credit note or a sales return</p></div>
                <div class="mz-right">
                    <a href="{{ route('payment-collection-new') }}" class="mz-hb"><i class="mdi mdi-plus"></i> New receipt</a>
                    @include('partials.back-link', ['url' => url('group-cheque-collection')])
                </div>
            </div>
            <div class="mz-card">
                <div class="ap-body">
                    <!-- Filter Form -->
                    <div class="filter-section ap-filter mb-3">
                        <form id="advanceFilterForm" method="GET" action="{{ url('advance-receipt-allocation') }}">
                            @if(($b0 = (string) request('back')) !== '' && str_starts_with($b0, '/') && !str_starts_with($b0, '//'))<input type="hidden" name="back" value="{{ $b0 }}">@endif
                          
                            @csrf
                            <div class="row">
                                {{-- ✅ CONFIRMED FIX (2026-08-01): "Customer Type" selector and the
                                     Group option removed -- advance collection is only supported for
                                     Individual customers (see the corresponding block added in
                                     payment_collection_new_store). customer_type is now fixed to
                                     Individual via a hidden field, so the existing backend filter
                                     logic (advance_collection_new_filter) keeps working unchanged. --}}
                                <input type="hidden" id="filter_customer_type" name="customer_type" value="Individual">

                                <!-- Party (Customer) -->
                                <div class="col-md-9" id="customer_section">
                                    <div class="form-group">
                                        <label class="required" id="party_label">Customer</label>
                                        <select class="form-control select2" id="filter_customer_id" name="customer_id">
                                            <option value="">Select Customer</option>
                                            @foreach($customer as $custome)
                                                <option value="{{ $custome->id }}" {{ request('customer_id') == $custome->id ? 'selected' : '' }}>
                                                    {{ $custome->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <!-- Filter Button -->
                                {{-- ✅ CONFIRMED FIX (2026-08-02): was col-md-6 with w-100 on both the
                                     wrapper and the button itself, stretching it to fill half the row --
                                     looked disproportionate once Group/Type selector was removed. Now a
                                     standard-width button in a narrower column. --}}
                                <div class="col-md-3 d-flex align-items-end">
                                    <div class="form-group">
                                        <button type="submit" class="btn btn-primary" id="filterBtn">
                                            <i class="mdi mdi-filter"></i> Filter Advances
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <input type="hidden" name="payment_type_filter" id="payment_type_filter" value="{{ request('payment_type_filter') }}">
                        </form>
                    </div>

                    <!-- Display Messages -->
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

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

                    @if(($customerID ?? false) && (count($advances ?? []) > 0 || count($credits ?? []) > 0))
                                                <!-- (2026-11-20) party summary -->
                        <div class="ap-sum">
                            <div class=""><span>Customer</span><b>{{ $customerName ?? 'N/A' }}</b></div>
                            <div class="num"><span>Total advances</span><b>{{ number_format($totalAdvances ?? 0, $currencyDecimals ?? 2) }}</b></div>
                            <div class="num"><span>Used advances</span><b>{{ number_format($usedAdvances ?? 0, $currencyDecimals ?? 2) }}</b></div>
                            <div class="num"><span>Available balance</span><b>{{ number_format($availableBalance ?? 0, $currencyDecimals ?? 2) }}</b></div>
                            @if(($totalCredits ?? 0) > 0)<div class="num good"><span>Open credits</span><b>{{ number_format($totalCredits, $currencyDecimals ?? 2) }}</b></div>@endif
                        </div>

                        <!-- Main Allocation Form -->
                        @php $apBack = (($b = (string) request('back')) !== '' && str_starts_with($b, '/') && !str_starts_with($b, '//')) ? $b : null; @endphp
                        <form action="{{ route('advance-collection-new.store') }}" method="POST" id="allocationForm">
                            @if($apBack)<input type="hidden" name="back" value="{{ $apBack }}">@endif
                            @csrf
                            {{-- ✅ CONFIRMED FIX (2026-08-01): idempotency token added -- this form
                                 had none, so advance_collection_new_store's new idempotency guard
                                 (matching the pattern already used by the cheque/payment collection
                                 forms) would silently never trigger without this. One UUID is
                                 generated server-side per page load; a resubmit of the same rendered
                                 page (double-click, back-button, network retry) reuses the same
                                 token, which the controller's insertOrIgnore rejects as a duplicate. --}}
                            <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
                            <input type="hidden" name="customer_id" id="main_customer_id" value="{{ $customerID ?? '' }}">
                            <input type="hidden" name="customer_type" id="main_customer_type" value="{{ $customerType ?? '' }}">

                            <!-- Allocation Details -->
                            <div class="row mb-4">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="required">Allocation Date</label>
                                        <input type="date" class="form-control" name="in_date" 
                                               required value="{{ date('Y-m-d') }}" max="{{ date('Y-m-d') }}">
                                    </div>
                                </div>
                                <div class="col-md-8">
                                    <div class="form-group">
                                        <label>Narration</label>
                                        <input type="text" class="form-control" name="narration" 
                                               placeholder="Allocation remarks" maxlength="255">
                                    </div>
                                </div>
                            </div>

                            <!-- Section 1: Advances Table with Radio Buttons -->
                            <div class="ap-step"><span class="n">1</span> Pick what to use: advances &amp; credits <span class="ap-chip good"><i class="mdi mdi-wallet-outline"></i> Total available <b>{{ number_format(($availableBalance ?? 0) + ($totalCredits ?? 0),$currencyDecimals ?? 2) }}</b></span></div>
                            <div class="table-responsive ap-frame">
                                <table class="table table-bordered table-hover" id="advancesTable">
                                    <thead class="table-light">
                                        <tr>
                                            <th width="5%">Select</th>
                                            <th width="15%">Receipt No</th>
                                            <th width="10%">Date</th>
                                            <th width="12%" class="text-right">Original Amount</th>
                                            <th width="12%" class="text-right">Used Amount</th>
                                            <th width="12%" class="text-right">Available Balance</th>
                                            <th width="34%" class="text-right">Remaining Balance</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @php $totalAvailable = 0; @endphp
                                        @forelse($advances as $advance)
                                            @php
                                                $available = $advance->available_balance ?? ($advance->amount - $advance->used_amount);
                                                if ($available <= 0) continue;
                                                $totalAvailable += $available;
                                            @endphp
                                            <tr class="advance-row" data-advance-id="{{ $advance->id }}" data-available="{{ $available }}">
                                                <td class="text-center">
                                                    <input type="radio" class="advance-radio" 
                                                        name="selected_advance" 
                                                        value="{{ $advance->id }}"
                                                        data-available="{{ $available }}"
                                                        data-voucher="{{ $advance->invoice_no }}">
                                                </td>
                                                <td>
                                                    <strong>{{ $advance->invoice_no }}</strong>
                                                </td>
                                                <td>{{ sys_date($advance->in_date) }}</td>
                                                <td class="text-right">{{ number_format($advance->amount,$currencyDecimals ?? 2) }}</td>
                                                <td class="text-right">{{ number_format($advance->used_amount ?? 0,$currencyDecimals ?? 2) }}</td>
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
                                        @endforelse
                                        {{-- (2026-11-11) open credit notes / sales returns -- value "c{outstanding id}" --}}
                                        @foreach(($credits ?? []) as $cr)
                                            <tr class="advance-row credit-row" data-advance-id="c{{ $cr->id }}" data-available="{{ $cr->available }}">
                                                <td class="text-center">
                                                    <input type="radio" class="advance-radio"
                                                        name="selected_advance"
                                                        value="c{{ $cr->id }}"
                                                        data-available="{{ $cr->available }}"
                                                        data-voucher="{{ $cr->invoice_no }}"
                                                        @checked(($preCredit ?? 0) == $cr->id)>
                                                </td>
                                                <td>
                                                    <strong>{{ $cr->invoice_no }}</strong>
                                                    <span class="ap-pill {{ $cr->invoice_type === 'CreditNote' ? 'ok' : 'info' }}" style="margin-left:4px">{{ $cr->invoice_type === 'CreditNote' ? 'Credit note' : ($cr->invoice_type === 'Receipt' ? 'Advance (excess)' : 'Sales return') }}</span>
                                                    @if($cr->narration)<div class="text-muted" style="font-size:.72rem;white-space:normal">{{ \Illuminate\Support\Str::limit($cr->narration, 60) }}</div>@endif
                                                </td>
                                                <td>{{ sys_date($cr->invoice_date) }}</td>
                                                <td class="text-right">{{ number_format(abs($cr->amount),$currencyDecimals ?? 2) }}</td>
                                                <td class="text-right">{{ number_format(abs($cr->paid),$currencyDecimals ?? 2) }}</td>
                                                <td class="text-right">
                                                    <span class="available-badge">{{ number_format($cr->available,$currencyDecimals ?? 2) }}</span>
                                                </td>
                                                <td class="text-right">
                                                    <input type="text"
                                                        class="form-control form-control-sm selected-advance-amount text-right"
                                                        id="advance-amount-c{{ $cr->id }}"
                                                        data-advance-id="c{{ $cr->id }}"
                                                        data-max="{{ $cr->available }}"
                                                        readonly
                                                        value="{{ number_format($cr->available,$currencyDecimals ?? 2) }}">
                                                    <small class="text-muted">Remaining Balance</small>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <!-- Section 2: Outstanding Invoices for Allocation -->
                            @php
                                // ✅ CONFIRMED FIX (2026-08-01): same Dr/Cr helper as
                                // group-cheque-collection/new.blade.php -- renders an
                                // unsigned figure with a badge instead of a raw +/- sign.
                                $drCr = function ($value) {
                                    $formatted = number_format(abs($value), $currencyDecimals ?? 2);
                                    $isCredit = $value < 0;
                                    $badgeClass = $isCredit ? 'badge-cr' : 'badge-dr';
                                    $badgeText = $isCredit ? 'CR' : 'DR';
                                    return '<span class="amount-figure">' . $formatted . '</span><span class="' . $badgeClass . '">' . $badgeText . '</span>';
                                };
                            @endphp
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
                                        @if(isset($openInvoices) && count($openInvoices) > 0)
                                            @foreach($openInvoices as $invoice)
                                                @php
                                                    $balance = $invoice->balance;
                                                @endphp
                                                <tr id="invoice-row-{{ $invoice->id }}" class="invoice-row" data-type="{{ $invoice->invoice_type }}" data-amount="{{ $invoice->amount }}">
                                                    <td>
                                                        <strong>{{ $invoice->invoice_no }}</strong>
                                                        <input type="hidden" class="invoice-id" value="{{ $invoice->id }}">
                                                        <input type="hidden" class="invoice-balance-hidden" value="{{ $balance }}">
                                                        {{-- ✅ CONFIRMED FIX (2026-08-02): immutable reference to the
                                                             ORIGINAL paid amount -- the JS mutates paid-display/
                                                             balance-display/data('invoice-balance') as the user
                                                             allocates, but until now had nothing to reset back to
                                                             when the allocation is cleared to 0. --}}
                                                        <input type="hidden" class="invoice-paid-hidden" value="{{ $invoice->paid }}">
                                                    </td>
                                                    <td>{{ sys_date($invoice->invoice_date) }}</td>
                                                    <td class="text-right">{!! $drCr($invoice->amount) !!}</td>
                                                    <td class="text-right">
                                                        <span class="paid-amount-display" id="paid-display-{{ $invoice->id }}">{{ number_format(abs($invoice->paid),$currencyDecimals ?? 2) }}</span>
                                                        <span class="{{ $invoice->paid < 0 ? 'badge-cr' : 'badge-dr' }}">{{ $invoice->paid < 0 ? 'CR' : 'DR' }}</span>
                                                    </td>
                                                    <td class="text-right invoice-balance" data-balance="{{ $balance }}">
                                                        <span class="balance-display">{{ number_format(abs($balance),$currencyDecimals ?? 2) }}</span>
                                                        <span class="{{ $balance < 0 ? 'badge-cr' : 'badge-dr' }}">{{ $balance < 0 ? 'CR' : 'DR' }}</span>
                                                    </td>
                                                    <td class="text-right">
                                                        <div class="allocate-amount-wrap">
                                                            <span class="{{ $invoice->amount < 0 ? 'badge-cr' : 'badge-dr' }}">{{ $invoice->amount < 0 ? 'CR' : 'DR' }}</span>
                                                            <input type="number" 
                                                                   step="0.01" 
                                                                   min="0"
                                                                   class="form-control form-control-sm invoice-allocate-amount text-right" 
                                                                   id="amount-{{ $invoice->id }}"
                                                                   data-invoice-id="{{ $invoice->id }}"
                                                                   data-invoice-balance="{{ $balance }}"
                                                                   data-direction="{{ $invoice->amount < 0 ? '-1' : '1' }}"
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
                                                        <input type="hidden" name="allocations[{{ $invoice->id }}][invoice_id]" value="{{ $invoice->id }}">
                                                        <input type="hidden" name="allocations[{{ $invoice->id }}][advance_id]" class="hidden-advance-id" value="">
                                                        <input type="hidden" name="allocations[{{ $invoice->id }}][amount]" class="hidden-amount" value="0">
                                                    </td>
                                                </tr>
                                            @endforeach
                                        @else
                                            <tr>
                                                <td colspan="7" class="text-center text-muted py-3">
                                                    Select a customer to view outstanding invoices
                                                </td>
                                            </tr>
                                        @endif
                                    </tbody>
                                    <tfoot class="table-light">
                                        <tr>
                                            <th colspan="2" class="text-right">Total Outstanding:</th>
                                            <th class="text-right">{{ isset($openInvoices) ? number_format($openInvoices->sum('amount'),$currencyDecimals ?? 2) : '0.00' }}</th>
                                            <th class="text-right">{{ isset($openInvoices) ? number_format($openInvoices->sum('paid'),$currencyDecimals ?? 2) : '0.00' }}</th>
                                            <th class="text-right total-balance">{{ number_format($totalOutstanding ?? 0,$currencyDecimals ??  2) }}</th>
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
                                            <input type="text" class="form-control form-control-lg font-weight-bold" 
                                                   id="total_allocated_amount" name="total_allocated_amount" readonly value="0">
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 text-right d-flex align-items-end justify-content-end ap-actions">
                                    <button type="submit" class="btn btn-success btn-lg" id="submitBtn" disabled>
                                        <i class="mdi mdi-check"></i> Confirm Allocation
                                    </button>
                                    <a href="{{ $apBack ?: url('payment-collection-report') }}" class="btn btn-secondary btn-lg">
                                        <i class="mdi mdi-cancel"></i> Cancel
                                    </a>
                                </div>
                            </div>
                        </form>

                    @elseif(request()->has('customer_id') && request()->customer_id != '')
                        <div class="alert alert-info text-center py-4">
                            <i class="mdi mdi-information-outline" style="font-size: 48px;"></i>
                            <h5 class="mt-3">Nothing to allocate for this customer</h5>
                            <p class="mb-0">There is no unused advance receipt, credit note or sales return.</p>
                        </div>
                    @elseif(request()->has('customer_type') && request()->customer_type != '')
                        <div class="alert alert-warning text-center py-4">
                            <i class="mdi mdi-alert" style="font-size: 48px;"></i>
                            <h5 class="mt-3">Please select a customer</h5>
                            <p class="mb-0">Choose a customer from the dropdown to view available advances.</p>
                        </div>
                    @endif

                    {{-- (2026-11-11) credit allocations of this customer, with undo --}}
                    @if(count($creditAllocs ?? []))
                        <div class="ap-sec" style="margin-top:22px">Credit allocations</div>
                        <div class="table-responsive">
                            <table class="ap-mt" style="width:100%">
                                <thead><tr><th>Voucher</th><th>Date</th><th>Credit</th><th>Settled invoice</th><th class="text-right">Amount</th><th>Status</th><th style="width:300px"></th></tr></thead>
                                <tbody>
                                @foreach($creditAllocs as $vno => $lines)
                                    @php $f = $lines->first(); $live = (int) $f->status === 1; @endphp
                                    @foreach($lines as $i => $l)
                                        <tr @if(!$live) style="color:#9aa1ad" @endif>
                                            <td>@if($i === 0)<b>{{ $vno }}</b>@endif</td>
                                            <td>@if($i === 0){{ sys_date($l->alloc_date) }}@endif</td>
                                            <td>{{ $l->source_no }}</td>
                                            <td>{{ $l->target_no }}</td>
                                            <td class="text-right">{{ number_format($l->amount, $currencyDecimals ?? 2) }}</td>
                                            <td>@if($i === 0)
                                                @if($live)<span class="ap-pill ok">Active</span>@else<span class="ap-pill mute" title="{{ $f->cancel_reason }}">Undone</span>@endif
                                            @endif</td>
                                            <td>@if($i === 0 && $live)
                                                <form method="POST" action="{{ route('credit-allocation.undo', $vno) }}" class="ca-undo" style="display:flex;gap:6px;margin:0">
                                                    @csrf
                                                    <input type="text" name="cancel_reason" class="form-control form-control-sm" placeholder="Reason to undo" required maxlength="255">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">Undo</button>
                                                </form>
                                            @endif</td>
                                        </tr>
                                    @endforeach
                                @endforeach
                                </tbody>
                            </table>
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
// Get currency decimal places from PHP
const currencyDecimals = {{ $currencyDecimals ?? 2 }};

// Helper function to format currency with proper decimal places
function formatCurrency(value) {
    if (isNaN(value) || value === null) return '0.' + '0'.repeat(currencyDecimals);
    return value.toFixed(currencyDecimals);
}
</script>
<script>
$(document).ready(function() {
    // Initialize Select2
    if ($.fn.select2) {
        $('.select2').select2({
            placeholder: 'Select an option',
            allowClear: true,
            width: '100%'
        });
    }

    // ✅ CONFIRMED FIX (2026-08-01): toggleSections()/group_section/filter_group_id
    // removed along with the Group option above -- customer_type is always
    // Individual now, so there's nothing to toggle between.

    // ✅ CONFIRMED FIX (2026-08-01): auto-submit guard, same pattern as
    // group-cheque-collection/new.blade.php. initializeFormValues() below
    // restores the filter selection on page load and re-triggers a plain
    // 'change' event -- without this flag, that restore would immediately
    // resubmit the filter form again on every page load.
    let suppressAutoSubmit = true;

    function autoSubmitFilterIfReady() {
        if (suppressAutoSubmit) return;
        if ($('#filter_customer_id').val()) {
            $('#advanceFilterForm').trigger('submit');
        }
    }

    // Update main form when filter changes
    $('#filter_customer_id').on('change', function() {
        $('#main_customer_id').val($(this).val());
        autoSubmitFilterIfReady();
    });

    // Initialize form values from filter
    function initializeFormValues() {
        const customerId = '{{ $customerID ?? "" }}';

        $('#main_customer_type').val('Individual');
        if (customerId) {
            $('#main_customer_id').val(customerId);
            $('#filter_customer_id').val(customerId).trigger('change');
        }
    }
    initializeFormValues();
    suppressAutoSubmit = false; // any change from here on is user-driven

    // Prevent Enter key submit
    document.querySelector('#allocationForm')?.addEventListener('keydown', function(event) {
        if (event.key === 'Enter') event.preventDefault();
    });

    // ============ ADVANCE SELECTION HANDLER ============
    let selectedAdvanceId = null;
    let selectedAdvanceAmount = 0;
    let selectedAdvanceVoucher = '';
    let totalAllocatedAmount = 0;

    // Function to update total allocation display
    let allocDr = 0, allocCr = 0;
    function updateTotalAllocation() {
        let total = 0;
        
        // ✅ CONFIRMED FIX (2026-08-01): sum ABS(value), not raw value.
        // .hidden-amount is now signed to match the destination invoice's
        // own type (matching recalculateAdvancePaidFromAllocations
        // server-side) -- but spending magnitude X from the advance
        // consumes X of the advance's balance regardless of which
        // direction it flows into the destination invoice. Summing raw
        // signed values would let a CR-direction allocation subtract from
        // the running total instead of adding to it, letting the client
        // think more of the advance remains than the server will allow.
        // (2026-12-18) credits (CR lines) chosen with the receipt settle the invoices chosen too: what is taken from
        // the receipt is invoices (DR) less credits (CR) -- receipt 2000 + sales return 500 settle an invoice of 2500
        allocDr = 0; allocCr = 0;
        $('.hidden-amount').each(function() {
            const v = parseFloat($(this).val()) || 0;
            if (v > 0) allocDr += v; else allocCr += -v;
        });
        total = allocDr - allocCr;
        totalAllocatedAmount = total;
        
        // Update the total allocation field
        $('#total_allocated_amount').val(total.toFixed(currencyDecimals));
        
        // Calculate and update remaining balance
        if (selectedAdvanceId) {
            const remainingBalance = selectedAdvanceAmount - totalAllocatedAmount;
            $(`#advance-amount-${selectedAdvanceId}`).val(remainingBalance.toFixed(currencyDecimals));
            
            // If remaining balance is 0 or less, disable further allocations
            if (remainingBalance <= 0.01) {
                $('#selectedAdvanceInfo').html(`
                    <i class="mdi mdi-bank"></i> 
                    Selected: ${selectedAdvanceVoucher} | 
                    <span class="text-warning">Fully Utilized (0.00)</span>
                `);
                
                // invoices (DR) not allocated yet wait; allocated lines stay editable, and a credit (CR) chosen
                // frees part of the receipt again
                $('.invoice-allocate-amount:not(:disabled)').each(function() {
                    if (parseFloat($(this).data('direction')) > 0 && !(parseFloat($(this).val()) > 0)) {
                        $(this).prop('disabled', true).attr('data-full', '1');
                    }
                });
                
                $(`#advance-amount-${selectedAdvanceId}`).addClass('bg-warning');
            } else {
                $('.invoice-allocate-amount[data-full]').prop('disabled', false).removeAttr('data-full');
                $(`#advance-amount-${selectedAdvanceId}`).removeClass('bg-warning');
                // Update remaining balance info
                $('#selectedAdvanceInfo').html(`
                    <i class="mdi mdi-bank"></i> 
                    Selected: ${selectedAdvanceVoucher} | 
                    Remaining: ${remainingBalance.toFixed(currencyDecimals)}
                `);
            }
        }
        
        // Enable submit button when an invoice (DR) is allocated
        const hasPositiveAllocations = allocDr > 0;
        $('#submitBtn').prop('disabled', !hasPositiveAllocations);
        
        if (hasPositiveAllocations) {
            $('#submitBtn').removeClass('btn-secondary').addClass('btn-primary');
        } else {
            $('#submitBtn').removeClass('btn-primary').addClass('btn-secondary');
        }
        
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
            
            // Reset all invoice displays
            $('.invoice-row').removeClass('invoice-row-allocated');
            $('.invoice-allocate-amount').each(function() {
                const $thisInput = $(this);
                const invoiceId = $thisInput.data('invoice-id');

                // ✅ CONFIRMED FIX (2026-08-02): the critical part (enabling
                // the field and clearing its value) always runs first and
                // unconditionally. Everything else is wrapped in try/catch
                // below so a failure resetting one row's balance/paid
                // display can never abort jQuery's .each() loop and leave
                // every SUBSEQUENT row stuck disabled -- which is exactly
                // what "greyed out, can't type" looks like if this loop
                // throws partway through.
                $thisInput.prop('disabled', false)
                       .val(0)
                       .removeClass('bg-light allocated')
                       .attr('placeholder', 'Enter amount');

                $(`#allocation-details-${invoiceId}`).html('<span class="badge bg-secondary">Pending</span>');

                try {
                    const $row = $(`#invoice-row-${invoiceId}`);
                    const originalBalance = parseFloat($row.find('.invoice-balance-hidden').val()) || 0;
                    const originalPaid = parseFloat($row.find('.invoice-paid-hidden').val()) || 0;

                    $(`#paid-display-${invoiceId}`).text(Math.abs(originalPaid).toFixed(currencyDecimals).replace(/\d(?=(\d{3})+\.)/g, '$&,'));
                    // ✅ CONFIRMED FIX (2026-08-01): display magnitude, not
                    // the signed value -- matches the Dr/Cr badge
                    // convention used everywhere else on this page now.
                    $row.find('.balance-display').text(Math.abs(originalBalance).toFixed(currencyDecimals).replace(/\d(?=(\d{3})+\.)/g, '$&,'));
                    $thisInput.data('invoice-balance', originalBalance);
                } catch (err) {
                    console.error('Failed to reset balance/paid display for invoice', invoiceId, err);
                }
            });
            
            // Update total allocation display
            $('#total_allocated_amount').val('0');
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
            
            $('#total_allocated_amount').val('0');
            updateAllocationSummary();
        }
    });

    // Auto-allocate when amount is entered
    // ✅ CONFIRMED FIX (2026-08-01): removed the old "negative amount =
    // refund" branch entirely. It was dead code that couldn't actually work
    // -- it stored absoluteAmount (always positive) into .hidden-amount
    // regardless of what the user typed, and the server unconditionally
    // rejects amount <= 0 anyway, so a negative entry could never have
    // reached the server as a negative value. Collected Amount is now
    // magnitude-only (min="0"), matching group-cheque-collection/new.blade
    // .php's design: the user only ever types "how much am I allocating",
    // and the fixed data-direction (set per row from the invoice's own
    // sign) determines whether the correctly-SIGNED value written to
    // .hidden-amount is positive or negative.
    $('.invoice-allocate-amount').off('input').on('input', function() {
        if (!selectedAdvanceId) return;

        let amount = parseFloat($(this).val()) || 0;
        if (amount < 0) amount = 0; // defensive; input already has min="0"

        const invoiceId = $(this).data('invoice-id');
        const direction = parseFloat($(this).data('direction')) || 1;
        const $row = $(`#invoice-row-${invoiceId}`);

        // ✅ CONFIRMED FIX (2026-08-02): read the TRUE original balance/paid
        // from the immutable hidden fields, not the mutable
        // data('invoice-balance') tracker or the current displayed text.
        // `amount` is the TOTAL value currently typed (not an incremental
        // delta), so every calculation below needs to start from the same
        // fixed original each time -- otherwise repeated edits (type,
        // clear, retype, change the number, etc.) compound errors on top
        // of whatever the previous edit left behind.
        const originalBalanceSigned = parseFloat($row.find('.invoice-balance-hidden').val()) || 0;
        const originalPaidSigned = parseFloat($row.find('.invoice-paid-hidden').val()) || 0;
        const invoiceBalanceMagnitude = Math.abs(originalBalanceSigned);

        // ✅ CONFIRMED FIX (2026-08-02): this row's OWN previous allocation
        // (before this edit) needs to be added back before capping against
        // the advance's remaining balance -- otherwise increasing an
        // already-allocated row's amount was double-counting that row's
        // own prior value as "used elsewhere," wrongly under-capping
        // legitimate increases.
        const $hiddenRowForCap = $(`#allocation-hidden-${invoiceId}`);
        // (2026-12-18) net: an invoice (DR) takes from the receipt, a credit (CR) adds to what it can settle
        const previousSignedForThisRow = parseFloat($hiddenRowForCap.find('.hidden-amount').val()) || 0;
        const remainingAdvance = direction < 0 ? Infinity : (selectedAdvanceAmount - totalAllocatedAmount) + previousSignedForThisRow;

        // Clamp to whichever cap is tighter: the invoice's own remaining
        // balance, or what's left on the selected advance. Both compared
        // in magnitude terms now -- no sign branching needed.
        let finalAmount = amount;
        let isValid = true;
        if (finalAmount > invoiceBalanceMagnitude) {
            finalAmount = invoiceBalanceMagnitude;
            isValid = false;
        }
        if (finalAmount > remainingAdvance) {
            finalAmount = remainingAdvance;
            isValid = false;
        }

        if (!isValid && finalAmount !== amount) {
            $(this).val(finalAmount.toFixed(currencyDecimals));
            amount = finalAmount;
        }

        if (amount !== 0) {
            const signedAmount = amount * direction;

            // Update hidden fields for form submission
            const $hiddenRow = $(`#allocation-hidden-${invoiceId}`);
            $hiddenRow.find('.hidden-advance-id').val(selectedAdvanceId);
            $hiddenRow.find('.hidden-amount').val(signedAmount.toFixed(currencyDecimals));
            $hiddenRow.show();

            // ✅ CONFIRMED FIX (2026-08-02): computed fresh from the TRUE
            // original paid/balance (read at the top of this handler) plus
            // the CURRENT typed amount -- not incrementally from whatever
            // is currently displayed. `amount` is a total, not a delta, so
            // this must always be original +/- amount, never
            // current-display +/- amount, or repeated edits compound.
            const newPaidMagnitude = Math.abs(originalPaidSigned) + amount;
            const newBalanceMagnitude = invoiceBalanceMagnitude - amount;

            $(`#paid-display-${invoiceId}`).text(newPaidMagnitude.toFixed(currencyDecimals).replace(/\d(?=(\d{3})+\.)/g, '$&,'));
            $row.find('.balance-display').text(newBalanceMagnitude.toFixed(currencyDecimals).replace(/\d(?=(\d{3})+\.)/g, '$&,'));
            // Keep the stored balance signed (magnitude shrinks toward 0,
            // direction never changes for a given invoice). This is now
            // purely a legacy/display-adjacent value -- clamping and
            // display math above no longer depend on it, both read the
            // immutable hidden fields instead.
            $(this).data('invoice-balance', direction < 0 ? -newBalanceMagnitude : newBalanceMagnitude);

            const directionBadgeClass = direction < 0 ? 'badge-cr' : 'badge-dr';
            const directionBadgeText  = direction < 0 ? 'CR' : 'DR';
            $(`#allocation-details-${invoiceId}`).html(`
                <div class="allocated-info">
                    <small>
                        <strong>Receipt:</strong> ${selectedAdvanceVoucher}<br>
                        <strong>Amount:</strong> <span class="text-success">${amount.toFixed(currencyDecimals)}</span> <span class="${directionBadgeClass}">${directionBadgeText}</span><br>
                        <strong>Status:</strong> <span class="badge bg-success">Allocated</span>
                    </small>
                </div>
            `);

            // Visual feedback for the row
            $row.addClass('invoice-row-allocated');
            $(this).addClass('allocated');

            // Update total allocation
            updateTotalAllocation();
        } else {
            // Clear allocation if amount is zero
            const $hiddenRow = $(`#allocation-hidden-${invoiceId}`);
            $hiddenRow.find('.hidden-advance-id').val('');
            $hiddenRow.find('.hidden-amount').val('0');
            $hiddenRow.hide();

            $(`#allocation-details-${invoiceId}`).html('<span class="badge bg-secondary">Pending</span>');
            $(`#invoice-row-${invoiceId}`).removeClass('invoice-row-allocated');
            $(this).removeClass('allocated');

            // ✅ CONFIRMED FIX (2026-08-02): reset paid-display,
            // balance-display, and the data('invoice-balance') tracker
            // back to their TRUE ORIGINAL values (originalPaidSigned /
            // originalBalanceSigned, already read at the top of this
            // handler from the immutable hidden fields). Without this,
            // typing a value and then clearing it back to 0 left all
            // three permanently wrong -- e.g. paid stuck showing an
            // inflated figure, balance stuck showing a reduced one, and
            // future auto-fill/clamping using the wrong balance entirely,
            // compounding further on every subsequent type/clear cycle.
            $(`#paid-display-${invoiceId}`).text(Math.abs(originalPaidSigned).toFixed(currencyDecimals).replace(/\d(?=(\d{3})+\.)/g, '$&,'));
            $row.find('.balance-display').text(Math.abs(originalBalanceSigned).toFixed(currencyDecimals).replace(/\d(?=(\d{3})+\.)/g, '$&,'));
            $(this).data('invoice-balance', originalBalanceSigned);

            updateTotalAllocation();
        }
    });

    // Format on blur
    $('.invoice-allocate-amount').off('blur').on('blur', function() {
        let amount = parseFloat($(this).val()) || 0;
        if (amount !== 0) {
            $(this).val(amount.toFixed(currencyDecimals));
        }
    });
    // ✅ CONFIRMED FIX (2026-08-02): clicking an empty Allocate Amount
    // field copies the invoice's own balance in, as a starting point --
    // the user can then freely edit/type over it. Over-allocation is
    // still prevented, since this just sets a value and triggers the
    // same 'input' handler above, which does all the actual clamping (to
    // both the invoice's own balance and whatever's left on the selected
    // advance) -- no duplicated cap logic here.
    // ✅ CONFIRMED FIX (2026-08-02): dedicated Enter-key guard directly on
    // this input, in addition to the existing form-wide one
    // (#allocationForm keydown listener above) -- belt and suspenders,
    // since number inputs can have quirky Enter-key/implicit-submit
    // behavior across browsers. Enter here just blurs the field (locking
    // in whatever was typed via the normal input/blur handlers) rather
    // than doing anything else.
    $(document).on('keydown', '.invoice-allocate-amount', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            $(this).blur();
        }
    });

    $('.invoice-allocate-amount').on('focus', function () {
        if (!selectedAdvanceId) return;

        const $this = $(this);
        if (parseFloat($this.val()) > 0) return; // don't clobber an in-progress edit

        // ✅ CONFIRMED FIX (2026-08-02): read from the immutable hidden
        // field, not data('invoice-balance') -- that tracker gets mutated
        // by the input handler and could be stale/wrong here otherwise,
        // same reasoning as the input handler's own fix above.
        const $row = $this.closest('tr');
        const invoiceBalanceMagnitude = Math.abs(parseFloat($row.find('.invoice-balance-hidden').val())) || 0;
        if (invoiceBalanceMagnitude <= 0) return; // nothing to allocate on this row

        // ✅ CONFIRMED FIX (2026-08-02): deferred to the next tick via
        // setTimeout(..., 0), so this runs after the browser's own
        // native focus-handling has finished, rather than racing against
        // it in the same synchronous handler.
        setTimeout(function () {
            $this.val(invoiceBalanceMagnitude.toFixed(currencyDecimals));
            // ⚠️ setSelectionRange() throws on type="number" inputs in
            // most browsers (it's restricted to text-like input types) --
            // using it here would throw and likely abort the rest of this
            // callback silently, including the .trigger('input') below.
            // .select() is the correct, well-supported way to select all
            // text in a number input.
            $this.select();
            $this.trigger('input');
        }, 0);
    });

    function updateAllocationSummary() {
        let allocations = [];
        let hasAllocations = false;
        
        // ✅ CONFIRMED FIX (2026-08-01): was `amount > 0`, which silently
        // dropped every CR-direction (negative) allocation from this
        // summary entirely -- the money was still being submitted, the
        // user just never saw it listed here. Now `amount !== 0`, with
        // the magnitude and direction shown separately (matching the
        // Dr/Cr badge design used everywhere else on this page).
        $('.hidden-amount').each(function() {
            const amount = parseFloat($(this).val()) || 0;
            if (amount !== 0) {
                hasAllocations = true;
                const nameAttr = $(this).attr('name');
                const match = nameAttr.match(/\[(.*?)\]/);
                if (match) {
                    const invoiceId = match[1];
                    const invoiceNo = $(`#invoice-row-${invoiceId}`).find('td:first').text().trim();
                    allocations.push({
                        invoice: invoiceNo,
                        amount: Math.abs(amount),
                        isCredit: amount < 0
                    });
                }
            }
        });
        
        if (hasAllocations) {
            let html = '<table class="table table-sm table-bordered mt-2">';
            html += '<thead><tr><th>Invoice</th><th class="text-right">Amount</th></tr></thead><tbody>';
            
            allocations.forEach(a => {
                const badgeClass = a.isCredit ? 'badge-cr' : 'badge-dr';
                const badgeText  = a.isCredit ? 'CR' : 'DR';
                html += `<tr>
                    <td>${a.invoice}</td>
                    <td class="text-right text-success">${a.amount.toFixed(currencyDecimals)} <span class="${badgeClass}">${badgeText}</span></td>
                </tr>`;
            });
            
            html += `<tr class="table-active">
                <td><strong>${allocCr > 0 ? 'From the receipt (invoices ' + allocDr.toFixed(currencyDecimals) + ' less credits ' + allocCr.toFixed(currencyDecimals) + ')' : 'Total Allocated'}</strong></td>
                <td class="text-right"><strong>${parseFloat($('#total_allocated_amount').val()).toFixed(currencyDecimals)}</strong></td>
            </tr>`;
            html += '</tbody></table>';
            $('#allocationSummaryContent').html(html);
            $('#allocationSummary').show();
        } else {
            $('#allocationSummary').hide();
        }
    }

    // Form submission validation
    $('#allocationForm').on('submit', function(e) {
        const totalAllocation = parseFloat($('#total_allocated_amount').val()) || 0;
        
        if (!(allocDr > 0)) {
            alert('Please allocate an amount to at least one invoice (DR)');
            e.preventDefault();
            return;
        }
        // credits chosen can only settle the invoices chosen with them
        if (allocCr - allocDr > 0.0005) {
            alert(`The credits chosen (${allocCr.toFixed(currencyDecimals)}) are more than the invoices chosen (${allocDr.toFixed(currencyDecimals)}). Credits settle the invoices chosen with them.`);
            e.preventDefault();
            return;
        }
        if (totalAllocation - selectedAdvanceAmount > 0.0005) {
            alert(`Invoices less credits come to ${totalAllocation.toFixed(currencyDecimals)}, but only ${selectedAdvanceAmount.toFixed(currencyDecimals)} is left on the receipt.`);
            e.preventDefault();
            return;
        }
        
        if (!selectedAdvanceId) {
            alert('Please select an advance receipt to allocate');
            e.preventDefault();
            return;
        }
        
        // (2026-12-18) amounts are signed like the invoice (CR rows negative): any non-zero amount counts
        let hasAllocations = false;
        $('.hidden-amount').each(function() {
            if (Math.abs(parseFloat($(this).val()) || 0) > 0) {
                hasAllocations = true;
            }
        });
        
        if (!hasAllocations) {
            alert('Please allocate amounts to invoices');
            e.preventDefault();
            return;
        }
        
        let confirmationMessage = allocCr > 0
            ? `Settle invoices of ${allocDr.toFixed(currencyDecimals)} with credits of ${allocCr.toFixed(currencyDecimals)} and ${totalAllocation.toFixed(currencyDecimals)} from the receipt?\n\n`
            : `Are you sure you want to allocate ${totalAllocation.toFixed(currencyDecimals)}?\n\n`;
        confirmationMessage += `This will process payments using the selected advance receipt.\n`;
        confirmationMessage += `Remaining advance balance: ${(selectedAdvanceAmount - totalAllocatedAmount).toFixed(currencyDecimals)}`;
        
        if (!confirm(confirmationMessage)) {
            e.preventDefault();
        }
    });

    // Initial calculation
    updateTotalAllocation();
});

// (2026-11-11) credit sources (value "c<id>"): only debit invoices can take a credit.
// (2026-11-18) the list comes from the server (CA_TARGET_TYPES): it already allowed opening balances ('Balance'),
// but this page still had its own list without it, so opening balances were greyed out for a credit note.
$(function () {
    var TARGETS = @json(\App\Http\Controllers\MobizErpController::CA_TARGET_TYPES);
    $('.advance-radio').on('change', function () {
        if (!$(this).is(':checked') || String($(this).val()).charAt(0) !== 'c') return;
        $('.invoice-row').each(function () {
            var $r = $(this), ok = TARGETS.indexOf(String($r.data('type'))) !== -1 && parseFloat($r.data('amount')) > 0;
            if (!ok) {
                $r.find('.invoice-allocate-amount').prop('disabled', true).val(0).attr('placeholder', 'Not for credits');
                $r.css('opacity', .45);
            } else {
                $r.css('opacity', '');
            }
        });
    });
    // (2026-12-18) with a receipt, credit lines (CR: opening credit balances, returns, credit notes) can be chosen
    // too: they settle the invoices chosen together with the receipt
    $('.ca-undo').on('submit', function () { $(this).find('button').prop('disabled', true).text('Undoing…'); });
    // (2026-12-18) a customer with hundreds of open lines posted 3 fields per line: past PHP's max_input_vars (1000)
    // the rest was cut off (later lines and the total never reached the server). Only the lines with an amount are
    // sent, as one field (allocations_json); the per-line fields are left out. Runs after the checks above.
    $('#allocationForm').on('submit', function (e) {
        if (e.isDefaultPrevented()) return;
        var rows = [];
        $(this).find('.hidden-amount').each(function () {
            var amt = parseFloat($(this).val()) || 0;
            if (!amt) return;
            var m = String($(this).attr('name')).match(/^allocations\[([^\]]+)\]/);
            if (!m) return;
            var $f = $(this).closest('form'), id = m[1];
            rows.push({ invoice_id: $f.find('[name="allocations[' + id + '][invoice_id]"]').val() || id,
                        advance_id: $f.find('[name="allocations[' + id + '][advance_id]"]').val() || '', amount: $(this).val() });
        });
        $(this).find('input[name="allocations_json"]').remove();
        $('<input type="hidden" name="allocations_json">').val(JSON.stringify(rows)).appendTo(this);
        $(this).find('[name^="allocations["]').prop('disabled', true).attr('data-packed', '1');
    });
    // back to this page from the next one: the per-line fields work again
    window.addEventListener('pageshow', function () {
        $('#allocationForm [data-packed]').prop('disabled', false).removeAttr('data-packed');
        $('#allocationForm input[name="allocations_json"]').remove();
    });
    var $pre = $('.advance-radio:checked');
    if ($pre.length) { $pre.trigger('change'); $('html,body').animate({ scrollTop: $pre.closest('table').offset().top - 80 }, 300); }
});
</script>
@endsection