@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php
    $dec = (int) ($currencyDecimals ?? 2);
    $m = fn ($v) => number_format((float) $v, $dec);
    $totalNormal = $calculation->sum('normal_amount');
    $totalOt = $calculation->sum('ot_amount');
    $totalDeduction = $calculation->sum('deduction');
    $totalAllowance = $calculation->sum('allowance');
    $grandTotal = $calculation->sum('net_total');
@endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div>
          <h1>Leased payroll calculation</h1>
          <p>{{ $calculation->count() }} {{ $calculation->count() === 1 ? 'employee' : 'employees' }} &middot; net total {{ $m($grandTotal) }}</p>
        </div>
        <a href="{{ url()->previous() !== url()->current() ? url()->previous() : url('/') }}" class="mz-hb"><i class="mdi mdi-arrow-left"></i> Back</a>
      </div>

      <div class="mz-kpis">
        <div class="mz-kpi"><span>Normal</span><b>{{ $m($totalNormal) }}</b></div>
        <div class="mz-kpi"><span>Overtime</span><b>{{ $m($totalOt) }}</b></div>
        <div class="mz-kpi"><span>Allowances</span><b style="color:var(--good)">{{ $m($totalAllowance) }}</b></div>
        <div class="mz-kpi"><span>Deductions</span><b style="color:var(--bad)">{{ $totalDeduction > 0 ? '-' . $m($totalDeduction) : $m(0) }}</b></div>
        <div class="mz-kpi good"><span>Net total</span><b>{{ $m($grandTotal) }}</b></div>
      </div>

      <div class="mz-card">
        <div class="mz-card-h"><h3>Employees</h3><input type="search" class="mz-search" id="lpSearch" placeholder="Search employee…"></div>
        <div class="mz-scroll">
          <table class="mz-tbl" id="lpTbl">
            <thead>
              <tr><th>#</th><th>Employee</th><th class="n">Normal</th><th class="n">OT</th><th class="n">Deduction</th><th class="n">Allowance</th><th class="n">Total</th></tr>
            </thead>
            <tbody>
              @forelse ($calculation as $index => $detail)
                <tr>
                  <td class="no">{{ $index + 1 }}</td>
                  <td><b>{{ $detail->payroll->name ?? '' }}</b></td>
                  <td class="n">{{ $m($detail->normal_amount) }}</td>
                  <td class="n">{{ $m($detail->ot_amount) }}</td>
                  <td class="n neg wrap">
                    {{ $detail->deduction > 0 ? '-' . $m($detail->deduction) : $m(0) }}
                    @if(!empty($detail->deduction_breakdown))
                      <span class="mz-note">@foreach($detail->deduction_breakdown as $item){{ $item['name'] }} ({{ $m($item['amount']) }}){{ !$loop->last ? ', ' : '' }}@endforeach</span>
                    @endif
                  </td>
                  <td class="n pos wrap">
                    {{ $m($detail->allowance) }}
                    @if(!empty($detail->allowance_breakdown))
                      <span class="mz-note">@foreach($detail->allowance_breakdown as $item){{ $item['name'] }} ({{ $m($item['amount']) }}){{ !$loop->last ? ', ' : '' }}@endforeach</span>
                    @endif
                  </td>
                  <td class="n"><b>{{ $m($detail->net_total) }}</b></td>
                </tr>
              @empty
                <tr><td colspan="7" class="mz-empty">No employees in this calculation.</td></tr>
              @endforelse
            </tbody>
            <tfoot>
              <tr>
                <td colspan="2">Total</td>
                <td class="n">{{ $m($totalNormal) }}</td>
                <td class="n">{{ $m($totalOt) }}</td>
                <td class="n neg">{{ $totalDeduction > 0 ? '-' . $m($totalDeduction) : $m(0) }}</td>
                <td class="n pos">{{ $m($totalAllowance) }}</td>
                <td class="n">{{ $m($grandTotal) }}</td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
  (function () {
    var q = document.getElementById('lpSearch');
    q && q.addEventListener('input', function () {
      var t = q.value.trim().toLowerCase();
      document.querySelectorAll('#lpTbl tbody tr').forEach(function (tr) { tr.style.display = !t || tr.textContent.toLowerCase().indexOf(t) !== -1 ? '' : 'none'; });
    });
  })();
</script>
@endsection
