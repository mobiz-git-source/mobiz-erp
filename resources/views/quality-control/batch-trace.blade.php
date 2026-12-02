@extends('layouts.layout')

@section('content')
<style>
    .bt { --ink:#0f172a; --muted:var(--mz-muted); --line:#e2e8f0; --card:#fff; --bg:#f6f8fb;
          --ok:#16a34a; --ok-bg:#dcfce7; --bad:#dc2626; --bad-bg:#fee2e2; --warn:#d97706; --warn-bg:#fef3c7;
          --acc:#2563eb; --acc-bg:#dbeafe; --vio:#7c3aed; --vio-bg:#ede9fe; --cy:#0891b2; --cy-bg:#cffafe;
          font-size:14px; color:var(--ink); }
    .bt .wrap { padding:24px 28px 32px; }
    @media (max-width: 768px) { .bt .wrap { padding:16px; } }
    .bt h1 { font-size:22px; font-weight:700; margin:0; }
    .bt .sub { color:var(--muted); font-size:13px; margin-top:2px; }
    .bt .card-q { background:var(--card); border:1px solid var(--line); border-radius:12px; padding:20px 22px; margin-bottom:20px; }
    .bt .search { display:flex; gap:10px; flex-wrap:wrap; margin-top:14px; }
    .bt .search input { flex:1; min-width:240px; height:46px; border:1px solid var(--line); border-radius:10px; padding:0 14px 0 42px; font-size:16px;
        background:#fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='18' height='18' fill='none' stroke='%2364748b' stroke-width='2' viewBox='0 0 24 24'%3E%3Ccircle cx='11' cy='11' r='7'/%3E%3Cpath d='m20 20-3.5-3.5'/%3E%3C/svg%3E") no-repeat 14px center; }
    .bt .search input:focus { outline:none; border-color:var(--acc); box-shadow:0 0 0 3px var(--acc-bg); }
    .bt .btn-q { height:46px; border-radius:10px; padding:0 18px; border:1px solid var(--acc); background:var(--acc); color:#fff; font-weight:600; display:inline-flex; align-items:center; gap:6px; text-decoration:none; cursor:pointer; }
    .bt .btn-q.sm { height:34px; padding:0 12px; font-size:13px; border-radius:8px; }
    .bt .btn-q.ghost { background:#fff; color:var(--acc); }
    .bt .btn-q:hover { opacity:.92; text-decoration:none; }

    .bt .choose { display:grid; grid-template-columns:repeat(auto-fill,minmax(250px,1fr)); gap:10px; margin-top:12px; }
    .bt .cand { text-align:left; border:1px solid var(--line); border-radius:12px; padding:14px; background:#fff; cursor:pointer; transition:.15s; }
    .bt .cand:hover { border-color:var(--acc); box-shadow:0 4px 14px rgba(37,99,235,.12); transform:translateY(-1px); }
    .bt .cand b { display:block; font-size:15px; }
    .bt .cand small { color:var(--muted); }

    .bt .hero { display:flex; justify-content:space-between; gap:12px; flex-wrap:wrap; align-items:flex-start; }
    .bt .hero h2 { font-size:20px; font-weight:700; margin:0; }
    .bt .tag { display:inline-block; padding:2px 9px; border-radius:999px; font-size:11px; font-weight:700; background:#f1f5f9; color:var(--muted); margin-right:4px; }
    .bt .pill { display:inline-block; padding:2px 9px; border-radius:999px; font-size:11px; font-weight:700; }
    .bt .p-Approved{background:var(--ok-bg);color:var(--ok)} .bt .p-Rejected{background:var(--bad-bg);color:var(--bad)} .bt .p-Hold{background:var(--warn-bg);color:var(--warn)}
    .bt .p-none{background:#f1f5f9;color:var(--muted)} .bt .p-cancel{background:var(--bad-bg);color:var(--bad)}

    .bt .kpis { display:grid; grid-template-columns:repeat(auto-fit,minmax(140px,1fr)); gap:12px; margin-top:16px; }
    .bt .kpi { border:1px solid var(--line); border-radius:10px; padding:10px 12px; background:#fff; }
    .bt .kpi .lbl { color:var(--muted); font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:.04em; }
    .bt .kpi .val { font-size:20px; font-weight:700; margin-top:2px; font-variant-numeric:tabular-nums; }
    .bt .kpi .u { font-size:12px; color:var(--muted); font-weight:500; }
    .bt .kpi.click { cursor:pointer; transition:.15s; position:relative; }
    .bt .kpi.click:hover { border-color:var(--acc); box-shadow:0 4px 14px rgba(37,99,235,.12); }
    .bt .kpi.click::after { content:"View ›"; position:absolute; right:10px; bottom:8px; font-size:11px; color:var(--acc); font-weight:600; opacity:0; transition:.15s; }
    .bt .kpi.click:hover::after { opacity:1; }
    .bt .kpi.off { opacity:.6; }

    .bt .mdl { position:fixed; inset:0; background:rgba(15,23,42,.45); z-index:2000; display:none; align-items:flex-start; justify-content:center; padding:5vh 16px; }
    .bt .mdl.on { display:flex; }
    .bt .mdl-box { background:#fff; border-radius:14px; width:min(1100px,100%); max-height:90vh; display:flex; flex-direction:column; box-shadow:0 20px 50px rgba(0,0,0,.25); }
    .bt .mdl-h { display:flex; justify-content:space-between; align-items:flex-start; gap:12px; padding:16px 20px; border-bottom:1px solid var(--line); }
    .bt .mdl-h h3 { font-size:17px; font-weight:700; margin:0; }
    .bt .mdl-h .muted { font-size:12px; margin-top:2px; }
    .bt .mdl-tools { display:flex; gap:8px; align-items:center; padding:12px 20px 0; }
    .bt .mdl-tools input { flex:1; height:36px; border:1px solid var(--line); border-radius:8px; padding:0 12px; }
    .bt .mdl-b { padding:12px 20px 20px; overflow:auto; }
    .bt .mdl-x { border:0; background:#f1f5f9; width:34px; height:34px; border-radius:8px; font-size:20px; line-height:1; cursor:pointer; color:var(--muted); }
    .bt .mdl-x:hover { background:#e2e8f0; color:var(--ink); }
    @media print { .bt .mdl { display:none !important; } }

    .bt .tabs { display:flex; gap:4px; border-bottom:1px solid var(--line); margin-bottom:14px; overflow-x:auto; }
    .bt .tab { padding:10px 14px; border:0; background:none; color:var(--muted); font-weight:600; border-bottom:2px solid transparent; cursor:pointer; white-space:nowrap; }
    .bt .tab.on { color:var(--acc); border-bottom-color:var(--acc); }
    .bt .tab .n { background:#f1f5f9; border-radius:99px; padding:1px 7px; font-size:11px; margin-left:4px; }
    .bt .pane { display:none; } .bt .pane.on { display:block; }

    .bt .flow { display:grid; grid-template-columns:1fr 1fr; gap:20px; }
    @media (max-width: 1000px) { .bt .flow { grid-template-columns:1fr; } }
    .bt .col-h { font-weight:700; font-size:15px; display:flex; align-items:center; gap:8px; margin-bottom:10px; }
    .bt .col-h small { color:var(--muted); font-weight:500; }

    .bt .node { border:1px solid var(--line); border-radius:10px; background:#fff; margin:8px 0; }
    .bt .node > summary { list-style:none; cursor:pointer; padding:10px 12px; display:flex; gap:8px; align-items:center; flex-wrap:wrap; }
    .bt .node > summary::-webkit-details-marker { display:none; }
    .bt .node > summary::before { content:"▸"; color:var(--muted); transition:.15s; }
    .bt .node[open] > summary::before { transform:rotate(90deg); }
    .bt .node .body { padding:0 12px 10px 26px; border-top:1px dashed var(--line); }
    .bt .node.root { border-width:2px; border-color:var(--acc); }
    .bt .nb { font-weight:700; }
    .bt .batch { font-family:ui-monospace,SFMono-Regular,Menlo,monospace; font-size:12px; background:#f1f5f9; border-radius:6px; padding:1px 6px; }
    .bt .sec { font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--muted); margin:10px 0 4px; }
    .bt .ev { display:flex; gap:8px; align-items:flex-start; padding:6px 0; border-bottom:1px solid #f1f5f9; font-size:13px; }
    .bt .ev:last-child { border-bottom:0; }
    .bt .ic { width:26px; height:26px; border-radius:8px; display:flex; align-items:center; justify-content:center; flex:0 0 auto; font-size:15px; }
    .bt .ic.in{background:var(--cy-bg);color:var(--cy)} .bt .ic.pr{background:var(--vio-bg);color:var(--vio)} .bt .ic.sa{background:var(--ok-bg);color:var(--ok)}
    .bt .ic.qc{background:var(--acc-bg);color:var(--acc)} .bt .ic.ot{background:var(--warn-bg);color:var(--warn)} .bt .ic.st{background:#f1f5f9;color:var(--muted)}
    .bt .ev .m { color:var(--muted); font-size:12px; }
    .bt .indent { margin-left:6px; padding-left:12px; border-left:2px solid var(--vio-bg); }
    .bt .muted { color:var(--muted); }
    .bt a.lnk { color:var(--acc); font-weight:600; }
    .bt .retrace { font-size:12px; color:var(--acc); cursor:pointer; white-space:nowrap; }

    .bt table.t { width:100%; border-collapse:collapse; font-size:13px; }
    .bt table.t th { text-align:left; color:var(--mz-th-color); font-weight:600; font-size:11px; text-transform:uppercase; letter-spacing:.04em; padding:8px; border-bottom:1px solid var(--line); white-space:nowrap; }
    .bt table.t td { padding:8px; border-bottom:1px solid #f1f5f9; }
    .bt table.t tr.cx td { opacity:.55; text-decoration:line-through; }
    .bt .num { text-align:right; font-variant-numeric:tabular-nums; }
    .bt .empty { color:var(--muted); text-align:center; padding:24px 8px; }
    .bt .alert-q { border-radius:10px; padding:12px 14px; font-size:13px; margin-top:12px; }
    .bt .alert-q.warn { background:var(--warn-bg); color:#92400e; }
    .bt .alert-q.bad { background:var(--bad-bg); color:#991b1b; }
    .bt .loading { text-align:center; padding:40px; color:var(--muted); }
    .bt .spin { width:28px; height:28px; border:3px solid var(--acc-bg); border-top-color:var(--acc); border-radius:50%; animation:btspin .8s linear infinite; margin:0 auto 10px; }
    @keyframes btspin { to { transform:rotate(360deg) } }
    @media print { .bt .search, .bt .tabs, .bt .no-print { display:none !important; } .bt .pane { display:block !important; } }
</style>

<div class="main-panel">
  <div class="content-wrapper">
    <div class="bt">
    <div class="wrap">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;flex-wrap:wrap">
            <div>
                <h1><i class="mdi mdi-source-branch"></i> Batch Traceability</h1>
                <div class="sub">Trace a batch backward to its source (supplier, raw-material batches, QC) and forward to every production, downstream batch and customer it reached.</div>
            </div>
            <div class="no-print" style="display:flex;gap:8px">
            <a class="btn-q sm ghost" href="{{ route('qc.recall.index') }}"><i class="mdi mdi-alert-octagon-outline"></i> Recalls</a>
            <a class="btn-q sm ghost" href="{{ route('qc.dashboard') }}"><i class="mdi mdi-view-dashboard-outline"></i> QC Dashboard</a>
        </div>
        </div>

        <form class="search" id="btForm" autocomplete="off" style="margin-top:18px">
            <input type="text" id="btBatch" list="btSuggest" placeholder="Enter a batch / lot number…" value="{{ $batch }}">
            <datalist id="btSuggest"></datalist>
            <button class="btn-q" type="submit"><i class="mdi mdi-magnify"></i> Trace</button>
        </form>

        <div id="btOut" style="margin-top:20px"></div>

    <div class="mdl" id="btModal" role="dialog" aria-modal="true" aria-labelledby="btModalTitle">
        <div class="mdl-box">
            <div class="mdl-h">
                <div><h3 id="btModalTitle"></h3><div class="muted" id="btModalSub"></div></div>
                <button type="button" class="mdl-x" id="btModalClose" aria-label="Close">&times;</button>
            </div>
            <div class="mdl-tools">
                <input type="search" id="btModalSearch" placeholder="Filter these rows…">
                <button type="button" class="btn-q sm ghost" id="btModalCsv"><i class="mdi mdi-file-delimited-outline"></i> CSV</button>
            </div>
            <div class="mdl-b" id="btModalBody"></div>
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
    const DATA_URL   = @json(route('qc.batch-trace.data'));
    const SEARCH_URL = @json(route('qc.batch-search'));
    const RECALL_URL = @json(route('qc.recall.create'));
    const out   = document.getElementById('btOut');
    const input = document.getElementById('btBatch');
    let current = null;
    out.addEventListener('toggle', () => syncToggle(), true); // keep the toggle label right when a box is opened by hand

    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;' }[c]));
    const fmt = n => (n === null || n === undefined || n === '') ? '-' : Number(n).toLocaleString(undefined, { maximumFractionDigits: 3 });
    const pill = s => s ? `<span class="pill p-${esc(s)}">${esc(s)}</span>` : '<span class="pill p-none">No QC</span>';
    const bchip = b => b ? `<span class="batch">${esc(b)}</span>` : '<span class="muted">no batch</span>';
    const retrace = (b, pid) => b ? `<span class="retrace" data-b="${esc(b)}" data-p="${pid || ''}" title="Trace this batch"><i class="mdi mdi-source-branch"></i></span>` : '';

    // ── autocomplete ──
    let t;
    input.addEventListener('input', () => {
        clearTimeout(t);
        const q = input.value.trim();
        if (q.length < 2) return;
        t = setTimeout(() => fetch(SEARCH_URL + '?q=' + encodeURIComponent(q), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(r => r.json())
            .then(list => { document.getElementById('btSuggest').innerHTML = list.map(b => `<option value="${esc(b)}">`).join(''); })
            .catch(() => {}), 250);
    });

    document.getElementById('btForm').addEventListener('submit', e => { e.preventDefault(); run(input.value.trim(), 0); });
    out.addEventListener('click', e => {
        const c = e.target.closest('[data-cand]');
        if (c) return run(c.dataset.batch, c.dataset.cand);
        const r = e.target.closest('.retrace');
        if (r) { e.preventDefault(); input.value = r.dataset.b; window.scrollTo({ top: 0, behavior: 'smooth' }); return run(r.dataset.b, r.dataset.p); }
        const tb = e.target.closest('.tab');
        if (tb) {
            out.querySelectorAll('.tab').forEach(x => x.classList.toggle('on', x === tb));
            out.querySelectorAll('.pane').forEach(x => x.classList.toggle('on', x.id === tb.dataset.pane));
        }
        if (e.target.closest('#btCsv')) exportCsv();
        const dk = e.target.closest('[data-drill]');
        if (dk) return openDrill(dk.dataset.drill);
        if (e.target.closest('#btToggle')) {
            // If anything is closed, open everything; otherwise close everything (top boxes included).
            const all = out.querySelectorAll('details.node');
            const expand = [...all].some(d => !d.open);
            all.forEach(d => d.open = expand);
            out.querySelectorAll('.tab').forEach(x => x.classList.toggle('on', x.dataset.pane === 'pFlow'));
            out.querySelectorAll('.pane').forEach(x => x.classList.toggle('on', x.id === 'pFlow'));
            syncToggle();
        }
        if (e.target.closest('#btPrint')) window.print();
    });

    function run(batch, productId) {
        if (!batch) { out.innerHTML = '<div class="alert-q warn">Please enter a batch number.</div>'; return; }
        out.innerHTML = '<div class="card-q loading"><div class="spin"></div>Tracing batch through receipts, productions and sales…</div>';
        const params = new URLSearchParams({ batch });
        if (productId) params.set('product_id', productId);
        history.replaceState(null, '', location.pathname + '?' + params.toString());

        fetch(DATA_URL + '?' + params.toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(d => {
                if (d.status === 'choose')    return renderChoose(d);
                if (d.status === 'not_found') return out.innerHTML = `<div class="card-q empty"><i class="mdi mdi-magnify-close" style="font-size:32px"></i><br>${esc(d.message)}</div>`;
                if (d.status !== 'ok')        return out.innerHTML = `<div class="alert-q bad">${esc(d.message || 'Something went wrong.')}</div>`;
                current = d; render(d); syncToggle();
            })
            .catch(err => out.innerHTML = `<div class="alert-q bad">Could not load trace: ${esc(err.message)}</div>`);
    }

    // ── multiple products share the batch: ask which item ──
    function renderChoose(d) {
        out.innerHTML = `<div class="card-q">
            <b style="font-size:16px">Batch ${bchip(d.batch)} is used by ${d.candidates.length} different products.</b>
            <div class="muted" style="margin-top:4px">Which item do you want to trace?</div>
            <div class="choose">${d.candidates.map(c => `
                <button type="button" class="cand" data-cand="${c.product_id}" data-batch="${esc(d.batch)}">
                    <b>${esc(c.product_name)}</b>
                    ${c.product_type ? `<span class="tag">${esc(c.product_type)}</span>` : ''}${c.code ? `<span class="tag">${esc(c.code)}</span>` : ''}
                    <div style="margin-top:6px"><small>${esc(c.sources.join(' · '))}</small></div>
                    ${c.first_seen ? `<small>First seen ${esc(c.first_seen)}</small>` : ''}
                </button>`).join('')}
            </div></div>`;
    }

    // ── main render ──
    function render(d) {
        const p = d.product, s = d.summary, u = esc(s.base_unit);
        const others = d.candidates.filter(c => c.product_id !== p.id);
        const expiryTxt = p.expiry
            ? `${esc(p.expiry)} ${p.days_to_expiry < 0 ? `<span class="pill p-Rejected">expired ${-p.days_to_expiry}d ago</span>` : (p.days_to_expiry <= 30 ? `<span class="pill p-Hold">${p.days_to_expiry}d left</span>` : '')}`
            : '-';
        const rejected = d.qc.filter(q => q.status === 'Rejected');
        const reachedCustomers = s.customers > 0;

        out.innerHTML = `
        <div class="card-q">
            <div class="hero">
                <div>
                    <div class="muted" style="font-size:12px;text-transform:uppercase;letter-spacing:.05em;font-weight:700">Batch ${bchip(p.batch)}</div>
                    <h2>${esc(p.name)}</h2>
                    <div style="margin-top:4px">${p.type ? `<span class="tag">${esc(p.type)}</span>` : ''}${p.code ? `<span class="tag">${esc(p.code)}</span>` : ''}
                        Latest QC: ${pill(p.qc_status)} ${p.qc_number ? `<span class="muted">${esc(p.qc_number)}</span>` : ''}</div>
                    <div class="muted" style="margin-top:6px;font-size:13px">Expiry: ${expiryTxt} · First movement: ${esc(p.first_seen || '-')} · Last movement: ${esc(p.last_move || '-')}</div>
                </div>
                <div class="no-print" style="display:flex;gap:6px;flex-wrap:wrap">
                    <button class="btn-q sm ghost" id="btToggle" type="button" title="Open or close every level of the trace map"><i class="mdi mdi-arrow-expand-all"></i> <span>Expand all</span></button>
                    <button class="btn-q sm ghost" id="btCsv" type="button"><i class="mdi mdi-file-delimited-outline"></i> Recall CSV</button>
                    <button class="btn-q sm" id="btPrint" type="button"><i class="mdi mdi-printer"></i> Print</button>
                    <a class="btn-q sm" style="background:#dc2626;border-color:#dc2626" href="${RECALL_URL}?batch=${encodeURIComponent(p.batch)}&product_id=${p.id}"><i class="mdi mdi-alert-octagon-outline"></i> Start recall</a>
                </div>
            </div>
            ${others.length ? `<div class="alert-q warn no-print">This batch number is also used by: ${others.map(c => `<a href="#" class="retrace" data-b="${esc(p.batch)}" data-p="${c.product_id}">${esc(c.product_name)}</a>`).join(', ')}</div>` : ''}
            ${rejected.length ? `<div class="alert-q bad"><b>${rejected.length} rejected QC record${rejected.length > 1 ? 's' : ''}</b> found in this batch's chain (${rejected.map(q => esc(q.product) + ' / ' + esc(q.batch)).join(', ')}).${reachedCustomers ? ' Material from this chain reached customers — review the recall list.' : ''}</div>` : ''}
            <div class="kpis">
                ${kpi('Received', s.received, u, 'received')}
                ${kpi('Produced', s.produced, u, 'produced')}
                ${kpi('Used in production', s.used_production, u, 'used')}
                ${kpi('Sold (direct)', s.sold, u, 'sold')}
                ${kpi('Other outward', s.other_out, u, 'other')}
                ${kpi('On hand', s.on_hand, u, 'onhand')}
                ${kpi('Productions', s.productions, null, 'productions')}
                ${kpi('Downstream batches', s.downstream, null, 'downstream')}
                ${kpi('Invoices reached', s.invoices, null, 'invoices')}
                ${kpi('Customers reached', s.customers, null, 'customers')}
            </div>
        </div>

        <div class="card-q">
            <div class="tabs">
                ${tab('pFlow', 'Trace map', null, true)}
                ${tab('pProd', 'Productions', d.productions.length)}
                ${tab('pSales', 'Sales & recall', d.recall.length)}
                ${tab('pQc', 'QC records', d.qc.length)}
                ${tab('pIn', 'Inward receipts', d.inward.length)}
                ${tab('pOut', 'Downstream batches', d.out_batches.length)}
            </div>

            <div class="pane on" id="pFlow">
                <div class="flow">
                    <div>
                        <div class="col-h"><i class="mdi mdi-arrow-left-circle" style="color:var(--cy)"></i> Where it came from <small>(backward)</small></div>
                        ${backNode(d.backward, 0)}
                    </div>
                    <div>
                        <div class="col-h"><i class="mdi mdi-arrow-right-circle" style="color:var(--ok)"></i> Where it went <small>(forward)</small></div>
                        ${fwdNode(d.forward, 0)}
                    </div>
                </div>
            </div>

            <div class="pane" id="pProd">${tableProd(d.productions)}</div>
            <div class="pane" id="pSales">${tableSales(d.recall)}</div>
            <div class="pane" id="pQc">${tableQc(d.qc)}</div>
            <div class="pane" id="pIn">${tableIn(d.inward)}</div>
            <div class="pane" id="pOut">${tableOut(d.out_batches)}</div>
        </div>`;
    }

    const kpi = (lbl, v, u, key) => {
        const has = Number(v) > 0;
        return `<div class="kpi ${has ? 'click' : 'off'}" ${has ? `data-drill="${key}" tabindex="0" role="button" title="Show the records behind this number"` : ''}><div class="lbl">${lbl}</div><div class="val">${fmt(v)} ${u ? `<span class="u">${u}</span>` : ''}</div></div>`;
    };
    const tab = (id, lbl, n, on) => `<button type="button" class="tab ${on ? 'on' : ''}" data-pane="${id}">${lbl}${n !== null && n !== undefined ? `<span class="n">${n}</span>` : ''}</button>`;
    const head = n => `<span class="nb">${esc(n.product)}</span> ${bchip(n.batch)} ${n.type ? `<span class="tag">${esc(n.type)}</span>` : ''}`;

    // ── backward tree ──
    function backNode(n, depth) {
        return `<details class="node root" open><summary>${head(n)}</summary><div class="body">${backBody(n, depth)}</div></details>`;
    }
    function backBody(n, depth) {
        if (n.repeat) return `<div class="muted">Already shown above (circular / repeated reference).</div>`;
        const parts = [];
        const qc = (n.qc || []).map(q => ev('qc', 'mdi-clipboard-check-outline',
            `<a class="lnk" href="${esc(q.url)}" target="_blank">${esc(q.qc_number)}</a> ${pill(q.status)} ${q.failed_params ? `<span class="pill p-Rejected">${q.failed_params} failed param${q.failed_params > 1 ? 's' : ''}</span>` : ''}`,
            `${esc(q.date)}${q.type ? ' · ' + esc(q.type) : ''}${q.supplier ? ' · ' + esc(q.supplier) : ''}${q.expiry ? ' · exp ' + esc(q.expiry) : ''}`)).join('');
        parts.push(`<div class="sec">Quality control</div>` + (qc || ev('st', 'mdi-clipboard-remove-outline', '<span class="muted">No QC record for this product + batch</span>', '')));
        const rc = (n.receipts || []).map(r => ev('in', 'mdi-truck-delivery-outline',
            `${esc(r.type)} ${r.url ? `<a class="lnk" href="${esc(r.url)}" target="_blank">${esc(r.ref || '')}</a>` : `<b>${esc(r.ref || '')}</b>`} — ${fmt(r.qty)} ${esc(r.unit)}${r.supplier ? ` from <b>${esc(r.supplier)}</b>` : ''}`,
            `${esc(r.date)}${r.supplier_ref ? ' · supplier ref ' + esc(r.supplier_ref) : ''}${r.purchase_no ? ' · invoice ' + esc(r.purchase_no) : ''}${r.expiry ? ' · exp ' + esc(r.expiry) : ''}`)).join('');
        if (rc) parts.push(`<div class="sec">Received</div>${rc}`);
        (n.produced_by || []).forEach(pr => {
            parts.push(`<div class="sec">Produced</div>` +
                ev('pr', 'mdi-factory', `<a class="lnk" href="${esc(pr.url)}" target="_blank">${esc(pr.invoice_no)}</a> ${pr.role === 'by-product' ? '<span class="tag">by-product</span>' : ''} — ${fmt(pr.qty)} ${esc(pr.unit)} of ${esc(pr.product)}`,
                    `${esc(pr.date)} · <a class="lnk" href="${esc(pr.cost_url)}" target="_blank">cost sheet</a>`) +
                `<div class="indent"><div class="sec">Components consumed (${pr.components.length})</div>` +
                (pr.components.length ? pr.components.map(c => c.node
                    ? `<details class="node" ${depth < 1 ? 'open' : ''}><summary>${esc(c.product)} ${bchip(c.batch)} <span class="muted">${fmt(c.qty)} ${esc(c.unit)}</span> ${retrace(c.batch, c.product_id)}</summary><div class="body">${backBody(c.node, depth + 1)}</div></details>`
                    : `<div class="ev"><div class="ic st"><i class="mdi mdi-cube-outline"></i></div><div>${esc(c.product)} ${bchip(c.batch)} <span class="muted">${fmt(c.qty)} ${esc(c.unit)}</span>${c.truncated ? ' <span class="muted">(depth limit reached)</span>' : ''}</div></div>`
                ).join('') : '<div class="muted">No component stock movements recorded.</div>') + `</div>`);
        });
        if (!rc && !(n.produced_by || []).length) parts.push(`<div class="sec">Origin</div>` + ev('st', 'mdi-help-circle-outline', '<span class="muted">No inward receipt or production found for this batch.</span>', ''));
        return parts.join('');
    }

    // ── forward tree ──
    function fwdNode(n, depth) {
        const body = fwdBody(n, depth);
        return `<details class="node root" open><summary>${head(n)}</summary><div class="body">${body}</div></details>`;
    }
    function fwdBody(n, depth) {
        if (n.repeat) return `<div class="muted">Already shown above (circular / repeated reference).</div>`;
        const parts = [];
        if ((n.used_in || []).length) {
            parts.push(`<div class="sec">Used in production (${n.used_in.length})</div>` + n.used_in.map(pr =>
                ev('pr', 'mdi-factory', `<a class="lnk" href="${esc(pr.url)}" target="_blank">${esc(pr.invoice_no)}</a> — consumed ${esc(pr.consumed)}`,
                    `${esc(pr.date)} · <a class="lnk" href="${esc(pr.cost_url)}" target="_blank">cost sheet</a>`) +
                `<div class="indent"><div class="sec">Output</div>` + pr.outputs.map(o => o.node
                    ? `<details class="node" ${depth < 1 ? 'open' : ''}><summary>${esc(o.product)} ${bchip(o.batch)} ${o.role === 'by-product' ? '<span class="tag">by-product</span>' : ''} <span class="muted">${fmt(o.qty)} ${esc(o.unit)}</span> ${retrace(o.batch, o.product_id)}</summary><div class="body">${fwdBody(o.node, depth + 1)}</div></details>`
                    : `<div class="ev"><div class="ic st"><i class="mdi mdi-package-variant-closed"></i></div><div>${esc(o.product)} ${bchip(o.batch)} <span class="muted">${fmt(o.qty)} ${esc(o.unit)}</span>${o.truncated ? ' <span class="muted">(depth limit reached)</span>' : ''}</div></div>`
                ).join('') + `</div>`).join(''));
        }
        if (n.cancelled_productions) parts.push(`<div class="muted" style="font-size:12px">${n.cancelled_productions} cancelled production(s) ignored.</div>`);
        if ((n.sales || []).length) {
            parts.push(`<div class="sec">Sold (${n.sales.length} invoice${n.sales.length > 1 ? 's' : ''})</div>` + n.sales.map(s =>
                ev(s.cancelled ? 'st' : 'sa', 'mdi-receipt-text-outline',
                    `<a class="lnk" href="${esc(s.url)}" target="_blank">${esc(s.invoice_no)}</a> — <b>${esc(s.customer)}</b> ${s.cancelled ? '<span class="pill p-cancel">Cancelled</span>' : ''}`,
                    `${esc(s.date)} · ${fmt(s.base_qty)} ${esc(s.base_unit)}${s.bill_type ? ' · ' + esc(s.bill_type) : ''}`)).join(''));
        }
        if ((n.transfers || []).length) {
            parts.push(`<div class="sec">Moved between locations</div>` + n.transfers.map(t =>
                ev('st', 'mdi-swap-horizontal', `${esc(t.type)} <b>${esc(t.ref || '')}</b> — ${fmt(t.qty)} ${esc(t.unit)}`,
                    `${esc(t.date)} · ${esc(t.from)} → ${esc(t.to)}`)).join(''));
        }
        if ((n.other_out || []).length) {
            parts.push(`<div class="sec">Other outward movements</div>` + n.other_out.map(o =>
                ev('ot', 'mdi-swap-horizontal', `${esc(o.type)} <b>${esc(o.ref || '')}</b> — ${fmt(o.qty)} ${esc(o.unit)}`, esc(o.date))).join(''));
        }
        if ((n.on_hand || []).length) {
            parts.push(`<div class="sec">Still in stock</div>` + n.on_hand.map(h =>
                ev('st', 'mdi-warehouse', `${esc(h.warehouse)} — <b>${fmt(h.qty)} ${esc(h.unit)}</b>`, '')).join(''));
        }
        if (!parts.length) parts.push(ev('st', 'mdi-help-circle-outline', '<span class="muted">No onward movement recorded for this batch.</span>', ''));
        return parts.join('');
    }

    // Label the toggle by what it will do next.
    function syncToggle() {
        const b = document.getElementById('btToggle');
        if (!b) return;
        const expand = [...out.querySelectorAll('details.node')].some(d => !d.open);
        b.querySelector('span').textContent = expand ? 'Expand all' : 'Collapse all';
        b.querySelector('i').className = 'mdi ' + (expand ? 'mdi-arrow-expand-all' : 'mdi-arrow-collapse-all');
    }

    function ev(cls, icon, main, meta) {
        return `<div class="ev"><div class="ic ${cls}"><i class="mdi ${icon}"></i></div><div><div>${main}</div>${meta ? `<div class="m">${meta}</div>` : ''}</div></div>`;
    }

    // ── tables ──
    const tbl = (h, rows, empty) => rows.length
        ? `<div style="overflow:auto"><table class="t"><thead><tr>${h.map(x => `<th class="${x[1] || ''}">${x[0]}</th>`).join('')}</tr></thead><tbody>${rows.join('')}</tbody></table></div>`
        : `<div class="empty">${empty}</div>`;

    const tableProd = l => tbl([['Production'],['Date'],['Product'],['Batch'],['Qty','num'],['Expiry'],['Relation'],['']],
        l.map(p => `<tr><td><a class="lnk" href="${esc(p.url)}" target="_blank">${esc(p.invoice_no)}</a></td><td>${esc(p.date)}</td><td>${esc(p.product)}</td><td>${bchip(p.batch)}</td>
            <td class="num">${fmt(p.qty)} ${esc(p.unit)}</td><td>${esc(p.expiry || '-')}</td><td>${esc(p.relation)}</td>
            <td><a class="lnk" href="${esc(p.cost_url)}" target="_blank">Cost sheet</a></td></tr>`), 'No productions linked to this batch.');

    const tableSales = l => tbl([['Invoice'],['Date'],['Customer'],['Product sold'],['Batch'],['Qty','num'],['Level'],['Status']],
        l.map(s => `<tr class="${s.cancelled ? 'cx' : ''}"><td><a class="lnk" href="${esc(s.url)}" target="_blank">${esc(s.invoice_no)}</a></td><td>${esc(s.date)}</td>
            <td><b>${esc(s.customer)}</b></td><td>${esc(s.product)}</td><td>${bchip(s.batch)}</td>
            <td class="num">${fmt(s.base_qty)} ${esc(s.base_unit)}</td><td>${s.level === 0 ? 'Direct' : 'Via production (L' + s.level + ')'}</td>
            <td>${s.cancelled ? '<span class="pill p-cancel">Cancelled</span>' : '<span class="pill p-Approved">Active</span>'}</td></tr>`),
        'This batch (and everything made from it) has not been sold.');

    const tableQc = l => tbl([['QC #'],['Date'],['Product'],['Batch'],['Type'],['Supplier'],['Expiry'],['Failed params','num'],['Status']],
        l.map(q => `<tr><td><a class="lnk" href="${esc(q.url)}" target="_blank">${esc(q.qc_number)}</a></td><td>${esc(q.date)}</td><td>${esc(q.product)}</td><td>${bchip(q.batch)}</td>
            <td>${esc(q.type || '')}</td><td>${esc(q.supplier || '')}</td><td>${esc(q.expiry || '-')}</td><td class="num">${q.failed_params}</td><td>${pill(q.status)}</td></tr>`),
        'No QC records in this batch chain.');

    const tableIn = l => tbl([['Date'],['Type'],['GRN / Ref'],['Supplier'],['Supplier ref'],['Purchase invoice'],['Product'],['Batch'],['Qty','num'],['Expiry']],
        l.map(r => `<tr><td>${esc(r.date)}</td><td>${esc(r.type)}</td>
            <td>${r.url ? `<a class="lnk" href="${esc(r.url)}" target="_blank">${esc(r.ref || '')}</a>` : esc(r.ref || '')}</td>
            <td>${esc(r.supplier || '')}</td><td>${esc(r.supplier_ref || '')}</td><td>${esc(r.purchase_no || '')}</td>
            <td>${esc(r.product)}</td><td>${bchip(r.batch)}</td>
            <td class="num">${fmt(r.qty)} ${esc(r.unit)}</td><td>${esc(r.expiry || '-')}</td></tr>`),
        'No inward receipts in the upstream chain.');

    const tableOut = l => tbl([['Product'],['Batch'],['Role'],['Made in'],['Date'],['Level','num'],['']],
        l.map(o => `<tr><td>${esc(o.product)}</td><td>${bchip(o.batch)}</td><td>${esc(o.role)}</td><td>${esc(o.production)}</td><td>${esc(o.date)}</td>
            <td class="num">${o.level}</td><td>${retrace(o.batch, o.product_id)}</td></tr>`),
        'No downstream batches were made from this batch.');

    // ── card drill-downs ──
    const modal = document.getElementById('btModal');
    const mBody = document.getElementById('btModalBody');
    const mSearch = document.getElementById('btModalSearch');
    let mCsv = null;

    function openDrill(key) {
        if (!current) return;
        const d = current, p = d.product, u = d.summary.base_unit;
        const root = { product: p.name, batch: p.batch };
        const activeRecall = d.recall.filter(r => !r.cancelled);
        const qtyTxt = (q, un) => `${fmt(q)} ${esc(un || '')}`;
        let title = '', sub = '', html = '', csv = null;

        switch (key) {
            case 'received': {
                const l = d.backward.receipts.map(r => ({ ...r, ...root }));
                title = 'Received'; sub = `Stock of this batch that came in (GRN, opening stock, returns, other branches). Moves between your own warehouses are not counted.`;
                html = tableIn(l);
                csv = [['Date', 'Type', 'GRN / Ref', 'Supplier', 'Supplier ref', 'Purchase invoice', 'Qty', 'Unit', 'Expiry'],
                    ...l.map(r => [r.date, r.type, r.ref, r.supplier, r.supplier_ref, r.purchase_no, r.qty, r.unit, r.expiry])];
                break;
            }
            case 'produced': {
                const l = d.backward.produced_by;
                title = 'Produced'; sub = 'Productions that made this batch, and the components each one used.';
                html = tbl([['Production'], ['Date'], ['Made as'], ['Output', 'num'], ['Components'], ['']],
                    l.map(pr => `<tr><td><a class="lnk" href="${esc(pr.url)}" target="_blank">${esc(pr.invoice_no)}</a></td><td>${esc(pr.date)}</td>
                        <td>${pr.role === 'by-product' ? 'By-product' : 'Main product'}</td><td class="num">${qtyTxt(pr.output_base_qty, u)}</td>
                        <td>${pr.components.map(c => `${esc(c.product)} ${bchip(c.batch)} <span class="muted">${qtyTxt(c.qty, c.unit)}</span>`).join('<br>') || '-'}</td>
                        <td><a class="lnk" href="${esc(pr.cost_url)}" target="_blank">Cost sheet</a></td></tr>`), 'Not produced in-house.');
                csv = [['Production', 'Date', 'Made as', 'Output', 'Unit', 'Component', 'Component batch', 'Component qty', 'Component unit']];
                l.forEach(pr => (pr.components.length ? pr.components : [{}]).forEach(c =>
                    csv.push([pr.invoice_no, pr.date, pr.role, pr.output_base_qty, u, c.product, c.batch, c.qty, c.unit])));
                break;
            }
            case 'used': {
                const l = d.forward.used_in;
                title = 'Used in production'; sub = 'Productions that consumed this batch directly, and what they made.';
                html = tbl([['Production'], ['Date'], ['Consumed', 'num'], ['Made'], ['New batch'], ['']],
                    l.map(pr => `<tr><td><a class="lnk" href="${esc(pr.url)}" target="_blank">${esc(pr.invoice_no)}</a></td><td>${esc(pr.date)}</td>
                        <td class="num">${esc(pr.consumed)}</td>
                        <td>${pr.outputs.map(o => `${esc(o.product)} <span class="muted">${qtyTxt(o.qty, o.unit)}</span>${o.role === 'by-product' ? ' <span class="tag">by-product</span>' : ''}`).join('<br>')}</td>
                        <td>${pr.outputs.map(o => `${bchip(o.batch)} ${retrace(o.batch, o.product_id)}`).join('<br>')}</td>
                        <td><a class="lnk" href="${esc(pr.cost_url)}" target="_blank">Cost sheet</a></td></tr>`), 'Not used in any production.');
                csv = [['Production', 'Date', 'Consumed', 'Consumed (' + u + ')', 'Made', 'Qty', 'Unit', 'New batch']];
                l.forEach(pr => pr.outputs.forEach(o => csv.push([pr.invoice_no, pr.date, pr.consumed, pr.consumed_base_qty, o.product, o.qty, o.unit, o.batch])));
                break;
            }
            case 'sold': {
                const l = d.forward.sales.filter(s => !s.cancelled).map(s => ({ ...s, ...root, level: 0 }));
                title = 'Sold (direct)'; sub = 'Invoices that sold this batch itself. Sales of products made from it are under Invoices / Customers reached.';
                html = tableSales(l);
                csv = salesCsv(l);
                break;
            }
            case 'other': {
                const l = d.forward.other_out;
                title = 'Other outward'; sub = 'Stock that left without a sale or production: van loading, other branches, returns, write-offs.';
                html = tbl([['Date'], ['Type'], ['Reference'], ['Qty', 'num'], ['In ' + esc(u), 'num']],
                    l.map(o => `<tr><td>${esc(o.date)}</td><td>${esc(o.type)}</td><td>${esc(o.ref || '')}</td><td class="num">${qtyTxt(o.qty, o.unit)}</td><td class="num">${fmt(o.base_qty)}</td></tr>`),
                    'No other outward movements.');
                if ((d.forward.transfers || []).length) html += `<div class="muted" style="margin-top:10px;font-size:12px">${d.forward.transfers.length} move(s) between your own warehouses are not counted here — see the trace map.</div>`;
                csv = [['Date', 'Type', 'Reference', 'Qty', 'Unit', u], ...l.map(o => [o.date, o.type, o.ref, o.qty, o.unit, o.base_qty])];
                break;
            }
            case 'onhand': {
                const l = d.forward.on_hand;
                title = 'On hand'; sub = 'Quantity of this batch still in stock, per warehouse.';
                html = tbl([['Warehouse'], ['Qty', 'num']], l.map(h => `<tr><td>${esc(h.warehouse)}</td><td class="num"><b>${qtyTxt(h.qty, h.unit)}</b></td></tr>`), 'Nothing in stock.');
                csv = [['Warehouse', 'Qty', 'Unit'], ...l.map(h => [h.warehouse, h.qty, h.unit])];
                break;
            }
            case 'productions': {
                title = 'Productions'; sub = 'Every production linked to this batch, upstream and downstream.';
                html = tableProd(d.productions);
                csv = [['Production', 'Date', 'Product', 'Batch', 'Qty', 'Unit', 'Expiry', 'Relation'],
                    ...d.productions.map(r => [r.invoice_no, r.date, r.product, r.batch, r.qty, r.unit, r.expiry, r.relation])];
                break;
            }
            case 'downstream': {
                title = 'Downstream batches'; sub = 'New batches made from this batch, at every level.';
                html = tableOut(d.out_batches);
                csv = [['Product', 'Batch', 'Role', 'Made in', 'Date', 'Level'], ...d.out_batches.map(o => [o.product, o.batch, o.role, o.production, o.date, o.level])];
                break;
            }
            case 'invoices': {
                const g = groupBy(activeRecall, r => r.goods_out_id);
                title = 'Invoices reached'; sub = 'Active invoices containing this batch or anything made from it.';
                html = tbl([['Invoice'], ['Date'], ['Customer'], ['Products from this batch'], ['Lines', 'num']],
                    g.map(([, rows]) => { const r = rows[0];
                        return `<tr><td><a class="lnk" href="${esc(r.url)}" target="_blank">${esc(r.invoice_no)}</a></td><td>${esc(r.date)}</td><td><b>${esc(r.customer)}</b></td>
                            <td>${rows.map(x => `${esc(x.product)} ${bchip(x.batch)} <span class="muted">${qtyTxt(x.base_qty, x.base_unit)}</span>`).join('<br>')}</td>
                            <td class="num">${rows.length}</td></tr>`; }), 'No invoices.');
                csv = salesCsv(activeRecall);
                break;
            }
            case 'customers': {
                const g = groupBy(activeRecall, r => r.customer_id || ('x' + r.goods_out_id))
                    .sort((a, b) => new Set(b[1].map(x => x.goods_out_id)).size - new Set(a[1].map(x => x.goods_out_id)).size);
                title = 'Customers reached'; sub = 'Customers who received this batch or anything made from it — the recall list.';
                html = tbl([['Customer'], ['Invoices', 'num'], ['Last invoice'], ['Products received']],
                    g.map(([, rows]) => {
                        const inv = [...new Map(rows.map(x => [x.goods_out_id, x])).values()];
                        const last = inv.slice().sort((a, b) => String(b.date_raw).localeCompare(String(a.date_raw)))[0];
                        const prods = [...new Set(rows.map(x => x.product))];
                        return `<tr><td><b>${esc(rows[0].customer)}</b></td><td class="num">${inv.length}</td>
                            <td><a class="lnk" href="${esc(last.url)}" target="_blank">${esc(last.invoice_no)}</a> <span class="muted">${esc(last.date)}</span></td>
                            <td>${prods.map(esc).join('<br>')}</td></tr>`; }), 'No customers.');
                csv = salesCsv(activeRecall);
                break;
            }
            default: return;
        }

        document.getElementById('btModalTitle').innerHTML = `${esc(title)} <span class="muted" style="font-weight:500;font-size:13px">· ${esc(p.name)} ${bchip(p.batch)}</span>`;
        document.getElementById('btModalSub').textContent = sub;
        mBody.innerHTML = html;
        mCsv = csv ? { rows: csv, name: `${title}-${p.batch}` } : null;
        document.getElementById('btModalCsv').style.display = mCsv && mCsv.rows.length > 1 ? '' : 'none';
        mSearch.value = '';
        modal.classList.add('on');
        document.body.style.overflow = 'hidden';
        mSearch.focus();
    }

    function closeDrill() { modal.classList.remove('on'); document.body.style.overflow = ''; }
    function groupBy(list, fn) { const m = new Map(); list.forEach(x => { const k = fn(x); if (!m.has(k)) m.set(k, []); m.get(k).push(x); }); return [...m.entries()]; }
    function salesCsv(l) {
        return [['Invoice', 'Date', 'Customer', 'Product', 'Batch', 'Qty', 'Unit', 'Level'],
            ...l.map(s => [s.invoice_no, s.date, s.customer, s.product, s.batch, s.base_qty, s.base_unit, s.level === 0 ? 'Direct' : 'L' + s.level])];
    }

    document.getElementById('btModalClose').addEventListener('click', closeDrill);
    modal.addEventListener('click', e => {
        if (e.target === modal) return closeDrill();
        const r = e.target.closest('.retrace');
        if (r) { e.preventDefault(); closeDrill(); input.value = r.dataset.b; window.scrollTo({ top: 0, behavior: 'smooth' }); run(r.dataset.b, r.dataset.p); }
    });
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape' && modal.classList.contains('on')) closeDrill();
        if ((e.key === 'Enter' || e.key === ' ') && e.target.matches && e.target.matches('[data-drill]')) { e.preventDefault(); openDrill(e.target.dataset.drill); }
    });
    mSearch.addEventListener('input', () => {
        const q = mSearch.value.toLowerCase();
        mBody.querySelectorAll('tbody tr').forEach(tr => tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none');
    });
    document.getElementById('btModalCsv').addEventListener('click', () => mCsv && downloadCsv(mCsv.rows, mCsv.name));

    function downloadCsv(rows, name) {
        const csv = rows.map(r => r.map(v => `"${String(v ?? '').replace(/"/g, '""')}"`).join(',')).join('\r\n');
        const a = document.createElement('a');
        a.href = URL.createObjectURL(new Blob(['﻿' + csv], { type: 'text/csv;charset=utf-8' }));
        a.download = (name + '.csv').replace(/[^\w.\-]+/g, '_');
        a.click();
    }

    // ── recall CSV ──
    function exportCsv() {
        if (!current) return;
        const rows = [['Invoice', 'Date', 'Customer', 'Product', 'Batch', 'Qty', 'Unit', 'Level', 'Cancelled']];
        current.recall.forEach(s => rows.push([s.invoice_no, s.date, s.customer, s.product, s.batch, s.base_qty, s.base_unit, s.level === 0 ? 'Direct' : 'L' + s.level, s.cancelled ? 'Yes' : 'No']));
        const csv = rows.map(r => r.map(v => `"${String(v ?? '').replace(/"/g, '""')}"`).join(',')).join('\r\n');
        const a = document.createElement('a');
        a.href = URL.createObjectURL(new Blob(['﻿' + csv], { type: 'text/csv;charset=utf-8' }));
        a.download = `recall-${current.batch}-${current.product.name}.csv`.replace(/[^\w.\-]+/g, '_');
        a.click();
    }

    @if ($batch !== '')
        run(@json($batch), {{ (int) $productId }});
    @endif
})();
</script>
@endsection
