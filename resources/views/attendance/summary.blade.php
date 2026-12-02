@extends('layouts.layout')

@section('content')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
    :root {
        --as-ink:#1e1b3a; --as-muted:#7c7a92; --as-line:#e7e5f0; --as-bg:#f8f8fc; --as-card:#fff;
        --as-primary:#4f46c7; --as-primary-50:#f0eefb; --as-primary-100:#e4e0f7;
        --as-green:#0d9367; --as-green-bg:#e9f9f2;
        --as-teal:#0a8fa8;  --as-teal-bg:#e7f8fb;
        --as-amber:#c27a0a; --as-amber-bg:#fff4e0;
        --as-red:#d64545;   --as-red-bg:#fcecec;
    }
    .as { font-family:'Nunito',system-ui,-apple-system,sans-serif; color:var(--as-ink); padding:1.25rem 1.5rem 2.5rem; }
    @media (max-width:576px){ .as { padding:1rem .75rem 2rem; } }
    .as * { box-sizing:border-box; }

    .as-head { display:flex; flex-wrap:wrap; align-items:flex-start; justify-content:space-between; gap:1rem; margin-bottom:1.1rem; }
    .as-title { font-size:1.35rem; font-weight:800; margin:0; letter-spacing:-.01em; }
    .as-sub { color:var(--as-muted); font-size:.85rem; margin:.15rem 0 0; }
    .as-back { margin-left:auto; display:flex; justify-content:flex-end; }

    .as-card { background:var(--as-card); border:1px solid var(--as-line); border-radius:16px; padding:1rem 1.15rem; box-shadow:0 1px 2px rgba(30,27,58,.04); min-width:0; margin-bottom:1rem; }

    /* Filter bar */
    .as-filter { display:flex; flex-wrap:wrap; gap:.9rem; align-items:flex-end; }
    .as-field { display:flex; flex-direction:column; gap:.25rem; min-width:190px; }
    .as-field label { font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--as-muted); margin:0; }
    .as-input { border:1px solid var(--as-line); background:#fff; border-radius:10px; padding:.5rem .8rem; font-size:.88rem; font-weight:600; color:var(--as-ink); height:40px; }
    .as-input:focus { outline:2px solid var(--as-primary-100); border-color:var(--as-primary); }
    .as-btn { display:inline-flex; align-items:center; gap:.4rem; border-radius:10px; padding:.5rem 1.05rem; height:40px; font-size:.86rem; font-weight:700; text-decoration:none; border:1px solid var(--as-line); background:#fff; color:var(--as-ink); cursor:pointer; }
    .as-btn:hover { border-color:var(--as-primary); color:var(--as-primary); }
    .as-btn.primary { background:var(--as-primary); border-color:var(--as-primary); color:#fff; }
    .as-btn.primary:hover { filter:brightness(1.08); color:#fff; }
    .as-btn.success { background:var(--as-green); border-color:var(--as-green); color:#fff; }
    .as-btn.success:hover { filter:brightness(1.08); color:#fff; }
    .as-btn[disabled] { opacity:.6; cursor:not-allowed; }
    .as-btn.sm { height:32px; padding:.25rem .75rem; font-size:.78rem; }

    /* Period chips */
    .as-period { display:flex; flex-wrap:wrap; gap:.5rem; align-items:center; margin-bottom:1rem; font-size:.84rem; }
    .as-chip { display:inline-flex; align-items:center; gap:.35rem; border-radius:999px; padding:.3rem .8rem; font-weight:700; background:var(--as-primary-50); color:var(--as-primary); }
    .as-chip.warn { background:var(--as-amber-bg); color:var(--as-amber); }
    .as-chip.plain { background:#fff; border:1px solid var(--as-line); color:var(--as-muted); font-weight:600; }

    /* Alerts */
    .as-alert { border-radius:12px; padding:.75rem 1rem; font-size:.88rem; font-weight:600; margin-bottom:1rem; border:1px solid transparent; }
    .as-alert ul { margin:.5rem 0 .25rem 1.1rem; padding:0; font-weight:700; }
    .as-alert .hint { font-weight:500; margin-top:.35rem; }
    .as-alert.bad  { background:var(--as-red-bg);   color:var(--as-red);   border-color:#f4c9c9; }
    .as-alert.warn { background:var(--as-amber-bg); color:var(--as-amber); border-color:#f3dcaa; }
    .as-alert.ok   { background:var(--as-green-bg); color:var(--as-green); border-color:#bfe9d8; }

    /* Stat cards */
    .as-stats { display:grid; gap:1rem; grid-template-columns:repeat(auto-fit,minmax(170px,1fr)); margin-bottom:1rem; }
    .as-stat { background:var(--as-card); border:1px solid var(--as-line); border-radius:16px; padding:.9rem 1.1rem; }
    .as-stat .l { font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--as-muted); }
    .as-stat .v { font-size:1.3rem; font-weight:800; font-variant-numeric:tabular-nums; line-height:1.3; }
    .as-stat.net { background:linear-gradient(135deg,#4f46c7,#6d5fe0 60%,#8a7cf0); border:none; color:#fff; }
    .as-stat.net .l { color:rgba(255,255,255,.8); }
    .as-stat .v.pos { color:var(--as-green); } .as-stat .v.neg { color:var(--as-red); }

    /* Toolbar + table */
    .as-tools { display:flex; flex-wrap:wrap; gap:.6rem; align-items:center; justify-content:space-between; margin-bottom:.75rem; }
    .as-search { border:1px solid var(--as-line); border-radius:10px; padding:.45rem .8rem; font-size:.85rem; min-width:240px; height:38px; }
    .as-search:focus { outline:2px solid var(--as-primary-100); border-color:var(--as-primary); }
    .as-actions { display:flex; flex-wrap:wrap; gap:.5rem; }
    .as-table-wrap { overflow-x:auto; }
    .as-table { width:100%; border-collapse:collapse; font-size:.86rem; }
    .as-table th { text-align:left; font-size:.7rem; text-transform:uppercase; letter-spacing:.05em; color:var(--as-muted); font-weight:700; padding:.65rem .7rem; border-bottom:1px solid var(--as-line); background:var(--as-bg); white-space:nowrap; position:sticky; top:0; }
    .as-table td { padding:.6rem .7rem; border-bottom:1px solid var(--as-line); font-variant-numeric:tabular-nums; }
    .as-table .num { text-align:right; }
    .as-table tbody tr:hover { background:#fcfcfe; }
    .as-table tfoot td { background:var(--as-primary-50); font-weight:800; border-top:1px solid var(--as-primary-100); border-bottom:none; }
    .as-badge { display:inline-block; border-radius:6px; padding:.12rem .5rem; font-size:.68rem; font-weight:800; text-transform:uppercase; letter-spacing:.03em; background:var(--as-teal-bg); color:var(--as-teal); }
    .as-badge.leased { background:var(--as-amber-bg); color:var(--as-amber); }
    .as-neg { color:var(--as-red); }
    /* Upload popup */
    .as-modal-bg { position:fixed; inset:0; background:rgba(30,27,58,.45); display:none; align-items:center; justify-content:center; z-index:2000; padding:1rem; }
    .as-modal-bg.open { display:flex; }
    .as-modal { font-family:'Nunito',system-ui,-apple-system,sans-serif; color:var(--as-ink); background:#fff; border-radius:18px; width:min(640px,100%); max-height:92vh; overflow:auto; box-shadow:0 20px 60px rgba(30,27,58,.28); }
    .as-modal-head { display:flex; justify-content:space-between; align-items:flex-start; gap:1rem; padding:1.1rem 1.4rem; border-bottom:1px solid var(--as-line); }
    .as-modal-title { font-size:1.1rem; font-weight:800; margin:0; }
    .as-modal-sub { font-size:.8rem; color:var(--as-muted); margin:.1rem 0 0; }
    .as-x { border:none; background:var(--as-primary-50); color:var(--as-primary); width:34px; height:34px; border-radius:10px; font-size:1.2rem; cursor:pointer; flex-shrink:0; }
    .as-modal-body { padding:1.1rem 1.4rem; }
    .as-modal-foot { display:flex; justify-content:flex-end; gap:.5rem; padding:.9rem 1.4rem; border-top:1px solid var(--as-line); background:var(--as-bg); border-radius:0 0 18px 18px; }
    .as-fmt { width:100%; border-collapse:collapse; font-size:.8rem; margin:.4rem 0 .9rem; }
    .as-fmt th { background:var(--as-primary-50); color:var(--as-primary); font-size:var(--mz-th-size); text-transform:uppercase; letter-spacing:.04em; padding:.4rem .5rem; text-align:left; }
    .as-fmt td { padding:.4rem .5rem; border-bottom:1px solid var(--as-line); color:var(--as-muted); }
    .as-note { font-size:.8rem; color:var(--as-muted); margin:.2rem 0 .8rem; }
    .as-note b { color:var(--as-ink); }
    .as-drop { display:block; border:2px dashed var(--as-primary-100); border-radius:12px; padding:1rem; text-align:center; cursor:pointer; background:var(--as-bg); font-weight:700; color:var(--as-primary); }
    .as-drop:hover { border-color:var(--as-primary); }
    .as-drop input { display:none; }
    .as-drop small { display:block; color:var(--as-muted); font-weight:600; margin-top:.2rem; }
    .as-check { display:flex; gap:.5rem; align-items:flex-start; font-size:.82rem; font-weight:600; margin:.9rem 0 0; }
    .as-res ul { margin:.4rem 0 0 1.1rem; padding:0; max-height:160px; overflow:auto; font-weight:600; }
    .as-res .kv { display:flex; gap:1.25rem; flex-wrap:wrap; margin:.4rem 0; font-weight:700; }
    .as-res .kv span small { display:block; font-size:.68rem; text-transform:uppercase; letter-spacing:.05em; color:var(--as-muted); }
    /* Deduction / allowance drill-down */
    .as-drill { border:none; background:none; padding:0; font:inherit; color:inherit; cursor:pointer; text-decoration:underline dotted; text-underline-offset:3px; }
    .as-drill:hover { color:var(--as-primary); text-decoration-style:solid; }
    .as-drill.pos:hover { color:var(--as-green); }
    .as-dl { width:100%; border-collapse:collapse; font-size:.84rem; }
    .as-dl th { text-align:left; font-size:var(--mz-th-size); text-transform:uppercase; letter-spacing:.05em; color:var(--as-muted); font-weight:700; padding:.45rem .5rem; border-bottom:1px solid var(--as-line); background:var(--as-bg); white-space:nowrap; }
    .as-dl td { padding:.5rem .5rem; border-bottom:1px solid var(--as-line); vertical-align:top; font-variant-numeric:tabular-nums; }
    .as-dl td.num, .as-dl th.num { text-align:right; white-space:nowrap; }
    .as-dl td.nw { white-space:nowrap; }
    .as-dl td small { display:block; color:var(--as-muted); font-size:.75rem; margin-top:1px; }
    .as-dl tfoot td { font-weight:800; border-bottom:none; background:var(--as-primary-50); }
    .as-st { display:inline-block; border-radius:6px; padding:.05rem .4rem; font-size:.66rem; font-weight:800; text-transform:uppercase; background:var(--as-amber-bg); color:var(--as-amber); }
    .as-st.Confirm { background:var(--as-primary-50); color:var(--as-primary); }
    .as-empty { text-align:center; color:var(--as-muted); padding:3rem 1rem; font-weight:600; }
</style>

@php
    $dec = $currencyDecimals ?? 2;
    $selectedMonth = request('month', date('Y-m'));
    $hasResult = isset($from) && isset($to);
    $fmt = fn($n) => number_format((float) $n, $dec);

    // ---- Build every row once (and with ONE query per table instead of two queries per employee) ----
    $rows = [];
    $sumSalary = $sumDed = $sumAllow = $sumHours = 0;

    if ($hasResult) {
        $data = collect($data)->sortBy(function ($row) {
            $employee = $row->employee;
            $supplierName = ($employee->type == 'Leased' && $employee->supplier) ? $employee->supplier->name : '';
            return $supplierName . ' ' . ($employee->name ?? '');
        });
        $payrollIds = $data->pluck('payroll_id')->unique()->values();

        // Status Confirm/Draft only ('Posted' = already processed). Date filter is an UPPER bound only (<= $to):
        // a Confirm/Draft row dated before $from is still unpaid and must still be swept in. $to is inclusive.
        $dedByEmp = \App\Models\PayrollDeduction::whereIn('payroll_id', $payrollIds)
            ->where('date', '<=', $to)
            ->whereIn('status', ['Confirm', 'Draft'])
            // Same rule as confirm(): skip a loan deduction whose instalment is already closed
            // (Paid / Adjusted by early settlement / Deferred) - it is not taken again (2026-11-02).
            ->where(function ($q) {
                $q->whereNull('loan_emi_detail_id')
                  ->orWhereNotIn('loan_emi_detail_id', function ($s) {
                      $s->select('id')->from('loan_management_emi_details')->whereIn('status', ['Paid', 'Adjusted', 'Deferred']);
                  });
            })
            ->with('allowanceMaster:id,name')
            ->orderBy('date')
            ->get(['id', 'payroll_id', 'allowance_id', 'date', 'amount', 'narration', 'status'])
            ->groupBy('payroll_id');

        $allowByEmp = \App\Models\PayrollOneTimeAllowance::whereIn('payroll_id', $payrollIds)
            ->where('date', '<=', $to)
            ->whereIn('status', ['Confirm', 'Draft'])
            ->whereNull('deleted_at')
            ->with('allowanceMaster:id,name')
            ->orderBy('date')
            ->get(['id', 'payroll_id', 'allowance_id', 'date', 'amount', 'narration', 'status'])
            ->groupBy('payroll_id');

        // Drill-down lines (2026-11-02): the exact rows behind each Deduction / Allowance figure.
        $lines = fn ($c) => $c->map(fn ($x) => [
            'date'   => $x->date ? sys_date($x->date) : '',
            'type'   => optional($x->allowanceMaster)->name ?? '',
            'note'   => (string) ($x->narration ?? ''),
            'status' => (string) ($x->status ?? ''),
            'amount' => number_format((float) $x->amount, $dec),
        ])->values()->all();

        foreach ($data as $row) {
            $employee = $row->employee;
            $dRows = $dedByEmp->get($row->payroll_id, collect());
            $aRows = $allowByEmp->get($row->payroll_id, collect());
            $ded = (float) $dRows->sum('amount');
            $alw = (float) $aRows->sum('amount');
            $net = ((float) $row->total_net_salary + $alw) - $ded;

            $rows[] = [
                'payroll_id' => $row->payroll_id,
                'supplier'   => ($employee->type == 'Leased' && $employee->supplier) ? $employee->supplier->name : 'Employee',
                'leased'     => ($employee->type == 'Leased'),
                'name'       => $employee->name ?? 'N/A',
                'ot_hours'   => $row->total_ot_hours,
                'salary'     => (float) $row->total_net_salary,
                'ded'        => $ded,
                'alw'        => $alw,
                'net'        => $net,
                'normal_amount' => $row->total_normal_amount,
                'ot_amount'  => $row->total_ot_amount,
                // exact source rows that made up the totals - confirm() marks these precise rows Posted
                'ded_ids'    => $dRows->pluck('id')->implode(','),
                'alw_ids'    => $aRows->pluck('id')->implode(','),
                'ded_lines'  => $lines($dRows),
                'alw_lines'  => $lines($aRows),
                // this employee's own fromDate (day after their last confirmed date)
                'from'       => $employeeFromDates[$row->payroll_id] ?? $from,
            ];
            $sumSalary += (float) $row->total_net_salary;
            $sumDed    += $ded;
            $sumAllow  += $alw;
            $sumHours  += (float) $row->total_ot_hours;
        }
    }
    $sumNet = ($sumSalary + $sumAllow) - $sumDed;
@endphp

<div class="main-panel">
  <div class="content-wrapper">
    <div class="as">

        {{-- ================= HEADER ================= --}}
        <div class="as-head">
            <div>
                <h4 class="as-title">Attendance Summary</h4>
                <p class="as-sub">Calculate overtime and attendance pay for a salary period, then confirm it into payroll</p>
            </div>
            <div class="as-back" style="gap:.6rem;align-items:center">
                <button type="button" class="as-btn" id="asUploadBtn"><i class="mdi mdi-upload"></i> Upload attendance</button>
                @include('partials.back-link', ['url' => route('payroll-calculation.index')])
            </div>
        </div>

        {{-- ================= FILTER ================= --}}
        <form action="{{ route('attendance-summary-calculate') }}" method="GET" class="as-card" id="asFilterForm">
            <div class="as-filter">
                <div class="as-field">
                    <label for="asMonth">Month</label>
                    <input type="month" id="asMonth" name="month" class="as-input" value="{{ $selectedMonth }}">
                </div>
                <div class="as-field">
                    <label for="asSupplier">Supplier</label>
                    <select id="asSupplier" class="as-input" name="suplier_id">
                        <option value="0" {{ request('suplier_id') == '0' ? 'selected' : '' }}>Employee</option>
                        @foreach($suplier as $supli)
                            <option value="{{ $supli->id }}" {{ request('suplier_id') == $supli->id ? 'selected' : '' }}>{{ $supli->name }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="as-btn primary"><i class="mdi mdi-calculator-variant-outline"></i> Calculate</button>
            </div>
        </form>

        {{-- ================= MESSAGES ================= --}}
        @if(session('success'))
            <div class="as-alert ok">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="as-alert bad">
                {{ session('error') }}
                @if(session('error_list'))
                    <ul>
                        @foreach(session('error_list') as $item)
                            <li>{{ $item }}</li>
                        @endforeach
                    </ul>
                @endif
                @if(session('error_hint'))
                    <div class="hint">{{ session('error_hint') }}</div>
                @endif
            </div>
        @endif
        @if(session('warning'))
            <div class="as-alert warn">{{ session('warning') }}</div>
        @endif

        @if($hasResult)

        {{-- ================= PERIOD ================= --}}
        <div class="as-period">
            <span class="as-chip"><i class="mdi mdi-calendar-range"></i> {{ sys_date($from) }} &ndash; {{ sys_date($to) }}</span>
            @if(isset($salaryDay))
                <span class="as-chip plain">Salary date: {{ $salaryDay == 31 ? 'Last day of month' : $salaryDay }}</span>
            @endif
            @if(isset($formulaFrom) && $formulaFrom !== $from)
                <span class="as-chip warn" title="Period start was adjusted because records up to {{ sys_date(\Carbon\Carbon::parse($from)->subDay()->toDateString()) }} are already confirmed.">
                    <i class="mdi mdi-alert-outline"></i> Adjusted: prior period confirmed up to {{ sys_date(\Carbon\Carbon::parse($from)->subDay()->toDateString()) }}
                </span>
            @endif
        </div>

        {{-- ================= TOTALS ================= --}}
        <div class="as-stats">
            <div class="as-stat"><div class="l">Employees</div><div class="v">{{ count($rows) }}</div></div>
            <div class="as-stat"><div class="l">OT hours</div><div class="v">{{ rtrim(rtrim(number_format($sumHours, 2, '.', ''), '0'), '.') ?: '0' }}</div></div>
            <div class="as-stat"><div class="l">Total salary</div><div class="v">{{ $fmt($sumSalary) }}</div></div>
            <div class="as-stat"><div class="l">Allowance</div><div class="v pos">{{ $fmt($sumAllow) }}</div></div>
            <div class="as-stat"><div class="l">Deduction</div><div class="v neg">{{ $fmt($sumDed) }}</div></div>
            <div class="as-stat net"><div class="l">Net salary</div><div class="v">{{ $fmt($sumNet) }}</div></div>
        </div>

        {{-- ================= CONFIRM FORM + TABLE ================= --}}
        <form method="POST" action="{{ route('attendance.confirm') }}" id="asConfirmForm">
            @csrf

            {{-- Exact calculated period dates - confirm() trusts these --}}
            <input type="hidden" name="from_date" value="{{ $from }}">
            <input type="hidden" name="to_date" value="{{ $to }}">
            <input type="hidden" name="month" value="{{ $selectedMonth }}">
            <input type="hidden" name="salary_day" value="{{ $salaryDay ?? 25 }}">
            {{-- Fresh UUID per page render; prevents a double-confirm on retry / back-button --}}
            <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
            <input type="hidden" name="vat_toggle" value="{{ $vat_toggle ?? 0 }}">

            <div class="as-card">
                <div class="as-tools">
                    <input type="search" class="as-search" id="asSearch" placeholder="Search employee or supplier..." autocomplete="off">
                    <div class="as-actions">
                        <a href="{{ route('attendance.detail.all', ['from' => $from, 'to' => $to]) }}" class="as-btn"><i class="mdi mdi-format-list-bulleted"></i> View all details</a>
                        @if(count($rows))
                            <button type="submit" class="as-btn success" id="asConfirmBtn"><i class="mdi mdi-check-circle-outline"></i> Confirm</button>
                        @endif
                    </div>
                </div>

                @if(count($rows))
                <div class="as-table-wrap">
                    <table class="as-table" id="asTable">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Supplier</th>
                                <th>Employee</th>
                                <th class="num">OT hours</th>
                                <th class="num">Total salary</th>
                                <th class="num">Deduction</th>
                                <th class="num">Allowance</th>
                                <th class="num">Net salary</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($rows as $r)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>
                                        <span class="as-badge {{ $r['leased'] ? 'leased' : '' }}">{{ $r['supplier'] }}</span>
                                    </td>
                                    <td><strong>{{ $r['name'] }}</strong></td>
                                    <td class="num">{{ $r['ot_hours'] }}</td>
                                    <td class="num">{{ $fmt($r['salary']) }}</td>
                                    <td class="num {{ $r['ded'] > 0 ? 'as-neg' : '' }}">
                                        @if(count($r['ded_lines']))
                                            <button type="button" class="as-drill" data-kind="Deductions" data-name="{{ $r['name'] }}" data-total="{{ $fmt($r['ded']) }}"
                                                    data-lines='@json($r['ded_lines'])' title="See the deductions">{{ $fmt($r['ded']) }}</button>
                                        @else
                                            {{ $fmt($r['ded']) }}
                                        @endif
                                    </td>
                                    <td class="num">
                                        @if(count($r['alw_lines']))
                                            <button type="button" class="as-drill pos" data-kind="Allowances" data-name="{{ $r['name'] }}" data-total="{{ $fmt($r['alw']) }}"
                                                    data-lines='@json($r['alw_lines'])' title="See the allowances">{{ $fmt($r['alw']) }}</button>
                                        @else
                                            {{ $fmt($r['alw']) }}
                                        @endif
                                    </td>
                                    <td class="num"><strong>{{ $fmt($r['net']) }}</strong></td>
                                    <td class="num">
                                        <a href="{{ route('attendance.detail', ['id' => $r['payroll_id'], 'from' => $r['from'], 'to' => $to]) }}" class="as-btn sm">View</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="3">Total</td>
                                <td class="num">{{ rtrim(rtrim(number_format($sumHours, 2, '.', ''), '0'), '.') ?: '0' }}</td>
                                <td class="num">{{ $fmt($sumSalary) }}</td>
                                <td class="num">{{ $fmt($sumDed) }}</td>
                                <td class="num">{{ $fmt($sumAllow) }}</td>
                                <td class="num">{{ $fmt($sumNet) }}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                @else
                    <div class="as-empty">Nothing to confirm for this period.</div>
                @endif
            </div>

            {{-- (2026-11-11) The employee list goes as ONE field: one input per employee plus
                 eight per-row amount inputs (which confirm() never read - it recalculates
                 every figure itself) went past PHP max_input_vars on large payrolls.
                 form_end must stay the LAST field: confirm() refuses if it is missing,
                 which is how a cut-off form is detected. --}}
            @php $selIds = collect($rows)->pluck('payroll_id')->filter()->values(); @endphp
            <input type="hidden" name="selected_csv" value="{{ $selIds->implode(',') }}">
            <input type="hidden" name="selected_count" value="{{ $selIds->count() }}">
            <input type="hidden" name="form_end" value="1">
        </form>

        @else
            <div class="as-card as-empty">Choose a month and click Calculate to see the attendance summary.</div>
        @endif

    </div>
  </div>
</div>

{{-- ================= DEDUCTION / ALLOWANCE DRILL-DOWN ================= --}}
<div class="as-modal-bg" id="asDrillBg" aria-hidden="true">
    <div class="as-modal" role="dialog" aria-labelledby="asDrillTitle" style="width:min(760px,100%)">
        <div class="as-modal-head">
            <div>
                <h5 class="as-modal-title" id="asDrillTitle">Deductions</h5>
                <p class="as-modal-sub" id="asDrillSub"></p>
            </div>
            <button type="button" class="as-x" id="asDrillX" aria-label="Close">&times;</button>
        </div>
        <div class="as-modal-body">
            <div class="as-table-wrap">
                <table class="as-dl">
                    <thead><tr><th>Date</th><th>Type</th><th>Narration</th><th class="num">Amount</th></tr></thead>
                    <tbody id="asDrillBody"></tbody>
                    <tfoot><tr><td colspan="3">Total</td><td class="num" id="asDrillTotal"></td></tr></tfoot>
                </table>
            </div>
            <p class="as-note" style="margin:.7rem 0 0">Open entries (Confirm / Draft) dated up to the period end. On Confirm these exact entries are posted to payroll.</p>
        </div>
    </div>
</div>

{{-- ================= UPLOAD POPUP ================= --}}
<div class="as-modal-bg" id="asModalBg" aria-hidden="true">
    <div class="as-modal" role="dialog" aria-labelledby="asModalTitle">
        <div class="as-modal-head">
            <div>
                <h5 class="as-modal-title" id="asModalTitle">Upload attendance</h5>
                <p class="as-modal-sub">Import in / out times from an Excel file</p>
            </div>
            <button type="button" class="as-x" id="asModalX" aria-label="Close">&times;</button>
        </div>

        <form id="asUploadForm" enctype="multipart/form-data" action="{{ route('attendance.import') }}" method="POST">
            @csrf
            <div class="as-modal-body">
                <div id="asUploadStep">
                    <div class="as-note"><b>Excel format</b> (.xlsx or .xls, first row is the header and is skipped):</div>
                    <table class="as-fmt">
                        <thead><tr><th>A</th><th>B</th><th>C</th><th>D</th><th>E</th><th>F</th></tr></thead>
                        <tbody><tr><td>S.No</td><td>Name</td><td>Date</td><td>Shift</td><td>In time</td><td>Out time</td></tr></tbody>
                    </table>
                    <div class="as-note">Name must match the employee name in Payroll. Dates can be <b>24-07-2025</b>, <b>24-07-25</b>, <b>2025-07-24</b>, <b>7/24/2025</b> or a normal Excel date.</div>

                    <label class="as-drop" id="asDrop">
                        <input type="file" name="file" id="asFile" accept=".xlsx,.xls">
                        <span id="asFileLabel"><i class="mdi mdi-file-excel-outline"></i> Choose Excel file</span>
                        <small>.xlsx or .xls</small>
                    </label>

                    <div class="as-alert warn" style="margin:.9rem 0 0">
                        This <b>replaces all unconfirmed attendance</b> in the system (every date, not only the dates in the file).
                        Attendance that is already confirmed is not touched.
                    </div>
                    <label class="as-check"><input type="checkbox" id="asAgree"> I understand that unconfirmed attendance will be replaced by this file.</label>
                </div>

                <div id="asResult" class="as-res" style="display:none"></div>
            </div>

            <div class="as-modal-foot">
                <button type="button" class="as-btn" id="asCancel">Cancel</button>
                <button type="submit" class="as-btn primary" id="asImportBtn" disabled><i class="mdi mdi-upload"></i> Import</button>
                <button type="button" class="as-btn success" id="asDone" style="display:none"><i class="mdi mdi-calculator-variant-outline"></i> Close &amp; recalculate</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('script')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // quick filter on the summary table
        var search = document.getElementById('asSearch');
        if (search) {
            // the search box sits inside the confirm form: Enter must never submit (= confirm) it
            search.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); } });
            search.addEventListener('input', function () {
                var q = this.value.trim().toLowerCase();
                document.querySelectorAll('#asTable tbody tr').forEach(function (tr) {
                    tr.style.display = !q || tr.textContent.toLowerCase().indexOf(q) !== -1 ? '' : 'none';
                });
            });
        }
        // ---------- Deduction / allowance drill-down ----------
        var dBg = document.getElementById('asDrillBg');
        var dEsc = function (v) { return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); };
        function closeDrill() { dBg.classList.remove('open'); dBg.setAttribute('aria-hidden', 'true'); }
        document.querySelectorAll('.as-drill').forEach(function (b) {
            b.addEventListener('click', function () {
                var lines = [];
                try { lines = JSON.parse(b.getAttribute('data-lines') || '[]'); } catch (e) {}
                document.getElementById('asDrillTitle').textContent = b.getAttribute('data-kind');
                document.getElementById('asDrillSub').textContent = b.getAttribute('data-name') + ' \u00b7 ' + lines.length + (lines.length === 1 ? ' entry' : ' entries');
                document.getElementById('asDrillBody').innerHTML = lines.map(function (l) {
                    return '<tr><td class="nw">' + dEsc(l.date) + '</td>'
                         + '<td>' + dEsc(l.type) + (l.status ? ' <span class="as-st ' + dEsc(l.status) + '">' + dEsc(l.status) + '</span>' : '') + '</td>'
                         + '<td>' + (l.note ? dEsc(l.note) : '<span style="color:var(--as-muted)">&mdash;</span>') + '</td>'
                         + '<td class="num">' + dEsc(l.amount) + '</td></tr>';
                }).join('');
                document.getElementById('asDrillTotal').textContent = b.getAttribute('data-total');
                dBg.classList.add('open'); dBg.setAttribute('aria-hidden', 'false');
            });
        });
        document.getElementById('asDrillX').addEventListener('click', closeDrill);
        dBg.addEventListener('click', function (e) { if (e.target === dBg) { closeDrill(); } });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeDrill(); } });

        // ---------- Upload popup ----------
        var bg = document.getElementById('asModalBg'), upForm = document.getElementById('asUploadForm');
        var fileIn = document.getElementById('asFile'), agree = document.getElementById('asAgree');
        var importBtn = document.getElementById('asImportBtn'), doneBtn = document.getElementById('asDone');
        var step = document.getElementById('asUploadStep'), result = document.getElementById('asResult');
        var esc = function (v) { return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); };

        function resetUpload() {
            upForm.reset(); step.style.display = ''; result.style.display = 'none'; result.innerHTML = '';
            document.getElementById('asFileLabel').innerHTML = '<i class="mdi mdi-file-excel-outline"></i> Choose Excel file';
            importBtn.style.display = ''; doneBtn.style.display = 'none'; importBtn.disabled = true;
            document.getElementById('asCancel').textContent = 'Cancel';
        }
        function closeModal() { bg.classList.remove('open'); bg.setAttribute('aria-hidden', 'true'); }
        function syncImport() { importBtn.disabled = !(fileIn.files.length && agree.checked); }

        document.getElementById('asUploadBtn').addEventListener('click', function () { resetUpload(); bg.classList.add('open'); bg.setAttribute('aria-hidden', 'false'); });
        document.getElementById('asModalX').addEventListener('click', closeModal);
        document.getElementById('asCancel').addEventListener('click', closeModal);
        bg.addEventListener('click', function (e) { if (e.target === bg) { closeModal(); } });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeModal(); } });
        fileIn.addEventListener('change', function () {
            document.getElementById('asFileLabel').innerHTML = fileIn.files.length ? '<i class="mdi mdi-file-excel-outline"></i> ' + esc(fileIn.files[0].name) : '<i class="mdi mdi-file-excel-outline"></i> Choose Excel file';
            syncImport();
        });
        agree.addEventListener('change', syncImport);
        doneBtn.addEventListener('click', function () { document.getElementById('asFilterForm').submit(); });

        function list(title, items) {
            if (!items || !items.length) { return ''; }
            var shown = items.slice(0, 50).map(function (i) { return '<li>' + esc(i) + '</li>'; }).join('');
            return '<div style="margin-top:.6rem"><strong>' + title + ' (' + items.length + ')</strong><ul>' + shown + (items.length > 50 ? '<li>... and ' + (items.length - 50) + ' more</li>' : '') + '</ul></div>';
        }
        function showResult(r, ok) {
            var cls = r.status === 'ok' ? 'ok' : (r.status === 'partial' ? 'warn' : 'bad');
            var html = '<div class="as-alert ' + cls + '" style="margin:0">' + esc(r.message || 'Done');
            if (r.status !== 'failed') {
                html += '<div class="kv"><span><small>Imported</small>' + esc(r.imported) + '</span><span><small>Replaced</small>' + esc(r.replaced) + '</span><span><small>File</small>' + esc(r.file) + '</span></div>';
            }
            html += list('Employees not found in Payroll', r.missing) + list('Rows with problems', r.errors) + '</div>';
            step.style.display = 'none'; result.innerHTML = html; result.style.display = '';
            importBtn.style.display = 'none';
            document.getElementById('asCancel').textContent = 'Close';
            if (r.status !== 'failed') { doneBtn.style.display = ''; }
        }

        upForm.addEventListener('submit', function (e) {
            e.preventDefault();
            if (importBtn.disabled) { return; }
            importBtn.disabled = true; importBtn.innerHTML = 'Importing...';
            fetch(upForm.action, {
                method: 'POST', body: new FormData(upForm), credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            }).then(function (res) {
                return res.json().catch(function () { return {}; }).then(function (j) { return { ok: res.ok, status: res.status, body: j }; });
            }).then(function (x) {
                if (x.body && x.body.status) { showResult(x.body); return; }
                // laravel validation error (422) or anything unexpected
                var msg = (x.body && x.body.errors && x.body.errors.file && x.body.errors.file[0]) || (x.body && x.body.message) || ('Request failed (' + x.status + ')');
                showResult({ status: 'failed', message: msg, missing: [], errors: [] });
            }).catch(function (err) {
                showResult({ status: 'failed', message: 'Could not reach the server: ' + err.message, missing: [], errors: [] });
            }).finally(function () {
                importBtn.innerHTML = '<i class="mdi mdi-upload"></i> Import';
            });
        });

        // block a double click on Confirm
        var form = document.getElementById('asConfirmForm');
        if (form) {
            form.addEventListener('submit', function () {
                var btn = document.getElementById('asConfirmBtn');
                if (btn) { btn.disabled = true; btn.innerHTML = 'Confirming...'; }
            });
        }
    });
</script>
@endsection
