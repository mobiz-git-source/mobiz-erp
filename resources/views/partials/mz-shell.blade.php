{{-- (2026-11-16) Modern app shell: top bar + sidebar. Included once from layouts.layout (in <head>).
     Sidebar width stays 235px (the width every page's .main-panel is sized against). --}}
<style>
  /* ====================================================================================================================
     (2026-11-20) MOBIZ LOOK: the ONE place to change it. Every ERP page loads this (layouts.layout <head>), and the
     shared styles (partials.mz-style, partials.mz-skin) and the pages' own styles use these names, so a change here
     reaches every page. Pages must not hard-code these colours / sizes: use var(--mz-...) instead.
     ==================================================================================================================== */
  :root {
    --mz-accent:#4f46e5;          /* buttons, links, active items, focus border */
    --mz-ink:#111827;             /* main text */
    --mz-muted:#64748b;           /* secondary text (hints, small labels) */
    --mz-line:#e8eaf0;            /* borders, dividers */
    --mz-soft:#f6f7fb;            /* light backgrounds */
    --mz-th-color:#475569;        /* table headings */
    --mz-th-size:.68rem;
    --mz-th-bg:#f8f9fc;
    --mz-label-color:#475569;     /* small uppercase field labels */
    --mz-focus-border:var(--mz-accent);                     /* a box / dropdown with the cursor in it */
    --mz-focus-ring:0 0 0 3px rgba(79,70,229,.12);
    --mz-good:#12805c; --mz-good-soft:#e6f6ef; --mz-bad:#c2362f; --mz-bad-soft:#fdecec; --mz-amber:#a86b0f; --mz-amber-soft:#fff4dd;
    --mz-info:#1d4ed8; --mz-info-soft:#e8efff; --mz-neutral:#475569; --mz-neutral-soft:#eef0f5;
    --mz-pill-size:.72rem;        /* status badges / chips */
  }
  /* every page: status badges (Bootstrap .badge with bg-* / badge-* / text-bg-*) are one soft pill with text in the
     same colour, so no badge can show dark text on a dark background whatever the theme sets. CRM dark mode keeps its own. */
  .badge:not(#crm.dark .badge) { border-radius:999px; font-weight:700; font-size:var(--mz-pill-size); padding:3px 10px; border:0; line-height:1.4; }
  .badge:is(.bg-primary,.bg-info,.badge-primary,.badge-info,.text-bg-primary,.text-bg-info):not(#crm.dark .badge) { background:var(--mz-info-soft) !important; color:var(--mz-info) !important; }
  .badge:is(.bg-success,.badge-success,.text-bg-success):not(#crm.dark .badge) { background:var(--mz-good-soft) !important; color:var(--mz-good) !important; }
  .badge:is(.bg-danger,.badge-danger,.text-bg-danger):not(#crm.dark .badge) { background:var(--mz-bad-soft) !important; color:var(--mz-bad) !important; }
  .badge:is(.bg-warning,.badge-warning,.text-bg-warning):not(#crm.dark .badge) { background:var(--mz-amber-soft) !important; color:var(--mz-amber) !important; }
  .badge:is(.bg-secondary,.bg-dark,.bg-light,.badge-secondary,.badge-dark,.badge-light,.text-bg-secondary,.text-bg-dark,.text-bg-light):not(#crm.dark .badge) { background:var(--mz-neutral-soft) !important; color:var(--mz-neutral) !important; }
  .badge:not(#crm.dark .badge) .text-warning { color:var(--mz-amber) !important; }
  /* every page: date / time boxes. Safari draws them its own way (text at the top, lighter colour, its own height):
     same height, text centred and the normal text colour, like the other boxes */
  input.form-control[type=date], input.form-control[type=datetime-local], input.form-control[type=month], input.form-control[type=time] {
    -webkit-appearance:none; appearance:none; display:flex; align-items:center; line-height:1.2; min-width:0;
  }
  input.form-control[type=date]::-webkit-date-and-time-value, input.form-control[type=datetime-local]::-webkit-date-and-time-value,
  input.form-control[type=month]::-webkit-date-and-time-value, input.form-control[type=time]::-webkit-date-and-time-value { text-align:left; margin:0; }
  input.form-control[type=date]::-webkit-datetime-edit, input.form-control[type=datetime-local]::-webkit-datetime-edit,
  input.form-control[type=month]::-webkit-datetime-edit, input.form-control[type=time]::-webkit-datetime-edit { padding:0; color:var(--mz-ink); line-height:1.2; }
  input.form-control[type=date]::-webkit-datetime-edit-fields-wrapper { padding:0; }
  /* (2026-11-20) one calendar icon at the right of every date box, the same in Safari and Chrome (Safari draws none once the
     box is lined up with the others; Chrome drew its own in the middle). Chrome's own picker button lies invisibly over the
     icon, so a click on the icon still opens the calendar; in Safari a click on the box opens it. */
  input.form-control[type=date], input.form-control[type=datetime-local], input.form-control[type=month] {
    position:relative; padding-right:34px !important; background-repeat:no-repeat !important; background-position:right 10px center !important; background-size:16px 16px !important;
    background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2' stroke-linecap='round'%3E%3Crect x='3' y='4' width='18' height='18' rx='2'/%3E%3Cpath d='M16 2v4M8 2v4M3 10h18'/%3E%3C/svg%3E") !important;
  }
  input.form-control[type=date]::-webkit-calendar-picker-indicator, input.form-control[type=datetime-local]::-webkit-calendar-picker-indicator,
  input.form-control[type=month]::-webkit-calendar-picker-indicator {
    position:absolute; right:0; top:0; width:38px; height:100%; margin:0; padding:0; opacity:0; cursor:pointer; }
  input.form-control[type=date]:disabled, input.form-control[type=date][readonly] { background-image:none !important; }
  /* every page: a dropdown with search (select2: product, supplier, customer ...) looks like a normal box when focused */
  .select2-container--focus .select2-selection, .select2-container--open .select2-selection {
    border-color:var(--mz-focus-border) !important; box-shadow:var(--mz-focus-ring) !important; outline:0 !important;
  }

  :root { --sbw:235px; --tbh:60px; --sh-ink:#111827; --sh-muted:#6b7280; --sh-line:#e8eaf0; --sh-accent:#4f46e5;
          --sb-bg1:#1e1b4b; --sb-bg2:#272366; --sb-text:rgba(255,255,255,.72); --sb-dim:rgba(255,255,255,.45); }
  body { background:#f4f5fa; }

  /* ── top bar ─────────────────────────────────────────────── */
  nav.navbar.mzs-top { position:fixed; top:0; left:0; right:0; height:var(--tbh); padding:0 14px 0 0; display:flex; align-items:center; gap:10px;
    background:#fff; border-bottom:1px solid var(--sh-line); box-shadow:0 1px 2px rgba(17,24,39,.04); z-index:1050; flex-wrap:nowrap; }
  /* logo sits on the white bar (the logo artwork has a white background) */
  .mzs-brand { width:var(--sbw); flex:0 0 var(--sbw); height:var(--tbh); display:flex; align-items:center; justify-content:center;
    background:#fff; border-right:1px solid var(--sh-line); }
  .mzs-logo { display:flex; align-items:center; justify-content:center; height:var(--tbh); padding:0 14px; background:transparent; }
  .mzs-logo img { width:200px; max-width:100%; height:auto; display:block; }
  .mzs-top .navbar-left { display:flex; align-items:center; gap:10px; flex:1 1 auto; min-width:0; margin:0 !important; height:var(--tbh); }
  .mzs-top #store-name-text { font-weight:800; font-size:1.32rem; letter-spacing:-.01em; color:var(--sh-ink); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; line-height:1.2; user-select:none; }
  .mzs-top .navbar-right { display:flex; align-items:center; gap:8px; flex:0 0 auto; }
  .mzs-icon-btn { position:relative; display:inline-flex !important; align-items:center; justify-content:center; width:38px; height:38px; padding:0 !important; margin:0;
    border-radius:10px; border:1px solid transparent; background:transparent; color:#374151 !important; font-size:1.3rem; cursor:pointer; line-height:1; }
  .mzs-icon-btn:hover { background:#f3f4f8; border-color:var(--sh-line); }
  .mzs-top .navbar-toggler { height:38px; margin:0 0 0 8px; }
  .mzs-branch { position:relative; display:inline-flex; align-items:center; gap:6px; height:36px; padding:0 10px; margin:0; border:1px solid var(--sh-line); border-radius:10px;
    background:#f8f9fc; color:#3730a3; font-size:.82rem; font-weight:700; cursor:pointer; text-transform:none; letter-spacing:0; }
  .mzs-branch select { appearance:none; -webkit-appearance:none; border:0 !important; background:transparent !important; color:inherit; font-weight:700; font-size:.82rem;
    padding:0 18px 0 0 !important; margin-right:-16px; cursor:pointer; outline:none; max-width:190px; height:34px; }
  .mzs-branch .mdi-chevron-down { pointer-events:none; color:#8a93a3; }
  .mzs-branch.block { display:flex; width:100%; margin:6px 0 8px; }
  .mzs-branch.block select { max-width:none; flex:1; }
  .notification-dropdown { position:relative; margin:0 !important; }
  .notification-dropdown .nav-link.mzs-icon-btn { padding:0 !important; }
  .mzs-top .notification-badge { position:absolute; top:3px; right:3px; min-width:17px; height:17px; padding:0 4px; border-radius:9px; background:#dc2626; color:#fff;
    font-size:.62rem; font-weight:800; display:flex; align-items:center; justify-content:center; border:2px solid #fff; box-sizing:content-box; }
  .mzs-top .dropdown-toggle::after { display:none !important; }
  .mzs-top ul.navbar-nav-right { margin:0; padding:0; list-style:none; display:flex; align-items:center; }
  .mzs-user { display:inline-flex !important; align-items:center; gap:8px; height:40px; padding:0 8px 0 4px !important; border-radius:999px; border:1px solid var(--sh-line);
    background:#fff; color:var(--sh-ink) !important; }
  .mzs-user:hover { background:#f8f9fc; }
  .mzs-user .username-text { font-size:.84rem; font-weight:700; color:var(--sh-ink); max-width:160px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
  .mzs-user .mdi-chevron-down { color:#8a93a3; font-size:1rem; }
  .mzs-avatar { display:inline-flex; align-items:center; justify-content:center; width:30px; height:30px; border-radius:50%; flex:0 0 auto;
    background:linear-gradient(135deg,#4f46e5,#7c6cff); color:#fff; font-size:.72rem; font-weight:800; letter-spacing:.02em; }
  .mzs-avatar.lg { width:40px; height:40px; font-size:.9rem; }
  .mzs-menu { border:1px solid var(--sh-line) !important; border-radius:12px !important; box-shadow:0 12px 32px rgba(17,24,39,.14) !important; padding:6px !important; margin-top:8px !important; }
  .mzs-menu .dropdown-item { display:flex; align-items:center; gap:8px; border-radius:8px; padding:8px 10px; font-size:.84rem; font-weight:600; color:#374151; width:100%; background:none; border:0; text-align:left; }
  .mzs-menu .dropdown-item:hover { background:#f3f4f8; color:var(--sh-ink); }
  .mzs-menu .dropdown-item i { font-size:1.05rem; color:#8a93a3; }
  .mzs-menu .mzs-out, .mzs-menu .mzs-out i { color:#c2362f !important; }
  .mzs-usermenu { min-width:250px; }
  .mzs-menu-who { display:flex; align-items:center; gap:10px; padding:8px 10px 10px; margin-bottom:4px; border-bottom:1px solid var(--sh-line); }
  .mzs-menu-who b { display:block; font-size:.88rem; color:var(--sh-ink); }
  .mzs-menu-who small { display:block; font-size:.74rem; color:var(--sh-muted); }
  .notification-menu.mzs-menu { min-width:340px; max-height:440px; overflow-y:auto; padding:0 !important; }
  .mzs-menu-head { position:sticky; top:0; z-index:1; background:#fff; display:flex; align-items:center; justify-content:space-between; padding:11px 14px; border-bottom:1px solid var(--sh-line); }
  .mzs-menu-head b { font-size:.9rem; color:var(--sh-ink); }
  .mzs-menu-head button { border:0; background:none; padding:0 0 0 10px; font-size:.76rem; font-weight:700; color:var(--sh-accent); cursor:pointer; }
  .mzs-menu-head .clear-all-btn { color:#c2362f !important; }
  .mzs-mobile-only { display:none !important; }

  /* page area */
  .page-body-wrapper { padding-top:var(--tbh); padding-left:0 !important; padding-right:0 !important; border-radius:0 !important; overflow:visible !important; }
  .content-wrapper { margin-left:1px !important; margin-top:1px !important; padding:0 !important; border-radius:0 !important; }

  /* ── sidebar ─────────────────────────────────────────────── */
  #sidebar.sidebar { width:var(--sbw); flex:0 0 var(--sbw); position:sticky; top:var(--tbh); align-self:flex-start; height:calc(100vh - var(--tbh)); min-height:0;
    overflow-y:auto; overflow-x:hidden; padding:0 0 18px; border-radius:0 !important; z-index:1040;
    background:linear-gradient(180deg, var(--sb-bg1) 0%, var(--sb-bg2) 100%) !important; scrollbar-width:thin; scrollbar-color:rgba(255,255,255,.18) transparent; }
  #sidebar::-webkit-scrollbar { width:6px; } #sidebar::-webkit-scrollbar-thumb { background:rgba(255,255,255,.18); border-radius:3px; }
  #sidebar .search-container { position:sticky; top:0; z-index:2; padding:12px 12px 10px; margin:0; background:var(--sb-bg1); }
  #sidebar .mzs-search { position:relative; }
  #sidebar .mzs-search > i { position:absolute; left:10px; top:50%; transform:translateY(-50%); color:var(--sb-dim); font-size:1rem; pointer-events:none; }
  #sidebar .sidebar-search { height:36px; border-radius:10px; padding:0 30px 0 32px; font-size:.82rem; background:rgba(255,255,255,.08) !important;
    border:1px solid rgba(255,255,255,.12) !important; color:#fff !important; box-shadow:none !important; }
  #sidebar .sidebar-search::placeholder { color:var(--sb-dim); }
  #sidebar .sidebar-search:focus { border-color:rgba(165,160,255,.7) !important; background:rgba(255,255,255,.12) !important; }
  #sidebar .mzs-kbd { position:absolute; right:8px; top:50%; transform:translateY(-50%); font-size:.62rem; font-weight:700; color:var(--sb-dim); border:1px solid rgba(255,255,255,.18); border-radius:5px; padding:0 5px; line-height:16px; }
  #sidebar .nav { padding:0 10px; margin:0; flex-wrap:nowrap; }
  #sidebar .nav .nav-item { padding:0; margin:0 0 2px; position:relative; }
  #sidebar .nav .nav-item .nav-link { display:flex !important; align-items:center; gap:10px; height:auto !important; min-height:38px; padding:8px 10px !important; margin:0;
    border-radius:9px !important; color:var(--sb-text) !important; font-size:.84rem; font-weight:600; white-space:normal; line-height:1.3; background:transparent !important; transition:background .15s, color .15s; }
  #sidebar .nav .nav-item .nav-link .menu-title { color:inherit !important; font-size:inherit; font-weight:inherit; flex:1; min-width:0; }
  #sidebar .nav .nav-item .nav-link .mzs-ic { font-size:1.12rem; width:20px; text-align:center; color:rgba(255,255,255,.55); flex:0 0 20px; transition:color .15s; }
  #sidebar .nav .nav-item .nav-link:hover { background:rgba(255,255,255,.08) !important; color:#fff !important; }
  #sidebar .nav .nav-item .nav-link:hover .mzs-ic { color:#fff; }
  /* (2026-11-18) quieter "you are here": an open section is just brighter text (no block); the section of the
     current page gets a coloured icon; the current page gets a bar on the tree line and a soft fade */
  #sidebar .primary-menu > .nav-link[aria-expanded="true"] { color:#fff !important; }
  #sidebar .primary-menu.mzs-cur > .nav-link .mzs-ic { color:#a5a0ff; }
  #sidebar .primary-menu.mzs-cur > .nav-link .menu-title { font-weight:800; }
  #sidebar .mzs-home > .nav-link.active { color:#fff !important; background:linear-gradient(90deg, rgba(124,108,255,.30), rgba(124,108,255,0) 85%) !important; box-shadow:inset 3px 0 0 #a5a0ff; border-radius:0 9px 9px 0 !important; }
  #sidebar .mzs-home > .nav-link.active .mzs-ic { color:#a5a0ff; }
  #sidebar .mzs-chevbtn { display:inline-flex; align-items:center; justify-content:center; width:24px; height:24px; margin-right:-4px; border-radius:6px; cursor:pointer; }
  #sidebar .mzs-chevbtn:hover { background:rgba(255,255,255,.12); color:#fff; }
  #sidebar .mzs-chevbtn .mdi { font-size:1rem; line-height:1; transition:transform .2s; }
  #sidebar .primary-menu > .nav-link.mzs-dashlink[aria-expanded="true"] .mzs-chev { transform:none; }
  #sidebar .primary-menu > .nav-link.mzs-dashlink[aria-expanded="true"] .mzs-chevbtn .mdi { transform:rotate(90deg); }
  #sidebar .mzs-dashic { margin-left:auto; font-size:.85rem; color:rgba(255,255,255,.38); }
  #sidebar .menu-arrow { display:none !important; }
  #sidebar .mzs-chev { margin-left:auto; font-size:1rem; color:var(--sb-dim); transition:transform .2s; }
  #sidebar .primary-menu > .nav-link[aria-expanded="true"] .mzs-chev { transform:rotate(90deg); color:#fff; }
  #sidebar .mzs-count { font-size:.62rem; font-weight:800; color:var(--sb-dim); background:rgba(255,255,255,.08); border-radius:999px; padding:1px 7px; }
  #sidebar .nav.sub-menu { padding:2px 0 6px 20px !important; margin:0 0 0 9px; border-left:1px solid rgba(255,255,255,.12); background:transparent !important; }
  #sidebar .nav.sub-menu .nav-item { margin:0; }
  #sidebar .nav.sub-menu .nav-item::before { display:none !important; content:none !important; }
  #sidebar .nav.sub-menu .nav-item .nav-link { min-height:32px; padding:6px 10px !important; font-size:.8rem; font-weight:500; color:rgba(255,255,255,.66) !important; }
  #sidebar .nav.sub-menu .nav-item .nav-link:hover { color:#fff !important; font-weight:500 !important; background:rgba(255,255,255,.06) !important; }
  #sidebar .nav.sub-menu .nav-item .nav-link.active { color:#fff !important; font-weight:700 !important; position:relative; border:0 !important; box-shadow:none !important;
    background:linear-gradient(90deg, rgba(124,108,255,.26), rgba(124,108,255,0) 90%) !important; border-radius:0 8px 8px 0 !important; }
  #sidebar .nav.sub-menu .nav-item .nav-link.active::before { content:""; position:absolute; left:-21px; top:5px; bottom:5px; width:3px; border-radius:3px; background:#a5a0ff; box-shadow:0 0 8px rgba(165,160,255,.7); }
  #sidebar .nav.sub-menu .nav-item .nav-link.active .mzs-dashic { color:#c7c3ff; }
  #sidebar .mzs-sec { padding:14px 12px 6px; font-size:.62rem; font-weight:800; letter-spacing:.09em; text-transform:uppercase; color:var(--sb-dim); }
  #sidebar .mzs-empty { padding:14px 12px; color:var(--sb-dim); font-size:.8rem; text-align:center; }
  #sidebar mark { background:rgba(250,204,21,.35); color:#fff; padding:0 1px; border-radius:3px; }

  /* desktop: menu hidden by the toggle (remembered per browser) */
  @media (min-width: 769px) {
    body.mzs-sb-off #sidebar.sidebar { display:none !important; }
    body.mzs-sb-off .mzs-brand { width:auto; flex-basis:auto; padding:0 6px 0 0; border-right:0; }
    body.mzs-sb-off .main-panel { width:100% !important; }
  }

  /* ── phone ───────────────────────────────────────────────── */
  @media (max-width: 768px) {
    nav.navbar.mzs-top { padding:0 10px; }
    .mzs-brand { width:auto; flex:0 0 auto; border-right:0; order:2; }
    .mzs-top .navbar-left { order:1; flex:0 0 auto; }
    .mzs-top #store-name-text { display:none; }
    .mzs-top .navbar-right { order:3; margin-left:auto; }
    .mzs-top .navbar-right .mzs-branch, .mzs-top .navbar-nav-right { display:none !important; }
    .mzs-mobile-only { display:inline-flex !important; order:4; }
    .mzs-top .navbar-toggler { margin:0; }
    #sidebar.sidebar { position:fixed; top:var(--tbh); left:calc(-1 * var(--sbw) - 10px); height:calc(100% - var(--tbh)); transition:left .25s ease; z-index:1049; box-shadow:none; }
    #sidebar.sidebar.active { left:0; box-shadow:12px 0 32px rgba(0,0,0,.25); }
    .mobile-logo-dropdown { position:absolute; top:calc(var(--tbh) - 4px); right:8px; left:auto; width:min(300px, calc(100vw - 16px)); background:#fff; z-index:1060; }
    .main-panel { width:100% !important; }
  }

  /* print: only the page */
  @media print {
    nav.navbar.mzs-top, #sidebar.sidebar, #mobileLogoDropdown { display:none !important; }
    .page-body-wrapper { padding-top:0 !important; }
    .main-panel { width:100% !important; }
  }
</style>
