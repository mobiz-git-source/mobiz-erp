@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php $editing = (bool) $allocation; @endphp
<style>
  .la-h { display:grid; grid-template-columns:repeat(auto-fit, minmax(170px, 1fr)); gap:10px; padding:14px; }
  .la-h label, .la-bar label { display:block; font-size:.64rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); margin-bottom:3px; }
  .la-h .fc, .la-bar .fc { width:100%; height:36px; border:1px solid #e3e7ef; border-radius:9px; padding:0 10px; font-size:.84rem; background:#fff; }
  .la-h textarea.fc { height:36px; padding:7px 10px; }
  .la-bar { display:flex; flex-wrap:wrap; gap:8px; align-items:center; padding:10px 14px; border-bottom:1px solid var(--line); }
  .la-bar .fc { width:240px; }
  .la-bar .cnt { margin-left:auto; font-size:.8rem; color:var(--muted); }
  .la-bar .cnt b { color:var(--ink); }
  .la-tbl td { vertical-align:middle; }
  .la-tbl tr.on td { background:#f2fbf5; }
  .la-tbl input.sm { height:30px; border:1px solid #e3e7ef; border-radius:7px; padding:0 8px; font-size:.8rem; width:100%; }
  .la-tbl input.sm:disabled { background:#f6f7fb; }
  .la-tbl .chk { width:18px; height:18px; cursor:pointer; vertical-align:middle; }
  .la-also { display:inline-block; margin-left:6px; font-size:.68rem; padding:1px 7px; border-radius:999px; background:#eef0ff; color:var(--accent); }
  .la-note { padding:10px 14px; font-size:.82rem; }
  .la-foot { display:flex; gap:10px; align-items:center; padding:12px 0; }
  .la-select2 .select2-container .select2-selection--single { height:36px; border-radius:9px; border-color:#e3e7ef; }
  .la-tbl tfoot td { position:sticky; bottom:0; background:#eef0ff; font-weight:800; border-top:2px solid #d9dcf7; }
  .la-tbl tfoot .qt { font-size:.95rem; font-variant-numeric:tabular-nums; }
  .la-tbl tfoot .gap { font-size:.72rem; font-weight:700; margin-left:6px; }
  .la-tbl tfoot .gap.ok { color:#047857; } .la-tbl tfoot .gap.bad { color:#b42318; }
  .la-bar .cnt .sep { color:#cbd5e1; margin:0 6px; }
  .la-tbl input[type=number]::-webkit-outer-spin-button, .la-tbl input[type=number]::-webkit-inner-spin-button { -webkit-appearance:none; margin:0; }
  .la-tbl input[type=number] { -moz-appearance:textfield; }
  #laEmployees .mz-scroll { max-height:65vh; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div>
          <h1>{{ $editing ? 'Edit labour allocation' : 'New labour allocation' }}</h1>
          <p>Mark who worked in the work center for this date and shift. Someone who worked in two work centers the same day can be marked in both: his day is split between them.</p>
        </div>
        <div class="mz-right">@include('partials.back-link', ['url' => route('work-center-labor-allocations.index')])</div>
      </div>

      @if(session('error'))<div class="mz-alert err" style="margin-bottom:10px">{{ session('error') }}</div>@endif
      @if($errors->any())<div class="mz-alert err" style="margin-bottom:10px">{{ $errors->first() }}</div>@endif

      <form action="{{ $editing ? route('work-center-labor-allocations.update', $allocation->id) : route('work-center-labor-allocations.store') }}" method="POST" id="laForm">
        @csrf
        @if($editing) @method('PUT') @endif
        <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
        <input type="hidden" name="existing_allocation_id" id="laExisting" value="">

        <div class="mz-card la-h la-select2" style="margin-bottom:10px">
          <div><label>Date</label><input type="date" class="fc la-key" id="la_date" name="date" value="{{ old('date', $pre['date']) }}" required></div>
          <div><label>Shift</label><select class="fc la-key" id="la_shift" name="shift_id" required><option value="">Select shift</option>@foreach($shifts as $s)<option value="{{ $s->id }}" {{ (string) old('shift_id', $pre['shift_id']) === (string) $s->id ? 'selected' : '' }}>{{ $s->name }}</option>@endforeach</select></div>
          <div><label>Work center</label><select class="fc la-key" id="la_wc" name="work_center_id" required><option value="">Select work center</option>@foreach($workCenters as $w)<option value="{{ $w->id }}" {{ (string) old('work_center_id', $pre['work_center_id']) === (string) $w->id ? 'selected' : '' }}>{{ $w->name }}</option>@endforeach</select></div>
          <div><label>Supervisor</label><select class="fc la-s2" name="supervisor_id"><option value="">—</option>@foreach($staff as $p)<option value="{{ $p->id }}" {{ (string) old('supervisor_id', $pre['supervisor_id']) === (string) $p->id ? 'selected' : '' }}>{{ $p->name }}</option>@endforeach</select></div>
          <div><label>Production manager</label><select class="fc la-s2" name="production_manager_id"><option value="">—</option>@foreach($staff as $p)<option value="{{ $p->id }}" {{ (string) old('production_manager_id', $pre['production_manager_id']) === (string) $p->id ? 'selected' : '' }}>{{ $p->name }}</option>@endforeach</select></div>
          <div><label>Remarks</label><input type="text" class="fc" name="remarks" value="{{ old('remarks', $pre['remarks']) }}" maxlength="500"></div>
        </div>

        <div id="laSource"></div>

        <div class="mz-card" style="overflow:hidden;margin-bottom:10px">
          <div class="la-bar">
            <b style="font-size:.9rem">Employees</b>
            <input type="text" class="fc" id="laSearch" placeholder="Search name…">
            <button type="button" class="mz-btn" onclick="laAll(true)">All present</button>
            <button type="button" class="mz-btn" onclick="laAll(false)">None</button>
            <span class="cnt"><b id="laPresent">0</b> present of <span id="laTotal">0</span><span id="laQtyHead" style="display:none"><span class="sep">|</span>Qty <b id="laQtyHeadV">0</b> KG</span></span>
          </div>
          <div id="laEmployees"><div class="la-note mz-sub">Select date, shift and work center to load the employees.</div></div>
        </div>

        <div class="mz-card" style="overflow:hidden;margin-bottom:10px">
          <div class="la-bar"><b style="font-size:.9rem">Machines</b><span class="cnt"><b id="laMh">0</b> machine hours</span></div>
          <div id="laMachines"><div class="la-note mz-sub">Select shift and work center to load the machines.</div></div>
        </div>

        <div class="la-foot">
          <button type="submit" class="mz-btn pri" id="laSave" disabled style="height:38px;padding:0 20px"><i class="mdi mdi-content-save"></i> {{ $editing ? 'Save changes' : 'Save allocation' }}</button>
          <a href="{{ route('work-center-labor-allocations.index') }}" class="mz-btn" style="height:38px">Cancel</a>
          <span class="mz-sub" id="laStatus"></span>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
(function () {
  var editId = @json($editing ? $allocation->id : null);
  var oldEmp = @json(old('employees', []));
  var empUrl = @json(route('work-center-labor.getEmployees')), macUrl = @json(route('work-center-labor.getMachines'));
  function esc(t) { var d = document.createElement('div'); d.textContent = t == null ? '' : String(t); return d.innerHTML; }
  function keys() { return { date: $('#la_date').val(), shift_id: $('#la_shift').val(), work_center_id: $('#la_wc').val(), allocation_id: editId || '' }; }
  function ready() { var k = keys(); return k.date && k.shift_id && k.work_center_id; }

  function count() {
    var on = $('.la-chk:checked').length;
    $('#laPresent').text(on); $('#laTotal').text($('.la-chk').length);
    var mh = 0; $('.la-mh').each(function () { mh += parseFloat(this.value) || 0; }); $('#laMh').text(mh.toFixed(1));
    // (2026-11-12) qty total of the ticked employees vs the shift's output
    if (qtyReq) {
      var qt = 0, filled = 0;
      $('.la-chk:checked').each(function () { var v = parseFloat($(this).closest('tr').find('.la-qty').val()); if (v > 0) { qt += v; filled++; } });
      var f = function (n) { return n.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
      $('#laQtyTot').text(f(qt)); $('#laQtyHead').show(); $('#laQtyHeadV').text(f(qt));
      $('#laQtyFill').text(filled + ' of ' + on + ' entered');
      if (outputKg != null) {
        var gap = Math.round((outputKg - qt) * 100) / 100;
        $('#laQtyGap').attr('class', 'gap ' + (Math.abs(gap) < 0.01 ? 'ok' : 'bad'))
          .text(Math.abs(gap) < 0.01 ? '= output ' + f(outputKg) + ' KG' : (gap > 0 ? f(gap) + ' KG below' : f(-gap) + ' KG above') + ' output ' + f(outputKg) + ' KG');
      } else { $('#laQtyGap').text(''); }
    } else { $('#laQtyHead').hide(); }
    $('#laPresentFoot').text(on + ' present');
    $('#laSave').prop('disabled', !ready());
    $('#laStatus').text(ready() ? '' : 'Select date, shift and work center.');
  }
  var qtyReq = false, outputKg = null;
  function row(e, i, on, det, also) {
    var q = det && det.total_qty_kg != null ? det.total_qty_kg : '', r = det && det.remarks ? det.remarks : '';
    var alsoHtml = (also || []).map(function (a) { return '<span class="la-also" title="Also present there today: the day is split">also ' + esc(a) + '</span>'; }).join('');
    return '<tr class="' + (on ? 'on' : '') + '" data-name="' + esc(String(e.name).toLowerCase()) + '">'
      + '<td style="width:40px;text-align:center"><input type="checkbox" class="chk la-chk" name="employees[' + i + '][is_present]" value="1" ' + (on ? 'checked' : '') + '></td>'
      + '<td><b>' + esc(e.name) + '</b>' + alsoHtml + '<input type="hidden" name="employees[' + i + '][employee_id]" value="' + e.id + '"></td>'
      + (qtyReq ? '<td style="width:140px"><input type="number" step="0.01" min="0.01" class="sm la-in la-qty" name="employees[' + i + '][total_qty_kg]" value="' + esc(q) + '" placeholder="Qty KG" ' + (on ? 'required' : 'disabled') + '></td>' : '')
      + '<td style="width:30%"><input type="text" maxlength="255" class="sm la-in" name="employees[' + i + '][remarks]" value="' + esc(r) + '" placeholder="Remarks" ' + (on ? '' : 'disabled') + '></td></tr>';
  }
  function loadEmployees() {
    $('#laSource').empty(); $('#laExisting').val('');
    if (!ready()) { $('#laEmployees').html('<div class="la-note mz-sub">Select date, shift and work center to load the employees.</div>'); count(); return; }
    $('#laEmployees').html('<div class="la-note mz-sub">Loading…</div>');
    $.getJSON(empUrl, keys()).done(function (res) {
      var oldOn = {};
      (Array.isArray(oldEmp) ? oldEmp : Object.values(oldEmp)).forEach(function (o) { if (o && o.is_present) oldOn[o.employee_id] = o; });
      var useOld = Object.keys(oldOn).length > 0;
      if (res.source === 'existing' && !editId) {
        $('#laExisting').val(res.existing_allocation_id);
        $('#laSource').html('<div class="mz-alert info" style="margin-bottom:10px">This date, shift and work center already has an allocation — saving updates it. <a href="' + esc(res.existing_url) + '">Open it</a></div>');
      } else if (res.source === 'yesterday') {
        $('#laSource').html('<div class="mz-alert info" style="margin-bottom:10px">Pre-filled from yesterday\'s allocation — check who is present today before saving.</div>');
      }
      qtyReq = !!res.qty_required; outputKg = res.output_kg == null ? null : Number(res.output_kg);
      if (!res.employees.length) { $('#laEmployees').html('<div class="la-note">No production employees found.</div>'); count(); return; }
      var html = '<div class="mz-scroll"><table class="mz-tbl la-tbl"><thead><tr><th style="text-align:center">Present</th><th>Employee</th>' + (qtyReq ? '<th>Qty (KG) *</th>' : '') + '<th>Remarks</th></tr></thead><tbody>';
      res.employees.forEach(function (e, i) {
        var on = useOld ? !!oldOn[e.id] : res.allocated.indexOf(Number(e.id)) !== -1;
        html += row(e, i, on, useOld ? oldOn[e.id] : (res.details || {})[e.id], (res.elsewhere || {})[e.id]);
      });
      html += '</tbody><tfoot><tr><td></td><td>Total <span class="mz-sub" id="laPresentFoot" style="font-weight:600"></span></td>'
        + (qtyReq ? '<td style="text-align:right;padding-right:14px"><span class="qt" id="laQtyTot">0.00</span> KG<div class="mz-sub" id="laQtyFill" style="font-weight:600"></div></td><td><span id="laQtyGap" class="gap"></span></td>' : '<td></td>')
        + '</tr></tfoot>';
      $('#laEmployees').html(html + '</table></div>');
      oldEmp = []; // old input only for the first load after a failed save
      $('#laSearch').trigger('input'); count();
    }).fail(function () { $('#laEmployees').html('<div class="la-note" style="color:#b42318">Could not load the employees. Try again.</div>'); });
  }
  function loadMachines() {
    var k = keys();
    if (!k.shift_id || !k.work_center_id) { $('#laMachines').html('<div class="la-note mz-sub">Select shift and work center to load the machines.</div>'); count(); return; }
    $.getJSON(macUrl, k).done(function (res) {
      var ms = res.machines || [], al = {};
      (res.allocatedMachines || []).forEach(function (a) { al[a.machine_id] = a; });
      if (!ms.length) { $('#laMachines').html('<div class="la-note mz-sub">No machines for this work center.</div>'); count(); return; }
      var html = '<div class="mz-scroll"><table class="mz-tbl la-tbl"><thead><tr><th>Machine</th><th>Area</th><th>Hours</th><th>Notes</th></tr></thead><tbody>';
      ms.forEach(function (m, i) {
        var a = al[m.id] || {};
        html += '<tr><td><b>' + esc(m.name) + '</b><input type="hidden" name="machines[' + i + '][machine_id]" value="' + m.id + '"></td><td>' + esc(m.production_area_name)
          + '</td><td style="width:120px"><input type="number" step="0.5" min="0" max="24" class="sm la-mh" name="machines[' + i + '][hours]" value="' + esc(a.hours || '') + '" placeholder="0"></td>'
          + '<td><input type="text" maxlength="255" class="sm" name="machines[' + i + '][notes]" value="' + esc(a.notes || '') + '"></td></tr>';
      });
      $('#laMachines').html(html + '</tbody></table></div>'); count();
    });
  }
  window.laAll = function (on) { $('.la-chk:visible').prop('checked', on).trigger('change'); };

  $(document).on('change', '.la-chk', function () {
    var tr = $(this).closest('tr'); tr.toggleClass('on', this.checked);
    tr.find('.la-in').prop('disabled', !this.checked);
    tr.find('.la-qty').prop('required', this.checked); count();
  });
  $(document).on('input', '.la-mh, .la-qty', count);
  $('#laSearch').on('input', function () {
    var q = this.value.toLowerCase();
    $('.la-tbl tbody tr[data-name]').each(function () { $(this).toggle(this.getAttribute('data-name').indexOf(q) !== -1); });
  });
  $('.la-key').on('change', function () { loadEmployees(); loadMachines(); });
  $('#laForm').on('submit', function (e) {
    if (!$('.la-chk:checked').length && !$('.la-mh').filter(function () { return parseFloat(this.value) > 0; }).length) {
      e.preventDefault(); alert('Mark at least one employee present (or enter machine hours).'); return false;
    }
    $('#laSave').prop('disabled', true).text('Saving…');
  });
  if ($.fn.select2) { $('.la-s2').select2({ width: '100%' }); }
  loadEmployees(); loadMachines();
})();
</script>
@endsection
