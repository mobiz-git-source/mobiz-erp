{{-- WMS module navigation + shared styles (2026-11-12). Include right after partials.mz-style. --}}
@php
  $wmsNav = [
    ['Dashboard', 'wms.dashboard', 'mdi-view-dashboard', 'wms/dashboard'],
    ['ASN', 'asn.index', 'mdi-file-document', 'asn*'],
    ['Receive & put away', 'receive.index', 'mdi-download', 'receive*'],
    ['Outbound', 'outbound.index', 'mdi-upload', 'outbound*'],
    ['Picking', 'picking.index', 'mdi-cart', 'picking*'],
    ['Packing', 'packing.index', 'mdi-package-variant', 'packing*'],
    ['Delivery', 'delivery.index', 'mdi-truck', 'delivery*'],
    ['Bills of Entry', 'wms.boe.index', 'mdi-certificate', 'wms/boe*'],
    ['Billing', 'wms.billing', 'mdi-cash', 'wms/billing*'],
    ['Job orders', 'job-order.index', 'mdi-clipboard-text', 'job-order'],
    ['Invoices', 'invoice-generate.index', 'mdi-receipt', 'job-order-invoice*'],
    ['Tariffs', 'tariff.index', 'mdi-tag', 'tariff*'],
    ['Charges', 'charge-masters.index', 'mdi-format-list-bulleted', 'charge-masters*'],
    ['Reports', 'wms.report', 'mdi-chart-bar', 'wms/reports*'],
    ['Item customs', 'wms.item-customs.index', 'mdi-barcode', 'wms/item-customs*'],
    ['Customs setup', 'wms.customs.settings', 'mdi-wrench', 'wms/customs*'],
  ];
