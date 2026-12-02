{{-- Shared look of the QC screens (index / create / edit / show) on top of partials.mz-style --}}
<style>
  .qc .fc, .qc select.fc { width:100%; height:38px; border:1px solid var(--line); border-radius:8px; padding:0 10px; font-size:.84rem; background:#fff; color:inherit; }
  .qc textarea.fc { height:auto; padding:8px 10px; }
  .qc .fc:focus { outline:none; border-color:var(--accent); box-shadow:var(--mz-focus-ring); }
  .qc .fc[readonly] { background:#f8f9fc; }
  .qc label.fl { display:block; font-size:.66rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--muted); margin-bottom:4px; }
  .qc label.fl.req::after { content:' *'; color:#dc2626; }
  .qc .hint { font-size:.72rem; color:var(--muted); margin-top:3px; }
  .qc .grid { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:14px 16px; }
  .qc .span2 { grid-column:span 2; } .qc .span4 { grid-column:1 / -1; }
  .qc .sec { padding:16px 18px; }
  .qc .sec-h { display:flex; align-items:center; gap:10px; padding:12px 18px; border-bottom:1px solid var(--line); font-weight:800; font-size:.88rem; }
  .qc .sec-h small { font-weight:600; color:var(--muted); font-size:.76rem; }
  .qc .sec-h .r { margin-left:auto; }
  /* select2 inside the modern forms */
  .qc .select2-container { width:100% !important; }
  .qc .select2-container .select2-selection--single { height:38px !important; border:1px solid var(--line) !important; border-radius:8px !important; display:flex; align-items:center; }
  .qc .select2-container .select2-selection--single .select2-selection__rendered { line-height:36px !important; padding-left:10px !important; font-size:.84rem; color:inherit; }
  .qc .select2-container .select2-selection--single .select2-selection__arrow { height:36px !important; top:1px !important; }
  /* pills */
  .qc .qp { display:inline-block; padding:2px 10px; border-radius:999px; font-size:.7rem; font-weight:800; white-space:nowrap; }
  .qc .qp.ok { background:#ecfdf5; color:#047857; } .qc .qp.bad { background:#fef2f2; color:#b91c1c; } .qc .qp.warn { background:#fffbeb; color:#b45309; }
  .qc .qp.info { background:#eef2ff; color:#4338ca; } .qc .qp.mute { background:#f3f4f6; color:#6b7280; }
  /* status segmented control */
  .qc .seg { display:inline-flex; border:1px solid var(--line); border-radius:10px; overflow:hidden; }
  .qc .seg input { display:none; }
  .qc .seg label { padding:9px 18px; font-weight:800; font-size:.82rem; cursor:pointer; color:var(--muted); border-right:1px solid var(--line); margin:0; user-select:none; }
  .qc .seg label:last-of-type { border-right:0; }
  .qc .seg input:checked + label.ok { background:#047857; color:#fff; }
  .qc .seg input:checked + label.bad { background:#b91c1c; color:#fff; }
  .qc .seg input:checked + label.warn { background:#b45309; color:#fff; }
  /* checklist */
  .qc .ck { width:100%; border-collapse:separate; border-spacing:0; }
  .qc .ck th { background:#f8f9fc; font-size:var(--mz-th-size); font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--mz-th-color); padding:9px 10px; border-bottom:1px solid var(--line); text-align:left; }
  .qc .ck td { padding:7px 10px; border-bottom:1px solid #f1f3f8; vertical-align:middle; font-size:.82rem; }
  .qc .ck td.spec { color:var(--muted); font-size:.78rem; }
  .qc .ck .pf { display:inline-flex; border:1px solid var(--line); border-radius:8px; overflow:hidden; }
  .qc .ck .pf input { display:none; }
  .qc .ck .pf label { padding:6px 12px; font-size:.74rem; font-weight:800; cursor:pointer; color:var(--muted); margin:0; }
  .qc .ck .pf label + input + label { border-left:1px solid var(--line); }
  .qc .ck .pf input:checked + label.p { background:#047857; color:#fff; }
  .qc .ck .pf input:checked + label.f { background:#b91c1c; color:#fff; }
  .qc .ck tr.failed td { background:#fff7f7; }
  .qc .savebar { position:sticky; bottom:0; z-index:5; display:flex; align-items:center; gap:10px; padding:12px 18px; background:#fff; border-top:1px solid var(--line); box-shadow:0 -6px 16px rgba(15,23,42,.06); }
  .qc .savebar .sum { font-size:.8rem; color:var(--muted); }
  .qc .savebar .sum b { color:inherit; }
  /* detail grid */
  .qc .dg { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); }
  .qc .dg div { padding:10px 16px; border-right:1px solid var(--line); border-bottom:1px solid var(--line); }
  .qc .dg div:nth-child(4n) { border-right:0; }
  .qc .dg span { display:block; font-size:.64rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:#475569; }
  .qc .dg b { display:block; font-size:.86rem; margin-top:2px; word-break:break-word; }
  .qc .dg .w2 { grid-column:span 2; }
  @media (max-width: 1100px) { .qc .grid, .qc .dg { grid-template-columns:repeat(2, minmax(0, 1fr)); } .qc .span2 { grid-column:span 2; } }
</style>
