@extends('layouts.layout')
@section('content')
{{-- (2026-12-10) App connection log: app calls refused / failed / empty, from the server and the phones --}}
@include('partials.mz-style')
@php
  $qs = fn (array $p) => '?' . http_build_query(array_filter($p + $f, fn ($v) => $v !== null && $v !== ''));
  $tone = ['network' => '#b45309', 'timeout' => '#b45309', 'missing_param' => '#7c3aed', 'auth' => '#b91c1c', 'refresh_failed' => '#b91c1c',
           'http_error' => '#b91c1c', 'server_error' => '#b91c1c', 'throttled' => '#0369a1', 'old_version' => '#b91c1c', 'slow' => '#475569', 'other' => '#475569'];
  $total = $summary->sum('n');
@endphp
<style>
  .al .bar { display:flex; flex-wrap:wrap; gap:8px; align-items:center; background:#fff; border:1px solid var(--line); border-radius:14px; padding:10px 12px; margin-bottom:12px; }
  .al .seg { display:inline-flex; background:#f3f4f8; border-radius:10px; padding:3px; gap:2px; }
  .al .seg a { height:30px; display:inline-flex; align-items:center; padding:0 11px; border-radius:8px; font-size:.78rem; font-weight:600; color:#475569 !important; text-decoration:none !important; }
  .al .seg a.on { background:#fff; color:var(--accent) !important; box-shadow:0 1px 3px rgba(15,23,42,.12); }
  .al select, .al input[type=search] { height:36px; border:1px solid var(--line); border-radius:10px; padding:0 10px; font-size:.8rem; background:#fff; margin:0; }
  .al .go { height:36px; border:0; border-radius:10px; padding:0 16px; background:var(--accent); color:#fff; font-weight:700; font-size:.8rem; }
  .al .kinds { display:grid; grid-template-columns:repeat(auto-fill, minmax(190px, 1fr)); gap:10px; margin-bottom:12px; }
  .al .k { display:block; background:#fff; border:1px solid var(--line); border-radius:12px; padding:10px 12px; color:inherit !important; text-decoration:none !important; border-left:4px solid var(--c); }
  .al .k:hover { box-shadow:0 0 0 3px #eef2ff; }
  .al .k.on { box-shadow:0 0 0 2px var(--accent); }
  .al .k b { display:block; font-size:1.2rem; color:var(--c); }
  .al .k span { font-size:.78rem; font-weight:700; }
  .al .k small { display:block; color:var(--muted); font-size:.7rem; margin-top:2px; }
  .al .grid2 { display:grid; grid-template-columns:2fr 1fr; gap:12px; }
  @media (max-width: 1000px) { .al .grid2 { grid-template-columns:1fr; } }
  .al table { width:100%; border-collapse:collapse; font-size:.78rem; }
  .al th { text-align:left; font-size:.66rem; text-transform:uppercase; letter-spacing:.04em; color:var(--muted); padding:8px; border-bottom:1px solid var(--line); background:#fafbff; position:sticky; top:0; }
  .al td { padding:7px 8px; border-bottom:1px solid #f1f2f6; vertical-align:top; }
  .al .tag { display:inline-block; padding:1px 8px; border-radius:999px; font-size:.68rem; font-weight:700; color:#fff; background:var(--c); white-space:nowrap; }
  .al .src { font-size:.66rem; font-weight:700; color:var(--muted); text-transform:uppercase; }
  .al .path { font-family:ui-monospace, Menlo, Consolas, monospace; font-size:.72rem; word-break:break-all; }
  .al .msg { color:#334155; }
  .al .empty { padding:24px; text-align:center; color:var(--muted); }
  .al .scroll { max-height:70vh; overflow:auto; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz al">
      <div class="mz-hero">
        <div><h1>App connection log</h1><p>Why an app screen came back empty: calls the server refused or failed, and calls the phones could not complete</p></div>
      </div>

      @if(!$ready)
        <div class="mz-card empty">The log table is not there yet. Run SQL 62 (app_logs) in phpMyAdmin, then come back.</div>
      @else
      <form class="bar" method="GET">
        <div class="seg">@foreach([1 => 'Today', 3 => '3 days', 7 => '7 days', 30 => '30 days'] as $d => $l)<a href="{{ $qs(['days' => $d]) }}" class="{{ $f['days'] === $d ? 'on' : '' }}">{{ $l }}</a>@endforeach</div>
        <input type="hidden" name="days" value="{{ $f['days'] }}">
        @if($f['kind'])<input type="hidden" name="kind" value="{{ $f['kind'] }}">@endif
        <select name="source"><option value="">Server and phones</option><option value="app" {{ $f['source'] === 'app' ? 'selected' : '' }}>Phones only</option><option value="server" {{ $f['source'] === 'server' ? 'selected' : '' }}>Server only</option></select>
        <select name="user_id"><option value="">All users</option>@foreach($users as $u)<option value="{{ $u->id }}" {{ (int) $f['user_id'] === (int) $u->id ? 'selected' : '' }}>{{ $u->name }}</option>@endforeach</select>
        <input type="search" name="q" value="{{ $f['q'] }}" placeholder="Page or message">
        <button class="go">Show</button>
      </form>

      <div class="kinds">
        @forelse($summary->sortByDesc('n') as $k => $s)
          @php [$label, $help] = $kinds[$k] ?? [$k, '']; @endphp
          <a class="k {{ $f['kind'] === $k ? 'on' : '' }}" style="--c:{{ $tone[$k] ?? '#475569' }}" href="{{ $qs(['kind' => $f['kind'] === $k ? null : $k]) }}" title="{{ $help }}">
            <b>{{ number_format($s->n) }}</b><span>{{ $label }}</span><small>{{ $s->users }} {{ $s->users == 1 ? 'user' : 'users' }} · last {{ \Carbon\Carbon::parse($s->last)->format('d-M H:i') }}</small>
          </a>
        @empty
          <div class="mz-card empty" style="grid-column:1/-1">Nothing logged in this period. Problems show here as they happen (phones send theirs from the next app version on).</div>
        @endforelse
      </div>

      @if($total)
      <div class="grid2">
        <div class="mz-card" style="padding:0">
          <div class="scroll">
            <table>
              <thead><tr><th>When</th><th>What</th><th>User</th><th>Call</th><th>Details</th></tr></thead>
              <tbody>
                @foreach($rows as $r)
                  @php [$label] = $kinds[$r->kind] ?? [$r->kind]; @endphp
                  <tr>
                    <td style="white-space:nowrap">{{ \Carbon\Carbon::parse($r->happened_at)->format('d-M H:i:s') }}<br><span class="src">{{ $r->source === 'app' ? 'phone' : 'server' }}</span></td>
                    <td><span class="tag" style="--c:{{ $tone[$r->kind] ?? '#475569' }}">{{ $label }}</span>@if($r->status)<br><small>HTTP {{ $r->status }}</small>@endif @if($r->ms)<br><small>{{ number_format($r->ms / 1000, 1) }} s</small>@endif</td>
                    <td>{{ $r->user_name ?? ($r->user_id ? '#' . $r->user_id : '—') }}<br><small style="color:var(--muted)">{{ $r->app_version }}{{ $r->network ? ' · ' . $r->network : '' }}</small></td>
                    <td class="path">{{ $r->method }} {{ $r->path }}@if($r->query)<br><span style="color:var(--muted)">{{ $r->query }}</span>@endif</td>
                    <td class="msg">{{ $r->message }}@if($r->device)<br><small style="color:var(--muted)">{{ $r->device }}</small>@endif</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        </div>
        <div class="mz-card" style="padding:0">
          <table>
            <thead><tr><th>User</th><th style="text-align:right">Times</th><th>Last</th></tr></thead>
            <tbody>
              @foreach($byUser as $b)
                <tr><td><a href="{{ $qs(['user_id' => $b->user_id]) }}">{{ $b->name ?? ($b->user_id ? '#' . $b->user_id : 'Not logged in') }}</a><br><small style="color:var(--muted)">{{ $b->ver }}</small></td>
                  <td style="text-align:right"><b>{{ number_format($b->n) }}</b></td><td style="white-space:nowrap">{{ \Carbon\Carbon::parse($b->last)->format('d-M H:i') }}</td></tr>
              @endforeach
            </tbody>
          </table>
          <div style="padding:10px 12px;font-size:.74rem;color:var(--muted);line-height:1.5">
            @foreach($kinds as $k => [$l, $h])@if($h && isset($summary[$k]))<div><b>{{ $l }}:</b> {{ $h }}</div>@endif @endforeach
          </div>
        </div>
      </div>
      @endif
      @endif
    </div>
  </div>
</div>
@endsection
