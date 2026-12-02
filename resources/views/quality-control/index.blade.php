@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('quality-control.partials.qc-style')
<style>
  .qi-kpis { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:12px; margin-bottom:14px; }
  .qi-k { background:#fff; border:1px solid var(--line); border-radius:12px; padding:12px 16px; cursor:pointer; text-align:left; transition:box-shadow .15s, border-color .15s; }
  .qi-k:hover { box-shadow:0 4px 14px rgba(15,23,42,.08); }
  .qi-k.on { border-color:var(--accent); box-shadow:var(--mz-focus-ring); }
  .qi-k span { display:block; font-size:.66rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:#475569; }
  .qi-k b { display:block; font-size:1.45rem; font-weight:800; margin-top:2px; font-variant-numeric:tabular-nums; }
  .qi-k.ok b { color:#047857; } .qi-k.warn b { color:#b45309; } .qi-k.bad b { color:#b91c1c; }
  .qi-bar { display:grid; grid-template-columns:2fr repeat(4, 1fr) 1fr 1fr; gap:10px; padding:14px 16px; border-bottom:1px solid var(--line); align-items:end; }
  .qi-bar2 { display:grid; grid-template-columns:repeat(3, 1fr) auto; gap:10px; padding:0 16px 14px; border-bottom:1px solid var(--line); align-items:end; }
  .qi-tbl { width:100%; border-collapse:separate; border-spacing:0; font-size:.82rem; }
  .qi-tbl th { position:sticky; top:0; z-index:2; background:#f8f9fc; color:var(--mz-th-color); font-size:var(--mz-th-size); font-weight:800; text-transform:uppercase; letter-spacing:.05em; padding:10px; border-bottom:1px solid var(--line); text-align:left; white-space:nowrap; }
  .qi-tbl th.sort { cursor:pointer; } .qi-tbl th.sort:hover { color:var(--accent); }
  .qi-tbl th .ar { opacity:.5; margin-left:3px; }
  .qi-tbl td { padding:9px 10px; border-bottom:1px solid #f1f3f8; vertical-align:middle; }
  .qi-tbl tbody tr:hover td { background:#fafbff; }
  .qi-tbl td.n { text-align:right; font-variant-numeric:tabular-nums; }
  .qi-tbl .el { max-width:240px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
  .qi-tbl .no { font-weight:800; color:var(--accent); text-decoration:none; }
  .qi-tbl .sub { display:block; font-size:.72rem; color:var(--muted); }
  .qi-act { display:flex; gap:4px; justify-content:flex-end; }
  .qi-act a { width:30px; height:30px; display:inline-flex; align-items:center; justify-content:center; border:1px solid var(--line); border-radius:8px; color:#475569; text-decoration:none; background:#fff; }
  .qi-act a:hover { border-color:var(--accent); color:var(--accent); }
  .qi-pager { display:flex; align-items:center; gap:10px; padding:10px 16px; border-top:1px solid var(--line); font-size:.8rem; color:var(--muted); }
  .qi-pager .r { margin-left:auto; display:flex; gap:6px; align-items:center; }
  .qi-pager select { height:32px; border:1px solid var(--line); border-radius:8px; padding:0 6px; }
  .qi-load { opacity:.45; pointer-events:none; }
  @media (max-width: 1200px) { .qi-bar, .qi-bar2 { grid-template-columns:repeat(2, 1fr); } .qi-kpis { grid-template-columns:repeat(2, 1fr); } }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz qc">
      <div class="mz-hero">
        <div><h1>Quality control</h1><p>Incoming material and product inspections · checklist results, decision and printed form per location</p></div>
        <div class="mz-right">
          <a class="mz-hb" href="{{ route('qc.forms') }}"><i class="mdi mdi-file-document-outline"></i> Form documents</a>
          <a class="mz-hb solid" href="{{ route('quality-control.create') }}"><i class="mdi mdi-plus"></i> New QC</a>
        </div>
      </div>

      @if(session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif
      @if(session('info'))<div class="mz-alert ok">{{ session('info') }}</div>@endif
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif

      <div class="qi-kpis">
        <button type="button" class="qi-k on" data-st=""><span>All records</span><b id="kAll">–</b></button>
        <button type="button" class="qi-k ok" data-st="Approved"><span>Approved</span><b id="kApproved">–</b></button>
        <button type="button" class="qi-k warn" data-st="Hold"><span>On hold</span><b id="kHold">–</b></button>
        <button type="button" class="qi-k bad" data-st="Rejected"><span>Rejected</span><b id="kRejected">–</b></button>
      </div>

      <div class="mz-card" style="overflow:hidden">
        <div class="qi-bar">
          <div><label class="fl">Search</label><input class="fc" id="fQ" placeholder="QC no., batch, product, supplier…"></div>
          <div><label class="fl">QC type</label>
            <select class="fc" id="fType"><option value="">All types</option>@foreach($types as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select></div>
          <div><label class="fl">Location</label>
            <select class="fc" id="fLoc"><option value="">All locations</option>@foreach($locations ?? [] as $l)<option value="{{ $l }}">Location {{ $l }}</option>@endforeach</select></div>
          <div><label class="fl">Status</label>
            <select class="fc" id="fStatus"><option value="">All</option><option>Approved</option><option value="Hold">On hold</option><option>Rejected</option></select></div>
          <div><label class="fl">QC no.</label><input class="fc" id="fNo" placeholder="QC…"></div>
          <div><label class="fl">From</label><input class="fc" type="date" id="fFrom"></div>
          <div><label class="fl">To</label><input class="fc" type="date" id="fTo"></div>
        </div>
        <div class="qi-bar2" style="padding-top:12px">
          <div><label class="fl">Product</label>
            <select class="fc s2" id="fProduct"><option value="">All products</option>@foreach($products as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
          <div><label class="fl">Supplier</label>
            <select class="fc s2" id="fSupplier"><option value="">All suppliers</option>@foreach($suppliers as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
          <div><label class="fl">User</label>
            <select class="fc s2" id="fUser"><option value="">All users</option>@foreach($users as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select></div>
          <div><button type="button" class="mz-btn" id="fClear"><i class="mdi mdi-filter-remove-outline"></i> Clear</button></div>
        </div>

        <div class="mz-scroll" style="max-height:62vh;overflow:auto" id="qiWrap">
          <table class="qi-tbl">
            <thead><tr>
              <th class="sort" data-col="0">QC no.<span class="ar"></span></th>
              <th class="sort" data-col="2">Date<span class="ar">▼</span></th>
              <th>Type</th><th>Product</th><th>Supplier</th>
              <th class="sort" data-col="5">Batch / lot<span class="ar"></span></th>
              <th class="sort" data-col="7" style="text-align:right">Qty<span class="ar"></span></th>
              <th class="sort" data-col="9">Expiry<span class="ar"></span></th>
              <th>Location</th><th class="sort" data-col="10">Status<span class="ar"></span></th><th>User</th><th></th>
            </tr></thead>
            <tbody id="qiBody"><tr><td colspan="12" class="mz-empty">Loading…</td></tr></tbody>
          </table>
        </div>
        <div class="qi-pager">
          <span id="qiInfo"></span>
          <div class="r">
            <select id="qiPer"><option>25</option><option selected>50</option><option>100</option><option>250</option></select>
            <button type="button" class="mz-btn" id="qiPrev">‹ Prev</button>
            <span id="qiPage"></span>
            <button type="button" class="mz-btn" id="qiNext">Next ›</button>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
(function () {
  var URL = @json(route('quality-control.datatable'));
  // links from the named routes (the edit route is /{id}/edit, not under /quality-control)
  var R = { show: @json(route('quality-control.show', '__ID__')), edit: @json(route('quality-control.edit', '__ID__')), print: @json(route('quality-control.print', '__ID__')) };
  var link = function (k, id) { return R[k].replace('__ID__', encodeURIComponent(id)); };
  var $id = function (i) { return document.getElementById(i); };
  var st = { page: 0, per: 50, col: 2, dir: 'desc', draw: 0, status: '' };
  var body = $id('qiBody'), wrap = $id('qiWrap');
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var pill = { Approved: ['ok', 'Approved'], Rejected: ['bad', 'Rejected'], Hold: ['warn', 'On hold'] };
  var strip = function (h) { var d = document.createElement('div'); d.innerHTML = h || ''; return (d.textContent || '').trim(); };

  function params() {
    var p = new URLSearchParams();
    p.set('draw', ++st.draw); p.set('start', st.page * st.per); p.set('length', st.per);
    p.set('order[0][column]', st.col); p.set('order[0][dir]', st.dir);
    p.set('search[value]', $id('fQ').value.trim());
    p.set('qc_no', $id('fNo').value.trim()); p.set('qc_parameter_type_id', $id('fType').value);
    p.set('location_code', $id('fLoc').value); p.set('status', st.status);
    p.set('date_from', $id('fFrom').value); p.set('date_to', $id('fTo').value);
    p.set('product_id', $id('fProduct').value); p.set('supplier_id', $id('fSupplier').value); p.set('user_id', $id('fUser').value);
    return p;
  }
  function load() {
    var myDraw = st.draw + 1;
    wrap.classList.add('qi-load');
    fetch(URL + '?' + params().toString(), { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
      .then(function (d) { if (d.draw !== myDraw) return; render(d); })
      .catch(function (e) { console.error(e); body.innerHTML = '<tr><td colspan="12" class="mz-empty" style="color:#b91c1c">The list could not be loaded. Refresh the page.</td></tr>'; })
      .finally(function () { wrap.classList.remove('qi-load'); });
  }
  function render(d) {
    var c = d.statusCounts || {}, all = (c.Approved || 0) + (c.Hold || 0) + (c.Rejected || 0);
    Object.keys(c).forEach(function (k) { if (['Approved', 'Hold', 'Rejected'].indexOf(k) < 0) all += c[k]; });
    $id('kAll').textContent = all.toLocaleString(); $id('kApproved').textContent = (c.Approved || 0).toLocaleString();
    $id('kHold').textContent = (c.Hold || 0).toLocaleString(); $id('kRejected').textContent = (c.Rejected || 0).toLocaleString();
    if (!d.data.length) { body.innerHTML = '<tr><td colspan="12" class="mz-empty">No QC records for these filters.</td></tr>'; }
    else body.innerHTML = d.data.map(function (r) {
      var p = pill[r.status_raw] || ['mute', r.status_raw || '—'];
      return '<tr>'
        + '<td><a class="no" href="' + link('show', r.id) + '">' + esc(r.qc_number) + '</a></td>'
        + '<td style="white-space:nowrap">' + esc(r.date_time) + '</td>'
        + '<td>' + esc(r.type) + '</td>'
        + '<td><div class="el" title="' + esc(strip(r.product)) + '">' + esc(strip(r.product)) + '</div></td>'
        + '<td><div class="el" title="' + esc(strip(r.supplier)) + '">' + esc(strip(r.supplier)) + '</div><span class="sub">' + esc(r.country === 'N/A' ? '' : r.country) + '</span></td>'
        + '<td>' + esc(r.batch_lot_no) + '<span class="sub">prod ' + esc(r.production_date) + '</span></td>'
        + '<td class="n">' + esc(r.quantity) + '</td>'
        + '<td style="white-space:nowrap">' + esc(r.expiry_date) + '</td>'
        + '<td>' + (r.location_raw ? '<span class="qp info">' + esc(r.location_raw) + '</span>' : '<span class="qp bad" title="No location: edit and save">—</span>') + '</td>'
        + '<td><span class="qp ' + p[0] + '">' + esc(p[1]) + '</span></td>'
        + '<td>' + esc(r.user) + '</td>'
        + '<td><div class="qi-act">'
        + '<a href="' + link('show', r.id) + '" title="View"><i class="mdi mdi-eye-outline"></i></a>'
        + '<a href="' + link('edit', r.id) + '" title="Edit"><i class="mdi mdi-pencil-outline"></i></a>'
        + '<a href="' + link('print', r.id) + '" target="_blank" title="Print"><i class="mdi mdi-printer"></i></a>'
        + '</div></td></tr>';
    }).join('');
    var from = d.recordsFiltered ? st.page * st.per + 1 : 0, to = Math.min((st.page + 1) * st.per, d.recordsFiltered);
    var pages = Math.max(1, Math.ceil(d.recordsFiltered / st.per));
    $id('qiInfo').textContent = 'Showing ' + from.toLocaleString() + '–' + to.toLocaleString() + ' of ' + d.recordsFiltered.toLocaleString() + (d.recordsFiltered !== d.recordsTotal ? ' (filtered from ' + d.recordsTotal.toLocaleString() + ')' : '');
    $id('qiPage').textContent = 'Page ' + (st.page + 1) + ' of ' + pages;
    $id('qiPrev').disabled = st.page === 0; $id('qiNext').disabled = st.page + 1 >= pages;
  }
  var t; function again(delay) { clearTimeout(t); st.page = 0; t = setTimeout(load, delay || 0); }
  ['fQ', 'fNo'].forEach(function (i) { $id(i).addEventListener('input', function () { again(350); }); });
  ['fType', 'fLoc', 'fFrom', 'fTo', 'fProduct', 'fSupplier', 'fUser'].forEach(function (i) { $id(i).addEventListener('change', function () { again(); }); });
  $id('fStatus').addEventListener('change', function () { st.status = this.value; syncK(); again(); });
  function syncK() { document.querySelectorAll('.qi-k').forEach(function (k) { k.classList.toggle('on', k.dataset.st === st.status); }); }
  document.querySelectorAll('.qi-k').forEach(function (k) { k.addEventListener('click', function () { st.status = k.dataset.st; $id('fStatus').value = st.status; syncK(); again(); }); });
  document.querySelectorAll('.qi-tbl th.sort').forEach(function (th) {
    th.addEventListener('click', function () {
      var c = +th.dataset.col; st.dir = st.col === c && st.dir === 'desc' ? 'asc' : 'desc'; st.col = c;
      document.querySelectorAll('.qi-tbl th .ar').forEach(function (a) { a.textContent = ''; });
      th.querySelector('.ar').textContent = st.dir === 'desc' ? '▼' : '▲'; again();
    });
  });
  $id('qiPer').addEventListener('change', function () { st.per = +this.value; again(); });
  $id('qiPrev').addEventListener('click', function () { if (st.page > 0) { st.page--; load(); } });
  $id('qiNext').addEventListener('click', function () { st.page++; load(); });
  $id('fClear').addEventListener('click', function () {
    ['fQ', 'fNo', 'fType', 'fLoc', 'fStatus', 'fFrom', 'fTo'].forEach(function (i) { $id(i).value = ''; });
    ['fProduct', 'fSupplier', 'fUser'].forEach(function (i) { $id(i).value = ''; if (window.jQuery && jQuery.fn.select2) jQuery('#' + i).trigger('change.select2'); });
    st.status = ''; syncK(); again();
  });
  // searchable product / supplier / user filters when select2 is available
  if (window.jQuery && jQuery.fn.select2) {
    jQuery('.qc .s2').select2({ width: '100%' }).on('select2:select select2:clear', function () { again(); });
  }
  load();
})();
</script>
@endsection
