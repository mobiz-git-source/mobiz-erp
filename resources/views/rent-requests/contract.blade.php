{{-- (2026-11-24) Rentbiz Cheque & Cash Requests: one contract (new / view / edit) with its cheque and cash lines.
     Lines already sent to the landlord are shown locked. RentRequestController@contractForm / saveContract. --}}
@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
{{-- dates in the company format even when the company date picker is not switched on for the whole system --}}
@if(config('app.date_picker') !== 'company') @include('partials.mz-dates') @endif
@php
  $fmt = fn ($v) => number_format((float) $v, 2);
  $d = fn ($v) => $v ? (function_exists('sys_date') ? sys_date($v) : \Carbon\Carbon::parse($v)->format('d-M-Y')) : '';
  $lines = $contract ? $contract->lines : collect();
  $locked = $lines->filter(fn ($l) => $l->request_id && !optional($l->request)->is_opening);
  $open = $lines->reject(fn ($l) => $l->request_id && !optional($l->request)->is_opening)->values();
  $headLocked = $locked->isNotEmpty();
  // lines for the editor: what was typed (after an error) or the contract's open lines
  $editLines = old('lines') !== null ? array_values(old('lines')) : $open->map(fn ($l) => [
      'id' => $l->id,
      'mode' => $l->pay_type === 'Cash' ? ($l->cheque_no === 'BANK TRANSFER' ? 'Bank transfer' : 'Cash deposit') : 'Cheque',
      'cheque_no' => $l->pay_type === 'Cash' ? '' : $l->cheque_no,
      'cheque_date' => $l->cheque_date->format('Y-m-d'),
      'amount' => (float) $l->amount, 'bank' => $l->bank, 'details' => $l->details,
      'sent_before' => (bool) $l->request_id,
  ])->all();
  $val = fn ($k) => old($k, $contract ? ($contract->$k instanceof \Carbon\Carbon ? $contract->$k->format('Y-m-d') : $contract->$k) : '');
