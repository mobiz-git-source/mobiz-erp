@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('wms.partials-skin')
@php
  $binOpts = $bins->groupBy(fn ($b) => optional($b->parent)->name ?: 'Bins');
  $binSelect = function ($name, $sel, $disabled = false) use ($binOpts) {
      $h = '<select class="fc" name="' . e($name) . '"' . ($disabled ? ' disabled' : '') . '><option value="">—</option>';
      foreach ($binOpts as $wh => $list) {
          $h .= '<optgroup label="' . e($wh) . '">';
          foreach ($list as $b) $h .= '<option value="' . $b->id . '"' . ((string) $sel === (string) $b->id ? ' selected' : '') . '>' . e($b->name) . '</option>';
          $h .= '</optgroup>';
      }
      return $h . '</select>';
  };
  $o = fn ($k, $d) => old($k, $d);
  $q = fn ($v) => rtrim(rtrim(number_format((float) $v, 3), '0'), '.');
@endphp
<style>
  .re-sub { border:1px solid var(--line,#e6e8ef); border-radius:12px; margin-bottom:16px; overflow:hidden; background:#fff; }
  .re-sub-h { display:flex; justify-content:space-between; align-items:center; gap:10px; padding:10px 14px; background:#f8f9fc; border-bottom:1px solid var(--line,#e6e8ef); font-weight:800; font-size:.86rem; }
  .re-grid { display:grid; grid-template-columns:repeat(9,minmax(110px,1fr)); gap:10px; padding:12px 14px; }
  @media (max-width:1300px) { .re-grid { grid-template-columns:repeat(3,minmax(0,1fr)); } }
  .re-grid label, .re-top label { display:block; font-size:.66rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--muted,#6b7280); margin:0 0 4px; }
  .wms-skin .re .fc { width:100%; height:34px; border:1px solid #e3e7ef; border-radius:8px; padding:0 9px; font-size:.8rem; background:#fff; outline:none; }
  .wms-skin .re .fc:focus { border-color:var(--accent,#4f46e5); }
  .wms-skin .re .fc[readonly], .wms-skin .re .fc:disabled { background:#f6f7fb; color:#64748b; }
  .re input[type=number]::-webkit-inner-spin-button, .re input[type=number]::-webkit-outer-spin-button { -webkit-appearance:none; margin:0; } .re input[type=number] { -moz-appearance:textfield; }
  .re-tbl { width:100%; border-collapse:separate; border-spacing:0; }
  .re-tbl th { background:#fbfbfd; font-size:var(--mz-th-size); font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--muted,#6b7280); padding:8px 6px; border-bottom:1px solid var(--line,#e6e8ef); white-space:nowrap; text-align:left; }
  .re-tbl td { padding:6px; border-bottom:1px solid #f0f2f7; vertical-align:middle; font-size:.8rem; }
  .re-tbl .n { text-align:right; } .re-tbl td.item { min-width:200px; font-weight:700; }
  .re-tbl .w-s { width:90px; } .re-tbl .w-m { width:120px; } .re-tbl .w-l { width:160px; }
  .re-tbl tr.gone td { opacity:.4; text-decoration:line-through; }
  .re-tbl tr.added td { background:#fbfbff; }
  .re-put { font-weight:800; color:#047857; }
  .re-top { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:14px; margin-bottom:16px; }
  @media (max-width:900px) { .re-top { grid-template-columns:1fr 1fr; } }
  .re-x { border:0; background:none; color:#dc2626; font-size:1.05rem; cursor:pointer; padding:2px 6px; }
  .re-x[disabled] { color:#cbd5e1; cursor:not-allowed; }
</style>

<div class="main-panel mz-panel wms-skin">
  <div class="content-wrapper">
    @include('wms.partials-nav')
    <div class="mz re">
      <div class="mz-hero">
        <div><h1>Edit receipt {{ $header->doc_number }}</h1><p>{{ $header->customer->name ?? '' }} · received {{ sys_date($header->created_at) }} — quantities already put away are fixed</p></div>
        <div class="mz-right">@include('partials.back-link', ['url' => route('putaway.details', $header->id)])</div>
      </div>
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
      @if($errors->any())<div class="mz-alert err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
      @if($locked)<div class="mz-alert err">{{ $locked }}</div>@endif

      <form method="POST" action="{{ route('receive.update', $header->id) }}" id="reForm" autocomplete="off">
        @csrf
        <fieldset {{ $locked ? 'disabled' : '' }} style="border:0;padding:0;margin:0;min-width:0">
        <div class="mz-card" style="padding:16px 18px;margin-bottom:16px">
          <div class="re-top">
            <div><label>Customer</label><input class="fc" value="{{ $header->customer->name ?? '' }}" readonly></div>
            <div><label>Receipt</label><input class="fc" value="{{ $header->doc_number }}" readonly></div>
            <div><label>Customer reference</label><input class="fc" name="reference_no" value="{{ $o('reference_no', $header->reference_no) }}"></div>
            <div><label>Our reference</label><input class="fc" name="our_reference" value="{{ $o('our_reference', $header->our_reference) }}"></div>
          </div>
        </div>

        @foreach($header->subheaders as $si => $sub)
          <div class="re-sub" data-sub="{{ $sub->id }}">
            <div class="re-sub-h"><span>Container {{ $si + 1 }}{{ $sub->container_no ? ' · ' . $sub->container_no : '' }}</span>
              <button type="button" class="mz-btn" data-add="{{ $sub->id }}"><i class="mdi mdi-plus"></i> Add line</button></div>
            <div class="re-grid">
              @foreach(['vessel_name' => 'Vessel', 'voyage' => 'Voyage', 'hbl_no' => 'HBL', 'mbl_no' => 'MBL', 'be_no' => 'BoE no', 'be_date' => 'BoE date', 'container_no' => 'Container no', 'seal' => 'Seal'] as $f => $lbl)
                <div><label>{{ $lbl }}</label><input class="fc" type="{{ $f === 'be_date' ? 'date' : 'text' }}" name="subs[{{ $sub->id }}][{{ $f }}]" value="{{ $o("subs.$sub->id.$f", $f === 'be_date' && $sub->be_date ? \Carbon\Carbon::parse($sub->be_date)->toDateString() : $sub->$f) }}"></div>
              @endforeach
              <div><label>Container type</label>
                <select class="fc" name="subs[{{ $sub->id }}][container_type_id]"><option value="">—</option>
                  @foreach($containerTypes as $ct)<option value="{{ $ct->id }}" {{ (string) $sub->container_type_id === (string) $ct->id ? 'selected' : '' }}>{{ $ct->name }}</option>@endforeach
                </select></div>
            </div>
            <div class="mz-scroll">
              <table class="re-tbl">
                <thead><tr><th>Item</th><th>Unit</th><th class="n">ASN qty</th><th class="n">Received</th><th class="n">Damaged</th><th class="n">Put away</th><th class="n">Balance</th><th>Receive bin</th><th>COO</th><th>Batch</th><th>Expiry</th><th>Pallet</th><th class="n">CBM / unit</th><th class="n">Kg / unit</th><th>Damage remarks</th><th></th></tr></thead>
                <tbody>
                  @foreach($sub->details as $d)
                    @php
                      $p = (float) ($put[$d->id] ?? 0); $k = "lines.$d->id.";
                      $units = collect($unitsByItem[$d->item_id] ?? []);
                      $rawUnit = $d->getRawOriginal('unit');
                      if ($rawUnit && !$units->contains('id', $rawUnit)) $units->prepend(['id' => $rawUnit, 'name' => optional($d->unitData)->name ?? ('#' . $rawUnit)]);
                      $exp = $d->expiry ? \Carbon\Carbon::parse($d->expiry)->toDateString() : '';
                    @endphp
                    <tr data-put="{{ $p }}">
                      <td class="item">{{ optional($d->product)->name ?? 'Item #' . $d->item_id }}@if($d->description)<div class="wl-sub" style="font-weight:500">{{ $d->description }}</div>@endif</td>
                      <td class="w-m"><select class="fc {{ $rawUnit ? '' : 'dirty' }}" name="lines[{{ $d->id }}][unit]" style="{{ $rawUnit ? '' : 'border-color:#f59e0b' }}"><option value="">— select —</option>
                        @foreach($units as $u)<option value="{{ $u['id'] }}" {{ (string) $o($k . 'unit', $rawUnit) === (string) $u['id'] ? 'selected' : '' }}>{{ $u['name'] }}</option>@endforeach</select></td>
                      <td class="n">{{ (float) $d->qty ? number_format($d->qty) : '—' }}</td>
                      <td class="w-s"><input class="fc n rq" type="number" step="any" min="{{ $p }}" name="lines[{{ $d->id }}][receive_qty]" value="{{ $o($k . 'receive_qty', (float) $d->receive_qty) }}"></td>
                      <td class="w-s"><input class="fc n" type="number" step="any" min="0" name="lines[{{ $d->id }}][damage_qty]" value="{{ $o($k . 'damage_qty', (float) $d->damage_qty) }}"></td>
                      <td class="n re-put">{{ $p ? $q($p) : '—' }}</td>
                      <td class="n bal">{{ $q((float) $d->receive_qty - $p) }}</td>
                      <td class="w-l">{!! $binSelect("lines[$d->id][bin_id]", $o($k . 'bin_id', $d->bin_id)) !!}</td>
                      <td class="w-s"><input class="fc" name="lines[{{ $d->id }}][coo]" value="{{ $o($k . 'coo', $d->coo) }}"></td>
                      <td class="w-s"><input class="fc" name="lines[{{ $d->id }}][batch]" value="{{ $o($k . 'batch', $d->batch) }}"></td>
                      <td class="w-m"><input class="fc" type="date" name="lines[{{ $d->id }}][expiry]" value="{{ $o($k . 'expiry', $exp) }}"></td>
                      <td class="w-s"><input class="fc" name="lines[{{ $d->id }}][pallet_id]" value="{{ $o($k . 'pallet_id', $d->pallet_id) }}"></td>
                      <td class="w-s"><input class="fc n" type="number" step="any" min="0" name="lines[{{ $d->id }}][unit_volume]" value="{{ $o($k . 'unit_volume', $d->unit_volume) }}" style="{{ (float) $d->unit_volume > 0 ? '' : 'border-color:#f59e0b' }}"></td>
                      <td class="w-s"><input class="fc n" type="number" step="any" min="0" name="lines[{{ $d->id }}][unit_weight]" value="{{ $o($k . 'unit_weight', $d->unit_weight) }}"></td>
                      <td class="w-l"><input class="fc" name="lines[{{ $d->id }}][damage_remarks]" value="{{ $o($k . 'damage_remarks', $d->damage_remarks) }}"></td>
                      <td><button type="button" class="re-x" data-remove="{{ $d->id }}" {!! $p > 0 ? 'disabled title="Already put away — cannot be removed"' : 'title="Remove line"' !!}><i class="mdi mdi-delete"></i></button></td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          </div>
        @endforeach

        <div id="reRemoved"></div>
        <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:6px">
          <a href="{{ route('putaway.details', $header->id) }}" class="mz-btn">Cancel</a>
          <button type="submit" class="mz-btn primary" {{ $locked ? 'disabled' : '' }}><i class="mdi mdi-content-save"></i> Save receipt</button>
        </div>
        </fieldset>
      </form>
    </div>
  </div>
</div>

<template id="reNewRow">
  <tr class="added">
    <td class="item"><select class="fc re-item" name="new_lines[__i__][item_id]" required><option value="">— select item —</option>
      @foreach($products as $pr)<option value="{{ $pr->id }}">{{ $pr->name }}</option>@endforeach</select>
      <input type="hidden" name="new_lines[__i__][sub_id]" value="__sub__"></td>
    <td class="w-m"><select class="fc re-unit" name="new_lines[__i__][unit]" required><option value="">— item first —</option></select></td>
    <td class="n">—</td>
    <td class="w-s"><input class="fc n rq" type="number" step="any" min="0" name="new_lines[__i__][receive_qty]"></td>
    <td class="w-s"><input class="fc n" type="number" step="any" min="0" name="new_lines[__i__][damage_qty]" value="0"></td>
    <td class="n">—</td><td class="n bal"></td>
    <td class="w-l">{!! $binSelect('new_lines[__i__][bin_id]', '') !!}</td>
    <td class="w-s"><input class="fc" name="new_lines[__i__][coo]"></td>
    <td class="w-s"><input class="fc" name="new_lines[__i__][batch]"></td>
    <td class="w-m"><input class="fc" type="date" name="new_lines[__i__][expiry]"></td>
    <td class="w-s"><input class="fc" name="new_lines[__i__][pallet_id]"></td>
    <td class="w-s"><input class="fc n" type="number" step="any" min="0" name="new_lines[__i__][unit_volume]"></td>
    <td class="w-s"><input class="fc n" type="number" step="any" min="0" name="new_lines[__i__][unit_weight]"></td>
    <td class="w-l"><input class="fc" name="new_lines[__i__][damage_remarks]"></td>
    <td><button type="button" class="re-x" data-drop title="Remove"><i class="mdi mdi-close"></i></button></td>
  </tr>
</template>
@endsection

@section('script')
<script>
(function () {
  var UNITS = @json(route('asn.getUnits')), n = 0, form = document.getElementById('reForm');
  function bal(tr) { var rq = tr.querySelector('.rq'), b = tr.querySelector('.bal'); if (!rq || !b) return;
    b.textContent = Math.round(((parseFloat(rq.value) || 0) - (parseFloat(tr.dataset.put) || 0)) * 1000) / 1000; }
  form.addEventListener('input', function (e) { if (e.target.classList.contains('rq')) bal(e.target.closest('tr')); });
  form.addEventListener('click', function (e) {
    var add = e.target.closest('[data-add]');
    if (add) {
      var html = document.getElementById('reNewRow').innerHTML.replace(/__i__/g, n++).replace(/__sub__/g, add.dataset.add);
      var tb = add.closest('.re-sub').querySelector('tbody'); tb.insertAdjacentHTML('beforeend', html);
      var row = tb.lastElementChild; row.dataset.put = 0;
      if (window.jQuery && jQuery.fn.select2) jQuery(row.querySelector('.re-item')).select2({ width: '100%', placeholder: '— select item —' }).on('change', function () { loadUnits(row); });
      else row.querySelector('.re-item').addEventListener('change', function () { loadUnits(row); });
      return;
    }
    var rm = e.target.closest('[data-remove]');
    if (rm && !rm.disabled) {
      var tr = rm.closest('tr'), id = rm.dataset.remove, box = document.getElementById('reRemoved'), ex = box.querySelector('[value="' + id + '"]');
      if (ex) { ex.remove(); tr.classList.remove('gone'); tr.querySelectorAll('.fc').forEach(function (i) { i.disabled = false; }); }
      else { box.insertAdjacentHTML('beforeend', '<input type="hidden" name="remove[]" value="' + id + '">'); tr.classList.add('gone'); tr.querySelectorAll('.fc').forEach(function (i) { i.disabled = true; }); }
      return;
    }
    var dr = e.target.closest('[data-drop]'); if (dr) dr.closest('tr').remove();
  });
  function loadUnits(row) {
    var item = row.querySelector('.re-item').value, sel = row.querySelector('.re-unit');
    sel.innerHTML = '<option value="">…</option>'; if (!item) { sel.innerHTML = '<option value="">— item first —</option>'; return; }
    fetch(UNITS + '?product_id=' + encodeURIComponent(item), { headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        var u = (d && d.units) || []; sel.innerHTML = u.length ? '' : '<option value="">no units set for this item</option>';
        u.forEach(function (x) { var o = document.createElement('option'); o.value = x.id; o.textContent = x.name; sel.appendChild(o); });
      })
      .catch(function () { sel.innerHTML = '<option value="">units could not load</option>'; });
  }
})();
</script>
@endsection
