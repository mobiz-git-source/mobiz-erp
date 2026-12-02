@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) Bank reconciliation session - read-only view. The list linked here but the page did not exist.
     ReconciliationController@show: $session (statementLines.matches.accountTransaction, completedBy, bankAccount), $currencyDecimals --}}
@include('partials.mz-style')
@php
  $dec = (int) ($currencyDecimals ?? 2);
  $f = fn ($v) => number_format((float) $v, $dec);
  $lines = $session->statementLines;
  $wd = $lines->sum(fn ($l) => (float) $l->withdrawal);
  $dp = $lines->sum(fn ($l) => (float) $l->deposit);
  $matchedN = $lines->where('match_status', 'matched')->count();
  $partN = $lines->where('match_status', 'partial')->count();
  $reviewN = $lines->where('match_status', 'needs_review')->count();
  $openN = $lines->count() - $matchedN - $partN - $reviewN;
  $st = ['completed' => 'ok', 'draft' => 'info', 'in_progress' => 'warn'][$session->status] ?? 'info';
@endphp
<style>
  .rc-pill { display:inline-block; font-size:.68rem; font-weight:800; padding:2px 10px; border-radius:999px; white-space:nowrap; }
  .rc-pill.ok { background:var(--good-soft); color:var(--good); } .rc-pill.warn { background:var(--amber-soft); color:var(--amber); } .rc-pill.info { background:#eef0ff; color:#3730a3; } .rc-pill.bad { background:var(--bad-soft); color:var(--bad); }
  .mz-tbl td.n, .mz-tbl th.n { text-align:right; white-space:nowrap; }
  .mz-tbl td { vertical-align:top; }
  .rc-desc { max-width:340px; white-space:normal; word-break:break-word; }
  .rc-m { font-size:.74rem; color:var(--muted); margin-top:3px; }
  .rc-m b { color:#334155; font-weight:700; }
  .rc-chips { display:flex; gap:6px; }
  .rc-chip { border:1px solid var(--line); background:#fff; border-radius:999px; padding:4px 12px; font-size:.74rem; font-weight:700; color:var(--muted); cursor:pointer; }
  .rc-chip.on { background:var(--accent); border-color:var(--accent); color:#fff; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div>
          <h1>{{ optional($session->bankAccount)->name ?? 'Bank reconciliation' }} <span class="rc-pill {{ $st }}" style="vertical-align:middle">{{ ucfirst(str_replace('_', ' ', $session->status)) }}</span></h1>
          <p>Statement {{ $session->from_date ? sys_date($session->from_date) : '' }} – {{ $session->to_date ? sys_date($session->to_date) : '' }}
            @if($session->completed_at) · completed {{ sys_date($session->completed_at) }}{{ $session->completedBy ? ' by ' . $session->completedBy->name : '' }}@endif</p>
        </div>
        <div class="mz-right">
          @if(in_array($session->status, ['draft', 'in_progress']))<a class="mz-hb" href="{{ route('reconciliation.edit', $session->id) }}"><i class="mdi mdi-pencil-outline"></i> Continue</a>@endif
          @include('partials.back-link', ['url' => route('reconciliation.index')])
        </div>
      </div>

      <div class="mz-kpis">
        <div class="mz-kpi"><span>Opening balance</span><b>{{ $f($session->opening_balance) }}</b></div>
        <div class="mz-kpi"><span>Deposits</span><b>{{ $f($dp) }}</b></div>
        <div class="mz-kpi"><span>Withdrawals</span><b>{{ $f($wd) }}</b></div>
        <div class="mz-kpi"><span>Closing balance</span><b>{{ $f($session->closing_balance) }}</b>
          @php $diff = round((float) $session->opening_balance + $dp - $wd - (float) $session->closing_balance, $dec); @endphp
          <small>{{ abs($diff) < 0.0001 ? 'agrees with the lines' : 'lines differ by ' . $f($diff) }}</small></div>
        <div class="mz-kpi good"><span>Matched lines</span><b>{{ $matchedN }} / {{ $lines->count() }}</b><small>{{ $partN }} partly · {{ $reviewN }} to review · {{ $openN }} open</small></div>
      </div>

      <div class="mz-card" style="overflow:hidden">
        <div class="mz-card-h"><h3>Statement lines</h3>
          <div class="rc-chips">
            <button type="button" class="rc-chip on" data-f="">All</button>
            <button type="button" class="rc-chip" data-f="matched">Matched</button>
            <button type="button" class="rc-chip" data-f="partial">Partly</button>
            <button type="button" class="rc-chip" data-f="needs_review">Needs review</button>
            <button type="button" class="rc-chip" data-f="open">Open</button>
          </div>
        </div>
        <div class="mz-scroll" style="max-height:calc(100vh - 330px); overflow:auto">
          <table class="mz-tbl" id="rcTbl">
            <thead><tr><th>Date</th><th>Cheque / ref</th><th>Description</th><th class="n">Withdrawal</th><th class="n">Deposit</th><th class="n">Matched</th><th>Status</th></tr></thead>
            <tbody>
              @forelse($lines as $l)
                @php $ms = in_array($l->match_status, ['matched', 'partial', 'needs_review'], true) ? $l->match_status : 'open'; @endphp
                <tr data-s="{{ $ms }}">
                  <td style="white-space:nowrap">{{ $l->txn_date ? sys_date($l->txn_date) : '' }}</td>
                  <td>{{ $l->cheque_number ?: $l->transaction_id }}</td>
                  <td class="rc-desc">{{ $l->description }}@if($l->details)<div class="mz-sub">{{ $l->details }}</div>@endif
                    @foreach($l->matches as $m)
                      @php $t = $m->accountTransaction; @endphp
                      <div class="rc-m"><i class="mdi mdi-link-variant"></i> <b>{{ optional($t)->reference_no ?? '#' . $m->account_transaction_id }}</b>
                        {{ $t && $t->date ? sys_date($t->date) : '' }} · {{ $f($m->matched_amount) }}{{ $m->match_type ? ' · ' . $m->match_type : '' }}</div>
                    @endforeach
                  </td>
                  <td class="n">{{ (float) $l->withdrawal ? $f($l->withdrawal) : '' }}</td>
                  <td class="n">{{ (float) $l->deposit ? $f($l->deposit) : '' }}</td>
                  <td class="n">{{ (float) $l->matched_amount ? $f($l->matched_amount) : '' }}</td>
                  <td><span class="rc-pill {{ ['matched' => 'ok', 'partial' => 'warn', 'needs_review' => 'info', 'open' => 'bad'][$ms] }}">{{ ['matched' => 'Matched', 'partial' => 'Partly', 'needs_review' => 'Needs review', 'open' => 'Open'][$ms] }}</span></td>
                </tr>
              @empty
                <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:18px">No statement lines uploaded.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
@section('script')
<script>
document.querySelectorAll('.rc-chip').forEach(function (b) {
  b.addEventListener('click', function () {
    document.querySelectorAll('.rc-chip').forEach(function (x) { x.classList.toggle('on', x === b); });
    document.querySelectorAll('#rcTbl tbody tr[data-s]').forEach(function (tr) { tr.style.display = !b.dataset.f || tr.dataset.s === b.dataset.f ? '' : 'none'; });
  });
});
</script>
@endsection
