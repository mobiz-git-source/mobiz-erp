{{-- WMS legacy-screen skin (2026-11-12): restyles the older Bootstrap markup of WMS forms and lists
     to the mz look without touching their field names, ids or scripts. Scope: .wms-skin --}}
<style>
  .wms-skin { --wk-line:var(--line,#e6e8ef); --wk-acc:var(--accent,#4f46e5); --wk-ink:var(--ink,#111827); --wk-mut:var(--muted,#6b7280); }
  .wms-skin .content-wrapper { background:#f6f7fb; }
  .wms-skin .grid-margin { padding-left:0; padding-right:0; }
  .wms-skin .card { border:1px solid var(--wk-line) !important; border-radius:14px !important; box-shadow:0 1px 2px rgba(16,24,40,.04) !important; background:#fff; }
  .wms-skin .card-body { padding:20px 22px !important; }
  .wms-skin .card-title { font-size:1.2rem !important; font-weight:800 !important; color:var(--wk-ink) !important; text-transform:none !important; letter-spacing:-.01em; margin-bottom:14px !important; }
  .wms-skin h5, .wms-skin .card-body > form > h5 { font-size:.74rem; font-weight:800; text-transform:uppercase; letter-spacing:.06em; color:var(--wk-acc); margin:18px 0 10px; }
  .wms-skin hr { border-top:1px solid var(--wk-line); margin:18px 0; }
  .wms-skin label { font-size:.7rem !important; font-weight:700 !important; text-transform:uppercase; letter-spacing:.05em; color:var(--wk-mut) !important; margin-bottom:5px !important; }
  .wms-skin label.required:after, .wms-skin .required:after { content:' *'; color:#dc2626; }
  .wms-skin .form-control, .wms-skin select.form-control, .wms-skin input[type=text], .wms-skin input[type=number], .wms-skin input[type=date], .wms-skin textarea {
    border:1px solid #e3e7ef !important; border-radius:9px !important; font-size:.84rem !important; color:var(--wk-ink); background-color:#fff; box-shadow:none !important; }
  .wms-skin .form-control:not(textarea) { height:38px !important; padding:0 11px !important; }
  .wms-skin textarea.form-control { padding:8px 11px !important; }
  .wms-skin .form-control:focus, .wms-skin input:focus, .wms-skin select:focus, .wms-skin textarea:focus { border-color:var(--wk-acc) !important; box-shadow:var(--mz-focus-ring) !important; outline:none; }
  .wms-skin .form-control[readonly], .wms-skin .form-control:disabled { background:#f6f7fb !important; color:#475569; }
  .wms-skin input[type=number]::-webkit-outer-spin-button, .wms-skin input[type=number]::-webkit-inner-spin-button { -webkit-appearance:none; margin:0; }
  .wms-skin input[type=number] { -moz-appearance:textfield; }
  .wms-skin .row { row-gap:12px; }
  /* tables */
  .wms-skin .table { border-collapse:separate !important; border-spacing:0; margin-bottom:0; }
  .wms-skin .table thead th { background:#f8f9fc !important; color:var(--wk-mut) !important; font-size:var(--mz-th-size) !important; font-weight:800 !important; text-transform:uppercase; letter-spacing:.05em;
    border:0 !important; border-bottom:1px solid var(--wk-line) !important; padding:9px 10px !important; white-space:nowrap; }
  .wms-skin .table td { border:0 !important; border-bottom:1px solid #f0f2f7 !important; padding:8px 10px !important; font-size:.82rem !important; vertical-align:middle !important; color:var(--wk-ink); }
  .wms-skin .table-bordered, .wms-skin .table-bordered td, .wms-skin .table-bordered th { border-color:#eef0f5 !important; }
  .wms-skin .table-hover tbody tr:hover { background:#fafbff; }
  .wms-skin .table td .form-control, .wms-skin .table td input, .wms-skin .table td select { height:32px !important; font-size:.8rem !important; }
  .wms-skin .table-responsive, .wms-skin .detailTable { border-radius:10px; }
  /* buttons */
  .wms-skin .btn { border-radius:9px !important; font-weight:600 !important; font-size:.8rem !important; padding:7px 14px; box-shadow:none !important; }
  .wms-skin .btn-sm { padding:4px 10px !important; font-size:.74rem !important; }
  .wms-skin .btn-primary, .wms-skin .btn-success { background:var(--wk-acc) !important; border-color:var(--wk-acc) !important; color:#fff !important; }
  .wms-skin .btn-info, .wms-skin .btn-secondary, .wms-skin .btn-light { background:#fff !important; border:1px solid #e3e7ef !important; color:#334155 !important; }
  .wms-skin .btn-warning { background:#fff7e6 !important; border:1px solid #fde3b0 !important; color:#b45309 !important; }
  .wms-skin .btn-danger { background:#fff !important; border:1px solid #fbd0d0 !important; color:#dc2626 !important; }
  .wms-skin .submitbutton { display:flex; justify-content:flex-end; gap:8px; padding-top:14px; border-top:1px solid var(--wk-line); }
  .wms-skin .submitbutton .btn { padding:9px 20px !important; }
  /* the old new/back icons */
  .wms-skin .newicon, .wms-skin .backicon { display:inline-flex; align-items:center; gap:6px; height:34px; padding:0 12px; border-radius:9px; font-size:.8rem; font-weight:700; text-decoration:none !important; }
  .wms-skin .newicon { background:var(--wk-acc); color:#fff !important; } .wms-skin .newicon::after { content:'New'; }
  .wms-skin .backicon { background:#fff; border:1px solid #e3e7ef; color:#334155 !important; } .wms-skin .backicon::after { content:'Back'; }
  .wms-skin .newicon i, .wms-skin .backicon i { font-size:1rem; }
  /* alerts and badges */
  .wms-skin .alert { border-radius:10px; border:0; font-size:.84rem; }
  .wms-skin .alert-danger { background:#fdecec; color:#b91c1c; } .wms-skin .alert-success { background:#e7f8ef; color:#047857; }
  .wms-skin .badge { border-radius:20px; padding:3px 9px; font-size:.68rem; font-weight:800; text-transform:uppercase; letter-spacing:.03em; }
  /* select2: one consistent single-line box (the theme's own select2 padding pushes the text down) */
  .wms-skin .select2-container { width:100% !important; max-width:100%; vertical-align:middle; }
  .wms-skin .select2-container .select2-selection--single { position:relative !important; display:flex !important; align-items:center !important; height:38px !important; min-height:0 !important;
    padding:0 !important; margin:0 !important; border:1px solid #e3e7ef !important; border-radius:9px !important; background:#fff !important; box-shadow:none !important; }
  .wms-skin .select2-container .select2-selection--single .select2-selection__rendered { display:block !important; flex:1 1 auto; min-width:0; width:100%;
    height:auto !important; line-height:normal !important; padding:0 46px 0 11px !important; margin:0 !important; font-size:.84rem !important; color:var(--wk-ink) !important;
    white-space:nowrap; overflow:hidden; text-overflow:ellipsis; text-align:left; }
  .wms-skin .select2-container .select2-selection--single .select2-selection__placeholder { color:#9aa1ad !important; }
  .wms-skin .select2-container .select2-selection--single .select2-selection__arrow { position:absolute !important; top:50% !important; right:6px !important; height:20px !important; width:20px !important; margin:0 !important; transform:translateY(-50%); }
  .wms-skin .select2-container .select2-selection--single .select2-selection__arrow b { top:50% !important; left:50% !important; margin:-2px 0 0 -4px !important; }
  .wms-skin .select2-container .select2-selection--single .select2-selection__clear { position:absolute !important; right:26px !important; top:50% !important; transform:translateY(-50%);
    float:none !important; height:auto !important; margin:0 !important; padding:0 2px !important; line-height:1 !important; font-size:1rem; color:#9aa1ad; background:transparent !important; border:0 !important; z-index:1; }
  .wms-skin .select2-container--focus .select2-selection--single, .wms-skin .select2-container--open .select2-selection--single { border-color:var(--wk-acc) !important; box-shadow:var(--mz-focus-ring) !important; }
  .wms-skin .table td .select2-container .select2-selection--single { height:32px !important; }
  .wms-skin .table td .select2-container .select2-selection--single .select2-selection__rendered { font-size:.8rem !important; padding-left:9px !important; }
  .wms-skin .select2-container .select2-selection--multiple { min-height:38px !important; border:1px solid #e3e7ef !important; border-radius:9px !important; padding:2px 6px !important; }
  .select2-dropdown { border-color:#e3e7ef !important; border-radius:9px !important; overflow:hidden; font-size:.84rem; }
  .wms-skin .dataTables_wrapper .dataTables_filter input, .wms-skin .dataTables_wrapper .dataTables_length select { border:1px solid #e3e7ef; border-radius:8px; height:32px; padding:0 8px; }
  /* page header: title left, back link top right */
  .wms-skin .wk-head { display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap; margin-bottom:14px; }
  .wms-skin .wk-head .card-title { margin:0 !important; }
  .wms-skin .wk-back { margin-left:auto; display:flex; align-items:center; }
  .wms-skin .card-body { position:relative; }
  .wms-skin .wk-back.wk-abs { position:absolute; top:16px; right:20px; z-index:2; }
</style>
