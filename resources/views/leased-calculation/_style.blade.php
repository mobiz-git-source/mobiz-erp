<style>
  .main-panel.lp-panel { flex:1 1 auto; width:auto !important; min-width:0; }
  .lp-panel > .content-wrapper { padding:10px !important; background:#f4f5fa !important; }
  .lp { --ink:#111827; --muted:var(--mz-muted); --line:#e8eaf0; --soft:#f6f7fb; --accent:var(--mz-accent);
        --good:#12805c; --good-soft:#e6f6ef; --bad:#c2362f; --bad-soft:#fdecec; --amber:#a86b0f; --amber-soft:#fff4dd;
        width:100%; color:var(--ink); font-variant-numeric:tabular-nums; }
  .lp *, .lp *::before, .lp *::after { box-sizing:border-box; }
  .lp a { text-decoration:none; }
  .lp-hero { border-radius:14px; padding:16px 20px; margin-bottom:10px; color:#fff; display:flex; flex-wrap:wrap; gap:10px 16px; align-items:center; justify-content:space-between;
             background: radial-gradient(120% 140% at 100% 0%, #8b7cff 0%, rgba(139,124,255,0) 55%), linear-gradient(135deg, #3730a3 0%, #4f46e5 55%, #6d5dfc 100%); }
  .lp-hero h1 { margin:0; font-size:1.3rem; font-weight:700; color:#fff !important; }
  .lp-hero p { margin:3px 0 0; font-size:.84rem; color:#fff !important; opacity:.9; }
  .lp-hb { display:inline-flex; align-items:center; gap:6px; height:34px; padding:0 13px; border-radius:10px; font-size:.8rem; font-weight:600;
           background:rgba(255,255,255,.14); border:1px solid rgba(255,255,255,.3); color:#fff !important; }
  .lp-hb:hover { background:rgba(255,255,255,.24); }
  .lp-kpis { display:grid; grid-template-columns:repeat(auto-fit, minmax(170px, 1fr)); gap:10px; margin-bottom:10px; }
  .lp-kpi { background:#fff; border:1px solid var(--line); border-radius:12px; padding:10px 13px; }
  .lp-kpi span { display:block; font-size:.66rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); }
  .lp-kpi b { display:block; font-size:1.12rem; margin-top:2px; }
  .lp-kpi small { color:var(--muted); font-size:.74rem; }
  .lp-kpi.amber b { color:var(--amber); } .lp-kpi.good b { color:var(--good); }
  .lp-card { background:#fff; border:1px solid var(--line); border-radius:14px; overflow:hidden; }
  .lp-card-h { display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:8px; padding:10px 14px; border-bottom:1px solid var(--line); }
  .lp-card-h h3 { margin:0; font-size:.92rem; font-weight:700; }
  .lp-card-h small { color:var(--muted); font-size:.74rem; }
  .lp-search { height:32px; width:240px; max-width:100%; border:1px solid #e3e7ef; border-radius:9px; padding:0 11px; font-size:.8rem; outline:none; }
  .lp-search:focus { border-color:var(--accent); box-shadow:var(--mz-focus-ring); }
  .lp-scroll { overflow-x:auto; }
  .lp-tbl { width:100%; border-collapse:collapse; font-size:.82rem; }
  .lp-tbl th { text-align:left; font-size:var(--mz-th-size); letter-spacing:.05em; text-transform:uppercase; color:var(--mz-th-color); font-weight:700;
               padding:8px 10px; border-bottom:1px solid var(--line); background:var(--soft); white-space:nowrap; }
  .lp-tbl td { padding:6px 10px; line-height:1.35; border-bottom:1px solid #f1f2f6; vertical-align:middle; white-space:nowrap; }
  .lp-tbl tbody tr:hover td { background:#fafaff; }
  .lp-tbl .n { text-align:right; }
  .lp-tbl .no { color:var(--muted); width:40px; }
  .lp-tbl .wrap { white-space:normal; min-width:180px; }
  .lp-tbl tfoot td { font-weight:700; background:#fafbff; border-top:1px solid var(--line); border-bottom:none; padding:8px 10px; }
  .lp-tbl .neg { color:var(--bad); } .lp-tbl .pos { color:var(--good); }
  .lp-note { display:block; font-size:.7rem; color:var(--muted); font-weight:400; white-space:normal; margin-top:1px; }
  .pill { display:inline-block; font-size:.68rem; font-weight:700; padding:2px 9px; border-radius:999px; white-space:nowrap; line-height:1.5; }
  .pill.posted { background:var(--good-soft); color:var(--good); }
  .pill.draft { background:var(--amber-soft); color:var(--amber); }
  .pill.cancel { background:var(--bad-soft); color:var(--bad); }
  .lp-act { display:inline-flex; gap:6px; align-items:center; }
  .lp-act form { margin:0; display:inline; }
  .lp-btn { display:inline-flex; align-items:center; gap:5px; height:26px; padding:0 10px; border-radius:7px; font-size:.74rem; font-weight:600; cursor:pointer;
            border:1px solid #e3e7ef; background:#fff; color:#334155 !important; line-height:1; }
  .lp-btn:hover { border-color:#c9cdf8; color:var(--accent) !important; }
  .lp-btn.pri { background:var(--accent); border-color:var(--accent); color:#fff !important; }
  .lp-btn.pri:hover { filter:brightness(1.07); color:#fff !important; }
  .lp-btn.del { color:var(--bad) !important; border-color:#f3d3d3; }
  .lp-btn.del:hover { background:var(--bad-soft); }
  .lp-alert { border-radius:10px; padding:9px 14px; font-size:.84rem; margin-bottom:10px; border:1px solid; }
  .lp-alert.ok { background:var(--good-soft); border-color:#c8ecda; color:var(--good); }
  .lp-alert.err { background:var(--bad-soft); border-color:#f6d0d0; color:var(--bad); }
  .lp-empty { text-align:center; color:var(--muted); padding:26px 10px !important; }
  /* confirm modal */
  #confirmModal .modal-content { border:0; border-radius:14px; overflow:hidden; box-shadow:0 24px 60px -20px rgba(30,27,58,.4); }
  #confirmModal .modal-header { background:linear-gradient(135deg, #3730a3, #4f46e5); color:#fff; border:0; padding:14px 18px; }
  #confirmModal .modal-title { color:#fff; font-size:1rem; font-weight:700; }
  #confirmModal .btn-close { filter:invert(1); opacity:.8; }
  #confirmModal .modal-body { padding:16px 18px 6px; }
  #confirmModal label { font-size:.68rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:#8a93a3; margin-bottom:4px; }
  #confirmModal .form-control { height:38px; border-radius:10px; border:1px solid #e3e7ef; font-size:.88rem; text-align:right; font-variant-numeric:tabular-nums; }
  #confirmModal .form-control[readonly] { background:#f6f7fb; }
  #confirmModal #grand_total { font-weight:700; color:#111827; }
  #confirmModal .modal-footer { border:0; padding:8px 18px 16px; }
  #confirmModal .modal-footer .btn { border-radius:10px; font-weight:600; font-size:.84rem; padding:8px 16px; }
  #confirmModal .modal-footer .btn-primary { background:#4f46e5; border-color:#4f46e5; }
</style>
