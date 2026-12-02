@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
<style>
  .mc-bar { display:flex; flex-wrap:wrap; gap:8px; align-items:center; padding:10px 14px; border-bottom:1px solid var(--line); }
  .mc-q { position:relative; flex:1 1 260px; max-width:380px; }
  .mc-q i { position:absolute; left:10px; top:50%; transform:translateY(-50%); color:var(--muted); pointer-events:none; }
  .mc-q input { width:100%; height:34px; border:1px solid #e3e7ef; border-radius:9px; padding:0 11px 0 32px; font-size:.82rem; outline:none; }
  .mc-q input:focus, .mc-fc:focus { border-color:var(--accent); box-shadow:var(--mz-focus-ring); }
  .mc-fc { height:34px; border:1px solid #e3e7ef; border-radius:9px; padding:0 8px; font-size:.8rem; background:#fff; outline:none; max-width:220px; }
  .mc-cnt { margin-left:auto; font-size:.76rem; color:var(--muted); }
  .mc-tbl td { vertical-align:middle; }
  .mc-item { white-space:normal !important; max-width:280px; }
  .mc-notes { white-space:normal !important; max-width:260px; font-size:.76rem; color:#64748b; }
  .mc-act { display:inline-flex; gap:4px; justify-content:flex-end; width:100%; }
  .mc-act .mz-btn { height:26px; }
  .mc-act .dz { color:#dc2626 !important; }
  .mc-used { display:inline-block; margin-left:4px; padding:0 6px; border-radius:6px; font-size:.64rem; font-weight:800; text-transform:uppercase; background:#fff4e0; color:#b45309; vertical-align:middle; cursor:help; }
  .mc-pg { display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap; padding:10px 14px; border-top:1px solid var(--line); font-size:.78rem; color:var(--muted); }
  .mc-pg .mz-btn[disabled] { opacity:.45; cursor:default; }
  .mc-load { position:relative; } .mc-load::after { content:''; position:absolute; inset:0; background:rgba(255,255,255,.55); }
  .mc-md { position:fixed; inset:0; z-index:1060; display:none; align-items:center; justify-content:center; padding:12px; background:rgba(17,24,39,.45); }
  .mc-md.show { display:flex; }
  .mc-md-c { width:min(420px,100%); background:#fff; border-radius:14px; padding:18px; box-shadow:0 24px 60px -20px rgba(30,27,58,.45); }
  .mc-md-c h3 { font-size:1rem; font-weight:800; margin:0 0 6px; }
  .mc-md-c p { font-size:.84rem; color:#475569; margin:0 0 14px; }
  .mc-md-c .f { display:flex; justify-content:flex-end; gap:8px; }
  .mc-md-c .del { background:#dc2626; border-color:#dc2626; color:#fff !important; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Material costs</h1><p>Manual opening costs — purchases, productions and VAS carry their own cost</p></div>
        <div class="mz-right">
          <button type="button" class="mz-hb" id="mcExport"><i class="mdi mdi-file-excel"></i> Export</button>
          <a href="{{ route('material-costs.create') }}" class="mz-hb solid"><i class="mdi mdi-plus"></i> New manual cost</a>
        </div>
      </div>

      @if(session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif

      <div class="mz-note" style="margin-bottom:12px">
        <b>Where an item's cost comes from:</b> its latest confirmed production; otherwise the newest of its last purchase (net of discounts),
        VAS output or the manual cost below. A manual cost can only be added for an item with no purchase, production or VAS.
      </div>

      <div class="mz-kpis">
        <div class="mz-kpi"><span>Entries</span><b id="kCnt">—</b></div>
        <div class="mz-kpi"><span>Total value</span><b id="kVal">—</b></div>
      </div>

      <div class="mz-card" style="overflow:hidden">
        <div class="mc-bar">
          <div class="mc-q"><i class="mdi mdi-magnify"></i><input type="text" id="mcQ" placeholder="Search item, code or date…" autocomplete="off"></div>
          <select id="mcType" class="mc-fc">
            <option value="">All product types</option>
            @foreach($productTypes ?? [] as $pt)<option value="{{ $pt }}">{{ $pt }}</option>@endforeach
          </select>
          <span class="mc-cnt" id="mcCnt"></span>
        </div>
        <div class="mz-scroll" id="mcWrap">
          <table class="mz-tbl mc-tbl">
            <thead><tr><th>Date</th><th>Ref</th><th>Item</th><th>Unit</th><th class="n">Qty</th><th class="n">Total value</th><th class="n">Unit cost</th><th>Notes</th><th></th></tr></thead>
            <tbody id="mcBody"><tr><td colspan="9" class="mz-empty">Loading…</td></tr></tbody>
          </table>
        </div>
        <div class="mc-pg">
          <span>Show <select id="mcLen" class="mc-fc" style="height:28px"><option>25</option><option>50</option><option>100</option></select> per page</span>
          <span style="display:inline-flex;gap:6px;align-items:center"><button type="button" class="mz-btn" id="mcPrev">‹ Prev</button><span id="mcPage"></span><button type="button" class="mz-btn" id="mcNext">Next ›</button></span>
        </div>
      </div>

      <div class="mc-md" id="mcDel" aria-hidden="true">
        <div class="mc-md-c">
          <h3>Delete <span id="mcDelNo"></span>?</h3>
          <p id="mcDelTxt"></p>
          <form method="POST" id="mcDelForm">
            @csrf
            <input type="hidden" name="_method" value="DELETE">
            <input type="hidden" name="idempotency_token" id="mcDelTok">
            <div class="f"><button type="button" class="mz-btn" data-close>Keep</button><button type="submit" class="mz-btn del">Delete</button></div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
(function () {
  var URL = @json(route('material-costs.datatable')), EXP = @json(route('material-costs.export'));
  var $ = function (id) { return document.getElementById(id); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var st = { start: 0, len: 25, q: '', type: '', total: 0, draw: 0 };

  function row(r) {
    return '<tr>'
      + '<td>' + esc(r.date) + '</td>'
      + '<td><b>' + esc(r.no) + '</b>' + (r.used ? ' <span class="mc-used" title="Posted sales / productions / VAS consumed this item — editing or deleting recalculates them in the background">used</span>' : '') + '</td>'
      + '<td class="mc-item"><b>' + esc(r.item) + '</b>' + (r.code ? ' <span class="mz-note">' + esc(r.code) + '</span>' : '') + (r.ptype ? '<div class="mz-note">' + esc(r.ptype) + '</div>' : '') + '</td>'
      + '<td>' + esc(r.unit || '') + '</td>'
      + '<td class="n">' + esc(r.qty) + '</td>'
      + '<td class="n">' + esc(r.total) + '</td>'
      + '<td class="n"><b>' + esc(r.wac) + '</b></td>'
      + '<td class="mc-notes">' + esc(r.notes) + (r.user ? '<div>by ' + esc(r.user) + '</div>' : '') + '</td>'
      + '<td><span class="mc-act">'
      + (r.edit_url ? '<a class="mz-btn" href="' + esc(r.edit_url) + '">Edit</a>' : '')
      + (r.del_url ? '<button type="button" class="mz-btn dz" data-del="' + esc(r.del_url) + '" data-no="' + esc(r.no) + '" data-item="' + esc(r.item) + '" data-used="' + (r.used ? 1 : 0) + '"><i class="mdi mdi-delete"></i></button>' : '')
      + '</span></td></tr>';
  }
  function load() {
    var draw = ++st.draw;
    $('mcWrap').classList.add('mc-load');
    var qs = new URLSearchParams({ mz: 1, draw: draw, start: st.start, length: st.len, 'search[value]': st.q, product_type: st.type, 'order[0][column]': 0, 'order[0][dir]': 'desc' });
    fetch(URL + '?' + qs, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { if (!r.ok) throw new Error('The list could not be loaded (' + r.status + ').'); return r.json(); })
      .then(function (d) {
        if (draw !== st.draw) return;
        st.total = d.recordsFiltered;
        $('mcBody').innerHTML = d.data.length ? d.data.map(row).join('') : '<tr><td colspan="9" class="mz-empty">' + (st.q || st.type ? 'No entry matches.' : 'No manual costs yet.') + '</td></tr>';
        var from = d.recordsFiltered ? st.start + 1 : 0, to = Math.min(st.start + st.len, d.recordsFiltered);
        $('mcCnt').textContent = from + '–' + to + ' of ' + d.recordsFiltered;
        $('kCnt').textContent = d.recordsFiltered; $('kVal').textContent = Number(d.totalValue || 0).toLocaleString(undefined, { minimumFractionDigits: 2 });
        var pages = Math.max(1, Math.ceil(d.recordsFiltered / st.len)), page = Math.floor(st.start / st.len) + 1;
        $('mcPage').textContent = 'Page ' + page + ' of ' + pages; $('mcPrev').disabled = page <= 1; $('mcNext').disabled = page >= pages;
      })
      .catch(function (e) { $('mcBody').innerHTML = '<tr><td colspan="9" class="mz-empty" style="color:#dc2626">' + esc(e.message) + '</td></tr>'; })
      .finally(function () { if (draw === st.draw) $('mcWrap').classList.remove('mc-load'); });
  }
  var t = null;
  $('mcQ').addEventListener('input', function () { var v = this.value.trim(); clearTimeout(t); t = setTimeout(function () { st.q = v; st.start = 0; load(); }, 350); });
  $('mcType').addEventListener('change', function () { st.type = this.value; st.start = 0; load(); });
  $('mcLen').addEventListener('change', function () { st.len = +this.value; st.start = 0; load(); });
  $('mcPrev').addEventListener('click', function () { st.start = Math.max(0, st.start - st.len); load(); });
  $('mcNext').addEventListener('click', function () { if (st.start + st.len < st.total) { st.start += st.len; load(); } });
  $('mcExport').addEventListener('click', function () {
    var p = new URLSearchParams(); if (st.type) p.set('product_type', st.type);
    window.location.href = EXP + (p.toString() ? '?' + p : '');
  });

  var md = $('mcDel');
  $('mcBody').addEventListener('click', function (e) {
    var b = e.target.closest('[data-del]'); if (!b) return;
    $('mcDelForm').action = b.dataset.del;
    $('mcDelNo').textContent = b.dataset.no;
    $('mcDelTxt').textContent = 'The opening cost of ' + b.dataset.item + ' will be removed.' + (b.dataset.used === '1'
      ? ' Posted documents used this item, so their costs will be recalculated in the background from its other cost source. If it has no other cost, the delete is refused — edit the cost instead.'
      : ' Nothing posted has used it.');
    $('mcDelTok').value = (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : String(Date.now()) + Math.random().toString(16).slice(2);
    md.classList.add('show');
  });
  md.addEventListener('click', function (e) { if (e.target === md || e.target.closest('[data-close]')) md.classList.remove('show'); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') md.classList.remove('show'); });
  $('mcDelForm').addEventListener('submit', function () { this.querySelector('.del').disabled = true; });
  load();
})();
</script>
@endsection
