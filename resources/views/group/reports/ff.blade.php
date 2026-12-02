@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
{{-- (2026-11-25) Group fund flow: where the funds are (banks), how the group allocated them, and their sources and uses --}}
@php
  $m = function ($v) use ($dec) { $v = (float) $v; if (abs($v) < 0.5 / (10 ** $dec)) return '–'; $s = number_format(abs($v), $dec); return $v < 0 ? '<span class="neg">(' . $s . ')</span>' : $s; };
  $byCo = $banks->groupBy('store_id');
  $suKeys = ['Operating' => 'Operations', 'Investing' => 'Investments (assets)', 'Financing' => 'Financing (capital, loans)', 'Inter-company' => 'Funds from / to group companies', 'Other' => 'Cash entries without a journal group'];
  $aKeys = ['allocated' => 'Allocated by the group', 'returned' => 'Returned to the group', 'realloc_in' => 'Re-allocated in', 'realloc_out' => 'Re-allocated out'];
@endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero"><div><h1>Group fund flow</h1><p>{{ $g->name }} · {{ sys_date($from) }} to {{ sys_date($to) }} · in the company currency</p></div></div>
      @include('group.nav')
      @include('group.reports._kit')
      @foreach($problems as $e)<div class="mz-alert warn">{{ $e }}</div>@endforeach
      <div class="mz-card" style="overflow:hidden;margin-bottom:14px">
        <form class="gr-bar" method="GET">
          <label class="wl-sub" style="margin:0">From</label><input type="date" name="from" class="fc" value="{{ $from }}">
          <label class="wl-sub" style="margin:0">To</label><input type="date" name="to" class="fc" value="{{ $to }}">
          <button class="mz-btn primary" style="height:34px">Show</button>
          <span style="margin-left:auto"></span>
          <button type="button" class="mz-btn" onclick="grExportAll()"><i class="mdi mdi-file-excel"></i> Excel</button>
        </form>
        <div class="mz-card-h" style="padding:10px 12px;font-weight:800">1 · Where the funds are</div>
        <div class="mz-scroll"><table class="gr-t" id="grT1" data-name="Fund position">
          <thead><tr><th>Bank</th><th>Currency</th><th>At the start</th><th>Movement</th><th class="grp">At the end</th></tr></thead>
          <tbody>
          @foreach($cos as $sid => $c)
            @php $bs = $byCo[$sid] ?? collect(); $o = $bs->sum('open'); $cl = $bs->sum('close'); @endphp
            <tr class="sec" data-k="b{{ $sid }}"><td>{{ $c->name }}</td><td></td><td>{!! $m($o) !!}</td><td>{!! $m($cl - $o) !!}</td><td class="grp">{!! $m($cl) !!}</td></tr>
            @forelse($bs as $b)
              <tr class="ln" data-p="b{{ $sid }}"><td>{{ $b->bank_name }} <span class="wl-sub">{{ $b->account_no }}</span></td><td>{{ $b->currency }}</td><td>{!! $m($b->open) !!}</td><td>{!! $m($b->close - $b->open) !!}</td><td class="grp">{!! $m($b->close) !!}</td></tr>
            @empty
              <tr class="ln" data-p="b{{ $sid }}"><td class="wl-sub">No bank accounts</td><td></td><td></td><td></td><td class="grp"></td></tr>
            @endforelse
          @endforeach
          <tr class="tot big"><td>Group</td><td></td><td>{!! $m($banks->sum('open')) !!}</td><td>{!! $m($banks->sum('close') - $banks->sum('open')) !!}</td><td class="grp">{!! $m($banks->sum('close')) !!}</td></tr>
          </tbody>
        </table></div>
        <div class="gr-note">Bank balances are from each bank's ledger account, in the company currency (foreign-currency banks at their booked value).</div>
      </div>

      <div class="mz-card" style="overflow:hidden;margin-bottom:14px">
        <div class="mz-card-h" style="padding:10px 12px;font-weight:800">2 · How the group allocated funds (posted fund transfers)</div>
        <div class="mz-scroll"><table class="gr-t" id="grT2" data-name="Allocation">
          <thead><tr><th>In the period</th>@foreach($alloc as $sid => $a)<th>{{ $cos[$sid]->name }}</th>@endforeach<th class="grp">Total</th></tr></thead>
          <tbody>
          @foreach($aKeys as $k => $label)
            <tr class="ln"><td>{{ $label }}</td>@foreach($alloc as $sid => $a)<td>{!! $m($a[$k]) !!}</td>@endforeach<td class="grp">{!! $m(collect($alloc)->sum($k)) !!}</td></tr>
          @endforeach
          <tr class="tot"><td>Net funds received in the period</td>@foreach($alloc as $sid => $a)<td>{!! $m($a['net_period']) !!}</td>@endforeach<td class="grp">{!! $m(collect($alloc)->sum('net_period')) !!}</td></tr>
          <tr class="tot big"><td>Owed to the group at {{ sys_date($to) }}</td>@foreach($alloc as $sid => $a)<td>{!! $m($icBal[$g->id . '_' . $sid] ?? 0) !!}</td>@endforeach<td class="grp">{!! $m(collect($alloc)->keys()->sum(fn ($sid) => $icBal[$g->id . '_' . $sid] ?? 0)) !!}</td></tr>
          @if(!$alloc)<tr><td colspan="2" class="mz-empty">No member companies yet.</td></tr>@endif
          </tbody>
        </table></div>
        <div class="gr-note">Re-allocations move funds between members. "Owed to the group" is the balance of the group's inter-company account with each member, from the group's books (see <a href="{{ route('group.balances', ['date' => $to]) }}">Inter-company balances</a>).</div>
      </div>

      <div class="mz-card" style="overflow:hidden">
        <div class="mz-card-h" style="padding:10px 12px;font-weight:800">3 · Sources and uses of funds</div>
        <div class="mz-scroll"><table class="gr-t" id="grT3" data-name="Sources and uses">
          <thead><tr><th>Net cash from</th>@foreach($cos as $c)<th>{{ $c->name }}</th>@endforeach<th class="grp">Group</th></tr></thead>
          <tbody>
          <tr class="tot"><td>Cash and bank at the start</td>@foreach($cos as $sid => $c)<td>{!! $m($su[$sid]['open'] ?? 0) !!}</td>@endforeach<td class="grp">{!! $m(collect($su)->sum('open')) !!}</td></tr>
          @foreach($suKeys as $k => $label)
            <tr class="ln {{ $k === 'Inter-company' ? 'ic' : '' }}"><td>{{ $label }}</td>@foreach($cos as $sid => $c)<td>{!! $m($su[$sid][$k] ?? 0) !!}</td>@endforeach<td class="grp">{!! $m(collect($su)->sum($k)) !!}</td></tr>
          @endforeach
          <tr class="tot big"><td>Cash and bank at the end</td>@foreach($cos as $sid => $c)<td>{!! $m($su[$sid]['close'] ?? 0) !!}</td>@endforeach<td class="grp">{!! $m(collect($su)->sum('close')) !!}</td></tr>
          </tbody>
        </table></div>
        <div class="gr-note">A positive amount is a source of funds, a negative one (in brackets) a use. Details by account are in <a href="{{ route('group.reports.cf', ['from' => $from, 'to' => $to]) }}">Cash flow</a>.</div>
      </div>
    </div>
  </div>
</div>
<script>
  window.grExportAll = function () {
    try {
      var wb = XLSX.utils.book_new();
      ['grT1', 'grT2', 'grT3'].forEach(function (id) {
        var t = document.getElementById(id).cloneNode(true);
        XLSX.utils.book_append_sheet(wb, XLSX.utils.table_to_sheet(t, { raw: false }), document.getElementById(id).dataset.name);
      });
      XLSX.writeFile(wb, 'Group fund flow {{ $from }} to {{ $to }}.xlsx');
    } catch (e) { console.error(e); alert('Excel export failed: ' + e.message); }
  };
</script>
@endsection
