{{-- (2026-11-20) Discount shown the same way on every entry screen: a line under the discount box with what it comes to,
       percentage: "10% of 253.75 = 25.38"      amount: "= 9.98% of 253.75"
     Same wording as the pages, prints and app (App\Support\Discount). It reads the page's own boxes and changes nothing:
       #discount_type   'percentage' / 'amount' or 1 / 0
       #discount_percentage (the typed value, invoice screens) or else #discount (the typed value)
       #total           the total before discount
     Include once, near the end of an entry page: @include('partials.discount-hint') --}}
@php
  $dhDec = (int) (\App\Models\Currancy::Store()->where('is_default', 1)->whereNull('deleted_at')->value('no_of_decimals') ?? 2);
@endphp
<style>
  .mz-disc-hint { display:block; margin-top:4px; font-size:.76rem; font-weight:600; color:var(--mz-info, #1d4ed8); font-variant-numeric:tabular-nums; min-height:1em; white-space:nowrap; }
  .mz-disc-hint.amt { color:var(--mz-muted, #64748b); }
</style>
<script>
(function () {
  var DEC = {{ $dhDec }};
  function num(v) { v = String(v == null ? '' : v).replace(/,/g, '').trim(); var n = parseFloat(v); return isNaN(n) ? 0 : n; }
  function fmt(n) { return n.toLocaleString('en-US', { minimumFractionDigits: DEC, maximumFractionDigits: DEC }); }
  function pctTxt(n) { return String(Math.round(n * 100) / 100); }
  function isPct(t) { t = String(t == null ? '' : t).trim().toLowerCase(); return ['percentage', 'percent', '1', '%', 'p'].indexOf(t) >= 0; }
  function start() {
    var type = document.getElementById('discount_type');
    var val = document.getElementById('discount_percentage') || document.getElementById('discount');
    var tot = document.getElementById('total');
    if (!type || !val || !tot || val.type === 'hidden') return;
    var hint = document.createElement('small');
    hint.className = 'mz-disc-hint';
    // under the box (under its input-group when it has one, so the line does not squeeze the box)
    var anchor = (val.parentElement && val.parentElement.classList.contains('input-group')) ? val.parentElement : val;
    anchor.insertAdjacentElement('afterend', hint);
    var last = '';
    function update() {
      var t = num(tot.value || tot.textContent), v = num(val.value), txt = '', cls = '';
      if (v > 0 && t > 0) {
        if (isPct(type.value)) { txt = pctTxt(v) + '% of ' + fmt(t) + ' = ' + fmt(Math.round(t * v / 100 * Math.pow(10, DEC)) / Math.pow(10, DEC)); }
        else { txt = '= ' + pctTxt(v / t * 100) + '% of ' + fmt(t); cls = 'amt'; }
      }
      if (txt + cls !== last) { last = txt + cls; hint.textContent = txt; hint.className = 'mz-disc-hint ' + cls; }
    }
    ['input', 'change', 'keyup'].forEach(function (e) { document.addEventListener(e, update, true); });
    setInterval(update, 600);   // totals set by the page's own code (lines added / removed) fire no event
    update();
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();
</script>
