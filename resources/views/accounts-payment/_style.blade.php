{{-- Accounts payment screens: modern look (2026-11-11). Styles only, scoped to .ap-form;
     every id / name / script hook of the original forms is unchanged.
     Use inside <div class="mz ap-form"> after @include('partials.mz-style'). --}}
<style>
  .ap-form .ap-body { padding:16px 18px 18px; }
  .ap-form .ap-sec { font-size:.7rem; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:var(--muted); margin:16px 0 8px; display:flex; align-items:center; gap:8px; }
  .ap-form .ap-sec::after { content:''; flex:1; height:1px; background:var(--line); }
  .ap-form .ap-sec:first-child { margin-top:0; }
  .ap-form hr { display:none; }
  .ap-form .section-label { font-size:.68rem !important; font-weight:700 !important; letter-spacing:.05em; text-transform:uppercase; color:var(--muted) !important; }

  .ap-form label, .ap-form .form-label { font-size:.68rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:#6b7385; margin-bottom:5px; }
  .ap-form label.required::after { content:' *'; color:var(--bad); }
  .ap-form .form-check-label { text-transform:none; letter-spacing:0; font-size:.84rem; color:var(--ink); }
  .ap-form .form-control { height:38px; border:1px solid #e3e7ef; border-radius:9px; font-size:.86rem; color:var(--ink); background-color:#fff; box-shadow:none; padding:0 11px; }
  .ap-form textarea.form-control { height:auto; padding:8px 11px; }
  .ap-form .form-control-sm { height:32px; font-size:.8rem; border-radius:8px; padding:0 8px; }
  .ap-form .form-control-lg { height:42px; font-size:1rem; }
  .ap-form select.form-control { padding-top:0; padding-bottom:0; }
  .ap-form .form-control:focus { border-color:var(--accent); box-shadow:var(--mz-focus-ring); }
  .ap-form .form-control[readonly], .ap-form .form-control.bg-light, .ap-form .form-control:disabled { background-color:#f5f6fa !important; color:#4b5563; }
  .ap-form input[type=number]::-webkit-outer-spin-button, .ap-form input[type=number]::-webkit-inner-spin-button { -webkit-appearance:none; margin:0; }
  .ap-form input[type=number] { -moz-appearance:textfield; }

  .ap-form .select2-container { width:100% !important; }
  .ap-form .select2-container--default .select2-selection--single { height:38px !important; border:1px solid #e3e7ef !important; border-radius:9px !important; display:flex !important; align-items:center; background:#fff; }
  .ap-form .select2-container--default .select2-selection--single .select2-selection__rendered { line-height:normal !important; padding-left:11px !important; padding-right:46px !important; font-size:.86rem; color:var(--ink); width:100%; }
  .ap-form .select2-container--default .select2-selection--single .select2-selection__arrow { height:36px !important; top:1px !important; }
  .ap-form .select2-container--default .select2-selection--single .select2-selection__clear { position:absolute; right:26px; top:50%; transform:translateY(-50%); margin:0; color:#9aa1ad; }

  .ap-form .ap-lines, .ap-form .table-scroll-area, .ap-form .table-responsive { border:1px solid var(--line); border-radius:12px; overflow:auto; }
  .ap-form table.table { margin:0 !important; font-size:.82rem; border-collapse:separate; border-spacing:0; }
  .ap-form table.table thead th { background:var(--soft) !important; color:var(--mz-th-color) !important; font-size:var(--mz-th-size); font-weight:700; letter-spacing:.05em; text-transform:uppercase; padding:9px 8px; border:0 !important; border-bottom:1px solid var(--line) !important; white-space:nowrap; }
  .ap-form table.table tbody td { padding:7px 8px; border:0; border-bottom:1px solid #f1f2f6; vertical-align:middle; background:#fff; }
  .ap-form table.table tbody tr:hover td { background:#fafaff; }
  .ap-form table.table tfoot th, .ap-form table.table tfoot td { background:#fafbff !important; font-weight:700; border-top:1px solid var(--line) !important; padding:8px; }
  .ap-form .table-bordered, .ap-form .table-bordered td, .ap-form .table-bordered th { border-color:#f1f2f6 !important; }

  .ap-form .alert { border-radius:10px; font-size:.84rem; padding:9px 14px; border:1px solid; }
  .ap-form .alert-danger { background:var(--bad-soft); border-color:#f6d0d0; color:var(--bad); }
  .ap-form .alert-success { background:var(--good-soft); border-color:#c8ecda; color:var(--good); }
  .ap-form .alert-info { background:#eef0ff; border-color:#d9dcfb; color:#3730a3; }
  .ap-form .alert-warning { background:var(--amber-soft); border-color:#f3dfb5; color:#92400e; }
  .ap-form .btn { border-radius:10px; font-weight:700; font-size:.86rem; }
  .ap-form .btn-primary, .ap-form #submit_button { background:var(--accent); border-color:var(--accent); height:40px; padding:0 22px; }
  .ap-form .btn-success { background:var(--good); border-color:var(--good); }
  .ap-form .ap-foot { display:flex; justify-content:flex-end; gap:8px; margin-top:16px; padding-top:14px; border-top:1px solid var(--line); }
  .ap-form .badge { border-radius:999px; font-weight:700; }

  .ap-md .modal-content { border:0; border-radius:14px; overflow:hidden; box-shadow:0 24px 60px -20px rgba(30,27,58,.45); }
  .ap-md .modal-header { background:linear-gradient(135deg,#3730a3,#4f46e5); color:#fff; border:0; padding:13px 18px; }
  .ap-md .modal-title { color:#fff; font-weight:700; font-size:1rem; }
  .ap-md .btn-close, .ap-md .close { filter:invert(1) grayscale(1) brightness(2); opacity:.85; }
  .ap-md .modal-body { font-size:.86rem; }
  .ap-md .modal-body label { font-size:.66rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:#8a93a3; }
  .ap-md .form-control { border:1px solid #e3e7ef; border-radius:9px; font-size:.86rem; }
  .ap-md .modal-footer .btn { border-radius:9px; font-weight:600; font-size:.84rem; }
  .ap-mt { width:100%; border-collapse:collapse; font-size:.82rem; }
  .ap-mt th { background:#f7f8fb; color:#8a93a3; font-size:var(--mz-th-size); font-weight:700; letter-spacing:.05em; text-transform:uppercase; padding:8px 10px; border-bottom:1px solid #eceef3; text-align:left; white-space:nowrap; }
  .ap-mt td { padding:8px 10px; border-bottom:1px solid #f1f2f6; vertical-align:top; }
  .ap-mt .ap-empty { text-align:center; color:#8a93a3; padding:18px; }

  .mz-kpi.amber b { color:var(--amber); } .mz-kpi.bad b { color:var(--bad); }
  .ap-pill { display:inline-block; padding:2px 9px; border-radius:999px; font-size:.7rem; font-weight:700; white-space:nowrap; }
  .ap-pill.ok { background:var(--good-soft); color:var(--good); } .ap-pill.bad { background:var(--bad-soft); color:var(--bad); }
  .ap-pill.warn { background:var(--amber-soft); color:var(--amber); } .ap-pill.info { background:#e8f1ff; color:#1d4ed8; }
  .ap-pill.mute { background:#eef0f5; color:#475569; } .ap-pill.vio { background:#f1e9fc; color:#6b21a8; }
</style>
