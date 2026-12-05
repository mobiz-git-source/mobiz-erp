{{-- (2026-12-05) shared look of the trademark screens: status colours, mark thumbnails, renewal badges --}}
<style>
  .tms { display:inline-flex; align-items:center; gap:5px; font-size:.68rem; font-weight:700; padding:3px 9px; border-radius:999px; white-space:nowrap; }
  .tms:before { content:""; width:6px; height:6px; border-radius:50%; background:currentColor; }
  .tms.s-new { background:#eef0f5; color:#475569; }
  .tms.s-filed { background:#eef0ff; color:#4338ca; }
  .tms.s-under-examination { background:#fff4dd; color:#a86b0f; }
  .tms.s-published { background:#e0f2fe; color:#0369a1; }
  .tms.s-registered { background:#e6f6ef; color:#12805c; }
  .tms.s-expired { background:#fdecec; color:#c2362f; }
  .tmthumb { flex:none; width:40px; height:40px; border-radius:10px; border:1px solid var(--line); background:#fff center/contain no-repeat; display:grid; place-items:center;
             font-weight:800; font-size:.82rem; color:#4f46e5; background-color:#f4f3ff; overflow:hidden; }
  .tmthumb.lg { width:84px; height:84px; border-radius:16px; font-size:1.6rem; }
  .tmren { display:inline-block; font-size:.68rem; font-weight:800; padding:2px 8px; border-radius:7px; white-space:nowrap; }
  .tmren.r { background:#fdecec; color:#c2362f; } .tmren.a { background:#fff4dd; color:#a86b0f; } .tmren.g { background:#e6f6ef; color:#12805c; } .tmren.n { background:#eef0f5; color:#64748b; }
</style>
