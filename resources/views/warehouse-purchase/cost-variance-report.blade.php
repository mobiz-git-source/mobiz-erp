@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Purchase Cost Variance Report</h1></div><div class="mz-right"></div></div>
      <div class="mz-card cvr-card">
        <div class="skin-body">
                    <div class="row mb-4">
                        <div class="col-6 col-md-6 col-sm-6 col-xs-12">
                            
                            <p class="cvr-subtitle">Comparing purchase cost against a prior period and your budget or standard.</p>
                        </div>
                        <div class="col-6 col-md-6 col-sm-6 col-xs-12" style="text-align:end;">
                            <a href="{{ url('warehouse-purchase/budget') }}" class="btn btnsmall btn-outline-secondary btn-icon-text">
                                <i class="mdi mdi-tune"></i> Manage Budgets
                            </a>
                        </div>
                    </div>

                    @if($message = Session::get('success'))
                    <div class="alert alert-success">
                        <p>{{$message}}</p>
                    </div>
                    @endif

                    <!-- Summary strip -->
                    <div class="row mb-4 cvr-summary">
                        <div class="col-md-3 col-6 mb-3">
                            <div class="cvr-stat">
                                <span class="cvr-stat-value">{{ number_format($summary['report_cost'], $currencyDecimals) }}</span>
                                <span class="cvr-stat-label">Report Period Cost</span>
                            </div>
                        </div>
                        <div class="col-md-3 col-6 mb-3">
                            <div class="cvr-stat">
                                <span class="cvr-stat-value">{{ number_format($summary['comparison_cost'], $currencyDecimals) }}</span>
                                <span class="cvr-stat-label">Comparison Period Cost</span>
                            </div>
                        </div>
                        <div class="col-md-3 col-6 mb-3">
                            <div class="cvr-stat">
                                <span class="cvr-stat-value {{ $summary['variance_amount'] < 0 ? 'text-danger' : ($summary['variance_amount'] > 0 ? 'text-success' : '') }}">
                                    {{ $summary['variance_amount'] > 0 ? '+' : '' }}{{ number_format($summary['variance_amount'], $currencyDecimals) }}
                                </span>
                                <span class="cvr-stat-label">
                                    Variance
                                    @if($summary['variance_percent'] !== null)
                                        ({{ $summary['variance_percent'] > 0 ? '+' : '' }}{{ number_format($summary['variance_percent'] * 100, 1) }}%)
                                    @endif
                                </span>
                            </div>
                        </div>
                        <div class="col-md-3 col-6 mb-3">
                            <div class="cvr-stat">
                                <span class="cvr-stat-value {{ $summary['budget_variance_percent'] !== null && $summary['budget_variance_percent'] < 0 ? 'text-danger' : ($summary['budget_variance_percent'] !== null ? 'text-success' : '') }}">
                                    {{ $summary['budget_variance_percent'] === null ? 'N/A' : (($summary['budget_variance_percent'] > 0 ? '+' : '') . number_format($summary['budget_variance_percent'] * 100, 1) . '%') }}
                                </span>
                                <span class="cvr-stat-label">Against Budget ({{ number_format($summary['budget'], $currencyDecimals) }})</span>
                            </div>
                        </div>
                    </div>

                    <!-- Filter Form -->
                    <form method="GET" action="{{ url('warehouse-purchase/cost-variance-report') }}">
                        <div class="row mb-4">
                            <div class="col-md-2 mb-3">
                                <label class="form-label">Report From</label>
                                <input type="date" name="report_from" class="form-control" value="{{ $reportFrom }}">
                            </div>
                            <div class="col-md-2 mb-3">
                                <label class="form-label">Report To</label>
                                <input type="date" name="report_to" class="form-control" value="{{ $reportTo }}">
                            </div>
                            <div class="col-md-2 mb-3">
                                <label class="form-label">Comparison From</label>
                                <input type="date" name="comparison_from" class="form-control" value="{{ $comparisonFrom }}">
                            </div>
                            <div class="col-md-2 mb-3">
                                <label class="form-label">Comparison To</label>
                                <input type="date" name="comparison_to" class="form-control" value="{{ $comparisonTo }}">
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Category</label>
                                <select name="category_id" class="form-control select2">
                                    <option value="">All Categories</option>
                                    @foreach ($categoriesForFilter as $c)
                                        <option value="{{ $c->id }}" {{ (string) $categoryId === (string) $c->id ? 'selected' : '' }}>
                                            {{ $c->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Product</label>
                                <select name="product_id" class="form-control select2">
                                    <option value="">All Products</option>
                                    @foreach ($productsForFilter as $p)
                                        <option value="{{ $p->id }}" {{ (string) $productId === (string) $p->id ? 'selected' : '' }}>
                                            {{ $p->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="row mb-5">
                            <div class="col-md-12">
                                <button type="submit" class="btn btn-primary me-2">Filter</button>
                                <a href="{{ url('warehouse-purchase/cost-variance-report') }}" class="btn btn-secondary">Reset</a>
                                <button type="button" id="exportExcel" class="btn btn-success">Export to Excel</button>
                            </div>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-hover cvr-table" id="variance-table">
                            <thead>
                                <tr>
                                    <th rowspan="2">Item / Product</th>
                                    <th rowspan="2" class="text-right">Unit Cost<br>Report</th>
                                    <th rowspan="2" class="text-right">Unit Cost<br>Comparison</th>
                                    <th rowspan="2" class="text-right">Unit Variance</th>
                                    <th rowspan="2">Supplier</th>
                                    <th rowspan="2" class="text-right">Report Cost</th>
                                    <th rowspan="2" class="text-right">Comparison Cost</th>
                                    <th rowspan="2" class="text-right">Variance</th>
                                    <th rowspan="2" class="text-right">Budget</th>
                                    <th rowspan="2" class="text-right">Budget Variance</th>
                                </tr>
                            </thead>
                            <tbody>
                            @if(count($rows) > 0)
                                @foreach ($rows as $row)
                                    <tr class="cvr-row-product">
                                        <td><strong>{{ $row['product_name'] }}</strong></td>
                                        <td class="text-right">{{ number_format($row['unit_cost_report'], $currencyDecimals) }}</td>
                                        <td class="text-right">{{ number_format($row['unit_cost_comparison'], $currencyDecimals) }}</td>
                                        <td class="text-right">
                                            @if($row['unit_cost_variance_percent'] !== null)
                                                <span class="cvr-pill {{ $row['unit_cost_variance'] < 0 ? 'cvr-pill-danger' : ($row['unit_cost_variance'] > 0 ? 'cvr-pill-success' : 'cvr-pill-neutral') }}">
                                                    {{ $row['unit_cost_variance'] > 0 ? '+' : '' }}{{ number_format($row['unit_cost_variance_percent'] * 100, 1) }}%
                                                </span>
                                            @else
                                                <span class="text-muted">N/A</span>
                                            @endif
                                        </td>
                                        <td></td>
                                        <td class="text-right"><strong>{{ number_format($row['total_report_cost'], $currencyDecimals) }}</strong></td>
                                        <td class="text-right"><strong>{{ number_format($row['total_comparison_cost'], $currencyDecimals) }}</strong></td>
                                        <td class="text-right">
                                            @if($row['total_variance_percent'] !== null)
                                                <span class="cvr-pill {{ $row['total_variance_amount'] < 0 ? 'cvr-pill-danger' : ($row['total_variance_amount'] > 0 ? 'cvr-pill-success' : 'cvr-pill-neutral') }}">
                                                    {{ $row['total_variance_amount'] > 0 ? '+' : '' }}{{ number_format($row['total_variance_percent'] * 100, 1) }}%
                                                </span>
                                            @else
                                                <span class="text-muted">N/A</span>
                                            @endif
                                        </td>
                                        <td class="text-right">{{ number_format($row['total_budget'], $currencyDecimals) }}</td>
                                        <td class="text-right">
                                            @if($row['total_budget_variance_percent'] !== null)
                                                <span class="cvr-pill {{ $row['total_budget_variance_percent'] < 0 ? 'cvr-pill-danger' : 'cvr-pill-success' }}">
                                                    {{ $row['total_budget_variance_percent'] > 0 ? '+' : '' }}{{ number_format($row['total_budget_variance_percent'] * 100, 1) }}%
                                                </span>
                                            @else
                                                <span class="text-muted">N/A</span>
                                            @endif
                                        </td>
                                    </tr>

                                    @foreach ($row['suppliers'] as $s)
                                        <tr class="cvr-row-supplier">
                                            <td></td>
                                            <td class="text-right">{{ number_format($s['unit_cost_report'], $currencyDecimals) }}</td>
                                            <td class="text-right">{{ number_format($s['unit_cost_comparison'], $currencyDecimals) }}</td>
                                            <td class="text-right">
                                                @if($s['unit_cost_variance_percent'] !== null)
                                                    <span class="cvr-pill cvr-pill-sm {{ $s['unit_cost_variance'] < 0 ? 'cvr-pill-danger' : ($s['unit_cost_variance'] > 0 ? 'cvr-pill-success' : 'cvr-pill-neutral') }}">
                                                        {{ $s['unit_cost_variance'] > 0 ? '+' : '' }}{{ number_format($s['unit_cost_variance_percent'] * 100, 1) }}%
                                                    </span>
                                                @else
                                                    <span class="text-muted">N/A</span>
                                                @endif
                                            </td>
                                            <td class="cvr-supplier-cell">{{ $s['supplier_name'] }}</td>
                                            <td class="text-right">{{ number_format($s['report_cost'], $currencyDecimals) }}</td>
                                            <td class="text-right">{{ number_format($s['comparison_cost'], $currencyDecimals) }}</td>
                                            <td class="text-right">
                                                @if($s['variance_percent'] !== null)
                                                    <span class="cvr-pill cvr-pill-sm {{ $s['variance_amount'] < 0 ? 'cvr-pill-danger' : ($s['variance_amount'] > 0 ? 'cvr-pill-success' : 'cvr-pill-neutral') }}">
                                                        {{ $s['variance_amount'] > 0 ? '+' : '' }}{{ number_format($s['variance_percent'] * 100, 1) }}%
                                                    </span>
                                                @else
                                                    <span class="text-muted">N/A</span>
                                                @endif
                                            </td>
                                            <td class="text-right">{{ number_format($s['budget'], $currencyDecimals) }}</td>
                                            <td class="text-right">
                                                @if($s['budget_variance_percent'] !== null)
                                                    <span class="cvr-pill cvr-pill-sm {{ $s['budget_variance_percent'] < 0 ? 'cvr-pill-danger' : 'cvr-pill-success' }}">
                                                        {{ $s['budget_variance_percent'] > 0 ? '+' : '' }}{{ number_format($s['budget_variance_percent'] * 100, 1) }}%
                                                    </span>
                                                @else
                                                    <span class="text-muted">N/A</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                @endforeach
                            @else
                                <tr>
                                    <td colspan="10" class="text-center">No confirmed purchases found for the selected period(s)</td>
                                </tr>
                            @endif
                            </tbody>
                        </table>
                    </div>

                    <p class="text-muted small mt-2">
                        Suppliers without a Budget/Standard entry show as N/A rather than 0% —
                        <a href="{{ url('warehouse-purchase/budget') }}">set one here</a>.
                    </p>

                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('script')
<!-- Include SheetJS library -->
<script src="https://cdn.sheetjs.com/xlsx-0.20.0/package/dist/xlsx.full.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function () {
    $('.select2').select2({
        placeholder: "Select",
        allowClear: true,
        width: '100%'
    });
});

// Export to Excel
document.getElementById('exportExcel').addEventListener('click', function () {
    let dataTable = document.getElementById('variance-table');
    let tableClone = dataTable.cloneNode(true);

    let workbook = XLSX.utils.table_to_book(tableClone, { sheet: "Cost_Variance" });

    let today = new Date();
    let dateStr = today.getFullYear() + '-' + (today.getMonth() + 1) + '-' + today.getDate();
    XLSX.writeFile(workbook, "Purchase_Cost_Variance_" + dateStr + ".xlsx");
});
</script>

<style>
/* ---- modern polish, layered on top of the existing look ---- */
.cvr-card {
    border: none;
    border-radius: 10px;
    box-shadow: 0 1px 3px rgba(20, 30, 60, 0.08);
}
.cvr-subtitle {
    margin: 2px 0 0;
    color: #7a8699;
    font-size: 0.85rem;
}

/* Summary strip */
.cvr-stat {
    background: #f7f9fc;
    border: 1px solid #eef1f6;
    border-radius: 8px;
    padding: 12px 16px;
    height: 100%;
}
.cvr-stat-value {
    display: block;
    font-size: 1.25rem;
    font-weight: 600;
    letter-spacing: -0.01em;
}
.cvr-stat-label {
    display: block;
    margin-top: 2px;
    font-size: 0.78rem;
    color: #7a8699;
}

/* Table */
.cvr-table thead th {
    position: sticky;
    top: 0;
    background: #fff;
    font-size: 0.75rem;
    font-weight: 600;
    color: #7a8699;
    border-bottom: 2px solid #eef1f6;
    z-index: 1;
}
.cvr-table td {
    vertical-align: middle;
}
.cvr-row-product {
    background-color: #f7f9fc;
    box-shadow: inset 3px 0 0 #1b3358;
}
.cvr-row-supplier td {
    color: #7a8699;
}
.cvr-supplier-cell {
    padding-left: 26px !important;
    position: relative;
}
.cvr-supplier-cell::before {
    content: '';
    position: absolute;
    left: 14px;
    top: 0;
    bottom: 0;
    width: 1px;
    background: #eef1f6;
}

/* Variance pills */
.cvr-pill {
    display: inline-block;
    padding: 2px 9px;
    border-radius: 999px;
    font-size: 0.78rem;
    font-weight: 600;
}
.cvr-pill-sm {
    font-size: 0.72rem;
    padding: 1px 7px;
    font-weight: 500;
}
.cvr-pill-success {
    background: #e7f5ee;
    color: #1b7a4d;
}
.cvr-pill-danger {
    background: #fbeae9;
    color: #b3261e;
}
.cvr-pill-neutral {
    background: #f1f3f6;
    color: #7a8699;
}
.table td {
    vertical-align: middle;
}
.btnsmall {
    padding: 0.25rem 0.5rem;
    font-size: 0.75rem;
    line-height: 1.5;
    border-radius: 0.2rem;
    margin: 0 2px;
}
</style>
@endsection
