@extends('layouts.layout')
@section('content')
{{-- (2026-12-12) Production planner. The open production orders laid out on the days and lines of each production
     location (App\Services\ProductionScheduler): timeline, month calendar, list, and the plan history (sales order
     lines → production orders). Urgent / high orders go first and the rest move; orders of the same product run
     together; an order dragged to a day stays there. Insights on the right; the schedule report can be shared.
     Data: production-plan/board (JSON). MobizErpController::productionPlanner_*(). --}}
@include('partials.mz-style')
<style>
  .pp { --pp-ink:#1e1b4b; --pp-ink2:#272366; --pp-acc:#4f46e5; --pp-lav:#a5a0ff; --pp-line:#e8e8ef; --pp-soft:#f6f6fb; --pp-muted:#6b6a85;
        --pp-red:#dc2626; --pp-red-soft:#fdecec; --pp-amber:#b45309; --pp-amber-soft:#fff4e0; --pp-green:#0e7c6b; --pp-green-soft:#e3f6f2; }
  .pp-hero { position:relative; overflow:hidden; border-radius:16px; padding:18px 20px 16px; margin-bottom:10px; color:#fff;
             background:linear-gradient(135deg, var(--pp-ink) 0%, var(--pp-ink2) 100%); }
  .pp-hero svg.dec { position:absolute; right:0; top:0; height:100%; width:60%; pointer-events:none; opacity:.9; }
  .pp-hero .top { position:relative; display:flex; flex-wrap:wrap; gap:10px 16px; align-items:flex-start; justify-content:space-between; }
  .pp-hero h1 { margin:0; font-size:1.3rem; font-weight:700; color:#fff !important; letter-spacing:.01em; }
  .pp-hero p { margin:3px 0 0; font-size:.83rem; color:#c9c6f5 !important; }
  .pp-hero .acts { display:flex; flex-wrap:wrap; gap:8px; }
  .pp-hb { display:inline-flex; align-items:center; gap:6px; height:34px; padding:0 13px; border-radius:10px; font-size:.8rem; font-weight:600; cursor:pointer;
           background:rgba(255,255,255,.12); border:1px solid rgba(255,255,255,.26); color:#fff !important; text-decoration:none !important; }
  .pp-hb:hover { background:rgba(255,255,255,.22); }
  .pp-hb.solid { background:#fff; color:var(--pp-ink) !important; border-color:#fff; }
  .pp-kpis { position:relative; display:grid; grid-template-columns:repeat(7, minmax(0,1fr)); gap:10px; margin-top:14px; }
  @media (max-width:1100px) { .pp-kpis { grid-template-columns:repeat(4, minmax(0,1fr)); } }
  .pp-kpi { background:rgba(255,255,255,.08); border:1px solid rgba(165,160,255,.25); border-radius:12px; padding:9px 12px; backdrop-filter:blur(2px); }
  .pp-kpi span { display:block; font-size:.66rem; font-weight:700; color:#bdb9ef; letter-spacing:.03em; }
  .pp-kpi b { display:block; font-size:1.25rem; font-weight:800; color:#fff; margin-top:1px; }
  .pp-kpi b small { font-size:.72rem; font-weight:600; color:#bdb9ef; margin-left:3px; }
  .pp-kpi .meter { height:4px; border-radius:4px; background:rgba(255,255,255,.12); margin-top:6px; overflow:hidden; }
  .pp-kpi .meter i { display:block; height:100%; border-radius:4px; background:linear-gradient(90deg, #7c6cff, #a5a0ff); }
  .pp-kpi.bad b { color:#ffb4b4; } .pp-kpi.warn b { color:#ffd58a; }
  button.pp-kpi, a.pp-kpi { text-align:left; font:inherit; color:inherit; cursor:pointer; text-decoration:none; transition:background .15s, border-color .15s; }
  button.pp-kpi:hover, a.pp-kpi:hover { background:rgba(255,255,255,.16); border-color:rgba(165,160,255,.6); }
  button.pp-kpi:focus-visible, a.pp-kpi:focus-visible { outline:2px solid #a5a0ff; outline-offset:2px; }
  .pp-kpi.on { background:rgba(255,255,255,.22); border-color:#a5a0ff; box-shadow:inset 0 -3px 0 #a5a0ff; }
  .pp-kpi em { display:block; font-style:normal; font-size:.62rem; color:#bdb9ef; margin-top:2px; }
  .pp-filter { display:none; align-items:center; gap:6px; margin:10px 12px 0; padding:6px 8px 6px 12px; border-radius:10px; background:#eef0ff; color:#3730a3; font-size:.8rem; font-weight:700; }
  .pp-filter.on { display:flex; }
  .pp-filter button { margin-left:auto; border:0; background:#fff; color:#3730a3; border-radius:8px; height:28px; padding:0 10px; font-size:.76rem; font-weight:800; }
  .pp-stock { border:1px solid var(--pp-line); border-radius:10px; padding:8px 10px; margin:0 0 12px; font-size:.78rem; }
  .pp-stock.ok { background:var(--pp-green-soft); border-color:#c6ebdc; color:var(--pp-green); }
  .pp-stock.bad { background:var(--pp-red-soft); border-color:#f6d0d0; color:#991b1b; }
  .pp-log { list-style:none; margin:0; padding:0 0 0 14px; border-left:2px solid var(--pp-line); font-size:.76rem; }
  .pp-log li { position:relative; padding:0 0 9px 4px; color:var(--pp-ink); }
  .pp-log li::before { content:''; position:absolute; left:-20px; top:4px; width:10px; height:10px; border-radius:50%; background:#c7c4f5; border:2px solid #fff; }
  .pp-log li.late::before { background:#ef4444; } .pp-log li.on_time::before { background:#0e7c6b; } .pp-log li.moved::before { background:#e0891b; }
  .pp-log small { display:block; color:var(--pp-muted); }
  .pp-slip { color:#b45309; font-weight:800; font-size:.7rem; }
  .pp-stock ul { margin:4px 0 0; padding-left:18px; color:var(--pp-ink); } .pp-stock small { color:var(--pp-muted); }

  .pp-wrap { display:grid; grid-template-columns:minmax(0,1fr) 320px; gap:10px; }
  @media (max-width:1250px) { .pp-wrap { grid-template-columns:minmax(0,1fr); } }
  .pp-card { background:#fff; border:1px solid var(--pp-line); border-radius:14px; }
  .pp-bar { display:flex; flex-wrap:wrap; align-items:center; gap:8px; padding:10px 12px; border-bottom:1px solid var(--pp-line); }
  .pp-tabs { display:inline-flex; background:var(--pp-soft); border:1px solid var(--pp-line); border-radius:10px; padding:3px; }
  .pp-tabs button { border:0; background:none; height:30px; padding:0 12px; border-radius:8px; font-size:.8rem; font-weight:700; color:var(--pp-muted); }
  .pp-tabs button.on { background:#fff; color:var(--pp-ink); box-shadow:0 1px 3px rgba(30,27,75,.12); }
  .pp-nav { display:inline-flex; align-items:center; gap:4px; }
  .pp-nav button, .pp-sel, .pp-btn { height:32px; border:1px solid var(--pp-line); background:#fff; border-radius:9px; padding:0 10px; font-size:.8rem; font-weight:600; color:var(--pp-ink); }
  .pp-nav .lbl { font-weight:800; font-size:.86rem; color:var(--pp-ink); min-width:150px; text-align:center; }
  .pp-btn.pri { background:var(--pp-ink); color:#fff; border-color:var(--pp-ink); }
  .pp-btn:disabled { opacity:.55; }
  .pp-legend { margin-left:auto; display:flex; gap:10px; font-size:.72rem; color:var(--pp-muted); flex-wrap:wrap; }
  .pp-legend i { display:inline-block; width:10px; height:10px; border-radius:3px; margin-right:4px; vertical-align:-1px; }

  .pp-banner { margin:10px 12px 0; border-radius:10px; padding:9px 12px; font-size:.82rem; display:flex; gap:10px; align-items:center; flex-wrap:wrap; }
  .pp-banner.info { background:#eef0ff; color:#3730a3; border:1px solid #d9dcfb; }
  .pp-banner.err { background:var(--pp-red-soft); color:#991b1b; border:1px solid #f6d0d0; }
  .pp-banner .pp-btn { margin-left:auto; }

  /* timeline */
  .pp-tl { overflow:auto; position:relative; max-height:calc(100vh - 290px); }
  .pp-grid { position:relative; }
  .pp-hrow { display:flex; position:sticky; top:0; z-index:4; background:#fff; border-bottom:1px solid var(--pp-line); }
  .pp-lab { flex:0 0 190px; position:sticky; left:0; z-index:3; background:#fff; border-right:1px solid var(--pp-line); padding:6px 10px; }
  .pp-hrow .pp-lab { z-index:5; font-size:.66rem; font-weight:800; color:var(--pp-muted); display:flex; align-items:flex-end; }
  .pp-day { flex:0 0 var(--cw); text-align:center; padding:5px 0 4px; font-size:.68rem; color:var(--pp-muted); border-right:1px solid #f1f1f6; }
  .pp-day b { display:block; font-size:.82rem; color:var(--pp-ink); }
  .pp-day.off { background:repeating-linear-gradient(135deg, #fafafd 0 6px, #f3f3f8 6px 12px); }
  .pp-day.today b { color:#fff; background:var(--pp-acc); border-radius:7px; display:inline-block; min-width:24px; padding:1px 4px; }
  .pp-lochead { display:flex; border-bottom:1px solid var(--pp-line); background:#fbfbfe; }
  .pp-lochead .pp-lab { background:#fbfbfe; font-weight:800; font-size:.8rem; color:var(--pp-ink); display:flex; align-items:center; gap:6px; }
  .pp-lochead .pp-lab small { font-weight:600; color:var(--pp-muted); }
  .pp-util { flex:0 0 var(--cw); border-right:1px solid #f1f1f6; padding:5px 3px; display:flex; align-items:flex-end; justify-content:center; height:34px; }
  .pp-util i { display:block; width:44%; border-radius:3px 3px 0 0; min-height:2px; }
  .pp-util span { position:absolute; font-size:.58rem; color:var(--pp-muted); transform:translateY(-16px); }
  .pp-lrow { display:flex; position:relative; border-bottom:1px solid #f1f1f6; }
  .pp-lrow .pp-lab { font-size:.74rem; color:var(--pp-muted); font-weight:700; }
  .pp-cells { display:flex; position:relative; }
  .pp-cell { flex:0 0 var(--cw); border-right:1px solid #f4f4f8; }
  .pp-cell.off { background:repeating-linear-gradient(135deg, #fcfcfe 0 6px, #f6f6fa 6px 12px); }
  .pp-cell.drop { background:#eef0ff; }
  .pp-now { position:absolute; top:0; bottom:0; width:2px; background:var(--pp-acc); opacity:.5; z-index:2; pointer-events:none; }
  .pp-b { position:absolute; height:24px; border-radius:7px; padding:0 7px; display:flex; align-items:center; gap:5px; font-size:.7rem; font-weight:700; color:#fff; cursor:grab;
          white-space:nowrap; overflow:hidden; box-shadow:0 1px 2px rgba(30,27,75,.18); z-index:1; user-select:none; touch-action:none; }
  .pp-b:hover { box-shadow:0 3px 10px rgba(30,27,75,.28); z-index:3; }
  .pp-b.p0 { background:linear-gradient(90deg, #4f46e5, #6d5dfc); }
  .pp-b.p1 { background:linear-gradient(90deg, #c2620a, #e0891b); }
  .pp-b.p2 { background:linear-gradient(90deg, #c81e1e, #ef4444); }
  .pp-b .prog { position:absolute; left:0; bottom:0; height:3px; background:rgba(255,255,255,.75); }
  .pp-b.late { outline:2px solid #ef4444; outline-offset:1px; }
  .pp-b.batch { border-left:4px solid #a5f3d0; }
  .pp-b.hl { animation:ppPulse 1s ease-in-out 3; }
  .pp-b.drag { opacity:.75; cursor:grabbing; z-index:10; }
  @keyframes ppPulse { 50% { box-shadow:0 0 0 5px rgba(165,160,255,.65); } }
  .pp-b .ic { font-size:12px; opacity:.95; }

  /* calendar */
  .pp-cal { display:grid; grid-template-columns:repeat(7, minmax(0,1fr)); }
  .pp-cal .wd { font-size:.68rem; font-weight:800; color:var(--pp-muted); padding:8px 10px; border-bottom:1px solid var(--pp-line); }
  .pp-cd { min-height:118px; border-right:1px solid #f1f1f6; border-bottom:1px solid #f1f1f6; padding:6px 6px 8px; }
  .pp-cd.out { background:#fbfbfd; } .pp-cd.out .dn { color:#c3c2d3; }
  .pp-cd .dn { font-size:.76rem; font-weight:800; color:var(--pp-ink); display:flex; justify-content:space-between; align-items:center; }
  .pp-cd.today .dn b { background:var(--pp-acc); color:#fff; border-radius:7px; padding:1px 6px; }
  .pp-cd .ld { font-size:.6rem; font-weight:700; color:var(--pp-muted); }
  .pp-chip { display:block; margin-top:4px; padding:3px 6px; border-radius:6px; font-size:.68rem; font-weight:700; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; cursor:pointer; border-left:3px solid; }
  .pp-chip.p0 { background:#eef0ff; color:#3730a3; border-color:#4f46e5; }
  .pp-chip.p1 { background:var(--pp-amber-soft); color:#92400e; border-color:#e0891b; }
  .pp-chip.p2 { background:var(--pp-red-soft); color:#991b1b; border-color:#ef4444; }
  .pp-more { font-size:.66rem; color:var(--pp-acc); font-weight:700; margin-top:3px; cursor:pointer; }

  /* list / history */
  .pp-t { width:100%; border-collapse:collapse; font-size:.8rem; }
  .pp-t th { position:sticky; top:0; background:#f8f9fc; color:var(--pp-muted); font-size:.64rem; font-weight:800; letter-spacing:.04em; text-transform:uppercase; padding:8px 10px; border-bottom:1px solid var(--pp-line); text-align:left; white-space:nowrap; z-index:1; }
  .pp-t td { padding:8px 10px; border-bottom:1px solid #f1f3f8; vertical-align:middle; }
  .pp-t tr.c { cursor:pointer; } .pp-t tr.c:hover td { background:#fafaff; }
  .pp-t .n { text-align:right; white-space:nowrap; }
  .pp-t small { color:var(--pp-muted); }
  .pp-pill { display:inline-block; padding:2px 8px; border-radius:999px; font-size:.68rem; font-weight:800; white-space:nowrap; }
  .pp-pill.p0 { background:#eef0ff; color:#3730a3; } .pp-pill.p1 { background:var(--pp-amber-soft); color:#92400e; } .pp-pill.p2 { background:var(--pp-red-soft); color:#991b1b; }
  .pp-pill.ok { background:var(--pp-green-soft); color:var(--pp-green); } .pp-pill.bad { background:var(--pp-red-soft); color:#991b1b; }
  .pp-pill.mid { background:var(--pp-amber-soft); color:#92400e; } .pp-pill.mute { background:#f1f1f5; color:#6b6a85; } .pp-pill.blue { background:#eef0ff; color:#3730a3; }
  .pp-scroll { overflow:auto; max-height:calc(100vh - 290px); }
  .pp-hist-bar { display:flex; gap:8px; align-items:center; padding:10px 12px; flex-wrap:wrap; }
  .pp-hist-bar input { height:32px; border:1px solid var(--pp-line); border-radius:9px; padding:0 10px; font-size:.8rem; }

  /* insights */
  .pp-ins { padding:12px; display:flex; flex-direction:column; gap:8px; max-height:calc(100vh - 200px); overflow:auto; }
  .pp-ins h3 { font-size:.86rem; font-weight:800; color:var(--pp-ink); margin:0 0 2px; display:flex; align-items:center; gap:7px; }
  .pp-ins h3 .spark { width:22px; height:22px; border-radius:7px; display:inline-flex; align-items:center; justify-content:center; background:linear-gradient(135deg, #4f46e5, #a5a0ff); color:#fff; font-size:13px; }
  .pp-in { border:1px solid var(--pp-line); border-radius:12px; padding:9px 11px 10px; cursor:pointer; position:relative; padding-left:38px; }
  .pp-in:hover { border-color:#c7c4f5; background:#fcfcff; }
  .pp-in .ico { position:absolute; left:10px; top:10px; width:20px; height:20px; border-radius:6px; display:flex; align-items:center; justify-content:center; font-size:13px; }
  .pp-in b { display:block; font-size:.78rem; color:var(--pp-ink); line-height:1.3; }
  .pp-in p { margin:3px 0 0; font-size:.73rem; color:var(--pp-muted); line-height:1.4; }
  .pp-in a { font-size:.72rem; font-weight:800; color:var(--pp-acc) !important; }
  .pp-in.bad .ico { background:var(--pp-red-soft); color:var(--pp-red); } .pp-in.warn .ico { background:var(--pp-amber-soft); color:var(--pp-amber); }
  .pp-in.good .ico { background:var(--pp-green-soft); color:var(--pp-green); } .pp-in.info .ico { background:#eef0ff; color:var(--pp-acc); }
  .pp-empty { padding:28px 16px; text-align:center; color:var(--pp-muted); font-size:.84rem; }

  /* drawer */
  .pp-dim { position:fixed; inset:0; background:rgba(20,18,50,.35); z-index:1040; display:none; }
  .pp-dim.on { display:block; }
  .pp-dr { position:fixed; top:0; right:0; bottom:0; width:min(440px, 100vw); background:#fff; z-index:1041; transform:translateX(105%); transition:transform .2s ease; display:flex; flex-direction:column; box-shadow:-10px 0 30px rgba(30,27,75,.18); }
  .pp-dr.on { transform:none; }
  .pp-dr .hd { padding:16px 18px 14px; background:linear-gradient(135deg, var(--pp-ink), var(--pp-ink2)); color:#fff; }
  .pp-dr .hd small { color:#bdb9ef; font-weight:700; font-size:.72rem; }
  .pp-dr .hd h2 { color:#fff; font-size:1.02rem; margin:3px 0 0; font-weight:700; line-height:1.3; }
  .pp-dr .hd .x { position:absolute; right:12px; top:12px; background:rgba(255,255,255,.14); border:0; color:#fff; width:30px; height:30px; border-radius:8px; font-size:18px; }
  .pp-dr .bd { padding:14px 18px; overflow:auto; flex:1; }
  .pp-dr .ft { padding:12px 18px; border-top:1px solid var(--pp-line); display:flex; gap:8px; flex-wrap:wrap; }
  .pp-kv { display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-bottom:12px; }
  .pp-kv div { background:var(--pp-soft); border-radius:10px; padding:7px 10px; }
  .pp-kv span { display:block; font-size:.64rem; font-weight:800; color:var(--pp-muted); text-transform:uppercase; letter-spacing:.04em; }
  .pp-kv b { font-size:.84rem; color:var(--pp-ink); }
  .pp-f { margin-bottom:12px; }
  .pp-f label { display:block; font-size:.7rem; font-weight:800; color:var(--pp-muted); margin-bottom:4px; }
  .pp-f input, .pp-f textarea { width:100%; border:1px solid var(--pp-line); border-radius:9px; padding:7px 10px; font-size:.84rem; }
  .pp-f input:focus, .pp-f textarea:focus { outline:none; border-color:var(--pp-acc); box-shadow:0 0 0 3px rgba(79,70,229,.12); }
  .pp-f .row2 { display:flex; gap:8px; align-items:center; }
  .pp-seg { display:flex; gap:6px; }
  .pp-seg button { flex:1; height:34px; border-radius:9px; border:1px solid var(--pp-line); background:#fff; font-size:.8rem; font-weight:700; color:var(--pp-muted); }
  .pp-seg button.on.p0 { background:#4f46e5; border-color:#4f46e5; color:#fff; }
  .pp-seg button.on.p1 { background:#d97706; border-color:#d97706; color:#fff; }
  .pp-seg button.on.p2 { background:#dc2626; border-color:#dc2626; color:#fff; }
  .pp-impact { border-radius:10px; background:#f8f7ff; border:1px solid #e2e0fb; padding:9px 11px; font-size:.76rem; margin-bottom:12px; }
  .pp-impact b { color:var(--pp-ink); }
  .pp-impact ul { margin:5px 0 0; padding-left:16px; } .pp-impact li { margin:2px 0; color:#4b4a66; }
  .pp-help { font-size:.7rem; color:var(--pp-muted); margin-top:3px; }
  .pp-toast { position:fixed; left:50%; bottom:22px; transform:translateX(-50%) translateY(30px); background:var(--pp-ink); color:#fff; border-radius:12px; padding:10px 16px; font-size:.82rem; font-weight:600;
              box-shadow:0 12px 30px rgba(30,27,75,.35); opacity:0; transition:all .2s; z-index:1100; max-width:min(640px, calc(100vw - 32px)); }
  .pp-toast.on { opacity:1; transform:translateX(-50%); }
  .pp-modal { position:fixed; left:50%; top:50%; transform:translate(-50%,-50%); width:min(520px, calc(100vw - 32px)); background:#fff; border-radius:16px; z-index:1045; display:none; box-shadow:0 20px 50px rgba(30,27,75,.35); }
  .pp-modal.on { display:block; }
  .pp-modal .hd { padding:14px 18px; border-bottom:1px solid var(--pp-line); font-weight:800; color:var(--pp-ink); }
  .pp-modal .bd { padding:14px 18px; max-height:60vh; overflow:auto; }
  .pp-modal .ft { padding:12px 18px; border-top:1px solid var(--pp-line); display:flex; gap:8px; justify-content:flex-end; }
  .pp-days { display:flex; gap:5px; flex-wrap:wrap; }
  .pp-days label { display:inline-flex; align-items:center; gap:4px; border:1px solid var(--pp-line); border-radius:8px; padding:4px 8px; font-size:.76rem; font-weight:700; margin:0; }
  .pp-loading { padding:40px; text-align:center; color:var(--pp-muted); }
</style>

@php $locs = $locations->map(fn ($l) => ['id' => $l->id, 'name' => $l->name])->values(); @endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz pp" id="pp">
      <div class="pp-hero">
        <svg class="dec" viewBox="0 0 600 160" preserveAspectRatio="xMaxYMid slice" aria-hidden="true">
          <g fill="none" stroke="#a5a0ff">
            <circle cx="560" cy="20" r="120" stroke-opacity=".10"/><circle cx="560" cy="20" r="84" stroke-opacity=".16"/>
            <circle cx="560" cy="20" r="50" stroke-opacity=".24" stroke-dasharray="3 6"/>
          </g>
          <polyline points="0,140 140,96 260,112 380,60 600,80" fill="none" stroke="#7c6cff" stroke-opacity=".35" stroke-width="1.4"/>
          <polyline points="0,156 140,116 260,130 380,82 600,100" fill="none" stroke="#7c6cff" stroke-opacity=".14" stroke-width="1.2"/>
          <circle cx="380" cy="60" r="3" fill="#a5a0ff"/><circle cx="380" cy="60" r="9" fill="#a5a0ff" fill-opacity=".18"/><circle cx="260" cy="112" r="3" fill="#a5a0ff"/>
        </svg>
        <div class="top">
          <div><h1>Production planner</h1><p>Every open production order on the days and lines of its location — urgent first, same items run together.</p></div>
          <div class="acts">
            <button class="pp-hb" type="button" id="ppSettingsBtn"><i class="mdi mdi-tune-variant"></i> Lines &amp; days</button>
            <a class="pp-hb" id="ppReportBtn" href="{{ route('production-plan.report') }}" target="_blank"><i class="mdi mdi-file-chart-outline"></i> Schedule report</a>
            <a class="pp-hb solid" href="{{ route('production-plan.create') }}"><i class="mdi mdi-plus"></i> Plan sales orders</a>
          </div>
        </div>
        <div class="pp-kpis" id="ppKpis">
          <div class="pp-kpi"><span>Open orders</span><b>–</b></div><div class="pp-kpi"><span>Lines booked this week</span><b>–</b></div>
          <div class="pp-kpi"><span>Late risk</span><b>–</b></div><div class="pp-kpi"><span>Urgent</span><b>–</b></div>
          <div class="pp-kpi"><span>Materials short</span><b>–</b></div><div class="pp-kpi"><span>Changeovers saved</span><b>–</b></div><div class="pp-kpi"><span>Waiting to plan</span><b>–</b></div>
        </div>
      </div>

      @if(session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
      @if(session('info'))<div class="mz-alert info">{{ session('info') }}</div>@endif

      <div class="pp-wrap">
        <div class="pp-card">
          <div class="pp-bar">
            <div class="pp-tabs" id="ppTabs">
              <button type="button" data-v="timeline" class="on"><i class="mdi mdi-chart-gantt"></i> Timeline</button>
              <button type="button" data-v="calendar"><i class="mdi mdi-calendar-month-outline"></i> Calendar</button>
              <button type="button" data-v="list"><i class="mdi mdi-format-list-bulleted"></i> List</button>
              <button type="button" data-v="history"><i class="mdi mdi-history"></i> History</button>
            </div>
            <div class="pp-nav" id="ppNav">
              <button type="button" data-n="-1" aria-label="Earlier"><i class="mdi mdi-chevron-left"></i></button>
              <button type="button" data-n="0">Today</button>
              <button type="button" data-n="1" aria-label="Later"><i class="mdi mdi-chevron-right"></i></button>
              <span class="lbl" id="ppRange"></span>
            </div>
            <select class="pp-sel" id="ppLoc" aria-label="Location"><option value="">All locations</option>@foreach($locs as $l)<option value="{{ $l['id'] }}">{{ $l['name'] }}</option>@endforeach</select>
            <div class="pp-legend">
              <span><i style="background:#4f46e5"></i>Normal</span><span><i style="background:#e0891b"></i>High</span><span><i style="background:#ef4444"></i>Urgent</span>
              <span><i style="background:#fff;outline:2px solid #ef4444"></i>Late risk</span><span><i class="mdi mdi-link-variant" style="width:auto;height:auto;background:none"></i>Clubbed</span>
              <span><i class="mdi mdi-pin" style="width:auto;height:auto;background:none"></i>Kept on its day</span>
              <span><i class="mdi mdi-package-variant-remove" style="width:auto;height:auto;background:none"></i>Materials short</span>
            </div>
          </div>
          @unless($ready)
            <div class="pp-banner err"><i class="mdi mdi-database-alert-outline"></i> The planner can show the schedule, but saving priorities, pinned days and settings needs SQL 68 to be run first.</div>
          @endunless
          <div class="pp-filter" id="ppFilter"><i class="mdi mdi-filter-variant"></i> <span></span><button type="button" id="ppFilterX">Show all orders</button></div>
          <div id="ppChanges"></div>
          <div id="ppView"><div class="pp-loading">Planning…</div></div>
        </div>

        <div class="pp-card">
          <div class="pp-ins" id="ppIns">
            <h3><span class="spark"><i class="mdi mdi-creation"></i></span> Planner insights</h3>
            <div class="pp-loading">Reading the schedule…</div>
          </div>
        </div>
      </div>

      {{-- order drawer --}}
      <div class="pp-dim" id="ppDim"></div>
      <aside class="pp-dr" id="ppDr" aria-hidden="true">
        <div class="hd"><button class="x" type="button" id="ppDrX" aria-label="Close">&times;</button><small id="ppDrNo"></small><h2 id="ppDrTitle"></h2></div>
        <div class="bd" id="ppDrBody"></div>
        <div class="ft" id="ppDrFt"></div>
      </aside>

      {{-- move / settings dialog --}}
      <div class="pp-modal" id="ppModal"><div class="hd" id="ppMHd"></div><div class="bd" id="ppMBd"></div><div class="ft" id="ppMFt"></div></div>
      <div class="pp-toast" id="ppToast"></div>
    </div>
  </div>
</div>

<script>
(function () {
  const U = {
    board: @json(route('production-plan.board')), preview: @json(route('production-plan.preview')), save: @json(route('production-plan.save')),
    order: @json(url('production-plan/order')), settings: @json(route('production-plan.settings')), history: @json(route('production-plan.history')),
    report: @json(route('production-plan.report')), orderView: @json(url('production-order.view')), matReq: @json(url('material-request/orders')), create: @json(route('production-plan.create')), hist: @json(url('production-plan/order')),
  };
  const READY = @json($ready);
  const LOCS = @json($locs);
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const $ = (s, el) => (el || document).querySelector(s);
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const num = v => { const n = Number(v || 0); return n.toLocaleString('en', { maximumFractionDigits: 2 }); };
  const D = s => { const [y, m, d] = s.split('-').map(Number); return new Date(Date.UTC(y, m - 1, d)); };
  const S = d => d.toISOString().slice(0, 10);
  const add = (s, n) => { const d = D(s); d.setUTCDate(d.getUTCDate() + n); return S(d); };
  const diff = (a, b) => Math.round((D(b) - D(a)) / 86400000);
  const fmt = (s, o) => s ? D(s).toLocaleDateString('en-GB', Object.assign({ day: '2-digit', month: 'short', timeZone: 'UTC' }, o || {})) : '–';
  const wdIso = s => { const w = D(s).getUTCDay(); return w === 0 ? 7 : w; };
  const PRI = ['Normal', 'High', 'Urgent'];
  const MAT = { none: ['Not requested', 'bad'], partly: ['Partly requested', 'mid'], requested: ['Requested', 'blue'], issued: ['Issued', 'ok'], nobom: ['No materials', 'mute'] };

  const st = { view: 'timeline', loc: '', filter: '', anchor: null, data: null, hist: null, histFrom: null, histTo: null, open: null };

  async function api(url, body) {
    const r = await fetch(url, body ? { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify(body) }
                                    : { headers: { 'Accept': 'application/json' } });
    let j = {};
    try { j = await r.json(); } catch (e) {}
    if (!r.ok || j.success === false) throw new Error(j.message || (j.errors ? Object.values(j.errors).flat().join(' ') : 'The server answered ' + r.status));
    return j;
  }
  function toast(t) { const el = $('#ppToast'); el.textContent = t; el.classList.add('on'); clearTimeout(toast.t); toast.t = setTimeout(() => el.classList.remove('on'), 4200); }

  /* ── range ──────────────────────────────────────────────── */
  function range() {
    const a = st.anchor;
    if (st.view === 'calendar') {
      const first = a.slice(0, 8) + '01';
      const from = add(first, -(wdIso(first) - 1));
      const lastD = D(first); lastD.setUTCMonth(lastD.getUTCMonth() + 1); lastD.setUTCDate(0);
      const last = S(lastD);
      return { from, to: add(last, 7 - wdIso(last)), label: D(first).toLocaleDateString('en-GB', { month: 'long', year: 'numeric', timeZone: 'UTC' }) };
    }
    const from = add(a, -(wdIso(a) - 1));
    const to = add(from, 27);
    return { from, to, label: fmt(from) + ' – ' + fmt(to, { year: 'numeric' }) };
  }
  async function load() {
    const r = range();
    $('#ppRange').textContent = st.view === 'history' ? '' : r.label;
    if (st.view === 'history') return loadHistory();
    try {
      st.data = await api(U.board + '?from=' + r.from + '&to=' + r.to);
      if (!st.anchor) st.anchor = st.data.today;
      render();
    } catch (e) {
      $('#ppView').innerHTML = '<div class="pp-empty">' + esc(e.message) + '</div>';
    }
  }

  // the KPI cards filter the orders shown
  const FILTERS = {
    late: ['Orders at risk of finishing late', o => o.late],
    urgent: ['Urgent orders', o => o.priority === 2],
    short: ['Orders whose materials are not all in stock', o => o.stock === 'short' || o.stock === 'semi'],
    batch: ['Orders clubbed into one run with the same item', o => !!o.batch],
  };
  function orders() {
    const f = FILTERS[st.filter]?.[1];
    return (st.data?.orders || []).filter(o => (!st.loc || String(o.loc) === String(st.loc)) && (!f || f(o)));
  }
  function setFilter(f, view) {
    st.filter = st.filter === f ? '' : f;
    const box = $('#ppFilter');
    box.classList.toggle('on', !!st.filter);
    box.querySelector('span').textContent = st.filter ? FILTERS[st.filter][0] + ' (' + orders().length + ')' : '';
    if (view && st.filter && st.view !== view) setView(view); else if (st.data) render();
  }
  $('#ppFilterX').addEventListener('click', () => setFilter(''));
  const STOCK = { ready: ['In stock', 'ok'], short: ['Short', 'bad'], semi: ['Make semi-finished first', 'mid'], nobom: ['No BOM', 'mute'] };
  const stockList = o => (o.short || []).map(x => `${esc(x.name)}: ${num(x.qty)} ${esc(x.unit || '')} short${x.semi ? ' (semi-finished: make it first)' : ''}${x.elsewhere > 0 ? ` · ${num(x.elsewhere)} in other locations` : ''}`);
  function locations() {
    const ls = (st.data?.locations || []).filter(l => !st.loc || String(l.id) === String(st.loc));
    const used = new Set(orders().map(o => o.loc));
    return ls.filter(l => used.has(l.id) || st.loc || ls.length <= 6);
  }

  /* ── KPIs, insights, changes ───────────────────────────── */
  function renderTop() {
    const k = st.data.kpi;
    // every card opens what it counts
    const tile = (lbl, val, cls, extra, act, hint) => `<button type="button" class="pp-kpi ${cls || ''} ${act.f && act.f === st.filter ? 'on' : ''}" data-f="${act.f || ''}" data-v="${act.v || ''}" title="${esc(hint)}"><span>${lbl}</span><b>${val}</b>${extra || ''}</button>`;
    $('#ppKpis').innerHTML =
      tile('Open orders', k.open + (k.finish ? `<small>until ${fmt(k.finish)}</small>` : ''), '', '', { v: 'list' }, 'Show all open orders as a list') +
      tile('Lines booked this week', k.week_load + '<small>%</small>', '', `<div class="meter"><i style="width:${Math.min(100, k.week_load)}%"></i></div>`, { v: 'timeline' }, 'Show the lines on the timeline') +
      tile('Late risk', k.late, k.late ? 'bad' : '', '', { f: 'late', v: 'list' }, 'Show the orders that may finish late') +
      tile('Urgent', k.urgent, k.urgent ? 'warn' : '', '', { f: 'urgent', v: 'list' }, 'Show the urgent orders') +
      tile('Materials short', k.short ?? 0, k.short ? 'bad' : '', '', { f: 'short', v: 'list' }, 'Show the orders whose materials are not all in stock') +
      tile('Changeovers saved', k.saved_setups + (k.batches ? `<small>${k.batches} clubbed run${k.batches > 1 ? 's' : ''}</small>` : ''), '', '', { f: 'batch', v: 'timeline' }, 'Show the clubbed runs') +
      `<a class="pp-kpi ${k.waiting ? 'warn' : ''}" href="${esc(U.create)}" title="Plan the sales orders still waiting"><span>Waiting to plan</span><b>${k.waiting}<small>SO lines</small></b></a>`;
    $('#ppKpis').querySelectorAll('button.pp-kpi').forEach(el => el.addEventListener('click', () => {
      if (el.dataset.f) return setFilter(el.dataset.f, el.dataset.v);
      if (st.filter) { st.filter = ''; $('#ppFilter').classList.remove('on'); }
      if (st.view !== el.dataset.v) setView(el.dataset.v); else render();
    }));

    const icons = { late: 'mdi-clock-alert-outline', material: 'mdi-package-variant-closed', club: 'mdi-link-variant', overload: 'mdi-alert-octagon-outline',
                    idle: 'mdi-calendar-blank-outline', waiting: 'mdi-cart-arrow-down', rate: 'mdi-speedometer' };
    const ins = st.data.insights || [];
    $('#ppIns').innerHTML = '<h3><span class="spark"><i class="mdi mdi-creation"></i></span> Planner insights</h3>' +
      (ins.length ? ins.map((i, n) => `<div class="pp-in ${i.level}" data-i="${n}"><span class="ico"><i class="mdi ${icons[i.type] || 'mdi-lightbulb-outline'}"></i></span>
        <b>${esc(i.title)}</b><p>${esc(i.text)}</p>${i.link ? `<a href="${esc(i.link)}">Open →</a>` : ''}</div>`).join('')
        : '<div class="pp-empty"><i class="mdi mdi-check-decagram" style="font-size:26px;color:#0e7c6b"></i><br>All on time, no clashes. Nothing needs attention.</div>');
    $('#ppIns').querySelectorAll('.pp-in').forEach(el => el.addEventListener('click', e => {
      if (e.target.closest('a')) return;
      const i = ins[+el.dataset.i];
      if (i.ids?.length) highlight(i.ids);
    }));

    const ch = st.data.changes || [];
    $('#ppChanges').innerHTML = ch.length && READY
      ? `<div class="pp-banner info"><i class="mdi mdi-auto-fix"></i> <span><b>${ch.length}</b> order${ch.length > 1 ? 's are' : ' is'} not on the saved schedule yet (${ch.filter(c => c.kind === 'new').length} new, ${ch.filter(c => c.kind !== 'new').length} moved). Save it so the report and the team see the same plan.</span>
          <button class="pp-btn pri" type="button" id="ppSaveBtn"><i class="mdi mdi-content-save-outline"></i> Save schedule</button></div>` : '';
    $('#ppSaveBtn')?.addEventListener('click', async ev => {
      ev.target.disabled = true;
      try { const j = await api(U.save, {}); toast(j.planned + ' orders scheduled' + (j.moved.length ? ', ' + j.moved.length + ' moved' : '') + '.'); load(); }
      catch (e) { toast(e.message); ev.target.disabled = false; }
    });
  }
  function highlight(ids) {
    if (st.view !== 'timeline' && st.view !== 'list') { setView('timeline'); setTimeout(() => highlight(ids), 300); return; }
    const set = new Set(ids.map(String));
    let first = null;
    document.querySelectorAll('[data-oid]').forEach(el => {
      el.classList.remove('hl');
      if (set.has(el.dataset.oid)) { void el.offsetWidth; el.classList.add('hl'); first = first || el; }
    });
    first?.scrollIntoView({ behavior: 'smooth', block: 'center', inline: 'center' });
  }

  /* ── timeline ──────────────────────────────────────────── */
  function renderTimeline() {
    const r = range(), days = diff(r.from, r.to) + 1, cw = days > 35 ? 34 : 46, today = st.data.today;
    const dates = Array.from({ length: days }, (_, i) => add(r.from, i));
    const locs = locations();
    if (!orders().length) { $('#ppView').innerHTML = '<div class="pp-empty"><i class="mdi mdi-factory" style="font-size:28px"></i><br>No open production orders. Plan sales orders to start.</div>'; return; }
    let h = `<div class="pp-tl" id="ppTl"><div class="pp-grid" style="--cw:${cw}px;width:${190 + days * cw}px">`;
    h += '<div class="pp-hrow"><div class="pp-lab">LOCATION / LINE</div>' + dates.map(d =>
      `<div class="pp-day ${d === today ? 'today' : ''}"><span>${D(d).toLocaleDateString('en-GB', { weekday: 'short', timeZone: 'UTC' })}</span><b>${D(d).getUTCDate()}</b></div>`).join('') + '</div>';
    for (const l of locs) {
      const util = st.data.util[l.id] || {};
      h += `<div class="pp-lochead"><div class="pp-lab">${esc(l.name)} <small>${l.lines} line${l.lines > 1 ? 's' : ''}</small></div>` + dates.map(d => {
        const u = util[d];
        if (u === null || u === undefined) return '<div class="pp-util" style="background:repeating-linear-gradient(135deg,#fafafd 0 6px,#f3f3f8 6px 12px)"></div>';
        const pct = Math.round(u * 100), col = u > 1.001 ? '#ef4444' : u > .85 ? '#a5a0ff' : u > .01 ? '#cfcdf6' : '#eceaf8';
        return `<div class="pp-util" title="${pct}% booked"><i style="height:${Math.max(2, Math.min(22, u * 22))}px;background:${col}"></i></div>`;
      }).join('') + '</div>';
      for (let line = 1; line <= l.lines; line++) {
        const os = orders().filter(o => o.loc === l.id && o.line === line && o.end >= r.from && o.start <= r.to);
        // lanes inside the row so bars sharing a day do not overlap
        const lanes = [];
        const pos = os.map(o => {
          const s = Math.max(0, diff(r.from, o.start)), e = Math.min(days - 1, diff(r.from, o.end));
          let lane = lanes.findIndex(end => end < s);
          if (lane < 0) { lanes.push(e); lane = lanes.length - 1; } else lanes[lane] = e;
          return { o, s, e, lane };
        });
        const hgt = Math.max(1, lanes.length) * 28 + 8;
        h += `<div class="pp-lrow" style="height:${hgt}px"><div class="pp-lab">Line ${line}</div><div class="pp-cells" data-loc="${l.id}" data-line="${line}">` +
          dates.map(d => `<div class="pp-cell ${l.days.includes(wdIso(d)) ? '' : 'off'}" data-d="${d}"></div>`).join('');
        if (today >= r.from && today <= r.to) h += `<div class="pp-now" style="left:${diff(r.from, today) * cw + cw / 2}px"></div>`;
        for (const p of pos) {
          const o = p.o, prog = o.qty ? Math.min(100, o.produced / o.qty * 100) : 0;
          h += `<div class="pp-b p${o.priority} ${o.late ? 'late' : ''} ${o.batch ? 'batch' : ''}" data-oid="${o.id}" style="left:${p.s * cw + 2}px;top:${4 + p.lane * 28}px;width:${(p.e - p.s + 1) * cw - 4}px"
                  title="${esc(o.no + ' · ' + o.product + ' · ' + num(o.remaining) + ' ' + (o.unit || '') + ' left · ' + fmt(o.start) + ' → ' + fmt(o.end) + (o.due ? ' · needed ' + fmt(o.due) : '') + (o.short?.length ? ' · materials short: ' + o.short.map(x => x.name).join(', ') : ''))}">
                  ${o.locked ? '<i class="mdi mdi-pin ic"></i>' : ''}${o.batch ? '<i class="mdi mdi-link-variant ic"></i>' : ''}${o.late ? '<i class="mdi mdi-alert ic"></i>' : ''}${o.stock === 'short' || o.stock === 'semi' ? '<i class="mdi mdi-package-variant-remove ic"></i>' : ''}
                  <span>${esc(o.product)}</span><span style="opacity:.75;font-weight:600">${num(o.remaining)}</span>${prog ? `<i class="prog" style="width:${prog}%"></i>` : ''}</div>`;
        }
        h += '</div></div>';
      }
    }
    h += '</div></div>';
    $('#ppView').innerHTML = h;
    const tl = $('#ppTl');
    if (today >= r.from && today <= r.to) tl.scrollLeft = Math.max(0, diff(r.from, today) * cw - 120);
    tl.querySelectorAll('.pp-b').forEach(el => dragBar(el, cw));
  }

  // drag a bar to another day → keep it there (after showing what moves)
  function dragBar(el, cw) {
    let sx = 0, sl = 0, moved = false;
    el.addEventListener('pointerdown', e => {
      if (e.button !== 0) return;
      sx = e.clientX; sl = parseFloat(el.style.left); moved = false;
      el.setPointerCapture(e.pointerId);
    });
    el.addEventListener('pointermove', e => {
      if (!el.hasPointerCapture(e.pointerId)) return;
      const dx = e.clientX - sx;
      if (Math.abs(dx) > 5) { moved = true; el.classList.add('drag'); el.style.left = (sl + dx) + 'px'; }
    });
    el.addEventListener('pointerup', e => {
      if (!el.hasPointerCapture(e.pointerId)) return;
      el.releasePointerCapture(e.pointerId);
      el.classList.remove('drag');
      const o = orders().find(x => String(x.id) === el.dataset.oid);
      if (!moved) { openOrder(o.id); return; }
      const shift = Math.round((parseFloat(el.style.left) - sl) / cw);
      el.style.left = sl + 'px';
      if (!shift || !READY) { if (!READY) toast('Run SQL 68 to keep orders on a day.'); return; }
      const r = range();
      const startIdx = Math.max(0, diff(r.from, o.start));
      let day = add(r.from, startIdx + shift);
      if (day < st.data.today) day = st.data.today;
      confirmMove(o, day);
    });
  }
  async function confirmMove(o, day) {
    modal('Move ' + esc(o.no) + ' to ' + fmt(day, { weekday: 'short' }) + '?', '<div class="pp-loading">Working out what else moves…</div>', '');
    try {
      const j = await api(U.preview, { id: o.id, start: day, locked: true });
      modal('Move ' + esc(o.no) + ' to ' + fmt(day, { weekday: 'short' }) + '?',
        `<p style="font-size:.84rem;margin:0 0 8px">${esc(o.product)} will start ${fmt(j.order?.start)} and finish ${fmt(j.order?.end)}, and stay on that day when the plan changes.</p>` + impactHtml(j)
          + '<div class="pp-f" style="margin-top:10px"><label>Reason for the move</label><input type="text" id="ppMWhy" maxlength="255" placeholder="e.g. customer asked earlier, machine down, material late"></div>',
        `<button class="pp-btn" type="button" data-x>Cancel</button><button class="pp-btn pri" type="button" id="ppMOk">Move it</button>`);
      $('#ppMOk').onclick = async () => {
        try { const k = await api(U.order + '/' + o.id, { start: day, why: $('#ppMWhy')?.value || '' }); closeModal(); toast(o.no + ' moved to ' + fmt(day) + (k.moved.length ? ' · ' + k.moved.length + ' other' + (k.moved.length > 1 ? 's' : '') + ' moved' : '') + '.'); load(); }
        catch (e) { toast(e.message); }
      };
    } catch (e) { modal('Could not check the move', '<p>' + esc(e.message) + '</p>', '<button class="pp-btn" type="button" data-x>Close</button>'); }
  }
  function impactHtml(j) {
    const m = j.moved || [];
    if (!m.length) return '<div class="pp-impact"><b>No other order moves.</b></div>';
    const late = m.filter(x => x.late && !x.was_late);
    return `<div class="pp-impact"><b>${m.length} other order${m.length > 1 ? 's move' : ' moves'}</b>${late.length ? ` · <span style="color:#b91c1c;font-weight:800">${late.length} become${late.length > 1 ? '' : 's'} late</span>` : ''}<ul>` +
      m.slice(0, 8).map(x => `<li>${esc(x.no)} ${esc(x.product)}: ${fmt(x.from)} → <b>${fmt(x.to)}</b>${x.late && !x.was_late ? ' <span style="color:#b91c1c">(late)</span>' : ''}</li>`).join('') +
      (m.length > 8 ? `<li>and ${m.length - 8} more</li>` : '') + '</ul></div>';
  }

  /* ── calendar ──────────────────────────────────────────── */
  function workDay(loc, d) {
    const l = (st.data?.locations || []).find(x => x.id === loc);
    return !l || l.days.includes(wdIso(d));
  }
  function renderCalendar() {
    const r = range(), today = st.data.today, month = st.anchor.slice(0, 7);
    const os = orders();
    const util = st.data.util;
    let h = '<div class="pp-cal">' + ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'].map(w => `<div class="wd">${w}</div>`).join('');
    for (let d = r.from; d <= r.to; d = add(d, 1)) {
      const on = os.filter(o => o.start <= d && o.end >= d && workDay(o.loc, d)).sort((a, b) => b.priority - a.priority || a.start.localeCompare(b.start));
      const us = Object.keys(util).filter(k => !st.loc || k === String(st.loc)).map(k => util[k][d]).filter(v => v !== null && v !== undefined);
      const u = us.length ? Math.round(us.reduce((a, b) => a + Math.min(1, b), 0) / us.length * 100) : null;
      h += `<div class="pp-cd ${d.slice(0, 7) !== month ? 'out' : ''} ${d === today ? 'today' : ''}"><div class="dn"><b>${D(d).getUTCDate()}</b>${u !== null && on.length ? `<span class="ld">${u}% booked</span>` : ''}</div>` +
        on.slice(0, 4).map(o => `<span class="pp-chip p${o.priority}" data-oid="${o.id}" title="${esc(o.no + ' · ' + o.product)}">${o.late ? '⚠ ' : ''}${o.locked ? '📌 ' : ''}${o.short?.length ? '<i class="mdi mdi-package-variant-remove"></i> ' : ''}${esc(o.product)}</span>`).join('') +
        (on.length > 4 ? `<div class="pp-more" data-d="${d}">+${on.length - 4} more</div>` : '') + '</div>';
    }
    $('#ppView').innerHTML = h + '</div>';
    $('#ppView').querySelectorAll('.pp-chip').forEach(el => el.addEventListener('click', () => openOrder(+el.dataset.oid)));
    $('#ppView').querySelectorAll('.pp-more').forEach(el => el.addEventListener('click', () => {
      const d = el.dataset.d, on = os.filter(o => o.start <= d && o.end >= d && workDay(o.loc, d));
      modal(fmt(d, { weekday: 'long', year: 'numeric' }), on.map(o => `<span class="pp-chip p${o.priority}" data-oid="${o.id}">${esc(o.no)} · ${esc(o.product)} · ${num(o.remaining)} ${esc(o.unit || '')}</span>`).join(''),
        '<button class="pp-btn" type="button" data-x>Close</button>');
      $('#ppMBd').querySelectorAll('.pp-chip').forEach(c => c.addEventListener('click', () => { closeModal(); openOrder(+c.dataset.oid); }));
    }));
  }

  /* ── list ──────────────────────────────────────────────── */
  function renderList() {
    const os = orders();
    if (!os.length) { $('#ppView').innerHTML = '<div class="pp-empty">No open production orders.</div>'; return; }
    $('#ppView').innerHTML = `<div class="pp-scroll"><table class="pp-t"><thead><tr><th>Order</th><th>Product</th><th class="n">Left</th><th>Location</th><th>Start</th><th>Finish</th><th>Needed by</th><th>Priority</th><th>On time</th><th>Materials</th></tr></thead><tbody>` +
      os.map(o => `<tr class="c" data-oid="${o.id}"><td><b>${esc(o.no)}</b>${o.sos ? `<br><small>${esc(o.sos)}</small>` : ''}</td>
        <td>${esc(o.product)}${o.customers ? `<br><small>${esc(o.customers)}</small>` : ''}</td>
        <td class="n">${num(o.remaining)} <small>${esc(o.unit || '')}</small><br><small>${o.days} day${o.days === 1 ? '' : 's'}</small></td>
        <td>${esc(o.loc_name)}<br><small>Line ${o.line}${o.batch ? ' · <i class="mdi mdi-link-variant"></i> clubbed' : ''}</small></td>
        <td>${o.locked ? '<i class="mdi mdi-pin" title="Kept on its day"></i> ' : ''}${fmt(o.start, { weekday: 'short' })}</td><td>${fmt(o.end, { weekday: 'short' })}${o.slip_days ? `<br><span class="pp-slip" title="First planned to finish ${fmt(o.first_end)}">+${o.slip_days} day${o.slip_days > 1 ? 's' : ''} vs first plan</span>` : ''}</td>
        <td>${o.due ? fmt(o.due) : '<small>–</small>'}</td><td><span class="pp-pill p${o.priority}">${PRI[o.priority]}</span></td>
        <td>${o.due ? (o.late ? `<span class="pp-pill bad">${o.late_days} day${o.late_days > 1 ? 's' : ''} late</span>` : '<span class="pp-pill ok">On time</span>') : '<small>–</small>'}</td>
        <td>${o.stock ? `<span class="pp-pill ${STOCK[o.stock][1]}" title="${esc(stockList(o).join('\n'))}">${STOCK[o.stock][0]}</span>` : ''}${o.short?.length ? `<br><small>${esc(o.short.slice(0, 2).map(x => x.name).join(', '))}${o.short.length > 2 ? '…' : ''}</small>` : ''}
          ${o.material ? `<br><span class="pp-pill ${MAT[o.material][1]}" title="Material request">${MAT[o.material][0]}</span>` : ''}${!o.stock && !o.material ? '<small>–</small>' : ''}</td></tr>`).join('') + '</tbody></table></div>';
    $('#ppView').querySelectorAll('tr.c').forEach(el => el.addEventListener('click', () => openOrder(+el.dataset.oid)));
  }

  /* ── history ───────────────────────────────────────────── */
  // finished (or, while open, planned) against the needed-by day and the first plan
  function histResult(r) {
    if (r.status === 'cancelled' || (r.late_due === null && r.late_plan === null)) return '<small>–</small>';
    const done = r.status === 'completed', bits = [];
    if (r.late_due !== null) bits.push(r.late_due > 0 ? `<span class="pp-pill bad">${r.late_due} day${r.late_due > 1 ? 's' : ''} late${done ? '' : ' (as planned)'}</span>` : `<span class="pp-pill ok">${done ? 'On time' : 'On track'}</span>`);
    if (r.late_plan > 0) bits.push(`<small class="pp-slip">+${r.late_plan} day${r.late_plan > 1 ? 's' : ''} vs first plan</small>`);
    return bits.join('<br>');
  }
  async function loadHistory() {
    const today = new Date().toISOString().slice(0, 10);
    st.histFrom = st.histFrom || add(today, -30); st.histTo = st.histTo || today;
    $('#ppView').innerHTML = `<div class="pp-hist-bar"><label style="font-size:.72rem;font-weight:800;color:var(--pp-muted);margin:0">From</label><input type="date" id="ppHF" value="${st.histFrom}">
      <label style="font-size:.72rem;font-weight:800;color:var(--pp-muted);margin:0">To</label><input type="date" id="ppHT" value="${st.histTo}"><button class="pp-btn pri" type="button" id="ppHGo">Show</button>
      <small style="color:var(--pp-muted)">Sales order lines planned into production orders, with their real progress.</small></div><div id="ppHist"><div class="pp-loading">Loading…</div></div>`;
    $('#ppHGo').onclick = () => { st.histFrom = $('#ppHF').value; st.histTo = $('#ppHT').value; loadHistory(); };
    try {
      const j = await api(U.history + '?from=' + st.histFrom + '&to=' + st.histTo);
      const sm = { pending: ['Not started', 'mute'], in_progress: ['In production', 'blue'], completed: ['Completed', 'ok'], cancelled: ['Cancelled', 'bad'] };
      $('#ppHist').innerHTML = j.rows.length ? `<div class="pp-scroll"><table class="pp-t"><thead><tr><th>Plan</th><th>Date</th><th>Sales order</th><th>Customer</th><th>Product</th><th class="n">Planned</th><th>Location</th><th>Production order</th><th>Status</th><th>Planned finish</th><th>Needed by</th><th>Finished</th><th>Result</th><th>By</th></tr></thead><tbody>` +
        j.rows.map(r => `<tr><td><b>${esc(r.no)}</b></td><td>${fmt(r.date, { year: 'numeric' })}</td><td>${esc(r.so || '–')}</td><td>${esc(r.customer || '–')}</td><td>${esc(r.product || '–')}</td>
          <td class="n">${num(r.planned)} <small>${esc(r.unit || '')}</small></td><td>${esc(r.location || '–')}</td>
          <td>${r.order_id ? `<a href="${U.orderView}/${r.order_id}" target="_blank">${esc(r.order_no)}</a>` : '–'}</td><td><span class="pp-pill ${sm[r.status][1]}">${sm[r.status][0]}</span></td>
          <td>${r.first_end ? fmt(r.first_end) : '–'}${r.plan_end && r.plan_end !== r.first_end && r.status !== 'completed' ? `<br><small>now ${fmt(r.plan_end)}</small>` : ''}${r.moves ? `<br><small>moved ${r.moves}×</small>` : ''}</td>
          <td>${r.due ? fmt(r.due) : '–'}</td><td>${r.finished ? fmt(r.finished) : '–'}</td><td>${histResult(r)}</td><td><small>${esc(r.user || '')}</small></td></tr>`).join('') +
        '</tbody></table></div>' : '<div class="pp-empty">Nothing planned in these dates.</div>';
    } catch (e) { $('#ppHist').innerHTML = '<div class="pp-empty">' + esc(e.message) + '</div>'; }
  }

  /* ── order drawer ──────────────────────────────────────── */
  function openOrder(id) {
    const o = (st.data?.orders || []).find(x => x.id === id);
    if (!o) return;
    st.open = { o, pri: o.priority };
    $('#ppDrNo').textContent = o.no + (o.sos ? ' · ' + o.sos : '');
    $('#ppDrTitle').textContent = o.product;
    const prog = o.qty ? Math.round(o.produced / o.qty * 100) : 0;
    const rateTxt = o.rate_src === 'set' ? 'set by you' : o.rate_src === 'history' ? 'learned from past productions' : 'not known yet — counted as 1 day';
    $('#ppDrBody').innerHTML = `
      <div class="pp-kv">
        <div><span>Left to make</span><b>${num(o.remaining)} ${esc(o.unit || '')}</b><br><small>${prog}% of ${num(o.qty)} made</small></div>
        <div><span>Planned</span><b>${fmt(o.start, { weekday: 'short' })} → ${fmt(o.end, { weekday: 'short' })}</b><br><small>${o.days} line-day${o.days === 1 ? '' : 's'} · ${esc(o.loc_name)} line ${o.line}</small></div>
        <div><span>Needed by</span><b>${o.due ? fmt(o.due, { year: 'numeric' }) : '–'}</b><br><small>${o.due_src ? (o.due_src === 'set' ? 'set here' : 'sales order delivery date') : 'no date'}</small></div>
        <div><span>On time</span><b style="color:${o.late ? '#b91c1c' : '#0e7c6b'}">${o.due ? (o.late ? o.late_days + ' day' + (o.late_days > 1 ? 's' : '') + ' late' : 'Yes') : '–'}</b><br><small>${o.batch ? '<i class="mdi mdi-link-variant"></i> runs with the same item' : (o.material ? 'Material request: ' + MAT[o.material][0] : '&nbsp;')}</small></div>
      </div>
      ${o.customers ? `<p style="font-size:.78rem;color:var(--pp-muted);margin:-4px 0 12px"><i class="mdi mdi-account-outline"></i> ${esc(o.customers)}</p>` : ''}
      ${o.stock === 'ready' ? `<div class="pp-stock ok"><i class="mdi mdi-check-circle-outline"></i> <b>Materials in stock</b> at ${esc(o.loc_name)} for what is left, after the orders planned before it.</div>`
        : o.short?.length ? `<div class="pp-stock bad"><i class="mdi mdi-package-variant-remove"></i> <b>Materials short</b> at ${esc(o.loc_name)} (after the orders planned before it)<ul>${stockList(o).map(t => `<li>${t}</li>`).join('')}</ul></div>`
        : o.stock === 'nobom' ? '<div class="pp-stock"><small>This order has no materials (no BOM lines), so stock is not checked.</small></div>' : ''}
      <div class="pp-f"><label>Priority</label><div class="pp-seg" id="ppPri">${PRI.map((p, i) => `<button type="button" class="p${i} ${i === o.priority ? 'on' : ''}" data-p="${i}">${p}</button>`).join('')}</div>
        <div class="pp-help">Urgent and high orders are made first; the others move later.</div></div>
      <div id="ppImpact"></div>
      <div class="pp-f"><label>Needed by</label><input type="date" id="ppDue" value="${o.due_src === 'set' ? o.due : ''}" placeholder="${o.due || ''}"><div class="pp-help">${o.due_src === 'sales order' ? 'Empty = the sales order delivery date (' + fmt(o.due, { year: 'numeric' }) + ').' : 'The planner warns when the order would finish after this day.'}</div></div>
      <div class="pp-f"><label>Keep on a day</label><div class="row2"><input type="date" id="ppStart" value="${o.locked ? o.start : ''}" min="${st.data.today}">${o.locked ? '<button class="pp-btn" type="button" id="ppUnpin"><i class="mdi mdi-pin-off-outline"></i> Let the planner place it</button>' : ''}</div>
        <div class="pp-help">${o.locked ? 'Kept on this day when the plan changes.' : 'Or drag the bar on the timeline.'}</div></div>
      <div class="pp-f"><label>Daily output at ${esc(o.loc_name)} (${esc(o.unit || '')} a day)</label><input type="number" min="0" step="any" id="ppRate" value="${o.rate_src === 'set' ? o.rate : ''}" placeholder="${o.rate ? num(o.rate) : ''}">
        <div class="pp-help">${o.rate ? num(o.rate) + ' a day, ' : ''}${rateTxt}.</div></div>
      <div class="pp-f"><label>Note for the team</label><textarea id="ppNote" rows="2" maxlength="255">${esc(o.note || '')}</textarea></div>
      <div class="pp-f"><label>Reason for this change</label><input type="text" id="ppWhy" maxlength="255" placeholder="e.g. customer asked earlier, machine down, material late">
        <div class="pp-help">Kept in the order's schedule history.</div></div>
      <div class="pp-f"><label>Schedule history${o.first_end ? ` <span style="font-weight:600;text-transform:none;letter-spacing:0">· first planned ${fmt(o.first_start)} → ${fmt(o.first_end)}${o.slip_days ? ` <span class="pp-slip">(+${o.slip_days} day${o.slip_days > 1 ? 's' : ''})</span>` : ''}</span>` : ''}</label><div id="ppLog"><small style="color:var(--pp-muted)">Loading…</small></div></div>`;
    loadLog(o);
    $('#ppDrFt').innerHTML = `<button class="pp-btn pri" type="button" id="ppDrSave" ${READY ? '' : 'disabled title="Run SQL 68 first"'}><i class="mdi mdi-check"></i> Save</button>
      <a class="pp-btn" style="display:inline-flex;align-items:center" href="${U.orderView}/${o.id}" target="_blank"><i class="mdi mdi-open-in-new"></i>&nbsp;Order</a>
      <a class="pp-btn" style="display:inline-flex;align-items:center" href="${U.matReq}?q=${encodeURIComponent(o.no)}" target="_blank"><i class="mdi mdi-package-variant"></i>&nbsp;Materials</a>`;
    $('#ppPri').querySelectorAll('button').forEach(b => b.addEventListener('click', () => {
      st.open.pri = +b.dataset.p;
      $('#ppPri').querySelectorAll('button').forEach(x => x.classList.toggle('on', x === b));
      previewPriority();
    }));
    $('#ppUnpin')?.addEventListener('click', () => saveOrder({ locked: false, why: $('#ppWhy').value }, 'Back with the planner'));
    $('#ppDrSave').addEventListener('click', () => {
      const body = { priority: st.open.pri, due: $('#ppDue').value || null, note: $('#ppNote').value, why: $('#ppWhy').value };
      if ($('#ppStart').value && $('#ppStart').value !== (o.locked ? o.start : '')) body.start = $('#ppStart').value;
      if ($('#ppRate').value) body.per_day = +$('#ppRate').value;
      saveOrder(body, 'Saved');
    });
    $('#ppDr').classList.add('on'); $('#ppDim').classList.add('on'); $('#ppDr').setAttribute('aria-hidden', 'false');
  }
  async function previewPriority() {
    const o = st.open.o;
    if (st.open.pri === o.priority) { $('#ppImpact').innerHTML = ''; return; }
    $('#ppImpact').innerHTML = '<div class="pp-impact">Working out what moves…</div>';
    try {
      const j = await api(U.preview, { id: o.id, priority: st.open.pri });
      $('#ppImpact').innerHTML = `<div class="pp-impact" style="margin-bottom:6px"><b>As ${PRI[st.open.pri].toLowerCase()}:</b> starts ${fmt(j.order?.start)}, finishes ${fmt(j.order?.end)}${j.order?.late ? ' <span style="color:#b91c1c;font-weight:800">(still late)</span>' : ''}.</div>` + impactHtml(j);
    } catch (e) { $('#ppImpact').innerHTML = '<div class="pp-impact">' + esc(e.message) + '</div>'; }
  }
  // (2026-12-18) how the order's schedule changed: planned, moved (and why), became late / back on time
  async function loadLog(o) {
    try {
      const j = await api(U.hist + '/' + o.id + '/history');
      if (st.open?.o.id !== o.id) return;
      if (!j.ready) { $('#ppLog').innerHTML = '<small style="color:var(--pp-muted)">Run SQL 116 to keep the schedule history.</small>'; return; }
      if (!j.rows.length) { $('#ppLog').innerHTML = '<small style="color:var(--pp-muted)">No changes yet.</small>'; return; }
      const span = (a, b) => a && b && a !== b ? `${fmt(a)} → <b>${fmt(b)}</b>` : `<b>${fmt(b || a)}</b>`;
      $('#ppLog').innerHTML = '<ul class="pp-log">' + j.rows.map(r => {
        const what = r.kind === 'scheduled' ? `Scheduled ${span(null, r.start_to)} – ${fmt(r.end_to)}`
          : r.kind === 'moved' ? `Moved: start ${span(r.start_from, r.start_to)}, finish ${span(r.end_from, r.end_to)}`
          : r.kind === 'late' ? `<span style="color:#b91c1c;font-weight:800">Late as planned</span>: finishes ${fmt(r.end_to)}, needed by ${fmt(r.due)}`
          : r.kind === 'on_time' ? `<span style="color:#0e7c6b;font-weight:800">Back on time</span>: finishes ${fmt(r.end_to)}${r.due ? ', needed by ' + fmt(r.due) : ''}` : esc(r.kind);
        return `<li class="${esc(r.kind)}">${what}<small>${esc(r.reason_text)}${r.note ? ' · “' + esc(r.note) + '”' : ''} · ${esc(r.by || 'system')} · ${esc(r.at)}</small></li>`;
      }).join('') + '</ul>';
    } catch (e) { $('#ppLog').innerHTML = '<small style="color:var(--pp-muted)">' + esc(e.message) + '</small>'; }
  }
  async function saveOrder(body, msg) {
    const o = st.open.o;
    try {
      const j = await api(U.order + '/' + o.id, body);
      closeDrawer();
      toast(msg + ' · ' + o.no + (j.moved.length ? ' · ' + j.moved.length + ' other order' + (j.moved.length > 1 ? 's' : '') + ' moved' : ''));
      load();
    } catch (e) { toast(e.message); }
  }
  function closeDrawer() { $('#ppDr').classList.remove('on'); $('#ppDim').classList.remove('on'); $('#ppDr').setAttribute('aria-hidden', 'true'); }
  $('#ppDrX').onclick = closeDrawer;
  $('#ppDim').onclick = () => { closeDrawer(); closeModal(); };
  document.addEventListener('keydown', e => { if (e.key === 'Escape') { closeDrawer(); closeModal(); } });

  /* ── dialog ────────────────────────────────────────────── */
  function modal(title, body, foot) {
    $('#ppMHd').innerHTML = title; $('#ppMBd').innerHTML = body; $('#ppMFt').innerHTML = foot;
    $('#ppModal').classList.add('on'); $('#ppDim').classList.add('on');
    $('#ppMFt').querySelectorAll('[data-x]').forEach(b => b.onclick = closeModal);
  }
  function closeModal() { $('#ppModal').classList.remove('on'); if (!$('#ppDr').classList.contains('on')) $('#ppDim').classList.remove('on'); }

  /* ── settings: lines and working days ─────────────────── */
  $('#ppSettingsBtn').addEventListener('click', () => {
    const ls = st.data?.locations || LOCS.map(l => ({ id: l.id, name: l.name, lines: 1, days: [1, 2, 3, 4, 5, 6] }));
    if (!ls.length) { toast('No production locations yet (Warehouse with location "Production").'); return; }
    const wd = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
    modal('Lines and working days', '<p style="font-size:.8rem;color:var(--pp-muted);margin:0 0 10px">How many lines of each production location run side by side, and on which days. The plan is made again when you save.</p>' +
      ls.map(l => `<div class="pp-f" data-loc="${l.id}" style="border:1px solid var(--pp-line);border-radius:12px;padding:10px 12px">
        <label style="font-size:.82rem;color:var(--pp-ink)">${esc(l.name)}</label>
        <div class="row2" style="margin-bottom:8px"><span style="font-size:.76rem;font-weight:700;color:var(--pp-muted)">Lines</span><input type="number" min="1" max="20" value="${l.lines}" style="width:80px" class="ln"></div>
        <div class="pp-days">${wd.map((w, i) => `<label><input type="checkbox" value="${i + 1}" ${l.days.includes(i + 1) ? 'checked' : ''}> ${w}</label>`).join('')}</div></div>`).join(''),
      `<button class="pp-btn" type="button" data-x>Cancel</button><button class="pp-btn pri" type="button" id="ppSetOk" ${READY ? '' : 'disabled title="Run SQL 68 first"'}>Save</button>`);
    $('#ppSetOk').onclick = async () => {
      try {
        let moved = 0;
        for (const box of $('#ppMBd').querySelectorAll('[data-loc]')) {
          const days = [...box.querySelectorAll('input[type=checkbox]:checked')].map(c => +c.value);
          if (!days.length) { toast('Tick at least one working day for every location.'); return; }
          const j = await api(U.settings, { loc: +box.dataset.loc, lines: +box.querySelector('.ln').value || 1, days });
          moved = j.moved.length;
        }
        closeModal(); toast('Saved. The plan was made again' + (moved ? ' (' + moved + ' orders moved).' : '.')); load();
      } catch (e) { toast(e.message); }
    };
  });

  /* ── view switching, navigation ───────────────────────── */
  function render() {
    $('#ppRange').textContent = range().label;
    renderTop();
    if (st.view === 'timeline') renderTimeline();
    else if (st.view === 'calendar') renderCalendar();
    else if (st.view === 'list') renderList();
    const r = range();
    $('#ppReportBtn').href = U.report + '?from=' + (st.view === 'calendar' ? st.anchor.slice(0, 8) + '01' : st.data.today) + '&to=' + (st.view === 'calendar' ? r.to : add(st.data.today, 13)) + (st.loc ? '&loc=' + st.loc : '');
  }
  function setView(v) {
    st.view = v;
    $('#ppTabs').querySelectorAll('button').forEach(b => b.classList.toggle('on', b.dataset.v === v));
    $('#ppNav').style.visibility = v === 'history' ? 'hidden' : 'visible';
    $('#ppLoc').style.visibility = v === 'history' ? 'hidden' : 'visible';
    if (v === 'history') return loadHistory();
    const before = st.data ? range() : null;
    if (st.data && before && st.data.from <= before.from && st.data.to >= before.to) render(); else load();
  }
  $('#ppTabs').addEventListener('click', e => { const b = e.target.closest('button'); if (b) setView(b.dataset.v); });
  $('#ppNav').addEventListener('click', e => {
    const b = e.target.closest('button'); if (!b) return;
    const n = +b.dataset.n;
    if (n === 0) st.anchor = st.data?.today || st.anchor;
    else if (st.view === 'calendar') { const d = D(st.anchor.slice(0, 8) + '01'); d.setUTCMonth(d.getUTCMonth() + n); st.anchor = S(d); }
    else st.anchor = add(st.anchor, n * 14);
    load();
  });
  $('#ppLoc').addEventListener('change', e => { st.loc = e.target.value; if (st.data) render(); });

  st.anchor = new Date().toISOString().slice(0, 10);
  load();
})();
</script>
@endsection
