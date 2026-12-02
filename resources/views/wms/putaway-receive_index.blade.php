@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Receipts</h1><p>Goods received against ASNs — put them away into bins</p></div>
        <div class="mz-right"><a href="{{ route('asn.index') }}" class="mz-hb"><i class="mdi mdi-file-document"></i> ASNs</a></div>
      </div>
      @include('wms.partials-nav')
      @if(session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
      @if(session('info'))<div class="mz-alert ok">{{ session('info') }}</div>@endif
      @if($errors->any())<div class="mz-alert err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

      <div class="mz-card" style="overflow:hidden">
        <div class="wbar">
          <input type="text" class="fc grow" data-wl-q="rcTbl" placeholder="Search receipt, customer, reference, item…" autocomplete="off">
          <div class="wl-chips" data-wl-chips="rcTbl">
            <span class="wl-chip on" data-wl-st="">All</span><span class="wl-chip" data-wl-st="wait">Awaiting put away</span><span class="wl-chip" data-wl-st="confirm">To confirm to stock</span><span class="wl-chip" data-wl-st="2">In stock</span>
          </div>
          <span style="margin-left:auto" class="wl-sub" data-wl-count="rcTbl"></span>
        </div>
        <div class="mz-scroll">
          <table class="mz-tbl" id="rcTbl" data-wl>
            <thead><tr><th>Receipt</th><th>Received</th><th>Customer</th><th>Reference</th><th>Containers</th><th class="n">Lines</th><th class="n">Qty received</th><th>Status</th><th></th></tr></thead>
            <tbody>
              @foreach($receiveHeaders as $h)
                @php
                  $subs = $h->subheaders ?? collect(); $det = $subs->flatMap(fn ($s) => $s->details ?? collect());
                  $ctr = $subs->pluck('container_no')->filter()->unique()->implode(', ');
                  $be = $subs->pluck('be_no')->filter()->unique()->implode(', ');
                  $items = $det->map(fn ($d) => $d->product->name ?? '')->filter()->unique()->implode(' ');
                  $putQty = (float) $det->sum('putaway_qty');
                  $stage = $h->status == 2 ? '2' : ($putQty > 0 ? 'confirm' : 'wait');
                @endphp
                <tr data-st="{{ $stage }}">
                  <td><a class="lnk" href="{{ route('putaway.details', $h->id) }}">{{ $h->doc_number }}</a>@if($h->job_number)<div class="wl-sub">Job {{ $h->job_number }}</div>@endif</td>
                  <td>{{ sys_date($h->created_at) }}<div class="wl-sub">{{ $h->user->name ?? '' }}</div></td>
                  <td>{{ $h->customer->name ?? '—' }}</td>
                  <td>{{ $h->reference_no }}</td>
                  <td>{{ $ctr ?: '—' }}@if($be)<div class="wl-sub">BoE {{ $be }}</div>@endif<span style="display:none">{{ $items }}</span></td>
                  <td class="n">{{ $det->count() }}</td>
                  <td class="n">{{ number_format($det->sum('receive_qty')) }}@if($det->sum('damage_qty') > 0)<div class="wl-sub" style="color:#b91c1c">{{ number_format($det->sum('damage_qty')) }} damaged</div>@endif</td>
                  <td>@if($stage === '2')<span class="wpill ok">In stock</span>
                      @elseif($stage === 'confirm')<span class="wpill info">Put away {{ number_format($putQty) }} — confirm to stock</span>
                      @else<span class="wpill warn">Awaiting put away</span>@endif</td>
                  <td><span class="wl-act">
                    <a href="{{ route('wms.print.grn', $h->id) }}" target="_blank" class="mz-btn" title="Print"><i class="mdi mdi-printer"></i></a>
                    @if($stage === 'confirm')<a href="{{ route('putaway.details', $h->id) }}" class="mz-btn go">Confirm to stock</a>@endif
                    @if($h->status != 2)<a href="{{ route('putaway.create', $h->id) }}" class="mz-btn {{ $stage === 'confirm' ? '' : 'go' }}">Put away</a>
                      <a href="{{ route('receive.edit', $h->id) }}" class="mz-btn" title="Edit receipt"><i class="mdi mdi-pencil"></i></a>@endif
                    <a href="{{ route('putaway.details', $h->id) }}" class="mz-btn">Details</a>
                  </span></td>
                </tr>
              @endforeach
              <tr class="wl-none"><td colspan="9" class="mz-empty">{{ $receiveHeaders->isEmpty() ? 'Nothing received yet.' : 'No receipt matches.' }}</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
