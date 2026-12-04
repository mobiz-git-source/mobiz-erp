@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
    :root {
        --pr-ink:        #1e1b3a;
        --pr-primary:    #4f46c7;
        --pr-primary-50: #f0eefb;
        --pr-primary-100:#e4e0f7;
        --pr-line:       #e7e5f0;
        --pr-muted:      #7c7a92;
        --pr-bg:         #f8f8fc;

        --pr-basic:      #4f46c7;
        --pr-basic-bg:   #f0eefb;
        --pr-allow:      #0d9367;
        --pr-allow-bg:   #e9f9f2;
        --pr-comm:       #0a8fa8;
        --pr-comm-bg:    #e7f8fb;
        --pr-ded:        #d64545;
        --pr-ded-bg:     #fcecec;
    }

    .payroll-wrap { font-family: 'Nunito', system-ui, -apple-system, sans-serif; color: var(--pr-ink); position: relative; }
    .payroll-wrap h4.card-title,
    .payroll-wrap .emp-name { font-family: 'Nunito', sans-serif; }

    .required:after { content:" *"; color:#d64545; }

    /* Floating back button, top-right corner of the panel */
    .back-fab {
        position: absolute;
        top: 4px;
        right: 4px;
        width: 38px; height: 38px;
        border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        background: #fff;
        border: 1px solid var(--pr-line);
        color: var(--pr-muted);
        font-size: 1.1rem;
        transition: all .15s ease;
        text-decoration: none;
    }
    .back-fab:hover {
        background: var(--pr-primary-50);
        border-color: var(--pr-primary);
        color: var(--pr-primary);
    }

    /* Period banner */
    .period-banner {
        background: linear-gradient(135deg, var(--pr-primary-50), #fbfbfe);
        border: 1px solid var(--pr-line);
        border-radius: 8px;
        padding: 0 1rem;
        font-size: .875rem;
        display: flex;
        align-items: center;
        gap: .5rem;
        flex: 1;
        box-sizing: border-box;
        min-height: 0;
    }
    .period-col { display: flex; flex-direction: column; }
    .period-banner .mdi { color: var(--pr-primary); font-size: 1.15rem; }
    .period-banner b { color: var(--pr-ink); }

    .field-label { font-size: .78rem; font-weight: 600; letter-spacing: .02em; text-transform: uppercase; color: var(--pr-muted); margin-bottom: .3rem; }
    .payroll-wrap .form-control[readonly] { background-color: #fbfbfd; }

    /* Employee card */
    .emp-card {
        background: #fff;
        border: 1px solid var(--pr-line);
        border-radius: 14px;
        margin-bottom: 1.25rem;
        overflow: hidden;
        box-shadow: 0 1px 2px rgba(30,27,58,.04);
    }
    .emp-card-header {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: .75rem;
        padding: .9rem 1.15rem;
        background: var(--pr-bg);
        border-bottom: 1px solid var(--pr-line);
    }
    .emp-identity { display: flex; align-items: center; gap: .65rem; min-width: 0; }
    .emp-name { font-size: 1rem; font-weight: 600; margin: 0; }
    .emp-meta { font-size: .78rem; color: var(--pr-muted); display: flex; flex-wrap: wrap; gap: .5rem; margin-top: .1rem; }
    .emp-meta .dot { width: 3px; height: 3px; border-radius: 50%; background: var(--pr-muted); align-self: center; }

    .emp-split-row {
        display: flex;
        gap: 1.5rem;
        padding: .55rem 1.15rem;
        background: #fff;
        border-top: 1px dashed var(--pr-line);
    }
    .split-item { display: flex; align-items: center; gap: .4rem; }
    .split-label { font-size: .72rem; text-transform: uppercase; letter-spacing: .03em; color: var(--pr-muted); font-weight: 600; }
    .split-value { font-size: .85rem; font-weight: 700; font-variant-numeric: tabular-nums; }
    .split-value.allow { color: var(--pr-allow); }
    .split-value.ded { color: var(--pr-ded); }

    .emp-total-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: .7rem 1.15rem;
        background: var(--pr-primary-50);
        border-top: 1px dashed var(--pr-primary-100);
        font-size: .85rem;
        font-weight: 600;
        color: var(--pr-ink);
    }
    .emp-total-row .value {
        font-size: 1.05rem;
        font-weight: 700;
        color: var(--pr-primary);
        font-family: 'Nunito', sans-serif;
    }

    /* Line items */
    .pr-row {
        display: flex;
        align-items: center;
        gap: .85rem;
        padding: .65rem 1.15rem;
        border-bottom: 1px solid var(--pr-line);
    }
    .pr-row:last-of-type { border-bottom: none; }
    .pr-row:hover { background: #fcfcfe; }

    .pr-icon {
        width: 32px; height: 32px; border-radius: 9px;
        display: flex; align-items: center; justify-content: center;
        flex-shrink: 0; font-size: 1rem;
    }
    .pr-row.type-basic .pr-icon      { background: var(--pr-basic-bg); color: var(--pr-basic); }
    .pr-row.type-allowance .pr-icon  { background: var(--pr-allow-bg); color: var(--pr-allow); }
    .pr-row.type-commission .pr-icon { background: var(--pr-comm-bg);  color: var(--pr-comm); }
    .pr-row.type-deduction .pr-icon  { background: var(--pr-ded-bg);   color: var(--pr-ded); }

    .pr-row-body { min-width: 0; flex: 1 1 auto; }
    .pr-row-title { font-size: .875rem; font-weight: 600; display: flex; align-items: center; gap: .4rem; }
    .pr-type-chip {
        font-size: .66rem; font-weight: 700; text-transform: uppercase; letter-spacing: .03em;
        padding: .1rem .45rem; border-radius: 5px; line-height: 1.4;
    }
    .type-basic .pr-type-chip      { background: var(--pr-basic-bg); color: var(--pr-basic); }
    .type-allowance .pr-type-chip  { background: var(--pr-allow-bg); color: var(--pr-allow); }
    .type-commission .pr-type-chip { background: var(--pr-comm-bg);  color: var(--pr-comm); }
    .type-deduction .pr-type-chip  { background: var(--pr-ded-bg);   color: var(--pr-ded); }

    .pr-row-detail {
        font-size: .78rem; color: var(--pr-muted);
        white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        max-width: 100%;
    }

    .pr-amount { flex-shrink: 0; width: 150px; }
    .pr-amount .form-control {
        text-align: right; font-variant-numeric: tabular-nums; font-weight: 600;
        font-size: .875rem; padding: .3rem .6rem;
    }
    .pr-amount.is-deduction .form-control { color: var(--pr-ded); }
    .pr-amount.is-deduction .prefix { color: var(--pr-ded); }
    .pr-amount-static {
        text-align: right; font-weight: 600; font-variant-numeric: tabular-nums;
        font-size: .875rem; padding: .375rem .25rem;
    }

    .grand-summary {
        display: flex;
        flex-wrap: wrap;
        gap: 0;
        background: #fff;
        border: 1px solid var(--pr-line);
        border-radius: 14px;
        margin: .5rem 0 1rem;
        overflow: hidden;
        box-shadow: 0 1px 2px rgba(30,27,58,.04);
    }
    .grand-stat {
        flex: 1 1 0;
        min-width: 140px;
        display: flex;
        flex-direction: column;
        gap: .2rem;
        padding: .9rem 1.15rem;
        border-right: 1px solid var(--pr-line);
    }
    .grand-stat:last-child { border-right: none; }
    .grand-stat-label {
        font-size: .72rem; font-weight: 600; text-transform: uppercase;
        letter-spacing: .04em; color: var(--pr-muted);
    }
    .grand-stat-value {
        font-size: 1.15rem; font-weight: 700; font-family: 'Nunito', sans-serif;
        font-variant-numeric: tabular-nums; color: var(--pr-ink);
    }
    .grand-stat-value.is-deduction { color: var(--pr-ded); }
    .grand-stat-total { background: var(--pr-primary-50); }
    .grand-stat-total .grand-stat-value { color: var(--pr-primary); font-size: 1.35rem; }

    .summary-title {
        font-family: 'Nunito', sans-serif;
        font-size: 1.05rem;
        font-weight: 700;
        color: var(--pr-ink);
        margin: 1.5rem 0 .6rem;
    }

    .breakdown-panel {
        background: #fff;
        border: 1px solid var(--pr-line);
        border-radius: 14px;
        margin: -.5rem 0 1rem;
        overflow: hidden;
    }
    .breakdown-panel-title {
        padding: .65rem 1.15rem;
        font-size: .8rem;
        font-weight: 600;
        color: var(--pr-primary);
        border-bottom: 1px solid var(--pr-line);
    }
    .breakdown-grid {
        display: flex;
        flex-wrap: wrap;
    }
    .breakdown-col { flex: 1 1 260px; padding: .75rem 1.15rem; }
    .breakdown-col + .breakdown-col { border-left: 1px solid var(--pr-line); }
    .breakdown-col-title {
        font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em;
        margin-bottom: .5rem;
    }
    .breakdown-col-title.basic { color: var(--pr-basic); }
    .breakdown-col-title.allow { color: var(--pr-allow); }
    .breakdown-col-title.ded { color: var(--pr-ded); }
    .breakdown-row {
        display: flex; justify-content: space-between; gap: 1rem;
        padding: .3rem 0; font-size: .82rem; color: var(--pr-ink);
        border-bottom: 1px dashed var(--pr-line);
    }
    .breakdown-row:last-child { border-bottom: none; }
    .breakdown-row.breakdown-total {
        border-bottom: none;
        border-top: 1px solid var(--pr-line);
        margin-top: .3rem;
        padding-top: .5rem;
        font-weight: 700;
    }
    .breakdown-value { font-weight: 600; font-variant-numeric: tabular-nums; }
    .breakdown-value.ded { color: var(--pr-ded); }
    .breakdown-empty { color: var(--pr-muted); font-style: italic; border-bottom: none; }

    .submit-bar {
        position: sticky; bottom: 0; background: #fff; border-top: 1px solid var(--pr-line);
        padding: .85rem 0; margin-top: .5rem;
    }
    .btn-approve {
        background: var(--pr-primary); border: none; border-radius: 10px;
        padding: .55rem 1.6rem; font-weight: 600; font-size: .9rem;
    }
    .btn-approve:hover { background: #3f3899; }

    @media (max-width: 576px) {
        .pr-row { flex-wrap: wrap; }
        .pr-amount { width: 100%; order: 3; }
        .grand-stat { flex: 1 1 50%; border-bottom: 1px solid var(--pr-line); }
    }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper payroll-wrap">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Create Payroll Calculation</h1></div><div class="mz-right"><button type="button" class="mz-hb" id="prHowAll" title="Open or close the workings of every line"><i class="mdi mdi-calculator-variant-outline"></i> <span>Show all workings</span></button> @include('partials.back-link', ['url' => route('payroll-calculation.index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">

                    <div id="alertMessage"></div>

                    

                    {{-- Month/Year --}}
                    <div class="row mb-4 g-3 align-items-stretch">
                        <div class="col-md-2">
                            <div class="field-label required">Month</div>
                            <input type="text" class="form-control" value="{{ $month }}" readonly>
                        </div>
                        <div class="col-md-2">
                            <div class="field-label required">Year</div>
                            <input type="text" class="form-control" value="{{ $year }}" readonly>
                        </div>
                        <div class="col-md-5 period-col">
                            <div class="field-label" style="visibility:hidden;">Period</div>
                            <div class="period-banner">
                                <i class="mdi mdi-calendar-range"></i>
                                <div>
                                    <b>Salary Period:</b>
                                    {{ \Carbon\Carbon::parse($fromDate)->format('d M Y') }} &ndash; {{ \Carbon\Carbon::parse($toDate)->format('d M Y') }}
                                    <span class="text-muted ms-1">(Salary date: {{ $salaryDay == 31 ? 'Last day of month' : $salaryDay }})</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    @if(!empty($salaryHolds))
                        <div class="alert alert-warning">
                            <b>Salary not included for {{ count($salaryHolds) }} employee(s) in this run:</b>
                            <ul class="mb-1">
                                @foreach($salaryHolds as $hold)
                                    <li>{{ $hold['name'] }} &ndash; {{ $hold['reason'] }}</li>
                                @endforeach
                            </ul>
                            <small>If someone has already returned, record the rejoin date first (Payroll Leave Application &rarr; Rejoin) and reload this page. Once this payroll is approved, a rejoin date inside its period can no longer be recorded.</small>
                        </div>
                    @endif

                    <form id="payrollForm">
                        @csrf
                        <input type="hidden" name="month" value="{{ $month }}">
                        <input type="hidden" name="year" value="{{ $year }}">

                        @php $isEditable = ($setup->salary_editable === 'Yes'); @endphp

                        <div id="calculationSection">
                            @foreach ($payrolls as $index => $payroll)
                                <div class="emp-card">
                                    <div class="emp-card-header">
                                        <div class="emp-identity">
                                            <div class="min-width-0">
                                                <p class="emp-name">{{ $payroll['name'] }}</p>
                                                <div class="emp-meta">
                                                    <span>{{ $payroll['period_label'] ?? ($payroll['from_date'] . ' – ' . $payroll['to_date']) }}</span>
                                                    <span class="dot"></span>
                                                    @if(!empty($payroll['commission_only']))
                                                        <span class="badge bg-info-subtle text-info" title="{{ $payroll['basic_detail'] ?? '' }}">Commission only &middot; salary not included this run</span>
                                                        @if(!empty($payroll['salary_hold_reason']))
                                                            <span class="text-muted">{{ $payroll['salary_hold_reason'] }}</span>
                                                        @endif
                                                    @elseif(isset($payroll['biometric_applicable']) && $payroll['biometric_applicable'] === 'Yes')
                                                        <span>{{ number_format($payroll['worked_hours'],$currencyDecimals?? 2) }} working hrs</span>
                                                    @else
                                                        <span>
                                                            {{ $payroll['working_days'] }} working days &middot; {{ $payroll['leave_days'] }} leave days
                                                            @if(!empty($payroll['leave_breakdown']))
                                                                ({{ collect($payroll['leave_breakdown'])->map(function($info, $type) {
                                                                    $label = rtrim(rtrim(number_format($info['days'], 1), '0'), '.') . ' ' . $type;
                                                                    if ((float) $info['fraction'] === 0.0) {
                                                                        $label .= ' – paid';
                                                                    } elseif ((float) $info['fraction'] < 1.0) {
                                                                        $label .= ' – half paid';
                                                                    }
                                                                    return $label;
                                                                })->implode(', ') }})
                                                            @endif
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Basic — omitted entirely for a commission-only row: no basic_component_id
                                         exists to submit, and sending component id 0 would create a PayrollCalcDetail
                                         row with no matching AllowanceMaster, which blocks confirm() for everyone
                                         in the batch ("Missing Allowance Master records..."). --}}
                                    @unless(!empty($payroll['commission_only']))
                                    <div class="pr-row type-basic">
                                        <div class="pr-icon"><i class="mdi mdi-cash"></i></div>
                                        <div class="pr-row-body">
                                            <div class="pr-row-title">
                                                {{ $payroll['basic_component_name'] }}
                                                <span class="pr-type-chip">Basic</span>
                                            </div>
                                            <div class="pr-row-detail" title="{{ $payroll['basic_detail'] ?? ($payroll['period_label'] ?? ($payroll['from_date'] . ' – ' . $payroll['to_date'])) }}">
                                                {{ $payroll['basic_detail'] ?? ($payroll['period_label'] ?? ($payroll['from_date'] . ' – ' . $payroll['to_date'])) }}
                                            </div>
                                            @include('payroll-calculation._how', ['how' => $payroll['basic_how'] ?? []])
                                        </div>
                                        <div class="pr-amount">
                                            <input type="hidden" name="payrolls[{{ $index }}][components][]" value="{{ $payroll['basic_component_id'] ?? 0 }}">
                                            <input type="hidden" name="payrolls[{{ $index }}][source_types][]" value="">
                                            <input type="hidden" name="payrolls[{{ $index }}][source_ids][]" value="">
                                            @if($isEditable)
                                                <input type="number"  step="{{ 1 / (10 ** ($currencyDecimals ?? 2)) }}"  name="payrolls[{{ $index }}][amounts][]" value="{{ $payroll['prorated_salary'] }}" class="form-control amount-field">
                                            @else
                                                <input type="hidden" name="payrolls[{{ $index }}][amounts][]" value="{{ $payroll['prorated_salary'] }}">
                                                <div class="pr-amount-static">{{ number_format($payroll['prorated_salary'],$currencyDecimals?? 2) }}</div>
                                            @endif
                                        </div>
                                    </div>
                                    @endunless

                                    {{-- Allowances --}}
                                    @foreach ($payroll['allowances'] as $allowance)
                                    <div class="pr-row type-allowance">
                                        <div class="pr-icon"><i class="mdi mdi-plus-circle-outline"></i></div>
                                        <div class="pr-row-body">
                                            <div class="pr-row-title">
                                                {{ $allowance['name'] }}
                                                <span class="pr-type-chip">Allowance</span>
                                            </div>
                                            <div class="pr-row-detail" title="{{ $allowance['detail'] ?? ($payroll['period_label'] ?? '') }}">
                                                {{ $allowance['detail'] ?? ($payroll['period_label'] ?? '') }}
                                            </div>
                                            @include('payroll-calculation._how', ['how' => $allowance['how'] ?? []])
                                        </div>
                                        <div class="pr-amount">
                                            <input type="hidden" name="payrolls[{{ $index }}][components][]" value="{{ $allowance['id'] ?? 0 }}">
                                            <input type="hidden" name="payrolls[{{ $index }}][source_types][]" value="{{ $allowance['source_type'] ?? '' }}">
                                            <input type="hidden" name="payrolls[{{ $index }}][source_ids][]" value="{{ $allowance['source_id'] ?? '' }}">
                                            @if($isEditable)
                                                <input type="number"  step="{{ 1 / (10 ** ($currencyDecimals ?? 2)) }}"  name="payrolls[{{ $index }}][amounts][]" value="{{ $allowance['amount'] }}" class="form-control amount-field">
                                            @else
                                                <input type="hidden" name="payrolls[{{ $index }}][amounts][]" value="{{ $allowance['amount'] }}">
                                                <div class="pr-amount-static">{{ number_format($allowance['amount'],$currencyDecimals?? 2) }}</div>
                                            @endif
                                        </div>
                                    </div>
                                    @endforeach

                                    {{-- Commissions --}}
                                    @foreach ($payroll['commissions'] as $commission)
                                    <div class="pr-row type-commission">
                                        <div class="pr-icon"><i class="mdi mdi-chart-line"></i></div>
                                        <div class="pr-row-body">
                                            <div class="pr-row-title">
                                                {{ $commission['name'] }}
                                                <span class="pr-type-chip">Commission</span>
                                            </div>
                                            <div class="pr-row-detail" title="{{ $commission['detail'] ?? ($payroll['period_label'] ?? '') }}">
                                                {{ $commission['detail'] ?? ($payroll['period_label'] ?? '') }}
                                            </div>
                                            @include('payroll-calculation._how', ['how' => $commission['how'] ?? []])
                                        </div>
                                        <div class="pr-amount">
                                            <input type="hidden" name="payrolls[{{ $index }}][components][]" value="{{ $setup->commission_id ?? 0 }}">
                                            <input type="hidden" name="payrolls[{{ $index }}][source_types][]" value="">
                                            <input type="hidden" name="payrolls[{{ $index }}][source_ids][]" value="">
                                            @if($isEditable)
                                                <input type="number"  step="{{ 1 / (10 ** ($currencyDecimals ?? 2)) }}"  name="payrolls[{{ $index }}][amounts][]" value="{{ $commission['amount'] }}" class="form-control amount-field">
                                            @else
                                                <input type="hidden" name="payrolls[{{ $index }}][amounts][]" value="{{ $commission['amount'] }}">
                                                <div class="pr-amount-static">{{ number_format($commission['amount'],$currencyDecimals?? 2) }}</div>
                                            @endif
                                        </div>
                                    </div>
                                    @endforeach

                                    {{-- Deductions --}}
                                    @foreach ($payroll['deductions'] as $deduction)
                                    <div class="pr-row type-deduction">
                                        <div class="pr-icon"><i class="mdi mdi-minus-circle-outline"></i></div>
                                        <div class="pr-row-body">
                                            <div class="pr-row-title">
                                                {{ $deduction['name'] }}
                                                <span class="pr-type-chip">Deduction</span>
                                            </div>
                                            <div class="pr-row-detail" title="{{ $deduction['detail'] ?? '' }}">
                                                {{ $deduction['detail'] ?? '' }}
                                            </div>
                                            @include('payroll-calculation._how', ['how' => $deduction['how'] ?? []])
                                        </div>
                                        <div class="pr-amount is-deduction">
                                            <input type="hidden" name="payrolls[{{ $index }}][components][]" value="{{ $deduction['id'] ?? 0 }}">
                                            <input type="hidden" name="payrolls[{{ $index }}][source_types][]" value="{{ $deduction['source_type'] ?? '' }}">
                                            <input type="hidden" name="payrolls[{{ $index }}][source_ids][]" value="{{ $deduction['source_id'] ?? '' }}">
                                            @if($isEditable)
                                                <input type="number"  step="{{ 1 / (10 ** ($currencyDecimals ?? 2)) }}"  name="payrolls[{{ $index }}][amounts][]" value="{{ $deduction['amount'] }}" class="form-control amount-field">
                                            @else
                                                <input type="hidden" name="payrolls[{{ $index }}][amounts][]" value="{{ $deduction['amount'] }}">
                                                <div class="pr-amount-static">{{ round($deduction['amount'], $currencyDecimals ?? 2) > 0 ? '−' : '' }}{{ number_format($deduction['amount'],$currencyDecimals?? 2) }}</div>
                                            @endif
                                        </div>
                                    </div>
                                    @endforeach

                                    <div class="emp-split-row">
                                        <div class="split-item">
                                            <span class="split-label">Allowances</span>
                                            <span class="split-value allow">{{ number_format(($payroll['allowance_total'] ?? 0) + ($payroll['ot_pay'] ?? 0),$currencyDecimals?? 2) }}</span>
                                        </div>
                                        <div class="split-item">
                                            <span class="split-label">Deductions</span>
                                            <span class="split-value ded">{{ round($payroll['deduction_total'] ?? 0, $currencyDecimals ?? 2) > 0 ? '−' : '' }}{{ number_format($payroll['deduction_total'] ?? 0,$currencyDecimals?? 2) }}</span>
                                        </div>
                                    </div>

                                    <div class="emp-total-row">
                                        <span>Net Pay</span>
                                        <span class="value">{{ number_format($payroll['net_pay'],$currencyDecimals?? 2) }}</span>
                                    </div>
                                </div>

                                <input type="hidden" name="payrolls[{{ $index }}][employee_name]" value="{{ $payroll['name'] }}">
                                <input type="hidden" name="payrolls[{{ $index }}][employee_id]" value="{{ $payroll['id'] }}">
                                <input type="hidden" name="payrolls[{{ $index }}][basic_component_id]" value="{{ $payroll['basic_component_id'] ?? 0 }}">
                                <input type="hidden" name="payrolls[{{ $index }}][from_date]" value="{{ $payroll['from_date'] }}">
                                <input type="hidden" name="payrolls[{{ $index }}][to_date]" value="{{ $payroll['to_date'] }}">
                            @endforeach

                            @php
                                $sumBasic = collect($payrolls)->sum('prorated_salary');
                                $sumOt = collect($payrolls)->sum('ot_pay');
                                $sumAllowance = collect($payrolls)->sum('allowance_total') + $sumOt;
                                $sumDeduction = collect($payrolls)->sum('deduction_total');
                                $sumNetPay = collect($payrolls)->sum('net_pay');

                                // Category breakdown — groups every allowance/commission/deduction
                                // line item across all employees by its component name (e.g. "Loan
                                // EMI", "Salary Advance", "Fine", "Annual Ticket") so the totals
                                // above can be traced back to what they're actually made of.
                                $allowanceBreakdown = collect($payrolls)
                                    ->flatMap(fn($p) => collect($p['allowances'] ?? [])->merge($p['commissions'] ?? []))
                                    ->groupBy('name')
                                    ->map(fn($items) => $items->sum('amount'));
                                if ($sumOt > 0) {
                                    $allowanceBreakdown->put('Overtime', $allowanceBreakdown->get('Overtime', 0) + $sumOt);
                                }
                                $allowanceBreakdown = $allowanceBreakdown->sortDesc();

                                // Basic breakdown — groups by basic component name (e.g.
                                // "Basic Salary-Direct" vs "Basic Salary-Indirect").
                                $basicBreakdown = collect($payrolls)
                                    ->groupBy('basic_component_name')
                                    ->map(fn($items) => $items->sum('prorated_salary'))
                                    ->sortDesc();

                                $deductionBreakdown = collect($payrolls)
                                    ->flatMap(fn($p) => collect($p['deductions'] ?? []))
                                    ->groupBy('name')
                                    ->map(fn($items) => $items->sum('amount'))
                                    ->sortDesc();
                            @endphp
                            <h5 class="summary-title">Summary</h5>
                            <div class="grand-summary">
                                <div class="grand-stat">
                                    <span class="grand-stat-label">Basic</span>
                                    <span class="grand-stat-value">{{ number_format($sumBasic,$currencyDecimals?? 2) }}</span>
                                </div>
                                <div class="grand-stat">
                                    <span class="grand-stat-label">Allowances</span>
                                    <span class="grand-stat-value">{{ number_format($sumAllowance,$currencyDecimals?? 2) }}</span>
                                </div>
                                <div class="grand-stat">
                                    <span class="grand-stat-label">Deductions</span>
                                    <span class="grand-stat-value is-deduction">{{ round($sumDeduction, $currencyDecimals ?? 2) > 0 ? '−' : '' }}{{ number_format($sumDeduction,$currencyDecimals?? 2) }}</span>
                                </div>
                                <div class="grand-stat grand-stat-total">
                                    <span class="grand-stat-label">Grand Net Pay</span>
                                    <span class="grand-stat-value">{{ number_format($sumNetPay, $currencyDecimals??2) }}</span>
                                </div>
                            </div>

                            <div class="breakdown-panel">
                                <div class="breakdown-panel-title">Breakdown by category</div>
                                <div class="breakdown-grid">
                                    <div class="breakdown-col">
                                        <div class="breakdown-col-title basic">Basic</div>
                                        @forelse($basicBreakdown as $name => $amount)
                                            <div class="breakdown-row">
                                                <span>{{ $name }}</span>
                                                <span class="breakdown-value">{{ number_format($amount,$currencyDecimals?? 2) }}</span>
                                            </div>
                                        @empty
                                            <div class="breakdown-row breakdown-empty">None this period</div>
                                        @endforelse
                                        <div class="breakdown-row breakdown-total">
                                            <span>Total</span>
                                            <span class="breakdown-value">{{ number_format($basicBreakdown->sum(),$currencyDecimals?? 2) }}</span>
                                        </div>
                                    </div>
                                    <div class="breakdown-col">
                                        <div class="breakdown-col-title allow">Allowances</div>
                                        @forelse($allowanceBreakdown as $name => $amount)
                                            <div class="breakdown-row">
                                                <span>{{ $name }}</span>
                                                <span class="breakdown-value">{{ number_format($amount,$currencyDecimals?? 2) }}</span>
                                            </div>
                                        @empty
                                            <div class="breakdown-row breakdown-empty">None this period</div>
                                        @endforelse
                                        <div class="breakdown-row breakdown-total">
                                            <span>Total</span>
                                            <span class="breakdown-value">{{ number_format($allowanceBreakdown->sum(),$currencyDecimals?? 2) }}</span>
                                        </div>
                                    </div>
                                    <div class="breakdown-col">
                                        <div class="breakdown-col-title ded">Deductions</div>
                                        @forelse($deductionBreakdown as $name => $amount)
                                            <div class="breakdown-row">
                                                <span>{{ $name }}</span>
                                                <span class="breakdown-value ded">{{ round($amount, $currencyDecimals ?? 2) > 0 ? '−' : '' }}{{ number_format($amount,$currencyDecimals?? 2) }}</span>
                                            </div>
                                        @empty
                                            <div class="breakdown-row breakdown-empty">None this period</div>
                                        @endforelse
                                        <div class="breakdown-row breakdown-total">
                                            <span>Total</span>
                                            <span class="breakdown-value ded">{{ round($deductionBreakdown->sum(), $currencyDecimals ?? 2) > 0 ? '−' : '' }}{{ number_format($deductionBreakdown->sum(),$currencyDecimals?? 2) }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="submit-bar">
                                <button type="submit" class="btn btn-primary btn-approve">
                                    <i class="mdi mdi-check-circle-outline me-1"></i> Approve
                                </button>
                            </div>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('payrollForm').addEventListener('submit', function(e) {
    e.preventDefault();
    let form = e.target;
    let formData = new FormData(form);

    let payrolls = {};
    for (let pair of formData.entries()) {
        let key = pair[0];
        let value = pair[1];
        let match = key.match(/^payrolls\[(\d+)\]\[(\w+)\](?:\[\])?$/);
        if (match) {
            let index = parseInt(match[1]);
            let prop = match[2];
            if (!payrolls[index]) payrolls[index] = {};
            if (key.endsWith('[]')) {
                if (!payrolls[index][prop]) payrolls[index][prop] = [];
                payrolls[index][prop].push(value);
            } else {
                payrolls[index][prop] = value;
            }
        } else {
            payrolls[key] = value;
        }
    }

    let payload = {
        month: payrolls.month,
        year: payrolls.year,
        payrolls: Object.values(payrolls).filter(p => typeof p === 'object')
    };

    fetch("{{ route('payroll-calculation.store-json') }}", {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
            "X-CSRF-TOKEN": "{{ csrf_token() }}"
        },
        body: JSON.stringify(payload)
    })
    .then(response => response.json())
    .then(res => {
        let alertDiv = document.getElementById('alertMessage');
        if(res.success){
            alertDiv.innerHTML = '<div class="alert alert-success">'+res.message+'</div>';
            window.location.href = "{{ route('payroll-calculation.index') }}";
        } else {
            alertDiv.innerHTML = '<div class="alert alert-danger">'+res.message+'</div>';
        }
    })
    .catch(err => {
        document.getElementById('alertMessage').innerHTML = '<div class="alert alert-danger">An unexpected error occurred.</div>';
    });
});
</script>

@endsection
