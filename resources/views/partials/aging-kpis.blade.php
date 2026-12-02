{{-- KPI cards (2026-11-11). Params: $totals (balance + bucket keys), $cols, $heat (key => class), $dec, $count, $noun --}}
@php $bal = (float) ($totals['balance'] ?? 0); $sumB = array_sum(array_map(fn ($k) => (float) ($totals[$k] ?? 0), array_keys($cols))); @endphp
<div class="ag-kpis">
  <div class="ag-k main" data-b="balance" title="Show all"><span>Outstanding</span><b>{{ number_format($bal, $dec) }}</b><small>{{ $count }} {{ $noun }}</small></div>
  @foreach($cols as $k => $label)
    @php $v = (float) ($totals[$k] ?? 0); $pct = abs($sumB) > 0 ? max(0, min(100, round($v / $sumB * 100))) : 0; @endphp
    @if(abs($v) > 0.0000001)
      <div class="ag-k {{ $heat[$k] ?? 'hm' }}" data-b="{{ $k }}" title="Show only {{ $label }}"><span>{{ $label }}</span><b>{{ number_format($v, $dec) }}</b><small>{{ $pct }}% of total</small><i style="width:{{ $pct }}%"></i></div>
    @endif
  @endforeach
</div>
