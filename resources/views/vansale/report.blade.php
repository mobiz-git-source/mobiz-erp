@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
/* Sales report: filters and summary (modernized 2026-11-04) */
.main-panel.vsr-page { flex:1 1 auto; width:auto !important; min-width:0; }
.vsr-page > .content-wrapper { padding:10px !important; }
.vsr-page .grid-margin { padding:0 !important; margin-bottom:0 !important; }
.vsr { --ink:#0f172a; --muted:var(--mz-muted); --line:#e3e7ef; --soft:#f6f7fb; --accent:var(--mz-accent); --good:#12805c; --bad:#c2362f; }
.vsr-head { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px; margin-bottom:12px; }
.vsr-head h4 { margin:0 !important; }
.vsr-head small { color:var(--muted); font-size:.78rem; }
.vsr-panel { background:var(--soft); border:1px solid #eceef4; border-radius:14px; padding:14px 14px 12px; margin-bottom:14px; }
.vsr-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(190px, 1fr)); gap:10px 12px; align-items:start; }
.vsr-f { min-width:0; }
.vsr-f.wide { grid-column:span 2; }
@media (max-width:560px) { .vsr-f.wide { grid-column:auto; } }
.vsr-f > label { display:block; font-size:.68rem !important; font-weight:700 !important; letter-spacing:.06em; text-transform:uppercase !important;
                 color:var(--muted) !important; margin:0 0 4px !important; text-align:left !important; }
