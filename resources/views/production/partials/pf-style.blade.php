{{-- Shared production page styling (.prod-form) — used by damage links & recycle pages --}}
<style>
/* ═══════════ Production form — modern compact styling (scoped to .prod-form) ═══════════ */
.prod-form {
    --pf-accent: #4b49ac;
    --pf-accent-soft: #eeedfb;
    --pf-border: #dfe2ea;
    --pf-line: #eef0f4;
    --pf-muted: #6b7280;
    --pf-text: #1f2937;
    --pf-readonly: #f4f5f9;
    --pf-h: 34px;
    color: var(--pf-text);
}

/* ── Header panel ── */
.prod-form .pf-header {
    background: #fafbfd;
    border: 1px solid var(--pf-line);
    border-radius: 10px;
    padding: 14px 16px 4px;
    margin-bottom: 18px;
}
.prod-form .pf-grid {
    display: grid;
    grid-template-columns: repeat(12, minmax(0, 1fr));
    column-gap: 12px;
}
.prod-form .pf-field { margin-bottom: 10px; min-width: 0; }
.prod-form .span-1 { grid-column: span 1; }
.prod-form .span-2 { grid-column: span 2; }
.prod-form .span-3 { grid-column: span 3; }
.prod-form .span-4 { grid-column: span 4; }
.prod-form .span-5 { grid-column: span 5; }
.prod-form .span-6 { grid-column: span 6; }
@media (max-width: 1199px) {
    .prod-form .pf-grid { grid-template-columns: repeat(6, minmax(0, 1fr)); }
    .prod-form .pf-field { grid-column: span 2; }
    .prod-form .pf-field.pf-wide { grid-column: span 6; }
}
@media (max-width: 575px) {
    .prod-form .pf-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .prod-form .pf-field { grid-column: span 1; }
    .prod-form .pf-field.pf-wide { grid-column: span 2; }
}
.prod-form .pf-field label {
    display: block;
    float: none !important;
    width: auto !important;
    max-width: none !important;
    padding: 0 !important;
    margin: 0 0 4px !important;
    text-align: left !important;
    font-size: 11px;
    font-weight: 600;
    letter-spacing: .04em;
    text-transform: uppercase;
    color: var(--pf-muted);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.prod-form .pf-field label.required::after { content: ' *'; color: #e11d48; }

/* ── Inputs ── */
.prod-form .form-control {
    height: var(--pf-h) !important;
    padding: 4px 10px !important;
    font-size: 13px !important;
    line-height: 1.4;
    color: var(--pf-text);
    background-color: #fff;
    border: 1px solid var(--pf-border) !important;
    border-radius: 6px !important;
    box-shadow: none !important;
    transition: border-color .15s, box-shadow .15s;
}
.prod-form .form-control:focus {
    border-color: var(--pf-accent) !important;
    box-shadow: 0 0 0 3px rgba(75, 73, 172, .12) !important;
}
.prod-form .form-control[readonly],
.prod-form .form-control:disabled {
    background-color: var(--pf-readonly) !important;
    color: #4b5563 !important;
    opacity: 1;
    cursor: default;
}
.prod-form select.form-control:disabled {
    -webkit-appearance: none;
    -moz-appearance: none;
    appearance: none;
    background-image: none !important;
}
.prod-form .form-control.pf-highlight {
    background-color: var(--pf-accent-soft) !important;
    border-color: #b9b8ea !important;
    color: #2a2878 !important;
    font-weight: 600;
}

/* Quantities right-aligned (also covers rows rebuilt by AJAX) */
.prod-form #mainQuantity,
.prod-form input[name="bom_quantity[]"],
.prod-form input[name="bom_actual_quantity[]"],
.prod-form input[name="by_quantity[]"],
.prod-form input[name="by_actual_quantity[]"],
.prod-form #no_of_labourse,
.prod-form #shift_hours,
.prod-form #labor_hour_cost,
.prod-form #labor_cost {
    text-align: right;
    font-variant-numeric: tabular-nums;
}

/* ── select2 ── */
.prod-form .select2-container { width: 100% !important; }
.prod-form .select2-container .select2-selection--single {
    position: relative;
    height: var(--pf-h) !important;
    min-height: var(--pf-h) !important;
    padding: 0 !important;
    display: flex;
    align-items: center;
    background: #fff;
    border: 1px solid var(--pf-border) !important;
    border-radius: 6px !important;
}
.prod-form .select2-container--focus .select2-selection--single,
.prod-form .select2-container--open .select2-selection--single {
    border-color: var(--pf-accent) !important;
    box-shadow: 0 0 0 3px rgba(75, 73, 172, .12);
}
.prod-form .select2-container .select2-selection__rendered {
    flex: 1;
    min-width: 0;
    line-height: calc(var(--pf-h) - 2px) !important;
    padding-left: 10px !important;
    padding-right: 48px !important;
    font-size: 13px;
    color: var(--pf-text) !important;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.prod-form .select2-container .select2-selection__arrow {
    position: absolute !important;
    right: 4px !important;
    top: 0 !important;
    height: calc(var(--pf-h) - 2px) !important;
}
.prod-form .select2-container .select2-selection__clear {
    position: absolute !important;
    right: 26px !important;
    left: auto !important;
    top: 50% !important;
    transform: translateY(-50%);
    float: none !important;
    margin: 0 !important;
    padding: 0 4px !important;
    height: auto !important;
    line-height: 1 !important;
    background: transparent !important;
    border: 0 !important;
    color: #9ca3af !important;
    font-size: 16px;
    z-index: 2;
}
.prod-form .select2-container .select2-selection__clear:hover { color: #e11d48 !important; }

/* ── Tabs: underline style ── */
.prod-form .nav-tabs {
    border-bottom: 1px solid #e5e7eb !important;
    gap: 4px;
}
.prod-form .nav-tabs .nav-item { margin: 0 !important; border: 0 !important; }
.prod-form .nav-tabs .nav-link {
    border: 0 !important;
    border-bottom: 2px solid transparent !important;
    border-radius: 0 !important;
    background: transparent !important;
    color: var(--pf-muted) !important;
    font-size: 13px;
    font-weight: 500;
    padding: 9px 14px !important;
    margin-bottom: -1px;
}
.prod-form .nav-tabs .nav-link:hover { color: var(--pf-text) !important; }
.prod-form .nav-tabs .nav-link.active {
    color: var(--pf-accent) !important;
    border-bottom-color: var(--pf-accent) !important;
    font-weight: 600;
}
.prod-form .tab-content {
    border: 0 !important;
    padding: 0 !important;
    background: transparent !important;
}

/* ── Tables ── */
.prod-form .pf-table {
    width: 100%;
    table-layout: fixed;
    margin: 14px 0 0 !important;
    background: #fff;
    border: 1px solid #e6e8ef !important;
    border-radius: 8px;
    border-collapse: separate !important;
    border-spacing: 0;
    overflow: hidden;
    font-size: 13px;
}
.prod-form .pf-table thead th {
    background: #f5f6fa !important;
    color: #4b5563 !important;
    font-size: 11px !important;
    font-weight: 600 !important;
    letter-spacing: .04em;
    text-transform: uppercase;
    padding: 9px 10px !important;
    border: 0 !important;
    border-bottom: 1px solid #e6e8ef !important;
    vertical-align: middle !important;
    white-space: nowrap;
}
.prod-form .pf-table tbody td {
    padding: 5px 10px !important;
    border: 0 !important;
    border-bottom: 1px solid #f0f1f5 !important;
    vertical-align: middle !important;
    background: #fff !important;
    color: var(--pf-text);
}
.prod-form .pf-table tbody tr:last-child td { border-bottom: 0 !important; }
.prod-form .pf-table tbody tr:hover td { background: #fafaff !important; }
.prod-form .pf-table tfoot th {
    background: #f9fafb !important;
    padding: 9px 10px !important;
    border: 0 !important;
    border-top: 1px solid #e6e8ef !important;
    font-weight: 700;
}
.prod-form .pf-table .num-col { text-align: right !important; font-variant-numeric: tabular-nums; }
.prod-form .pf-table th.col-unit { width: 130px; }
.prod-form .pf-table th.col-type { width: 130px; }
.prod-form .pf-table th.num-col  { width: 140px; }

/* Read-only quantities inside rows read as plain numbers, not grey boxes */
.prod-form .pf-table input.form-control[readonly] {
    background-color: transparent !important;
    border-color: transparent !important;
    color: var(--pf-text) !important;
    padding-right: 0 !important;   /* line the number up with its column header */
}

/* Soft pill badges */
.prod-form .pf-table .badge {
    display: inline-block;
    padding: 3px 9px !important;
    border-radius: 999px !important;
    background: var(--pf-accent-soft) !important;
    color: var(--pf-accent) !important;
    font-size: 11px !important;
    font-weight: 600 !important;
    line-height: 1.4;
}
.prod-form .pf-table .badge.bg-info { background: #e0f2fe !important; color: #0369a1 !important; }

/* ── Footer buttons ── */
.prod-form .submitbutton {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-top: 16px;
    padding-top: 14px;
    border-top: 1px solid var(--pf-line);
}
.prod-form .submitbutton .btn {
    height: 36px;
    padding: 0 16px;
    margin: 0 !important;
    border-radius: 7px;
    font-size: 13px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

/* ── Equal heights: select2 vs inputs (higher specificity than the theme) ── */
.prod-form .pf-field .select2-container,
.prod-form .pf-table .select2-container {
    display: block;
    height: var(--pf-h) !important;
    margin: 0 !important;
    vertical-align: top;
}
.prod-form .pf-field .select2-container.select2-container--default .select2-selection--single,
.prod-form .pf-table .select2-container.select2-container--default .select2-selection--single,
.prod-form .pf-field .select2-container .select2-selection,
.prod-form .pf-table .select2-container .select2-selection {
    box-sizing: border-box !important;
    height: var(--pf-h) !important;
    min-height: var(--pf-h) !important;
    max-height: var(--pf-h) !important;
    border-width: 1px !important;
}
.prod-form .form-control {
    box-sizing: border-box !important;
    border-width: 1px !important;
    outline: none !important;
}
.prod-form .pf-table th.num-col { padding-right: 10px !important; }
/* Labour cost: shift column fixed, the four number columns share the rest */
.prod-form #labour-costTable th:first-child { width: 320px; }
.prod-form #labour-costTable th.num-col { width: auto; }
</style>
<style>
/* ── View page extras (read-only) ── */
.prod-form.pf-view .form-control { background-color: var(--pf-readonly) !important; }
.prod-form .pf-title { display:flex; align-items:center; gap:10px; flex-wrap:wrap; }
.prod-form .pf-title h4 { margin:0; }
.prod-form .pf-status {
    display:inline-block; padding:3px 11px; border-radius:999px;
    font-size:11px; font-weight:700; letter-spacing:.03em; text-transform:uppercase;
}
.prod-form .pf-status.s-0 { background:#fde8ec; color:#be123c; }
.prod-form .pf-status.s-1 { background:#fff4dc; color:#a16207; }
.prod-form .pf-status.s-2 { background:#dcfce7; color:#15803d; }
.prod-form .pf-status.s-5 { background:#e0f2fe; color:#0369a1; }
.prod-form .pf-sub { font-size:12px; color:var(--pf-muted); }
.prod-form .pf-summary {
    display:grid; grid-template-columns:repeat(4, minmax(0,1fr)); gap:12px; margin-bottom:16px;
}
@media (max-width: 767px) { .prod-form .pf-summary { grid-template-columns:repeat(2, minmax(0,1fr)); } }
.prod-form .pf-kpi {
    border:1px solid var(--pf-line); border-radius:10px; padding:10px 14px; background:#fff;
}
.prod-form .pf-kpi .k { font-size:11px; font-weight:600; letter-spacing:.04em; text-transform:uppercase; color:var(--pf-muted); }
.prod-form .pf-kpi .v { font-size:18px; font-weight:700; font-variant-numeric:tabular-nums; margin-top:2px; }
.prod-form .pf-kpi .v small { font-size:12px; font-weight:500; color:var(--pf-muted); }
.prod-form .pf-table td.diff-up   { color:#be123c; font-weight:600; }
.prod-form .pf-table td.diff-down { color:#15803d; font-weight:600; }
.prod-form .pf-table tbody td { white-space: normal !important; word-break: break-word; }
.prod-form .pf-table th.col-batch  { width: 150px; }
.prod-form .pf-table th.col-expiry { width: 120px; }
.prod-form .pf-table th.col-qty    { width: 110px; }
.prod-form .pf-empty { padding:18px; text-align:center; color:var(--pf-muted); font-size:13px; }
.prod-form .pf-dl { display:grid; grid-template-columns:180px 1fr; gap:8px 16px; margin-top:14px; font-size:13px; }
.prod-form .pf-dl dt { color:var(--pf-muted); font-weight:600; font-size:12px; text-transform:uppercase; letter-spacing:.04em; }
.prod-form .pf-dl dd { margin:0; }
.prod-form .pf-table td.pf-in  { color:#15803d; font-weight:600; }
.prod-form .pf-table td.pf-out { color:#be123c; font-weight:600; }
</style>
<style>
.prod-form .pf-toolbar { display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap; margin-bottom:14px; }
.prod-form .pf-section { font-size:11px; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--pf-muted); margin:18px 0 0; }
.prod-form .pf-note { font-size:12px; color:var(--pf-muted); margin-top:6px; }
.prod-form .pf-pill { display:inline-block; padding:2px 9px; border-radius:999px; background:var(--pf-accent-soft); color:var(--pf-accent); font-size:11px; font-weight:600; }
.prod-form .pf-warn { background:#fff7e6; border:1px solid #fde4b0; color:#92400e; border-radius:8px; padding:9px 12px; font-size:12.5px; margin-top:12px; }
.prod-form .pf-ok   { background:#ecfdf3; border:1px solid #bbf0cf; color:#166534; border-radius:8px; padding:9px 12px; font-size:12.5px; margin-top:12px; }
.prod-form .btn-sm-icon { height:30px; padding:0 10px; border-radius:6px; font-size:12px; display:inline-flex; align-items:center; gap:4px; }
.prod-form .pf-table td .form-control { height:30px !important; }
.prod-form .pf-table input.pf-num { text-align:right; font-variant-numeric:tabular-nums; }
</style>
