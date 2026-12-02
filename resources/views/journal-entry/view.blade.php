@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php
    $dec = (int) ($currencyDecimals ?? 2);
    $m = fn ($v) => number_format((float) $v, $dec);
    $entries = $journal->entries;
    $dr = $entries->where('posting_type', 'debit')->sum('local_amount');
    $cr = $entries->where('posting_type', 'credit')->sum('local_amount');
    $cx = (int) $journal->status === 0;
    $fx = (float) $journal->ex_rate != 1;
@endphp
<style>
  .jv-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(170px, 1fr)); gap:14px 18px; padding:14px 16px; }
  .jv-f span { display:block; font-size:.64rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); margin-bottom:3px; }
  .jv-f b { font-size:.9rem; font-weight:600; }
  .jv-nar { padding:0 16px 14px; font-size:.85rem; color:#374151; white-space:pre-line; }
  .jv-nar span { display:block; font-size:.64rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); margin-bottom:3px; }
  .jl-pill { display:inline-block; padding:2px 9px; border-radius:999px; font-size:.7rem; font-weight:700; vertical-align:3px; margin-left:8px; }
  .jl-pill.ok { background:var(--good-soft); color:var(--good); } .jl-pill.bad { background:var(--bad-soft); color:var(--bad); }
  .jv-dr { color:#1d4ed8; } .jv-cr { color:#be185d; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div>
          <h1>{{ $journal->invoice_no }} @if($cx)<span class="jl-pill bad">Cancelled</span>@else<span class="jl-pill ok">Confirmed</span>@endif</h1>
          <p>Journal entry · {{ sys_date($journal->date) }}{{ $journal->reversal_invoice_no ? ' · reversed by ' . $journal->reversal_invoice_no : '' }}</p>
        </div>
        <div class="mz-right">
          <a href="{{ route('journal.create') }}" class="mz-hb"><i class="mdi mdi-plus"></i> New journal</a>
          @include('partials.back-link', ['url' => route('journal.index')])
        </div>
      </div>

      <div class="mz-card" style="margin-bottom:10px">
        <div class="mz-card-h"><h3>Details</h3></div>
        <div class="jv-grid">
          <div class="jv-f"><span>Date</span><b>{{ sys_date($journal->date) }}</b></div>
          <div class="jv-f"><span>Amount</span><b>{{ $m($journal->local_amount) }}</b></div>
          <div class="jv-f"><span>Currency</span><b>{{ $journal->currency->currency ?? '—' }}{{ $fx ? ' @ ' . $journal->ex_rate : '' }}</b></div>
          <div class="jv-f"><span>Lines</span><b>{{ $entries->count() }}</b></div>
        </div>
        @if($journal->narration)<div class="jv-nar"><span>Narration</span>{{ $journal->narration }}</div>@endif
      </div>

      <div class="mz-card" style="overflow:hidden">
        <div class="mz-card-h"><h3>Lines</h3></div>
        <div class="mz-scroll">
          <table class="mz-tbl">
            <thead><tr><th class="no">#</th><th>Account</th>@if($fx)<th class="n">Doc amount</th>@endif<th class="n">Debit</th><th class="n">Credit</th></tr></thead>
            <tbody>
              @foreach($entries as $e)
                @php $isDr = $e->posting_type === 'debit'; @endphp
                <tr>
                  <td class="no">{{ $loop->iteration }}</td>
                  <td class="wrap"><b>{{ $e->account->name ?? '—' }}</b><span class="mz-note">{{ $e->account->Code ?? '' }}</span></td>
                  @if($fx)<td class="n">{{ $e->currency->currency ?? '' }} {{ $m($e->doc_amount) }}</td>@endif
                  <td class="n jv-dr">{{ $isDr ? $m($e->local_amount) : '' }}</td>
                  <td class="n jv-cr">{{ $isDr ? '' : $m($e->local_amount) }}</td>
                </tr>
              @endforeach
            </tbody>
            <tfoot><tr><td colspan="{{ $fx ? 3 : 2 }}">Total</td><td class="n">{{ $m($dr) }}</td><td class="n">{{ $m($cr) }}</td></tr></tfoot>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
