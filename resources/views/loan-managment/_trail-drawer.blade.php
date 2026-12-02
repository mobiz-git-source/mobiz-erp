{{-- Document trail drawer for loan installments (2026-11-07): shared by the installments page and the loan view.
     Any element with data-trail="{emi id}" opens it. --}}
<style>
    .ref-link { border:none; background:none; padding:0; color:#4f46c7; font-weight:700; cursor:pointer; text-decoration:underline dotted; }
    .ref-link:hover { color:#3730a3; text-decoration:underline; }
    /* document trail drawer */
    .tr-overlay { position:fixed; inset:0; background:rgba(30,27,58,.45); opacity:0; pointer-events:none; transition:opacity .2s; z-index:2000; }
    .tr-overlay.open { opacity:1; pointer-events:auto; }
    .tr-drawer { position:fixed; top:0; right:0; height:100%; width:min(520px,100%); background:#fff; box-shadow:none; transform:translateX(100%); visibility:hidden; transition:transform .25s; z-index:2001; display:flex; flex-direction:column; color:#1e1b3a; }
    .tr-drawer.open { transform:translateX(0); visibility:visible; box-shadow:-12px 0 40px rgba(30,27,58,.18); }
    .tr-head { display:flex; justify-content:space-between; align-items:flex-start; padding:1.1rem 1.3rem; border-bottom:1px solid #e7e5f0; }
    .tr-head h5 { margin:0; font-weight:800; font-size:1.1rem; }
    .tr-head small { color:#7c7a92; }
    .tr-close { border:none; background:#f0eefb; color:#4f46c7; width:34px; height:34px; border-radius:10px; font-size:1.2rem; cursor:pointer; }
    .tr-body { flex:1; overflow:auto; padding:1.1rem 1.3rem 2rem; }
    .tr-step { position:relative; padding:0 0 1.2rem 2rem; border-left:2px solid #e4e0f7; margin-left:.6rem; }
    .tr-step:last-child { border-left-color:transparent; padding-bottom:0; }
    .tr-dot { position:absolute; left:-.62rem; top:0; width:1.1rem; height:1.1rem; border-radius:50%; background:#4f46c7; border:3px solid #fff; box-shadow:0 0 0 2px #e4e0f7; }
    .tr-dot.green { background:#0d9367; } .tr-dot.amber { background:#c27a0a; } .tr-dot.grey { background:#9ca3af; }
    .tr-title { font-size:.72rem; text-transform:uppercase; letter-spacing:.05em; color:#7c7a92; font-weight:700; }
    .tr-main { font-weight:800; font-size:1rem; }
    .tr-meta { font-size:.82rem; color:#5b5873; margin-top:.15rem; }
    .tr-open { display:inline-block; margin-top:.45rem; padding:.3rem .8rem; border-radius:9px; background:#4f46c7; color:#fff !important; font-weight:700; font-size:.8rem; text-decoration:none; }
    .tr-table { width:100%; font-size:.8rem; margin-top:.5rem; border-collapse:collapse; }
    .tr-table th { text-align:left; color:#7c7a92; font-size:var(--mz-th-size); text-transform:uppercase; padding:.3rem .4rem; border-bottom:1px solid #e7e5f0; }
    .tr-table td { padding:.35rem .4rem; border-bottom:1px solid #f0eefb; }
    .tr-table .n { text-align:right; font-variant-numeric:tabular-nums; }
    .tr-warn { background:#fff4e0; color:#8a5a06; border-radius:10px; padding:.55rem .8rem; font-size:.82rem; font-weight:600; margin-top:.5rem; }
</style>

<div class="tr-overlay" id="trOverlay"></div>
<aside class="tr-drawer" id="trDrawer" aria-hidden="true" role="dialog">
    <div class="tr-head">
        <div><h5 id="trTitle">Document trail</h5><small id="trSub"></small></div>
        <button type="button" class="tr-close" id="trClose" aria-label="Close">&times;</button>
    </div>
    <div class="tr-body" id="trBody"></div>
</aside>

<script>
(function () {
    const DEC = {{ (int) ($currencyDecimals ?? 2) }};
    const URL_BASE = "{{ url('loan/installment-trail') }}";
    const nf = new Intl.NumberFormat(undefined, { minimumFractionDigits: DEC, maximumFractionDigits: DEC });
    const drawer = document.getElementById('trDrawer'), overlay = document.getElementById('trOverlay'), body = document.getElementById('trBody');
    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const fmtDate = d => { if (!d) return '-'; const x = new Date(d); return isNaN(x) ? esc(d) : x.toLocaleDateString(undefined, { day: '2-digit', month: 'short', year: 'numeric' }); };
    const label = s => s === 'Adjusted' ? 'Early Settled' : (s === 'Deferred' ? 'Skipped' : s);

    function close() { drawer.classList.remove('open'); overlay.classList.remove('open'); drawer.setAttribute('aria-hidden', 'true'); }
    function step(color, title, main, meta, extra) {
        return '<div class="tr-step"><span class="tr-dot ' + color + '"></span><div class="tr-title">' + title + '</div><div class="tr-main">' + main + '</div>' +
               (meta ? '<div class="tr-meta">' + meta + '</div>' : '') + (extra || '') + '</div>';
    }

    function render(d) {
        const e = d.emi;
        document.getElementById('trTitle').textContent = 'EMI ' + e.no + ' · ' + d.loan;
        document.getElementById('trSub').textContent = (e.reference_no || 'No document') + ' · ' + label(e.status);
        let h = '';
        h += step('', 'Installment', 'EMI ' + e.no + ' &middot; ' + nf.format(e.amount), 'Due ' + fmtDate(e.due_date) + ' &middot; ' + esc(label(e.status)) + (e.paid_date ? ' on ' + fmtDate(e.paid_date) : ''));
        if (d.deductions.length) {
            h += step('amber', 'Payroll deduction', d.deductions.map(x => '#' + x.id + ' &middot; ' + esc(x.status)).join('<br>'),
                      d.deductions.map(x => esc(x.narration || '')).join('<br>'));
        }
        if (d.document) {
            const x = d.document;
            let extra = '';
            if (d.line) {
                extra += '<div class="tr-meta">' + esc(d.line.label || 'Salary line') + ': <strong>' + nf.format(d.line.amount) + '</strong>' + (d.line.linked ? ' (linked to the deduction)' : (d.line.label ? ' <em>(not linked by source id)</em>' : ' <em>(matched by amount - older payroll, no source id)</em>')) + '</div>';
            } else if (x.kind === 'Payroll' || x.kind === 'Leased calculation') {
                extra += '<div class="tr-warn">No salary line for this employee was found in ' + esc(x.number) + '. Check this installment.</div>';
            }
            extra += '<a class="tr-open" href="' + esc(x.url) + '" target="_blank" rel="noopener">' + (x.url2 ? 'Print ' : 'Open ') + esc(x.kind.toLowerCase()) + ' ' + esc(x.number) + ' &rarr;</a>';
            if (x.url2) { extra += ' <a class="tr-open" style="background:#f0eefb;color:#4f46c7 !important" href="' + esc(x.url2) + '" target="_blank" rel="noopener">View</a>'; }
            h += step('green', x.kind, esc(x.number) + ' &middot; ' + esc(x.status), esc(x.subtitle) + ' &middot; ' + fmtDate(x.date) + ' &middot; ' + nf.format(x.amount), extra);
        } else if (e.reference_no) {
            h += step('grey', 'Document', esc(e.reference_no), 'No matching document was found for this reference.');
        }
        if (d.ledger.length) {
            let t = '<table class="tr-table"><thead><tr><th>Date</th><th>Account</th><th class="n">Dr</th><th class="n">Cr</th></tr></thead><tbody>';
            d.ledger.forEach(r => { t += '<tr><td>' + fmtDate(r.date) + '</td><td>' + esc(r.account) + '</td><td class="n">' + (r.dr ? nf.format(r.dr) : '') + '</td><td class="n">' + (r.cr ? nf.format(r.cr) : '') + '</td></tr>'; });
            h += step('', 'Accounts', d.ledger.length + ' ledger line(s)', null, t + '</tbody></table>');
        }
        if (e.remarks) { h += step('grey', 'Remarks', esc(e.remarks)); }
        body.innerHTML = h;
    }

    function open(id) {
        document.getElementById('trTitle').textContent = 'Loading...'; document.getElementById('trSub').textContent = '';
        body.innerHTML = '<p class="text-muted">Loading...</p>';
        drawer.classList.add('open'); overlay.classList.add('open'); drawer.setAttribute('aria-hidden', 'false');
        fetch(URL_BASE + '/' + id, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
            .then(r => r.ok ? r.json() : Promise.reject(new Error('Request failed (' + r.status + ')')))
            .then(render)
            .catch(err => { document.getElementById('trTitle').textContent = 'Could not load'; body.innerHTML = '<div class="tr-warn">' + esc(err.message) + '</div>'; });
    }

    document.addEventListener('click', ev => { const b = ev.target.closest('[data-trail]'); if (b) { open(b.dataset.trail); } });
    document.getElementById('trClose').addEventListener('click', close);
    overlay.addEventListener('click', close);
    document.addEventListener('keydown', ev => { if (ev.key === 'Escape') { close(); } });
})();
</script>
