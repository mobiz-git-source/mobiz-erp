@extends('layouts.layout')
@section('content')
{{-- (2026-11-25) Sales summary (sales-summary) and purchase summary (purchase-summary): one page, MobizErpController tradeSum_*.
     Filters reload the page; the figures come as JSON from …/data (graph, KPIs and table from one request). --}}
@include('partials.mz-style')
@php
  $isSales = $c['kind'] === 'sales';
  $P = $c['partyLabel'];
  $views = ['product' => 'By product', 'party' => 'By ' . strtolower($P)] + ($isSales ? ['salesman' => 'By sales executive'] : []) + (!empty($routeOn) ? ['route' => 'By route'] : []) + ($isSales ? ['province' => 'By emirate / province'] : []) + ['category' => 'By category', 'detail' => 'Document lines'];
  $base = array_filter([
      'from_date' => $f['from'], 'to_date' => $f['to'], 'view' => $f['view'], 'product_id' => $f['product_id'], 'product_type' => $f['product_type'],
      'party_id' => $f['party_id'], 'user_id' => $f['user_id'], 'group_id' => $f['group_id'], 'category_id' => $f['category_id'], 'subcategory_id' => $f['subcategory_id'],
      'route_id' => $f['route_id'] ?? null, 'province_id' => $f['province_id'] ?? null,
  ], fn ($v) => $v !== null && $v !== '');
  if ($isSales && empty($f['returns'])) $base['returns'] = '0';
  if (($f['cols'] ?? 'period') === 'route') $base['cols'] = 'route';
  if (!empty($f['no_province'])) $base['province_id'] = 'none';
  if (!empty($f['no_route'])) $base['user_id'] = 'none';
  if (!empty($f['no_route_id'])) $base['route_id'] = 'none';
