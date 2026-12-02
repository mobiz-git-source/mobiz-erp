@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
{{-- (2026-11-25) Consolidated balance sheet: inter-company fund-transfer accounts eliminated --}}
@php
  $m = function ($v) use ($dec) { $v = (float) $v; if (abs($v) < 0.5 / (10 ** $dec)) return '–'; $s = number_format(abs($v), $dec); return $v < 0 ? '<span class="neg">(' . $s . ')</span>' : $s; };
  $sum = fn ($v) => array_sum((array) $v);
  $kinds = ['asset' => 'Total assets', 'liability' => 'Total liabilities', 'equity' => 'Total equity'];
  $kt = []; $ke = [];
  foreach ($sections as $s) { $ke[$s['kind']] = ($ke[$s['kind']] ?? 0) + $s['e']; foreach ($cos as $sid => $c) $kt[$s['kind']][$sid] = ($kt[$s['kind']][$sid] ?? 0) + ($s['v'][$sid] ?? 0); }
  $grp = fn ($kind) => $sum($kt[$kind] ?? []) + ($ke[$kind] ?? 0);
  $diff = $grp('asset') - $grp('liability') - $grp('equity');
@endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero"><div><h1>Consolidated balance sheet</h1><p>{{ $g->name }} · as of {{ sys_date($to) }} · {{ $cos->count() }} companies</p></div></div>
      @include('group.nav')
      @include('group.reports._kit')
      <div class="mz-card" style="overflow:hidden">
        <form class="gr-bar" method="GET">
          <label class="wl-sub" style="margin:0">As of</label><input type="date" name="date" class="fc" value="{{ $to }}">
          <button class="mz-btn primary" style="height:34px">Show</button>
          <span>@if(abs($diff) < 0.01)<span class="gr-ok">✓ Balanced</span>@else<span class="gr-bad">Out of balance by {{ number_format($diff, $dec) }}</span>@endif</span>
          <span style="margin-left:auto"></span>
          <button type="button" class="mz-btn" onclick="grAll(true)">Expand</button>
          <button type="button" class="mz-btn" onclick="grAll(false)">Collapse</button>
          <button type="button" class="mz-btn" onclick="grExport('grT', 'Consolidated balance sheet {{ $to }}')"><i class="mdi mdi-file-excel"></i> Excel</button>
        </form>
        <div class="mz-scroll"><table class="gr-t" id="grT">
          <thead><tr><th>Line</th>@foreach($cos as $c)<th>{{ $c->name }}</th>@endforeach<th class="elim">Eliminations</th><th class="grp">Group total</th></tr></thead>
          <tbody>
          @php $prevKind = null; @endphp
          @foreach($sections as $key => $s)
            @if($prevKind && $prevKind !== $s['kind'])
              <tr class="tot"><td>{{ $kinds[$prevKind] ?? $prevKind }}</td>@foreach($cos as $sid => $c)<td>{!! $m($kt[$prevKind][$sid] ?? 0) !!}</td>@endforeach<td class="elim">{!! $m($ke[$prevKind] ?? 0) !!}</td><td class="grp">{!! $m($grp($prevKind)) !!}</td></tr>
            @endif
            @php $prevKind = $s['kind']; $se = $s['e']; @endphp
            <tr class="sec" data-k="{{ $key }}"><td>{{ $s['label'] }}</td>@foreach($cos as $sid => $c)<td>{!! $m($s['v'][$sid] ?? 0) !!}</td>@endforeach<td class="elim">{!! $m($se) !!}</td><td class="grp">{!! $m($sum($s['v']) + $se) !!}</td></tr>
            @foreach($s['lines'] as $l)
              @php $le = $l['e'] ?? 0; @endphp
              <tr class="ln {{ !empty($l['ic']) ? 'ic' : '' }}" data-p="{{ $key }}"><td>{{ $l['label'] }} <span class="why" title="{{ implode("\n", array_unique($l['accounts'])) }}">ⓘ</span></td>@foreach($cos as $sid => $c)<td>{!! $m($l['v'][$sid] ?? 0) !!}</td>@endforeach<td class="elim">{!! $m($le) !!}</td><td class="grp">{!! $m($sum($l['v']) + $le) !!}</td></tr>
            @endforeach
          @endforeach
          @if($prevKind)
            <tr class="tot"><td>{{ $kinds[$prevKind] ?? $prevKind }}</td>@foreach($cos as $sid => $c)<td>{!! $m($kt[$prevKind][$sid] ?? 0) !!}</td>@endforeach<td class="elim">{!! $m($ke[$prevKind] ?? 0) !!}</td><td class="grp">{!! $m($grp($prevKind)) !!}</td></tr>
          @endif
          <tr class="tot big"><td>Liabilities and equity</td>@foreach($cos as $sid => $c)<td>{!! $m(($kt['liability'][$sid] ?? 0) + ($kt['equity'][$sid] ?? 0)) !!}</td>@endforeach<td class="elim">{!! $m(($ke['liability'] ?? 0) + ($ke['equity'] ?? 0)) !!}</td><td class="grp">{!! $m($grp('liability') + $grp('equity')) !!}</td></tr>
          </tbody>
        </table></div>
        <div class="gr-note">Inter-company current accounts are the fund-transfer accounts set up in Group setup; they are shown net under current assets and taken out in Eliminations, so the group total holds only what is owed by or to outsiders. If the eliminations do not bring them to zero, check <a href="{{ route('group.balances', ['date' => $to]) }}">Inter-company balances</a>. Amounts the companies owe each other for goods and services (the customers and suppliers named in <a href="{{ route('group.reports.ic-trade') }}">Inter-company trade</a>) are taken out of receivables and payables. Profit up to the date (all income and expense accounts) is shown in equity.</div>
      </div>
    </div>
  </div>
</div>
@endsection
