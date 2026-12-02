{{-- Supplier debit note form (create = draft, edit = confirm). $debitNote = null on create. customer_id holds the SUPPLIER id.
     Needs $customers (suppliers), $accounts, $currencyDecimals, $plan (supplier_outstanding id => amount). --}}
@php
  $cn = $debitNote ?? null;
  $edit = (bool) $cn;
  $dec = (int) ($currencyDecimals ?? 2);
  $v = fn ($k, $d = '') => old($k, $cn ? ($cn->$k ?? $d) : $d);
  $date = old('in_date', $cn && $cn->in_date ? \Carbon\Carbon::parse($cn->in_date)->toDateString() : date('Y-m-d'));
  $vatType = old('vat_type', $cn ? ($cn->vat_type ?: ((float) $cn->vat > 0 ? 'vat' : 'no_vat')) : 'no_vat');
  $planAmounts = collect(old('alloc', ($plan ?? collect())->all()))->map(fn ($a) => (float) $a)->filter(fn ($a) => $a > 0);
@endphp
<style>
  .cn .fc { width:100%; height:40px; border:1px solid var(--line); border-radius:8px; padding:0 12px; font-size:.86rem; background:#fff; }
  .cn textarea.fc { height:auto; padding:9px 12px; }
  .cn .fc:focus { outline:none; border-color:var(--accent); box-shadow:var(--mz-focus-ring); }
  .cn .fc[readonly] { background:#f8f9fc; font-weight:700; }
  .cn .fc.n { text-align:right; font-variant-numeric:tabular-nums; }
  .cn label.fl { display:block; font-size:.66rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--muted); margin-bottom:5px; }
  .cn label.fl.req::after { content:' *'; color:#dc2626; }
  .cn .grid { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:14px 16px; }
  .cn .span2 { grid-column:span 2; } .cn .span4 { grid-column:1 / -1; }
  .cn .sec { padding:16px 18px; }
  .cn .sec-h { display:flex; align-items:center; gap:10px; padding:12px 18px; border-bottom:1px solid var(--line); font-weight:800; font-size:.9rem; }
  .cn .sec-h small { font-weight:600; color:var(--muted); font-size:.76rem; }
  .cn .select2-container { width:100% !important; }
  .cn .select2-container .select2-selection--single { height:40px !important; border:1px solid var(--line) !important; border-radius:8px !important; display:flex; align-items:center; }
  .cn .select2-container .select2-selection--single .select2-selection__rendered { line-height:38px !important; padding-left:12px !important; font-size:.86rem; }
  .cn .select2-container .select2-selection--single .select2-selection__arrow { height:38px !important; }
  .cn .sumbar { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:12px; padding:14px 18px; border-bottom:1px solid var(--line); background:#fbfbfe; }
  .cn .sumbar div { background:#fff; border:1px solid var(--line); border-radius:10px; padding:9px 14px; }
  .cn .sumbar span { display:block; font-size:.64rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--muted); }
  .cn .sumbar b { display:block; font-size:1.15rem; font-weight:800; margin-top:2px; font-variant-numeric:tabular-nums; }
  .cn .sumbar .over { border-color:#fecaca; background:#fef2f2; } .cn .sumbar .over b { color:#b91c1c; }
  .cn .at { width:100%; border-collapse:separate; border-spacing:0; font-size:.82rem; }
  .cn .at th { position:sticky; top:0; z-index:1; background:#f8f9fc; font-size:var(--mz-th-size); font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--mz-th-color); padding:9px 10px; border-bottom:1px solid var(--line); text-align:left; white-space:nowrap; }
  .cn .at td { padding:7px 10px; border-bottom:1px solid #f1f3f8; vertical-align:middle; }
  .cn .at .n { text-align:right; font-variant-numeric:tabular-nums; white-space:nowrap; }
  .cn .at tr.on td { background:#f5f7ff; }
  .cn .at input.alloc { width:130px; height:34px; border:1px solid var(--line); border-radius:7px; padding:0 8px; text-align:right; font-variant-numeric:tabular-nums; }
  .cn .at input.alloc.bad { border-color:#dc2626; background:#fef2f2; }
  .cn .tp { display:inline-block; padding:1px 8px; border-radius:999px; font-size:.68rem; font-weight:800; background:#eef2ff; color:#4338ca; }
  .cn .tp.dn { background:#fff7ed; color:#c2410c; }
  .cn .savebar { position:sticky; bottom:0; z-index:5; display:flex; align-items:center; gap:10px; padding:12px 18px; background:#fff; border-top:1px solid var(--line); box-shadow:0 -6px 16px rgba(15,23,42,.06); }
  .cn input[type=number]::-webkit-inner-spin-button, .cn input[type=number]::-webkit-outer-spin-button { -webkit-appearance:none; margin:0; }
  .cn input[type=number] { -moz-appearance:textfield; }
  @media (max-width: 1100px) { .cn .grid { grid-template-columns:repeat(2, minmax(0, 1fr)); } .cn .sumbar { grid-template-columns:1fr; } }
</style>

<form method="POST" action="{{ $edit ? route('supplier-debit-note.confirm', $cn->id) : route('supplier-debit-note.store') }}" id="cnForm" autocomplete="off">
  @csrf
  <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
  @if(!$edit)<input type="hidden" name="branch_id" id="branch_id" value="{{ old('branch_id') }}">@endif

  <div class="mz-card" style="margin-bottom:14px">
    <div class="sec-h"><i class="mdi mdi-file-document-edit-outline"></i> Debit note details
      @if($edit)<span class="tp" style="margin-left:auto">{{ $cn->invoice_no }}</span>@endif</div>
    <div class="sec grid">
      <div><label class="fl req">Date</label><input type="date" name="in_date" class="fc" value="{{ $date }}" min="2000-01-01" max="{{ date('Y-m-d') }}" required></div>
      <div class="span2"><label class="fl req">Supplier</label>
        <select name="customer_id" id="cnCustomer" class="fc s2" required>
          <option value="">Select supplier</option>
          @foreach($customers as $c)<option value="{{ $c->id }}" {{ (string) $v('customer_id') === (string) $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach
        </select></div>
      <div><label class="fl req">Type</label>
        <select name="account_head_id" class="fc" required>
          <option value="">Select type</option>
          @foreach($accounts as $a)<option value="{{ $a->id }}" {{ (string) $v('account_head_id') === (string) $a->id ? 'selected' : '' }}>{{ $a->name }}</option>@endforeach
        </select></div>

      <div><label class="fl req">Amount</label><input type="number" step="any" min="0" name="amount" id="cnAmount" class="fc n" value="{{ $v('amount') }}" required></div>
      <div><label class="fl">VAT type</label>
        <select name="vat_type" id="cnVatType" class="fc">
          <option value="no_vat" {{ $vatType === 'no_vat' ? 'selected' : '' }}>No VAT (0%)</option>
          <option value="vat" {{ $vatType === 'vat' ? 'selected' : '' }}>VAT (5%)</option>
        </select></div>
      <div><label class="fl req">VAT amount</label><input type="number" step="any" min="0" name="vat" id="cnVat" class="fc n" value="{{ $v('vat', 0) }}" required></div>
      <div><label class="fl">Total amount</label><input type="text" name="total_amount" id="cnTotal" class="fc n" readonly tabindex="-1"></div>

      <div class="span4"><label class="fl">Narration</label><textarea name="narration" class="fc" rows="2">{{ $v('narration') }}</textarea></div>
    </div>
  </div>

  <div class="mz-card" style="overflow:hidden">
    <div class="sec-h"><i class="mdi mdi-link-variant"></i> Settle with the supplier's credits <small>· optional — open credit notes and purchase returns; {{ $edit ? 'applied when you confirm' : 'saved with the draft, applied when it is confirmed' }}</small></div>
    <div class="sumbar">
      <div><span>Debit note total</span><b id="sTotal">0</b></div>
      <div><span>Settled by credits</span><b id="sAlloc">0</b></div>
      <div id="sLeftBox"><span>Still to pay</span><b id="sLeft">0</b></div>
    </div>
    @if($edit && $planAmounts->isEmpty() && $cn->other_reference)
      <div class="sec" style="padding-bottom:0"><div class="mz-alert ok" style="margin:0">References noted on this draft: <b>{{ $cn->other_reference }}</b>.</div></div>
      <input type="hidden" name="selected_invoices" value="{{ $cn->other_reference }}">
    @endif
    <div class="mz-scroll" style="max-height:52vh;overflow:auto">
      <table class="at">
        <thead><tr><th style="width:36px"></th><th>Credit</th><th>Type</th><th>Date</th><th class="n">Amount</th><th class="n">Used</th><th class="n">Available</th><th class="n">Use</th><th>Narration</th></tr></thead>
        <tbody id="cnRows"><tr><td colspan="9" class="mz-empty">Select a supplier to see their open credits.</td></tr></tbody>
      </table>
    </div>
    <div class="savebar">
      <span id="cnHint" style="font-size:.8rem;color:var(--muted)"></span>
      <a href="{{ route('supplier-debit-note.index') }}" class="mz-btn" style="margin-left:auto">Cancel</a>
      <button type="submit" class="mz-btn primary" id="cnSave"><i class="mdi mdi-{{ $edit ? 'check-decagram' : 'content-save' }}"></i> {{ $edit ? 'Confirm debit note' : 'Save draft' }}</button>
    </div>
  </div>
</form>

@push('sdn-scripts')
<script>
(function () {
  var DEC = {{ $dec }}, URL = @json(url('supplier-allocation/open')), PLAN = @json($planAmounts);
  var $ = function (i) { return document.getElementById(i); };
  var amt = $('cnAmount'), vat = $('cnVat'), vt = $('cnVatType'), tot = $('cnTotal'), body = $('cnRows'), cust = $('cnCustomer');
  var r = function (x) { var f = Math.pow(10, DEC); return Math.round((x + Number.EPSILON) * f) / f; };
  var fmt = function (x) { return r(x).toLocaleString(undefined, { minimumFractionDigits: DEC, maximumFractionDigits: DEC }); };
  var num = function (el) { return parseFloat(String(el.value || '').replace(/,/g, '')) || 0; };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var firstLoad = true;

  function total() { return r(num(amt) + num(vat)); }
  function calcVat() { vat.value = vt.value === 'vat' ? r(num(amt) * 0.05).toFixed(DEC) : (0).toFixed(DEC); summary(); }
  function summary() {
    var t = total(), a = 0, bad = false;
    tot.value = t.toFixed(DEC);
    body.querySelectorAll('input.alloc').forEach(function (i) {
      var v = num(i), bal = parseFloat(i.dataset.bal);
      i.classList.toggle('bad', v > bal + 0.0000001);
      if (v > bal + 0.0000001) bad = true;
      i.closest('tr').classList.toggle('on', v > 0);
      i.closest('tr').querySelector('.pick').checked = v > 0;
      a += v;
    });
    a = r(a);
    var left = r(t - a);
    $('sTotal').textContent = fmt(t); $('sAlloc').textContent = fmt(a); $('sLeft').textContent = fmt(left);
    $('sLeftBox').classList.toggle('over', left < 0);
    $('cnHint').textContent = left < 0 ? 'The credits used are more than the debit note total.' : (bad ? 'An amount is more than what is left on that credit.' : '');
    $('cnHint').style.color = (left < 0 || bad) ? '#b91c1c' : '';
    return !(left < 0 || bad);
  }
  function load() {
    var id = cust.value;
    if (!id) { body.innerHTML = '<tr><td colspan="9" class="mz-empty">Select a supplier to see their open credits.</td></tr>'; summary(); return; }
    var keep = {};
    if (firstLoad) { Object.keys(PLAN).forEach(function (k) { keep[k] = PLAN[k]; }); }
    else body.querySelectorAll('input.alloc').forEach(function (i) { if (num(i) > 0) keep[i.dataset.id] = num(i); });
    body.innerHTML = '<tr><td colspan="9" class="mz-empty">Loading…</td></tr>';
    fetch(URL + '/' + encodeURIComponent(id) + '?side=credits', { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (res) { if (!res.ok) throw new Error('HTTP ' + res.status); return res.json(); })
      .then(function (d) {
        var list = d.invoices || [], missing = Object.keys(keep).filter(function (k) { return !list.some(function (x) { return String(x.id) === k; }); });
        if (!list.length) body.innerHTML = '<tr><td colspan="9" class="mz-empty">This supplier has no open credit notes or purchase returns.</td></tr>';
        else body.innerHTML = list.map(function (x) {
          var a = keep[x.id] ? r(Math.min(keep[x.id], x.balance)) : '';
          return '<tr><td><input type="checkbox" class="pick"' + (a ? ' checked' : '') + '></td>'
            + '<td><b>' + esc(x.invoice_no) + '</b></td><td><span class="tp' + (x.type === 'Purchase return' ? ' dn' : '') + '">' + esc(x.type) + '</span></td>'
            + '<td style="white-space:nowrap">' + esc(x.date) + '</td><td class="n">' + fmt(x.amount) + '</td><td class="n">' + fmt(x.paid) + '</td>'
            + '<td class="n"><b>' + fmt(x.balance) + '</b></td>'
            + '<td class="n"><input type="number" step="any" min="0" class="alloc" name="alloc[' + x.id + ']" data-id="' + x.id + '" data-bal="' + x.balance + '" value="' + (a ? a.toFixed(DEC) : '') + '"></td>'
            + '<td style="color:var(--muted);max-width:220px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="' + esc(x.narration) + '">' + esc(x.narration) + '</td></tr>';
        }).join('');
        if (firstLoad && missing.length) $('cnHint').textContent = missing.length + ' planned credit(s) are no longer open and were dropped.';
        firstLoad = false;
        summary();
      })
      .catch(function (e) { console.error(e); body.innerHTML = '<tr><td colspan="9" class="mz-empty" style="color:#b91c1c">The credits could not be loaded. Reload the page.</td></tr>'; });
  }

  amt.addEventListener('input', calcVat);
  vt.addEventListener('change', calcVat);
  vat.addEventListener('input', summary);
  body.addEventListener('input', function (e) { if (e.target.classList.contains('alloc')) summary(); });
  body.addEventListener('change', function (e) {
    if (!e.target.classList.contains('pick')) return;
    var i = e.target.closest('tr').querySelector('input.alloc');
    if (e.target.checked) {
      var used = 0; body.querySelectorAll('input.alloc').forEach(function (x) { if (x !== i) used += num(x); });
      var room = r(total() - used), give = r(Math.min(parseFloat(i.dataset.bal), Math.max(room, 0)));
      if (give <= 0) { e.target.checked = false; alert('The debit note total is already fully settled.'); return; }
      i.value = give.toFixed(DEC); i.focus();
    } else i.value = '';
    summary();
  });
  if (window.jQuery && jQuery.fn.select2) jQuery('#cnCustomer').select2({ width: '100%', placeholder: 'Select supplier' }).on('select2:select', load);
  cust.addEventListener('change', load);
  document.addEventListener('wheel', function (e) { if (e.target.type === 'number' && document.activeElement === e.target) e.target.blur(); }, { passive: true });
  $('cnForm').addEventListener('submit', function (e) {
    if (total() <= 0) { e.preventDefault(); alert('Enter the debit note amount.'); return; }
    var br = document.getElementById('branch_id');
    if (br && !br.value) { e.preventDefault(); alert('Please select a branch (top bar).'); return; }
    if (!summary()) { e.preventDefault(); alert($('cnHint').textContent); return; }
    $('cnSave').disabled = true;
  });
  // branch from the top bar selector (same as the original page); "All" is not allowed for a new note
  (function () {
    var br = document.getElementById('branch_id'); if (!br) return;
    var pick = function () {
      var el = document.getElementById('branchSelector') || document.getElementById('branchSelectorMobile') || document.getElementById('defaultBranchId');
      if (el && el.value && el.value !== 'all') br.value = el.value; else if (el && el.value === 'all') br.value = '';
    };
    pick();
    if (window.jQuery) jQuery(document).on('change', '#branchSelector, #branchSelectorMobile', pick);
    else document.addEventListener('change', function (e) { if (e.target && /^branchSelector/.test(e.target.id)) pick(); });
  })();
  summary(); load();
})();
</script>
@endpush
