@extends('layouts.layout')
@section('content')
@php
  $currencyDecimals = $currencyDecimals ?? 2;
@endphp
<style>
  .pl-app {
    --pl-ink: #1b2430;
    --pl-muted: #6b7686;
    --pl-line: #e6e9ef;
    --pl-soft: #f6f8fb;
    --pl-card: #ffffff;
    --pl-accent: #1f4e8c;
    --pl-accent-soft: #e9f0fa;
    --pl-pos: #127a4a;
    --pl-neg: #c0392b;
    --pl-total: #0f2a4d;
    color: var(--pl-ink);
    font-variant-numeric: tabular-nums;
  }
  .pl-app .pl-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 12px; margin-bottom: 14px; }
  .pl-app .pl-title { font-size: 1.35rem; font-weight: 700; margin: 0; letter-spacing: -.01em; }
  .pl-app .pl-sub { color: var(--pl-muted); font-size: .85rem; }
  .pl-app .pl-card { background: var(--pl-card); border: 1px solid var(--pl-line); border-radius: 12px; box-shadow: 0 1px 2px rgba(16, 24, 40, .04); }
  .pl-app .pl-toolbar { padding: 12px 14px; display: flex; flex-wrap: wrap; gap: 10px 14px; align-items: flex-end; }
  .pl-app .pl-field label { display: block; font-size: .72rem; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; color: var(--pl-muted); margin-bottom: 4px; }
  /* fixed control height so every label in the toolbar lines up, whatever the app theme does to inputs */
  .pl-app .pl-field .form-select, .pl-app .pl-field .form-control {
    height: 36px !important; min-height: 36px; padding: 4px 10px !important; font-size: .85rem; line-height: 1.4;
    border: 1px solid #d5dbe4 !important; border-radius: 8px !important; box-shadow: none !important; background-color: #fff;
  }
  .pl-app .pl-field select.form-select { min-width: 190px; padding-right: 30px !important; }
  .pl-app .pl-field input[type=date].form-control { min-width: 150px; }
  .pl-app .pl-field .form-select:focus, .pl-app .pl-field .form-control:focus { border-color: var(--pl-accent) !important; box-shadow: 0 0 0 3px rgba(31, 78, 140, .12) !important; }
  .pl-app .pl-seg { display: inline-flex; border: 1px solid #d5dbe4; border-radius: 8px; overflow: hidden; height: 36px; }
  .pl-app .pl-seg button { border: 0; background: #fff; padding: 0 13px; font-size: .82rem; color: var(--pl-muted); line-height: 34px; }
  .pl-app .pl-seg button + button { border-left: 1px solid var(--pl-line); }
  .pl-app .pl-seg button.active { background: var(--pl-accent); color: #fff; }
  /* self-contained switch: does not depend on the theme's checkbox styles */
  .pl-app .pl-field label.pl-switch, .pl-app .pl-switch { position: relative; display: inline-flex; align-items: center; gap: 8px; font-size: .82rem; color: var(--pl-ink); height: 36px; cursor: pointer; user-select: none; margin: 0; white-space: nowrap; text-transform: none; letter-spacing: 0; font-weight: 500; }
  .pl-app .pl-switch input { position: absolute; opacity: 0; width: 1px; height: 1px; margin: 0; pointer-events: none; }
  .pl-app .pl-knob { position: relative; flex: 0 0 auto; width: 32px; height: 18px; border-radius: 999px; background: #cfd5de; transition: background .15s; }
  .pl-app .pl-knob::after { content: ''; position: absolute; top: 2px; left: 2px; width: 14px; height: 14px; border-radius: 50%; background: #fff; box-shadow: 0 1px 2px rgba(0,0,0,.2); transition: transform .15s; }
  .pl-app .pl-switch input:checked + .pl-knob { background: var(--pl-accent); }
  .pl-app .pl-switch input:checked + .pl-knob::after { transform: translateX(14px); }
  .pl-app .pl-switch input:focus-visible + .pl-knob { outline: 2px solid var(--pl-accent); outline-offset: 2px; }
  .pl-app .pl-actions { margin-left: auto; display: flex; gap: 6px; flex-wrap: wrap; }
  .pl-app .btn-pl { background: var(--pl-accent); color: #fff; border: 0; height: 36px; border-radius: 8px; font-weight: 600; font-size: .85rem; }
  .pl-app .pl-btn { display: inline-flex; align-items: center; gap: 6px; height: 34px; padding: 0 12px; border: 1px solid #d5dbe4; border-radius: 8px; background: #fff; color: var(--pl-ink); font-size: .82rem; font-weight: 600; }
  .pl-app .pl-btn svg { width: 15px; height: 15px; }
  .pl-app .pl-btn:hover:not(:disabled) { border-color: var(--pl-accent); color: var(--pl-accent); }
  .pl-app .pl-btn:disabled { opacity: .45; cursor: default; }
  .pl-app .pl-btn.xls svg { color: #1d7044; } .pl-app .pl-btn.pdf svg { color: #b42318; }
  .pl-app .pl-print-head { display: none; }
  .pl-app .btn-pl:hover { background: #173e71; color: #fff; }

  .pl-app .pl-kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin: 14px 0; }
  @media (max-width: 1100px) { .pl-app .pl-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
  @media (max-width: 560px) { .pl-app .pl-kpis { grid-template-columns: 1fr; } }
  .pl-app .pl-kpi { padding: 14px 16px; position: relative; cursor: pointer; transition: box-shadow .15s, border-color .15s, transform .15s; border-top: 3px solid var(--pl-accent); }
  .pl-app .pl-kpi:hover, .pl-app .pl-kpi:focus-visible { border-color: #b9c8de; box-shadow: 0 6px 18px rgba(16, 24, 40, .08); transform: translateY(-1px); outline: none; }
  .pl-app .pl-kpi .k-more { position: absolute; top: 12px; right: 14px; font-size: .72rem; color: var(--pl-accent); font-weight: 600; opacity: .7; }
  .pl-app .pl-kpi:hover .k-more { opacity: 1; }
  .pl-app .pl-kpi .k-label { font-size: .75rem; font-weight: 600; color: var(--pl-muted); text-transform: uppercase; letter-spacing: .04em; }
  .pl-app .pl-kpi .k-value { font-size: 1.45rem; font-weight: 700; margin: 4px 0 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .pl-app .pl-kpi .k-meta { font-size: .78rem; color: var(--pl-muted); display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
  .pl-app .pl-chip { display: inline-flex; align-items: center; gap: 3px; border-radius: 999px; padding: 1px 8px; font-weight: 600; font-size: .74rem; }
  .pl-app .pl-chip.good { background: #e3f4ec; color: var(--pl-pos); }
  .pl-app .pl-chip.bad { background: #fbe9e7; color: var(--pl-neg); }
  .pl-app .pl-chip.flat { background: var(--pl-soft); color: var(--pl-muted); }

  .pl-app .pl-grid { display: grid; grid-template-columns: minmax(0, 1fr); gap: 12px; }
  .pl-app .pl-card-head { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 12px; padding: 10px 14px; border-bottom: 1px solid var(--pl-line); }
  .pl-app .pl-card-head h6 { margin: 0; font-weight: 700; font-size: .92rem; }
  .pl-app .pl-chart-wrap { position: relative; height: 260px; padding: 10px 14px 14px; }

  .pl-app .pl-search { max-width: 260px; font-size: .84rem; }
  .pl-app .pl-table-wrap { overflow: auto; max-height: calc(100vh - 220px); }
  .pl-app table.pl-table { width: 100%; border-collapse: separate; border-spacing: 0; font-size: .84rem; }
  .pl-app .pl-table th { position: sticky; top: 0; z-index: 2; background: #f1f4f9; color: var(--pl-muted); font-weight: 600; font-size: .74rem; text-transform: uppercase; letter-spacing: .03em; padding: 8px 10px; border-bottom: 1px solid var(--pl-line); white-space: nowrap; text-align: right; }
  /* frozen account column: needs a SOLID background (per row type), otherwise
     the amounts scrolling underneath show through the account names */
  .pl-app .pl-table th:first-child, .pl-app .pl-table td:first-child { position: sticky; left: 0; z-index: 1; text-align: left; min-width: 300px; max-width: 420px; background: #fff; box-shadow: 1px 0 0 #e6e9ef, 6px 0 8px -6px rgba(16, 24, 40, .18); white-space: normal; }
  .pl-app .pl-table tr.r-stage td:first-child { background: var(--pl-accent-soft); }
  .pl-app .pl-table tr.r-stagetotal td:first-child { background: #fbfcfe; }
  .pl-app .pl-table tr.r-total td:first-child { background: var(--pl-total); }
  .pl-app .pl-table tr.r-total.r-net td:first-child { background: #0f5132; }
  .pl-app .pl-table tr.r-gap td:first-child { background: #fff; box-shadow: none; }
  .pl-app .pl-table tr.r-ledger:hover td:first-child, .pl-app .pl-table tr.r-group:hover td:first-child { background: #f7f9fc; }
  .pl-app .pl-toggles { display: flex; align-items: center; gap: 22px; }
  .pl-app .pl-table th:first-child { z-index: 3; background: #f1f4f9; }
  .pl-app .pl-table td { padding: 5px 10px; border-bottom: 1px solid #f0f2f6; text-align: right; white-space: nowrap; background: #fff; }
  .pl-app .pl-table tr.r-ledger td:first-child { color: #2d3644; }
  .pl-app .pl-table tr.r-group td { font-weight: 600; }
  .pl-app .pl-table tr.r-stage td { background: var(--pl-accent-soft); color: var(--pl-accent); font-weight: 700; text-transform: uppercase; font-size: .78rem; letter-spacing: .04em; padding-top: 8px; padding-bottom: 8px; }
  .pl-app .pl-table tr.r-stagetotal td { font-weight: 700; border-top: 1px solid #cfd6e2; background: #fbfcfe; }
  .pl-app .pl-table tr.r-total td { background: var(--pl-total); color: #fff; font-weight: 700; padding-top: 9px; padding-bottom: 9px; }
  .pl-app .pl-table tr.r-total.r-net td { background: #0f5132; font-size: .92rem; }
  .pl-app .pl-table tr.r-total td .neg, .pl-app .pl-table tr.r-total td .var-bad { color: #ffb4a8; }
  .pl-app .pl-table tr.r-total td .var-good { color: #9be7c1; }
  .pl-app .pl-table tr.r-gap td { height: 8px; padding: 0; border: 0; background: #fff; }
  /* % of revenue columns: narrow and quieter than the amounts */
  .pl-app .pl-table th.pl-pct, .pl-app .pl-table td.pl-pct { font-size: .74rem; padding-left: 4px; padding-right: 12px; color: #7a8595; min-width: 52px; }
  .pl-app .pl-table tr.r-total td.pl-pct { color: #c9d5e6; }
  .pl-app .pl-table tr.r-stagetotal td.pl-pct, .pl-app .pl-table tr.r-group td.pl-pct { color: #5d6878; }
  .pl-app .pl-table tr.r-ledger:hover td, .pl-app .pl-table tr.r-group:hover td { background: #f7f9fc; }
  .pl-app .neg { color: var(--pl-neg); }
  .pl-app .muted { color: #a2abb8; }
  .pl-app .pl-tg { display: inline-flex; width: 18px; height: 18px; align-items: center; justify-content: center; border: 0; background: transparent; color: var(--pl-muted); padding: 0; margin-right: 2px; transition: transform .12s; }
  .pl-app .pl-tg.open { transform: rotate(90deg); }
  .pl-app .pl-tg-sp { display: inline-block; width: 20px; }
  .pl-app .pl-code { color: var(--pl-muted); font-size: .76rem; margin-right: 6px; }
  .pl-app .pl-part { font-size: .68rem; color: var(--pl-muted); font-weight: 500; border: 1px solid var(--pl-line); border-radius: 4px; padding: 0 4px; margin-left: 6px; }
  .pl-app .pl-drill { cursor: pointer; }
  .pl-app .pl-drill:hover { text-decoration: underline; color: var(--pl-accent); }
  .pl-app .var-good { color: var(--pl-pos); }
  .pl-app .var-bad { color: var(--pl-neg); }
  .pl-app mark { background: #fff3bf; padding: 0 1px; }
  .pl-app .pl-empty { padding: 48px 16px; text-align: center; color: var(--pl-muted); }
  .pl-app .pl-loading { position: absolute; inset: 0; background: rgba(255, 255, 255, .7); display: none; align-items: center; justify-content: center; z-index: 5; border-radius: 12px; }
  .pl-app .pl-loading.show { display: flex; }
  .pl-app .pl-notes { font-size: .82rem; }
  .pl-app .pl-notes .alert { padding: 8px 12px; margin-bottom: 8px; }
  .pl-app details.pl-class summary { cursor: pointer; font-weight: 600; font-size: .85rem; padding: 10px 14px; list-style: none; }
  .pl-app details.pl-class summary::-webkit-details-marker { display: none; }
  .pl-app details.pl-class table { font-size: .8rem; }
  #plLedgerModal .table { font-size: .8rem; }
  /* own alignment / close button: the app theme left-aligns th/td and has no .text-end / .btn-close */
  .pl-app .pl-table th, .pl-app .pl-table td { text-align: right !important; }
  .pl-app .pl-table th:first-child, .pl-app .pl-table td:first-child, .pl-app .pl-table td.pl-empty { text-align: left !important; }
  .pl-app .pl-table td.pl-empty { text-align: center !important; }
  .pl-r, #plLedgerModal th.pl-r, #plLedgerModal td.pl-r, .pl-app th.pl-r, .pl-app td.pl-r { text-align: right !important; }
  #plLedgerModal th, #plLedgerModal td { vertical-align: middle; }
  #plLedgerModal thead th { background: #f1f4f9 !important; color: #6b7686 !important; font-size:var(--mz-th-size); text-transform: uppercase; letter-spacing: .03em; border-bottom: 1px solid #e6e9ef; }
  #plLedgerModal tfoot th { background: #f4f7fb !important; color: #1b2430 !important; }
  #plLedgerModal .pl-close { border: 0; background: transparent; font-size: 1.6rem; line-height: 1; color: #6b7686; padding: 0 4px; margin-left: 12px; }
  #plLedgerModal .pl-close:hover { color: #1b2430; }
  #plLedgerModal .pl-back { border: 1px solid #d5dbe4; background: #fff; border-radius: 8px; height: 32px; padding: 0 10px; font-size: .8rem; font-weight: 600; margin-right: 10px; }
  #plLedgerModal .kb-sec { padding: 14px 18px; border-bottom: 1px solid #eef1f5; }
  #plLedgerModal .kb-sec h6 { font-size: .74rem; text-transform: uppercase; letter-spacing: .04em; color: #6b7686; font-weight: 700; margin: 0 0 8px; }
  #plLedgerModal .kb-chart { position: relative; height: 210px; }
  #plLedgerModal .kb-head { display: flex; flex-wrap: wrap; gap: 18px; align-items: baseline; }
  #plLedgerModal .kb-big { font-size: 1.7rem; font-weight: 700; font-variant-numeric: tabular-nums; }
  #plLedgerModal .kb-bar { height: 6px; border-radius: 3px; background: #dbe5f3; overflow: hidden; min-width: 80px; }
  #plLedgerModal .kb-bar > span { display: block; height: 100%; background: #5b86c5; }
  #plLedgerModal .kb-bar.exp > span { background: #d4917e; }
  #plLedgerModal tr.kb-total td { font-weight: 700; background: #f4f7fb; }
  #plLedgerModal .kb-link { cursor: pointer; color: #1f4e8c; }
  #plLedgerModal .kb-link:hover { text-decoration: underline; }
  #plLedgerModal td, #plLedgerModal th { font-variant-numeric: tabular-nums; }
  /* the modal sits outside .pl-app, so it needs its own colour classes */
  #plLedgerModal .neg, #plLedgerModal .var-bad { color: #c0392b; }
  #plLedgerModal .var-good { color: #127a4a; }
  #plLedgerModal .muted { color: #a2abb8; }
  #plLedgerModal td, #plLedgerModal th { white-space: nowrap; }
  #plLedgerModal td.desc { white-space: normal; min-width: 220px; }
  #plLedgerModal th:first-child, #plLedgerModal td:first-child { padding-left: 16px; }
  #plLedgerModal th:last-child, #plLedgerModal td:last-child { padding-right: 16px; }

  @media print {
    .pl-app .pl-toolbar, .pl-app .pl-actions, .pl-app .pl-no-print, .pl-app .pl-tg, .pl-app .k-more { display: none !important; }
    .pl-app .pl-print-head { display: flex !important; justify-content: space-between; align-items: flex-start; margin-bottom: 10px; }
    .pl-app .pl-print-head img { max-width: 4.5cm; max-height: 1.8cm; object-fit: contain; }
    .pl-app .pl-head { display: none; }
    .pl-app .pl-table-wrap { max-height: none; overflow: visible; }
    .pl-app .pl-card { box-shadow: none; }
    .pl-app .pl-table th { position: static; }
  }
</style>

<div class="pl-app container-fluid py-3">
  <div class="pl-print-head">
    <div>
      <div style="font-size:19px;font-weight:700">{{ $storeHeader['name'] ?? $storeName }}</div>
      @if(!empty($storeHeader['address']))<div style="font-size:11px;color:#666;white-space:pre-line">{{ $storeHeader['address'] }}</div>@endif
      <div style="font-size:15px;font-weight:700;margin-top:8px">Profit &amp; Loss Statement <span id="plPrintPeriod" style="font-weight:400;color:#555"></span></div>
    </div>
    @if(!empty($storeHeader['logo_url']))<img src="{{ $storeHeader['logo_url'] }}" alt="Logo">@endif
  </div>
  <div class="pl-head">
    <div>
      <h1 class="pl-title">Profit &amp; Loss</h1>
      <div class="pl-sub"><span id="plPeriodLabel">Built from the chart of accounts — no P&amp;L definition needed</span>{{ $storeName ? ' · ' . $storeName : '' }}</div>
    </div>
    <div class="pl-actions">
      <button type="button" class="pl-btn xls" id="plExcel" disabled title="Download as Excel">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13l4 5M12 13l-4 5"/></svg>Excel</button>
      <button type="button" class="pl-btn pdf" id="plPdf" disabled title="Open as PDF">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M9 15h6M9 18h4"/></svg>PDF</button>
      <button type="button" class="pl-btn" id="plPrint" disabled title="Print">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>Print</button>
    </div>
  </div>

  <div class="pl-card">
    <form class="pl-toolbar" id="plForm" onsubmit="return false;">
      <div class="pl-field">
        <label for="plPreset">Period</label>
        <select class="form-select" id="plPreset">
          <option value="this_month">This month</option>
          <option value="last_month">Last month</option>
          <option value="this_quarter">This quarter</option>
          <option value="last_quarter">Last quarter</option>
          <option value="fy_to_date">This financial year to date</option>
          <option value="last_fy">Last financial year</option>
          <option value="ytd">Calendar year to date</option>
          <option value="last_12">Last 12 months</option>
          <option value="custom">Custom…</option>
        </select>
      </div>
      <div class="pl-field">
        <label for="plFrom">From</label>
        <input type="date" class="form-control" id="plFrom">
      </div>
      <div class="pl-field">
        <label for="plTo">To</label>
        <input type="date" class="form-control" id="plTo">
      </div>
      <div class="pl-field">
        <label>Columns</label>
        <div class="pl-seg" id="plColumns" role="group">
          <button type="button" data-v="total" class="active">Total</button>
          <button type="button" data-v="monthly">Monthly</button>
          <button type="button" data-v="quarterly">Quarterly</button>
        </div>
      </div>
      <div class="pl-field">
        <label for="plCompare">Compare with</label>
        <select class="form-select" id="plCompare">
          <option value="none">No comparison</option>
          <option value="previous">Previous period</option>
          <option value="last_year">Same period last year</option>
        </select>
      </div>
      <div class="pl-field">
        <label>Show</label>
        <div class="pl-toggles">
          <label class="pl-switch"><input type="checkbox" id="plPct" checked><span class="pl-knob"></span>% of revenue</label>
          <label class="pl-switch"><input type="checkbox" id="plZero"><span class="pl-knob"></span>Zero accounts</label>
        </div>
      </div>
      <div class="pl-field">
        <label>&nbsp;</label>
        <button type="button" class="btn btn-pl px-3" id="plRun">Generate</button>
      </div>
    </form>
  </div>

  <div id="plError" class="alert alert-danger mt-3 d-none"></div>

  <div class="pl-kpis" id="plKpis"></div>

  <div class="pl-notes" id="plNotes"></div>

  <div class="pl-grid">
    {{-- (2026-11-25) weekly / monthly / quarterly / half-yearly / yearly comparison (partials.period-split) --}}
    <div class="pl-no-print" id="plChartCard" style="display:none"><div id="plSplit"></div></div>

    <div class="pl-card position-relative">
      <div class="pl-loading" id="plLoading"><div class="spinner-border text-primary" role="status"></div></div>
      <div class="pl-card-head pl-no-print">
        <h6>Statement</h6>
        <input type="search" class="form-control form-control-sm pl-search" id="plSearch" placeholder="Find an account or code…">
        <div class="pl-seg" id="plLevel" style="margin-left:auto">
          <button type="button" data-v="0">Sections</button>
          <button type="button" data-v="1" class="active">Groups</button>
          <button type="button" data-v="99">All accounts</button>
        </div>
      </div>
      <div class="pl-table-wrap">
        <table class="pl-table" id="plTable">
          <thead id="plThead"></thead>
          <tbody id="plTbody"><tr><td class="pl-empty" colspan="9">Choose a period and press Generate.</td></tr></tbody>
        </table>
      </div>
    </div>

    <div class="pl-card pl-no-print" id="plClassCard" style="display:none">
      <details class="pl-class">
        <summary>How accounts were classified <span class="pl-sub" id="plClassCount"></span></summary>
        <div class="px-3 pb-3">
          <p class="pl-sub mb-2">
            Each Revenue / Expense account is placed by its group in the chart of accounts. Nearest group name decides; accounts with no recognised group name fall back to Revenue / Operating Expenses.
            @if($hasStageColumn)
              To move a group, set <code>pl_stage</code> on that account head.
            @else
              To override a group, add a <code>pl_stage</code> column to <code>account_heads</code> and fill it on the group.
            @endif
            Values: @foreach($stages as $k => $s)<code>{{ $k }}</code>@if(!$loop->last), @endif @endforeach.
          </p>
          <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
              <thead><tr><th>Decided by</th><th>Shown under</th><th>How</th><th class="pl-r">Accounts</th></tr></thead>
              <tbody id="plClassBody"></tbody>
            </table>
          </div>
        </div>
      </details>
    </div>
  </div>
</div>

<div class="modal fade" id="plLedgerModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="pl-back" id="plBack" style="display:none">&larr; Back</button>
        <div style="margin-right:auto">
          <h5 class="modal-title" id="plLedgerTitle">Transactions</h5>
          <div class="pl-sub" id="plLedgerSub" style="color:#6b7686;font-size:.82rem"></div>
        </div>
        <button type="button" class="pl-close" data-bs-dismiss="modal" data-dismiss="modal" aria-label="Close">&times;</button>
      </div>
      <div class="modal-body p-0" id="plLedgerBody"></div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
@include('partials.period-split')
<script>
(function () {
  'use strict';

  const DEC = {{ (int) $currencyDecimals }};
  const FY_STARTS = @json($fyStarts);
  const URLS = {
    data:  @json(route('profit-loss.data')),
    split: @json(route('profit-loss.split')),
    excel: @json(route('profit-loss.export.excel')),
    pdf:   @json(route('profit-loss.export.pdf')),
    ledger: @json(url('profit-loss/ledger')),
  };
  const STORE_KEY = 'pl_coa_prefs_v1';

  const $ = (s) => document.querySelector(s);
  const el = {
    preset: $('#plPreset'), from: $('#plFrom'), to: $('#plTo'), compare: $('#plCompare'),
    pct: $('#plPct'), zero: $('#plZero'), run: $('#plRun'), cols: $('#plColumns'), level: $('#plLevel'),
    thead: $('#plThead'), tbody: $('#plTbody'), kpis: $('#plKpis'), err: $('#plError'),
    loading: $('#plLoading'), search: $('#plSearch'), notes: $('#plNotes'),
    chartCard: $('#plChartCard'), classCard: $('#plClassCard'), classBody: $('#plClassBody'),
    excel: $('#plExcel'), pdf: $('#plPdf'), print: $('#plPrint'), label: $('#plPeriodLabel'),
  };

  const state = { data: null, expanded: new Set(), level: 1, columns: 'total', chart: null };

  // ---------- formatting ----------
  const nf = new Intl.NumberFormat(undefined, { minimumFractionDigits: DEC, maximumFractionDigits: DEC });
  const nf0 = new Intl.NumberFormat(undefined, { maximumFractionDigits: 0 });
  const eps = Math.pow(10, -DEC) / 2;
  function money(v, opts = {}) {
    if (v === null || v === undefined || isNaN(v)) return '<span class="muted">—</span>';
    if (Math.abs(v) < eps) return opts.blankZero ? '<span class="muted">–</span>' : nf.format(0);
    const s = nf.format(Math.abs(v));
    return v < 0 ? '<span class="neg">(' + s + ')</span>' : s;
  }
  function compact(v) {
    const a = Math.abs(v);
    const s = a >= 1e9 ? (a / 1e9).toFixed(2) + 'B' : a >= 1e6 ? (a / 1e6).toFixed(2) + 'M' : a >= 1e4 ? (a / 1e3).toFixed(1) + 'K' : nf.format(a);
    return (v < 0 ? '−' : '') + s;
  }
  function pct(v, digits = 1) {
    if (v === null || v === undefined || !isFinite(v)) return '<span class="muted">—</span>';
    const s = (Math.abs(v) * 100).toFixed(digits) + '%';
    return v < 0 && Math.abs(v) * 100 >= 0.5 * Math.pow(10, -digits) ? '<span class="neg">−' + s + '</span>' : s;
  }
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  // ---------- dates / presets ----------
  const iso = (d) => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
  const ymd = (s) => { const [y, m, d] = s.split('-').map(Number); return new Date(y, m - 1, d); };
  function fyStartFor(date) {           // latest financial-year start on or before date, or null
    let start = null;
    FY_STARTS.forEach((s) => { if (ymd(s) <= date) start = ymd(s); });
    return start;
  }
  function presetRange(p) {
    const t = new Date(); t.setHours(0, 0, 0, 0);
    const y = t.getFullYear(), m = t.getMonth();
    const q = Math.floor(m / 3);
    switch (p) {
      case 'this_month': return [new Date(y, m, 1), new Date(y, m + 1, 0)];
      case 'last_month': return [new Date(y, m - 1, 1), new Date(y, m, 0)];
      case 'this_quarter': return [new Date(y, q * 3, 1), new Date(y, q * 3 + 3, 0)];
      case 'last_quarter': return [new Date(y, q * 3 - 3, 1), new Date(y, q * 3, 0)];
      case 'ytd': return [new Date(y, 0, 1), t];
      case 'last_12': return [new Date(y, m - 11, 1), new Date(y, m + 1, 0)];
      case 'fy_to_date': return [fyStartFor(t) || new Date(y, 0, 1), t];
      case 'last_fy': {
        const cur = fyStartFor(t) || new Date(y, 0, 1);
        const prevEnd = new Date(cur); prevEnd.setDate(prevEnd.getDate() - 1);
        const prevStart = fyStartFor(prevEnd) || new Date(cur.getFullYear() - 1, cur.getMonth(), cur.getDate());
        return [prevStart, prevEnd];
      }
    }
    return null;
  }
  function applyPreset() {
    const r = presetRange(el.preset.value);
    if (r) { el.from.value = iso(r[0]); el.to.value = iso(r[1]); }
  }

  // ---------- prefs ----------
  function savePrefs() {
    try {
      localStorage.setItem(STORE_KEY, JSON.stringify({
        preset: el.preset.value, from: el.from.value, to: el.to.value, compare: el.compare.value,
        pct: el.pct.checked, zero: el.zero.checked, columns: state.columns, level: state.level,
      }));
    } catch (e) {}
  }
  function loadPrefs() {
    let p = null;
    try { p = JSON.parse(localStorage.getItem(STORE_KEY) || 'null'); } catch (e) {}
    if (!p) { el.preset.value = 'this_month'; applyPreset(); return; }
    el.preset.value = p.preset || 'this_month';
    if (el.preset.value === 'custom' && p.from && p.to) { el.from.value = p.from; el.to.value = p.to; } else { applyPreset(); }
    el.compare.value = p.compare || 'none';
    el.pct.checked = p.pct !== false;
    el.zero.checked = !!p.zero;
    setSeg(el.cols, p.columns || 'total'); state.columns = p.columns || 'total';
    setSeg(el.level, String(p.level ?? 1)); state.level = p.level ?? 1;
  }
  function setSeg(group, v) {
    group.querySelectorAll('button').forEach((b) => b.classList.toggle('active', b.dataset.v === String(v)));
  }

  function params(extra = {}) {
    return new URLSearchParams(Object.assign({
      from: el.from.value, to: el.to.value, columns: state.columns, compare: el.compare.value,
      pct: el.pct.checked ? 1 : 0, show_zero: el.zero.checked ? 1 : 0,
    }, extra));
  }

  // ---------- load ----------
  async function generate() {
    if (!el.from.value || !el.to.value) { showError('Choose both dates.'); return; }
    if (el.from.value > el.to.value) { showError('"From" must be on or before "To".'); return; }
    showError(null);
    el.loading.classList.add('show');
    el.run.disabled = true;
    savePrefs();
    try {
      const res = await fetch(URLS.data + '?' + params(), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
      const body = await res.json().catch(() => ({}));
      if (!res.ok || body.error) {
        const msg = body.message || (body.errors ? Object.values(body.errors).flat().join(' ') : 'The P&L could not be generated.');
        throw new Error(msg);
      }
      state.data = body;
      if (!state.expanded.size) initExpansion();
      render();
      [el.excel, el.pdf, el.print].forEach((b) => b.disabled = false);
    } catch (e) {
      showError(e.message);
    } finally {
      el.loading.classList.remove('show');
      el.run.disabled = false;
    }
  }
  function showError(msg) {
    el.err.classList.toggle('d-none', !msg);
    el.err.textContent = msg || '';
  }

  // ---------- columns ----------
  function columns() {
    const d = state.data, cols = [];
    const split = d.periods.length > 1, withPct = el.pct.checked;
    d.periods.forEach((p) => {
      cols.push({ key: p.key, label: p.label, kind: 'value', from: p.from, to: p.to });
      // % of that month's / quarter's own revenue, right after its amount
      if (withPct && split) cols.push({ key: p.key, label: '%', title: p.label + ': % of revenue', kind: 'pct' });
    });
    if (split) cols.push({ key: 'total', label: 'Total', kind: 'value', strong: true, from: d.from, to: d.to });
    if (withPct) cols.push({ key: 'total', label: '% Rev', title: 'Total: % of revenue', kind: 'pct' });
    if (d.compare) {
      cols.push({ key: 'cmp', label: d.compare.short, title: d.compare.label, kind: 'value', from: d.compare.from, to: d.compare.to });
      cols.push({ key: 'var', label: 'Change', kind: 'var' });
      cols.push({ key: 'varp', label: 'Change %', kind: 'varp' });
    }
    return cols;
  }
  const td = (col, html) => '<td' + (col.kind === 'pct' ? ' class="pl-pct"' : '') + '>' + html + '</td>';
  function cell(col, values, income, opts = {}) {
    const v = values[col.key];
    if (col.kind === 'value') {
      const html = money(v, opts);
      return opts.drill && col.from && Math.abs(v || 0) >= eps
        ? '<span class="pl-drill" data-from="' + col.from + '" data-to="' + col.to + '">' + html + '</span>' : html;
    }
    if (col.kind === 'pct') {
      const rev = state.data.revenue_values[col.key] || 0;
      return Math.abs(rev) < eps ? '<span class="muted">—</span>' : pct((values[col.key] || 0) / rev);
    }
    const cur = values.total || 0, base = values.cmp || 0, diff = cur - base;
    if (Math.abs(diff) < eps) return '<span class="muted">–</span>';
    const good = income ? diff > 0 : diff < 0;
    if (col.kind === 'var') return '<span class="' + (good ? 'var-good' : 'var-bad') + '">' + (diff > 0 ? '+' : '−') + nf.format(Math.abs(diff)) + '</span>';
    if (Math.abs(base) < eps) return '<span class="muted">new</span>';
    const p = diff / Math.abs(base);
    return '<span class="' + (good ? 'var-good' : 'var-bad') + '">' + (p > 0 ? '▲ ' : '▼ ') + (Math.abs(p) * 100).toFixed(1) + '%</span>';
  }

  // ---------- tree state ----------
  function walk(nodes, fn, depth = 1, parent = null) {
    nodes.forEach((n) => { fn(n, depth, parent); if (n.children && n.children.length) walk(n.children, fn, depth + 1, n); });
  }
  function initExpansion() {
    state.expanded = new Set();
    if (!state.data) return;
    state.data.rows.forEach((r) => {
      if (r.type !== 'stage') return;
      if (state.level >= 1) state.expanded.add('S:' + r.key);
      walk(r.nodes, (n) => {
        if (n.kind !== 'group') return;
        // Groups: open every group that has sub-groups; All accounts: open everything
        if (state.level >= 99 || (state.level === 1 && n.children.some((c) => c.kind === 'group'))) state.expanded.add(r.key + ':' + n.ref);
      });
    });
  }

  // ---------- render ----------
  function render() {
    const d = state.data;
    el.label.textContent = d.period_label + (d.compare ? ' · compared with ' + d.compare.label : '');
    const pp = document.getElementById('plPrintPeriod'); if (pp) pp.textContent = '· ' + el.label.textContent;
    renderKpis(d);
    renderTable(d);
    renderChart(d);
    renderNotes(d);
  }

  function renderKpis(d) {
    const items = [
      ['revenue', 'Revenue', true],
      ['gross_profit', 'Gross profit', true],
      ['operating_profit', 'Operating profit', true],
      ['net_profit', 'Net profit', true],
    ];
    el.kpis.innerHTML = items.map(([key, label, income]) => {
      const k = d.kpis[key];
      let chip = '';
      if (d.compare) {
        if (k.change_pct === null) chip = '<span class="pl-chip flat">no base</span>';
        else {
          const good = income ? k.change_pct > 0 : k.change_pct < 0;
          chip = '<span class="pl-chip ' + (Math.abs(k.change_pct) < 0.0005 ? 'flat' : good ? 'good' : 'bad') + '">' + (k.change_pct >= 0 ? '▲ ' : '▼ ') + (Math.abs(k.change_pct) * 100).toFixed(1) + '%</span>';
        }
      }
      const margin = k.margin !== null ? '<span>Margin ' + pct(k.margin) + (k.margin_cmp !== null && d.compare ? ' <span class="muted">vs ' + (k.margin_cmp * 100).toFixed(1) + '%</span>' : '') + '</span>' : '';
      const cmp = d.compare && k.compare !== null ? '<span class="muted">' + esc(d.compare.short) + ': ' + compact(k.compare) + '</span>' : '';
      return '<div class="pl-card pl-kpi" role="button" tabindex="0" data-kpi="' + key + '" title="Click for the breakdown"><span class="k-more">Breakdown ›</span><div class="k-label">' + label + '</div>'
        + '<div class="k-value' + (k.value < 0 ? ' neg' : '') + '" title="' + nf.format(k.value) + '">' + compact(k.value) + '</div>'
        + '<div class="k-meta">' + chip + margin + cmp + '</div></div>';
    }).join('');
  }

  function renderTable(d) {
    const cols = columns();
    const q = el.search.value.trim().toLowerCase();
    const showZero = el.zero.checked;

    el.thead.innerHTML = '<tr><th>Account</th>' + cols.map((c) => '<th' + (c.kind === 'pct' ? ' class="pl-pct"' : '') + (c.title ? ' title="' + esc(c.title) + '"' : '') + '>' + esc(c.label) + '</th>').join('') + '</tr>';

    // search: which nodes match, and which groups must open to show them
    const matchSet = new Set(), openForSearch = new Set();
    if (q) {
      d.rows.forEach((r) => {
        if (r.type !== 'stage') return;
        const path = [];
        (function rec(nodes) {
          nodes.forEach((n) => {
            path.push(n);
            const hit = (n.name || '').toLowerCase().includes(q) || String(n.code || '').toLowerCase().includes(q);
            if (hit) { matchSet.add(r.key + ':' + n.ref); path.slice(0, -1).forEach((p) => openForSearch.add(r.key + ':' + p.ref)); openForSearch.add('S:' + r.key); }
            if (n.children.length) rec(n.children);
            path.pop();
          });
        })(r.nodes);
      });
    }
    const subtreeHasMatch = (stage, n) => matchSet.has(stage + ':' + n.ref) || n.children.some((c) => subtreeHasMatch(stage, c));
    const hl = (s) => { const t = esc(s); if (!q) return t; const i = t.toLowerCase().indexOf(esc(q)); return i < 0 ? t : t.slice(0, i) + '<mark>' + t.slice(i, i + esc(q).length) + '</mark>' + t.slice(i + esc(q).length); };

    let html = '';
    const ncol = cols.length + 1;
    const nodeRows = (stage, income, nodes, depth) => {
      nodes.forEach((n) => {
        if (!showZero && n.zero) return;
        if (q && !subtreeHasMatch(stage.key, n)) return;
        const id = stage.key + ':' + n.ref;
        const hasKids = n.children.some((c) => showZero || !c.zero);
        const open = q ? openForSearch.has(id) || matchSet.has(id) : state.expanded.has(id);
        const pad = 10 + (depth - 1) * 18;
        const toggle = hasKids ? '<button type="button" class="pl-tg' + (open ? ' open' : '') + '" data-tg="' + esc(id) + '" aria-label="Expand">&#9656;</button>' : '<span class="pl-tg-sp"></span>';
        const name = (n.code ? '<span class="pl-code">' + esc(n.code) + '</span>' : '') + (n.kind === 'ledger'
          ? '<span class="pl-drill" data-acc="' + n.id + '" data-stage="' + stage.key + '" data-name="' + esc(n.name) + '">' + hl(n.name) + '</span>'
          : hl(n.name)) + (n.partial ? '<span class="pl-part" title="Only the part of this group that belongs here">part</span>' : '');
        html += '<tr class="' + (n.kind === 'group' ? 'r-group' : 'r-ledger') + '" data-acc="' + n.id + '" data-stage="' + stage.key + '"><td style="padding-left:' + pad + 'px">' + toggle + name + '</td>'
          + cols.map((c) => td(c, cell(c, n.values, income, { drill: n.kind === 'ledger', blankZero: true }))).join('') + '</tr>';
        if (hasKids && open) nodeRows(stage, income, n.children, depth + 1);
      });
    };

    d.rows.forEach((r) => {
      if (r.type === 'stage') {
        if (!showZero && r.zero) return;
        if (q && !openForSearch.has('S:' + r.key)) return;
        const sid = 'S:' + r.key;
        const open = q ? true : state.expanded.has(sid);
        const hasKids = r.nodes.length > 0;
        html += '<tr class="r-stage"><td>' + (hasKids ? '<button type="button" class="pl-tg' + (open ? ' open' : '') + '" data-tg="' + sid + '" style="color:inherit">&#9656;</button>' : '<span class="pl-tg-sp"></span>') + esc(r.label) + '</td>'
          + (open ? cols.map((c) => td(c, '')).join('') : cols.map((c) => td(c, cell(c, r.values, r.income))).join('')) + '</tr>';
        if (open) {
          if (!hasKids) html += '<tr class="r-ledger"><td class="muted" style="padding-left:28px" colspan="' + ncol + '">No accounts</td></tr>';
          nodeRows(r, r.income, r.nodes, 1);
          html += '<tr class="r-stagetotal"><td style="padding-left:28px">Total ' + esc(r.label) + '</td>' + cols.map((c) => td(c, cell(c, r.values, r.income))).join('') + '</tr>';
        }
      } else {
        if (q) return;
        html += '<tr class="r-gap"><td colspan="' + ncol + '"></td></tr>';
        html += '<tr class="r-total' + (r.key === 'net_profit' ? ' r-net' : '') + '"><td>' + esc(r.label) + '</td>' + cols.map((c) => td(c, cell(c, r.values, true))).join('') + '</tr>';
        html += '<tr class="r-gap"><td colspan="' + ncol + '"></td></tr>';
      }
    });
    el.tbody.innerHTML = html || '<tr><td class="pl-empty" colspan="' + ncol + '">' + (q ? 'No account matches “' + esc(q) + '”.' : 'No Revenue or Expense accounts found.') + '</td></tr>';
  }

  function renderChart(d) {
    el.chartCard.style.display = '';
    if (!state.split) {
      const pct = (v) => (Math.abs(v) < 0.05 ? '–' : v.toFixed(1) + '%');
      state.split = MzSplit.create({
        el: document.getElementById('plSplit'), key: 'pl', file: 'PL_comparison', dec: DEC,
        title: 'Period comparison',
        sub: 'Revenue, gross profit, expenses and net profit per period, with the change from the previous one. Click a period to open it.',
        url: (split) => URLS.split + '?' + new URLSearchParams({ from: el.from.value, to: el.to.value, split }),
        cols: [
          { k: 'revenue', label: 'Revenue', chart: 'bar', color: '#8fb3e3', total: 'sum' },
          { k: 'cost', label: 'Cost of sales', total: 'sum' },
          { k: 'gross', label: 'Gross profit', total: 'sum' },
          { k: 'gmargin', label: 'Gross margin', fmt: pct, csv: (v) => v },
          { k: 'other', label: 'Other income', total: 'sum' },
          { k: 'expenses', label: 'Expenses', chart: 'bar', color: '#e8b7a9', total: 'sum' },
          { k: 'net', label: 'Net profit', chart: 'line', color: '#0f5132', total: 'sum' },
          { k: 'margin', label: 'Net margin', fmt: pct, csv: (v) => v },
        ],
        change: 'net',
        onPick: (b) => { el.preset.value = 'custom'; el.from.value = b.start; el.to.value = b.end; generate(); },
      });
    }
    state.split.load();
  }

  function renderNotes(d) {
    const cls = { danger: 'alert-danger', warning: 'alert-warning', info: 'alert-info' };
    el.notes.innerHTML = d.warnings.map((w) => '<div class="alert ' + (cls[w.level] || 'alert-secondary') + '">' + esc(w.text) + '</div>').join('');
    el.classCard.style.display = d.classification.length ? '' : 'none';
    document.getElementById('plClassCount').textContent = '(' + d.classification.length + ' groups)';
    el.classBody.innerHTML = d.classification.map((c) => '<tr><td>' + (c.code ? '<span class="text-muted" style="margin-right:4px">' + esc(c.code) + '</span>' : '') + esc(c.group) + '</td><td><strong>' + esc(c.stage_label) + '</strong></td><td class="text-muted">' + esc(c.source) + '</td><td class="pl-r">' + c.accounts + '</td></tr>').join('');
  }

  // ---------- pop-up: KPI breakdown and account transactions ----------
  // One modal with a small view stack, so a KPI breakdown can open an
  // account and "Back" returns to the breakdown.
  const mEl = document.getElementById('plLedgerModal');
  const mTitle = document.getElementById('plLedgerTitle');
  const mSub = document.getElementById('plLedgerSub');
  const mBody = document.getElementById('plLedgerBody');
  const mBack = document.getElementById('plBack');
  let modal = null, views = [], kbChart = null;
  function openModal() {
    if (window.bootstrap && bootstrap.Modal) { modal = modal || new bootstrap.Modal(mEl); modal.show(); }
    else if (window.jQuery) { jQuery(mEl).modal('show'); }
  }
  function runView() {
    mBack.style.display = views.length > 1 ? '' : 'none';
    if (kbChart) { kbChart.destroy(); kbChart = null; }
    views[views.length - 1]();
    mBody.scrollTop = 0;
  }
  function showView(fn, fresh) { if (fresh) views = []; views.push(fn); runView(); openModal(); }
  mBack.addEventListener('click', () => { if (views.length > 1) { views.pop(); runView(); } });
  mEl.querySelector('.pl-close').addEventListener('click', () => {
    if (modal) modal.hide(); else if (window.jQuery) jQuery(mEl).modal('hide');
  });
  const resetViews = () => { views = []; if (kbChart) { kbChart.destroy(); kbChart = null; } };
  mEl.addEventListener('hidden.bs.modal', resetViews);
  if (window.jQuery) jQuery(mEl).on('hidden.bs.modal', resetViews);

  const dmy = (s) => s.split('-').reverse().join('-');

  async function ledgerView(acc, stage, name, from, to) {
    mTitle.textContent = name || 'Transactions';
    mSub.textContent = dmy(from) + ' to ' + dmy(to);
    mBody.innerHTML = '<div class="p-4 text-center"><div class="spinner-border text-primary"></div></div>';
    try {
      const res = await fetch(URLS.ledger + '/' + acc + '?' + new URLSearchParams({ from, to, stage }), { headers: { 'Accept': 'application/json' } });
      const j = await res.json();
      if (!res.ok || j.error) throw new Error(j.message || 'Could not load the transactions.');
      mTitle.textContent = (j.account.code ? j.account.code + '  ' : '') + j.account.name;
      mSub.textContent = dmy(from) + ' to ' + dmy(to) + ' · ' + j.count + ' entries · net ' + nf.format(j.net) + (j.truncated ? ' · showing the first ' + j.shown : '');
      if (!j.rows.length) { mBody.innerHTML = '<div class="p-4 text-center text-muted">No entries in this period.</div>'; return; }
      mBody.innerHTML = '<table class="table table-sm table-hover mb-0"><thead class="table-light" style="position:sticky;top:0"><tr><th>Date</th><th>Reference</th><th>Type</th><th>Description</th><th class="pl-r">Debit</th><th class="pl-r">Credit</th><th class="pl-r">Running</th></tr></thead><tbody>'
        + j.rows.map((r) => '<tr><td>' + esc(r.date) + '</td><td>' + esc(r.reference) + '</td><td class="text-muted">' + esc(r.type) + '</td><td class="desc">' + esc(r.description) + '</td><td class="pl-r">' + (r.dr ? nf.format(r.dr) : '') + '</td><td class="pl-r">' + (r.cr ? nf.format(r.cr) : '') + '</td><td class="pl-r">' + money(r.running) + '</td></tr>').join('')
        + '</tbody><tfoot class="table-light"><tr><th colspan="4">Total</th><th class="pl-r">' + nf.format(j.dr) + '</th><th class="pl-r">' + nf.format(j.cr) + '</th><th class="pl-r">' + money(j.net) + '</th></tr></tfoot></table>';
    } catch (e) {
      mBody.innerHTML = '<div class="alert alert-danger m-3">' + esc(e.message) + '</div>';
    }
  }
  function drill(acc, stage, name, from, to) { showView(() => ledgerView(acc, stage, name, from, to), true); }

  // which statement lines each card is built from, and whose accounts to list
  const KPI_DEF = {
    revenue:          { label: 'Revenue',          upto: null,                stages: ['revenue'] },
    gross_profit:     { label: 'Gross profit',     upto: 'gross_profit',      stages: ['revenue', 'cost_of_sales'] },
    operating_profit: { label: 'Operating profit', upto: 'operating_profit',  stages: ['other_income', 'operating_expense'] },
    net_profit:       { label: 'Net profit',       upto: 'net_profit',        stages: ['operating_expense', 'non_operating_income', 'non_operating_expense', 'tax'] },
  };

  function kpiView(key) {
    const d = state.data, def = KPI_DEF[key], k = d.kpis[key];
    const rowByKey = {}; d.rows.forEach((r) => { rowByKey[r.key] = r; });
    const series = key === 'revenue' ? rowByKey.revenue : rowByKey[key];
    const rev = d.revenue_values.total;
    const hasCmp = !!d.compare;
    const pctRev = (v) => Math.abs(rev) < eps ? '<span class="muted">—</span>' : pct(v / rev);
    const chg = (v, base, income) => {
      const diff = v - base; if (Math.abs(diff) < eps) return '<span class="muted">–</span>';
      const good = income ? diff > 0 : diff < 0;
      return '<span class="' + (good ? 'var-good' : 'var-bad') + '">' + (diff > 0 ? '+' : '−') + nf.format(Math.abs(diff)) + (Math.abs(base) >= eps ? ' (' + (diff > 0 ? '+' : '−') + (Math.abs(diff / base) * 100).toFixed(1) + '%)' : '') + '</span>';
    };

    mTitle.textContent = def.label;
    mSub.textContent = d.period_label + (hasCmp ? ' · compared with ' + d.compare.label : '');

    let html = '<div class="kb-sec"><div class="kb-head"><div class="kb-big' + (k.value < 0 ? ' neg' : '') + '">' + money(k.value) + '</div>'
      + (k.margin !== null ? '<div>Margin <strong>' + pct(k.margin) + '</strong></div>' : '')
      + (hasCmp && k.compare !== null ? '<div class="text-muted">' + esc(d.compare.short) + ': ' + money(k.compare) + ' · ' + chg(k.value, k.compare, true) + '</div>' : '')
      + '</div></div>';

    if (d.months.length > 1) html += '<div class="kb-sec"><h6>By month</h6><div class="kb-chart"><canvas id="kbCanvas"></canvas></div></div>';

    // bridge: every statement line from Revenue down to this card
    if (def.upto) {
      html += '<div class="kb-sec"><h6>How it is made up</h6><table class="table table-sm mb-0"><thead><tr><th></th><th class="pl-r">Amount</th><th class="pl-r">% of revenue</th>' + (hasCmp ? '<th class="pl-r">' + esc(d.compare.short) + '</th><th class="pl-r">Change</th>' : '') + '</tr></thead><tbody>';
      for (const r of d.rows) {
        const isTotal = r.type === 'total';
        if (!isTotal && r.zero) { if (r.key === def.upto) break; continue; }
        const sign = isTotal ? '= ' : (r.income ? '+ ' : '− ');
        html += '<tr class="' + (isTotal ? 'kb-total' : '') + '"><td>' + sign + esc(r.label) + '</td><td class="pl-r">' + money(r.values.total) + '</td><td class="pl-r">' + pctRev(r.values.total) + '</td>'
          + (hasCmp ? '<td class="pl-r">' + money(r.values.cmp) + '</td><td class="pl-r">' + chg(r.values.total, r.values.cmp, r.income) + '</td>' : '') + '</tr>';
        if (r.key === def.upto) break;
      }
      html += '</tbody></table></div>';
    }

    // largest accounts of the relevant sections
    def.stages.forEach((sk) => {
      const r = rowByKey[sk]; if (!r || r.zero) return;
      const leaves = [];
      walk(r.nodes, (n) => { if (n.kind === 'ledger' && Math.abs(n.values.total || 0) >= eps) leaves.push(n); });
      leaves.sort((a, b) => Math.abs(b.values.total) - Math.abs(a.values.total));
      const limit = def.stages.length === 1 ? 12 : 6;
      const top = leaves.slice(0, limit), rest = leaves.slice(limit);
      const stTotal = r.values.total, maxAbs = Math.max(...top.map((n) => Math.abs(n.values.total)), 1);
      html += '<div class="kb-sec"><h6>' + esc(r.label) + ' — largest accounts</h6><table class="table table-sm table-hover mb-0"><thead><tr><th>Account</th><th style="width:22%"></th><th class="pl-r">Amount</th><th class="pl-r">Share</th>' + (hasCmp ? '<th class="pl-r">Change</th>' : '') + '</tr></thead><tbody>'
        + top.map((n) => '<tr><td><span class="kb-link" data-kb-acc="' + n.id + '" data-kb-stage="' + sk + '" data-kb-name="' + esc(n.name) + '">' + (n.code ? '<span class="text-muted" style="margin-right:4px">' + esc(n.code) + '</span>' : '') + esc(n.name) + '</span></td>'
          + '<td><div class="kb-bar' + (r.income ? '' : ' exp') + '"><span style="width:' + Math.max(2, Math.abs(n.values.total) / maxAbs * 100).toFixed(1) + '%"></span></div></td>'
          + '<td class="pl-r">' + money(n.values.total) + '</td><td class="pl-r">' + (Math.abs(stTotal) >= eps ? pct(n.values.total / stTotal) : '—') + '</td>'
          + (hasCmp ? '<td class="pl-r">' + chg(n.values.total, n.values.cmp || 0, r.income) + '</td>' : '') + '</tr>').join('')
        + (rest.length ? '<tr><td class="text-muted">' + rest.length + ' other account' + (rest.length > 1 ? 's' : '') + '</td><td></td><td class="pl-r text-muted">' + money(rest.reduce((s, n) => s + n.values.total, 0)) + '</td><td></td>' + (hasCmp ? '<td></td>' : '') + '</tr>' : '')
        + '<tr class="kb-total"><td>Total ' + esc(r.label) + '</td><td></td><td class="pl-r">' + money(stTotal) + '</td><td class="pl-r">100%</td>' + (hasCmp ? '<td class="pl-r">' + chg(stTotal, r.values.cmp, r.income) + '</td>' : '') + '</tr>'
        + '</tbody></table></div>';
    });
    mBody.innerHTML = html;

    if (d.months.length > 1 && window.Chart) {
      const vals = d.months.map((m) => series.values[m.key] || 0);
      kbChart = new Chart(document.getElementById('kbCanvas'), {
        type: 'bar',
        data: { labels: d.months.map((m) => m.label), datasets: [{ label: def.label, data: vals, borderRadius: 4, backgroundColor: vals.map((v) => v < 0 ? '#e8b7a9' : '#8fb3e3') }] },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: { callbacks: { label: (c) => nf.format(c.parsed.y) } } },
          scales: { y: { ticks: { callback: (v) => compact(v) }, grid: { color: '#eef1f5' } }, x: { grid: { display: false } } } },
      });
    }
  }

  mBody.addEventListener('click', (e) => {
    const a = e.target.closest('[data-kb-acc]');
    if (!a) return;
    const d = state.data;
    showView(() => ledgerView(a.dataset.kbAcc, a.dataset.kbStage, a.dataset.kbName, d.from, d.to));
  });
  el.kpis.addEventListener('click', (e) => { const c = e.target.closest('[data-kpi]'); if (c && state.data) showView(() => kpiView(c.dataset.kpi), true); });
  el.kpis.addEventListener('keydown', (e) => { if ((e.key === 'Enter' || e.key === ' ') && e.target.dataset.kpi) { e.preventDefault(); showView(() => kpiView(e.target.dataset.kpi), true); } });

  // ---------- events ----------
  el.preset.addEventListener('change', () => { if (el.preset.value !== 'custom') applyPreset(); });
  [el.from, el.to].forEach((i) => i.addEventListener('change', () => { el.preset.value = 'custom'; }));
  el.cols.addEventListener('click', (e) => { const b = e.target.closest('button'); if (!b) return; state.columns = b.dataset.v; setSeg(el.cols, state.columns); if (state.data) generate(); });
  el.level.addEventListener('click', (e) => { const b = e.target.closest('button'); if (!b) return; state.level = +b.dataset.v; setSeg(el.level, b.dataset.v); initExpansion(); savePrefs(); if (state.data) renderTable(state.data); });
  el.compare.addEventListener('change', () => { if (state.data) generate(); });
  el.pct.addEventListener('change', () => { savePrefs(); if (state.data) renderTable(state.data); });
  el.zero.addEventListener('change', () => { savePrefs(); if (state.data) renderTable(state.data); });
  el.run.addEventListener('click', generate);
  document.getElementById('plForm').addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); generate(); } });
  let st = null;
  el.search.addEventListener('input', () => { clearTimeout(st); st = setTimeout(() => state.data && renderTable(state.data), 150); });

  el.tbody.addEventListener('click', (e) => {
    const tg = e.target.closest('[data-tg]');
    if (tg) {
      const id = tg.dataset.tg;
      state.expanded.has(id) ? state.expanded.delete(id) : state.expanded.add(id);
      renderTable(state.data);
      return;
    }
    const dr = e.target.closest('.pl-drill');
    if (dr) {
      const row = dr.closest('tr');
      const acc = dr.dataset.acc || row.dataset.acc;
      const stage = dr.dataset.stage || row.dataset.stage;
      const nameEl = row.querySelector('[data-name]');
      drill(acc, stage, nameEl ? nameEl.dataset.name : '', dr.dataset.from || state.data.from, dr.dataset.to || state.data.to);
    }
  });

  el.excel.addEventListener('click', () => { window.location = URLS.excel + '?' + params(); });
  // PDF follows the on-screen level: Sections = top groups only, Groups = no individual accounts, All = everything
  el.pdf.addEventListener('click', () => { window.open(URLS.pdf + '?' + params(state.level === 0 ? { depth: 1 } : state.level === 1 ? { ledgers: 0 } : {}), '_blank'); });
  el.print.addEventListener('click', () => window.print());

  loadPrefs();
  // opened from another page with a period (e.g. the balance sheet's "Current year profit" link)
  try {
    const qs = new URLSearchParams(window.location.search);
    if (qs.get('from') && qs.get('to')) { el.preset.value = 'custom'; el.from.value = qs.get('from'); el.to.value = qs.get('to'); }
  } catch (e) {}
  generate();
})();
</script>
@endsection
