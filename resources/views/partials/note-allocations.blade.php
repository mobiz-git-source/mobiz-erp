{{-- (2026-11-18) "How was this note used" for credit / debit notes (customer and supplier).
     @include('partials.note-allocations') once on the list page, then a button:
     onclick="noteAllocations('customer-credit', {{ $row->id }})"   (kinds: customer-credit, customer-debit, supplier-credit, supplier-debit)
     Data: MobizErpController@notes_allocations. --}}
<div class="modal fade ap-md" id="noteAllocModal" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-xl" role="document"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Allocations — <span id="noteAllocRef"></span></h5><button type="button" class="close" data-dismiss="modal" data-bs-dismiss="modal"><span>&times;</span></button></div>
    <div class="modal-body"><div id="noteAllocContent">Loading…</div></div>
  </div></div>
</div>
<script>
function noteAllocations(kind, id) {
  var URL0 = @json(url('note-allocations')), UNDO0 = @json(url('credit-allocation')), CSRF = @json(csrf_token()), DEC = {{ (int) ($currencyDecimals ?? 2) }};
  var box = document.getElementById('noteAllocContent');
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var f = function (v) { return Number(v || 0).toLocaleString(undefined, { minimumFractionDigits: DEC, maximumFractionDigits: DEC }); };
  document.getElementById('noteAllocRef').textContent = '';
  box.innerHTML = 'Loading…';
  $('#noteAllocModal').modal('show');
  fetch(URL0 + '/' + kind + '/' + id, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
    .then(function (r) { return r.json().catch(function () { throw new Error('HTTP ' + r.status); }).then(function (j) { if (!r.ok || !j.success) throw new Error(j.message || ('HTTP ' + r.status)); return j; }); })
    .then(function (d) {
      document.getElementById('noteAllocRef').textContent = d.no + ' · ' + d.party;
      var h = '<div style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin-bottom:14px">' +
        [['Date', d.date], ['Total', f(d.total)], [d.usedLabel, f(d.used)], ['Still open', f(d.open)]].map(function (t) {
          return '<div style="border:1px solid #e5e7eb;border-radius:10px;padding:8px 12px"><div style="font-size:.66rem;font-weight:800;text-transform:uppercase;letter-spacing:.05em;color:#6b7280">' + esc(t[0]) + '</div><div style="font-weight:800;font-size:1rem">' + esc(t[1]) + '</div></div>';
        }).join('') + '</div>';
      if (d.status === 'Draft') {
        h += (d.planned && d.planned.length)
          ? '<p style="margin:0 0 8px;color:#92400e"><b>Draft:</b> planned allocation, applied when the note is confirmed.</p><table class="table table-sm"><thead><tr><th>Item</th><th class="text-right">Amount</th></tr></thead><tbody>' +
            d.planned.map(function (p) { return '<tr><td>' + esc(p.against) + '</td><td class="text-right">' + f(p.amount) + '</td></tr>'; }).join('') + '</tbody></table>'
          : '<p class="text-muted">Draft — nothing allocated yet.</p>';
      } else if (d.status === 'Cancelled') {
        h += '<p style="color:#b91c1c;margin:0 0 8px">This note is cancelled.</p>';
      }
      if (!d.rows.length) {
        if (d.status === 'Confirmed') h += '<p class="text-muted" style="margin:0">Nothing allocated yet' + (d.open > 0 ? ' — the full amount is still open.' : '.') + '</p>';
      } else {
        // (2026-11-18) a customer credit allocation can be undone from here (same as on Advance allocation).
        // Undo works on the whole voucher (every line of it), so it is shown once per voucher above the table.
        var undoable = kind.indexOf('customer-') === 0, vouchers = {};
        d.rows.forEach(function (r) {
          if (!undoable || !r.active || r.kind !== 'Credit allocation') return;
          var v = vouchers[r.voucher] || (vouchers[r.voucher] = { n: 0, amt: 0 });
          v.n++; v.amt += Number(r.amount || 0);
        });
        Object.keys(vouchers).forEach(function (vno) {
          var v = vouchers[vno];
          h += '<form method="POST" action="' + esc(UNDO0 + '/' + encodeURIComponent(vno) + '/undo') + '" style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin:0 0 10px;padding:8px 12px;border:1px solid #fecaca;background:#fef2f2;border-radius:10px" onsubmit="return confirm(\'Undo ' + esc(vno) + '? All ' + v.n + ' line(s) are undone and the credit and invoices are open again.\')">' +
            '<input type="hidden" name="_token" value="' + esc(CSRF) + '"><input type="hidden" name="back" value="1">' +
            '<span style="font-size:.82rem"><b>' + esc(vno) + '</b> · ' + v.n + ' line' + (v.n === 1 ? '' : 's') + ' · ' + f(v.amt) + ' — undo removes all of them</span>' +
            '<input type="text" name="cancel_reason" class="form-control form-control-sm" placeholder="Reason to undo" required maxlength="255" style="flex:1;min-width:180px">' +
            '<button type="submit" class="btn btn-sm btn-outline-danger">Undo ' + esc(vno) + '</button></form>';
        });
        h += '<table class="table table-sm" style="font-size:.82rem"><thead><tr><th>Date</th><th>Type</th><th>Voucher</th><th>Against / settled</th><th class="text-right">Amount</th><th>Note</th></tr></thead><tbody>' +
          d.rows.map(function (r) {
            return '<tr' + (r.active ? '' : ' style="color:#9ca3af"') + '><td style="white-space:nowrap">' + esc(r.date) + '</td><td>' + esc(r.kind) + '</td><td><b>' + esc(r.voucher) + '</b></td><td>' + esc(r.against) +
              '</td><td class="text-right"' + (r.active ? '' : ' style="text-decoration:line-through"') + '>' + f(r.amount) + '</td><td style="font-size:.76rem">' + esc(r.note) + (r.by ? ' <span class="text-muted">· ' + esc(r.by) + '</span>' : '') + '</td></tr>';
          }).join('') +
          '</tbody><tfoot><tr><th colspan="4">' + esc(d.usedLabel) + ' (active only)</th><th class="text-right">' + f(d.used) + '</th><th></th></tr></tfoot></table>';
      }
      box.innerHTML = h;
    })
    .catch(function (err) { box.innerHTML = '<p style="color:#dc2626">' + esc(err.message) + '</p>'; });
}
</script>