@endphp
<style>
  .wms-nav { display:flex; gap:4px; overflow-x:auto; padding:4px; margin:0 0 14px; background:#fff; border:1px solid var(--line,#e6e8ef); border-radius:12px; scrollbar-width:thin; }
  .wms-nav a { display:inline-flex; align-items:center; gap:6px; white-space:nowrap; padding:7px 12px; border-radius:9px; font-size:.8rem; font-weight:600; color:#475569; text-decoration:none; }
  .wms-nav a:hover { background:#f4f5fb; color:var(--ink,#111827); }
  .wms-nav a.on { background:var(--accent,#4f46e5); color:#fff; }
  .wf label { display:block; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--muted,#6b7280); margin:0 0 5px; }
  .wf label.req::after { content:' *'; color:#dc2626; }
  .wf .fc { width:100%; height:38px; border:1px solid #e3e7ef; border-radius:9px; padding:0 11px; font-size:.86rem; background:#fff; outline:none; }
  .wf textarea.fc { height:auto; min-height:70px; padding:8px 11px; }
  .wf .fc:focus { border-color:var(--accent,#4f46e5); box-shadow:var(--mz-focus-ring); }
  .wf input[type=number]::-webkit-outer-spin-button, .wf input[type=number]::-webkit-inner-spin-button { -webkit-appearance:none; margin:0; }
  .wf input[type=number] { -moz-appearance:textfield; }
  .wf .grid { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:14px 16px; }
  @media (max-width:1100px) { .wf .grid { grid-template-columns:repeat(2,minmax(0,1fr)); } }
  @media (max-width:640px) { .wf .grid { grid-template-columns:1fr; } }
  .wf .span2 { grid-column:span 2; } .wf .span-all { grid-column:1 / -1; }
  .wf .hint { font-size:.74rem; color:var(--muted,#6b7280); margin-top:4px; }
  .wf .sec { font-size:.74rem; font-weight:800; text-transform:uppercase; letter-spacing:.06em; color:var(--accent,#4f46e5); margin:18px 0 10px; }
  .wf .foot { display:flex; justify-content:flex-end; gap:8px; padding-top:16px; margin-top:16px; border-top:1px solid var(--line,#e6e8ef); }
  .mz-btn.primary { background:var(--accent,#4f46e5); border-color:var(--accent,#4f46e5); color:#fff !important; }
  .wbar { display:flex; flex-wrap:wrap; gap:8px; align-items:center; padding:10px 14px; border-bottom:1px solid var(--line,#e6e8ef); }
  .wbar .fc { height:34px; border:1px solid #e3e7ef; border-radius:9px; padding:0 9px; font-size:.8rem; background:#fff; outline:none; }
  .wbar .grow { flex:1 1 220px; max-width:340px; }
  .wpill { display:inline-block; padding:1px 8px; border-radius:20px; font-size:.68rem; font-weight:800; text-transform:uppercase; letter-spacing:.03em; background:#eef0f6; color:#475569; }
  .wpill.ok { background:#e7f8ef; color:#047857; } .wpill.warn { background:#fff4e0; color:#b45309; } .wpill.bad { background:#fdecec; color:#b91c1c; } .wpill.info { background:#eef0ff; color:var(--accent,#4f46e5); }
  .mz-tbl a.lnk { color:var(--accent,#4f46e5); font-weight:700; text-decoration:none; }
  .mz-tbl tfoot th, .mz-tbl tfoot td { font-size:.84rem !important; font-weight:800 !important; color:var(--ink,#111827) !important; text-transform:none !important;
    letter-spacing:0 !important; background:#f3f4fa !important; border-top:2px solid var(--line,#e6e8ef) !important; padding-top:10px !important; padding-bottom:10px !important; }
</style>
<nav class="wms-nav">
  @foreach(($tabs ?? $wmsNav) as [$label, $route, $icon, $pat])
    @if(\Illuminate\Support\Facades\Route::has($route))
      <a href="{{ route($route) }}" class="{{ request()->is($pat) ? 'on' : '' }}"><i class="mdi {{ $icon }}"></i>{{ $label }}</a>
    @endif
  @endforeach
</nav>
<style>
  .wl-chips { display:flex; gap:6px; flex-wrap:wrap; }
  .wl-chip { border:1px solid #e3e7ef; background:#fff; border-radius:20px; padding:4px 11px; font-size:.76rem; font-weight:600; color:#475569; cursor:pointer; }
  .wl-chip b { margin-left:5px; color:var(--muted,#6b7280); font-weight:700; }
  .wl-chip.on { background:var(--accent,#4f46e5); border-color:var(--accent,#4f46e5); color:#fff; } .wl-chip.on b { color:#e0e7ff; }
  .wl-act { display:inline-flex; gap:4px; justify-content:flex-end; flex-wrap:wrap; }
  .wl-act .mz-btn { height:27px; font-size:.74rem; }
  .wl-act .go { background:var(--accent,#4f46e5); border-color:var(--accent,#4f46e5); color:#fff !important; }
  .wl-act .dz { color:#dc2626 !important; }
  .wl-sub { font-size:.72rem; color:var(--muted,#6b7280); }
</style>
<script>
/* WMS list kit: <input data-wl-q="tbl">, chips [data-wl-st="value"] inside [data-wl-chips="tbl"], rows <tr data-st="..">. */
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('table[data-wl]').forEach(function (tbl) {
    var id = tbl.id, q = document.querySelector('[data-wl-q="' + id + '"]'), chips = document.querySelector('[data-wl-chips="' + id + '"]');
    var cnt = document.querySelector('[data-wl-count="' + id + '"]'), st = '';
    var rows = Array.prototype.slice.call(tbl.tBodies[0].rows).filter(function (r) { return !r.classList.contains('wl-none'); });
    var none = tbl.querySelector('tr.wl-none');
    if (chips) chips.querySelectorAll('[data-wl-st]').forEach(function (c) {
      var v = c.getAttribute('data-wl-st'), n = v ? rows.filter(function (r) { return r.dataset.st === v; }).length : rows.length;
      var b = document.createElement('b'); b.textContent = n; c.appendChild(b);
      if (v && !n) c.style.display = 'none';
    });
    function run() {
      var t = q ? q.value.trim().toLowerCase() : '', shown = 0;
      rows.forEach(function (r) {
        var ok = (!st || r.dataset.st === st) && (!t || r.textContent.toLowerCase().indexOf(t) > -1);
        r.style.display = ok ? '' : 'none'; if (ok) shown++;
      });
      if (none) none.style.display = shown ? 'none' : '';
      if (cnt) cnt.textContent = shown + ' of ' + rows.length;
    }
    if (q) q.addEventListener('input', run);
    if (chips) chips.addEventListener('click', function (e) {
      var c = e.target.closest('[data-wl-st]'); if (!c) return;
      chips.querySelectorAll('[data-wl-st]').forEach(function (x) { x.classList.remove('on'); }); c.classList.add('on');
      st = c.getAttribute('data-wl-st'); run();
    });
    run();
  });
});
</script>
@foreach((array) ($flash ?? []) as $fk)
  @if(session($fk))<div class="mz-alert {{ $fk === 'error' ? 'err' : 'ok' }}">{{ session($fk) }}</div>@endif
@endforeach
@if(($flashErrors ?? false) && isset($errors) && $errors->any())
  <div class="mz-alert err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
@endif
