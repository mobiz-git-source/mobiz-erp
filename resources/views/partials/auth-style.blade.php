{{-- (2026-11-16) shared style of the login and other signed-out pages --}}
<style>
  *, *::before, *::after { box-sizing:border-box; margin:0; padding:0; }
  :root { --au-ink:#111827; --au-muted:#6b7280; --au-line:#e3e6ef; --au-accent:#4f46e5; --au-accent2:#3730a3; --au-bad:#c2362f; --au-good:#12805c; }
  html, body { height:100%; }
  body { font-family:'Nunito', system-ui, -apple-system, 'Segoe UI', sans-serif; color:var(--au-ink); background:#f4f5fa; -webkit-font-smoothing:antialiased; }
  .au-body { background: radial-gradient(1200px 600px at 100% 0%, rgba(124,108,255,.18), transparent 60%), radial-gradient(900px 500px at 0% 100%, rgba(79,70,229,.12), transparent 60%), #f4f5fa; }
  .au-center { min-height:100vh; display:flex; flex-direction:column; align-items:center; justify-content:center; padding:32px 16px; }
  .au-card { width:100%; max-width:420px; background:#fff; border:1px solid var(--au-line); border-radius:20px; padding:32px 30px; box-shadow:0 20px 50px rgba(30,27,75,.10); }
  .au-logo { display:flex; justify-content:center; margin-bottom:20px; } .au-logo img { max-height:46px; max-width:200px; }
  .au-card h1 { font-size:1.45rem; font-weight:800; letter-spacing:-.01em; margin-bottom:6px; }
  .au-sub { font-size:.88rem; color:var(--au-muted); line-height:1.55; margin-bottom:22px; }
  .au-f { margin-bottom:16px; }
  .au-f label { display:block; font-size:.7rem; font-weight:800; letter-spacing:.07em; text-transform:uppercase; color:var(--au-muted); margin-bottom:6px; }
  .au-in { position:relative; }
  .au-in > svg { position:absolute; left:14px; top:50%; transform:translateY(-50%); width:17px; height:17px; color:#9ca3af; pointer-events:none; }
  .au-in input { width:100%; height:50px; border:1px solid var(--au-line); border-radius:12px; padding:0 44px 0 42px; font:inherit; font-size:.95rem; color:var(--au-ink); background:#fbfbfe; transition:border-color .15s, box-shadow .15s, background .15s; }
  .au-in input:focus { outline:none; border-color:var(--au-accent); background:#fff; box-shadow:0 0 0 4px rgba(79,70,229,.12); }
  .au-in input[readonly] { color:#5b6474; background:#f3f4f8; }
  .au-eye { position:absolute; right:10px; top:50%; transform:translateY(-50%); border:0; background:none; padding:6px; color:#9ca3af; cursor:pointer; display:flex; }
  .au-eye:hover { color:var(--au-accent); } .au-eye svg { width:18px; height:18px; }
  .au-err { color:var(--au-bad); font-size:.8rem; margin-top:6px; }
  .au-btn { display:flex; align-items:center; justify-content:center; gap:8px; width:100%; height:50px; margin-top:22px; border:0; border-radius:12px; cursor:pointer;
    font:inherit; font-size:.95rem; font-weight:800; letter-spacing:.02em; color:#fff; background:linear-gradient(135deg, var(--au-accent2) 0%, var(--au-accent) 60%, #6d5dfc 100%);
    box-shadow:0 8px 20px rgba(79,70,229,.28); transition:transform .1s, box-shadow .15s, filter .15s; }
  .au-btn:hover { filter:brightness(1.06); box-shadow:0 10px 24px rgba(79,70,229,.34); }
  .au-btn:active { transform:translateY(1px); }
  .au-btn:disabled { opacity:.7; cursor:default; }
  .au-btn.ghost { background:#fff; color:var(--au-accent2); border:1px solid var(--au-line); box-shadow:none; margin-top:10px; }
  .au-link { display:inline-block; margin-top:18px; font-size:.85rem; font-weight:700; color:var(--au-accent); text-decoration:none; }
  .au-link:hover { text-decoration:underline; }
  .au-msg { border-radius:12px; padding:11px 14px; font-size:.86rem; line-height:1.5; margin-bottom:16px; border:1px solid; }
  .au-msg.ok { background:#e6f6ef; border-color:#c8ecda; color:var(--au-good); }
  .au-msg.bad { background:#fdecec; border-color:#f6d0d0; color:var(--au-bad); }
  .au-msg ul { padding-left:18px; }
  .au-foot { margin-top:18px; font-size:.76rem; color:#9ca3af; }
  .au-center-text { text-align:center; }
</style>
