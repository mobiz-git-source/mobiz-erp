{{-- ================================================================
     Order Import – client side. Needs window.SO (exposed by create.blade.php)
     and select2 (already loaded on the page).
     ================================================================ --}}
@php
    $oiProducts  = collect($products)->map(function ($p) { return ['id' => $p->id, 'text' => $p->name]; })->values();
    $oiCustomers = collect($customers)->map(function ($c) {
        return ['id' => $c->id, 'text' => $c->name . (!empty($c->code) ? ' (' . $c->code . ')' : '')];
    })->values();
@endphp
<script>
(function ($) {
    'use strict';

    var OI = {
        routes: {
            parse:  @json(route('sales-order.import.parse')),
            learn:  @json(route('sales-order.import.learn')),
            forget: @json(route('sales-order.import.forget')),
            units:  @json(route('get-product-units')),
            price:  @json(route('get-unit-price'))
        },
        csrf: @json(csrf_token()),
        products:  {!! json_encode($oiProducts, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!},
        customers: {!! json_encode($oiCustomers, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!},
        unitMap:   {!! json_encode(array_merge(config('order_import.measure_units', []), config('order_import.qty_units', [])), JSON_HEX_TAG) !!},
        files: [],          // File objects chosen by the user (index = file_index from server)
        orders: [],         // parsed orders
        active: 0,
        loaded: null,       // {index, customer:{key,text}} – the order currently in the SO form
        storageKey: 'oi_pending_{{ Auth::user()->store_id }}_{{ Auth::id() }}'
    };
    OI.productName = {};
    OI.products.forEach(function (p) { OI.productName[p.id] = p.text; });
    OI.customerName = {};
    OI.customers.forEach(function (c) { OI.customerName[c.id] = c.text; });

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function num(v) { var n = parseFloat(v); return isNaN(n) ? null : n; }
    function status(msg, isError) {
        $('#oi-status').text(msg || '').toggleClass('text-danger', !!isError).toggleClass('text-muted', !isError);
    }
    function sourceLabel(src) {
        return { barcode: 'barcode', memory: 'remembered', exact: 'exact name', fuzzy: 'nearest match', trn: 'TRN', user: 'your choice' }[src] || '';
    }

    /* ---------------- open / close ---------------- */
    function openPanel(focus) {
        $('#oi-card').addClass('open');
        $('#oi-open').addClass('active');
        if (focus) { setTimeout(function () { $('#oi-text').trigger('focus'); }, 50); }
    }
    function closePanel() {
        $('#oi-card').removeClass('open');
        $('#oi-open').removeClass('active');
    }
    $('#oi-toggle').on('click', closePanel);
    $('#oi-open').on('click', function () {
        if ($('#oi-card').hasClass('open')) { closePanel(); return; }
        openPanel(true);
        $('html, body').animate({ scrollTop: $('#oi-card').offset().top - 80 }, 200);
    });
    // drop a file anywhere on the page
    var dragDepth = 0;
    function hasFiles(e) {
        var dt = e.originalEvent && e.originalEvent.dataTransfer;
        return dt && Array.prototype.indexOf.call(dt.types || [], 'Files') !== -1;
    }
    $(document)
        .on('dragenter', function (e) { if (hasFiles(e)) { dragDepth++; openPanel(); $('body').addClass('oi-dragging'); } })
        .on('dragleave', function (e) { if (hasFiles(e) && --dragDepth <= 0) { dragDepth = 0; $('body').removeClass('oi-dragging'); } })
        .on('dragover', function (e) { if (hasFiles(e)) { e.preventDefault(); } })
        .on('drop', function (e) {
            if (!hasFiles(e)) { return; }
            e.preventDefault();
            dragDepth = 0; $('body').removeClass('oi-dragging');
            if (!$(e.target).closest('#oi-drop').length) { addFiles(e.originalEvent.dataTransfer.files); }
        });

    /* ---------------- files ---------------- */
    function addFiles(list) {
        Array.prototype.forEach.call(list, function (f) {
            if (!/pdf|image\//i.test(f.type) && !/\.pdf$/i.test(f.name)) { return; }
            if (f.size > 10 * 1024 * 1024) { alert(f.name + ' is larger than 10 MB'); return; }
            OI.files.push(f);
        });
        renderFiles();
        readNow();   // (2026-12-11) read as soon as a file is added - no Read button
    }
    function renderFiles() {
        $('#oi-files').html(OI.files.map(function (f, i) {
            return '<span class="oi-file-chip"><i class="fas fa-file-alt"></i><span>' + esc(f.name) + '</span><b data-i="' + i + '" title="Remove">&times;</b></span>';
        }).join(''));
    }
    $('#oi-files').on('click', 'b', function () { OI.files.splice($(this).data('i'), 1); renderFiles(); });
    $('#oi-drop').on('click', function () { $('#oi-file-input').trigger('click'); })
        .on('dragover dragenter', function (e) { e.preventDefault(); $(this).addClass('dragover'); })
        .on('dragleave drop', function (e) { e.preventDefault(); $(this).removeClass('dragover'); })
        .on('drop', function (e) { addFiles(e.originalEvent.dataTransfer.files); })
        .on('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); $('#oi-file-input').trigger('click'); } });
    $('#oi-file-input').on('change', function () { addFiles(this.files); this.value = ''; });
    // screenshot pasted into the text box becomes a file
    $('#oi-text').on('paste', function (e) {
        var cd = e.originalEvent.clipboardData;
        if (cd && cd.files && cd.files.length) { e.preventDefault(); addFiles(cd.files); return; }
        setTimeout(readNow, 50);   // pasted text: read right away
    });
    // typed text: read when typing stops (or the box is left)
    var oiTypeTimer = null;
    $('#oi-text').on('input', function () { clearTimeout(oiTypeTimer); oiTypeTimer = setTimeout(readNow, 1500); })
        .on('blur', function () { clearTimeout(oiTypeTimer); readNow(); });

    $('#oi-clear').on('click', function () {
        $('#oi-text').val(''); OI.files = []; OI.orders = []; OI.readFiles = []; OI.readText = ''; renderFiles(); render(); status(''); savePending();
    });

    /* ---------------- read ---------------- */
    // (2026-12-11) reads automatically: only files not read yet, and the text only when it changed since the last read
    OI.readFiles = []; OI.readText = ''; OI.reading = false; OI.again = false;
    function readNow() {
        if (OI.reading) { OI.again = true; return; }
        var text = $.trim($('#oi-text').val() || '');
        var newFiles = OI.files.filter(function (f) { return OI.readFiles.indexOf(f) < 0; });
        var sendText = text !== '' && text !== OI.readText;
        if (!sendText && !newFiles.length) { return; }

        var fd = new FormData();
        fd.append('_token', OI.csrf);
        fd.append('text', sendText ? text : '');
        newFiles.forEach(function (f) { fd.append('files[]', f); });

        OI.reading = true;
        status('');
        $('#oi-status').html('<i class="fas fa-spinner fa-spin"></i> Reading…');
        $.ajax({ url: OI.routes.parse, method: 'POST', data: fd, processData: false, contentType: false, dataType: 'json' })
            .done(function (res) {
                newFiles.forEach(function (f) { OI.readFiles.push(f); });
                if (sendText) { OI.readText = text; }
                var fresh = (res.orders || []).map(function (o) {
                    // file_index is the position in this request's files: point it at the file itself
                    if (o.file_index != null) { o.file = newFiles[o.file_index] || null; o.file_index = o.file ? OI.files.indexOf(o.file) : null; }
                    return prepareOrder(o);
                });
                if (!fresh.length) { status('Nothing found. Check the text or file.', true); return; }
                // text read again: its earlier orders (not yet loaded) are replaced
                if (sendText) { OI.orders = OI.orders.filter(function (o) { return o._done || o.source === 'pdf' || o.source === 'scan' || o.file; }); }
                OI.orders = OI.orders.filter(function (o) { return !o._done; }).concat(fresh);
                OI.active = OI.orders.length - fresh.length;
                render();
                savePending();
                status(fresh.length + ' order(s) read.');
            })
            .fail(function (xhr) {
                var msg = (xhr.responseJSON && (xhr.responseJSON.message || JSON.stringify(xhr.responseJSON.errors || ''))) || 'Could not read the order.';
                status(msg, true);
            })
            .always(function () {
                OI.reading = false;
                if (OI.again) { OI.again = false; readNow(); }
            });
    }

    function prepareOrder(o) {
        if (o.file === undefined) { o.file = (o.file_index != null && OI.files[o.file_index]) ? OI.files[o.file_index] : null; }
        o.customer = o.customer || {};
        o.customer_id = o.customer.customer_id || '';
        o.lines = (o.lines || []).map(function (l) { l.use = !!l.product_id; return l; });
        return o;
    }

    /* ---------------- render ---------------- */
    function orderTitle(o, i) {
        var name = o.customer_id ? (OI.customerName[o.customer_id] || '') : (o.customer_text || o.file_name || 'Order');
        return (i + 1) + '. ' + (name.length > 28 ? name.substr(0, 28) + '…' : name);
    }
    function counts(o) {
        var c = { ok: 0, check: 0, none: 0 };
        o.lines.forEach(function (l) { c[l.status === 'user' ? 'ok' : l.status]++; });
        return c;
    }

    function render() {
        var $r = $('#oi-results').empty();
        if (!OI.orders.length) { return; }
        if (OI.active >= OI.orders.length) { OI.active = 0; }

        var tabs = OI.orders.map(function (o, i) {
            var c = counts(o);
            return '<div class="oi-tab' + (i === OI.active ? ' active' : '') + (o._done ? ' done' : '') + '" data-i="' + i + '">'
                + esc(orderTitle(o, i)) + ' <span class="oi-counts">'
                + (c.ok ? '<span class="oi-badge ok">' + c.ok + '</span>' : '')
                + (c.check ? '<span class="oi-badge check">' + c.check + '</span>' : '')
                + (c.none ? '<span class="oi-badge none">' + c.none + '</span>' : '')
                + (o.duplicates && o.duplicates.length ? '<span class="oi-badge none" title="Already entered">!</span>' : '')
                + (o._done ? ' ✓' : '') + '</span></div>';
        }).join('');
        $r.append('<div class="oi-tabs">' + tabs + '</div>');
        $r.append(renderPane(OI.orders[OI.active], OI.active));
        initPane($r.find('.oi-pane'), OI.orders[OI.active]);
    }

    $('#oi-results').on('click', '.oi-tab', function () { OI.active = $(this).data('i'); render(); });

    function renderPane(o, i) {
        var c = o.customer || {};
        var custBadge = o.customer_id
            ? '<span class="oi-badge ' + (c.source === 'fuzzy' ? 'check' : (c.source === 'user' ? 'user' : 'ok')) + '">' + esc(sourceLabel(c.source) || 'selected') + '</span>'
              + (c.source === 'memory' && c.alias_id ? '<span class="oi-forget" data-type="customer" data-id="' + c.alias_id + '">forget</span>' : '')
            : '<span class="oi-badge none">pick customer</span>';

        var h = '<div class="oi-pane" data-i="' + i + '">';
        if (o.duplicates && o.duplicates.length) {
            h += '<div class="oi-dup"><i class="fas fa-exclamation-triangle"></i><div><b>PO ' + esc(o.po_no) + ' was already entered</b> as '
                + o.duplicates.map(function (d) { return esc(d.invoice_no || ('#' + d.id)) + (d.date ? ' (' + esc(String(d.date).substr(0, 10)) + ')' : ''); }).join(', ')
                + '. Check before creating it again.</div></div>';
        }
        if (o.note) { h += '<div class="oi-note"><i class="fas fa-info-circle"></i><div>' + esc(o.note) + '</div></div>'; }

        h += '<div class="oi-pane-head">'
            + '<div class="oi-field"><label>Customer ' + custBadge + '</label>'
            + '<select class="form-control oi-customer"></select></div>'
            + '<div class="oi-field"><label>Customer PO No</label><input class="form-control oi-po" value="' + esc(o.po_no || '') + '" maxlength="50"></div>'
            + '<div class="oi-field"><label>Order date</label><input type="date" class="form-control oi-po-date" value="' + esc(o.po_date || '') + '"></div>'
            + '<div class="oi-field"><label>Delivery date</label><input type="date" class="form-control oi-del-date" value="' + esc(o.delivery_date || '') + '"></div>'
            + '</div>'
            + (o.customer_text ? '<div class="oi-said">Order says: “' + esc(o.customer_text) + '”</div>' : '')
            + '<div class="oi-field" style="margin:8px 0 10px"><label>Delivery location</label>'
            + '<input class="form-control oi-loc" maxlength="200" value="' + esc(o.delivery_location || '') + '" placeholder="Delivery address (optional)"></div>';

        if (o.file) {
            h += '<button type="button" class="so-btn so-btn-ghost oi-show-file"><i class="fas fa-eye"></i> '
                + (o.manual ? 'Hide' : 'View') + ' ' + esc(o.file_name) + '</button>'
                + '<div class="oi-preview"' + (o.manual ? '' : ' style="display:none"') + '></div>';
        } else if (o.manual && o.file_name) {
            h += '<div class="oi-meta">File: ' + esc(o.file_name) + ' (drop it again to see the preview)</div>';
        }

        if (o.manual) {
            h += '<div class="oi-field" style="margin:10px 0 14px"><label>Type the items from this file – one per line, e.g. “Vermicelli 10 ctn”</label>'
                + '<textarea class="form-control oi-manual-text" rows="4"></textarea>'
                + '<button type="button" class="so-btn so-btn-primary oi-manual-read" style="margin-top:8px"><i class="fas fa-search"></i> Read these lines</button></div>';
        }

        if (o.lines.length) {
            h += '<div class="oi-legend"><span><i style="background:var(--so-success)"></i>matched</span>'
                + '<span><i style="background:var(--so-warn)"></i>please check</span>'
                + '<span><i style="background:var(--so-danger)"></i>pick a product</span>'
                + '<span><i style="background:var(--so-primary)"></i>your choice</span></div>';
            h += '<div class="oi-table-wrap"><table class="oi-table"><thead><tr><th></th><th style="width:30%">From the order</th>'
                + '<th style="width:90px">Qty</th><th style="width:80px">Unit</th><th>Your product</th></tr></thead><tbody>';
            o.lines.forEach(function (l, j) {
                var st = l.status || 'none';
                var badge = st === 'ok' || st === 'user'
                    ? '<span class="oi-badge ' + (st === 'user' ? 'user' : 'ok') + '">' + esc(sourceLabel(l.source)) + '</span>'
                    : st === 'check'
                        ? '<span class="oi-badge check">please check · ' + Math.round((l.score || 0) * 100) + '%</span>'
                        : '<span class="oi-badge none">no match – pick one</span>';
                var sugg = (l.candidates || []).filter(function (c) { return c.id != l.product_id; }).slice(0, 4);
                h += '<tr class="st-' + st + (l.use ? '' : ' off') + '" data-j="' + j + '">'
                    + '<td><input type="checkbox" class="oi-use"' + (l.use ? ' checked' : '') + ' aria-label="Include line"></td>'
                    + '<td><div class="oi-raw">' + esc(l.text || l.raw) + '</div><div class="oi-meta">'
                    + (l.barcode ? 'Barcode ' + esc(l.barcode) : '')
                    + (l.barcode && l.po_price != null ? ' · ' : '')
                    + (l.po_price != null ? (l.price_typed ? '<b style="color:var(--so-primary)">Rate ' + esc(l.po_price) + '</b>' : 'PO price ' + esc(l.po_price)) : '') + '</div></td>'
                    + '<td><input type="text" inputmode="decimal" class="form-control oi-qty" value="' + esc(l.qty != null ? l.qty : '') + '"></td>'
                    + '<td>' + (l.uom_text || l.uom ? '<span class="oi-uom">' + esc(l.uom_text || l.uom) + '</span>' : '') + '</td>'
                    + '<td><select class="form-control oi-product"></select><div class="oi-sugg">' + badge
                    + (l.source === 'memory' && l.alias_id ? '<span class="oi-forget" data-type="product" data-id="' + l.alias_id + '">forget</span>' : '')
                    + (sugg.length ? ' <span class="oi-meta">Did you mean</span> ' + sugg.map(function (c) {
                        return '<a href="#" data-id="' + c.id + '">' + esc(c.name) + ' <span class="oi-meta">' + Math.round(c.score * 100) + '%</span></a>';
                    }).join('') : '')
                    + '</div></td></tr>';
            });
            h += '</tbody></table></div>';
        } else if (!o.manual) {
            h += '<div class="oi-note"><i class="fas fa-info-circle"></i><div>No item lines found.</div></div>';
        }

        h += '<div class="oi-pane-foot">'
            + '<button type="button" class="so-btn so-btn-ghost oi-remove">Remove this order</button>'
            + (o.lines.length ? '<button type="button" class="so-btn so-btn-primary oi-load"><i class="fas fa-arrow-down"></i> Load into Sales Order</button>' : '')
            + '</div>';
        return h + '</div>';
    }

    /* select2 over a local list without rendering thousands of <option>s */
    function localSelect2($sel, list, placeholder, suggestions) {
        $sel.select2({
            width: '100%', placeholder: placeholder, allowClear: true, minimumInputLength: 0,
            ajax: {
                delay: 150,
                transport: function (params, success) {
                    var term = $.trim((params.data && params.data.term) || '').toLowerCase();
                    var words = term.split(/\s+/).filter(Boolean);
                    var out = [];
                    if (!words.length && suggestions && suggestions.length) {
                        out.push({ text: 'Suggestions', children: suggestions.map(function (s) {
                            return { id: s.id, text: s.name + '  (' + Math.round(s.score * 100) + '%)' };
                        }) });
                    }
                    var hits = [];
                    for (var k = 0; k < list.length && hits.length < 60; k++) {
                        var t = list[k].text.toLowerCase();
                        if (words.every(function (w) { return t.indexOf(w) !== -1; })) { hits.push(list[k]); }
                    }
                    out.push({ text: words.length ? 'Results' : 'All', children: hits });
                    success({ results: out });
                },
                processResults: function (data) { return data; }
            }
        });
    }
    function setSelect($sel, id, text) {
        $sel.empty();
        if (id) { $sel.append(new Option(text, id, true, true)); }
        $sel.trigger('change.select2');
    }

    function initPane($p, o) {
        var $cust = $p.find('.oi-customer');
        localSelect2($cust, OI.customers, 'Select customer', (o.customer && o.customer.candidates) || []);
        setSelect($cust, o.customer_id, OI.customerName[o.customer_id]);
        $cust.on('change', function () {
            o.customer_id = $(this).val() || '';
            if (o.customer) { o.customer.source = o.customer_id ? 'user' : null; }
            savePending(); render();
        });
        $p.find('.oi-po').on('input', function () { o.po_no = $(this).val(); savePending(); });
        $p.find('.oi-po-date').on('change', function () { o.po_date = $(this).val(); savePending(); });
        $p.find('.oi-del-date').on('change', function () { o.delivery_date = $(this).val(); savePending(); });
        $p.find('.oi-loc').on('input', function () { o.delivery_location = $(this).val(); savePending(); });

        $p.find('tbody tr').each(function () {
            var l = o.lines[$(this).data('j')];
            var $s = $(this).find('.oi-product');
            localSelect2($s, OI.products, 'Select product', l.candidates || []);
            setSelect($s, l.product_id, OI.productName[l.product_id] || l.product_name);
        });

        if (o.file && (o.manual)) { showFile($p, o); }
    }

    function showFile($p, o) {
        var $pv = $p.find('.oi-preview');
        if (!$pv.children().length) {
            var url = URL.createObjectURL(o.file);
            $pv.html(/pdf/i.test(o.file.type) || /\.pdf$/i.test(o.file.name)
                ? '<iframe src="' + url + '"></iframe>' : '<img src="' + url + '" alt="">');
        }
    }

    function currentOrder(el) { return OI.orders[$(el).closest('.oi-pane').data('i')]; }
    function currentLine(el) { return currentOrder(el).lines[$(el).closest('tr').data('j')]; }

    $('#oi-results')
        .on('click', '.oi-show-file', function () {
            var $p = $(this).closest('.oi-pane'), o = currentOrder(this);
            showFile($p, o); $p.find('.oi-preview').toggle();
        })
        .on('change', '.oi-use', function () {
            currentLine(this).use = this.checked; $(this).closest('tr').toggleClass('off', !this.checked); savePending();
        })
        .on('input', '.oi-qty', function () { currentLine(this).qty = num($(this).val()); savePending(); })
        .on('change', '.oi-product', function () {
            var l = currentLine(this), id = $(this).val();
            l.product_id = id ? parseInt(id, 10) : null;
            l.status = id ? 'user' : 'none'; l.source = id ? 'user' : null; l.use = !!id; l.unit_id = null;
            $(this).closest('tr').attr('class', 'st-' + l.status).find('.oi-use').prop('checked', l.use);
            $(this).closest('td').find('.oi-badge').attr('class', 'oi-badge ' + (id ? 'user' : 'none')).text(id ? 'your choice' : 'no match – pick one');
            savePending();
        })
        .on('click', '.oi-sugg a', function (e) {
            e.preventDefault();
            var $sel = $(this).closest('td').find('.oi-product');
            setSelect($sel, $(this).data('id'), OI.productName[$(this).data('id')]);
            $sel.trigger('change');
        })
        .on('click', '.oi-forget', function () {
            var $a = $(this), type = $a.data('type');
            if (!confirm('Forget this remembered match? It will be suggested again next time.')) { return; }
            $.post(OI.routes.forget, { _token: OI.csrf, type: type, id: $a.data('id') }).done(function () {
                if (type === 'customer') { currentOrder($a).customer.alias_id = null; currentOrder($a).customer.source = 'user'; }
                else { var l = currentLine($a); l.alias_id = null; l.source = 'user'; }
                $a.remove();
            });
        })
        .on('click', '.oi-remove', function () {
            OI.orders.splice($(this).closest('.oi-pane').data('i'), 1); OI.active = 0; render(); savePending();
        })
        .on('click', '.oi-manual-read', function () {
            var o = currentOrder(this), $btn = $(this);
            var text = $(this).closest('.oi-pane').find('.oi-manual-text').val();
            if (!$.trim(text)) { return; }
            $btn.prop('disabled', true);
            $.ajax({ url: OI.routes.parse, method: 'POST', data: { _token: OI.csrf, text: text }, dataType: 'json' })
                .done(function (res) {
                    var got = (res.orders || [])[0];
                    if (!got) { return; }
                    got = prepareOrder(got);
                    o.lines = o.lines.concat(got.lines);
                    if (!o.customer_id && got.customer_id) { o.customer = got.customer; o.customer_id = got.customer_id; o.customer_text = got.customer_text; }
                    o.manual = false; o.note = null;
                    render(); savePending();
                })
                .always(function () { $btn.prop('disabled', false); });
        })
        .on('click', '.oi-load', function () { loadIntoForm(OI.orders[$(this).closest('.oi-pane').data('i')], $(this).closest('.oi-pane').data('i')); });

    /* ---------------- load into the SO form ---------------- */
    function canonUnit(name) {
        var k = String(name || '').toLowerCase().replace(/[^a-z]/g, '');
        return OI.unitMap[k] || k;
    }

    function loadIntoForm(o, index) {
        var lines = o.lines.filter(function (l) { return l.use && l.product_id; });
        if (!o.customer_id) { alert('Please pick the customer first.'); return; }
        if (!lines.length) { alert('No lines selected.'); return; }
        var missingQty = lines.filter(function (l) { return !(l.qty > 0); }).length;
        if (missingQty && !confirm(missingQty + ' line(s) have no quantity. Load anyway (you can fill it in the table)?')) { return; }
        if (o.duplicates && o.duplicates.length &&
            !confirm('PO ' + o.po_no + ' was already entered as ' + o.duplicates.map(function (d) { return d.invoice_no || ('#' + d.id); }).join(', ') + '.\nLoad it anyway?')) {
            return;
        }

        var $rows = $('#editable-table tbody tr');
        var filled = $rows.filter(function () { return $(this).find('.item-select').val(); }).length;
        if (filled && confirm('The Sales Order already has ' + filled + ' line(s).\nOK = replace them,  Cancel = add to them')) {
            $rows.remove();
        } else {
            $rows.filter(function () { return !$(this).find('.item-select').val(); }).remove();
        }

        $('#customer_id').val(String(o.customer_id)).trigger('change.select2');   // no re-pricing storm
        if (window.SO && SO.customerChanged) { SO.customerChanged(); }            // (2026-12-05) the builder's customer panel

        $('#customer_order_no').val(o.po_no || '');
        $('#customer_order_date').val(o.po_date || '');
        $('#scheduled_date').val(o.delivery_date || '');
        $('#delivery_location').val((o.delivery_location || '').substr(0, 200));

        var usePo = $('#oi-use-po-price').is(':checked');
        var jobs = lines.map(function (l) {
            return function () {
                var $row = SO.addRow();
                return fillRow($row, l, o.customer_id, usePo);
            };
        });

        status('Loading ' + jobs.length + ' line(s)…');
        runQueue(jobs, 4).then(function () {
            SO.updateRowNumbers();
            SO.calculateTotal();
            OI.loaded = { index: index, customer: { key: (o.customer || {}).key, text: o.customer_text } };
            status(jobs.length + ' line(s) loaded – check any amber cells, then save.');
            closePanel();
            $('html, body').animate({ scrollTop: $('#editable-table').offset().top - 80 }, 250);
        });
    }

    function runQueue(jobs, limit) {
        var d = $.Deferred(), i = 0, running = 0, done = 0;
        if (!jobs.length) { return d.resolve().promise(); }
        function next() {
            while (running < limit && i < jobs.length) {
                running++;
                $.when(jobs[i++]()).always(function () {
                    running--; done++;
                    if (done === jobs.length) { d.resolve(); } else { next(); }
                });
            }
        }
        next();
        return d.promise();
    }

    function fillRow($row, l, customerId, usePo) {
        $row.addClass('oi-loaded').data('oi', {
            key: l.key, text: l.text, barcode: l.barcode, source: l.source
        });
        // UI only, no AJAX chain (2026-12-05: the order builder's product box has no option list, SO.setProduct adds it)
        if (window.SO && SO.setProduct) { SO.setProduct($row, l.product_id); } else { $row.find('.item-select').val(String(l.product_id)).trigger('change.select2'); }
        $row.find('.quantity').val(l.qty != null ? l.qty : '');

        var $unit = $row.find('.unit-select');
        var $mrp = $row.find('.mrp');
        var $stock = $row.find('.stock');

        return $.get(OI.routes.units, { product_id: l.product_id }).then(function (res) {
            var units = (res && res.units) || [];
            $unit.empty().append('<option value="">Select Unit</option>');
            units.forEach(function (u) { $unit.append(new Option(u.name, u.id)); });

            var chosen = null;
            if (l.unit_id && units.some(function (u) { return u.id == l.unit_id; })) {
                chosen = l.unit_id;                                   // remembered
            } else if (l.uom) {
                var want = canonUnit(l.uom);
                units.forEach(function (u) { if (!chosen && canonUnit(u.name) === want) { chosen = u.id; } });
            }
            if (!chosen && units.length) {
                chosen = units[0].id;
                if (l.uom) { $unit.addClass('oi-unit-check').attr('title', 'Order said "' + (l.uom_text || l.uom) + '" – please check the unit'); }
            }
            $unit.val(chosen);
            if (!chosen) { return; }
            return $.get(OI.routes.price, { unit_id: chosen, customer_id: customerId, item_id: l.product_id });
        }).then(function (res) {
            var price = res && res.price != null ? parseFloat(res.price) : 0;
            var stock = res && res.stock != null ? res.stock : '0.00';
            if (l.po_price != null) {
                if (usePo || l.price_typed) {
                    $mrp.val(l.po_price).attr('title', (l.price_typed ? 'Rate from the order' : 'Customer PO price') + ' (system price ' + price + ')');
                } else {
                    $mrp.val(price);
                }
                if (Math.abs(price - l.po_price) > 0.009) {
                    $mrp.addClass('oi-price-diff').attr('title', (l.price_typed ? 'Rate in the order ' : 'PO price ') + l.po_price + ' · system price ' + price);
                }
            } else {
                $mrp.val(price || '0.00');
            }
            $stock.text(stock);
            if ((parseFloat(l.qty) || 0) > (parseFloat(stock) || 0)) { $stock.addClass('oi-stock-low'); }
            SO.calculateRowTotal($row);
        }, function () {
            $mrp.val('0.00');
            SO.calculateRowTotal($row);
        });
    }

    // remove amber hints once the user edits the cell
    $(document).on('change', '#editable-table .unit-select', function () { $(this).removeClass('oi-unit-check'); });
    $(document).on('input', '#editable-table .mrp', function () { $(this).removeClass('oi-price-diff'); });

    /* ---------------- learn on submit ---------------- */
    function learn() {
        if (!OI.loaded) { return; }
        var lines = [];
        $('#editable-table tbody tr').each(function () {
            var d = $(this).data('oi');
            var pid = $(this).find('.item-select').val();
            if (!d || !pid) { return; }
            lines.push({ key: d.key, text: d.text, barcode: d.barcode, product_id: pid, unit_id: $(this).find('.unit-select').val() || null });
        });
        var payload = JSON.stringify({
            customer: { key: OI.loaded.customer.key, text: OI.loaded.customer.text, customer_id: $('#customer_id').val() },
            lines: lines
        });
        var fd = new FormData();
        fd.append('_token', OI.csrf);
        fd.append('payload', payload);
        var sent = navigator.sendBeacon && navigator.sendBeacon(OI.routes.learn, fd);
        if (!sent) { $.ajax({ url: OI.routes.learn, method: 'POST', data: { _token: OI.csrf, payload: payload }, async: false }); }

        // this order is done – keep the others for the next Sales Order
        if (OI.orders[OI.loaded.index]) { OI.orders[OI.loaded.index]._done = true; }
        OI.orders = OI.orders.filter(function (o) { return !o._done; });
        savePending();
    }

    /* ---------------- keep other orders across page loads ---------------- */
    function savePending() {
        try {
            var slim = OI.orders.filter(function (o) { return !o._done; }).map(function (o) {
                var c = $.extend({}, o); delete c.file; return c;
            });
            if (slim.length) { sessionStorage.setItem(OI.storageKey, JSON.stringify(slim)); }
            else { sessionStorage.removeItem(OI.storageKey); }
        } catch (e) { /* storage unavailable – fine */ }
    }
    function restorePending() {
        try {
            var s = sessionStorage.getItem(OI.storageKey);
            if (!s) { return; }
            OI.orders = JSON.parse(s) || [];
            if (OI.orders.length) {
                openPanel();
                $('#oi-pending').html('<div class="oi-pending"><i class="fas fa-clock"></i> '
                    + OI.orders.length + ' order(s) from your last import are still waiting below.</div>');
                render();
            }
        } catch (e) { /* ignore */ }
    }

    window.OrderImport = { learn: learn };
    $(restorePending);
})(jQuery);
</script>
