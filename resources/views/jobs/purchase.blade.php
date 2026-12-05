@extends('layouts.layout')
@section('content')
{{-- (2026-12-05) Buy for a job on one page (JobInvoicePageController@purchase); posts to jobs.store-purchase (job_storePurchase). --}}
@include('partials.mz-style')
@php $f = fn ($v) => number_format((float) $v, $dec); @endphp
<style>
  .pu-grid { display:grid; grid-template-columns:minmax(0, 1fr) 330px; gap:12px; align-items:start; }
  @media (max-width: 1100px) { .pu-grid { grid-template-columns:minmax(0, 1fr); } .pu-side { position:static !important; } }
  .pu-card { background:#fff; border:1px solid var(--line); border-radius:16px; margin-bottom:12px; }
  .pu-card > h3 { margin:0; padding:13px 16px; font-size:.9rem; border-bottom:1px solid #f0f1f6; display:flex; gap:8px; align-items:center; }
  .pu-f { display:grid; grid-template-columns:2fr 1fr 1fr; gap:12px; padding:14px 16px; }
  @media (max-width: 760px) { .pu-f { grid-template-columns:minmax(0, 1fr); } }
  .pu-l { display:block; font-size:.66rem; font-weight:700; letter-spacing:.04em; text-transform:uppercase; color:#64748b; margin-bottom:4px; }
  .pu input, .pu select, .pu textarea { width:100%; height:38px; border:1px solid #e3e7ef; border-radius:10px; padding:0 10px; font:inherit; font-size:.84rem; background:#fff; }
  .pu textarea { height:auto; padding:8px 10px; }
  .pu-tbl { width:100%; border-collapse:collapse; font-size:.82rem; }
  .pu-tbl th { text-align:left; font-size:.62rem; letter-spacing:.06em; text-transform:uppercase; color:#94a3b8; padding:8px 10px; background:#fbfbfe; border-bottom:1px solid #f0f1f6; white-space:nowrap; }
  .pu-tbl td { padding:8px 10px; border-bottom:1px solid #f4f5f9; vertical-align:top; } .pu-tbl .r { text-align:right; white-space:nowrap; }
  .pu-tbl input.n { width:110px; text-align:right; height:34px; } .pu-tbl input.q { width:64px; } .pu-tbl select { width:86px; height:34px; } .pu-tbl input.ds { height:30px; font-size:.74rem; margin-top:4px; }
  .pu-tbl tr.off td:not(:first-child) { opacity:.4; } .pu-tbl input[type=checkbox] { width:17px; height:17px; accent-color:#4f46e5; }
  .pu-side { position:sticky; top:80px; }
  .pu-sum { padding:8px 16px 4px; } .pu-sum > div { display:flex; justify-content:space-between; align-items:center; padding:6px 0; font-size:.84rem; gap:8px; }
  .pu-sum .t { border-top:2px solid #312e81; margin-top:6px; padding-top:10px; font-size:1.05rem; font-weight:800; }
  .pu-sum .dsc { display:flex; gap:6px; } .pu-sum .dsc select { width:96px; height:32px; } .pu-sum .dsc input, .pu-sum input.ro { width:90px; height:32px; text-align:right; }
  .pu-go { padding:8px 16px 16px; } .pu-go .mz-btn { width:100%; height:42px; justify-content:center; font-size:.86rem; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz pu">
      <div class="mz-hero">
        <div><h1>Purchase for {{ $job->job_number ?: 'job #' . $job->id }}</h1><p>{{ collect([$job->customer->name ?? null, $job->trademark->trademark ?? null])->filter()->implode(' · ') }} · government fees, agents and other costs of the job</p></div>
        <div class="mz-right"><a class="mz-hb" href="{{ route('jobs.show', $job->id) }}"><i class="mdi mdi-arrow-left"></i> Job</a></div>
      </div>
      @foreach(['success' => 'ok', 'error' => 'err'] as $k => $cls)@if(session($k))<div class="mz-alert {{ $cls }}">{{ session($k) }}</div>@endif @endforeach
      @if($errors->any())<div class="mz-alert err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

      @if(!$lines->count())
        <div class="mz-card"><div class="mz-empty">Every stage of this job already has a purchase. <a href="{{ route('jobs.show', $job->id) }}">Back to the job</a></div></div>
      @else
      <form method="POST" action="{{ route('jobs.store-purchase') }}" id="puForm">@csrf
        <input type="hidden" name="job_id" value="{{ $job->id }}"><div id="puHidden"></div>
        <div class="pu-grid">
          <div>
            <div class="pu-card"><h3><i class="mdi mdi-truck-delivery-outline"></i> Supplier</h3>
              <div class="pu-f">
                <div><span class="pu-l">Supplier *</span><input type="text" id="puFind" placeholder="Type to filter suppliers…" style="margin-bottom:6px"><select name="supplier_id" id="puSup" required><option value="">Choose the supplier</option>@foreach($suppliers as $s)<option value="{{ $s->id }}" @selected(old('supplier_id') == $s->id)>{{ $s->name }}</option>@endforeach</select></div>
                <div><span class="pu-l">Date *</span><input type="date" name="in_date" value="{{ old('in_date', date('Y-m-d')) }}" required></div>
                <div><span class="pu-l">Supplier's bill no</span><input type="text" name="ref_no" value="{{ old('ref_no') }}" placeholder="Optional"></div>
                <div style="grid-column:1 / -1"><span class="pu-l">Narration</span><input type="text" name="narration" value="{{ old('narration') }}" placeholder="Optional"></div>
              </div>
            </div>
            <div class="pu-card"><h3><i class="mdi mdi-format-list-checks"></i> What is bought <span style="margin-left:auto;font-weight:500;font-size:.74rem;color:var(--muted)">stages with a cost are ticked</span></h3>
              <div style="overflow-x:auto"><table class="pu-tbl"><thead><tr><th></th><th>Stage</th><th class="r">Billed to client</th><th>Qty</th><th class="r">Rate</th><th>Currency</th><th class="r">Ex. rate</th><th class="r">VAT</th><th class="r">Total</th></tr></thead>
                <tbody id="puRows">
                  @foreach($lines as $l)
                    <tr data-id="{{ $l['id'] }}" data-pid="{{ $l['product_id'] }}" data-vat="{{ $l['vat'] }}" class="{{ $l['pick'] ? '' : 'off' }}">
                      <td><input type="checkbox" class="on" @checked($l['pick'])></td>
                      <td><b>{{ $l['name'] }}</b><input type="text" class="ds" placeholder="Description (optional)"></td>
                      <td class="r">{{ $f($l['value']) }}</td>
                      <td><input type="number" class="n q" min="0" step="1" value="1"></td>
                      <td class="r"><input type="number" class="n rt" min="0" step="0.01" value="{{ $l['cost'] ?: $l['value'] }}"></td>
                      <td><select class="cu">@foreach($currencies as $c)<option value="{{ $c->id }}" data-rate="{{ $rates[$c->id] ?? 1 }}" @selected((int) ($l['currency_id'] ?: ($base->id ?? 0)) === (int) $c->id)>{{ $c->code }}</option>@endforeach</select></td>
                      <td class="r"><input type="number" class="n xr" step="0.0001" min="0" value="{{ $rates[$l['currency_id'] ?: ($base->id ?? 0)] ?? 1 }}" style="width:90px"></td>
                      <td class="r"><input type="number" class="n tx" step="0.01" min="0" style="width:96px" title="{{ $l['vat'] ? $l['vat'] . '% VAT; change it if the bill differs' : 'No VAT on this service' }}"></td>
                      <td class="r tt"></td>
                    </tr>
                  @endforeach
                </tbody></table></div>
            </div>
          </div>
          <div class="pu-side">
            <div class="pu-card"><h3><i class="mdi mdi-calculator-variant-outline"></i> Totals</h3>
              <div class="pu-sum">
                <div><span>Amount</span><b id="sA"></b></div><div><span>VAT</span><b id="sV"></b></div><div><span>Total</span><b id="sT"></b></div>
                <div><span>Discount</span><span class="dsc"><select name="discount_type" id="puDt"><option value="1">%</option><option value="0">Amount</option></select><input type="number" step="0.01" min="0" name="discount" id="puDv" value="0"></span></div>
                <div><span>Discount amount</span><b id="sD"></b></div>
                <div><span>Round off</span><input class="ro" type="number" step="0.01" name="round_off" id="puRo" value="0"></div>
                <div class="t"><span>To pay</span><span id="sP"></span></div>
              </div>
              <div class="pu-go"><button type="submit" class="mz-btn pri" id="puGo"><i class="mdi mdi-cart-check"></i> Create purchase</button></div>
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
  var form = document.getElementById('puForm'); if (!form) return;
  var rows = Array.prototype.slice.call(document.querySelectorAll('#puRows tr')), dec = {{ $dec }};
  var r2 = function (v) { var p = Math.pow(10, dec); return Math.round((+v || 0) * p) / p; };
  var fmt = function (v) { return (+v || 0).toLocaleString('en-US', { minimumFractionDigits: dec, maximumFractionDigits: dec }); };
  var S = {};
  rows.forEach(function (tr) { tr._manual = false; });
  function calc() {
    var a = 0, v = 0;
    rows.forEach(function (tr) {
      var on = tr.querySelector('.on').checked, q = +tr.querySelector('.q').value || 0, rt = +tr.querySelector('.rt').value || 0, taxable = r2(q * rt), txI = tr.querySelector('.tx');
      if (!tr._manual) txI.value = r2(taxable * (+tr.dataset.vat) / 100).toFixed(dec);
      var tax = r2(txI.value); tr.classList.toggle('off', !on); tr.querySelector('.tt').textContent = fmt(taxable + tax);
      tr._v = { q: q, rt: rt, taxable: taxable, tax: tax };
      if (on) { a += taxable; v += tax; }
    });
    var g = r2(a + v), dt = document.getElementById('puDt').value, dv = +document.getElementById('puDv').value || 0;
    var d = dt === '1' ? r2(g * Math.min(dv, 100) / 100) : r2(Math.min(dv, g)), ro = +document.getElementById('puRo').value || 0, pay = r2(g - d + ro);
    S = { total: r2(a), total_tax: r2(v), grand_total: g, total_payable: pay };
    document.getElementById('sA').textContent = fmt(a); document.getElementById('sV').textContent = fmt(v); document.getElementById('sT').textContent = fmt(g);
    document.getElementById('sD').textContent = fmt(d); document.getElementById('sP').textContent = fmt(pay);
  }
  form.addEventListener('input', function (e) { if (e.target.classList.contains('tx')) e.target.closest('tr')._manual = true; if (e.target.id !== 'puFind') calc(); });
  form.addEventListener('change', function (e) {
    if (e.target.classList.contains('cu')) { var tr = e.target.closest('tr'); tr.querySelector('.xr').value = e.target.options[e.target.selectedIndex].dataset.rate || 1; }
    if (e.target.classList.contains('q') || e.target.classList.contains('rt')) e.target.closest('tr')._manual = false;
    calc();
  });
  var find = document.getElementById('puFind'), sup = document.getElementById('puSup');
  find.addEventListener('input', function () { var v = this.value.trim().toLowerCase(), first = null;
    Array.prototype.forEach.call(sup.options, function (o, i) { if (!i) return; var ok = !v || o.text.toLowerCase().indexOf(v) >= 0; o.hidden = !ok; if (ok && !first) first = o; });
    if (first && v) sup.value = first.value; });
  form.addEventListener('submit', function (e) {
    calc();
    var picked = rows.filter(function (tr) { return tr.querySelector('.on').checked; });
    if (!sup.value) { e.preventDefault(); alert('Choose the supplier.'); return; }
    if (!picked.length) { e.preventDefault(); alert('Tick at least one stage to buy.'); return; }
    var stocks = picked.map(function (tr) { var v = tr._v, cu = tr.querySelector('.cu'); return { activity_id: tr.dataset.id, product_id: tr.dataset.pid, unit_id: 0, quantity: v.q, rate: v.rt,
      currency_id: cu.value, exchange_rate: +tr.querySelector('.xr').value || 1, tax_amount: v.tax, taxable_amount: v.taxable, total_amount: r2(v.taxable + v.tax), description: tr.querySelector('.ds').value }; });
    var box = document.getElementById('puHidden'); box.innerHTML = '';
    var add = function (n, val) { var i = document.createElement('input'); i.type = 'hidden'; i.name = n; i.value = val; box.appendChild(i); };
    add('stocks_json', JSON.stringify(stocks)); picked.forEach(function (tr) { add('selected_activities[]', tr.dataset.id); });
    Object.keys(S).forEach(function (k) { add(k, S[k].toFixed(dec)); });
    var b = document.getElementById('puGo'); b.disabled = true; b.textContent = 'Creating…';
  });
  calc();
})();
</script>
@endsection
