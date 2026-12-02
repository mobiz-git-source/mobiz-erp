@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php
  $today = now()->toDateString();
  $expired = $boe->status === 'open' && $boe->valid_until && $boe->valid_until < $today;
  $qin = $lines->sum('qin'); $qout = $lines->sum('qout');
  $missing = $lines->filter(fn ($l) => !$l->hs_code || !$l->coo)->count();
  $kg = $lines->sum(fn ($l) => ($boe->direction === 'OUT' ? $l->qout : $l->qin) * $l->unit_weight);
@endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>BoE {{ $boe->boe_no }}</h1><p>{{ $types[$boe->boe_type][0] ?? $boe->boe_type }} · {{ sys_date($boe->boe_date) }}{{ $boe->customer ? ' · ' . $boe->customer : '' }}</p></div>
        <div class="mz-right">
          @include('partials.back-link', ['url' => route('wms.boe.index')])
          <a href="{{ route('wms.boe.mirsal', $boe->id) }}" class="mz-hb"><i class="mdi mdi-file-delimited-outline"></i> e-Mirsal export</a>
          <a href="{{ route('wms.boe.edit', $boe->id) }}" class="mz-hb solid"><i class="mdi mdi-pencil"></i> Edit</a>
        </div>
      </div>
      @include('wms.partials-nav')
      @if(session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif
      @if($expired)<div class="mz-alert err">Validity ended on {{ sys_date($boe->valid_until) }} with {{ number_format($qin - $qout) }} still held under this BoE.</div>@endif
      @if($missing)<div class="mz-alert err">{{ $missing }} line(s) have no HS code or origin — fill them in <a href="{{ route('wms.item-customs.index', ['missing' => 1]) }}">item customs data</a> before exporting to e-Mirsal.</div>@endif

      <div class="mz-kpis">
        <div class="mz-kpi"><span>Status</span><b>{{ ucfirst($expired ? 'expired' : $boe->status) }}</b></div>
        <div class="mz-kpi"><span>Received</span><b>{{ number_format($qin) }}</b></div>
        @if($qout)<div class="mz-kpi"><span>Out</span><b>{{ number_format($qout) }}</b></div>@endif
        <div class="mz-kpi"><span>Balance</span><b>{{ number_format($qin - $qout) }}</b></div>
        @if((float) $boe->customs_value)<div class="mz-kpi"><span>Customs value</span><b>{{ number_format($boe->customs_value, $dec) }} {{ $boe->currency }}</b></div>@endif
        @if((float) $boe->duty_amount)<div class="mz-kpi"><span>Duty ({{ $boe->duty_status }})</span><b>{{ number_format($boe->duty_amount, $dec) }}</b></div>@endif
        @if($kg)<div class="mz-kpi"><span>Net weight kg</span><b>{{ number_format($kg, 2) }}</b></div>@endif
      </div>

      <div class="mz-card" style="padding:14px 16px;margin-bottom:14px">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;font-size:.82rem">
          <div><div class="mz-note">Direction</div><b>{{ $boe->direction }}</b></div>
          <div><div class="mz-note">Valid until</div><b>{{ $boe->valid_until ? sys_date($boe->valid_until) : 'No limit' }}</b></div>
          <div><div class="mz-note">Port</div><b>{{ $boe->port_code ?: '—' }}</b></div>
          <div><div class="mz-note">e-Mirsal</div><b>{{ ucfirst($boe->mirsal_status) }}</b>{{ $boe->mirsal_ref ? ' · ' . $boe->mirsal_ref : '' }}</div>
          @if($boe->declared_packages)<div><div class="mz-note">Declared packages</div><b>{{ $boe->declared_packages }}</b></div>@endif
          @if($boe->declared_gross_kg)<div><div class="mz-note">Declared gross kg</div><b>{{ number_format($boe->declared_gross_kg, 2) }}</b></div>@endif
          @if($boe->remarks)<div style="grid-column:1/-1"><div class="mz-note">Remarks</div>{{ $boe->remarks }}</div>@endif
        </div>
        @if($related->count())
          <div style="margin-top:12px;font-size:.8rem">Linked:
            @foreach($related as $r)<a class="wpill info" style="text-decoration:none" href="{{ route('wms.boe.show', $r->id) }}">{{ $r->boe_no }} · {{ $types[$r->boe_type][0] ?? $r->boe_type }}</a> @endforeach
          </div>
        @endif
      </div>

      <div class="mz-card" style="overflow:hidden">
        <div class="mz-scroll">
          <table class="mz-tbl">
            <thead><tr><th>Item</th><th>HS code</th><th>Origin</th><th>Batch</th><th>Unit</th><th class="n">In</th><th class="n">Out</th><th class="n">Balance</th><th class="n">Kg / unit</th><th class="n">Unit value</th></tr></thead>
            <tbody>
              @forelse($lines as $l)
                <tr>
                  <td>{{ $l->item }}</td>
                  <td>{!! $l->hs_code ? e($l->hs_code) : '<span class="wpill bad">missing</span>' !!}</td>
                  <td>{!! $l->coo ? e($l->coo) : '<span class="wpill bad">missing</span>' !!}</td>
                  <td>{{ $l->batch }}</td><td>{{ $l->unit }}</td>
                  <td class="n">{{ number_format($l->qin) }}</td><td class="n">{{ $l->qout ? number_format($l->qout) : '' }}</td>
                  <td class="n"><b>{{ number_format($l->balance) }}</b></td>
                  <td class="n">{{ $l->unit_weight ? rtrim(rtrim(number_format($l->unit_weight, 4), '0'), '.') : '' }}</td>
                  <td class="n">{{ (float) $l->price ? number_format($l->price, $dec) . ' ' . $l->currency : '' }}</td>
                </tr>
              @empty
                <tr><td colspan="10" class="mz-empty">No stock carries this BoE number yet. Put-away lines pick it up from the ASN container's BoE.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