@endphp
<style>
  .ts-f { display:flex; flex-wrap:wrap; gap:10px; align-items:flex-end; padding:12px 14px; }
  .ts-f label { display:block; font-size:.64rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); margin-bottom:3px; }
  .ts-f .fc { height:34px; border:1px solid #e3e7ef; border-radius:9px; padding:0 10px; font-size:.82rem; background:#fff; width:100%; }
  .ts-f .w1 { width:148px; } .ts-f .w2 { width:200px; } .ts-f .w3 { width:250px; }
  .ts-f .select2-container { width:100% !important; }
  tr.ts-drill { cursor:pointer; } tr.ts-drill td.nm a { color:#3730a3 !important; font-weight:600; } tr.ts-drill:hover td.nm a { text-decoration:underline; }
  .ts-f .select2-container .select2-selection--single { height:34px; border:1px solid #e3e7ef; border-radius:9px; }
  .ts-f .select2-container .select2-selection__rendered { font-size:.82rem; }
  .ts-f .select2-container .select2-selection--single { height:34px !important; }
  .ts-f .go { height:34px; padding:0 16px; border-radius:9px; border:1px solid var(--accent); background:var(--accent); color:#fff; font-weight:600; font-size:.82rem; cursor:pointer; }
  .ts-f .rs { height:34px; display:inline-flex; align-items:center; padding:0 12px; border-radius:9px; border:1px solid #e3e7ef; background:#fff; color:#334155; font-size:.82rem; font-weight:600; text-decoration:none; }
  .ts-more { font-size:.76rem; font-weight:600; color:var(--accent); background:none; border:0; cursor:pointer; padding:0 0 9px; }
  .ts-x { display:none; } .ts-x.on { display:block; }
  .ts-seg { display:inline-flex; border:1px solid #dfe3ee; border-radius:9px; overflow:hidden; }
  .ts-seg button { border:0; background:#fff; padding:6px 11px; font-size:.76rem; font-weight:700; color:#4b5563; cursor:pointer; border-right:1px solid #eef0f5; }
  .ts-seg button:last-child { border-right:0; } .ts-seg button.on { background:#4f46e5; color:#fff; }
  .ts-tools { display:flex; flex-wrap:wrap; gap:10px; align-items:center; }
  .ts-chk { display:inline-flex; gap:6px; align-items:center; font-size:.78rem; font-weight:600; color:#374151; margin:0; }
  .ts-wrap { overflow:auto; max-height:70vh; }
  .ts-t { width:100%; border-collapse:separate; border-spacing:0; font-size:.8rem; }
  .ts-t th { position:sticky; top:0; z-index:2; background:#f8f9fc; color:#6b7280; font-size:.66rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; padding:8px 10px; border-bottom:1px solid #e6e8f0; text-align:right; white-space:nowrap; cursor:pointer; user-select:none; }
  .ts-t th.l, .ts-t td.l { text-align:left; }
  .ts-t th .ar { color:#4f46e5; }
  .ts-t td { padding:6px 10px; border-bottom:1px solid #f2f3f7; text-align:right; white-space:nowrap; font-variant-numeric:tabular-nums; }
  .ts-t td.nm { white-space:normal; min-width:220px; }
  .ts-t td.nm small { display:block; color:#9ca3af; font-size:.7rem; }
  .ts-t th.st, .ts-t td.st { position:sticky; left:0; z-index:1; background:#fff; box-shadow:1px 0 0 #eef0f5; }
  .ts-t th.st { z-index:3; background:#f8f9fc; }
  .ts-t td.z { color:#d1d5db; }
  .ts-t td.tt { font-weight:800; background:#fafaff; }
  .ts-t tbody tr:hover td { background:#fafbff; }
  .ts-t tfoot td { position:sticky; bottom:0; background:#f3f4ff; font-weight:800; border-top:1px solid #dfe3ee; z-index:1; }
  .ts-t tfoot td.st { z-index:3; background:#f3f4ff; }
  .ts-bar { display:inline-block; height:6px; border-radius:3px; background:#c7d2fe; vertical-align:middle; margin-right:6px; }
  .ts-t a { color:var(--accent); font-weight:600; }
  .ts-msg { padding:26px; text-align:center; color:var(--muted); }
  .ts-warn { margin:10px 14px; padding:8px 12px; border-radius:9px; background:#fff7e8; color:#8a4b08; font-size:.8rem; }
  @media print { .ts-f, .ts-tools, .mz-hero .mz-right, .ts-more { display:none !important; } .ts-wrap { max-height:none; overflow:visible; } }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>{{ $c['title'] }}</h1><p>{{ sys_date($f['from']) }} to {{ sys_date($f['to']) }} · confirmed {{ $isSales ? 'invoices' : 'purchases' }}, after discounts</p></div>
        <div class="mz-right">
          <a class="mz-hb" href="{{ $otherUrl . '?' . http_build_query(['from_date' => $f['from'], 'to_date' => $f['to'], 'view' => $f['view'] === 'party' ? 'party' : $f['view']]) }}"><i class="mdi mdi-swap-horizontal"></i> {{ $isSales ? 'Purchase summary' : 'Sales summary' }}</a>
          <button type="button" class="mz-hb" id="tsExcel"><i class="mdi mdi-file-excel-outline"></i> Excel</button>
          <button type="button" class="mz-hb" onclick="window.print()"><i class="mdi mdi-printer"></i> Print</button>
        </div>
      </div>

      <div class="mz-card" style="margin-bottom:10px">
        <form method="GET" action="{{ url($c['url']) }}" class="ts-f" id="tsForm">
          <div class="w1"><label for="from_date">From</label><input type="date" name="from_date" id="from_date" class="fc" value="{{ $f['from'] }}" required></div>
          <div class="w1"><label for="to_date">To</label><input type="date" name="to_date" id="to_date" class="fc" value="{{ $f['to'] }}" required></div>
          <div class="w2"><label for="view">Show</label>
            <select name="view" id="view" class="fc">@foreach($views as $k => $v)<option value="{{ $k }}" @selected($f['view'] === $k)>{{ $v }}</option>@endforeach</select></div>
          <div class="w3"><label for="party_id">{{ $P }}</label>
            <select name="party_id" id="party_id" class="fc ts-s2"><option value="">All {{ $c['partyPlural'] }}</option>@foreach($parties as $x)<option value="{{ $x->id }}" @selected($f['party_id'] == $x->id)>{{ $x->name }}</option>@endforeach</select></div>
          <div class="w3"><label for="product_id">Product</label>
            <select name="product_id" id="product_id" class="fc ts-s2"><option value="">All products</option>@foreach($products as $x)<option value="{{ $x->id }}" @selected($f['product_id'] == $x->id)>{{ $x->code ? $x->code . ' · ' : '' }}{{ $x->name }}</option>@endforeach</select></div>
          @php $more = $f['product_type'] || $f['category_id'] || $f['subcategory_id'] || $f['user_id'] || !empty($f['no_route']) || $f['group_id'] || !empty($f['route_id']) || !empty($f['no_route_id']) || !empty($f['province_id']) || !empty($f['no_province']); @endphp
          <div><button type="button" class="ts-more" id="tsMore">{{ $more ? 'Fewer filters' : 'More filters' }}</button></div>
          <div class="ts-x {{ $more ? 'on' : '' }}" style="flex-basis:100%;height:0"></div>
          @if($isSales)
            <div class="w2 ts-x {{ $more ? 'on' : '' }}"><label for="user_id">Salesman</label>
              <select name="user_id" id="user_id" class="fc"><option value="">All</option><option value="none" @selected(!empty($f['no_route']))>No sales executive</option>@foreach($users as $x)<option value="{{ $x->id }}" @selected($f['user_id'] == $x->id)>{{ $x->name }}</option>@endforeach</select></div>
            @if(!empty($routeOn))
            <div class="w2 ts-x {{ $more ? 'on' : '' }}"><label for="route_id">Route</label>
              <select name="route_id" id="route_id" class="fc"><option value="">All</option><option value="none" @selected(!empty($f['no_route_id']))>No route</option>@foreach($routes as $x)<option value="{{ $x->id }}" @selected(($f['route_id'] ?? null) == $x->id)>{{ $x->name }}{{ $x->code ? ' (' . $x->code . ')' : '' }}</option>@endforeach</select></div>
            @endif
            <div class="w2 ts-x {{ $more ? 'on' : '' }}"><label for="province_id">Emirate / province</label>
              <select name="province_id" id="province_id" class="fc"><option value="">All</option><option value="none" @selected(!empty($f['no_province']))>None set</option>@foreach($provinces as $x)<option value="{{ $x->id }}" @selected(($f['province_id'] ?? null) == $x->id)>{{ $x->name }}</option>@endforeach</select></div>
            <div class="w2 ts-x {{ $more ? 'on' : '' }}"><label for="group_id">Customer group</label>
              <select name="group_id" id="group_id" class="fc"><option value="">All</option>@foreach($groups as $x)<option value="{{ $x->id }}" @selected($f['group_id'] == $x->id)>{{ $x->name }}</option>@endforeach</select></div>
          @endif
          <div class="w2 ts-x {{ $more ? 'on' : '' }}"><label for="product_type">Product type</label>
            <select name="product_type" id="product_type" class="fc"><option value="">All</option>@foreach($types as $x)<option value="{{ $x->id }}" @selected($f['product_type'] == $x->id)>{{ $x->name }}</option>@endforeach</select></div>
          <div class="w2 ts-x {{ $more ? 'on' : '' }}"><label for="category_id">Category</label>
            <select name="category_id" id="category_id" class="fc"><option value="">All</option>@foreach($categories as $x)<option value="{{ $x->id }}" @selected($f['category_id'] == $x->id)>{{ $x->name }}</option>@endforeach</select></div>
          <div class="w2 ts-x {{ $more ? 'on' : '' }}"><label for="subcategory_id">Sub-category</label>
            <select name="subcategory_id" id="subcategory_id" class="fc"><option value="">All</option>@foreach($subCategories as $x)<option value="{{ $x->id }}" @selected($f['subcategory_id'] == $x->id)>{{ $x->name }}</option>@endforeach</select></div>
          @if(!empty($routeOn))
            {{-- (2026-12-07) columns: periods, or routes (each product / customer ... per route) --}}
            <div class="w2"><label for="cols">Columns</label>
              <select name="cols" id="cols" class="fc"><option value="period" @selected(($f['cols'] ?? 'period') === 'period')>Periods</option><option value="route" @selected(($f['cols'] ?? '') === 'route')>Routes</option></select></div>
          @endif
          @if($isSales)
            {{-- (2026-12-07) sales returns deducted by default (net sales, as the van sale report) --}}
            <div class="w2"><label for="returns">Sales returns</label>
              <select name="returns" id="returns" class="fc"><option value="1" @selected($f['returns'])>Deducted (net sales)</option><option value="0" @selected(!$f['returns'])>Not deducted (invoices only)</option></select></div>
          @endif
          <div style="margin-left:auto"><button type="submit" class="go"><i class="mdi mdi-filter-outline"></i> Show</button> <a class="rs" href="{{ url($c['url']) }}">Reset</a></div>
        </form>
      </div>

      <div class="mz-kpis" id="tsKpis">
        <div class="mz-kpi"><span>{{ $isSales ? (!empty($f['returns']) ? 'Net sales' : 'Sales') : 'Purchases' }} (incl. VAT)</span><b data-k="amount">–</b><small data-k="split">taxable + VAT</small></div>
        <div class="mz-kpi"><span>{{ $isSales ? 'Invoices' : 'Purchases' }}</span><b data-k="docs">–</b><small data-k="avg">average –</small></div>
        <div class="mz-kpi"><span>{{ ucfirst($c['partyPlural']) }}</span><b data-k="parties">–</b><small>with a document in the period</small></div>
        <div class="mz-kpi"><span>Products</span><b data-k="products">–</b><small data-k="qty">quantity –</small></div>
      </div>

      @include('partials.period-split')
      <div id="tsSplit"></div>

      <div class="mz-card" style="overflow:hidden">
        <div class="mz-card-h">
          <div><b id="tsTitle">{{ $views[$f['view']] }}</b> <span class="mz-sub" id="tsCount"></span></div>
          <div class="ts-tools">
            <div class="ts-seg" id="tsMeasure">
              <button type="button" data-m="0" class="on">Amount</button><button type="button" data-m="1">Taxable</button><button type="button" data-m="2">VAT</button><button type="button" data-m="3">Quantity</button><button type="button" data-m="4" title="Quantity, taxable, VAT and amount together">All</button>
            </div>
            <label class="ts-chk" id="tsColsWrap"><input type="checkbox" id="tsCols" checked> Period columns</label>
            <input type="search" class="mz-search" id="tsQ" placeholder="Search…">
          </div>
        </div>
        <div id="tsWarn"></div>
        <div class="ts-wrap"><table class="ts-t" id="tsTable"><tbody><tr><td class="ts-msg">Loading…</td></tr></tbody></table></div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
<script>
(function () {
  'use strict';
  const DEC = {{ (int) $currencyDecimals }}, KIND = @json($c['kind']), VIEW = @json($f['view']), PARTY = @json($P);
  const BASE = @json($base), DATA_URL = @json(url($c['url'] . '/data')), TITLE = @json($c['title']);
  const DOC_URL = KIND === 'sales' ? @json(url('vanrsale/__ID__/view')) : null;
  const RET = @json($isSales && !empty($f['returns'])), RET_URL = @json(url('so-return/__ID__/print'));   // (2026-12-07) returns deducted
  const nf = new Intl.NumberFormat(undefined, { minimumFractionDigits: DEC, maximumFractionDigits: DEC });
  const qf = new Intl.NumberFormat(undefined, { maximumFractionDigits: 3 });
  const eps = Math.pow(10, -DEC) / 2;
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const $ = (s) => document.querySelector(s);
  const MEAS = ['Amount', 'Taxable', 'VAT', 'Quantity'];
  let data = null, measure = 0, sortCol = 'total', sortDir = -1, showCols = true;
  if (VIEW === 'detail') { sortCol = 'date'; sortDir = 1; }
  try { const p = JSON.parse(localStorage.getItem('ts_prefs') || '{}'); if (p.m >= 0) measure = p.m; if (p.cols === false) showCols = false; } catch (e) {}
  const save = () => { try { localStorage.setItem('ts_prefs', JSON.stringify({ m: measure, cols: showCols })); } catch (e) {} };
  // (2026-12-11) measure 4 = All: quantity, taxable, VAT and amount side by side; sorting and share then go by amount
  const ALL = [3, 1, 2, 0];
  const mi = () => measure === 4 ? 0 : measure;
  const fm = (v, m) => (m ?? measure) === 3 ? (Math.abs(v) < 1e-9 ? '–' : qf.format(v)) : (Math.abs(v || 0) < eps ? '–' : nf.format(v));

  // filters: select2 for the long lists, "more filters"
  if (window.jQuery && jQuery.fn.select2) jQuery('.ts-s2').select2({ width: '100%' });
  $('#tsMore').addEventListener('click', function () {
    const on = !document.querySelector('.ts-x.on');
    document.querySelectorAll('.ts-x').forEach((x) => x.classList.toggle('on', on));
    this.textContent = on ? 'Fewer filters' : 'More filters';
  });

  const split = MzSplit.create({
    el: $('#tsSplit'), key: 'trade_' + KIND, file: TITLE.replace(/ /g, '_'), dec: DEC,
    title: 'Period comparison',
    sub: @json(($f['cols'] ?? 'period') === 'route')
      ? 'Sales per route (the customer\'s route) for the whole period; the table below has a column per route. Click a route to open it.'
      : (KIND === 'sales' ? 'Sales' : 'Purchases') + ' per period with the change from the previous one. The split also sets the period columns of the table below. Click a period to open it.',
    url: (s) => DATA_URL + '?' + new URLSearchParams(Object.assign({}, BASE, { split: s })),
    cols: [
      { k: 'amount', label: KIND === 'sales' ? (RET ? 'Net sales' : 'Sales') : 'Purchases', chart: 'bar', color: KIND === 'sales' ? '#8fb3e3' : '#c4b5fd', total: 'sum' },
      ...(RET ? [{ k: 'returns', label: 'Returns', total: 'sum' }, { k: 'return_docs', label: 'Return notes', total: 'sum', fmt: (v) => Number(v || 0).toLocaleString(), csv: (v) => v }] : []),
      { k: 'taxable', label: 'Taxable', total: 'sum' },
      { k: 'vat', label: 'VAT', total: 'sum' },
      { k: 'docs', label: KIND === 'sales' ? 'Invoices' : 'Documents', chart: 'line', color: '#0f2a4d', total: 'sum', axis: 'right', fmt: (v) => Number(v || 0).toLocaleString(), csv: (v) => v },
      { k: 'parties', label: PARTY + 's', fmt: (v) => Number(v || 0).toLocaleString(), csv: (v) => v },
      { k: 'avg', label: 'Average document' },
    ],
    change: 'amount',
    // (2026-12-07) a route column opens that route (periods as columns)
    onPick: (b) => { location.href = location.pathname + '?' + new URLSearchParams(Object.assign({}, BASE, b.route_id !== undefined
      ? (b.route_id === null ? {} : { route_id: b.route_id, cols: 'period' }) : { from_date: b.start, to_date: b.end })); },
    onStart: () => { $('#tsTable').innerHTML = '<tbody><tr><td class="ts-msg">Loading…</td></tr></tbody>'; },
    onLoad: (j) => { data = j; kpis(); table(); },
    onError: (e) => { data = null; $('#tsTable').innerHTML = '<tbody><tr><td class="ts-msg" style="color:#b91c1c">' + esc(e.message) + '</td></tr></tbody>'; },
  });
  split.load();

  function kpis() {
    const t = data.totals, k = (n) => document.querySelector('#tsKpis [data-k="' + n + '"]');
    k('amount').textContent = nf.format(t.amount);
    k('split').textContent = t.returns_on && t.returns
      ? 'invoices ' + nf.format(t.gross) + ' − returns ' + nf.format(t.returns) + ' (' + t.return_docs.toLocaleString() + ')'
      : nf.format(t.taxable) + ' + VAT ' + nf.format(t.vat);
    k('docs').textContent = t.docs.toLocaleString();
    k('avg').textContent = 'average ' + nf.format(t.docs ? (t.returns_on ? t.gross : t.amount) / t.docs : 0);
    k('parties').textContent = t.parties.toLocaleString();
    k('products').textContent = t.products.toLocaleString();
    k('qty').textContent = 'quantity ' + qf.format(t.qty) + ' (mixed units)';
  }

  // ---------- table ----------
  document.querySelectorAll('#tsMeasure button').forEach((b) => { b.classList.toggle('on', +b.dataset.m === measure); });
  $('#tsMeasure').addEventListener('click', (e) => { const b = e.target.closest('button'); if (!b) return; measure = +b.dataset.m; save(); document.querySelectorAll('#tsMeasure button').forEach((x) => x.classList.toggle('on', x === b)); table(); });
  $('#tsCols').checked = showCols;
  $('#tsCols').addEventListener('change', function () { showCols = this.checked; save(); table(); });
  let tq; $('#tsQ').addEventListener('input', () => { clearTimeout(tq); tq = setTimeout(table, 150); });
  // (2026-12-04) by sales executive: a row opens that salesman's customers (the "No sales executive" row: customers with no route)
  $('#tsTable').addEventListener('click', (e) => {
    const tr = e.target.closest('tr.ts-drill');
    if (!tr) return;
    e.preventDefault();
    // (2026-12-07) a By route row opens that route's customers
    location.href = location.pathname + '?' + new URLSearchParams(Object.assign({}, BASE, { view: 'party', [tr.dataset.key || 'user_id']: tr.dataset.drill }));
  });
  $('#tsTable').addEventListener('click', (e) => {
    const th = e.target.closest('th[data-s]'); if (!th) return;
    const c = th.dataset.s; if (sortCol === c) sortDir = -sortDir; else { sortCol = c; sortDir = c === 'label' || c === 'date' ? 1 : -1; }
    table();
  });
  const arrow = (c) => sortCol === c ? ' <span class="ar">' + (sortDir > 0 ? '▲' : '▼') + '</span>' : '';

  function rowsFiltered() {
    const q = ($('#tsQ').value || '').trim().toLowerCase();
    let rows = data.rows;
    if (q) rows = rows.filter((r) => ((r.label || '') + ' ' + (r.sub || '') + ' ' + (r.code || '') + ' ' + (r.unit || '') + ' ' + (r.party || '') + ' ' + (r.doc || '') + ' ' + (r.date || '')).toLowerCase().indexOf(q) >= 0);
    const key = (r) => sortCol === 'label' ? (r.label || '').toLowerCase() : sortCol === 'date' ? r.iso + (r.doc || '') : sortCol === 'total' ? r.t[mi()] : (r.c ? r.c[+sortCol][mi()] : 0);
    return rows.slice().sort((a, b) => { const x = key(a), y = key(b); return (x < y ? -1 : x > y ? 1 : 0) * sortDir; });
  }

  function table() {
    if (!data) return;
    const detail = data.view === 'detail';
    $('#tsColsWrap').style.display = detail ? 'none' : '';
    $('#tsWarn').innerHTML = data.truncated ? '<div class="ts-warn">Only the first ' + data.limit.toLocaleString() + ' rows are shown. Narrow the filters or the dates to see all.</div>' : '';
    const rows = rowsFiltered();
    $('#tsCount').textContent = rows.length.toLocaleString() + (rows.length !== data.rows.length ? ' of ' + data.rows.length.toLocaleString() : '') + ' rows';
    if (!data.rows.length) { $('#tsTable').innerHTML = '<tbody><tr><td class="ts-msg">Nothing in this period with these filters.</td></tr></tbody>'; return; }
    let h;
    if (detail) {
      h = '<thead><tr><th class="l" data-s="date">Date' + arrow('date') + '</th><th class="l">' + (KIND === 'sales' ? 'Invoice' : 'Document') + '</th><th class="l">' + esc(PARTY) + '</th><th class="l" data-s="label">Product' + arrow('label') + '</th><th class="l">Unit</th>'
        + MEAS.map((m, i) => '<th data-s="total">' + m + (i === mi() ? arrow('total') : '') + '</th>').join('') + '</tr></thead><tbody>';
      const tot = [0, 0, 0, 0];
      rows.forEach((r) => {
        r.t.forEach((v, i) => tot[i] += v);
        const du = r.ret ? (r.ret_url || RET_URL) : DOC_URL;
        h += '<tr' + (r.ret ? ' style="color:#b91c1c"' : '') + '><td class="l">' + esc(r.date) + '</td><td class="l">' + (du && r.doc_id ? '<a href="' + du.replace('__ID__', r.doc_id) + '" target="_blank">' + esc(r.doc) + '</a>' : esc(r.doc)) + (r.ret ? ' <small>return</small>' : '') + '</td><td class="l">' + esc(r.party) + '</td><td class="l nm">' + esc(r.label) + (r.code ? '<small>' + esc(r.code) + '</small>' : '') + '</td><td class="l">' + esc(r.unit) + '</td>'
          + r.t.map((v, i) => '<td' + (i === 0 ? ' class="tt"' : '') + '>' + fm(v, i) + '</td>').join('') + '</tr>';
      });
      h += '</tbody><tfoot><tr><td class="l" colspan="5">Total</td>' + tot.map((v, i) => '<td>' + (i === 3 ? qf.format(v) : nf.format(v)) + '</td>').join('') + '</tr></tfoot>';
    } else {
      const B = data.buckets, cols = showCols && B.length > 1;
      const name = { product: 'Product', party: PARTY, salesman: 'Sales executive', route: 'Route', province: 'Emirate / province', category: 'Category' }[data.view];
      const M = mi();
      const grand = rows.reduce((s, r) => s + r.t[M], 0);
      const max = rows.reduce((m, r) => Math.max(m, Math.abs(r.t[M])), 0) || 1;
      if (measure === 4) {
        // (2026-12-11) All: a Quantity / Taxable / VAT / Amount column each, per period and in total
        const sub = ALL.map((k) => '<th>' + MEAS[k] + '</th>').join('');
        const two = cols ? ' rowspan="2"' : '';
        h = '<thead><tr><th class="l st" data-s="label"' + two + '>' + name + arrow('label') + '</th>' + (data.view === 'product' ? '<th class="l"' + two + '>Unit</th>' : '')
          + (cols ? B.map((b, i) => '<th colspan="4" data-s="' + i + '" title="' + esc(b.title || (b.start + ' – ' + b.end)) + '" style="text-align:center;border-left:1px solid var(--line)">' + esc(b.label) + (b.partial ? '*' : '') + arrow(String(i)) + '</th>').join('')
                  + '<th colspan="4" data-s="total" style="text-align:center;border-left:1px solid var(--line)">Total' + arrow('total') + '</th><th rowspan="2">Share</th></tr><tr>' + B.map(() => sub).join('') + sub
                  : ALL.map((k) => '<th data-s="total">' + MEAS[k] + (k === 0 ? arrow('total') : '') + '</th>').join('') + '<th>Share</th>')
          + '</tr></thead><tbody>';
        const colTot = B.map(() => [0, 0, 0, 0]), tot = [0, 0, 0, 0];
        const cells = (v, strong) => ALL.map((k, n) => '<td class="' + (strong && k === 0 ? 'tt' : (Math.abs(v[k]) < 1e-9 ? 'z' : '')) + '"' + (n === 0 ? ' style="border-left:1px solid var(--line)"' : '') + '>' + fm(v[k], k) + '</td>').join('');
        rows.forEach((r) => {
          if (cols) r.c.forEach((c, i) => c.forEach((v, k) => colTot[i][k] += v));
          r.t.forEach((v, k) => tot[k] += v);
          const share = Math.abs(grand) > eps ? r.t[0] / grand * 100 : 0;
          h += '<tr' + (r.drill ? ' class="ts-drill" data-drill="' + esc(r.drill) + '"' + (r.drill_key ? ' data-key="' + esc(r.drill_key) + '"' : '') + '' : '') + '><td class="l nm st">' + (r.drill ? '<a href="#">' + esc(r.label) + '</a>' : esc(r.label)) + (r.sub ? '<small>' + esc(r.sub) + '</small>' : '') + '</td>' + (data.view === 'product' ? '<td class="l">' + esc(r.unit) + '</td>' : '')
            + (cols ? r.c.map((c) => cells(c, false)).join('') : '') + cells(r.t, true) + '<td>' + share.toFixed(1) + '%</td></tr>';
        });
        h += '</tbody><tfoot><tr><td class="l st">Total · ' + rows.length.toLocaleString() + '</td>' + (data.view === 'product' ? '<td></td>' : '')
          + (cols ? colTot.map((v) => cells(v, false)).join('') : '') + cells(tot, false) + '<td>100%</td></tr></tfoot>';
        $('#tsTable').innerHTML = h;
        return;
      }
      h = '<thead><tr><th class="l st" data-s="label">' + name + arrow('label') + '</th>' + (data.view === 'product' ? '<th class="l">Unit</th>' : '')
        + (cols ? B.map((b, i) => '<th data-s="' + i + '" title="' + esc(b.title || (b.start + ' – ' + b.end)) + '">' + esc(b.label) + (b.partial ? '*' : '') + arrow(String(i)) + '</th>').join('') : '')
        + '<th data-s="total">Total ' + MEAS[measure].toLowerCase() + arrow('total') + '</th><th>Share</th></tr></thead><tbody>';
      const colTot = B.map(() => 0);
      rows.forEach((r) => {
        if (cols) r.c.forEach((c, i) => colTot[i] += c[measure]);
        const share = Math.abs(grand) > eps ? r.t[measure] / grand * 100 : 0;
        h += '<tr' + (r.drill ? ' class="ts-drill" data-drill="' + esc(r.drill) + '"' + (r.drill_key ? ' data-key="' + esc(r.drill_key) + '"' : '') + ' title="Show the customers of this ' + ({ route_id: 'route', province_id: 'emirate / province' }[r.drill_key] || 'sales executive') + '"' : '') + '><td class="l nm st">' + (r.drill ? '<a href="#">' + esc(r.label) + '</a>' : esc(r.label)) + (r.sub ? '<small>' + esc(r.sub) + '</small>' : '') + '</td>' + (data.view === 'product' ? '<td class="l">' + esc(r.unit) + '</td>' : '')
          + (cols ? r.c.map((c) => '<td class="' + (Math.abs(c[measure]) < 1e-9 ? 'z' : '') + '">' + fm(c[measure]) + '</td>').join('') : '')
          + '<td class="tt">' + fm(r.t[measure]) + '</td><td><span class="ts-bar" style="width:' + Math.round(Math.abs(r.t[measure]) / max * 60) + 'px"></span>' + share.toFixed(1) + '%</td></tr>';
      });
      h += '</tbody><tfoot><tr><td class="l st">Total · ' + rows.length.toLocaleString() + '</td>' + (data.view === 'product' ? '<td></td>' : '')
        + (cols ? colTot.map((v) => '<td>' + fm(v) + '</td>').join('') : '') + '<td>' + fm(grand) + '</td><td>' + (measure === 3 && data.view === 'product' ? '' : '100%') + '</td></tr></tfoot>';
    }
    $('#tsTable').innerHTML = h;
  }

  $('#tsExcel').addEventListener('click', () => {
    if (!data || !window.XLSX) return;
    const wb = XLSX.utils.book_new();
    const ws = XLSX.utils.table_to_sheet($('#tsTable'), { raw: false });
    XLSX.utils.sheet_add_aoa(ws, [[TITLE + ' · ' + @json(sys_date($f['from']) . ' to ' . sys_date($f['to'])) + ' · ' + (MEAS[measure] || 'All')]], { origin: -1 });
    XLSX.utils.book_append_sheet(wb, ws, 'Summary');
    const per = [['Period', 'From', 'To', 'Amount', 'Taxable', 'VAT', 'Documents', PARTY + 's']].concat(data.buckets.map((b) => [b.label, b.start, b.end, b.v.amount, b.v.taxable, b.v.vat, b.v.docs, b.v.parties]));
    XLSX.utils.book_append_sheet(wb, XLSX.utils.aoa_to_sheet(per), 'By period');
    XLSX.writeFile(wb, TITLE.replace(/ /g, '_') + '_' + BASE.from_date + '_to_' + BASE.to_date + '.xlsx');
  });
})();
</script>
@endsection
