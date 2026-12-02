@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php
  $dec = $currencyDecimals ?? 2;
  $pending = $rows->where('status', 1);
  $qs = ['from' => $from, 'to' => $to, 'mode' => $mode, 'status' => $st];
  $chip = fn ($k, $v) => url()->current() . '?' . http_build_query(array_merge($qs, [$k => $v]));
@endphp
<style>
  .cr-bar { display:flex; gap:8px; align-items:center; flex-wrap:wrap; padding:10px 14px; border-bottom:1px solid var(--line); }
  .cr-bar input[type=text] { height:34px; flex:1 1 240px; max-width:340px; border:1px solid #e3e7ef; border-radius:9px; padding:0 11px; font-size:.82rem; outline:none; }
  .cr-bar input[type=date] { height:32px; border:1px solid #e3e7ef; border-radius:8px; padding:0 8px; font-size:.8rem; }
  .cr-chip { height:30px; display:inline-flex; align-items:center; padding:0 12px; border-radius:999px; border:1px solid #e3e7ef; background:#fff; font-size:.76rem; font-weight:600; color:#475569 !important; text-decoration:none !important; }
  .cr-chip.on { background:var(--accent); border-color:var(--accent); color:#fff !important; }
  .cr-sep { width:1px; height:22px; background:var(--line); }
  .cr-bar .cnt { margin-left:auto; font-size:.76rem; color:var(--muted); }
  .cr-party { white-space:normal !important; max-width:280px; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Cheque collection report</h1><p>{{ sys_date($from) }} – {{ sys_date($to) }}</p></div>
        <div class="mz-right">@include('partials.back-link', ['url' => url('group-cheque-collection')])</div>
      </div>
      @if($message = Session::get('error'))<div class="mz-alert err">{{ $message }}</div>@endif

      <div class="mz-kpis">
        <div class="mz-kpi"><span>Receipts</span><b>{{ $rows->count() }}</b></div>
        <div class="mz-kpi"><span>Total amount</span><b>{{ number_format($rows->sum('amount'), $dec) }}</b></div>
        @if($pending->count())<div class="mz-kpi amber"><span>To allocate ({{ $pending->count() }})</span><b>{{ number_format($pending->sum('amount'), $dec) }}</b></div>@endif
      </div>

      <div class="mz-card" style="overflow:hidden">
        <form method="get" class="cr-bar">
          <input type="hidden" name="mode" value="{{ $mode }}"><input type="hidden" name="status" value="{{ $st }}">
          <input type="date" name="from" value="{{ $from }}"> <span class="mz-note">to</span> <input type="date" name="to" value="{{ $to }}">
          <button class="mz-btn">Apply</button>
          <span class="cr-sep"></span>
          <a class="cr-chip {{ $mode === 'cheque' ? 'on' : '' }}" href="{{ $chip('mode', 'cheque') }}">Cheques</a>
          <a class="cr-chip {{ $mode === 'all' ? 'on' : '' }}" href="{{ $chip('mode', 'all') }}">All modes</a>
          <span class="cr-sep"></span>
          <a class="cr-chip {{ $st === '' ? 'on' : '' }}" href="{{ $chip('status', '') }}">Active</a>
          <a class="cr-chip {{ $st === '1' ? 'on' : '' }}" href="{{ $chip('status', '1') }}">To allocate</a>
          <a class="cr-chip {{ $st === '2' ? 'on' : '' }}" href="{{ $chip('status', '2') }}">Complete</a>
        </form>
        <div class="cr-bar"><input type="text" id="crQ" placeholder="Search receipt, customer, bank, cheque no or amount…" autocomplete="off"><span class="cnt" id="crCnt">{{ $rows->count() }} receipts</span></div>
        <div class="mz-scroll">
          <table class="mz-tbl" id="value-table">
            <thead><tr><th>Date</th><th>Receipt</th><th>From</th>@if($mode !== 'cheque')<th>Mode</th>@endif<th>Bank</th><th>Cheque no</th><th>Cheque date</th><th class="n">Amount</th><th>Status</th><th></th></tr></thead>
            <tbody id="crBody">
              @forelse($rows as $r)
                <tr>
                  <td>{{ $r->date ? sys_date($r->date) : '' }}</td>
                  <td><a href="{{ $r->url }}"><b>{{ $r->no }}</b></a></td>
                  <td class="cr-party"><b>{{ $r->party }}</b> <span class="mz-note">{{ $r->type }}</span></td>
                  @if($mode !== 'cheque')<td>{{ $r->mode }}</td>@endif
                  <td>{{ $r->bank }}</td>
                  <td>{{ $r->cheque }}</td>
                  <td>{{ $r->cheque_date ? sys_date($r->cheque_date) : '' }}</td>
                  <td class="n">{{ number_format($r->amount, $dec) }}</td>
                  <td>{!! $r->status === 2 ? '<span class="mz-note" style="color:#059669">Complete</span>' : '<span class="mz-note" style="color:#b45309">To allocate</span>' !!}</td>
                  <td class="n"><a class="mz-btn" href="{{ $r->url }}">{{ $r->status === 2 ? 'View' : 'Allocate' }}</a></td>
                </tr>
              @empty
                <tr><td colspan="10" class="mz-empty">No receipts in this period.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
@section('script')
<script>
(function () {
  var q = document.getElementById('crQ'), cnt = document.getElementById('crCnt');
  var rows = Array.prototype.slice.call(document.querySelectorAll('#crBody tr')).filter(function (tr) { return !tr.querySelector('.mz-empty'); });
  q.addEventListener('input', function () {
    var v = this.value.trim().toLowerCase(), n = v.replace(/,/g, ''), shown = 0;
    rows.forEach(function (tr) {
      var t = tr.textContent.toLowerCase(), ok = !v || t.indexOf(v) !== -1 || t.replace(/,/g, '').indexOf(n) !== -1;
      tr.style.display = ok ? '' : 'none'; if (ok) shown++;
    });
    cnt.textContent = shown + ' receipts';
  });
})();
</script>
@endsection
