<style>
  .main-panel.bt-panel { flex:1 1 auto; width:auto !important; min-width:0; }
  .bt-panel > .content-wrapper { padding:10px !important; background:#f4f5fa !important; }
  .bt { --ink:#111827; --muted:var(--mz-muted); --line:#e8eaf0; --soft:#f6f7fb; --accent:var(--mz-accent);
        --good:#12805c; --good-soft:#e6f6ef; --bad:#c2362f; --bad-soft:#fdecec; --amber:#a86b0f; --amber-soft:#fff4dd;
        width:100%; color:var(--ink); font-variant-numeric:tabular-nums; }
  .bt *, .bt *::before, .bt *::after { box-sizing:border-box; }
  .bt a { text-decoration:none; }
  .bt-hero { border-radius:14px; padding:16px 20px; margin-bottom:10px; color:#fff; display:flex; flex-wrap:wrap; gap:10px 16px; align-items:flex-start; justify-content:space-between;
             background: radial-gradient(120% 140% at 100% 0%, #8b7cff 0%, rgba(139,124,255,0) 55%), linear-gradient(135deg, #3730a3 0%, #4f46e5 55%, #6d5dfc 100%); }
  .bt-hero h1 { margin:0; font-size:1.3rem; font-weight:700; color:#fff !important; }
  .bt-hero p { margin:3px 0 0; font-size:.84rem; color:#fff !important; opacity:.9; }
  .bt-hero .bt-right { margin-left:auto; display:flex; gap:8px; align-items:center; }
  .bt-hb { display:inline-flex; align-items:center; gap:6px; height:34px; padding:0 13px; border-radius:10px; font-size:.8rem; font-weight:600;
           background:rgba(255,255,255,.14); border:1px solid rgba(255,255,255,.3); color:#fff !important; }
  .bt-hb:hover { background:rgba(255,255,255,.24); }
  .bt-hb.solid { background:#fff; color:#3730a3 !important; border-color:#fff; }
  .bt-card { background:#fff; border:1px solid var(--line); border-radius:14px; }
  .bt-alert { border-radius:10px; padding:9px 14px; font-size:.84rem; margin-bottom:10px; border:1px solid; }
  .bt-alert.ok { background:var(--good-soft); border-color:#c8ecda; color:var(--good); }
  .bt-alert.err { background:var(--bad-soft); border-color:#f6d0d0; color:var(--bad); }
  .bt-alert.info { background:#eef0ff; border-color:#d9dcfb; color:#3730a3; }
  .bt-alert ul { margin:4px 0 0; padding-left:18px; }
  .pill { display:inline-block; font-size:.68rem; font-weight:700; padding:2px 9px; border-radius:999px; white-space:nowrap; line-height:1.5; }
  .pill.ok { background:var(--good-soft); color:var(--good); }
  .pill.cancel { background:var(--bad-soft); color:var(--bad); }
  .bt-btn { display:inline-flex; align-items:center; gap:5px; height:26px; padding:0 10px; border-radius:7px; font-size:.74rem; font-weight:600; cursor:pointer;
            border:1px solid #e3e7ef; background:#fff; color:#334155 !important; line-height:1; }
  .bt-btn:hover { border-color:#c9cdf8; color:var(--accent) !important; }
  .bt-btn.warn { color:var(--bad) !important; border-color:#f3d3d3; }
  .bt-btn.warn:hover { background:var(--bad-soft); }
  .bt-sub { font-size:.7rem; color:var(--muted); font-weight:400; margin-top:1px; }
  .bt .modal-content { border:0; border-radius:14px; overflow:hidden; box-shadow:0 24px 60px -20px rgba(30,27,58,.4); }
  .bt-modal .modal-content { border:0; border-radius:14px; overflow:hidden; box-shadow:0 24px 60px -20px rgba(30,27,58,.4); }
  .bt-modal .modal-header { background:linear-gradient(135deg, #3730a3, #4f46e5); border:0; padding:14px 18px; }
  .bt-modal .modal-title { color:#fff; font-size:1rem; font-weight:700; }
  .bt-modal .close, .bt-modal .btn-close { color:#fff; opacity:.85; text-shadow:none; background:none; border:0; font-size:1.4rem; line-height:1; }
  .bt-modal .modal-body { padding:16px 18px 6px; }
  .bt-modal label { font-size:.68rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:#8a93a3; margin-bottom:4px; }
  .bt-modal .form-control { border-radius:10px; border:1px solid #e3e7ef; font-size:.88rem; }
  .bt-modal .modal-footer { border:0; padding:8px 18px 16px; }
  .bt-modal .modal-footer .btn { border-radius:10px; font-weight:600; font-size:.84rem; padding:8px 16px; }
</style>
