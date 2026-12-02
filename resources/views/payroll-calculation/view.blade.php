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
        --pr-neutral:    #6b7280;
        --pr-neutral-bg: #f1f2f4;
    }

    .payroll-wrap { font-family: 'Nunito', system-ui, -apple-system, sans-serif; color: var(--pr-ink); position: relative; }
    .payroll-wrap .emp-name, .payroll-wrap .summary-title, .payroll-wrap h4 { font-family: 'Nunito', sans-serif; }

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
        z-index: 2;
    }
    .back-fab:hover { background: var(--pr-primary-50); border-color: var(--pr-primary); color: var(--pr-primary); }

    .payroll-wrap h4.card-title { font-size: 1.15rem; font-weight: 700; margin-bottom: .25rem; }

    .period-banner {
        background: linear-gradient(135deg, var(--pr-primary-50), #fbfbfe);
        border: 1px solid var(--pr-line);
        border-radius: 8px;
        padding: .5rem 1rem;
        font-size: .875rem;
        display: inline-flex;
        align-items: center;
        gap: .5rem;
        margin-bottom: 1rem;
    }

    /* Tabs */
    .payroll-wrap .nav-tabs { border-bottom: 1px solid var(--pr-line); margin-bottom: 1.25rem; }
    .payroll-wrap .nav-tabs .nav-link {
        border: none; color: var(--pr-muted); font-weight: 600; font-size: .9rem;
        padding: .6rem 1.1rem; border-bottom: 2px solid transparent;
    }
    .payroll-wrap .nav-tabs .nav-link.active {
        color: var(--pr-primary); border-bottom: 2px solid var(--pr-primary); background: transparent;
    }

    /* Employee / Department card */
    .emp-card {
        background: #fff;
        border: 1px solid var(--pr-line);
        border-radius: 14px;
        margin-bottom: 1.25rem;
        overflow: hidden;
        box-shadow: 0 1px 2px rgba(30,27,58,.04);
    }
    .emp-card-header {
        padding: .8rem 1.15rem;
        background: var(--pr-bg);
        border-bottom: 1px solid var(--pr-line);
    }
    .emp-name { font-size: .98rem; font-weight: 600; margin: 0; }

    .pr-row {
        display: flex;
        align-items: center;
        gap: .85rem;
        padding: .6rem 1.15rem;
        border-bottom: 1px solid var(--pr-line);
    }
    .pr-row:last-of-type { border-bottom: none; }
    .pr-row:hover { background: #fcfcfe; }

    .pr-icon {
        width: 30px; height: 30px; border-radius: 8px;
        display: flex; align-items: center; justify-content: center;
        flex-shrink: 0; font-size: .95rem;
    }
    .pr-row.type-basic .pr-icon      { background: var(--pr-basic-bg); color: var(--pr-basic); }
    .pr-row.type-allowance .pr-icon  { background: var(--pr-allow-bg); color: var(--pr-allow); }
    .pr-row.type-commission .pr-icon { background: var(--pr-comm-bg);  color: var(--pr-comm); }
    .pr-row.type-deduction .pr-icon  { background: var(--pr-ded-bg);   color: var(--pr-ded); }
    .pr-row.type-other .pr-icon      { background: var(--pr-neutral-bg); color: var(--pr-neutral); }

    .pr-row-body { min-width: 0; flex: 1 1 auto; }
    .pr-row-title { font-size: .875rem; font-weight: 600; display: flex; align-items: center; gap: .4rem; }
    .pr-type-chip {
        font-size: .64rem; font-weight: 700; text-transform: uppercase; letter-spacing: .03em;
        padding: .1rem .45rem; border-radius: 5px; line-height: 1.4;
    }
    .type-basic .pr-type-chip      { background: var(--pr-basic-bg); color: var(--pr-basic); }
    .type-allowance .pr-type-chip  { background: var(--pr-allow-bg); color: var(--pr-allow); }
    .type-commission .pr-type-chip { background: var(--pr-comm-bg);  color: var(--pr-comm); }
    .type-deduction .pr-type-chip  { background: var(--pr-ded-bg);   color: var(--pr-ded); }
    .type-other .pr-type-chip      { background: var(--pr-neutral-bg); color: var(--pr-neutral); }

    .pr-amount-static {
        flex-shrink: 0; width: 140px; text-align: right; font-weight: 600;
        font-variant-numeric: tabular-nums; font-size: .875rem;
    }
    .pr-amount-static.is-deduction { color: var(--pr-ded); }

    .emp-split-row {
        display: flex; gap: 1.5rem; padding: .55rem 1.15rem;
        background: #fff; border-top: 1px dashed var(--pr-line);
    }
    .split-item { display: flex; align-items: center; gap: .4rem; }
    .split-label { font-size: .72rem; text-transform: uppercase; letter-spacing: .03em; color: var(--pr-muted); font-weight: 600; }
    .split-value { font-size: .85rem; font-weight: 700; font-variant-numeric: tabular-nums; }
    .split-value.allow { color: var(--pr-allow); }
    .split-value.ded { color: var(--pr-ded); }

    .emp-total-row {
        display: flex; align-items: center; justify-content: space-between;
        padding: .7rem 1.15rem; background: var(--pr-primary-50);
        border-top: 1px dashed var(--pr-primary-100);
        font-size: .85rem; font-weight: 600; color: var(--pr-ink);
    }
    .emp-total-row .value { font-size: 1.05rem; font-weight: 700; color: var(--pr-primary); font-family: 'Nunito', sans-serif; }

    /* Grand summary */
    .summary-title { font-size: 1.05rem; font-weight: 700; color: var(--pr-ink); margin: 1.5rem 0 .6rem; }
    .grand-summary {
        display: flex; flex-wrap: wrap; gap: 0; background: #fff;
        border: 1px solid var(--pr-line); border-radius: 14px; margin: .5rem 0 1rem;
        overflow: hidden; box-shadow: 0 1px 2px rgba(30,27,58,.04);
    }
    .grand-stat {
        flex: 1 1 0; min-width: 140px; display: flex; flex-direction: column; gap: .2rem;
        padding: .9rem 1.15rem; border-right: 1px solid var(--pr-line);
    }
    .grand-stat:last-child { border-right: none; }
    .grand-stat-label { font-size: .72rem; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; color: var(--pr-muted); }
    .grand-stat-value { font-size: 1.15rem; font-weight: 700; font-family: 'Nunito', sans-serif; font-variant-numeric: tabular-nums; color: var(--pr-ink); }
    .grand-stat-value.is-deduction { color: var(--pr-ded); }
    .grand-stat-total { background: var(--pr-primary-50); }
    .grand-stat-total .grand-stat-value { color: var(--pr-primary); font-size: 1.35rem; }

    .breakdown-panel { background: #fff; border: 1px solid var(--pr-line); border-radius: 14px; margin: -.5rem 0 1rem; overflow: hidden; }
    .breakdown-panel-title { padding: .65rem 1.15rem; font-size: .8rem; font-weight: 600; color: var(--pr-primary); border-bottom: 1px solid var(--pr-line); }
    .breakdown-grid { display: flex; flex-wrap: wrap; }
    .breakdown-col { flex: 1 1 260px; padding: .75rem 1.15rem; }
    .breakdown-col + .breakdown-col { border-left: 1px solid var(--pr-line); }
    .breakdown-col-title { font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; margin-bottom: .5rem; }
    .breakdown-col-title.basic { color: var(--pr-basic); }
    .breakdown-col-title.allow { color: var(--pr-allow); }
    .breakdown-col-title.ded { color: var(--pr-ded); }
    .breakdown-row { display: flex; justify-content: space-between; gap: 1rem; padding: .3rem 0; font-size: .82rem; color: var(--pr-ink); border-bottom: 1px dashed var(--pr-line); }
    .breakdown-row:last-child { border-bottom: none; }
    .breakdown-row.breakdown-total { border-bottom: none; border-top: 1px solid var(--pr-line); margin-top: .3rem; padding-top: .5rem; font-weight: 700; }
    .breakdown-value { font-weight: 600; font-variant-numeric: tabular-nums; }
    .breakdown-value.ded { color: var(--pr-ded); }
    .breakdown-empty { color: var(--pr-muted); font-style: italic; border-bottom: none; }

    /* Remit cards */
    .remit-card { border: 1px solid var(--pr-line); border-radius: 14px; overflow: hidden; margin-bottom: 1rem; }
    .remit-card-header { padding: .7rem 1.15rem; background: var(--pr-bg); border-bottom: 1px solid var(--pr-line); font-size: .85rem; }
    .remit-card-header .badge { background: var(--pr-primary-100); color: var(--pr-primary); font-weight: 600; }
    .remit-head { background: var(--pr-bg); font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: var(--pr-muted); }
    .remit-head:hover { background: var(--pr-bg); }
    .remit-head .pr-amount-static { font-weight: 700; }
    .remit-total { background: var(--pr-primary-50); border-top: 1px dashed var(--pr-primary-100); font-weight: 700; }
    .remit-total:hover { background: var(--pr-primary-50); }
    .remit-total .pr-amount-static:last-child { color: var(--pr-primary); }
    .split-tag { font-size: .64rem; font-weight: 700; text-transform: uppercase; letter-spacing: .03em; padding: .1rem .45rem; border-radius: 5px; background: var(--pr-neutral-bg); color: var(--pr-neutral); }
    .split-tag.wps { background: var(--pr-primary-50); color: var(--pr-primary); }
    .split-tag.nonwps { background: var(--pr-allow-bg); color: var(--pr-allow); }
    .split-check { padding: .6rem 1rem; border-radius: 10px; font-size: .85rem; font-weight: 600; margin-top: 1rem; }
    .split-check.ok { background: var(--pr-allow-bg); color: var(--pr-allow); }
    .split-check.bad { background: var(--pr-ded-bg); color: var(--pr-ded); }
    .pending-amt { color: var(--pr-ded); }

    .pc-head { display:flex; justify-content:space-between; align-items:flex-start; gap:12px; flex-wrap:wrap; margin-bottom:12px; }
    .pc-title { font-size:1.25rem; font-weight:800; display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
    .pc-sub { font-size:.82rem; color:var(--pr-muted); margin-top:2px; }
    .pc-right { display:flex; align-items:center; gap:8px; }
    .pc-chip { font-size:.66rem; font-weight:700; padding:.2em .7em; border-radius:999px; background:var(--pr-primary-50); color:var(--pr-primary); }
    .pc-chip.leave { background:var(--pr-comm-bg); color:var(--pr-comm); }
    .pc-chip.ok { background:var(--pr-allow-bg); color:var(--pr-allow); }
    .pc-chip.warn { background:#fff6e0; color:#a3730a; }
    .pc-chip.bad { background:var(--pr-ded-bg); color:var(--pr-ded); }
    .pc-btn { display:inline-flex; align-items:center; gap:4px; height:32px; padding:0 12px; border-radius:8px; font-size:.8rem; font-weight:700; text-decoration:none; }
    .pc-btn.go { background:#fff6e0; border:1px solid #f3d48a; color:#a3730a; }
    @media (max-width: 576px) {
        .breakdown-col { flex: 1 1 100%; }
        .breakdown-col + .breakdown-col { border-left: none; border-top: 1px solid var(--pr-line); }
        .grand-stat { flex: 1 1 50%; border-bottom: 1px solid var(--pr-line); }
    }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Payroll Calculation</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body payroll-wrap">

            @php
                $pc = $payrollCalculation ?? null;
                $pcSt = (int) ($pc->status ?? 2);
                $pcDec = $currencyDecimals ?? 2;
            @endphp
            <div class="pc-head">
                <div>
                    <div class="pc-title">
                        {{ $pc->invoice_no ?? 'Payroll' }}
                        <span class="pc-chip {{ ($pc->type ?? '') === 'Leave Approval' ? 'leave' : '' }}">{{ ($pc->type ?? '') === 'Leave Approval' ? 'Leave settlement' : 'Payroll' }}</span>
                        <span class="pc-chip {{ $pcSt === 2 ? 'ok' : ($pcSt === 1 ? 'warn' : 'bad') }}">{{ $pcSt === 2 ? 'Posted' : ($pcSt === 1 ? 'Draft' : 'Cancelled') }}</span>
                        @if($pc && $pcSt === 2 && (float) $pc->wpsTotal > 0)
                            <span class="pc-chip {{ (int) $pc->remit_status === 1 ? 'warn' : 'ok' }}">WPS {{ (int) $pc->remit_status === 1 ? 'not remitted' : 'remitted' }}</span>
                        @endif
                    </div>
                    <div class="pc-sub">
                        {{ $pc ? $pc->month . ' ' . $pc->year : '' }}@if($pc && $pc->in_date) · {{ sys_date($pc->in_date) }}@endif
                        @if(!empty($payrollPeriod)) · <i class="mdi mdi-calendar-range"></i> {{ $payrollPeriod }}@endif
                        @if($pc && $pc->narration) · {{ $pc->narration }}@endif
                    </div>
                </div>
                <div class="pc-right">
                    @if($pc && $pcSt === 2 && (int) $pc->remit_status === 1 && (float) $pc->wpsTotal > 0)
                        <a href="{{ route('payroll-calculation.remit', $pc->id) }}" class="pc-btn go"><i class="mdi mdi-bank-transfer"></i> Remit</a>
                    @endif
                    @include('partials.back-link', ['url' => route('payroll-calculation.index')])
                </div>
            </div>
            @if($pc)
                <div class="grand-summary" style="margin-top:0">
                    <div class="grand-stat"><span class="grand-stat-label">Employees</span><span class="grand-stat-value">{{ $calculation->pluck('employee_id')->unique()->count() }}</span></div>
                    <div class="grand-stat"><span class="grand-stat-label">WPS</span><span class="grand-stat-value">{{ number_format($pc->wpsTotal, $pcDec) }}</span></div>
                    <div class="grand-stat"><span class="grand-stat-label">Non-WPS</span><span class="grand-stat-value">{{ number_format($pc->nonWpsTotal, $pcDec) }}</span></div>
                    <div class="grand-stat grand-stat-total"><span class="grand-stat-label">Net total</span><span class="grand-stat-value">{{ number_format($pc->net_total, $pcDec) }}</span></div>
                </div>
            @endif

            <!-- Tabs Navigation -->
            <ul class="nav nav-tabs" id="payrollTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="employee-tab" data-bs-toggle="tab" data-bs-target="#employee" type="button" role="tab" aria-controls="employee" aria-selected="true">
                        Employee Wise
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="department-tab" data-bs-toggle="tab" data-bs-target="#department" type="button" role="tab" aria-controls="department" aria-selected="false">
                        Department Wise
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="remit-tab" data-bs-toggle="tab" data-bs-target="#remit" type="button" role="tab" aria-controls="remit" aria-selected="false">
                        Remit Details
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="split-tab" data-bs-toggle="tab" data-bs-target="#split" type="button" role="tab" aria-controls="split" aria-selected="false">
                        Payment Split
                    </button>
                </li>
            </ul>

            <!-- Tab Content -->
            <div class="tab-content" id="payrollTabContent">

                {{-- ============ EMPLOYEE WISE ============ --}}
                <div class="tab-pane fade show active" id="employee" role="tabpanel" aria-labelledby="employee-tab">
                    @php
                        $grouped = $calculation->groupBy('employee_id');
                        $grandTotal = 0;
                        $grandBasicE = 0;
                        $grandAllowanceE = 0;
                        $grandDeductionE = 0;
                        $basicBreakdownE = [];
                        $allowanceBreakdownE = [];
                        $deductionBreakdownE = [];

                        $typeMeta = [
                            'Basic'      => ['class' => 'type-basic',      'icon' => 'mdi-cash'],
                            'Allowance'  => ['class' => 'type-allowance',  'icon' => 'mdi-plus-circle-outline'],
                            'Commission' => ['class' => 'type-commission', 'icon' => 'mdi-chart-line'],
                            'Deduction'  => ['class' => 'type-deduction',  'icon' => 'mdi-minus-circle-outline'],
                        ];
                    @endphp

                    @foreach($grouped as $employee_id => $items)
                        @php
                            $employeeName = $items->first()->employee->name ?? 'N/A';
                            $basic = 0; $allowance = 0; $deduction = 0;
                        @endphp

                        <div class="emp-card">
                            <div class="emp-card-header">
                                <p class="emp-name">{{ $employeeName }}</p>
                            </div>

                            @foreach($items as $row)
                                @php
                                    $type = $row->allowance->allowance_type ?? '';
                                    $name = $row->allowance->name ?? 'N/A';
                                    $amount = $row->amount;

                                    if ($type == 'Basic') { $basic += $amount; $grandBasicE += $amount; $basicBreakdownE[$name] = ($basicBreakdownE[$name] ?? 0) + $amount; }
                                    elseif ($type == 'Allowance' || $type == 'Commission') { $allowance += $amount; $grandAllowanceE += $amount; $allowanceBreakdownE[$name] = ($allowanceBreakdownE[$name] ?? 0) + $amount; }
                                    elseif ($type == 'Deduction') { $deduction += $amount; $grandDeductionE += $amount; $deductionBreakdownE[$name] = ($deductionBreakdownE[$name] ?? 0) + $amount; }

                                    $meta = $typeMeta[$type] ?? ['class' => 'type-other', 'icon' => 'mdi-circle-outline'];
                                @endphp
                                <div class="pr-row {{ $meta['class'] }}">
                                    <div class="pr-icon"><i class="mdi {{ $meta['icon'] }}"></i></div>
                                    <div class="pr-row-body">
                                        <div class="pr-row-title">
                                            {{ $name }}
                                            <span class="pr-type-chip">{{ $type ?: 'Other' }}</span>
                                        </div>
                                    </div>
                                    <div class="pr-amount-static {{ $type == 'Deduction' ? 'is-deduction' : '' }}">
                                        {{ $type == 'Deduction' ? '-' : '' }}{{ number_format($amount,$currencyDecimals ?? 2) }}
                                    </div>
                                </div>
                            @endforeach

                            @php
                                $netPay = $basic + $allowance - $deduction;
                                $grandTotal += $netPay;
                            @endphp

                            <div class="emp-split-row">
                                <div class="split-item">
                                    <span class="split-label">Allowances</span>
                                    <span class="split-value allow">{{ number_format($allowance,$currencyDecimals ?? 2) }}</span>
                                </div>
                                <div class="split-item">
                                    <span class="split-label">Deductions</span>
                                    <span class="split-value ded">&minus;{{ number_format($deduction,$currencyDecimals ?? 2) }}</span>
                                </div>
                            </div>
                            <div class="emp-total-row">
                                <span>Net Pay</span>
                                <span class="value">{{ number_format($netPay,$currencyDecimals ?? 2) }}</span>
                            </div>
                        </div>
                    @endforeach

                    <h5 class="summary-title">Summary</h5>
                    <div class="grand-summary">
                        <div class="grand-stat">
                            <span class="grand-stat-label">Basic</span>
                            <span class="grand-stat-value">{{ number_format($grandBasicE,$currencyDecimals ?? 2) }}</span>
                        </div>
                        <div class="grand-stat">
                            <span class="grand-stat-label">Allowances</span>
                            <span class="grand-stat-value">{{ number_format($grandAllowanceE,$currencyDecimals ?? 2) }}</span>
                        </div>
                        <div class="grand-stat">
                            <span class="grand-stat-label">Deductions</span>
                            <span class="grand-stat-value is-deduction">&minus;{{ number_format($grandDeductionE,$currencyDecimals ?? 2) }}</span>
                        </div>
                        <div class="grand-stat grand-stat-total">
                            <span class="grand-stat-label">Grand Net Pay</span>
                            <span class="grand-stat-value">{{ number_format($grandTotal,$currencyDecimals ?? 2) }}</span>
                        </div>
                    </div>

                    <div class="breakdown-panel">
                        <div class="breakdown-panel-title">Breakdown by category</div>
                        <div class="breakdown-grid">
                            <div class="breakdown-col">
                                <div class="breakdown-col-title basic">Basic</div>
                                @forelse($basicBreakdownE as $name => $amount)
                                    <div class="breakdown-row"><span>{{ $name }}</span><span class="breakdown-value">{{ number_format($amount,$currencyDecimals ?? 2) }}</span></div>
                                @empty
                                    <div class="breakdown-row breakdown-empty">None this period</div>
                                @endforelse
                                <div class="breakdown-row breakdown-total"><span>Total</span><span class="breakdown-value">{{ number_format($grandBasicE,$currencyDecimals ?? 2) }}</span></div>
                            </div>
                            <div class="breakdown-col">
                                <div class="breakdown-col-title allow">Allowances</div>
                                @forelse($allowanceBreakdownE as $name => $amount)
                                    <div class="breakdown-row"><span>{{ $name }}</span><span class="breakdown-value">{{ number_format($amount,$currencyDecimals ?? 2) }}</span></div>
                                @empty
                                    <div class="breakdown-row breakdown-empty">None this period</div>
                                @endforelse
                                <div class="breakdown-row breakdown-total"><span>Total</span><span class="breakdown-value">{{ number_format($grandAllowanceE,$currencyDecimals ?? 2) }}</span></div>
                            </div>
                            <div class="breakdown-col">
                                <div class="breakdown-col-title ded">Deductions</div>
                                @forelse($deductionBreakdownE as $name => $amount)
                                    <div class="breakdown-row"><span>{{ $name }}</span><span class="breakdown-value ded">&minus;{{ number_format($amount,$currencyDecimals ?? 2) }}</span></div>
                                @empty
                                    <div class="breakdown-row breakdown-empty">None this period</div>
                                @endforelse
                                <div class="breakdown-row breakdown-total"><span>Total</span><span class="breakdown-value ded">&minus;{{ number_format($grandDeductionE,$currencyDecimals ?? 2) }}</span></div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ============ DEPARTMENT WISE ============ --}}
                <div class="tab-pane fade" id="department" role="tabpanel" aria-labelledby="department-tab">
                    @php
                        $deptGrandTotal = 0;
                        $grandBasic = 0; $grandAllowance = 0; $grandDeduction = 0;
                        $basicBreakdownD = []; $allowanceBreakdownD = []; $deductionBreakdownD = [];
                    @endphp

                    @foreach($departmentData as $deptName => $dept)
                        <div class="emp-card">
                            <div class="emp-card-header">
                                <p class="emp-name">{{ $deptName }}</p>
                            </div>

                            @foreach($dept['grouped_components'] as $component)
                                @php
                                    $type = $component['type'];
                                    $name = $component['name'];
                                    $amount = $component['amount'];
                                    if ($type == 'Basic') { $basicBreakdownD[$name] = ($basicBreakdownD[$name] ?? 0) + $amount; }
                                    elseif ($type == 'Allowance' || $type == 'Commission') { $allowanceBreakdownD[$name] = ($allowanceBreakdownD[$name] ?? 0) + $amount; }
                                    elseif ($type == 'Deduction') { $deductionBreakdownD[$name] = ($deductionBreakdownD[$name] ?? 0) + $amount; }
                                    $meta = $typeMeta[$type] ?? ['class' => 'type-other', 'icon' => 'mdi-circle-outline'];
                                @endphp
                                <div class="pr-row {{ $meta['class'] }}">
                                    <div class="pr-icon"><i class="mdi {{ $meta['icon'] }}"></i></div>
                                    <div class="pr-row-body">
                                        <div class="pr-row-title">
                                            {{ $name }}
                                            <span class="pr-type-chip">{{ $type ?: 'Other' }}</span>
                                        </div>
                                    </div>
                                    <div class="pr-amount-static {{ $type == 'Deduction' ? 'is-deduction' : '' }}">
                                        {{ $type == 'Deduction' ? '-' : '' }}{{ number_format($amount, $currencyDecimals ??2) }}
                                    </div>
                                </div>
                            @endforeach

                            @php
                                $deptBasic = $dept['basic'];
                                $deptAllowance = $dept['allowance'];
                                $deptDeduction = $dept['deduction'];
                                $deptNetPay = $dept['net_pay'];

                                $grandBasic += $deptBasic;
                                $grandAllowance += $deptAllowance;
                                $grandDeduction += $deptDeduction;
                                $deptGrandTotal += $deptNetPay;
                            @endphp

                            <div class="emp-split-row">
                                <div class="split-item">
                                    <span class="split-label">Allowances</span>
                                    <span class="split-value allow">{{ number_format($deptAllowance,$currencyDecimals ?? 2) }}</span>
                                </div>
                                <div class="split-item">
                                    <span class="split-label">Deductions</span>
                                    <span class="split-value ded">&minus;{{ number_format($deptDeduction,$currencyDecimals ?? 2) }}</span>
                                </div>
                            </div>
                            <div class="emp-total-row">
                                <span>Net Pay for {{ $deptName }}</span>
                                <span class="value">{{ number_format($deptNetPay,$currencyDecimals ?? 2) }}</span>
                            </div>
                        </div>
                    @endforeach

                    <h5 class="summary-title">Summary</h5>
                    <div class="grand-summary">
                        <div class="grand-stat">
                            <span class="grand-stat-label">Basic</span>
                            <span class="grand-stat-value">{{ number_format($grandBasic,$currencyDecimals ?? 2) }}</span>
                        </div>
                        <div class="grand-stat">
                            <span class="grand-stat-label">Allowances</span>
                            <span class="grand-stat-value">{{ number_format($grandAllowance,$currencyDecimals ?? 2) }}</span>
                        </div>
                        <div class="grand-stat">
                            <span class="grand-stat-label">Deductions</span>
                            <span class="grand-stat-value is-deduction">&minus;{{ number_format($grandDeduction,$currencyDecimals ?? 2) }}</span>
                        </div>
                        <div class="grand-stat grand-stat-total">
                            <span class="grand-stat-label">Grand Net Pay</span>
                            <span class="grand-stat-value">{{ number_format($deptGrandTotal,$currencyDecimals ?? 2) }}</span>
                        </div>
                    </div>

                    <div class="breakdown-panel">
                        <div class="breakdown-panel-title">Breakdown by category</div>
                        <div class="breakdown-grid">
                            <div class="breakdown-col">
                                <div class="breakdown-col-title basic">Basic</div>
                                @forelse($basicBreakdownD as $name => $amount)
                                    <div class="breakdown-row"><span>{{ $name }}</span><span class="breakdown-value">{{ number_format($amount,$currencyDecimals ?? 2) }}</span></div>
                                @empty
                                    <div class="breakdown-row breakdown-empty">None this period</div>
                                @endforelse
                                <div class="breakdown-row breakdown-total"><span>Total</span><span class="breakdown-value">{{ number_format($grandBasic,$currencyDecimals ?? 2) }}</span></div>
                            </div>
                            <div class="breakdown-col">
                                <div class="breakdown-col-title allow">Allowances</div>
                                @forelse($allowanceBreakdownD as $name => $amount)
                                    <div class="breakdown-row"><span>{{ $name }}</span><span class="breakdown-value">{{ number_format($amount,$currencyDecimals ?? 2) }}</span></div>
                                @empty
                                    <div class="breakdown-row breakdown-empty">None this period</div>
                                @endforelse
                                <div class="breakdown-row breakdown-total"><span>Total</span><span class="breakdown-value">{{ number_format($grandAllowance, $currencyDecimals ??2) }}</span></div>
                            </div>
                            <div class="breakdown-col">
                                <div class="breakdown-col-title ded">Deductions</div>
                                @forelse($deductionBreakdownD as $name => $amount)
                                    <div class="breakdown-row"><span>{{ $name }}</span><span class="breakdown-value ded">&minus;{{ number_format($amount,$currencyDecimals ?? 2) }}</span></div>
                                @empty
                                    <div class="breakdown-row breakdown-empty">None this period</div>
                                @endforelse
                                <div class="breakdown-row breakdown-total"><span>Total</span><span class="breakdown-value ded">&minus;{{ number_format($grandDeduction,$currencyDecimals ?? 2) }}</span></div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ============ REMIT DETAILS ============ --}}
                <div class="tab-pane fade" id="remit" role="tabpanel" aria-labelledby="remit-tab">
                    @if(isset($remitGroups) && count($remitGroups) > 0)
                        @foreach($remitGroups as $group)
                            <div class="remit-card">
                                <div class="remit-card-header">
                                    <strong>Remit Ref:</strong> <span class="badge">{{ $group['invoice_no'] }}</span>
                                    &nbsp;|&nbsp; <strong>Date:</strong> {{ $group['remit_date'] ? sys_date($group['remit_date']) : '—' }}
                                </div>
                                <div class="p-0">
                                    <div class="pr-row remit-head">
                                        <div class="pr-row-body">Employee</div>
                                        <div class="pr-amount-static" style="width:110px;">Cash</div>
                                        <div class="pr-amount-static" style="width:110px;">WPS</div>
                                        <div class="pr-amount-static" style="width:120px;">Net Salary</div>
                                    </div>
                                    @foreach($group['employees'] as $emp)
                                        <div class="pr-row type-other">
                                            <div class="pr-row-body">
                                                <div class="pr-row-title">{{ $emp->employee->name ?? 'N/A' }}</div>
                                            </div>
                                            <div class="pr-amount-static" style="width:110px;">{{ number_format($emp->cash_amount, $currencyDecimals ??2) }}</div>
                                            <div class="pr-amount-static" style="width:110px;">{{ number_format($emp->wps_amount,$currencyDecimals ?? 2) }}</div>
                                            <div class="pr-amount-static" style="width:120px;">{{ number_format($emp->net_salary,$currencyDecimals ?? 2) }}</div>
                                        </div>
                                    @endforeach
                                    <div class="pr-row remit-total">
                                        <div class="pr-row-body">Total</div>
                                        <div class="pr-amount-static" style="width:110px;">{{ number_format($group['total_cash'], $currencyDecimals ?? 2) }}</div>
                                        <div class="pr-amount-static" style="width:110px;">{{ number_format($group['total_wps'], $currencyDecimals ?? 2) }}</div>
                                        <div class="pr-amount-static" style="width:120px;">{{ number_format($group['total_net'], $currencyDecimals ?? 2) }}</div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    @else
                        <div class="alert alert-info mt-3">No remit details available</div>
                    @endif
                </div>

                {{-- ============ PAYMENT SPLIT ============ --}}
                <div class="tab-pane fade" id="split" role="tabpanel" aria-labelledby="split-tab">
                    @php
                        $dec = $currencyDecimals ?? 2;

                        // Amounts already remitted, per employee (cash + WPS)
                        $remitByEmp = [];
                        foreach (($remitGroups ?? []) as $rg) {
                            foreach ($rg['employees'] as $rr) {
                                $k = $rr->employee_id;
                                $remitByEmp[$k]['cash'] = ($remitByEmp[$k]['cash'] ?? 0) + (float) $rr->cash_amount;
                                $remitByEmp[$k]['wps']  = ($remitByEmp[$k]['wps']  ?? 0) + (float) $rr->wps_amount;
                            }
                        }

                        // Same net pay rule as the Employee Wise tab: Basic + Allowance + Commission - Deduction
                        $splitSections = [
                            'wps'    => ['label' => 'WPS employees',     'rows' => []],
                            'nonwps' => ['label' => 'Non-WPS employees', 'rows' => []],
                        ];
                        foreach ($calculation->groupBy('employee_id') as $empId => $empItems) {
                            $net = 0;
                            foreach ($empItems as $r) {
                                $t = $r->allowance->allowance_type ?? '';
                                if ($t == 'Basic' || $t == 'Allowance' || $t == 'Commission') { $net += $r->amount; }
                                elseif ($t == 'Deduction') { $net -= $r->amount; }
                            }
                            $emp   = $empItems->first()->employee;
                            $isWps = ($emp->wps ?? null) === 'Yes';

                            if ($isWps) {
                                $cash    = $remitByEmp[$empId]['cash'] ?? 0;
                                $wpsAmt  = $remitByEmp[$empId]['wps'] ?? 0;
                                $remitted = isset($remitByEmp[$empId]);
                            } else {
                                // Non-WPS staff are paid in full outside the WPS file
                                $cash = $net; $wpsAmt = 0; $remitted = true;
                            }
                            $splitSections[$isWps ? 'wps' : 'nonwps']['rows'][] = [
                                'name'    => $emp->name ?? 'N/A',
                                'net'     => $net,
                                'cash'    => $cash,
                                'wps'     => $wpsAmt,
                                'pending' => round($net - $cash - $wpsAmt, $dec),
                            ];
                        }

                        $splitGrand = ['net' => 0, 'cash' => 0, 'wps' => 0, 'pending' => 0, 'count' => 0];
                    @endphp

                    @foreach($splitSections as $secKey => $sec)
                        @php
                            usort($sec['rows'], fn($a, $b) => strcasecmp($a['name'], $b['name']));
                            $secTot = ['net' => 0, 'cash' => 0, 'wps' => 0, 'pending' => 0];
                            foreach ($sec['rows'] as $sr) { foreach ($secTot as $tk => $tv) { $secTot[$tk] += $sr[$tk]; } }
                            foreach ($secTot as $tk => $tv) { $splitGrand[$tk] += $tv; }
                            $splitGrand['count'] += count($sec['rows']);
                        @endphp
                        @if(count($sec['rows']) > 0)
                            <div class="remit-card">
                                <div class="remit-card-header">
                                    <span class="split-tag {{ $secKey }}">{{ $sec['label'] }}</span>
                                    &nbsp;<strong>{{ count($sec['rows']) }}</strong> employee(s)
                                </div>
                                <div class="p-0">
                                    <div class="pr-row remit-head">
                                        <div class="pr-row-body">Employee</div>
                                        <div class="pr-amount-static" style="width:120px;">Net Pay</div>
                                        <div class="pr-amount-static" style="width:110px;">Cash</div>
                                        <div class="pr-amount-static" style="width:110px;">WPS</div>
                                        <div class="pr-amount-static" style="width:120px;">{{ $secKey == 'wps' ? 'Not Remitted' : 'Difference' }}</div>
                                    </div>
                                    @foreach($sec['rows'] as $sr)
                                        <div class="pr-row type-other">
                                            <div class="pr-row-body"><div class="pr-row-title">{{ $sr['name'] }}</div></div>
                                            <div class="pr-amount-static" style="width:120px;">{{ number_format($sr['net'], $dec) }}</div>
                                            <div class="pr-amount-static" style="width:110px;">{{ number_format($sr['cash'], $dec) }}</div>
                                            <div class="pr-amount-static" style="width:110px;">{{ number_format($sr['wps'], $dec) }}</div>
                                            <div class="pr-amount-static {{ $sr['pending'] != 0 ? 'pending-amt' : '' }}" style="width:120px;">{{ number_format($sr['pending'], $dec) }}</div>
                                        </div>
                                    @endforeach
                                    <div class="pr-row remit-total">
                                        <div class="pr-row-body">Total {{ $sec['label'] }}</div>
                                        <div class="pr-amount-static" style="width:120px;">{{ number_format($secTot['net'], $dec) }}</div>
                                        <div class="pr-amount-static" style="width:110px;">{{ number_format($secTot['cash'], $dec) }}</div>
                                        <div class="pr-amount-static" style="width:110px;">{{ number_format($secTot['wps'], $dec) }}</div>
                                        <div class="pr-amount-static" style="width:120px;">{{ number_format($secTot['pending'], $dec) }}</div>
                                    </div>
                                </div>
                            </div>
                        @endif
                    @endforeach

                    <div class="remit-card">
                        <div class="p-0">
                            <div class="pr-row remit-head">
                                <div class="pr-row-body">All employees ({{ $splitGrand['count'] }})</div>
                                <div class="pr-amount-static" style="width:120px;">Net Pay</div>
                                <div class="pr-amount-static" style="width:110px;">Cash</div>
                                <div class="pr-amount-static" style="width:110px;">WPS</div>
                                <div class="pr-amount-static" style="width:120px;">Not Remitted</div>
                            </div>
                            <div class="pr-row remit-total">
                                <div class="pr-row-body">Grand Total</div>
                                <div class="pr-amount-static" style="width:120px;">{{ number_format($splitGrand['net'], $dec) }}</div>
                                <div class="pr-amount-static" style="width:110px;">{{ number_format($splitGrand['cash'], $dec) }}</div>
                                <div class="pr-amount-static" style="width:110px;">{{ number_format($splitGrand['wps'], $dec) }}</div>
                                <div class="pr-amount-static" style="width:120px;">{{ number_format($splitGrand['pending'], $dec) }}</div>
                            </div>
                        </div>
                    </div>

                    @php $splitMatches = abs(round($splitGrand['net'], $dec) - round($grandTotal ?? 0, $dec)) < 0.005; @endphp
                    <div class="split-check {{ $splitMatches ? 'ok' : 'bad' }}">
                        @if($splitMatches)
                            Net Pay {{ number_format($splitGrand['net'], $dec) }} matches the Grand Net Pay on the Employee Wise tab.
                        @else
                            Net Pay {{ number_format($splitGrand['net'], $dec) }} does not match the Employee Wise Grand Net Pay {{ number_format($grandTotal ?? 0, $dec) }}.
                        @endif
                        @if(round($splitGrand['pending'], $dec) != 0)
                            &nbsp;|&nbsp; {{ number_format($splitGrand['pending'], $dec) }} is not yet remitted (or differs from the remit amount).
                        @endif
                    </div>
                </div>

            </div>
        </div>
      </div>
    </div>
  </div>
</div>

@endsection
