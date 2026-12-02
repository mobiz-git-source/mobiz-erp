@extends('layouts.layout')
@section('content')
<style>
  .mzd-root {
    --ink: #0f172a; --ink-2: #475569; --muted:var(--mz-muted); --line: #eceef4; --soft: #f4f5fa; --card: #fff;
    --shadow: 0 1px 2px rgba(16,24,40,.04), 0 4px 14px -6px rgba(16,24,40,.08);
    --shadow-hover: 0 2px 4px rgba(16,24,40,.05), 0 14px 30px -12px rgba(79,70,229,.28);
    --accent:var(--mz-accent); --accent-2: #6d5dfc; --accent-soft: #eef0ff;
    --s1: #2a78d6; --s2: #eb6834; --prev: #a3aab8;
    --good: #12805c; --good-soft: #e6f6ef; --bad: #c2362f; --bad-soft: #fdecec;
    --warn: #b7791f; --warn-soft: #fff6e0; --serious: #d0561b; --serious-soft: #fff0e6; --info: #2563eb; --info-soft: #eaf1ff;
    --r: 16px;
    color: var(--ink); font-variant-numeric: tabular-nums;
  }
  /* thin, even gap on every screen; the panel takes whatever width the sidebar leaves */
  .main-panel.mzd-panel { flex: 1 1 auto; width: auto !important; min-width: 0; }
  .content-wrapper.mzd-root { background: #f7f8fc !important; padding: 10px 10px 24px !important; }
  .mzd { width: 100%; }   /* full width beside the sidebar on any screen (was max 1680px, centred) */
  .mzd-root .mzd-hello h1 { color: var(--ink) !important; }
  @media (max-width: 767px) { .content-wrapper.mzd-root { padding: 8px 8px 20px !important; } }
  .mzd-root *, .mzd-root *::before, .mzd-root *::after { box-sizing: border-box; }
  :where(.mzd-root) button { font: inherit; color: inherit; cursor: pointer; }
  :where(.mzd-root) a { text-decoration: none; color: inherit; }
  :where(.mzd-root) a:hover { text-decoration: none; color: inherit; }
  .mzd-root svg { flex-shrink: 0; }

  /* ---------- header ---------- */
  .mzd-head { display: flex; flex-wrap: wrap; gap: 14px 20px; align-items: center; justify-content: space-between; margin-bottom: 10px;
    padding: 18px 20px; border-radius: 18px; border: 1px solid #e9e7fb;
    background: radial-gradient(120% 140% at 0% 0%, #ffffff 0%, #f6f4ff 55%, #eef3ff 100%); box-shadow: var(--shadow); }
  .mzd-hello h1 { font-size: 1.45rem; font-weight: 700; margin: 0; letter-spacing: -.015em; color: var(--ink); }
  .mzd-hello p { margin: 3px 0 0; color: var(--muted); font-size: .86rem; }
  .mzd-tools { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
  .mzd-seg { display: inline-flex; background: rgba(255,255,255,.85); border: 1px solid var(--line); border-radius: 12px; padding: 3px; gap: 2px; backdrop-filter: blur(6px); }
  .mzd-seg button { border: 0; background: transparent; padding: 6px 12px; border-radius: 9px; font-size: .8rem; font-weight: 600; color: var(--ink-2); white-space: nowrap; }
  .mzd-seg button:hover { background: var(--soft); }
  .mzd-seg button.z-on { background: linear-gradient(135deg, #4f46e5, #6d5dfc); color: #fff; box-shadow: 0 4px 10px -4px rgba(79,70,229,.6); }
  .mzd-custom { display: none; align-items: center; gap: 6px; background: #fff; border: 1px solid var(--line); border-radius: 10px; padding: 3px 6px; }
  .mzd-custom.z-show { display: inline-flex; }
  .mzd-custom input { border: 0; font-size: .8rem; padding: 4px; background: transparent; color: var(--ink); }
  .mzd-custom button { border: 0; background: var(--accent); color: #fff; border-radius: 7px; font-size: .78rem; font-weight: 600; padding: 5px 10px; }
  .mzd-ib { display: inline-flex; align-items: center; gap: 6px; height: 38px; padding: 0 12px; border: 1px solid var(--line); background: rgba(255,255,255,.85); border-radius: 12px; font-size: .8rem; font-weight: 600; color: var(--ink-2); }
  .mzd-ib:hover { border-color: #c9cdf8; color: var(--accent); }
  .mzd-ib kbd { font: 600 .68rem/1 inherit; background: var(--soft); border: 1px solid var(--line); border-radius: 5px; padding: 3px 5px; color: var(--muted); box-shadow: none; }
  .mzd-ib.z-spin svg { animation: mzd-spin .8s linear infinite; }
  .mzd-upd { font-size: .74rem; color: var(--muted); white-space: nowrap; }
  @keyframes mzd-spin { to { transform: rotate(360deg); } }

  /* ---------- quick actions ---------- */
  .mzd-actions { display: flex; gap: 8px; overflow-x: auto; padding-bottom: 4px; margin-bottom: 18px; scrollbar-width: thin; }
  .mzd-act { display: inline-flex; align-items: center; gap: 8px; padding: 8px 14px 8px 8px; border-radius: 999px; background: #fff; border: 1px solid var(--line); font-size: .82rem; font-weight: 600; color: var(--ink); white-space: nowrap; transition: transform .12s, box-shadow .12s, border-color .12s; }
  .mzd-act:hover { transform: translateY(-1px); box-shadow: 0 6px 16px -8px rgba(79,70,229,.45); border-color: #c9cdf8; color: var(--accent); }
  .mzd-act i { display: grid; place-items: center; width: 26px; height: 26px; border-radius: 50%; background: var(--accent-soft); color: var(--accent); font-style: normal; }
  .mzd-act .z-plus { margin-left: -2px; color: var(--muted); font-weight: 700; }

  /* ---------- KPI tiles ---------- */
  .mzd-kpis { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 10px; }
  .mzd-kpis > * { flex: 1 1 240px; min-width: 0; }   /* basis is set per row by layoutKpis() so every row is full */
  .mzd-kpi { position: relative; background: var(--card); border: 1px solid var(--line); border-radius: var(--r); padding: 16px 18px 14px; display: flex; flex-direction: column; gap: 5px; min-height: 132px; transition: box-shadow .18s, transform .18s; overflow: hidden; box-shadow: var(--shadow); isolation: isolate; }
  .mzd-kpi::before { content: ""; position: absolute; inset: 0; z-index: -1; opacity: .55; background: radial-gradient(90% 80% at 100% 0%, var(--tint, #eef0ff) 0%, transparent 60%); }
  a.mzd-kpi:hover { box-shadow: var(--shadow-hover); transform: translateY(-2px); }
  .mzd-kpi .z-top { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
  .mzd-kpi .z-lbl { display: flex; align-items: center; gap: 9px; font-size: .8rem; font-weight: 600; color: var(--ink-2); }
  .mzd-kpi .z-chip { display: grid; place-items: center; width: 32px; height: 32px; border-radius: 9px; }
  .mzd-kpi .z-val { font-size: 1.6rem; font-weight: 700; letter-spacing: -.02em; line-height: 1.15; color: var(--ink); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .mzd-kpi .z-sub { font-size: .76rem; color: var(--muted); }
  .mzd-kpi .z-spark { margin-top: auto; height: 34px; }
  .mzd-kpi .z-spark svg { width: 100%; height: 34px; display: block; }
  .mzd-kpi .z-pulse { display: flex; gap: 12px; flex-wrap: wrap; border-top: 1px dashed var(--line); padding-top: 8px; margin-top: 2px; }
  .mzd-kpi .z-pulse div { font-size: .7rem; color: var(--muted); }
  .mzd-kpi .z-pulse b { display: block; font-size: .8rem; color: var(--ink); font-weight: 650; }
  .mzd-kpi .z-meter { margin-top: auto; }
  .mzd-kpi .z-meter .z-bar { height: 7px; background: var(--soft); border-radius: 99px; overflow: hidden; }
  .mzd-kpi .z-meter .z-bar span { display: block; height: 100%; border-radius: 99px; background: linear-gradient(90deg, #f59e0b, #dc2626); }
  .mzd-kpi .z-meter .z-cap { display: flex; justify-content: space-between; font-size: .72rem; color: var(--ink-2); margin-top: 5px; }
  .mzd-kpi .z-mini { margin-top: auto; display: flex; flex-direction: column; gap: 3px; }
  .mzd-kpi .z-mini a, .mzd-kpi .z-mini div { display: flex; justify-content: space-between; gap: 8px; font-size: .74rem; color: var(--ink-2); padding: 1px 0; }
  .mzd-kpi .z-mini a:hover { color: var(--accent); }
  .mzd-kpi .z-mini span:first-child { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .mzd-kpi.z-hero { background: linear-gradient(135deg, #4f46e5 0%, #6d5dfc 55%, #8b7bff 100%); border-color: transparent; color: #fff; }
  .mzd-kpi.z-hero .z-lbl, .mzd-kpi.z-hero .z-sub, .mzd-kpi.z-hero .z-val, .mzd-kpi.z-hero .z-pulse b { color: #fff; }
  .mzd-kpi.z-hero .z-sub, .mzd-kpi.z-hero .z-pulse div { color: rgba(255,255,255,.78); }
  .mzd-kpi.z-hero .z-chip { background: rgba(255,255,255,.18) !important; color: #fff !important; }
  .mzd-kpi.z-hero .z-pulse { border-top-color: rgba(255,255,255,.28); }
  .mzd-kpi.z-hero .z-delta { background: rgba(255,255,255,.18); color: #fff; }
  .mzd-kpi.z-hero::after { content: ""; position: absolute; right: -40px; top: -40px; width: 150px; height: 150px; border-radius: 50%; background: rgba(255,255,255,.08); pointer-events: none; }
  .mzd-delta, .mzd-kpi .z-delta { display: inline-flex; align-items: center; gap: 3px; font-size: .72rem; font-weight: 700; padding: 3px 7px; border-radius: 99px; white-space: nowrap; }
  .mzd-root .z-up { background: var(--good-soft); color: var(--good); }
  .mzd-root .z-down { background: var(--bad-soft); color: var(--bad); }
  .mzd-root .z-flat { background: var(--soft); color: var(--ink-2); }
  .mzd-root .z-tone-indigo { background: var(--accent-soft); color: var(--accent); }
  .mzd-root .z-tone-rose { background: #fdecf1; color: #be185d; }
  .mzd-root .z-tone-violet { background: #f3eefe; color: #7c3aed; }
  .mzd-root .z-tone-teal { background: #e3f6f3; color: #0f766e; }
  .mzd-root .z-tone-amber { background: #fff4dc; color: #b45309; }
  .mzd-root .z-tone-sky { background: #e6f3fd; color: #0369a1; }
  .mzd-root .z-tone-green { background: var(--good-soft); color: var(--good); }
  .mzd-root .z-tone-red { background: var(--bad-soft); color: var(--bad); }

  /* ---------- widget grid ---------- */
  .mzd-grid { display: grid; grid-template-columns: repeat(12, minmax(0, 1fr)); gap: 10px; align-items: stretch; grid-auto-flow: row; }
  .mzd-card { background: var(--card); border: 1px solid var(--line); border-radius: var(--r); display: flex; flex-direction: column; min-width: 0; transition: box-shadow .18s, opacity .15s; box-shadow: var(--shadow); }
  .mzd-card:hover { box-shadow: 0 2px 4px rgba(16,24,40,.05), 0 10px 26px -14px rgba(16,24,40,.2); }
  .mzd-card.z-s4 { grid-column: span 4; } .mzd-card.z-s5 { grid-column: span 5; } .mzd-card.z-s6 { grid-column: span 6; }
  .mzd-card.z-s7 { grid-column: span 7; } .mzd-card.z-s8 { grid-column: span 8; } .mzd-card.z-s12 { grid-column: span 12; }
  .mzd-card.z-dragging { opacity: .45; }
  .mzd-card.z-over { box-shadow: 0 0 0 2px var(--accent); }
  .mzd-card.z-collapsed .mzd-body, .mzd-card.z-collapsed .mzd-foot { display: none; }
  .mzd-ch { display: flex; align-items: center; gap: 10px; padding: 14px 16px 10px; }
  .mzd-ch h3 { font-size: .95rem; font-weight: 700; margin: 0; color: var(--ink); letter-spacing: -.005em; }
  .mzd-ch .z-hint { font-size: .74rem; color: var(--muted); margin-top: 1px; }
  .mzd-ch .z-grow { flex: 1; min-width: 0; }
  .mzd-ch .z-grip { cursor: grab; color: #c3c8d3; display: grid; place-items: center; width: 18px; }
  .mzd-ch .z-grip:active { cursor: grabbing; }
  .mzd-ch .z-icn { border: 0; background: transparent; color: var(--muted); width: 28px; height: 28px; border-radius: 7px; display: grid; place-items: center; }
  .mzd-ch .z-icn:hover { background: var(--soft); color: var(--ink); }
  .mzd-card.z-collapsed .mzd-ch .z-fold svg { transform: rotate(-90deg); }
  .mzd-body { padding: 4px 18px 16px; min-height: 120px; position: relative; flex: 1 1 auto; }
  .mzd-card[data-ep]:not([data-ep=trend]) .mzd-body { max-height: 430px; overflow: auto; }
  .mzd-card.z-collapsed { align-self: start; }
  .mzd-foot { border-top: 1px solid var(--line); padding: 9px 16px; font-size: .78rem; display: flex; justify-content: space-between; gap: 8px; color: var(--muted); }
  .mzd-foot a { color: var(--accent); font-weight: 600; }
  .mzd-tabs { display: inline-flex; background: var(--soft); border-radius: 8px; padding: 2px; }
  .mzd-tabs button { border: 0; background: transparent; font-size: .74rem; font-weight: 600; padding: 4px 9px; border-radius: 6px; color: var(--ink-2); }
  .mzd-tabs button.z-on { background: #fff; color: var(--ink); box-shadow: 0 1px 2px rgba(0,0,0,.08); }

  .mzd-sk { background: linear-gradient(90deg, #f1f3f7 25%, #e7eaf0 37%, #f1f3f7 63%); background-size: 400% 100%; animation: mzd-sh 1.3s ease infinite; border-radius: 8px; }
  @keyframes mzd-sh { 0% { background-position: 100% 50%; } 100% { background-position: 0 50%; } }
  .mzd-empty { display: grid; place-items: center; text-align: center; color: var(--muted); font-size: .84rem; padding: 26px 10px; gap: 6px; }
  .mzd-empty svg { color: #c7cbe0; }
  .mzd-err { color: var(--bad); }
  .mzd-err button { border: 1px solid var(--line); background: #fff; border-radius: 8px; padding: 4px 10px; font-size: .78rem; margin-top: 4px; }

  /* lists */
  .mzd-rows { display: flex; flex-direction: column; }
  .mzd-row { display: flex; align-items: center; gap: 11px; padding: 9px 8px; margin: 0 -8px; border-radius: 9px; border: 0; background: transparent; text-align: left; width: calc(100% + 16px); }
  button.mzd-row:hover, a.mzd-row:hover { background: var(--soft); }
  .mzd-row + .mzd-row { border-top: 1px solid #f1f2f6; }
  .mzd-row .z-main { flex: 1; min-width: 0; }
  .mzd-row .z-t { font-size: .84rem; font-weight: 600; color: var(--ink); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .mzd-row .z-m { font-size: .73rem; color: var(--muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .mzd-row .z-v { text-align: right; font-size: .84rem; font-weight: 650; white-space: nowrap; }
  .mzd-row .z-v small { display: block; font-size: .7rem; font-weight: 500; color: var(--muted); }
  .mzd-av { width: 32px; height: 32px; border-radius: 50%; display: grid; place-items: center; font-size: .72rem; font-weight: 700; flex-shrink: 0; }
  .mzd-rank { width: 24px; text-align: center; font-size: .78rem; font-weight: 700; color: var(--muted); flex-shrink: 0; }
  .mzd-rank.z-r1 { color: #b7791f; } .mzd-rank.z-r2 { color: #6b7280; } .mzd-rank.z-r3 { color: #9a5b2e; }
  .mzd-track { display: block; height: 6px; background: var(--soft); border-radius: 99px; margin-top: 5px; overflow: hidden; }
  .mzd-track span { display: block; height: 100%; border-radius: 99px; background: var(--s1); }
  .mzd-mv { font-size: .68rem; font-weight: 700; }
  .mzd-root .mzd-mv.z-up, .mzd-root .mzd-mv.z-down, .mzd-root .mzd-mv.z-flat { background: none; }
  .mzd-badge { display: inline-block; font-size: .68rem; font-weight: 700; padding: 2px 7px; border-radius: 99px; white-space: nowrap; }
  .mzd-root .z-b-good { background: var(--good-soft); color: var(--good); } .mzd-root .z-b-warning { background: var(--warn-soft); color: var(--warn); }
  .mzd-root .z-b-serious { background: var(--serious-soft); color: var(--serious); } .mzd-root .z-b-critical { background: var(--bad-soft); color: var(--bad); }
  .mzd-root .z-b-info { background: var(--info-soft); color: var(--info); } .mzd-root .z-b-muted { background: var(--soft); color: var(--muted); }
  .mzd-more { border: 0; background: transparent; color: var(--accent); font-size: .78rem; font-weight: 600; padding: 8px 0 0; }

  /* attention */
  .mzd-att { display: flex; align-items: center; gap: 11px; padding: 10px; border-radius: 11px; border: 1px solid var(--line); margin-bottom: 8px; transition: border-color .12s, background .12s; }
  a.mzd-att:hover { border-color: #c9cdf8; background: #fafaff; }
  .mzd-att .z-ic { width: 34px; height: 34px; border-radius: 10px; display: grid; place-items: center; flex-shrink: 0; }
  .mzd-att .z-ic.z-critical { background: var(--bad-soft); color: var(--bad); } .mzd-att .z-ic.z-serious { background: var(--serious-soft); color: var(--serious); }
  .mzd-att .z-ic.z-warning { background: var(--warn-soft); color: var(--warn); } .mzd-att .z-ic.z-info { background: var(--info-soft); color: var(--info); }
  .mzd-att .z-n { font-size: 1.05rem; font-weight: 750; min-width: 28px; text-align: right; }
  .mzd-allgood { display: grid; place-items: center; text-align: center; gap: 8px; padding: 26px 8px; }
  .mzd-allgood .z-ring { width: 54px; height: 54px; border-radius: 50%; background: var(--good-soft); color: var(--good); display: grid; place-items: center; }

  /* trend */
  .mzd-trendtop { display: flex; flex-wrap: wrap; gap: 8px 22px; align-items: flex-end; margin-bottom: 10px; }
  .mzd-trendtop .z-big { font-size: 1.35rem; font-weight: 700; letter-spacing: -.015em; }
  .mzd-trendtop .z-cap { font-size: .72rem; color: var(--muted); display: flex; align-items: center; gap: 6px; }
  .mzd-key { display: inline-block; width: 14px; height: 3px; border-radius: 2px; }
  .mzd-key.z-dash { background: repeating-linear-gradient(90deg, var(--prev) 0 4px, transparent 4px 7px); }
  .mzd-chart { position: relative; height: 280px; }
  .mzd-mix { margin-top: 14px; }
  .mzd-mix .z-stack { display: flex; height: 10px; border-radius: 99px; overflow: hidden; gap: 2px; background: #fff; }
  .mzd-mix .z-stack span { display: block; height: 100%; }
  .mzd-mix .z-legend { display: flex; flex-wrap: wrap; gap: 4px 16px; margin-top: 7px; font-size: .74rem; color: var(--ink-2); }
  .mzd-mix .z-legend i { display: inline-block; width: 9px; height: 9px; border-radius: 3px; margin-right: 5px; vertical-align: -1px; }

  /* aging */
  .mzd-aging { display: grid; grid-template-columns: 1fr; gap: 4px; }
  .mzd-ag { display: grid; grid-template-columns: 104px minmax(0, 1fr) auto; gap: 10px; align-items: center; border: 0; background: transparent; padding: 6px 6px; margin: 0 -6px; border-radius: 8px; text-align: left; font-size: .8rem; }
  .mzd-ag > span:first-child { white-space: nowrap; }
  .mzd-ag:hover { background: var(--soft); }
  .mzd-ag .z-bar { height: 14px; background: var(--soft); border-radius: 4px; overflow: hidden; }
  .mzd-ag .z-bar span { display: block; height: 100%; border-radius: 4px; min-width: 2px; }
  .mzd-ag .z-amt { font-weight: 650; text-align: right; min-width: 90px; }
  .mzd-ag .z-amt small { display: block; font-weight: 500; color: var(--muted); font-size: .68rem; }
  .mzd-split { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 18px; }
  .mzd-split.z-sep > div + div { border-left: 1px solid var(--line); padding-left: 18px; }
  .mzd-sub { font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: var(--muted); margin: 2px 0 6px; }
  .mzd-stat { display: flex; gap: 18px; flex-wrap: wrap; margin-bottom: 12px; }
  .mzd-stat div { font-size: .72rem; color: var(--muted); }
  .mzd-stat b { display: block; font-size: 1.05rem; color: var(--ink); font-weight: 700; }
  .mzd-stat b.z-bad { color: var(--bad); }

  /* tables */
  .mzd-tbl { width: 100%; border-collapse: collapse; font-size: .8rem; }
  .mzd-tbl th { font-size:var(--mz-th-size); text-transform: uppercase; letter-spacing: .05em; color:var(--mz-th-color); font-weight: 700; text-align: left; padding: 7px 8px; border-bottom: 1px solid var(--line); white-space: nowrap; background: #fff; position: sticky; top: 0; }
  .mzd-tbl td { padding: 8px; border-bottom: 1px solid #f1f2f6; vertical-align: middle; }
  .mzd-tbl tr.z-click { cursor: pointer; }
  .mzd-tbl .z-nowrap { white-space: nowrap; }
  .mzd-tbl tr.z-click:hover td { background: #fafbfe; }
  .mzd-tbl .z-num { text-align: right; white-space: nowrap; }
  .mzd-scroll { margin: 0 -18px; padding: 0 18px; }
  .mzd-root .z-in { color: var(--good); } .mzd-root .z-out { color: var(--bad); }

  /* drawer */
  .mzd-drawer { position: fixed; inset: 0; z-index: 1060; display: none; }
  .mzd-drawer.z-open { display: block; }
  .mzd-drawer .z-scrim { position: absolute; inset: 0; background: rgba(17,24,39,.35); animation: mzd-fade .15s ease; }
  .mzd-drawer .z-panel { position: absolute; top: 0; right: 0; bottom: 0; width: min(720px, 100vw); background: #fff; box-shadow: -18px 0 40px -20px rgba(0,0,0,.35); display: flex; flex-direction: column; animation: mzd-slide .2s ease; }
  .mzd-drawer header { display: flex; align-items: center; gap: 10px; padding: 16px 18px; border-bottom: 1px solid var(--line); }
  .mzd-drawer header h4 { flex: 1; margin: 0; font-size: 1rem; font-weight: 700; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .mzd-drawer header button, .mzd-drawer header a { border: 1px solid var(--line); background: #fff; border-radius: 8px; height: 32px; padding: 0 10px; font-size: .78rem; font-weight: 600; display: inline-flex; align-items: center; gap: 5px; }
  .mzd-drawer .z-content { padding: 16px 18px; overflow: auto; flex: 1; }
  .mzd-drawer .z-sumrow { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 14px; }
  .mzd-drawer .z-sumrow div { background: var(--soft); border-radius: 10px; padding: 9px 12px; font-size: .72rem; color: var(--muted); min-width: 120px; }
  .mzd-drawer .z-sumrow b { display: block; color: var(--ink); font-size: .98rem; }
  .mzd-drawer .z-note { font-size: .74rem; color: var(--muted); margin-top: 8px; }
  @keyframes mzd-slide { from { transform: translateX(40px); opacity: .4; } }
  @keyframes mzd-fade { from { opacity: 0; } }

  /* jump box */
  .mzd-pal { position: fixed; inset: 0; z-index: 1070; display: none; background: rgba(17,24,39,.35); padding: 12vh 16px 16px; }
  .mzd-pal.z-open { display: block; animation: mzd-fade .12s ease; }
  .mzd-pal .z-box { max-width: 560px; margin: 0 auto; background: #fff; border-radius: 14px; box-shadow: 0 30px 60px -20px rgba(0,0,0,.4); overflow: hidden; }
  .mzd-pal input { width: 100%; border: 0; border-bottom: 1px solid var(--line); padding: 16px 18px; font-size: 1rem; outline: none; color: var(--ink); }
  .mzd-pal ul { list-style: none; margin: 0; padding: 6px; max-height: 50vh; overflow: auto; }
  .mzd-pal li a { display: flex; justify-content: space-between; align-items: center; padding: 9px 12px; border-radius: 8px; font-size: .88rem; color: var(--ink); }
  .mzd-pal li a small { color: var(--muted); font-size: .72rem; }
  .mzd-pal li.z-on a { background: var(--accent-soft); color: var(--accent); }

  /* customize */
  .mzd-cust { position: fixed; z-index: 1065; top: 0; right: 0; bottom: 0; width: min(360px, 100vw); background: #fff; box-shadow: -18px 0 40px -20px rgba(0,0,0,.35); display: none; flex-direction: column; }
  .mzd-cust.z-open { display: flex; animation: mzd-slide .2s ease; }
  .mzd-cust header { padding: 16px 18px; border-bottom: 1px solid var(--line); display: flex; align-items: center; gap: 8px; }
  .mzd-cust header h4 { margin: 0; flex: 1; font-size: 1rem; font-weight: 700; }
  .mzd-cust .z-list { padding: 10px 18px; overflow: auto; flex: 1; }
  .mzd-cust label { display: flex; align-items: center; gap: 10px; padding: 9px 0; border-bottom: 1px solid #f1f2f6; font-size: .86rem; margin: 0; cursor: pointer; }
  .mzd-cust input { width: 16px; height: 16px; accent-color: var(--accent); }
  .mzd-cust footer { padding: 12px 18px; border-top: 1px solid var(--line); display: flex; gap: 8px; flex-wrap: wrap; font-size: .8rem; }
  .mzd-cust footer button, .mzd-cust footer a { border: 1px solid var(--line); background: #fff; border-radius: 8px; padding: 7px 11px; font-weight: 600; }
  .mzd-x { border: 0 !important; background: transparent !important; width: 32px; height: 32px; border-radius: 8px; display: grid !important; place-items: center; padding: 0 !important; }
  .mzd-x:hover { background: var(--soft) !important; }

  @media (max-width: 1280px) {

  }
  @media (max-width: 900px) {

    .mzd-split { grid-template-columns: minmax(0, 1fr); }
    .mzd-split.z-sep > div + div { border-left: 0; padding-left: 0; border-top: 1px solid var(--line); padding-top: 12px; }
    .mzd-chart { height: 230px; }
  }
  @media (max-width: 560px) {

    .mzd-tools { width: 100%; }
    .mzd-seg { overflow-x: auto; max-width: 100%; }
    .mzd-ag { grid-template-columns: 74px minmax(0, 1fr) auto; } .mzd-ag .z-amt { min-width: 0; }
  }
  @media (prefers-reduced-motion: reduce) { .mzd-root * { animation: none !important; transition: none !important; } }
</style>

<div class="main-panel mzd-panel">
<div class="content-wrapper mzd-root">
<div class="mzd" id="mzd">
  <div class="mzd-head">
    <div class="mzd-hello">
      <h1 id="mzd-greet">Welcome back</h1>
      <p id="mzd-sub"></p>
    </div>
    <div class="mzd-tools">
      <div class="mzd-seg" id="mzd-period" role="tablist" aria-label="Period">
        <button data-p="today">Today</button>
        <button data-p="week">Week</button>
        <button data-p="month">Month</button>
        <button data-p="last_month">Last month</button>
        <button data-p="quarter">Quarter</button>
        <button data-p="year">Year</button>
        <button data-p="custom">Custom</button>
      </div>
      <div class="mzd-custom" id="mzd-custom">
        <input type="date" id="mzd-from" aria-label="From"> <span style="color:var(--muted)">–</span>
        <input type="date" id="mzd-to" aria-label="To">
        <button type="button" id="mzd-apply">Apply</button>
      </div>
      <button class="mzd-ib" id="mzd-jump" type="button" title="Jump to a page">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
        Go to… <kbd>Ctrl K</kbd>
      </button>
      <button class="mzd-ib" id="mzd-refresh" type="button" title="Refresh now">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M21 12a9 9 0 1 1-2.64-6.36"/><path d="M21 3v6h-6"/></svg>
        <span class="mzd-upd" id="mzd-upd">Refresh</span>
      </button>
      <button class="mzd-ib" id="mzd-customize" type="button" title="Show, hide and reorder widgets">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12M20 18h0"/><circle cx="16" cy="6" r="2"/><circle cx="10" cy="12" r="2"/><circle cx="18" cy="18" r="2"/></svg>
        Customize
      </button>
    </div>
  </div>

  <section class="mzd-kpis" id="mzd-kpis" aria-label="Key figures"></section>
  <div class="mzd-grid" id="mzd-grid"></div>
</div>

<div class="mzd-drawer" id="mzd-drawer" aria-hidden="true">
  <div class="z-scrim" data-close></div>
  <div class="z-panel" role="dialog" aria-modal="true" aria-labelledby="mzd-dt">
    <header>
      <button type="button" id="mzd-back" style="display:none" title="Back">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M15 18l-6-6 6-6"/></svg>
      </button>
      <h4 id="mzd-dt">Details</h4>
      <a id="mzd-dlink" href="#" style="display:none"></a>
      <button type="button" class="mzd-x" data-close title="Close">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
      </button>
    </header>
    <div class="z-content" id="mzd-dc"></div>
  </div>
</div>

<div class="mzd-pal" id="mzd-pal">
  <div class="z-box">
    <input type="text" id="mzd-pal-q" placeholder="Type a page name… (invoices, ledger, aging, stock…)" autocomplete="off">
    <ul id="mzd-pal-list"></ul>
  </div>
</div>

<div class="mzd-cust" id="mzd-cust" aria-hidden="true">
  <header>
    <h4>Customize dashboard</h4>
    <button type="button" class="mzd-x" data-cclose title="Close">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
    </button>
  </header>
  <div class="z-list" id="mzd-cust-list"></div>
  <footer>
    <button type="button" id="mzd-reset">Reset layout</button>
    <a id="mzd-admin" href="#" style="display:none">User widget access</a>
    <a id="mzd-classic" href="#">Previous dashboard</a>
    <div style="width:100%;color:var(--muted);font-size:.74rem;margin-top:4px">Drag a widget by its handle to move it. Layout is saved in this browser.</div>
  </footer>
</div>
</div>
</div>
@endsection

@section('script')
<script>
window.MZD_CONFIG = @json($config);
</script>
<script>
(function () {
  'use strict';
  var C = window.MZD_CONFIG;
  var dec = Number(C.decimals) || 2;
  var LS = 'mzd.' + C.storeId + '.' + C.userId + '.';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  function store(k, v) { try { if (v === undefined) { return JSON.parse(localStorage.getItem(LS + k)); } localStorage.setItem(LS + k, JSON.stringify(v)); } catch (e) { return null; } }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  var nf = new Intl.NumberFormat('en-US', { minimumFractionDigits: dec, maximumFractionDigits: dec });
  var nf0 = new Intl.NumberFormat('en-US', { maximumFractionDigits: 3 });
  var nfc = new Intl.NumberFormat('en-US', { notation: 'compact', maximumFractionDigits: 1 });
  function money(v) { return nf.format(Number(v) || 0); }
  function qty(v) { return nf0.format(Number(v) || 0); }
  function compact(v) { return nfc.format(Number(v) || 0); }
  function initials(n) { var p = String(n || '?').trim().split(/\s+/); return ((p[0] || '')[0] + ((p[1] || '')[0] || '')).toUpperCase(); }
  var AV = [['#eef0ff', '#4f46e5'], ['#e3f6f3', '#0f766e'], ['#fff4dc', '#b45309'], ['#fdecf1', '#be185d'], ['#e6f3fd', '#0369a1'], ['#f3eefe', '#7c3aed']];
  function avatar(n, id) { var c = AV[(Number(id) || 0) % AV.length]; return '<span class="mzd-av" style="background:' + c[0] + ';color:' + c[1] + '">' + esc(initials(n)) + '</span>'; }

  // ---------- icons ----------
  var P = {
    sales: '<path d="M3 17l6-6 4 4 8-8"/><path d="M14 7h7v7"/>',
    receivable: '<path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M5 21h14"/>',
    payable: '<path d="M12 21V9"/><path d="m7 14 5-5 5 5"/><path d="M5 3h14"/>',
    orders: '<path d="M9 5h10M9 12h10M9 19h10"/><path d="M4 5h.01M4 12h.01M4 19h.01"/>',
    bank: '<path d="M3 10 12 4l9 6"/><path d="M5 10v8M9.5 10v8M14.5 10v8M19 10v8"/><path d="M3 21h18"/>',
    purchase: '<path d="M6 7h12l-1 13H7L6 7z"/><path d="M9 7a3 3 0 0 1 6 0"/>',
    profit: '<circle cx="12" cy="12" r="9"/><path d="M15 9.5c-.5-1-1.6-1.5-3-1.5-1.7 0-3 .8-3 2s1.3 1.8 3 2 3 .8 3 2-1.3 2-3 2c-1.4 0-2.5-.5-3-1.5M12 6v2M12 16v2"/>',
    pos: '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/>',
    user: '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
    box: '<path d="M21 8 12 3 3 8l9 5 9-5z"/><path d="M3 8v8l9 5 9-5V8"/><path d="M12 13v8"/>',
    approve: '<path d="M9 12l2 2 4-4"/><path d="M12 3l7 3v6c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V6l7-3z"/>',
    clock: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    limit: '<path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 2.4 18a2 2 0 0 0 1.7 3h15.8a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/>',
    cheque: '<rect x="2" y="6" width="20" height="12" rx="2"/><path d="M6 14h6M15 11h3"/>',
    draft: '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6"/>',
    sync: '<path d="M21 12a9 9 0 0 1-15.5 6.2L3 16"/><path d="M3 12a9 9 0 0 1 15.5-6.2L21 8"/><path d="M21 3v5h-5M3 21v-5h5"/>',
    check: '<path d="m5 12 5 5 9-10"/>',
    grip: '<circle cx="9" cy="6" r="1"/><circle cx="15" cy="6" r="1"/><circle cx="9" cy="12" r="1"/><circle cx="15" cy="12" r="1"/><circle cx="9" cy="18" r="1"/><circle cx="15" cy="18" r="1"/>',
    chev: '<path d="m6 9 6 6 6-6"/>',
    ext: '<path d="M14 4h6v6"/><path d="M20 4 10 14"/><path d="M19 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1h5"/>',
    empty: '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 10h18M9 4v16"/>',
    trend: '<path d="M3 3v18h18"/><path d="m7 15 4-4 3 3 5-6"/>',
    star: '<path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/>'
  };
  function ic(n, s, w) { return '<svg width="' + (s || 16) + '" height="' + (s || 16) + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="' + (w || 2) + '" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + (P[n] || P.box) + '</svg>'; }

  function delta(cur, prev, opt) {
    opt = opt || {};
    if (prev === null || prev === undefined) { return ''; }
    cur = Number(cur) || 0; prev = Number(prev) || 0;
    if (prev === 0 && cur === 0) { return '<span class="z-delta z-flat" title="No change">0%</span>'; }
    if (prev === 0) { return '<span class="z-delta ' + (opt.neutral ? 'z-flat' : 'z-up') + '" title="Nothing in the previous period">new</span>'; }
    var pct = (cur - prev) / Math.abs(prev) * 100;
    var cls = Math.abs(pct) < 0.05 ? 'z-flat' : (pct > 0 ? 'z-up' : 'z-down');
    if (opt.neutral) { cls = 'z-flat'; }
    var arrow = pct > 0 ? '▲' : (pct < 0 ? '▼' : '');
    return '<span class="z-delta ' + cls + '" title="Previous period: ' + esc(money(prev)) + '">' + arrow + ' ' + Math.abs(pct).toFixed(Math.abs(pct) >= 100 ? 0 : 1) + '%</span>';
  }

  function spark(values, color) {
    values = (values || []).map(Number);
    if (values.length < 2) { return ''; }
    var w = 200, h = 34, max = Math.max.apply(null, values), min = Math.min.apply(null, values.concat([0]));
    var span = (max - min) || 1, step = w / (values.length - 1);
    var pts = values.map(function (v, i) { return [i * step, h - 3 - (v - min) / span * (h - 6)]; });
    var line = pts.map(function (p, i) { return (i ? 'L' : 'M') + p[0].toFixed(1) + ' ' + p[1].toFixed(1); }).join(' ');
    var id = 'g' + Math.random().toString(36).slice(2, 8);
    var last = pts[pts.length - 1];
    return '<svg viewBox="0 0 ' + w + ' ' + h + '" preserveAspectRatio="none" aria-hidden="true"><defs><linearGradient id="' + id + '" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="' + color + '" stop-opacity=".28"/><stop offset="1" stop-color="' + color + '" stop-opacity="0"/></linearGradient></defs>' +
      '<path d="' + line + ' L' + w + ' ' + h + ' L0 ' + h + ' Z" fill="url(#' + id + ')"/>' +
      '<path d="' + line + '" fill="none" stroke="' + color + '" stroke-width="2" vector-effect="non-scaling-stroke" stroke-linejoin="round"/>' +
      '<circle cx="' + last[0] + '" cy="' + last[1] + '" r="2.6" fill="' + color + '"/></svg>';
  }

  // ---------- state ----------
  var state = {
    period: store('period') || 'month',
    from: store('from') || '', to: store('to') || '',
    hidden: store('hidden') || [], order: store('order') || [], collapsed: store('collapsed') || [],
    cache: {}, charts: {}, tabs: store('tabs') || {}
  };

  // widget catalogue: endpoint => card
  var CARDS = {
    attention: { title: 'Needs attention', hint: 'Waiting for action', span: 'z-s4' },
    trend:     { title: 'Sales trend', hint: '', span: 'z-s8' },
    salesmen:  { title: 'Salesman leaderboard', hint: '', span: 'z-s6' },
    aging:     { title: 'Receivables aging', hint: 'Open customer balances', span: 'z-s6' },
    customers: { title: 'Top customers', hint: '', span: 'z-s4' },
    products:  { title: 'Top products', hint: 'Value before VAT', span: 'z-s4' },
    inactive:  { title: 'Customers going quiet', hint: 'Bought this year, nothing in 30+ days', span: 'z-s4' },
    cheques:   { title: 'Cheques', hint: 'Pending cheques', span: 'z-s8' },
    slow:      { title: 'Slow moving items', hint: 'Oldest last sale', span: 'z-s4' },
    recent:    { title: 'Recent activity', hint: '', span: 'z-s8' },
    tasks:     { title: 'Task progress', hint: 'Activity groups in progress', span: 'z-s4' }
  };
  var DEFAULT_ORDER = ['trend', 'attention', 'salesmen', 'aging', 'customers', 'products', 'inactive', 'cheques', 'slow', 'recent', 'tasks'];

  function available() { return DEFAULT_ORDER.filter(function (k) { return C.endpoints[k]; }); }
  function ordered() {
    var av = available();
    var o = (state.order || []).filter(function (k) { return av.indexOf(k) >= 0; });
    av.forEach(function (k) { if (o.indexOf(k) < 0) { o.push(k); } });
    return o;
  }

  // ---------- header ----------
  function greet() {
    var h = new Date().getHours();
    var g = h < 12 ? 'Good morning' : (h < 17 ? 'Good afternoon' : 'Good evening');
    $('#mzd-greet').textContent = g + ', ' + (C.user || '');
    $('#mzd-sub').textContent = new Date().toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
  }

  function renderActions() {
    if (!$('#mzd-actions')) { return; }
    var html = (C.actions || []).map(function (a) {
      return '<a class="mzd-act" href="' + esc(a.url) + '"><i>' + ic(a.icon, 14, 2.2) + '</i><span class="z-plus">+</span>' + esc(a.label) + '</a>';
    }).join('');
    $('#mzd-actions').innerHTML = html;
    if (!html) { $('#mzd-actions').style.display = 'none'; }
  }

  function setPeriodUI() {
    $$('#mzd-period button').forEach(function (b) { b.classList.toggle('z-on', b.getAttribute('data-p') === state.period); });
    $('#mzd-custom').classList.toggle('z-show', state.period === 'custom');
    if (state.period === 'custom') {
      $('#mzd-from').value = state.from || C.today.slice(0, 8) + '01';
      $('#mzd-to').value = state.to || C.today;
    }
  }

  function query(extra) {
    var q = 'period=' + encodeURIComponent(state.period);
    if (state.period === 'custom') { q += '&from=' + encodeURIComponent(state.from) + '&to=' + encodeURIComponent(state.to); }
    return q + (extra ? '&' + extra : '');
  }

  // ---------- data ----------
  function load(ep, fresh) {
    var url = C.widgetUrl + '/' + ep + '?' + query(fresh ? 'fresh=1' : '');
    return fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
      .then(function (r) {
        return r.json().catch(function () { return {}; }).then(function (j) {
          if (!r.ok) { throw new Error(j.error || ('Error ' + r.status)); }
          // (2026-12-02) the server answered with its last copy and is rebuilding: fetch the new figures in 20 s
          if (j.stale && !fresh && !(load.again = load.again || {})[ep]) {
            load.again[ep] = 1;
            setTimeout(function () { if (ep === 'kpis') { loadKpis(false); } else { loadCard(ep, false); } }, 20000);
          }
          return j;
        });
      });
  }

  function skeleton(lines) {
    var s = '';
    for (var i = 0; i < (lines || 4); i++) { s += '<div class="mzd-sk" style="height:' + (i === 0 ? 22 : 14) + 'px;width:' + (i === 0 ? 45 : 92 - i * 9) + '%;margin:' + (i === 0 ? '4px 0 14px' : '0 0 11px') + '"></div>'; }
    return s;
  }
  function empty(msg) { return '<div class="mzd-empty">' + ic('empty', 30, 1.6) + '<div>' + esc(msg) + '</div></div>'; }
  function errorBox(ep, msg) { return '<div class="mzd-empty mzd-err"><div>' + esc(msg || 'Could not load this widget.') + '</div><button type="button" data-retry="' + ep + '">Try again</button></div>'; }

  var lastUpdated = null;
  function refreshAll(fresh) {
    $('#mzd-refresh').classList.add('z-spin');
    var jobs = [];
    if (C.endpoints.kpis) { jobs.push(loadKpis(fresh)); }
    ordered().forEach(function (ep) { if (state.hidden.indexOf(ep) < 0) { jobs.push(loadCard(ep, fresh)); } });
    Promise.all(jobs.map(function (p) { return p.catch(function () {}); })).then(function () {
      $('#mzd-refresh').classList.remove('z-spin');
      lastUpdated = new Date();
      tick();
    });
  }
  function tick() {
    if (!lastUpdated) { return; }
    var m = Math.floor((Date.now() - lastUpdated.getTime()) / 60000);
    $('#mzd-upd').textContent = m < 1 ? 'Updated just now' : 'Updated ' + m + ' min ago';
  }

  // ---------- KPIs ----------
  function loadKpis(fresh) {
    var box = $('#mzd-kpis');
    if (!box.children.length) {
      var n = (C.endpoints.kpis || []).length * 2;
      box.innerHTML = new Array(Math.max(2, n) + 1).join('<div class="mzd-kpi">' + skeleton(4) + '</div>');
    }
    return load('kpis', fresh).then(function (res) {
      var tiles = res.data.tiles || [];
      box.innerHTML = tiles.map(function (t, i) { return kpiTile(t, i === 0 && t.key === 'sales', res.period); }).join('');
      layoutKpis();
      if (!tiles.length) { box.style.display = 'none'; }
    }).catch(function (e) { box.innerHTML = '<div class="mzd-kpi">' + errorBox('kpis', e.message) + '</div>'; });
  }

  function kpiTile(t, hero, period) {
    var tag = t.url ? 'a' : 'div';
    var tint = { indigo: '#e7e9ff', rose: '#ffe4ec', violet: '#efe7ff', teal: '#dcf5f0', amber: '#fff0d1', sky: '#dff0fd', green: '#dff5ea', red: '#fde3e3' }[t.tone] || '#eef0ff';
    var h = '<' + tag + ' style="--tint:' + tint + '" class="mzd-kpi' + (hero ? ' z-hero' : '') + '"' + (t.url ? ' href="' + esc(t.url) + '"' : '') + ' title="' + esc(t.label) + (t.prev !== null ? ' · ' + esc(period.label) + ' vs ' + esc(period.vs) : '') + '">';
    h += '<div class="z-top"><span class="z-lbl"><span class="z-chip z-tone-' + esc(t.tone) + '">' + ic(t.icon, 17) + '</span>' + esc(t.label) + '</span>' + delta(t.value, t.prev, { neutral: t.neutral }) + '</div>';
    h += '<div class="z-val">' + money(t.value) + '</div>';
    h += '<div class="z-sub">' + esc(t.sub || '') + (t.margin !== undefined && t.margin !== null ? ' · margin ' + t.margin + '%' : '') + (t.note ? ' · ' + esc(t.note) : '') + '</div>';
    if (t.pulse) {
      h += '<div class="z-pulse">' + t.pulse.map(function (p) { return '<div>' + esc(p[0]) + '<b>' + money(p[1]) + '</b></div>'; }).join('') + '</div>';
    } else if (t.spark) {
      h += '<div class="z-spark">' + spark(t.spark, '#7c3aed') + '</div>';
    }
    if (t.pulse && t.spark && !hero) { h += '<div class="z-spark">' + spark(t.spark, '#4f46e5') + '</div>'; }
    if (t.bar) {
      h += '<div class="z-meter"><div class="z-bar"><span style="width:' + t.bar.pct + '%"></span></div><div class="z-cap"><span>' + esc(t.bar.label) + ' ' + t.bar.pct + '%</span><b>' + money(t.bar.value) + '</b></div></div>';
    }
    if (t.list && t.list.length) {
      h += '<div class="z-mini">' + t.list.slice(0, 3).map(function (a) { return '<div><span>' + esc(a.name) + '</span><span>' + money(a.value) + '</span></div>'; }).join('') +
        (t.list.length > 3 ? '<div style="color:var(--muted)"><span>+ ' + (t.list.length - 3) + ' more</span><span></span></div>' : '') + '</div>';
    }
    return h + '</' + tag + '>';
  }

  // ---------- cards ----------
  function buildGrid() {
    var grid = $('#mzd-grid');
    grid.innerHTML = '';
    ordered().forEach(function (ep) {
      var c = CARDS[ep];
      var el = document.createElement('section');
      el.className = 'mzd-card' + (state.collapsed.indexOf(ep) >= 0 ? ' z-collapsed' : '');
      el.setAttribute('data-span', String(c.span).replace('z-s', ''));
      el.setAttribute('data-ep', ep);
      el.style.display = state.hidden.indexOf(ep) >= 0 ? 'none' : '';
      el.innerHTML = '<div class="mzd-ch"><span class="z-grip" draggable="true" title="Drag to move">' + ic('grip', 14, 2.6) + '</span>' +
        '<div class="z-grow"><h3>' + esc(c.title) + '</h3><div class="z-hint" data-hint>' + esc(c.hint) + '</div></div>' +
        '<div data-tools></div>' +
        '<button class="z-icn z-fold" type="button" data-fold title="Collapse">' + ic('chev', 16) + '</button></div>' +
        '<div class="mzd-body" data-body>' + skeleton(5) + '</div><div class="mzd-foot" data-foot style="display:none"></div>';
      grid.appendChild(el);
    });
    wireDrag();
    layoutGrid();
  }

  // Rows are always full: cards keep their preferred width (12-column grid)
  // and the cards of a row share whatever is left, so a hidden or missing
  // widget never leaves a hole. Narrow screens use 2 or 1 columns.
  function layoutGrid() {
    var w = $('#mzd-grid').clientWidth;
    var cards = $$('.mzd-card', $('#mzd-grid')).filter(function (c) { return c.style.display !== 'none'; });
    var pref = function (c) {
      var s = Number(c.getAttribute('data-span')) || 6;
      if (w < 820) { return 12; }
      if (w < 1180) { return s >= 7 ? 12 : 6; }
      return s;
    };
    var row = [], used = 0;
    var flush = function () {
      if (!row.length) { return; }
      var extra = 12 - used, each = Math.floor(extra / row.length), rest = extra - each * row.length;
      row.forEach(function (r, i) { r.span += each + (i === row.length - 1 ? rest : 0); r.el.style.gridColumn = 'span ' + r.span; });
      row = []; used = 0;
    };
    cards.forEach(function (c) {
      var s = pref(c);
      if (used + s > 12) { flush(); }
      row.push({ el: c, span: s }); used += s;
    });
    flush();
    if (state.charts.trend) { state.charts.trend.resize(); }
  }

  // KPI tiles: as many per row as fit, rows evened out (7 tiles -> 4 + 3, both full width)
  function layoutKpis() {
    var box = $('#mzd-kpis'), tiles = $$('.mzd-kpi', box);
    if (!tiles.length) { return; }
    var gap = 10, w = box.clientWidth, min = w < 560 ? 200 : 235;
    var fit = Math.max(1, Math.floor((w + gap) / (min + gap)));
    var n = tiles.length, rows = Math.ceil(n / fit), base = Math.floor(n / rows), extra = n % rows;
    // rows as even as possible: 7 tiles over 3 rows -> 3, 2, 2 (never 3, 3, 1)
    var i = 0;
    for (var r = 0; r < rows; r++) {
      var per = base + (r < extra ? 1 : 0);
      for (var k = 0; k < per; k++, i++) {
        tiles[i].style.flexBasis = 'calc((100% - ' + (per - 1) * gap + 'px) / ' + per + ')';
        tiles[i].style.flexGrow = '0';
      }
    }
  }

  function card(ep) { return $('.mzd-card[data-ep="' + ep + '"]'); }

  function loadCard(ep, fresh) {
    var el = card(ep);
    if (!el) { return Promise.resolve(); }
    var body = $('[data-body]', el);
    if (!state.cache[ep]) { body.innerHTML = skeleton(5); }
    return load(ep, fresh).then(function (res) {
      state.cache[ep] = res;
      draw(ep);
    }).catch(function (e) { body.innerHTML = errorBox(ep, e.message); });
  }

  function draw(ep) {
    var res = state.cache[ep], el = card(ep);
    if (!res || !el) { return; }
    var body = $('[data-body]', el), foot = $('[data-foot]', el), tools = $('[data-tools]', el), hint = $('[data-hint]', el);
    foot.style.display = 'none'; foot.innerHTML = ''; tools.innerHTML = '';
    var r = R[ep];
    r(res.data, body, { foot: foot, tools: tools, hint: hint, period: res.period, ep: ep });
    if (foot.innerHTML) { foot.style.display = ''; }
  }

  function tabs(ep, list, cur) {
    return '<div class="mzd-tabs">' + list.map(function (t) { return '<button type="button" class="' + (t[0] === cur ? 'z-on' : '') + '" data-tab="' + ep + ':' + t[0] + '">' + esc(t[1]) + '</button>'; }).join('') + '</div>';
  }
  function pickTab(ep, options) {
    var cur = state.tabs[ep];
    return options.indexOf(cur) >= 0 ? cur : options[0];
  }

  function footLink(url, label) { return url ? '<a href="' + esc(url) + '">' + esc(label) + ' →</a>' : ''; }

  // ---------- renderers ----------
  var R = {};

  R.attention = function (d, body, x) {
    var items = d.items || [];
    if (!items.length) {
      body.innerHTML = '<div class="mzd-allgood"><span class="z-ring">' + ic('check', 26, 2.6) + '</span><b>All clear</b><span style="color:var(--muted);font-size:.8rem">Nothing is waiting for you right now.</span></div>';
      return;
    }
    x.hint.textContent = items.length + ' item' + (items.length > 1 ? 's' : '') + ' waiting';
    body.innerHTML = items.map(function (it) {
      var tag = it.url ? 'a' : 'div';
      return '<' + tag + ' class="mzd-att"' + (it.url ? ' href="' + esc(it.url) + '"' : '') + '>' +
        '<span class="z-ic z-' + esc(it.tone) + '">' + ic(it.icon, 17) + '</span>' +
        '<span style="flex:1;min-width:0"><span class="z-t" style="display:block;font-size:.84rem;font-weight:650">' + esc(it.title) + '</span>' +
        '<span style="display:block;font-size:.73rem;color:var(--muted)">' + esc(it.detail) + (it.amount !== null && it.amount !== undefined ? ' · ' + money(it.amount) : '') + '</span></span>' +
        '<span class="z-n">' + esc(it.count) + '</span></' + tag + '>';
    }).join('');
  };

  R.trend = function (d, body, x) {
    x.hint.textContent = x.period.label + ' vs ' + x.period.vs;
    var hasData = (d.current || []).some(function (v) { return v; }) || (d.previous || []).some(function (v) { return v; });
    var top = '<div class="mzd-trendtop"><div><div class="z-cap">Net sales</div><div class="z-big">' + money(d.current_total) + ' ' + delta(d.current_total, d.previous_total).replace('class="z-delta', 'class="mzd-delta') + '</div></div>' +
      '<div class="z-cap"><span class="mzd-key" style="background:var(--s1)"></span>' + esc(x.period.label) + '</div>' +
      '<div class="z-cap"><span class="mzd-key z-dash"></span>Previous · ' + money(d.previous_total) + '</div>' +
      (d.orders ? '<div class="z-cap"><span class="mzd-key" style="background:var(--s2)"></span>Sales orders</div>' : '') + '</div>';
    var mix = '';
    if (d.mix && d.mix.length > 1) {
      var tot = d.mix.reduce(function (a, m) { return a + Math.max(0, m.value); }, 0) || 1;
      var cols = ['#2a78d6', '#1baf7a', '#eda100', '#e87ba4', '#6250d6', '#e34948'];
      mix = '<div class="mzd-mix"><div class="mzd-sub">Sales mix</div><div class="z-stack">' +
        d.mix.map(function (m, i) { return '<span title="' + esc(m.label) + ': ' + money(m.value) + '" style="width:' + (Math.max(0, m.value) / tot * 100) + '%;background:' + cols[i % cols.length] + '"></span>'; }).join('') +
        '</div><div class="z-legend">' + d.mix.map(function (m, i) { return '<span><i style="background:' + cols[i % cols.length] + '"></i>' + esc(m.label) + ' <b>' + (Math.max(0, m.value) / tot * 100).toFixed(1) + '%</b> · ' + money(m.value) + ' (' + m.count + ')</span>'; }).join('') + '</div></div>';
    }
    body.innerHTML = top + (hasData ? '<div class="mzd-chart"><canvas aria-label="Sales trend chart"></canvas></div>' : empty('No sales in this period yet.')) + mix;
    if (hasData) {
      withChart(function () { drawTrend(body.querySelector('canvas'), d, x.period); });
      x.foot.innerHTML = '<span>' + (d.grain === 'day' ? 'Click a day to see its invoices' : (d.grain === 'month' ? 'Click a month to open it' : 'By hour of entry')) + '</span>';
    }
  };

  // The layout already loads the theme's old Chart.js (v2) as window.Chart for
  // other pages. Chart.js 4 is loaded here under window.MzdChart and the
  // theme's copy is put back, so nothing else on the page is affected.
  function withChart(cb) {
    if (window.MzdChart) { cb(); return; }
    if (window.Chart && /^4\./.test(String(window.Chart.version || ''))) { window.MzdChart = window.Chart; cb(); return; }
    if (!withChart.q) {
      withChart.q = [];
      var themeChart = window.Chart;
      var s = document.createElement('script');
      s.src = 'https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js';
      s.onload = function () {
        window.MzdChart = window.Chart;
        if (themeChart) { window.Chart = themeChart; }
        withChart.q.forEach(function (f) { f(); }); withChart.q = [];
      };
      document.head.appendChild(s);
    }
    withChart.q.push(cb);
  }

  function drawTrend(canvas, d, period) {
    if (state.charts.trend) { state.charts.trend.destroy(); }
    var ctx = canvas.getContext('2d');
    var g = ctx.createLinearGradient(0, 0, 0, 280);
    g.addColorStop(0, 'rgba(42,120,214,.22)'); g.addColorStop(1, 'rgba(42,120,214,0)');
    var ds = [
      { label: period.label, data: d.current, borderColor: '#2a78d6', backgroundColor: g, fill: true, borderWidth: 2, tension: .32, pointRadius: d.current.length > 40 ? 0 : 3, pointHoverRadius: 5, pointBackgroundColor: '#2a78d6', order: 1 },
      { label: 'Previous (' + period.vs + ')', data: d.previous.slice(0, d.current.length), borderColor: '#a3aab8', borderDash: [5, 4], borderWidth: 1.6, tension: .32, pointRadius: 0, pointHoverRadius: 4, fill: false, order: 2 }
    ];
    if (d.orders) { ds.push({ label: 'Sales orders', data: d.orders, borderColor: '#eb6834', borderWidth: 1.8, tension: .32, pointRadius: 0, pointHoverRadius: 4, fill: false, order: 3 }); }
    ds.forEach(function (x) { x.cubicInterpolationMode = 'monotone'; });
    state.charts.trend = new window.MzdChart(canvas, {
      type: 'line',
      data: { labels: d.labels, datasets: ds },
      options: {
        responsive: true, maintainAspectRatio: false, animation: { duration: 350 },
        interaction: { mode: 'index', intersect: false },
        plugins: {
          legend: { display: false },
          tooltip: {
            backgroundColor: '#111827', padding: 10, cornerRadius: 8, titleFont: { weight: '600' }, boxPadding: 4,
            callbacks: {
              title: function (items) { var i = items[0].dataIndex; return d.labels[i] + (d.prev_labels[i] ? '  (vs ' + d.prev_labels[i] + ')' : ''); },
              label: function (c) { return ' ' + c.dataset.label + ': ' + money(c.parsed.y); }
            }
          }
        },
        scales: {
          x: { grid: { display: false }, ticks: { color: '#8a93a3', font: { size: 11 }, maxRotation: 0, autoSkip: true, autoSkipPadding: 14 }, border: { color: '#e8eaf0' } },
          y: { beginAtZero: true, grid: { color: '#f1f2f6' }, border: { display: false }, ticks: { color: '#8a93a3', font: { size: 11 }, callback: function (v) { return compact(v); } } }
        },
        onHover: function (e, el) { e.native.target.style.cursor = el.length && d.grain !== 'hour' ? 'pointer' : 'default'; },
        onClick: function (e, el) {
          if (!el.length) { return; }
          var key = d.keys[el[0].index];
          if (d.grain === 'day') { drill('day', { date: key }); }
          else if (d.grain === 'month') {
            var p = key.split('-'), last = new Date(Number(p[0]), Number(p[1]), 0).getDate();
            state.period = 'custom'; state.from = key + '-01'; state.to = key + '-' + String(last).padStart(2, '0');
            savePeriod(); setPeriodUI(); refreshAll(false);
          }
        }
      }
    });
  }

  R.salesmen = function (d, body, x) {
    var opts = [];
    if (d.sales) { opts.push(['sales', 'Sales']); }
    if (d.orders) { opts.push(['orders', 'Orders']); }
    var cur = pickTab('salesmen', opts.map(function (o) { return o[0]; }));
    if (opts.length > 1) { x.tools.innerHTML = tabs('salesmen', opts, cur); }
    x.hint.textContent = x.period.label + (cur === 'sales' ? ' · net of returns, by route' : ' · confirmed orders');
    var rows = d[cur] || [];
    var active = rows.filter(function (r) { return r.value || r.prev; });
    if (!active.length) { body.innerHTML = empty('No ' + (cur === 'sales' ? 'sales' : 'orders') + ' by salesmen in this period.'); return; }
    var showAll = body.getAttribute('data-all') === '1';
    var list = showAll ? rows : rows.slice(0, 8);
    body.innerHTML = '<div class="mzd-rows">' + list.map(function (r) {
      var mv = '';
      if (r.prev_rank && r.value) {
        var diff = r.prev_rank - r.rank;
        mv = diff > 0 ? '<span class="mzd-mv z-up" title="Up from #' + r.prev_rank + '">▲' + diff + '</span>' : (diff < 0 ? '<span class="mzd-mv z-down" title="Down from #' + r.prev_rank + '">▼' + (-diff) + '</span>' : '');
      }
      return '<button type="button" class="mzd-row" data-drill="salesman" data-id="' + r.id + '" data-mode="' + cur + '">' +
        '<span class="mzd-rank z-r' + r.rank + '">' + (r.rank <= 3 && r.value > 0 ? ic('star', 14, 2) : '#' + r.rank) + '</span>' + avatar(r.name, r.id) +
        '<span class="z-main"><span class="z-t" style="display:block">' + esc(r.name) + ' ' + mv + '</span>' +
        '<span class="mzd-track"><span style="width:' + r.pct_of_top + '%;background:' + (cur === 'sales' ? 'var(--s1)' : 'var(--s2)') + '"></span></span></span>' +
        '<span class="z-v">' + money(r.value) + '<small>' + r.count + (cur === 'sales' ? ' inv' : ' orders') + ' · ' + r.share + '% ' + delta(r.value, r.prev).replace(/class="z-delta /, 'class="mzd-mv ') + '</small></span></button>';
    }).join('') + '</div>' + (rows.length > 8 ? '<button type="button" class="mzd-more" data-all>' + (showAll ? 'Show top 8' : 'Show all ' + rows.length) + '</button>' : '');
    x.foot.innerHTML = '<span>Click a salesman for the invoices</span>';
  };

  R.aging = function (d, body, x) {
    var max = Math.max.apply(null, d.buckets.map(function (b) { return b.value; }).concat([1]));
    var ramp = ['#fcd9a8', '#f8b26a', '#ef8a3c', '#d9601f', '#b23a12'];
    var stats = '<div class="mzd-stat"><div>Total receivable<b>' + money(d.total) + '</b></div><div>Overdue (past credit days)<b class="' + (d.overdue > 0 ? 'z-bad' : '') + '">' + money(d.overdue) + '</b></div>' +
      (d.credits ? '<div>Unapplied credits<b>' + money(d.credits) + '</b></div>' : '') + '</div>';
    var bars = '<div class="mzd-aging">' + d.buckets.map(function (b, i) {
      return '<button type="button" class="mzd-ag" data-drill="aging" data-bucket="' + b.key + '"><span>' + esc(b.label) + '</span>' +
        '<span class="z-bar"><span style="width:' + (Math.max(0, b.value) / max * 100) + '%;background:' + ramp[i] + '"></span></span>' +
        '<span class="z-amt">' + money(b.value) + '<small>' + b.customers + ' customers</small></span></button>';
    }).join('') + (d.credits ? '<button type="button" class="mzd-ag" data-drill="aging" data-bucket="credit"><span>Credits</span><span class="z-bar"><span style="width:0"></span></span><span class="z-amt">' + money(d.credits) + '<small>not allocated</small></span></button>' : '') + '</div>';
    var top = d.top_overdue && d.top_overdue.length ? '<div class="mzd-rows">' + d.top_overdue.map(function (c) {
      return '<button type="button" class="mzd-row" data-drill="customer" data-id="' + c.id + '">' + avatar(c.name, c.id) +
        '<span class="z-main"><span class="z-t" style="display:block">' + esc(c.name) + '</span></span>' +
        '<span class="z-v">' + money(c.value) + '<small><span class="mzd-badge z-b-' + (c.days > 60 ? 'critical' : (c.days > 30 ? 'serious' : 'warning')) + '">' + c.days + ' days late</span></small></span></button>';
    }).join('') + '</div>' : '<div class="mzd-empty" style="padding:14px">' + ic('check', 22) + '<div>No customer is past their credit days.</div></div>';
    // (2026-12-02) the customer list is its own column (a line on its left): its rows do not belong to the age bars beside them
    body.innerHTML = stats + '<div class="mzd-split z-sep"><div><div class="mzd-sub">By invoice age</div>' + bars + '</div><div><div class="mzd-sub">Most overdue customers</div>' + top + '</div></div>';
    x.foot.innerHTML = '<span>Click a bar or customer for details</span>' + footLink(d.url, 'Aging report');
  };

  R.customers = function (d, body, x) {
    x.hint.textContent = x.period.label + ' · sales incl. VAT';
    if (!d.rows.length) { body.innerHTML = empty('No sales in this period.'); return; }
    body.innerHTML = '<div class="mzd-rows">' + d.rows.map(function (c) {
      return '<button type="button" class="mzd-row" data-drill="customer" data-id="' + c.id + '">' + avatar(c.name, c.id) +
        '<span class="z-main"><span class="z-t" style="display:block">' + esc(c.name) + '</span><span class="z-m" style="display:block">' + c.count + ' invoices · ' + c.share + '% of sales' + (Math.abs(c.balance) >= 0.005 ? ' · due ' + money(c.balance) : '') + '</span></span>' +
        '<span class="z-v">' + money(c.value) + '<small>' + delta(c.value, c.prev).replace(/class="z-delta /, 'class="mzd-mv ') + '</small></span></button>';
    }).join('') + '</div>';
  };

  R.products = function (d, body, x) {
    x.hint.textContent = x.period.label + ' · value before VAT';
    if (!d.rows.length) { body.innerHTML = empty('No products sold in this period.'); return; }
    var max = Math.max.apply(null, d.rows.map(function (r) { return r.value; }).concat([1]));
    body.innerHTML = '<div class="mzd-rows">' + d.rows.map(function (p, i) {
      return '<button type="button" class="mzd-row" data-drill="product" data-id="' + p.id + '"><span class="mzd-rank z-r' + (i + 1) + '">#' + (i + 1) + '</span>' +
        '<span class="z-main"><span class="z-t" style="display:block">' + esc(p.name) + '</span>' +
        '<span class="mzd-track"><span style="width:' + (p.value / max * 100) + '%;background:#1baf7a"></span></span>' +
        '<span class="z-m" style="display:block;margin-top:3px">' + p.customers + ' customers · ' + p.count + ' invoices</span></span>' +
        '<span class="z-v">' + money(p.value) + '</span></button>';
    }).join('') + '</div>';
  };

  R.inactive = function (d, body, x) {
    if (!d.rows.length) { body.innerHTML = '<div class="mzd-allgood"><span class="z-ring">' + ic('check', 24, 2.6) + '</span><span style="color:var(--muted);font-size:.8rem">Every customer from this year bought in the last 30 days.</span></div>'; return; }
    body.innerHTML = '<div class="mzd-rows">' + d.rows.map(function (c) {
      return '<button type="button" class="mzd-row" data-drill="customer" data-id="' + c.id + '">' + avatar(c.name, c.id) +
        '<span class="z-main"><span class="z-t" style="display:block">' + esc(c.name) + '</span><span class="z-m" style="display:block">Last bought ' + esc(c.last) + ' · ' + money(c.value) + ' in 12 months</span></span>' +
        '<span class="z-v"><span class="mzd-badge z-b-' + (c.days > 90 ? 'critical' : (c.days > 60 ? 'serious' : 'warning')) + '">' + c.days + ' days</span></span></button>';
    }).join('') + '</div>';
    x.foot.innerHTML = '<span>Worth a call — sorted by 12-month value</span>';
  };

  R.cheques = function (d, body, x) {
    var cur = pickTab('cheques', ['due', 'overdue']);
    x.tools.innerHTML = tabs('cheques', [['due', 'Next 7 days (' + d.due.length + ')'], ['overdue', 'Past date (' + d.overdue.length + ')']], cur);
    var rows = d[cur] || [];
    var stats = cur === 'due'
      ? '<div class="mzd-stat"><div>Inward<b class="z-in">' + money(d.due_in) + '</b></div><div>Outward<b class="z-out">' + money(d.due_out) + '</b></div><div>Net<b>' + money(d.due_in - d.due_out) + '</b></div></div>'
      : '<div class="mzd-stat"><div>Inward<b class="z-in">' + money(d.over_in) + '</b></div><div>Outward<b class="z-out">' + money(d.over_out) + '</b></div></div>';
    if (!rows.length) { body.innerHTML = stats + empty(cur === 'due' ? 'No cheques due in the next 7 days.' : 'No pending cheque is past its date.'); x.foot.innerHTML = footLink(d.url, 'PDC list'); return; }
    body.innerHTML = stats + '<div class="mzd-scroll"><table class="mzd-tbl"><thead><tr><th>Type</th><th>Cheque</th><th>Date</th><th>Party</th><th>Reference</th><th class="z-num">Inward</th><th class="z-num">Outward</th><th>Due</th></tr></thead><tbody>' +
      rows.map(function (c) {
        var due = c.days === 0 ? '<span class="mzd-badge z-b-critical">Today</span>' : (c.days === 1 ? '<span class="mzd-badge z-b-serious">Tomorrow</span>' : (c.days < 0 ? '<span class="mzd-badge z-b-critical">' + (-c.days) + ' days ago</span>' : '<span class="mzd-badge z-b-info">in ' + c.days + ' days</span>'));
        return '<tr><td class="z-' + c.direction + '" style="font-weight:600">' + esc(c.type) + '</td><td>' + esc(c.cheque_no) + '</td><td style="white-space:nowrap">' + esc(c.date) + '</td><td>' + esc(c.party) + '</td><td>' + esc(c.reference || '') + '</td>' +
          '<td class="z-num z-in">' + (c.direction === 'in' ? money(c.amount) : '–') + '</td><td class="z-num z-out">' + (c.direction === 'out' ? money(c.amount) : '–') + '</td><td>' + due + '</td></tr>';
      }).join('') + '</tbody></table></div>';
    x.foot.innerHTML = '<span>' + rows.length + ' cheque' + (rows.length > 1 ? 's' : '') + (rows.length >= 100 ? ' (first 100)' : '') + '</span>' + footLink(d.url, 'PDC list');
  };

  R.slow = function (d, body, x) {
    if (!d.rows.length) { body.innerHTML = empty('No item history yet.'); return; }
    body.innerHTML = '<div class="mzd-rows">' + d.rows.map(function (p) {
      var tone = p.days === null ? 'muted' : (p.days > 180 ? 'critical' : (p.days > 90 ? 'serious' : (p.days > 30 ? 'warning' : 'good')));
      return '<div class="mzd-row"><span class="mzd-av" style="background:var(--soft);color:var(--ink-2)">' + ic('box', 15) + '</span>' +
        '<span class="z-main"><span class="z-t" style="display:block">' + esc(p.name) + '</span><span class="z-m" style="display:block">Last sold ' + esc(p.last || 'never') + ' · qty ' + qty(p.qty) + '</span></span>' +
        '<span class="z-v"><span class="mzd-badge z-b-' + tone + '">' + (p.days === null ? 'never' : p.days + ' days') + '</span></span></div>';
    }).join('') + '</div>';
  };

  R.recent = function (d, body, x) {
    var opts = [];
    if (d.sales) { opts.push(['sales', 'Invoices']); }
    if (d.orders) { opts.push(['orders', 'Sales orders']); }
    var cur = pickTab('recent', opts.map(function (o) { return o[0]; }));
    if (opts.length > 1) { x.tools.innerHTML = tabs('recent', opts, cur); }
    x.hint.textContent = 'Latest 10, any status';
    var rows = d[cur] || [];
    if (!rows.length) { body.innerHTML = empty('Nothing yet.'); return; }
    body.innerHTML = '<div class="mzd-scroll"><table class="mzd-tbl"><thead><tr><th>' + (cur === 'sales' ? 'Invoice' : 'Order') + '</th><th>Date</th><th>Customer</th><th>By</th><th>Status</th><th class="z-num">Amount</th></tr></thead><tbody>' +
      rows.map(function (r) {
        return '<tr class="' + (r.url ? 'z-click' : '') + '"' + (r.url ? ' data-href="' + esc(r.url) + '"' : '') + '><td style="font-weight:600;color:var(--accent)">' + esc(r.no) + '</td>' +
          '<td style="white-space:nowrap" title="' + esc(r.ago || '') + '">' + esc(r.date) + '</td><td>' + esc(r.party || '') + '</td><td>' + esc(r.user || '') + '</td>' +
          '<td><span class="mzd-badge z-b-' + r.tone + '">' + esc(r.status) + '</span></td><td class="z-num" style="font-weight:600">' + money(r.value) + '</td></tr>';
      }).join('') + '</tbody></table></div>';
    var all = C.links.filter(function (l) { return l.label === (cur === 'sales' ? 'Invoices' : 'Sales orders'); })[0];
    x.foot.innerHTML = '<span>Click a row to open it</span>' + (all ? footLink(all.url, 'View all') : '');
  };

  R.tasks = function (d, body, x) {
    var groups = d.groups || [];
    if (!groups.length) { card('tasks').style.display = 'none'; layoutGrid(); return; }
    body.innerHTML = '<div class="mzd-rows">' + groups.map(function (g) {
      var tasks = (g.activities || []).reduce(function (a, b) { return a + (b.task_count || 0); }, 0);
      return '<div class="mzd-row">' + avatar(g.group_name, g.group_id) + '<span class="z-main"><span class="z-t" style="display:block">' + esc(g.group_name) + '</span>' +
        '<span class="z-m" style="display:block">' + g.activity_count + ' activities · ' + tasks + ' tasks</span></span></div>';
    }).join('') + '</div>';
  };

  // ---------- drill-down drawer ----------
  var drillStack = [];
  function drill(type, params, push) {
    var dr = $('#mzd-drawer');
    dr.classList.add('z-open'); dr.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
    if (push !== false) { drillStack.push([type, params]); }
    $('#mzd-back').style.display = drillStack.length > 1 ? '' : 'none';
    $('#mzd-dt').textContent = 'Loading…';
    $('#mzd-dlink').style.display = 'none';
    $('#mzd-dc').innerHTML = skeleton(8);
    var q = Object.keys(params).map(function (k) { return encodeURIComponent(k) + '=' + encodeURIComponent(params[k]); }).join('&');
    fetch(C.drillUrl + '/' + type + '?' + query(q), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
      .then(function (r) { return r.json().then(function (j) { if (!r.ok) { throw new Error(j.error || j.message || 'Could not load the details.'); } return j; }); })
      .then(drawDrill)
      .catch(function (e) { $('#mzd-dt').textContent = 'Details'; $('#mzd-dc').innerHTML = '<div class="mzd-empty mzd-err">' + esc(e.message) + '</div>'; });
  }
  function fmtCell(v, kind) {
    if (v === null || v === undefined || v === '') { return '<span style="color:var(--muted)">–</span>'; }
    if (kind === 'money') { return money(v); }
    if (kind === 'qty') { return qty(v); }
    if (kind === 'count') { return esc(v); }
    return esc(v);
  }
  function drawDrill(d) {
    $('#mzd-dt').textContent = d.title;
    var link = $('#mzd-dlink');
    if (d.link && d.link.url) { link.href = d.link.url; link.innerHTML = esc(d.link.label) + ' ' + ic('ext', 13); link.style.display = ''; }
    var h = '<div class="z-sumrow">' + (d.summary || []).map(function (s) { return '<div>' + esc(s[0]) + '<b>' + fmtCell(s[1], s[2]) + '</b></div>'; }).join('') + '</div>';
    if (d.subtitle) { h += '<div class="mzd-sub">' + esc(d.subtitle) + '</div>'; }
    if (!d.rows || !d.rows.length) { h += empty('Nothing to show.'); }
    else {
      h += '<table class="mzd-tbl"><thead><tr>' + d.columns.map(function (c) { return '<th class="' + (c[1] === 'text' ? '' : (c[1] === 'date' ? 'z-nowrap' : 'z-num')) + '">' + esc(c[0]) + '</th>'; }).join('') + '</tr></thead><tbody>' +
        d.rows.map(function (r) {
          var attr = r.url ? ' class="z-click" data-href="' + esc(r.url) + '"' : (r.drill ? ' class="z-click" data-sub="' + esc(r.drill[0]) + '" data-id="' + esc(r.drill[1]) + '"' : '');
          return '<tr' + attr + '>' + r.cells.map(function (v, i) { var k = d.columns[i][1]; return '<td class="' + (k === 'text' ? '' : (k === 'date' ? 'z-nowrap' : 'z-num')) + '"' + (i === 0 && (r.url || r.drill) ? ' style="font-weight:600;color:var(--accent)"' : '') + '>' + fmtCell(v, k) + '</td>'; }).join('') + '</tr>';
        }).join('') + '</tbody></table>';
    }
    if (d.more) { h += '<div class="z-note">' + esc(d.more) + '</div>'; }
    $('#mzd-dc').innerHTML = h;
  }
  function closeDrawer() {
    var dr = $('#mzd-drawer'); dr.classList.remove('z-open'); dr.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = ''; drillStack = [];
  }

  // ---------- jump box ----------
  var palIdx = 0;
  function openPal() { $('#mzd-pal').classList.add('z-open'); var q = $('#mzd-pal-q'); q.value = ''; palList(''); setTimeout(function () { q.focus(); }, 10); }
  function closePal() { $('#mzd-pal').classList.remove('z-open'); }
  function palList(q) {
    q = q.toLowerCase().trim();
    var all = (C.actions || []).map(function (a) { return { label: 'New ' + a.label.toLowerCase(), group: 'Create', url: a.url }; }).concat(C.links || []);
    var hits = all.filter(function (l) { return !q || (l.label + ' ' + l.group).toLowerCase().indexOf(q) >= 0; }).slice(0, 14);
    palIdx = 0;
    $('#mzd-pal-list').innerHTML = hits.length ? hits.map(function (l, i) { return '<li class="' + (i === 0 ? 'z-on' : '') + '"><a href="' + esc(l.url) + '">' + esc(l.label) + '<small>' + esc(l.group) + '</small></a></li>'; }).join('') : '<li style="padding:12px;color:var(--muted);font-size:.85rem">No page matches.</li>';
  }

  // ---------- customize ----------
  function renderCust() {
    var html = '';
    if (C.endpoints.kpis) { html += '<label style="color:var(--muted)"><input type="checkbox" checked disabled> Key figures</label>'; }
    html += ordered().map(function (ep) {
      return '<label><input type="checkbox" data-show="' + ep + '"' + (state.hidden.indexOf(ep) < 0 ? ' checked' : '') + '> ' + esc(CARDS[ep].title) + '</label>';
    }).join('');
    $('#mzd-cust-list').innerHTML = html;
    if (C.settingsUrl) { $('#mzd-admin').href = C.settingsUrl; $('#mzd-admin').style.display = ''; }
    $('#mzd-classic').href = C.classicUrl;
  }

  // ---------- drag to reorder ----------
  var dragEl = null;
  function wireDrag() {
    $$('.mzd-card .z-grip').forEach(function (g) {
      g.addEventListener('dragstart', function (e) {
        dragEl = g.closest('.mzd-card'); dragEl.classList.add('z-dragging');
        e.dataTransfer.effectAllowed = 'move';
        try { e.dataTransfer.setData('text/plain', dragEl.getAttribute('data-ep')); e.dataTransfer.setDragImage(dragEl, 20, 20); } catch (x) {}
      });
      g.addEventListener('dragend', function () {
        if (dragEl) { dragEl.classList.remove('z-dragging'); }
        $$('.mzd-card.z-over').forEach(function (c) { c.classList.remove('z-over'); });
        dragEl = null;
        state.order = $$('.mzd-card').map(function (c) { return c.getAttribute('data-ep'); });
        store('order', state.order);
      });
    });
    $$('.mzd-card').forEach(function (c) {
      c.addEventListener('dragover', function (e) {
        if (!dragEl || dragEl === c) { return; }
        e.preventDefault();
        try { e.dataTransfer.dropEffect = 'move'; } catch (x) {}
        $$('.mzd-card.z-over').forEach(function (o) { if (o !== c) { o.classList.remove('z-over'); } });
        c.classList.add('z-over');
      });
      c.addEventListener('dragleave', function () { c.classList.remove('z-over'); });
      c.addEventListener('drop', function (e) {
        e.preventDefault(); c.classList.remove('z-over');
        if (!dragEl || dragEl === c) { return; }
        var grid = $('#mzd-grid'), cards = $$('.mzd-card', grid);
        if (cards.indexOf(dragEl) < cards.indexOf(c)) { grid.insertBefore(dragEl, c.nextSibling); } else { grid.insertBefore(dragEl, c); }
        layoutGrid();
        if (state.charts.trend) { state.charts.trend.resize(); }
      });
    });
  }

  function savePeriod() { store('period', state.period); store('from', state.from); store('to', state.to); }

  // ---------- events ----------
  document.addEventListener('click', function (e) {
    var t = e.target;
    var b;
    if ((b = t.closest('#mzd-period button'))) {
      var p = b.getAttribute('data-p');
      state.period = p; setPeriodUI();
      if (p !== 'custom') { savePeriod(); refreshAll(false); }
      return;
    }
    if (t.closest('#mzd-apply')) {
      var f = $('#mzd-from').value, to = $('#mzd-to').value;
      if (!f || !to) { return; }
      state.from = f; state.to = to; savePeriod(); refreshAll(false); return;
    }
    if (t.closest('#mzd-refresh')) { refreshAll(true); return; }
    if (t.closest('#mzd-jump')) { openPal(); return; }
    if (t.closest('#mzd-customize')) { renderCust(); $('#mzd-cust').classList.add('z-open'); return; }
    if (t.closest('[data-cclose]')) { $('#mzd-cust').classList.remove('z-open'); return; }
    if (t.closest('#mzd-reset')) {
      state.order = []; state.hidden = []; state.collapsed = [];
      store('order', []); store('hidden', []); store('collapsed', []);
      buildGrid(); renderCust(); refreshAll(false); return;
    }
    if (t.closest('[data-close]')) { closeDrawer(); return; }
    if (t.closest('#mzd-back')) { drillStack.pop(); var prev = drillStack[drillStack.length - 1]; if (prev) { drill(prev[0], prev[1], false); } return; }
    if (t === $('#mzd-pal')) { closePal(); return; }
    if ((b = t.closest('[data-retry]'))) { var ep = b.getAttribute('data-retry'); if (ep === 'kpis') { $('#mzd-kpis').innerHTML = ''; loadKpis(true); } else { loadCard(ep, true); } return; }
    if ((b = t.closest('[data-fold]'))) {
      var c = b.closest('.mzd-card'), k = c.getAttribute('data-ep');
      c.classList.toggle('z-collapsed');
      state.collapsed = state.collapsed.filter(function (x) { return x !== k; });
      if (c.classList.contains('z-collapsed')) { state.collapsed.push(k); }
      store('collapsed', state.collapsed); return;
    }
    if ((b = t.closest('[data-tab]'))) {
      var parts = b.getAttribute('data-tab').split(':');
      state.tabs[parts[0]] = parts[1]; store('tabs', state.tabs);
      var cb = card(parts[0]); if (cb) { $('[data-body]', cb).removeAttribute('data-all'); }
      draw(parts[0]); return;
    }
    if ((b = t.closest('[data-all]')) && b.classList.contains('mzd-more')) {
      var body = b.closest('[data-body]');
      body.setAttribute('data-all', body.getAttribute('data-all') === '1' ? '0' : '1');
      draw(b.closest('.mzd-card').getAttribute('data-ep')); return;
    }
    if ((b = t.closest('[data-drill]'))) {
      var type = b.getAttribute('data-drill'), params = {};
      if (b.hasAttribute('data-id')) { params.id = b.getAttribute('data-id'); }
      if (b.hasAttribute('data-mode')) { params.mode = b.getAttribute('data-mode'); }
      if (b.hasAttribute('data-bucket')) { params.bucket = b.getAttribute('data-bucket'); }
      drill(type, params); return;
    }
    if ((b = t.closest('tr[data-sub]'))) { drill(b.getAttribute('data-sub'), { id: b.getAttribute('data-id') }); return; }
    if ((b = t.closest('tr[data-href]')) && !t.closest('a')) {
      var href = b.getAttribute('data-href');
      if (e.ctrlKey || e.metaKey) { window.open(href, '_blank'); } else { window.location.href = href; }
    }
  });

  document.addEventListener('change', function (e) {
    var cb = e.target.closest('[data-show]');
    if (!cb) { return; }
    var ep = cb.getAttribute('data-show');
    state.hidden = state.hidden.filter(function (x) { return x !== ep; });
    if (!cb.checked) { state.hidden.push(ep); }
    store('hidden', state.hidden);
    var c = card(ep);
    if (c) { c.style.display = cb.checked ? '' : 'none'; if (cb.checked) { loadCard(ep, false); } }
    layoutGrid();
  });

  document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && (e.key === 'k' || e.key === 'K')) { e.preventDefault(); openPal(); return; }
    if (e.key === 'Escape') { closePal(); closeDrawer(); $('#mzd-cust').classList.remove('z-open'); return; }
    if ($('#mzd-pal').classList.contains('z-open')) {
      var items = $$('#mzd-pal-list li');
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault();
        if (!items.length) { return; }
        items[palIdx] && items[palIdx].classList.remove('z-on');
        palIdx = (palIdx + (e.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length;
        items[palIdx].classList.add('z-on'); items[palIdx].scrollIntoView({ block: 'nearest' });
      } else if (e.key === 'Enter') {
        var a = items[palIdx] && items[palIdx].querySelector('a');
        if (a) { e.preventDefault(); window.location.href = a.href; }
      }
    }
  });
  $('#mzd-pal-q').addEventListener('input', function () { palList(this.value); });

  // ---------- go ----------
  greet();
  renderActions();
  setPeriodUI();
  buildGrid();
  if (!C.endpoints.kpis) { $('#mzd-kpis').style.display = 'none'; }
  refreshAll(false);
  setInterval(tick, 30000);
  var rz;
  window.addEventListener('resize', function () { clearTimeout(rz); rz = setTimeout(function () { layoutGrid(); layoutKpis(); }, 120); });
  setInterval(function () { if (!document.hidden) { refreshAll(false); } }, (Number(C.refreshSeconds) || 300) * 1000);
  document.addEventListener('visibilitychange', function () {
    if (!document.hidden && lastUpdated && Date.now() - lastUpdated.getTime() > (Number(C.refreshSeconds) || 300) * 1000) { refreshAll(false); }
  });
})();
</script>
@endsection
