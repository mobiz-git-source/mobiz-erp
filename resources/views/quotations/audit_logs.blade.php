@extends('layouts.layout')
@section('content')
{{-- (2026-12-05) A quotation's history as a timeline, newest first (quotation_auditLogs). --}}
@include('partials.mz-style')
@php
    $byDay = $logs->groupBy(fn ($l) => \Carbon\Carbon::parse($l->created_at)->format('Y-m-d'));
    $hue = fn ($n) => crc32((string) $n) % 360;
    $ini = function ($n) { $w = collect(preg_split('/\s+/', trim((string) $n)))->filter()->values(); return mb_strtoupper($w->count() > 1 ? mb_substr($w[0], 0, 1) . mb_substr($w[1], 0, 1) : mb_substr((string) $w->first(), 0, 2)); };
@endphp
<style>
  .al-day { font-size:.68rem; font-weight:800; letter-spacing:.06em; text-transform:uppercase; color:#94a3b8; margin:16px 0 8px; }
  .al { position:relative; padding-left:34px; }
  .al:before { content:""; position:absolute; left:13px; top:4px; bottom:4px; width:2px; background:#e6e8f0; }
  .al-i { position:relative; background:#fff; border:1px solid var(--line); border-radius:12px; padding:10px 14px; margin-bottom:8px; }
  .al-av { position:absolute; left:-34px; top:8px; width:28px; height:28px; border-radius:50%; display:grid; place-items:center; color:#fff; font-size:.6rem; font-weight:800; background:hsl(var(--h), 52%, 44%); border:3px solid #f4f5fa; }
  .al-i .top { display:flex; gap:8px; align-items:baseline; flex-wrap:wrap; font-size:.8rem; } .al-i .top b { font-size:.86rem; } .al-i .top small { color:var(--muted); margin-left:auto; }
  .al-ch { margin-top:5px; font-size:.82rem; display:flex; gap:8px; align-items:center; flex-wrap:wrap; }
  .al-old { color:#94a3b8; text-decoration:line-through; } .al-new { color:var(--ink); font-weight:600; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>History · {{ $quotation->quotation_no }}</h1><p>{{ $quotation->customer->name ?? '' }} · every change, approval and answer, newest first</p></div>
        <div class="mz-right"><a class="mz-hb" href="{{ route('quotations.edit', $quotation->id) }}"><i class="mdi mdi-arrow-left"></i> Quotation</a></div>
      </div>
      @forelse($byDay as $day => $items)
        <div class="al-day">{{ \Carbon\Carbon::parse($day)->isToday() ? 'Today' : (\Carbon\Carbon::parse($day)->isYesterday() ? 'Yesterday' : \Carbon\Carbon::parse($day)->format('l, d M Y')) }}</div>
        <div class="al">
          @foreach($items as $log)
            @php $who = str_starts_with((string) $log->field_name, 'Client answer') ? 'Client (online)' : ($log->user->name ?? 'System'); @endphp
            <div class="al-i"><span class="al-av" style="--h: {{ $hue($who) }}">{{ $ini($who) }}</span>
              <div class="top"><b>{{ $log->field_name }}</b><span>{{ $who }}</span><small>{{ \Carbon\Carbon::parse($log->created_at)->format('H:i') }}</small></div>
              <div class="al-ch">@if($log->old_value !== null && $log->old_value !== '')<span class="al-old">{{ \Illuminate\Support\Str::limit($log->old_value, 160) }}</span><i class="mdi mdi-arrow-right" style="color:#94a3b8"></i>@endif<span class="al-new">{{ \Illuminate\Support\Str::limit((string) $log->new_value, 300) ?: '–' }}</span></div>
            </div>
          @endforeach
        </div>
      @empty
        <div class="mz-card"><div class="mz-empty">No changes recorded yet.</div></div>
      @endforelse
    </div>
  </div>
</div>
@endsection
