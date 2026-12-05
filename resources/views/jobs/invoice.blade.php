@extends('layouts.layout')
@section('content')
{{-- (2026-12-05) Invoice a job on one page (JobInvoicePageController@create); posts to jobs.store.invoice (jobInv_storeInvoice),
     which saves a draft invoice for approval. --}}
@include('partials.mz-style')
@php
    $f = fn ($v) => number_format((float) $v, $dec);
    $back = ($settings->allow_back_date ?? 'Yes') !== 'No';
    $defType = optional($types->firstWhere('is_default', 'Yes'))->id ?? optional($types->first())->id;
    $open = $lines->filter(fn ($l) => $l['left'] > 0.004);
@endphp
<style>
  .iv-grid { display:grid; grid-template-columns:minmax(0, 1fr) 340px; gap:12px; align-items:start; }
  @media (max-width: 1100px) { .iv-grid { grid-template-columns:minmax(0, 1fr); } .iv-side { position:static !important; } }
  .iv-card { background:#fff; border:1px solid var(--line); border-radius:16px; margin-bottom:12px; }
  .iv-card > h3 { margin:0; padding:13px 16px; font-size:.9rem; border-bottom:1px solid #f0f1f6; display:flex; gap:8px; align-items:center; }
  .iv-f { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:12px; padding:14px 16px; }
  @media (max-width: 760px) { .iv-f { grid-template-columns:minmax(0, 1fr) minmax(0, 1fr); } }
  .iv-l { display:block; font-size:.66rem; font-weight:700; letter-spacing:.04em; text-transform:uppercase; color:#64748b; margin-bottom:4px; }
  .iv input, .iv select, .iv textarea { width:100%; height:38px; border:1px solid #e3e7ef; border-radius:10px; padding:0 10px; font:inherit; font-size:.84rem; background:#fff; }
  .iv textarea { height:auto; padding:8px 10px; } .iv input[readonly] { background:#f8f9fc; color:#475569; }
  .iv-tbl { width:100%; border-collapse:collapse; font-size:.82rem; }
  .iv-tbl th { text-align:left; font-size:.62rem; letter-spacing:.06em; text-transform:uppercase; color:#94a3b8; padding:8px 10px; background:#fbfbfe; border-bottom:1px solid #f0f1f6; white-space:nowrap; }
  .iv-tbl td { padding:8px 10px; border-bottom:1px solid #f4f5f9; vertical-align:top; }
  .iv-tbl .r { text-align:right; white-space:nowrap; }
  .iv-tbl input.amt { width:120px; text-align:right; height:34px; } .iv-tbl input.ds { height:30px; font-size:.74rem; margin-top:4px; }
  .iv-tbl tr.off td:not(:first-child) { opacity:.4; }
  .iv-tbl input[type=checkbox] { width:17px; height:17px; accent-color:#4f46e5; }
  .iv-cur { font-size:.62rem; font-weight:800; padding:2px 6px; border-radius:6px; background:#e8f6fb; color:#0e7490; margin-left:4px; }
  .iv-side { position:sticky; top:80px; }
  .iv-sum { padding:8px 16px 4px; } .iv-sum > div { display:flex; justify-content:space-between; align-items:center; padding:6px 0; font-size:.84rem; gap:8px; }
  .iv-sum .t { border-top:2px solid #312e81; margin-top:6px; padding-top:10px; font-size:1.05rem; font-weight:800; }
  .iv-sum .dsc { display:flex; gap:6px; } .iv-sum .dsc select { width:96px; height:32px; } .iv-sum .dsc input, .iv-sum input.ro { width:90px; height:32px; text-align:right; }
  .iv-go { padding:8px 16px 16px; } .iv-go .mz-btn { width:100%; height:42px; justify-content:center; font-size:.86rem; }
  .iv-note { font-size:.72rem; color:var(--muted); text-align:center; margin-top:6px; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz iv">
      <div class="mz-hero">
        <div><h1>Invoice {{ $job->job_number ?: 'job #' . $job->id }}</h1><p>{{ collect([$job->customer->name ?? null, $job->trademark->trademark ?? null, $job->quotation->quotation_no ?? null])->filter()->implode(' · ') }}</p></div>
        <div class="mz-right"><a class="mz-hb" href="{{ route('jobs.show', $job->id) }}"><i class="mdi mdi-arrow-left"></i> Job</a><a class="mz-hb" href="{{ route('invoices.draft.index') }}"><i class="mdi mdi-receipt-text-clock-outline"></i> Invoices to approve</a></div>
      </div>
      @foreach(['success' => 'ok', 'error' => 'err'] as $k => $cls)@if(session($k))<div class="mz-alert {{ $cls }}">{{ session($k) }}</div>@endif @endforeach
      @if($errors->any())<div class="mz-alert err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

      @if(!$open->count())
        <div class="mz-card"><div class="mz-empty">Everything on this job is invoiced. <a href="{{ route('jobs.show', $job->id) }}">Back to the job</a></div></div>
      @else
      <form method="POST" action="{{ route('jobs.store.invoice') }}" id="ivForm">@csrf
        <input type="hidden" name="idempotency_token" id="ivTok">
        <input type="hidden" name="job_id" value="{{ $job->id }}"><input type="hidden" name="customer_id" value="{{ $job->customer_id }}">
        <div id="ivHidden"></div>
        <div class="iv-grid">
          <div>
            <div class="iv-card"><h3><i class="mdi mdi-file-document-edit-outline"></i> Invoice</h3>
              <div class="iv-f">
                <div><span class="iv-l">Date *</span><input type="date" name="invoice_date" value="{{ old('invoice_date', date('Y-m-d')) }}" @if(!$back) min="{{ date('Y-m-d') }}" @endif required></div>
                <div><span class="iv-l">Invoice type *</span><select name="integration_type" required>@foreach($types as $t)<option value="{{ $t->id }}" @selected((string) old('integration_type', $defType) === (string) $t->id)>{{ $t->code }}</option>@endforeach</select></div>
                <div><span class="iv-l">PO reference</span><input type="text" name="po_reference" value="{{ old('po_reference') }}" placeholder="Optional"></div>
                <div><span class="iv-l">VAT *</span><select name="vat_toggle" id="ivVat"><option value="1" @selected(old('vat_toggle', '1') == '1')>With VAT</option><option value="0" @selected(old('vat_toggle') === '0')>No VAT</option></select></div>
                <div><span class="iv-l">Bank (on the invoice)</span><select name="bank_id"><option value="">–</option>@foreach($banks as $b)<option value="{{ $b->id }}" @selected(old('bank_id') == $b->id)>{{ $b->bank_name }}</option>@endforeach</select></div>
                <div><span class="iv-l">Currency *</span><select name="currency_id" id="ivCur">@foreach($currencies as $c)<option value="{{ $c->id }}" data-rate="{{ $rates[$c->id] ?? 1 }}" @selected((string) old('currency_id', $base->id ?? '') === (string) $c->id)>{{ $c->code }}</option>@endforeach</select></div>
                <div><span class="iv-l">Exchange rate</span><input type="number" step="0.000001" name="exchange_rate" id="ivRate" value="{{ old('exchange_rate', 1) }}"></div>
                <div><span class="iv-l">Narration</span><input type="text" name="narration" value="{{ old('narration') }}" placeholder="Optional"></div>
              </div>
            </div>
            <div class="iv-card"><h3><i class="mdi mdi-format-list-checks"></i> Stages to invoice <span style="margin-left:auto;font-weight:500;font-size:.74rem;color:var(--muted)">untick what is not invoiced now; change the amount for a part invoice</span></h3>
              <div style="overflow-x:auto"><table class="iv-tbl"><thead><tr><th></th><th>Stage</th><th class="r">Value</th><th class="r">Invoiced</th><th class="r">Left</th><th class="r">Invoice now</th><th class="r">VAT</th><th class="r">Total</th></tr></thead>
                <tbody id="ivRows">
                  @foreach($lines as $i => $l)
                    @continue($l['left'] <= 0.004)
                    @php $cc = $currencies->firstWhere('id', $l['currency_id']); @endphp
                    <tr data-i="{{ $i }}" data-left="{{ $l['left'] }}" data-rate="{{ $l['rate'] }}" data-cur="{{ $l['currency_id'] }}" data-xr="{{ $rates[$l['currency_id']] ?? 1 }}" data-id="{{ $l['id'] }}" data-pid="{{ $l['product_id'] }}">
                      <td><input type="checkbox" class="on" checked></td>
                      <td><b>{{ $l['name'] }}</b>@if($cc && $base && $cc->id !== $base->id)<span class="iv-cur">{{ $cc->code }}</span>@endif<input type="text" class="ds" value="{{ $l['description'] }}" placeholder="Description on the invoice (optional)"></td>
                      <td class="r">{{ $f($l['value']) }}</td><td class="r">{{ $l['done'] > 0 ? $f($l['done']) : '–' }}</td><td class="r">{{ $f($l['left']) }}</td>
                      <td class="r"><input type="number" class="amt" step="0.01" min="0" max="{{ $l['left'] }}" value="{{ $l['left'] }}"></td>
                      <td class="r tx"></td><td class="r tt"></td>
                    </tr>
                  @endforeach
                </tbody></table></div>
            </div>
          </div>
          <div class="iv-side">
            <div class="iv-card"><h3><i class="mdi mdi-calculator-variant-outline"></i> Totals</h3>
              <div class="iv-sum">
                <div><span>Amount</span><b id="sTaxable"></b></div>
                <div><span>VAT</span><b id="sTax"></b></div>
                <div><span>Total</span><b id="sTotal"></b></div>
                <div><span>Discount</span><span class="dsc"><select name="discount_type" id="ivDt"><option value="percentage" @selected(old('discount_type', 'percentage') === 'percentage')>%</option><option value="amount" @selected(old('discount_type') === 'amount')>Amount</option></select><input type="number" step="0.01" min="0" name="discount_percentage" id="ivDv" value="{{ old('discount_percentage', 0) }}"></span></div>
                <div><span>Discount amount</span><b id="sDisc"></b></div>
                <div><span>Round off</span><input class="ro" type="number" step="0.01" name="round_off" id="ivRo" value="{{ old('round_off', 0) }}"></div>
                <div class="t"><span>Grand total ({{ $base->code ?? '' }})</span><span id="sGrand"></span></div>
                <div id="sForeignRow" style="display:none"><span>In <span id="sFc"></span></span><b id="sForeign"></b></div>
              </div>
              <div class="iv-go"><button type="submit" class="mz-btn pri" id="ivGo"><i class="mdi mdi-receipt-text-plus-outline"></i> Create draft invoice</button><div class="iv-note">The draft goes to <b>Invoices to approve</b>; the accounts entries are made when it is approved.</div></div>
            </div>
          </div>
        </div>
      </form>
      @endif
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
(function () {
  var form = document.getElementById('ivForm'); if (!form) return;
  var dec = {{ $dec }}, baseId = '{{ $base->id ?? '' }}', rows = Array.prototype.slice.call(document.querySelectorAll('#ivRows tr'));
  var r2 = function (v) { var p = Math.pow(10, dec); return Math.round((+v || 0) * p) / p; };
  var fmt = function (v) { return (+v || 0).toLocaleString('en-US', { minimumFractionDigits: dec, maximumFractionDigits: dec }); };
  var T = {};
  function calc() {
    var vat = document.getElementById('ivVat').value === '1', s = { taxable: 0, tax: 0, base: 0 };
    rows.forEach(function (tr) {
      var on = tr.querySelector('.on').checked, inp = tr.querySelector('.amt'), left = +tr.dataset.left;
      if (+inp.value > left) inp.value = left; if (+inp.value < 0) inp.value = 0;
      var amt = on ? r2(inp.value) : 0, tax = vat ? r2(amt * (+tr.dataset.rate) / 100) : 0, tot = amt + tax;
      var base = tr.dataset.cur == baseId || !tr.dataset.cur ? tot : r2(tot * (+tr.dataset.xr || 1));
      tr.classList.toggle('off', !on); tr.querySelector('.tx').textContent = fmt(tax); tr.querySelector('.tt').textContent = fmt(tot);
      tr._v = { amt: amt, tax: tax, tot: tot, base: base };
      if (on) { s.taxable += amt; s.tax += tax; s.base += base; }
    });
    var dt = document.getElementById('ivDt').value, dv = +document.getElementById('ivDv').value || 0;
    var disc = dt === 'percentage' ? r2(s.base * dv / 100) : r2(dv); if (disc > s.base) disc = s.base; if (disc < 0) disc = 0;
    var sub = r2(s.base - disc), ro = +document.getElementById('ivRo').value || 0, grand = r2(sub + ro);
    T = { total: r2(s.base), discount: disc, sub_total: sub, total_tax: r2(s.tax), grand_total: grand };
    document.getElementById('sTaxable').textContent = fmt(s.taxable); document.getElementById('sTax').textContent = fmt(s.tax); document.getElementById('sTotal').textContent = fmt(s.base);
    document.getElementById('sDisc').textContent = fmt(disc); document.getElementById('sGrand').textContent = fmt(grand);
    var cur = document.getElementById('ivCur'), rate = +document.getElementById('ivRate').value || 1, fr = document.getElementById('sForeignRow');
    if (cur.value != baseId) { fr.style.display = ''; document.getElementById('sFc').textContent = cur.options[cur.selectedIndex].text; document.getElementById('sForeign').textContent = fmt(grand / rate); } else fr.style.display = 'none';
  }
  form.addEventListener('input', calc); form.addEventListener('change', calc);
  document.getElementById('ivCur').addEventListener('change', function () { document.getElementById('ivRate').value = this.options[this.selectedIndex].dataset.rate || 1; calc(); });
  form.addEventListener('submit', function (e) {
    calc();
    var picked = rows.filter(function (tr) { return tr.querySelector('.on').checked && tr._v.amt > 0; });
    if (!picked.length) { e.preventDefault(); alert('Tick at least one stage with an amount to invoice.'); return; }
    if (T.grand_total <= 0) { e.preventDefault(); alert('The grand total must be more than zero.'); return; }
    var h = [], add = function (n, v) { var i = document.createElement('input'); i.type = 'hidden'; i.name = n; i.value = v; h.push(i); };
    picked.forEach(function (tr) {
      var v = tr._v; add('activity_id[]', tr.dataset.id); add('product_id[]', tr.dataset.pid); add('description[]', tr.querySelector('.ds').value);
      add('quantity[]', 1); add('unit_price[]', v.amt.toFixed(dec)); add('taxable[]', v.amt.toFixed(dec)); add('tax_amt[]', v.tax.toFixed(dec)); add('base_amount[]', v.base.toFixed(dec));
    });
    Object.keys(T).forEach(function (k) { add(k, T[k].toFixed(dec)); });
    var box = document.getElementById('ivHidden'); box.innerHTML = ''; h.forEach(function (i) { box.appendChild(i); });
    document.getElementById('ivTok').value = (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : String(Date.now()) + Math.random();
    var b = document.getElementById('ivGo'); b.disabled = true; b.textContent = 'Creating…';
  });
  calc();
})();
</script>
@endsection
