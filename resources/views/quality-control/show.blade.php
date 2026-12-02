@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('quality-control.partials.qc-style')
@php
  $qc = $qualityControl;
  $details = $qc->details;
  $total = $details->count(); $pass = $details->where('result', 'Pass')->count(); $fail = $total - $pass;
  $st = ['Approved' => ['ok', 'Approved'], 'Rejected' => ['bad', 'Rejected']][$qc->status] ?? ['warn', 'On hold'];
  $doc = $qc->form_doc_id ? \DB::table('qc_form_documents')->where('id', $qc->form_doc_id)->first() : null;
  $d = fn ($v) => $v ? sys_date(\Carbon\Carbon::parse($v)->toDateString()) : '—';
  $exp = $qc->expiry_date ? \Carbon\Carbon::parse($qc->expiry_date) : null;
  $daysLeft = $exp ? now()->startOfDay()->c2DiffInDays($exp, false) : null;
@endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz qc">
      <div class="mz-hero">
        <div><h1>QC {{ $qc->qc_number }} <span class="qp {{ $st[0] }}" style="font-size:.8rem;vertical-align:middle">{{ $st[1] }}</span></h1>
          <p>{{ optional($qc->parameterType)->name ?? 'QC' }} · {{ optional($qc->product)->name ?? '' }}</p></div>
        <div class="mz-right">
          <a class="mz-hb" href="{{ route('quality-control.edit', $qc->id) }}"><i class="mdi mdi-pencil-outline"></i> Edit</a>
          <a class="mz-hb solid" target="_blank" href="{{ route('quality-control.print', $qc->id) }}"><i class="mdi mdi-printer"></i> Print</a>
          @include('partials.back-link', ['url' => route('quality-control.index')])
        </div>
      </div>
      @if(session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
      @if(!$doc)<div class="mz-alert err">This record has no form document (number / revision), so it cannot be printed. Check its location, define the form under <a href="{{ route('qc.forms') }}">QC form documents</a>, then edit and save it.</div>@endif

      <div class="mz-kpis" style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin-bottom:14px">
        <div class="mz-kpi"><span>Parameters</span><b>{{ $total }}</b></div>
        <div class="mz-kpi"><span>Passed</span><b style="color:#047857">{{ $pass }}</b></div>
        <div class="mz-kpi"><span>Failed</span><b style="color:{{ $fail ? '#b91c1c' : 'inherit' }}">{{ $fail }}</b></div>
        <div class="mz-kpi"><span>Shelf life left</span><b style="color:{{ $daysLeft !== null && $daysLeft < 0 ? '#b91c1c' : 'inherit' }}">{{ $daysLeft === null ? '—' : ($daysLeft < 0 ? 'Expired' : $daysLeft . ' days') }}</b></div>
      </div>

      <div class="mz-card" style="overflow:hidden;margin-bottom:14px">
        <div class="sec-h"><i class="mdi mdi-clipboard-text-outline"></i> Inspection details</div>
        <div class="dg">
          <div><span>QC type</span><b>{{ optional($qc->parameterType)->name ?? '—' }}</b></div>
          <div><span>Date &amp; time</span><b>{{ $qc->date_time ? $d($qc->date_time) . ' ' . \Carbon\Carbon::parse($qc->date_time)->format('H:i') : '—' }}</b></div>
          <div><span>Location</span><b>{{ $qc->location_code ? 'Location ' . $qc->location_code : '—' }}</b></div>
          <div><span>Reference</span><b>{{ $qc->reference ?: '—' }}</b></div>
          <div class="w2"><span>Product</span><b>{{ optional($qc->product)->name ?? '—' }}</b></div>
          <div><span>Quantity</span><b>{{ rtrim(rtrim(number_format((float) $qc->quantity, 3), '0'), '.') }} {{ optional($qc->unitdata)->name }}</b></div>
          <div><span>Batch / lot no.</span><b>{{ $qc->batch_lot_no ?: '—' }}</b></div>
          <div class="w2"><span>Supplier</span><b>{{ optional($qc->supplier)->name ?? '—' }}</b></div>
          <div><span>Country of origin</span><b>{{ optional($qc->country)->name ?? '—' }}</b></div>
          <div><span>Inspector</span><b>{{ optional($qc->qcInspector)->name ?? '—' }}</b></div>
          <div><span>Production date</span><b>{{ $d($qc->production_date) }}</b></div>
          <div><span>Expiry date</span><b>{{ $d($qc->expiry_date) }}</b></div>
          <div class="w2"><span>Printed form</span><b>@if($doc){{ $doc->doc_no }} · Rev {{ $doc->rev_no }}{{ $doc->effective_date ? ' · effective ' . sys_date($doc->effective_date) : '' }}@else<span style="color:#b91c1c">Not set</span>@endif</b></div>
          @if($qc->remarks)<div style="grid-column:1/-1;border-right:0"><span>Narration</span><b style="font-weight:600">{{ $qc->remarks }}</b></div>@endif
        </div>
      </div>

      <div class="mz-card" style="overflow:hidden">
        <div class="sec-h"><i class="mdi mdi-format-list-checks"></i> Checklist <small>· {{ $total }} parameter{{ $total === 1 ? '' : 's' }}</small></div>
        <div class="mz-scroll">
          <table class="ck">
            <thead><tr><th style="width:34px">#</th><th>Parameter</th><th>Specification / expectation</th><th>Observed</th><th>Result</th><th>Remarks</th></tr></thead>
            <tbody>
            @forelse($details as $i => $dt)
              <tr class="{{ $dt->result === 'Fail' ? 'failed' : '' }}">
                <td style="color:var(--muted)">{{ $i + 1 }}</td>
                <td><b>{{ optional($dt->parameter)->parameter ?? '—' }}</b></td>
                <td class="spec">{{ optional($dt->parameter)->spec_expectation ?: '—' }}</td>
                <td>{{ $dt->observed_value !== null && $dt->observed_value !== '' ? $dt->observed_value : '—' }}</td>
                <td><span class="qp {{ $dt->result === 'Pass' ? 'ok' : 'bad' }}">{{ $dt->result === 'Pass' ? 'Pass' : 'Fail' }}</span></td>
                <td>{{ $dt->remarks ?: '' }}</td>
              </tr>
            @empty
              <tr><td colspan="6" class="mz-empty">No checklist results recorded.</td></tr>
            @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
