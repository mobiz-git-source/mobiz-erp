@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
{{-- (2026-11-25) Consolidated profit & loss: each company's own classification, lines merged by group line --}}
@php
  $m = function ($v) use ($dec) { $v = (float) $v; if (abs($v) < 0.5 / (10 ** $dec)) return '–'; $s = number_format(abs($v), $dec); return $v < 0 ? '<span class="neg">(' . $s . ')</span>' : $s; };
  $sum = fn ($v) => array_sum((array) $v);
@endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero"><div><h1>Consolidated profit &amp; loss</h1><p>{{ $g->name }} · {{ sys_date($from) }} to {{ sys_date($to) }} · {{ $cos->count() }} companies</p></div></div>
      @include('group.nav')
      @include('group.reports._kit')
      <div class="mz-card" style="overflow:hidden">
        <form class="gr-bar" method="GET">
          <label class="wl-sub" style="margin:0">From</label><input type="date" name="from" class="fc" value="{{ $from }}">
          <label class="wl-sub" style="margin:0">To</label><input type="date" name="to" class="fc" value="{{ $to }}">
          <button class="mz-btn primary" style="height:34px">Show</button>
          <span style="margin-left:auto"></span>
          <button type="button" class="mz-btn" onclick="grAll(true)">Expand</button>
          <button type="button" class="mz-btn" onclick="grAll(false)">Collapse</button>
          <button type="button" class="mz-btn" onclick="grExport('grT', 'Consolidated P&L {{ $from }} to {{ $to }}')"><i class="mdi mdi-file-excel"></i> Excel</button>
        </form>
        <div class="mz-scroll"><table class="gr-t" id="grT">
          <thead><tr><th>Line</th>@foreach($cos as $c)<th>{{ $c->name }}</th>@endforeach<th class="elim">Eliminations</th><th class="grp">Group total</th></tr></thead>
          <tbody>
          @foreach($rows as $i => $r)
            @if($r['type'] === 'stage')
              <tr class="sec" data-k="s{{ $i }}"><td>{{ $r['label'] }}</td>@foreach($cos as $sid => $c)<td>{!! $m($r['v'][$sid] ?? 0) !!}</td>@endforeach<td class="elim">{!! $m($r['e']) !!}</td><td class="grp">{!! $m($sum($r['v']) + $r['e']) !!}</td></tr>
              @foreach($r['lines'] as $l)
                <tr class="ln {{ !empty($l['ic']) ? 'ic' : '' }}" data-p="s{{ $i }}"><td>{{ $l['label'] }} <span class="why" title="{{ implode("\n", array_unique($l['accounts'])) }}">ⓘ</span></td>@foreach($cos as $sid => $c)<td>{!! $m($l['v'][$sid] ?? 0) !!}</td>@endforeach<td class="elim">{!! $m($l['e'] ?? 0) !!}</td><td class="grp">{!! $m($sum($l['v']) + ($l['e'] ?? 0)) !!}</td></tr>
              @endforeach
            @else
              <tr class="tot {{ $loop->last ? 'big' : '' }}"><td>{{ $r['label'] }}</td>@foreach($cos as $sid => $c)<td>{!! $m($r['v'][$sid] ?? 0) !!}</td>@endforeach<td class="elim">{!! $m($r['e']) !!}</td><td class="grp">{!! $m($sum($r['v']) + $r['e']) !!}</td></tr>
            @endif
          @endforeach
          </tbody>
        </table></div>
        <div class="gr-note">Each company's accounts are placed in the same sections as its own Profit &amp; Loss. Lines with the same name (or the same group line in <a href="{{ route('group.reports.mapping') }}">Chart mapping</a>) are added together. @if($hasIcParties) Sales between the group's companies (the customers and suppliers named in <a href="{{ route('group.reports.ic-trade') }}">Inter-company trade</a>) are taken out of revenue and, by the same amount, of cost of sales. @else To take out sales between the group's companies, name each company's customer and supplier in <a href="{{ route('group.reports.ic-trade') }}">Inter-company trade</a>. @endif Hover ⓘ to see which accounts make a line.</div>
      </div>
    </div>
  </div>
</div>
@endsection