@endphp
<style>
  .rc-head { display:grid; grid-template-columns: 2fr 1.3fr 1fr 1fr; gap:10px; padding:14px; }
  .rc-head2 { display:grid; grid-template-columns: 1fr 1fr 2fr; gap:10px; padding:0 14px 14px; }
  @media (max-width: 900px) { .rc-head, .rc-head2 { grid-template-columns: 1fr 1fr; } }
  .rc label { display:block; font-size:.66rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:#8a93a3; margin:0 0 3px; }
  .rc input, .rc select { width:100%; height:34px; border:1px solid #e3e7ef; border-radius:9px; padding:0 9px; font-size:.84rem; background:#fff; box-sizing:border-box; }
  .rc input[readonly] { background:#f4f6fa; color:#6b7385; }
  .rc-lines { width:100%; border-collapse:collapse; }
  .rc-lines th { font-size:.64rem; letter-spacing:.05em; text-transform:uppercase; color:#8a93a3; text-align:left; padding:8px 4px 4px; }
  .rc-lines td { padding:3px 4px; vertical-align:middle; }
  .rc-lines td.x { width:32px; text-align:center; }
  .rc-lines td.x button { border:0; background:none; color:#c0392b; font-size:1.15rem; cursor:pointer; }
  .rc-lines tr.lock td { color:#4b5563; font-size:.82rem; padding:7px 6px; background:#f7f8fb; border-bottom:1px solid #eef0f4; }
  .pill { display:inline-block; padding:2px 8px; border-radius:20px; font-size:.7rem; font-weight:700; white-space:nowrap; }
  .pill.sent { background:#eef0f4; color:#4b5563; } .pill.old { background:#f3f0fb; color:#5a47b8; } .pill.wait { background:#fff3dc; color:#9a5b00; }
  .rc-btn { height:34px; border-radius:9px; border:1px solid var(--line, #dfe3ea); background:#fff; padding:0 14px; font-weight:700; font-size:.82rem; cursor:pointer; color:var(--ink, #1d2433); }
  .rc-btn.pri { background:var(--accent, #4f46e5); border-color:var(--accent, #4f46e5); color:#fff; }
  .rc-btn.del { color:#c0392b; border-color:#f3d3d3; }
  .rc-hint { font-size:.76rem; color:var(--muted, #6b7385); margin:6px 0 0; }
  .rc-foot { display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap; padding:12px 14px; border-top:1px solid var(--line, #eef0f4); }
  .rc-tot { font-size:.86rem; } .rc-tot b { font-size:1rem; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz rc">
      <div class="mz-hero">
        <div>
          <h1>{{ $contract ? 'Contract ' . $contract->contract_no : 'New contract' }}</h1>
          <p>{{ $contract ? $contract->tenant_name . ($contract->unit_no ? ' · ' . $contract->unit_no : '') . ($contract->building ? ' · ' . $contract->building : '') : 'Tenant, unit and the cheques / cash payments of the contract' }}</p>
        </div>
        <div class="mz-right">
          <a class="mz-hb" href="{{ route('rent-requests.index', ['show' => 'contracts']) }}"><i class="mdi mdi-arrow-left"></i> Contracts</a>
          @if($contract)<a class="mz-hb" href="{{ route('rent-requests.contract.new') }}"><i class="mdi mdi-plus"></i> New contract</a>@endif
        </div>
      </div>

      @if($m = session('success'))<div class="mz-alert ok">{{ $m }}</div>@endif
      @if($m = session('error'))<div class="mz-alert err">{{ $m }}</div>@endif

      <form method="POST" action="{{ $contract ? route('rent-requests.contract.save', $contract->id) : route('rent-requests.contract.store') }}" id="rcForm">
        @csrf
        <div class="mz-card" style="margin-bottom:12px">
          <div class="mz-card-h"><h3>Contract {{ $contract ? $contract->contract_no : '(number given on saving)' }}</h3>
            @if($headLocked)<small><i class="mdi mdi-lock-outline"></i> Tenant, building and unit are locked: {{ $locked->count() }} line(s) already sent to the landlord</small>@endif</div>
          <div class="rc-head">
            <div><label>Tenant name *</label><input name="tenant_name" list="dl-tenant" value="{{ $val('tenant_name') }}" required maxlength="191" @if($headLocked) readonly @endif></div>
            <div><label>Building</label><input name="building" list="dl-building" value="{{ $val('building') }}" maxlength="120" @if($headLocked) readonly @endif></div>
            <div><label>Unit no</label><input name="unit_no" list="dl-unit" value="{{ $val('unit_no') }}" maxlength="120" @if($headLocked) readonly @endif></div>
            <div><label>Bank (default)</label><input name="bank" list="dl-bank" value="{{ $val('bank') }}" maxlength="60"></div>
          </div>
          <div class="rc-head2">
            <div><label>Contract from</label><input type="date" name="start_date" value="{{ $val('start_date') }}"></div>
            <div><label>Contract to</label><input type="date" name="end_date" value="{{ $val('end_date') }}"></div>
            <div><label>Remarks</label><input name="remarks" value="{{ $val('remarks') }}" maxlength="500"></div>
          </div>
        </div>

        <div class="mz-card" style="overflow:hidden">
          <div class="mz-card-h"><h3>Cheques and cash payments</h3><small>One line per cheque. Ejari / VAT / deposit paid in cash or by transfer: choose Cash deposit or Bank transfer.</small></div>
          <div class="mz-scroll" style="padding:0 10px">
            <table class="rc-lines">
              <thead><tr><th style="width:135px">Payment</th><th style="width:120px">Cheque no</th><th style="width:150px">Date</th><th style="width:120px">Amount</th><th style="width:100px">Bank</th><th>Details (e.g. Rent - 2nd instalment)</th><th style="width:130px">Request</th><th></th></tr></thead>
              <tbody>
                @foreach($locked as $l)
                  <tr class="lock">
                    <td>{{ $l->pay_type === 'Cash' ? ($l->cheque_no === 'BANK TRANSFER' ? 'Bank transfer' : 'Cash deposit') : 'Cheque' }}</td>
                    <td>{{ $l->pay_type === 'Cash' ? '' : $l->cheque_no }}</td>
                    <td>{{ $d($l->cheque_date) }}</td>
                    <td style="text-align:right"><b>{{ $fmt($l->amount) }}</b></td>
                    <td>{{ $l->bank }}</td>
                    <td>{{ $l->details }}</td>
                    <td><span class="pill sent">{{ $l->request->request_no ?? '' }} · {{ $l->serial_no }}</span></td>
                    <td class="x" title="Sent to the landlord: cannot be changed"><i class="mdi mdi-lock-outline" style="color:#9aa3b2"></i></td>
                  </tr>
                @endforeach
              </tbody>
              <tbody id="rcLines"></tbody>
            </table>
          </div>
          <div style="padding:8px 14px 0"><button type="button" class="rc-btn" id="rcAdd"><i class="mdi mdi-plus"></i> Add line</button>
            <p class="rc-hint">A new line copies the previous line (date, amount, bank, details) with the next cheque number: change what differs. Each line goes into the landlord request of its own month.</p></div>
          <div class="rc-foot">
            <div class="rc-tot">Lines: <b id="rcCount">0</b> · Total: <b id="rcTotal">0.00</b>@if($locked->count()) <span class="rc-hint">(incl. {{ $locked->count() }} sent: {{ $fmt($locked->sum('amount')) }})</span>@endif</div>
            <div style="display:flex;gap:8px">
              @if($contract && !$headLocked)
                <button type="button" class="rc-btn del" onclick="if(confirm('Delete contract {{ $contract->contract_no }} and all its lines?')) document.getElementById('rcDel').submit();"><i class="mdi mdi-delete-outline"></i> Delete contract</button>
              @endif
              <a class="rc-btn" style="display:inline-flex;align-items:center;text-decoration:none" href="{{ route('rent-requests.index', ['show' => 'contracts']) }}">Cancel</a>
              <button class="rc-btn pri" type="submit"><i class="mdi mdi-content-save-outline"></i> Save contract</button>
            </div>
          </div>
        </div>
      </form>
      @if($contract && !$headLocked)
        <form method="POST" id="rcDel" action="{{ route('rent-requests.contract.delete', $contract->id) }}">@csrf</form>
      @endif
    </div>
  </div>
</div>

<datalist id="dl-tenant">@foreach($suggest['tenants'] as $v)<option value="{{ $v }}">@endforeach</datalist>
<datalist id="dl-building">@foreach($suggest['buildings'] as $v)<option value="{{ $v }}">@endforeach</datalist>
<datalist id="dl-unit">@foreach($suggest['units'] as $v)<option value="{{ $v }}">@endforeach</datalist>
<datalist id="dl-bank">@foreach($suggest['banks'] as $v)<option value="{{ $v }}">@endforeach</datalist>

<script>
(function () {
  var body = document.getElementById('rcLines'), n = 0;
  var lockedSum = {{ (float) $locked->sum('amount') }}, lockedN = {{ $locked->count() }};
  function esc(v) { return String(v == null ? '' : v).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;'); }
  function addLine(v, copyPrev) {
    v = v || {};
    var prev = body.querySelector('tr:last-child');
    if (copyPrev && prev) {
      // copy the previous line: payment type, date, amount, bank, details; next cheque number
      var g = function (k) { var f = prev.querySelector('[name$="[' + k + ']"]'); return f ? f.value : ''; };
      v = { mode: g('mode'), cheque_date: g('cheque_date'), amount: g('amount'), bank: g('bank'), details: g('details') };
      var pc = g('cheque_no');
      if (v.mode === 'Cheque' && /^\d+$/.test(pc)) { var nx = String(parseInt(pc, 10) + 1); while (nx.length < pc.length) nx = '0' + nx; v.cheque_no = nx; }
    }
    var i = n++, tr = document.createElement('tr'), mode = v.mode || 'Cheque';
    tr.innerHTML =
      (v.id ? '<input type="hidden" name="lines[' + i + '][id]" value="' + esc(v.id) + '">' : '') +
      '<td><select name="lines[' + i + '][mode]">' + ['Cheque', 'Cash deposit', 'Bank transfer'].map(function (o) { return '<option' + (o === mode ? ' selected' : '') + '>' + o + '</option>'; }).join('') + '</select></td>' +
      '<td><input name="lines[' + i + '][cheque_no]" maxlength="60" value="' + esc(v.cheque_no) + '"></td>' +
      '<td><input type="date" name="lines[' + i + '][cheque_date]" value="' + esc(v.cheque_date) + '"></td>' +
      '<td><input type="number" step="0.01" min="0" name="lines[' + i + '][amount]" value="' + esc(v.amount) + '" style="text-align:right"></td>' +
      '<td><input name="lines[' + i + '][bank]" list="dl-bank" maxlength="60" value="' + esc(v.bank) + '" placeholder="default"></td>' +
      '<td><input name="lines[' + i + '][details]" maxlength="500" value="' + esc(v.details) + '"></td>' +
      '<td>' + (v.id ? (v.sent_before ? '<span class="pill old">Sent before</span>' : '<span class="pill wait">Waiting</span>') : '<span class="pill wait">New</span>') + '</td>' +
      '<td class="x"><button type="button" title="Remove this line">&times;</button></td>';
    body.appendChild(tr);
    var sel = tr.querySelector('select'), chq = tr.querySelector('[name$="[cheque_no]"]');
    function sync() { var c = sel.value === 'Cheque'; chq.readOnly = !c; if (!c) chq.value = ''; chq.placeholder = c ? '' : sel.value.toUpperCase(); }
    sel.addEventListener('change', sync); sync();
    tr.querySelector('.x button').addEventListener('click', function () {
      if (v.id && !confirm('Remove this line? It is deleted when you save.')) return;
      tr.remove(); total();
    });
    tr.querySelector('[name$="[amount]"]').addEventListener('input', total);
    total();
    return tr;
  }
  function total() {
    var t = lockedSum, c = lockedN;
    body.querySelectorAll('[name$="[amount]"]').forEach(function (i) { t += parseFloat(i.value) || 0; c++; });
    document.getElementById('rcTotal').textContent = t.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    document.getElementById('rcCount').textContent = c;
  }
  document.getElementById('rcAdd').addEventListener('click', function () {
    var tr = addLine(null, true);
    var f = tr.querySelector('[name$="[cheque_no]"]'); if (f && !f.readOnly) f.focus();
  });
  var start = @json($editLines);
  if (start.length) start.forEach(function (l) { addLine(l); });
  else if (!lockedN) addLine({ bank: '' });
  // a line without its date or amount is not lost silently: the browser asks for it
  document.getElementById('rcForm').addEventListener('submit', function (e) {
    var bad = null;
    body.querySelectorAll('tr').forEach(function (tr) {
      var a = tr.querySelector('[name$="[amount]"]'), dt = tr.querySelector('[name$="[cheque_date]"]');
      if (!bad && a && a.value && dt && !dt.value) bad = tr;
    });
    if (bad) { e.preventDefault(); alert('A line has an amount but no date. Enter its date.'); }
  });
})();
</script>
@endsection
