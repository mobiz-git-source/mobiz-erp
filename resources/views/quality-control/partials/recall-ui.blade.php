{{-- Shared look for the recall pages (same tokens as the QC dashboard). --}}
<style>
    .rc { --ink:#0f172a; --muted:var(--mz-muted); --line:#e2e8f0; --soft:#f8fafc; --card:#fff;
          --ok:#16a34a; --ok-bg:#dcfce7; --bad:#dc2626; --bad-bg:#fee2e2; --warn:#d97706; --warn-bg:#fef3c7;
          --acc:#2563eb; --acc-bg:#dbeafe; --vio:#7c3aed; --vio-bg:#ede9fe; --cy:#0891b2; --cy-bg:#cffafe;
          font-size:14px; color:var(--ink); }
    .rc, .rc *, .rc *::before, .rc *::after { box-sizing:border-box; }
    .rc .wrap { padding:24px 28px 40px; }
    @media (max-width: 768px) { .rc .wrap { padding:16px; } }

    .rc .head { display:flex; flex-wrap:wrap; justify-content:space-between; align-items:flex-start; gap:12px; margin-bottom:20px; }
    .rc h1 { font-size:22px; font-weight:700; margin:0; letter-spacing:-.01em; display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
    .rc .sub { color:var(--muted); font-size:13px; margin-top:4px; }
    .rc .crumb { font-size:12px; color:var(--muted); margin-bottom:6px; }
    .rc .crumb a { color:var(--muted); text-decoration:none; } .rc .crumb a:hover { color:var(--acc); }
    .rc .actions { display:flex; gap:8px; flex-wrap:wrap; }

    .rc .btn-q { height:38px; border-radius:9px; padding:0 15px; border:1px solid var(--acc); background:var(--acc); color:#fff; font-weight:600;
                 display:inline-flex; align-items:center; gap:6px; text-decoration:none; cursor:pointer; font-size:13px; white-space:nowrap; }
    .rc .btn-q:hover { opacity:.92; text-decoration:none; color:#fff; }
    .rc .btn-q.ghost { background:#fff; color:var(--acc); } .rc .btn-q.ghost:hover { background:var(--acc-bg); color:var(--acc); }
    .rc .btn-q.danger { background:var(--bad); border-color:var(--bad); }
    .rc .btn-q.ok { background:var(--ok); border-color:var(--ok); }
    .rc .btn-q.sm { height:32px; padding:0 11px; font-size:12px; border-radius:8px; }
    .rc .btn-q[disabled] { opacity:.5; cursor:not-allowed; }

    .rc .card-q { background:var(--card); border:1px solid var(--line); border-radius:14px; padding:20px 22px; margin-bottom:20px; }
    .rc .card-q > h3, .rc .card-h h3 { font-size:15px; font-weight:700; margin:0; }
    .rc .card-h { display:flex; justify-content:space-between; align-items:flex-start; gap:12px; flex-wrap:wrap; margin-bottom:14px; }
    .rc .hint { color:var(--muted); font-size:12px; margin-top:2px; }
    .rc .step { display:inline-flex; width:24px; height:24px; border-radius:50%; background:var(--acc); color:#fff; font-size:12px; font-weight:700; align-items:center; justify-content:center; margin-right:8px; }
    .rc .step.off { background:#e2e8f0; color:var(--muted); }

    .rc .kpis { display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:16px; margin-bottom:20px; }
    .rc .kpi { background:var(--card); border:1px solid var(--line); border-radius:12px; padding:14px 16px; position:relative; overflow:hidden; }
    .rc .kpi::before { content:""; position:absolute; left:0; top:0; bottom:0; width:4px; background:var(--k,var(--acc)); }
    .rc .kpi .lbl { color:var(--muted); font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.05em; }
    .rc .kpi .val { font-size:26px; font-weight:700; margin-top:4px; line-height:1.1; font-variant-numeric:tabular-nums; }
    .rc .kpi .meta { font-size:12px; color:var(--muted); margin-top:4px; }

    .rc .pill { display:inline-flex; align-items:center; gap:4px; padding:2px 10px; border-radius:999px; font-size:11px; font-weight:700; white-space:nowrap; }
    .rc .p-Open { background:var(--warn-bg); color:#b45309; } .rc .p-Submitted { background:var(--ok-bg); color:var(--ok); } .rc .p-Within { background:var(--ok-bg); color:var(--ok); }
    .rc .p-Mock { background:var(--acc-bg); color:var(--acc); } .rc .p-Actual { background:var(--bad-bg); color:var(--bad); }
    .rc .p-Pending { background:#f1f5f9; color:var(--muted); } .rc .p-Contacted { background:var(--acc-bg); color:var(--acc); }
    .rc .p-Recovered { background:var(--ok-bg); color:var(--ok); } .rc .p-Not-reachable { background:var(--bad-bg); color:var(--bad); }
    .rc .p-Approved { background:var(--ok-bg); color:var(--ok); } .rc .p-Rejected { background:var(--bad-bg); color:var(--bad); } .rc .p-Hold { background:var(--warn-bg); color:#b45309; }
    .rc .tag { display:inline-block; padding:1px 8px; border-radius:6px; font-size:11px; font-weight:600; background:#f1f5f9; color:var(--muted); }
    .rc .batch { font-family:ui-monospace,SFMono-Regular,Menlo,monospace; font-size:12px; background:#f1f5f9; border-radius:6px; padding:1px 7px; white-space:nowrap; }

    .rc table.t { width:100%; border-collapse:collapse; font-size:13px; }
    .rc table.t th { text-align:left; color:var(--mz-th-color); font-weight:700; font-size:11px; text-transform:uppercase; letter-spacing:.05em; padding:9px 10px; border-bottom:1px solid var(--line); white-space:nowrap; background:var(--soft); }
    .rc table.t td { padding:9px 10px; border-bottom:1px solid #f1f5f9; vertical-align:middle; }
    .rc table.t tbody tr:hover td { background:#fafcff; }
    .rc table.t .num, .rc table.t th.num { text-align:right; font-variant-numeric:tabular-nums; }
    .rc table.t td.nw { white-space:nowrap; }
    .rc .tbl-wrap { overflow:auto; border:1px solid var(--line); border-radius:10px; }
    .rc .tbl-wrap table.t th:first-child, .rc .tbl-wrap table.t td:first-child { padding-left:14px; }

    .rc .bar { height:8px; background:#eef2f7; border-radius:99px; overflow:hidden; }
    .rc .bar > span { display:block; height:100%; border-radius:99px; background:var(--ok); transition:width .4s; }
    .rc .bar.lg { height:12px; }

    .rc label.f { display:block; font-size:12px; font-weight:700; color:#334155; margin:0 0 5px; }
    .rc label.f .req { color:var(--bad); }
    .rc .in, .rc select.in, .rc textarea.in { width:100%; border:1px solid #cbd5e1; border-radius:9px; padding:8px 11px; font-size:13px; background:#fff; color:var(--ink); }
    .rc .in:focus { outline:none; border-color:var(--acc); box-shadow:0 0 0 3px var(--acc-bg); }
    .rc textarea.in { min-height:64px; resize:vertical; font-family:inherit; line-height:1.45; }
    .rc .in { font-family:inherit; }
    .rc .in[disabled], .rc .in[readonly] { background:var(--soft); color:var(--muted); }
    .rc .grid2 { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:14px 18px; }
    .rc .grid3 { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:14px 18px; }
    .rc .span2 { grid-column:span 2; } .rc .span3 { grid-column:1 / -1; }
    @media (max-width: 900px) { .rc .grid2, .rc .grid3 { grid-template-columns:1fr; } .rc .span2, .rc .span3 { grid-column:auto; } }
    .rc .fs { border-top:1px solid var(--line); margin:20px 0 14px; padding-top:16px; font-size:12px; font-weight:700; color:var(--muted); text-transform:uppercase; letter-spacing:.05em; }

    .rc .seg { display:inline-flex; border:1px solid #cbd5e1; border-radius:10px; padding:3px; background:var(--soft); gap:3px; }
    .rc .seg label { margin:0; padding:7px 16px; border-radius:8px; cursor:pointer; font-weight:600; font-size:13px; color:var(--muted); display:flex; align-items:center; gap:6px; }
    .rc .seg input { display:none; }
    .rc .seg input:checked + span { color:inherit; }
    .rc .seg label.on { background:#fff; color:var(--ink); box-shadow:0 1px 3px rgba(15,23,42,.12); }

    .rc .alert-q { border-radius:10px; padding:12px 14px; font-size:13px; margin-bottom:16px; display:flex; gap:10px; align-items:flex-start; }
    .rc .alert-q i { font-size:18px; line-height:1; }
    .rc .alert-q.ok { background:var(--ok-bg); color:#166534; } .rc .alert-q.bad { background:var(--bad-bg); color:#991b1b; }
    .rc .alert-q.warn { background:var(--warn-bg); color:#92400e; } .rc .alert-q.info { background:var(--acc-bg); color:#1e40af; }

    .rc .empty { color:var(--muted); text-align:center; padding:36px 10px; }
    .rc .empty .big { font-size:40px; color:#cbd5e1; display:block; margin-bottom:8px; }
    .rc .muted { color:var(--muted); }
    .rc a.lnk { color:var(--acc); font-weight:600; text-decoration:none; } .rc a.lnk:hover { text-decoration:underline; }
    .rc .spin { width:26px; height:26px; border:3px solid var(--acc-bg); border-top-color:var(--acc); border-radius:50%; animation:rcspin .8s linear infinite; margin:0 auto 10px; }
    @keyframes rcspin { to { transform:rotate(360deg) } }

    .rc .tabs { display:flex; gap:4px; border-bottom:1px solid var(--line); margin:-6px 0 16px; overflow-x:auto; }
    .rc .tab { padding:10px 14px; border:0; background:none; color:var(--muted); font-weight:600; border-bottom:2px solid transparent; cursor:pointer; white-space:nowrap; font-size:13px; }
    .rc .tab.on { color:var(--acc); border-bottom-color:var(--acc); }
    .rc .tab .n { background:#f1f5f9; border-radius:99px; padding:1px 7px; font-size:11px; margin-left:4px; }
    .rc .pane { display:none; } .rc .pane.on { display:block; }

    .rc .mdl { position:fixed; inset:0; background:rgba(15,23,42,.45); z-index:2000; display:none; align-items:flex-start; justify-content:center; padding:8vh 16px; }
    .rc .mdl.on { display:flex; }
    .rc .mdl-box { background:#fff; border-radius:14px; width:min(520px,100%); box-shadow:0 20px 50px rgba(0,0,0,.25); }
    .rc .mdl-h { display:flex; justify-content:space-between; align-items:center; padding:16px 20px; border-bottom:1px solid var(--line); }
    .rc .mdl-h h3 { font-size:17px; font-weight:700; margin:0; }
    .rc .mdl-b { padding:18px 20px; } .rc .mdl-f { padding:14px 20px; border-top:1px solid var(--line); display:flex; justify-content:flex-end; gap:8px; }
    .rc .mdl-x { border:0; background:#f1f5f9; width:32px; height:32px; border-radius:8px; font-size:20px; line-height:1; cursor:pointer; color:var(--muted); }
</style>
