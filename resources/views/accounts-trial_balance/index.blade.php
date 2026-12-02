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
  .pl-app .bs-check { display: inline-flex; align-items: center; gap: 5px; vertical-align: middle; margin-left: 10px; font-size: .74rem; font-weight: 700; border-radius: 999px; padding: 3px 10px; letter-spacing: .01em; }
  .pl-app .bs-check.ok { background: #e3f4ec; color: var(--pl-pos); }
  .pl-app .bs-check.bad { background: #fbe9e7; color: var(--pl-neg); }
  .pl-app .pl-table tr.r-heading td { background: #fff; color: var(--pl-total); font-weight: 800; font-size: .86rem; text-transform: uppercase; letter-spacing: .06em; padding-top: 14px; padding-bottom: 6px; border-bottom: 2px solid var(--pl-total); }
  .pl-app .pl-table tr.r-heading td:first-child { background: #fff; }
  .pl-app .pl-table tr.r-check td, .pl-app .pl-table tr.r-check td:first-child { background: #b42318; color: #fff; font-weight: 700; }
  .pl-app .pl-table tr.r-check td span { color: #fff !important; }
  .pl-app .pl-table tr.r-calc td:first-child { font-style: italic; }
  .pl-app .pl-table tr.r-calc td:first-child a { color: var(--pl-accent); text-decoration: none; }
  .pl-app .pl-table tr.r-calc td:first-child a:hover { text-decoration: underline; }
  #plLedgerModal .bs-win { display: inline-flex; border: 1px solid #d5dbe4; border-radius: 8px; overflow: hidden; margin: 10px 18px; }
  #plLedgerModal .bs-win button { border: 0; background: #fff; padding: 4px 12px; font-size: .78rem; color: #6b7686; }
  #plLedgerModal .bs-win button + button { border-left: 1px solid #d5dbe4; }
  #plLedgerModal .bs-win button.active { background: #1f4e8c; color: #fff; }
  #plLedgerModal tr.bs-open td { background: #f4f7fb; font-weight: 600; }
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
  /* ---- trial balance ---- */
  .pl-app .pl-table thead tr.tb-top th { top: 0; text-align: center !important; border-bottom: 1px solid #dde3ec; }
  .pl-app .pl-table thead tr.tb-sub th { top: 31px; }
  /* the sub-header's first cell is "Debit", not the frozen account column */
  .pl-app .pl-table thead tr.tb-sub th:first-child { position: sticky; left: auto; min-width: 0; max-width: none; box-shadow: none; z-index: 2; background: #f1f4f9; text-align: right !important; white-space: nowrap; }
  .pl-app .pl-table thead tr.tb-top th:first-child { text-align: left !important; vertical-align: bottom; }
  .pl-app .pl-table th.tb-dl, .pl-app .pl-table td.tb-dl { border-left: 1px solid #e6e9ef; }
  .pl-app .pl-table td { min-width: 112px; }
  .pl-app .pl-table tr.r-grand td { background: #0f5132; color: #fff; font-weight: 700; padding-top: 10px; padding-bottom: 10px; font-size: .9rem; }
  .pl-app .pl-table tr.r-grand.bad td { background: #b42318; }
  .pl-app .pl-table tr.r-grand td .muted { color: #a8d5bd; }
  .pl-app .pl-table tr.r-diff td { color: var(--pl-neg); font-weight: 700; background: #fff5f3; }
  .pl-app .pl-table tr.r-diff td:first-child { background: #fff5f3; }
  .pl-app .pl-table tr.r-grand td:first-child { background: inherit; }
  .pl-app .pl-table tr.r-grand td:first-child { background: #0f5132; }
  .pl-app .pl-table tr.r-grand.bad td:first-child { background: #b42318; }
  .pl-app .gl-link { color: inherit; text-decoration: none; }
  .pl-app .gl-link:hover { color: var(--pl-accent); text-decoration: underline; }
  .pl-app .tb-checks { padding: 4px 0; }
  .pl-app .tb-chk { display: grid; grid-template-columns: 26px minmax(0, 1fr); gap: 2px 8px; padding: 9px 14px; border-top: 1px solid #f0f2f6; }
  .pl-app .tb-chk:first-child { border-top: 0; }
  .pl-app .tb-ico { width: 22px; height: 22px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: .75rem; font-weight: 800; }
  .pl-app .tb-ico.ok { background: #e3f4ec; color: var(--pl-pos); }
  .pl-app .tb-ico.danger { background: #fbe9e7; color: var(--pl-neg); }
  .pl-app .tb-ico.warning { background: #fff4e0; color: #a15c00; }
  .pl-app .tb-ico.info { background: var(--pl-accent-soft); color: var(--pl-accent); }
  .pl-app .tb-chk b { font-size: .86rem; }
  .pl-app .tb-chk .t { font-size: .8rem; color: var(--pl-muted); }
  .pl-app .tb-chk ul { margin: 4px 0 0; padding-left: 18px; font-size: .8rem; columns: 2; column-gap: 28px; }
  @media (max-width: 900px) { .pl-app .tb-chk ul { columns: 1; } }
  .pl-app .tb-vouch { width: 100%; font-size: .8rem; margin-top: 6px; border-collapse: collapse; }
  .pl-app .tb-vouch th { color: var(--pl-muted); font-weight: 600; font-size: .7rem; text-transform: uppercase; padding: 4px 8px; border-bottom: 1px solid var(--pl-line); text-align: left; }
  .pl-app .tb-vouch td { padding: 4px 8px; border-bottom: 1px solid #f3f5f8; }
  .pl-app .tb-vouch tr[data-line] { cursor: pointer; }
  .pl-app .tb-vouch tr[data-line]:hover td { background: #f7f9fc; }
  .pl-app .tb-sumline { font-size: .8rem; color: var(--pl-muted); }
  .pl-app .tb-sumline b { color: var(--pl-ink); }
  #plLedgerModal tr.v-cur td { background: #fff8e1; }
  #plLedgerModal .v-path { display: block; color: #98a2b1; font-size: .72rem; }
  #plLedgerModal .v-badge { display: inline-block; border-radius: 999px; padding: 2px 10px; font-size: .75rem; font-weight: 700; }
  #plLedgerModal .v-badge.ok { background: #e3f4ec; color: #127a4a; }
  #plLedgerModal .v-badge.bad { background: #fbe9e7; color: #c0392b; }
  @media print { .pl-app .pl-table thead tr.tb-sub th { top: auto; } }
</style>

<div class="pl-app container-fluid py-3">
  <div class="pl-print-head">
    <div>
      <div style="font-size:19px;font-weight:700">{{ $storeHeader['name'] ?? $storeName }}</div>
      @if(!empty($storeHeader['address']))<div style="font-size:11px;color:#666;white-space:pre-line">{{ $storeHeader['address'] }}</div>@endif
      <div style="font-size:15px;font-weight:700;margin-top:8px">Trial Balance <span id="plPrintPeriod" style="font-weight:400;color:#555"></span></div>
    </div>
    @if(!empty($storeHeader['logo_url']))<img src="{{ $storeHeader['logo_url'] }}" alt="Logo">@endif
  </div>
  <div class="pl-head">
    <div>
      <h1 class="pl-title">Trial Balance <span id="tbCheck" class="bs-check"></span></h1>
      <div class="pl-sub"><span id="plPeriodLabel">From the general ledger, grouped by the chart of accounts</span>{{ $storeName ? ' · ' . $storeName : '' }}</div>
    </div>
    <div class="pl-actions">
      <button type="button" class="pl-btn xls" id="plExcel" disabled title="Download as Excel (with a Checks sheet)">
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
          <option value="fy_to_date">Financial year to date</option>
          <option value="last_fy">Last financial year</option>
          <option value="custom">Custom…</option>
        </select>
      </div>
      <div class="pl-field"><label for="plFrom">From</label><input type="date" class="form-control" id="plFrom"></div>
      <div class="pl-field"><label for="plTo">To</label><input type="date" class="form-control" id="plTo"></div>
      <div class="pl-field">
        <label>Columns</label>
        <div class="pl-seg" id="tbView" role="group">
          <button type="button" data-v="full" class="active" title="Opening, period movement and closing">Full</button>
          <button type="button" data-v="closing" title="Closing balances only">Closing</button>
          <button type="button" data-v="movement" title="Period debits and credits only">Movement</button>
        </div>
      </div>
      <div class="pl-field">
        <label>Show</label>
        <div class="pl-toggles">
          <label class="pl-switch" title="Group rows show the group's net balance on one side; off = the sum of each column"><input type="checkbox" id="tbNet" checked><span class="pl-knob"></span>Net group totals</label>
          <label class="pl-switch" title="Income and expense accounts start from zero at the financial year start; earlier years go to Retained earnings"><input type="checkbox" id="tbReset" checked><span class="pl-knob"></span>Income &amp; expense from FY start</label>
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

  <div class="pl-grid">
    <div class="pl-card pl-no-print" id="tbChecksCard" style="display:none">
      <div class="pl-card-head">
        <h6>Data checks</h6>
        <span class="pl-sub" id="tbChecksSub"></span>
      </div>
      <div class="tb-checks" id="tbChecks"></div>
    </div>

    <div class="pl-card position-relative">
      <div class="pl-loading" id="plLoading"><div class="spinner-border text-primary" role="status"></div></div>
      <div class="pl-card-head pl-no-print">
        <h6>Accounts</h6>
        <input type="search" class="form-control form-control-sm pl-search" id="plSearch" placeholder="Find an account or code…  ( / )">
        <span class="tb-sumline" id="tbSumline"></span>
        <div class="pl-seg" id="plLevel" style="margin-left:auto">
          <button type="button" data-v="0">Types</button>
          <button type="button" data-v="1" class="active">Groups</button>
          <button type="button" data-v="99">All accounts</button>
        </div>
      </div>
      <div class="pl-table-wrap">
        <table class="pl-table" id="plTable">
          <thead id="plThead"></thead>
          <tbody id="plTbody"><tr><td class="pl-empty" colspan="7">Choose a period and press Generate.</td></tr></tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="plLedgerModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <div style="margin-right:auto">
          <h5 class="modal-title" id="plLedgerTitle">Voucher</h5>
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
<script>
(function () {
  'use strict';

  const DEC = {{ (int) $currencyDecimals }};
  const FY_STARTS = @json($fyStarts);
  const URLS = {
    data:    @json(route('trial_balance.data')),
    excel:   @json(route('trial_balance.export.excel')),
    pdf:     @json(route('trial_balance.export.pdf')),
    gl:      @json(route('ledger.index')),
    voucher: @json(route('ledger.voucher')),
    pl:      @json(route('profit-loss.index')),
  };
  const STORE_KEY = 'tb_coa_prefs_v1';
  const PAIRS = { full: ['o', 'p', 'c'], closing: ['c'], movement: ['p'] };
  const PAIR_LABEL = { o: 'Opening balance', p: 'Period movement', c: 'Closing balance' };

  const $ = (s) => document.querySelector(s);
  const el = {
    preset: $('#plPreset'), from: $('#plFrom'), to: $('#plTo'), view: $('#tbView'), check: $('#tbCheck'),
    net: $('#tbNet'), reset: $('#tbReset'), zero: $('#plZero'), run: $('#plRun'), level: $('#plLevel'),
    thead: $('#plThead'), tbody: $('#plTbody'), kpis: $('#plKpis'), err: $('#plError'),
    loading: $('#plLoading'), search: $('#plSearch'), sumline: $('#tbSumline'),
    checksCard: $('#tbChecksCard'), checks: $('#tbChecks'), checksSub: $('#tbChecksSub'),
    excel: $('#plExcel'), pdf: $('#plPdf'), print: $('#plPrint'), label: $('#plPeriodLabel'),
  };
  const state = { data: null, expanded: new Set(), level: 1, view: 'full' };

  // ---------- formatting ----------
  const nf = new Intl.NumberFormat(undefined, { minimumFractionDigits: DEC, maximumFractionDigits: DEC });
  const eps = Math.pow(10, -DEC) / 2;
  const money = (v) => (v === null || v === undefined || isNaN(v) || Math.abs(v) < eps) ? '<span class="muted">–</span>' : (v < 0 ? '<span class="neg">(' + nf.format(-v) + ')</span>' : nf.format(v));
  function compact(v) {
    const a = Math.abs(v);
    const s = a >= 1e9 ? (a / 1e9).toFixed(2) + 'B' : a >= 1e6 ? (a / 1e6).toFixed(2) + 'M' : a >= 1e4 ? (a / 1e3).toFixed(1) + 'K' : nf.format(a);
    return (v < 0 ? '−' : '') + s;
  }
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const dmy = (s) => String(s).split('-').reverse().join('-');

  // ---------- dates / presets ----------
  const iso = (d) => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
  const ymd = (s) => { const [y, m, d] = s.split('-').map(Number); return new Date(y, m - 1, d); };
  function fyStartFor(date) { let s = null; FY_STARTS.forEach((x) => { if (ymd(x) <= date) s = ymd(x); }); return s || new Date(date.getFullYear(), 0, 1); }
  function presetRange(p) {
    const t = new Date(); t.setHours(0, 0, 0, 0);
    const y = t.getFullYear(), m = t.getMonth(), q = Math.floor(m / 3);
    switch (p) {
      case 'this_month': return [new Date(y, m, 1), t];
      case 'last_month': return [new Date(y, m - 1, 1), new Date(y, m, 0)];
      case 'this_quarter': return [new Date(y, q * 3, 1), t];
      case 'last_quarter': return [new Date(y, q * 3 - 3, 1), new Date(y, q * 3, 0)];
      case 'fy_to_date': return [fyStartFor(t), t];
      case 'last_fy': { const s = fyStartFor(t); const end = new Date(s); end.setDate(end.getDate() - 1); return [fyStartFor(end), end]; }
    }
    return null;
  }
  function applyPreset() { const r = presetRange(el.preset.value); if (r) { el.from.value = iso(r[0]); el.to.value = iso(r[1]); } }

  // ---------- prefs (deep link ?from=&to= wins) ----------
  function setSeg(g, v) { g.querySelectorAll('button').forEach((b) => b.classList.toggle('active', b.dataset.v === String(v))); }
  function savePrefs() {
    try { localStorage.setItem(STORE_KEY, JSON.stringify({ preset: el.preset.value, from: el.from.value, to: el.to.value, view: state.view, level: state.level, net: el.net.checked, reset: el.reset.checked, zero: el.zero.checked })); } catch (e) {}
  }
  function loadPrefs() {
    let p = null;
    try { p = JSON.parse(localStorage.getItem(STORE_KEY) || 'null'); } catch (e) {}
    p = p || {};
    el.preset.value = p.preset || 'this_month';
    if (el.preset.value === 'custom' && p.from && p.to) { el.from.value = p.from; el.to.value = p.to; } else applyPreset();
    state.view = p.view || 'full'; setSeg(el.view, state.view);
    state.level = p.level ?? 1; setSeg(el.level, String(state.level));
    el.net.checked = p.net !== false; el.reset.checked = p.reset !== false; el.zero.checked = !!p.zero;
    const u = new URLSearchParams(location.search);
    if (u.get('from') && u.get('to')) { el.preset.value = 'custom'; el.from.value = u.get('from'); el.to.value = u.get('to'); }
  }
  const params = (extra = {}) => new URLSearchParams(Object.assign({
    from: el.from.value, to: el.to.value, view: state.view, net_groups: el.net.checked ? 1 : 0,
    pl_reset: el.reset.checked ? 1 : 0, show_zero: el.zero.checked ? 1 : 0,
  }, extra));

  // ---------- load ----------
  async function generate() {
    if (!el.from.value || !el.to.value) { showError('Choose the period.'); return; }
    showError(null);
    el.loading.classList.add('show'); el.run.disabled = true;
    savePrefs();
    try {
      const res = await fetch(URLS.data + '?' + params(), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
      const body = await res.json().catch(() => ({}));
      if (!res.ok || body.error) throw new Error(body.message && !body.errors ? body.message : (body.errors ? Object.values(body.errors).flat().join(' ') : 'The trial balance could not be generated.'));
      state.data = body;
      initExpansion();
      render();
      [el.excel, el.pdf, el.print].forEach((b) => b.disabled = false);
    } catch (e) { showError(e.message); }
    finally { el.loading.classList.remove('show'); el.run.disabled = false; }
  }
  function showError(msg) { el.err.classList.toggle('d-none', !msg); el.err.textContent = msg || ''; }

  // ---------- tree ----------
  function walk(nodes, fn) { nodes.forEach((n) => { fn(n); if (n.children.length) walk(n.children, fn); }); }
  function initExpansion() {
    state.expanded = new Set();
    if (!state.data) return;
    state.data.rows.forEach((r) => {
      if (state.level >= 1) state.expanded.add('S:' + r.key);
      walk(r.nodes, (n) => {
        if (n.kind === 'group' && (state.level >= 99 || (state.level === 1 && n.children.some((c) => c.kind === 'group')))) state.expanded.add(r.key + ':' + n.ref);
      });
    });
  }
  // a group shows its net balance on one side (toggle), accounts their own side
  function shown(n) {
    const v = Object.assign({}, n.values);
    if (n.kind === 'group' && el.net.checked) {
      ['o', 'c'].forEach((p) => { const x = (v[p + 'd'] || 0) - (v[p + 'c'] || 0); v[p + 'd'] = Math.max(0, x); v[p + 'c'] = Math.max(0, -x); });
    }
    return v;
  }
  const keys = () => PAIRS[state.view].flatMap((p) => [p + 'd', p + 'c']);
  const cells = (v) => keys().map((k, i) => '<td' + (i % 2 === 0 ? ' class="tb-dl"' : '') + '>' + money(v[k]) + '</td>').join('');
  const glUrl = (id) => URLS.gl + '?' + new URLSearchParams({ account: id, from: state.data.from, to: state.data.to });

  // ---------- render ----------
  function render() {
    const d = state.data;
    el.label.textContent = d.period_label + (d.pl_reset ? ' · income & expense from ' + dmy(d.fy_start) : '');
    el.check.className = 'bs-check ' + (d.balanced ? 'ok' : 'bad');
    el.check.innerHTML = d.balanced ? '&#10003; Dr = Cr' : '&#9888; Out by ' + nf.format(Math.abs(d.difference.c || d.difference.p || d.difference.o));
    const pp = document.getElementById('plPrintPeriod'); if (pp) pp.textContent = '· ' + el.label.textContent;
    renderKpis(d);
    renderChecks(d);
    renderTable(d);
  }

  function renderKpis(d) {
    const k = d.kpis;
    const card = (key, label, value, meta, cls) => '<div class="pl-card pl-kpi" ' + (key ? 'role="button" tabindex="0" data-kpi="' + key + '"' : '') + ' style="' + (cls === 'bad' ? 'border-top-color:#c0392b' : cls === 'good' ? 'border-top-color:#127a4a' : '') + '">'
      + (key ? '<span class="k-more">' + (key === 'checks' ? 'Details ›' : 'Open ›') + '</span>' : '') + '<div class="k-label">' + label + '</div><div class="k-value">' + value + '</div><div class="k-meta">' + meta + '</div></div>';
    const bal = Math.abs(k.closing.diff) < eps;
    el.kpis.innerHTML =
      card('', 'Closing debits / credits', compact(k.closing.dr), bal ? '<span class="pl-chip good">&#10003; equal to credits</span>' : '<span class="pl-chip bad">credits ' + compact(k.closing.cr) + ' · out by ' + nf.format(Math.abs(k.closing.diff)) + '</span>', bal ? 'good' : 'bad')
      + card('', 'Period movement', compact(k.movement.dr), '<span>' + k.movement.lines.toLocaleString() + ' lines' + (k.movement.vouchers !== null ? ' · ' + k.movement.vouchers.toLocaleString() + ' documents' : '') + '</span>' + (Math.abs(k.movement.dr - k.movement.cr) >= eps ? '<span class="pl-chip bad">Cr ' + compact(k.movement.cr) + '</span>' : ''))
      + card('pl', 'Profit for the period', '<span class="' + (k.profit.value < 0 ? 'neg' : '') + '">' + compact(k.profit.value) + '</span>', '<span>Income ' + compact(k.profit.income) + ' · Expense ' + compact(k.profit.expense) + '</span>')
      + card('checks', 'Data checks', k.accounts.issues ? k.accounts.issues + ' to review' : 'All clear', '<span>' + k.accounts.active + ' accounts with entries · ' + k.accounts.with_balance + ' with a balance</span>', k.accounts.issues ? 'bad' : 'good');
  }

  function renderChecks(d) {
    const ICON = { ok: '&#10003;', danger: '!', warning: '!', info: 'i' };
    const issues = d.checks.filter((c) => c.level !== 'ok').length;
    el.checksCard.style.display = '';
    el.checksSub.textContent = issues ? issues + ' item' + (issues > 1 ? 's' : '') + ' to look at' : 'everything looks right';
    // issues first, then the passed checks
    const order = { danger: 0, warning: 1, info: 2, ok: 3 };
    el.checks.innerHTML = d.checks.slice().sort((a, b) => order[a.level] - order[b.level]).map((c) => {
      let extra = '';
      if (c.vouchers && c.vouchers.length) {
        extra = '<table class="tb-vouch"><thead><tr><th>Date</th><th>Reference</th><th>Type</th><th class="pl-r">Lines</th><th class="pl-r">Debit</th><th class="pl-r">Credit</th><th class="pl-r">Difference</th></tr></thead><tbody>'
          + c.vouchers.slice(0, 25).map((v) => '<tr data-line="' + v.line_id + '" title="Show the document lines"><td>' + dmy(v.date) + (v.in_period ? '' : ' <span class="muted">(before period)</span>') + '</td><td>' + esc(v.reference_no) + '</td><td class="muted">' + esc(v.type) + '</td><td class="pl-r">' + v.lines + '</td><td class="pl-r">' + nf.format(v.dr) + '</td><td class="pl-r">' + nf.format(v.cr) + '</td><td class="pl-r"><span class="neg">' + nf.format(v.diff) + '</span></td></tr>').join('')
          + '</tbody></table>' + (c.vouchers.length > 25 ? '<div class="t">… and ' + (c.vouchers.length - 25) + ' more (all in the Excel export).</div>' : '');
      }
      if (c.items && c.items.length) extra = '<ul>' + c.items.map((i) => '<li>' + esc(i) + '</li>').join('') + '</ul>';
      return '<div class="tb-chk" data-check="' + c.key + '"><span class="tb-ico ' + c.level + '">' + ICON[c.level] + '</span><div><b>' + esc(c.title) + '</b><div class="t">' + esc(c.text) + '</div>' + extra + '</div></div>';
    }).join('');
  }

  function renderTable(d) {
    const pairs = PAIRS[state.view];
    const q = el.search.value.trim().toLowerCase();
    const showZero = el.zero.checked;
    const ncol = pairs.length * 2 + 1;
    el.thead.innerHTML = '<tr class="tb-top"><th rowspan="2">Account</th>' + pairs.map((p) => '<th colspan="2" class="tb-dl">' + PAIR_LABEL[p] + '</th>').join('') + '</tr>'
      + '<tr class="tb-sub">' + pairs.map(() => '<th class="tb-dl">Debit</th><th>Credit</th>').join('') + '</tr>';

    const matchSet = new Set(), openForSearch = new Set();
    if (q) {
      d.rows.forEach((r) => {
        const path = [];
        (function rec(nodes) {
          nodes.forEach((n) => {
            path.push(n);
            if ((n.name || '').toLowerCase().includes(q) || String(n.code || '').toLowerCase().includes(q)) {
              matchSet.add(r.key + ':' + n.ref); path.slice(0, -1).forEach((p) => openForSearch.add(r.key + ':' + p.ref)); openForSearch.add('S:' + r.key);
            }
            if (n.children.length) rec(n.children);
            path.pop();
          });
        })(r.nodes);
      });
    }
    const subHit = (s, n) => matchSet.has(s + ':' + n.ref) || n.children.some((c) => subHit(s, c));
    const hl = (s) => { const t = esc(s); if (!q) return t; const i = t.toLowerCase().indexOf(esc(q)); return i < 0 ? t : t.slice(0, i) + '<mark>' + t.slice(i, i + esc(q).length) + '</mark>' + t.slice(i + esc(q).length); };

    let html = '', shownLeaves = 0;
    const nodeRows = (stage, nodes, depth) => {
      nodes.forEach((n) => {
        if (!showZero && n.zero) return;
        if (q && !subHit(stage, n)) return;
        const id = stage + ':' + n.ref;
        const hasKids = n.children.some((c) => showZero || !c.zero);
        const open = q ? openForSearch.has(id) || matchSet.has(id) : state.expanded.has(id);
        const toggle = hasKids ? '<button type="button" class="pl-tg' + (open ? ' open' : '') + '" data-tg="' + esc(id) + '" aria-label="Expand">&#9656;</button>' : '<span class="pl-tg-sp"></span>';
        let label = hl(n.name);
        if (n.id && n.kind !== 'calc') label = '<a class="gl-link" href="' + glUrl(n.id) + '" target="_blank" title="Open the general ledger">' + label + '</a>';
        if (n.kind !== 'group') shownLeaves++;
        html += '<tr class="' + (n.kind === 'group' ? 'r-group' : n.kind === 'calc' ? 'r-ledger r-calc' : 'r-ledger') + '"><td style="padding-left:' + (10 + (depth - 1) * 18) + 'px">' + toggle
          + (n.code ? '<span class="pl-code">' + esc(n.code) + '</span>' : '') + label + (n.partial ? '<span class="pl-part" title="Only the accounts of this type">part</span>' : '') + '</td>' + cells(shown(n)) + '</tr>';
        if (hasKids && open) nodeRows(stage, n.children, depth + 1);
      });
    };
    d.rows.forEach((r) => {
      if (!showZero && r.zero) return;
      if (q && !openForSearch.has('S:' + r.key)) return;
      const sid = 'S:' + r.key, open = q ? true : state.expanded.has(sid);
      html += '<tr class="r-stage"><td><button type="button" class="pl-tg' + (open ? ' open' : '') + '" data-tg="' + sid + '" style="color:inherit">&#9656;</button>' + esc(r.label) + '</td>'
        + (open ? keys().map((k, i) => '<td' + (i % 2 === 0 ? ' class="tb-dl"' : '') + '></td>').join('') : cells(r.values)) + '</tr>';
      if (open) {
        nodeRows(r.key, r.nodes, 1);
        html += '<tr class="r-stagetotal"><td style="padding-left:28px">Total ' + esc(r.label) + '</td>' + cells(r.values) + '</tr>';
      }
    });
    if (!q) {
      html += '<tr class="r-gap"><td colspan="' + ncol + '"></td></tr><tr class="r-grand' + (d.balanced ? '' : ' bad') + '"><td>Grand total</td>' + cells(d.totals) + '</tr>';
      if (!d.balanced) html += '<tr class="r-diff"><td>Difference (debit − credit)</td>' + pairs.map((p) => '<td class="tb-dl">' + money(d.difference[p]) + '</td><td></td>').join('') + '</tr>';
    }
    el.tbody.innerHTML = html || '<tr><td class="pl-empty" colspan="' + ncol + '">' + (q ? 'No account matches “' + esc(q) + '”.' : 'No ledger entries for this period.') + '</td></tr>';
    el.sumline.innerHTML = q ? '<b>' + matchSet.size + '</b> match' + (matchSet.size === 1 ? '' : 'es') : '';
  }

  // ---------- voucher pop-up ----------
  const mEl = document.getElementById('plLedgerModal');
  const mTitle = document.getElementById('plLedgerTitle'), mSub = document.getElementById('plLedgerSub'), mBody = document.getElementById('plLedgerBody');
  let modal = null;
  function openModal() {
    if (window.bootstrap && bootstrap.Modal) { modal = modal || new bootstrap.Modal(mEl); modal.show(); }
    else if (window.jQuery) jQuery(mEl).modal('show');
  }
  mEl.querySelector('.pl-close').addEventListener('click', () => { if (modal) modal.hide(); else if (window.jQuery) jQuery(mEl).modal('hide'); });
  async function voucher(line) {
    mTitle.textContent = 'Voucher'; mSub.textContent = '';
    mBody.innerHTML = '<div class="p-4 text-center"><div class="spinner-border text-primary"></div></div>';
    openModal();
    try {
      const res = await fetch(URLS.voucher + '?line=' + encodeURIComponent(line), { headers: { 'Accept': 'application/json' } });
      const j = await res.json();
      if (!res.ok || j.error) throw new Error(j.message || 'Could not load the voucher.');
      mTitle.textContent = (j.reference || 'Voucher') + (j.types && j.types.length ? ' · ' + j.types.join(', ') : '');
      mSub.innerHTML = esc(j.dates.join(', ')) + ' &nbsp; <span class="v-badge ' + (j.balanced ? 'ok' : 'bad') + '">' + (j.balanced ? '&#10003; balanced' : 'out by ' + nf.format(j.dr - j.cr)) + '</span>';
      const multiG = false, multiT = (j.types || []).length > 1;
      const vRow = (l) => '<tr class="' + (l.current ? 'v-cur' : '') + '"><td>' + '<a href="' + URLS.gl + '?' + new URLSearchParams({ account: l.account_id, from: state.data.from, to: state.data.to }) + '" target="_blank">' + esc(l.account) + '</a>' + (l.path ? '<span class="v-path">' + esc(l.path) + '</span>' : '') + '</td>'
        + (multiT ? '<td class="text-muted">' + esc(l.type) + '</td>' : '') + (multiG ? '<td class="text-muted">' + esc(l.group_no ?? '') + '</td>' : '')
        + '<td>' + esc(l.date) + '</td><td class="text-muted">' + esc(l.created) + '</td><td class="desc">' + esc(l.description) + '</td><td class="pl-r">' + (l.dr ? nf.format(l.dr) : '') + '</td><td class="pl-r">' + (l.cr ? nf.format(l.cr) : '') + '</td></tr>';
      const head = '<thead><tr><th>Account</th>' + (multiT ? '<th>Type</th>' : '') + (multiG ? '<th>Voucher no.</th>' : '') + '<th>Date</th><th>Created</th><th>Description</th><th class="pl-r">Debit</th><th class="pl-r">Credit</th></tr></thead>';
      const span = 4 + (multiT ? 1 : 0) + (multiG ? 1 : 0);
      let html = '<table class="table table-sm mb-0">' + head + '<tbody>' + j.lines.map(vRow).join('')
        + '</tbody><tfoot><tr><th colspan="' + span + '">Total</th><th class="pl-r">' + nf.format(j.dr) + '</th><th class="pl-r">' + nf.format(j.cr) + '</th></tr></tfoot></table>';
      mBody.innerHTML = html;
    } catch (e) { mBody.innerHTML = '<div class="alert alert-danger m-3">' + esc(e.message) + '</div>'; }
  }

  // ---------- events ----------
  el.preset.addEventListener('change', () => { if (el.preset.value !== 'custom') applyPreset(); });
  [el.from, el.to].forEach((i) => i.addEventListener('change', () => { el.preset.value = 'custom'; }));
  el.view.addEventListener('click', (e) => { const b = e.target.closest('button'); if (!b) return; state.view = b.dataset.v; setSeg(el.view, state.view); savePrefs(); if (state.data) renderTable(state.data); });
  el.level.addEventListener('click', (e) => { const b = e.target.closest('button'); if (!b) return; state.level = +b.dataset.v; setSeg(el.level, b.dataset.v); initExpansion(); savePrefs(); if (state.data) renderTable(state.data); });
  el.net.addEventListener('change', () => { savePrefs(); if (state.data) renderTable(state.data); });
  el.zero.addEventListener('change', () => { savePrefs(); if (state.data) renderTable(state.data); });
  el.reset.addEventListener('change', () => { if (state.data) generate(); });
  el.run.addEventListener('click', generate);
  document.getElementById('plForm').addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); generate(); } });
  let st = null;
  el.search.addEventListener('input', () => { clearTimeout(st); st = setTimeout(() => state.data && renderTable(state.data), 150); });
  document.addEventListener('keydown', (e) => { if (e.key === '/' && !/INPUT|SELECT|TEXTAREA/.test(document.activeElement.tagName)) { e.preventDefault(); el.search.focus(); } });
  el.tbody.addEventListener('click', (e) => {
    const tg = e.target.closest('[data-tg]');
    if (!tg) return;
    const id = tg.dataset.tg;
    state.expanded.has(id) ? state.expanded.delete(id) : state.expanded.add(id);
    renderTable(state.data);
  });
  el.checks.addEventListener('click', (e) => { const tr = e.target.closest('tr[data-line]'); if (tr) voucher(tr.dataset.line); });
  const kpiOpen = (key) => {
    if (key === 'pl') window.open(URLS.pl + '?' + new URLSearchParams({ from: state.data.from, to: state.data.to }), '_blank');
    if (key === 'checks') el.checksCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
  };
  el.kpis.addEventListener('click', (e) => { const c = e.target.closest('[data-kpi]'); if (c && state.data) kpiOpen(c.dataset.kpi); });
  el.kpis.addEventListener('keydown', (e) => { if ((e.key === 'Enter' || e.key === ' ') && e.target.dataset.kpi) { e.preventDefault(); kpiOpen(e.target.dataset.kpi); } });

  el.excel.addEventListener('click', () => { window.location = URLS.excel + '?' + params({ depth: state.level === 0 ? 1 : 0 }); });
  el.pdf.addEventListener('click', () => { window.open(URLS.pdf + '?' + params({ depth: state.level === 0 ? 1 : 0 }), '_blank'); });
  el.print.addEventListener('click', () => window.print());

  loadPrefs();
  generate();
})();
</script>
@endsection
