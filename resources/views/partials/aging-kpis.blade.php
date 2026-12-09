{{-- KPI cards (2026-11-11). Params: $totals (balance + bucket keys), $cols, $heat (key => class), $dec, $count, $noun;
     $dueCards (bool, optional, 2026-12-09): Due and Overdue cards (within / past the credit days) after Outstanding --}}
@php $bal = (float) ($totals['balance'] ?? 0); $sumB = array_sum(array_map(fn ($k) => (float) ($totals[$k] ?? 0), array_keys($cols))); @endphp
<div class="ag-kpis">
  <div class="ag-k main" data-b="balance" title="Show all"><span>Outstanding</span><b>{{ number_format($bal, $dec) }}</b><small>{{ $count }} {{ $noun }}</small></div>
  @if(!empty($dueCards))
    @php $dv = (float) ($totals['due'] ?? 0); $ov = (float) ($totals['overdue'] ?? 0); $dsum = $dv + $ov; @endphp
    <div class="ag-k h0" data-b="due" title="Show only what is due (within the credit days)"><span>Due</span><b>{{ number_format($dv, $dec) }}</b><small>{{ abs($dsum) > 0 ? round($dv / $dsum * 100) : 0 }}% · within credit days</small><i style="width:{{ abs($dsum) > 0 ? max(0, min(100, round($dv / $dsum * 100))) : 0 }}%"></i></div>
    <div class="ag-k h4" data-b="overdue" title="Show only what is overdue (past the credit days)"><span>Overdue</span><b>{{ number_format($ov, $dec) }}</b><small>{{ abs($dsum) > 0 ? round($ov / $dsum * 100) : 0 }}% · past credit days</small><i style="width:{{ abs($dsum) > 0 ? max(0, min(100, round($ov / $dsum * 100))) : 0 }}%"></i></div>
  @endif
  @foreach($cols as $k => $label)
    @php $v = (float) ($totals[$k] ?? 0); $pct = abs($sumB) > 0 ? max(0, min(100, round($v / $sumB * 100))) : 0; @endphp
    @if(abs($v) > 0.0000001)
      <div class="ag-k {{ $heat[$k] ?? 'hm' }}" data-b="{{ $k }}" title="Show only {{ $label }}"><span>{{ $label }}</span><b>{{ number_format($v, $dec) }}</b><small>{{ $pct }}% of total</small><i style="width:{{ $pct }}%"></i></div>
    @endif
  @endforeach
</div>
