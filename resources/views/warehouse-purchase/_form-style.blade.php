{{-- Modern look for the purchase entry screens (create / edit / confirm), 2026-11-10.
     Styles only: every id, name and script hook of the original forms is unchanged.
     Use inside <div class="mz wp-form"> after @include('partials.mz-style'). --}}
<style>
  .wp-form .wp-body { padding:16px 18px 18px; }
  .wp-form .wp-sec { font-size:.7rem; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:var(--muted); margin:18px 0 8px; display:flex; align-items:center; gap:8px; }
  .wp-form .wp-sec::after { content:''; flex:1; height:1px; background:var(--line); }
  .wp-form .wp-sec:first-child { margin-top:0; }

  /* fields */
  .wp-form .form-group { margin-bottom:10px; }
  .wp-form label { font-size:.68rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:#6b7385; margin-bottom:5px; }
  .wp-form label.required::after { content:' *'; color:var(--bad); }
  .wp-form .form-control { height:38px; border:1px solid #e3e7ef; border-radius:9px; font-size:.86rem; color:var(--ink); background-color:#fff; box-shadow:none; padding:0 11px; }
  .wp-form select.form-control { padding-top:0; padding-bottom:0; }
  .wp-form .form-control:focus { border-color:var(--accent); box-shadow:var(--mz-focus-ring); }
  .wp-form .form-control[readonly], .wp-form .form-control[disabled] { background-color:#f5f6fa !important; color:#4b5563; }
  .wp-form input[type=number]::-webkit-outer-spin-button, .wp-form input[type=number]::-webkit-inner-spin-button { -webkit-appearance:none; margin:0; }
  .wp-form input[type=number] { -moz-appearance:textfield; }

  /* select2 */
  .wp-form .select2-container { width:100% !important; }
  .wp-form .select2-container--default .select2-selection--single { height:38px !important; border:1px solid #e3e7ef !important; border-radius:9px !important; display:flex !important; align-items:center; background:#fff; }
  .wp-form .select2-container--default .select2-selection--single .select2-selection__rendered { line-height:normal !important; padding-left:11px !important; padding-right:46px !important; font-size:.86rem; color:var(--ink); width:100%; }
  .wp-form .select2-container--default .select2-selection--single .select2-selection__arrow { height:36px !important; top:1px !important; }
  .wp-form .select2-container--default .select2-selection--single .select2-selection__clear { position:absolute; right:26px; top:50%; transform:translateY(-50%); margin:0; color:#9aa1ad; }
  .wp-form .select2-container--default.select2-container--focus .select2-selection--single,
  .wp-form .select2-container--default.select2-container--open .select2-selection--single { border-color:var(--accent) !important; }

  /* line table */
  .wp-form .wp-lines { border:1px solid var(--line); border-radius:12px; overflow-x:auto; overflow-y:visible; }
  .wp-form #componentTable { margin:0 !important; border-collapse:separate; border-spacing:0; }
  .wp-form #componentTable thead th { background:var(--soft); color:var(--mz-th-color); font-size:var(--mz-th-size); font-weight:700; letter-spacing:.05em; text-transform:uppercase; padding:9px 6px; border:0; border-bottom:1px solid var(--line); white-space:nowrap; }
  .wp-form #componentTable tbody td { padding:5px 3px !important; border:0; border-bottom:1px solid #f1f2f6; background:#fff !important; vertical-align:middle; }
  .wp-form #componentTable tbody tr:last-child td { border-bottom:0; }
  .wp-form #componentTable tbody tr:hover td { background:#fafaff !important; }
  .wp-form #componentTable .form-control { height:36px; font-size:.84rem; padding:0 8px; }
  .wp-form #componentTable .amount { font-weight:700; }
  .wp-form #componentTable .btn-small, .wp-form #componentTable .remove-row { width:32px; height:32px; padding:0; border-radius:8px; font-size:1.1rem; line-height:1;
      background:#fff; color:var(--bad); border:1px solid #f3d3d3; display:inline-flex; align-items:center; justify-content:center; }
  .wp-form #componentTable .remove-row:hover { background:var(--bad-soft); }
  .wp-form #componentTable .accrual-btn.show-accrual { height:30px; padding:0 9px; border-radius:8px; font-size:.72rem; font-weight:700; background:var(--amber-soft); color:var(--amber); border:1px solid #f3dfb5; white-space:nowrap; }
  .wp-form #add-row { margin-top:10px !important; height:34px; border-radius:9px; font-size:.8rem; font-weight:600; padding:0 14px; background:#fff; color:var(--accent); border:1px dashed #c9cdf8; }
  .wp-form #add-row:hover { background:#f3f3ff; }

  /* other tables / cards on the page */
  .wp-form .card { border:1px solid var(--line); border-radius:12px; box-shadow:none; overflow:hidden; }
  .wp-form .card-header { background:var(--soft); border-bottom:1px solid var(--line); padding:10px 14px; }
  .wp-form .card-header h5, .wp-form h5 { font-size:.86rem; font-weight:700; margin:0; color:var(--ink); }
  .wp-form .card-body { padding:12px 14px; }
  .wp-form table.table:not(#componentTable) { font-size:.82rem; margin-bottom:0; }
  .wp-form table.table:not(#componentTable) th { font-size:var(--mz-th-size); letter-spacing:.05em; text-transform:uppercase; color:var(--mz-th-color); background:var(--soft); font-weight:700; border-color:var(--line); white-space:nowrap; }
  .wp-form table.table:not(#componentTable) td { border-color:#f1f2f6; vertical-align:middle; }
  .wp-form .table-bordered { border-color:var(--line); }

  /* totals */
  .wp-form .summary-strip { background:var(--soft) !important; border:1px solid var(--line) !important; border-radius:12px !important; padding:14px 16px !important; gap:12px !important; margin-top:16px !important; }
  .wp-form .summary-field label { font-size:.64rem !important; color:var(--muted) !important; }
  .wp-form .summary-field .form-control { text-align:right; font-weight:600; }
  .wp-form .summary-field input.form-control[readonly] { background:#fff !important; }
  .wp-form .summary-field-highlight .form-control { background:#eef0ff !important; border-color:#c9cdf8 !important; color:var(--accent) !important; font-size:1rem; font-weight:800; }
  .wp-form .summary-field-highlight label { color:var(--accent) !important; }

  /* buttons + alerts */
  .wp-form .wp-foot { display:flex; justify-content:flex-end; gap:8px; margin-top:16px !important; padding-top:14px; border-top:1px solid var(--line); }
  .wp-form .wp-foot .btn { height:40px; border-radius:10px; font-weight:700; font-size:.86rem; padding:0 20px; display:inline-flex; align-items:center; gap:6px; }
  .wp-form .wp-foot .btn-primary, .wp-form #submitBtn { background:var(--accent); border-color:var(--accent); }
  .wp-form .wp-foot .btn-danger { background:#fff; color:var(--bad); border:1px solid #f3d3d3; }
  .wp-form .wp-foot .btn-danger:hover { background:var(--bad-soft); }
  .wp-form .alert { border-radius:10px; font-size:.84rem; padding:9px 14px; border:1px solid; }
  .wp-form .alert-danger { background:var(--bad-soft); border-color:#f6d0d0; color:var(--bad); }
  .wp-form .alert-success { background:var(--good-soft); border-color:#c8ecda; color:var(--good); }
  .wp-form .alert-info { background:#eef0ff; border-color:#d9dcfb; color:#3730a3; }
  .wp-form .alert ul { margin:0; padding-left:18px; }
  .wp-form .mz-hb.icon { width:34px; padding:0; justify-content:center; font-size:1.05rem; }
  .wp-form .modal-content { border:0; border-radius:14px; overflow:hidden; }
  .wp-form .modal-header.bg-primary { background:linear-gradient(135deg,#3730a3,#4f46e5) !important; border:0; }
</style>
