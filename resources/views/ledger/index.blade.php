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
  /* ---- general ledger ---- */
  .pl-app .gl-pick { position: relative; }
  .pl-app .gl-pick input.form-control { min-width: 340px; padding-right: 30px !important; }
  .pl-app .gl-pick .gl-caret { position: absolute; right: 10px; bottom: 9px; color: var(--pl-muted); pointer-events: none; font-size: .8rem; }
  .pl-app .gl-menu { position: absolute; z-index: 30; top: 100%; left: 0; margin-top: 4px; width: 460px; max-width: 92vw; max-height: 380px; overflow: auto; background: #fff; border: 1px solid #d5dbe4; border-radius: 10px; box-shadow: 0 12px 28px rgba(16, 24, 40, .14); display: none; padding: 4px 0; }
  .pl-app .gl-menu.show { display: block; }
  .pl-app .gl-opt { padding: 6px 12px; cursor: pointer; display: grid; grid-template-columns: 64px minmax(0, 1fr) auto; gap: 8px; align-items: baseline; font-size: .84rem; }
  .pl-app .gl-opt .c { color: var(--pl-muted); font-size: .76rem; }
  .pl-app .gl-opt .p { grid-column: 2 / 4; color: #98a2b1; font-size: .72rem; margin-top: -2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .pl-app .gl-opt .g { font-size: .68rem; border: 1px solid var(--pl-line); border-radius: 4px; padding: 0 5px; color: var(--pl-muted); }
  .pl-app .gl-opt.act, .pl-app .gl-opt:hover { background: var(--pl-accent-soft); }
  .pl-app .gl-menu .gl-sec { padding: 6px 12px 2px; font-size: .68rem; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: var(--pl-muted); }
  .pl-app .gl-nav { display: inline-flex; gap: 4px; }
  .pl-app .gl-nav button { width: 34px; height: 36px; border: 1px solid #d5dbe4; border-radius: 8px; background: #fff; color: var(--pl-ink); font-size: .9rem; }
  .pl-app .gl-nav button:hover:not(:disabled) { border-color: var(--pl-accent); color: var(--pl-accent); }
  .pl-app .gl-nav button:disabled { opacity: .4; }
  .pl-app .gl-acc { display: flex; flex-wrap: wrap; gap: 6px 14px; align-items: baseline; margin: 14px 0 0; }
  .pl-app .gl-acc .n { font-size: 1.15rem; font-weight: 700; }
  .pl-app .gl-acc .c { color: var(--pl-muted); margin-right: 6px; font-weight: 600; }
  .pl-app .gl-path { flex-basis: 100%; display: flex; flex-wrap: wrap; align-items: center; gap: 2px 6px; font-size: .8rem; color: var(--pl-muted); }
  .pl-app .gl-path .sep { color: #b3bac5; }
  .pl-app .gl-path b { color: var(--pl-ink); font-weight: 600; }
  .pl-app .gl-path .c { font-size: .74rem; margin-right: 4px; }
  .pl-app a.gl-crumb { color: var(--pl-accent); text-decoration: none; border-radius: 6px; padding: 1px 6px; background: var(--pl-accent-soft); }
  .pl-app a.gl-crumb:hover { text-decoration: underline; }
  #plLedgerModal .v-path { display: block; color: #98a2b1; font-size: .72rem; }
  .pl-app .gl-tag { font-size: .72rem; font-weight: 600; border-radius: 999px; padding: 2px 9px; background: var(--pl-soft); color: var(--pl-muted); border: 1px solid var(--pl-line); }
  .pl-app .pl-kpi { cursor: default; }
  .pl-app .pl-kpi:hover { transform: none; box-shadow: 0 1px 2px rgba(16, 24, 40, .04); border-color: var(--pl-line); }
  .pl-app .gl-filters { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; padding: 10px 14px; border-bottom: 1px solid var(--pl-line); }
  .pl-app .gl-chip { display: inline-flex; align-items: center; gap: 6px; border: 1px solid #d5dbe4; border-radius: 999px; background: #fff; padding: 3px 11px; font-size: .78rem; color: var(--pl-ink); }
  .pl-app .gl-chip .k { color: var(--pl-muted); font-size: .72rem; }
  .pl-app .gl-chip.on { background: var(--pl-accent); border-color: var(--pl-accent); color: #fff; }
  .pl-app .gl-chip.on .k { color: #cfe0f5; }
  .pl-app .gl-filters .form-select, .pl-app .gl-filters .form-control { height: 32px !important; min-height: 32px; font-size: .8rem; padding: 2px 8px !important; border: 1px solid #d5dbe4 !important; border-radius: 8px !important; width: auto; box-shadow: none !important; }
  .pl-app .gl-filters .gl-q { min-width: 240px; }
  .pl-app .gl-filters select.form-select { padding-right: 28px !important; background-position: right 8px center; }
  .pl-app a.pl-btn { text-decoration: none !important; }
  .pl-app .gl-filters .gl-right { margin-left: auto; display: flex; gap: 6px; align-items: center; }
  .pl-app table.gl-table { width: 100%; border-collapse: separate; border-spacing: 0; font-size: .83rem; }
  .pl-app .gl-table th { position: sticky; top: 0; z-index: 2; background: #f1f4f9; color: var(--pl-muted); font-weight: 600; font-size:var(--mz-th-size); text-transform: uppercase; letter-spacing: .03em; padding: 8px 10px; border-bottom: 1px solid var(--pl-line); white-space: nowrap; text-align: left !important; }
  .pl-app .gl-table td { padding: 6px 10px; border-bottom: 1px solid #f0f2f6; vertical-align: top; text-align: left !important; background: #fff; }
  .pl-app .gl-table th.pl-r, .pl-app .gl-table td.pl-r { text-align: right !important; white-space: nowrap; }
  .pl-app .gl-table td.nw { white-space: nowrap; }
  .pl-app .gl-table td.desc { min-width: 240px; color: #2d3644; }
  .pl-app .gl-table tbody tr.ln { cursor: pointer; }
  .pl-app .gl-table tbody tr.ln:hover td { background: #f7f9fc; }
  .pl-app .gl-table tr.ob td, .pl-app .gl-table tr.cb td { background: #f4f7fb; font-weight: 700; }
  .pl-app .gl-table tfoot td { background: #f9fafc; font-weight: 700; border-top: 1px solid #cfd6e2; position: sticky; bottom: 0; }
  .pl-app .gl-table .sub { display: block; color: #98a2b1; font-size: .72rem; }
  .pl-app .gl-b { font-size: .66rem; font-weight: 700; border-radius: 4px; padding: 0 5px; margin-left: 4px; vertical-align: 1px; }
  .pl-app .gl-b.rev { background: #fff4e0; color: #a15c00; }
  .pl-app .gl-b.rvs { background: #f3e8ff; color: #6b3fa0; }
  .pl-app .bal-dr { color: var(--pl-ink); }
  .pl-app .bal-cr { color: #6b3fa0; }
  .pl-app .side { font-size: .7rem; color: var(--pl-muted); margin-left: 3px; font-weight: 600; }
  .pl-app .gl-pager { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; padding: 10px 14px; font-size: .8rem; color: var(--pl-muted); border-top: 1px solid var(--pl-line); }
  .pl-app .gl-pager .pl-btn { height: 30px; }
  .pl-app .gl-pager .sp { margin-left: auto; display: flex; gap: 6px; align-items: center; }
  .pl-app .gl-more { display: none; align-items: center; gap: 10px; flex-wrap: wrap; padding: 10px 14px; background: #fff7e0; border-bottom: 1px solid #f3d27a; color: #7a4b00; font-size: .84rem; }
  .pl-app .gl-more.on { display: flex; }
  .pl-app .gl-more b { color: #5c3800; }
  .pl-app .gl-more .sp { margin-left: auto; display: flex; gap: 6px; }
  .pl-app .gl-more .pl-btn { height: 30px; background: #fff; }
  .pl-app .gl-table tr.more td { background: #fff7e0 !important; color: #7a4b00; font-weight: 700; text-align: center !important; padding: 12px 10px; border-top: 2px dashed #f3d27a; }
  .pl-app .gl-table tr.more .pl-btn { height: 28px; margin-left: 8px; background: #fff; }
  .pl-app .gl-empty-state { padding: 60px 16px; text-align: center; color: var(--pl-muted); }
  .pl-app .gl-empty-state b { display: block; color: var(--pl-ink); font-size: 1rem; margin-bottom: 4px; }
  #plLedgerModal tr.v-cur td { background: #fff8e1; }
  #plLedgerModal .v-badge { display: inline-block; border-radius: 999px; padding: 2px 10px; font-size: .75rem; font-weight: 700; }
  #plLedgerModal .v-badge.ok { background: #e3f4ec; color: #127a4a; }
  #plLedgerModal .v-badge.bad { background: #fbe9e7; color: #c0392b; }
  #plLedgerModal .v-acc { color: #1f4e8c; cursor: pointer; }
  #plLedgerModal .v-acc:hover { text-decoration: underline; }
  @media print {
    .pl-app .gl-filters, .pl-app .gl-pager, .pl-app #glChartCard { display: none !important; }
    .pl-app .gl-table th, .pl-app .gl-table tfoot td { position: static; }
  }
</style>

<div class="pl-app container-fluid py-3">
  <div class="pl-print-head">
    <div>
      <div style="font-size:19px;font-weight:700">{{ $storeHeader['name'] ?? $storeName }}</div>
      @if(!empty($storeHeader['address']))<div style="font-size:11px;color:#666;white-space:pre-line">{{ $storeHeader['address'] }}</div>@endif
      <div style="font-size:15px;font-weight:700;margin-top:8px">General Ledger <span id="plPrintPeriod" style="font-weight:400;color:#555"></span></div>
    </div>
    @if(!empty($storeHeader['logo_url']))<img src="{{ $storeHeader['logo_url'] }}" alt="Logo">@endif
  </div>
  <div class="pl-head">
    <div>
      <h1 class="pl-title">General Ledger</h1>
      <div class="pl-sub"><span id="plPeriodLabel">Every entry of an account, with running balance</span>{{ $storeName ? ' · ' . $storeName : '' }}</div>
    </div>
    <div class="pl-actions">
      <a class="pl-btn" href="{{ route('trial_balance.index') }}" title="Trial balance">Trial balance</a>
      <button type="button" class="pl-btn xls" id="plExcel" disabled title="Download as Excel">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13l4 5M12 13l-4 5"/></svg>Excel</button>
      <button type="button" class="pl-btn pdf" id="plPdf" disabled title="Open as PDF">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M9 15h6M9 18h4"/></svg>PDF</button>
      <button type="button" class="pl-btn" id="plPrint" disabled title="Print">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>Print</button>
    </div>
  </div>

  <div class="pl-card">
    <form class="pl-toolbar" id="plForm" onsubmit="return false;" autocomplete="off">
      <div class="pl-field gl-pick">
        <label for="glAcc">Account or group</label>
        <input type="text" class="form-control" id="glAcc" placeholder="Type a code or name…" role="combobox" aria-expanded="false" aria-controls="glMenu">
        <span class="gl-caret">&#9662;</span>
        <div class="gl-menu" id="glMenu" role="listbox"></div>
      </div>
      <div class="pl-field">
        <label>&nbsp;</label>
        <div class="gl-nav"><button type="button" id="glPrev" title="Previous account (by code)">&#8249;</button><button type="button" id="glNext" title="Next account (by code)">&#8250;</button></div>
      </div>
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
        <label>Date</label>
        <div class="pl-seg" id="glBasis" role="group">
          <button type="button" data-v="document" class="active" title="Document date (in_date)">Document</button>
          <button type="button" data-v="created" title="When the entry was created">Created</button>
        </div>
      </div>
      <div class="pl-field">
        <label>&nbsp;</label>
        <label class="pl-switch" title="Income and expense accounts start from zero at the financial year start"><input type="checkbox" id="glReset" checked><span class="pl-knob"></span>Income &amp; expense from FY start</label>
      </div>
      <div class="pl-field">
        <label>&nbsp;</label>
        <button type="button" class="btn btn-pl px-3" id="plRun">Show</button>
      </div>
    </form>
  </div>

  <div id="plError" class="alert alert-danger mt-3 d-none"></div>

  <div id="glMain" style="display:none">
    <div class="gl-acc" id="glAccInfo"></div>
    <div class="pl-kpis" id="plKpis"></div>

    <div class="pl-grid">
      {{-- (2026-11-25) weekly / monthly / quarterly / half-yearly / yearly comparison (partials.period-split) --}}
      <div class="pl-no-print" id="glChartCard" style="display:none"><div id="glSplit"></div></div>

      <div class="pl-card position-relative">
        <div class="pl-loading" id="plLoading"><div class="spinner-border text-primary" role="status"></div></div>
        <div class="gl-filters pl-no-print">
          <input type="search" class="form-control gl-q" id="glQ" placeholder="Reference, description or amount…  ( / )">
          <span id="glTypes"></span>
          <div class="gl-right">
            <select class="form-select" id="glOrder" title="Order"><option value="asc">Oldest first</option><option value="desc">Newest first</option></select>
            <select class="form-select" id="glPer" title="Lines per page"><option>50</option><option selected>100</option><option>250</option><option>500</option><option>1000</option></select>
          </div>
        </div>
        <div class="gl-more pl-no-print" id="glMore"></div>
        <div class="pl-table-wrap">
          <table class="gl-table">
            <thead id="glThead"></thead>
            <tbody id="glTbody"></tbody>
            <tfoot id="glTfoot"></tfoot>
          </table>
        </div>
        <div class="gl-pager pl-no-print" id="glPager"></div>
      </div>
    </div>
  </div>
  <div class="pl-card gl-empty-state" id="glEmpty"><b>Choose an account</b>Pick an account or a whole group above to see its entries, running balance and monthly trend.</div>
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
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
@include('partials.period-split')
<script>
(function () {
  'use strict';

  const DEC = {{ (int) $currencyDecimals }};
  const FY_STARTS = @json($fyStarts);
  const ACCOUNTS = @json($accounts);
  const INITIAL = @json($initial);
  const URLS = {
    data:    @json(route('ledger.data')),
    voucher: @json(route('ledger.voucher')),
    split:   @json(route('ledger.split')),
    excel:   @json(route('ledger.export.excel')),
    pdf:     @json(route('ledger.export.pdf')),
  };
  const STORE_KEY = 'gl_prefs_v1';

  const $ = (s) => document.querySelector(s);
  const el = {
    acc: $('#glAcc'), menu: $('#glMenu'), prev: $('#glPrev'), next: $('#glNext'),
    preset: $('#plPreset'), from: $('#plFrom'), to: $('#plTo'), basis: $('#glBasis'), reset: $('#glReset'), run: $('#plRun'),
    err: $('#plError'), main: $('#glMain'), empty: $('#glEmpty'), info: $('#glAccInfo'), kpis: $('#plKpis'),
    chartCard: $('#glChartCard'), q: $('#glQ'), types: $('#glTypes'), order: $('#glOrder'), per: $('#glPer'),
    thead: $('#glThead'), tbody: $('#glTbody'), tfoot: $('#glTfoot'), pager: $('#glPager'), more: $('#glMore'), loading: $('#plLoading'),
    excel: $('#plExcel'), pdf: $('#plPdf'), print: $('#plPrint'), label: $('#plPeriodLabel'),
  };
  const byId = new Map(ACCOUNTS.map((a) => [String(a.id), a]));
  const postable = ACCOUNTS.filter((a) => !a.group);
  const state = { account: null, basis: 'document', types: new Set(), page: 1, data: null, chart: null, recent: [] };

  // ---------- formatting ----------
  const nf = new Intl.NumberFormat(undefined, { minimumFractionDigits: DEC, maximumFractionDigits: DEC });
  const eps = Math.pow(10, -DEC) / 2;
  const amt = (v) => Math.abs(v || 0) < eps ? '' : nf.format(v);
  const bal = (v) => Math.abs(v || 0) < eps ? '<span class="muted">0</span>' : '<span class="' + (v > 0 ? 'bal-dr' : 'bal-cr') + '">' + nf.format(Math.abs(v)) + '<span class="side">' + (v > 0 ? 'Dr' : 'Cr') + '</span></span>';
  function compact(v) {
    const a = Math.abs(v);
    return (v < 0 ? '−' : '') + (a >= 1e9 ? (a / 1e9).toFixed(2) + 'B' : a >= 1e6 ? (a / 1e6).toFixed(2) + 'M' : a >= 1e4 ? (a / 1e3).toFixed(1) + 'K' : nf.format(a));
  }
  const balShort = (v) => Math.abs(v) < eps ? '0' : compact(Math.abs(v)) + ' ' + (v > 0 ? 'Dr' : 'Cr');
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  // ISO date -> the system date format (same as sys_date), derived from a sample formatted by the server
  const SYS_TPL = (function (x) {
    x = String(x).replace('2001', '{Y}').replace('February', '{MMMM}').replace('Feb', '{MMM}').replace('03', '{DD}').replace('02', '{MM}');
    return x.replace(/\b01\b/, '{YY}').replace(/\b3\b/, '{D}').replace(/\b2\b/, '{M}');
  })(@json(sys_date('2001-02-03')));
  const dmy = (s) => {
    const p = String(s || '').slice(0, 10).split('-'); if (p.length !== 3) return String(s || '');
    const mi = +p[1] - 1, ML = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
    return SYS_TPL.replace('{Y}', p[0]).replace('{YY}', p[0].slice(2)).replace('{MMMM}', ML[mi] || '')
      .replace('{MMM}', (ML[mi] || '').slice(0, 3)).replace('{DD}', p[2]).replace('{MM}', p[1])
      .replace('{D}', String(+p[2])).replace('{M}', String(+p[1]));
  };
  const accLabel = (a) => (a.code ? a.code + '  ' : '') + a.name;

  // ---------- dates ----------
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
      case 'last_fy': { const s = fyStartFor(t); const e = new Date(s); e.setDate(e.getDate() - 1); return [fyStartFor(e), e]; }
    }
    return null;
  }
  function applyPreset() { const r = presetRange(el.preset.value); if (r) { el.from.value = iso(r[0]); el.to.value = iso(r[1]); } }
  const setSeg = (g, v) => g.querySelectorAll('button').forEach((b) => b.classList.toggle('active', b.dataset.v === String(v)));

  // ---------- prefs / deep link ----------
  function savePrefs() {
    try { localStorage.setItem(STORE_KEY, JSON.stringify({ preset: el.preset.value, from: el.from.value, to: el.to.value, basis: state.basis, reset: el.reset.checked, order: el.order.value, per: el.per.value, recent: state.recent })); } catch (e) {}
  }
  function loadPrefs() {
    let p = null;
    try { p = JSON.parse(localStorage.getItem(STORE_KEY) || 'null'); } catch (e) {}
    p = p || {};
    el.preset.value = p.preset || 'this_month';
    if (el.preset.value === 'custom' && p.from && p.to) { el.from.value = p.from; el.to.value = p.to; } else applyPreset();
    state.basis = p.basis || 'document';
    el.reset.checked = p.reset !== false;
    if (p.order) el.order.value = p.order;
    if (p.per) el.per.value = p.per;
    state.recent = (p.recent || []).filter((id) => byId.has(String(id))).slice(0, 6);
    if (INITIAL.from && INITIAL.to) { el.preset.value = 'custom'; el.from.value = INITIAL.from; el.to.value = INITIAL.to; }
    if (INITIAL.basis === 'created' || INITIAL.basis === 'document') state.basis = INITIAL.basis;
    setSeg(el.basis, state.basis);
    if (INITIAL.account && byId.has(String(INITIAL.account))) chooseAccount(byId.get(String(INITIAL.account)), false);
  }

  // ---------- account picker ----------
  let menuItems = [], active = -1;
  function search(text) {
    const q = text.trim().toLowerCase();
    if (!q) {
      const rec = state.recent.map((id) => byId.get(String(id))).filter(Boolean);
      return { recent: rec, list: ACCOUNTS.slice(0, 60) };
    }
    const words = q.split(/\s+/);
    const scored = [];
    for (const a of ACCOUNTS) {
      const hay = (a.code + ' ' + a.name + ' ' + a.path).toLowerCase();
      if (!words.every((w) => hay.includes(w))) continue;
      const code = a.code.toLowerCase(), name = a.name.toLowerCase();
      const s = code === q ? 0 : code.startsWith(q) ? 1 : name.startsWith(q) ? 2 : name.includes(q) ? 3 : 4;
      scored.push([s, a]);
      if (scored.length > 400) break;
    }
    scored.sort((x, y) => x[0] - y[0]);
    return { recent: [], list: scored.slice(0, 60).map((x) => x[1]) };
  }
  function optHtml(a, i) {
    return '<div class="gl-opt' + (i === active ? ' act' : '') + '" role="option" data-i="' + i + '"><span class="c">' + esc(a.code) + '</span><span>' + esc(a.name) + '</span>' + (a.group ? '<span class="g">group</span>' : '<span></span>') + (a.path ? '<span class="p">' + esc(a.path) + '</span>' : '') + '</div>';
  }
  function openMenu() {
    const { recent, list } = search(el.acc.value === (state.account ? accLabel(state.account) : '') ? '' : el.acc.value);
    menuItems = recent.concat(list);
    if (active >= menuItems.length) active = menuItems.length - 1;
    let html = '', i = 0;
    if (recent.length) { html += '<div class="gl-sec">Recent</div>' + recent.map((a) => optHtml(a, i++)).join('') + '<div class="gl-sec">All accounts</div>'; }
    html += list.map((a) => optHtml(a, i++)).join('');
    el.menu.innerHTML = html || '<div class="gl-sec">No account matches</div>';
    el.menu.classList.add('show');
    el.acc.setAttribute('aria-expanded', 'true');
    const act = el.menu.querySelector('.gl-opt.act'); if (act) act.scrollIntoView({ block: 'nearest' });
  }
  function closeMenu() { el.menu.classList.remove('show'); el.acc.setAttribute('aria-expanded', 'false'); active = -1; }
  function chooseAccount(a, load = true) {
    state.account = a;
    el.acc.value = accLabel(a);
    state.recent = [a.id].concat(state.recent.filter((id) => String(id) !== String(a.id))).slice(0, 6);
    state.types.clear(); el.q.value = ''; state.page = 1;
    const i = postable.findIndex((x) => x.id === a.id);
    el.prev.disabled = i <= 0; el.next.disabled = i < 0 || i >= postable.length - 1;
    closeMenu();
    if (load) loadData();
  }
  el.acc.addEventListener('focus', () => { el.acc.select(); active = -1; openMenu(); });
  el.acc.addEventListener('input', () => { active = 0; openMenu(); });
  el.acc.addEventListener('keydown', (e) => {
    if (e.key === 'ArrowDown') { e.preventDefault(); active = Math.min(menuItems.length - 1, active + 1); openMenu(); }
    else if (e.key === 'ArrowUp') { e.preventDefault(); active = Math.max(0, active - 1); openMenu(); }
    else if (e.key === 'Enter') { e.preventDefault(); if (menuItems[active] || menuItems[0]) chooseAccount(menuItems[active] || menuItems[0]); }
    else if (e.key === 'Escape') { closeMenu(); if (state.account) el.acc.value = accLabel(state.account); el.acc.blur(); }
  });
  el.menu.addEventListener('mousedown', (e) => { const o = e.target.closest('.gl-opt'); if (o) { e.preventDefault(); chooseAccount(menuItems[+o.dataset.i]); } });
  document.addEventListener('mousedown', (e) => { if (!e.target.closest('.gl-pick')) { closeMenu(); if (state.account && document.activeElement !== el.acc) el.acc.value = accLabel(state.account); } });
  el.acc.addEventListener('blur', () => setTimeout(() => { closeMenu(); if (state.account) el.acc.value = accLabel(state.account); }, 120));
  const step = (d) => { if (!state.account) return; const i = postable.findIndex((x) => x.id === state.account.id); const n = postable[i + d]; if (n) chooseAccount(n); };
  el.prev.addEventListener('click', () => step(-1));
  el.info.addEventListener('click', (e) => { const c = e.target.closest('[data-acc]'); if (c) { e.preventDefault(); chooseAccount(byId.get(c.dataset.acc)); } });
  el.next.addEventListener('click', () => step(1));

  // ---------- load ----------
  function params(extra = {}) {
    const p = new URLSearchParams({ account: state.account.id, from: el.from.value, to: el.to.value, basis: state.basis, pl_reset: el.reset.checked ? 1 : 0, q: el.q.value.trim(), order: el.order.value, per_page: el.per.value, page: state.page });
    state.types.forEach((t) => p.append('types[]', t));
    Object.entries(extra).forEach(([k, v]) => p.set(k, v));
    return p;
  }
  let seq = 0;
  async function loadData() {
    if (!state.account) { showError('Choose an account.'); return; }
    if (!el.from.value || !el.to.value) { showError('Choose the period.'); return; }
    showError(null);
    savePrefs();
    history.replaceState(null, '', location.pathname + '?' + new URLSearchParams({ account: state.account.id, from: el.from.value, to: el.to.value, basis: state.basis }));
    el.loading.classList.add('show'); el.run.disabled = true;
    const my = ++seq;
    try {
      const res = await fetch(URLS.data + '?' + params(), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
      const body = await res.json().catch(() => ({}));
      if (my !== seq) return;              // a newer request is on its way
      if (!res.ok || body.error) throw new Error(body.errors ? Object.values(body.errors).flat().join(' ') : (body.message || 'The ledger could not be loaded.'));
      state.data = body;
      render();
      [el.excel, el.pdf, el.print].forEach((b) => b.disabled = false);
    } catch (e) { showError(e.message); }
    finally { if (my === seq) { el.loading.classList.remove('show'); el.run.disabled = false; } }
  }
  function showError(msg) { el.err.classList.toggle('d-none', !msg); el.err.textContent = msg || ''; }

  // ---------- render ----------
  function render() {
    const d = state.data, a = d.account;
    el.main.style.display = ''; el.empty.style.display = 'none';
    el.label.textContent = d.period_label + ' · by ' + (d.basis === 'created' ? 'created date' : 'document date');
    const pp = document.getElementById('plPrintPeriod'); if (pp) pp.textContent = '· ' + accLabel(a) + ' · ' + el.label.textContent;
    // hierarchy: every level is a link that opens that group's consolidated ledger
    const crumbs = (a.hierarchy || []).map((g) => byId.has(String(g.id))
      ? '<a href="#" class="gl-crumb" data-acc="' + g.id + '" title="Open the whole group">' + (g.code ? '<span class="c">' + esc(g.code) + '</span>' : '') + esc(g.name) + '</a>'
      : '<span>' + esc(g.name) + '</span>');
    el.info.innerHTML = '<div class="gl-path">' + (crumbs.length ? crumbs.join('<span class="sep">›</span>') + '<span class="sep">›</span>' : '<span class="muted">Top level</span><span class="sep">›</span>') + '<b>' + esc(a.name) + '</b></div>'
      + '<span class="n"><span class="c">' + esc(a.code) + '</span>' + esc(a.name) + '</span>'
      + '<span class="gl-tag">' + esc(a.type || 'no type') + '</span>'
      + (a.is_group ? '<span class="gl-tag">group · ' + a.accounts + ' heads</span>' : '')
      + '<span class="gl-tag">normally ' + (a.credit_normal ? 'credit' : 'debit') + '</span>'
      + (a.deleted ? '<span class="gl-tag" style="color:#c0392b">deleted</span>' : '');

    const move = d.period.dr - d.period.cr;
    const card = (label, value, meta) => '<div class="pl-card pl-kpi"><div class="k-label">' + label + '</div><div class="k-value">' + value + '</div><div class="k-meta">' + meta + '</div></div>';
    el.kpis.innerHTML = card('Opening balance', balShort(d.opening), '<span>on ' + dmy(d.from) + (d.opening_from && d.opening_from !== d.from ? ' · counted from ' + dmy(d.opening_from) : '') + '</span>')
      + card('Debits', compact(d.period.dr), '<span>' + d.period.count.toLocaleString() + ' lines in the period</span>')
      + card('Credits', compact(d.period.cr), '<span>net movement ' + balShort(move) + '</span>')
      + card('Closing balance', balShort(d.closing), '<span>on ' + dmy(d.to) + '</span>');

    renderChart(d);
    renderTypes(d);
    renderTable(d);
  }

  function renderChart(d) {
    el.chartCard.style.display = '';
    if (!state.split) {
      const balText = (v) => Math.abs(v || 0) < eps ? '0' : nf.format(Math.abs(v)) + ' ' + (v > 0 ? 'Dr' : 'Cr');
      state.split = MzSplit.create({
        el: document.getElementById('glSplit'), key: 'ledger', file: 'Ledger_comparison', dec: DEC, date: dmy,
        title: 'Period comparison',
        sub: 'Debits, credits and movement per period, and the balance at each period end. Click a period to open it.',
        url: (split) => URLS.split + '?' + new URLSearchParams({ account: state.account.id, from: el.from.value, to: el.to.value, basis: state.basis, pl_reset: el.reset.checked ? 1 : 0, split }),
        cols: [
          { k: 'count', label: 'Lines', total: 'sum' },
          { k: 'dr', label: 'Debits', chart: 'bar', color: '#8fb3e3', total: 'sum' },
          { k: 'cr', label: 'Credits', chart: 'bar', color: '#e8b7a9', total: 'sum' },
          { k: 'move', label: 'Net movement', total: 'sum' },
          { k: 'closing', label: 'Balance at end', chart: 'line', color: '#0f2a4d', total: 'last', axis: 'right', fmt: bal, csv: balText },
        ],
        change: 'move',
        onPick: (b) => { el.preset.value = 'custom'; el.from.value = b.start; el.to.value = b.end; state.page = 1; loadData(); },
      });
    }
    state.split.load();
  }

  function renderTypes(d) {
    el.types.innerHTML = d.types.length > 1 || state.types.size
      ? d.types.map((t) => '<button type="button" class="gl-chip' + (state.types.has(t.type) ? ' on' : '') + '" data-type="' + esc(t.type) + '" title="Debits ' + nf.format(t.dr) + ' · Credits ' + nf.format(t.cr) + '">' + esc(t.label) + ' <span class="k">' + t.count + '</span></button>').join(' ')
        + (state.types.size ? ' <button type="button" class="gl-chip" data-type="__clear__">Clear</button>' : '')
      : '';
  }

  function renderTable(d) {
    const multi = d.account.is_group;
    const ncol = multi ? 8 : 7;
    el.thead.innerHTML = '<tr><th>Date</th>' + (multi ? '<th>Account</th>' : '') + '<th>Reference</th><th>Type</th><th>Description</th><th class="pl-r">Debit</th><th class="pl-r">Credit</th><th class="pl-r">Balance</th></tr>';
    const asc = d.order === 'asc', first = d.page === 1, last = d.page === d.pages;
    const obRow = '<tr class="ob"><td colspan="' + (ncol - 1) + '">Opening balance · ' + dmy(d.from) + (d.opening_from && d.opening_from !== d.from ? ' <span class="sub" style="display:inline">(income &amp; expense counted from ' + dmy(d.opening_from) + ')</span>' : '') + '</td><td class="pl-r">' + bal(d.opening) + '</td></tr>';
    const cbRow = '<tr class="cb"><td colspan="' + (ncol - 1) + '">Closing balance · ' + dmy(d.to) + '</td><td class="pl-r">' + bal(d.closing) + '</td></tr>';
    let html = '';
    if (asc && first) html += obRow;
    if (!asc && first) html += cbRow;
    html += d.rows.map((r) => '<tr class="ln" data-line="' + r.id + '" title="Show the whole voucher">'
      + '<td class="nw">' + esc(r.date) + (d.basis === 'created' || r.created.slice(0, 10) !== r.date ? '<span class="sub">' + esc(r.created) + '</span>' : '') + '</td>'
      + (multi ? '<td>' + esc(r.account) + '</td>' : '')
      + '<td class="nw">' + esc(r.reference) + (r.reversed ? '<span class="gl-b rev" title="This entry was reversed later">reversed</span>' : '') + (r.reversal ? '<span class="gl-b rvs" title="Reversal of an earlier entry">reversal</span>' : '') + '</td>'
      + '<td class="nw text-muted">' + esc(r.type) + '</td>'
      + '<td class="desc">' + esc(r.description) + '</td>'
      + '<td class="pl-r">' + amt(r.dr) + '</td><td class="pl-r">' + amt(r.cr) + '</td><td class="pl-r">' + bal(r.balance) + '</td></tr>').join('');
    if (!d.rows.length) html += '<tr><td colspan="' + ncol + '" class="text-muted" style="text-align:center !important;padding:28px">' + (d.filtered.active ? 'No entries match the filter.' : 'No entries in this period.') + '</td></tr>';
    if (asc && last) html += cbRow;
    if (!asc && last) html += obRow;
    // more lines on later pages: say so at the end of the page and above the table, so nobody stops at page 1
    const shownTo = Math.min(d.page * d.per_page, d.filtered.count), left = d.filtered.count - shownTo, canAll = d.filtered.count <= 1000;
    if (!last && d.rows.length) html += '<tr class="more pl-no-print"><td colspan="' + ncol + '">&#9660; ' + left.toLocaleString() + ' more line' + (left === 1 ? '' : 's') + ' on the next page' + (d.pages - d.page > 1 ? 's' : '') + ' (page ' + d.page + ' of ' + d.pages + ') &mdash; the ' + (asc ? 'closing' : 'opening') + ' balance is on the last page'
      + '<button type="button" class="pl-btn" data-page="' + (d.page + 1) + '">Next page &rsaquo;</button>' + (canAll ? '<button type="button" class="pl-btn" data-all="1">Show all ' + d.filtered.count.toLocaleString() + ' on one page</button>' : '') + '</td></tr>';
    if (d.pages > 1) {
      el.more.innerHTML = '<i class="mdi mdi-alert-circle-outline" style="font-size:1.1rem"></i><span><b>' + d.filtered.count.toLocaleString() + ' lines over ' + d.pages + ' pages</b> &mdash; you are on page ' + d.page + ' (lines ' + ((d.page - 1) * d.per_page + 1).toLocaleString() + '&ndash;' + shownTo.toLocaleString() + ').' + (left > 0 ? ' ' + left.toLocaleString() + ' more line' + (left === 1 ? '' : 's') + ' after this page.' : '') + '</span>'
        + '<span class="sp">' + (first ? '' : '<button type="button" class="pl-btn" data-page="' + (d.page - 1) + '">&lsaquo; Prev</button>') + (last ? '' : '<button type="button" class="pl-btn" data-page="' + (d.page + 1) + '">Next page &rsaquo;</button>') + (canAll ? '<button type="button" class="pl-btn" data-all="1">Show all on one page</button>' : '') + '</span>';
      el.more.classList.add('on');
    } else { el.more.innerHTML = ''; el.more.classList.remove('on'); }
    el.tbody.innerHTML = html;
    const f = d.filtered.active ? d.filtered : d.period;
    el.tfoot.innerHTML = '<tr><td colspan="' + (ncol - 3) + '">' + (d.filtered.active ? 'Lines matching ' + esc(d.filtered.label) + ' (' + f.count.toLocaleString() + ')' : 'Period total (' + f.count.toLocaleString() + ' lines)') + '</td><td class="pl-r">' + nf.format(f.dr) + '</td><td class="pl-r">' + nf.format(f.cr) + '</td><td class="pl-r" title="Debits − credits of these lines"><span class="sub" style="display:inline">net </span>' + bal(f.dr - f.cr) + '</td></tr>';
    const fromN = d.filtered.count ? (d.page - 1) * d.per_page + 1 : 0, toN = Math.min(d.page * d.per_page, d.filtered.count);
    el.pager.innerHTML = '<span>Showing ' + fromN.toLocaleString() + '–' + toN.toLocaleString() + ' of ' + d.filtered.count.toLocaleString() + (d.filtered.active ? ' (of ' + d.period.count.toLocaleString() + ')' : '') + '. The balance on every line counts all entries of the period, filtered or not.</span>'
      + (d.pages > 1 ? '<span class="sp"><button type="button" class="pl-btn" data-page="1"' + (first ? ' disabled' : '') + '>&laquo;</button><button type="button" class="pl-btn" data-page="' + (d.page - 1) + '"' + (first ? ' disabled' : '') + '>&lsaquo; Prev</button><span>Page ' + d.page + ' of ' + d.pages + '</span><button type="button" class="pl-btn" data-page="' + (d.page + 1) + '"' + (last ? ' disabled' : '') + '>Next &rsaquo;</button><button type="button" class="pl-btn" data-page="' + d.pages + '"' + (last ? ' disabled' : '') + '>&raquo;</button></span>' : '');
  }

  // ---------- voucher pop-up ----------
  const mEl = document.getElementById('plLedgerModal');
  const mTitle = document.getElementById('plLedgerTitle'), mSub = document.getElementById('plLedgerSub'), mBody = document.getElementById('plLedgerBody');
  let modal = null;
  function openModal() { if (window.bootstrap && bootstrap.Modal) { modal = modal || new bootstrap.Modal(mEl); modal.show(); } else if (window.jQuery) jQuery(mEl).modal('show'); }
  function hideModal() { if (modal) modal.hide(); else if (window.jQuery) jQuery(mEl).modal('hide'); }
  mEl.querySelector('.pl-close').addEventListener('click', hideModal);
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
      const vRow = (l) => '<tr class="' + (l.current ? 'v-cur' : '') + '"><td>' + (byId.has(String(l.account_id)) ? '<span class="v-acc" data-acc="' + l.account_id + '" title="Open this account">' + esc(l.account) + '</span>' : esc(l.account)) + (l.path ? '<span class="v-path">' + esc(l.path) + '</span>' : '') + '</td>'
        + (multiT ? '<td class="text-muted">' + esc(l.type) + '</td>' : '') + (multiG ? '<td class="text-muted">' + esc(l.group_no ?? '') + '</td>' : '')
        + '<td>' + esc(l.date) + '</td><td class="text-muted">' + esc(l.created) + '</td><td class="desc">' + esc(l.description) + '</td><td class="pl-r">' + (l.dr ? nf.format(l.dr) : '') + '</td><td class="pl-r">' + (l.cr ? nf.format(l.cr) : '') + '</td></tr>';
      const head = '<thead><tr><th>Account</th>' + (multiT ? '<th>Type</th>' : '') + (multiG ? '<th>Voucher no.</th>' : '') + '<th>Date</th><th>Created</th><th>Description</th><th class="pl-r">Debit</th><th class="pl-r">Credit</th></tr></thead>';
      const span = 4 + (multiT ? 1 : 0) + (multiG ? 1 : 0);
      let html = '<table class="table table-sm mb-0">' + head + '<tbody>' + j.lines.map(vRow).join('')
        + '</tbody><tfoot><tr><th colspan="' + span + '">Total</th><th class="pl-r">' + nf.format(j.dr) + '</th><th class="pl-r">' + nf.format(j.cr) + '</th></tr></tfoot></table>';
      mBody.innerHTML = html;
    } catch (e) { mBody.innerHTML = '<div class="alert alert-danger m-3">' + esc(e.message) + '</div>'; }
  }
  mBody.addEventListener('click', (e) => { const a = e.target.closest('[data-acc]'); if (a) { hideModal(); chooseAccount(byId.get(a.dataset.acc)); } });

  // ---------- events ----------
  el.preset.addEventListener('change', () => { if (el.preset.value !== 'custom') { applyPreset(); state.page = 1; if (state.account) loadData(); } });
  [el.from, el.to].forEach((i) => i.addEventListener('change', () => { el.preset.value = 'custom'; }));
  el.basis.addEventListener('click', (e) => { const b = e.target.closest('button'); if (!b) return; state.basis = b.dataset.v; setSeg(el.basis, state.basis); state.page = 1; if (state.account) loadData(); });
  el.reset.addEventListener('change', () => { if (state.data) loadData(); });
  el.run.addEventListener('click', () => { state.page = 1; loadData(); });
  document.getElementById('plForm').addEventListener('keydown', (e) => { if (e.key === 'Enter' && e.target !== el.acc) { e.preventDefault(); state.page = 1; loadData(); } });
  let qt = null;
  el.q.addEventListener('input', () => { clearTimeout(qt); qt = setTimeout(() => { state.page = 1; loadData(); }, 350); });
  el.types.addEventListener('click', (e) => {
    const c = e.target.closest('[data-type]'); if (!c) return;
    const t = c.dataset.type;
    if (t === '__clear__') state.types.clear(); else state.types.has(t) ? state.types.delete(t) : state.types.add(t);
    state.page = 1; loadData();
  });
  el.order.addEventListener('change', () => { state.page = 1; loadData(); });
  el.per.addEventListener('change', () => { state.page = 1; loadData(); });
  const pageNav = (e) => {
    const a = e.target.closest('[data-all]');
    if (a) { el.per.value = '1000'; state.page = 1; loadData(); return; }
    const b = e.target.closest('[data-page]'); if (b && !b.disabled) { state.page = +b.dataset.page; loadData(); document.querySelector('.gl-table').scrollIntoView({ block: 'start', behavior: 'smooth' }); }
  };
  el.more.addEventListener('click', pageNav); el.tbody.addEventListener('click', (e) => { if (e.target.closest('tr.more')) { e.stopPropagation(); pageNav(e); } }, true);
  el.pager.addEventListener('click', (e) => { const b = e.target.closest('[data-page]'); if (b && !b.disabled) { state.page = +b.dataset.page; loadData(); document.querySelector('.gl-table').scrollIntoView({ block: 'start', behavior: 'smooth' }); } });
  el.tbody.addEventListener('click', (e) => { const tr = e.target.closest('tr[data-line]'); if (tr) voucher(tr.dataset.line); });
  document.addEventListener('keydown', (e) => {
    if (/INPUT|SELECT|TEXTAREA/.test(document.activeElement.tagName)) return;
    if (e.key === '/') { e.preventDefault(); el.q.focus(); }
    if (e.altKey && e.key === 'ArrowLeft') { e.preventDefault(); step(-1); }
    if (e.altKey && e.key === 'ArrowRight') { e.preventDefault(); step(1); }
  });
  const exportParams = () => { const p = params(); p.delete('page'); p.delete('per_page'); return p; };
  el.excel.addEventListener('click', () => { window.location = URLS.excel + '?' + exportParams(); });
  el.pdf.addEventListener('click', () => { window.open(URLS.pdf + '?' + exportParams(), '_blank'); });
  el.print.addEventListener('click', () => window.print());

  loadPrefs();
  if (state.account) loadData(); else el.acc.focus();
})();
</script>
@endsection
