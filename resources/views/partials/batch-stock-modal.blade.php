{{-- =====================================================================
     Batch stock viewer (2026-10-19)
     Include once per page:  @include('partials.batch-stock-modal')
     Trigger: any element with class "js-batch-stock" and
       data-item="{product id}"            (required)
       data-product="{product name}"       (title)
       data-warehouse="{warehouse id}"     (optional - else all warehouses)
       data-warehouse-from="#warehouse_id" (optional - read the id from a field)
       data-picked='[{"batch":"B1","expiry":"2027-10-14","base_qty":150}]' (optional)
     Data: GET {{ url('batch-stock') }} (GoodsOutController@batchStock)
     ===================================================================== --}}
<style>
.bstk-btn {
    position: relative; flex: 0 0 auto; width: 28px; height: 28px; padding: 0;
    display: inline-flex; align-items: center; justify-content: center;
    border: 1px solid #c9cdf2; border-radius: 6px; background: #fff; color: #4b49ac; cursor: pointer;
    transition: background-color .15s, color .15s; vertical-align: middle;
}
.bstk-btn:hover, .bstk-btn:focus-visible { background: #4b49ac; color: #fff; outline: none; }
.bstk-btn svg { width: 15px; height: 15px; }
.bstk-backdrop { display: none; position: fixed; inset: 0; z-index: 1060; background: rgba(20,22,35,.5); align-items: center; justify-content: center; padding: 16px; }
.bstk-modal { background: #fff; border-radius: 12px; width: 100%; max-width: 760px; max-height: 88vh; display: flex; flex-direction: column; box-shadow: 0 18px 50px rgba(0,0,0,.25); overflow: hidden; }
.bstk-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; padding: 16px 20px 12px; border-bottom: 1px solid #eef0f3; }
.bstk-eyebrow { display: block; font-size: 11px; font-weight: 600; letter-spacing: .05em; text-transform: uppercase; color: #8a90a2; margin-bottom: 2px; }
.bstk-head h5 { margin: 0; font-size: 1.05rem; font-weight: 700; color: #2b2f3a; line-height: 1.35; }
.bstk-close { flex: 0 0 auto; width: 32px; height: 32px; border: 0; border-radius: 8px; background: transparent; font-size: 22px; line-height: 1; cursor: pointer; color: #6c757d; }
.bstk-close:hover { background: #f1f2f6; color: #2b2f3a; }
.bstk-note { margin: 12px 20px 0; padding: 10px 12px; border-radius: 8px; font-size: 13px; }
.bstk-note.ok  { background: #e3f4ea; color: #1f6f43; }
.bstk-note.bad { background: #fbdcdf; color: #a12622; }
.bstk-body { padding: 6px 20px 18px; overflow: auto; }
.bstk-body table { width: 100%; font-size: 13px; border-collapse: collapse; }
.bstk-body thead th { position: sticky; top: 0; background: #fff; text-align: left; font-size: 11px; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; color: #8a90a2; padding: 10px 8px; border-bottom: 1px solid #e6e8ef; white-space: nowrap; }
.bstk-body th.num, .bstk-body td.num { text-align: right; }
.bstk-body td { padding: 10px 8px; border-bottom: 1px solid #f1f2f6; color: #2b2f3a; vertical-align: top; }
.bstk-body td.num { font-weight: 700; font-variant-numeric: tabular-nums; white-space: nowrap; }
.bstk-body tr.is-picked td { background: #f1faf4; }
.bstk-body tr.is-short td, .bstk-body tr.is-missing td { background: #fdf1f2; }
.bstk-batch { display: inline-block; padding: 1px 8px; border-radius: 6px; background: #eef0ff; color: #3f3da0; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 12px; }
.bstk-muted { color: #8a90a2; }
.bstk-tag { display: inline-block; margin-left: 6px; padding: 0 7px; border-radius: 999px; font-size: 11px; font-weight: 700; }
.bstk-tag.ok { background: #e3f4ea; color: #1f6f43; }
.bstk-tag.bad { background: #fbdcdf; color: #a12622; }
.bstk-exp { display: block; font-size: 11px; color: #8a90a2; }
.bstk-exp.warn { color: #a46200; }
.bstk-exp.bad { color: #a12622; font-weight: 600; }
</style>

<div class="bstk-backdrop" id="bstkModal" aria-hidden="true">
    <div class="bstk-modal" role="dialog" aria-modal="true" aria-labelledby="bstkTitle">
        <div class="bstk-head">
            <div>
                <span class="bstk-eyebrow">Stock by batch &amp; expiry</span>
                <h5 id="bstkTitle"></h5>
            </div>
            <button type="button" class="bstk-close" aria-label="Close">&times;</button>
        </div>
        <div id="bstkNote"></div>
        <div class="bstk-body">
            <table>
                <thead><tr><th>Warehouse</th><th>Batch</th><th>Expiry</th><th class="num">In stock</th></tr></thead>
                <tbody id="bstkRows"><tr><td colspan="4" class="bstk-muted">Loading…</td></tr></tbody>
            </table>
        </div>
    </div>
</div>

<script>
(function () {
    var url = @json(url('batch-stock'));
    function esc(v) { return $('<div>').text(v === null || v === undefined ? '' : String(v)).html(); }
    function n(v) { var x = parseFloat(v); return isNaN(x) ? 0 : x; }
    function q(v) { return String(Math.round(n(v) * 1000) / 1000); }
    function d(v) { if (!v) return null; var x = new Date(String(v).substring(0, 10) + 'T00:00:00'); return isNaN(x) ? null : x; }
    function fmt(v) { var x = d(v); return x ? x.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) : '-'; }
    function left(v) {
        var x = d(v); if (!x) return '';
        var days = Math.round((x - new Date()) / 86400000);
        if (days < 0) return '<span class="bstk-exp bad">Expired</span>';
        if (days <= 90) return '<span class="bstk-exp warn">' + days + ' days left</span>';
        var m = Math.round(days / 30.4);
        return '<span class="bstk-exp">' + (m >= 12 ? (Math.round(m / 12 * 10) / 10) + ' yr' : m + ' mo') + ' left</span>';
    }
    function key(b, e) { return (b || '') + '|' + (e ? String(e).substring(0, 10) : ''); }
    function close() { $('#bstkModal').hide().attr('aria-hidden', 'true'); }

    $(document).on('click', '.js-batch-stock', function (ev) {
        ev.preventDefault();
        var $b = $(this);
        var wh = $b.data('warehouse') || ($b.data('warehouse-from') ? $($b.data('warehouse-from')).val() : '') || '';
        var picked = $b.data('picked') || [];
        if (typeof picked === 'string') { try { picked = JSON.parse(picked); } catch (e) { picked = []; } }

        // picked base qty per batch|expiry (per location when the app recorded one)
        var byWh = picked.some(function (p) { return p.warehouse_id; });
        var kk = function (o, wh) { return (byWh ? (wh || '') + '#' : '') + key(o.batch, o.expiry); };
        var need = {}, needWh = {};
        picked.forEach(function (p) { if (p.batch) { var k = kk(p, p.warehouse_id); need[k] = (need[k] || 0) + n(p.base_qty); needWh[k] = p.warehouse || ''; } });

        $('#bstkTitle').text($b.data('product') || '');
        $('#bstkNote').empty();
        $('#bstkRows').html('<tr><td colspan="4" class="bstk-muted">Loading…</td></tr>');
        $('#bstkModal').css('display', 'flex').attr('aria-hidden', 'false');

        $.getJSON(url, { item_id: $b.data('item'), warehouse_id: wh }).done(function (res) {
            var unit = res.base_unit || '';
            var have = {}, html = '';
            (res.rows || []).forEach(function (r) {
                var k = kk(r, r.warehouse_id);
                have[k] = (have[k] || 0) + n(r.base_qty);
            });
            (res.rows || []).forEach(function (r) {
                var k = kk(r, r.warehouse_id), cls = '', tag = '';
                if (need[k] !== undefined) {
                    var enough = have[k] + 0.0005 >= need[k];
                    cls = enough ? 'is-picked' : 'is-short';
                    tag = '<span class="bstk-tag ' + (enough ? 'ok' : 'bad') + '">Picked ' + q(need[k]) + (enough ? '' : ' - short') + '</span>';
                }
                html += '<tr class="' + cls + '"><td>' + esc(r.warehouse) + '</td>' +
                    '<td>' + (r.batch ? '<span class="bstk-batch">' + esc(r.batch) + '</span>' : '<span class="bstk-muted">No batch</span>') + tag + '</td>' +
                    '<td>' + fmt(r.expiry) + left(r.expiry) + '</td>' +
                    '<td class="num">' + q(r.base_qty) + ' <span class="bstk-muted">' + esc(unit) + '</span></td></tr>';
            });
            var missing = [];
            Object.keys(need).forEach(function (k) {
                if (have[k] === undefined) {
                    var p = (byWh ? k.substring(k.indexOf('#') + 1) : k).split('|');
                    missing.push(p[0] + (p[1] ? ' (exp ' + fmt(p[1]) + ')' : '') + (needWh[k] ? ' in ' + needWh[k] : ''));
                    html = '<tr class="is-missing"><td' + (needWh[k] ? '>' + esc(needWh[k]) : ' class="bstk-muted">-') + '</td><td><span class="bstk-batch">' + esc(p[0]) + '</span>' +
                           '<span class="bstk-tag bad">Picked ' + q(need[k]) + ' - not in stock</span></td><td>' + fmt(p[1]) +
                           '</td><td class="num">0</td></tr>' + html;
                }
            });
            $('#bstkRows').html(html || '<tr><td colspan="4" class="bstk-muted">No stock for this product' + (wh ? ' in this warehouse' : '') + '.</td></tr>');
            if (Object.keys(need).length) {
                var short = Object.keys(need).filter(function (k) { return (have[k] || 0) + 0.0005 < need[k]; });
                $('#bstkNote').html(short.length
                    ? '<div class="bstk-note bad">The picked batch' + (short.length > 1 ? 'es are' : ' is') + ' not (fully) in stock' + (wh ? ' in this warehouse' : '') +
                      (missing.length ? ': ' + esc(missing.join(', ')) : '') + '. Only the picked batch can be invoiced - correct the stock or the picking.</div>'
                    : '<div class="bstk-note ok">The picked batches are in stock - the invoice will stock them out.</div>');
            }
        }).fail(function () {
            $('#bstkRows').html('<tr><td colspan="4" class="bstk-muted">Could not load stock.</td></tr>');
        });
    });
    $(document).on('click', '#bstkModal .bstk-close, #bstkModal', function (e) { if (e.target === this) close(); });
    $(document).on('keydown', function (e) { if (e.key === 'Escape') close(); });
    $(document).on('keydown', '.js-batch-stock', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); $(this).trigger('click'); } });
})();
</script>
