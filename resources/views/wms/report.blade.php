@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php
  $first = $rows->first() ?? [];
  $numCols = collect($first)->map(fn ($v) => is_float($v) || is_int($v))->all();
  $noSum = ['Days', 'Days left'];
  $needsDates = in_array($type, ['movement', 'grn', 'gdn', 'cbm']);
  $sumOf = function ($set) use ($numCols, $cols, $noSum) { $t = []; foreach ($set as $r) foreach ($r as $i => $v) if (($numCols[$i] ?? false) && !in_array($cols[$i], $noSum)) $t[$i] = ($t[$i] ?? 0) + $v; return $t; };
  $totals = $sumOf($rows);
  $isMoney = fn ($c) => in_array($c, ['Value', 'Balance value']);
  $fmt = function ($v, $c = '') use ($isMoney) {
      if (is_int($v)) return number_format($v);
      if (is_float($v)) return $isMoney($c) ? number_format($v, 2) : (rtrim(rtrim(number_format($v, str_contains((string) $c, 'CBM') ? 4 : 3), '0'), '.') ?: '0');   // (2026-11-18) CBM to 4 decimals
      return $v;
  };
  // group by customer when the first column is the customer
  $grouped = ($cols[0] ?? '') === 'Customer' && $rows->count() > 1;
  $groups = $grouped ? $rows->groupBy(fn ($r) => $r[0] ?: '—') : collect(['' => $rows]);
  // headline figures: up to four summed columns
  $kpiCols = collect($totals)->keys()->take(4);
  $pill = function ($i, $v) use ($type) {
      $map = ['Expired' => 'bad', 'Open' => 'info', 'Free' => 'ok', 'Occupied' => 'info', 'In stock' => 'ok', 'Put away' => 'info', 'Awaiting put away' => 'warn',
              'Delivered' => 'ok', 'Loading' => 'warn', 'Closed' => 'ok', 'Cancelled' => 'bad', 'Putaway' => 'info', 'Picked out' => 'warn'];
      return isset($map[$v]) ? '<span class="wpill ' . $map[$v] . '">' . e($v) . '</span>' : null;
  };
