{{-- QC create / edit form. $qc = null on create. Needs $types, $qcParameters, $products, $suppliers, $countries, $locations. --}}
@php
  $edit = !empty($qc);
  $pf = $prefill ?? [];
  $isRecycle = old('source', $pf['source'] ?? '') === 'recycle';
  $val = function ($k, $d = '') use ($edit, $qc, $pf) { return old($k, $edit ? ($qc->$k ?? $d) : ($pf[$k] ?? $d)); };
  $dt = old('date_time', $edit && $qc->date_time ? \Carbon\Carbon::parse($qc->date_time)->format('Y-m-d\TH:i') : now()->setTimezone('Asia/Dubai')->format('Y-m-d\TH:i'));
  $dOnly = fn ($k) => ($x = $val($k)) ? \Carbon\Carbon::parse($x)->format('Y-m-d') : '';
  $locSel = old('location_code', $edit ? $qc->location_code : ($defaultLocation ?? ''));
  $status = old('status', $edit ? $qc->status : 'Hold');
  $existing = $edit ? $qc->details->keyBy('qc_parameter_id') : collect();
  $oldParams = old('parameters', []);
@endphp
<form action="{{ $edit ? route('quality-control.update', $qc->id) : url('quality-control/store') }}" method="post" id="qcForm" autocomplete="off">
  @csrf
  @if($edit) @method('PUT') @endif
  <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
  @if($isRecycle)
    <input type="hidden" name="source" value="recycle">
    <input type="hidden" name="recycle_id" value="{{ $val('recycle_id') }}">
  @endif

  <div class="mz-card" style="margin-bottom:14px">
    <div class="sec-h"><i class="mdi mdi-clipboard-text"></i> Inspection details
      @if($edit)<span class="r qp info">{{ $qc->qc_number }}</span>@endif</div>
    <div class="sec grid">
      <div class="span2"><label class="fl req">QC type</label>
        <select name="qc_parameter_type_id" id="qcType" class="fc" required>
          <option value="">Select type</option>
          @foreach($types as $t)<option value="{{ $t->id }}" {{ (string) $val('qc_parameter_type_id') === (string) $t->id ? 'selected' : '' }}>{{ $t->name }}</option>@endforeach
        </select></div>
      <div><label class="fl req">Date &amp; time</label><input type="datetime-local" name="date_time" id="qcDt" class="fc" value="{{ $dt }}" min="2020-01-01T00:00" max="{{ now()->addDay()->format('Y-m-d') }}T23:59" required></div>
      <div><label class="fl {{ !empty($locations) ? 'req' : '' }}">Location</label>
        <select name="location_code" class="fc" {{ !empty($locations) ? 'required' : '' }}>
          <option value="">{{ !empty($locations) ? 'Select location' : 'No locations defined' }}</option>
          @foreach($locations ?? [] as $l)<option value="{{ $l }}" {{ (string) $locSel === (string) $l ? 'selected' : '' }}>Location {{ $l }}</option>@endforeach
        </select>
        <div class="hint">Decides the form number printed.</div></div>

      <div class="span2"><label class="fl req">Product</label>
        <select name="product_id" id="qcProduct" class="fc s2" required>
          <option value="">Select product</option>
          @foreach($products as $p)<option value="{{ $p->id }}" {{ (string) $val('product_id') === (string) $p->id ? 'selected' : '' }}>{{ $p->name }}</option>@endforeach
        </select></div>
      <div><label class="fl req">Unit</label>
        <select name="unit_id" id="qcUnit" class="fc" required data-selected="{{ $val('unit_id') }}"><option value="">Select product first</option></select></div>
      <div><label class="fl req">Quantity</label><input type="number" name="quantity" class="fc" step="any" min="0" required value="{{ $val('quantity') }}"></div>

      <div class="span2"><label class="fl {{ $isRecycle ? '' : 'req' }}">Supplier</label>
        <select name="supplier_id" class="fc s2" {{ $isRecycle ? '' : 'required' }}>
          <option value="">{{ $isRecycle ? 'Not applicable (recycled)' : 'Select supplier' }}</option>
          @foreach($suppliers as $s)<option value="{{ $s->id }}" {{ (string) $val('supplier_id') === (string) $s->id ? 'selected' : '' }}>{{ $s->name }}</option>@endforeach
        </select></div>
      <div><label class="fl {{ $isRecycle ? '' : 'req' }}">Country of origin</label>
        <select name="country_id" class="fc s2" {{ $isRecycle ? '' : 'required' }}>
          <option value="">{{ $isRecycle ? 'Not applicable' : 'Select country' }}</option>
          @foreach($countries as $c)<option value="{{ $c->id }}" {{ (string) $val('country_id') === (string) $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach
        </select></div>
      <div><label class="fl">Reference</label><input type="text" name="reference" class="fc" value="{{ $val('reference') }}" {{ $isRecycle ? 'readonly' : '' }} placeholder="PO / GRN / delivery note"></div>

      <div><label class="fl req">Batch / lot no.</label><input type="text" name="batch_lot_no" class="fc" required value="{{ $val('batch_lot_no') }}" {{ $isRecycle ? 'readonly' : '' }}></div>
      <div><label class="fl req">Production date</label><input type="date" name="production_date" id="qcProd" class="fc" required min="2000-01-01" max="{{ now()->addDay()->format('Y-m-d') }}" value="{{ $dOnly('production_date') }}"></div>
      <div><label class="fl req">Expiry date</label><input type="date" name="expiry_date" id="qcExp" class="fc" required min="2000-01-02" max="2099-12-31" value="{{ $dOnly('expiry_date') }}"></div>
      <div><label class="fl">Shelf life left</label><input type="text" id="qcShelf" class="fc" readonly tabindex="-1"></div>

      <div class="span4"><label class="fl">Narration</label><input type="text" name="remarks" class="fc" value="{{ $val('remarks') }}" maxlength="500"></div>
    </div>
  </div>

  <div class="mz-card" style="overflow:hidden">
    <div class="sec-h"><i class="mdi mdi-format-list-bulleted"></i> Checklist <small id="ckCount"></small>
      <div class="r" style="display:flex;gap:6px">
        <button type="button" class="mz-btn" id="ckAllPass"><i class="mdi mdi-check-all"></i> All pass</button>
      </div></div>
    <div id="ckEmpty" class="mz-empty" style="display:none;padding:22px">Select a QC type to load its checklist.</div>
    <div class="mz-scroll">
      <table class="ck" id="ckTbl">
        <thead><tr><th style="width:34px">#</th><th style="width:24%">Parameter</th><th>Specification / expectation</th><th style="width:18%">Observed</th><th style="width:140px">Result</th><th style="width:20%">Remarks</th></tr></thead>
        <tbody>
        @foreach($qcParameters as $i => $p)
          @php
            $ex = $existing[$p->id] ?? null; $op = $oldParams[$i] ?? null;
            $obs = $op['observed'] ?? ($ex->observed_value ?? '');
            $res = $op['result'] ?? ($ex->result ?? 'Pass');
            $rem = $op['remarks'] ?? ($ex->remarks ?? '');
          @endphp
          <tr class="pr {{ $res === 'Fail' ? 'failed' : '' }}" data-type="{{ $p->qc_parameter_type_id }}" style="display:none">
            <td class="sl" style="color:var(--muted)"></td>
            <td><b>{{ $p->parameter }}</b><input type="hidden" name="parameters[{{ $i }}][id]" value="{{ $p->id }}"></td>
            <td class="spec">{{ $p->spec_expectation }}</td>
            <td><input type="text" name="parameters[{{ $i }}][observed]" class="fc" value="{{ $obs }}"></td>
            <td><div class="pf">
              <input type="radio" id="p{{ $i }}p" name="parameters[{{ $i }}][result]" value="Pass" {{ $res !== 'Fail' ? 'checked' : '' }}><label class="p" for="p{{ $i }}p">Pass</label>
              <input type="radio" id="p{{ $i }}f" name="parameters[{{ $i }}][result]" value="Fail" {{ $res === 'Fail' ? 'checked' : '' }}><label class="f" for="p{{ $i }}f">Fail</label>
            </div></td>
            <td><input type="text" name="parameters[{{ $i }}][remarks]" class="fc" value="{{ $rem }}"></td>
          </tr>
        @endforeach
        </tbody>
      </table>
    </div>

    <div class="sec" style="border-top:1px solid var(--line);display:flex;align-items:center;gap:18px;flex-wrap:wrap">
      <div><label class="fl req">Decision</label>
        <div class="seg">
          <input type="radio" name="status" id="stA" value="Approved" {{ $status === 'Approved' ? 'checked' : '' }}><label class="ok" for="stA"><i class="mdi mdi-check-circle"></i> Approved</label>
          <input type="radio" name="status" id="stH" value="Hold" {{ $status === 'Hold' || !in_array($status, ['Approved', 'Rejected']) ? 'checked' : '' }}><label class="warn" for="stH"><i class="mdi mdi-pause-circle"></i> Hold</label>
          <input type="radio" name="status" id="stR" value="Rejected" {{ $status === 'Rejected' ? 'checked' : '' }}><label class="bad" for="stR"><i class="mdi mdi-close-circle"></i> Rejected</label>
        </div></div>
      <div class="hint" id="stHint" style="max-width:520px"></div>
    </div>

    <div class="savebar">
      <span class="sum" id="ckSum"></span>
      <a href="{{ $edit ? route('quality-control.show', $qc->id) : route('quality-control.index') }}" class="mz-btn" style="margin-left:auto">Cancel</a>
      <button type="submit" class="mz-btn primary" id="qcSave"><i class="mdi mdi-content-save"></i> {{ $edit ? 'Save changes' : 'Save QC record' }}</button>
    </div>
  </div>
</form>

@push('qc-scripts')
<script>
(function () {
  var $ = function (i) { return document.getElementById(i); };
  var type = $('qcType'), rows = Array.prototype.slice.call(document.querySelectorAll('#ckTbl tr.pr'));
  var UNITS = @json(route('get-product-units'));

  function visible() { return rows.filter(function (r) { return r.style.display !== 'none'; }); }
  function filter() {
    var t = type.value, n = 0;
    rows.forEach(function (r) {
      var on = !!t && String(r.dataset.type) === String(t);
      r.style.display = on ? '' : 'none';
      r.querySelectorAll('input').forEach(function (i) { i.disabled = !on; });
      if (on) r.querySelector('.sl').textContent = ++n;
    });
    $('ckEmpty').style.display = n ? 'none' : '';
    $('ckEmpty').textContent = t ? 'No checklist parameters are defined for this QC type.' : 'Select a QC type to load its checklist.';
    $('ckCount').textContent = n ? '· ' + n + ' parameter' + (n === 1 ? '' : 's') : '';
    summary();
  }
  function summary() {
    var v = visible(), f = v.filter(function (r) { var x = r.querySelector('input[value=Fail]'); return x && x.checked; }).length;
    v.forEach(function (r) { var x = r.querySelector('input[value=Fail]'); r.classList.toggle('failed', !!(x && x.checked)); });
    $('ckSum').innerHTML = v.length ? '<b>' + (v.length - f) + '</b> pass · <b style="color:' + (f ? '#b91c1c' : 'inherit') + '">' + f + '</b> fail of ' + v.length : '';
    var st = (document.querySelector('input[name=status]:checked') || {}).value;
    $('stHint').textContent = f && st === 'Approved' ? f + ' parameter(s) failed — check before approving.' : '';
    $('stHint').style.color = f && st === 'Approved' ? '#b91c1c' : '';
  }
  function shelf() {
    var p = $('qcProd').value, e = $('qcExp').value, o = $('qcShelf');
    if (!e) { o.value = ''; return; }
    var today = new Date(); today.setHours(0, 0, 0, 0);
    var days = Math.round((new Date(e) - today) / 864e5), txt = days < 0 ? 'Expired ' + (-days) + ' days ago' : days + ' days';
    if (p && p >= '2000-01-01') { var tot = Math.round((new Date(e) - new Date(p)) / 864e5); if (tot > 0 && days >= 0) txt += ' (' + Math.round(days / tot * 100) + '%)'; }
    o.value = txt; o.style.color = days < 0 ? '#b91c1c' : '';
  }
  function units() {
    var sel = $('qcUnit'), pid = $('qcProduct').value, keep = String(sel.dataset.selected || sel.value || '');
    sel.innerHTML = '<option value="">' + (pid ? 'Loading…' : 'Select product first') + '</option>';
    if (!pid) return;
    fetch(UNITS + '?product_id=' + encodeURIComponent(pid), { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
      .then(function (d) {
        var u = d.units || [];
        sel.innerHTML = '<option value="">' + (u.length ? 'Select unit' : 'No units for this product') + '</option>' + u.map(function (x) {
          return '<option value="' + x.id + '"' + (String(x.id) === keep || u.length === 1 ? ' selected' : '') + '>' + String(x.name).replace(/</g, '&lt;') + '</option>';
        }).join('');
        sel.dataset.selected = '';
      })
      .catch(function (e) { console.error(e); sel.innerHTML = '<option value="">Units could not be loaded</option>'; });
  }

  type.addEventListener('change', filter);
  document.getElementById('ckTbl').addEventListener('change', summary);
  document.querySelectorAll('input[name=status]').forEach(function (i) { i.addEventListener('change', summary); });
  $('ckAllPass').addEventListener('click', function () { visible().forEach(function (r) { r.querySelector('input[value=Pass]').checked = true; }); summary(); });
  ['qcProd', 'qcExp'].forEach(function (i) { $(i).addEventListener('change', shelf); });
  if (window.jQuery && jQuery.fn.select2) {
    jQuery('#qcForm .s2').select2({ width: '100%' });
    jQuery('#qcProduct').on('select2:select', units);
  }
  $('qcProduct').addEventListener('change', units);
  $('qcForm').addEventListener('submit', function (e) {
    if (!visible().length) { e.preventDefault(); alert('This QC type has no checklist parameters. Choose another type or define its parameters first.'); return; }
    var p = $('qcProd').value, x = $('qcExp').value, q = ($('qcDt').value || '').slice(0, 10);
    var bad = '';
    if (!q || q < '2020-01-01') bad = 'The QC date looks wrong - check the year.';
    else if (!p || p < '2000-01-01') bad = 'The production date looks wrong - check the year (e.g. 0026 instead of 2026).';
    else if (p > q) bad = 'The production date cannot be after the QC date.';
    else if (!x || x <= p) bad = 'The expiry date must be after the production date.';
    else if (x > '2099-12-31') bad = 'The expiry date looks wrong - check the year.';
    if (bad) { e.preventDefault(); alert(bad); return; }
    $('qcSave').disabled = true;
  });
  filter(); shelf(); units();
})();
</script>
@endpush
