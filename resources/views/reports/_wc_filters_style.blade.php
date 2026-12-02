{{-- shared filter / table bits of the work center batch cost and productivity reports --}}
<style>
  .wc-f { display:flex; flex-wrap:wrap; gap:8px; align-items:flex-end; padding:12px 14px; }
  .wc-f label { display:block; font-size:.64rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); margin-bottom:3px; }
  .wc-f .fc { height:34px; border:1px solid #e3e7ef; border-radius:9px; padding:0 10px; font-size:.82rem; background:#fff; min-width:150px; }
  .wc-f .fc:focus { outline:none; border-color:var(--accent); }
  .wc-f .act { display:flex; gap:6px; margin-left:auto; }
  .wc-f .mz-btn { height:34px; }
  .mz-tbl tfoot td { font-weight:700; background:#f6f7fb; border-top:2px solid var(--line); white-space:nowrap; }
  .mz-tbl td.cost { color:var(--good); font-weight:600; }
  .wc-muted { color:var(--muted); }
</style>
