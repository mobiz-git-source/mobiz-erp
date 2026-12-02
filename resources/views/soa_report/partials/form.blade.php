{{-- Statement of account: filter page, shared by customer / supplier / employee. Needs $soaMeta, $customers,
     $from_date, $to_date, $report_type, $select_by, $partyId, optional $group (customer groups). --}}
@php
  $m = $soaMeta; $label = $m['label']; $idInput = $m['id_input'];
  $sel = (string) old($idInput, $partyId ?? '');
  $by = old('select_by', $select_by ?? 'customer');
  $hasGroup = $m['has_group'] && isset($group);
@endphp
<style>
  .soa .fc { width:100%; height:42px; border:1px solid var(--line); border-radius:9px; padding:0 12px; font-size:.88rem; background:#fff; }
  .soa label.fl { display:block; font-size:.66rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--muted); margin-bottom:5px; }
  .soa .grid { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:16px; padding:18px; }
  .soa .span2 { grid-column:span 2; }
  .soa .seg { display:inline-flex; border:1px solid var(--line); border-radius:10px; overflow:hidden; height:42px; }
  .soa .seg input { display:none; }
  .soa .seg label { display:flex; align-items:center; padding:0 16px; font-weight:700; font-size:.82rem; cursor:pointer; color:var(--muted); margin:0; border-right:1px solid var(--line); }
  .soa .seg label:last-of-type { border-right:0; }
  .soa .seg input:checked + label { background:var(--accent); color:#fff; }
  .soa .hint { font-size:.74rem; color:var(--muted); margin-top:5px; }
  .soa .bar { display:flex; align-items:center; gap:10px; padding:14px 18px; border-top:1px solid var(--line); }
  .soa .quick { display:flex; gap:6px; flex-wrap:wrap; margin-top:6px; }
  .soa .quick button { height:26px; padding:0 10px; border:1px solid var(--line); border-radius:999px; background:#fff; font-size:.72rem; font-weight:700; color:#475569; cursor:pointer; }
  .soa .quick button:hover { border-color:var(--accent); color:var(--accent); }
  .soa .select2-container { width:100% !important; }
  .soa .select2-container .select2-selection--single { height:42px !important; border:1px solid var(--line) !important; border-radius:9px !important; display:flex; align-items:center; }
  .soa .select2-container .select2-selection--single .select2-selection__rendered { line-height:40px !important; padding-left:12px !important; font-size:.88rem; }
  .soa .select2-container .select2-selection--single .select2-selection__arrow { height:40px !important; }
  @media (max-width: 1100px) { .soa .grid { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz soa">
      <div class="mz-hero">
        <div><h1>Statement of account — {{ strtolower($label) }}s</h1><p>Opening balance, every transaction in the period with running balance, and the closing balance — print, PDF or Excel</p></div>
        <div class="mz-right">@include('partials.back-link', ['url' => url()->previous() !== url()->current() ? url()->previous() : url('/')])</div>
      </div>
      @if(session('message'))<div class="mz-alert ok">{{ session('message') }}</div>@endif
      @if($errors->any())<div class="mz-alert err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

      <form action="{{ route($m['routes']['show']) }}" method="POST" target="_blank" id="soaForm" class="mz-card" autocomplete="off">
        @csrf
        <div class="grid">
          @if($hasGroup)
            <div><label class="fl">Statement for</label>
              <div class="seg">
                <input type="radio" name="select_by" id="byP" value="customer" {{ $by !== 'group' ? 'checked' : '' }}><label for="byP">One {{ strtolower($label) }}</label>
                <input type="radio" name="select_by" id="byG" value="group" {{ $by === 'group' ? 'checked' : '' }}><label for="byG">A group</label>
              </div></div>
          @else
            <input type="hidden" name="select_by" value="customer">
          @endif
          <div class="span2" id="partyBox"><label class="fl">{{ $label }}</label>
            <select name="{{ $idInput }}" id="soaParty" class="fc">
              <option value="">Select {{ strtolower($label) }}</option>
              @foreach($customers as $c)<option value="{{ $c->id }}" {{ $sel === (string) $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach
            </select></div>
          @if($hasGroup)
            <div class="span2" id="groupBox" style="display:none"><label class="fl">Group</label>
              <select name="group_id" id="soaGroup" class="fc">
                <option value="">Select group</option>
                @foreach($group as $g)<option value="{{ $g->id }}" {{ (string) old('group_id') === (string) $g->id ? 'selected' : '' }}>{{ $g->name }}</option>@endforeach
              </select>
              <div class="hint">One statement per member, plus a summary of closing balances.</div></div>
          @endif
          <div><label class="fl">Report</label>
            <div class="seg">
              <input type="radio" name="report_type" id="rtO" value="outstanding" {{ old('report_type', $report_type ?? 'outstanding') !== 'all' ? 'checked' : '' }}><label for="rtO">Outstanding</label>
              <input type="radio" name="report_type" id="rtA" value="all" {{ old('report_type', $report_type ?? '') === 'all' ? 'checked' : '' }}><label for="rtA">All transactions</label>
            </div>
            <div class="hint" id="rtHint"></div></div>
          <div><label class="fl">From</label><input type="date" name="from_date" id="soaFrom" class="fc" value="{{ \Carbon\Carbon::parse(str_replace('/', '-', old('from_date', $from_date ?? '2020-01-01')))->toDateString() }}" required></div>
          <div><label class="fl">To</label><input type="date" name="to_date" id="soaTo" class="fc" value="{{ \Carbon\Carbon::parse(str_replace('/', '-', old('to_date', $to_date ?? now()->toDateString())))->toDateString() }}" required></div>
          <div class="span2"><label class="fl">Quick period</label>
            <div class="quick">
              <button type="button" data-q="month">This month</button><button type="button" data-q="lastmonth">Last month</button>
              <button type="button" data-q="quarter">This quarter</button><button type="button" data-q="year">This year</button>
              <button type="button" data-q="12m">Last 12 months</button><button type="button" data-q="all">From the beginning</button>
            </div></div>
        </div>
        <div class="bar">
          <span style="font-size:.8rem;color:var(--muted)">The statement opens in a new tab, ready to print, save as PDF or export to Excel.</span>
          <button type="submit" class="mz-btn primary" style="margin-left:auto"><i class="mdi mdi-file-document-outline"></i> Show statement</button>
        </div>
      </form>
    </div>
  </div>
</div>
@push('soa-scripts')
<script>
(function () {
  var $ = function (i) { return document.getElementById(i); };
  if (window.jQuery && jQuery.fn.select2) {
    jQuery('#soaParty').select2({ width: '100%', placeholder: 'Select {{ strtolower($label) }}', allowClear: true });
    // (2026-11-17) the group list is searchable too (type part of the name)
    if ($('soaGroup')) jQuery('#soaGroup').select2({ width: '100%', placeholder: 'Select group', allowClear: true });
  }
  function by() {
    var g = $('byG') && $('byG').checked;
    $('partyBox').style.display = g ? 'none' : '';
    if ($('groupBox')) $('groupBox').style.display = g ? '' : 'none';
  }
  document.querySelectorAll('input[name=select_by]').forEach(function (i) { i.addEventListener('change', by); }); by();
  function rt() { $('rtHint').textContent = $('rtA').checked ? 'Every posting in the period; the running balance moves with each one.' : 'Only items still open (not fully paid / settled).'; }
  document.querySelectorAll('input[name=report_type]').forEach(function (i) { i.addEventListener('change', rt); }); rt();
  var iso = function (d) { return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); };
  document.querySelectorAll('.quick button').forEach(function (b) {
    b.addEventListener('click', function () {
      var t = new Date(), f = new Date(t), e = new Date(t);
      switch (b.dataset.q) {
        case 'month': f = new Date(t.getFullYear(), t.getMonth(), 1); break;
        case 'lastmonth': f = new Date(t.getFullYear(), t.getMonth() - 1, 1); e = new Date(t.getFullYear(), t.getMonth(), 0); break;
        case 'quarter': f = new Date(t.getFullYear(), Math.floor(t.getMonth() / 3) * 3, 1); break;
        case 'year': f = new Date(t.getFullYear(), 0, 1); break;
        case '12m': f = new Date(t.getFullYear() - 1, t.getMonth(), t.getDate() + 1); break;
        case 'all': f = new Date(2020, 0, 1); break;
      }
      $('soaFrom').value = iso(f); $('soaTo').value = iso(e);
    });
  });
  $('soaForm').addEventListener('submit', function (e) {
    var g = $('byG') && $('byG').checked;
    if (!g && !$('soaParty').value) { e.preventDefault(); alert('Select a {{ strtolower($label) }}.'); return; }
    if (g && !$('soaGroup').value) { e.preventDefault(); alert('Select a group.'); return; }
    if (g) { $('soaParty').value = ''; } else if ($('soaGroup')) { $('soaGroup').value = ''; }
    if ($('soaFrom').value > $('soaTo').value) { e.preventDefault(); alert('From date must be on or before the To date.'); }
  });
})();
</script>
@endpush
