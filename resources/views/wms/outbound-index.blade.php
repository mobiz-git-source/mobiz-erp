@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Outbound orders</h1><p>Customer release requests — create the picklist, pick, pack and deliver</p></div>
        <div class="mz-right"><a href="{{ route('outbound.create') }}" class="mz-hb solid"><i class="mdi mdi-plus"></i> New outbound</a></div>
      </div>
      @include('wms.partials-nav')
      @if(session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
      @if(session('info'))<div class="mz-alert ok">{{ session('info') }}</div>@endif
      @if($errors->any())<div class="mz-alert err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

      <div class="mz-card" style="overflow:hidden">
        <div class="wbar">
          <input type="text" class="fc grow" data-wl-q="obTbl" placeholder="Search outbound, customer, reference…" autocomplete="off">
          <div class="wl-chips" data-wl-chips="obTbl">
            <span class="wl-chip on" data-wl-st="">All</span><span class="wl-chip" data-wl-st="new">New</span><span class="wl-chip" data-wl-st="picklist">Picklist ready</span>
            <span class="wl-chip" data-wl-st="picking">Picking</span><span class="wl-chip" data-wl-st="picked">Picked</span>
          </div>
          <span style="margin-left:auto" class="wl-sub" data-wl-count="obTbl"></span>
        </div>
        <div class="mz-scroll">
          <table class="mz-tbl" id="obTbl" data-wl>
            <thead><tr><th>Outbound</th><th>Date</th><th>Customer</th><th>Reference</th><th class="n">Lines</th><th class="n">Qty</th><th>Stage</th><th></th></tr></thead>
            <tbody>
              @foreach($masters as $m)
                @php
                  $pl = $picklists[$m->id] ?? null; $pk = $pl ? ($pickings[$pl->id] ?? null) : null;
                  [$st, $lbl, $cls] = $pk ? ($pk->status === 'Complete' ? ['picked', 'Picked', 'ok'] : ['picking', 'Picking', 'warn'])
                                          : ($pl ? ['picklist', 'Picklist ready', 'info'] : ['new', 'New', '']);
                @endphp
                <tr data-st="{{ $st }}">
                  <td><a class="lnk" href="{{ route('outbound.view', $m->id) }}">{{ $m->doc_number }}</a></td>
                  <td>{{ sys_date($m->created_at) }}</td>
                  <td>{{ $m->customer->name ?? '—' }}</td>
                  <td>{{ $m->reference_no }}</td>
                  <td class="n">{{ $m->details->count() }}</td>
                  <td class="n">{{ number_format($m->details->sum('qty')) }}</td>
                  <td><span class="wpill {{ $cls }}">{{ $lbl }}</span></td>
                  <td><span class="wl-act">
                    <a href="{{ route('wms.print.outbound', $m->id) }}" target="_blank" class="mz-btn" title="Print"><i class="mdi mdi-printer"></i></a>
                    @if(!$pl)
                      <a href="{{ route('outbound.create-picklist', $m->id) }}" class="mz-btn go">Create picklist</a>
                      <a href="{{ route('outbound.edit', $m->id) }}" class="mz-btn"><i class="mdi mdi-pencil"></i></a>
                      <form action="{{ route('outbound.destroy', $m->id) }}" method="POST" style="display:inline" onsubmit="return confirm('Delete outbound {{ $m->doc_number }}?')">
                        @csrf @method('DELETE')
                        <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
                        <button type="submit" class="mz-btn dz"><i class="mdi mdi-delete"></i></button>
                      </form>
                    @elseif(!$pk)
                      <a href="{{ route('picklist.view', $pl->id) }}" class="mz-btn go">Picklist</a>
                    @else
                      <a href="{{ route($pk->status === 'Complete' ? 'picking.view' : 'picking.edit', $pk->id) }}" class="mz-btn go">{{ $pk->status === 'Complete' ? 'Picking' : 'Pick' }}</a>
                    @endif
                    <a href="{{ route('outbound.view', $m->id) }}" class="mz-btn">View</a>
                  </span></td>
                </tr>
              @endforeach
              <tr class="wl-none"><td colspan="8" class="mz-empty">{{ $masters->isEmpty() ? 'No outbound orders yet.' : 'No outbound matches.' }}</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
