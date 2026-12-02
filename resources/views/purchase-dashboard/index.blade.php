@extends('layouts.layout')
@section('content')
{{-- Purchase dashboard (2026-11-03). Data: MobizErpController::purchaseDash_data / purchaseDash_drill.
     Every number, bar, slice and row is clickable and opens the documents behind it. --}}
<style>
  .main-panel.pdb-panel { flex: 1 1 auto; width: auto !important; min-width: 0; }
  .pdb-panel > .content-wrapper { padding: 10px !important; background: #f4f5fa !important; }
  .pdb, .pdb-dr {
    --ink: #111827; --ink-2: #4b5563; --muted:var(--mz-muted); --line: #e8eaf0; --soft: #f5f6fa; --card: #fff;
    --accent:var(--mz-accent); --accent-2: #7c6cff; --accent-soft: #eef0ff;
    --pur: #4f46e5; --ret: #f08a4b; --good: #12805c; --good-soft: #e6f6ef; --bad: #c2362f; --bad-soft: #fdecec;
    --amber: #b7791f; --amber-soft: #fff4dd; --violet: #7c3aed; --violet-soft: #f3edff; --sky: #0e7fb8; --sky-soft: #e6f4fb;
    --r: 14px; color: var(--ink); font-variant-numeric: tabular-nums;
  }
  .pdb { width: 100%; }
  .pdb *, .pdb *::before, .pdb *::after { box-sizing: border-box; }
  :where(.pdb) button { font: inherit; color: inherit; cursor: pointer; }
  :where(.pdb) a, :where(.pdb) a:hover { text-decoration: none; color: inherit; }

  /* header */
  .pdb-hero { position: relative; overflow: hidden; border-radius: var(--r); padding: 18px 20px; margin-bottom: 10px; color: #fff;
              background: radial-gradient(120% 140% at 100% 0%, #8b7cff 0%, rgba(139,124,255,0) 55%), linear-gradient(135deg, #3730a3 0%, #4f46e5 55%, #6d5dfc 100%); }
  .pdb-hero::after { content: ""; position: absolute; right: -60px; bottom: -80px; width: 260px; height: 260px; border-radius: 50%; background: rgba(255,255,255,.07); }
  .pdb-hrow { position: relative; z-index: 1; display: flex; flex-wrap: wrap; gap: 12px 18px; align-items: center; justify-content: space-between; }
  .pdb-hero h1 { margin: 0; font-size: 1.4rem; font-weight: 700; letter-spacing: -.015em; color: #fff !important; }
  .pdb-hero p { margin: 3px 0 0; font-size: .84rem; opacity: .85; color: #fff !important; }
  .pdb-tools { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
  .pdb-seg { display: inline-flex; flex-wrap: wrap; background: rgba(255,255,255,.14); border: 1px solid rgba(255,255,255,.25); border-radius: 10px; padding: 3px; gap: 2px; }
  .pdb-seg button { border: 0; background: transparent; color: #fff !important; padding: 6px 11px; border-radius: 7px; font-size: .79rem; font-weight: 600; white-space: nowrap; opacity: .85; }
  .pdb-seg button:hover { opacity: 1; background: rgba(255,255,255,.12); }
  .pdb-seg button.on { background: #fff; color: var(--accent) !important; opacity: 1; box-shadow: 0 2px 6px rgba(0,0,0,.12); }
  .pdb-custom { display: none; align-items: center; gap: 6px; background: #fff; border-radius: 10px; padding: 3px 6px; }
  .pdb-custom.show { display: inline-flex; }
  .pdb-custom input { border: 0; font-size: .8rem; padding: 4px; background: transparent; color: var(--ink); outline: none; }
  .pdb-custom button { border: 0; background: var(--accent); color: #fff !important; border-radius: 7px; font-size: .78rem; font-weight: 600; padding: 5px 10px; }
  .pdb-ib { display: inline-flex; align-items: center; gap: 6px; height: 36px; padding: 0 12px; border: 1px solid rgba(255,255,255,.3); background: rgba(255,255,255,.12);
            border-radius: 10px; font-size: .8rem; font-weight: 600; color: #fff !important; }
  .pdb-ib:hover { background: rgba(255,255,255,.22); }
  .pdb-ib.spin svg { animation: pdb-spin .8s linear infinite; }
  @keyframes pdb-spin { to { transform: rotate(360deg); } }
  .pdb-meta { position: relative; z-index: 1; display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-top: 12px; font-size: .76rem; }
  .pdb-pill { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 999px; background: rgba(255,255,255,.14); color: #fff; }
  .pdb-links { display: flex; gap: 6px; flex-wrap: wrap; margin-left: auto; }
  .pdb-links a { padding: 4px 10px; border-radius: 999px; background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.22); color: #fff !important; font-weight: 600; }
  .pdb-links a:hover { background: rgba(255,255,255,.22); }

  /* grid */
  .pdb-grid { display: grid; grid-template-columns: repeat(12, minmax(0, 1fr)); gap: 10px; }
  .pdb-card { background: var(--card); border: 1px solid var(--line); border-radius: var(--r); padding: 14px 16px; min-width: 0; display: flex; flex-direction: column; }
  .pdb-card h3 { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin: 0 0 10px; font-size: .92rem; font-weight: 700; color: var(--ink); }
  .pdb-card h3 small { font-size: .74rem; font-weight: 500; color: var(--muted); }
  .s3 { grid-column: span 3; } .s4 { grid-column: span 4; } .s5 { grid-column: span 5; } .s6 { grid-column: span 6; } .s7 { grid-column: span 7; } .s8 { grid-column: span 8; } .s12 { grid-column: span 12; }
  @media (max-width: 1280px) { .s3, .s4, .s5 { grid-column: span 6; } .s7, .s8 { grid-column: span 12; } }
  @media (max-width: 800px) { .pdb-grid > * { grid-column: span 12 !important; } }

  /* KPIs */
  .pdb-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 10px; margin-bottom: 10px; }
  .pdb-kpi { position: relative; text-align: left; background: var(--card); border: 1px solid var(--line); border-radius: var(--r); padding: 14px 14px 12px; display: flex; flex-direction: column; gap: 4px; min-height: 132px;
             transition: box-shadow .15s, transform .15s, border-color .15s; }
  .pdb-kpi:hover { box-shadow: 0 12px 28px -16px rgba(17,24,39,.4); transform: translateY(-2px); border-color: #d5d8f6; }
  .pdb-kpi .lbl { display: flex; align-items: center; gap: 8px; font-size: .78rem; font-weight: 600; color: var(--ink-2); padding-right: 64px; min-width: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .pdb-kpi .ic { display: grid; place-items: center; width: 28px; height: 28px; border-radius: 8px; background: var(--accent-soft); color: var(--accent); }
  .pdb-kpi .val { font-size: 1.45rem; font-weight: 700; letter-spacing: -.02em; line-height: 1.2; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .pdb-kpi .sub { font-size: .74rem; color: var(--muted); }
  .pdb-kpi .chg { position: absolute; top: 12px; right: 12px; font-size: .7rem; font-weight: 700; padding: 2px 7px; border-radius: 999px; background: var(--soft); color: var(--ink-2); }
  .pdb-kpi .chg.up { background: var(--amber-soft); color: var(--amber); }
  .pdb-kpi .chg.dn { background: var(--good-soft); color: var(--good); }
  .pdb-kpi .spark { margin-top: auto; height: 30px; }

  /* attention */
  .pdb-att { display: flex; flex-direction: column; gap: 8px; }
  .pdb-att button { display: flex; align-items: center; gap: 10px; width: 100%; text-align: left; border: 1px solid var(--line); background: #fff; border-radius: 11px; padding: 9px 10px; transition: border-color .15s, background .15s; }
  .pdb-att button:hover { border-color: #c9cdf8; background: #fafaff; }
  .pdb-att .ic { display: grid; place-items: center; width: 32px; height: 32px; border-radius: 9px; flex: 0 0 auto; }
  .pdb-att .tx { flex: 1; min-width: 0; }
  .pdb-att .tx b { display: block; font-size: .82rem; font-weight: 600; color: var(--ink); line-height: 1.3; }
  .pdb-att .tx span { font-size: .72rem; color: var(--muted); }
  .pdb-att .am { font-size: .82rem; font-weight: 700; white-space: nowrap; }
  .t-amber .ic { background: var(--amber-soft); color: var(--amber); } .t-violet .ic { background: var(--violet-soft); color: var(--violet); }
  .t-red .ic { background: var(--bad-soft); color: var(--bad); } .t-sky .ic { background: var(--sky-soft); color: var(--sky); }
  .pdb-ok { display: flex; align-items: center; gap: 10px; padding: 14px; border-radius: 11px; background: var(--good-soft); color: var(--good); font-size: .84rem; font-weight: 600; }

  /* chart */
  .pdb-legend { display: flex; gap: 14px; font-size: .74rem; color: var(--ink-2); font-weight: 600; }
  .pdb-legend i { display: inline-block; width: 10px; height: 10px; border-radius: 3px; margin-right: 5px; vertical-align: -1px; }
  .pdb-chart { position: relative; width: 100%; height: 260px; }
  .pdb-chart svg { width: 100%; height: 100%; display: block; overflow: visible; }
  .pdb-chart .bar { cursor: pointer; transition: opacity .15s; }
  .pdb-chart .bar:hover { opacity: .8; }
  .pdb-tip { position: absolute; pointer-events: none; background: #111827; color: #fff; border-radius: 9px; padding: 7px 10px; font-size: .74rem; line-height: 1.45; white-space: nowrap; transform: translate(-50%, -110%); opacity: 0; transition: opacity .12s; z-index: 3; }
  .pdb-tip.show { opacity: 1; }

  /* suppliers */
  .pdb-sup { display: grid; grid-template-columns: 150px minmax(0, 1fr); gap: 14px; align-items: center; }
  @media (max-width: 520px) { .pdb-sup { grid-template-columns: 1fr; } }
  .pdb-donut { position: relative; width: 150px; height: 150px; margin: 0 auto; }
  .pdb-donut svg { width: 100%; height: 100%; transform: rotate(-90deg); }
  .pdb-donut circle.seg { cursor: pointer; transition: stroke-width .15s; }
  .pdb-donut circle.seg:hover { stroke-width: 22; }
  .pdb-donut .mid { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; pointer-events: none; }
  .pdb-donut .mid b { font-size: 1.05rem; } .pdb-donut .mid span { font-size: .68rem; color: var(--muted); }
  .pdb-list { display: flex; flex-direction: column; gap: 2px; }
  .pdb-row { display: grid; grid-template-columns: 10px minmax(0, 1fr) auto; gap: 8px; align-items: center; width: 100%; text-align: left; border: 0; background: none; padding: 6px 6px; border-radius: 8px; font-size: .8rem; }
  .pdb-row:hover { background: var(--soft); }
  .pdb-row .dot { width: 10px; height: 10px; border-radius: 3px; }
  .pdb-row .nm { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: var(--ink); font-weight: 600; }
  .pdb-row .nm small { display: block; font-weight: 500; color: var(--muted); font-size: .7rem; }
  .pdb-row .vv { text-align: right; font-weight: 700; white-space: nowrap; }
  .pdb-row .vv small { display: block; font-weight: 500; color: var(--muted); font-size: .7rem; }
  .pdb-note { margin-top: 8px; font-size: .74rem; color: var(--muted); }
  .pdb-note b { color: var(--ink-2); }

  /* aging */
  .pdb-stack { display: flex; height: 14px; border-radius: 999px; overflow: hidden; background: var(--soft); margin: 4px 0 12px; }
  .pdb-stack button { border: 0; height: 100%; padding: 0; transition: filter .15s; }
  .pdb-stack button:hover { filter: brightness(1.12); }
  .pdb-age { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
  .pdb-age button { text-align: left; border: 1px solid var(--line); background: #fff; border-radius: 11px; padding: 9px 11px; }
  .pdb-age button:hover { border-color: #c9cdf8; background: #fafaff; }
  .pdb-age span { display: flex; align-items: center; gap: 6px; font-size: .72rem; color: var(--muted); font-weight: 600; }
  .pdb-age span i { width: 8px; height: 8px; border-radius: 50%; }
  .pdb-age b { display: block; font-size: 1rem; margin-top: 2px; }
  .pdb-total { display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 2px; }
  .pdb-total b { font-size: 1.35rem; letter-spacing: -.02em; }
  .pdb-total button { border: 0; background: none; color: var(--accent); font-size: .76rem; font-weight: 700; padding: 0; }

  /* prices */
  .pdb-price { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 2px 10px; width: 100%; text-align: left; border: 0; background: none; padding: 8px 6px; border-radius: 8px; border-bottom: 1px dashed var(--line); }
  .pdb-price:last-child { border-bottom: 0; }
  .pdb-price:hover { background: var(--soft); }
  .pdb-price .nm { font-size: .8rem; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .pdb-price .tag { justify-self: end; font-size: .72rem; font-weight: 700; padding: 2px 8px; border-radius: 999px; }
  .pdb-price .tag.up { background: var(--bad-soft); color: var(--bad); } .pdb-price .tag.dn { background: var(--good-soft); color: var(--good); }
  .pdb-price .mt { grid-column: 1 / -1; font-size: .72rem; color: var(--muted); }

  /* items bars */
  .pdb-item { display: grid; grid-template-columns: minmax(0, 1.2fr) minmax(0, 1fr) auto; gap: 10px; align-items: center; width: 100%; text-align: left; border: 0; background: none; padding: 7px 6px; border-radius: 8px; }
  .pdb-item:hover { background: var(--soft); }
  .pdb-item .nm { font-size: .8rem; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .pdb-item .nm small { display: block; font-weight: 500; font-size: .7rem; color: var(--muted); }
  .pdb-item .tr { height: 8px; border-radius: 999px; background: var(--soft); overflow: hidden; }
  .pdb-item .tr i { display: block; height: 100%; border-radius: 999px; background: linear-gradient(90deg, #6d5dfc, #4f46e5); }
  .pdb-item .vv { font-size: .8rem; font-weight: 700; white-space: nowrap; }

  /* recent table */
  .pdb-tbl { width: 100%; border-collapse: collapse; font-size: .8rem; }
  .pdb-tbl th { text-align: left; font-size:var(--mz-th-size); letter-spacing: .05em; text-transform: uppercase; color:var(--mz-th-color); font-weight: 700; padding: 6px 8px; border-bottom: 1px solid var(--line); white-space: nowrap; }
  .pdb-tbl td { padding: 8px 8px; border-bottom: 1px solid #f1f2f6; white-space: nowrap; }
  .pdb-tbl tr.click { cursor: pointer; } .pdb-tbl tr.click:hover td { background: #fafaff; }
  .pdb-tbl .num { text-align: right; }
  .pdb-tbl td.wrap { white-space: normal; min-width: 140px; }
  .st { display: inline-block; font-size: .68rem; font-weight: 700; padding: 2px 8px; border-radius: 999px; }
  .st-Confirmed { background: var(--good-soft); color: var(--good); } .st-Draft { background: var(--amber-soft); color: var(--amber); } .st-Cancelled { background: var(--bad-soft); color: var(--bad); }

  .pdb-empty { padding: 26px 10px; text-align: center; color: var(--muted); font-size: .82rem; }
  .pdb-skel { background: linear-gradient(90deg, #f1f2f7 25%, #e7e9f2 37%, #f1f2f7 63%); background-size: 400% 100%; animation: pdb-sh 1.3s ease infinite; border-radius: 8px; }
  @keyframes pdb-sh { 0% { background-position: 100% 50%; } 100% { background-position: 0 50%; } }

  /* drawer */
  .pdb-ov { position: fixed; inset: 0; background: rgba(17,24,39,.4); opacity: 0; pointer-events: none; transition: opacity .2s; z-index: 2000; }
  .pdb-ov.open { opacity: 1; pointer-events: auto; }
  .pdb-dr { position: fixed; top: 0; right: 0; height: 100%; width: min(760px, 100%); background: #fff; z-index: 2001; transform: translateX(100%); transition: transform .25s ease; display: flex; flex-direction: column;
            box-shadow: -18px 0 50px -20px rgba(17,24,39,.4); color: var(--ink); font-variant-numeric: tabular-nums; }
  .pdb-dr.open { transform: translateX(0); }
  .pdb-dr * { box-sizing: border-box; }
  .pdb-dh { display: flex; align-items: flex-start; gap: 10px; padding: 16px 18px; border-bottom: 1px solid #e8eaf0; }
  .pdb-dh .tt { flex: 1; min-width: 0; }
  .pdb-dh h4 { margin: 0; font-size: 1.05rem; font-weight: 700; color: #111827 !important; }
  .pdb-dh p { margin: 2px 0 0; font-size: .78rem; color: #8a93a3; }
  .pdb-x, .pdb-back { border: 0; width: 34px; height: 34px; border-radius: 10px; background: #eef0ff; color: #4f46e5; display: grid; place-items: center; flex: 0 0 auto; cursor: pointer; }
  .pdb-back { display: none; } .pdb-back.show { display: grid; }
  .pdb-db { flex: 1; overflow: auto; padding: 14px 18px 24px; }
  .pdb-sum { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 8px; margin-bottom: 12px; }
  .pdb-sum > div, .pdb-sum > button { text-align: left; border: 1px solid #e8eaf0; border-radius: 11px; padding: 9px 11px; background: #fafbff; }
  .pdb-sum > button:hover { border-color: #c9cdf8; cursor: pointer; }
  .pdb-sum span { display: block; font-size: .7rem; color: #8a93a3; font-weight: 600; }
  .pdb-sum b { font-size: 1.02rem; }
  .pdb-chips { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 12px; }
  .pdb-chips button { border: 1px solid #e8eaf0; background: #fff; border-radius: 999px; padding: 4px 10px; font-size: .74rem; font-weight: 600; cursor: pointer; }
  .pdb-chips button:hover { border-color: #c9cdf8; color: #4f46e5; }
  .pdb-rate { height: 70px; margin-bottom: 12px; border: 1px solid #e8eaf0; border-radius: 11px; padding: 6px 8px; }
  .pdb-dt { display: flex; gap: 8px; align-items: center; margin-bottom: 8px; }
  .pdb-dt input { flex: 1; height: 36px; border: 1px solid #e3e7ef; border-radius: 10px; padding: 0 12px; font-size: .82rem; outline: none; }
  .pdb-dt input:focus { border-color: #4f46e5; box-shadow: var(--mz-focus-ring); }
  .pdb-dt button { height: 36px; border: 1px solid #e3e7ef; background: #fff; border-radius: 10px; padding: 0 12px; font-size: .78rem; font-weight: 600; color: #4b5563; cursor: pointer; white-space: nowrap; }
  .pdb-dt button:hover { border-color: #c9cdf8; color: #4f46e5; }
  .pdb-dr .pdb-tbl th { position: sticky; top: -14px; background: #fff; }
  .pdb-dr .pdb-tbl tfoot td { font-weight: 800; background: #f6f6ff; border-bottom: 0; }
  .pdb-open { color: #4f46e5; font-weight: 700; font-size: .72rem; }
  @media (max-width: 640px) { .pdb-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } .pdb-kpi .val { font-size: 1.15rem; } .pdb-kpi .lbl { padding-right: 0; } .pdb-kpi .chg { position: static; align-self: flex-start; } }
</style>

<div class="main-panel pdb-panel">
  <div class="content-wrapper">
    <div class="pdb" id="pdb">

      <div class="pdb-hero">
        <div class="pdb-hrow">
          <div>
            <h1>Purchase dashboard</h1>
            <p>Spend, suppliers, payables and what needs attention &middot; click any figure for the documents behind it</p>
          </div>
          <div class="pdb-tools">
            <div class="pdb-seg" id="pdbSeg">
              <button data-p="today">Today</button><button data-p="week">This week</button><button data-p="month" class="on">This month</button>
              <button data-p="last_month">Last month</button><button data-p="quarter">Quarter</button><button data-p="year">Year</button><button data-p="custom">Custom</button>
            </div>
            <div class="pdb-custom" id="pdbCustom">
              <input type="date" id="pdbFrom"><span style="color:#8a93a3">to</span><input type="date" id="pdbTo"><button id="pdbApply">Apply</button>
            </div>
            <button class="pdb-ib" id="pdbRefresh" title="Refresh (R)">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-2.6-6.4"/><path d="M21 3v6h-6"/></svg>
              Refresh
            </button>
          </div>
        </div>
        <div class="pdb-meta">
          <span class="pdb-pill" id="pdbPeriod">&nbsp;</span>
          <span class="pdb-pill" id="pdbUpd">Loading&hellip;</span>
          <div class="pdb-links" id="pdbLinks"></div>
        </div>
      </div>

      <div class="pdb-kpis" id="pdbKpis"></div>

      <div class="pdb-grid">
        <div class="pdb-card s8">
          <h3><span>Purchases vs returns <small>&middot; last 12 months &middot; click a month</small></span>
              <span class="pdb-legend"><span><i style="background:var(--pur)"></i>Purchases</span><span><i style="background:var(--ret)"></i>Returns</span></span></h3>
          <div class="pdb-chart" id="pdbTrend"><div class="pdb-tip" id="pdbTip"></div></div>
        </div>
        <div class="pdb-card s4">
          <h3><span>Needs attention</span><small id="pdbAttN"></small></h3>
          <div class="pdb-att" id="pdbAtt"></div>
        </div>

        <div class="pdb-card s4">
          <h3><span>Top suppliers <small>&middot; period spend</small></span></h3>
          <div id="pdbSup"></div>
        </div>
        <div class="pdb-card s4">
          <h3><span>Payables aging <small>&middot; today, by invoice date</small></span></h3>
          <div id="pdbAging"></div>
        </div>
        <div class="pdb-card s4">
          <h3><span>Price watch <small>&middot; last rate vs 6-month average</small></span></h3>
          <div id="pdbPrices"></div>
        </div>

        <div class="pdb-card s5">
          <h3><span>Top items purchased <small>&middot; value before VAT</small></span></h3>
          <div id="pdbItems"></div>
        </div>
        <div class="pdb-card s7">
          <h3><span>Latest purchase invoices</span><small>click a row to open it</small></h3>
          <div style="overflow-x:auto" id="pdbRecent"></div>
        </div>
      </div>

    </div>
  </div>
</div>

<div class="pdb-ov" id="pdbOv"></div>
<aside class="pdb-dr" id="pdbDr" aria-hidden="true" role="dialog">
  <div class="pdb-dh">
    <button class="pdb-back" id="pdbBack" title="Back"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg></button>
    <div class="tt"><h4 id="pdbDt">Details</h4><p id="pdbDs"></p></div>
    <button class="pdb-x" id="pdbX" title="Close (Esc)">&times;</button>
  </div>
  <div class="pdb-db" id="pdbDb"></div>
</aside>
@endsection

@section('script')
<script>
(function () {
  var CFG = @json($config);
  var DEC = CFG.decimals;
  var $ = function (id) { return document.getElementById(id); };
  var esc = function (v) { return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); };
  var nf = new Intl.NumberFormat(undefined, { minimumFractionDigits: DEC, maximumFractionDigits: DEC });
  var nq = new Intl.NumberFormat(undefined, { maximumFractionDigits: 3 });
  var money = function (v) { return nf.format(+v || 0); };
  var compact = function (v) {
    v = +v || 0; var a = Math.abs(v);
    if (a >= 1e6) return (v / 1e6).toFixed(a >= 1e7 ? 1 : 2) + 'M';
    if (a >= 1e4) return (v / 1e3).toFixed(a >= 1e5 ? 0 : 1) + 'K';
    return money(v);
  };
  var COLORS = ['#4f46e5', '#7c6cff', '#0e7fb8', '#12a07a', '#f08a4b', '#d6457a', '#b7791f', '#cbd0dd'];
  var AGE_COLORS = { '0-30': '#12a07a', '31-60': '#e5b23a', '61-90': '#f08a4b', '90+': '#d23c3c' };
  var ICONS = {
    purchases: '<path d="M6 2h9l5 5v15H6z"/><path d="M14 2v6h6M9 13h7M9 17h5"/>', returns: '<path d="M9 14L4 9l5-5"/><path d="M4 9h11a5 5 0 0 1 0 10h-3"/>',
    net: '<path d="M3 17l6-6 4 4 8-8"/><path d="M14 7h7v7"/>', vat: '<path d="M19 5L5 19"/><circle cx="7" cy="7" r="2.5"/><circle cx="17" cy="17" r="2.5"/>',
    payables: '<rect x="2" y="6" width="20" height="13" rx="2"/><path d="M2 10h20M6 15h4"/>', grn: '<path d="M1 7h13v10H1zM14 10h4l3 3v4h-7z"/><circle cx="5" cy="18" r="2"/><circle cx="17" cy="18" r="2"/>',
    doc: '<path d="M6 2h9l5 5v15H6z"/><path d="M14 2v6h6"/>', truck: '<path d="M1 7h13v10H1zM14 10h4l3 3v4h-7z"/><circle cx="5" cy="18" r="2"/><circle cx="17" cy="18" r="2"/>',
    'return': '<path d="M9 14L4 9l5-5"/><path d="M4 9h11a5 5 0 0 1 0 10h-3"/>', clock: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    wallet: '<path d="M3 7h16a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M3 7l12-4v4M16 14h2"/>'
  };
  var icon = function (k, s) { return '<svg width="' + (s || 16) + '" height="' + (s || 16) + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' + (ICONS[k] || ICONS.doc) + '</svg>'; };

  var state = { period: 'month', from: null, to: null };
  try { var saved = JSON.parse(localStorage.getItem('pdb-period') || 'null'); if (saved && saved.period) { state = saved; } } catch (e) {}

  function qs(extra) {
    var o = { period: state.period };
    if (state.period === 'custom') { o.from = state.from; o.to = state.to; }
    for (var k in (extra || {})) { if (extra[k] !== undefined && extra[k] !== null) { o[k] = extra[k]; } }
    return Object.keys(o).map(function (k) { return encodeURIComponent(k) + '=' + encodeURIComponent(o[k]); }).join('&');
  }
  function getJSON(url) {
    return fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
      .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { if (!r.ok || j.error) { throw new Error(j.error || ('Request failed (' + r.status + ')')); } return j; }); });
  }

  // ---------------- load ----------------
  function skeleton() {
    $('pdbKpis').innerHTML = new Array(7).join('<div class="pdb-kpi"><div class="pdb-skel" style="height:14px;width:60%"></div><div class="pdb-skel" style="height:26px;width:80%;margin-top:8px"></div><div class="pdb-skel" style="height:30px;margin-top:auto"></div></div>');
    ['pdbAtt', 'pdbSup', 'pdbAging', 'pdbPrices', 'pdbItems', 'pdbRecent'].forEach(function (id) { $(id).innerHTML = '<div class="pdb-skel" style="height:150px"></div>'; });
  }
  function load(fresh) {
    $('pdbRefresh').classList.add('spin');
    getJSON(CFG.dataUrl + '?' + qs(fresh ? { fresh: 1 } : {})).then(function (j) {
      var d = j.data, p = j.period; last = d;
      $('pdbPeriod').textContent = p.label + ' · ' + p.from_label + (p.from !== p.to ? ' – ' + p.to_label : '') + (p.vs ? ' · compared with ' + p.vs : '');
      $('pdbUpd').textContent = 'Updated ' + j.generated_at;
      renderKpis(d.kpis); renderAttention(d.attention); renderTrend(d.trend); renderSuppliers(d.suppliers);
      renderAging(d.aging, d.kpis); renderPrices(d.prices); renderItems(d.items); renderRecent(d.recent);
    }).catch(function (e) {
      $('pdbKpis').innerHTML = '<div class="pdb-card s12 pdb-empty">' + esc(e.message) + '</div>';
    }).finally(function () { $('pdbRefresh').classList.remove('spin'); });
  }

  // ---------------- widgets ----------------
  function spark(vals, color) {
    if (!vals || vals.length < 2) { return ''; }
    var max = Math.max.apply(null, vals) || 1, w = 200, h = 30, n = vals.length;
    var pts = vals.map(function (v, i) { return (i / (n - 1) * w).toFixed(1) + ',' + (h - 2 - v / max * (h - 4)).toFixed(1); });
    return '<svg class="spark" viewBox="0 0 ' + w + ' ' + h + '" preserveAspectRatio="none"><polyline points="0,' + h + ' ' + pts.join(' ') + ' ' + w + ',' + h + '" fill="' + color + '" fill-opacity=".1" stroke="none"/>'
      + '<polyline points="' + pts.join(' ') + '" fill="none" stroke="' + color + '" stroke-width="2" vector-effect="non-scaling-stroke" stroke-linejoin="round"/></svg>';
  }
  function renderKpis(k) {
    $('pdbKpis').innerHTML = k.map(function (t, i) {
      var chg = '';
      if (t.change !== null && t.change !== undefined) {
        chg = '<span class="chg ' + (t.change > 0 ? 'up' : (t.change < 0 ? 'dn' : '')) + '" title="vs comparison period">' + (t.change > 0 ? '▲ ' : (t.change < 0 ? '▼ ' : '')) + Math.abs(t.change) + '%</span>';
      }
      return '<button class="pdb-kpi" data-drill=\'' + esc(JSON.stringify(t.drill)) + '\' title="' + esc(t.label + ': ' + money(t.value)) + '">' + chg
        + '<span class="lbl"><span class="ic">' + icon(t.key, 15) + '</span>' + esc(t.label) + '</span>'
        + '<span class="val">' + money(t.value) + '</span><span class="sub">' + esc(t.sub) + '</span>'
        + (t.spark ? spark(t.spark, '#4f46e5') : '') + '</button>';
    }).join('');
  }
  function renderAttention(a) {
    $('pdbAttN').textContent = a.length ? a.length + (a.length === 1 ? ' item' : ' items') : '';
    if (!a.length) { $('pdbAtt').innerHTML = '<div class="pdb-ok">' + icon('doc', 18) + ' All clear &mdash; nothing waiting.</div>'; return; }
    $('pdbAtt').innerHTML = a.map(function (x) {
      return '<button class="t-' + esc(x.tone) + '" data-drill=\'' + esc(JSON.stringify(x.drill)) + '\'><span class="ic">' + icon(x.icon, 16) + '</span>'
        + '<span class="tx"><b>' + esc(x.title) + '</b><span>' + esc(x.meta || '') + '</span></span><span class="am">' + compact(x.value) + '</span></button>';
    }).join('');
  }
  function renderTrend(t) {
    var box = $('pdbTrend'), tip = $('pdbTip');
    var W = box.clientWidth || 700, H = 260, L = 54, R = 8, T = 10, B = 28;
    var max = Math.max.apply(null, t.map(function (m) { return Math.max(m.purchases, m.returns); }).concat([1]));
    var step = Math.pow(10, Math.floor(Math.log10(max))), nice = Math.ceil(max / step) * step; if (nice / step > 6) { step *= 2; }
    var cw = (W - L - R) / t.length, bw = Math.max(6, Math.min(26, cw * .38)), y = function (v) { return T + (H - T - B) * (1 - v / nice); };
    var s = '<svg viewBox="0 0 ' + W + ' ' + H + '">';
    for (var g = 0; g <= nice + 1e-9; g += step) {
      s += '<line x1="' + L + '" x2="' + (W - R) + '" y1="' + y(g) + '" y2="' + y(g) + '" stroke="#eef0f5"/><text x="' + (L - 8) + '" y="' + (y(g) + 4) + '" text-anchor="end" font-size="10.5" fill="#8a93a3">' + compact(g) + '</text>';
    }
    t.forEach(function (m, i) {
      var cx = L + cw * i + cw / 2;
      s += '<rect class="bar" data-i="' + i + '" data-kind="purchases" x="' + (cx - bw - 1) + '" y="' + y(m.purchases) + '" width="' + bw + '" height="' + Math.max(0, H - B - y(m.purchases)) + '" rx="4" fill="#4f46e5"/>';
      s += '<rect class="bar" data-i="' + i + '" data-kind="returns" x="' + (cx + 1) + '" y="' + y(m.returns) + '" width="' + bw + '" height="' + Math.max(0, H - B - y(m.returns)) + '" rx="4" fill="#f08a4b"/>';
      if (cw >= 34 || i % 2 === 0) {
        s += '<text x="' + cx + '" y="' + (H - 9) + '" text-anchor="middle" font-size="10.5" fill="#8a93a3">' + esc(m.label) + ((i === 0 || m.label === 'Jan') && cw >= 34 ? " ’" + String(m.year).slice(2) : '') + '</text>';
      }
    });
    box.innerHTML = s + '</svg>'; box.appendChild(tip);
    box.querySelectorAll('.bar').forEach(function (b) {
      var m = t[+b.getAttribute('data-i')];
      b.addEventListener('mousemove', function (e) {
        var r = box.getBoundingClientRect();
        tip.innerHTML = '<b>' + esc(m.label + ' ' + m.year) + '</b><br>Purchases ' + money(m.purchases) + ' (' + m.count + ')<br>Returns ' + money(m.returns) + '<br>Net ' + money(m.purchases - m.returns);
        tip.style.left = (e.clientX - r.left) + 'px'; tip.style.top = (e.clientY - r.top) + 'px'; tip.classList.add('show');
      });
      b.addEventListener('mouseleave', function () { tip.classList.remove('show'); });
      b.addEventListener('click', function () { openDrill({ type: b.getAttribute('data-kind'), month: m.key }); });
    });
  }
  function renderSuppliers(s) {
    if (!s.top.length) { $('pdbSup').innerHTML = '<div class="pdb-empty">No confirmed purchases in this period.</div>'; return; }
    var parts = s.top.map(function (x, i) { return { v: x.value, c: COLORS[i % 7], drill: { type: 'supplier', id: x.id }, t: x.name }; });
    if (s.others) { parts.push({ v: s.others.value, c: COLORS[7], drill: { type: 'purchases' }, t: s.others.count + ' other suppliers' }); }
    var R0 = 54, C = 2 * Math.PI * R0, off = 0, svg = '<svg viewBox="0 0 150 150"><circle cx="75" cy="75" r="' + R0 + '" fill="none" stroke="#f1f2f7" stroke-width="18"/>';
    parts.forEach(function (p) {
      var len = s.total > 0 ? p.v / s.total * C : 0;
      svg += '<circle class="seg" cx="75" cy="75" r="' + R0 + '" fill="none" stroke="' + p.c + '" stroke-width="18" stroke-dasharray="' + Math.max(0, len - 1.5) + ' ' + C + '" stroke-dashoffset="' + (-off) + '" data-drill=\'' + esc(JSON.stringify(p.drill)) + '\'><title>' + esc(p.t + ': ' + money(p.v)) + '</title></circle>';
      off += len;
    });
    svg += '</svg>';
    var list = s.top.map(function (x, i) {
      return '<button class="pdb-row" data-drill=\'' + esc(JSON.stringify({ type: 'supplier', id: x.id })) + '\'><span class="dot" style="background:' + COLORS[i % 7] + '"></span>'
        + '<span class="nm">' + esc(x.name) + '<small>' + x.count + ' inv &middot; last ' + esc(x.last) + '</small></span><span class="vv">' + compact(x.value) + '<small>' + x.share + '%</small></span></button>';
    }).join('');
    $('pdbSup').innerHTML = '<div class="pdb-sup"><div class="pdb-donut">' + svg + '<div class="mid"><b>' + compact(s.total) + '</b><span>' + s.count + ' suppliers</span></div></div><div class="pdb-list">' + list + '</div></div>'
      + '<div class="pdb-note">Top 3 suppliers take <b>' + s.top3_share + '%</b> of spend' + (s.top3_share >= 70 ? ' &mdash; high dependence on few suppliers.' : '.') + '</div>';
  }
  function renderAging(a, kpis) {
    var total = a.reduce(function (t, x) { return t + x.value; }, 0);
    var pay = kpis.filter(function (k) { return k.key === 'payables'; })[0];
    if (total < 0.005) { $('pdbAging').innerHTML = '<div class="pdb-empty">No open supplier balances.</div>'; return; }
    $('pdbAging').innerHTML = '<div class="pdb-total"><b>' + money(total) + '</b><button data-drill=\'' + esc(JSON.stringify({ type: 'payables' })) + '\'>By supplier &rarr;</button></div>'
      + '<div class="pdb-note" style="margin:0">Open invoice balances' + (pay && Math.abs(pay.value - total) >= 0.005 ? ' &middot; net payable after advances <b>' + money(pay.value) + '</b>' : '') + '</div>'
      + '<div class="pdb-stack">' + a.map(function (x) {
          return x.value > 0 ? '<button style="width:' + (x.value / total * 100) + '%;background:' + AGE_COLORS[x.key] + '" title="' + esc(x.label + ': ' + money(x.value)) + '" data-drill=\'' + esc(JSON.stringify({ type: 'aging', bucket: x.key })) + '\'></button>' : '';
        }).join('') + '</div>'
      + '<div class="pdb-age">' + a.map(function (x) {
          return '<button data-drill=\'' + esc(JSON.stringify({ type: 'aging', bucket: x.key })) + '\'><span><i style="background:' + AGE_COLORS[x.key] + '"></i>' + esc(x.label) + '</span><b>' + compact(x.value) + '</b><span>' + (total > 0 ? Math.round(x.value / total * 100) : 0) + '% of open</span></button>';
        }).join('') + '</div>';
  }
  function renderPrices(p) {
    if (!p.length) { $('pdbPrices').innerHTML = '<div class="pdb-empty">No price changes of 3% or more against the previous 6 months.</div>'; return; }
    $('pdbPrices').innerHTML = p.map(function (x) {
      var up = x.pct > 0;
      return '<button class="pdb-price" data-drill=\'' + esc(JSON.stringify({ type: 'item', id: x.id })) + '\'><span class="nm">' + esc(x.name) + '</span>'
        + '<span class="tag ' + (up ? 'up' : 'dn') + '">' + (up ? '▲ ' : '▼ ') + Math.abs(x.pct) + '%</span>'
        + '<span class="mt">' + money(x.rate) + ' on ' + esc(x.date) + (x.supplier ? ' from ' + esc(x.supplier) : '') + ' &middot; avg ' + money(x.avg) + '</span></button>';
    }).join('');
  }
  function renderItems(it) {
    if (!it.length) { $('pdbItems').innerHTML = '<div class="pdb-empty">No items purchased in this period.</div>'; return; }
    $('pdbItems').innerHTML = it.map(function (x) {
      return '<button class="pdb-item" data-drill=\'' + esc(JSON.stringify({ type: 'item', id: x.id })) + '\'><span class="nm">' + esc(x.name) + '<small>Qty ' + nq.format(x.qty) + ' &middot; ' + x.suppliers + (x.suppliers === 1 ? ' supplier' : ' suppliers') + '</small></span>'
        + '<span class="tr"><i style="width:' + x.pct + '%"></i></span><span class="vv">' + compact(x.value) + '</span></button>';
    }).join('');
  }
  function renderRecent(r) {
    if (!r.length) { $('pdbRecent').innerHTML = '<div class="pdb-empty">No purchase invoices yet.</div>'; return; }
    $('pdbRecent').innerHTML = '<table class="pdb-tbl"><thead><tr><th>Date</th><th>Invoice</th><th>Supplier</th><th>Supplier ref</th><th>Status</th><th class="num">Amount</th></tr></thead><tbody>'
      + r.map(function (x) {
          return '<tr class="' + (x.url ? 'click' : '') + '" data-url="' + esc(x.url || '') + '"><td>' + esc(x.date) + '</td><td><b>' + esc(x.no) + '</b></td><td class="wrap">' + esc(x.supplier || '') + '</td><td>' + esc(x.ref || '') + '</td>'
            + '<td><span class="st st-' + esc(x.status) + '">' + esc(x.status) + '</span></td><td class="num"><b>' + money(x.value) + '</b></td></tr>';
        }).join('') + '</tbody></table>';
  }

  // ---------------- drill drawer ----------------
  var stack = [], current = null;
  function openDrill(d, mode) {   // mode: 'push' (from inside the drawer), 'back', or undefined (fresh)
    if (mode === 'push' && current) { stack.push(current); } else if (!mode) { stack = []; }
    current = d;
    $('pdbBack').classList.toggle('show', stack.length > 0);
    $('pdbDt').textContent = 'Loading…'; $('pdbDs').textContent = '';
    $('pdbDb').innerHTML = '<div class="pdb-skel" style="height:220px"></div>';
    $('pdbDr').classList.add('open'); $('pdbOv').classList.add('open'); $('pdbDr').setAttribute('aria-hidden', 'false');
    var extra = {}; for (var k in d) { if (k !== 'type') { extra[k] = d[k]; } }
    getJSON(CFG.drillUrl + '/' + encodeURIComponent(d.type) + '?' + qs(extra)).then(renderDrill).catch(function (e) {
      $('pdbDt').textContent = 'Could not load'; $('pdbDb').innerHTML = '<div class="pdb-empty">' + esc(e.message) + '</div>';
    });
  }
  function fmtCell(c, v) {
    if (c.kind === 'num') { return money(v); }
    if (c.kind === 'qty') { return nq.format(+v || 0); }
    if (c.kind === 'pill') { return v ? '<span class="st st-' + esc(v) + '">' + esc(v) + '</span>' : ''; }
    return esc(v == null ? '' : v);
  }
  function rateChart(rates) {
    if (!rates || rates.length < 2) { return ''; }
    var vals = rates.map(function (r) { return +r.r; }), mn = Math.min.apply(null, vals), mx = Math.max.apply(null, vals), w = 600, h = 56, n = vals.length;
    var span = (mx - mn) || 1;
    var pts = vals.map(function (v, i) { return (i / (n - 1) * w).toFixed(1) + ',' + (h - 4 - (v - mn) / span * (h - 8)).toFixed(1); });
    return '<div class="pdb-rate" title="Rate history: ' + esc(money(mn) + ' – ' + money(mx)) + '"><svg viewBox="0 0 ' + w + ' ' + h + '" preserveAspectRatio="none" style="width:100%;height:100%">'
      + '<polyline points="' + pts.join(' ') + '" fill="none" stroke="#4f46e5" stroke-width="2" vector-effect="non-scaling-stroke"/></svg></div>';
  }
  function renderDrill(j) {
    $('pdbDt').textContent = j.title || 'Details'; $('pdbDs').textContent = j.subtitle || '';
    var h = '';
    if (j.summary) {
      h += '<div class="pdb-sum">' + j.summary.map(function (s) {
        var val = s.kind === 'num' ? money(s.value) : (s.kind === 'qty' ? nq.format(s.value) : esc(s.value));
        return s.drill ? '<button data-drill2=\'' + esc(JSON.stringify(s.drill)) + '\'><span>' + esc(s.label) + ' &rarr;</span><b>' + val + '</b></button>' : '<div><span>' + esc(s.label) + '</span><b>' + val + '</b></div>';
      }).join('') + '</div>';
    }
    if (j.chips && j.chips.length) {
      h += '<div class="pdb-chips">' + j.chips.map(function (c) { return '<button data-drill2=\'' + esc(JSON.stringify(c.drill)) + '\'>' + esc(c.label) + ' &middot; ' + compact(c.value) + '</button>'; }).join('') + '</div>';
    }
    h += rateChart(j.rates);
    h += '<div class="pdb-dt"><input type="search" id="pdbQ" placeholder="Filter these ' + (j.rows || []).length + ' rows…"><button id="pdbCsv">Export CSV</button></div>';
    var cols = j.columns || [];
    h += '<div style="overflow-x:auto"><table class="pdb-tbl"><thead><tr>' + cols.map(function (c) { return '<th class="' + (c.kind === 'num' || c.kind === 'qty' || c.kind === 'int' ? 'num' : '') + '">' + esc(c.label) + '</th>'; }).join('') + '<th></th></tr></thead><tbody id="pdbRows">';
    h += (j.rows || []).map(function (r, i) {
      var act = r.url ? '<span class="pdb-open">Open &rarr;</span>' : (r.drill ? '<span class="pdb-open">Details &rarr;</span>' : '');
      return '<tr class="' + (r.url || r.drill ? 'click' : '') + '" data-i="' + i + '">' + cols.map(function (c) {
        return '<td class="' + (c.kind === 'num' || c.kind === 'qty' || c.kind === 'int' ? 'num' : (c.key === 'supplier' ? 'wrap' : '')) + '">' + fmtCell(c, r[c.key]) + '</td>';
      }).join('') + '<td>' + act + '</td></tr>';
    }).join('');
    h += '</tbody>';
    if (j.rows && j.rows.length && j.total !== undefined) {
      h += '<tfoot><tr><td colspan="' + (cols.length - 1) + '">Total &middot; ' + j.rows.length + (j.rows.length === 1 ? ' row' : ' rows') + '</td><td class="num">' + money(j.total) + '</td><td></td></tr></tfoot>';
    }
    h += '</table></div>';
    if (!(j.rows || []).length) { h += '<div class="pdb-empty">Nothing to show.</div>'; }
    $('pdbDb').innerHTML = h;

    $('pdbRows').querySelectorAll('tr.click').forEach(function (tr) {
      tr.addEventListener('click', function () {
        var r = j.rows[+tr.getAttribute('data-i')];
        if (r.url) { window.open(r.url, '_blank', 'noopener'); } else if (r.drill) { openDrill(r.drill, 'push'); }
      });
    });
    $('pdbDb').querySelectorAll('[data-drill2]').forEach(function (b) { b.addEventListener('click', function () { openDrill(JSON.parse(b.getAttribute('data-drill2')), 'push'); }); });
    $('pdbQ').addEventListener('input', function () {
      var q = this.value.trim().toLowerCase();
      $('pdbRows').querySelectorAll('tr').forEach(function (tr) { tr.style.display = !q || tr.textContent.toLowerCase().indexOf(q) !== -1 ? '' : 'none'; });
    });
    $('pdbCsv').addEventListener('click', function () {
      var lines = [cols.map(function (c) { return c.label; })].concat((j.rows || []).map(function (r) { return cols.map(function (c) { return r[c.key] == null ? '' : r[c.key]; }); }));
      var csv = lines.map(function (l) { return l.map(function (v) { v = String(v); return /[",\n]/.test(v) ? '"' + v.replace(/"/g, '""') + '"' : v; }).join(','); }).join('\n');
      var a = document.createElement('a'); a.href = URL.createObjectURL(new Blob(['﻿' + csv], { type: 'text/csv' }));
      a.download = (j.title || 'purchases').replace(/[^\w]+/g, '-').toLowerCase() + '.csv'; document.body.appendChild(a); a.click(); a.remove();
    });
  }
  function closeDrill() { $('pdbDr').classList.remove('open'); $('pdbOv').classList.remove('open'); $('pdbDr').setAttribute('aria-hidden', 'true'); stack = []; current = null; }

  // ---------------- events ----------------
  document.addEventListener('click', function (e) {
    var el = e.target.closest('[data-drill]');
    if (el && $('pdb').contains(el)) { openDrill(JSON.parse(el.getAttribute('data-drill'))); return; }
    var row = e.target.closest('#pdbRecent tr.click');
    if (row && row.getAttribute('data-url')) { window.open(row.getAttribute('data-url'), '_blank', 'noopener'); }
  });
  $('pdbX').addEventListener('click', closeDrill);
  $('pdbOv').addEventListener('click', closeDrill);
  $('pdbBack').addEventListener('click', function () { if (stack.length) { openDrill(stack.pop(), 'back'); } });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') { closeDrill(); }
    if ((e.key === 'r' || e.key === 'R') && !/input|textarea|select/i.test(e.target.tagName) && !e.ctrlKey && !e.metaKey) { load(true); }
  });
  function setPeriod(p) {
    state.period = p;
    document.querySelectorAll('#pdbSeg button').forEach(function (b) { b.classList.toggle('on', b.getAttribute('data-p') === p); });
    $('pdbCustom').classList.toggle('show', p === 'custom');
    try { localStorage.setItem('pdb-period', JSON.stringify(state)); } catch (e) {}
  }
  document.querySelectorAll('#pdbSeg button').forEach(function (b) {
    b.addEventListener('click', function () {
      var p = b.getAttribute('data-p'); setPeriod(p);
      if (p === 'custom') { $('pdbFrom').value = state.from || CFG.today.slice(0, 8) + '01'; $('pdbTo').value = state.to || CFG.today; return; }
      skeleton(); load();
    });
  });
  $('pdbApply').addEventListener('click', function () {
    if (!$('pdbFrom').value || !$('pdbTo').value) { return; }
    state.from = $('pdbFrom').value; state.to = $('pdbTo').value; setPeriod('custom'); skeleton(); load();
  });
  $('pdbRefresh').addEventListener('click', function () { load(true); });
  $('pdbLinks').innerHTML = (CFG.links || []).map(function (l) { return '<a href="' + esc(l.url) + '">' + esc(l.label) + '</a>'; }).join('');
  var last = null, rt;
  window.addEventListener('resize', function () { clearTimeout(rt); rt = setTimeout(function () { if (last) { renderTrend(last.trend); } }, 200); });

  setPeriod(state.period);
  if (state.period === 'custom') { $('pdbFrom').value = state.from; $('pdbTo').value = state.to; }
  skeleton(); load();
  setInterval(function () { if (!document.hidden) { load(); } }, 300000);
})();
</script>
@endsection
