@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
{{-- (2026-11-25) Chart mapping: which group line each company account is reported on. Same line = added together. --}}
@php $usedN = collect($rows)->where('used', true)->count(); @endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero"><div><h1>Chart mapping</h1><p>The companies keep their own charts of accounts. Here you choose the line each account is reported on in the consolidated reports.</p></div></div>
      @include('group.nav')
      @include('group.reports._kit')
      @if(!$ready)<div class="mz-alert warn">The mapping table is not there yet: run <b>group_company_v4.sql</b>. Until then every account is reported under its own name.</div>@endif
      <form method="POST" action="{{ route('group.reports.mapping.save') }}" id="mpForm" class="mz-card" style="overflow:hidden">
        @csrf
        <div class="gr-bar">
          <input type="search" id="mpQ" class="fc" placeholder="Search account, line, company…" style="min-width:260px">
          <select id="mpCo" class="fc"><option value="">All companies</option>@foreach($cos as $sid => $c)<option value="{{ $sid }}">{{ $c->name }}</option>@endforeach</select>
          <select id="mpSt" class="fc"><option value="">P&amp;L and balance sheet</option><option value="pl">P&amp;L only</option><option value="bs">Balance sheet only</option></select>
          <label class="wl-sub" style="margin:0;display:flex;gap:6px;align-items:center"><input type="checkbox" id="mpUsed" checked> only accounts with entries ({{ $usedN }})</label>
          <label class="wl-sub" style="margin:0;display:flex;gap:6px;align-items:center"><input type="checkbox" id="mpMapped"> only mapped</label>
          <span class="wl-sub" id="mpN"></span>
          <button type="submit" class="mz-btn primary" style="margin-left:auto;height:34px" {{ $ready ? '' : 'disabled' }}><i class="mdi mdi-content-save"></i> Save changes <span id="mpCh"></span></button>
        </div>
        <datalist id="mpLines">@foreach($lines as $l)<option value="{{ $l }}">@endforeach</datalist>
        <div class="mz-scroll" style="max-height:70vh"><table class="gr-t" id="mpT">
          <thead><tr><th>Account</th><th style="text-align:left">Company</th><th style="text-align:left">Section</th><th style="text-align:left;min-width:280px">Reported on group line</th></tr></thead>
          <tbody>
          @foreach($rows as $r)
            <tr data-co="{{ $r['sid'] }}" data-st="{{ $r['st'] }}" data-used="{{ $r['used'] ? 1 : 0 }}" data-mapped="{{ $r['line'] !== '' ? 1 : 0 }}">
              <td>{{ $r['name'] }} <span class="wl-sub">{{ $r['code'] }}</span></td>
              <td style="text-align:left">{{ $r['company'] }}</td>
              <td style="text-align:left" class="wl-sub">{{ $r['st'] === 'pl' ? 'P&L' : 'BS' }} · {{ $r['section'] }}</td>
              <td style="text-align:left"><input class="fc mp-in" list="mpLines" name="line[{{ $r['sid'] }}_{{ $r['id'] }}]" value="{{ $r['line'] }}" data-orig="{{ $r['line'] }}" placeholder="{{ $r['name'] }}" maxlength="150" style="width:100%;height:30px" disabled></td>
            </tr>
          @endforeach
          </tbody>
        </table></div>
        <div class="gr-note">Leave a line empty to report the account under its own name. Accounts with the same line — in any company — are added together, so map e.g. "Salaries" in one company and "Staff salaries" in the other to the same line. The section (Revenue, Current assets…) always follows the company's own classification. Inter-company fund-transfer accounts are not listed: they are eliminated.</div>
      </form>
    </div>
  </div>
</div>
<script>
(function () {
  var rows = Array.prototype.slice.call(document.querySelectorAll('#mpT tbody tr'));
  var q = document.getElementById('mpQ'), co = document.getElementById('mpCo'), st = document.getElementById('mpSt'), used = document.getElementById('mpUsed'), mapped = document.getElementById('mpMapped');
  function run() {
    var t = q.value.toLowerCase(), n = 0;
    rows.forEach(function (r) {
      var inp = r.querySelector('.mp-in');
      var ok = (!t || (r.textContent + ' ' + inp.value).toLowerCase().indexOf(t) > -1) && (!co.value || r.dataset.co === co.value) && (!st.value || r.dataset.st === st.value)
        && (!used.checked || r.dataset.used === '1') && (!mapped.checked || r.dataset.mapped === '1');
      r.style.display = ok ? '' : 'none'; if (ok) n++;
    });
    document.getElementById('mpN').textContent = n + ' of ' + rows.length;
  }
  function changes() {
    var c = 0;
    document.querySelectorAll('.mp-in').forEach(function (i) { if (i.value.trim() !== i.dataset.orig) c++; });
    document.getElementById('mpCh').textContent = c ? '(' + c + ')' : '';
  }
  // inputs start disabled so only changed ones are posted (keeps the request small with large charts)
  document.querySelectorAll('.mp-in').forEach(function (i) { i.disabled = false; i.addEventListener('input', changes); });
  document.getElementById('mpForm').addEventListener('submit', function () {
    document.querySelectorAll('.mp-in').forEach(function (i) { if (i.value.trim() === i.dataset.orig) i.disabled = true; });
  });
  [q, co, st, used, mapped].forEach(function (e) { e.addEventListener(e.tagName === 'INPUT' && e.type === 'search' ? 'input' : 'change', run); });
  run();
})();
</script>
@endsection
