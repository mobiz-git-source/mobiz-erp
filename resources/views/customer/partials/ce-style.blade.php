{{-- (2026-11-16) shared look of customer create / edit (mz) --}}
<style>
  .ce { --ce-ink:inherit; --ce-muted:var(--muted); --ce-line:var(--line); --ce-soft:#f8f9fc; --ce-accent:var(--accent); --ce-accent-soft:#eef2ff; --ce-warn-bg:#fff6e5; --ce-warn:#8a5a00; --ce-radius:12px; color:var(--ce-ink); }
  .ce .required:after, .ce .credit-required.required:after { content:" *"; color:#d64545; }
  .ce-head { display:flex; justify-content:space-between; align-items:flex-start; gap:16px; flex-wrap:wrap; margin-bottom:18px; }
  .ce-eyebrow { font-size:11px; font-weight:600; letter-spacing:.06em; text-transform:uppercase; color:var(--ce-muted); margin-bottom:2px; }
  .ce-title { font-size:1.35rem; font-weight:700; margin:0; line-height:1.3; }
  .ce-chip { display:inline-block; margin-left:8px; padding:2px 10px; border-radius:999px; font-size:12px; font-weight:600; background:var(--ce-accent-soft); color:var(--ce-accent); vertical-align:middle; }
  .ce-back { display:inline-flex; align-items:center; gap:6px; padding:7px 14px; border:1px solid var(--ce-line); border-radius:8px; color:var(--ce-ink); background:#fff; font-size:13px; font-weight:600; text-decoration:none; }
  .ce-back:hover { background:var(--ce-soft); text-decoration:none; color:var(--ce-ink); }
  .ce-card { background:#fff; border:1px solid var(--ce-line); border-radius:var(--ce-radius); margin-bottom:16px; }
  .ce-card-head { display:flex; align-items:center; gap:10px; padding:14px 20px; border-bottom:1px solid var(--ce-line); }
  .ce-card-head h5 { margin:0; font-size:1rem; font-weight:700; }
  .ce-card-head .ce-sub { margin-left:auto; font-size:12px; color:var(--ce-muted); }
  .ce-num { width:24px; height:24px; border-radius:50%; background:var(--ce-accent-soft); color:var(--ce-accent); font-size:12px; font-weight:700; display:inline-flex; align-items:center; justify-content:center; flex:0 0 auto; }
  .ce-card-body { padding:18px 20px 6px; }
  .ce-grid { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:4px 18px; }
  .ce-grid.two { grid-template-columns:repeat(2, minmax(0, 1fr)); }
  .ce-span-2 { grid-column:span 2; }
  .ce-span-all { grid-column:1 / -1; }
  .ce .form-group { margin-bottom:14px; }
  .ce .form-group > label { font-size:12.5px; font-weight:600; color:#3d4354; margin-bottom:5px; }
  .ce .form-control { border-radius:8px; border-color:#d9dce5; min-height:38px; }
  .ce .form-control:focus { border-color:var(--ce-accent); box-shadow:0 0 0 3px rgba(75,73,172,.12); }
  .ce textarea.form-control { min-height:84px; }
  .ce-hint { font-size:12px; color:var(--ce-muted); margin-top:4px; display:block; }
  .ce-credit { margin:2px 0 14px; padding:16px 16px 4px; border:1px dashed #cfd2e6; border-radius:10px; background:var(--ce-soft); }
  .ce-credit-title { font-size:12px; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--ce-muted); margin:4px 0 10px; }
  .ce-pending { display:flex; gap:12px; align-items:flex-start; padding:12px 14px; margin-bottom:14px; border-radius:10px; background:var(--ce-warn-bg); color:var(--ce-warn); border:1px solid #f3dfb4; font-size:13px; }
  .ce-pending strong { color:#6b4500; }
  .ce-pending .ce-old { text-decoration:line-through; opacity:.75; margin-right:4px; }
  .ce-files { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:12px; margin-bottom:12px; }
  .ce-file { border:1px solid var(--ce-line); background:#fff; border-radius:10px; padding:12px; }
  .ce-file label { font-size:12.5px; font-weight:600; color:#3d4354; display:block; margin-bottom:6px; }
  .ce-file .form-control { min-height:auto; padding:6px 8px; font-size:12.5px; }
  .ce-file a { font-size:12px; font-weight:600; }
  .ce-img { display:flex; gap:12px; align-items:center; }
  .ce-img img { width:64px; height:64px; object-fit:cover; border-radius:10px; border:1px solid var(--ce-line); flex:0 0 auto; }
  .ce-tabs { display:flex; gap:4px; border-bottom:1px solid var(--ce-line); padding:0 14px; margin:0; list-style:none; }
  .ce-tabs .nav-link { border:0; border-bottom:2px solid transparent; border-radius:0; color:var(--ce-muted); font-weight:600; font-size:13.5px; padding:12px 10px; }
  .ce-tabs .nav-link.active { color:var(--ce-accent); border-bottom-color:var(--ce-accent); background:transparent; }
  .ce-tabpane { padding:16px 20px 8px; }
  .ce-table { margin-bottom:8px; }
  .ce-table thead th { background:var(--ce-soft); border-color:var(--ce-line) !important; font-size:12px; font-weight:700; color:#3d4354; text-transform:none; white-space:nowrap; }
  .ce-table td { border-color:var(--ce-line) !important; vertical-align:middle; padding:6px; }
  .ce-table .form-control { min-height:34px; font-size:13px; }
  .ce-add { display:inline-flex; align-items:center; gap:6px; border-radius:8px; font-weight:600; }
  .ce-icon-btn { width:32px; height:32px; padding:0; display:inline-flex; align-items:center; justify-content:center; border-radius:8px; }
  .ce-foot { position:sticky; bottom:0; z-index:5; display:flex; justify-content:flex-end; gap:10px; padding:12px 16px; margin:8px -4px 0; background:rgba(255,255,255,.96); border-top:1px solid var(--ce-line); backdrop-filter:blur(4px); }
  .ce-foot .btn { border-radius:8px; font-weight:600; padding:8px 18px; }
  /* intl-tel-input */
  .ce .iti { width:100%; display:block !important; }
  .ce .iti__flag-container { z-index:1; }
  .ce .iti__selected-flag { background-color:var(--ce-soft); border-radius:8px 0 0 8px; height:38px; }
  .ce .iti--separate-dial-code .iti__selected-dial-code { font-size:14px; }
  .ce #contact_number, .ce #manager_contact_number { padding-left:100px !important; height:38px; }
  .ce .contact-phone-input { padding-left:100px !important; }
  .ce .select2-container { width:100% !important; }
  /* ---- compact ---- */
  .ce-head { margin-bottom:10px; }
  .ce-title { font-size:1.15rem; }
  .ce-card { margin-bottom:10px; }
  .ce-card-head { padding:9px 16px; }
  .ce-card-head h5 { font-size:.95rem; }
  .ce-card-body { padding:12px 16px 2px; }
  .ce-grid { gap:0 14px; }
  .ce-grid.four { grid-template-columns:repeat(4, minmax(0, 1fr)); }
  .ce-grid.three { grid-template-columns:repeat(3, minmax(0, 1fr)); }
  .ce .form-group { margin-bottom:10px; }
  .ce .form-group > label, .ce-file label { font-size:12px; text-transform:none; letter-spacing:0; margin-bottom:3px; }
  .ce .form-control, .ce select.form-control { height:34px; min-height:34px; padding:5px 10px; font-size:13px; }
  .ce textarea.form-control { height:auto; min-height:34px; resize:vertical; }
  .ce .iti__selected-flag { height:34px; }
  .ce #contact_number, .ce #manager_contact_number { height:34px; }
  .ce .select2-container .select2-selection--single { height:34px !important; border-radius:8px; }
  .ce .select2-container .select2-selection__rendered { line-height:32px !important; font-size:13px; }
  .ce .select2-container .select2-selection__arrow { height:32px !important; }
  .ce-hint { margin-top:2px; font-size:11.5px; }
  .ce-credit { padding:10px 12px 2px; margin-bottom:10px; }
  .ce-credit-title { margin:2px 0 6px; font-size:11px; }
  .ce-pending { padding:8px 12px; margin-bottom:10px; }
  .ce-files { gap:10px; margin-bottom:10px; }
  .ce-file { padding:8px 10px; }
  .ce-file .form-control { height:auto; min-height:30px; padding:3px 6px; font-size:12px; }
  .ce-img img { width:34px; height:34px; border-radius:8px; }
  .ce-tabs .nav-link { padding:9px 10px; }
  .ce-tabpane { padding:10px 16px 4px; }
  .ce-table td { padding:4px; }
  .ce-table .form-control { height:32px; min-height:32px; }
  .ce-foot { padding:8px 14px; }
  /* header spacing */
  .ce-head { padding:14px 4px 0; margin-bottom:12px; align-items:center; }
  .ce-eyebrow { margin-bottom:4px; }
  .ce-title { display:flex; align-items:center; flex-wrap:wrap; gap:8px; }
  .ce-title .ce-chip { margin-left:0; }
  .ce textarea#ce_address { height:34px; }
  /* select2: keep the original select hidden (the compact height rule above
     made it visible behind the select2 box) and align the box */
  .ce select.select2-hidden-accessible {
    position:absolute !important; width:1px !important; height:1px !important; min-height:0 !important;
    padding:0 !important; border:0 !important; margin:-1px !important; overflow:hidden !important;
    clip:rect(0 0 0 0) !important; white-space:nowrap !important;
  }
  .ce .select2-container--default .select2-selection--single {
    height:34px !important; border:1px solid #d9dce5 !important; border-radius:8px !important;
    display:flex; align-items:center; background:#fff;
  }
  .ce .select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height:normal !important; padding-left:10px; padding-right:40px; width:100%;
    overflow:hidden; text-overflow:ellipsis; white-space:nowrap; font-size:13px; color:var(--ce-ink);
  }
  .ce .select2-container--default .select2-selection--single .select2-selection__arrow { top:1px !important; right:6px; height:32px !important; }
  .ce .select2-container--default .select2-selection--single .select2-selection__clear { position:absolute; right:24px; margin:0; }
  @media (max-width: 1199px) {
    .ce-grid.four { grid-template-columns:repeat(2, minmax(0, 1fr)); }
  }
  @media (max-width: 991px) {
    .ce-grid, .ce-files { grid-template-columns:repeat(2, minmax(0, 1fr)); }
  }
  @media (max-width: 575px) {
    .ce-grid, .ce-grid.two, .ce-grid.three, .ce-grid.four, .ce-files { grid-template-columns:1fr; }
    .ce-span-2 { grid-column:auto; }
    .ce-card-body { padding:16px 14px 4px; }
    .ce-foot { justify-content:stretch; }
    .ce-foot .btn { flex:1; }
  }

  /* (2026-11-16) mz look */
  .ce .ce-card { border-radius:14px; box-shadow:0 1px 2px rgba(15,23,42,.04); overflow:visible; }
  .ce .ce-card-head { padding:12px 18px; }
  .ce .ce-card-head h5 { font-size:.88rem; font-weight:800; }
  .ce .ce-num { background:var(--accent); color:#fff; }
  .ce .form-group > label, .ce .ce-file label { font-size:.66rem !important; font-weight:800; text-transform:uppercase !important; letter-spacing:.05em !important; color:var(--muted); }
  .ce .form-control, .ce select.form-control { border:1px solid var(--line); border-radius:8px; height:38px; min-height:38px; font-size:.84rem; }
  .ce .iti__selected-flag, .ce #contact_number, .ce #manager_contact_number { height:38px; }
  .ce .select2-container--default .select2-selection--single { height:38px !important; border-color:var(--line) !important; }
  .ce .select2-container--default .select2-selection--single .select2-selection__arrow { height:36px !important; }
  .ce .form-control:focus { border-color:var(--accent); box-shadow:var(--mz-focus-ring); }
  .ce textarea#ce_address { height:38px; }
  .ce input[type=number]::-webkit-outer-spin-button, .ce input[type=number]::-webkit-inner-spin-button { -webkit-appearance:none; margin:0; }
  .ce input[type=number] { -moz-appearance:textfield; text-align:right; font-variant-numeric:tabular-nums; }
  .ce .ce-credit { background:#fafbff; border:1px dashed #c7d2fe; }
  .ce .ce-due { margin-top:4px; font-size:.72rem; color:#4338ca; font-weight:700; }
  .ce .ce-due.warn { color:#b45309; }
  .ce .ce-tabs .nav-link { font-size:.8rem; font-weight:800; }
  .ce .ce-table thead th { font-size:var(--mz-th-size); font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--mz-th-color); background:#f8f9fc; }
  .ce .ce-foot { border-radius:0 0 14px 14px; box-shadow:0 -6px 16px rgba(15,23,42,.06); margin:0; }
  .ce .ce-foot .btn-primary { background:var(--accent); border-color:var(--accent); }
  .ce .ce-chip { background:rgba(255,255,255,.2); color:#fff; }
  .ce .ce-tabs .ce-chip { background:#eef2ff; color:#4338ca; }
</style>
