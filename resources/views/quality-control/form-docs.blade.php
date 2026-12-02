@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php
  $byForm = $rows->groupBy('form_key');
  $today = now()->toDateString();
  $focus = request('form');
  $groups = collect($forms)->groupBy(fn ($f) => $f['group'], true);
@endphp
<style>
  .fd-grid { display:grid; grid-template-columns:2fr 1fr 2fr 1.4fr .8fr 1.1fr; gap:12px; }
  .fd-grid .wide { grid-column:span 3; }
  .fd-grid label { display:block; font-size:.66rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--muted); margin-bottom:4px; }
  .fd-grid label.req::after { content:' *'; color:#dc2626; }
  .fd-grid .fc { width:100%; height:38px; border:1px solid var(--line); border-radius:8px; padding:0 10px; font-size:.84rem; background:#fff; }
  .fd-form { padding:16px 18px; }
  .fd-form .bar { display:flex; align-items:center; gap:10px; margin-top:14px; }
  .fd-form .mode { font-size:.8rem; font-weight:700; color:var(--accent); }
  .fd-grp { padding:10px 16px; background:#f8f9fc; border-bottom:1px solid var(--line); font-size:.68rem; font-weight:800; text-transform:uppercase; letter-spacing:.06em; color:var(--muted); }
  .fd-form-row td { background:#eef0ff !important; font-weight:800; color:var(--accent); }
  .fd-form-row.focus td { background:#e0e7ff !important; }
  .fd-tbl td, .fd-tbl th { white-space:nowrap; }
  .fd-pill { display:inline-block; padding:2px 9px; border-radius:999px; font-size:.68rem; font-weight:800; }
  .fd-pill.live { background:#ecfdf5; color:#047857; } .fd-pill.old { background:#f3f4f6; color:#6b7280; } .fd-pill.next { background:#eff6ff; color:#1d4ed8; }
  .fd-pill.miss { background:#fef2f2; color:#b91c1c; }
  .fd-tbl tr.old td { color:#9ca3af; }
  .fd-act { display:flex; gap:6px; justify-content:flex-end; }
  .fd-act button { border:1px solid var(--line); background:#fff; border-radius:7px; padding:3px 9px; font-size:.74rem; font-weight:700; cursor:pointer; }
  .fd-act button.del { color:#dc2626; }
  @media (max-width: 1100px) { .fd-grid { grid-template-columns:1fr 1fr; } .fd-grid .wide { grid-column:span 2; } }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>QC form documents</h1><p>Form number, revision and effective date of each printed QC form, per location. A revision is added as a new entry — records keep the revision that was in force on their date.</p></div>
        <div class="mz-right">@include('partials.back-link', ['url' => route('quality-control.index')])</div>
      </div>

      @if(session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
      @if($errors->any())<div class="mz-alert err">{{ $errors->first() }}</div>@endif
      @if($missingQc)<div class="mz-alert err">{{ $missingQc }} QC record(s) have no form revision yet and cannot be printed. Define the form for their QC type and location, then open and save each record (or run the setup SQL again).</div>@endif

      {{-- add a revision / correct an entry --}}
      <div class="mz-card fd-form" id="fdCard" style="margin-bottom:14px">
        <form method="POST" action="{{ route('qc.forms.save') }}" id="fdForm" autocomplete="off">
          @csrf
          <input type="hidden" name="id" id="fdId" value="{{ old('id') }}">
          <div class="fd-grid">
            <div><label class="req">Form</label>
              <select class="fc" name="form_key" id="fdKey" required>
                <option value="">Select form</option>
                @foreach($groups as $g => $list)
                  <optgroup label="{{ $g }}">@foreach($list as $k => $f)<option value="{{ $k }}" data-loc="{{ $f['per_location'] ? 1 : 0 }}" {{ old('form_key', $focus) === $k ? 'selected' : '' }}>{{ $f['name'] }}</option>@endforeach</optgroup>
                @endforeach
              </select></div>
            <div><label>Location</label>
              <select class="fc" name="location_code" id="fdLoc">
                <option value="">All locations</option>
                @foreach($locations as $l)<option value="{{ $l }}" {{ old('location_code') === $l ? 'selected' : '' }}>Location {{ $l }}</option>@endforeach
              </select></div>
            <div><label>Title on the form</label><input class="fc" name="form_title" id="fdTitle" maxlength="150" value="{{ old('form_title') }}" placeholder="e.g. Material Inspection"></div>
            <div><label class="req">Document number</label><input class="fc" name="doc_no" id="fdDoc" maxlength="60" required value="{{ old('doc_no') }}" placeholder="e.g. OS/FSMS/F15"></div>
            <div><label class="req">Revision</label><input class="fc" name="rev_no" id="fdRev" maxlength="20" required value="{{ old('rev_no') }}"></div>
            <div><label>Effective from</label><input class="fc" type="date" name="effective_date" id="fdEff" value="{{ old('effective_date') }}"></div>
            <div class="wide"><label>Remarks (reason for revision)</label><input class="fc" name="remarks" id="fdRem" maxlength="255" value="{{ old('remarks') }}"></div>
          </div>
          <div class="bar">
            <span class="mode" id="fdMode">{{ old('id') ? 'Correcting an existing entry' : 'New revision' }}</span>
            <span style="font-size:.76rem;color:var(--muted)" id="fdHint">Records dated on or after the effective date print with this revision; earlier records keep theirs.</span>
            <button type="button" class="mz-btn" id="fdReset" style="margin-left:auto">Clear</button>
            <button type="submit" class="mz-btn primary"><i class="mdi mdi-content-save"></i> <span id="fdSaveTxt">{{ old('id') ? 'Save correction' : 'Add revision' }}</span></button>
          </div>
        </form>
      </div>

      {{-- register --}}
      <div class="mz-card" style="overflow:hidden">
        <div class="mz-scroll">
          <table class="mz-tbl fd-tbl">
            <thead><tr><th>Location</th><th>Document no.</th><th>Rev.</th><th>Effective from</th><th>Title on form</th><th>Status</th><th style="text-align:right">QC records</th><th>Remarks</th><th>Last changed</th><th></th></tr></thead>
            <tbody>
            @foreach($groups as $g => $list)
              <tr><td colspan="10" class="fd-grp">{{ $g }}</td></tr>
              @foreach($list as $k => $f)
                @php $set = $byForm[$k] ?? collect(); @endphp
                <tr class="fd-form-row {{ $focus === $k ? 'focus' : '' }}" id="form-{{ \Illuminate\Support\Str::slug($k) }}">
                  <td colspan="9">{{ $f['name'] }} <span style="font-weight:600;color:var(--muted)">· {{ $f['per_location'] ? 'per location' : 'all locations' }}</span></td>
                  <td><div class="fd-act"><button type="button" data-new="{{ json_encode(['form_key' => $k]) }}"><i class="mdi mdi-plus"></i> Revision</button></div></td>
                </tr>
                @forelse($set as $r)
                  @php
                    $live = isset($current[$r->id]); $future = $r->effective_date && $r->effective_date > $today;
                    $st = $live ? ['live', 'In force'] : ($future ? ['next', 'From ' . sys_date($r->effective_date)] : ['old', 'Superseded']);
                    $n = (int) ($used[$r->id] ?? 0);
                  @endphp
                  <tr class="{{ $st[0] === 'old' ? 'old' : '' }}">
                    <td>{{ $r->location_code ? 'Location ' . $r->location_code : 'All locations' }}</td>
                    <td><b>{{ $r->doc_no }}</b></td>
                    <td>{{ $r->rev_no }}</td>
                    <td>{{ $r->effective_date ? sys_date($r->effective_date) : 'From the beginning' }}</td>
                    <td>{{ $r->form_title ?: '—' }}</td>
                    <td><span class="fd-pill {{ $st[0] }}">{{ $st[1] }}</span></td>
                    <td style="text-align:right">{{ $n ? number_format($n) : '—' }}</td>
                    <td style="white-space:normal;max-width:220px">{{ $r->remarks ?: '' }}</td>
                    <td style="color:var(--muted);font-size:.76rem">{{ $r->updated_by_name ?: '' }} {{ $r->updated_at ? sys_date(substr($r->updated_at, 0, 10)) : '' }}</td>
                    <td><div class="fd-act">
                      <button type="button" title="Issue the next revision of this form" data-new="{{ json_encode(['form_key' => $k, 'location_code' => $r->location_code, 'form_title' => $r->form_title, 'doc_no' => $r->doc_no]) }}">Revise</button>
                      <button type="button" title="Correct a typing mistake in this entry" data-edit="{{ json_encode(['id' => $r->id, 'form_key' => $k, 'location_code' => $r->location_code, 'form_title' => $r->form_title, 'doc_no' => $r->doc_no, 'rev_no' => $r->rev_no, 'effective_date' => $r->effective_date, 'remarks' => $r->remarks, 'used' => $n]) }}">Correct</button>
                      @if(!$n)
                        <form method="POST" action="{{ route('qc.forms.delete', $r->id) }}" onsubmit="return confirm('Remove revision {{ $r->rev_no }} of {{ $r->doc_no }}?')">@csrf<button type="submit" class="del" title="Remove (only while no record uses it)">Remove</button></form>
                      @endif
                    </div></td>
                  </tr>
                @empty
                  <tr><td colspan="10"><span class="fd-pill miss">Not defined</span> <span style="font-size:.78rem;color:var(--muted)">This form cannot be printed until its document number and revision are added.</span></td></tr>
                @endforelse
              @endforeach
            @endforeach
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
(function () {
  var f = document.getElementById('fdForm'), $ = function (id) { return document.getElementById(id); };
  var key = $('fdKey'), loc = $('fdLoc');
  function locState() {
    var o = key.options[key.selectedIndex], per = o && o.dataset.loc === '1';
    loc.disabled = !per; if (!per) loc.value = '';
  }
  function fill(d, edit) {
    $('fdId').value = edit ? d.id : '';
    key.value = d.form_key || ''; locState();
    loc.value = d.location_code || '';
    $('fdTitle').value = d.form_title || ''; $('fdDoc').value = d.doc_no || '';
    $('fdRev').value = edit ? (d.rev_no || '') : ''; $('fdEff').value = edit ? (d.effective_date || '') : '';
    $('fdRem').value = edit ? (d.remarks || '') : '';
    $('fdMode').textContent = edit ? 'Correcting an existing entry' : 'New revision';
    $('fdSaveTxt').textContent = edit ? 'Save correction' : 'Add revision';
    $('fdHint').textContent = edit
      ? (d.used ? 'Used by ' + d.used + ' QC record(s): a correction changes their prints too. For a real change of the form, use Revise instead.' : 'Not used by any record yet.')
      : 'Records dated on or after the effective date print with this revision; earlier records keep theirs.';
    $('fdCard').scrollIntoView({ behavior: 'smooth', block: 'start' });
    (edit ? $('fdDoc') : $('fdRev')).focus();
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-new],[data-edit]'); if (!b) return;
    if (b.dataset.edit) fill(JSON.parse(b.dataset.edit), true); else fill(JSON.parse(b.dataset.new), false);
  });
  $('fdReset').addEventListener('click', function () { fill({}, false); });
  key.addEventListener('change', locState);
  locState();
  f.addEventListener('submit', function () { loc.disabled = false; });
  var focus = document.querySelector('.fd-form-row.focus'); if (focus) focus.scrollIntoView({ block: 'center' });
})();
</script>
@endsection