@endphp
<style>
  .rp-kpis { display:grid; grid-template-columns:repeat(auto-fit, minmax(160px, 1fr)); gap:12px; margin-bottom:14px; }
  .rp-kpi { background:#fff; border:1px solid var(--line); border-radius:12px; padding:12px 14px; }
  .rp-kpi span { display:block; font-size:.68rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--muted); }
  .rp-kpi b { display:block; font-size:1.35rem; font-weight:800; margin-top:4px; font-variant-numeric:tabular-nums; }
  .rp-tbl { width:100%; border-collapse:separate; border-spacing:0; font-size:.8rem; }
  .rp-tbl thead th { position:sticky; top:0; z-index:2; background:#f8f9fc; color:var(--mz-th-color); font-size:var(--mz-th-size); font-weight:800; text-transform:uppercase; letter-spacing:.05em;
    padding:10px 10px; border-bottom:1px solid var(--line); white-space:nowrap; text-align:left; }
  .rp-tbl td { padding:8px 10px; border-bottom:1px solid #f1f3f8; white-space:nowrap; font-variant-numeric:tabular-nums; }
  .rp-tbl .n { text-align:right; }
  .rp-tbl tbody tr:hover td { background:#fafbff; }
  .rp-tbl tr.rp-g td { background:#eef0ff; color:var(--accent); font-weight:800; font-size:.78rem; border-bottom:1px solid #dfe3fb; position:sticky; top:35px; z-index:1; }
  .rp-tbl tr.rp-s td { background:#fbfbfe; font-weight:800; border-bottom:2px solid var(--line); }
  .rp-tbl tfoot td { background:#1f2937; color:#fff; font-weight:800; font-size:.84rem; padding:11px 10px; position:sticky; bottom:0; }
  .rp-tbl td.rp-dim { color:#94a3b8; }
  .rp-scroll { max-height:66vh; overflow:auto; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>{{ $types[$type] }}</h1><p>Warehouse reports · {{ $needsDates ? sys_date($from) . ' – ' . sys_date($to) : 'as of ' . sys_date(now()) }}</p></div>
        <div class="mz-right">
          <a class="mz-hb" target="_blank" href="{{ request()->fullUrlWithQuery(['print' => 1]) }}"><i class="mdi mdi-printer"></i> Print / PDF</a>
          <button type="button" class="mz-hb solid" id="wrExport" {{ $rows->isEmpty() ? 'disabled' : '' }}><i class="mdi mdi-file-excel"></i> Excel</button>
        </div>
      </div>
      @include('wms.partials-nav')
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif

      <div class="wms-nav" style="margin-top:-6px">
        @foreach($types as $k => $label)<a href="{{ route('wms.report', $k) }}" class="{{ $k === $type ? 'on' : '' }}">{{ $label }}</a>@endforeach
      </div>

      <div class="rp-kpis">
        <div class="rp-kpi"><span>{{ $grouped ? 'Customers' : 'Lines' }}</span><b>{{ number_format($grouped ? $groups->count() : $rows->count()) }}</b></div>
        @foreach($kpiCols as $i)<div class="rp-kpi"><span>{{ $cols[$i] }}</span><b>{{ $fmt($totals[$i], $cols[$i]) }}</b></div>@endforeach
      </div>

      <div class="mz-card" style="overflow:hidden">
        <form class="wbar" method="GET" action="{{ route('wms.report', $type) }}">
          @if($type !== 'occupancy')
            <select name="customer_id" class="fc" style="max-width:240px">
              <option value="">All customers</option>
              @foreach($customers as $c)<option value="{{ $c->id }}" {{ (string) $customerId === (string) $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach
            </select>
          @endif
          @if($needsDates)<input type="date" name="from" value="{{ $from }}" class="fc"><input type="date" name="to" value="{{ $to }}" class="fc">@endif
          <input type="text" name="q" value="{{ $q }}" class="fc grow" placeholder="Search…">
          <button class="mz-btn primary" type="submit"><i class="mdi mdi-filter-variant"></i> Apply</button>
          @if($customerId || $q)<a class="mz-btn" href="{{ route('wms.report', $type) }}">Clear</a>@endif
          <span style="margin-left:auto;font-size:.76rem;color:var(--muted)">{{ number_format($rows->count()) }} rows</span>
        </form>
        <div class="rp-scroll">
          <table class="rp-tbl">
            <thead><tr>@foreach($cols as $i => $c)@if(!($grouped && $i === 0))<th class="{{ ($numCols[$i] ?? false) ? 'n' : '' }}">{{ $c }}</th>@endif @endforeach</tr></thead>
            <tbody>
              @forelse($groups as $g => $set)
                @if($grouped)<tr class="rp-g"><td colspan="{{ count($cols) - 1 }}">{{ $g }} <span style="font-weight:600;color:var(--muted)">· {{ $set->count() }} line{{ $set->count() === 1 ? '' : 's' }}</span></td></tr>@endif
                @foreach($set as $r)
                  <tr>
                    @foreach($r as $i => $v)
                      @if($grouped && $i === 0) @continue @endif
                      @php $p = is_string($v) ? $pill($i, $v) : null; @endphp
                      @if($type === 'expiry' && $cols[$i] === 'Days left')
                        <td class="n"><span class="wpill {{ $v < 0 ? 'bad' : ($v <= 30 ? 'warn' : 'ok') }}">{{ $v }}</span></td>
                      @elseif($p)
                        <td>{!! $p !!}</td>
                      @else
                        <td class="{{ ($numCols[$i] ?? false) ? 'n' : '' }} {{ ($v === '' || $v === null || $v === 0 || $v === 0.0) ? 'rp-dim' : '' }}">{{ ($v === '' || $v === null) ? '—' : $fmt($v, $cols[$i]) }}</td>
                      @endif
                    @endforeach
                  </tr>
                @endforeach
                @if($grouped && $set->count() > 1)
                  @php $st = $sumOf($set); @endphp
                  <tr class="rp-s">@foreach($cols as $i => $c)@if($i === 0) @continue @endif<td class="{{ isset($st[$i]) ? 'n' : '' }}">{{ $i === 1 ? 'Subtotal' : (isset($st[$i]) ? $fmt($st[$i], $c) : '') }}</td>@endforeach</tr>
                @endif
              @empty
                <tr><td colspan="{{ count($cols) }}" class="mz-empty">Nothing to show for these filters.</td></tr>
              @endforelse
            </tbody>
            @if($totals && $rows->count() > 1)
              <tfoot><tr>@foreach($cols as $i => $c)@if($grouped && $i === 0) @continue @endif<td class="{{ isset($totals[$i]) ? 'n' : '' }}">{{ $loop->first ? 'Grand total' : (isset($totals[$i]) ? $fmt($totals[$i], $c) : '') }}</td>@endforeach</tr></tfoot>
            @endif
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
<script>
(function () {
  var cols = @json($cols), rows = @json($rows->values()), name = @json($types[$type]);
  var b = document.getElementById('wrExport'); if (!b) return;
  b.addEventListener('click', function () {
    if (!window.XLSX) { alert('The Excel library could not load.'); return; }
    var ws = XLSX.utils.aoa_to_sheet([cols].concat(rows));
    ws['!cols'] = cols.map(function (c) { return { wch: Math.max(10, c.length + 2) }; });
    var wb = XLSX.utils.book_new(); XLSX.utils.book_append_sheet(wb, ws, name.substring(0, 31));
    XLSX.writeFile(wb, 'WMS ' + name + ' ' + new Date().toISOString().slice(0, 10) + '.xlsx');
  });
})();
</script>
@endsection
