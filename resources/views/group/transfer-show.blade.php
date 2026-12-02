@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
{{-- (2026-11-25) One group fund transfer: details, approve / reject / withdraw, cancel, and the entries in both companies --}}
@php
  $m = fn ($v) => number_format((float) $v, $dec);
  $T = \App\Http\Controllers\GroupController::TYPES; $S = \App\Http\Controllers\GroupController::STATUSES;
  $stCls = ['pending' => 'warn', 'posted' => 'ok', 'rejected' => 'bad', 'withdrawn' => '', 'cancelled' => 'bad'];
  $fb = $banks[$t->from_bank_id] ?? null; $tb = $banks[$t->to_bank_id] ?? null;
  $mine = (int) $t->created_by === (int) auth()->id();
@endphp
<style>
  .ft-dl { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:12px 18px; padding:14px; }
  .ft-dl div span { display:block; font-size:.66rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); }
  .ft-dl div b { font-size:.9rem; font-weight:600; }
  @media (max-width:900px) { .ft-dl { grid-template-columns:repeat(2,minmax(0,1fr)); } }
  .ft-act { display:flex; flex-wrap:wrap; gap:10px; align-items:flex-end; padding:12px 14px; border-top:1px solid var(--line); background:#fafbff; }
  .ft-act .fc { height:34px; border:1px solid #e3e7ef; border-radius:9px; padding:0 9px; font-size:.82rem; background:#fff; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>{{ $t->transfer_no }} · {{ $T[$t->transfer_type] ?? $t->transfer_type }}</h1><p>{{ $cos[$t->from_store_id]->name ?? '?' }} → {{ $cos[$t->to_store_id]->name ?? '?' }} · {{ sys_date($t->transfer_date) }}</p></div>
        <div class="mz-right"><span class="wpill {{ $stCls[$t->status] ?? '' }}" style="font-size:.8rem;padding:4px 12px">{{ $S[$t->status] ?? $t->status }}</span></div>
      </div>
      @include('group.nav')
      <div class="mz-card" style="overflow:hidden;margin-bottom:14px">
        <div class="ft-dl">
          <div><span>From</span><b>{{ $cos[$t->from_store_id]->name ?? '?' }}</b><div class="mz-sub">{{ $fb->bank_name ?? 'bank #' . $t->from_bank_id }}</div></div>
          <div><span>Sent</span><b>{{ number_format($t->from_amount, 2) }} {{ $t->from_currency }}</b><div class="mz-sub">rate {{ rtrim(rtrim(number_format($t->from_rate, 6), '0'), '.') }}{{ $t->charges > 0 ? ' · charges ' . number_format($t->charges, 2) : '' }}</div></div>
          <div><span>To</span><b>{{ $cos[$t->to_store_id]->name ?? '?' }}</b><div class="mz-sub">{{ $tb->bank_name ?? 'bank #' . $t->to_bank_id }}</div></div>
          <div><span>Received</span><b>{{ number_format($t->to_amount, 2) }} {{ $t->to_currency }}</b><div class="mz-sub">rate {{ rtrim(rtrim(number_format($t->to_rate, 6), '0'), '.') }}</div></div>
          <div><span>Booked amount</span><b>{{ $m($t->base_amount) }} {{ $g->currency ?: 'AED' }}</b></div>
          <div><span>Reference</span><b>{{ $t->reference ?: '—' }}</b>@if($link)<div class="mz-sub">moves <a href="{{ route('group.transfer.show', $link->id) }}">{{ $link->transfer_no }}</a></div>@endif</div>
          <div><span>Entered by</span><b>{{ $users[$t->created_by] ?? '—' }}</b><div class="mz-sub">{{ $t->created_at ? sys_date($t->created_at) . ' ' . substr($t->created_at, 11, 5) : '' }}</div></div>
          <div><span>Approved by</span><b>{{ $users[$t->approved_by] ?? '—' }}</b><div class="mz-sub">{{ $t->approved_at ? sys_date($t->approved_at) . ' ' . substr($t->approved_at, 11, 5) : '' }}</div></div>
          <div style="grid-column:1/-1"><span>Purpose</span><b style="white-space:pre-line">{{ $t->purpose }}</b></div>
          @if($t->reject_reason)<div style="grid-column:1/-1"><span>{{ $t->status === 'withdrawn' ? 'Withdrawn' : 'Rejected' }} by {{ $users[$t->rejected_by] ?? '' }}</span><b>{{ $t->reject_reason }}</b></div>@endif
          @if($t->status === 'cancelled')<div style="grid-column:1/-1"><span>Cancelled on {{ sys_date($t->cancel_date) }} by {{ $users[$t->cancelled_by] ?? '' }}</span><b>{{ $t->cancel_reason }}</b></div>@endif
        </div>

        @if($t->status === 'pending')
          <div class="ft-act">
            @if($canApprove && !$mine)
              <form method="POST" action="{{ route('group.transfer.approve', $t->id) }}" onsubmit="return confirm('Approve {{ $t->transfer_no }} and post it in both companies?')">@csrf<button class="mz-btn primary" style="height:34px;padding:0 16px"><i class="mdi mdi-check"></i> Approve and post</button></form>
              <form method="POST" action="{{ route('group.transfer.reject', $t->id) }}" style="display:flex;gap:8px">@csrf<input class="fc" name="reason" placeholder="Why it is rejected" required style="min-width:240px"><button class="mz-btn warn" style="height:34px">Reject</button></form>
            @elseif($mine)
              <span class="mz-sub" style="align-self:center">Waiting for another group user to approve.</span>
              <form method="POST" action="{{ route('group.transfer.reject', $t->id) }}" onsubmit="return confirm('Withdraw {{ $t->transfer_no }}?')">@csrf<button class="mz-btn warn" style="height:34px">Withdraw</button></form>
            @else
              <span class="mz-sub">Waiting for approval by a user with Group › Approve fund transfers.</span>
            @endif
          </div>
        @elseif($t->status === 'posted' && $canApprove)
          <div class="ft-act">
            <form method="POST" action="{{ route('group.transfer.cancel', $t->id) }}" style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end" onsubmit="return confirm('Cancel {{ $t->transfer_no }}? Reversing entries are posted in both companies.')">
              @csrf
              <div><div class="mz-sub">Cancel date</div><input type="date" class="fc" name="cancel_date" value="{{ date('Y-m-d') }}" min="{{ $t->transfer_date }}"></div>
              <input class="fc" name="reason" placeholder="Why it is cancelled" required style="min-width:260px">
              <button class="mz-btn warn" style="height:34px">Cancel transfer</button>
            </form>
            @if($t->transfer_type === 'allocation')<a class="mz-btn" style="height:34px" href="{{ route('group.transfer.create', ['link' => $t->id]) }}">Return or move these funds</a>@endif
          </div>
        @endif
      </div>

      <div class="mz-card" style="overflow:hidden">
        <div class="mz-card-h"><h3>Entries in each company</h3><small>{{ $lines->isEmpty() ? 'posted when approved' : 'journal ' . $t->from_group_no . ' / ' . $t->to_group_no }}</small></div>
        <div class="mz-scroll"><table class="mz-tbl">
          <thead><tr><th>Company</th><th>Date</th><th>Account</th><th class="n">Debit</th><th class="n">Credit</th><th>Entry</th></tr></thead>
          <tbody>
            @forelse($lines as $l)
              <tr><td>{{ $cos[$l->store_id]->name ?? '' }}</td><td>{{ sys_date($l->date) }}</td><td>{{ $l->Code }} · {{ $l->name }}</td>
                <td class="n">{{ $l->dr > 0 ? $m($l->dr) : '' }}</td><td class="n">{{ $l->cr > 0 ? $m($l->cr) : '' }}</td>
                <td>{{ $l->transaction_type === 'Inter-company Transfer Cancel' ? 'Cancel' : 'Transfer' }}</td></tr>
            @empty
              <tr><td colspan="6" class="mz-empty">Nothing is posted yet.</td></tr>
            @endforelse
          </tbody>
        </table></div>
      </div>
    </div>
  </div>
</div>
@endsection