.vsr .form-control { height:38px !important; border-radius:10px !important; border:1px solid var(--line) !important; font-size:.84rem !important;
                     color:var(--ink) !important; background-color:#fff !important; box-shadow:none !important; padding:0 12px !important; }
.vsr select.form-control { padding-right:28px !important; outline:none !important; }
.vsr .form-control:focus { border-color:var(--accent) !important; box-shadow:var(--mz-focus-ring) !important; }
.vsr-dates { display:grid; grid-template-columns:minmax(0, 1fr) minmax(0, 1fr); gap:6px; }
.vsr-quick { display:flex; flex-wrap:wrap; gap:6px; margin-top:6px; }
.vsr-quick button { border:1px solid var(--line); background:#fff; color:#475569; border-radius:999px; font-size:.72rem; font-weight:600; padding:3px 10px; cursor:pointer; }
.vsr-quick button:hover, .vsr-quick button.on { border-color:#c9cdf8; color:var(--accent); background:#f3f2ff; }
.vsr .select2-container { width:100% !important; }
.vsr .select2-container .select2-selection--single { height:38px !important; border-radius:10px !important; border:1px solid var(--line) !important;
                                                     display:flex !important; align-items:center !important; padding:0 !important; background:#fff !important; position:relative !important; }
.vsr .select2-container .select2-selection--single .select2-selection__rendered { line-height:normal !important; padding:0 44px 0 12px !important;
                                                     font-size:.84rem; color:var(--ink) !important; width:100%; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.vsr .select2-container .select2-selection__placeholder { color:#9aa3b2 !important; }
.vsr .select2-container .select2-selection--single .select2-selection__arrow { height:36px !important; top:1px !important; right:6px !important; }
.vsr .select2-container .select2-selection--single .select2-selection__clear { position:absolute !important; right:28px; top:50%; transform:translateY(-50%); margin:0 !important; color:#9aa3b2; float:none !important; }
.vsr-actions { display:flex; flex-wrap:wrap; align-items:center; gap:8px; padding-top:20px; }
.vsr-btn { display:inline-flex; align-items:center; gap:7px; height:38px; padding:0 16px !important; border-radius:10px !important; font-size:.84rem !important;
           font-weight:600; border:1px solid var(--line); background:#fff; color:#334155 !important; text-decoration:none !important; cursor:pointer; margin:0 !important; }
.vsr-btn:hover { border-color:#c9cdf8; color:var(--accent) !important; }
.vsr-btn.primary { background:linear-gradient(135deg, #4f46e5, #6d5dfc) !important; border-color:transparent; color:#fff !important; box-shadow:0 6px 14px -8px rgba(79,70,229,.8); }
.vsr-btn.primary:hover { filter:brightness(1.06); color:#fff !important; }
.vsr-btn.excel { color:var(--good) !important; border-color:#cdeedd; }
.vsr-btn.excel:hover { background:#edfaf4; }
.vsr-btn[disabled] { opacity:.5; cursor:not-allowed; }
.vsr-empty { text-align:center; color:var(--muted); font-size:.88rem; padding:26px 10px; border:1px dashed #dfe3ec; border-radius:12px; margin-bottom:14px; }
.vsr-alert { border-radius:10px; padding:9px 14px; font-size:.84rem; margin-bottom:12px; background:#e6f6ef; border:1px solid #c8ecda; color:var(--good); }
/* summary tiles: grand total row and before-VAT/discount row */
.vsr-stats-row { display:grid; grid-template-columns:repeat(6, minmax(0, 1fr)); gap:8px; margin-bottom:12px; }
@media (max-width:1300px) { .vsr-stats-row { grid-template-columns:repeat(3, minmax(0, 1fr)); } }
@media (max-width:640px) { .vsr-stats-row { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
.vsr-stats { display:contents; }
.vsr-stat { min-width:0; background:#fff; border:1px solid #eceef4; border-radius:12px; padding:7px 11px; border-left:3px solid var(--accent); }
.vsr-stat span { display:block; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; font-size:.63rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); }
.vsr-stat b { display:block; font-size:1.02rem; color:var(--ink); font-variant-numeric:tabular-nums; margin-top:1px; }
.vsr-stat.ret { border-left-color:#f59e0b; }
.vsr-stat.net { border-left-color:var(--good); background:#f7fcf9; }
.vsr-stat.negative { border-left-color:var(--bad); background:#fdf3f3; }
.vsr-stat.negative b { color:var(--bad); }
.vsr-stats.pre .vsr-stat { background:#fbfbfd; }
.vsr-stats.pre .vsr-stat b { font-size:1.02rem; }

/* Detailed view styling */
.invoice-header {
    border-top: 3px solid #007bff !important;
}
.invoice-header td {
    padding-top: 12px !important;
    padding-bottom: 12px !important;
}

/* Product details table styling */
.table-sm td, .table-sm th {
    padding: 6px 8px !important;
    font-size: 13px;
}
.table-sm thead th {
    border-bottom: 2px solid #dee2e6;
}

/* Summary view styling */
.table-hover tbody tr:hover {
    background-color: #f5f5f5;
}

/* ✅ Compact rows - #value-table's default Bootstrap table padding made
   every row noticeably tall, especially once the Employee/Sales
   Executive/So Reference columns were added. Tightened padding/line-height
   on this table specifically, without touching table-sm (used elsewhere
   for the invoice detail sub-table) or any other table on the page. */
#value-table td,
#value-table th {
    padding: 3px 4px !important;
    font-size: 13px;
    line-height: 1.3;
    vertical-align: middle;
    white-space: nowrap;
}
#value-table thead th {
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 0;
    text-transform: uppercase;
}
#value-table .badge {
    font-size: 11px;
    padding: 3px 6px;
}
#value-table .dropdown-toggle {
    padding: 0 6px;
    line-height: 1.6;
}

/* Make the report table fill the available content area */
.table-responsive {
    display: block;
    width: 100%;
    max-width: 100%;
    overflow-x: auto;
}

#value-table {
    width: 100% !important;
    min-width: 1200px;
    table-layout: auto !important;
    margin-bottom: 0;
}

#value-table th,
#value-table td {
    padding: 4px 6px !important;
    font-size: 12px;
    line-height: 1.3;
    vertical-align: middle;
    white-space: nowrap;
}

#value-table thead th {
    font-size: 11px;
}

/* Let the card and its content shrink correctly */
.card,
.card-body {
    min-width: 0;
    max-width: 100%;
}

/* Empty state → stretch header to full card width */
#value-table:has(tbody td.dataTables_empty),
#value-table.is-empty {
    width: 100% !important;
}

/* (2026-11-30) date needed / invoice-number-only notes */
.vsr-note { display:none; margin:10px 0 0; padding:9px 13px; border-radius:10px; font-size:.84rem; }
.vsr-note.warn { background:#fff7ed; border:1px solid #fed7aa; color:#9a3412; }
.vsr-note.info { background:#eef2ff; border:1px solid #c7d2fe; color:#3730a3; }
.vsr-f.vsr-off { opacity:.45; }
</style>

<div class="main-panel mz-panel vsr-page">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Sales Report</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body vsr">

                    <div class="vsr-head">
                        
                        <small>Van sales invoices and returns</small>
                    </div>

                    <form class="form-sample" action="{{ url('vansale-report') }}" method="get" id="vsr-form">
                        <div class="vsr-panel">
                            <div class="vsr-grid">
                                <div class="vsr-f">
                                    <label for="salesman_id">Sales executive</label>
                                    <select class="form-control" name="salesman_id" id="salesman_id">
                                        <option value="0">All sales executives</option>
                                        @foreach($salesmen as $salesman)
                                            <option value="{{ $salesman->id }}" {{ request('salesman_id') == $salesman->id ? 'selected' : '' }}>{{ $salesman->name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="vsr-f">
                                    <label for="invoice_no">Invoice no</label>
                                    <select class="form-control" name="invoice_no" id="invoice_no"></select>
                                </div>

                                <div class="vsr-f">
                                    <label for="sale_to">Sale to</label>
                                    <select class="form-control" name="sale_to" id="sale_to">
                                        <option value="all" {{ request('sale_to', 'customer') == 'all' ? 'selected' : '' }}>All</option>
                                        <option value="customer" {{ request('sale_to', 'customer') == 'customer' ? 'selected' : '' }}>Customer</option>
                                        <option value="employee" {{ request('sale_to') == 'employee' ? 'selected' : '' }}>Employee</option>
                                    </select>
                                </div>

                                <div class="vsr-f wide" id="customer-wrap">
                                    <label for="customer_id">Customer</label>
                                    <select class="form-control searchable-select" name="customer_id" id="customer_id" data-placeholder="All customers">
                                        <option value="0">All customers</option>
                                        @foreach($customer as $custom)
                                            <option value="{{ $custom->id }}" {{ request('customer_id') == $custom->id ? 'selected' : '' }}>{{ $custom->name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="vsr-f wide" id="employee-wrap" style="display:none;">
                                    <label for="employee_id">Employee</label>
                                    <select class="form-control searchable-select" name="employee_id" id="employee_id" data-placeholder="All employees">
                                        <option value="0">All employees</option>
                                        @foreach($employees as $emp)
                                            <option value="{{ $emp->id }}" {{ request('employee_id') == $emp->id ? 'selected' : '' }}>{{ $emp->name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="vsr-f">
                                    <label for="status">Status</label>
                                    <select class="form-control" name="status" id="status">
                                        <option value="">All statuses</option>
                                        @if($showDraft)
                                            <option value="1" {{ request('status') == '1' ? 'selected' : '' }}>Draft</option>
                                        @endif
                                        <option value="2" {{ request('status') == '2' ? 'selected' : '' }}>Confirmed</option>
                                        <option value="5" {{ request('status') == '5' ? 'selected' : '' }}>Awaiting approval</option>
                                        <option value="0" {{ request('status') == '0' ? 'selected' : '' }}>Cancelled</option>
                                    </select>
                                </div>

                                <div class="vsr-f">
                                    <label for="report_type">Report</label>
                                    <select class="form-control" name="report_type" id="report_type">
                                        <option value="summary"  {{ request('report_type', 'summary') == 'summary'  ? 'selected' : '' }}>Summary</option>
                                        <option value="detailed" {{ request('report_type') == 'detailed' ? 'selected' : '' }}>Detailed (by product)</option>
                                    </select>
                                </div>

                                <div class="vsr-f">
                                    <label for="record_type">Records</label>
                                    <select class="form-control" name="record_type" id="record_type">
                                        <option value="all"     {{ request('record_type', 'all') == 'all' ? 'selected' : '' }}>Invoices and returns</option>
                                        <option value="invoice" {{ request('record_type') == 'invoice' ? 'selected' : '' }}>Invoices only</option>
                                        <option value="return"  {{ request('record_type') == 'return'  ? 'selected' : '' }}>Returns only</option>
                                    </select>
                                </div>

                                <div class="vsr-f">
                                    <label for="integration_type">Invoice type</label>
                                    <select class="form-control" name="integration_type" id="integration_type">
                                        <option value="">All invoice types</option>
                                        @foreach($invoiceTypes as $type)
                                            <option value="{{ $type->id }}" {{ request('integration_type') == $type->id ? 'selected' : '' }}>{{ $type->code }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="vsr-f wide">
                                    <label>Date</label>
                                    <div class="vsr-dates">
                                        <input type="date" name="from_date" id="from_date" class="form-control" value="{{ request('from_date') }}" title="From">
                                        <input type="date" name="to_date" id="to_date" class="form-control" value="{{ request('to_date') }}" title="To">
                                    </div>
                                    <div class="vsr-quick" id="vsr-quick">
                                        <button type="button" data-range="today">Today</button>
                                        <button type="button" data-range="yesterday">Yesterday</button>
                                        <button type="button" data-range="week">This week</button>
                                        <button type="button" data-range="month">This month</button>
                                        <button type="button" data-range="lastmonth">Last month</button>
                                    </div>
                                </div>

                            <div class="vsr-actions vsr-f wide">
                                <button type="submit" class="vsr-btn primary submit"><i class="fa fa-search"></i> Get report</button>
                                <a class="vsr-btn" href="{{ url('vansale-report') }}">Reset</a>
                                <button type="button" class="vsr-btn excel" id="myexel" onclick="exportCurrentReport()" {{ $hasFilter ? '' : 'disabled' }} title="{{ $hasFilter ? 'Export to Excel' : 'Get the report first' }}">
                                    <i class="fa fa-file-excel-o"></i> Excel
                                </button>
                            </div>
                            </div>
                            <div class="vsr-note warn" id="vsr-need-date"><i class="fa fa-calendar"></i> Select a date range (From / To), or enter an invoice number.</div>
                            <div class="vsr-note info" id="vsr-inv-only"><i class="fa fa-info-circle"></i> Invoice number given: only that invoice / return is shown, the other filters are not applied.</div>
                        </div>
                    </form>

                    @if(!$hasFilter)
                        <div class="vsr-empty">Choose at least one filter and press <b>Get report</b>.</div>
                    @endif

                    @if($message = Session::get('success'))
                        <div class="vsr-alert">{{ $message }}</div>
                    @endif

                    {{-- Sales / returns / net: grand total (row 1) and before VAT/discount, the figure posted to Sales Revenue (row 2).
                         Filled from json.sums after each DataTable load; summary report only. --}}
                    <div class="vsr-stats-row">
                    <div class="vsr-stats" id="report-stat-strip" style="display:none;">
                        <div class="vsr-stat"><span>Sales &middot; grand total</span><b id="stat-sales">0.00</b></div>
                        <div class="vsr-stat ret"><span>Returns &middot; grand total</span><b id="stat-returns">0.00</b></div>
                        <div class="vsr-stat net" id="stat-net-chip"><span>Net &middot; grand total</span><b id="stat-net">0.00</b></div>
                    </div>
                    <div class="vsr-stats pre" id="report-stat-strip-pretax" style="display:none;">
                        <div class="vsr-stat"><span>Sales &middot; before VAT/disc</span><b id="stat-sales-pretax">0.00</b></div>
                        <div class="vsr-stat ret"><span>Returns &middot; before VAT/disc</span><b id="stat-returns-pretax">0.00</b></div>
                        <div class="vsr-stat net" id="stat-net-pretax-chip"><span>Net &middot; before VAT/disc</span><b id="stat-net-pretax">0.00</b></div>
                    </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover" id="value-table">
                            <thead>
                                <tr>
                                @if($reportType === 'summary')
   <th>Inv No</th>
    <th>Type</th>
    <th>Date</th>
    <th>Name</th>
    <th>User</th>
    <th>Sales Exec</th>
    <th>CUR</th>
    <th style="text-align:right;">Ex Rate</th>
    <th style="text-align:right;">Total</th>
    <th style="text-align:right;">Disc</th>
    <th style="text-align:right;">Sub Total</th>
    <th style="text-align:right;">VAT</th>
    <th style="text-align:right;">Round</th>
    <th style="text-align:right;">Grand Total</th>
    <th>Status</th>
    <th>Action</th>
    <th>SO Ref</th>
    <th>Narration</th>
@else
                                               <th>Inv No</th>
    <th>Type</th>
    <th>Date</th>
    <th>Customer</th>
    <th>User</th>
    <th>Sales Exec</th>
    <th>Product</th>
    <th>Unit</th>
    <th style="text-align:right;">Qty</th>
    <th>Type</th>
    <th style="text-align:right;">Rate</th>
    <th style="text-align:right;">Disc</th>
    <th style="text-align:right;">Sub Total</th>
    <th style="text-align:right;">VAT</th>
    <th style="text-align:right;">Amount</th>
    <th>Status</th>
    <th>Action</th>
    <th>SO Ref</th>
    <th>Narration</th>
@endif
                            </thead>
                            <tbody>
                                {{-- Rows loaded via DataTables (server-side ajax) --}}
                            </tbody>
                            @if($reportType === 'summary')
                                <tfoot>
                                    <tr style="background-color: #e9ecef; font-weight: bold;" id="report-totals-row">
                                        <td colspan="8" class="text-right"><strong>Totals:</strong></td>
                                        <td style="text-align: right;"><strong id="ft-total">0.00</strong></td>
                                        <td style="text-align: right;"><strong id="ft-discount">0.00</strong></td>
                                        <td style="text-align: right;"><strong id="ft-sub-total">0.00</strong></td>
                                        <td style="text-align: right;"><strong id="ft-vat">0.00</strong></td>
                                        <td style="text-align: right;"><strong id="ft-round-off">0.00</strong></td>
                                        <td style="text-align: right;"><strong id="ft-grand-total">0.00</strong></td>
                                        <td colspan="4"></td>
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

{{-- Audit Log Modal --}}
<div class="modal fade" id="auditLogModal" tabindex="-1" aria-labelledby="auditLogModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Audit Log</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <table class="table table-bordered" id="auditLogTable">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Time</th>
                            <th>User</th>
                            <th>Reference No</th>
                            <th>Remarks</th>
                            <th>Internal Remarks</th>
                            <th>Cancelled On</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
@php
    $defaultDecimals = \App\Models\Currancy::Store()->where('is_default',1)
        ->value('no_of_decimals') ?? 2;
@endphp

<script>
var currencyDecimals = {{ $defaultDecimals }};
</script>

<!-- Bootstrap 5 JS and Popper -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>



<script>
var reportType = @json($reportType);
var storeId    = {{ Auth::user()->store_id }};
var store15PrintUrlTemplate = "{{ route('vansale.print.store15', ['id' => '__ID__']) }}";

function statusBadge(status) {
    if (status == 0) return '<label class="badge badge-danger">Cancelled</label>';
    if (status == 1) return '<label class="badge badge-warning">Draft</label>';
    if (status == 5) return '<label class="badge badge-secondary">Awaiting Approval</label>';
    return '<label class="badge badge-success">Confirm</label>';
}

function typeBadge(type) {
    if (type === 'vanreturn') return '<span class="badge badge-warning">Van return</span>';   // (2026-12-07) from the app
    if (type === 'return') {
        return '<span class="badge badge-warning">Return</span>';
    }
    return '<span class="badge badge-info">Invoice</span>';
}

function fmtNumber(n) {
    return Number(n || 0).toLocaleString(undefined, {
        minimumFractionDigits: currencyDecimals,
        maximumFractionDigits: currencyDecimals
    });
}

function actionMenu(id, invoiceNo, recordType, status) {
    var type = recordType || 'invoice';
    // (2026-12-07) a van return from the app opens on its own page
    if (type === 'vanreturn') {
        return '<div class="dropdown"><button class="btn btn-sm btn-light dropdown-toggle" type="button" data-toggle="dropdown">&#9776;</button>' +
            '<ul class="dropdown-menu"><li><a class="dropdown-item" href="van-salesreturn/' + id + '/view">View</a></li></ul></div>';
    }
    var awaitingApproval = (status == 5);
    // ✅ NEW: a cancelled record (status 0) is blocked from printing the
    // same way an awaiting-approval one is - both no longer represent a
    // printable, current transaction. See printBlockedResponse() in
    // VanSaleReportController for the matching server-side check (this
    // is only the UI-level convenience; that's the real enforcement).
    // var isCancelled = (status == 0);
    var printBlocked = awaitingApproval;
    var printBlockedReason = awaitingApproval
        ? 'Awaiting approval - printing is disabled until this is approved'
        : 'This record has been cancelled and cannot be printed';

    var printItem;
    if (printBlocked) {
        printItem = '<li><a class="dropdown-item disabled text-muted" href="javascript:void(0);" ' +
            'title="' + printBlockedReason + '" ' +
            'onclick="return false;"><i class="fa fa-print"></i> Print Invoice</a></li>';
    } else {
        printItem = (storeId == 15)
            ? '<li><a class="dropdown-item" href="' + store15PrintUrlTemplate.replace('__ID__', id) + '" target="_blank"><i class="fa fa-print"></i> Print Invoice</a></li>'
            : '<li><a class="dropdown-item" href="vanrsale/' + id + '/print_logo?record_type=' + type + '" target="_blank">Print With Logo</a></li>';
    }

    var printWithoutLogoItem = printBlocked
        ? '<li><a class="dropdown-item disabled text-muted" href="javascript:void(0);" ' +
          'title="' + printBlockedReason + '" ' +
          'onclick="return false;">Print Without Logo</a></li>'
        : '<li><a class="dropdown-item" href="vanrsale/' + id + '/print_without_logo?record_type=' + type + '" target="_blank">Print Without Logo</a></li>';

    return '<div class="dropdown">' +
        '<button class="btn btn-sm btn-light dropdown-toggle" type="button" data-toggle="dropdown">&#9776;</button>' +
        '<ul class="dropdown-menu">' +
            '<li><a class="dropdown-item" href="vanrsale/' + id + '/view?record_type=' + type + '">View</a></li>' +
            printItem +
            printWithoutLogoItem +
            {{-- ✅ FIX: was passing row.reversal_invoice_no here, which is
                 NULL for any invoice that hasn't been cancelled - the
                 modal's fetch() query filters on reference_no exactly, so
                 an empty string matched nothing, and every edit log
                 (which is recorded under the invoice's OWN invoice_no,
                 not a reversal number) was invisible. A cancelled
                 invoice's reversal transaction gets its own report row
                 with its own invoice_no matching what soSaleCancel()
                 logged under, so passing invoice_no here still correctly
                 surfaces cancellation logs from THAT row. --}}
            '<li><a href="javascript:void(0);" class="dropdown-item openAuditLog" data-id="' + id + '" data-invoice="' + (invoiceNo || '') + '">Audit Log</a></li>' +
        '</ul></div>';
}

function summaryColumns() {
    return [
        { data: 'invoice_no' },
        { data: 'record_type', render: typeBadge },
        { data: 'in_date' },
        { data: 'customer_name' },
        { data: 'user_name' },
        { data: 'salesman_name' },
        { data: 'currency_code' },
        { data: 'exchange_rate', className: 'text-right' },
        { data: 'total',       className: 'text-right' },
        { data: 'discount',    className: 'text-right' },
        { data: 'sub_total',   className: 'text-right' },
        { data: 'vat',         className: 'text-right' },
        { data: 'round_off',   className: 'text-right' },
        { data: 'grand_total', className: 'text-right' },
        { data: 'status',      render: statusBadge },
{ data: null, orderable: false, render: function (row) { return actionMenu(row.id, row.invoice_no, row.record_type, row.status); } },        { data: 'so_reference' },
        { data: 'narration' },
    ];
}

function detailedColumns() {
    return [
        { data: 'invoice_no' },
        { data: 'record_type', render: typeBadge },
        { data: 'in_date' },
        { data: 'customer_name' },
        { data: 'user_name' },
        { data: 'salesman_name' },
        { data: 'product_name' },
        { data: 'unit' },
        { data: 'quantity',     className: 'text-right' },
        { data: 'product_type' },
        { data: 'rate',         className: 'text-right' },
        { data: 'discount',     className: 'text-right' },
        { data: 'sub_total',    className: 'text-right' },
        { data: 'vat',          className: 'text-right' },
        { data: 'amount',       className: 'text-right' },
        { data: 'status',       render: statusBadge },
{ data: null, orderable: false, render: function (row) { return actionMenu(row.invoice_id, row.invoice_no, row.record_type, row.status); } },        { data: 'so_reference' },
        { data: 'narration' },
    ];
}

function buildFilterData(dtd) {
    dtd = dtd || {};
    dtd.report_type      = reportType;
    dtd.record_type      = $('#record_type').val();
    dtd.salesman_id      = $('#salesman_id').val();
    dtd.invoice_no       = $('#invoice_no').val();
    dtd.customer_id      = $('#customer_id').val();
    dtd.sale_to          = $('#sale_to').val();       // NEW
    dtd.employee_id      = $('#employee_id').val();   // NEW
    dtd.status           = $('#status').val();
    dtd.integration_type = $('#integration_type').val();
    dtd.from_date        = $('input[name="from_date"]').val();
    dtd.to_date          = $('input[name="to_date"]').val();
    return dtd;
}
// (2026-11-30) a date range or an invoice number is needed (an empty report otherwise)
function vsrReady() {
    var ok = !!($('#invoice_no').val() || $('input[name="from_date"]').val() || $('input[name="to_date"]').val());
    $('#vsr-need-date').toggle(!ok);
    return ok;
}
window.exportCurrentReport = function () {
    if (!vsrReady()) return;
    var query = $.param(buildFilterData({}));
    window.location.href = "{{ url('vansale-report/export') }}?" + query;
};

$(document).ready(function () {

    $('.searchable-select').each(function () {
        $(this).select2({ placeholder: $(this).data('placeholder') || 'All', allowClear: true, width: '100%' });
    });

    // quick date ranges
    (function () {
        var pad = function (n) { return (n < 10 ? '0' : '') + n; };
        var ymd = function (d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); };
        function range(r) {
            var t = new Date(); t.setHours(0, 0, 0, 0);
            var f = new Date(t), to = new Date(t);
            if (r === 'yesterday') { f.setDate(t.getDate() - 1); to = new Date(f); }
            else if (r === 'week') { f.setDate(t.getDate() - ((t.getDay() + 6) % 7)); }
            else if (r === 'month') { f = new Date(t.getFullYear(), t.getMonth(), 1); }
            else if (r === 'lastmonth') { f = new Date(t.getFullYear(), t.getMonth() - 1, 1); to = new Date(t.getFullYear(), t.getMonth(), 0); }
            return [ymd(f), ymd(to)];
        }
        function mark() {
            var f = $('#from_date').val(), to = $('#to_date').val();
            $('#vsr-quick button').each(function () { var r = range($(this).data('range')); $(this).toggleClass('on', r[0] === f && r[1] === to); });
        }
        $('#vsr-quick').on('click', 'button', function () { var r = range($(this).data('range')); $('#from_date').val(r[0]); $('#to_date').val(r[1]); mark(); });
        $('#from_date, #to_date').on('change', mark);
        mark();
    })();

    $('#invoice_no').select2({
        placeholder: "Search Invoice No",
        allowClear: true,
        minimumInputLength: 3,
        ajax: {
            url: "{{ url('search-invoice-no') }}",
            dataType: 'json',
            delay: 250,
            data: function (params) { return { search: params.term }; },
            processResults: function (data) { return { results: data }; },
            cache: true
        }
    });

    $('#vsr-form').on('submit', function (e) { if (!vsrReady()) { e.preventDefault(); $('#from_date').focus(); } });
    $('#from_date, #to_date').on('change', function () { if ($('#vsr-need-date').is(':visible')) vsrReady(); });
    // invoice number given: the other filters are ignored by the report - show that
    function vsrInvOnly() {
        var on = !!$('#invoice_no').val();
        $('#vsr-form .vsr-f').not($('#invoice_no').closest('.vsr-f')).not('.vsr-actions').toggleClass('vsr-off', on);
        $('#vsr-inv-only').toggle(on);
        if (on) $('#vsr-need-date').hide();
    }
    $('#invoice_no').on('change', vsrInvOnly);

    @if(request('invoice_no'))
        var option = new Option("{{ request('invoice_no') }}", "{{ request('invoice_no') }}", true, true);
        $('#invoice_no').append(option).trigger('change');
    @endif
function toggleSaleTo() {
    var saleTo = $('#sale_to').val();
    if (saleTo === 'employee') {
        $('#customer-wrap').hide();
        $('#employee-wrap').show();
        $('#customer_id').val('0').trigger('change.select2');
    } else if (saleTo === 'all') {
        // Neither party dropdown applies when showing both - clear and
        // hide both so a stale customer_id/employee_id from a previous
        // selection doesn't silently keep filtering.
        $('#customer-wrap').hide();
        $('#employee-wrap').hide();
        $('#customer_id').val('0').trigger('change.select2');
        $('#employee_id').val('0').trigger('change.select2');
    } else {
        $('#customer-wrap').show();
        $('#employee-wrap').hide();
        $('#employee_id').val('0').trigger('change.select2');
    }
}
$('#sale_to').on('change', toggleSaleTo);
toggleSaleTo();
vsrInvOnly();
    $('#value-table').DataTable({
        processing: true,
        serverSide: true,
        searching: false,
        ordering: false,
       
        ajax: {
            url: "{{ url('vansale-report/datatable') }}",
            type: 'GET',
            data: buildFilterData,
            dataSrc: function (json) {
                if (json.notice) { $('#vsr-need-date').text(json.notice).show(); }
                if (json.error) {
                    console.error(json.error);
                    return [];
                }
                if (reportType === 'summary') {
                    var s = json.sums || {};
                    $('#ft-total').text(fmtNumber(s.total));
                    $('#ft-discount').text(fmtNumber(s.discount));
                    $('#ft-sub-total').text(fmtNumber(s.sub_total));
                    $('#ft-vat').text(fmtNumber(s.vat));
                    $('#ft-round-off').text(fmtNumber(s.round_off));
                    $('#ft-grand-total').text(fmtNumber(s.grand_total));

                    // ✅ NEW: Sales/Returns/Net summary chips.
                    // sales_grand_total/return_grand_total are both raw,
                    // unsigned figures from the server (see
                    // VanSaleReportController::computeCombinedReportSums())
                    // - Net reuses the existing combined s.grand_total,
                    // which already accounts for returns being a credit
                    // against sales in "All Records" mode.
                    var netVal = s.grand_total || 0;
                    $('#stat-sales').text(fmtNumber(s.sales_grand_total));
                    $('#stat-returns').text(fmtNumber(s.return_grand_total));
                    $('#stat-net').text(fmtNumber(netVal));
                    $('#stat-net-chip').toggleClass('negative', netVal < 0);
                    $('#report-stat-strip').show();

                    // ✅ NEW: same three figures, on the PRE-tax,
                    // PRE-discount total instead of grand_total - see the
                    // HTML comment above #report-stat-strip-pretax for why
                    // this is a separate row rather than replacing the one
                    // above. sales_total/return_total are unsigned, same
                    // convention as sales_grand_total/return_grand_total;
                    // Net reuses the existing combined s.total, which
                    // already applies the same sign convention as
                    // s.grand_total (returns subtracted in "All Records"
                    // mode - see computeCombinedReportSums()).
                    var netPretaxVal = s.total || 0;
                    $('#stat-sales-pretax').text(fmtNumber(s.sales_total));
                    $('#stat-returns-pretax').text(fmtNumber(s.return_total));
                    $('#stat-net-pretax').text(fmtNumber(netPretaxVal));
                    $('#stat-net-pretax-chip').toggleClass('negative', netPretaxVal < 0);
                    $('#report-stat-strip-pretax').show();
                } else {
                    $('#report-stat-strip').hide();
                    $('#report-stat-strip-pretax').hide();
                }
                return json.data;
            }
        },
        columns: reportType === 'detailed' ? detailedColumns() : summaryColumns(),
               rowCallback: function (row, data) {
            if (reportType === 'detailed' && data.is_first) {
                $(row).addClass('invoice-header');
            }
        },
        drawCallback: function () {
            var isEmpty = $('#value-table tbody td.dataTables_empty').length > 0;
            $('#value-table').toggleClass('is-empty', isEmpty);
        },
        language: { emptyTable: 'Sorry, No Records found!' },
    });

    // Audit log (delegated)
    $(document).on('click', '.openAuditLog', function () {
        let referenceId = $(this).data('id');
        let referenceNo = $(this).data('invoice');

        $.ajax({
            url: "{{ url('audit-log/fetch') }}",
            method: "GET",
            data: { reference_id: referenceId, reference_no: referenceNo },
            success: function (data) {
                $('#auditLogTable tbody').empty();

                if (data.length > 0) {
                    data.forEach(row => {
                        $('#auditLogTable tbody').append(`
                            <tr>
                                <td>${row.date}</td>
                                <td>${row.time}</td>
                                <td>${row.user_name}</td>
                                <td>${row.reference_no}</td>
                                <td>${row.remarks}</td>
                                <td>${row.internal_remarks}</td>
                                <td>${row.created_at}</td>
                            </tr>
                        `);
                    });
                } else {
                    $('#auditLogTable tbody').append('<tr><td colspan="7" class="text-center">No logs found</td></tr>');
                }

                $('#auditLogModal').modal('show');
            },
            error: function () {
                alert('Failed to load audit logs.');
            }
        });
    });
});
</script>
@endsection