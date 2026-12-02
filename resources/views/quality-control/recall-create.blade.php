@extends('layouts.layout')

@section('content')
@include('quality-control.partials.recall-ui')
<style>
    .rc .cand-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(240px,1fr)); gap:10px; margin-top:12px; }
    .rc .cand { text-align:left; border:1px solid var(--line); border-radius:12px; padding:12px 14px; background:#fff; cursor:pointer; transition:.15s; }
    .rc .cand:hover { border-color:var(--acc); box-shadow:0 4px 14px rgba(37,99,235,.12); }
    .rc .cand b { display:block; }
    .rc .stat-row { display:grid; grid-template-columns:repeat(auto-fit,minmax(150px,1fr)); gap:12px; margin:14px 0 18px; }
    .rc .stat { border:1px solid var(--line); border-radius:11px; padding:11px 13px; }
    .rc .stat .lbl { font-size:11px; font-weight:700; color:var(--muted); text-transform:uppercase; letter-spacing:.05em; }
    .rc .stat .val { font-size:22px; font-weight:700; margin-top:2px; }
    .rc .subject { display:flex; gap:14px; align-items:center; padding:14px 16px; border-radius:12px; background:var(--soft); border:1px solid var(--line); }
    .rc .subject .ic { width:42px; height:42px; border-radius:11px; display:flex; align-items:center; justify-content:center; font-size:22px; flex:0 0 auto; }
    .rc .locked { opacity:.5; pointer-events:none; }
</style>

<div class="main-panel">
  <div class="content-wrapper">
    <div class="rc">
    <div class="wrap">

        <div class="crumb"><a href="{{ route('qc.recall.index') }}">Product Recall</a> › Start a recall</div>
        <div class="head">
            <div>
                <h1><i class="mdi mdi-alert-octagon-outline" style="color:var(--bad)"></i> Start a recall</h1>
                <div class="sub">Pick the batch. Everything it went into, every customer it reached and every raw material behind it is traced automatically.</div>
            </div>
        </div>

        @include('quality-control.partials.recall-flash')

        {{-- 1. Batch --}}
        <div class="card-q">
            <div class="card-h"><div><h3><span class="step">1</span>Which batch?</h3>
                <div class="hint">A finished product lot, or a raw material batch — a raw material recall covers every lot made from it.</div></div></div>
            <form id="rcFind" style="display:flex;gap:10px;flex-wrap:wrap" autocomplete="off">
                <input class="in" style="flex:1;min-width:240px;height:42px;font-size:15px" id="rcBatch" list="rcSuggest" placeholder="Batch / lot number…" value="{{ old('batch', $batch) }}">
                <datalist id="rcSuggest"></datalist>
                <button class="btn-q" style="height:42px" type="submit"><i class="mdi mdi-magnify"></i> Find</button>
            </form>
            <div id="rcFindOut"></div>
        </div>

        {{-- 2. Preview --}}
        <div class="card-q" id="rcPreviewCard" style="display:none">
            <div class="card-h"><div><h3><span class="step">2</span>What this recall covers</h3>
                <div class="hint">Frozen when you start the recall. You can refresh it later while the recall is open.</div></div></div>
            <div id="rcPreview"></div>
        </div>

        {{-- 3. Details --}}
        <form class="card-q locked" id="rcForm" method="POST" action="{{ route('qc.recall.store') }}">
            @csrf
            <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
            <input type="hidden" name="product_id" id="fProduct" value="{{ old('product_id', $productId ?: '') }}">
            <input type="hidden" name="batch" id="fBatch" value="{{ old('batch', $batch) }}">

            <div class="card-h"><div><h3><span class="step off" id="step3">3</span>Recall details</h3>
                <div class="hint">These fill the header of form OS/FSMS/F25. Everything can still be edited after starting.</div></div></div>

            <div style="margin-bottom:18px">
                <label class="f">Type of recall <span class="req">*</span></label>
                <div class="seg" id="rcType">
                    @php $t = old('recall_type', 'Mock'); @endphp
                    <label class="{{ $t === 'Mock' ? 'on' : '' }}"><input type="radio" name="recall_type" value="Mock" @checked($t === 'Mock')><i class="mdi mdi-school-outline"></i> Mock recall</label>
                    <label class="{{ $t === 'Actual' ? 'on' : '' }}"><input type="radio" name="recall_type" value="Actual" @checked($t === 'Actual')><i class="mdi mdi-alert"></i> Actual recall</label>
                </div>
                <div class="hint" id="rcTypeHint" style="margin-top:6px"></div>
            </div>

            <div class="grid3">
                <div><label class="f">Recall date <span class="req">*</span></label>
                    <input class="in" type="date" name="recall_date" required value="{{ old('recall_date', now()->toDateString()) }}"></div>
                <div><label class="f">Recall start time <span class="req">*</span></label>
                    <input class="in" type="datetime-local" name="started_at" required value="{{ old('started_at', now()->format('Y-m-d\TH:i')) }}"></div>
                <div><label class="f">Coordinator of the recall <span class="req">*</span></label>
                    <input class="in" name="coordinator" required value="{{ old('coordinator', $userName) }}"></div>

                <div class="span2"><label class="f">Reason for the recall <span class="req">*</span></label>
                    <input class="in" name="reason" id="fReason" list="rcReasons" required value="{{ old('reason') }}" placeholder="Choose or type…">
                    <datalist id="rcReasons">@foreach ($reasons as $r)<option value="{{ $r }}">@endforeach</datalist></div>
                <div><label class="f">Number of people affected</label>
                    <input class="in" name="people_affected" data-mock="0" value="{{ old('people_affected') }}"></div>

                <div class="span3"><label class="f">Finished product affected</label>
                    <textarea class="in" name="finished_product_affected" id="fFinished" rows="2">{{ old('finished_product_affected') }}</textarea></div>

                <div><label class="f">Common symptoms of victims</label>
                    <input class="in" name="symptoms" data-mock="N/A — mock recall" value="{{ old('symptoms') }}"></div>
                <div><label class="f">Did you inform the government body?</label>
                    <input class="in" name="govt_informed" list="rcYesNo" data-mock="Not required — mock recall" value="{{ old('govt_informed') }}"></div>
                <div><label class="f">Is it required to inform media?</label>
                    <input class="in" name="media_required" list="rcYesNo" data-mock="No" value="{{ old('media_required') }}"></div>
                <datalist id="rcYesNo"><option value="No"><option value="Yes"><option value="Not required — mock recall"></datalist>
                <div class="span3"><label class="f">Potential source of contaminant</label>
                    <input class="in" name="contaminant_source" data-mock="N/A — mock recall" value="{{ old('contaminant_source') }}"></div>
            </div>

            <div class="fs">Prefilled from the trace — check and adjust</div>
            <div class="grid2">
                <div><label class="f">Ingredients</label>
                    <textarea class="in" name="ingredients" id="fIngredients" rows="3">{{ old('ingredients') }}</textarea></div>
                <div><label class="f">Packing details (weight / size)</label>
                    <textarea class="in" name="packing_details" id="fPacking" rows="3">{{ old('packing_details') }}</textarea></div>
                <div class="span2"><label class="f">(D) Raw material lot disposed or on hold</label>
                    <textarea class="in" name="raw_disposed" id="fDisposed" rows="2" placeholder="e.g. PISTA JUMBO (B261): 10 KG put on hold">{{ old('raw_disposed') }}</textarea>
                    <div class="hint">Prefilled with raw material still in store. Change it to what was actually put on hold or disposed.</div></div>
            </div>

            <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:22px">
                <a class="btn-q ghost" href="{{ route('qc.recall.index') }}">Cancel</a>
                <button class="btn-q danger" type="submit" id="rcSubmit" disabled><i class="mdi mdi-play"></i> Start recall</button>
            </div>
        </form>

    </div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
(function () {
    const PREVIEW_URL = @json(route('qc.recall.preview'));
    const SEARCH_URL  = @json(route('qc.batch-search'));
    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;' }[c]));
    const fmt = n => Number(n || 0).toLocaleString(undefined, { maximumFractionDigits: 3 });
    const $ = id => document.getElementById(id);
    const form = $('rcForm'), out = $('rcFindOut'), card = $('rcPreviewCard'), prev = $('rcPreview');
    const hadOld = @json((bool) old('batch'));

    // ── type: mock / actual ──
    const hints = {
        Mock: 'A planned exercise to prove every unit can be traced. Customers are contacted to confirm quantities — nothing is physically returned.',
        Actual: 'A real recall. Record what each customer actually returns. Inform the authority if required.',
    };
    function syncType() {
        const t = form.querySelector('input[name=recall_type]:checked').value;
        $('rcType').querySelectorAll('label').forEach(l => l.classList.toggle('on', l.querySelector('input').checked));
        $('rcTypeHint').textContent = hints[t];
        form.querySelectorAll('[data-mock]').forEach(i => {
            if (t === 'Mock' && !i.value) i.value = i.dataset.mock;
            if (t === 'Actual' && i.value === i.dataset.mock) i.value = '';
        });
        const r = $('fReason');
        if (t === 'Mock' && !r.value) r.value = 'Mock recall exercise';
        if (t === 'Actual' && r.value === 'Mock recall exercise') r.value = '';
    }
    $('rcType').addEventListener('change', syncType);
    syncType();

    // ── batch autocomplete ──
    let tm;
    $('rcBatch').addEventListener('input', () => {
        clearTimeout(tm);
        const q = $('rcBatch').value.trim();
        if (q.length < 2) return;
        tm = setTimeout(() => fetch(SEARCH_URL + '?q=' + encodeURIComponent(q), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(r => r.json()).then(l => $('rcSuggest').innerHTML = l.map(b => `<option value="${esc(b)}">`).join('')).catch(() => {}), 250);
    });

    $('rcFind').addEventListener('submit', e => { e.preventDefault(); preview($('rcBatch').value.trim(), 0); });
    out.addEventListener('click', e => { const c = e.target.closest('[data-cand]'); if (c) preview(c.dataset.batch, c.dataset.cand); });

    function lock(on) {
        form.classList.toggle('locked', on);
        $('rcSubmit').disabled = on;
        $('step3').classList.toggle('off', on);
    }

    function preview(batch, productId) {
        if (!batch) return;
        lock(true); card.style.display = 'none';
        out.innerHTML = '<div style="text-align:center;padding:24px" class="muted"><div class="spin"></div>Tracing the batch…</div>';
        const p = new URLSearchParams({ batch }); if (productId) p.set('product_id', productId);
        fetch(PREVIEW_URL + '?' + p, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(d => {
                if (d.status === 'choose') {
                    out.innerHTML = `<div class="alert-q warn" style="margin:14px 0 0"><i class="mdi mdi-information-outline"></i><div>Batch <span class="batch">${esc(d.batch)}</span> is used by ${d.candidates.length} products. Which one is being recalled?</div></div>
                        <div class="cand-grid">${d.candidates.map(c => `<button type="button" class="cand" data-cand="${c.product_id}" data-batch="${esc(d.batch)}">
                            <b>${esc(c.product_name)}</b>${c.product_type ? `<span class="tag">${esc(c.product_type)}</span>` : ''}
                            <div class="hint">${esc(c.sources.join(' · '))}</div></button>`).join('')}</div>`;
                    return;
                }
                if (d.status !== 'ok') { out.innerHTML = `<div class="alert-q bad" style="margin:14px 0 0"><i class="mdi mdi-alert-circle-outline"></i><div>${esc(d.message || 'Could not trace this batch.')}</div></div>`; return; }
                out.innerHTML = '';
                render(d);
            })
            .catch(err => out.innerHTML = `<div class="alert-q bad" style="margin:14px 0 0"><i class="mdi mdi-alert-circle-outline"></i><div>${esc(err.message)}</div></div>`);
    }

    function render(d) {
        const s = d.subject;
        const inStore = d.lots.reduce((a, l) => a + (l.in_store > 0 ? 1 : 0), 0);
        prev.innerHTML = `
            ${d.open_recall ? `<div class="alert-q warn"><i class="mdi mdi-alert-outline"></i><div>Recall <a class="lnk" href="${esc(d.open_recall.url)}">${esc(d.open_recall.no)}</a> is already open for this batch. You can still start another one.</div></div>` : ''}
            <div class="subject">
                <div class="ic" style="background:${s.is_raw ? 'var(--cy-bg);color:var(--cy)' : 'var(--vio-bg);color:var(--vio)'}"><i class="mdi ${s.is_raw ? 'mdi-truck-delivery-outline' : 'mdi-package-variant-closed'}"></i></div>
                <div><div style="font-weight:700;font-size:16px">${esc(s.product)} <span class="batch">${esc(s.batch)}</span></div>
                    <div class="hint">${s.is_raw ? 'Raw material batch — every lot made from it is included' : 'Produced batch'}${s.type ? ' · ' + esc(s.type) : ''}</div></div>
            </div>
            <div class="stat-row">
                <div class="stat"><div class="lbl">Affected lots</div><div class="val">${d.lots.length}</div></div>
                <div class="stat"><div class="lbl">Customers</div><div class="val">${d.customers}</div></div>
                <div class="stat"><div class="lbl">Deliveries to follow up</div><div class="val">${d.lines}</div></div>
                <div class="stat"><div class="lbl">Lots still in store</div><div class="val">${inStore}</div></div>
                <div class="stat"><div class="lbl">Raw materials</div><div class="val">${d.raw.length}</div></div>
            </div>
            <div style="font-weight:700;margin-bottom:8px">Affected lots</div>
            <div class="tbl-wrap" style="margin-bottom:18px"><table class="t">
                <thead><tr><th>Product</th><th>Lot</th><th>Produced on</th><th>Expiry</th><th class="num">Produced / received</th><th class="num">Distributed</th><th class="num">In store</th></tr></thead>
                <tbody>${d.lots.map(l => `<tr><td>${esc(l.product)} ${l.subject ? '<span class="tag">selected batch</span>' : ''}</td><td><span class="batch">${esc(l.batch)}</span></td>
                    <td class="nw">${esc(l.production_dates.join(', ') || '—')}</td><td class="nw">${esc(l.expiry || '—')}</td>
                    <td class="num">${fmt(l.produced)} ${esc(l.unit)}</td><td class="num">${fmt(l.distributed)} ${esc(l.unit)}</td><td class="num">${fmt(l.in_store)} ${esc(l.unit)}</td></tr>`).join('')}</tbody>
            </table></div>
            <div style="font-weight:700;margin-bottom:8px">Raw materials behind them</div>
            ${d.raw.length ? `<div class="tbl-wrap"><table class="t">
                <thead><tr><th>Material</th><th>Batch</th><th>Supplier</th><th>Received</th><th>QC</th><th class="num">Still in store</th></tr></thead>
                <tbody>${d.raw.map(m => `<tr><td>${esc(m.name)} ${m.subject ? '<span class="tag">selected batch</span>' : ''}</td><td>${m.batch ? `<span class="batch">${esc(m.batch)}</span>` : '<span class="muted">no batch</span>'}</td>
                    <td>${esc(m.supplier || '—')}</td><td class="nw">${esc(m.received_date || '—')}</td>
                    <td>${m.qc_status ? `<span class="pill p-${esc(m.qc_status)}">${esc(m.qc_status)}</span>` : '<span class="muted">—</span>'}</td>
                    <td class="num">${m.batch ? fmt(m.remaining) + ' ' + esc(m.unit) : '—'}</td></tr>`).join('')}</tbody></table></div>`
              : '<div class="muted">No raw materials recorded for these lots.</div>'}`;
        card.style.display = '';

        $('fProduct').value = d.product_id; $('fBatch').value = d.batch;
        if (!hadOld || !$('fFinished').value) {
            $('fFinished').value = d.prefill.finished_product_affected || '';
            $('fIngredients').value = d.prefill.ingredients || '';
            $('fPacking').value = d.prefill.packing_details || '';
            $('fDisposed').value = d.prefill.raw_disposed || '';
        }
        lock(false);
        card.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    form.addEventListener('submit', e => {
        if (!$('fProduct').value) { e.preventDefault(); return; }
        $('rcSubmit').disabled = true; $('rcSubmit').innerHTML = '<i class="mdi mdi-loading mdi-spin"></i> Starting…';
    });

    const startBatch = $('rcBatch').value.trim();
    if (startBatch) preview(startBatch, $('fProduct').value || 0);
})();
</script>
@endsection
