@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
{{-- (2026-11-25) Group fund transfers register --}}
@php
  $m = fn ($v) => number_format((float) $v, $dec);
  $T = \App\Http\Controllers\GroupController::TYPES; $S = \App\Http\Controllers\GroupController::STATUSES;
  $stCls = ['pending' => 'warn', 'posted' => 'ok', 'rejected' => 'bad', 'withdrawn' => '', 'cancelled' => 'bad'];
@endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Fund transfers</h1><p>Allocations, returns and re-allocations between the group bank and the companies</p></div>
        <div class="mz-right"><a href="{{ route('group.transfer.create') }}" class="mz-hb solid"><i class="mdi mdi-plus"></i> New fund transfer</a></div>
      </div>
      @include('group.nav')
      <div class="mz-card" style="overflow:hidden">
        <form class="wbar" method="GET">
          <select name="status" class="fc"><option value="">All statuses</option>@foreach($S as $k => $l)<option value="{{ $k }}" @selected(($f['status'] ?? '') === $k)>{{ $l }}</option>@endforeach</select>
          <select name="company" class="fc"><option value="">All companies</option>@foreach($cos as $id => $c)<option value="{{ $id }}" @selected(($f['company'] ?? '') == $id)>{{ $c->name }}</option>@endforeach</select>
          <input type="date" name="from" class="fc" value="{{ $f['from'] ?? '' }}" title="From date"><input type="date" name="to" class="fc" value="{{ $f['to'] ?? '' }}" title="To date">
          <button class="mz-btn primary" style="height:34px">Show</button>
          <input type="text" class="fc grow" data-wl-q="ftTbl" placeholder="Search no., company, bank, purpose…" autocomplete="off" style="margin-left:auto">
          <span class="wl-sub" data-wl-count="ftTbl"></span>
        </form>
        <div class="mz-scroll">
          <table class="mz-tbl" id="ftTbl" data-wl>
            <thead><tr><th>No.</th><th>Date</th><th>Type</th><th>From</th><th>To</th><th class="n">Amount</th><th>Purpose</th><th>By</th><th>Status</th><th></th></tr></thead>
            <tbody>
              @foreach($rows as $t)
                @php $fb = $banks[$t->from_bank_id] ?? null; $tb = $banks[$t->to_bank_id] ?? null; @endphp
                <tr data-st="{{ $t->status }}">
                  <td><a class="lnk" href="{{ route('group.transfer.show', $t->id) }}">{{ $t->transfer_no }}</a>@if($t->reference)<div class="wl-sub">{{ $t->reference }}</div>@endif</td>
                  <td>{{ sys_date($t->transfer_date) }}</td>
                  <td>{{ $T[$t->transfer_type] ?? $t->transfer_type }}</td>
                  <td>{{ $cos[$t->from_store_id]->name ?? '?' }}<div class="wl-sub">{{ $fb->bank_name ?? '' }}</div></td>
                  <td>{{ $cos[$t->to_store_id]->name ?? '?' }}<div class="wl-sub">{{ $tb->bank_name ?? '' }}</div></td>
                  <td class="n">{{ $m($t->base_amount) }}@if($t->from_currency && $t->from_rate != 1)<div class="wl-sub">{{ number_format($t->from_amount, 2) }} {{ $t->from_currency }}</div>@endif</td>
                  <td class="wrap">{{ \Illuminate\Support\Str::limit($t->purpose, 80) }}</td>
                  <td>{{ $users[$t->created_by] ?? '' }}@if($t->approved_by)<div class="wl-sub">approved {{ $users[$t->approved_by] ?? '' }}</div>@endif</td>
                  <td><span class="wpill {{ $stCls[$t->status] ?? '' }}">{{ $S[$t->status] ?? $t->status }}</span></td>
                  <td><span class="wl-act"><a href="{{ route('group.transfer.show', $t->id) }}" class="mz-btn go">{{ $t->status === 'pending' && $canApprove ? 'Review' : 'Open' }}</a></span></td>
                </tr>
              @endforeach
              <tr class="wl-none"><td colspan="10" class="mz-empty">{{ $rows->isEmpty() ? 'No fund transfers with these filters.' : 'No transfer matches.' }}</td></tr>
            </tbody>
            @if($rows->where('status', 'posted')->count())
              <tfoot><tr><td colspan="5">Posted total</td><td class="n">{{ $m($rows->where('status', 'posted')->sum('base_amount')) }}</td><td colspan="4"></td></tr></tfoot>
            @endif
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
