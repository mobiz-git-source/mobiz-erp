@extends('layouts.layout')
@section('content')
@include('pm._ui', ['users' => collect()])
@php $m = \Carbon\Carbon::parse($period); $J = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT; $fmt = fn ($v) => number_format((float) $v, $dec); @endphp
<style>
  .bl-kind { font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.04em; color:var(--muted); }
  .bl-inv { display:inline-flex; gap:6px; align-items:center; margin:2px 6px 2px 0; }
  .bl-lines td { padding:4px; }
  .bl-lines .fc { height:32px; font-size:.8rem; }
  .bl-tot { display:flex; justify-content:flex-end; gap:18px; font-size:.86rem; margin-top:8px; }
  .bl-tot b { font-size:1rem; }
  .mz-kpi.warn b { color:var(--amber); }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz pm">
      <div class="mz-hero">
        <div><h1>Billing · {{ $m->format('F Y') }}</h1><p>Monthly fees, extras, finished items and milestones to invoice. Drafts go to Job invoices for approval.</p></div>
        <div class="mz-right">
          <a href="{{ route('invoices.draft.index') }}" class="mz-hb"><i class="mdi mdi-file-document-edit-outline"></i> Draft invoices</a>
          @include('partials.back-link', ['url' => route('pm.dashboard')])
        </div>
      </div>
      @include('pm._nav')

      <div class="mz-kpis">
        <div class="mz-kpi warn"><span>To invoice</span><b>{{ $kpi['to_bill'] }}</b><small>{{ $fmt($kpi['to_bill_amount']) }} before VAT</small></div>
        @if($kpi['drafts'])<div class="mz-kpi"><span>Drafts waiting approval</span><b>{{ $kpi['drafts'] }}</b><small>in Job invoices → drafts</small></div>@endif
        <div class="mz-kpi good"><span>Approved</span><b>{{ $fmt($kpi['approved_amount']) }}</b><small>invoiced for this month</small></div>
      </div>

      <div style="display:flex;gap:6px;margin-bottom:12px">
        <a class="pm-btn sm" href="{{ route('pm.billing', ['month' => $m->copy()->subMonth()->format('Y-m')]) }}">‹ {{ $m->copy()->subMonth()->format('M') }}</a>
        <a class="pm-btn sm" href="{{ route('pm.billing') }}">This month</a>
        <a class="pm-btn sm" href="{{ route('pm.billing', ['month' => $m->copy()->addMonth()->format('Y-m')]) }}">{{ $m->copy()->addMonth()->format('M') }} ›</a>
      </div>

      <div class="mz-card" style="overflow:hidden">
        <div class="mz-scroll">
          <table class="mz-tbl">
            <thead><tr><th>Client project</th><th>What</th><th>Due</th><th class="n">Amount (excl. VAT)</th><th>Invoice</th><th></th></tr></thead>
            <tbody>
              @forelse($rows as $r)
                @php $billed = $r['invoices']->isNotEmpty(); $dueC = $r['due'] ? \Carbon\Carbon::parse($r['due']) : null; @endphp
                <tr>
                  <td><b>{{ $r['project'] }}</b><div class="mz-note">{{ $r['code'] }} · {{ $r['customer'] ?: 'no customer linked' }}</div></td>
                  <td><span class="bl-kind">{{ ['retainer' => 'Monthly fee', 'extras' => 'Extras', 'per_item' => 'Per item', 'milestone' => 'Milestone'][$r['kind']] }}</span><div>{{ $r['label'] }}</div></td>
                  <td class="{{ !$billed && $dueC && $dueC->lte(now()) ? 'neg' : '' }}">{{ $dueC ? sys_date($dueC) : '—' }}</td>
                  <td class="n">{{ $r['amount'] > 0 ? $fmt($r['amount']) : ($billed ? '—' : '0') }}</td>
                  <td style="white-space:normal">
                    @foreach($r['invoices'] as $inv)
                      <a class="bl-inv" href="{{ route('invoices.view', $inv['id']) }}"><b>{{ $inv['no'] }}</b><span class="pm-tag {{ $inv['status'] === 'approved' ? 'ok' : 'warn' }}">{{ $inv['status'] }}</span></a>
                    @endforeach
                    @if(!$billed)<span class="pm-tag">not invoiced</span>@endif
                  </td>
                  <td style="white-space:nowrap;text-align:right">
                    @if(!$r['customer_id'] || !$r['product_ok'])
                      <a class="pm-btn sm" href="{{ route('pm.projects.edit', $r['project_id']) }}" title="Customer and service product are needed">Set up billing</a>
                    @elseif(!$billed || in_array($r['kind'], ['extras', 'per_item'], true))
                      @if($r['lines'] > 0 || in_array($r['kind'], ['retainer', 'milestone'], true))
                        <button class="pm-btn sm pri" data-bill='{!! json_encode(['project_id' => $r['project_id'], 'kind' => $r['kind'], 'period' => $r['period'], 'milestone_id' => $r['milestone_id'], 'title' => $r['project'] . ' · ' . $r['label']], $J) !!}'>Prepare invoice</button>
                      @endif
                    @endif
                  </td>
                </tr>
              @empty
                <tr><td colspan="6" class="mz-empty">Nothing to bill for this month. Billing is set per project (Edit project → Billing).</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="pm-md" id="blMd">
  <div class="pm-md-bg" data-close></div>
  <div class="pm-md-c" style="width:min(860px,100%)">
    <div class="pm-md-h"><span id="blT">Prepare invoice</span><button class="pm-x" data-close>×</button></div>
    <div class="pm-md-b">
      <div class="pm-grid2">
        <div><span class="pm-lbl">Customer</span><div id="blCust" style="padding-top:8px;font-weight:600"></div></div>
        <div class="pm-grid2"><div><span class="pm-lbl">Invoice date</span><input class="fc" type="date" id="blDate"></div><div><span class="pm-lbl">PO reference</span><input class="fc" id="blPo" maxlength="100"></div></div>
      </div>
      <div class="mz-scroll"><table class="mz-tbl bl-lines"><thead><tr><th style="width:190px">Product</th><th>Description</th><th class="n" style="width:80px">Qty</th><th class="n" style="width:110px">Price</th><th class="n" style="width:60px">VAT %</th><th class="n" style="width:110px">Amount</th><th style="width:34px"></th></tr></thead><tbody id="blLines"></tbody></table></div>
      <button class="pm-btn sm" type="button" id="blAdd">+ Line</button>
      <div class="bl-tot"><span>Subtotal <b id="blSub">0</b></span><span>VAT <b id="blVat">0</b></span><span>Total <b id="blTot">0</b></span></div>
      <div><span class="pm-lbl">Narration</span><input class="fc" id="blNar" maxlength="500"></div>
      <div class="mz-sub">Creates a <b>draft</b> job invoice. Nothing posts until it is approved in Job invoices → drafts.</div>
    </div>
    <div class="pm-md-f"><button class="pm-btn" data-close>Cancel</button><button class="pm-btn pri" id="blGo"><i class="mdi mdi-file-document-plus-outline"></i> Create draft invoice</button></div>
  </div>
