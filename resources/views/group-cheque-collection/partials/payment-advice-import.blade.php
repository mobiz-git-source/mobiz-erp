{{--
    Payment Advice import (2026-10-12) — customer groups (Nesto etc.)

    The file is chosen in the existing Upload modal (#pa-file / #pa-match in
    new.blade.php). This partial is the results panel + script, included inside
    #invoiceConfirmation just above the invoice table, for Group receipts only.

    Flow: Upload -> Payment Advice (Excel) -> Match Payment Advice ->
    CustomerGroupController::payment_advice_match returns the match -> this
    script types each allocation into the row's visible Collected Amount box and
    fires the page's own 'change' handler, so syncCollectedAmount() writes the
    signed hidden collected_amount[id] and calculateAmounts() updates
    Allocated / Balance exactly as if typed by hand.

    Rebates are GROUP-wise: the total of all RBT lines in the advice must equal
    the group rebate voucher balance (the page's read-only Rebate Amount).
    Balance = Amount - (Allocated - Rebate) - RoundOff must end at 0.
    Nothing is saved until the user presses Submit.
--}}
<div class="card mb-3 border" id="pa-card" style="{{ old('payment_advice_no') ? '' : 'display:none' }}">
    <div class="card-header d-flex flex-wrap align-items-center" style="gap:.5rem">
        <strong class="me-auto"><i class="mdi mdi-file-excel-outline"></i> Payment Advice <span id="pa-title-no">{{ old('payment_advice_no') }}</span></strong>
        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#uploadModal">
            <i class="mdi mdi-upload"></i> Match another file
        </button>
        <button type="button" id="pa-clear" class="btn btn-sm btn-outline-secondary">Clear</button>
    </div>
    <div class="card-body" id="pa-body" style="display:none">
        <div id="pa-alerts"></div>
        <div class="pa-stats" id="pa-stats"></div>

        <h6 class="mt-3 mb-2">By customer (company code)</h6>
        <div class="table-responsive" style="max-height:260px;overflow:auto">
            <table class="table table-sm table-bordered mb-0" id="pa-customers">
                <thead><tr>
                    <th>Code</th><th>Customer</th><th class="text-end">Lines</th>
                    <th class="text-end">Advice (excl. rebate)</th><th class="text-end">Allocated</th>
                    <th class="text-end">Difference</th><th>Status</th>
                </tr></thead>
                <tbody></tbody>
            </table>
        </div>

        <div class="d-flex align-items-center mt-3 mb-2" style="gap:.5rem">
            <h6 class="mb-0 me-auto">Advice lines</h6>
            <div class="btn-group btn-group-sm" id="pa-filter">
                <button type="button" class="btn btn-outline-secondary active" data-f="all">All</button>
                <button type="button" class="btn btn-outline-danger" data-f="error">Exceptions</button>
                <button type="button" class="btn btn-outline-warning" data-f="warning">Check</button>
                <button type="button" class="btn btn-outline-info" data-f="rebate">Rebates</button>
            </div>
        </div>
        <div class="table-responsive" style="max-height:420px;overflow:auto">
            <table class="table table-sm table-bordered mb-0" id="pa-lines">
                <thead><tr>
                    <th>Row</th><th>Code</th><th>Type</th><th>Document / Reference</th>
                    <th class="text-end">Advice net</th><th>Matched to</th>
                    <th class="text-end">Open</th><th class="text-end">Allocated</th>
                    <th>Status</th><th>Notes</th>
                </tr></thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    {{-- Survives a rejected submit (withInput): keep the advice link so the
         server-side advice checks still run on the corrected resubmit. --}}
    @if(old('payment_advice_no'))
        <input type="hidden" name="payment_advice_no" id="pa-advice-no" value="{{ old('payment_advice_no') }}">
        <div class="card-body py-2" id="pa-restored">
            <small class="text-muted">Allocations restored from Payment Advice <b>{{ old('payment_advice_no') }}</b>. Match the file again to see the highlights.</small>
        </div>
    @endif
</div>

<style>
    #pa-card .card-header{background:#f8fafc}
    #pa-card .pa-stats{display:flex;flex-wrap:wrap;gap:.5rem}
    #pa-card .pa-stat{border:1px solid #e2e8f0;border-radius:8px;padding:.45rem .8rem;min-width:140px;background:#fff}
    #pa-card .pa-stat small{display:block;color:#64748b;font-size:.7rem;text-transform:uppercase;letter-spacing:.04em}
    #pa-card .pa-stat b{font-variant-numeric:tabular-nums}
    #pa-card .pa-stat.pa-bad{border-color:#dc3545;background:#fff5f5}
    #pa-card .pa-stat.pa-good{border-color:#198754;background:#f3fbf6}
    #pa-card td,#pa-card th{font-size:.78rem;vertical-align:top}
    #pa-card thead th{position:sticky;top:0;background:#f8fafc;z-index:1}
    #pa-card .pa-num{text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}
    .pa-badge{display:inline-block;padding:.1rem .45rem;border-radius:1rem;font-size:.66rem;font-weight:700;color:#fff;white-space:nowrap}
    .pa-b-ok{background:#198754}.pa-b-warning{background:#c98a00}.pa-b-deduction{background:#6f42c1}.pa-b-rebate{background:#0a8fb0}.pa-b-error{background:#dc3545}
    tr.pa-row-ok>td{background:#e9f7ef!important}
    tr.pa-row-warning>td{background:#fff6dd!important}
    tr.pa-row-error>td{background:#fde7e9!important}
    tr.pa-row-deduction>td{background:#f1ebfa!important}
    tr.pa-row-rebate>td{background:#e6f6fa!important}
    /* Reason notes go in their own full-width row under the invoice row, so they
       never widen the Collected Amount column (which pushed the table off the page). */
    tr.pa-note-row>td{padding:.15rem 1rem .5rem!important;border-top:0!important;font-size:.72rem;line-height:1.3;
        color:#7a5a00;white-space:normal;word-break:break-word;text-align:left}
    tr.pa-note-row.pa-note-error>td{color:#b02a37}
    tr[data-invoice-row].pa-has-note>td{border-bottom:0}
</style>

<script>
(function () {
    const MATCH_URL = @json(route('payment-collection-new.match-advice'));
    const CSRF      = @json(csrf_token());
    const GROUP_ID  = @json($groupId);
    const q  = (s, r = document) => r.querySelector(s);
    const qa = (s, r = document) => Array.from(r.querySelectorAll(s));
    let dec = {{ (int) ($currencyDecimals ?? 2) }};

    const fmt = v => (v === null || v === undefined || v === '') ? '' :
        Number(v).toLocaleString(undefined, {minimumFractionDigits: dec, maximumFractionDigits: dec});
    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const LABEL = {ok: 'OK', warning: 'Check', deduction: 'Deduction', rebate: 'Rebate', error: 'Exception'};
    const badge = s => `<span class="pa-badge pa-b-${s}">${LABEL[s] || s}</span>`;
    const rowFor = id => q(`#invoiceConfirmation tr[data-invoice-row="${id}"]`);
    const units = v => Math.round((parseFloat(v) || 0) * Math.pow(10, dec));

    // Type a magnitude into the row's visible box and let the page's own
    // handler (syncCollectedAmount + calculateAmounts) do the rest.
    function typeInto(tr, magnitude) {
        const vis = tr.querySelector('.collected-amount-input');
        if (!vis) return false;
        window.jQuery(vis).val(magnitude === 0 ? '0' : magnitude.toFixed(dec)).trigger('change');
        return true;
    }
    const recalc = () => window.jQuery('#round_off').trigger('change'); // runs calculateAmounts()

    function clearMarks() {
        qa('#invoiceConfirmation tr[data-invoice-row]').forEach(tr =>
            tr.classList.remove('pa-row-ok', 'pa-row-warning', 'pa-row-error', 'pa-row-deduction', 'pa-row-rebate'));
        qa('#invoiceConfirmation tr.pa-note-row').forEach(n => n.remove());
        qa('#invoiceConfirmation tr.pa-has-note').forEach(tr => tr.classList.remove('pa-has-note'));
    }
    function clearAllocations() {
        clearMarks();
        qa('#invoiceConfirmation tr[data-invoice-row]').forEach(tr => {
            const hidden = tr.querySelector('.collected-amount');
            if (hidden && parseFloat(hidden.value || 0) !== 0) typeInto(tr, 0);
        });
        q('#pa-advice-no')?.remove();
        q('#pa-restored')?.remove();
    }

    // Insert (or extend) a full-width note row directly under the invoice row.
    function addNote(tr, text, status) {
        let row = tr.nextElementSibling;
        if (!row || !row.classList.contains('pa-note-row')) {
            row = document.createElement('tr');
            const td = document.createElement('td');
            td.colSpan = tr.children.length;
            row.appendChild(td);
            tr.after(row);
            tr.classList.add('pa-has-note');
        }
        row.className = 'pa-note-row pa-row-' + status + (status === 'error' ? ' pa-note-error' : '');
        const line = document.createElement('div');
        line.textContent = text;
        row.firstElementChild.appendChild(line);
    }

    function apply(res) {
        clearAllocations();
        const missing = [], clamped = [];

        // 1. allocations
        Object.entries(res.allocations).forEach(([id, amt]) => {
            const tr = rowFor(id);
            if (!tr) { missing.push(id); return; }
            typeInto(tr, Math.abs(Number(amt)));
            // the page clamps to the row's balance and applies the row's Dr/Cr
            // direction — confirm the signed result is what the server matched
            if (units(tr.querySelector('.collected-amount').value) !== units(amt)) clamped.push(id);
        });

        // 2. highlight rows + reasons under the Collected Amount box
        res.lines.forEach(l => {
            const tr = l.invoice_outstanding_id && rowFor(l.invoice_outstanding_id);
            if (!tr) return;
            tr.classList.add('pa-row-' + l.status);
            if (l.messages.length) addNote(tr, `Advice row ${l.row}: ` + l.messages.join(' '), l.status);
        });
        clamped.forEach(id => {
            const tr = rowFor(id);
            tr.classList.remove('pa-row-ok', 'pa-row-warning');
            tr.classList.add('pa-row-error');
            addNote(tr, 'The page could not take the matched amount (balance or Dr/Cr changed). Check this row.', 'error');
        });

        // 3. header fields (Rebate Amount is the page's own read-only group rebate — untouched)
        window.jQuery('#amount').val(Number(res.summary.advice_total).toFixed(dec)).trigger('change');
        if (res.advice_no) {
            const ref = q('#bank_reference');
            if (ref && !ref.value) ref.value = res.advice_no;
            const nar = q('#invoiceConfirmation [name="narration"]');
            const tag = 'Payment Advice ' + res.advice_no;
            if (nar && !nar.value.includes(tag)) nar.value = (tag + ' ' + nar.value).trim();
            const h = document.createElement('input');
            h.type = 'hidden'; h.name = 'payment_advice_no'; h.id = 'pa-advice-no'; h.value = res.advice_no;
            q('#invoiceConfirmation').appendChild(h);
        }
        recalc();

        // the page's Rebate Amount must be the same voucher balance the server checked
        const pageRebate = q('#rebet_amount') ? q('#rebet_amount').value : 0;
        const serverRebate = res.rebate_voucher ? res.rebate_voucher.balance : 0;
        const rebateStale = units(pageRebate) !== units(serverRebate);
        return {missing, clamped, rebateStale, pageRebate};
    }

    function render(res, info) {
        const s = res.summary, alerts = [];
        const pageBalance = q('#balance_amount') ? q('#balance_amount').value : null;

        if (res.previous_receipt) {
            alerts.push(`<div class="alert alert-danger py-2 mb-2">Payment advice <b>${esc(res.advice_no)}</b> was already receipted as <b>${esc(res.previous_receipt)}</b>. Saving again will be blocked.</div>`);
        }
        if (!s.rebate_ok) {
            alerts.push(`<div class="alert alert-danger py-2 mb-2"><b>Group rebate mismatch.</b> ${esc(s.rebate_message)}</div>`);
        }
        if (info.rebateStale) {
            alerts.push(`<div class="alert alert-danger py-2 mb-2">Rebate Amount on this page (${fmt(info.pageRebate)}) differs from the group's current rebate balance (${fmt(res.rebate_voucher ? res.rebate_voucher.balance : 0)}). Reload the group and match again.</div>`);
        }
        const exceptions = s.error + info.clamped.length + (s.rebate_ok ? 0 : 1);
        if (exceptions > 0 || !s.balanced || info.rebateStale) {
            alerts.push(`<div class="alert alert-danger py-2 mb-2"><b>${exceptions}</b> exception(s). Balance Amount is <b>${esc(pageBalance)}</b>. Exceptions are not allocated: resolve them (or allocate manually) until Balance Amount is 0 before submitting.</div>`);
        } else {
            alerts.push(`<div class="alert alert-success py-2 mb-2">Every customer and the group rebate match the advice; Balance Amount is 0. Review the amber lines, select the Mode and submit.</div>`);
        }
        if (info.missing.length) {
            alerts.push(`<div class="alert alert-warning py-2 mb-2">${info.missing.length} matched invoice(s) are not in the table below (an invoice filter is applied), so they were not filled. Remove the filter, reload the group and match again.</div>`);
        }
        q('#pa-alerts').innerHTML = alerts.join('');

        const stat = (k, v, cls = '') => `<div class="pa-stat ${cls}"><small>${k}</small><b>${v}</b></div>`;
        q('#pa-stats').innerHTML =
            stat('Advice total (paid)', fmt(s.advice_total)) +
            stat('Allocated to invoices', fmt(s.allocated_total)) +
            stat('Advice rebates (RBT)', fmt(s.rebate_total)) +
            stat('Group rebate', s.rebate_voucher === null ? 'none' : fmt(s.rebate_voucher), s.rebate_ok ? 'pa-good' : 'pa-bad') +
            stat('Difference', fmt(s.difference), s.balanced ? 'pa-good' : 'pa-bad') +
            stat('Lines', `${s.lines} &nbsp;${badge('ok')} ${s.ok} ${badge('warning')} ${s.warning} ${badge('rebate')} ${s.rebate} ${badge('error')} ${s.error}${s.deduction ? ' ' + badge('deduction') + ' ' + s.deduction : ''}`);

        q('#pa-customers tbody').innerHTML = res.customers.map(c => `
            <tr class="pa-row-${c.status}">
                <td>${esc(c.company_code)}</td>
                <td>${esc(c.customer_name || '— not found in group —')}</td>
                <td class="pa-num">${c.lines}</td>
                <td class="pa-num">${fmt(c.advice_total)}</td>
                <td class="pa-num">${fmt(c.allocated)}</td>
                <td class="pa-num">${fmt(c.difference)}</td>
                <td>${badge(c.status)}</td>
            </tr>`).join('') + `
            <tr class="pa-row-${s.rebate_ok ? 'rebate' : 'error'}" style="font-weight:600">
                <td>All</td><td>Group rebate (RBT lines vs Rebate Amount)</td>
                <td class="pa-num">${s.rebate}</td>
                <td class="pa-num">${fmt(-s.rebate_total)}</td>
                <td class="pa-num">${s.rebate_voucher === null ? '' : fmt(-s.rebate_voucher)}</td>
                <td class="pa-num">${fmt(-s.rebate_difference)}</td>
                <td>${badge(s.rebate_ok ? 'ok' : 'error')}</td>
            </tr>`;

        q('#pa-lines tbody').innerHTML = res.lines.map(l => `
            <tr class="pa-row-${l.status}" data-status="${l.status}">
                <td>${l.row}</td>
                <td>${esc(l.company_code)}</td>
                <td>${esc(l.trans_type)}</td>
                <td>${esc(l.document_no)}<br><small class="text-muted">${esc(l.reference)}${l.description && l.description !== l.reference ? ' · ' + esc(l.description) : ''}</small></td>
                <td class="pa-num">${fmt(l.net_amount)}${Number(l.deduction) ? `<br><small class="text-muted">deduct ${fmt(l.deduction)}</small>` : ''}</td>
                <td>${esc(l.invoice_no || '')}</td>
                <td class="pa-num">${fmt(l.invoice_remaining)}</td>
                <td class="pa-num">${Number(l.allocate) ? fmt(l.allocate) : ''}</td>
                <td>${badge(l.status)}</td>
                <td>${l.messages.map(esc).join('<br>')}</td>
            </tr>`).join('');
        filterLines(s.error ? 'error' : (!s.rebate_ok ? 'rebate' : 'all'));
        q('#pa-title-no').textContent = res.advice_no || '';
        q('#pa-card').style.display = '';
        q('#pa-body').style.display = '';
        q('#pa-card').scrollIntoView({behavior: 'smooth', block: 'start'});
    }

    function filterLines(f) {
        qa('#pa-filter button').forEach(b => b.classList.toggle('active', b.dataset.f === f));
        qa('#pa-lines tbody tr').forEach(tr => tr.style.display = (f === 'all' || tr.dataset.status === f) ? '' : 'none');
    }
    q('#pa-filter').addEventListener('click', e => { if (e.target.dataset.f) filterLines(e.target.dataset.f); });

    q('#pa-clear').addEventListener('click', () => {
        clearAllocations();
        recalc();
        q('#pa-card').style.display = 'none';
        q('#pa-body').style.display = 'none';
        if (q('#pa-file')) q('#pa-file').value = '';
    });

    const matchBtn = q('#pa-match');   // lives in the Upload modal
    if (!matchBtn) return;
    matchBtn.addEventListener('click', async () => {
        const file = q('#pa-file') && q('#pa-file').files[0];
        if (!file) { alert('Choose the payment advice Excel first.'); return; }
        if (!qa('#invoiceConfirmation tr[data-invoice-row]').length) { alert('No open invoices are loaded for this group.'); return; }

        matchBtn.disabled = true; matchBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Matching…';
        try {
            const fd = new FormData();
            fd.append('_token', CSRF);
            fd.append('group_id', GROUP_ID);
            fd.append('advice_file', file);
            const r = await fetch(MATCH_URL, {method: 'POST', body: fd,
                headers: {'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF, 'X-Requested-With': 'XMLHttpRequest'}});
            const res = await r.json().catch(() => ({error: true, message: 'Unexpected server response (' + r.status + ').'}));
            if (!r.ok || res.error) {
                // keep the modal open so the user can pick another file
                alert(res.message || (res.errors ? Object.values(res.errors).flat().join(' ') : 'Matching failed.'));
                return;
            }
            const modal = window.bootstrap && bootstrap.Modal.getInstance(q('#uploadModal'));
            if (modal) modal.hide();
            dec = res.decimals ?? dec;
            render(res, apply(res));
        } catch (e) {
            alert('Matching failed: ' + e.message);
        } finally {
            matchBtn.disabled = false; matchBtn.textContent = 'Match Payment Advice';
        }
    });
})();
</script>
