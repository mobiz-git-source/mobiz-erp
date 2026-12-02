{{-- (2026-11-18) VAT filing reminder for admin / management users (MobizErpController::vatAlert). --}}
@php $va = \App\Http\Controllers\MobizErpController::vatAlert(); @endphp
@if($va)
<div id="mzVatAlert" class="mzva {{ $va['overdue'] ? 'late' : '' }}" role="alert">
  <div class="mzva-ic"><i class="mdi {{ $va['overdue'] ? 'mdi-alert-octagon' : 'mdi-calendar-alert' }}"></i></div>
  <div class="mzva-tx">
    <b>{{ $va['overdue'] ? 'VAT return overdue' : 'VAT return not filed yet' }}</b>
    <p>
      Period {{ $va['period'] }}@if($va['no']) ({{ $va['no'] }}, draft)@endif ·
      @if($va['overdue'])
        was due {{ $va['due'] }} — <strong>{{ abs($va['days']) }} day{{ abs($va['days']) === 1 ? '' : 's' }} late</strong>
      @elseif($va['days'] === 0)
        due <strong>today</strong> ({{ $va['due'] }})
      @else
        due {{ $va['due'] }} — <strong>{{ $va['days'] }} day{{ $va['days'] === 1 ? '' : 's' }} left</strong>
      @endif
      @if($va['more'] > 0)<br>{{ $va['more'] }} more period{{ $va['more'] === 1 ? '' : 's' }} not filed.@endif
    </p>
    <div class="mzva-bt">
      <a href="{{ $va['url'] }}" class="go">{{ $va['no'] ? 'Open the return' : 'Prepare the return' }}</a>
      <button type="button" class="later" id="mzVatLater">Remind me {{ $va['later'] }}</button>
    </div>
  </div>
  <button type="button" class="mzva-x" id="mzVatX" aria-label="Hide for now" title="Hide for now (shows again on the next page)">&times;</button>
</div>
<style>
  .mzva { position:fixed; top:76px; right:20px; z-index:1050; width:380px; max-width:calc(100vw - 32px); display:flex; gap:12px; align-items:flex-start;
          background:#fff; border:1px solid #fde68a; border-left:5px solid #f59e0b; border-radius:12px; padding:14px 34px 14px 14px; box-shadow:0 14px 34px rgba(17,24,39,.18);
          font-size:.82rem; color:#374151; animation:mzvaIn .25s ease-out; }
  .mzva.late { border-color:#fecaca; border-left-color:#dc2626; }
  @keyframes mzvaIn { from { opacity:0; transform:translateY(-8px); } to { opacity:1; transform:none; } }
  .mzva-ic { flex:none; width:36px; height:36px; border-radius:10px; display:flex; align-items:center; justify-content:center; background:#fef3c7; color:#b45309; font-size:1.25rem; }
  .mzva.late .mzva-ic { background:#fee2e2; color:#b91c1c; }
  .mzva-tx b { display:block; font-size:.9rem; color:#111827; margin-bottom:2px; }
  .mzva-tx p { margin:0 0 10px; line-height:1.45; }
  .mzva.late .mzva-tx strong { color:#b91c1c; }
  .mzva-bt { display:flex; gap:8px; flex-wrap:wrap; }
  .mzva-bt .go { height:32px; padding:0 14px; border-radius:8px; background:linear-gradient(135deg, #4f46e5, #6d5dfc); color:#fff !important; font-weight:700; font-size:.78rem; display:inline-flex; align-items:center; text-decoration:none; }
  .mzva-bt .later { height:32px; padding:0 12px; border-radius:8px; border:1px solid #e5e7eb; background:#fff; color:#374151; font-weight:700; font-size:.78rem; cursor:pointer; }
  .mzva-bt .later:hover { border-color:#c7cbf5; color:#4338ca; }
  .mzva-x { position:absolute; top:8px; right:8px; width:24px; height:24px; border:0; border-radius:6px; background:none; color:#9ca3af; font-size:1.1rem; line-height:1; cursor:pointer; }
  .mzva-x:hover { background:#f3f4f6; color:#374151; }
</style>
<script>
(function () {
  var box = document.getElementById('mzVatAlert'); if (!box) return;
  document.getElementById('mzVatX').onclick = function () { box.remove(); };
  document.getElementById('mzVatLater').onclick = function () {
    var b = this; b.disabled = true; b.textContent = 'Saving…';
    var t = document.querySelector('meta[name="csrf-token"]');
    fetch(@json(route('vat-alert.snooze')), { method: 'POST', headers: { 'X-CSRF-TOKEN': t ? t.content : @json(csrf_token()), 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.json().catch(function () { throw new Error('The server returned an error (' + r.status + ').'); }); })
      .then(function (j) { if (!j.success) throw new Error(j.message || 'Could not save.'); box.remove(); })
      .catch(function (err) { b.disabled = false; b.textContent = 'Remind me later'; alert(err.message); });
  };
})();
</script>
@endif
