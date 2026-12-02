@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php
  $v = fn ($k) => old($k, $rule->$k ?? '');
  $rows = old('slabs', $slabs->map(fn ($s) => ['from_qty' => (float) $s->from_qty, 'to_qty' => $s->to_qty === null ? '' : (float) $s->to_qty, 'rate' => (float) $s->rate])->all());
  if (count($rows) < 3) $rows = array_merge($rows, array_fill(0, 3 - count($rows), ['from_qty' => '', 'to_qty' => '', 'rate' => '']));
@endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Tariff {{ $t->reference_no ?: '#' . $t->id }}</h1><p>{{ $t->customer->name ?? '' }} · {{ $t->charge->name ?? '' }} · basis {{ $t->basis ?: 'CBM' }} · base rate {{ $t->rate + 0 }}</p></div>
        <div class="mz-right">@include('partials.back-link', ['url' => url()->previous() !== url()->current() ? url()->previous() : route('tariff.index')])</div>
      </div>
      @include('wms.partials-nav', ['flash' => ['success', 'info', 'error'], 'flashErrors' => true])
      @unless($ready)<div class="mz-alert err">Run <b>wms_tariff_billing.sql</b> first.</div>@endunless

      <form class="mz-card wf" style="padding:18px" method="POST" action="{{ route('wms.tariff.rules.save', $t->id) }}">
        @csrf
        <div class="grid">
          <div><label class="req">Charge type</label>
            <select class="fc" name="charge_kind" id="kind">@foreach($kinds as $k => $l)<option value="{{ $k }}" {{ $v('charge_kind') === $k ? 'selected' : '' }}>{{ $l }}</option>@endforeach</select></div>
          <div class="st"><label class="req">Storage rate is per</label>
            <select class="fc" name="rate_per"><option value="day" {{ $v('rate_per') === 'day' ? 'selected' : '' }}>{{ $t->basis ?: 'CBM' }} per day</option><option value="month" {{ $v('rate_per') === 'month' ? 'selected' : '' }}>{{ $t->basis ?: 'CBM' }} per month (average)</option></select></div>
          <div class="st"><label>Free storage days</label><input class="fc" type="number" min="0" name="free_days" value="{{ $v('free_days') }}"><div class="hint">Days after receipt not charged</div></div>
          <div><label>Minimum charge per bill</label><input class="fc" type="number" step="any" min="0" name="min_charge" value="{{ $v('min_charge') }}"></div>
        </div>

        <div class="sec">Slabs — the whole quantity is charged at the rate of the slab it falls in</div>
        <div class="hint" style="margin:-4px 0 10px">Storage: the slab is chosen by the period's average {{ $t->basis ?: 'CBM' }}. Handling: by the quantity moved. Leave "to" empty on the last slab for "and above". No slabs = the base rate.</div>
        <table class="mz-tbl" style="max-width:640px" id="slabTbl">
          <thead><tr><th>From</th><th>To</th><th>Rate</th><th></th></tr></thead>
          <tbody>
            @foreach($rows as $i => $r)
              <tr><td><input class="fc" type="number" step="any" min="0" name="slabs[{{ $i }}][from_qty]" value="{{ $r['from_qty'] }}"></td>
                <td><input class="fc" type="number" step="any" min="0" name="slabs[{{ $i }}][to_qty]" value="{{ $r['to_qty'] }}" placeholder="and above"></td>
                <td><input class="fc" type="number" step="any" min="0" name="slabs[{{ $i }}][rate]" value="{{ $r['rate'] }}"></td>
                <td><button type="button" class="mz-btn" onclick="this.closest('tr').querySelectorAll('input').forEach(function(i){i.value=''})">Clear</button></td></tr>
            @endforeach
          </tbody>
        </table>
        <button type="button" class="mz-btn" style="margin-top:8px" id="addSlab"><i class="mdi mdi-plus"></i> Add slab</button>
        <div class="foot"><button class="mz-btn primary" type="submit" {{ $ready ? '' : 'disabled' }}><i class="mdi mdi-content-save"></i> Save</button></div>
      </form>
    </div>
  </div>
</div>
@endsection
@section('script')
<script>
(function () {
  var tb = document.querySelector('#slabTbl tbody'), kind = document.getElementById('kind');
  document.getElementById('addSlab').addEventListener('click', function () {
    var i = tb.rows.length, tr = tb.rows[0].cloneNode(true);
    tr.querySelectorAll('input').forEach(function (x) { x.value = ''; x.name = x.name.replace(/slabs\[\d+\]/, 'slabs[' + i + ']'); });
    tb.appendChild(tr);
  });
  function sync() { document.querySelectorAll('.st').forEach(function (e) { e.style.display = kind.value === 'storage' ? '' : 'none'; }); }
  kind.addEventListener('change', sync); sync();
})();
</script>
@endsection
