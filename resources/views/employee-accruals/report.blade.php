@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Employee accruals report</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    

                    <form class="form-sample" action="{{ url('employee-accruals-report') }}" method="GET">
                        @csrf
                        {{-- Preserve the current summary/detail tab when filters are submitted --}}
                        <input type="hidden" name="view" value="{{ $view }}">

                        <div class="row">
                            <div class="col-md-2 col-sm-6 col-xs-12">
                                <label for="type">Accrual Type</label>
                                <select class="form-control select2" name="type" id="type">
                                    <option value="all" {{ $type == 'all' ? 'selected' : '' }}>All Accruals</option>
                                    <option value="employee" {{ $type == 'employee' ? 'selected' : '' }}>Employee-Linked</option>
                                    <option value="general" {{ $type == 'general' ? 'selected' : '' }}>General (Non-Employee)</option>
                                </select>
                            </div>

                            <div class="col-md-2 col-sm-6 col-xs-12">
                                <label for="employee_id">Employee</label>
                                <select class="form-control select2" name="employee_id" id="employee_id">
                                    <option value="">All Employees</option>
                                    @foreach($employees as $employee)
                                        <option value="{{ $employee->id }}"
                                            {{ $employeeId == $employee->id ? 'selected' : '' }}>
                                            {{ $employee->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-2 col-sm-6 col-xs-12">
                                <label for="expense_type_id">Expense / Product</label>
                                <select class="form-control select2" name="expense_type_id" id="expense_type_id">
                                    <option value="">All Expenses</option>
                                    @foreach($expenseTypes as $expense)
                                        <option value="{{ $expense->id }}"
                                            {{ $productId == $expense->id ? 'selected' : '' }}>
                                            {{ $expense->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-2 col-sm-6 col-xs-12">
                                <label for="accrual_account_id">Accrual Account</label>
                                <select class="form-control select2" name="accrual_account_id" id="accrual_account_id">
                                    <option value="">All Accounts</option>
                                    @foreach($accountHeads as $account)
                                        <option value="{{ $account->id }}"
                                            {{ $accountId == $account->id ? 'selected' : '' }}>
                                            {{ $account->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-2 col-sm-6 col-xs-12">
                                <label for="status">Status</label>
                                <select class="form-control select2" name="status" id="status">
                                    <option value="">All Status</option>
                                    <option value="active" {{ $status == 'active' ? 'selected' : '' }}>Active</option>
                                    <option value="completed" {{ $status == 'completed' ? 'selected' : '' }}>Completed</option>
                                </select>
                            </div>
                        </div>

                        <div class="row mt-2 mz-filters">
                            <div class="col-md-2 col-sm-6 col-xs-12">
                                <label for="from_date">From Date</label>
                                <input type="date" name="from_date" class="form-control"
                                       value="{{ $fromDate }}">
                            </div>

                            <div class="col-md-2 col-sm-6 col-xs-12">
                                <label for="to_date">To Date</label>
                                <input type="date" name="to_date" class="form-control"
                                       value="{{ $toDate }}">
                            </div>

                            <div class="col-md-3 col-sm-6 col-xs-12 mt-2">
                                <label style="visibility: hidden;">Actions</label><br>
                                <button type="submit" class="btn btn-primary mb-2">Get Report</button>
                                <button type="submit" class="btn btn-success mb-2" name="export" value="1">
                                    <i class="fa fa-file-excel-o"></i> Export
                                </button>
                            </div>
                        </div>
                    </form>

                    {{-- Summary / Detail toggle — keeps all current filters, just swaps the view --}}
                    <ul class="nav nav-tabs mt-3" id="accrual-view-tabs">
                        @php
                            $tabParams = request()->except(['view', 'export']);
                        @endphp
                        <li class="nav-item">
                            <a class="nav-link {{ $view == 'summary' ? 'active' : '' }}"
                               href="{{ url('employee-accruals-report') }}?{{ http_build_query(array_merge($tabParams, ['view' => 'summary'])) }}">
                                Summary
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ $view == 'detail' ? 'active' : '' }}"
                               href="{{ url('employee-accruals-report') }}?{{ http_build_query(array_merge($tabParams, ['view' => 'detail'])) }}">
                                Detail Lines
                            </a>
                        </li>
                    </ul>

                    <div class="table-responsive mt-3">
                        @if($view == 'detail')
                            <table class="table table-hover" id="accruals-table">
                                <thead>
                                    <tr>
                                        <th>Type</th>
                                        <th>Employee</th>
                                        <th>Purchase Invoice</th>
                                        <th>Expense / Product</th>
                                        <th>Accrual Account</th>
                                        <th>Month #</th>
                                        <th>Accrual Date</th>
                                        <th>Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($rows as $row)
                                        <tr>
                                            <td>
                                                <span class="badge {{ $row->type == 'Employee' ? 'badge-info' : 'badge-secondary' }}">
                                                    {{ $row->type }}
                                                </span>
                                            </td>
                                            <td>{{ $row->employee_name }}</td>
                                            <td>{{ $row->purchase_invoice_no }}</td>
                                            <td>{{ $row->expense_name }}</td>
                                            <td>{{ $row->account_name }}</td>
                                            <td style="text-align: center;">{{ $row->month_no }}</td>
                                            <td>{{ \Carbon\Carbon::parse($row->accrual_date)->format('d-m-Y') }}</td>
                                            <td style="text-align: right;">{{ number_format($row->amount,$currencyDecimals ?? 2) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                @if($rows->count() > 0)
                                    <tfoot>
                                        <tr style="background-color: #f8f9fa; font-weight: bold;">
                                            <td colspan="7">Total</td>
                                            <td style="text-align: right;">{{ number_format($rows->sum('amount'),$currencyDecimals ?? 2) }}</td>
                                        </tr>
                                    </tfoot>
                                @endif
                            </table>
                        @else
                            <table class="table table-hover" id="accruals-table">
                                <thead>
                                    <tr>
                                        <th>Type</th>
                                        <th>Employee</th>
                                        <th>Expense</th>
                                        <th>Description</th>
                                        <th>Total Cost</th>
                                        <th>Monthly Accrual</th>
                                        <th>Start Date</th>
                                        <th>End Date</th>
                                        <th>Completed Months</th>
                                        <th>Accrued Amount</th>
                                        <th>Remaining Balance</th>
                                        <th>Purchase Invoice</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($rows as $accrual)
                                        <tr>
                                            <td>
                                                <span class="badge {{ $accrual->type == 'Employee' ? 'badge-info' : 'badge-secondary' }}">
                                                    {{ $accrual->type }}
                                                </span>
                                            </td>
                                            <td>{{ $accrual->employee_name }}</td>
                                            <td>{{ $accrual->expense_name }}</td>
                                            <td>{{ $accrual->description }}</td>
                                            <td style="text-align: right;">{{ number_format($accrual->total_cost,$currencyDecimals ?? 2) }}</td>
                                            <td style="text-align: right;">{{ number_format($accrual->monthly_accrual,$currencyDecimals ?? 2) }}</td>
                                            <td>{{ \Carbon\Carbon::parse($accrual->start_date)->format('d-m-Y') }}</td>
                                            <td>{{ \Carbon\Carbon::parse($accrual->end_date)->format('d-m-Y') }}</td>
                                            <td style="text-align: center;">{{ $accrual->completed_months }}</td>
                                            <td style="text-align: right;">{{ number_format($accrual->accrued_amount,$currencyDecimals ?? 2) }}</td>
                                            <td style="text-align: right;">{{ number_format($accrual->remaining_balance,$currencyDecimals ?? 2) }}</td>
                                            <td>{{ $accrual->purchase_invoice_no }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                @if($rows->count() > 0)
                                    <tfoot>
                                        <tr style="background-color: #f8f9fa; font-weight: bold;">
                                            <td colspan="4">Total</td>
                                            <td style="text-align: right;">{{ number_format($rows->sum('total_cost'),$currencyDecimals ?? 2) }}</td>
                                            <td style="text-align: right;">{{ number_format($rows->sum('monthly_accrual'),$currencyDecimals ?? 2) }}</td>
                                            <td colspan="3"></td>
                                            <td style="text-align: right;">{{ number_format($rows->sum('accrued_amount'),$currencyDecimals ?? 2) }}</td>
                                            <td style="text-align: right;">{{ number_format($rows->sum('remaining_balance'),$currencyDecimals ?? 2) }}</td>
                                            <td></td>
                                        </tr>
                                    </tfoot>
                                @endif
                            </table>
                        @endif
                    </div>

                    @if($rows->count() == 0)
                        <div class="alert alert-info mt-3">
                            No accruals found for the selected criteria.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<!-- Include Select2 CSS -->
<link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet" />
<!-- Include Select2 JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>

<script>
$(document).ready(function() {
    $('.select2').select2({
        placeholder: function() {
            return $(this).data('placeholder') || 'Select an option';
        },
        allowClear: true,
        width: '100%'
    });

    $('#status').select2({
        placeholder: "Select status...",
        allowClear: true,
        width: '100%',
        minimumResultsForSearch: -1
    });

    $('#type').select2({
        allowClear: false,
        width: '100%',
        minimumResultsForSearch: -1
    });
});
</script>

<style>
.select2-container--default .select2-selection--single {
    border: 1px solid #ced4da;
    height: 38px;
    padding: 5px;
}

.select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 26px;
}

.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 36px;
}

.select2-container {
    width: 100% !important;
}

@media (max-width: 768px) {
    .select2-container {
        margin-bottom: 10px;
    }
}
</style>
@endsection
