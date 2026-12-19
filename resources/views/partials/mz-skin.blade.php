{{-- (2026-11-16) Modern look for older pages kept inside the mz shell (tools: skin.py).
     Wrap: .mz.mz-skin > .mz-hero + .mz-card > .skin-body (original markup). Restyles bootstrap
     inputs, labels, tables, tabs, select2 and buttons inside; ids, names and scripts are untouched. --}}
<style>
  .mz-skin .skin-body { padding:16px 18px; }
  .mz-skin .skin-body > .row:first-child { margin-top:0; }
  .mz-skin .card { border:1px solid var(--line); border-radius:12px; box-shadow:none; }
  .mz-skin .card .card-body { padding:14px 16px; }
  .mz-skin .card-title { font-size:.9rem; font-weight:800; margin-bottom:10px; }
  .mz-skin h4, .mz-skin h5 { font-weight:800; font-size:.95rem; }
  /* labels */
  .mz-skin label, .mz-skin .col-form-label { font-size:.68rem !important; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--mz-label-color); margin-bottom:4px; padding-top:0; padding-bottom:0; }
  .mz-skin .col-form-label { display:flex; align-items:center; min-height:38px; }
  .mz-skin label.required::after, .mz-skin .required::after { color:#dc2626; }
  .mz-skin .form-check-label, .mz-skin label.form-check-label { text-transform:none; letter-spacing:0; font-size:.84rem !important; font-weight:600; color:inherit; }
  /* inputs */
  .mz-skin .form-control, .mz-skin select.form-control, .mz-skin .form-select {
    height:38px; min-height:38px; border:1px solid var(--line); border-radius:8px; font-size:.86rem; padding:6px 10px; background-color:#fff; color:inherit; box-shadow:none; }
  .mz-skin textarea.form-control { height:auto; min-height:70px; }
  .mz-skin .form-control:focus, .mz-skin .form-select:focus { border-color:var(--mz-focus-border); box-shadow:var(--mz-focus-ring); outline:none; }
  .mz-skin .form-control[readonly], .mz-skin .form-control:disabled { background:#f8f9fc; }
  .mz-skin .form-control-lg { font-size:.86rem; }
  .mz-skin input[type=number]::-webkit-outer-spin-button, .mz-skin input[type=number]::-webkit-inner-spin-button { -webkit-appearance:none; margin:0; }
  .mz-skin input[type=number] { -moz-appearance:textfield; }
  .mz-skin .form-group { margin-bottom:12px; }
  .mz-skin .input-group-text { border-color:var(--line); border-radius:8px; background:#f8f9fc; font-size:.8rem; }
  /* select2 */
  .mz-skin .select2-container { width:100% !important; }
  .mz-skin .select2-container--default .select2-selection--single { height:38px !important; border:1px solid var(--line) !important; border-radius:8px !important; display:flex; align-items:center; }
  .mz-skin .select2-container--default .select2-selection--single .select2-selection__rendered { line-height:1.3 !important; font-size:.86rem; padding:0 30px 0 10px !important; }
  .mz-skin .select2-container--default .select2-selection--single .select2-selection__arrow { height:36px !important; }
  .mz-skin .select2-container--default .select2-selection--multiple { border:1px solid var(--line) !important; border-radius:8px !important; min-height:38px; }
  /* tables */
  .mz-skin .table { font-size:.82rem; margin-bottom:0; border-collapse:separate; border-spacing:0; }
  .mz-skin .table thead th, .mz-skin .table thead td { background:var(--mz-th-bg) !important; color:var(--mz-th-color) !important; font-size:var(--mz-th-size); font-weight:800; text-transform:uppercase; letter-spacing:.05em;
    border-top:0; border-bottom:1px solid var(--line) !important; padding:9px 10px; white-space:normal; vertical-align:middle; }
  .mz-skin .table thead.table-dark th, .mz-skin .table-dark th { background:var(--mz-th-bg) !important; color:var(--mz-th-color) !important; }
  .mz-skin .table td { padding:8px 10px; border-top:0; border-bottom:1px solid #f1f3f8; vertical-align:middle; }
  .mz-skin .table-bordered, .mz-skin .table-bordered td, .mz-skin .table-bordered th { border-color:#eef0f5 !important; }
  .mz-skin .table-hover tbody tr:hover td { background:#fafbff; }
  .mz-skin .table-responsive { border:1px solid var(--line); border-radius:10px; }
  /* buttons */
  .mz-skin .btn { border-radius:8px; font-weight:700; font-size:.8rem; }
  .mz-skin .btn-primary { background:var(--accent); border-color:var(--accent); }
  .mz-skin .btn-sm, .mz-skin .btn-minier { padding:4px 9px; font-size:.74rem; }
  .mz-skin .submitbutton { display:flex; gap:8px; justify-content:flex-end; padding-top:12px; margin-top:12px; border-top:1px solid var(--line); }
  /* tabs */
  .mz-skin .nav-tabs { border-bottom:1px solid var(--line); gap:4px; }
  .mz-skin .nav-tabs .nav-link { border:0; border-bottom:2px solid transparent; border-radius:0; font-weight:800; font-size:.8rem; color:var(--muted); background:none !important; padding:9px 12px; }
  .mz-skin .nav-tabs .nav-link.active { color:var(--accent) !important; border-bottom-color:var(--accent); background:none !important; }
  .mz-skin .tab-content { padding-top:12px; border:0 !important; }
  /* badges / alerts */
  .mz-skin .badge { border-radius:999px; font-weight:800; font-size:.68rem; padding:3px 9px; }
  .mz-skin .badge-success, .mz-skin .bg-success { background:var(--good-soft) !important; color:var(--good) !important; }
  .mz-skin .badge-danger, .mz-skin .bg-danger { background:var(--bad-soft) !important; color:var(--bad) !important; }
  .mz-skin .alert { border-radius:10px; font-size:.84rem; }
  .mz-skin hr { border-color:var(--line); }
  /* DataTables */
  .mz-skin .dataTables_wrapper .dataTables_filter input { border:1px solid var(--line); border-radius:8px; height:32px; padding:0 10px; }
  .mz-skin .dataTables_wrapper .dataTables_length select { border:1px solid var(--line); border-radius:8px; }
  .mz-skin .dataTables_wrapper .dataTables_info, .mz-skin .dataTables_wrapper .dataTables_paginate { padding:10px 4px; font-size:.78rem; color:var(--muted); }
</style>
<style>
  /* container-style pages (skin_container) */
  .mz-skin .skin-plain > .card, .mz-skin .skin-plain .card.shadow-lg { box-shadow:none !important; border:1px solid var(--line); border-radius:14px; margin-top:0 !important; }
  .mz-skin .skin-plain { min-width:0; }
  .mz-hero-acts { flex-wrap:wrap; }
  .mz-hero-acts .btn { background:rgba(255,255,255,.14); border:1px solid rgba(255,255,255,.3); color:#fff !important; border-radius:10px; font-weight:600; font-size:.8rem; }
  .mz-hero-acts .btn:hover { background:rgba(255,255,255,.24); }
  .mz-hero-acts form { display:inline; margin:0; }
  /* (2026-11-16) Back next to other hero buttons: white button, indigo text (was white on white) */
  .mz-hero-acts .btn.btn-back { background:rgba(255,255,255,.14) !important; color:#fff !important; border:1px solid rgba(255,255,255,.3) !important; }
  .mz-hero-acts .btn.btn-back:hover { background:rgba(255,255,255,.24) !important; }
</style>
<style>
  /* wrap mode (skin.wrap): original cards kept as they are, inside the shell */
  .mz-skin .skin-wrap > .row, .mz-skin .skin-wrap > div > .row { margin-left:0; margin-right:0; }
  .mz-skin .skin-wrap .grid-margin { margin-bottom:14px; padding-left:0; padding-right:0; }
  .mz-skin .skin-wrap .card { background:#fff; }
</style>
<style>
  /* (2026-11-16) tables fit the page width: headers may wrap onto two lines, long text wraps,
     DataTables never keeps a fixed pixel width; numbers / dates / action buttons stay on one line */
  .mz-skin table.table, .mz-skin table.dataTable { width:100% !important; }
  .mz-skin .table td { overflow-wrap:break-word; }
  .mz-skin .table thead th { min-width:0; line-height:1.3; }
  .mz-skin .table td:has(> .btn), .mz-skin .table td:has(> form), .mz-skin .table td:has(> a > i), .mz-skin .table td .btn { white-space:nowrap; }
  .mz-skin table.dataTable thead .sorting, .mz-skin table.dataTable thead .sorting_asc, .mz-skin table.dataTable thead .sorting_desc { padding-right:22px; }
  .mz-skin .dataTables_wrapper .row { margin-left:0; margin-right:0; }
  .mz-skin .dataTables_wrapper .row > [class*="col-"] { padding-left:0; padding-right:0; }
</style>
<style>
  /* (2026-11-16) totals in one row (as on purchase invoice): <div class="summary-strip"><div class="summary-field">label+input</div>... */
  .mz-skin .summary-strip { display:flex; flex-wrap:wrap; gap:12px; background:#f6f7fb; border:1px solid var(--line); border-radius:12px; padding:14px 16px; }
  .mz-skin .summary-field { flex:1 1 0; min-width:120px; display:flex; flex-direction:column; }
  .mz-skin .summary-field label { margin-bottom:5px; }
  .mz-skin .summary-field input.form-control[readonly] { background:#eef0f6; }
  .mz-skin .summary-field-highlight label { color:var(--accent) !important; }
  .mz-skin .summary-field-highlight input.form-control { background:#eeedfd !important; border-color:#c9c3f5; color:#4338ca; font-weight:800; }
</style>
<style>
  /* (2026-11-16) status shown as <label class="btn btn-success btn-sm">Active</label> (29 places): the label style
     above made the text grey and tiny on a solid colour. Shown as the same soft pill as .badge. */
  .mz-skin label.btn, .mz-skin td label.btn { display:inline-flex !important; align-items:center; min-height:0; height:auto; margin:0 !important;
    padding:3px 10px !important; border-radius:999px !important; font-size:.7rem !important; font-weight:800 !important;
    text-transform:none !important; letter-spacing:0 !important; line-height:1.4 !important; cursor:default; box-shadow:none !important; border:0 !important; }
  .mz-skin label.btn-success { background:var(--good-soft) !important; color:var(--good) !important; }
  .mz-skin label.btn-danger  { background:var(--bad-soft) !important;  color:var(--bad) !important; }
  .mz-skin label.btn-warning { background:#fff4dd !important; color:#a86b0f !important; }
  .mz-skin label.btn-info, .mz-skin label.btn-primary { background:#eef0ff !important; color:#3730a3 !important; }
  .mz-skin label.btn-secondary, .mz-skin label.btn-dark, .mz-skin label.btn-light { background:#f1f2f6 !important; color:#4b5563 !important; }
</style>
<style>
  /* (2026-11-16) every status badge readable: <label class="badge ..."> no longer takes the grey upper-case field-label
     style, and all badge colours (badge-* and bg-*) are the same soft pill with dark text of that colour */
  .mz-skin label.badge { display:inline-block !important; margin:0 !important; text-transform:none !important; letter-spacing:0 !important;
    font-size:.7rem !important; font-weight:800 !important; line-height:1.4 !important; padding:3px 10px !important; min-height:0; }
  .mz-skin .badge { border-radius:999px; font-weight:800; font-size:.7rem; padding:3px 10px; border:0; }
  /* badge colours: one rule for every page in partials.mz-shell (--mz-info / --mz-good / ... tokens) */
</style>
<style>
  /* (2026-11-16) action buttons inside list tables: one size, soft colours, even gaps, never wrapping onto two lines */
  .mz-skin .table td .btn:not(.dropdown-item) { display:inline-flex !important; align-items:center; justify-content:center; gap:5px;
    height:28px; min-height:28px; padding:0 10px !important; margin:1px 2px !important; border-radius:8px !important;
    font-size:.74rem !important; font-weight:700 !important; line-height:1 !important; box-shadow:none !important; vertical-align:middle; white-space:nowrap; }
  .mz-skin .table td .btn i { font-size:14px !important; line-height:1; margin:0 !important; }
  .mz-skin .table td .btn-info, .mz-skin .table td .btn-primary, .mz-skin .table td .btn-outline-info, .mz-skin .table td .btn-outline-primary
    { background:#e8efff !important; color:#1d4ed8 !important; border:1px solid #d6e2ff !important; }
  .mz-skin .table td .btn-success, .mz-skin .table td .btn-outline-success { background:var(--good-soft) !important; color:var(--good) !important; border:1px solid #c8ecda !important; }
  .mz-skin .table td .btn-danger, .mz-skin .table td .btn-outline-danger { background:var(--bad-soft) !important; color:var(--bad) !important; border:1px solid #f6d0d0 !important; }
  .mz-skin .table td .btn-warning, .mz-skin .table td .btn-outline-warning { background:#fff4dd !important; color:#a86b0f !important; border:1px solid #f6e2b3 !important; }
  .mz-skin .table td .btn-secondary, .mz-skin .table td .btn-outline-secondary, .mz-skin .table td .btn-light, .mz-skin .table td .btn-dark, .mz-skin .table td .btn-outline-dark
    { background:#f4f5f9 !important; color:#374151 !important; border:1px solid #e3e6ef !important; }
  .mz-skin .table td .btn:hover { filter:brightness(.96); }
  .mz-skin .table td .row-acts { display:flex; gap:6px; flex-wrap:nowrap; align-items:center; }
  .mz-skin .table td .row-acts .btn { margin:0 !important; }
  .mz-skin .table td form { display:inline-flex; margin:0; vertical-align:middle; }
</style>
<style>
  /* (2026-11-16) filter bars: a filter row (class "row mz-filters") becomes one even grid on a light panel, every
     field the same width and height, the buttons lined up with the fields. The original col-* classes are ignored. */
  .mz-skin .row.mz-filters { display:grid !important; grid-template-columns:repeat(auto-fill, minmax(190px, 1fr)); gap:12px 14px; align-items:end;
    margin:0 0 14px !important; padding:14px 16px; background:#f8f9fc; border:1px solid var(--line); border-radius:12px; }
  .mz-skin .row.mz-filters > * { width:auto !important; max-width:none !important; flex:none !important; padding:0 !important; margin:0 !important; min-width:0; }
  .mz-skin .row.mz-filters > .col-12, .mz-skin .row.mz-filters > .col-md-12, .mz-skin .row.mz-filters > .col-lg-12, .mz-skin .row.mz-filters > .col-sm-12 { grid-column:1 / -1; }
  .mz-skin .row.mz-filters .form-group { margin-bottom:0 !important; }
  /* (2026-12-18) a wide filter (long names, e.g. Product): 3 columns on a wide screen, 2 on a medium one, the full row on a phone */
  .mz-skin .row.mz-filters > .mz-wide { grid-column:1 / -1; }
  @media (min-width:640px) { .mz-skin .row.mz-filters > .mz-wide { grid-column:span 2; } }
  @media (min-width:1200px) { .mz-skin .row.mz-filters > .mz-wide { grid-column:span 3; } }
  .mz-skin .row.mz-filters label { margin-bottom:5px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
  .mz-skin .row.mz-filters .form-control, .mz-skin .row.mz-filters .form-select { height:38px; }
  .mz-skin .row.mz-filters .select2-container { width:100% !important; }
  /* a cell with only buttons (at any depth): buttons side by side, lined up with the fields */
  .mz-skin .row.mz-filters > *:has(.btn, button, input[type=submit]):not(:has(select, textarea, input:not([type=submit]):not([type=button]):not([type=hidden]))) {
    display:flex !important; flex-direction:row; flex-wrap:nowrap; gap:8px; align-items:flex-end; }
  .mz-skin .row.mz-filters > *:has(.btn, button):not(:has(select, textarea, input:not([type=submit]):not([type=button]):not([type=hidden]))) > label { display:none; }
  .mz-skin .row.mz-filters > * > div:has(> .btn) { display:flex; gap:8px; flex-wrap:nowrap; }
  .mz-skin .row.mz-filters > *:has(.btn ~ .btn, button ~ button, button ~ a.btn, a.btn ~ button) { grid-column:span 2; }
  .mz-skin .row.mz-filters .btn { width:auto !important; height:38px; display:inline-flex !important; align-items:center; gap:6px; padding:0 16px !important; margin:0 !important; }
  .mz-skin .row.mz-filters br { display:none; }
  /* buttons wrapped in the old .submitbutton footer (border, top margin, pushed right) sit with the fields instead */
  .mz-skin .row.mz-filters .submitbutton { display:flex; gap:8px; justify-content:flex-start; align-items:flex-end; border:0 !important; padding:0 !important; margin:0 !important; }
  .mz-skin .row.mz-filters form { display:contents; }
  .mz-skin .row.mz-filters { text-align:left; }
  .mz-skin form:has(> .row.mz-filters), .mz-skin form:has(> .form-row.mz-filters) { width:100%; flex:1 1 100%; }
</style>
