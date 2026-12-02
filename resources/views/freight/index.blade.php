@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php
  $M = \App\Http\Controllers\FreightForwardingController::MODES; $D = \App\Http\Controllers\FreightForwardingController::DIRECTIONS; $S = \App\Http\Controllers\FreightForwardingController::STATUSES;
  $stCls = ['booked' => '', 'in_transit' => 'info', 'arrived' => 'warn', 'customs' => 'warn', 'cleared' => 'info', 'delivered' => 'ok', 'closed' => 'ok', 'cancelled' => 'bad'];
  $icon = ['sea_fcl' => 'mdi-ferry', 'sea_lcl' => 'mdi-ferry', 'air' => 'mdi-airplane', 'road' => 'mdi-truck', 'courier' => 'mdi-package-variant'];
@endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Freight forwarding</h1><p>Sea, air, road and courier shipments — import, export, cross-trade and transshipment</p></div>
        <div class="mz-right">
          <a href="{{ route('ff.upload') }}" class="mz-hb"><i class="mdi mdi-upload"></i> Upload BL / AWB</a>
          <a href="{{ route('ff.create') }}" class="mz-hb solid"><i class="mdi mdi-plus"></i> New shipment</a>
        </div>
      </div>
      @include('freight.nav')
      @unless($ready)<div class="mz-alert err">Run <b>freight_setup.sql</b> first.</div>@endunless

      @if($ready)
      <div class="mz-kpis">
        <div class="mz-kpi"><span>Open shipments</span><b>{{ $kpi['open'] }}</b></div>
        <div class="mz-kpi"><span>In transit</span><b>{{ $kpi['transit'] }}</b></div>
        <div class="mz-kpi"><span>Arriving in 7 days</span><b>{{ $kpi['arriving'] }}</b></div>
        <div class="mz-kpi"><span>With unbilled charges</span><b style="{{ $kpi['unbilled'] ? 'color:#b45309' : '' }}">{{ $kpi['unbilled'] }}</b></div>
        <div class="mz-kpi"><span>Profit this month</span><b>{{ number_format($kpi['profit_month'], $dec) }}</b></div>
      </div>

      <div class="mz-card" style="overflow:hidden">
        <div class="wbar">
          <input type="text" class="fc grow" data-wl-q="ffTbl" placeholder="Search job, customer, MBL / HBL / AWB, container, vessel, port…" autocomplete="off">
          <div class="wl-chips" data-wl-chips="ffTbl">
            <span class="wl-chip on" data-wl-st="">All</span>
            @foreach($S as $k => $l)<span class="wl-chip" data-wl-st="{{ $k }}">{{ $l }}</span>@endforeach
          </div>
          <span style="margin-left:auto" class="wl-sub" data-wl-count="ffTbl"></span>
        </div>
        <div class="mz-scroll">
          <table class="mz-tbl" id="ffTbl" data-wl>
            <thead><tr><th>Job</th><th>Mode</th><th>Customer</th><th>Master / house</th><th>Route</th><th>ETD / ETA</th><th class="n">Cargo</th><th class="n">Sell</th><th class="n">Profit</th><th>Status</th><th></th></tr></thead>
            <tbody>
              @foreach($rows as $r)
                @php $L = \App\Http\Controllers\FreightForwardingController::labels($r->mode); $profit = $r->sell - $r->cost; @endphp
                <tr data-st="{{ $r->status }}">
                  <td><a class="lnk" href="{{ route('ff.show', $r->id) }}">{{ $r->job_no }}</a><div class="wl-sub">{{ sys_date($r->created_at) }}{{ $r->source === 'upload' ? ' · from document' : '' }}</div></td>
                  <td><i class="mdi {{ $icon[$r->mode] ?? 'mdi-ferry' }}"></i> {{ $M[$r->mode] ?? $r->mode }}<div class="wl-sub">{{ $D[$r->direction] ?? $r->direction }}</div></td>
                  <td>{{ $r->customer ?: '—' }}@if($r->customer_ref)<div class="wl-sub">{{ $r->customer_ref }}</div>@endif</td>
                  <td>{{ $r->mbl_no ?: '—' }}@if($r->hbl_no)<div class="wl-sub">{{ $L['house'] }} {{ $r->hbl_no }}</div>@endif</td>
                  <td>{{ $r->pol ?: '?' }} → {{ $r->pod ?: '?' }}@if($r->vessel || $r->voyage)<div class="wl-sub">{{ $r->vessel }} {{ $r->voyage }}</div>@endif</td>
                  <td>{{ $r->etd ? sys_date($r->etd) : '—' }}<div class="wl-sub">{{ $r->ata ? 'arrived ' . sys_date($r->ata) : ($r->eta ? 'ETA ' . sys_date($r->eta) : '') }}</div></td>
                  <td class="n"><span style="display:none">{{ $r->ctr_nos }} {{ $r->booking_no }} {{ $r->commodity }}</span>{{ $r->containers ? $r->containers . ' ctr' : '' }}@if($r->gross_weight)<div class="wl-sub">{{ rtrim(rtrim(number_format($r->gross_weight, 3), '0'), '.') }} kg{{ $r->volume_cbm ? ' · ' . rtrim(rtrim(number_format($r->volume_cbm, 3), '0'), '.') . ' cbm' : '' }}</div>@endif</td>
                  <td class="n">{{ $r->sell ? number_format($r->sell, $dec) : '—' }}@if($r->unbilled)<div><span class="wpill warn">{{ $r->unbilled }} unbilled</span></div>@endif</td>
                  <td class="n" style="color:{{ $profit < 0 ? '#b91c1c' : 'inherit' }}">{{ $r->sell || $r->cost ? number_format($profit, $dec) : '—' }}</td>
                  <td><span class="wpill {{ $stCls[$r->status] ?? '' }}">{{ $S[$r->status] ?? $r->status }}</span></td>
                  <td><span class="wl-act"><a href="{{ route('ff.edit', $r->id) }}" class="mz-btn"><i class="mdi mdi-pencil"></i></a><a href="{{ route('ff.show', $r->id) }}" class="mz-btn go">Open</a></span></td>
                </tr>
              @endforeach
              <tr class="wl-none"><td colspan="11" class="mz-empty">{{ $rows->isEmpty() ? 'No shipments yet — create one or upload a BL / AWB.' : 'No shipment matches.' }}</td></tr>
            </tbody>
          </table>
        </div>
      </div>
      @endif
    </div>
  </div>
</div>
@endsection
