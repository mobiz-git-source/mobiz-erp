@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php
    $dec = (int) ($currencyDecimals ?? 2);
    $m = fn ($v) => number_format((float) $v, $dec);
    $names = fn ($rel) => $rel instanceof \Illuminate\Support\Collection ? $rel->pluck('name')->filter()->implode(', ') : (string) ($rel->name ?? '');
    $glIssues = $glIssues ?? [];
@endphp
<style>
  .ev-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); }
  .ev-grid > div { padding:12px 14px; border-right:1px solid var(--line); border-bottom:1px solid var(--line); }
  .ev-grid h4 { margin:0 0 6px; font-size:.66rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); }
  .ev-dl { display:grid; grid-template-columns:auto 1fr; gap:3px 12px; margin:0; font-size:.84rem; }
  .ev-dl dt { color:var(--muted); font-weight:500; } .ev-dl dd { margin:0; font-weight:600; text-align:right; }
  .ev-note { font-size:.84rem; white-space:pre-wrap; }
  .ev-docs { display:grid; grid-template-columns:repeat(auto-fill, minmax(220px, 1fr)); gap:12px; padding:14px; }
  .ev-doc { border:1px solid var(--line); border-radius:12px; overflow:hidden; background:#fafbff; display:block; }
  .ev-doc img { width:100%; height:240px; object-fit:contain; display:block; background:#fff; }
  .ev-doc span { display:block; padding:6px 10px; font-size:.74rem; color:var(--muted); border-top:1px solid var(--line); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
  .ap-box { padding:14px; }
  .ap-box label { display:block; font-size:.66rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); margin-bottom:4px; }
  .ap-box textarea { width:100%; border:1px solid #e3e7ef; border-radius:10px; padding:9px 11px; font-size:.86rem; min-height:80px; }
  .ap-box textarea:focus { outline:none; border-color:var(--accent); box-shadow:var(--mz-focus-ring); }
  .ap-box small { color:var(--muted); font-size:.74rem; }
  .ap-btns { display:flex; gap:8px; margin-top:10px; flex-wrap:wrap; }
  .ap-btns button { height:38px; padding:0 18px; border-radius:9px; font-weight:600; font-size:.86rem; cursor:pointer; display:inline-flex; align-items:center; gap:5px; }
  .ap-ok { background:var(--good); border:1px solid var(--good); color:#fff; }
  .ap-ok[disabled] { opacity:.55; cursor:not-allowed; }
  .ap-no { background:#fff; border:1px solid #f3d3d3; color:var(--bad); }
  .ap-no:hover { background:var(--bad-soft); }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      @if(!$results)
        <div class="mz-hero"><div><h1>Expense approval</h1></div><div class="mz-right">@include('partials.back-link', ['url' => url('pending-expense')])</div></div>
        <div class="mz-alert info">This expense is no longer waiting for approval. It may have already been approved or rejected.</div>
      @else
      <div class="mz-hero">
        <div>
          <h1>{{ $results->invoice_no }} &middot; {{ $names($results->expense) ?: 'Expense' }}</h1>
          <p>{{ $names($results->user) }}@if($names($results->van)) &middot; {{ $names($results->van) }}@endif &middot; {{ sys_date($results->in_date) }} &middot; waiting for approval</p>
        </div>
        <div class="mz-right">@include('partials.back-link', ['url' => url('pending-expense')])</div>
      </div>

      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
      @if(session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif
      @if ($errors->any())<div class="mz-alert err"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
      @if($glIssues)
        <div class="mz-alert err"><b>Cannot be approved yet:</b><ul>@foreach($glIssues as $i)<li>{{ $i }}</li>@endforeach</ul></div>
      @endif

      <div class="mz-kpis">
        <div class="mz-kpi"><span>Amount</span><b>{{ $m($results->amount) }}</b><small>before VAT</small></div>
        <div class="mz-kpi"><span>VAT</span><b>{{ $m($results->vat_amount) }}</b><small>{{ (float) $results->vat_amount > 0 ? 'claimed as input VAT' : 'no VAT' }}</small></div>
        <div class="mz-kpi good"><span>Total</span><b>{{ $m($results->total_amount) }}</b><small>owed to the salesman</small></div>
        <div class="mz-kpi"><span>Documents</span><b>{{ $results->documents->count() }}</b><small>{{ $results->documents->count() ? 'see below' : 'no bill attached' }}</small></div>
      </div>

      <div class="mz-card" style="overflow:hidden">
        <div class="ev-grid">
          <div><h4>Expense</h4><dl class="ev-dl">
            <dt>No</dt><dd>{{ $results->invoice_no }}</dd>
            <dt>Date</dt><dd>{{ sys_date($results->in_date) }}</dd>
            <dt>Type</dt><dd>{{ $names($results->expense) ?: '–' }}</dd>
          </dl></div>
          <div><h4>Booked by</h4><dl class="ev-dl">
            <dt>Salesman</dt><dd>{{ $names($results->user) ?: '–' }}</dd>
            <dt>Van</dt><dd>{{ $names($results->van) ?: '–' }}</dd>
          </dl></div>
          <div><h4>Description</h4><div class="ev-note">{{ $results->description ?: '–' }}</div></div>
        </div>

        <form id="approveForm" action="{{ route('expense.view.update') }}" method="post" class="ap-box">
          @csrf
          <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
          <input type="hidden" name="id" value="{{ $results->id }}">
          <label for="reason">Note / reason</label>
          <textarea name="reason" id="reason" placeholder="Optional when approving, required when rejecting">{{ old('reason') }}</textarea>
          <div class="ap-btns">
            <button type="submit" id="approveBtn" class="ap-ok" @disabled($glIssues)><i class="mdi mdi-check"></i> Approve {{ $m($results->total_amount) }}</button>
            <button type="button" id="rejectBtn" class="ap-no"><i class="mdi mdi-close"></i> Reject</button>
          </div>
        </form>
      </div>

      {{-- (2026-11-22) documents with "Add documents" --}}
      @include('partials.expense-docs', ['results' => $results])
      @endif
    </div>
  </div>
</div>
@endsection

@section('script')
@if($results)
<script>
(function () {
  var form = document.getElementById('approveForm'), approveBtn = document.getElementById('approveBtn'), rejectBtn = document.getElementById('rejectBtn'), submitting = false;
  function lock(btn) { submitting = true; approveBtn.disabled = true; rejectBtn.disabled = true; btn.textContent = 'Processing…'; }
  form.addEventListener('submit', function (e) { if (submitting || approveBtn.disabled) { e.preventDefault(); return false; } lock(approveBtn); });
  rejectBtn.addEventListener('click', function () {
    if (submitting) { return; }
    var reason = document.getElementById('reason');
    if (!reason.value.trim()) { alert('Please write the reason for rejecting.'); reason.focus(); return; }
    if (!confirm('Reject this expense?')) { return; }
    var h = form.querySelector('input[name="action"]');
    if (!h) { h = document.createElement('input'); h.type = 'hidden'; h.name = 'action'; form.appendChild(h); }
    h.value = 'reject';
    lock(rejectBtn);
    form.submit();
  });
})();
</script>
@endif
@endsection
