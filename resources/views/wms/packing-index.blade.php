@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php $fq = fn ($v) => rtrim(rtrim(number_format((float) $v, 3), '0'), '.') ?: '0'; @endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Packing</h1><p>Picked goods packed into cartons, ready for delivery</p></div>
        <div class="mz-right"><a href="{{ route('picking.index') }}" class="mz-hb"><i class="mdi mdi-cart"></i> Picking</a>
          <a href="{{ route('delivery.create') }}" class="mz-hb solid"><i class="mdi mdi-truck"></i> New delivery</a></div>
      </div>
      @include('wms.partials-nav', ['flash' => ['success', 'info', 'error'], 'flashErrors' => true])

      <div class="mz-card" style="overflow:hidden">
        <div class="wbar">
          <input type="text" class="fc grow" data-wl-q="paTbl" placeholder="Search packing, carton, customer, outbound…" autocomplete="off">
          <div class="wl-chips" data-wl-chips="paTbl">
            <span class="wl-chip on" data-wl-st="">All</span><span class="wl-chip" data-wl-st="open">Packing</span>
            <span class="wl-chip" data-wl-st="ready">Ready to deliver</span><span class="wl-chip" data-wl-st="loading">Loading</span><span class="wl-chip" data-wl-st="out">Delivered</span>
          </div>
          <span style="margin-left:auto" class="wl-sub" data-wl-count="paTbl"></span>
        </div>
        <div class="mz-scroll">
          <table class="mz-tbl" id="paTbl" data-wl>
            <thead><tr><th>Packing</th><th>Date</th><th>Customer</th><th>Outbound</th><th>Picking</th><th>Cartons</th><th class="n">Picked</th><th class="n">Packed</th><th class="n">Loading</th><th class="n">Delivered</th><th>Stage</th><th></th></tr></thead>
            <tbody>
              @foreach($packs as $p)
                @php
                  $pk = $pickings[$p->picking_master_id] ?? null; $pl = $pk ? ($picklists[$pk->picklist_master_id] ?? null) : null;
                  $ob = $pl ? ($outbounds[$pl->outbound_master_id] ?? null) : null;
                  $rows = $details[$p->id] ?? collect(); $packed = (float) $rows->sum('qty'); $pick = (float) ($picked[$p->picking_master_id] ?? 0);
                  $dlv = $ob ? (float) ($delivered[$ob->id] ?? 0) : 0; $ldg = $ob ? (float) ($loading[$ob->id] ?? 0) : 0;
                  $complete = $p->packing_status === 'Complete';
                  [$st, $lbl, $cls] = !$complete ? ['open', 'Packing', 'warn']
                      : ($packed > 0 && $dlv + 0.0005 >= $packed ? ['out', 'Delivered', 'ok']
                      : ($ldg > 0 ? ['loading', 'Loading', 'warn'] : ['ready', 'Ready to deliver', 'info']));
                  $cartons = $rows->pluck('cartoon_barcode')->filter()->unique();
                @endphp
                <tr data-st="{{ $st }}">
                  <td><b>{{ $p->invoice_no ?: 'PA-' . $p->id }}</b></td>
                  <td>{{ sys_date($p->created_at) }}</td>
                  <td>{{ optional(optional($ob)->customer)->name ?? '—' }}</td>
                  <td>@if($ob)<a class="lnk" href="{{ route('outbound.view', $ob->id) }}">{{ $ob->doc_number }}</a>@else — @endif</td>
                  <td>@if($pk)<a class="lnk" href="{{ route('picking.view', $pk->id) }}">{{ $pk->invoice_no ?: 'PK-' . $pk->id }}</a>@else — @endif</td>
                  <td>{{ $cartons->count() }}@if($cartons->count())<div class="wl-sub">{{ $cartons->take(4)->implode(', ') }}{{ $cartons->count() > 4 ? '…' : '' }}</div>@endif</td>
                  <td class="n">{{ $fq($pick) }}</td>
                  <td class="n"><b>{{ $fq($packed) }}</b></td>
                  <td class="n">{{ $ldg ? $fq($ldg) : '—' }}</td>
                  <td class="n">{{ $dlv ? $fq($dlv) : '—' }}</td>
                  <td><span class="wpill {{ $cls }}">{{ $lbl }}</span></td>
                  <td><span class="wl-act">
                    @if(!$complete && $pk)<a href="{{ route('packing.create', $pk->id) }}" class="mz-btn go">Pack</a>
                    @elseif($st === 'ready')<a href="{{ route('delivery.create') }}" class="mz-btn go">Deliver</a>
                    @elseif($st === 'loading')<a href="{{ route('delivery.index') }}" class="mz-btn go">Confirm delivery</a>@endif
                    @if($pk)<a href="{{ route('packing.create', $pk->id) }}" class="mz-btn">Cartons</a>@endif
                  </span></td>
                </tr>
              @endforeach
              <tr class="wl-none"><td colspan="12" class="mz-empty">{{ $packs->isEmpty() ? 'Nothing packed yet — complete a picking and pack it.' : 'No packing matches.' }}</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
