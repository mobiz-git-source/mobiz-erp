{{-- (2026-11-24) Rentbiz > Cheque & Cash Requests: contract cheque / cash lines, monthly requests to the landlord.
     Controller: RentRequestController@index. --}}
@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@if(config('app.date_picker') !== 'company') @include('partials.mz-dates') @endif
@php
  $fmt = fn ($v) => number_format((float) $v, 2);
  $sd = fn ($v) => $v ? (function_exists('sys_date') ? sys_date($v) : \Carbon\Carbon::parse($v)->format('d-M-Y')) : '';
  $ym = $month->format('Y-m');
  $prev = $month->copy()->subMonth()->format('Y-m');
  $next = $month->copy()->addMonth()->format('Y-m');
  $openModal = session('open_modal');
@endphp
<style>
  .rr-month { display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
  .rr-month a.nav { width:32px; height:32px; border:1px solid var(--line); border-radius:9px; display:flex; align-items:center; justify-content:center; color:var(--ink, #1d2433); background:#fff; text-decoration:none; }
  .rr-month input { height:32px; border:1px solid var(--line); border-radius:9px; padding:0 10px; font-size:.84rem; }
  .rr-month h2 { margin:0 6px; font-size:1.05rem; font-weight:800; }
  .rr-grid { display:grid; grid-template-columns: minmax(0, 1fr) 330px; gap:12px; align-items:start; }
  @media (max-width: 1100px) { .rr-grid { grid-template-columns: 1fr; } }
  .rr-gen { display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap; padding:12px 14px; background:#fff8e6; border:1px solid #f3dca3; border-radius:12px; margin-bottom:10px; }
  .rr-gen.done { background:#eefaf5; border-color:#bfe8d6; }
  .rr-gen b { font-size:.9rem; } .rr-gen small { display:block; color:var(--muted); font-size:.76rem; }
  .rr-tabs { display:flex; gap:4px; background:var(--soft, #f4f6fa); padding:3px; border-radius:9px; }
  .rr-tabs a { padding:5px 10px; border-radius:7px; font-size:.78rem; font-weight:700; color:var(--muted); text-decoration:none; }
  .rr-tabs a.on { background:#fff; color:var(--ink, #1d2433); box-shadow:0 1px 2px rgba(0,0,0,.08); }
  .pill { display:inline-block; padding:2px 8px; border-radius:20px; font-size:.7rem; font-weight:700; white-space:nowrap; }
  .pill.chq { background:#e9f0ff; color:#2f55b8; } .pill.cash { background:#e6f6f3; color:#127a6b; }
  .pill.wait { background:#fff3dc; color:#9a5b00; } .pill.sent { background:#eef0f4; color:#4b5563; } .pill.old { background:#f3f0fb; color:#5a47b8; }
  .rr-months td a { font-weight:700; text-decoration:none; }
  .rr-months tr.cur td { background:#f4f6ff; }
  /* modals */
  .rr-ov { position:fixed; inset:0; background:rgba(15,20,35,.45); z-index:1050; display:none; align-items:flex-start; justify-content:center; padding:40px 12px; overflow-y:auto; }
  .rr-ov.on { display:flex; }
  .rr-dlg, .rr-dlg * { box-sizing:border-box; }
  .rr-dlg { background:#fff; border-radius:14px; width:100%; max-width:880px; box-shadow:0 24px 60px -20px rgba(30,27,58,.45); overflow:hidden; }
  .rr-dlg.sm { max-width:520px; }
  .rr-dlg header { background:linear-gradient(135deg, #222c3d, #3a4a63); color:#fff; padding:12px 16px; display:flex; justify-content:space-between; align-items:center; }
  .rr-dlg header h4 { margin:0; font-size:1rem; font-weight:700; }
  .rr-dlg header button { background:none; border:0; color:#fff; font-size:1.4rem; line-height:1; }
  .rr-dlg .bd { padding:14px 16px 6px; }
  .rr-dlg .ft { padding:10px 16px 14px; display:flex; justify-content:flex-end; gap:8px; }
  .rr-dlg label { display:block; font-size:.66rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:#8a93a3; margin:0 0 3px; }
  .rr-dlg input, .rr-dlg select, .rr-dlg textarea { width:100%; height:34px; border:1px solid #e3e7ef; border-radius:9px; padding:0 9px; font-size:.84rem; background:#fff; }
  .rr-dlg textarea { height:64px; padding:7px 9px; }
  .rr-row { display:grid; gap:8px; margin-bottom:10px; }
  .rr-c3 { grid-template-columns: 2fr 1.2fr 1fr; } .rr-c2 { grid-template-columns: 1fr 1fr; }
  @media (max-width: 640px) { .rr-c3, .rr-c2 { grid-template-columns: 1fr; } }
  .rr-lines { width:100%; border-collapse:collapse; }
  .rr-lines th { font-size:.64rem; letter-spacing:.05em; text-transform:uppercase; color:#8a93a3; text-align:left; padding:0 4px 4px; }
  .rr-lines td { padding:3px 4px; }
  .rr-lines td.x { width:30px; text-align:center; }
  .rr-lines td.x button { border:0; background:none; color:#c0392b; font-size:1.1rem; }
  .rr-btn { height:34px; border-radius:9px; border:1px solid var(--line, #dfe3ea); background:#fff; padding:0 14px; font-weight:700; font-size:.82rem; }
  .rr-btn.pri { background:var(--accent, #4f46e5); border-color:var(--accent, #4f46e5); color:#fff; }
  .rr-btn { cursor:pointer; color:var(--ink, #1d2433); }
  .rr-btn.gen { background:#1f9e8c; border-color:#1f9e8c; color:#fff; }
  .rr-hint { font-size:.76rem; color:var(--muted); margin:2px 0 10px; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Cheque &amp; Cash Requests</h1><p>Tenancy contract cheques and cash payments, and the monthly requests to the landlord.</p></div>
        <div class="mz-right">
          <a class="mz-hb solid" href="{{ route('rent-requests.contract.new') }}"><i class="mdi mdi-plus"></i> New contract</a>
          <a class="mz-hb" href="#" data-open="import"><i class="mdi mdi-file-upload-outline"></i> Import Excel</a>
          <a class="mz-hb" href="{{ route('rent-requests.export', ['show' => $show, 'month' => $ym]) }}"><i class="mdi mdi-microsoft-excel"></i> Export lines</a>
          <a class="mz-hb" href="#" data-open="settings"><i class="mdi mdi-cog-outline"></i> Settings</a>
        </div>
      </div>

      @if($m = session('success'))<div class="mz-alert ok">{{ $m }}</div>@endif
      @if($m = session('error'))<div class="mz-alert err">{{ $m }}</div>@endif

      <div class="mz-card" style="padding:10px 14px;margin-bottom:10px">
        <form class="rr-month" method="GET">
          <a class="nav" href="{{ route('rent-requests.index', ['month' => $prev, 'show' => $show]) }}" title="Previous month">‹</a>
          <h2>{{ $month->format('F Y') }}</h2>
          <a class="nav" href="{{ route('rent-requests.index', ['month' => $next, 'show' => $show]) }}" title="Next month">›</a>
          <input type="month" name="month" value="{{ $ym }}" onchange="this.form.submit()">
          <input type="hidden" name="show" value="{{ $show }}">
          <span style="flex:1"></span>
          <span class="rr-hint" style="margin:0">Next Sl.No in {{ $month->format('M') }}: <b>{{ $nextSerial }}</b>@if($settings->landlord_name) · To: {{ $settings->landlord_name }}@endif</span>
        </form>
      </div>

      <div class="mz-kpis">
        <div class="mz-kpi"><span>Cheques in {{ $month->format('M') }}</span><b>{{ $fmt($kpi['cheque_amt']) }}</b><small>{{ $kpi['cheque_n'] }} cheques</small></div>
        <div class="mz-kpi"><span>Cash / transfers in {{ $month->format('M') }}</span><b>{{ $fmt($kpi['cash_amt']) }}</b><small>{{ $kpi['cash_n'] }} payments</small></div>
        <div class="mz-kpi {{ $kpi['waiting_n'] ? 'amber' : 'good' }}"><span>Not yet requested</span><b>{{ $kpi['waiting_n'] }}</b><small>{{ $fmt($kpi['waiting_amt']) }}</small></div>
        <div class="mz-kpi"><span>Requests for {{ $month->format('M') }}</span><b>{{ $requests->where('is_opening', 0)->count() }}</b><small>{{ $requests->where('is_opening', 0)->max('batch_no') ? 'up to batch ' . $requests->where('is_opening', 0)->max('batch_no') : 'none yet' }}</small></div>
      </div>

      <div class="rr-gen {{ $kpi['waiting_n'] ? '' : 'done' }}">
        <div>
          @if($kpi['waiting_n'])
            <b>{{ $kpi['waiting_n'] }} line{{ $kpi['waiting_n'] > 1 ? 's' : '' }} of {{ $month->format('F Y') }} not sent to the landlord yet ({{ $fmt($kpi['waiting_amt']) }})</b>
            <small>Generating makes the {{ $requests->where('is_opening', 0)->count() ? 'next batch' : 'first batch' }} of the Cheques Request and the Cash Request for {{ $month->format('F') }}, Sl.No from {{ $nextSerial }}{{ $nextSerial > 1 ? ' (after the last Sl.No of this month)' : '' }}.</small>
          @else
            <b>Everything of {{ $month->format('F Y') }} is in a request.</b>
            <small>Lines added later for this month go into the next batch.</small>
          @endif
        </div>
        @if($kpi['waiting_n'])
          <form method="POST" action="{{ route('rent-requests.generate') }}" onsubmit="return confirm('Generate the requests for {{ $month->format('F Y') }}? Sl.No are given from {{ $nextSerial }}.')">
            @csrf <input type="hidden" name="month" value="{{ $ym }}">
            <button class="rr-btn gen" type="submit"><i class="mdi mdi-file-document-multiple-outline"></i> Generate requests for {{ $month->format('F') }}</button>
          </form>
        @endif
      </div>

      <div class="rr-grid">
        <div>
          <div class="mz-card" style="overflow:hidden;margin-bottom:12px">
            <div class="mz-card-h"><h3>Requests for {{ $month->format('F Y') }}</h3><small>Print or download for the landlord</small></div>
            <div class="mz-scroll">
              <table class="mz-tbl">
                <thead><tr><th>Request</th><th>Type</th><th>Batch</th><th>Sl.No</th><th class="n">Lines</th><th class="n">Amount</th><th>Generated</th><th></th></tr></thead>
                <tbody>
                  @forelse($requests as $r)
                    <tr>
                      <td><b>{{ $r->request_no }}</b></td>
                      <td><span class="pill {{ $r->req_type === 'Cash' ? 'cash' : 'chq' }}">{{ $r->req_type === 'Cash' ? 'Cash' : 'Cheques' }}</span></td>
                      <td>{{ $r->is_opening ? 'Before Mobiz' : $r->batch_no }}</td>
                      <td>{{ $r->is_opening ? '—' : $r->serial_from . '–' . $r->serial_to }}</td>
                      <td class="n">{{ $r->line_count }}</td>
                      <td class="n"><b>{{ $fmt($r->total_amount) }}</b></td>
                      <td>{{ $sd($r->created_at) }} {{ optional($r->created_at)->format('H:i') }}</td>
                      <td class="n">
                        @if(!$r->is_opening)
                          <span class="mz-act">
                            <a class="mz-btn" target="_blank" href="{{ route('rent-requests.print', $r->id) }}"><i class="mdi mdi-printer"></i> Print</a>
                            <a class="mz-btn" href="{{ route('rent-requests.excel', $r->id) }}"><i class="mdi mdi-microsoft-excel"></i> Excel</a>
                            @if((int) $r->gen_no === (int) $lastGen)
                              <form method="POST" action="{{ route('rent-requests.undo') }}" onsubmit="return confirm('Undo the last generated request(s)? Their lines go back to waiting and the Sl.No are given back. Only do this if they were not given to the landlord.')">
                                @csrf <button class="mz-btn del" type="submit" title="Undo the last generation">Undo</button>
                              </form>
                            @endif
                          </span>
                        @else
                          <span class="mz-note">Already sent (imported)</span>
                        @endif
                      </td>
                    </tr>
                  @empty
                    <tr><td colspan="8" class="mz-empty">No request for {{ $month->format('F Y') }} yet.</td></tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          </div>

          <div class="mz-card" style="overflow:hidden">
            <div class="mz-card-h">
              <div class="rr-tabs">
                <a class="{{ $show === 'month' ? 'on' : '' }}" href="{{ route('rent-requests.index', ['month' => $ym, 'show' => 'month']) }}">{{ $month->format('F') }}</a>
                <a class="{{ $show === 'waiting' ? 'on' : '' }}" href="{{ route('rent-requests.index', ['month' => $ym, 'show' => 'waiting']) }}">Not yet requested</a>
                <a class="{{ $show === 'all' ? 'on' : '' }}" href="{{ route('rent-requests.index', ['month' => $ym, 'show' => 'all']) }}">All months</a>
                <a class="{{ $show === 'contracts' ? 'on' : '' }}" href="{{ route('rent-requests.index', ['month' => $ym, 'show' => 'contracts']) }}">Contracts</a>
              </div>
              <input class="mz-search" id="rrSearch" placeholder="Search tenant, contract, unit, cheque...">
            </div>
            <div class="mz-scroll">
              @if($show === 'contracts')
              <table class="mz-tbl" id="rrTable" data-amount-col="7">
                <thead><tr><th>Contract</th><th>Tenant</th><th>Building</th><th>Unit</th><th>Period</th><th class="n">Lines</th><th class="n">Sent</th><th class="n">Total</th><th></th></tr></thead>
                <tbody>
                  @forelse($contracts as $c)
                    <tr>
                      <td><a href="{{ route('rent-requests.contract', $c->id) }}"><b>{{ $c->contract_no }}</b></a></td>
                      <td><b>{{ $c->tenant_name }}</b></td>
                      <td>{{ $c->building }}</td>
                      <td>{{ $c->unit_no }}</td>
                      <td style="white-space:nowrap">{{ $sd($c->start_date ?: $c->first_date) }} – {{ $sd($c->end_date ?: $c->last_date) }}</td>
                      <td class="n">{{ (int) $c->n }}</td>
                      <td class="n">@if((int) $c->sent_n)<span class="pill sent">{{ (int) $c->sent_n }}</span>@else<span class="mz-note">0</span>@endif @if((int) $c->waiting_n)<span class="pill wait" title="not yet requested">{{ (int) $c->waiting_n }}</span>@endif</td>
                      <td class="n"><b>{{ $fmt($c->total) }}</b></td>
                      <td class="n"><a class="mz-btn" href="{{ route('rent-requests.contract', $c->id) }}"><i class="mdi mdi-eye-outline"></i> View / edit</a></td>
                    </tr>
                  @empty
                    <tr><td colspan="9" class="mz-empty">No contracts yet. Use <b>New contract</b> or <b>Import Excel</b>.</td></tr>
                  @endforelse
                </tbody>
                @if($contracts->count())
                  <tfoot><tr><td colspan="7"><span id="rrCount">{{ $contracts->count() }}</span> contracts</td><td class="n" id="rrSum">{{ $fmt($contracts->sum('total')) }}</td><td></td></tr></tfoot>
                @endif
              </table>
              @else
              <table class="mz-tbl" id="rrTable" data-amount-col="8">
                <thead><tr><th>Date</th><th>Contract</th><th>Tenant</th><th>Building</th><th>Unit</th><th>Type</th><th>Cheque no</th><th>Bank</th><th class="n">Amount</th><th>Details</th><th>Request</th><th></th></tr></thead>
                <tbody>
                  @forelse($entries as $e)
                    @php $locked = $e->request_id && !optional($e->request)->is_opening; @endphp
                    <tr>
                      <td style="white-space:nowrap">{{ $sd($e->cheque_date) }}</td>
                      <td>@if($e->contract)<a href="{{ route('rent-requests.contract', $e->contract_id) }}">{{ $e->contract->contract_no }}</a>@endif</td>
                      <td><b>{{ $e->tenant_name }}</b></td>
                      <td>{{ $e->building }}</td>
                      <td>{{ $e->unit_no }}</td>
                      <td><span class="pill {{ $e->pay_type === 'Cash' ? 'cash' : 'chq' }}">{{ $e->pay_type }}</span></td>
                      <td>{{ $e->cheque_no }}</td>
                      <td>{{ $e->bank }}</td>
                      <td class="n"><b>{{ $fmt($e->amount) }}</b></td>
                      <td class="wrap">{{ $e->details }}</td>
                      <td>
                        @if(!$e->request_id)<span class="pill wait">Waiting</span>
                        @elseif(optional($e->request)->is_opening)<span class="pill old">Sent before</span>
                        @else<span class="pill sent">{{ $e->request->request_no }} · {{ $e->serial_no }}</span>@endif
                      </td>
                      <td class="n">
                        @if(!$locked)
                          <span class="mz-act">
                            @if($e->contract_id)<a class="mz-btn" href="{{ route('rent-requests.contract', $e->contract_id) }}" title="Change in the contract"><i class="mdi mdi-pencil"></i></a>@endif
                            <form method="POST" action="{{ route('rent-requests.delete', $e->id) }}" onsubmit="return confirm('Delete this line ({{ $fmt($e->amount) }})?')">@csrf<button class="mz-btn del" type="submit" title="Delete"><i class="mdi mdi-delete-outline"></i></button></form>
                          </span>
                        @else
                          <i class="mdi mdi-lock-outline" style="color:#9aa3b2" title="Sent to the landlord: cannot be changed"></i>
                        @endif
                      </td>
                    </tr>
                  @empty
                    <tr><td colspan="12" class="mz-empty">No lines {{ $show === 'month' ? 'in ' . $month->format('F Y') : ($show === 'waiting' ? 'waiting' : 'yet') }}. Use <b>New contract</b> or <b>Import Excel</b>.</td></tr>
                  @endforelse
                </tbody>
                @if($entries->count())
                  <tfoot><tr><td colspan="8"><span id="rrCount">{{ $entries->count() }}</span> lines</td><td class="n" id="rrSum">{{ $fmt($entries->sum('amount')) }}</td><td colspan="3"></td></tr></tfoot>
                @endif
              </table>
              @endif
            </div>
          </div>
        </div>

        <div class="mz-card rr-months" style="overflow:hidden">
          <div class="mz-card-h"><h3>Months</h3><small>Click a month</small></div>
          <div class="mz-scroll">
            <table class="mz-tbl">
              <thead><tr><th>Month</th><th class="n">Cheques</th><th class="n">Cash</th><th class="n">Waiting</th></tr></thead>
              <tbody>
                @forelse($months as $mo)
                  @php $mc = \Carbon\Carbon::parse($mo->m); @endphp
                  <tr class="{{ $mc->format('Y-m') === $ym ? 'cur' : '' }}">
                    <td><a href="{{ route('rent-requests.index', ['month' => $mc->format('Y-m')]) }}">{{ $mc->format('M Y') }}</a>
                      @if($batches[$mo->m] ?? null)<span class="mz-note">{{ $batches[$mo->m] }} batch{{ $batches[$mo->m] > 1 ? 'es' : '' }}</span>@endif</td>
                    <td class="n">{{ number_format((float) $mo->cheque_amt, 0) }}<span class="mz-note">{{ (int) $mo->cheque_n }}</span></td>
                    <td class="n">{{ number_format((float) $mo->cash_amt, 0) }}<span class="mz-note">{{ (int) $mo->cash_n }}</span></td>
                    <td class="n">@if($mo->waiting_n)<span class="pill wait">{{ (int) $mo->waiting_n }}</span>@else<span style="color:#1f9e8c">✓</span>@endif</td>
                  </tr>
                @empty
                  <tr><td colspan="4" class="mz-empty">No lines yet.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

{{-- Import --}}
<div class="rr-ov" id="m-import"><div class="rr-dlg sm">
  <header><h4>Import from Excel</h4><button type="button" data-close>&times;</button></header>
  <form method="POST" action="{{ route('rent-requests.import') }}" enctype="multipart/form-data">
    @csrf
    <div class="bd">
      <div class="rr-row"><div><label>Excel file *</label><input type="file" name="file" accept=".xlsx,.xls,.csv" required style="padding-top:5px"></div></div>
      <p class="rr-hint">The sheet needs the columns <b>Name of Tenant</b>, <b>Building</b>, <b>Unit No</b>, <b>Cheque No</b>, <b>Cheque / Cash Date</b>, <b>Amount</b>, <b>Bank</b>, <b>Details of Payments</b> (as in your contracts sheet). Cheque No <i>CASH DEPOSIT</i> / <i>BANK TRANSFER</i> = cash line. Lines already entered are skipped. <a href="{{ route('rent-requests.template') }}">Download the template</a>.</p>
      <div class="rr-row"><div><label>Already sent to the landlord up to (optional)</label><input type="date" name="sent_until"></div></div>
      <p class="rr-hint">Lines dated on or before this date were already sent in your Excel requests: they are kept as "sent before Mobiz" and will not be requested again.</p>
    </div>
    <div class="ft"><button type="button" class="rr-btn" data-close>Cancel</button><button class="rr-btn pri" type="submit">Import</button></div>
  </form>
</div></div>

{{-- Settings --}}
<div class="rr-ov" id="m-settings"><div class="rr-dlg sm">
  <header><h4>Settings</h4><button type="button" data-close>&times;</button></header>
  <form method="POST" action="{{ route('rent-requests.settings') }}">
    @csrf
    <div class="bd">
      <p class="rr-hint">Sl.No is per month: the first request of a month starts at 1, a later request of the same month continues after its last Sl.No.</p>
      <div class="rr-row"><div><label>Landlord (shown on the requests)</label><input name="landlord_name" value="{{ $settings->landlord_name }}" maxlength="191"></div></div>
      <div class="rr-row"><div><label>Landlord address</label><input name="landlord_address" value="{{ $settings->landlord_address }}" maxlength="500"></div></div>
    </div>
    <div class="ft"><button type="button" class="rr-btn" data-close>Cancel</button><button class="rr-btn pri" type="submit">Save</button></div>
  </form>
</div></div>

<datalist id="dl-tenant">@foreach($suggest['tenants'] as $v)<option value="{{ $v }}">@endforeach</datalist>
<datalist id="dl-building">@foreach($suggest['buildings'] as $v)<option value="{{ $v }}">@endforeach</datalist>
<datalist id="dl-unit">@foreach($suggest['units'] as $v)<option value="{{ $v }}">@endforeach</datalist>
<datalist id="dl-bank">@foreach($suggest['banks'] as $v)<option value="{{ $v }}">@endforeach</datalist>

<script>
(function () {
  function open(id) { var m = document.getElementById('m-' + id); if (m) m.classList.add('on'); }
  function closeAll() { document.querySelectorAll('.rr-ov.on').forEach(function (m) { m.classList.remove('on'); }); }
  document.querySelectorAll('[data-open]').forEach(function (a) {
    a.addEventListener('click', function (e) { e.preventDefault(); open(a.getAttribute('data-open')); });
  });
  document.querySelectorAll('[data-close]').forEach(function (b) { b.addEventListener('click', closeAll); });
  document.querySelectorAll('.rr-ov').forEach(function (ov) { ov.addEventListener('mousedown', function (e) { if (e.target === ov) closeAll(); }); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeAll(); });

  // search (this page's rows)
  var s = document.getElementById('rrSearch'), tbl = document.getElementById('rrTable'), amtCol = tbl ? +tbl.getAttribute('data-amount-col') : 8;
  if (s) s.addEventListener('input', function () {
    var q = s.value.toLowerCase().trim(), cnt = 0, sum = 0;
    document.querySelectorAll('#rrTable tbody tr').forEach(function (tr) {
      if (tr.querySelector('.mz-empty')) return;
      var hit = !q || tr.textContent.toLowerCase().indexOf(q) >= 0;
      tr.style.display = hit ? '' : 'none';
      if (hit) { cnt++; sum += parseFloat((tr.children[amtCol].textContent || '0').replace(/,/g, '')) || 0; }
    });
    var c = document.getElementById('rrCount'), m = document.getElementById('rrSum');
    if (c) c.textContent = cnt; if (m) m.textContent = sum.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  });

  @if($openModal) open(@json($openModal)); @endif
})();
</script>
@endsection
