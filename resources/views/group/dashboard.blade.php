@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
{{-- (2026-11-25) Group dashboard: banks of the group and its companies, funds out with each company, recent transfers --}}
@php
  $m = fn ($v) => abs((float) $v) < 0.005 ? '–' : number_format((float) $v, $dec);
  $T = \App\Http\Controllers\GroupController::TYPES; $S = \App\Http\Controllers\GroupController::STATUSES;
  $stCls = ['pending' => 'warn', 'posted' => 'ok', 'rejected' => 'bad', 'withdrawn' => '', 'cancelled' => 'bad'];
  $groupBank = ($banks[$g->id] ?? collect())->sum('balance');
  $allBank = collect($banks)->flatten(1)->sum('balance');
@endphp
<style>
  .gd-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(320px,1fr)); gap:14px; margin-bottom:14px; }
  .gd-co { border:1px solid var(--line); border-radius:14px; background:#fff; overflow:hidden; }
  .gd-co.grp { border-color:#c7d2fe; box-shadow:0 0 0 1px #e0e7ff inset; }
  .gd-co h3 { margin:0; padding:12px 14px; font-size:.95rem; font-weight:800; display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid var(--line); }
  .gd-co h3 small { font-size:.72rem; color:var(--muted); font-weight:600; }
  .gd-co table { width:100%; font-size:.82rem; border-collapse:collapse; }
  .gd-co td { padding:6px 14px; border-bottom:1px solid #f2f3f7; }
  .gd-co td.n { text-align:right; white-space:nowrap; font-variant-numeric:tabular-nums; }
  .gd-co tfoot td { font-weight:800; background:#fafbff; }
  .gd-out { padding:9px 14px; font-size:.8rem; background:#f8f9ff; color:#3730a3; font-weight:600; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>{{ $g->name }}</h1><p>Group dashboard · {{ $cos->count() - 1 }} member {{ $cos->count() - 1 === 1 ? 'company' : 'companies' }} · bank balances in {{ $g->currency ?: 'AED' }} as of {{ sys_date(now()) }}</p></div>
        <div class="mz-right"><a href="{{ route('group.transfer.create') }}" class="mz-hb solid"><i class="mdi mdi-plus"></i> New fund transfer</a></div>
      </div>
      @include('group.nav')
      @if($cos->count() < 2)<div class="mz-alert err">This group has no member companies yet. Mobiz links them in the admin site (Stores › Group).</div>@endif
      @if($setupMissing)<div class="mz-alert info">Group setup is not complete: no inter-company account yet for {{ implode(', ', array_slice($setupMissing, 0, 4)) }}{{ count($setupMissing) > 4 ? ' and ' . (count($setupMissing) - 4) . ' more' : '' }}. <a href="{{ route('group.setup') }}">Open Group setup</a></div>@endif

      <div class="mz-kpis">
        <div class="mz-kpi"><span>Group bank</span><b>{{ $m($groupBank) }}</b><small>in {{ $g->name }}</small></div>
        <div class="mz-kpi"><span>Funds out with companies</span><b>{{ $m(array_sum($out)) }}</b><small>allocated, not returned</small></div>
        <div class="mz-kpi"><span>All banks of the group</span><b>{{ $m($allBank) }}</b><small>group + companies</small></div>
        <div class="mz-kpi {{ $pending ? 'amber' : '' }}"><span>Waiting for approval</span><b>{{ $pending }}</b><small><a href="{{ route('group.transfers', ['status' => 'pending']) }}">open the list</a></small></div>
      </div>

      <div class="gd-grid">
        @foreach($cos as $id => $c)
          @php $bs = $banks[$id] ?? collect(); @endphp
          <div class="gd-co {{ $id == $g->id ? 'grp' : '' }}">
            <h3>{{ $c->name }} <small>{{ $id == $g->id ? 'group' : 'company' }}</small></h3>
            <table>
              <tbody>
                @forelse($bs as $b)
                  <tr><td>{{ $b->bank_name }}<div class="mz-sub">{{ $b->account_no }} {{ $b->currency }}</div></td><td class="n {{ $b->balance < 0 ? 'neg' : '' }}">{{ $m($b->balance) }}</td></tr>
                @empty
                  <tr><td colspan="2" class="mz-sub">No bank in Bank Master.</td></tr>
                @endforelse
              </tbody>
              <tfoot><tr><td>Total</td><td class="n">{{ $m($bs->sum('balance')) }}</td></tr></tfoot>
            </table>
            @if($id != $g->id)<div class="gd-out">Funds from the group: {{ $m($out[$id] ?? 0) }}</div>@endif
          </div>
        @endforeach
      </div>

      <div class="mz-card" style="overflow:hidden">
        <div class="mz-card-h"><h3>Recent fund transfers</h3><a class="mz-btn" href="{{ route('group.transfers') }}">All transfers</a></div>
        <div class="mz-scroll"><table class="mz-tbl">
          <thead><tr><th>No.</th><th>Date</th><th>Type</th><th>From → to</th><th class="n">Amount</th><th>Status</th></tr></thead>
          <tbody>
            @forelse($recent as $t)
              <tr><td><a class="lnk" href="{{ route('group.transfer.show', $t->id) }}">{{ $t->transfer_no }}</a></td><td>{{ sys_date($t->transfer_date) }}</td><td>{{ $T[$t->transfer_type] ?? $t->transfer_type }}</td>
                <td>{{ $cos[$t->from_store_id]->name ?? '?' }} → {{ $cos[$t->to_store_id]->name ?? '?' }}</td><td class="n">{{ $m($t->base_amount) }}</td>
                <td><span class="wpill {{ $stCls[$t->status] ?? '' }}">{{ $S[$t->status] ?? $t->status }}</span></td></tr>
            @empty
              <tr><td colspan="6" class="mz-empty">No fund transfers yet.</td></tr>
            @endforelse
          </tbody>
        </table></div>
      </div>
    </div>
  </div>
</div>
@endsection