</div>
<script>
(function () {
  const R = { prepare: {!! json_encode(route('pm.billing.prepare'), $J) !!}, create: {!! json_encode(route('pm.billing.create'), $J) !!} };
  const PRODUCTS = {!! json_encode($products->map(fn ($p) => ['id' => $p->id, 'name' => $p->name])->values(), $J) !!};
  const DEC = {{ (int) $dec }};
  const esc = PM.esc, $ = (id) => document.getElementById(id);
  const fmt = (v) => (Number(v) || 0).toLocaleString(undefined, { minimumFractionDigits: DEC, maximumFractionDigits: DEC });
  const rnd = (v) => Number((Number(v) || 0).toFixed(DEC));
  let ctx = null, lines = [];

  function row(l, i) {
    return '<tr data-i="' + i + '"><td><select class="fc" data-k="product_id">' + PRODUCTS.map(p => '<option value="' + p.id + '"' + (String(p.id) === String(l.product_id) ? ' selected' : '') + '>' + esc(p.name) + '</option>').join('') + '</select></td>' +
      '<td><input class="fc" data-k="description" value="' + esc(l.description) + '" maxlength="500"></td>' +
      '<td><input class="fc" type="number" step="any" min="0" data-k="qty" value="' + l.qty + '" style="text-align:right"></td>' +
      '<td><input class="fc" type="number" step="any" min="0" data-k="price" value="' + l.price + '" style="text-align:right"></td>' +
      '<td class="n">' + (l.tax || 0) + '</td><td class="n" data-amt>' + fmt(rnd(l.qty * l.price)) + '</td>' +
      '<td><button class="pm-x" data-rm style="width:26px;height:26px">×</button></td></tr>';
  }
  function draw() { $('blLines').innerHTML = lines.map(row).join(''); totals(); }
  function totals() {
    let sub = 0, vat = 0;
    lines.forEach((l, i) => { const t = rnd(l.qty * l.price); sub += t; vat += rnd(t * (l.tax || 0) / 100); const c = $('blLines').querySelector('[data-i="' + i + '"] [data-amt]'); if (c) c.textContent = fmt(t); });
    $('blSub').textContent = fmt(sub); $('blVat').textContent = fmt(vat); $('blTot').textContent = fmt(rnd(sub) + rnd(vat));
  }
  $('blLines').addEventListener('input', e => {
    const tr = e.target.closest('tr'); if (!tr) return; const l = lines[+tr.dataset.i], k = e.target.dataset.k;
    if (k === 'qty' || k === 'price') l[k] = parseFloat(e.target.value) || 0; else if (k) l[k] = e.target.value;
    totals();
  });
  $('blLines').addEventListener('change', e => { if (e.target.dataset.k === 'product_id') { const tr = e.target.closest('tr'); lines[+tr.dataset.i].product_id = +e.target.value; } });
  $('blLines').addEventListener('click', e => { if (e.target.closest('[data-rm]')) { lines.splice(+e.target.closest('tr').dataset.i, 1); draw(); } });
  $('blAdd').addEventListener('click', () => { lines.push({ product_id: lines[0] ? lines[0].product_id : (PRODUCTS[0] || {}).id, description: '', qty: 1, price: 0, tax: lines[0] ? lines[0].tax : 0, deliverable_ids: [] }); draw(); });
  document.querySelectorAll('[data-bill]').forEach(b => b.addEventListener('click', async () => {
    ctx = JSON.parse(b.dataset.bill); b.disabled = true;
    try {
      const d = await PM.post(R.prepare, ctx);
      lines = d.lines.map(l => Object.assign({}, l));
      $('blT').textContent = ctx.title; $('blCust').textContent = d.customer || '—'; $('blDate').value = d.date; $('blPo').value = ''; $('blNar').value = d.note || '';
      draw(); $('blMd').classList.add('show');
    } catch (er) { PM.toast(er.message, 'bad'); }
    b.disabled = false;
  }));
  $('blMd').addEventListener('click', e => { if (e.target.closest('[data-close]')) $('blMd').classList.remove('show'); });
  $('blGo').addEventListener('click', async function () {
    if (!lines.length) return PM.toast('Add at least one line.', 'bad');
    if (lines.some(l => !String(l.description).trim())) return PM.toast('Every line needs a description.', 'bad');
    this.disabled = true;
    try {
      const d = await PM.post(R.create, Object.assign({}, ctx, { invoice_date: $('blDate').value, po_reference: $('blPo').value || null, narration: $('blNar').value || null,
        lines: lines.map(l => ({ product_id: +l.product_id, description: l.description, qty: l.qty, price: l.price, deliverable_ids: l.deliverable_ids || [] })) }));
      PM.toast('Draft invoice ' + d.invoice_no + ' created — approve it in Job invoices', 'ok');
      setTimeout(() => location.reload(), 900);
    } catch (er) { PM.toast(er.message, 'bad'); this.disabled = false; }
  });
})();
</script>
@endsection
