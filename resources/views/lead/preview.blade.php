@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php
    $errorRows = collect($preview)->where('status', 'Error')->count();
    $contacts  = collect($preview)->sum(fn ($r) => count($r['contacts']));
    $ip        = collect($preview)->contains(fn ($r) => !empty($r['brands']) || !empty($r['class']) || !empty($r['country']));
@endphp
<style>
  .pv-err { background:var(--bad-soft) !important; }
  .pv-err td:first-child { box-shadow:inset 3px 0 0 var(--bad); }
  .pv-errs { margin:0; padding-left:16px; color:var(--bad); font-size:.78rem; white-space:normal; }
  .pv-ct { font-size:.78rem; line-height:1.35; white-space:normal; }
  .pv-ct + .pv-ct { margin-top:6px; padding-top:6px; border-top:1px dashed var(--line); }
  .mz-kpi.bad b { color:var(--bad); }
  .pv-foot { display:flex; flex-wrap:wrap; gap:10px; align-items:center; justify-content:space-between; padding:12px 16px; border-top:1px solid var(--line); }
  .pv-btn { height:38px; padding:0 18px; border-radius:9px; font-weight:600; font-size:.86rem; display:inline-flex; align-items:center; gap:6px; cursor:pointer; border:1px solid #e3e7ef; background:#fff; color:#334155 !important; text-decoration:none; }
  .pv-btn.pri { border-color:var(--accent); background:var(--accent); color:#fff !important; }
  .pv-btn:disabled { opacity:.6; cursor:wait; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Import preview</h1><p>Nothing is saved until you confirm. Rows with errors block the whole import — fix them in the file and upload again.</p></div>
        <div class="mz-right">@include('partials.back-link', ['url' => route('leads.index')])</div>
      </div>

      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif

      <div class="mz-kpis">
        <div class="mz-kpi"><span>Leads in file</span><b>{{ count($preview) }}</b><small>one per company</small></div>
        <div class="mz-kpi"><span>Contacts</span><b>{{ $contacts }}</b><small>across all leads</small></div>
        @if($errorRows)<div class="mz-kpi bad"><span>Rows with errors</span><b>{{ $errorRows }}</b><small>must be fixed first</small></div>@endif
      </div>

      @if(count($preview))
        <form action="{{ route('leads.importConfirm') }}" method="POST" id="pvForm">
          @csrf
          {{-- the rows to import are kept on the server from the upload; nothing is posted back --}}
          <div class="mz-card" style="overflow:hidden">
            <div class="mz-scroll" style="max-height:620px">
              <table class="mz-tbl">
                <thead><tr><th class="no">#</th><th>Company</th>@if($ip)<th>Brands</th><th>Class</th><th>Country</th>@endif<th>Service</th><th>Lead type</th><th class="n">Value</th><th>Source</th><th>Stage</th><th>Owner</th><th>Assigned</th><th>Contacts</th><th>Check</th></tr></thead>
                <tbody>
                  @foreach($preview as $i => $row)
                    <tr class="{{ $row['status'] === 'Error' ? 'pv-err' : '' }}">
                      <td class="no">{{ $i + 1 }}</td>
                      <td><b>{{ $row['name'] }}</b></td>
                      @if($ip)<td>{{ $row['brands'] ?: '—' }}</td><td>{{ $row['class'] ?: '—' }}</td><td>{{ $row['country'] ?: '—' }}</td>@endif
                      <td>{{ $row['type_of_service'] ?: '—' }}</td>
                      <td>{{ $row['lead_type'] ?: '—' }}</td>
                      <td class="n">{{ $row['potential_value'] !== null ? number_format((float) $row['potential_value'], 2) : '—' }}</td>
                      <td>{{ $row['source_name'] ?: '—' }}</td>
                      <td>{{ $row['status_name'] ?: '—' }}</td>
                      <td>{{ $row['lead_owner_name'] ?: '—' }}</td>
                      <td>{{ $row['assigned_to_name'] ?: '—' }}</td>
                      <td>
                        @forelse($row['contacts'] as $c)
                          <div class="pv-ct"><b>{{ $c['contact_name'] ?: '—' }}</b>@if($c['role']) · {{ $c['role'] }}@endif<br>{{ collect([$c['email'], $c['phone']])->filter()->implode(' · ') ?: 'no details' }}</div>
                        @empty <span class="mz-note">none</span> @endforelse
                      </td>
                      <td>
                        @if($row['status'] === 'OK')<span class="pill ok">OK</span>
                        @else<ul class="pv-errs">@foreach($row['errors'] as $e)<li>{{ $e }}</li>@endforeach</ul>@endif
                      </td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
            <div class="pv-foot">
              <span class="mz-sub">{{ $hasErrors ? 'Fix the highlighted rows in the Excel file and upload it again.' : count($preview) . ' lead(s) with ' . $contacts . ' contact(s) will be created.' }}</span>
              <span style="display:flex;gap:8px">
                <a href="{{ route('leads.index') }}" class="pv-btn">Cancel</a>
                @unless($hasErrors)<button type="submit" class="pv-btn pri" id="pvGo"><i class="mdi mdi-check"></i> Import {{ count($preview) }} lead(s)</button>@endunless
              </span>
            </div>
          </div>
        </form>
      @else
        <div class="mz-card"><div class="mz-empty">The file has no lead rows. Use the import template — the company name goes in column A.</div></div>
      @endif
    </div>
  </div>
</div>
@endsection
@section('script')
<script>
  (function () { var f = document.getElementById('pvForm'); if (f) f.addEventListener('submit', function () { var b = document.getElementById('pvGo'); if (b) { b.disabled = true; b.textContent = 'Importing…'; } }); })();
</script>
@endsection
