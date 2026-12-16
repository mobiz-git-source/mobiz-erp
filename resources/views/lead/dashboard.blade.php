{{-- CRM Dashboard — /leads (MobizErpController@lead_index) --}}
@extends('layouts.layout')

@section('content')
<div class="main-panel">
<div class="content-wrapper">
<div id="crm">
<style>
#crm{--bg:#fff;--card:#fff;--ink:#0f172a;--ink2:#334155;--muted:var(--mz-muted);--line:#e7e9f2;--soft:#f1f3f9;--accent:var(--mz-accent);--accent2:#7c3aed;--accent-soft:#eef0ff;--ok:#10b981;--warn:#f59e0b;--bad:#ef4444;--shadow:0 1px 2px rgba(15,23,42,.04),0 4px 16px rgba(15,23,42,.05);--shadow-h:0 2px 6px rgba(15,23,42,.06),0 12px 28px rgba(79,70,229,.12);--r:16px;
  font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",Roboto,"Helvetica Neue",Arial,sans-serif;font-size:14px;line-height:1.45;color:var(--ink);background:var(--bg);padding:22px;border-radius:18px;position:relative}
#crm.dark{--bg:#0b1020;--card:#121a2e;--ink:#e6e9f2;--ink2:#cbd2e1;--muted:#8b97b0;--line:#222c47;--soft:#18213a;--accent:#8b8cf9;--accent2:#a78bfa;--accent-soft:#1f2650;--shadow:0 1px 2px rgba(0,0,0,.3);--shadow-h:0 10px 30px rgba(0,0,0,.4)}
.content-wrapper:has(#crm){background:#fff!important}
#crm *,#crm *::before,#crm *::after{box-sizing:border-box}
#crm [hidden]{display:none!important}
#crm h1,#crm h3,#crm h4,#crm p{margin:0}
/* (2026-11-19) :where() = no weight: every button style below (.btn.primary, .types button.on, .tabs ...) wins over this */
:where(#crm) button{font:inherit;color:inherit;cursor:pointer}
:where(#crm) a{color:inherit;text-decoration:none}
#crm input,#crm select,#crm textarea{font:inherit;color:var(--ink);background:var(--card);border:1px solid var(--line);border-radius:10px;padding:9px 12px;outline:none;transition:border .15s,box-shadow .15s;width:100%}
#crm input:focus,#crm select:focus,#crm textarea:focus{border-color:var(--accent);box-shadow:0 0 0 3px var(--accent-soft)}
#crm svg{width:18px;height:18px;flex:none}
#crm .muted{color:var(--muted)}
/* header */
.crm-head{display:flex;justify-content:space-between;align-items:flex-end;gap:16px;flex-wrap:wrap;margin-bottom:20px}
.crm-eyebrow{font-size:12px;font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:var(--accent)}
.crm-head h1{font-size:26px;font-weight:750;letter-spacing:-.02em}
.crm-sub{color:var(--muted);margin-top:2px}
.crm-actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.crm-search{position:relative;width:340px;max-width:100%}
.crm-search svg{position:absolute;left:11px;top:50%;transform:translateY(-50%);color:var(--muted)}
#crm .crm-search input{padding-left:36px;padding-right:34px;border-radius:12px;background:var(--card);box-shadow:var(--shadow)}
.crm-kbd{position:absolute;right:9px;top:50%;transform:translateY(-50%);font-size:11px;border:1px solid var(--line);border-radius:6px;padding:1px 6px;color:var(--muted)}
.btn{display:inline-flex;align-items:center;gap:7px;border:1px solid var(--line);background:var(--card);padding:9px 14px;border-radius:12px;font-weight:550;box-shadow:var(--shadow);transition:transform .12s,box-shadow .15s,background .15s;white-space:nowrap}
.btn:hover{transform:translateY(-1px);box-shadow:var(--shadow-h)}
.btn.primary{background:linear-gradient(135deg,var(--accent),var(--accent2));color:#fff;border-color:transparent}
/* (2026-11-19) '#crm button{color:inherit}' outranks .btn.primary: indigo buttons (Convert to customer ...) had dark text */
#crm .btn.primary,#crm .btn.primary:hover,#crm .btn.primary:focus{color:#fff}
.btn.sm{padding:6px 10px;border-radius:9px;font-size:13px;box-shadow:none}
.btn.danger{color:var(--bad)}
.btn.icon{padding:9px}
/* cards */
.card{background:var(--card);border:1px solid var(--line);border-radius:var(--r);box-shadow:var(--shadow);padding:18px}
.card-h{display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;gap:8px}
.card-h h3{font-size:15px;font-weight:650}
.link{color:var(--accent);font-weight:550;font-size:13px;background:none;border:0;padding:0}
.grid{display:grid;gap:16px;margin-bottom:16px}
.g2{grid-template-columns:1fr 1fr}.g3{grid-template-columns:repeat(3,1fr)}.g2e{grid-template-columns:1fr 1fr}
@media (max-width:1100px){.g2,.g3,.g2e{grid-template-columns:1fr}}
/* kpis */
.kpis{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:16px}
@media (max-width:1100px){.kpis{grid-template-columns:repeat(2,1fr)}}
@media (max-width:560px){.kpis{grid-template-columns:1fr}}
.kpi{position:relative;text-align:left;background:var(--card);border:1px solid var(--line);border-radius:var(--r);padding:16px 16px 14px;box-shadow:var(--shadow);transition:transform .15s,box-shadow .15s,border-color .15s;overflow:hidden}
.kpi:hover{transform:translateY(-2px);box-shadow:var(--shadow-h)}
.kpi.on{border-color:var(--t);box-shadow:0 0 0 3px color-mix(in srgb,var(--t) 22%,transparent),var(--shadow-h)}
.kpi::after{content:"";position:absolute;right:-30px;top:-30px;width:110px;height:110px;border-radius:50%;background:var(--t);opacity:.07}
.kpi-top{display:flex;justify-content:space-between;align-items:center}
.kpi-l{color:var(--muted);font-weight:550;font-size:13px}
.kpi-i{width:34px;height:34px;border-radius:10px;display:grid;place-items:center;color:var(--t);background:color-mix(in srgb,var(--t) 13%,transparent)}
.kpi-row{display:flex;justify-content:space-between;align-items:flex-end;gap:10px;margin-top:8px}
.kpi-v{font-size:28px;font-weight:750;letter-spacing:-.02em}
#crm .spark{width:110px;height:38px;flex:none;overflow:visible}
.kpi-s{font-size:12.5px;color:var(--muted);margin-top:2px;display:flex;gap:6px;align-items:center}
.up{color:var(--ok);font-weight:600}.down{color:var(--bad);font-weight:600}
/* pipeline */
.stack{display:flex;height:14px;border-radius:99px;overflow:hidden;background:var(--soft);margin-bottom:16px}
.stack button{border:0;padding:0;height:100%;transition:filter .15s,opacity .15s}
.stack button:hover{filter:brightness(1.1)}
.stage-list{display:grid;grid-template-columns:1fr 1fr;gap:6px 10px}
@media (max-width:640px){.stage-list{grid-template-columns:1fr;width:100%}}
.stage{display:flex;justify-content:space-between;align-items:center;gap:8px;text-align:left;border:1px solid transparent;background:none;border-radius:10px;padding:7px 10px;transition:border-color .15s,background .15s,transform .12s}
.stage:hover{background:var(--soft)}
.stage.on{border-color:var(--c);background:color-mix(in srgb,var(--c) 9%,var(--card))}
.stage-n{display:flex;align-items:center;gap:8px;font-weight:550;font-size:13px;min-width:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.dot{width:9px;height:9px;border-radius:50%;background:var(--c);flex:none}
.stage-v{display:flex;gap:8px;align-items:baseline;color:var(--muted);font-size:12px;flex:none}
.stage-v b{color:var(--ink);font-size:14px}
/* trend */
.pipe{display:grid;grid-template-columns:210px 1fr;gap:20px;align-items:center}
@media (max-width:640px){.pipe{grid-template-columns:1fr;justify-items:center}}
.donut{position:relative;width:200px;height:200px}
.donut svg{width:200px!important;height:200px!important}
.donut circle.seg{cursor:pointer;transition:stroke-width .15s,opacity .15s}
.donut circle.seg:hover{stroke-width:30}
.donut-c{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;pointer-events:none;text-align:center}
.donut-c b{font-size:30px;font-weight:750;letter-spacing:-.02em;line-height:1}
.donut-c span{font-size:12px;color:var(--muted);margin-top:4px;max-width:110px}
.chart-sum{display:flex;gap:22px;flex-wrap:wrap;margin-bottom:6px}
.chart-sum div{display:flex;flex-direction:column}
.chart-sum small{color:var(--muted);font-size:12px;display:flex;align-items:center;gap:6px}
.chart-sum b{font-size:20px;font-weight:750}
.lg{width:10px;height:10px;border-radius:3px;display:inline-block}
.area{position:relative}
.area svg{width:100%!important;height:290px!important;display:block}
.area .hit{cursor:pointer}
.tip{position:absolute;pointer-events:none;background:#0f172a;color:#fff;border-radius:10px;padding:8px 11px;font-size:12.5px;line-height:1.5;box-shadow:0 10px 25px rgba(0,0,0,.2);transform:translate(-50%,-110%);white-space:nowrap;opacity:0;transition:opacity .12s;z-index:5}
.tip b{font-size:13px}
/* breakdowns */
.bk{display:grid;grid-template-columns:1fr auto;gap:4px 10px;width:100%;text-align:left;background:none;border:0;border-radius:10px;padding:8px 10px;transition:background .15s}
.bk:hover{background:var(--soft)}.bk.on{background:var(--accent-soft)}
.bk-l{font-weight:550;display:flex;align-items:center;gap:8px;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.bk-n{font-weight:650}
.bk-bar{grid-column:1/-1;height:6px;border-radius:9px;background:var(--soft);overflow:hidden}
.bk-bar i{display:block;height:100%;border-radius:9px;background:var(--c,var(--accent))}
.bk-v{grid-column:1/-1;font-size:12px;color:var(--muted)}
.av{width:26px;height:26px;border-radius:50%;display:inline-grid;place-items:center;font-size:11px;font-weight:700;color:#fff;flex:none}
/* feed */
.feed{display:flex;flex-direction:column;gap:4px;max-height:360px;overflow:auto}
.fi{display:flex;gap:12px;align-items:flex-start;text-align:left;width:100%;background:none;border:0;border-radius:12px;padding:10px;transition:background .15s}
.fi:hover{background:var(--soft)}
.fi-i{width:34px;height:34px;border-radius:10px;display:grid;place-items:center;flex:none;background:var(--accent-soft);color:var(--accent)}
.fi-b{flex:1;min-width:0}.fi-t{font-weight:600;display:flex;justify-content:space-between;gap:8px}
.fi-d{color:var(--muted);font-size:12.5px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.tag{display:inline-flex;align-items:center;gap:5px;font-size:11.5px;font-weight:600;padding:2px 8px;border-radius:99px;white-space:nowrap}
.tag.bad{background:color-mix(in srgb,var(--bad) 13%,transparent);color:var(--bad)}
.tag.warn{background:color-mix(in srgb,var(--warn) 16%,transparent);color:#b45309}
.tag.ok{background:color-mix(in srgb,var(--ok) 14%,transparent);color:#047857}
.tag.mute{background:var(--soft);color:var(--muted)}
.tag.need-y{background:color-mix(in srgb,var(--ok) 14%,transparent);color:#047857}.tag.need-m{background:color-mix(in srgb,var(--warn) 16%,transparent);color:#b45309}
.tag.need-n{background:var(--soft);color:var(--muted)}.tag.need-f{background:color-mix(in srgb,var(--accent) 13%,transparent);color:var(--accent)}
#crm.dark .tag.warn{color:#fbbf24}#crm.dark .tag.ok{color:#34d399}
.empty{color:var(--muted);text-align:center;padding:26px 10px}
/* list */
.tb{display:flex;gap:10px;flex-wrap:wrap;align-items:center;justify-content:space-between;margin-bottom:12px}
.tb-f{display:flex;gap:8px;flex-wrap:wrap}
#crm .tb-f select{width:auto;min-width:140px;padding:8px 10px}
.seg{display:inline-flex;background:var(--soft);border-radius:11px;padding:3px}
.seg button{border:0;background:none;padding:6px 12px;border-radius:8px;font-weight:550;color:var(--muted);display:inline-flex;gap:6px;align-items:center}
.seg button.on{background:var(--card);color:var(--ink);box-shadow:var(--shadow)}
.chips{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:10px}
.chip{display:inline-flex;align-items:center;gap:6px;background:var(--accent-soft);color:var(--accent);border:0;border-radius:99px;padding:4px 10px;font-size:12.5px;font-weight:600}
.bulk{display:flex;gap:10px;align-items:center;flex-wrap:wrap;background:var(--accent-soft);border-radius:12px;padding:8px 12px;margin-bottom:10px}
#crm .bulk select{width:auto;padding:6px 10px}
.tw{overflow:auto;border:1px solid var(--line);border-radius:12px}
table.lt{width:100%;border-collapse:collapse;min-width:980px}
.lt th{position:sticky;top:0;background:var(--soft);text-align:left;font-size:12px;text-transform:uppercase;letter-spacing:.04em;color:var(--mz-th-color);font-weight:650;padding:10px 12px;white-space:nowrap;user-select:none}
.lt th[data-sort]{cursor:pointer}.lt th[data-sort]:hover{color:var(--ink)}
.lt td{padding:11px 12px;border-top:1px solid var(--line);vertical-align:middle}
.lt tbody tr{cursor:pointer;transition:background .12s}
.lt tbody tr:hover{background:var(--soft)}
.lt tr.sel{background:var(--accent-soft)}
#crm .lt input[type=checkbox],#crm .bulk input[type=checkbox]{width:16px;height:16px;padding:0;accent-color:var(--accent)}
.co{display:flex;gap:10px;align-items:center}
.co-n{font-weight:650}.co-s{font-size:12px;color:var(--muted)}
.pill{display:inline-flex;align-items:center;gap:6px;padding:3px 10px;border-radius:99px;font-size:12px;font-weight:600;background:color-mix(in srgb,var(--c) 13%,transparent);color:var(--c);white-space:nowrap}
.ra{display:flex;gap:2px;justify-content:flex-end}
.ra a,.ra button{border:0;background:none;padding:6px;border-radius:8px;color:var(--muted);display:inline-grid}
.ra a:hover,.ra button:hover{background:var(--card);color:var(--accent)}
.ra button.d:hover{color:var(--bad)}
.pager{display:flex;justify-content:space-between;align-items:center;margin-top:12px;gap:10px;flex-wrap:wrap;color:var(--muted)}
.pager .pg{display:flex;gap:4px;align-items:center}
.pager button{border:1px solid var(--line);background:var(--card);border-radius:8px;padding:5px 10px;min-width:34px}
.pager button.on{background:var(--accent);color:#fff;border-color:var(--accent)}
.pager button:disabled{opacity:.4;cursor:default}
#crm .pager select{width:auto;padding:5px 8px}
/* board */
.board{display:flex;gap:12px;overflow-x:auto;padding-bottom:6px;align-items:flex-start}
.col{flex:0 0 280px;background:var(--soft);border-radius:14px;padding:10px;max-height:72vh;display:flex;flex-direction:column;border:2px dashed transparent;transition:border-color .15s}
.col.over{border-color:var(--c)}
.col-h{display:flex;justify-content:space-between;align-items:center;padding:4px 4px 10px;font-weight:650}
.col-h small{color:var(--muted);font-weight:500}
.col-b{display:flex;flex-direction:column;gap:8px;overflow:auto;min-height:60px}
.bc{background:var(--card);border:1px solid var(--line);border-left:3px solid var(--c);border-radius:11px;padding:10px 12px;cursor:grab;box-shadow:var(--shadow);transition:transform .12s,box-shadow .15s}
.bc:hover{transform:translateY(-1px);box-shadow:var(--shadow-h)}
.bc.drag{opacity:.45}
.bc-n{font-weight:650;margin-bottom:2px}
.bc-m{display:flex;justify-content:space-between;align-items:center;margin-top:8px;font-size:12px;color:var(--muted)}
/* drawer */
.ov{position:fixed;inset:0;background:rgba(15,23,42,.38);backdrop-filter:blur(2px);z-index:1050;opacity:0;pointer-events:none;transition:opacity .2s}
.ov.show{opacity:1;pointer-events:auto}
.dr{position:fixed;top:0;right:0;height:100vh;width:min(520px,100vw);background:var(--card);color:var(--ink);z-index:1060;box-shadow:-20px 0 50px rgba(15,23,42,.18);transform:translateX(100%);transition:transform .25s ease;display:flex;flex-direction:column}
.dr.show{transform:none}
.dr-h{padding:20px 22px 14px;border-bottom:1px solid var(--line)}
.dr-b{padding:18px 22px;overflow:auto;flex:1}
.dr-f{padding:14px 22px;border-top:1px solid var(--line);display:flex;gap:8px;justify-content:flex-end;flex-wrap:wrap}
.dr-t{display:flex;justify-content:space-between;gap:10px;align-items:flex-start}
.dr-t h3{font-size:19px;font-weight:750}
.x{border:0;background:var(--soft);border-radius:10px;padding:7px;display:inline-grid}
.kv{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin:14px 0}
.kv div{background:var(--soft);border-radius:11px;padding:10px 12px}
.kv small{display:block;color:var(--muted);font-size:11.5px;text-transform:uppercase;letter-spacing:.04em;font-weight:600}
.kv b{font-weight:600;word-break:break-word}
.kv .full{grid-column:1/-1}.kv .full b{font-weight:500;white-space:pre-line}.kv a{color:var(--accent)}
.sec{font-size:12px;text-transform:uppercase;letter-spacing:.05em;color:var(--muted);font-weight:700;margin:18px 0 8px}
.ct{display:flex;justify-content:space-between;align-items:center;gap:10px;border:1px solid var(--line);border-radius:12px;padding:10px 12px;margin-bottom:8px}
.ct-a{display:flex;gap:4px}
.ct-a a{display:inline-grid;padding:7px;border-radius:9px;background:var(--soft);color:var(--accent)}
.tl{border-left:2px solid var(--line);margin-left:6px;padding-left:16px}
.tl-i{position:relative;padding-bottom:14px}
.tl-i::before{content:"";position:absolute;left:-22px;top:4px;width:10px;height:10px;border-radius:50%;background:var(--accent);box-shadow:0 0 0 3px var(--card)}
.qa{background:var(--soft);border-radius:14px;padding:14px;display:grid;gap:10px;grid-template-columns:1fr 1fr}
.qa .full{grid-column:1/-1}
.qa label{font-size:12px;color:var(--muted);font-weight:600;display:block;margin-bottom:4px}
.types{display:flex;gap:6px;flex-wrap:wrap}
.types button{border:1px solid var(--line);background:var(--card);border-radius:99px;padding:5px 11px;font-size:12.5px;font-weight:550}
.types button.on{background:var(--accent);color:#fff;border-color:var(--accent)}
/* modal */
.md{position:fixed;inset:0;z-index:1070;display:grid;place-items:center;padding:20px;opacity:0;pointer-events:none;transition:opacity .2s}
.md.show{opacity:1;pointer-events:auto}
.md-bg{position:absolute;inset:0;background:rgba(15,23,42,.38);backdrop-filter:blur(2px)}
.md-c{background:var(--card);color:var(--ink);border-radius:18px;box-shadow:0 30px 80px rgba(15,23,42,.3);width:min(560px,100%);max-height:90vh;overflow:auto;transform:translateY(10px) scale(.98);transition:transform .2s}
.md.show .md-c{transform:none}
.md-c.wide{width:min(820px,100%)}
.md-h{display:flex;justify-content:space-between;align-items:center;padding:18px 22px;border-bottom:1px solid var(--line)}
.md-h h3{font-size:17px;font-weight:700}
.md-b{padding:20px 22px}
.md-f{padding:14px 22px;border-top:1px solid var(--line);display:flex;justify-content:flex-end;gap:8px}
.drop{border:2px dashed var(--line);border-radius:14px;padding:30px;text-align:center;transition:border-color .15s,background .15s;cursor:pointer}
.drop.over,.drop:hover{border-color:var(--accent);background:var(--accent-soft)}
.drop svg{width:34px;height:34px;color:var(--accent);margin-bottom:6px}
.src-g{display:grid;grid-template-columns:1.2fr 1fr;gap:18px}
@media (max-width:760px){.src-g{grid-template-columns:1fr}.kv{grid-template-columns:1fr}}
.src-i{display:flex;justify-content:space-between;align-items:center;gap:8px;padding:9px 10px;border-radius:10px}
.src-i:hover{background:var(--soft)}
.src-i.on{background:var(--accent-soft)}
.fl{display:grid;gap:12px}
.fl label{font-size:12.5px;font-weight:600;color:var(--ink2);display:block;margin-bottom:4px}
.err{color:var(--bad);font-size:12.5px;margin-top:4px}
/* settings */
.tabs{display:flex;gap:4px;border-bottom:1px solid var(--line);padding:0 22px}
.tabs button{border:0;background:none;padding:12px 12px 10px;font-weight:600;color:var(--muted);border-bottom:2px solid transparent;margin-bottom:-1px}
.tabs button.on{color:var(--accent);border-bottom-color:var(--accent)}
.st-row{display:grid;grid-template-columns:22px 1fr 110px 30px;gap:8px;align-items:center;margin-bottom:6px}
.st-row .mv{display:flex;flex-direction:column;gap:0}
.st-row .mv button{border:0;background:none;padding:0;line-height:1;color:var(--muted);font-size:11px}
#crm .st-row input,#crm .st-row select{padding:7px 10px}
.opt-list{display:flex;flex-wrap:wrap;gap:6px;margin:8px 0}
.opt{display:inline-flex;align-items:center;gap:6px;background:var(--soft);border-radius:99px;padding:4px 6px 4px 11px;font-size:13px;font-weight:550}
.opt button{border:0;background:none;padding:2px;display:inline-grid;color:var(--muted)}
.copy{display:flex;gap:6px}.copy input{font-family:ui-monospace,monospace;font-size:12.5px}
.hint{font-size:12px;color:var(--muted);margin-top:4px}
.cv-r{display:flex;justify-content:space-between;align-items:center;padding:8px 10px;border-radius:10px;cursor:pointer}
.cv-r:hover,.cv-r.on{background:var(--accent-soft)}
/* toast */
.toasts{position:fixed;bottom:22px;right:22px;z-index:1100;display:flex;flex-direction:column;gap:8px}
.toast{display:flex;align-items:center;gap:10px;background:#0f172a;color:#fff;padding:11px 16px;border-radius:12px;box-shadow:0 12px 30px rgba(0,0,0,.25);font-weight:500;animation:tin .25s ease;max-width:420px}
.toast.ok svg{color:#34d399}.toast.bad svg{color:#f87171}.toast.info svg{color:#93c5fd}
@keyframes tin{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:none}}
</style>

{{-- ================= HEADER ================= --}}
<header class="crm-head">
  <div>
    <div class="crm-eyebrow">CRM</div>
    <h1>Leads Dashboard</h1>
    <p class="crm-sub" id="crmSub"></p>
  </div>
  <div class="crm-actions">
    <div class="crm-search">
      <span data-ico="search"></span>
      <input id="crmQ" type="search" placeholder="Search company, brand, contact, email, phone…" autocomplete="off">
      <span class="crm-kbd">/</span>
    </div>
    <button class="btn icon" data-act="theme" title="Toggle dark mode"><span data-ico="moon"></span></button>
    <a class="btn" href="{{ route('leads.activity-report') }}" title="Calls, meetings and messages per salesperson"><span data-ico="chart"></span>Activity report</a>
    <button class="btn" data-act="open-sources"><span data-ico="layers"></span>Sources</button>
    <button class="btn" data-act="open-settings"><span data-ico="gear"></span>Settings</button>
    <button class="btn" data-act="open-import"><span data-ico="upload"></span>Import</button>
    <a class="btn primary" href="{{ route('leads.create') }}" title="New lead (N)"><span data-ico="plus"></span>Add New Lead</a>
  </div>
</header>

{{-- ================= KPI CARDS ================= --}}
<section class="kpis" id="crmKpis"></section>

{{-- ================= PIPELINE + TREND ================= --}}
<section class="grid g2">
  <div class="card">
    <div class="card-h"><h3>Pipeline by stage</h3><span class="muted" id="pipeTotal"></span></div>
    <div id="crmPipeline"></div>
  </div>
  <div class="card">
    <div class="card-h"><h3>Lead growth · last 12 months</h3><span class="muted" style="font-size:12px">click a month to filter</span></div>
    <div id="crmTrendSum" class="chart-sum"></div>
    <div class="area" id="crmTrend"></div>
  </div>
</section>

{{-- ================= SOURCES / SERVICES / TEAM ================= --}}
<section class="grid g3">
  <div class="card">
    <div class="card-h"><h3>Lead sources</h3><button class="link" data-act="open-sources">Manage</button></div>
    <div id="crmSources"></div>
  </div>
  <div class="card">
    <div class="card-h"><h3 id="crmServicesT">Type of service</h3></div>
    <div id="crmServices"></div>
  </div>
  <div class="card">
    <div class="card-h"><h3>Team · lead owner</h3></div>
    <div id="crmTeam"></div>
  </div>
</section>

{{-- ================= FOLLOW-UPS + ACTIVITY ================= --}}
<section class="grid g2e">
  <div class="card">
    <div class="card-h"><h3>Upcoming &amp; overdue follow-ups</h3><button class="link" data-act="quick" data-v="overdue">See overdue</button></div>
    <div class="feed" id="crmFollow"></div>
  </div>
  <div class="card">
    <div class="card-h"><h3>Recent activity</h3></div>
    <div class="feed" id="crmFeed"></div>
  </div>
</section>

{{-- ================= LEADS LIST ================= --}}
<section class="card" id="crmList">
  <div class="tb">
    <div style="display:flex;align-items:center;gap:10px">
      <h3 style="font-size:16px;font-weight:700">All leads</h3>
      <span class="tag mute" id="crmCount"></span>
    </div>
    <div class="crm-actions">
      <div class="seg">
        <button data-act="view" data-v="table"><span data-ico="list"></span>Table</button>
        <button data-act="view" data-v="board"><span data-ico="board"></span>Board</button>
      </div>
      <button class="btn sm" data-act="export" title="The leads in this list (filters applied) as a formatted Excel file"><span data-ico="download"></span>Export Excel</button>
      <a class="btn sm primary" href="{{ route('leads.create') }}"><span data-ico="plus"></span>New</a>
    </div>
  </div>
  <div class="tb-f" id="crmFilters" style="margin-bottom:10px"></div>
  <div class="chips" id="crmChips"></div>
  <div class="bulk" id="crmBulk" hidden></div>
  <div id="crmTable"></div>
  <div class="board" id="crmBoard" hidden></div>
  <div class="pager" id="crmPager"></div>
</section>

{{-- ================= DRAWER ================= --}}
<div class="ov" id="crmOv" data-act="close-all"></div>
<aside class="dr" id="crmDrawer" aria-hidden="true"></aside>

{{-- ================= IMPORT MODAL ================= --}}
<div class="md" id="mdImport">
  <div class="md-bg" data-act="close-all"></div>
  <form class="md-c" style="position:relative" method="POST" action="{{ route('leads.preview') }}" enctype="multipart/form-data">
    @csrf
    <div class="md-h"><h3>Import leads from Excel</h3><button type="button" class="x" data-act="close-all"><span data-ico="x"></span></button></div>
    <div class="md-b">
      <label class="drop" id="crmDrop">
        <span data-ico="upload"></span>
        <div style="font-weight:650" id="crmDropT">Drop your .xlsx / .xls / .csv here or click to browse</div>
        <div class="muted" style="font-size:12.5px;margin-top:4px">You'll see a preview with validation before anything is saved.</div>
        <input type="file" name="file" accept=".xlsx,.xls,.csv" required hidden id="crmFile">
      </label>
      <p class="muted" style="margin-top:14px;font-size:13px">Need the format? <a class="link" href="{{ route('leads.download-template') }}">Download the import template</a> — the same layout as <b>Export Excel</b>. Rows with a <b>Lead ID</b> (from an export) update that lead; rows without one are added as new leads. Empty cells leave a lead as it is.</p>
    </div>
    <div class="md-f"><button type="button" class="btn" data-act="close-all">Cancel</button><button class="btn primary" type="submit"><span data-ico="eye"></span>Preview import</button></div>
  </form>
</div>

{{-- ================= SOURCES MODAL ================= --}}
<div class="md" id="mdSources">
  <div class="md-bg" data-act="close-all"></div>
  <div class="md-c wide" style="position:relative">
    <div class="md-h"><h3>Lead sources</h3><button type="button" class="x" data-act="close-all"><span data-ico="x"></span></button></div>
    <div class="md-b src-g">
      <div>
        <div class="sec" style="margin-top:0">All sources</div>
        <div id="crmSrcList"></div>
      </div>
      <form method="POST" id="crmSrcForm" action="{{ route('lead-sources.store') }}" class="fl" data-idem>
        @csrf
        <input type="hidden" name="_from" value="dashboard">
        <input type="hidden" name="idempotency_token">
        <div class="sec" style="margin:0" id="crmSrcTitle">Add a source</div>
        <div>
          <label>Source name *</label>
          <input name="source_name" maxlength="100" required value="{{ old('source_name') }}" placeholder="e.g. Website, Referral, LinkedIn">
          @error('source_name')<div class="err">{{ $message }}</div>@enderror
        </div>
        <div>
          <label>Description</label>
          <textarea name="description" rows="3" maxlength="255" placeholder="Optional">{{ old('description') }}</textarea>
          @error('description')<div class="err">{{ $message }}</div>@enderror
        </div>
        <div style="display:flex;gap:8px;justify-content:flex-end">
          <button type="button" class="btn" data-act="src-reset" id="crmSrcCancel" hidden>Cancel edit</button>
          <button class="btn primary" type="submit" id="crmSrcBtn"><span data-ico="plus"></span>Add source</button>
        </div>
      </form>
    </div>
  </div>
</div>

{{-- ================= SETTINGS MODAL ================= --}}
<div class="md" id="mdSettings">
  <div class="md-bg" data-act="close-all"></div>
  <div class="md-c wide" style="position:relative">
    <div class="md-h"><h3>CRM settings</h3><button type="button" class="x" data-act="close-all"><span data-ico="x"></span></button></div>
    <div class="tabs" id="setTabs">
      <button data-act="set-tab" data-v="stages">Stages</button>
      <button data-act="set-tab" data-v="lists">Lists</button>
      <button data-act="set-tab" data-v="integrations">Meta &amp; WhatsApp</button>
    </div>
    <div class="md-b" id="setBody"></div>
    <div class="md-f"><span class="muted" style="margin-right:auto;font-size:12.5px" id="setNote"></span><button class="btn" data-act="close-all">Close</button><button class="btn primary" data-act="set-save" id="setSave"><span data-ico="check"></span>Save</button></div>
  </div>
</div>

{{-- ================= CONVERT MODAL ================= --}}
<div class="md" id="mdConvert">
  <div class="md-bg" data-act="close-all"></div>
  <div class="md-c" style="position:relative">
    <div class="md-h"><h3 id="cvT">Link to customer</h3><button type="button" class="x" data-act="close-all"><span data-ico="x"></span></button></div>
    <div class="md-b">
      <input type="search" id="cvQ" placeholder="Search customers…" autocomplete="off">
      <div id="cvList" style="margin-top:10px;max-height:300px;overflow:auto"></div>
      <p class="hint" style="margin-top:12px">Not a customer yet? <a class="link" href="{{ route('customer.create') }}" target="_blank" rel="noopener">Create the customer</a> in a new tab, then search for it here. Linking moves the lead to your first “won” stage.</p>
    </div>
    <div class="md-f"><button class="btn danger" data-act="cv-unlink" id="cvUnlink" hidden>Unlink</button><span style="flex:1"></span><button class="btn" data-act="close-all">Cancel</button><button class="btn primary" data-act="cv-save" id="cvSave" disabled><span data-ico="check"></span>Link customer</button></div>
  </div>
</div>

{{-- ================= CONFIRM MODAL ================= --}}
<div class="md" id="mdConfirm">
  <div class="md-bg" data-act="close-all"></div>
  <div class="md-c" style="position:relative;width:min(440px,100%)">
    <div class="md-b" style="text-align:center;padding-top:26px">
      <div style="width:52px;height:52px;border-radius:16px;background:color-mix(in srgb,var(--bad) 13%,transparent);color:var(--bad);display:grid;place-items:center;margin:0 auto 12px"><span data-ico="trash"></span></div>
      <h3 style="font-size:17px;font-weight:700" id="cfT"></h3>
      <p class="muted" style="margin-top:6px" id="cfD"></p>
    </div>
    <div class="md-f" style="justify-content:center"><button class="btn" data-act="close-all">Cancel</button><button class="btn primary" style="background:var(--bad)" data-act="confirm-ok">Delete</button></div>
  </div>
</div>

{{-- hidden delete forms (idempotency token is set in JS) --}}
<form method="POST" id="crmDelLead" hidden>@csrf @method('DELETE')<input type="hidden" name="idempotency_token"></form>
{{-- (2026-12-15) Excel export of the listed leads (ids posted: the filters are applied in the page) --}}
<form method="POST" id="crmExport" action="{{ route('leads.export') }}" hidden>@csrf<input type="hidden" name="ids"><input type="hidden" name="label"></form>
<form method="POST" id="crmDelSrc" hidden>@csrf @method('DELETE')<input type="hidden" name="_from" value="dashboard"><input type="hidden" name="idempotency_token"></form>

<div class="toasts" id="crmToasts"></div>

<script>
(function () {
  'use strict';
  /* ---------- data from server ---------- */
  const ROWS     = {!! json_encode($rows, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
  const STATUSES = {!! json_encode($statusList, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
  const SOURCES  = {!! json_encode($sourceList, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
  const RECENT   = {!! json_encode($recent, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
  const CRM      = {!! json_encode($crm, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
  const USERS    = {!! json_encode($userList, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
  const ME       = {{ (int) Auth::id() }};   // (2026-12-16) My leads
  // (2026-12-16) company TBC (to be confirmed): shown with the contact's name
  const isTbc = (r) => String(r.name || '').trim().toUpperCase() === 'TBC';
  const who = (r) => { const c = (r.contacts || [])[0] || {}; return c.name || c.phone || ('Lead #' + r.id); };
  const title = (r) => isTbc(r) ? '<span class="tag mute" title="Company to be confirmed">TBC</span> ' + esc(who(r)) : esc(r.name);
  const avName = (r) => isTbc(r) ? who(r) : r.name;
  const CSRF     = {!! json_encode(csrf_token(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
  const R = {
    show:     {!! json_encode(route('leads.show', '__ID__'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
    edit:     {!! json_encode(route('leads.edit', '__ID__'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
    destroy:  {!! json_encode(route('leads.destroy', '__ID__'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
    create:   {!! json_encode(route('leads.create'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
    status:   {!! json_encode(route('leads.quick-status', '__ID__'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
    activity: {!! json_encode(route('leads.quick-activity', '__ID__'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
    srcStore: {!! json_encode(route('lead-sources.store'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
    srcUpdate:{!! json_encode(route('lead-sources.update', '__ID__'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
    srcDel:   {!! json_encode(route('lead-sources.destroy', '__ID__'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
    convert:  {!! json_encode(route('leads.convert', '__ID__'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
    custSearch: {!! json_encode(route('leads.customer-search'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
    setStages:  {!! json_encode(route('leads.settings.stages'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
    setOptions: {!! json_encode(route('leads.settings.options'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
    setInteg:   {!! json_encode(route('leads.settings.integrations'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
    pmNew:      {!! json_encode(route('pm.projects.create'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
  };
  const FLASH = {
    success: {!! json_encode(session('success'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
    error:   {!! json_encode(session('error'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
    info:    {!! json_encode(session('info'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
    srcErr:  {!! json_encode($errors->has('source_name') || $errors->has('description'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
    anyErr:  {!! json_encode($errors->any() ? $errors->first() : null, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
  };
  const CURRENCY = 'AED';

  /* ---------- helpers ---------- */
  const root = document.getElementById('crm');
  const $ = (s) => root.querySelector(s);
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const z = (n) => String(n).padStart(2, '0');
  const ymd = (d) => d.getFullYear() + '-' + z(d.getMonth() + 1) + '-' + z(d.getDate());
  const shift = (n) => { const d = new Date(); d.setDate(d.getDate() + n); return ymd(d); };
  const TODAY = ymd(new Date()), WEEK = shift(7), MONTH = TODAY.slice(0, 7);
  const PREV_MONTH = (() => { const d = new Date(); d.setDate(1); d.setMonth(d.getMonth() - 1); return ymd(d).slice(0, 7); })();
  const money = (v) => CURRENCY + ' ' + Math.round(v || 0).toLocaleString('en-US');
  const short = (v) => { v = v || 0; return CURRENCY + ' ' + (v >= 1e6 ? (v / 1e6).toFixed(1) + 'M' : v >= 1e3 ? (v / 1e3).toFixed(1) + 'K' : Math.round(v)); };
  const fdate = (s) => { if (!s) return ''; const d = new Date(s + 'T00:00:00'); return d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: s.slice(0, 4) === TODAY.slice(0, 4) ? undefined : 'numeric' }); };
  const daysFrom = (s) => Math.round((new Date(s + 'T00:00:00') - new Date(TODAY + 'T00:00:00')) / 864e5);
  const rel = (s) => { if (!s) return ''; const n = daysFrom(s); return n === 0 ? 'Today' : n === 1 ? 'Tomorrow' : n === -1 ? 'Yesterday' : n > 0 ? 'in ' + n + 'd' : Math.abs(n) + 'd ago'; };
  const initials = (n) => String(n || '?').split(/\s+/).filter(Boolean).slice(0, 2).map(w => w[0]).join('').toUpperCase();
  const hue = (s) => { let h = 0; for (const c of String(s || '')) h = (h * 31 + c.charCodeAt(0)) % 360; return 'hsl(' + h + ' 62% 52%)'; };
  const avatar = (n, size) => '<span class="av" style="background:' + hue(n) + (size ? ';width:' + size + 'px;height:' + size + 'px' : '') + '">' + esc(initials(n)) + '</span>';
  const token = () => (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : 'tk-' + Date.now() + '-' + Math.random().toString(36).slice(2);
  const store = { get(k) { try { return localStorage.getItem(k); } catch (e) { return null; } }, set(k, v) { try { localStorage.setItem(k, v); } catch (e) {} } };

  /* ---------- icons ---------- */
  const P = {
    search:'<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>', plus:'<path d="M12 5v14M5 12h14"/>',
    upload:'<path d="M12 16V4m0 0-4 4m4-4 4 4M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/>', download:'<path d="M12 4v12m0 0-4-4m4 4 4-4M4 18v1a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-1"/>',
    layers:'<path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 13 9 5 9-5"/>', chart:'<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>', moon:'<path d="M21 13A9 9 0 1 1 11 3a7 7 0 0 0 10 10Z"/>',
    users:'<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18 14a6 6 0 0 1 3.5 6"/>',
    trend:'<path d="m3 17 6-6 4 4 8-8"/><path d="M15 7h6v6"/>', spark:'<path d="M12 3v4M12 17v4M3 12h4M17 12h4M6 6l2.5 2.5M15.5 15.5 18 18M6 18l2.5-2.5M15.5 8.5 18 6"/>',
    trophy:'<path d="M8 21h8M12 17v4M7 4h10v5a5 5 0 0 1-10 0V4Z"/><path d="M17 5h3v2a3 3 0 0 1-3 3M7 5H4v2a3 3 0 0 0 3 3"/>',
    cal:'<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>', alert:'<path d="M12 9v4m0 4h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/>',
    user:'<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>', clock:'<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    x:'<path d="M18 6 6 18M6 6l12 12"/>', eye:'<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
    edit:'<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/>', trash:'<path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/>',
    list:'<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>', board:'<rect x="3" y="3" width="5" height="18" rx="1.5"/><rect x="10" y="3" width="5" height="12" rx="1.5"/><rect x="17" y="3" width="4" height="8" rx="1.5"/>',
    phone:'<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2Z"/>',
    mail:'<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>', chat:'<path d="M21 12a8 8 0 0 1-11.8 7L3 21l2-6A8 8 0 1 1 21 12Z"/>',
    note:'<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9Z"/><path d="M14 3v6h6M8 13h8M8 17h5"/>', check:'<path d="M20 6 9 17l-5-5"/>',
    info:'<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>', globe:'<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>',
    arrow:'<path d="M7 17 17 7M8 7h9v9"/>',
    gear:'<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1Z"/>',
    link:'<path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7"/><path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/>',
    copy:'<rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v1"/>',
    up:'<path d="m6 15 6-6 6 6"/>', down:'<path d="m6 9 6 6 6-6"/>',
  };
  const ico = (n) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' + (P[n] || '') + '</svg>';
  const paintIcons = (scope) => (scope || root).querySelectorAll('[data-ico]').forEach(n => { n.outerHTML = ico(n.dataset.ico); });
  const actIco = (t) => { t = String(t || '').toLowerCase(); return /call|phone/.test(t) ? 'phone' : /mail/.test(t) ? 'mail' : /whats|chat|sms/.test(t) ? 'chat' : /meta|form/.test(t) ? 'globe' : /meet|visit/.test(t) ? 'users' : /follow/.test(t) ? 'cal' : 'note'; };

  /* ---------- status semantics ---------- */
  const WON = /won|convert|success|confirmed|closed[\s-]*won|signed|onboard/i;
  const LOST = /lost|reject|dead|junk|disqualif|closed[\s-]*lost|cancel|not[\s-]*interested/i;
  // stage kind (open / won / lost) is set per stage in Settings; the name patterns are only a fallback
  const KIND = {}; STATUSES.forEach(s => { KIND[s.id] = s.kind || (WON.test(s.name) ? 'won' : LOST.test(s.name) ? 'lost' : 'open'); });
  const isWon = (r) => KIND[r.status_id] ? KIND[r.status_id] === 'won' : WON.test(r.status || '');
  const isLost = (r) => !isWon(r) && (KIND[r.status_id] ? KIND[r.status_id] === 'lost' : LOST.test(r.status || ''));
  const isOpen = (r) => !isWon(r) && !isLost(r);
  const PAL = ['#6366f1', '#0ea5e9', '#f59e0b', '#8b5cf6', '#14b8a6', '#ec4899', '#f97316', '#64748b', '#06b6d4', '#84cc16'];
  const SCOL = {};
  STATUSES.forEach((s, i) => { SCOL[s.id] = KIND[s.id] === 'won' ? '#10b981' : KIND[s.id] === 'lost' ? '#ef4444' : PAL[i % PAL.length]; });
  const scol = (id) => SCOL[id] || '#94a3b8';

  const IP = !!CRM.ip_fields;   // trademark fields (brands / class / country) switched on for this company
  // (2026-12-15) prospect profile: category, size, presence, need (the store's question, e.g. "Needs Arabiio?") …
  const PROF = !!CRM.has_profile;
  const NEED_LABEL = CRM.need_label || 'Need';
  const HAS_SVC = ROWS.some(r => r.service || r.lead_type) || (CRM.services || []).length > 0;
  const needTone = (v) => { const u = String(v || '').trim().toUpperCase(); return /^(YES|NOW)$/.test(u) ? 'need-y' : /^(MAYBE|LATER)$/.test(u) ? 'need-m' : /^NO$/.test(u) ? 'need-n' : 'need-f'; };
  const needTag = (v) => v ? '<span class="tag ' + needTone(v) + '">' + esc(v) + '</span>' : '<span class="muted">—</span>';
  const webUrl = (v) => { v = String(v || '').trim(); if (!v || /\s/.test(v)) return ''; if (!/^https?:\/\//i.test(v)) v = 'https://' + v; try { const u = new URL(v); return u.hostname.includes('.') ? u.href : ''; } catch (e) { return ''; } };   // (2026-12-16)
  const igUrl = (v) => { v = String(v || '').trim(); if (!v) return ''; if (/^(https?:\/\/)?(www\.)?instagram\.com\//i.test(v)) return /^https?:/i.test(v) ? v : 'https://' + v; const h = v.replace(/^@/, ''); return /^[A-Za-z0-9._]{1,30}$/.test(h) ? 'https://instagram.com/' + h : ''; };
  const liUrl = (v) => { v = String(v || '').trim(); return v ? (/^https?:\/\//i.test(v) ? v : 'https://' + v.replace(/^\/+/, '')) : ''; };
  const sub = (r) => IP ? [r.brands, r.country].filter(Boolean).join(' · ')
      : (PROF && (r.category || r.size || r.presence) ? [r.category, r.size, r.presence].filter(Boolean).join(' · ') : (r.customer ? 'Customer: ' + r.customer : ''));
  const index = (r) => { r._s = [r.name, r.brands, r.country, r.service, r.lead_type, r.source, r.status, r.assigned, r.owner, r.class, r.customer,
      r.category, r.size, r.presence, r.need, r.budget, r.why, r.ask_for, r.instagram, r.website]
      .concat((r.contacts || []).flatMap(c => [c.name, c.email, c.phone, c.role, c.linkedin])).filter(Boolean).join(' ').toLowerCase(); };
  ROWS.forEach(index);

  /* ---------- state ---------- */
  const FKEYS = ['q', 'status', 'source', 'service', 'owner', 'assigned', 'lead_type', 'category', 'need', 'quick', 'month'];
  const S = { q: '', status: '', source: '', service: '', owner: '', assigned: '', lead_type: '', category: '', need: '', quick: '', month: '', sort: 'created', dir: 'desc', page: 1, size: 25, view: store.get('crm.view') || 'table', sel: new Set(), drawer: null, actType: 'Call' };
  const qs = new URLSearchParams(location.search);
  FKEYS.forEach(k => { if (qs.get(k)) S[k] = qs.get(k); });
  if (qs.get('view')) S.view = qs.get('view');
  if (store.get('crm.theme') === 'dark') root.classList.add('dark');

  const QUICK = {
    open:       { label: 'Open leads',          fn: isOpen },
    pipeline:   { label: 'Open pipeline',       fn: r => isOpen(r) && r.value > 0 },
    this_month: { label: 'Created this month',  fn: r => (r.created || '').startsWith(MONTH) },
    won:        { label: 'Won',                 fn: isWon },
    lost:       { label: 'Lost',                fn: isLost },
    today:      { label: 'Follow-up today',     fn: r => isOpen(r) && r.follow_up === TODAY },
    week:       { label: 'Due in next 7 days',  fn: r => isOpen(r) && r.follow_up && r.follow_up >= TODAY && r.follow_up <= WEEK },
    overdue:    { label: 'Overdue follow-ups',  fn: r => isOpen(r) && r.follow_up && r.follow_up < TODAY },
    mine:       { label: 'My leads',            fn: r => String(r.owner_id) === String(ME) },   // (2026-12-16)
    no_owner:   { label: 'No owner',            fn: r => !r.owner_id },
    unassigned: { label: 'Not assigned',        fn: r => !r.assigned_id },
    stale:      { label: 'No activity yet',     fn: r => isOpen(r) && !r.activity_count },
  };
  const eq = (v, f) => f === 'none' ? (v === null || v === undefined || v === '') : String(v ?? '') === String(f);

  function filtered() {
    const q = S.q.trim().toLowerCase();
    const terms = q ? q.split(/\s+/) : [];
    return ROWS.filter(r =>
      (!S.status || eq(r.status_id, S.status)) &&
      (!S.source || eq(r.source_id, S.source)) &&
      (!S.owner || eq(r.owner_id, S.owner)) &&
      (!S.assigned || eq(r.assigned_id, S.assigned)) &&
      (!S.service || eq(r.service, S.service)) &&
      (!S.lead_type || eq(r.lead_type, S.lead_type)) &&
      (!S.category || eq(r.category, S.category)) &&
      (!S.need || eq(r.need, S.need)) &&
      (!S.month || (r.created || '').startsWith(S.month)) &&
      (!S.quick || !QUICK[S.quick] || QUICK[S.quick].fn(r)) &&
      terms.every(t => r._s.includes(t))
    );
  }
  const SORT = {
    name: r => (r.name || '').toLowerCase(), status: r => (r.status || '~').toLowerCase(), source: r => (r.source || '~').toLowerCase(),
    value: r => r.value || 0, need: r => (r.need || '~').toLowerCase(), assigned: r => (r.assigned || '~').toLowerCase(), owner: r => (r.owner || '~').toLowerCase(), follow_up: r => r.follow_up || '9999', created: r => (r.created || '') + String(r.id).padStart(9, '0'),
  };
  function sorted(list) {
    const f = SORT[S.sort] || SORT.created, d = S.dir === 'asc' ? 1 : -1;
    return list.slice().sort((a, b) => { const x = f(a), y = f(b); return x < y ? -d : x > y ? d : 0; });
  }
  function sync() {
    const p = new URLSearchParams();
    FKEYS.forEach(k => { if (S[k]) p.set(k, S[k]); });
    if (S.view !== 'table') p.set('view', S.view);
    const s = p.toString();
    try { history.replaceState(null, '', location.pathname + (s ? '?' + s : '')); } catch (e) {}
  }

  /* ---------- labels for chips/filters ---------- */
  const statusName = (v) => v === 'none' ? 'No status' : (STATUSES.find(s => String(s.id) === String(v)) || {}).name || v;
  const sourceName = (v) => v === 'none' ? 'No source' : (SOURCES.find(s => String(s.id) === String(v)) || {}).name || v;
  const userName = (v) => { if (v === 'none') return 'Unassigned'; const r = ROWS.find(x => String(x.assigned_id) === String(v)); return r ? r.assigned : v; };
  const ownerName = (v) => { if (v === 'none') return 'No owner'; const u = (USERS || []).find(x => String(x.id) === String(v)); const r = ROWS.find(x => String(x.owner_id) === String(v)); return u ? u.name : (r ? r.owner : v); };
  const monthName = (m) => new Date(m + '-01T00:00:00').toLocaleDateString('en-GB', { month: 'long', year: 'numeric' });

  /* ================= CHART HELPERS ================= */
  const lastMonths = (n) => { const out = []; for (let i = n - 1; i >= 0; i--) { const d = new Date(); d.setDate(1); d.setMonth(d.getMonth() - i); out.push(ymd(d).slice(0, 7)); } return out; };
  const monthly = (n, fn) => lastMonths(n).map(m => fn(ROWS.filter(r => (r.created || '').startsWith(m)), m));
  const mShort = (m) => new Date(m + '-01T00:00:00').toLocaleDateString('en-GB', { month: 'short' });
  // smooth path through points (Catmull-Rom -> cubic Bezier)
  function smooth(pts) {
    if (pts.length < 2) return pts.length ? 'M' + pts[0][0] + ',' + pts[0][1] : '';
    let d = 'M' + pts[0][0] + ',' + pts[0][1];
    for (let i = 0; i < pts.length - 1; i++) {
      const p0 = pts[i - 1] || pts[i], p1 = pts[i], p2 = pts[i + 1], p3 = pts[i + 2] || p2;
      const c1x = p1[0] + (p2[0] - p0[0]) / 6, c1y = p1[1] + (p2[1] - p0[1]) / 6;
      const c2x = p2[0] - (p3[0] - p1[0]) / 6, c2y = p2[1] - (p3[1] - p1[1]) / 6;
      const lo = Math.min(p1[1], p2[1]), hi = Math.max(p1[1], p2[1]), cl = (v) => Math.max(lo, Math.min(hi, v));
      d += ' C' + c1x.toFixed(1) + ',' + cl(c1y).toFixed(1) + ' ' + c2x.toFixed(1) + ',' + cl(c2y).toFixed(1) + ' ' + p2[0].toFixed(1) + ',' + p2[1].toFixed(1);
    }
    return d;
  }
  let gid = 0;
  function spark(vals, color) {
    const W = 96, H = 34, max = Math.max(1, ...vals), id = 'sg' + (++gid);
    const pts = vals.map((v, i) => [i * W / Math.max(1, vals.length - 1), H - 3 - (v / max) * (H - 8)]);
    const line = smooth(pts);
    return '<svg class="spark" viewBox="0 0 ' + W + ' ' + H + '" preserveAspectRatio="none"><defs><linearGradient id="' + id + '" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="' + color + '" stop-opacity=".28"/><stop offset="1" stop-color="' + color + '" stop-opacity="0"/></linearGradient></defs>' +
      '<path d="' + line + ' L' + W + ',' + H + ' L0,' + H + ' Z" fill="url(#' + id + ')"/><path d="' + line + '" fill="none" stroke="' + color + '" stroke-width="2" stroke-linecap="round"/>' +
      '<circle cx="' + pts[pts.length - 1][0] + '" cy="' + pts[pts.length - 1][1] + '" r="2.8" fill="' + color + '"/></svg>';
  }

  /* ================= RENDER ================= */
  function renderKpis() {
    const open = ROWS.filter(isOpen), won = ROWS.filter(isWon), lost = ROWS.filter(isLost);
    const sum = (a) => a.reduce((t, r) => t + (r.value || 0), 0);
    const tm = ROWS.filter(QUICK.this_month.fn).length, lm = ROWS.filter(r => (r.created || '').startsWith(PREV_MONTH)).length;
    const delta = lm ? Math.round((tm - lm) / lm * 100) : (tm ? 100 : 0);
    const closed = won.length + lost.length, rate = closed ? Math.round(won.length / closed * 100) : 0;
    const c = (k) => ROWS.filter(QUICK[k].fn).length;
    let cum = ROWS.filter(r => (r.created || '') < lastMonths(6)[0]).length;
    const SP = {
      '':         monthly(6, rs => (cum += rs.length)),
      pipeline:   monthly(6, rs => rs.filter(isOpen).reduce((t, r) => t + (r.value || 0), 0)),
      this_month: monthly(6, rs => rs.length),
      won:        monthly(6, rs => rs.filter(isWon).length),
    };
    const cards = [
      { k: '',           l: 'Total leads',      v: ROWS.length.toLocaleString(), s: open.length + ' open · ' + lost.length + ' lost', i: 'users', t: '#6366f1' },
      { k: 'pipeline',   l: 'Open pipeline',    v: short(sum(open)), s: open.filter(r => r.value > 0).length + ' deals with value', i: 'trend', t: '#8b5cf6' },
      { k: 'this_month', l: 'New this month',   v: tm, s: '<span class="' + (delta >= 0 ? 'up' : 'down') + '">' + (delta >= 0 ? '▲' : '▼') + ' ' + Math.abs(delta) + '%</span> vs last month (' + lm + ')', i: 'spark', t: '#0ea5e9' },
      { k: 'won',        l: 'Won',              v: won.length, s: rate + '% win rate · ' + short(sum(won)), i: 'trophy', t: '#10b981' },
      { k: 'today',      l: 'Follow-ups today', v: c('today'), s: c('week') + ' due in the next 7 days', i: 'cal', t: '#f59e0b' },
      { k: 'overdue',    l: 'Overdue',          v: c('overdue'), s: 'follow-ups past their date', i: 'alert', t: '#ef4444' },
      { k: 'mine',       l: 'My leads',         v: c('mine'), s: c('no_owner') + ' leads have no owner', i: 'user', t: '#64748b' },
      { k: 'stale',      l: 'Untouched',        v: c('stale'), s: 'open leads with no activity', i: 'clock', t: '#ec4899' },
    ];
    $('#crmKpis').innerHTML = cards.map(x =>
      '<button class="kpi' + ((x.k ? S.quick === x.k : !anyFilter()) ? ' on' : '') + '" style="--t:' + x.t + '" data-act="quick" data-v="' + x.k + '">' +
      '<div class="kpi-top"><span class="kpi-l">' + x.l + '</span><span class="kpi-i">' + ico(x.i) + '</span></div>' +
      '<div class="kpi-row"><div class="kpi-v">' + x.v + '</div>' + (SP[x.k] ? spark(SP[x.k], x.t) : '') + '</div><div class="kpi-s">' + x.s + '</div></button>').join('');
    $('#crmSub').textContent = ROWS.length + ' leads · ' + money(sum(open)) + ' in open pipeline · ' + c('today') + ' follow-ups today';
  }
  const anyFilter = () => FKEYS.some(k => S[k]);

  function stageGroups(list) {
    const g = STATUSES.map(s => ({ id: String(s.id), name: s.name, c: scol(s.id), rows: list.filter(r => String(r.status_id) === String(s.id)) }));
    const none = list.filter(r => !r.status_id);
    if (none.length) g.push({ id: 'none', name: 'No status', c: '#94a3b8', rows: none });
    return g;
  }
  function renderPipeline() {
    const g = stageGroups(ROWS), tot = ROWS.length || 1;
    const val = (a) => a.reduce((t, r) => t + (r.value || 0), 0);
    $('#pipeTotal').textContent = money(val(ROWS)) + ' total value';
    const segs = g.filter(x => x.rows.length), R0 = 72, C = 2 * Math.PI * R0;
    let acc = 0;
    const sel = S.status ? g.find(x => x.id === S.status) : null;
    const donut = '<div class="donut"><svg viewBox="0 0 200 200">' +
      '<circle cx="100" cy="100" r="' + R0 + '" fill="none" stroke="var(--soft)" stroke-width="24"/>' +
      segs.map(x => {
        const len = x.rows.length / tot * C, gap = segs.length > 1 ? Math.min(3, len / 3) : 0;
        const out = '<circle class="seg" cx="100" cy="100" r="' + R0 + '" fill="none" stroke="' + x.c + '" stroke-width="24" stroke-dasharray="' + (len - gap).toFixed(2) + ' ' + (C - len + gap).toFixed(2) + '" stroke-dashoffset="' + (-acc).toFixed(2) + '" transform="rotate(-90 100 100)" style="opacity:' + (S.status && S.status !== x.id ? .3 : 1) + '" data-act="filter" data-k="status" data-v="' + x.id + '"><title>' + esc(x.name) + ': ' + x.rows.length + ' (' + Math.round(x.rows.length / tot * 100) + '%)</title></circle>';
        acc += len; return out;
      }).join('') + '</svg><div class="donut-c"><b>' + (sel ? sel.rows.length : ROWS.length) + '</b><span>' + esc(sel ? sel.name : 'total leads') + '</span></div></div>';
    $('#crmPipeline').innerHTML = '<div class="pipe">' + donut +
      '<div class="stage-list">' + (g.length ? g.map(x =>
        '<button class="stage' + (S.status === x.id ? ' on' : '') + '" style="--c:' + x.c + '" data-act="filter" data-k="status" data-v="' + x.id + '" title="' + esc(x.name) + ': ' + x.rows.length + ' leads · ' + money(val(x.rows)) + '">' +
        '<span class="stage-n"><span class="dot"></span>' + esc(x.name) + '</span>' +
        '<span class="stage-v"><b>' + x.rows.length + '</b><span style="min-width:30px;text-align:right">' + Math.round(x.rows.length / tot * 100) + '%</span></span></button>').join('') : '<div class="empty">No lead statuses set up yet.</div>') + '</div></div>';
  }
  let TREND = [];
  function renderTrend() {
    const data = TREND = monthly(12, (rs, m) => ({ m, n: rs.length, w: rs.filter(isWon).length, v: rs.reduce((t, r) => t + (r.value || 0), 0) }));
    const sum = (k) => data.reduce((t, d) => t + d[k], 0);
    const half = (k, a, b) => data.slice(a, b).reduce((t, d) => t + d[k], 0);
    const last6 = half('n', 6, 12), prev6 = half('n', 0, 6), gr = prev6 ? Math.round((last6 - prev6) / prev6 * 100) : (last6 ? 100 : 0);
    $('#crmTrendSum').innerHTML =
      '<div><small><span class="lg" style="background:var(--accent)"></span>Leads created</small><b>' + sum('n') + '</b></div>' +
      '<div><small><span class="lg" style="background:#10b981"></span>Won</small><b>' + sum('w') + '</b></div>' +
      '<div><small>Value added</small><b>' + short(sum('v')) + '</b></div>' +
      '<div><small>Last 6 vs prior 6 months</small><b class="' + (gr >= 0 ? 'up' : 'down') + '">' + (gr >= 0 ? '▲ ' : '▼ ') + Math.abs(gr) + '%</b></div>';
    const W = 640, H = 290, L = 34, Rt = 10, T = 14, B = 30, iw = W - L - Rt, ih = H - T - B;
    const top = Math.max(4, Math.ceil(Math.max(...data.map(d => d.n)) * 1.15));
    const step = Math.max(1, Math.ceil(top / 4));
    const ymax = step * 4;
    const x = (i) => L + i * iw / (data.length - 1), y = (v) => T + ih - v / ymax * ih;
    const pn = data.map((d, i) => [x(i), y(d.n)]), pw = data.map((d, i) => [x(i), y(d.w)]);
    const ln = smooth(pn), lw = smooth(pw);
    let grid = '';
    for (let k = 0; k <= 4; k++) { const v = k * step, yy = y(v); grid += '<line x1="' + L + '" x2="' + (W - Rt) + '" y1="' + yy + '" y2="' + yy + '" stroke="var(--line)" stroke-dasharray="' + (k ? '3 4' : '0') + '"/><text x="' + (L - 8) + '" y="' + (yy + 4) + '" text-anchor="end" font-size="11" fill="var(--muted)">' + v + '</text>'; }
    const labels = data.map((d, i) => '<text x="' + x(i) + '" y="' + (H - 8) + '" text-anchor="middle" font-size="11" fill="' + (S.month === d.m ? 'var(--accent)' : 'var(--muted)') + '" font-weight="' + (S.month === d.m ? 700 : 400) + '">' + mShort(d.m) + '</text>').join('');
    const sel = data.findIndex(d => d.m === S.month);
    const colW = iw / (data.length - 1);
    $('#crmTrend').innerHTML = '<svg viewBox="0 0 ' + W + ' ' + H + '" preserveAspectRatio="none">' +
      '<defs><linearGradient id="agN" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#6366f1" stop-opacity=".32"/><stop offset="1" stop-color="#6366f1" stop-opacity="0"/></linearGradient>' +
      '<linearGradient id="agW" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#10b981" stop-opacity=".25"/><stop offset="1" stop-color="#10b981" stop-opacity="0"/></linearGradient>' +
      '<linearGradient id="alN" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#6366f1"/><stop offset="1" stop-color="#8b5cf6"/></linearGradient></defs>' +
      grid + (sel >= 0 ? '<rect x="' + (x(sel) - colW / 2) + '" y="' + T + '" width="' + colW + '" height="' + ih + '" fill="var(--accent-soft)" rx="8"/>' : '') +
      '<path d="' + ln + ' L' + x(data.length - 1) + ',' + y(0) + ' L' + L + ',' + y(0) + ' Z" fill="url(#agN)"/>' +
      '<path d="' + lw + ' L' + x(data.length - 1) + ',' + y(0) + ' L' + L + ',' + y(0) + ' Z" fill="url(#agW)"/>' +
      '<path d="' + ln + '" fill="none" stroke="url(#alN)" stroke-width="3" stroke-linecap="round" vector-effect="non-scaling-stroke"/>' +
      '<path d="' + lw + '" fill="none" stroke="#10b981" stroke-width="2.2" stroke-dasharray="5 4" stroke-linecap="round" vector-effect="non-scaling-stroke"/>' +
      '<line id="trendGuide" y1="' + T + '" y2="' + (T + ih) + '" stroke="var(--accent)" stroke-width="1" stroke-dasharray="3 3" opacity="0" vector-effect="non-scaling-stroke"/>' +
      data.map((d, i) => d.n ? '<circle cx="' + x(i) + '" cy="' + y(d.n) + '" r="3.5" fill="var(--card)" stroke="#6366f1" stroke-width="2" vector-effect="non-scaling-stroke"/>' : '').join('') +
      labels +
      data.map((d, i) => '<rect class="hit" data-i="' + i + '" data-act="filter" data-k="month" data-v="' + d.m + '" x="' + (x(i) - colW / 2) + '" y="' + T + '" width="' + colW + '" height="' + (ih + B) + '" fill="transparent"/>').join('') +
      '</svg><div class="tip" id="trendTip"></div>';
  }
  // hover tooltip for the growth chart
  root.addEventListener('mousemove', (e) => {
    const h = e.target.closest && e.target.closest('#crmTrend .hit');
    const tip = $('#trendTip'), guide = $('#trendGuide');
    if (!tip) return;
    if (!h) { tip.style.opacity = 0; if (guide) guide.setAttribute('opacity', 0); return; }
    const d = TREND[+h.dataset.i], box = $('#crmTrend').getBoundingClientRect(), r = h.getBoundingClientRect();
    tip.innerHTML = '<b>' + monthName(d.m) + '</b><br>' + d.n + ' leads · ' + d.w + ' won<br>' + money(d.v) + ' value';
    tip.style.left = (r.left + r.width / 2 - box.left) + 'px'; tip.style.top = (e.clientY - box.top) + 'px'; tip.style.opacity = 1;
    const cx = (+h.getAttribute('x')) + (+h.getAttribute('width')) / 2;
    if (guide) { guide.setAttribute('x1', cx); guide.setAttribute('x2', cx); guide.setAttribute('opacity', .6); }
  });
  function bars(items, key, opts) {
    opts = opts || {};
    if (!items.length) return '<div class="empty">Nothing here yet.</div>';
    const max = Math.max(1, ...items.map(i => i.n));
    return items.slice(0, opts.limit || 7).map(i =>
      '<button class="bk' + (String(S[key]) === String(i.v) ? ' on' : '') + '" data-act="filter" data-k="' + key + '" data-v="' + esc(i.v) + '" style="--c:' + (i.c || 'var(--accent)') + '">' +
      '<span class="bk-l">' + (opts.avatar ? (i.v === 'none' ? '<span class="av" style="background:#94a3b8">?</span>' : avatar(i.label)) : '') + esc(i.label) + '</span><span class="bk-n">' + i.n + '</span>' +
      '<span class="bk-bar"><i style="width:' + (i.n / max * 100) + '%"></i></span>' +
      '<span class="bk-v">' + short(i.val) + (i.won !== undefined ? ' · ' + i.won + ' won' : '') + '</span></button>').join('');
  }
  function groupBy(fnKey, fnLabel, noneLabel) {
    const m = new Map();
    ROWS.forEach(r => { const k = fnKey(r); const id = (k === null || k === undefined || k === '') ? 'none' : String(k);
      if (!m.has(id)) m.set(id, { v: id, label: id === 'none' ? noneLabel : fnLabel(r), n: 0, val: 0, won: 0 });
      const o = m.get(id); o.n++; o.val += r.value || 0; if (isWon(r)) o.won++; });
    return [...m.values()].sort((a, b) => b.n - a.n);
  }
  function renderBreakdowns() {
    const src = groupBy(r => r.source_id, r => r.source || 'Unknown', 'No source');
    SOURCES.forEach(s => { if (!src.find(x => x.v === String(s.id))) src.push({ v: String(s.id), label: s.name, n: 0, val: 0, won: 0 }); });
    src.forEach((s, i) => s.c = PAL[i % PAL.length]);
    $('#crmSources').innerHTML = bars(src, 'source');
    // (2026-12-15) a company that does not use services sees its categories here
    const byCat = PROF && !HAS_SVC;
    const svc = byCat ? groupBy(r => r.category, r => r.category, 'No category') : groupBy(r => r.service, r => r.service, 'Not specified');
    svc.forEach((s, i) => s.c = PAL[(i + 3) % PAL.length]);
    $('#crmServicesT').textContent = byCat ? 'Category' : 'Type of service';
    $('#crmServices').innerHTML = bars(svc, byCat ? 'category' : 'service');
    $('#crmTeam').innerHTML = bars(groupBy(r => r.owner_id, r => r.owner || 'User #' + r.owner_id, 'No owner'), 'owner', { avatar: true });
  }
  function renderFollow() {
    const list = ROWS.filter(r => isOpen(r) && r.follow_up && r.follow_up <= WEEK).sort((a, b) => a.follow_up < b.follow_up ? -1 : 1).slice(0, 10);
    $('#crmFollow').innerHTML = list.length ? list.map(r => {
      const n = daysFrom(r.follow_up), cls = n < 0 ? 'bad' : n === 0 ? 'warn' : 'mute';
      const a = (r.activities || [])[0];
      return '<button class="fi" data-act="drawer" data-id="' + r.id + '"><span class="fi-i" style="' + (n < 0 ? 'background:color-mix(in srgb,var(--bad) 12%,transparent);color:var(--bad)' : '') + '">' + ico('cal') + '</span>' +
        '<span class="fi-b"><span class="fi-t"><span>' + title(r) + '</span><span class="tag ' + cls + '">' + rel(r.follow_up) + '</span></span>' +
        '<span class="fi-d">' + esc(a ? (a.type + (a.description ? ' — ' + a.description : '')) : 'Follow up') + ' · ' + esc(r.owner || r.assigned || 'No owner') + '</span></span></button>';
    }).join('') : '<div class="empty">' + ico('check') + '<div style="margin-top:6px">No follow-ups due this week. Nice.</div></div>';
  }
  function renderFeed() {
    $('#crmFeed').innerHTML = RECENT.length ? RECENT.slice(0, 15).map(a =>
      '<button class="fi" data-act="drawer" data-id="' + a.lead_id + '"><span class="fi-i">' + ico(actIco(a.type)) + '</span>' +
      '<span class="fi-b"><span class="fi-t"><span>' + esc(a.type || 'Activity') + ' · ' + esc(a.lead || '') + '</span><span class="muted" style="font-weight:500;font-size:12px">' + (a.date ? rel(a.date) : '') + '</span></span>' +
      '<span class="fi-d">' + esc(a.description || 'No notes') + (a.by ? ' · by ' + esc(a.by) : '') + '</span></span></button>').join('')
      : '<div class="empty">No activities logged yet. Open a lead to log a call or meeting.</div>';
  }
  function renderFilters() {
    const opt = (v, l, cur) => '<option value="' + esc(v) + '"' + (String(cur) === String(v) ? ' selected' : '') + '>' + esc(l) + '</option>';
    const uniq = (f) => [...new Set(ROWS.map(f).filter(Boolean))].sort();
    const users = groupBy(r => r.assigned_id, r => r.assigned || 'User #' + r.assigned_id, 'Unassigned');
    const owners = groupBy(r => r.owner_id, r => r.owner || 'User #' + r.owner_id, 'No owner');
    $('#crmFilters').innerHTML =
      '<select data-f="status">' + opt('', 'All stages', S.status) + STATUSES.map(s => opt(s.id, s.name, S.status)).join('') + opt('none', 'No status', S.status) + '</select>' +
      '<select data-f="source">' + opt('', 'All sources', S.source) + SOURCES.map(s => opt(s.id, s.name, S.source)).join('') + opt('none', 'No source', S.source) + '</select>' +
      (PROF ? '<select data-f="category">' + opt('', 'All categories', S.category) + [...new Set((CRM.categories || []).concat(uniq(r => r.category)))].map(s => opt(s, s, S.category)).join('') + opt('none', 'No category', S.category) + '</select>' +
        '<select data-f="need" title="' + esc(NEED_LABEL) + '">' + opt('', NEED_LABEL + ' — any', S.need) + [...new Set((CRM.needs || []).concat(uniq(r => r.need)))].map(s => opt(s, s, S.need)).join('') + opt('none', 'Not asked', S.need) + '</select>' : '') +
      (HAS_SVC ? '<select data-f="service">' + opt('', 'All services', S.service) + uniq(r => r.service).map(s => opt(s, s, S.service)).join('') + '</select>' +
      '<select data-f="lead_type">' + opt('', 'All lead types', S.lead_type) + uniq(r => r.lead_type).map(s => opt(s, s, S.lead_type)).join('') + '</select>' : '') +
      '<select data-f="owner" title="Lead owner">' + opt('', 'Any owner', S.owner) + owners.map(u => opt(u.v, u.label, S.owner)).join('') + '</select>' +
      '<select data-f="assigned" title="Assigned to">' + opt('', 'Assigned: anyone', S.assigned) + users.map(u => opt(u.v, u.label, S.assigned)).join('') + '</select>' +
      '<select data-f="quick">' + opt('', 'Quick view…', S.quick) + Object.keys(QUICK).map(k => opt(k, QUICK[k].label, S.quick)).join('') + '</select>';
  }
  function renderChips(count) {
    const lab = { q: v => 'Search: “' + v + '”', status: v => 'Stage: ' + statusName(v), source: v => 'Source: ' + sourceName(v), service: v => 'Service: ' + (v === 'none' ? 'Not specified' : v),
      owner: v => 'Owner: ' + ownerName(v), assigned: v => 'Assigned: ' + userName(v), lead_type: v => 'Type: ' + v,
      category: v => 'Category: ' + (v === 'none' ? 'not set' : v), need: v => NEED_LABEL + ' ' + (v === 'none' ? 'not asked' : v), quick: v => (QUICK[v] || {}).label || v, month: v => 'Created: ' + monthName(v) };
    const act = FKEYS.filter(k => S[k]);
    $('#crmChips').innerHTML = act.map(k => '<button class="chip" data-act="unfilter" data-k="' + k + '">' + esc(lab[k](S[k])) + ico('x') + '</button>').join('') +
      (act.length > 1 ? '<button class="link" data-act="quick" data-v="">Clear all</button>' : '');
    $('#crmCount').textContent = count === ROWS.length ? count + ' leads' : count + ' of ' + ROWS.length;
  }
  function renderBulk() {
    const b = $('#crmBulk');
    if (!S.sel.size) { b.hidden = true; return; }
    b.hidden = false;
    b.innerHTML = '<b>' + S.sel.size + ' selected</b>' +
      '<select id="crmBulkStatus"><option value="">Move to stage…</option>' + STATUSES.map(s => '<option value="' + s.id + '">' + esc(s.name) + '</option>').join('') + '</select>' +
      '<button class="btn sm" data-act="export-sel">' + ico('download') + 'Export selected</button>' +
      '<button class="link" data-act="clear-sel">Clear selection</button>';
  }
  function th(k, l, style) {
    const on = S.sort === k;
    return '<th data-sort="' + k + '"' + (style ? ' style="' + style + '"' : '') + '>' + l + (on ? (S.dir === 'asc' ? ' ↑' : ' ↓') : '') + '</th>';
  }
  function fuCell(r) {
    if (!r.follow_up) return '<span class="muted">—</span>';
    if (!isOpen(r)) return '<span class="muted">' + fdate(r.follow_up) + '</span>';
    const n = daysFrom(r.follow_up);
    return '<span class="tag ' + (n < 0 ? 'bad' : n === 0 ? 'warn' : n <= 7 ? 'ok' : 'mute') + '">' + fdate(r.follow_up) + ' · ' + rel(r.follow_up) + '</span>';
  }
  function renderTable(list) {
    const start = (S.page - 1) * S.size, page = list.slice(start, start + S.size);
    const allSel = page.length && page.every(r => S.sel.has(r.id));
    if (!list.length) {
      $('#crmTable').innerHTML = '<div class="empty" style="padding:50px 10px">' + ico('search') + '<div style="font-weight:650;color:var(--ink);margin-top:8px">No leads match these filters</div>' +
        '<div style="margin:6px 0 14px">Try clearing a filter, or add a new lead.</div><button class="btn sm" data-act="quick" data-v="">Clear filters</button> <a class="btn sm primary" href="' + R.create + '">' + ico('plus') + 'New lead</a></div>';
      return;
    }
    $('#crmTable').innerHTML = '<div class="tw"><table class="lt"><thead><tr>' +
      '<th style="width:36px"><input type="checkbox" data-act="sel-page"' + (allSel ? ' checked' : '') + '></th>' +
      th('name', 'Company') + '<th>Contact</th>' + (PROF ? th('need', esc(NEED_LABEL)) : '') + (HAS_SVC ? '<th>Service</th>' : '') + th('source', 'Source') + th('status', 'Stage') + th('value', 'Value', 'text-align:right') + th('owner', 'Lead owner') + th('follow_up', 'Next follow-up') + th('created', 'Created') + '<th></th></tr></thead><tbody>' +
      page.map(r => {
        const c = (r.contacts || [])[0];
        return '<tr data-act="drawer" data-id="' + r.id + '" class="' + (S.sel.has(r.id) ? 'sel' : '') + '">' +
          '<td><input type="checkbox" data-act="sel" data-id="' + r.id + '"' + (S.sel.has(r.id) ? ' checked' : '') + '></td>' +
          '<td><div class="co">' + avatar(avName(r), 32) + '<div><div class="co-n">' + title(r) + '</div><div class="co-s">' + esc(sub(r) || '—') + '</div></div></div></td>' +
          '<td>' + (c ? '<div>' + esc(c.name || '—') + '</div><div class="co-s">' + esc(c.email || c.phone || '') + (r.contacts.length > 1 ? ' +' + (r.contacts.length - 1) : '') + '</div>' : '<span class="muted">—</span>') + '</td>' +
          (PROF ? '<td>' + needTag(r.need) + '</td>' : '') +
          (HAS_SVC ? '<td>' + esc(r.service || '—') + (r.lead_type ? '<div class="co-s">' + esc(r.lead_type) + '</div>' : '') + '</td>' : '') +
          '<td>' + esc(r.source || '—') + '</td>' +
          '<td><span class="pill" style="--c:' + scol(r.status_id) + '"><span class="dot"></span>' + esc(r.status || 'No status') + '</span></td>' +
          '<td style="text-align:right;font-weight:600">' + (r.value ? money(r.value) : '<span class="muted">—</span>') + '</td>' +
          '<td>' + (r.owner ? '<div class="co">' + avatar(r.owner, 24) + esc(r.owner) + '</div>' : '<span class="tag mute">No owner</span>')
            + (r.assigned && r.assigned !== r.owner ? '<div class="co-s">Assigned: ' + esc(r.assigned) + '</div>' : '') + '</td>' +
          '<td>' + fuCell(r) + '</td>' +
          '<td class="muted" style="white-space:nowrap">' + fdate(r.created) + '</td>' +
          '<td><div class="ra"><a data-act="link" href="' + R.show.replace('__ID__', r.id) + '" title="Open">' + ico('eye') + '</a>' +
          '<a data-act="link" href="' + R.edit.replace('__ID__', r.id) + '" title="Edit">' + ico('edit') + '</a>' +
          '<button class="d" data-act="del" data-id="' + r.id + '" title="Delete">' + ico('trash') + '</button></div></td></tr>';
      }).join('') + '</tbody></table></div>';
  }
  function renderPager(n) {
    if (S.view !== 'table' || !n) { $('#crmPager').innerHTML = ''; return; }
    const pages = Math.max(1, Math.ceil(n / S.size));
    if (S.page > pages) S.page = pages;
    const from = (S.page - 1) * S.size + 1, to = Math.min(n, S.page * S.size);
    const nums = [];
    for (let p = 1; p <= pages; p++) if (p === 1 || p === pages || Math.abs(p - S.page) <= 1) nums.push(p); else if (nums[nums.length - 1] !== '…') nums.push('…');
    $('#crmPager').innerHTML = '<span>Showing ' + from + '–' + to + ' of ' + n + '</span><div class="pg">' +
      '<select id="crmSize">' + [10, 25, 50, 100].map(s => '<option' + (s === S.size ? ' selected' : '') + '>' + s + '</option>').join('') + '</select>' +
      '<button data-act="page" data-v="' + (S.page - 1) + '"' + (S.page <= 1 ? ' disabled' : '') + '>‹</button>' +
      nums.map(p => p === '…' ? '<span>…</span>' : '<button data-act="page" data-v="' + p + '" class="' + (p === S.page ? 'on' : '') + '">' + p + '</button>').join('') +
      '<button data-act="page" data-v="' + (S.page + 1) + '"' + (S.page >= pages ? ' disabled' : '') + '>›</button></div>';
  }
  function renderBoard(list) {
    const g = stageGroups(list);
    if (!STATUSES.length) { $('#crmBoard').innerHTML = '<div class="empty">Set up lead statuses to use the board.</div>'; return; }
    $('#crmBoard').innerHTML = g.map(x =>
      '<div class="col" style="--c:' + x.c + '" data-col="' + x.id + '"><div class="col-h"><span style="display:flex;gap:7px;align-items:center"><span class="dot"></span>' + esc(x.name) + ' <small>' + x.rows.length + '</small></span><small>' + short(x.rows.reduce((t, r) => t + (r.value || 0), 0)) + '</small></div>' +
      '<div class="col-b">' + (x.rows.slice(0, 60).map(r =>
        '<div class="bc" draggable="true" data-id="' + r.id + '" data-act="drawer">' +
        '<div class="bc-n">' + title(r) + '</div><div class="co-s">' + esc([r.category, r.service, r.source].filter(Boolean).join(' · ') || '—') + '</div>' + (PROF && r.need ? '<div style="margin-top:4px">' + needTag(r.need) + '</div>' : '') +
        '<div class="bc-m"><span style="font-weight:650;color:var(--ink)">' + (r.value ? short(r.value) : '—') + '</span>' +
        (r.follow_up && isOpen(r) ? '<span class="tag ' + (r.follow_up < TODAY ? 'bad' : r.follow_up === TODAY ? 'warn' : 'mute') + '">' + rel(r.follow_up) + '</span>' : '') +
        ((r.owner || r.assigned) ? avatar(r.owner || r.assigned, 22) : '') + '</div></div>').join('') || '<div class="muted" style="text-align:center;padding:14px;font-size:12.5px">Drop leads here</div>') +
        (x.rows.length > 60 ? '<div class="muted" style="text-align:center;font-size:12px">+' + (x.rows.length - 60) + ' more — use filters or table view</div>' : '') +
      '</div></div>').join('');
  }
  function renderList() {
    const list = sorted(filtered());
    renderFilters(); renderChips(list.length); renderBulk();
    root.querySelectorAll('[data-act="view"]').forEach(b => b.classList.toggle('on', b.dataset.v === S.view));
    $('#crmTable').hidden = S.view !== 'table';
    $('#crmBoard').hidden = S.view !== 'board';
    if (S.view === 'board') renderBoard(list); else renderTable(list);
    renderPager(list.length);
  }
  function render() {
    renderKpis(); renderPipeline(); renderTrend(); renderBreakdowns(); renderFollow(); renderFeed(); renderList(); sync();
    if (S.drawer) renderDrawer(S.drawer);
  }

  /* ================= DRAWER ================= */
  function renderDrawer(id) {
    const r = ROWS.find(x => String(x.id) === String(id));
    if (!r) return;
    const wa = (p) => String(p || '').replace(/\D/g, '');
    const types = ['Call', 'Email', 'Meeting', 'WhatsApp', 'Follow-up', 'Note'];
    $('#crmDrawer').innerHTML =
      '<div class="dr-h"><div class="dr-t"><div class="co">' + avatar(avName(r), 44) + '<div><h3>' + title(r) + '</h3><div class="muted" style="font-size:13px">' + esc((IP ? [r.brands, r.country].filter(Boolean).join(' · ') : '') || 'Lead #' + r.id) + '</div></div></div>' +
      '<button class="x" data-act="close-all">' + ico('x') + '</button></div>' +
      '<div style="display:flex;gap:10px;align-items:center;margin-top:14px;flex-wrap:wrap"><select id="drStatus" style="width:auto;min-width:180px;font-weight:600;color:' + scol(r.status_id) + '">' +
      (r.status_id ? '' : '<option value="">No status</option>') + STATUSES.map(s => '<option value="' + s.id + '"' + (String(s.id) === String(r.status_id) ? ' selected' : '') + '>' + esc(s.name) + '</option>').join('') + '</select>' +
      '<span style="font-size:20px;font-weight:750">' + (r.value ? money(r.value) : '<span class="muted" style="font-size:14px;font-weight:500">No value set</span>') + '</span></div></div>' +
      '<div class="dr-b">' +
      '<div class="kv">' +
        (PROF ? '<div><small>Category</small><b>' + esc(r.category || '—') + '</b></div><div><small>' + esc(NEED_LABEL) + '</small><b>' + needTag(r.need) + '</b></div>' +
          '<div><small>Size</small><b>' + esc(r.size || '—') + '</b></div><div><small>Emirate / presence</small><b>' + esc(r.presence || '—') + '</b></div>' +
          '<div><small>Budget signal</small><b>' + esc(r.budget || '—') + '</b></div><div><small>Who to ask for</small><b>' + esc(r.ask_for || '—') + '</b></div>' +
          (r.instagram ? '<div class="full"><small>Instagram</small><b>' + (igUrl(r.instagram) ? '<a href="' + esc(igUrl(r.instagram)) + '" target="_blank" rel="noopener">' + esc(r.instagram) + '</a>' : esc(r.instagram)) + '</b></div>' : '') +
          (r.why ? '<div class="full"><small>Why it qualifies</small><b>' + esc(r.why) + '</b></div>' : '') : '') +
        (HAS_SVC ? '<div><small>Service</small><b>' + esc(r.service || '—') + '</b></div><div><small>Lead type</small><b>' + esc(r.lead_type || '—') + '</b></div>' : '') +
        (r.website ? '<div class="full"><small>Website</small><b>' + (webUrl(r.website) ? '<a href="' + esc(webUrl(r.website)) + '" target="_blank" rel="noopener">' + esc(r.website) + '</a>' : esc(r.website)) + '</b></div>' : '') +
        '<div><small>Source</small><b>' + esc(r.source || '—') + '</b></div>' + (IP ? '<div><small>Class</small><b>' + esc(r.class || '—') + '</b></div>' : '<div><small>Contacts</small><b>' + (r.contacts || []).length + '</b></div>') +
        '<div><small>Assigned to</small><b>' + esc(r.assigned || 'Unassigned') + '</b></div><div><small>Lead owner</small><b>' + esc(r.owner || '—') + '</b></div>' +
        '<div><small>Next follow-up</small><b>' + (r.follow_up ? fdate(r.follow_up) + ' (' + rel(r.follow_up) + ')' : '—') + '</b></div><div><small>Created</small><b>' + fdate(r.created) + '</b></div>' +
      '</div>' +
      '<div class="ct" style="background:' + (r.customer ? 'color-mix(in srgb,var(--ok) 9%,var(--card))' : 'var(--card)') + '"><div class="co"><span class="fi-i">' + ico('link') + '</span><div>' +
        (r.customer ? '<div style="font-weight:600">Customer: ' + esc(r.customer) + '</div><div class="co-s">Linked — this lead is converted</div>' : '<div style="font-weight:600">Not a customer yet</div><div class="co-s">Link it once the deal is won</div>') +
      '</div></div><span style="display:flex;gap:6px">' + (r.customer ? '<a class="btn sm primary" href="' + R.pmNew + '?lead_id=' + r.id + '" title="Create a client project from this lead">Start project</a>' : '') +
      '<button class="btn sm' + (r.customer ? '' : ' primary') + '" data-act="cv-open" data-id="' + r.id + '">' + (r.customer ? 'Change' : 'Convert to customer') + '</button></span></div>' +
      '<div class="sec">Contacts (' + (r.contacts || []).length + ')</div>' +
      ((r.contacts || []).length ? r.contacts.map(c =>
        '<div class="ct"><div class="co">' + avatar(c.name || c.email, 32) + '<div><div style="font-weight:600">' + esc(c.name || '—') + (c.role ? ' <span class="muted" style="font-weight:500">· ' + esc(c.role) + '</span>' : '') + '</div>' +
        '<div class="co-s">' + esc([c.email, c.phone].filter(Boolean).join(' · ') || 'No details') + '</div></div></div><div class="ct-a">' +
        (c.phone ? '<a href="tel:' + esc(c.phone) + '" title="Call">' + ico('phone') + '</a>' : '') +
        (c.phone && wa(c.phone) ? '<a href="https://wa.me/' + wa(c.phone) + '" target="_blank" rel="noopener" title="WhatsApp">' + ico('chat') + '</a>' : '') +
        (c.email ? '<a href="mailto:' + esc(c.email) + '" title="Email">' + ico('mail') + '</a>' : '') +
        (c.linkedin ? '<a href="' + esc(liUrl(c.linkedin)) + '" target="_blank" rel="noopener" title="LinkedIn">' + ico('link') + '</a>' : '') + '</div></div>').join('') : '<div class="muted">No contacts — add them from Edit.</div>') +
      '<div class="sec">Log activity</div>' +
      '<form class="qa" id="drAct"><div class="full types">' + types.map(t => '<button type="button" data-act="atype" data-v="' + t + '" class="' + (S.actType === t ? 'on' : '') + '">' + t + '</button>').join('') + '</div>' +
        '<div class="full"><textarea name="description" rows="2" placeholder="What happened? Notes, outcome, next step…"></textarea></div>' +
        '<div><label>Date</label><input type="date" name="activity_date" value="' + TODAY + '"></div>' +
        '<div><label>Next follow-up</label><input type="date" name="follow_up_date" value="' + shift(3) + '"></div>' +
        '<div class="full" style="display:flex;justify-content:space-between;align-items:center;gap:8px"><span class="types">' +
          [['+1d', 1], ['+3d', 3], ['+1w', 7], ['+2w', 14], ['None', null]].map(p => '<button type="button" data-act="fu" data-v="' + (p[1] === null ? '' : p[1]) + '">' + p[0] + '</button>').join('') +
        '</span><button class="btn primary sm" type="submit" id="drActBtn">' + ico('check') + 'Save</button></div></form>' +
      '<div class="sec">Activity timeline (' + (r.activity_count || 0) + ')</div>' +
      ((r.activities || []).length ? '<div class="tl">' + r.activities.map(a =>
        '<div class="tl-i"><div style="display:flex;justify-content:space-between;gap:8px"><b>' + esc(a.type || 'Activity') + '</b><span class="muted" style="font-size:12px">' + fdate(a.date) + '</span></div>' +
        (a.description ? '<div style="color:var(--ink2);margin-top:2px">' + esc(a.description) + '</div>' : '') +
        '<div class="muted" style="font-size:12px;margin-top:2px">' + (a.by ? 'by ' + esc(a.by) : '') + (a.follow_up ? ' · follow-up ' + fdate(a.follow_up) : '') + '</div></div>').join('') + '</div>' +
        (r.activity_count > r.activities.length ? '<a class="link" href="' + R.show.replace('__ID__', r.id) + '">View all ' + r.activity_count + ' activities →</a>' : '')
        : '<div class="muted">No activity yet — log the first touchpoint above.</div>') +
      '</div>' +
      '<div class="dr-f"><button class="btn danger" data-act="del" data-id="' + r.id + '">' + ico('trash') + 'Delete</button><span style="flex:1"></span>' +
      '<a class="btn" href="' + R.edit.replace('__ID__', r.id) + '">' + ico('edit') + 'Edit</a><a class="btn primary" href="' + R.show.replace('__ID__', r.id) + '">' + ico('arrow') + 'Open full record</a></div>';
  }
  function openDrawer(id) {
    S.drawer = id; renderDrawer(id);
    $('#crmOv').classList.add('show'); $('#crmDrawer').classList.add('show'); $('#crmDrawer').setAttribute('aria-hidden', 'false');
  }
  function closeAll() {
    S.drawer = null;
    $('#crmOv').classList.remove('show'); $('#crmDrawer').classList.remove('show'); $('#crmDrawer').setAttribute('aria-hidden', 'true');
    root.querySelectorAll('.md.show').forEach(m => m.classList.remove('show'));
  }
  const openModal = (id) => { root.querySelector('#' + id).classList.add('show'); };

  /* ================= SERVER CALLS ================= */
  async function post(url, body) {
    const res = await fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF, 'X-Requested-With': 'XMLHttpRequest' }, body: JSON.stringify(body) });
    let data = {};
    try { data = await res.json(); } catch (e) {}
    if (!res.ok || data.success === false) {
      const m = data.message || (data.errors ? Object.values(data.errors)[0][0] : null) || (res.status === 419 ? 'Session expired — refresh the page.' : 'Request failed (' + res.status + ')');
      throw new Error(m);
    }
    return data;
  }
  async function setStatus(id, statusId, quiet) {
    const r = ROWS.find(x => String(x.id) === String(id));
    if (!r || String(r.status_id) === String(statusId)) return;
    const prev = [r.status_id, r.status], st = STATUSES.find(s => String(s.id) === String(statusId));
    r.status_id = st.id; r.status = st.name; index(r); render();
    try {
      await post(R.status.replace('__ID__', id), { status_id: st.id });
      if (!quiet) toast(r.name + ' moved to ' + st.name, 'ok');
      return true;
    } catch (e) {
      r.status_id = prev[0]; r.status = prev[1]; index(r); render();
      toast('Couldn’t update ' + r.name + ': ' + e.message, 'bad');
      return false;
    }
  }
  async function logActivity(form) {
    const r = ROWS.find(x => String(x.id) === String(S.drawer));
    if (!r) return;
    const btn = form.querySelector('#drActBtn');
    const fd = new FormData(form);
    const body = { activity_type: S.actType, description: fd.get('description') || null, activity_date: fd.get('activity_date') || null, follow_up_date: fd.get('follow_up_date') || null };
    btn.disabled = true; btn.style.opacity = .6;
    try {
      const { activity } = await post(R.activity.replace('__ID__', r.id), body);
      r.activities = [activity].concat(r.activities || []).slice(0, 5);
      r.activity_count = (r.activity_count || 0) + 1;
      r.last_activity = activity.date; r.follow_up = activity.follow_up;
      RECENT.unshift(Object.assign({}, activity, { lead_id: r.id, lead: r.name }));
      render(); toast(S.actType + ' logged for ' + r.name, 'ok');
    } catch (e) {
      toast('Couldn’t log activity: ' + e.message, 'bad');
      btn.disabled = false; btn.style.opacity = 1;
    }
  }

  /* ================= MISC ACTIONS ================= */
  function toast(msg, kind) {
    const t = document.createElement('div');
    t.className = 'toast ' + (kind || 'info');
    t.innerHTML = ico(kind === 'ok' ? 'check' : kind === 'bad' ? 'alert' : 'info') + '<span>' + esc(msg) + '</span>';
    $('#crmToasts').appendChild(t);
    setTimeout(() => { t.style.transition = 'opacity .3s'; t.style.opacity = 0; setTimeout(() => t.remove(), 300); }, kind === 'bad' ? 6000 : 3500);
  }
  let confirmFn = null;
  function confirmDel(title, text, fn) { $('#cfT').textContent = title; $('#cfD').textContent = text; confirmFn = fn; openModal('mdConfirm'); }
  function submitDelete(formSel, url) {
    const f = $(formSel); f.action = url; f.querySelector('[name=idempotency_token]').value = token(); f.submit();
  }
  // (2026-12-15) formatted Excel from the server (was a plain CSV built here)
  function exportXlsx(list, label) {
    if (!list.length) return toast('No leads to export — clear a filter first.', 'bad');
    const f = $('#crmExport');
    f.querySelector('[name=ids]').value = JSON.stringify(list.map(r => r.id));
    f.querySelector('[name=label]').value = label || '';
    f.submit();
    toast('Preparing ' + list.length + ' lead' + (list.length === 1 ? '' : 's') + ' for Excel…', 'ok');
  }
  const scrollToList = () => { const el = $('#crmList'); if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' }); };

  /* ---------- sources modal ---------- */
  function renderSrcList() {
    const counts = {}; ROWS.forEach(r => { if (r.source_id) counts[r.source_id] = (counts[r.source_id] || 0) + 1; });
    const f = $('#crmSrcForm');
    $('#crmSrcList').innerHTML = SOURCES.length ? SOURCES.map(s =>
      '<div class="src-i' + (f.dataset.edit === String(s.id) ? ' on' : '') + '"><div style="min-width:0"><div style="font-weight:600">' + esc(s.name) + ' <span class="tag mute">' + (counts[s.id] || 0) + ' leads</span></div>' +
      (s.description ? '<div class="co-s">' + esc(s.description) + '</div>' : '') + '</div><div class="ra">' +
      '<button data-act="src-filter" data-id="' + s.id + '" title="Show leads">' + ico('eye') + '</button>' +
      '<button data-act="src-edit" data-id="' + s.id + '" title="Edit">' + ico('edit') + '</button>' +
      '<button class="d" data-act="src-del" data-id="' + s.id + '" title="Delete">' + ico('trash') + '</button></div></div>').join('')
      : '<div class="empty">No sources yet — add your first one.</div>';
  }
  function srcForm(s) {
    const f = $('#crmSrcForm');
    f.dataset.edit = s ? String(s.id) : '';
    f.action = s ? R.srcUpdate.replace('__ID__', s.id) : R.srcStore;
    f.source_name.value = s ? s.name : ''; f.description.value = s ? (s.description || '') : '';
    $('#crmSrcTitle').textContent = s ? 'Edit “' + s.name + '”' : 'Add a source';
    $('#crmSrcBtn').innerHTML = ico(s ? 'check' : 'plus') + (s ? 'Save changes' : 'Add source');
    $('#crmSrcCancel').hidden = !s;
    renderSrcList();
    if (s) f.source_name.focus();
  }

  /* ================= SETTINGS ================= */
  const SET = { tab: '', stages: [], services: [], lead_types: [], categories: [], sizes: [], presences: [], needs: [], need_label: '', ip_fields: false, assignee: '', loaded: false };
  function setLoad() {
    if (SET.loaded) return;
    SET.stages = STATUSES.map(s => ({ id: s.id, name: s.name, kind: KIND[s.id] || 'open' }));
    SET.services = (CRM.services || []).slice(); SET.lead_types = (CRM.lead_types || []).slice();
    ['categories', 'sizes', 'presences', 'needs'].forEach(k => { SET[k] = (CRM[k] || []).slice(); });
    SET.need_label = CRM.need_label_saved || '';
    SET.ip_fields = !!CRM.ip_fields; SET.assignee = CRM.default_assigned_to || ''; SET.loaded = true;
  }
  // keep what was typed before re-rendering
  function setGrab() {
    root.querySelectorAll('#setBody .st-row').forEach((row, i) => { if (SET.stages[i]) { SET.stages[i].name = row.querySelector('input').value; SET.stages[i].kind = row.querySelector('select').value; } });
    const ip = root.querySelector('#setIp'); if (ip) SET.ip_fields = ip.checked;
    const as = root.querySelector('#setAssignee'); if (as) SET.assignee = as.value;
    const nl = root.querySelector('#setNeedLabel'); if (nl) SET.need_label = nl.value;
  }
  function renderSettings() {
    root.querySelectorAll('#setTabs button').forEach(b => b.classList.toggle('on', b.dataset.v === SET.tab));
    const body = $('#setBody'), I = CRM.integrations || {};
    $('#setSave').hidden = false;
    if (SET.tab === 'stages') {
      const used = {}; ROWS.forEach(r => { if (r.status_id) used[r.status_id] = (used[r.status_id] || 0) + 1; });
      $('#setNote').textContent = 'Order = pipeline order. A stage with leads can’t be removed.';
      body.innerHTML = '<div class="hint" style="margin:0 0 10px">“Won” stages count as converted, “Lost” as closed. Linking a customer moves the lead to the first Won stage.</div>' +
        SET.stages.map((s, i) => '<div class="st-row"><span class="mv"><button data-act="st-mv" data-v="' + i + '" data-d="-1" title="Up">▲</button><button data-act="st-mv" data-v="' + i + '" data-d="1" title="Down">▼</button></span>' +
          '<input value="' + esc(s.name) + '" maxlength="100" placeholder="Stage name">' +
          '<select>' + ['open', 'won', 'lost'].map(k => '<option value="' + k + '"' + (s.kind === k ? ' selected' : '') + '>' + k[0].toUpperCase() + k.slice(1) + '</option>').join('') + '</select>' +
          (s.id && used[s.id] ? '<span class="tag mute" title="' + used[s.id] + ' leads">' + used[s.id] + '</span>' : '<button class="x" data-act="st-del" data-v="' + i + '" title="Remove">' + ico('x') + '</button>') + '</div>').join('') +
        '<button class="btn sm" data-act="st-add" style="margin-top:6px">' + ico('plus') + 'Add stage</button>';
    } else if (SET.tab === 'lists') {
      $('#setNote').textContent = 'An empty list allows any text on the lead form.';
      const block = (k, title, ph) => '<div class="sec" style="margin-top:' + (k === 'categories' || (!PROF && k === 'services') ? 0 : 18) + 'px">' + title + '</div>' +
        '<div class="opt-list">' + (SET[k].length ? SET[k].map((o, i) => '<span class="opt">' + esc(o) + '<button data-act="opt-del" data-k="' + k + '" data-v="' + i + '" title="Remove">' + ico('x') + '</button></span>').join('') : '<span class="muted">None — free text</span>') + '</div>' +
        '<div class="copy"><input id="opt-' + k + '" data-opt-input="' + k + '" placeholder="' + ph + '" maxlength="100"><button class="btn sm" data-act="opt-add" data-k="' + k + '">' + ico('plus') + 'Add</button></div>';
      body.innerHTML = (PROF ? block('categories', 'Category', 'e.g. Healthcare') + block('sizes', 'Size (staff)', 'e.g. 10-50') +
          block('presences', 'Emirate / presence', 'e.g. Dubai, Abu Dhabi, YES / NO') +
          '<div class="sec">Need question</div><input id="setNeedLabel" value="' + esc(SET.need_label) + '" maxlength="60" placeholder="e.g. Needs Arabiio?">' +
          '<div class="hint" style="margin:4px 0 0">Shown as the column title on the leads page and in Excel.</div>' +
          block('needs', 'Answers', 'e.g. YES, NO, MAYBE, ADD TO FUTURE PIPELINE') : '') +
        block('services', 'Type of service', 'e.g. Social media management') + block('lead_types', 'Lead type', 'e.g. Retainer, One-off project') +
        '<div class="sec">Other</div>' +
        '<label style="display:flex;gap:8px;align-items:center;font-weight:550"><input type="checkbox" id="setIp" style="width:16px;height:16px"' + (SET.ip_fields ? ' checked' : '') + '> Show trademark fields (brands, class, country)</label>' +
        '<div style="margin-top:12px"><label style="font-size:12.5px;font-weight:600;display:block;margin-bottom:4px">Assign leads from Meta / WhatsApp to</label><select id="setAssignee"><option value="">Nobody (unassigned)</option>' +
        USERS.map(u => '<option value="' + u.id + '"' + (String(u.id) === String(SET.assignee) ? ' selected' : '') + '>' + esc(u.name) + '</option>').join('') + '</select></div>';
    } else {
      $('#setNote').textContent = 'Tokens are stored encrypted. Leave a token blank to keep the saved one.';
      const saved = (b) => b ? '<span class="tag ok">saved</span>' : '<span class="tag mute">not set</span>';
      const fld = (id, label, val, ph, extra) => '<div><label>' + label + (extra || '') + '</label><input id="' + id + '" value="' + esc(val || '') + '" placeholder="' + esc(ph || '') + '" autocomplete="off"></div>';
      const cp = (id, val) => '<div class="copy"><input id="' + id + '" value="' + esc(val || '') + '" readonly><button class="btn sm" data-act="copy" data-v="' + id + '">' + ico('copy') + '</button></div>';
      body.innerHTML = '<div class="fl">' +
        '<div class="sec" style="margin:0">Paste these in your Meta app (Webhooks)</div>' +
        '<div><label>Lead Ads callback URL (Page → leadgen)</label>' + cp('cpMeta', I.meta_webhook) + '</div>' +
        '<div><label>WhatsApp callback URL (messages)</label>' + cp('cpWa', I.wa_webhook) + '</div>' +
        '<div><label>Verify token (same for both)</label>' + cp('cpVt', I.verify_token) + '<label style="display:flex;gap:6px;align-items:center;margin-top:6px;font-weight:500"><input type="checkbox" id="inNewVt" style="width:15px;height:15px"> Generate a new verify token on save</label></div>' +
        '<div class="sec">Meta Lead Ads</div>' +
        fld('inPage', 'Facebook Page ID', I.meta_page_id, 'e.g. 102345678901234') +
        fld('inPageTok', 'Page access token ', '', 'paste to replace', saved(I.meta_page_token)) +
        fld('inSecret', 'App secret ', '', 'paste to replace', saved(I.meta_app_secret)) +
        '<div class="sec">WhatsApp Cloud API</div>' +
        fld('inWaId', 'Phone number ID', I.wa_phone_number_id, 'from WhatsApp → API setup') +
        fld('inWaTok', 'Access token ', '', 'paste to replace', saved(I.wa_token)) +
        '<div class="hint">Last Meta lead: ' + (I.last_meta ? esc(I.last_meta) : 'none yet') + ' · last WhatsApp message: ' + (I.last_wa ? esc(I.last_wa) : 'none yet') +
          (I.failed ? ' · <b style="color:var(--bad)">' + I.failed + ' failed</b> (see crm_inbound)' : '') + '</div></div>';
    }
  }
  async function saveSettings(btn) {
    setGrab();
    btn.disabled = true; btn.style.opacity = .6;
    try {
      if (SET.tab === 'stages') {
        if (SET.stages.some(s => !s.name.trim())) throw new Error('Every stage needs a name.');
        await post(R.setStages, { stages: SET.stages.map(s => ({ id: s.id, name: s.name.trim(), kind: s.kind })) });
      } else if (SET.tab === 'lists') {
        await post(R.setOptions, Object.assign({ services: SET.services, lead_types: SET.lead_types, ip_fields: SET.ip_fields, default_assigned_to: SET.assignee || null },
          PROF ? { categories: SET.categories, sizes: SET.sizes, presences: SET.presences, needs: SET.needs, need_label: (SET.need_label || '').trim() || null } : {}));
      } else {
        const g = (id) => (root.querySelector('#' + id).value || '').trim() || null;
        await post(R.setInteg, { meta_page_id: g('inPage'), meta_page_token: g('inPageTok'), meta_app_secret: g('inSecret'),
          wa_phone_number_id: g('inWaId'), wa_token: g('inWaTok'), new_verify_token: root.querySelector('#inNewVt').checked });
      }
      toast('Settings saved — reloading…', 'ok');
      setTimeout(() => location.reload(), 700);
    } catch (e) {
      toast(e.message, 'bad'); btn.disabled = false; btn.style.opacity = 1;
    }
  }

  /* ================= CONVERT TO CUSTOMER ================= */
  const CV = { lead: null, pick: null };
  function openConvert(id) {
    const r = ROWS.find(x => String(x.id) === String(id)); if (!r) return;
    CV.lead = r; CV.pick = null;
    $('#cvT').textContent = (r.customer ? 'Change customer for ' : 'Convert ') + r.name;
    $('#cvQ').value = r.customer || r.name; $('#cvUnlink').hidden = !r.customer; $('#cvSave').disabled = true;
    openModal('mdConvert'); cvSearch(); setTimeout(() => $('#cvQ').focus(), 50);
  }
  async function cvSearch() {
    const q = $('#cvQ').value.trim();
    try {
      const res = await fetch(R.custSearch + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
      const list = await res.json();
      $('#cvList').innerHTML = list.length ? list.map(c => '<div class="cv-r' + (CV.lead && String(CV.lead.customer_id) === String(c.id) ? ' on' : '') + '" data-act="cv-pick" data-id="' + c.id + '" data-name="' + esc(c.name) + '"><span>' + esc(c.name) + '</span><span class="muted" style="font-size:12px">#' + c.id + '</span></div>').join('')
        : '<div class="empty">No customer matches “' + esc(q) + '”.</div>';
    } catch (e) { $('#cvList').innerHTML = '<div class="empty">Search failed.</div>'; }
  }
  async function saveConvert(customerId) {
    const r = CV.lead; if (!r) return;
    try {
      const d = await post(R.convert.replace('__ID__', r.id), { customer_id: customerId });
      r.customer_id = d.customer_id; r.customer = d.customer; r.status_id = d.status_id; r.status = d.status; index(r);
      closeAll(); render(); openDrawer(r.id);
      toast(d.customer ? r.name + ' linked to ' + d.customer : 'Customer unlinked', 'ok');
    } catch (e) { toast(e.message, 'bad'); }
  }

  /* ================= EVENTS ================= */
  function setFilter(k, v) { S[k] = String(S[k]) === String(v) ? '' : v; S.page = 1; S.sel.clear(); render(); scrollToList(); }

  root.addEventListener('click', (e) => {
    const t = e.target.closest('[data-act],[data-sort]');
    if (!t || !root.contains(t)) return;
    if (t.dataset.sort && !t.dataset.act) { S.dir = S.sort === t.dataset.sort && S.dir === 'desc' ? 'asc' : 'desc'; if (S.sort !== t.dataset.sort) S.dir = t.dataset.sort === 'name' || t.dataset.sort === 'follow_up' ? 'asc' : 'desc'; S.sort = t.dataset.sort; renderList(); return; }
    const a = t.dataset.act, v = t.dataset.v, id = t.dataset.id;
    switch (a) {
      case 'link': return;
      case 'quick':
        if (!v) { FKEYS.forEach(k => S[k] = ''); $('#crmQ').value = ''; S.page = 1; render(); scrollToList(); }
        else setFilter('quick', v);
        closeAll(); return;
      case 'filter': return setFilter(t.dataset.k, v);
      case 'unfilter': S[t.dataset.k] = ''; if (t.dataset.k === 'q') $('#crmQ').value = ''; S.page = 1; return render();
      case 'view': S.view = v; store.set('crm.view', v); return renderList(), sync();
      case 'page': S.page = +v; renderList(); return scrollToList();
      case 'drawer': if (t.classList.contains('bc') && t.dataset.dragged) return; return openDrawer(id);
      case 'close-all': return closeAll();
      case 'sel': e.stopPropagation(); t.checked ? S.sel.add(+id) : S.sel.delete(+id); return renderList();
      case 'sel-page': {
        const list = sorted(filtered()).slice((S.page - 1) * S.size, S.page * S.size);
        list.forEach(r => t.checked ? S.sel.add(r.id) : S.sel.delete(r.id)); return renderList();
      }
      case 'clear-sel': S.sel.clear(); return renderList();
      case 'export': { const l = sorted(filtered()); return exportXlsx(l, l.length === ROWS.length ? '' : 'filtered'); }
      case 'export-sel': return exportXlsx(ROWS.filter(r => S.sel.has(r.id)), 'selected');
      case 'del': {
        const r = ROWS.find(x => String(x.id) === String(id));
        return confirmDel('Delete ' + (r ? r.name : 'this lead') + '?', 'Its contacts and activities will be deleted too. This can’t be undone.', () => submitDelete('#crmDelLead', R.destroy.replace('__ID__', id)));
      }
      case 'confirm-ok': if (confirmFn) { t.disabled = true; confirmFn(); } return;
      case 'theme': root.classList.toggle('dark'); return store.set('crm.theme', root.classList.contains('dark') ? 'dark' : 'light');
      case 'open-import': return openModal('mdImport');
      case 'open-sources': srcForm(null); return openModal('mdSources');
      case 'src-edit': return srcForm(SOURCES.find(s => String(s.id) === String(id)));
      case 'src-reset': return srcForm(null);
      case 'src-filter': closeAll(); S.source = ''; return setFilter('source', id);
      case 'src-del': {
        const s = SOURCES.find(x => String(x.id) === String(id)), n = ROWS.filter(r => String(r.source_id) === String(id)).length;
        return confirmDel('Delete source “' + s.name + '”?', n ? n + ' lead(s) use this source and will show no source afterwards.' : 'No leads use this source.', () => submitDelete('#crmDelSrc', R.srcDel.replace('__ID__', id)));
      }
      case 'open-settings': SET.tab = SET.tab || 'stages'; setLoad(); renderSettings(); return openModal('mdSettings');
      case 'set-tab': SET.tab = v; return renderSettings();
      case 'set-save': return saveSettings(t);
      case 'st-add': setGrab(); SET.stages.push({ id: null, name: '', kind: 'open' }); renderSettings(); { const ins = root.querySelectorAll('#setBody .st-row input'); if (ins.length) ins[ins.length - 1].focus(); } return;
      case 'st-del': setGrab(); SET.stages.splice(+v, 1); return renderSettings();
      case 'st-mv': { setGrab(); const i = +v, j = i + (+t.dataset.d); if (j < 0 || j >= SET.stages.length) return; [SET.stages[i], SET.stages[j]] = [SET.stages[j], SET.stages[i]]; return renderSettings(); }
      case 'opt-del': setGrab(); SET[t.dataset.k].splice(+v, 1); return renderSettings();
      case 'opt-add': { setGrab(); const inp = root.querySelector('#opt-' + t.dataset.k); const val = (inp.value || '').trim(); if (val && !SET[t.dataset.k].includes(val)) SET[t.dataset.k].push(val); renderSettings(); const again = root.querySelector('#opt-' + t.dataset.k); if (again) again.focus(); return; }
      case 'copy': { const inp = root.querySelector('#' + v); inp.select(); try { navigator.clipboard.writeText(inp.value); } catch (er) { document.execCommand('copy'); } return toast('Copied', 'ok'); }
      case 'cv-open': return openConvert(id);
      case 'cv-pick': CV.pick = { id: +id, name: t.dataset.name }; root.querySelectorAll('.cv-r').forEach(x => x.classList.toggle('on', x === t)); $('#cvSave').disabled = false; return;
      case 'cv-save': return saveConvert(CV.pick ? CV.pick.id : null);
      case 'cv-unlink': return saveConvert(null);
      case 'atype': S.actType = v; root.querySelectorAll('[data-act="atype"]').forEach(b => b.classList.toggle('on', b.dataset.v === v)); return;
      case 'fu': { const inp = $('#drAct [name=follow_up_date]'); inp.value = v === '' ? '' : shift(+v); return; }
    }
  });

  root.addEventListener('change', (e) => {
    const t = e.target;
    if (t.dataset.f) { S[t.dataset.f] = t.value; S.page = 1; S.sel.clear(); return render(); }
    if (t.id === 'crmSize') { S.size = +t.value; S.page = 1; return renderList(); }
    if (t.id === 'drStatus' && t.value) return setStatus(S.drawer, t.value);
    if (t.id === 'crmBulkStatus' && t.value) {
      const ids = [...S.sel], st = STATUSES.find(s => String(s.id) === t.value);
      Promise.all(ids.map(i => setStatus(i, t.value, true))).then(res => {
        const ok = res.filter(x => x !== false).length;
        toast(ok + ' lead(s) moved to ' + st.name, 'ok'); S.sel.clear(); renderList();
      });
    }
    if (t.id === 'crmFile' && t.files[0]) $('#crmDropT').textContent = t.files[0].name;
  });

  root.addEventListener('submit', (e) => {
    if (e.target.id === 'drAct') { e.preventDefault(); return logActivity(e.target); }
    if (e.target.hasAttribute('data-idem')) {
      const tk = e.target.querySelector('[name=idempotency_token]'); if (!tk.value) tk.value = token();
      const b = e.target.querySelector('[type=submit]'); if (b) { b.disabled = true; b.style.opacity = .6; }
    }
  });

  root.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' && e.target.matches && e.target.matches('[data-opt-input]')) { e.preventDefault(); root.querySelector('[data-act="opt-add"][data-k="' + e.target.dataset.optInput + '"]').click(); }
  });
  let cvT;
  $('#cvQ').addEventListener('input', () => { clearTimeout(cvT); cvT = setTimeout(cvSearch, 200); });

  let qt;
  $('#crmQ').value = S.q;
  $('#crmQ').addEventListener('input', (e) => { clearTimeout(qt); qt = setTimeout(() => { S.q = e.target.value; S.page = 1; render(); }, 160); });

  /* drag & drop on the board */
  root.addEventListener('dragstart', (e) => { const c = e.target.closest('.bc'); if (!c) return; c.classList.add('drag'); c.dataset.dragged = '1'; e.dataTransfer.setData('text/plain', c.dataset.id); e.dataTransfer.effectAllowed = 'move'; });
  root.addEventListener('dragend', (e) => { const c = e.target.closest('.bc'); if (c) { c.classList.remove('drag'); setTimeout(() => delete c.dataset.dragged, 50); } root.querySelectorAll('.col.over').forEach(x => x.classList.remove('over')); });
  root.addEventListener('dragover', (e) => { const col = e.target.closest('.col'); if (!col || col.dataset.col === 'none') return; e.preventDefault(); root.querySelectorAll('.col.over').forEach(x => x !== col && x.classList.remove('over')); col.classList.add('over'); });
  root.addEventListener('drop', (e) => { const col = e.target.closest('.col'); if (!col || col.dataset.col === 'none') return; e.preventDefault(); col.classList.remove('over'); const id = e.dataTransfer.getData('text/plain'); if (id) setStatus(id, col.dataset.col); });

  /* import drop zone */
  const drop = $('#crmDrop'), file = $('#crmFile');
  ['dragenter', 'dragover'].forEach(ev => drop.addEventListener(ev, (e) => { e.preventDefault(); drop.classList.add('over'); }));
  ['dragleave', 'drop'].forEach(ev => drop.addEventListener(ev, (e) => { e.preventDefault(); drop.classList.remove('over'); }));
  drop.addEventListener('drop', (e) => { if (e.dataTransfer.files[0]) { file.files = e.dataTransfer.files; $('#crmDropT').textContent = e.dataTransfer.files[0].name; } });

  /* keyboard shortcuts */
  document.addEventListener('keydown', (e) => {
    const typing = /INPUT|TEXTAREA|SELECT/.test((document.activeElement || {}).tagName || '') || (document.activeElement || {}).isContentEditable;
    if (e.key === 'Escape') return closeAll();
    if (typing || e.metaKey || e.ctrlKey || e.altKey) return;
    if (e.key === '/') { e.preventDefault(); $('#crmQ').focus(); }
    else if (e.key === 'n' || e.key === 'N') { location.href = R.create; }
    else if (e.key === 'b') { S.view = S.view === 'board' ? 'table' : 'board'; store.set('crm.view', S.view); renderList(); sync(); }
  });

  /* ---------- boot ---------- */
  paintIcons();
  render();
  if (qs.get('lead') && ROWS.find(r => String(r.id) === qs.get('lead'))) openDrawer(qs.get('lead'));   // from the lead page: "Log activity"
  if (FLASH.success) toast(FLASH.success, 'ok');
  if (FLASH.info) toast(FLASH.info, 'info');
  if (FLASH.error) toast(FLASH.error, 'bad');
  if (FLASH.srcErr) { openModal('mdSources'); renderSrcList(); }
  else if (FLASH.anyErr) toast(FLASH.anyErr, 'bad');
})();
</script>
</div>
</div>
</div>
@endsection
