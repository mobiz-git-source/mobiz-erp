@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
{{-- (2026-11-25) Consolidated cash flow: each company's cash flow (same method as its own), lines merged by group line --}}
@php
  $m = function ($v) use ($dec) { $v = (float) $v; if (abs($v) < 0.5 / (10 ** $dec)) return '–'; $s = number_format(abs($v), $dec); return $v < 0 ? '<span class="neg">(' . $s . ')</span>' : $s; };
  $net = fn ($l, $sid) => ($l['in'][$sid] ?? 0) + ($l['out'][$sid] ?? 0);
  $all = []; foreach ($sec as $s => $ls) foreach ($ls as $l) foreach ($cos as $sid => $c) $all[$sid] = ($all[$sid] ?? 0) + $net($l, $sid);
@endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero"><div><h1>Consolidated cash flow</h1><p>{{ $g->name }} · {{ sys_date($from) }} to {{ sys_date($to) }} · net cash per line (in − out)</p></div></div>
      @include('group.nav')
      @include('group.reports._kit')
      @foreach($problems as $e)<div class="mz-alert warn">{{ $e }}</div>@endforeach
      <div class="mz-card" style="overflow:hidden">
        <form class="gr-bar" method="GET">
          <label class="wl-sub" style="margin:0">From</label><input type="date" name="from" class="fc" value="{{ $from }}">
          <label class="wl-sub" style="margin:0">To</label><input type="date" name="to" class="fc" value="{{ $to }}">
          <button class="mz-btn primary" style="height:34px">Show</button>
          <span style="margin-left:auto"></span>
          <button type="button" class="mz-btn" onclick="grAll(true)">Expand</button>
          <button type="button" class="mz-btn" onclick="grAll(false)">Collapse</button>
          <button type="button" class="mz-btn" onclick="grExport('grT', 'Consolidated cash flow {{ $from }} to {{ $to }}')"><i class="mdi mdi-file-excel"></i> Excel</button>
        </form>
        <div class="mz-scroll"><table class="gr-t" id="grT">
          <thead><tr><th>Line</th>@foreach($cos as $c)<th>{{ $c->name }}</th>@endforeach<th class="grp">Group total</th></tr></thead>
          <tbody>
          <tr class="tot"><td>Cash and bank at the start</td>@foreach($cos as $sid => $c)<td>{!! $m($open[$sid] ?? 0) !!}</td>@endforeach<td class="grp">{!! $m(array_sum($open)) !!}</td></tr>
          @foreach($sec as $s => $ls)
            @continue(!$ls)
            @php $sv = []; foreach ($ls as $l) foreach ($cos as $sid => $c) $sv[$sid] = ($sv[$sid] ?? 0) + $net($l, $sid); @endphp
            <tr class="sec" data-k="c{{ $loop->index }}"><td>{{ $s === 'Operating' || $s === 'Investing' || $s === 'Financing' ? $s . ' activities' : $s }}</td>@foreach($cos as $sid => $c)<td>{!! $m($sv[$sid] ?? 0) !!}</td>@endforeach<td class="grp">{!! $m(array_sum($sv)) !!}</td></tr>
            @foreach($ls as $l)
              <tr class="ln {{ $s === 'Inter-company funding' ? 'ic' : '' }}" data-p="c{{ $loop->parent->index }}"><td>{{ $l['label'] }}</td>@foreach($cos as $sid => $c)<td title="in {{ number_format($l['in'][$sid] ?? 0, $dec) }} · out {{ number_format(-($l['out'][$sid] ?? 0), $dec) }}">{!! $m($net($l, $sid)) !!}</td>@endforeach<td class="grp">{!! $m(array_sum(array_map(fn ($sid) => $net($l, $sid), $cos->keys()->all()))) !!}</td></tr>
            @endforeach
          @endforeach
          <tr class="tot"><td>Net change in cash</td>@foreach($cos as $sid => $c)<td>{!! $m($all[$sid] ?? 0) !!}</td>@endforeach<td class="grp">{!! $m(array_sum($all)) !!}</td></tr>
          <tr class="tot big"><td>Cash and bank at the end</td>@foreach($cos as $sid => $c)<td>{!! $m($close[$sid] ?? 0) !!}</td>@endforeach<td class="grp">{!! $m(array_sum($close)) !!}</td></tr>
          </tbody>
        </table></div>
        <div class="gr-note">Each company's cash flow is worked out as in its own Cash flow statement, from the journals that touch cash and bank accounts. Fund transfers between the group's companies are shown as Inter-company funding; for the group they add up to zero. Hover an amount for its cash in and cash out.</div>
      </div>
    </div>
  </div>
</div>
@endsection
