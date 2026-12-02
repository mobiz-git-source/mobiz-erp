{{-- Shared page style for modernized screens (2026-11-05).
     Use: @include('partials.mz-style') and wrap the page in
     <div class="main-panel mz-panel"><div class="content-wrapper"><div class="mz"> ... </div></div></div> --}}
<style>
  .main-panel.mz-panel { flex:1 1 auto; width:auto !important; min-width:0; }
  .mz-panel > .content-wrapper { padding:10px !important; background:#f4f5fa !important; }
  /* the colours come from the Mobiz look (partials.mz-shell :root): change them there */
  .mz { --ink:var(--mz-ink); --muted:var(--mz-muted); --line:var(--mz-line); --soft:var(--mz-soft); --accent:var(--mz-accent);
        --good:var(--mz-good); --good-soft:var(--mz-good-soft); --bad:var(--mz-bad); --bad-soft:var(--mz-bad-soft); --amber:var(--mz-amber); --amber-soft:var(--mz-amber-soft);
        width:100%; color:var(--ink); font-variant-numeric:tabular-nums; }
  .mz *, .mz *::before, .mz *::after { box-sizing:border-box; }
  .mz a { text-decoration:none; }
  .mz-hero { border-radius:14px; padding:16px 20px; margin-bottom:10px; color:#fff; display:flex; flex-wrap:wrap; gap:10px 16px; align-items:flex-start; justify-content:space-between;
             background: radial-gradient(120% 140% at 100% 0%, #8b7cff 0%, rgba(139,124,255,0) 55%), linear-gradient(135deg, #3730a3 0%, #4f46e5 55%, #6d5dfc 100%); }
  .mz-hero h1 { margin:0; font-size:1.3rem; font-weight:700; color:#fff !important; }
  .mz-hero p { margin:3px 0 0; font-size:.84rem; color:#fff !important; opacity:.9; }
  .mz-hero .mz-right { margin-left:auto; display:flex; gap:8px; align-items:center; }
  .mz-hb { display:inline-flex; align-items:center; gap:6px; height:34px; padding:0 13px; border-radius:10px; font-size:.8rem; font-weight:600;
           background:rgba(255,255,255,.14); border:1px solid rgba(255,255,255,.3); color:#fff !important; }
  .mz-hb:hover { background:rgba(255,255,255,.24); }
  .mz-hb.solid { background:#fff; color:#3730a3 !important; border-color:#fff; }
  /* (2026-11-16) every button in the title bar has the same size and shape (New, Back, Export, Copy ...):
     main action = white (solid), the others = see-through outline */
  .mz-hero .mz-right > a, .mz-hero .mz-right > button, .mz-hero .mz-right > form > button, .mz-hero .mz-right > form > a,
  .mz-hero .mz-right > .btn-group > .btn, .mz-hero .mz-right > .dropdown > .btn, .mz-hero .mz-right > span > a {
    display:inline-flex !important; align-items:center; justify-content:center; gap:6px; height:34px !important; min-height:34px;
    padding:0 13px !important; margin:0 !important; border-radius:10px !important; font-size:.8rem !important; font-weight:600 !important;
    line-height:1 !important; white-space:nowrap; box-shadow:none !important; vertical-align:middle; text-decoration:none; }
  .mz-hero .mz-right > a i, .mz-hero .mz-right > button i, .mz-hero .mz-right form > button i { font-size:15px !important; line-height:1; }
  .mz-hero .mz-right > .btn:not(.solid):not(.btn-danger), .mz-hero .mz-right > form > .btn:not(.solid):not(.btn-danger) {
    background:rgba(255,255,255,.14) !important; border:1px solid rgba(255,255,255,.3) !important; color:#fff !important; }
  .mz-hero .mz-right > .btn:not(.solid):hover, .mz-hero .mz-right > form > .btn:not(.solid):hover { background:rgba(255,255,255,.24) !important; }
  .mz-hero .mz-right .btn.btn-back { background:rgba(255,255,255,.14) !important; border:1px solid rgba(255,255,255,.3) !important; color:#fff !important; }
  .mz-hero .mz-right .btn.btn-back:hover { background:rgba(255,255,255,.24) !important; }
  .mz-hero .mz-right > form { display:inline-flex; margin:0; }
  .mz-card { background:#fff; border:1px solid var(--line); border-radius:14px; }
  .mz-alert { border-radius:10px; padding:9px 14px; font-size:.84rem; margin-bottom:10px; border:1px solid; }
  .mz-alert.ok { background:var(--good-soft); border-color:#c8ecda; color:var(--good); }
  .mz-alert.err { background:var(--bad-soft); border-color:#f6d0d0; color:var(--bad); }
  .mz-alert.info { background:#eef0ff; border-color:#d9dcfb; color:#3730a3; }
  .mz-alert ul { margin:4px 0 0; padding-left:18px; }
  .pill { display:inline-block; font-size:.68rem; font-weight:700; padding:2px 9px; border-radius:999px; white-space:nowrap; line-height:1.5; }
  .pill.ok { background:var(--good-soft); color:var(--good); }
  .pill.cancel { background:var(--bad-soft); color:var(--bad); }
  .mz-btn { display:inline-flex; align-items:center; gap:5px; height:26px; padding:0 10px; border-radius:7px; font-size:.74rem; font-weight:600; cursor:pointer;
            border:1px solid #e3e7ef; background:#fff; color:#334155 !important; line-height:1; }
  .mz-btn:hover { border-color:#c9cdf8; color:var(--accent) !important; }
  .mz-btn.warn { color:var(--bad) !important; border-color:#f3d3d3; }
  .mz-btn.warn:hover { background:var(--bad-soft); }
  .mz-sub { font-size:.7rem; color:var(--muted); font-weight:400; margin-top:1px; }
  .mz-modal .modal-content { border:0; border-radius:14px; overflow:hidden; box-shadow:0 24px 60px -20px rgba(30,27,58,.4); }
  .mz-modal .modal-header { background:linear-gradient(135deg, #3730a3, #4f46e5); border:0; padding:14px 18px; }
  .mz-modal .modal-title { color:#fff; font-size:1rem; font-weight:700; }
  .mz-modal .close, .mz-modal .btn-close { color:#fff; opacity:.85; text-shadow:none; background:none; border:0; font-size:1.4rem; line-height:1; }
  .mz-modal .modal-body { padding:16px 18px 6px; }
  .mz-modal label { font-size:.68rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:#8a93a3; margin-bottom:4px; }
  .mz-modal .form-control { border-radius:10px; border:1px solid #e3e7ef; font-size:.88rem; }
  .mz-modal .modal-footer { border:0; padding:8px 18px 16px; }
  .mz-modal .modal-footer .btn { border-radius:10px; font-weight:600; font-size:.84rem; padding:8px 16px; }
  /* lists, tiles, tables */
  .mz-kpis { display:grid; grid-template-columns:repeat(auto-fit, minmax(170px, 1fr)); gap:10px; margin-bottom:10px; }
  .mz-kpi { background:#fff; border:1px solid var(--line); border-radius:12px; padding:10px 13px; }
  .mz-kpi span { display:block; font-size:.66rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); }
  .mz-kpi b { display:block; font-size:1.12rem; margin-top:2px; }
  .mz-kpi small { color:var(--muted); font-size:.74rem; }
  .mz-kpi.amber b { color:var(--amber); } .mz-kpi.good b { color:var(--good); }
  .mz-card-h { display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:8px; padding:10px 14px; border-bottom:1px solid var(--line); }
  .mz-card-h h3 { margin:0; font-size:.92rem; font-weight:700; }
  .mz-card-h small { color:var(--muted); font-size:.74rem; }
  .mz-search { height:32px; width:240px; max-width:100%; border:1px solid #e3e7ef; border-radius:9px; padding:0 11px; font-size:.8rem; outline:none; }
  .mz-search:focus { border-color:var(--mz-focus-border); box-shadow:var(--mz-focus-ring); }
  .mz-scroll { overflow-x:auto; }
  .mz-tbl { width:100%; border-collapse:collapse; font-size:.82rem; }
    .mz-tbl th { text-align:left; font-size:var(--mz-th-size); letter-spacing:.05em; text-transform:uppercase; color:var(--mz-th-color); font-weight:700;
               padding:8px 10px; border-bottom:1px solid var(--line); background:var(--soft); white-space:normal; line-height:1.3; }
  .mz-tbl td { padding:6px 10px; line-height:1.35; border-bottom:1px solid #f1f2f6; vertical-align:middle; white-space:normal; overflow-wrap:break-word; }
  /* (2026-11-16) text wraps so tables fit the page; numbers (mzf-n), dates and buttons stay on one line */
  .mz-tbl td.n, .mz-tbl td.num, .mz-tbl td.mzf-n, .mz-tbl td:has(> .btn), .mz-tbl td:has(> a > i), .mz-tbl td .btn { white-space:nowrap; }
  table.mz-tbl.dataTable { width:100% !important; }
  .mz-tbl tbody tr:hover td { background:#fafaff; }
  .mz-tbl .n { text-align:right; }
  .mz-tbl .no { color:var(--muted); width:40px; }
  .mz-tbl .wrap { white-space:normal; min-width:180px; }
  .mz-tbl tfoot td { font-weight:700; background:#fafbff; border-top:1px solid var(--line); border-bottom:none; padding:8px 10px; }
  .mz-tbl .neg { color:var(--bad); } .mz-tbl .pos { color:var(--good); }
  .mz-note { display:block; font-size:.7rem; color:var(--muted); font-weight:400; white-space:normal; margin-top:1px; }
  .pill.posted { background:var(--good-soft); color:var(--good); }
  .pill.draft { background:var(--amber-soft); color:var(--amber); }
  .mz-act { display:inline-flex; gap:6px; align-items:center; }
  .mz-act form { margin:0; display:inline; }
  .mz-btn.pri { background:var(--accent); border-color:var(--accent); color:#fff !important; }
  .mz-btn.pri:hover { filter:brightness(1.07); color:#fff !important; }
  .mz-btn.del { color:var(--bad) !important; border-color:#f3d3d3; }
  .mz-btn.del:hover { background:var(--bad-soft); }
  .mz-empty { text-align:center; color:var(--muted); padding:26px 10px !important; }
  /* (2026-11-07) number inputs: no spinner arrows on any amount / qty field */
  input[type=number]::-webkit-outer-spin-button,
  input[type=number]::-webkit-inner-spin-button { -webkit-appearance:none; margin:0; }
  input[type=number] { -moz-appearance:textfield; appearance:textfield; }
  /* (2026-11-25) select2 boxes: text centred and lined up with the other inputs, whatever the theme's padding */
  .mz .select2-container .select2-selection--single { display:flex !important; align-items:center !important; padding:0 !important; }
  .mz .select2-container .select2-selection--single .select2-selection__rendered { flex:1; min-width:0; line-height:1.3 !important; padding:0 30px 0 10px !important; margin:0 !important;
    text-align:left; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; color:#1f2937; }
  .mz .select2-container .select2-selection--single .select2-selection__placeholder { color:#6b7280; }
  .mz .select2-container .select2-selection--single .select2-selection__arrow { height:100% !important; top:0 !important; right:6px !important; }
  .mz .select2-container .select2-selection--single .select2-selection__clear { margin-right:4px; }
</style>
<script>
  // (2026-11-07) mouse wheel over a focused number field must not change the amount
  document.addEventListener('wheel', function (e) {
    var t = document.activeElement;
    if (t && t.type === 'number' && t === e.target) { t.blur(); }
  }, { passive: true });
</script>
