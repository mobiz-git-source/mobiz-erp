@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Advance shipping notices</h1><p>Expected inbound shipments — confirm, receive, then put away</p></div>
        <div class="mz-right"><a href="{{ route('asn.create') }}" class="mz-hb solid"><i class="mdi mdi-plus"></i> New ASN</a></div>
      </div>
      @include('wms.partials-nav')
      @if(session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
      @if(session('info'))<div class="mz-alert ok">{{ session('info') }}</div>@endif
      @if($errors->any())<div class="mz-alert err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

      <div class="mz-card" style="overflow:hidden">
        <div class="wbar">
          <input type="text" class="fc grow" data-wl-q="asnTbl" placeholder="Search ASN, customer, reference, job…" autocomplete="off">
          <div class="wl-chips" data-wl-chips="asnTbl">
            <span class="wl-chip on" data-wl-st="">All</span><span class="wl-chip" data-wl-st="draft">Draft</span>
            <span class="wl-chip" data-wl-st="confirmed">To receive</span><span class="wl-chip" data-wl-st="received">To put away</span>
            <span class="wl-chip" data-wl-st="stored">Put away</span>
          </div>
          <span style="margin-left:auto" class="wl-sub" data-wl-count="asnTbl"></span>
        </div>
        <div class="mz-scroll">
          <table class="mz-tbl" id="asnTbl" data-wl>
            <thead><tr><th>ASN</th><th>Date</th><th>Customer</th><th>Reference</th><th>Job</th><th>Customs docs</th><th>Status</th><th></th></tr></thead>
            <tbody>
              @foreach($asns as $asn)
                @php
                  $rc = $receipts[$asn->id] ?? null;
                  [$st, $lbl, $cls] = $rc ? ($rc->status == 2 ? ['stored', 'Put away', 'ok'] : ['received', 'Received', 'warn'])
                                          : ($asn->status == 2 ? ['confirmed', 'Confirmed', 'info'] : ['draft', 'Draft', '']);
                @endphp
                <tr data-st="{{ $st }}">
                  <td><a class="lnk" href="{{ route('asn.view', $asn->id) }}">{{ $asn->doc_number }}</a>@if($asn->our_reference)<div class="wl-sub">{{ $asn->our_reference }}</div>@endif</td>
                  <td>{{ sys_date($asn->created_at) }}</td>
                  <td>{{ $asn->customer->name ?? '—' }}</td>
                  <td>{{ $asn->reference_no }}</td>
                  <td>{{ $asn->job_number }}</td>
                  <td>{{ $asn->customs_doc_required }}</td>
                  <td><span class="wpill {{ $cls }}">{{ $lbl }}</span></td>
                  <td><span class="wl-act">
                    <a href="{{ route('wms.print.asn', $asn->id) }}" target="_blank" class="mz-btn" title="Print"><i class="mdi mdi-printer"></i></a>
                    @if($asn->status == 1)
                      <a href="{{ route('asn.edit', $asn->id) }}" class="mz-btn"><i class="mdi mdi-pencil"></i></a>
                      <a href="{{ route('asn.confirm', $asn->id) }}" class="mz-btn go">Confirm</a>
                    @elseif(!$rc)
                      <a href="{{ route('asn.receive', $asn->id) }}" class="mz-btn go">Receive</a>
                    @elseif($rc->status == 1)
                      <a href="{{ route('putaway.create', $rc->id) }}" class="mz-btn go">Put away</a>
                    @endif
                    <a href="{{ route('asn.view', $asn->id) }}" class="mz-btn">View</a>
                  </span></td>
                </tr>
              @endforeach
              <tr class="wl-none"><td colspan="8" class="mz-empty">{{ $asns->isEmpty() ? 'No ASNs yet.' : 'No ASN matches.' }}</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
