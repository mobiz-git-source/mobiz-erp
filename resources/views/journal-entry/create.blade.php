@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php
    $dec = (int) ($currencyDecimals ?? 2);
    $J = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT;
    $oldLines = collect(old('entries', []))->values()->map(fn ($e) => [
        'posting_type' => $e['posting_type'] ?? 'debit', 'account_id' => $e['account_id'] ?? '', 'doc_amount' => $e['doc_amount'] ?? '',
    ]);
    if ($oldLines->isEmpty()) $oldLines = collect([['posting_type' => 'debit', 'account_id' => '', 'doc_amount' => ''], ['posting_type' => 'credit', 'account_id' => '', 'doc_amount' => '']]);
@endphp
<style>
  .je .je-body { padding:16px 18px 18px; }
  .je .je-sec { font-size:.7rem; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:var(--muted); margin:16px 0 8px; display:flex; align-items:center; gap:8px; }
  .je .je-sec::after { content:''; flex:1; height:1px; background:var(--line); }
  .je .je-sec:first-child { margin-top:0; }
  .je-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(180px, 1fr)); gap:10px 14px; }
  .je-grid .wide { grid-column:1 / -1; }
  .je label { display:block; font-size:.66rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:#6b7385; margin-bottom:5px; }
  .je .fc { width:100%; height:38px; border:1px solid #e3e7ef; border-radius:9px; font-size:.86rem; color:var(--ink); background:#fff; padding:0 11px; }
  .je textarea.fc { height:64px; padding:8px 11px; resize:vertical; }
  .je .fc:focus { border-color:var(--accent); box-shadow:var(--mz-focus-ring); outline:none; }
  .je .fc[readonly] { background:#f5f6fa; color:#4b5563; }
  .je input[type=number]::-webkit-outer-spin-button, .je input[type=number]::-webkit-inner-spin-button { -webkit-appearance:none; margin:0; }
  .je input[type=number] { -moz-appearance:textfield; }
  .je .select2-container { width:100% !important; }
  .je .select2-container--default .select2-selection--single { height:38px !important; border:1px solid #e3e7ef !important; border-radius:9px !important; display:flex !important; align-items:center; }
  .je .select2-container--default .select2-selection--single .select2-selection__rendered { line-height:normal !important; padding-left:11px !important; padding-right:40px !important; font-size:.86rem; width:100%; }
  .je .select2-container--default .select2-selection--single .select2-selection__arrow { height:36px !important; top:1px !important; }

  .je-lines { border:1px solid var(--line); border-radius:12px; overflow:auto; }
  .je-lines table { width:100%; border-collapse:separate; border-spacing:0; font-size:.84rem; }
  .je-lines th { background:var(--soft); color:var(--mz-th-color); font-size:var(--mz-th-size); font-weight:700; letter-spacing:.05em; text-transform:uppercase; padding:9px 8px; border-bottom:1px solid var(--line); text-align:left; white-space:nowrap; }
  .je-lines th.n, .je-lines td.n { text-align:right; }
  .je-lines td { padding:6px 6px; border-bottom:1px solid #f1f2f6; vertical-align:middle; }
  .je-lines tfoot td { background:#fafbff; font-weight:700; border-bottom:0; border-top:1px solid var(--line); padding:10px 8px; }
  .je-seg { display:inline-flex; background:#f1f2f7; border-radius:9px; padding:3px; }
  .je-seg button { border:0; background:none; height:30px; padding:0 12px; border-radius:7px; font-weight:700; font-size:.76rem; color:var(--muted); cursor:pointer; }
  .je-seg button.on.dr { background:#e7f1ff; color:#1d4ed8; } .je-seg button.on.cr { background:#fde8ef; color:#be185d; }
  .je-amt { text-align:right; font-variant-numeric:tabular-nums; }
  .je-x { width:32px; height:32px; border-radius:8px; border:1px solid #f3d3d3; background:#fff; color:var(--bad); cursor:pointer; font-size:1.1rem; line-height:1; }
  .je-x:hover { background:var(--bad-soft); }
  .je-add { margin-top:10px; height:34px; border-radius:9px; font-size:.8rem; font-weight:600; padding:0 14px; background:#fff; color:var(--accent); border:1px dashed #c9cdf8; cursor:pointer; }
  .je-add:hover { background:#f3f3ff; }
  .je-fill { border:0; background:none; color:var(--accent); font-weight:700; font-size:.72rem; cursor:pointer; padding:0 4px; }
  .je-sum { display:flex; flex-wrap:wrap; gap:10px; margin-top:12px; }
  .je-sum div { flex:1 1 160px; background:var(--soft); border:1px solid var(--line); border-radius:12px; padding:9px 12px; }
  .je-sum span { display:block; font-size:.62rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); }
  .je-sum b { font-size:1.05rem; font-variant-numeric:tabular-nums; }
  .je-sum .ok { background:var(--good-soft); border-color:#c8ecda; } .je-sum .ok b { color:var(--good); }
  .je-sum .bad { background:var(--bad-soft); border-color:#f6d0d0; } .je-sum .bad b { color:var(--bad); }
  .je-foot { display:flex; justify-content:flex-end; gap:8px; margin-top:16px; padding-top:14px; border-top:1px solid var(--line); }
  .je-foot .btn { height:40px; border-radius:10px; font-weight:700; font-size:.86rem; padding:0 20px; display:inline-flex; align-items:center; gap:6px; }
  .je-foot .btn-primary { background:var(--accent); border-color:var(--accent); }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz je">
      <div class="mz-hero">
        <div><h1>New journal entry</h1><p>Debits must equal credits · posts to the GL when saved</p></div>
        <div class="mz-right">@include('partials.back-link', ['url' => route('journal.index')])</div>
      </div>

      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
      @if($errors->any())<div class="mz-alert err">@foreach($errors->all() as $er)<div>{{ $er }}</div>@endforeach</div>@endif

      <div class="mz-card">
        <form action="{{ route('journal.store') }}" method="POST" class="je-body" id="jeForm">
          @csrf
          <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
          <input type="hidden" name="doc_amount" id="main_doc_amount">
          <input type="hidden" name="local_amount" id="main_local_amount">
          <input type="hidden" name="total_debit_amount" id="total_debit_amount">
          <input type="hidden" name="total_credit_amount" id="total_credit_amount">

          <div class="je-sec">Journal</div>
          <div class="je-grid">
            <div><label>Date</label><input type="date" name="date" class="fc" required value="{{ old('date', date('Y-m-d')) }}"></div>
            <div><label>Currency</label>
              <select name="currency_id" id="currency_id" class="fc" required>
                @foreach($currencies as $currency)
                  <option value="{{ $currency->id }}" {{ (string) old('currency_id') === (string) $currency->id || (!old('currency_id') && $currency->is_default == 'Yes') ? 'selected' : '' }}>{{ $currency->currency }}</option>
                @endforeach
              </select>
            </div>
            <div><label>Exchange rate</label><input type="number" name="ex_rate" id="main_ex_rate" class="fc" value="1" readonly style="text-align:right"></div>
            <div class="wide"><label>Narration</label><textarea name="narration" class="fc" required maxlength="1000" placeholder="Why this entry is made">{{ old('narration') }}</textarea></div>
          </div>

          <div class="je-sec">Lines</div>
          <div class="je-lines">
            <table>
              <thead><tr><th style="width:150px">Dr / Cr</th><th>Account</th><th class="n" style="width:170px">Debit</th><th class="n" style="width:170px">Credit</th><th style="width:44px"></th></tr></thead>
              <tbody id="entryRows"></tbody>
              <tfoot><tr><td colspan="2">Total</td><td class="n" id="jeDr">0</td><td class="n" id="jeCr">0</td><td></td></tr></tfoot>
            </table>
          </div>
          <button type="button" class="je-add" id="add-row"><i class="mdi mdi-plus"></i> Add line</button>

          <div class="je-sum">
            <div><span>Total debit</span><b id="sumDr">0</b></div>
            <div><span>Total credit</span><b id="sumCr">0</b></div>
            <div id="sumDiffBox"><span id="sumDiffLbl">Difference</span><b id="sumDiff">0</b></div>
          </div>

          <div class="je-foot">
            <a href="{{ route('journal.index') }}" class="btn btn-light border">Cancel</a>
            <button type="submit" id="submitBtn" class="btn btn-primary" disabled><i class="mdi mdi-content-save"></i> Save journal</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
(function () {
  var DEC = {{ $dec }};
  var ACCOUNTS = {!! json_encode($accounts->map(fn ($a) => ['id' => $a->id, 'name' => $a->Code . ' - ' . $a->name])->values(), $J) !!};
  var START = {!! json_encode($oldLines, $J) !!};
  var body = document.getElementById('entryRows'), n = 0;
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var r2 = function (v) { return Math.round((Number(v) || 0) * Math.pow(10, DEC)) / Math.pow(10, DEC); };
  var fmt = function (v) { return (Number(v) || 0).toLocaleString(undefined, { minimumFractionDigits: DEC, maximumFractionDigits: DEC }); };
  var opts = '<option value="">Select account</option>' + ACCOUNTS.map(function (a) { return '<option value="' + a.id + '">' + esc(a.name) + '</option>'; }).join('');

  function addRow(d) {
    d = d || {}; var i = n++, type = d.posting_type === 'credit' ? 'credit' : 'debit';
    var tr = document.createElement('tr'); tr.dataset.i = i;
    tr.innerHTML =
      '<td><input type="hidden" class="posting_type" name="entries[' + i + '][posting_type]" value="' + type + '">' +
        '<span class="je-seg"><button type="button" class="dr' + (type === 'debit' ? ' on' : '') + '" data-t="debit">Debit</button><button type="button" class="cr' + (type === 'credit' ? ' on' : '') + '" data-t="credit">Credit</button></span></td>' +
      '<td><select class="fc je-acc" name="entries[' + i + '][account_id]" required>' + opts + '</select></td>' +
      '<td class="n"><input type="number" step="any" min="0" class="fc je-amt je-dr" placeholder="0"' + (type === 'credit' ? ' disabled' : '') + '></td>' +
      '<td class="n"><input type="number" step="any" min="0" class="fc je-amt je-cr" placeholder="0"' + (type === 'debit' ? ' disabled' : '') + '></td>' +
      '<td><input type="hidden" class="doc_amount" name="entries[' + i + '][doc_amount]"><input type="hidden" class="local_amount" name="entries[' + i + '][local_amount]">' +
        '<button type="button" class="je-x remove-row" title="Remove line">×</button></td>';
    body.appendChild(tr);
    var sel = tr.querySelector('.je-acc'); sel.value = d.account_id || '';
    if (d.doc_amount) tr.querySelector(type === 'debit' ? '.je-dr' : '.je-cr').value = d.doc_amount;
    if (window.jQuery && jQuery.fn.select2) jQuery(sel).select2({ width: '100%', placeholder: 'Select account' });
    return tr;
  }

  function calc() {
    var ex = parseFloat(document.getElementById('main_ex_rate').value) || 1, dr = 0, cr = 0, rows = body.querySelectorAll('tr');
    rows.forEach(function (tr) {
      var t = tr.querySelector('.posting_type').value, inp = tr.querySelector(t === 'debit' ? '.je-dr' : '.je-cr');
      var amt = Math.abs(parseFloat(inp.value) || 0);
      tr.querySelector('.doc_amount').value = amt ? r2(amt) : '';
      tr.querySelector('.local_amount').value = amt ? r2(amt * ex) : '';
      if (t === 'debit') dr += r2(amt * ex); else cr += r2(amt * ex);
    });
    dr = r2(dr); cr = r2(cr);
    var diff = r2(dr - cr), ok = dr > 0 && diff === 0 && rows.length >= 2;
    document.getElementById('jeDr').textContent = fmt(dr); document.getElementById('jeCr').textContent = fmt(cr);
    document.getElementById('sumDr').textContent = fmt(dr); document.getElementById('sumCr').textContent = fmt(cr);
    document.getElementById('sumDiff').textContent = fmt(Math.abs(diff));
    document.getElementById('sumDiffLbl').textContent = diff === 0 ? 'Balanced' : (diff > 0 ? 'Credit short by' : 'Debit short by');
    document.getElementById('sumDiffBox').className = dr > 0 ? (diff === 0 ? 'ok' : 'bad') : '';
    ['total_debit_amount', 'main_doc_amount', 'main_local_amount'].forEach(function (id) { document.getElementById(id).value = dr; });
    document.getElementById('total_credit_amount').value = cr;
    document.getElementById('submitBtn').disabled = !ok;
    return diff;
  }

  body.addEventListener('input', function (e) { if (e.target.classList.contains('je-amt')) calc(); });
  body.addEventListener('click', function (e) {
    var b = e.target.closest('[data-t]');
    if (b) {
      var tr = b.closest('tr'), t = b.dataset.t, from = tr.querySelector(t === 'debit' ? '.je-cr' : '.je-dr'), to = tr.querySelector(t === 'debit' ? '.je-dr' : '.je-cr');
      tr.querySelector('.posting_type').value = t;
      tr.querySelectorAll('[data-t]').forEach(function (x) { x.classList.toggle('on', x === b); });
      if (from.value && !to.value) to.value = from.value;
      from.value = ''; from.disabled = true; to.disabled = false; to.focus(); calc(); return;
    }
    if (e.target.closest('.remove-row')) {
      if (body.querySelectorAll('tr').length <= 2) return;   // keep at least one debit and one credit line
      e.target.closest('tr').remove(); calc();
    }
  });
  // double-click an empty amount: fill the difference that balances the entry
  body.addEventListener('dblclick', function (e) {
    if (!e.target.classList.contains('je-amt') || e.target.disabled) return;
    e.target.value = ''; var diff = calc(), isDr = e.target.classList.contains('je-dr');
    if ((isDr && diff < 0) || (!isDr && diff > 0)) { e.target.value = Math.abs(diff).toFixed(DEC); calc(); }
  });
  body.addEventListener('wheel', function (e) { if (e.target.classList.contains('je-amt')) e.target.blur(); });
  document.getElementById('add-row').addEventListener('click', function () {
    var diff = calc(), tr = addRow({ posting_type: diff > 0 ? 'credit' : 'debit' });
    var inp = tr.querySelector(diff > 0 ? '.je-cr' : '.je-dr');
    if (diff !== 0) inp.value = Math.abs(diff).toFixed(DEC);
    calc();
  });
  document.getElementById('jeForm').addEventListener('submit', function (e) {
    if (calc() !== 0) { e.preventDefault(); return; }
    var missing = Array.prototype.some.call(body.querySelectorAll('.je-acc'), function (s) { return !s.value; });
    if (missing) { e.preventDefault(); alert('Pick an account on every line.'); return; }
    var zero = Array.prototype.some.call(body.querySelectorAll('.doc_amount'), function (h) { return !(parseFloat(h.value) > 0); });
    if (zero) { e.preventDefault(); alert('Every line needs an amount, or remove the empty line.'); return; }
    document.getElementById('submitBtn').disabled = true;
  });

  START.forEach(addRow);
  calc();
})();
</script>
@endsection
