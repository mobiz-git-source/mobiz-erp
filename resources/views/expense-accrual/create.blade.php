@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
<style>
  .ea-top { display:flex; align-items:flex-start; justify-content:space-between; gap:10px; }
  .ea-top h1 { margin:0; font-size:1.25rem; font-weight:700; color:var(--ink); }
  .ea-top p { margin:3px 0 0; font-size:.82rem; color:var(--muted); }
  .ea-form { padding:16px; }
  .ea-sec { font-size:.7rem; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:var(--muted); margin:0 0 8px; }
  .ea-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(200px, 1fr)); gap:12px 14px; }
  .ea-f { min-width:0; } .ea-f.wide { grid-column:span 2; } .ea-f.full { grid-column:1 / -1; }
  @media (max-width:560px) { .ea-f.wide { grid-column:auto; } }
  .ea-f > label { display:block; font-size:.68rem !important; font-weight:700 !important; letter-spacing:.06em; text-transform:uppercase !important; color:var(--muted) !important; margin:0 0 4px !important; }
  .ea-f .req { color:var(--bad); }
  .mz .fc { width:100%; height:38px; border-radius:10px; border:1px solid #e3e7ef; font-size:.86rem; color:var(--ink); background:#fff; padding:0 12px; }
  .mz .fc:focus { outline:none; border-color:var(--accent); box-shadow:var(--mz-focus-ring); }
  .mz input.n { text-align:right; font-variant-numeric:tabular-nums; }
  .ea-divider { height:1px; background:var(--line); margin:16px 0; border:0; }
  .ea-lines td { padding:5px 6px !important; }
  .ea-lines .fc { height:34px; }
  .ea-total td { font-weight:800; font-size:.95rem; }
  .ea-actions { display:flex; justify-content:flex-end; gap:8px; margin-top:16px; }
  .ea-sbtn { display:inline-flex; align-items:center; gap:7px; height:40px; padding:0 18px; border-radius:10px; font-size:.86rem; font-weight:600; border:1px solid #e3e7ef; background:#fff; color:#334155 !important; cursor:pointer; }
  .ea-sbtn.pri { background:linear-gradient(135deg, #4f46e5, #6d5dfc); border-color:transparent; color:#fff !important; }
  .ea-sbtn[disabled] { opacity:.6; cursor:wait; }
  .ea-preview { margin-top:14px; padding:12px 14px; border-radius:12px; background:var(--soft); border:1px dashed #dfe3ec; font-size:.84rem; }
  .ea-preview table { width:100%; font-size:.82rem; } .ea-preview td { padding:2px 4px; } .ea-preview .n { text-align:right; }
</style>
@php
  $oldAcc = old('line_item', ['']);
  $oldDesc = old('line_desc', []);
  $oldAmt = old('line_amount', []);
@endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-card" style="padding:14px 16px;margin-bottom:10px">
        <div class="ea-top">
          <div><h1>New expense accrual</h1><p>Books the expense now and what is owed to a payable account — no supplier needed.</p></div>
          <div style="margin-left:auto">@include('partials.back-link', ['url' => route('expense-accrual.index')])</div>
        </div>
      </div>

      @if ($errors->any())<div class="mz-alert err"><b>Please check the form:</b><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif

      <form method="POST" action="{{ route('expense-accrual.store') }}" id="eaForm" class="mz-card ea-form">
        @csrf
        <input type="hidden" name="idempotency_token" value="{{ old('idempotency_token', (string) \Illuminate\Support\Str::uuid()) }}">

        <div class="ea-sec">Voucher</div>
        <div class="ea-grid">
          <div class="ea-f"><label>Date <span class="req">*</span></label><input type="date" class="fc" name="voucher_date" value="{{ old('voucher_date', date('Y-m-d')) }}" required></div>
          <div class="ea-f"><label>For month</label><input type="month" class="fc" name="period_month" value="{{ old('period_month') }}"></div>
          <div class="ea-f wide"><label>Payable account <span class="req">*</span></label>
            <select class="fc" name="payable_account_id" id="payable" required>
              <option value="">Choose the liability to credit</option>
              @foreach($payables as $p)<option value="{{ $p->id }}" {{ (string) old('payable_account_id') === (string) $p->id ? 'selected' : '' }}>{{ $p->code ? $p->code . ' – ' : '' }}{{ $p->name }}</option>@endforeach
            </select>
          </div>
          <div class="ea-f wide"><label>Owed to</label><input type="text" class="fc" name="party_name" value="{{ old('party_name') }}" maxlength="150" placeholder="e.g. LHT business partners"></div>
          <div class="ea-f"><label>Reference</label><input type="text" class="fc" name="reference" value="{{ old('reference') }}" maxlength="100"></div>
          <div class="ea-f full"><label>Narration <span class="req">*</span></label><input type="text" class="fc" name="narration" value="{{ old('narration') }}" maxlength="500" required placeholder="e.g. LHT business commission June 2026"></div>
        </div>
        <div class="mz-sub" style="margin-top:6px">The list shows liability accounts that are not a supplier's payable account.</div>

        <hr class="ea-divider">
        <div class="ea-sec">Expenses</div>
        <div class="mz-sub" style="margin:-4px 0 8px">Choose the expense as on a purchase; it is posted to the expense GL linked to it in the product master.</div>
        <table class="mz-tbl ea-lines" id="eaLines">
          <thead><tr><th style="width:32%">Expense</th><th style="width:22%">Posted to (GL)</th><th>Description</th><th class="n" style="width:160px">Amount</th><th style="width:44px"></th></tr></thead>
          <tbody>
          @foreach($oldAcc as $k => $acc)
            <tr>
              <td><select class="fc ea-acc" name="line_item[]"><option value="">Choose expense</option>
                @foreach($expenses as $x)<option value="{{ $x->id }}" data-gl="{{ $x->gl_name }}" {{ (string) $acc === (string) $x->id ? 'selected' : '' }}>{{ $x->name }}</option>@endforeach
              </select></td>
              <td class="ea-gl mz-sub" style="white-space:normal">–</td>
              <td><input type="text" class="fc" name="line_desc[]" value="{{ $oldDesc[$k] ?? '' }}" maxlength="255"></td>
              <td><input type="number" class="fc n ea-amt" name="line_amount[]" value="{{ $oldAmt[$k] ?? '' }}" step="{{ 1 / (10 ** $dec) }}" min="0"></td>
              <td><button type="button" class="mz-btn del ea-rm" title="Remove line">&times;</button></td>
            </tr>
          @endforeach
          </tbody>
          <tfoot><tr class="ea-total"><td colspan="3"><button type="button" class="mz-btn" id="eaAdd"><i class="mdi mdi-plus"></i> Add line</button></td><td class="n" id="eaTotal">0.00</td><td></td></tr></tfoot>
        </table>

        <div class="ea-preview" id="eaPreview" style="display:none"></div>

        <div class="ea-actions">
          <a href="{{ route('expense-accrual.index') }}" class="ea-sbtn">Cancel</a>
          <button type="submit" class="ea-sbtn pri" id="eaSave"><i class="mdi mdi-check"></i> Save and post</button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
(function () {
  var DEC = {{ (int) $dec }}, tbody = document.querySelector('#eaLines tbody');
  function fmt(n) { return (Number(n) || 0).toLocaleString(undefined, { minimumFractionDigits: DEC, maximumFractionDigits: DEC }); }
  function esc(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
  function recalc() {
    var total = 0, rows = [];
    tbody.querySelectorAll('tr').forEach(function (tr) {
      var a = parseFloat(tr.querySelector('.ea-amt').value) || 0, sel = tr.querySelector('.ea-acc');
      total += a;
      var gl = sel.value ? (sel.options[sel.selectedIndex].getAttribute('data-gl') || '') : '';
      tr.querySelector('.ea-gl').textContent = gl || '–';
      if (a > 0 && sel.value) rows.push([gl + ' (' + sel.options[sel.selectedIndex].text + ')', a]);
    });
    document.getElementById('eaTotal').textContent = fmt(total);
    var p = document.getElementById('payable'), box = document.getElementById('eaPreview');
    if (!rows.length || !p.value) { box.style.display = 'none'; return; }
    var h = '<b>Entry to be posted</b><table>';
    rows.forEach(function (r) { h += '<tr><td>Dr ' + esc(r[0]) + '</td><td class="n">' + fmt(r[1]) + '</td><td></td></tr>'; });
    h += '<tr><td>Cr ' + esc(p.options[p.selectedIndex].text) + '</td><td></td><td class="n">' + fmt(total) + '</td></tr></table>';
    box.innerHTML = h; box.style.display = '';
  }
  document.getElementById('eaAdd').addEventListener('click', function () {
    var tr = tbody.querySelector('tr').cloneNode(true);
    tr.querySelectorAll('input').forEach(function (i) { i.value = ''; });
    tr.querySelector('select').value = '';
    tbody.appendChild(tr); recalc();
  });
  tbody.addEventListener('click', function (e) {
    if (!e.target.closest('.ea-rm')) return;
    var trs = tbody.querySelectorAll('tr');
    if (trs.length > 1) e.target.closest('tr').remove();
    else trs[0].querySelectorAll('input, select').forEach(function (i) { i.value = ''; });
    recalc();
  });
  tbody.addEventListener('input', recalc);
  tbody.addEventListener('change', recalc);
  document.getElementById('payable').addEventListener('change', recalc);
  document.getElementById('eaForm').addEventListener('submit', function () {
    var b = document.getElementById('eaSave'); setTimeout(function () { b.disabled = true; b.textContent = 'Saving…'; }, 0);
  });
  recalc();
})();
</script>
@endsection
