@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php
  $C = \App\Http\Controllers\FreightForwardingController::class;
  $edit = !empty($s->id);
  $fromDoc = (array) ($s->_from_doc ?? []);
  $v = fn ($k, $d = '') => old($k, $s->$k ?? $d);
  $hl = fn ($k) => in_array($k, $fromDoc) ? 'fromdoc' : '';
  $svc = old('services', array_filter(explode(',', (string) ($s->services ?? ''))));
  $ctrs = old('containers', $containers);
  if (!count($ctrs)) $ctrs = [[]];
  $dt = fn ($k) => ($x = $v($k)) ? substr((string) $x, 0, 10) : '';
  $allLabels = collect(array_keys($C::MODES))->mapWithKeys(fn ($m) => [$m => $C::labels($m)]);
@endphp
<style>
  .wf .fromdoc { background:#fffbea !important; border-color:#f59e0b !important; }
  .ff-svc { display:flex; flex-wrap:wrap; gap:8px; }
  .ff-svc label { display:inline-flex !important; align-items:center; gap:6px; text-transform:none !important; letter-spacing:0 !important; font-size:.82rem !important; color:var(--ink) !important;
    border:1px solid var(--line); border-radius:20px; padding:5px 12px; cursor:pointer; margin:0 !important; }
  .ff-ctr { width:100%; border-collapse:separate; border-spacing:0; }
  .ff-ctr th { font-size:var(--mz-th-size); font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--mz-th-color); padding:6px; text-align:left; }
  .ff-ctr td { padding:4px 6px; }
  .wf textarea.fc { min-height:84px; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>{{ $edit ? 'Edit shipment ' . $s->job_no : 'New shipment' }}</h1><p>{{ $edit ? ($C::MODES[$s->mode] ?? '') . ' · ' . ($C::DIRECTIONS[$s->direction] ?? '') : 'Enter by hand, or upload a BL / AWB to fill this in' }}</p></div>
        <div class="mz-right">
          @unless($edit)<a href="{{ route('ff.upload') }}" class="mz-hb"><i class="mdi mdi-upload"></i> Upload BL / AWB</a>@endunless
          @include('partials.back-link', ['url' => $edit ? route('ff.show', $s->id) : route('ff.index')])
        </div>
      </div>
      @include('freight.nav')
      @if($note)<div class="mz-alert {{ $fromDoc ? 'ok' : 'err' }}">{{ $note }}</div>@endif
      @unless($ready)<div class="mz-alert err">Run <b>freight_setup.sql</b> first.</div>@endunless

      <form method="POST" action="{{ $edit ? route('ff.update', $s->id) : route('ff.store') }}" class="wf" id="ffForm" autocomplete="off">
        @csrf
        <div class="mz-card" style="padding:18px;margin-bottom:14px">
          <div class="grid">
            <div><label class="req">Mode</label><select class="fc {{ $hl('mode') }}" name="mode" id="ffMode">@foreach($C::MODES as $k => $l)<option value="{{ $k }}" {{ $v('mode') === $k ? 'selected' : '' }}>{{ $l }}</option>@endforeach</select></div>
            <div><label class="req">Direction</label><select class="fc" name="direction" id="ffDir">@foreach($C::DIRECTIONS as $k => $l)<option value="{{ $k }}" {{ $v('direction') === $k ? 'selected' : '' }}>{{ $l }}</option>@endforeach</select></div>
            <div><label class="req">Customer (bill to)</label><select class="fc" name="customer_id" required><option value="">Select customer</option>@foreach($customers as $c)<option value="{{ $c->id }}" {{ (string) $v('customer_id') === (string) $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach</select></div>
            <div><label class="req">Status</label><select class="fc" name="status">@foreach($C::STATUSES as $k => $l)<option value="{{ $k }}" {{ $v('status') === $k ? 'selected' : '' }}>{{ $l }}</option>@endforeach</select></div>
            <div><label>Customer reference / PO</label><input class="fc" name="customer_ref" value="{{ $v('customer_ref') }}"></div>
            <div><label>Incoterm</label><select class="fc {{ $hl('incoterm') }}" name="incoterm"><option value="">—</option>@foreach($C::INCOTERMS as $i)<option {{ $v('incoterm') === $i ? 'selected' : '' }}>{{ $i }}</option>@endforeach</select></div>
            <div><label>Freight terms</label><select class="fc {{ $hl('freight_terms') }}" name="freight_terms"><option value="">—</option><option value="prepaid" {{ $v('freight_terms') === 'prepaid' ? 'selected' : '' }}>Prepaid</option><option value="collect" {{ $v('freight_terms') === 'collect' ? 'selected' : '' }}>Collect</option></select></div>
            <div><label>Overseas agent</label><input class="fc" name="agent" value="{{ $v('agent') }}"></div>
            <div class="span-all"><label>Services</label><div class="ff-svc">@foreach($C::SERVICES as $k => $l)<label><input type="checkbox" name="services[]" value="{{ $k }}" {{ in_array($k, (array) $svc) ? 'checked' : '' }}> {{ $l }}</label>@endforeach</div></div>
          </div>

          <div class="sec">Parties</div>
          <div class="grid">
            <div class="span2"><label>Shipper</label><textarea class="fc {{ $hl('shipper') }}" name="shipper">{{ $v('shipper') }}</textarea></div>
            <div class="span2"><label>Consignee</label><textarea class="fc {{ $hl('consignee') }}" name="consignee">{{ $v('consignee') }}</textarea></div>
            <div class="span2"><label>Notify party</label><textarea class="fc {{ $hl('notify_party') }}" name="notify_party">{{ $v('notify_party') }}</textarea></div>
          </div>

          <div class="sec">Carrier &amp; documents</div>
          <div class="grid">
            <div><label data-l="carrier">Carrier</label><input class="fc {{ $hl('carrier') }}" name="carrier" value="{{ $v('carrier') }}"></div>
            <div><label data-l="vessel">Vessel</label><input class="fc {{ $hl('vessel') }}" name="vessel" value="{{ $v('vessel') }}"></div>
            <div><label data-l="voyage">Voyage</label><input class="fc {{ $hl('voyage') }}" name="voyage" value="{{ $v('voyage') }}"></div>
            <div><label>Booking no</label><input class="fc {{ $hl('booking_no') }}" name="booking_no" value="{{ $v('booking_no') }}"></div>
            <div><label data-l="master">MBL no</label><input class="fc {{ $hl('mbl_no') }}" name="mbl_no" value="{{ $v('mbl_no') }}"></div>
            <div><label data-l="house">HBL no</label><input class="fc {{ $hl('hbl_no') }}" name="hbl_no" value="{{ $v('hbl_no') }}"></div>
          </div>

          <div class="sec">Routing &amp; schedule</div>
          <div class="grid">
            <div><label>Place of receipt</label><input class="fc {{ $hl('place_of_receipt') }}" name="place_of_receipt" value="{{ $v('place_of_receipt') }}" list="ffPorts" data-std-loc data-std-mode="#ffMode"></div>
            <div><label data-l="pol">Port of loading</label><input class="fc {{ $hl('pol') }}" name="pol" value="{{ $v('pol') }}" list="ffPorts" data-std-loc data-std-mode="#ffMode"></div>
            <div><label data-l="pod">Port of discharge</label><input class="fc {{ $hl('pod') }}" name="pod" value="{{ $v('pod') }}" list="ffPorts" data-std-loc data-std-mode="#ffMode"></div>
            <div><label>Place of delivery</label><input class="fc {{ $hl('place_of_delivery') }}" name="place_of_delivery" value="{{ $v('place_of_delivery') }}" list="ffPorts" data-std-loc data-std-mode="#ffMode"></div>
            <div><label>ETD</label><input class="fc {{ $hl('etd') }}" type="date" name="etd" value="{{ $dt('etd') }}"></div>
            <div><label>ETA</label><input class="fc" type="date" name="eta" value="{{ $dt('eta') }}"></div>
            <div><label>Actual departure</label><input class="fc" type="date" name="atd" value="{{ $dt('atd') }}"></div>
            <div><label>Actual arrival</label><input class="fc" type="date" name="ata" value="{{ $dt('ata') }}"></div>
          </div>
          <datalist id="ffPorts">@foreach($ports as $p)<option value="{{ $p }}">@endforeach</datalist>


          <div class="sec">Cargo</div>
          <div class="grid">
            <div class="span2"><label>Commodity / description</label><input class="fc {{ $hl('commodity') }}" name="commodity" value="{{ $v('commodity') }}"></div>
            <div><label>HS code</label><input class="fc {{ $hl('hs_code') }}" name="hs_code" value="{{ $v('hs_code') }}"></div>
            <div><label>Packages</label><div style="display:flex;gap:6px"><input class="fc {{ $hl('packages') }}" type="number" step="any" min="0" name="packages" value="{{ $v('packages') }}" style="flex:1"><input class="fc {{ $hl('package_type') }}" name="package_type" value="{{ $v('package_type') }}" placeholder="CTNS" style="width:90px"></div></div>
            <div><label>Gross weight (kg)</label><input class="fc {{ $hl('gross_weight') }}" type="number" step="any" min="0" name="gross_weight" id="ffKg" value="{{ $v('gross_weight') }}"></div>
            <div><label>Volume (CBM)</label><input class="fc {{ $hl('volume_cbm') }}" type="number" step="any" min="0" name="volume_cbm" id="ffCbm" value="{{ $v('volume_cbm') }}"></div>
            <div><label id="ffChgL">Chargeable</label><input class="fc" id="ffChg" readonly><div class="hint" id="ffChgH"></div></div>
            <div><label>Cargo value</label><div style="display:flex;gap:6px"><input class="fc" type="number" step="any" min="0" name="cargo_value" value="{{ $v('cargo_value') }}" style="flex:1"><input class="fc" name="cargo_currency" value="{{ $v('cargo_currency', 'USD') }}" style="width:70px"></div></div>
            <div><label>Temperature</label><input class="fc" name="temperature" value="{{ $v('temperature') }}" placeholder="e.g. +4°C reefer"></div>
            <div style="padding-top:22px"><label style="display:flex;gap:8px;align-items:center;text-transform:none;letter-spacing:0;font-size:.84rem;color:var(--ink)"><input type="checkbox" name="dangerous_goods" value="1" {{ $v('dangerous_goods') ? 'checked' : '' }}> Dangerous goods (DG)</label></div>
          </div>

          <div id="ffCtrBox">
            <div class="sec">Containers / trailers</div>
            <table class="ff-ctr" id="ffCtr">
              <thead><tr><th>Container no</th><th>Size / type</th><th>Seal</th><th>Packages</th><th>Gross kg</th><th>CBM</th><th></th></tr></thead>
              <tbody>
                @foreach($ctrs as $i => $c)
                  <tr>
                    <td><input class="fc {{ $fromDoc && !empty($c['container_no']) ? 'fromdoc' : '' }}" name="containers[{{ $i }}][container_no]" value="{{ $c['container_no'] ?? '' }}" placeholder="ABCU1234567" maxlength="13" style="text-transform:uppercase"></td>
                    <td><select class="fc" name="containers[{{ $i }}][size_type]"><option value="">—</option>@foreach($C::CONTAINER_TYPES as $t)<option {{ ($c['size_type'] ?? '') === $t ? 'selected' : '' }}>{{ $t }}</option>@endforeach</select></td>
                    <td><input class="fc" name="containers[{{ $i }}][seal_no]" value="{{ $c['seal_no'] ?? '' }}"></td>
                    <td><input class="fc" type="number" step="any" min="0" name="containers[{{ $i }}][packages]" value="{{ $c['packages'] ?? '' }}"></td>
                    <td><input class="fc" type="number" step="any" min="0" name="containers[{{ $i }}][gross_weight]" value="{{ $c['gross_weight'] ?? '' }}"></td>
                    <td><input class="fc" type="number" step="any" min="0" name="containers[{{ $i }}][volume_cbm]" value="{{ $c['volume_cbm'] ?? '' }}"></td>
                    <td><button type="button" class="mz-btn" data-del>×</button></td>
                  </tr>
                @endforeach
              </tbody>
            </table>
            <button type="button" class="mz-btn" id="ffAddCtr" style="margin-top:6px"><i class="mdi mdi-plus"></i> Add container</button>
          </div>

          <div class="sec">Customs &amp; delivery</div>
          <div class="grid">
            <div><label>Bill of Entry no</label><input class="fc" name="boe_no" value="{{ $v('boe_no') }}"></div>
            <div><label>BoE date</label><input class="fc" type="date" name="boe_date" value="{{ $dt('boe_date') }}"></div>
            <div><label>Delivery order no</label><input class="fc" name="do_no" value="{{ $v('do_no') }}"></div>
            <div><label>Free days (detention)</label><input class="fc" type="number" min="0" name="free_days" value="{{ $v('free_days') }}"></div>
            <div class="span-all"><label>Remarks</label><textarea class="fc" name="remarks" style="min-height:60px">{{ $v('remarks') }}</textarea></div>
          </div>

          <div class="foot">
            <a href="{{ $edit ? route('ff.show', $s->id) : route('ff.index') }}" class="mz-btn">Cancel</a>
            <button type="submit" class="mz-btn primary" {{ $ready ? '' : 'disabled' }}><i class="mdi mdi-content-save"></i> {{ $edit ? 'Save shipment' : 'Create shipment' }}</button>
          </div>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
(function () {
  var LABELS = @json($allLabels), mode = document.getElementById('ffMode');
  var tb = document.querySelector('#ffCtr tbody'), n = tb.rows.length;
  function apply() {
    var L = LABELS[mode.value] || {};
    document.querySelectorAll('[data-l]').forEach(function (e) { if (L[e.dataset.l]) e.textContent = L[e.dataset.l]; });
    document.getElementById('ffCtrBox').style.display = (mode.value === 'air' || mode.value === 'courier') ? 'none' : '';
    calc();
  }
  function calc() {
    var kg = parseFloat(document.getElementById('ffKg').value) || 0, cbm = parseFloat(document.getElementById('ffCbm').value) || 0, out = '', lbl = 'Chargeable', h = '';
    if (mode.value === 'air' || mode.value === 'courier') { out = Math.max(kg, cbm * 167).toFixed(1) + ' kg'; lbl = 'Chargeable weight'; h = 'max(gross, CBM × 167)'; }
    else if (mode.value === 'sea_lcl') { out = Math.max(cbm, kg / 1000).toFixed(3) + ' W/M'; lbl = 'Revenue ton (W/M)'; h = 'max(CBM, tonnes)'; }
    else { out = tb.querySelectorAll('input[name$="[container_no]"]').length ? '' : ''; h = 'not used for FCL / road'; }
    document.getElementById('ffChg').value = out; document.getElementById('ffChgL').textContent = lbl; document.getElementById('ffChgH').textContent = h;
  }
  mode.addEventListener('change', apply);
  ['ffKg', 'ffCbm'].forEach(function (id) { document.getElementById(id).addEventListener('input', calc); });
  document.getElementById('ffAddCtr').addEventListener('click', function () {
    var tr = tb.rows[0].cloneNode(true);
    tr.querySelectorAll('input, select').forEach(function (e) { e.value = ''; e.classList.remove('fromdoc'); e.name = e.name.replace(/containers\[\d+\]/, 'containers[' + n + ']'); });
    n++; tb.appendChild(tr);
  });
  tb.addEventListener('click', function (e) {
    if (!e.target.closest('[data-del]')) return;
    var tr = e.target.closest('tr');
    if (tb.rows.length > 1) tr.remove(); else tr.querySelectorAll('input, select').forEach(function (x) { x.value = ''; });
  });
  tb.addEventListener('input', function (e) {
    if (!/\[container_no\]$/.test(e.target.name)) return;
    var v = e.target.value.toUpperCase().replace(/[^A-Z0-9]/g, ''); e.target.value = v;
    e.target.style.borderColor = v && !/^[A-Z]{4}\d{7}$/.test(v) ? '#dc2626' : '';
  });
  document.getElementById('ffForm').addEventListener('submit', function () { this.querySelector('[type=submit]').disabled = true; });
  apply();
})();
</script>
@include('partials.std-locations')   {{-- (2026-11-21) place boxes: UN/LOCODE sea ports / IATA airports by mode; road = your port list --}}
@endsection
