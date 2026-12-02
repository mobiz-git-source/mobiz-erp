{{--
  Component batch picker (2026-10-27). Include once in @section('script') of the production
  create / pending edit / confirm pages:  @include('production.partials.batch-picker', ['production' => $production ?? null])
  Under each component's quantity it shows the batches it will use; click to pick lots and
  quantities from the production warehouse. Sent as bom_batches[product_id] = JSON.
  A quantity with no pick yet is pre-filled oldest batch first (FIFO) so the lots are visible.
--}}
@php
    $cbProduction = $production ?? null;
    $cbInit = [];
    if ($cbProduction && \Illuminate\Support\Facades\Schema::hasTable('production_component_batches')) {
        foreach (DB::table('production_component_batches')->where('production_id', $cbProduction->id)->orderBy('id')->get() as $r) {
            $cbInit[(int) $r->product_id][] = ['batch' => $r->batch_code, 'expiry' => $r->expiry, 'qty' => (float) $r->qty];
        }
    }
@endphp
<style>
    .cb-sum { font-size:10.5px; color:#6b7280; margin-top:2px; text-align:right; line-height:1.2; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:100%; }
    .cb-sum a { color:#4b49ac; font-weight:600; cursor:pointer; text-decoration:none; }
    .cb-sum a:hover { text-decoration:underline; }
    .cb-sum .cb-bad { color:#be123c; font-weight:600; }
    .cb-sum .cb-auto { color:#9ca3af; font-style:italic; }
    .cb-ov { position:fixed; inset:0; background:rgba(17,24,39,.45); z-index:2000; display:none; align-items:center; justify-content:center; padding:16px; }
    .cb-ov.on { display:flex; }
    .cb-box { background:#fff; border-radius:12px; width:640px; max-width:100%; max-height:90vh; display:flex; flex-direction:column; box-shadow:0 20px 50px rgba(0,0,0,.25); }
    .cb-box, .cb-box * { box-sizing:border-box; }
    .cb-head { display:block; width:100%; padding:14px 18px; border-bottom:1px solid #eef0f4; }
    .cb-head .cb-title { display:block; margin:0; font-size:15px; font-weight:700; width:auto; float:none; }
    .cb-head .cb-sub { display:block !important; width:auto !important; max-width:none !important; float:none !important; position:static !important;
                       white-space:normal; word-break:normal; font-size:12px; color:#6b7280; margin-top:3px; }
    .cb-body { padding:10px 18px; overflow:auto; }
    .cb-body table { width:100%; font-size:13px; border-collapse:collapse; }
    .cb-body th { font-size:10.5px; text-transform:uppercase; letter-spacing:.04em; color:#6b7280; text-align:left; padding:6px 8px; border-bottom:1px solid #e6e8ef; background:#f8f9fc; }
    .cb-body td { padding:6px 8px; border-bottom:1px solid #f0f1f5; }
    .cb-body .n { text-align:right; font-variant-numeric:tabular-nums; white-space:nowrap; }
    .cb-body input { width:110px; height:30px; border:1px solid #dfe2ea; border-radius:6px; padding:2px 8px; text-align:right; }
    .cb-body input:focus { outline:none; border-color:#4b49ac; box-shadow:0 0 0 3px rgba(75,73,172,.12); }
    .cb-foot { padding:12px 18px; border-top:1px solid #eef0f4; display:flex; align-items:center; gap:8px; }
    .cb-foot { flex-wrap:wrap; }
    .cb-foot .tot { margin-right:auto; font-size:13px; white-space:nowrap; }
    .cb-foot .tot.bad { color:#be123c; font-weight:600; }
    .cb-foot .tot.ok { color:#15803d; font-weight:600; }
    .cb-empty { padding:16px; text-align:center; color:#6b7280; font-size:13px; }
</style>
<div class="cb-ov" id="cbOverlay">
    <div class="cb-box">
        <div class="cb-head" style="display:block !important; width:100% !important; height:auto !important;">
            <p class="cb-title" id="cbTitle" style="display:block !important; width:100% !important; margin:0 !important; font-size:15px; font-weight:700; line-height:1.35 !important; white-space:normal !important;">Batches</p>
            <p id="cbSub" style="display:block !important; width:100% !important; height:auto !important; margin:3px 0 0 !important; padding:0 !important; font-size:12px !important; line-height:1.4 !important; color:#6b7280 !important; white-space:normal !important; word-break:normal !important; overflow:visible !important; position:static !important; float:none !important;"></p>
        </div>
        <div class="cb-body" id="cbBody"></div>
        <div class="cb-foot">
            <span class="tot" id="cbTot" style="white-space:nowrap !important; display:inline-block !important; width:auto !important;"></span>
            <button type="button" class="btn btn-sm btn-light" id="cbFifo">Oldest first</button>
            <button type="button" class="btn btn-sm btn-light" id="cbClear">Clear</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="cbCancel">Cancel</button>
            <button type="button" class="btn btn-sm btn-primary" id="cbDone">Done</button>
        </div>
    </div>
</div>
<script>
(function () {
    var URL = @json(route('production.component-batches'));
    var PRODUCTION_ID = @json(optional($cbProduction)->id);
    var picks = @json((object) $cbInit);      // product_id => [{batch, expiry, qty}]
    var auto  = {};                            // product_id => true when picks are the FIFO suggestion
    var cache = {};                            // "pid|unit" => response
    var $ = window.jQuery;
    if (!$) return;
    // the dialog lives directly under <body>, away from any page / theme container styles
    $(function () { $('#cbOverlay').appendTo(document.body); });

    function n3(v) { return Math.round((parseFloat(v) || 0) * 1000) / 1000; }
    function fmt(v) { return (Math.round(v * 1000) / 1000).toString(); }
    function dmy(d) { if (!d) return ''; var p = String(d).substr(0, 10).split('-'); var m = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec']; return p.length === 3 ? p[2] + '-' + m[+p[1] - 1] + '-' + p[0].substr(2) : d; }
    function esc(t) { return $('<div>').text(t == null ? '' : t).html(); }

    function rowInfo($tr) {
        var pid = $tr.find('[name="bom_product_id[]"]').val();
        var unit = $tr.find('[name="bom_unit[]"]').val();
        var $q = $tr.find('[name="bom_actual_quantity[]"]');
        return { pid: pid ? String(pid) : '', unit: unit ? String(unit) : '', qty: n3($q.val()), $q: $q };
    }
    function params(pid, unit) {
        var p = { product_id: pid, unit_id: unit };
        if (PRODUCTION_ID) p.production_id = PRODUCTION_ID;
        var po = $('[name="production_no"]').val(); if (po) p.production_no = po;
        var la = $('[name="late_adjustment_id"]').val(); if (la) p.late_adjustment_id = la;
        return p;
    }
    function load(pid, unit) {
        var key = pid + '|' + unit;
        if (cache[key]) return $.Deferred().resolve(cache[key]).promise();
        return $.get(URL, params(pid, unit)).then(function (r) { if (r && r.success) cache[key] = r; return r; });
    }
    function fifo(batches, qty) {
        var out = [], left = qty;
        (batches || []).forEach(function (b) {
            if (left <= 0.0005) return;
            var take = n3(Math.min(left, b.qty));
            if (take > 0) { out.push({ batch: b.batch, expiry: b.expiry, qty: take }); left = n3(left - take); }
        });
        return out;
    }
    function sum(list) { return n3((list || []).reduce(function (a, p) { return a + (parseFloat(p.qty) || 0); }, 0)); }

    // hidden input bom_batches[pid] (one per item, kept with the form)
    function syncHidden(pid) {
        var $form = $('[name="bom_actual_quantity[]"]').first().closest('form');
        if (!$form.length) return;
        var $h = $form.find('input.cb-hidden[data-pid="' + pid + '"]');
        if (!$h.length) { $h = $('<input type="hidden" class="cb-hidden">').attr({ 'data-pid': pid, name: 'bom_batches[' + pid + ']' }).appendTo($form); }
        $h.val(JSON.stringify((picks[pid] || []).map(function (p) { return { batch: p.batch, expiry: p.expiry, qty: p.qty, auto: !!auto[pid] }; })));
    }
    function ensureMarker($form) {
        if ($form.length && !$form.find('input[name="bom_batches_present"]').length) {
            $('<input type="hidden" name="bom_batches[__]" value="[]">').appendTo($form);   // tells the server the picker was on the form
            $('<input type="hidden" name="bom_batches_present" value="1">').appendTo($form);
        }
    }

    function render($tr) {
        var r = rowInfo($tr);
        var $sum = $tr.find('.cb-sum');
        if (!$sum.length) { $sum = $('<div class="cb-sum"></div>'); r.$q.after($sum); }
        var set = function (h) { if ($sum.html() !== h) $sum.html(h); };   // touch the DOM only on a change
        if (!r.pid || r.qty <= 0) { set(''); return; }
        var list = picks[r.pid] || [];
        if (!list.length) { set('<a class="cb-open">Select batch</a>'); return; }
        // one short line (keeps the row height); the full list is in the tooltip
        var s = sum(list);
        var full = list.map(function (p) { return (p.batch || 'no batch') + (p.expiry ? ' (' + dmy(p.expiry) + ')' : '') + ' × ' + fmt(p.qty); }).join('\n');
        var label = list.length === 1 ? esc(list[0].batch || 'no batch') + ' × ' + fmt(list[0].qty) : list.length + ' batches';
        var bad = Math.abs(s - r.qty) > 0.0005 ? ' <span class="cb-bad">' + fmt(s) + '/' + fmt(r.qty) + '</span>' : '';
        set('<a class="cb-open" title="' + esc(full + (auto[r.pid] ? '\n(oldest first — click to change)' : '')).replace(/"/g, '&quot;') + '">' + label + '</a>' + bad + (auto[r.pid] && !bad ? ' <span class="cb-auto">FIFO</span>' : ''));
    }

    // fill FIFO when an item has a qty but no picks, or its picks no longer match an auto-filled qty
    function autoFill($tr) {
        var r = rowInfo($tr);
        if (!r.pid || r.qty <= 0) { render($tr); return; }
        var list = picks[r.pid] || [];
        if (list.length && !(auto[r.pid] && Math.abs(sum(list) - r.qty) > 0.0005)) { render($tr); return; }
        load(r.pid, r.unit).then(function (res) {
            if (!res || !res.success) { render($tr); return; }
            var cur = rowInfo($tr);
            if (cur.pid !== r.pid) return;
            picks[r.pid] = fifo(res.batches, cur.qty);
            auto[r.pid] = true;
            syncHidden(r.pid);
            render($tr);
        });
    }

    function scan() {
        $('[name="bom_actual_quantity[]"]').each(function () {
            var $tr = $(this).closest('tr');
            if (!$tr.data('cbBound')) { $tr.data('cbBound', 1); ensureMarker($(this).closest('form')); }
            autoFill($tr);
        });
        Object.keys(picks).forEach(syncHidden);
    }

    // ── picker dialog ──
    var cur = null;
    function openPicker($tr) {
        var r = rowInfo($tr);
        if (!r.pid) return;
        cur = { $tr: $tr, pid: r.pid, qty: r.qty, list: JSON.parse(JSON.stringify(picks[r.pid] || [])) };
        var name = $tr.find('[name="bom_product_id[]"] option:selected').text() || $tr.find('td:first').text();
        $('#cbTitle').text($.trim(name) || 'Batches');
        $('#cbSub').text('Loading stock…');
        $('#cbBody').html('<div class="cb-empty">Loading…</div>');
        $('#cbOverlay').addClass('on');
        load(r.pid, r.unit).then(function (res) {
            if (!res || !res.success) { $('#cbBody').html('<div class="cb-empty">' + esc((res && res.message) || 'Could not load the batches.') + '</div>'); $('#cbSub').text(''); return; }
            cur.batches = res.batches || [];
            $('#cbSub').text('Stock in ' + (res.warehouse || 'the production location') + ' · quantities in ' + (res.unit || 'the component unit') + ' · needed: ' + fmt(cur.qty));
            drawPicker();
        }, function () { $('#cbBody').html('<div class="cb-empty">Could not load the batches.</div>'); });
    }
    function drawPicker() {
        var by = {};
        cur.list.forEach(function (p) { by[(p.batch || '') + '|' + (p.expiry || '')] = p.qty; });
        if (!cur.batches.length) { $('#cbBody').html('<div class="cb-empty">No stock of this item in the production location.</div>'); updTot(); return; }
        var h = '<table><thead><tr><th>Batch</th><th>Expiry</th><th>Received</th><th class="n">Available</th><th class="n">Use</th></tr></thead><tbody>';
        cur.batches.forEach(function (b, i) {
            var k = (b.batch || '') + '|' + (b.expiry || '');
            h += '<tr><td><strong>' + esc(b.batch || 'no batch') + '</strong></td><td>' + (b.expiry ? dmy(b.expiry) : '—') + '</td><td>' + dmy(b.in_date) + '</td>' +
                 '<td class="n">' + fmt(b.qty) + '</td><td class="n"><input type="number" step="0.001" min="0" max="' + b.qty + '" data-i="' + i + '" value="' + (by[k] ? fmt(by[k]) : '') + '"></td></tr>';
        });
        $('#cbBody').html(h + '</tbody></table>');
        updTot();
    }
    function readPicker() {
        var list = [];
        $('#cbBody input[data-i]').each(function () {
            var b = cur.batches[$(this).data('i')], q = n3(this.value);
            if (q > 0) list.push({ batch: b.batch, expiry: b.expiry, qty: q });
        });
        return list;
    }
    function updTot() {
        var s = sum(readPicker()), ok = Math.abs(s - cur.qty) <= 0.0005;
        var over = false;
        $('#cbBody input[data-i]').each(function () { var b = cur.batches[$(this).data('i')]; var bad = n3(this.value) - b.qty > 0.0005; $(this).css('border-color', bad ? '#e11d48' : ''); over = over || bad; });
        $('#cbTot').text('Selected ' + fmt(s) + ' of ' + fmt(cur.qty) + (over ? ' — more than available' : '')).toggleClass('ok', ok && !over).toggleClass('bad', !ok || over);
    }
    $(document).on('input', '#cbBody input[data-i]', updTot);
    $('#cbFifo').on('click', function () { if (!cur || !cur.batches) return; cur.list = fifo(cur.batches, cur.qty); drawPicker(); });
    $('#cbClear').on('click', function () { $('#cbBody input[data-i]').val(''); updTot(); });
    $('#cbCancel').on('click', function () { $('#cbOverlay').removeClass('on'); cur = null; });
    $('#cbDone').on('click', function () {
        if (!cur) return;
        var list = readPicker(), s = sum(list);
        var over = list.some(function (p) { var b = (cur.batches || []).find(function (x) { return x.batch === p.batch && x.expiry === p.expiry; }); return b && p.qty - b.qty > 0.0005; });
        if (over) { alert('A batch quantity is more than what is available.'); return; }
        if (cur.batches && cur.batches.length && Math.abs(s - cur.qty) > 0.0005 && !confirm('The batches add up to ' + fmt(s) + ' but the quantity is ' + fmt(cur.qty) + '. Keep it like this? (Saving will ask you to correct it.)')) return;
        picks[cur.pid] = list;
        auto[cur.pid] = false;
        syncHidden(cur.pid);
        $('#cbOverlay').removeClass('on');
        $('[name="bom_actual_quantity[]"]').each(function () { var $tr = $(this).closest('tr'); if (rowInfo($tr).pid === cur.pid) render($tr); });
        cur = null;
    });
    $(document).on('click', '.cb-sum .cb-open', function () { openPicker($(this).closest('tr')); });

    // quantities / items change → refresh (debounced)
    var t = null;
    $(document).on('input change', '[name="bom_actual_quantity[]"], [name="bom_product_id[]"], [name="bom_unit[]"]', function () {
        var $tr = $(this).closest('tr');
        clearTimeout(t); t = setTimeout(function () { autoFill($tr); }, 350);
    });
    // rows rebuilt by AJAX (BOM / product change)
    if (window.MutationObserver) {
        var mt = null;
        new MutationObserver(function (muts) {
            // ignore our own summary / hidden-input updates
            var mine = muts.every(function (m) { return $(m.target).closest('.cb-sum, #cbOverlay').length || (m.target.classList && m.target.classList.contains('cb-sum')); });
            if (mine) return;
            clearTimeout(mt); mt = setTimeout(scan, 300);
        })
            .observe(document.body, { childList: true, subtree: true });
    }
    // the page recalculates quantities by script (no input event) — check them every second
    var lastQty = {};
    setInterval(function () {
        $('[name="bom_actual_quantity[]"]').each(function (i) {
            var $tr = $(this).closest('tr'), r = rowInfo($tr), k = i + ':' + r.pid;
            if (lastQty[k] !== r.qty) { var first = lastQty[k] === undefined; lastQty[k] = r.qty; if (!first) autoFill($tr); }
        });
    }, 1000);
    $(scan);
})();
</script>
