@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php
    $dec = (int) ($currencyDecimals ?? 2);
    $m = fn ($v) => number_format((float) $v, $dec);
    $names = fn ($rel) => $rel instanceof \Illuminate\Support\Collection ? $rel->pluck('name')->filter()->implode(', ') : (string) ($rel->name ?? '');
    $pill = ['Pending' => 'pend', 'Approved' => 'ok', 'Rejected' => 'bad', 'Cancelled' => 'bad'][$results->status ?? ''] ?? 'mute';
    $fromCancel = request('from') === 'cancel';
@endphp
<style>
  .pill.pend { background:var(--amber-soft); color:var(--amber); } .pill.bad { background:var(--bad-soft); color:var(--bad); } .pill.mute { background:#eceef2; color:#4b5563; }
  .ev-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); }
  .ev-grid > div { padding:12px 14px; border-right:1px solid var(--line); border-bottom:1px solid var(--line); }
  .ev-grid h4 { margin:0 0 6px; font-size:.66rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); }
  .ev-dl { display:grid; grid-template-columns:auto 1fr; gap:3px 12px; margin:0; font-size:.84rem; }
  .ev-dl dt { color:var(--muted); font-weight:500; } .ev-dl dd { margin:0; font-weight:600; text-align:right; }
  .ev-docs { display:grid; grid-template-columns:repeat(auto-fill, minmax(220px, 1fr)); gap:12px; padding:14px; }
  .ev-doc { border:1px solid var(--line); border-radius:12px; overflow:hidden; background:#fafbff; display:block; }
  .ev-doc img { width:100%; height:220px; object-fit:contain; display:block; background:#fff; }
  .ev-doc span { display:block; padding:6px 10px; font-size:.74rem; color:var(--muted); border-top:1px solid var(--line); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
  .mz-hb.danger { background:#fff; color:var(--bad) !important; border-color:#fff; }
  .ev-note { font-size:.84rem; white-space:pre-wrap; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      @if(!$results)
        <div class="mz-alert err">Expense not found.</div>
      @else
      <div class="mz-hero">
        <div>
          <h1>{{ $results->invoice_no }} &middot; {{ $names($results->expense) ?: 'Expense' }}</h1>
          <p>{{ $names($results->user) }} &middot; {{ sys_date($results->in_date) }} &middot; <span class="pill {{ $pill }}" style="vertical-align:1px">{{ $results->status }}</span></p>
        </div>
        <div class="mz-right">
          @if(!empty($canCancel))
            <button type="button" class="mz-hb danger" data-toggle="modal" data-target="#cancelReasonModal" data-bs-toggle="modal" data-bs-target="#cancelReasonModal"><i class="mdi mdi-close-circle-outline"></i> Cancel expense</button>
          @endif
          @include('partials.back-link', ['url' => $fromCancel ? route('expense-cancel-list') : url('expense-report')])
        </div>
      </div>

      @if($message = Session::get('success'))<div class="mz-alert ok">{{ $message }}</div>@endif
      @if($message = Session::get('error'))<div class="mz-alert err">{{ $message }}</div>@endif
      @if($message = Session::get('info'))<div class="mz-alert info">{{ $message }}</div>@endif

      <div class="mz-kpis">
        <div class="mz-kpi"><span>Amount</span><b>{{ $m($results->amount) }}</b><small>before VAT</small></div>
        <div class="mz-kpi"><span>VAT</span><b>{{ $m($results->vat_amount) }}</b><small>{{ (float) $results->vat_amount > 0 ? 'claimed as input VAT' : 'no VAT' }}</small></div>
        <div class="mz-kpi good"><span>Total</span><b>{{ $m($results->total_amount) }}</b><small>owed to the salesman</small></div>
        <div class="mz-kpi"><span>Documents</span><b>{{ $results->documents->count() }}</b><small>bills / photos attached</small></div>
      </div>

      <div class="mz-card" style="overflow:hidden">
        <div class="mz-card-h"><h3>Details</h3></div>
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
          <div><h4>Approval</h4><dl class="ev-dl">
            <dt>Status</dt><dd><span class="pill {{ $pill }}">{{ $results->status }}</span></dd>
            @if($results->reversal_invoice_no)<dt>Reversal</dt><dd>{{ $results->reversal_invoice_no }}</dd>@endif
          </dl>
            @if($results->approved_reason)<div class="ev-note" style="margin-top:6px"><span class="mz-sub">Approval note:</span> {{ $results->approved_reason }}</div>@endif
            @if($results->rejected_reason)<div class="ev-note" style="margin-top:6px;color:var(--bad)"><span class="mz-sub">Rejected:</span> {{ $results->rejected_reason }}</div>@endif
          </div>
          @if(!empty($results->remarks))
          <div><h4>Remarks</h4><div class="ev-note">{{ $results->remarks }}</div></div>
          @endif
        </div>
      </div>

      {{-- (2026-11-22) documents with "Add documents" --}}
      @include('partials.expense-docs', ['results' => $results])
      @endif
    </div>
  </div>
</div>

@if($results && !empty($canCancel))
<div class="modal fade mz-modal" id="cancelReasonModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <form method="POST" id="cancelForm" action="{{ route('expense-cancel-submit', $results->id) }}">
      @csrf
      <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Cancel expense {{ $results->invoice_no }}</h5>
          <button type="button" class="close" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close">&times;</button>
        </div>
        <div class="modal-body">
          <p style="font-size:.84rem;color:#5b5873">This reverses its GL entries ({{ $m($results->total_amount) }}) and removes it from the integration. It cannot be undone.</p>
          <div class="form-group">
            <label>Cancellation date</label>
            <input type="date" name="cancel_date" class="form-control" required readonly value="{{ \Carbon\Carbon::parse($results->in_date)->format('Y-m-d') }}">
          </div>
          <div class="form-group">
            <label for="cancel_reason">Reason *</label>
            <textarea name="cancel_reason" id="cancel_reason" class="form-control" rows="3" maxlength="255" required placeholder="Why is this expense being cancelled?"></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-dismiss="modal" data-bs-dismiss="modal">Close</button>
          <button type="submit" class="btn btn-danger" id="cancelBtn"><i class="mdi mdi-check"></i> Confirm cancellation</button>
        </div>
      </div>
    </form>
  </div>
</div>
<script>
  document.getElementById('cancelForm').addEventListener('submit', function () { var b = document.getElementById('cancelBtn'); b.disabled = true; b.textContent = 'Cancelling…'; });
</script>
@endif
@endsection
