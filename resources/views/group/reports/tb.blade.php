@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
{{-- (2026-11-25) Consolidated trial balance: net balance per group line and company, inter-company eliminated --}}
@php
  $m = function ($v) use ($dec) { $v = (float) $v; if (abs($v) < 0.5 / (10 ** $dec)) return '–'; return number_format($v, $dec); };
  $dr = fn ($v) => $v > 0 ? $v : 0; $cr = fn ($v) => $v < 0 ? -$v : 0;
  $secs = collect($rows)->groupBy('sec');
  $tot = []; $gd = 0; $gc = 0;
@endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero"><div><h1>Consolidated trial balance</h1><p>{{ $g->name }} · as of {{ sys_date($to) }} · balances shown as debit (+) / credit (−) per company</p></div></div>
      @include('group.nav')
      @include('group.reports._kit')
      <div class="mz-card" style="overflow:hidden">
        <form class="gr-bar" method="GET">
          <label class="wl-sub" style="margin:0">As of</label><input type="date" name="date" class="fc" value="{{ $to }}">
          <button class="mz-btn primary" style="height:34px">Show</button>
          <span style="margin-left:auto"></span>
          <button type="button" class="mz-btn" onclick="grAll(true)">Expand</button>
          <button type="button" class="mz-btn" onclick="grAll(false)">Collapse</button>
          <button type="button" class="mz-btn" onclick="grExport('grT', 'Consolidated trial balance {{ $to }}')"><i class="mdi mdi-file-excel"></i> Excel</button>
        </form>
        <div class="mz-scroll"><table class="gr-t" id="grT">
          <thead><tr><th>Line</th>@foreach($cos as $c)<th>{{ $c->name }}</th>@endforeach<th class="elim">Eliminations</th><th class="grp">Group debit</th><th class="grp">Group credit</th></tr></thead>
          <tbody>
          @foreach($secs as $sec => $list)
            @php
              $sv = []; foreach ($list as $r) foreach ($r['v'] as $sid => $v) $sv[$sid] = ($sv[$sid] ?? 0) + $v;
              $isIc = $list->first()['ic'];
              $sg = $isIc ? 0 : array_sum($sv);
            @endphp
            <tr class="sec" data-k="t{{ $loop->index }}"><td>{{ $sec }}</td>@foreach($cos as $sid => $c)<td>{!! $m($sv[$sid] ?? 0) !!}</td>@endforeach<td class="elim">{!! $m($isIc ? -array_sum($sv) : 0) !!}</td><td class="grp">{!! $m($dr($sg)) !!}</td><td class="grp">{!! $m($cr($sg)) !!}</td></tr>
            @foreach($list as $r)
              @php
                $g1 = $r['ic'] ? 0 : array_sum($r['v']);
                $gd += $dr($g1); $gc += $cr($g1);
                foreach ($r['v'] as $sid => $v) { $tot[$sid]['d'] = ($tot[$sid]['d'] ?? 0) + $dr($v); $tot[$sid]['c'] = ($tot[$sid]['c'] ?? 0) + $cr($v); }
              @endphp
              <tr class="ln {{ $r['ic'] ? 'ic' : '' }}" data-p="t{{ $loop->parent->index }}"><td>{{ $r['label'] }}</td>@foreach($cos as $sid => $c)<td>{!! $m($r['v'][$sid] ?? 0) !!}</td>@endforeach<td class="elim">{!! $m($r['ic'] ? -array_sum($r['v']) : 0) !!}</td><td class="grp">{!! $m($dr($g1)) !!}</td><td class="grp">{!! $m($cr($g1)) !!}</td></tr>
            @endforeach
          @endforeach
          <tr class="tot"><td>Total debits</td>@foreach($cos as $sid => $c)<td>{!! $m($tot[$sid]['d'] ?? 0) !!}</td>@endforeach<td class="elim"></td><td class="grp">{!! $m($gd) !!}</td><td class="grp"></td></tr>
          <tr class="tot"><td>Total credits</td>@foreach($cos as $sid => $c)<td>{!! $m($tot[$sid]['c'] ?? 0) !!}</td>@endforeach<td class="elim"></td><td class="grp"></td><td class="grp">{!! $m($gc) !!}</td></tr>
          <tr class="tot big"><td>Difference</td>@foreach($cos as $sid => $c)<td>{!! $m(($tot[$sid]['d'] ?? 0) - ($tot[$sid]['c'] ?? 0)) !!}</td>@endforeach<td class="elim"></td><td class="grp" colspan="2" style="text-align:center">{!! $m($gd - $gc) !!}</td></tr>
          </tbody>
        </table></div>
        <div class="gr-note">Company debit / credit totals are counted line by line, so they include lines that net out inside a group line. Inter-company fund-transfer accounts are eliminated; a non-zero group difference after elimination means the two companies' books do not agree (see Inter-company balances).</div>
      </div>
    </div>
  </div>
</div>
@endsection
