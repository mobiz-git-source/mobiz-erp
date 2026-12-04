@extends('layouts.layout')

@section('content')
<style>
    /* Pagination styling to match the .smr card theme */
.smr-pagination-wrap {
    display: flex;
    justify-content: center;
    margin-top: 18px;
}
.smr-pagination-wrap nav {
    width: 100%;
}
.smr-pagination-wrap .pagination {
    margin: 0;
    gap: 6px;
    justify-content: center;
}
.smr-pagination-wrap .page-item .page-link,
.smr-pagination-wrap .page-item > span,
.smr-pagination-wrap .page-item > a {
    border: 1px solid #dfe3ec;
    border-radius: 8px;
    color: #2D4099;
    font-size: 13px;
    font-weight: 600;
    padding: 8px 14px;
    background: #fff;
    box-shadow: none;
    transition: background .15s ease, color .15s ease, border-color .15s ease;
}
.smr-pagination-wrap .page-item .page-link:hover,
.smr-pagination-wrap .page-item > a:hover {
    background: #eef1fb;
    border-color: #2D4099;
    color: #2D4099;
}
.smr-pagination-wrap .page-item.active .page-link {
    background: #2D4099;
    border-color: #2D4099;
    color: #fff;
}
.smr-pagination-wrap .page-item.disabled .page-link,
.smr-pagination-wrap .page-item.disabled > span {
    background: #f5f6fa;
    color: #b3b7c4;
    border-color: #e7eaf3;
    cursor: not-allowed;
}
.smr-pagination-wrap .page-link:focus {
    box-shadow: 0 0 0 .15rem rgba(45,64,153,.15);
}
    .smr-card { border: none; box-shadow: 0 2px 10px rgba(0,0,0,.06); border-radius: 12px; overflow: hidden; }
    .smr-header { padding: 18px 24px; border-bottom: 1px solid #eef0f5; }
    .smr-header .card-title { margin: 0; font-weight: 600; }
    .smr-filter-bar { background: #f8f9fc; border-bottom: 1px solid #eef0f5; padding: 18px 24px; }
    .smr-filters { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 14px; }
    .smr-field { display: flex; flex-direction: column; gap: 6px; }
    .smr-field label { margin: 0; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: .03em; color: #6c757d; }
    .smr-field .form-control, .smr-field .input-group { height: 40px; }
    .smr-field .form-control { border-radius: 8px; border: 1px solid #dfe3ec; font-size: 14px; }
    .smr-field .form-control:focus { border-color: #2D4099; box-shadow: 0 0 0 .15rem rgba(45,64,153,.15); }
    .smr-field.smr-w-date { width: 150px; }
    .smr-field.smr-w-sm { width: 150px; }
    .smr-field.smr-w-md { width: 190px; }
    .smr-field.smr-w-search { flex: 1 1 240px; min-width: 220px; }
    .smr-actions { display: flex; gap: 8px; margin-left: auto; }
    .smr-actions .btn { height: 40px; border-radius: 8px; display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; }
    .smr-body { padding: 20px 24px; }
    @media (max-width: 767px) {
        .smr-actions { margin-left: 0; width: 100%; }
        .smr-actions .btn { flex: 1; justify-content: center; }
    }
</style>
<div class="main-panel">
  <div class="content-wrapper">
    <div class="col-12 grid-margin createtable">
      <div class="card smr-card">
        <div class="smr-header">
            <h3 class="card-title">Sales Margin Report</h3>
        </div>

        <div class="smr-filter-bar">
            <form method="GET" action="{{ route('sales-margin.index') }}" id="filterForm">
                <div class="smr-filters">
                    <div class="smr-field smr-w-date">
                        <label>From Date</label>
                        <input type="date" name="from_date" class="form-control"
                               value="{{ request('from_date') }}" max="{{ date('Y-m-d') }}">
                    </div>

                    <div class="smr-field smr-w-date">
                        <label>To Date</label>
                        <input type="date" name="to_date" class="form-control"
                               value="{{ request('to_date') }}" max="{{ date('Y-m-d') }}">
                    </div>

                    <div class="smr-field smr-w-sm">
                        <label>Report Type</label>
                        <select name="report_type" class="form-control" id="reportType">
                            <option value="detail" {{ request('report_type', 'detail') == 'detail' ? 'selected' : '' }}>Detail</option>
                            <option value="summary" {{ request('report_type') == 'summary' ? 'selected' : '' }}>Summary by product</option>
                            <option value="customer" {{ request('report_type') == 'customer' ? 'selected' : '' }}>Summary by customer</option>
                            <option value="salesman" {{ request('report_type') == 'salesman' ? 'selected' : '' }}>Summary by sales executive</option>
                        </select>
                    </div>

                    <div class="smr-field smr-w-md">
                        <label>Customer</label>
                        <select name="customer_id" class="form-control">
                            <option value="">All Customers</option>
                            @foreach($customers as $customer)
                                <option value="{{ $customer->id }}" {{ request('customer_id') == $customer->id ? 'selected' : '' }}>
                                    {{ $customer->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="smr-field smr-w-md">
                        <label>Customer Group</label>
                        <select name="group_id" class="form-control">
                            <option value="">All Groups</option>
                            @foreach($customerGroups as $group)
                                <option value="{{ $group->id }}" {{ request('group_id') == $group->id ? 'selected' : '' }}>
                                    {{ $group->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="smr-field smr-w-md">
                        <label>Sales Executive</label>
                        <select name="sales_executive_id" class="form-control">
                            <option value="">All Executives</option>
                            @foreach($salesExecutives as $executive)
                                <option value="{{ $executive->id }}" {{ request('sales_executive_id') == $executive->id ? 'selected' : '' }}>
                                    {{ $executive->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="smr-field smr-w-search">
                        <label>Search</label>
                        <div class="input-group">
                            <input type="text" name="search" class="form-control"
                                   placeholder="Search by invoice or product..."
                                   value="{{ request('search') }}">
                            <div class="input-group-append">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="smr-actions">
                        <a href="{{ route('sales-margin.index') }}" class="btn btn-secondary">
                            <i class="fas fa-redo"></i> Reset
                        </a>
                        {{-- No longer a plain link: this now starts a background job
                             and polls for completion, so long ranges can't 524. --}}
                        <button type="button" id="exportBtn" class="btn btn-success">
                            <i class="fas fa-file-excel"></i> <span id="exportBtnLabel">Export Excel</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <div class="smr-body">

            {{-- (2026-11-28) weekly / monthly / quarterly / half-yearly / yearly comparison, with the filters above --}}
            @include('partials.period-split')
            <div id="smSplit"></div>

            {{-- Export progress / result --}}
            <div id="exportStatusBox" class="alert alert-info d-none mt-2 mb-3 py-2 px-3" style="font-size:13px">
                <span id="exportStatusText">Starting export...</span>
            </div>

            @if(request()->has('from_date') || request()->has('to_date') || request()->has('search'))

                       @if(!empty($reportTotals))
            @php
                $totalRev    = $reportTotals['revenue'];
                $totalCogs   = $reportTotals['cogs'];
                $totalMargin = $reportTotals['margin'];
                $overallPct  = $totalRev > 0 ? round(($totalMargin / $totalRev) * 100, $currencyDecimals ?? 2) : null;
            @endphp
            <div class="row mb-3">
                <div class="col-md-3">
                    <div class="p-3 rounded text-center" style="background:#e8ebf7">
                        <div class="text-muted small">Revenue (report period)</div>
                        <div class="font-weight-bold">{{ number_format($totalRev, $currencyDecimals ?? 2) }}</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="p-3 rounded text-center" style="background:#e8ebf7">
                        <div class="text-muted small">COGS (report period)</div>
                        <div class="font-weight-bold">{{ number_format($totalCogs, $currencyDecimals ?? 2) }}</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="p-3 rounded text-center" style="background:{{ $totalMargin < 0 ? '#ffe5e5' : '#e8ebf7' }}">
                        <div class="text-muted small">Margin (report period)</div>
                        <div class="font-weight-bold {{ $totalMargin < 0 ? 'text-danger' : '' }}">
                            {{ number_format($totalMargin, $currencyDecimals ?? 2) }}
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="p-3 rounded text-center" style="background:{{ ($overallPct !== null && $overallPct < 0) ? '#ffe5e5' : '#e8ebf7' }}">
                        <div class="text-muted small">Margin % (report period)</div>
                        <div class="font-weight-bold {{ ($overallPct !== null && $overallPct < 0) ? 'text-danger' : '' }}">
                            {{ $overallPct !== null ? $overallPct . '%' : 'N/A' }}
                        </div>
                    </div>
                </div>
            </div>
            @endif

            <div class="table-responsive">
                <table id="salesMarginTable" class="table table-bordered table-hover" style="font-size:13px">
                  <thead class="thead-dark">
    @php
        // (2026-12-04) by customer / by sales executive: one row per customer / salesman, no unit or quantity
        $rt = in_array(request('report_type'), ['summary', 'customer', 'salesman'], true) ? request('report_type') : 'detail';
        $byParty = in_array($rt, ['customer', 'salesman'], true);
    @endphp
    <tr>
        @if($rt == 'detail')
            <th>Date</th>
            <th>Invoice No</th>
        @endif
        <th>{{ ['customer' => 'Customer', 'salesman' => 'Sales executive'][$rt] ?? 'Product' }}</th>
        @unless($byParty)<th class="">Unit</th><th class="text-right">Qty</th>@endunless
        <th class="text-right">Revenue</th>
        <th class="text-right">COGS</th>
        <th class="text-right">Margin</th>
        <th class="text-right">Margin %</th>
        @unless($byParty)<th class="text-right" title="Recalculated cost per unit: the production or purchase cost in effect on each sale's date; in a summary, weighted by the quantity of each sale">Wtd Avg COGS/Unit</th>@endunless
        <th class="text-right" title="Recalculated COGS: each line's quantity × the cost in effect on its sale date, added up">Wtd Avg COGS</th>
        <th title="Posted COGS source, and what the recalculation used">Cost Reference</th>
    </tr>
</thead>
<tbody>
    @forelse($salesMargins as $margin)
    <tr class="{{ $margin->margin < 0 ? 'table-danger' : '' }}">
        @if($rt == 'detail')
            <td>{{ \Carbon\Carbon::parse($margin->in_date)->format('d-M-Y') }}</td>
            <td>{{ $margin->invoice_no }}</td>
        @endif
        <td>{{ $margin->product_name }}</td>
        @unless($byParty)
         <td class="">{{ $margin->unit ?? 'N/A' }}</td>
         <td class="text-right">{{ rtrim(rtrim(number_format((float) ($margin->quantity ?? 0), 3), '0'), '.') }}</td>
        @endunless
        <td class="text-right">{{ number_format($margin->sales_revenue, $currencyDecimals ?? 2) }}</td>
        <td class="text-right">{{ number_format($margin->cogs, $currencyDecimals ?? 2) }}</td>
        <td class="text-right {{ $margin->margin < 0 ? 'text-danger font-weight-bold' : '' }}">
            {{ number_format($margin->margin, $currencyDecimals ?? 2) }}
        </td>
        <td class="text-right {{ ($margin->margin_pct !== null && $margin->margin_pct < 0) ? 'text-danger font-weight-bold' : '' }}">
            {{ $margin->margin_pct !== null ? $margin->margin_pct . '%' : 'N/A' }}
        </td>
        @unless($byParty)
        <td class="text-right">
            {{ $margin->weighted_avg_cogs !== null ? number_format($margin->weighted_avg_cogs, 4) : 'N/A' }}
        </td>
        @endunless
        <td class="text-right">
            {{ $margin->weighted_avg_cogs_total !== null ? number_format($margin->weighted_avg_cogs_total, $currencyDecimals ?? 2) : 'N/A' }}
        </td>
        <td style="font-size:11px; color:#555;">{{ $margin->cost_reference ?? '' }}</td>
    </tr>
    @empty
    <tr>
        <td colspan="{{ $rt == 'detail' ? 12 : ($byParty ? 7 : 10) }}" class="text-center text-muted">No data found for the selected filters.</td>
    </tr>
    @endforelse
</tbody>
                </table>
            </div>

                       @if($paginator)
                <div class="smr-pagination-wrap">
                    {{ $paginator->onEachSide(1)->links('pagination::bootstrap-5') }}
                </div>
            @endif

            @endif
        </div>
      </div>
    </div>
  </div>
</div>

@push('scripts')
<script>
$(document).ready(function () {
    // (2026-11-28) period comparison: revenue, COGS, margin and margin % per period, with the report's filters
    var smDec = {{ (int) ($currencyDecimals ?? 2) }};
    var smF = function (n) { var el = document.querySelector('#filterForm [name="' + n + '"]'); return el ? (el.value || '') : ''; };
    var smSplit = MzSplit.create({
        el: document.getElementById('smSplit'), key: 'sales_margin', file: 'Sales_margin_comparison', dec: smDec,
        title: 'Period comparison',
        sub: 'Revenue, cost of sales and margin per period with the filters above (no From date: the last 12 months). Click a period to open it.',
        url: function (split) {
            return @json(route('sales-margin.split')) + '?' + new URLSearchParams({ from_date: smF('from_date'), to_date: smF('to_date'), search: smF('search'),
                customer_id: smF('customer_id'), group_id: smF('group_id'), sales_executive_id: smF('sales_executive_id'), split: split });
        },
        cols: [
            { k: 'invoices', label: 'Invoices', total: 'sum', fmt: function (v) { return Number(v || 0).toLocaleString(); }, csv: function (v) { return v; } },
            { k: 'revenue', label: 'Revenue', chart: 'bar', color: '#8fb3e3', total: 'sum' },
            { k: 'cogs', label: 'COGS', chart: 'bar', color: '#f0b67f', total: 'sum' },
            { k: 'margin', label: 'Margin', chart: 'line', color: '#047857', total: 'sum' },
            { k: 'pct', label: 'Margin %', total: 'none', fmt: function (v) { return v === null || v === undefined ? '–' : Number(v).toFixed(2) + '%'; }, csv: function (v) { return v; } },
        ],
        change: 'margin',
        onPick: function (b) {
            var f = document.getElementById('filterForm');
            f.querySelector('[name="from_date"]').value = b.start; f.querySelector('[name="to_date"]').value = b.end; f.submit();
        },
    });
    smSplit.load();

    $('input[name="from_date"], input[name="to_date"]').on('change', function () {
        var from = $('input[name="from_date"]').val();
        var to   = $('input[name="to_date"]').val();
        if (from && to && from > to) {
            alert('From date cannot be greater than to date.');
            $(this).val('');
        }
    });

    var pollTimer = null;

    function setExportBusy(isBusy) {
        $('#exportBtn').prop('disabled', isBusy);
        $('#exportBtnLabel').text(isBusy ? 'Generating...' : 'Export Excel');
    }

    function showStatus(message, type) {
        $('#exportStatusBox')
            .removeClass('d-none alert-info alert-success alert-danger')
            .addClass('alert-' + (type || 'info'))
            .removeClass('d-none');
        $('#exportStatusText').text(message);
    }

    function hideStatus() {
        $('#exportStatusBox').addClass('d-none');
    }

    function pollStatus(jobId) {
        pollTimer = setInterval(function () {
            $.get('{{ url("sales-margin/export/status") }}/' + jobId)
                .done(function (res) {
                    if (res.status === 'processing' || res.status === 'queued') {
                        showStatus('Generating your report, this can take a little while for large date ranges...', 'info');
                    } else if (res.status === 'done') {
                        clearInterval(pollTimer);
                        setExportBusy(false);
                        showStatus('Report ready — downloading...', 'success');
                        window.location = '{{ url("sales-margin/export/download") }}/' + jobId;
                        setTimeout(hideStatus, 4000);
                    } else if (res.status === 'failed') {
                        clearInterval(pollTimer);
                        setExportBusy(false);
                        showStatus(res.error || 'Export failed. Please try a smaller date range.', 'danger');
                    }
                })
                .fail(function () {
                    clearInterval(pollTimer);
                    setExportBusy(false);
                    showStatus('Lost track of the export job. Please try again.', 'danger');
                });
        }, 2500);
    }

  $('#exportBtn').on('click', function () {
    if (pollTimer) { clearInterval(pollTimer); }
    setExportBusy(true);
    showStatus('Starting export...', 'info');

    $.ajax({
        url: '{{ route("sales-margin.export") }}',
        method: 'POST',
        data: {
            _token: $('meta[name="csrf-token"]').attr('content'),
            from_date: $('input[name="from_date"]').val(),
            to_date: $('input[name="to_date"]').val(),
            search: $('input[name="search"]').val(),
            report_type: $('#reportType').val(),
            customer_id: $('select[name="customer_id"]').val(),
            group_id: $('select[name="group_id"]').val(),
            sales_executive_id: $('select[name="sales_executive_id"]').val()
        },
        dataType: 'json'
    }).done(function (res) {
        pollStatus(res.job_id);
    }).fail(function () {
        setExportBusy(false);
        showStatus('Could not start the export. Please try again.', 'danger');
    });
});
});
</script>
@endpush
@endsection
