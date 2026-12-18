{{--
  (2026-12-17) Production adjustment (quantity correction): pick the batches a component's extra quantity is taken
  from, as on production confirm. Under each component's Correct qty it shows the batches; click to choose lots and
  quantities from the production location. Sent as pick[row] / add_pick[key] = JSON [{batch, expiry, qty}].
  The quantity taken out: more than recorded → the extra; another item chosen → its whole quantity; an added component
  → its quantity. A changed unit is taken oldest first (no picker). Nothing picked → oldest first at posting.
--}}
<style>
    .pb-sum { font-size:12px; color:#6b7280; margin-top:2px; line-height:1.3; }
    .pa-bcell { font-size:12px; color:#6b7280; vertical-align:middle; }
    .pa-bcell .pa-used { line-height:1.3; }
    .pb-sum a.pb-open { display:inline-block; margin-top:2px; padding:2px 8px; border:1px solid #c7d2fe; border-radius:6px; background:#eef2ff; }
    .pb-sum a.pb-full, .pb-sum a.pb-undo { color:#4b49ac; cursor:pointer; font-weight:600; }
    .pb-sum .pb-chg { color:#1e3a8a; font-weight:600; }
    .pb-sum a { color:#4b49ac; font-weight:600; cursor:pointer; text-decoration:none; }
    .pb-sum a:hover { text-decoration:underline; }
    .pb-sum .bad { color:#be123c; font-weight:600; }
    .pb-sum .auto { color:#9ca3af; font-style:italic; }
    .pb-ov { position:fixed; inset:0; background:rgba(17,24,39,.45); z-index:2000; display:none; align-items:center; justify-content:center; padding:16px; }
    .pb-ov.on { display:flex; }
    .pb-box { background:#fff; border-radius:12px; width:640px; max-width:100%; max-height:90vh; display:flex; flex-direction:column; box-shadow:0 20px 50px rgba(0,0,0,.25); }
    .pb-head { padding:14px 18px; border-bottom:1px solid #eef0f4; }
    .pb-head b { display:block; font-size:15px; }
    .pb-head span { display:block; font-size:12px; color:#6b7280; margin-top:3px; }
    .pb-body { padding:10px 18px; overflow:auto; }
    .pb-body table { width:100%; font-size:13px; border-collapse:collapse; }
    .pb-body th { font-size:10.5px; text-transform:uppercase; letter-spacing:.04em; color:#6b7280; text-align:left; padding:6px 8px; border-bottom:1px solid #e6e8ef; background:#f8f9fc; }
    .pb-body td { padding:6px 8px; border-bottom:1px solid #f0f1f5; }
    .pb-body .n { text-align:right; font-variant-numeric:tabular-nums; white-space:nowrap; }
    .pb-body input { width:110px; height:30px; border:1px solid #dfe2ea; border-radius:6px; padding:2px 8px; text-align:right; }
    .pb-foot { padding:12px 18px; border-top:1px solid #eef0f4; display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
    .pb-foot .tot { margin-right:auto; font-size:13px; white-space:nowrap; }
    .pb-foot .tot.ok { color:#15803d; font-weight:600; }
    .pb-foot .tot.bad { color:#be123c; font-weight:600; }
    .pb-empty { padding:16px; text-align:center; color:#6b7280; font-size:13px; }
</style>
<div class="pb-ov" id="pbOverlay">
    <div class="pb-box">
        <div class="pb-head"><b id="pbTitle">Batches</b><span id="pbSub"></span></div>
        <div class="pb-body" id="pbBody"></div>
        <div class="pb-foot">
            <span class="tot" id="pbTot"></span>
            <button type="button" class="btn btn-sm btn-light" id="pbFifo">Oldest first</button>
            <button type="button" class="btn btn-sm btn-light" id="pbClear">Clear</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="pbCancel">Cancel</button>
            <button type="button" class="btn btn-sm btn-primary" id="pbDone">Done</button>
        </div>
    </div>
</div>
<script>
(function () {
    var $ = window.jQuery; if (!$) return;
    var URL = @json(route('production.component-batches')), PID = @json((int) $productionId);
    var cache = {};
    $(function () { $('#pbOverlay').appendTo(document.body); });

    function n3(v) { return Math.round((parseFloat(v) || 0) * 1000) / 1000; }
    function fmt(v) { return (Math.round(v * 1000) / 1000).toString(); }
    function esc(t) { return $('<div>').text(t == null ? '' : t).html(); }
    function dmy(d) { if (!d) return ''; var p = String(d).substr(0, 10).split('-'); var m = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec']; return p.length === 3 ? p[2] + '-' + m[+p[1] - 1] + '-' + p[0].substr(2) : d; }
    function sum(l) { return n3((l || []).reduce(function (a, p) { return a + (parseFloat(p.qty) || 0); }, 0)); }
    function fifo(batches, qty) {
        var out = [], left = qty;
        (batches || []).forEach(function (b) { if (left <= 0.0005) return; var t = n3(Math.min(left, b.qty)); if (t > 0) { out.push({ batch: b.batch, expiry: b.expiry, qty: t }); left = n3(left - t); } });
        return out;
    }
    function load(item, unit) {
        var k = item + '|' + unit;
        if (cache[k]) return $.Deferred().resolve(cache[k]).promise();
        return $.get(URL, { product_id: item, unit_id: unit, production_id: PID }).then(function (r) { if (r && r.success) cache[k] = r; return r; });
    }
    // a line's value: [lots] (the extra only) or {full:1, lots:[...]} (batches of the whole corrected quantity)
    function parse(h) { try { return JSON.parse(h.value || '[]'); } catch (e) { return []; } }
    function isFull(h) { var v = parse(h); return !!(v && !Array.isArray(v) && v.full); }
    function get(h) { var v = parse(h); if (v && !Array.isArray(v)) v = v.lots || []; return Array.isArray(v) ? v : []; }
    function put(h, list, auto, full) { h.value = full ? JSON.stringify({ full: 1, lots: list }) : (list.length ? JSON.stringify(list) : ''); $(h).data('auto', !!auto); }
    function used(h) { try { var u = JSON.parse(h.dataset.used || '[]'); return Array.isArray(u) ? u : []; } catch (e) { return []; } }
    // an existing component line whose batches can be changed for the whole quantity
    function canFull(h) {
        if ($(h).hasClass('pa-pick-add')) return null;
        var d = h.dataset, $tr = $(h).closest('tr');
        if (d.added === '1') return null;
        var item = $tr.find('.pa-item').val() || d.item, unit = $('#pa-unit-' + d.row).val() || d.origUnit;
        if (String(item) !== String(d.origItem) || String(unit) !== String(d.origUnit)) return null;
        var q = n3($tr.find('.pa-new[data-row="' + d.row + '"]').val());
        if (q <= 0) return null;
        return { item: item, unit: unit, qty: q, name: $.trim($tr.find('.pa-item option:selected').text()) || $.trim($tr.find('td').eq(1).text()), full: true };
    }

    // what this line takes out of stock: {item, unit, qty, name} or {fifo: reason} / null
    function info(h) {
        var $tr = $(h).closest('tr');
        if ($(h).hasClass('pa-pick-add')) {
            if (($tr.find('.pa-add-type').val() || 'component') !== 'component') return null;
            var item = $tr.find('[name^="add_item"]').val(), unit = $tr.find('[name^="add_unit"]').val();
            var q = n3($tr.find('[name^="add_qty"]').val());
            if (!item || !unit || q <= 0) return null;
            return { item: item, unit: unit, qty: q, name: $tr.find('[name^="add_item"] option:selected').text() };
        }
        var d = h.dataset, row = d.row;
        var item = $tr.find('.pa-item').val() || d.item, unit = $('#pa-unit-' + row).val() || d.origUnit;
        var q = n3($tr.find('.pa-new[data-row="' + row + '"]').val());
        var name = $.trim($tr.find('.pa-item option:selected').text()) || $.trim($tr.find('td').eq(1).text());
        if (String(item) !== String(d.origItem) || d.added === '1') return q > 0 ? { item: item, unit: unit, qty: q, name: name } : null;
        if (String(unit) !== String(d.origUnit)) return { fifo: 'unit changed: oldest first' };
        var out = n3(q - n3(d.old));
        return out > 0 ? { item: item, unit: unit, qty: out, name: name, extra: true } : null;
    }
    // the Batches column of the row (or under the quantity on an older page)
    function less(h) {
        if ($(h).hasClass('pa-pick-add')) return 0;
        var d = h.dataset, $tr = $(h).closest('tr');
        if (String($tr.find('.pa-item').val() || d.item) !== String(d.origItem)) return 0;
        if (String($('#pa-unit-' + d.row).val() || d.origUnit) !== String(d.origUnit)) return 0;
        var x = n3(n3(d.old) - n3($tr.find('.pa-new[data-row="' + d.row + '"]').val()));
        return x > 0 ? x : 0;
    }
    function summary(h) {
        var $tr = $(h).closest('tr'), $slot = $tr.find('.pb-slot');
        var $s = $slot.length ? $slot.find('.pb-sum') : $(h).siblings('.pb-sum');
        if (!$s.length) { $s = $('<div class="pb-sum"></div>'); $slot.length ? $slot.append($s) : $(h).after($s); }
        return $s;
    }
    function lotsText(list) { return list.map(function (p) { return esc(p.batch || 'no batch') + ' × ' + fmt(p.qty); }).join(', '); }
    function render(h) {
        var $s = summary(h), cf = canFull(h);
        var change = cf ? ' <a class="pb-full" title="Choose the batches for the whole quantity">Change batches</a>' : '';
        if (isFull(h)) {
            if (!cf) { put(h, [], false, false); autoFill(h); return; }    // item / unit changed or qty 0: back to normal
            var fl = get(h), fs = sum(fl), fbad = Math.abs(fs - cf.qty) > 0.0005;
            $s.html('<span class="pb-chg">Changed to: ' + (fl.length ? lotsText(fl) : '—') + '</span>'
                + (fbad ? ' <span class="bad">' + fmt(fs) + '/' + fmt(cf.qty) + '</span>' : '')
                + '<br><a class="pb-full">Change</a> · <a class="pb-undo">Keep the batches used</a>');
            return;
        }
        var r = info(h);
        if (!r) { put(h, []); var lr = less(h); $s.html((lr ? '<span class="auto">−' + fmt(lr) + ' goes back to the batches used</span>' : '') + change); return; }
        if (r.fifo) { put(h, []); $s.html('<span class="auto">' + esc(r.fifo) + '</span>'); return; }
        var list = get(h);
        if (!list.length) { $s.html('<a class="pb-open">Select batch' + (r.extra ? ' for +' + fmt(r.qty) : '') + '</a>' + change); return; }
        var s = sum(list), full = list.map(function (p) { return (p.batch || 'no batch') + (p.expiry ? ' (' + dmy(p.expiry) + ')' : '') + ' × ' + fmt(p.qty); }).join('\n');
        var label = list.length === 1 ? esc(list[0].batch || 'no batch') + ' × ' + fmt(list[0].qty) : list.length + ' batches';
        var bad = Math.abs(s - r.qty) > 0.0005 ? ' <span class="bad">' + fmt(s) + '/' + fmt(r.qty) + '</span>' : '';
        $s.html((r.extra ? '+' + fmt(r.qty) + ' from ' : '') + '<a class="pb-open" title="' + esc(full).replace(/"/g, '&quot;') + '">' + label + '</a>' + bad
            + ($(h).data('auto') && !bad ? ' <span class="auto">oldest first</span>' : '') + change);
    }
    // a quantity with nothing picked (or an automatic pick that no longer fits) → oldest first, shown
    function autoFill(h) {
        if (isFull(h)) { render(h); return; }
        var r = info(h);
        if (!r || r.fifo) { render(h); return; }
        var key = r.item + '|' + r.unit, list = get(h), k = $(h).data('k');
        if (list.length) {
            if (k === undefined) { $(h).data('k', key); k = key; }          // saved picks: kept as chosen
            if (k === key && !($(h).data('auto') && Math.abs(sum(list) - r.qty) > 0.0005)) { render(h); return; }
            // another item / unit, or an automatic pick that no longer fits: fill again
        }
        load(r.item, r.unit).then(function (res) {
            if (!res || !res.success) { render(h); return; }
            var cur = info(h); if (!cur || cur.fifo) { render(h); return; }
            put(h, fifo(res.batches, cur.qty), true); $(h).data('k', cur.item + '|' + cur.unit);
            render(h);
        });
    }

    // dialog
    var cur = null;
    function open(h, full) {
        var r = full ? canFull(h) : info(h); if (!r || r.fifo) return;
        var list = get(h);
        if (full && !isFull(h)) {
            // start from the batches used plus the extra picked (or less: the batches used, to be lowered)
            var m = {};
            used(h).concat(list).forEach(function (p) { var k = (p.batch || '') + '|' + (p.expiry || ''); m[k] = m[k] ? { batch: p.batch, expiry: p.expiry, qty: n3(m[k].qty + p.qty) } : { batch: p.batch, expiry: p.expiry, qty: n3(p.qty) }; });
            list = Object.keys(m).map(function (k) { return m[k]; });
        }
        cur = { h: h, r: r, list: list, full: !!full };
        $('#pbTitle').text(r.name || 'Batches'); $('#pbSub').text('Loading stock…');
        $('#pbBody').html('<div class="pb-empty">Loading…</div>'); $('#pbOverlay').addClass('on');
        load(r.item, r.unit).then(function (res) {
            if (!res || !res.success) { $('#pbBody').html('<div class="pb-empty">' + esc((res && res.message) || 'Could not load the batches.') + '</div>'); $('#pbSub').text(''); return; }
            cur.batches = (res.batches || []).map(function (b) { return $.extend({}, b); });
            if (cur.full) {
                // what this production already used of a lot can be chosen again: add it to that lot's available
                used(h).forEach(function (u) {
                    var b = cur.batches.find(function (x) { return (x.batch || '') === (u.batch || '') && (x.expiry || '') === (u.expiry || ''); });
                    if (b) { b.qty = n3(b.qty + u.qty); b.usedHere = u.qty; }
                    else cur.batches.push({ batch: u.batch, expiry: u.expiry, in_date: '', qty: n3(u.qty), usedHere: u.qty });
                });
            }
            $('#pbSub').text('Stock in ' + (res.warehouse || 'the production location') + ' · in ' + (res.unit || 'the line unit') + ' · '
                + (cur.full ? 'batches for the whole corrected quantity: ' + fmt(r.qty) + ' (available includes what this production used)' : 'taken out today: ' + fmt(r.qty)));
            draw();
        }, function () { $('#pbBody').html('<div class="pb-empty">Could not load the batches.</div>'); });
    }
    function draw() {
        var by = {}; cur.list.forEach(function (p) { by[(p.batch || '') + '|' + (p.expiry || '')] = p.qty; });
        if (!cur.batches.length) { $('#pbBody').html('<div class="pb-empty">No stock of this item in the production location.</div>'); tot(); return; }
        var h = '<table><thead><tr><th>Batch</th><th>Expiry</th><th>Received</th><th class="n">Available</th><th class="n">Use</th></tr></thead><tbody>';
        cur.batches.forEach(function (b, i) {
            var k = (b.batch || '') + '|' + (b.expiry || '');
            h += '<tr><td><strong>' + esc(b.batch || 'no batch') + '</strong>' + (b.usedHere ? '<br><small style="color:#6b7280">used here ' + fmt(b.usedHere) + '</small>' : '') + '</td><td>' + (b.expiry ? dmy(b.expiry) : '—') + '</td><td>' + dmy(b.in_date) + '</td><td class="n">' + fmt(b.qty)
               + '</td><td class="n"><input type="number" step="0.001" min="0" max="' + b.qty + '" data-i="' + i + '" value="' + (by[k] ? fmt(by[k]) : '') + '"></td></tr>';
        });
        $('#pbBody').html(h + '</tbody></table>'); tot();
    }
    function read() {
        var l = [];
        $('#pbBody input[data-i]').each(function () { var b = cur.batches[$(this).data('i')], q = n3(this.value); if (q > 0) l.push({ batch: b.batch, expiry: b.expiry, qty: q }); });
        return l;
    }
    function tot() {
        var s = sum(read()), over = false;
        $('#pbBody input[data-i]').each(function () { var b = cur.batches[$(this).data('i')], bad = n3(this.value) - b.qty > 0.0005; $(this).css('border-color', bad ? '#e11d48' : ''); over = over || bad; });
        var ok = Math.abs(s - cur.r.qty) <= 0.0005 && !over;
        $('#pbTot').text('Selected ' + fmt(s) + ' of ' + fmt(cur.r.qty) + (over ? ' — more than available' : '')).toggleClass('ok', ok).toggleClass('bad', !ok);
    }
    $(document).on('input', '#pbBody input[data-i]', tot);
    $('#pbFifo').on('click', function () { if (cur && cur.batches) { cur.list = fifo(cur.batches, cur.r.qty); draw(); } });
    $('#pbClear').on('click', function () { $('#pbBody input[data-i]').val(''); tot(); });
    $('#pbCancel').on('click', function () { $('#pbOverlay').removeClass('on'); cur = null; });
    $('#pbDone').on('click', function () {
        if (!cur) return;
        var l = read(), s = sum(l);
        if (l.some(function (p) { var b = (cur.batches || []).find(function (x) { return x.batch === p.batch && x.expiry === p.expiry; }); return b && p.qty - b.qty > 0.0005; })) { alert('A batch quantity is more than what is available.'); return; }
        if (Math.abs(s - cur.r.qty) > 0.0005 && !confirm('The batches add up to ' + fmt(s) + ' but ' + fmt(cur.r.qty) + (cur.full ? ' is the corrected quantity' : ' is taken out') + '. Keep it like this? (Posting will ask you to correct it.)')) return;
        put(cur.h, l, false, cur.full); $(cur.h).data('k', cur.r.item + '|' + cur.r.unit);
        $('#pbOverlay').removeClass('on'); render(cur.h); cur = null;
    });
    $(document).on('click', '.pb-sum .pb-open', function () { open($(this).closest('tr').find('.pa-pick')[0], false); });
    $(document).on('click', '.pb-sum .pb-full', function () { open($(this).closest('tr').find('.pa-pick')[0], true); });
    $(document).on('click', '.pb-sum .pb-undo', function () { var h = $(this).closest('tr').find('.pa-pick')[0]; put(h, [], false, false); $(h).removeData('k'); autoFill(h); });

    function scan() { $('.pa-pick').each(function () { if (this.name.indexOf('__K__') < 0) autoFill(this); }); }
    var t = null;
    $(document).on('input change', '.pa-new, .pa-item, [id^="pa-unit-"], [name^="add_item"], [name^="add_unit"], [name^="add_qty"], .pa-add-type', function () {
        var h = $(this).closest('tr').find('.pa-pick')[0];
        if (!h) return;
        clearTimeout(t); t = setTimeout(function () { autoFill(h); }, 350);
    });
    // added rows come from a template; "Use BOM quantities" sets values by script
    setInterval(scan, 1500);
    $(scan);
})();
</script>
