@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php $m = fn ($v) => number_format((float) $v, $dec); @endphp
<style>
  .ea-filters { display:flex; flex-wrap:wrap; gap:8px; align-items:center; }
  .ea-filters .fc { height:32px; border:1px solid #e3e7ef; border-radius:9px; padding:0 10px; font-size:.8rem; background:#fff; }
  .ea-filters .fc:focus { outline:none; border-color:var(--accent); }
  .ea-split { display:grid; grid-template-columns:minmax(0, 3fr) minmax(260px, 1fr); gap:10px; }
  @media (max-width:1000px) { .ea-split { grid-template-columns:1fr; } }
  .mz-tbl tr.click { cursor:pointer; }
  .pill.open { background:var(--amber-soft); color:var(--amber); }
  .pill.part { background:#eef0ff; color:var(--accent); }
  .mz-tbl td.pick, .mz-tbl th.pick { width:30px; text-align:center; }
  .mz-tbl td.pick input, .mz-tbl th.pick input { width:15px; height:15px; cursor:pointer; vertical-align:middle; }
  .mz-tbl tr.sel td { background:#f3f4ff; }
  .ea-pay { display:none; border-top:1px solid #eef0f5; padding:12px 14px; background:#fafbff; }
  .ea-pay.on { display:block; }
  .ea-pay .grid { display:grid; grid-template-columns:150px minmax(180px, 1fr) minmax(140px, 1fr) minmax(200px, 2fr) auto; gap:8px; align-items:end; }
  @media (max-width:900px) { .ea-pay .grid { grid-template-columns:1fr 1fr; } }
  .ea-pay label { display:block; font-size:.64rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); margin-bottom:3px; }
  .ea-pay .fc { width:100%; height:34px; border:1px solid #e3e7ef; border-radius:9px; padding:0 10px; font-size:.82rem; background:#fff; }
  .ea-pay table { width:100%; margin:0 0 10px; font-size:.8rem; }
  .ea-pay table td { padding:4px 6px; border-bottom:1px solid #eef0f5; }
  .ea-pay table input { width:140px; height:28px; text-align:right; border:1px solid #e3e7ef; border-radius:8px; padding:0 8px; font-size:.8rem; }
  .ea-pay .tot { font-weight:700; font-size:.9rem; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div>
          <h1>Expense accruals</h1>
          <p>Expenses owed without a supplier bill — commission, bonus, rent, utilities. Booked to a payable account and paid later from a bank.</p>
        </div>
        <div class="mz-right"><a href="{{ route('expense-accrual.create') }}" class="mz-hb solid"><i class="mdi mdi-plus"></i> New accrual</a></div>
      </div>

      @if(session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
      @if ($errors->any())<div class="mz-alert err">{{ $errors->first() }}</div>@endif

      @if($notReady)
        <div class="mz-card" style="padding:16px"><b>The expense accrual tables are not set up yet.</b>
          <div class="mz-sub" style="margin-top:4px">Run <code>expense_accrual_setup.sql</code> once on the database, then reload this page.</div></div>
      @else
        <div class="mz-kpis">
          <div class="mz-kpi amber"><span>Open (owed)</span><b>{{ $m($kpi['open']) }}</b><small>{{ $kpi['open_n'] }} {{ $kpi['open_n'] === 1 ? 'voucher' : 'vouchers' }}</small></div>
          <div class="mz-kpi"><span>Accrued this month</span><b>{{ $m($kpi['month']) }}</b><small>{{ now()->format('F Y') }}</small></div>
          <div class="mz-kpi good"><span>Paid this month</span><b>{{ $m($kpi['paid_month']) }}</b><small>from bank / cash</small></div>
        </div>

        <div class="ea-split">
          <div class="mz-card" style="overflow:hidden">
            <div class="mz-card-h">
              <h3>Vouchers</h3>
              <form method="get" class="ea-filters">
                <input type="search" name="q" value="{{ request('q') }}" class="fc" placeholder="Voucher, party, narration…" style="width:200px">
                <select name="status" class="fc" onchange="this.form.submit()">
                  <option value="">All statuses</option>
                  @foreach(['open' => 'Open / part paid', 'Settled' => 'Settled', 'Cancelled' => 'Cancelled'] as $k => $l)
                    <option value="{{ $k }}" {{ request('status') === $k ? 'selected' : '' }}>{{ $l }}</option>
                  @endforeach
                </select>
                <select name="payable" class="fc" onchange="this.form.submit()">
                  <option value="">All payable accounts</option>
                  @foreach($payables as $p)<option value="{{ $p->id }}" {{ (string) request('payable') === (string) $p->id ? 'selected' : '' }}>{{ $p->name }}</option>@endforeach
                </select>
                <input type="date" name="from" value="{{ request('from') }}" class="fc" title="From">
                <input type="date" name="to" value="{{ request('to') }}" class="fc" title="To">
                <button class="mz-btn" type="submit">Filter</button>
                @if(request()->hasAny(['q', 'status', 'payable', 'from', 'to']))<a class="mz-btn" href="{{ route('expense-accrual.index') }}">Clear</a>@endif
              </form>
            </div>
            @php
              $payable = fn ($r) => $canPayMany && in_array($r->status, ['Open', 'Part paid'], true);
              // (2026-11-07) the pick column only when something on the page can still be paid
              $showPick = $canPayMany && collect($rows instanceof \Illuminate\Contracts\Pagination\Paginator ? $rows->items() : $rows)->contains(fn ($r) => $payable($r));
            @endphp
            @if($showPick)
              <form method="POST" action="{{ route('expense-accrual.settle-many') }}" id="eaPayForm" class="ea-pay" onsubmit="return eaConfirm(this)">
                @csrf
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px">
                  <b style="font-size:.88rem">Pay selected together <span class="mz-sub" style="font-weight:400">— one bank payment, one entry</span></b>
                  <a href="#" class="mz-sub" onclick="eaClear();return false">Clear selection</a>
                </div>
                <table><tbody id="eaPayRows"></tbody>
                  <tfoot><tr><td colspan="2" class="tot">Total</td><td class="n tot" id="eaPayTotal" style="text-align:right">0</td></tr></tfoot></table>
                <div class="grid">
                  <div><label>Date</label><input type="date" class="fc" name="pay_date" value="{{ old('pay_date', date('Y-m-d')) }}" required></div>
                  <div><label>Paid from</label><select class="fc" name="bank_id" required><option value="">Choose bank / cash</option>@foreach($banks as $b)<option value="{{ $b->id }}" {{ (string) old('bank_id') === (string) $b->id ? 'selected' : '' }}>{{ $b->bank_name }}</option>@endforeach</select></div>
                  <div><label>Reference</label><input type="text" class="fc" name="reference" value="{{ old('reference') }}" maxlength="100" placeholder="Cheque / transfer no"></div>
                  <div><label>Narration</label><input type="text" class="fc" name="narration" value="{{ old('narration') }}" maxlength="255" placeholder="Payment of the selected vouchers"></div>
                  <div><button class="mz-btn" style="height:34px;background:var(--accent);border-color:var(--accent);color:#fff !important">Post payment</button></div>
                </div>
              </form>
            @endif
            <div class="mz-scroll">
              <table class="mz-tbl">
                <thead><tr>@if($showPick)<th class="pick" title="Select to pay together"><input type="checkbox" onclick="eaAll(this)"></th>@endif<th>Voucher</th><th>Date</th><th>Month</th><th>Owed to</th><th>Payable account</th><th>Narration</th><th class="n">Amount</th><th class="n">Paid</th><th class="n">Open</th><th>Status</th></tr></thead>
                <tbody>
                @forelse($rows as $r)
                  @php $open = (float) $r->total - (float) $r->settled; @endphp
                  <tr class="click" onclick="location.href='{{ route('expense-accrual.show', $r->id) }}'">
                    @if($showPick)
                      <td class="pick" onclick="event.stopPropagation()">@if($payable($r))<input type="checkbox" class="ea-pick" data-id="{{ $r->id }}" data-no="{{ $r->voucher_no }}"
                        data-desc="{{ $r->period_month ? \Carbon\Carbon::parse($r->period_month)->format('M Y') : '' }} {{ $r->party_name }}" data-open="{{ number_format($open, $dec, '.', '') }}" onchange="eaPick()">@endif</td>
                    @endif
                    <td><b>{{ $r->voucher_no }}</b></td>
                    <td>{{ sys_date($r->voucher_date) }}</td>
                    <td>{{ $r->period_month ? \Carbon\Carbon::parse($r->period_month)->format('M Y') : '–' }}</td>
                    <td>{{ $r->party_name ?: '–' }}</td>
                    <td>{{ $r->payable_name }}</td>
                    <td class="wrap">{{ \Illuminate\Support\Str::limit($r->narration, 60) }}</td>
                    <td class="n">{{ $m($r->total) }}</td>
                    <td class="n">{{ $m($r->settled) }}</td>
                    <td class="n"><b>{{ $r->status === 'Cancelled' ? '–' : $m($open) }}</b></td>
                    <td>@php $pc = ['Open' => 'open', 'Part paid' => 'part', 'Settled' => 'ok', 'Cancelled' => 'cancel'][$r->status] ?? ''; @endphp<span class="pill {{ $pc }}">{{ $r->status }}</span></td>
                  </tr>
                @empty
                  <tr><td colspan="{{ $showPick ? 11 : 10 }}" class="mz-empty">No accruals{{ request()->hasAny(['q', 'status', 'payable', 'from', 'to']) ? ' match the filter' : ' yet' }}.</td></tr>
                @endforelse
                </tbody>
              </table>
            </div>
            @if($rows->hasPages())<div style="padding:10px 14px">{{ $rows->links('pagination::bootstrap-4') }}</div>@endif
          </div>

          <div class="mz-card" style="overflow:hidden;align-self:start">
            <div class="mz-card-h"><h3>Open by payable account</h3><small>ties to the trial balance</small></div>
            <table class="mz-tbl">
              <tbody>
              @forelse($openBy as $o)
                <tr class="click" onclick="location.href='{{ route('expense-accrual.index', ['payable' => $o->id, 'status' => 'open']) }}'">
                  <td class="wrap">{{ $o->name }}<div class="mz-sub">{{ $o->n }} open</div></td>
                  <td class="n"><b>{{ $m($o->open_amount) }}</b></td>
                </tr>
              @empty
                <tr><td class="mz-empty">Nothing open.</td></tr>
              @endforelse
              </tbody>
            </table>
            <div class="mz-sub" style="padding:8px 14px 12px">Other entries posted to the same account (journals, accruals made elsewhere) are not included here.</div>
          </div>
        </div>
      @endif
    </div>
  </div>
</div>
@if(!$notReady && ($showPick ?? false))
<script>
  var eaDec = {{ (int) $dec }};
  function eaEsc(t) { var d = document.createElement('div'); d.textContent = t; return d.innerHTML; }
  function eaFmt(v) { return Number(v).toLocaleString('en-US', { minimumFractionDigits: eaDec, maximumFractionDigits: eaDec }); }
  function eaPick() {
    var picks = document.querySelectorAll('.ea-pick:checked'), body = document.getElementById('eaPayRows'), keep = {};
    body.querySelectorAll('input[data-id]').forEach(function (i) { keep[i.dataset.id] = i.value; });
    body.innerHTML = '';
    document.querySelectorAll('.ea-pick').forEach(function (c) { c.closest('tr').classList.toggle('sel', c.checked); });
    picks.forEach(function (c) {
      var tr = document.createElement('tr'), val = keep[c.dataset.id] !== undefined ? keep[c.dataset.id] : c.dataset.open;
      tr.innerHTML = '<td><b>' + eaEsc(c.dataset.no) + '</b></td><td>' + eaEsc(c.dataset.desc) + ' <span class="mz-sub">open ' + eaFmt(c.dataset.open) + '</span></td>'
        + '<td style="text-align:right"><input type="number" name="amounts[' + c.dataset.id + ']" data-id="' + c.dataset.id + '" value="' + val + '" step="' + (1 / Math.pow(10, eaDec)) + '" min="0" max="' + c.dataset.open + '" required oninput="eaTotal()"></td>';
      body.appendChild(tr);
    });
    document.getElementById('eaPayForm').classList.toggle('on', picks.length > 0);
    eaTotal();
  }
  function eaTotal() {
    var t = 0; document.querySelectorAll('#eaPayRows input').forEach(function (i) { t += parseFloat(i.value) || 0; });
    document.getElementById('eaPayTotal').textContent = eaFmt(t);
  }
  function eaAll(box) { document.querySelectorAll('.ea-pick').forEach(function (c) { c.checked = box.checked; }); eaPick(); }
  function eaClear() { document.querySelectorAll('.ea-pick').forEach(function (c) { c.checked = false; }); eaPick(); }
  function eaConfirm(f) {
    var n = document.querySelectorAll('#eaPayRows input').length;
    if (!n) return false;
    if (!confirm('Post one payment of ' + document.getElementById('eaPayTotal').textContent + ' for ' + n + ' voucher(s)?')) return false;
    var b = f.querySelector('button'); setTimeout(function () { b.disabled = true; }, 0);
    return true;
  }
</script>
@endif
@endsection
