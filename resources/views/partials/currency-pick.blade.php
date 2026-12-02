{{-- (2026-11-18) Currency + exchange rate for a sales order / invoice.
     @include('partials.currency-pick', ['curId' => <selected currency id or null>, 'curRate' => <saved rate or null>, 'curLock' => false])
     Posts currency_id and exchange_rate (AED for 1 unit). The store's own currency is rate 1 and locked; another
     currency takes its latest selling rate from Currency setup, which can be changed for this document. --}}
@php
  $sid = \Illuminate\Support\Facades\Auth::user()->store_id;
  $curList = \App\Models\Currancy::where('store_id', $sid)->whereNull('deleted_at')->orderByDesc('is_default')->orderBy('code')->get(['id', 'code', 'currency', 'is_default', 'no_of_decimals']);
  $curDefault = $curList->firstWhere('is_default', 1);
  $curRates = [];
  foreach ($curList as $c) {
      $r = \App\Models\CurrencyExRate::where('currency_id', $c->id)->where('store_id', $sid)->orderByDesc('effective_date')->orderByDesc('id')->value('selling_rate');
      $curRates[$c->id] = (int) $c->is_default === 1 ? 1 : ($r !== null ? (float) $r : null);
  }
  $curSel = old('currency_id', $curId ?? null) ?: optional($curDefault)->id;
  $curSelRow = $curList->firstWhere('id', (int) $curSel);
  $curRateVal = old('exchange_rate', ($curRate ?? null) && $curSelRow && (int) $curSelRow->is_default !== 1 ? $curRate : ($curRates[$curSel] ?? 1));
  $curLock = $curLock ?? false;
@endphp
{{-- 'cpInline' => true: the two fields become columns of the surrounding header row (class header-field-col) --}}
@php $cpInline = $cpInline ?? false; @endphp
<div class="cp-wrap" style="{{ $cpInline ? 'display:contents' : 'display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap' }}">
  <div class="{{ $cpInline ? 'header-field-col' : '' }}" style="min-width:110px">
    <label for="cp_currency" style="display:block">Currency</label>
    <select class="form-control" name="currency_id" id="cp_currency" {{ $curLock ? 'disabled' : '' }}>
      @foreach($curList as $c)
        <option value="{{ $c->id }}" data-default="{{ (int) $c->is_default }}" data-rate="{{ $curRates[$c->id] ?? '' }}" data-dec="{{ (int) ($c->no_of_decimals ?? 2) }}" data-code="{{ $c->code }}"
          {{ (int) $curSel === (int) $c->id ? 'selected' : '' }}>{{ $c->code }}{{ trim((string) $c->currency) !== '' && strcasecmp(trim($c->currency), trim($c->code)) !== 0 ? ' — ' . $c->currency : '' }}</option>
      @endforeach
    </select>
    @if($curLock)<input type="hidden" name="currency_id" value="{{ $curSel }}">@endif
  </div>
  <div class="{{ $cpInline ? 'header-field-col' : '' }}" style="min-width:130px">
    <label for="cp_rate" style="display:block">Rate <small style="color:#6b7280">({{ optional($curDefault)->code ?? 'AED' }} for 1 <span id="cp_code">{{ optional($curSelRow)->code }}</span>)</small></label>
    <input type="number" class="form-control" name="exchange_rate" id="cp_rate" step="any" min="0.000001" value="{{ $curRateVal }}" {{ $curLock ? 'readonly' : '' }}>
  </div>
</div>
<script>
(function () {
  var sel = document.getElementById('cp_currency'), rate = document.getElementById('cp_rate'), code = document.getElementById('cp_code');
  if (!sel || !rate) return;
  function apply(fromChange) {
    var o = sel.options[sel.selectedIndex]; if (!o) return;
    code.textContent = o.getAttribute('data-code');
    var isDef = o.getAttribute('data-default') === '1';
    if (isDef) { rate.value = 1; rate.readOnly = true; rate.required = false; }
    else {
      rate.readOnly = {{ $curLock ? 'true' : 'false' }}; rate.required = true;
      if (fromChange) rate.value = o.getAttribute('data-rate') || '';
      rate.placeholder = o.getAttribute('data-rate') ? '' : 'No rate in Currency setup: enter it';
    }
    document.dispatchEvent(new CustomEvent('mz-currency', { detail: { code: o.getAttribute('data-code'), isDefault: isDef, decimals: +o.getAttribute('data-dec'), rate: +rate.value || 0 } }));
  }
  sel.addEventListener('change', function () { apply(true); });
  rate.addEventListener('input', function () { apply(false); });
  apply(false);
})();
</script>
