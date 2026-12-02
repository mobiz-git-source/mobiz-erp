{{-- (2026-11-25) shared kit for the group's consolidated reports: styles, period form, Excel export, expand / collapse --}}
<style>
  .gr-t { width:100%; border-collapse:collapse; font-size:.84rem; }
  .gr-t th { position:sticky; top:0; background:#f8f9fc; font-size:.68rem; font-weight:800; text-transform:uppercase; letter-spacing:.04em; color:#6b7280; padding:9px 10px; border-bottom:1px solid #e6e8f0; white-space:nowrap; text-align:right; z-index:1; }
  .gr-t th:first-child, .gr-t td:first-child { text-align:left; position:sticky; left:0; background:#fff; min-width:260px; z-index:1; }
  .gr-t th:first-child { background:#f8f9fc; }
  .gr-t td { padding:6px 10px; border-bottom:1px solid #f2f3f7; text-align:right; white-space:nowrap; font-variant-numeric:tabular-nums; background:#fff; }
  .gr-t th.grp, .gr-t td.grp { background:#f5f3ff; font-weight:700; }
  .gr-t th.elim, .gr-t td.elim { background:#fff7ed; }
  .gr-t tr.sec td { background:#f8f9fc; font-weight:800; cursor:pointer; border-top:1px solid #e6e8f0; }
  .gr-t tr.sec td:first-child::before { content:'▾ '; color:#9ca3af; }
  .gr-t tr.sec.shut td:first-child::before { content:'▸ '; }
  .gr-t tr.ln td:first-child { padding-left:26px; color:#374151; }
  .gr-t tr.tot td { font-weight:800; border-top:2px solid #e6e8f0; background:#eef2ff; }
  .gr-t tr.tot.big td { background:#3730a3; color:#fff; }
  .gr-t tr.ic td { color:#9a3412; }
  .gr-t .neg { color:#b91c1c; } .gr-t tr.tot.big .neg { color:#fecaca; }
  .gr-t .why { color:#9ca3af; cursor:help; font-size:.75rem; }
  .gr-bar { display:flex; gap:8px; align-items:center; flex-wrap:wrap; padding:10px 12px; border-bottom:1px solid #e6e8f0; }
  .gr-bar .fc { height:34px; }
  .gr-note { font-size:.78rem; color:#6b7280; padding:8px 12px; }
  .gr-ok { color:#047857; font-weight:700; } .gr-bad { color:#b91c1c; font-weight:700; }
</style>
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
<script>
  window.grExport = function (tableId, name) {
    try {
      var t = document.getElementById(tableId).cloneNode(true);
      t.querySelectorAll('.why').forEach(function (e) { e.remove(); });
      var wb = XLSX.utils.table_to_book(t, { raw: false });
      XLSX.writeFile(wb, name + '.xlsx');
    } catch (e) { console.error(e); alert('Excel export failed: ' + e.message); }
  };
  document.addEventListener('click', function (e) {
    var tr = e.target.closest('tr.sec[data-k]');
    if (!tr) return;
    tr.classList.toggle('shut');
    document.querySelectorAll('tr.ln[data-p="' + tr.dataset.k + '"]').forEach(function (r) { r.style.display = tr.classList.contains('shut') ? 'none' : ''; });
  });
  window.grAll = function (open) {
    document.querySelectorAll('tr.sec[data-k]').forEach(function (tr) { tr.classList.toggle('shut', !open); });
    document.querySelectorAll('tr.ln[data-p]').forEach(function (r) { r.style.display = open ? '' : 'none'; });
  };
</script>
