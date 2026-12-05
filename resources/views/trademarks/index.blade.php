@extends('layouts.layout')
@section('content')
{{-- (2026-12-05) Trademark portfolio: status filters, search, customer / country / class filters, renewal countdown,
     jobs per mark, CSV download. Filtering runs in the page (the whole portfolio is loaded). --}}
@include('partials.mz-style')
@include('trademarks._style')
@php
    $T = \App\Models\Trademark::class;
    $byStatus = $trademarks->groupBy(fn ($t) => $t->status ?: 'New')->map->count();
    $due90 = $trademarks->filter(fn ($t) => $t->renewal_days !== null && $t->renewal_days <= 90)->count();
    $noDate = $trademarks->filter(fn ($t) => !$t->renewal_date && $t->status !== 'Expired')->count();
    $customers = $trademarks->pluck('customer.name')->filter()->unique()->sort()->values();
    $countries = $trademarks->pluck('country.name')->filter()->unique()->sort()->values();
    $classes = $trademarks->pluck('classMaster.name')->filter()->unique()->sortBy(fn ($c) => sprintf('%05d', (int) $c) . $c)->values();
@endphp
<style>
  .tmi-chips { display:flex; flex-wrap:wrap; gap:8px; margin-bottom:10px; }
  .tmi-chip { display:inline-flex; align-items:center; gap:8px; height:36px; padding:0 14px; border-radius:11px; border:1px solid var(--line); background:#fff; font-size:.8rem; font-weight:600; color:#334155; cursor:pointer; }
  .tmi-chip b { font-size:.9rem; color:var(--ink); }
  .tmi-chip:hover { border-color:#c9cdf8; }
  .tmi-chip.on { border-color:#4f46e5; background:#eef0ff; color:#3730a3; box-shadow:0 0 0 3px rgba(79,70,229,.1); }
  .tmi-chip.warn b { color:#a86b0f; } .tmi-chip.bad b { color:#c2362f; }
  .tmi-chip i.dot { width:8px; height:8px; border-radius:50%; }
  .tmi-bar { display:flex; flex-wrap:wrap; gap:8px; align-items:center; padding:12px 14px; border-bottom:1px solid var(--line); }
  .tmi-bar select { height:32px; border:1px solid #e3e7ef; border-radius:9px; padding:0 9px; font-size:.8rem; background:#fff; max-width:200px; }
  .tmi-bar .mz-search { width:280px; }
  .tmi-bar .sp { flex:1; }
  .tmi-tbl .mk { display:flex; align-items:center; gap:11px; }
  .tmi-tbl .mk a { font-weight:700; color:var(--ink) !important; } .tmi-tbl .mk a:hover { color:#4f46e5 !important; }
  .tmi-tbl .sub { display:block; font-size:.7rem; color:var(--muted); }
  .tmi-tbl td.dt { white-space:nowrap; }
  .tmi-jobs { display:inline-flex; min-width:24px; height:22px; padding:0 7px; border-radius:7px; background:#eef0ff; color:#4338ca; font-weight:800; font-size:.72rem; align-items:center; justify-content:center; }
  .tmi-foot { padding:9px 14px; font-size:.76rem; color:var(--muted); }
  .tmi-empty { padding:40px 14px; text-align:center; color:var(--muted); }
  .tmi-empty i { font-size:40px; color:#c7cbe0; display:block; margin-bottom:6px; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div>
          <h1>Trademarks</h1>
          <p>Every client's marks, where each application stands and when it must be renewed</p>
        </div>
        <div class="mz-right">
          <a class="mz-hb" href="{{ url('trademark-renewals') }}"><i class="mdi mdi-calendar-refresh"></i> Renewals</a>
          <a class="mz-hb" href="{{ url('jobs-dashboard') }}"><i class="mdi mdi-view-dashboard-outline"></i> Dashboard</a>
          <a class="mz-hb" href="{{ route('trademarks.import') }}"><i class="mdi mdi-database-import-outline"></i> Import</a>
          <button type="button" class="mz-hb" id="tmCsv"><i class="mdi mdi-download"></i> CSV</button>
          <a class="mz-hb solid" href="{{ route('trademarks.create') }}"><i class="mdi mdi-plus"></i> New trademark</a>
        </div>
      </div>

      @if ($m = session('success'))<div class="mz-alert ok">{{ $m }}</div>@endif
      @if ($m = session('error'))<div class="mz-alert err">{{ $m }}</div>@endif
      @if ($m = session('info'))<div class="mz-alert info">{{ $m }}</div>@endif

      <div class="tmi-chips" id="tmChips">
        <button type="button" class="tmi-chip on" data-f="">All <b>{{ $trademarks->count() }}</b></button>
        @foreach($statuses as $st)
          @if(($byStatus[$st] ?? 0) > 0 || in_array($st, ['Filed', 'Registered'], true))
            <button type="button" class="tmi-chip" data-f="st:{{ $st }}"><span class="tms {{ $T::statusClass($st) }}" style="padding:0;background:none">{{ $st }}</span> <b>{{ $byStatus[$st] ?? 0 }}</b></button>
          @endif
        @endforeach
        <button type="button" class="tmi-chip warn" data-f="due">Renewal in 90 days <b>{{ $due90 }}</b></button>
        @if($noDate)<button type="button" class="tmi-chip bad" data-f="nodate">No renewal date <b>{{ $noDate }}</b></button>@endif
      </div>

      <div class="mz-card">
        <div class="tmi-bar">
          <input type="search" class="mz-search" id="tmQ" placeholder="Search mark, client, application no…" autocomplete="off">
          <select id="tmCust"><option value="">All clients</option>@foreach($customers as $c)<option>{{ $c }}</option>@endforeach</select>
          <select id="tmCountry"><option value="">All countries</option>@foreach($countries as $c)<option>{{ $c }}</option>@endforeach</select>
          <select id="tmClass"><option value="">All classes</option>@foreach($classes as $c)<option>{{ $c }}</option>@endforeach</select>
          <span class="sp"></span>
          <select id="tmSort">
            <option value="new">Newest first</option>
            <option value="renew">Renewal date</option>
            <option value="name">Mark A–Z</option>
            <option value="client">Client A–Z</option>
          </select>
        </div>

        @if($trademarks->isEmpty())
          <div class="tmi-empty"><i class="mdi mdi-registered-trademark"></i>No trademarks yet.<br><a href="{{ route('trademarks.create') }}">Add the first one</a></div>
        @else
          <div class="mz-scroll">
            <table class="mz-tbl tmi-tbl" id="tmTbl">
              <thead><tr><th>Mark</th><th>Client</th><th>Class · country</th><th>Application</th><th>Status</th><th>Renewal</th><th class="n">Jobs</th><th></th></tr></thead>
              <tbody>
                @foreach($trademarks as $t)
                  @php [$rTxt, $rCls] = $t->renewal_badge; $st = $t->status ?: 'New'; @endphp
                  <tr data-st="{{ $st }}" data-cust="{{ $t->customer->name ?? '' }}" data-country="{{ $t->country_name ?? '' }}" data-class="{{ $t->classMaster->name ?? '' }}"
                      data-days="{{ $t->renewal_days ?? '' }}" data-id="{{ $t->id }}" data-name="{{ mb_strtolower($t->trademark) }}"
                      data-q="{{ mb_strtolower(implode(' ', [$t->trademark, $t->customer->name ?? '', $t->applicant_name, $t->application_no, $t->registration_no ?? '', $t->country_name ?? ''])) }}">
                    <td>
                      <div class="mk">
                        @if($t->logo_url)<span class="tmthumb" style="background-image:url('{{ $t->logo_url }}')"></span>@else<span class="tmthumb">{{ $t->initials }}</span>@endif
                        <div><a href="{{ route('trademarks.show', $t->id) }}">{{ $t->trademark }}</a><span class="sub">{{ $t->mark_type ?: 'Trademark' }}@if($t->applicant_name && $t->applicant_name !== ($t->customer->name ?? null)) · {{ \Illuminate\Support\Str::limit($t->applicant_name, 30) }}@endif</span></div>
                      </div>
                    </td>
                    <td>{{ $t->customer->name ?? '–' }}</td>
                    <td>{{ $t->classMaster ? 'Class ' . $t->classMaster->name : '–' }}<span class="sub">{{ $t->country_name ?? '' }}</span></td>
                    <td class="dt">{{ $t->application_no ?: '–' }}<span class="sub">{{ $t->application_date ? sys_date($t->application_date) : '' }}</span></td>
                    <td><span class="tms {{ $T::statusClass($st) }}">{{ $st }}</span></td>
                    <td class="dt">@if($t->renewal_date){{ sys_date($t->renewal_date) }}<br>@endif<span class="tmren {{ $rCls }}">{{ $rTxt }}</span></td>
                    <td class="n">@if($jobCounts[$t->id] ?? 0)<span class="tmi-jobs">{{ $jobCounts[$t->id] }}</span>@else<span class="sub">–</span>@endif</td>
                    <td class="n"><span class="mz-act"><a class="mz-btn" href="{{ route('trademarks.show', $t->id) }}">Open</a><a class="mz-btn" href="{{ route('trademarks.edit', $t->id) }}" title="Edit"><i class="mdi mdi-pencil-outline"></i></a></span></td>
                  </tr>
                @endforeach
                <tr id="tmNone" style="display:none"><td colspan="8" class="mz-empty">No trademark matches these filters.</td></tr>
              </tbody>
            </table>
          </div>
          <div class="tmi-foot" id="tmFoot"></div>
        @endif
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
(function () {
  var tb = document.querySelector('#tmTbl tbody'); if (!tb) return;
  var none = document.getElementById('tmNone'), foot = document.getElementById('tmFoot');
  var rows = Array.prototype.slice.call(tb.querySelectorAll('tr[data-id]'));
  var q = document.getElementById('tmQ'), cu = document.getElementById('tmCust'), co = document.getElementById('tmCountry'), cl = document.getElementById('tmClass'), so = document.getElementById('tmSort');
  var chip = '';
  function apply() {
    var v = q.value.trim().toLowerCase(), n = 0;
    rows.forEach(function (r) {
      var d = r.dataset, days = d.days === '' ? null : +d.days, ok = true;
      if (chip.indexOf('st:') === 0) ok = d.st === chip.slice(3);
      else if (chip === 'due') ok = days !== null && days <= 90;
      else if (chip === 'nodate') ok = days === null && d.st !== 'Expired';
      ok = ok && (!v || d.q.indexOf(v) >= 0) && (!cu.value || d.cust === cu.value) && (!co.value || d.country === co.value) && (!cl.value || d.class === cl.value);
      r.style.display = ok ? '' : 'none'; if (ok) n++;
    });
    none.style.display = n ? 'none' : '';
    foot.textContent = n === rows.length ? rows.length + ' trademarks' : n + ' of ' + rows.length + ' trademarks';
  }
  function sort() {
    var k = so.value;
    rows.sort(function (a, b) {
      if (k === 'renew') { var x = a.dataset.days === '' ? 1e9 : +a.dataset.days, y = b.dataset.days === '' ? 1e9 : +b.dataset.days; return x - y; }
      if (k === 'name') return a.dataset.name.localeCompare(b.dataset.name);
      if (k === 'client') return a.dataset.cust.localeCompare(b.dataset.cust) || a.dataset.name.localeCompare(b.dataset.name);
      return +b.dataset.id - +a.dataset.id;
    }).forEach(function (r) { tb.insertBefore(r, none); });
  }
  document.getElementById('tmChips').addEventListener('click', function (e) {
    var b = e.target.closest('.tmi-chip'); if (!b) return;
    this.querySelectorAll('.tmi-chip').forEach(function (c) { c.classList.toggle('on', c === b); });
    chip = b.dataset.f; apply();
  });
  [q, cu, co, cl].forEach(function (el) { el.addEventListener(el === q ? 'input' : 'change', apply); });
  so.addEventListener('change', sort);
  document.getElementById('tmCsv').addEventListener('click', function () {
    var lines = [['Mark', 'Type', 'Client', 'Class', 'Country', 'Application no', 'Application date', 'Status', 'Renewal date', 'Renewal']];
    rows.filter(function (r) { return r.style.display !== 'none'; }).forEach(function (r) {
      var c = r.children, t = function (el) { return (el.innerText || '').replace(/\s+/g, ' ').trim(); };
      var mk = c[0].querySelector('a').innerText.trim(), ty = c[0].querySelector('.sub').innerText.trim();
      var app = c[3].childNodes[0].textContent.trim(), appd = c[3].querySelector('.sub').innerText.trim();
      var ren = c[5].querySelector('.tmren').innerText.trim(), rend = c[5].childNodes[0].textContent.trim();
      lines.push([mk, ty, r.dataset.cust, r.dataset.class, r.dataset.country, app === '–' ? '' : app, appd, r.dataset.st, rend === ren ? '' : rend, ren]);
    });
    var csv = lines.map(function (l) { return l.map(function (x) { return '"' + String(x).replace(/"/g, '""') + '"'; }).join(','); }).join('\r\n');
    var a = document.createElement('a'); a.href = URL.createObjectURL(new Blob(['﻿' + csv], { type: 'text/csv' })); a.download = 'trademarks.csv'; a.click();
  });
  apply();
})();
</script>
@endsection
