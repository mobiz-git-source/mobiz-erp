@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php
  $open = $rows->where('status', 'open'); $exp = $rows->where('expired', true);
  $soon = $open->filter(fn ($r) => !$r->expired && $r->days_left !== null && $r->days_left <= (int) $settings->alert_days);
@endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Bills of Entry</h1><p>Customs declarations, the goods held under each and their validity</p></div>
        <div class="mz-right"><a href="{{ route('wms.boe.create') }}" class="mz-hb solid"><i class="mdi mdi-plus"></i> New BoE</a></div>
      </div>
      @include('wms.partials-nav')
      @if(session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif
      @unless($ready)<div class="mz-alert err">The BoE register needs <b>wms_customs_setup.sql</b> to be run first.</div>@endunless

      @if($unregistered->count())
        <div class="mz-note" style="margin-bottom:12px">
          <b>{{ $unregistered->count() }} BoE number(s) on stock are not registered yet:</b>
          @foreach($unregistered as $u)
            <a class="wpill warn" style="text-decoration:none;margin:2px" href="{{ route('wms.boe.create', ['boe_no' => $u->be_number]) }}">{{ $u->be_number }} · {{ rtrim(rtrim(number_format((float) $u->bal, 3), '0'), '.') ?: 0 }} held — register</a>
          @endforeach
          <div class="wl-sub" style="margin-top:4px">New receipts register their BoE automatically when confirmed to stock.</div>
        </div>
      @endif
      <div class="mz-kpis">
        <div class="mz-kpi"><span>Open</span><b>{{ $open->count() }}</b></div>
        @if($soon->count())<div class="mz-kpi"><span>Expiring ≤ {{ (int) $settings->alert_days }} days</span><b style="color:#b45309">{{ $soon->count() }}</b></div>@endif
        @if($exp->count())<div class="mz-kpi"><span>Past validity</span><b style="color:#b91c1c">{{ $exp->count() }}</b></div>@endif
        @if($open->sum('balance') > 0)<div class="mz-kpi"><span>Qty under open BoEs</span><b>{{ number_format($open->sum('balance')) }}</b></div>@endif
      </div>

      <div class="mz-card" style="overflow:hidden">
        <form class="wbar" method="GET">
          <input type="text" name="q" value="{{ request('q') }}" class="fc grow" placeholder="BoE number…">
          <select name="status" class="fc" onchange="this.form.submit()">
            <option value="">All statuses</option>
            @foreach(['open' => 'Open', 'expired' => 'Past validity', 'closed' => 'Closed', 'cancelled' => 'Cancelled'] as $k => $l)<option value="{{ $k }}" {{ request('status') === $k ? 'selected' : '' }}>{{ $l }}</option>@endforeach
          </select>
          <button class="mz-btn" type="submit"><i class="mdi mdi-magnify"></i></button>
        </form>
        <div class="mz-scroll">
          <table class="mz-tbl">
            <thead><tr><th>BoE</th><th>Date</th><th>Type</th><th>Customer</th><th>Duty</th><th class="n">Value</th><th>Valid until</th><th class="n">In</th><th class="n">Out</th><th class="n">Balance</th><th>e-Mirsal</th><th>Status</th></tr></thead>
            <tbody>
              @forelse($rows as $r)
                <tr>
                  <td><a class="lnk" href="{{ route('wms.boe.show', $r->id) }}">{{ $r->boe_no }}</a></td>
                  <td>{{ sys_date($r->boe_date) }}</td>
                  <td>{{ $types[$r->boe_type][0] ?? $r->boe_type }} <span class="wpill">{{ $r->direction }}</span></td>
                  <td>{{ $r->customer ?: '—' }}</td>
                  <td><span class="wpill {{ $r->duty_status === 'paid' ? 'ok' : 'info' }}">{{ $r->duty_status }}</span></td>
                  <td class="n">{{ (float) $r->customs_value ? number_format($r->customs_value, $dec) . ' ' . $r->currency : '' }}</td>
                  <td>@if($r->valid_until){{ sys_date($r->valid_until) }}
                    @if($r->status === 'open')<span class="wpill {{ $r->expired ? 'bad' : ($r->days_left <= (int) $settings->alert_days ? 'warn' : 'ok') }}">{{ $r->expired ? 'expired' : $r->days_left . 'd' }}</span>@endif
                  @endif</td>
                  <td class="n">{{ $r->qin ? number_format($r->qin) : '' }}</td>
                  <td class="n">{{ $r->qout ? number_format($r->qout) : '' }}</td>
                  <td class="n"><b>{{ $r->qin ? number_format($r->balance) : '' }}</b></td>
                  <td><span class="wpill {{ in_array($r->mirsal_status, ['approved']) ? 'ok' : ($r->mirsal_status === 'rejected' ? 'bad' : '') }}">{{ $r->mirsal_status }}</span></td>
                  <td><span class="wpill {{ $r->status === 'open' ? 'info' : ($r->status === 'closed' ? 'ok' : 'bad') }}">{{ $r->status }}</span></td>
                </tr>
              @empty
                <tr><td colspan="12" class="mz-empty">No Bills of Entry yet.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
