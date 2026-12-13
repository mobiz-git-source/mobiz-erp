{{-- VAT returns: shared look (2026-11-04) --}}
<style>
  .main-panel.vr-panel { flex: 1 1 auto; width: auto !important; min-width: 0; }
  .vr-panel > .content-wrapper { padding: 10px !important; background: #f4f5fa !important; }
  .vr { --ink: #111827; --ink-2: #4b5563; --muted:var(--mz-muted); --line: #e8eaf0; --soft: #f6f7fb; --accent:var(--mz-accent);
        --good: #12805c; --good-soft: #e6f6ef; --bad: #c2362f; --bad-soft: #fdecec; --amber: #a86b0f; --amber-soft: #fff4dd; --sky: #0e7fb8; --sky-soft: #e6f4fb;
        width: 100%; color: var(--ink); font-variant-numeric: tabular-nums; }
  .vr *, .vr *::before, .vr *::after { box-sizing: border-box; }
  .vr a { text-decoration: none; }
  .vr-hero { position: relative; overflow: hidden; border-radius: 14px; padding: 18px 20px; margin-bottom: 10px; color: #fff;
             background: radial-gradient(120% 140% at 100% 0%, #8b7cff 0%, rgba(139,124,255,0) 55%), linear-gradient(135deg, #3730a3 0%, #4f46e5 55%, #6d5dfc 100%); }
  .vr-hero .row1 { display: flex; flex-wrap: wrap; gap: 10px 16px; align-items: center; justify-content: space-between; }
  .vr-hero h1 { margin: 0; font-size: 1.35rem; font-weight: 700; color: #fff !important; }
  .vr-hero p { margin: 3px 0 0; font-size: .84rem; color: #fff !important; opacity: .88; }
  .vr-hero .chips { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px; }
  .vr-hero .chip { padding: 4px 10px; border-radius: 999px; background: rgba(255,255,255,.14); font-size: .76rem; color: #fff; }
  .vr-hb { display: inline-flex; align-items: center; gap: 6px; height: 36px; padding: 0 13px; border-radius: 10px; font-size: .8rem; font-weight: 600;
           background: rgba(255,255,255,.14); border: 1px solid rgba(255,255,255,.3); color: #fff !important; cursor: pointer; }
  .vr-hb:hover { background: rgba(255,255,255,.24); }
  .vr-grid { display: grid; grid-template-columns: repeat(12, minmax(0, 1fr)); gap: 10px; }
  .vr-card { background: #fff; border: 1px solid var(--line); border-radius: 14px; padding: 14px 16px; min-width: 0; }
  .vr-card h3 { margin: 0 0 10px; font-size: .92rem; font-weight: 700; display: flex; justify-content: space-between; align-items: center; gap: 8px; color: var(--ink); }
  .vr-card h3 small { font-size: .74rem; font-weight: 500; color: var(--muted); }
  .c3 { grid-column: span 3; } .c4 { grid-column: span 4; } .c5 { grid-column: span 5; } .c7 { grid-column: span 7; } .c8 { grid-column: span 8; } .c12 { grid-column: span 12; }
  @media (max-width: 1200px) { .c3, .c4, .c5, .c7, .c8 { grid-column: span 12; } }
  .vr-alert { border-radius: 10px; padding: 10px 14px; font-size: .84rem; margin-bottom: 10px; border: 1px solid; }
  .vr-alert.err { background: var(--bad-soft); border-color: #f6d0d0; color: var(--bad); }
  .vr-alert.ok { background: var(--good-soft); border-color: #c8ecda; color: var(--good); }
  .vr-alert.warn { background: var(--amber-soft); border-color: #f3dcaa; color: var(--amber); }
  .vr-f { display: flex; flex-direction: column; gap: 4px; min-width: 0; }
  .vr-f label { font-size: .68rem !important; font-weight: 700 !important; letter-spacing: .05em; text-transform: uppercase !important; color: var(--muted) !important; margin: 0 !important; }
  .vr .fc { height: 38px; border: 1px solid #e3e7ef; border-radius: 10px; padding: 0 11px; font-size: .84rem; color: var(--ink); background: #fff; width: 100%; outline: none; }
  .vr textarea.fc { height: auto; min-height: 64px; padding: 8px 11px; }
  .vr .fc:focus { border-color: var(--accent); box-shadow: var(--mz-focus-ring); }
  .vr-fg { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 10px 12px; }
  .vr-btn { display: inline-flex; align-items: center; gap: 6px; height: 38px; padding: 0 15px; border-radius: 10px; font-size: .82rem; font-weight: 600;
            border: 1px solid #e3e7ef; background: #fff; color: #334155 !important; cursor: pointer; white-space: nowrap; }
  .vr-btn:hover { border-color: #c9cdf8; color: var(--accent) !important; }
  .vr-btn.pri { background: linear-gradient(135deg, #4f46e5, #6d5dfc); border-color: transparent; color: #fff !important; }
  .vr-btn.ok { background: #12805c; border-color: #12805c; color: #fff !important; }
  .vr-btn.danger { color: var(--bad) !important; border-color: #f3c6c6; }
  .vr-btn.sm { height: 30px; padding: 0 10px; font-size: .74rem; }
  .vr-btn[disabled] { opacity: .6; cursor: wait; }
  .vr-tbl { width: 100%; border-collapse: collapse; font-size: .82rem; }
  .vr-tbl th { text-align: left; font-size:var(--mz-th-size); letter-spacing: .05em; text-transform: uppercase; color:var(--mz-th-color); font-weight: 700; padding: 7px 9px; border-bottom: 1px solid var(--line); white-space: nowrap; background: var(--soft); }
  .vr-tbl td { padding: 9px 9px; border-bottom: 1px solid #f1f2f6; vertical-align: middle; }
  .vr-tbl .n { text-align: right; white-space: nowrap; }
  .vr-tbl tr.click { cursor: pointer; } .vr-tbl tr.click:hover td { background: #fafaff; }
  .vr-tbl tfoot td { font-weight: 800; background: #f6f6ff; }
  .vr-paytotal { margin-top: 10px; display: flex; flex-wrap: wrap; align-items: baseline; gap: 4px 10px; padding: 10px 12px; border-radius: 11px; background: #eef2ff; font-size: .84rem; }
  .vr-paytotal b { font-size: 1.15rem; color: #3730a3; }
  .vr-paytotal small { flex-basis: 100%; color: #64748b; }
  .pill { display: inline-block; font-size: .68rem; font-weight: 700; padding: 2px 9px; border-radius: 999px; white-space: nowrap; }
  .p-Draft { background: #eef0f5; color: #4b5563; } .p-Filed { background: #eef0ff; color: #4f46e5; } .p-Part.paid, .p-Part { background: var(--amber-soft); color: var(--amber); }
  .p-Paid, .p-Refunded { background: var(--good-soft); color: var(--good); } .p-Refund { background: var(--sky-soft); color: var(--sky); }
  .vr-muted { color: var(--muted); font-size: .76rem; }
  .vr-kv { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 8px; }
  .vr-kv > div { border: 1px solid var(--line); border-radius: 11px; padding: 9px 11px; background: #fafbff; }
  .vr-kv span { display: block; font-size: .7rem; color: var(--muted); font-weight: 600; }
  .vr-kv b { font-size: 1.05rem; }
  details.vr-card > summary { cursor: pointer; list-style: none; font-size: .92rem; font-weight: 700; outline: none; }
  details.vr-card > summary::-webkit-details-marker { display: none; }
  details.vr-card > summary::before { content: "\25B8"; display: inline-block; margin-right: 8px; transition: transform .15s; color: var(--accent); }
  details.vr-card[open] > summary::before { transform: rotate(90deg); }
</style>
