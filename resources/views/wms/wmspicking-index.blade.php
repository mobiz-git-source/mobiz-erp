@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php $fq = fn ($v) => rtrim(rtrim(number_format((float) $v, 3), '0'), '.') ?: '0'; @endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Picking</h1><p>Pick the reserved stock from its bins, then pack and deliver</p></div>
        <div class="mz-right"><a href="{{ route('outbound.index') }}" class="mz-hb"><i class="mdi mdi-upload"></i> Outbound</a></div>
      </div>
      @include('wms.partials-nav', ['flash' => ['success', 'info', 'error', 'warning'], 'flashErrors' => true])

      <div class="mz-card" style="overflow:hidden">
        <div class="wbar">
          <input type="text" class="fc grow" data-wl-q="pkTbl" placeholder="Search picking, customer, outbound, picklist…" autocomplete="off">
          <div class="wl-chips" data-wl-chips="pkTbl">
            <span class="wl-chip on" data-wl-st="">All</span><span class="wl-chip" data-wl-st="pick">To pick</span>
            <span class="wl-chip" data-wl-st="pack">To pack</span><span class="wl-chip" data-wl-st="packed">Packed</span>
          </div>
          <span style="margin-left:auto" class="wl-sub" data-wl-count="pkTbl"></span>
        </div>
        <div class="mz-scroll">
          <table class="mz-tbl" id="pkTbl" data-wl>
            <thead><tr><th>Picking</th><th>Date</th><th>Customer</th><th>Outbound</th><th>Picklist</th><th class="n">Lines</th><th class="n">To pick</th><th class="n">Picked</th><th>Stage</th><th></th></tr></thead>
            <tbody>
              @foreach($masters as $m)
                @php
                  $pl = $picklists[$m->picklist_master_id] ?? null; $ob = $pl ? ($outbounds[$pl->outbound_master_id] ?? null) : null;
                  $pk = $packings[$m->id] ?? null; $done = $m->status === 'Complete';
                  [$st, $lbl, $cls] = !$done ? ['pick', 'To pick', 'warn'] : (($pk && $pk->packing_status === 'Complete') ? ['packed', 'Packed', 'ok'] : ['pack', 'Picked — to pack', 'info']);
                  $toPick = $m->details->sum('qty'); $picked = $m->details->sum('picking_qty');
                @endphp
                <tr data-st="{{ $st }}">
                  <td><a class="lnk" href="{{ route('picking.view', $m->id) }}">{{ $m->invoice_no ?: 'PK-' . $m->id }}</a></td>
                  <td>{{ sys_date($m->created_at) }}<div class="wl-sub">{{ $m->created_at ? $m->created_at->format('H:i') : '' }}</div></td>
                  <td>{{ optional(optional($ob)->customer)->name ?? '—' }}</td>
                  <td>@if($ob)<a class="lnk" href="{{ route('outbound.view', $ob->id) }}">{{ $ob->doc_number }}</a>@if($ob->reference_no)<div class="wl-sub">{{ $ob->reference_no }}</div>@endif @else — @endif</td>
                  <td>@if($pl)<a class="lnk" href="{{ route('picklist.view', $pl->id) }}">{{ $pl->invoice_no }}</a>@else — @endif</td>
                  <td class="n">{{ $m->details->count() }}</td>
                  <td class="n">{{ $fq($toPick) }}</td>
                  <td class="n">{{ $done || $picked > 0 ? $fq($picked) : '—' }}</td>
                  <td><span class="wpill {{ $cls }}">{{ $lbl }}</span></td>
                  <td><span class="wl-act">
                    @if(!$done)<a href="{{ route('picking.edit', $m->id) }}" class="mz-btn go">Pick</a>
                    @elseif($st === 'pack')<a href="{{ route('packing.create', $m->id) }}" class="mz-btn go">Pack</a>@endif
                    <a href="{{ route('picking.view', $m->id) }}" class="mz-btn">View</a>
                  </span></td>
                </tr>
              @endforeach
              <tr class="wl-none"><td colspan="10" class="mz-empty">{{ $masters->isEmpty() ? 'Nothing to pick yet — create a picklist from an outbound.' : 'No picking matches.' }}</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
