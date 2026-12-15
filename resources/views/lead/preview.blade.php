@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php
    // (2026-12-15) rows carry 'action' (New / Update), 'fields' (what will be saved) and 'labels' (names as typed)
    $errorRows = collect($preview)->where('status', 'Error')->count();
    $contacts  = collect($preview)->sum(fn ($r) => count($r['contacts']));
    $newRows   = collect($preview)->where('action', 'New')->count();
    $updRows   = collect($preview)->where('action', 'Update')->count();
    $f = fn ($r, $k) => $r['fields'][$k] ?? null;
    $needLabel = $needLabel ?? 'Need';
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
        <div class="mz-kpi"><span>New leads</span><b>{{ $newRows }}</b><small>will be added</small></div>
        @if($updRows)<div class="mz-kpi"><span>Updates</span><b>{{ $updRows }}</b><small>rows with a Lead ID</small></div>@endif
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
                <thead><tr><th class="no">#</th><th></th><th>Company</th><th>{{ $needLabel }}</th><th>Stage / source</th><th>Assigned / owner</th><th class="n">Value</th><th>Contacts to add</th><th>Check</th></tr></thead>
                <tbody>
                  @foreach($preview as $i => $row)
                    <tr class="{{ $row['status'] === 'Error' ? 'pv-err' : '' }}">
                      <td class="no">{{ $i + 1 }}</td>
                      <td><span class="pill {{ $row['action'] === 'Update' ? 'draft' : 'ok' }}">{{ $row['action'] }}</span></td>
                      <td style="white-space:normal;min-width:180px"><b>{{ $row['name'] ?: '—' }}</b>
                        <div class="mz-note">{{ collect([$f($row, 'category'), $f($row, 'company_size'), $f($row, 'presence'), $f($row, 'type_of_service')])->filter()->implode(' · ') }}</div></td>
                      <td>{{ $f($row, 'need') ?: '—' }}</td>
                      <td>{{ $row['labels']['status'] ?? '—' }}<div class="mz-note">{{ $row['labels']['source'] ?? '' }}</div></td>
                      <td>{{ $row['labels']['assigned'] ?? '—' }}<div class="mz-note">{{ isset($row['labels']['owner']) ? 'owner ' . $row['labels']['owner'] : '' }}</div></td>
                      <td class="n">{{ $f($row, 'potential_value') !== null ? number_format((float) $f($row, 'potential_value'), 2) : '—' }}</td>
                      <td>
                        @forelse($row['contacts'] as $c)
                          <div class="pv-ct"><b>{{ $c['contact_name'] ?: '—' }}</b>@if(!empty($c['role'])) · {{ $c['role'] }}@endif<br>{{ collect([$c['phone'] ?? null, $c['email'] ?? null, $c['linkedin'] ?? null])->filter()->implode(' · ') ?: 'no details' }}</div>
                        @empty <span class="mz-note">none</span> @endforelse
                      </td>
                      <td style="white-space:normal">
                        @if($row['status'] !== 'OK')<ul class="pv-errs">@foreach($row['errors'] as $e)<li>{{ $e }}</li>@endforeach</ul>
                        @elseif($row['action'] === 'Update')
                          @if($row['changes'])<span class="pill ok">OK</span><div class="mz-note">changes: {{ implode(', ', $row['changes']) }}</div>
                          @elseif($row['contacts'])<span class="pill ok">OK</span><div class="mz-note">contacts only</div>
                          @else<span class="mz-note">no change</span>@endif
                        @else<span class="pill ok">OK</span>@endif
                      </td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
            <div class="pv-foot">
              <span class="mz-sub">{{ $hasErrors ? 'Fix the highlighted rows in the Excel file and upload it again.' : collect([$newRows ? $newRows . ' new lead(s)' : null, $updRows ? $updRows . ' update(s)' : null, $contacts ? $contacts . ' contact(s) to add' : null])->filter()->implode(' · ') . '. Empty cells leave a lead as it is.' }}</span>
              <span style="display:flex;gap:8px">
                <a href="{{ route('leads.index') }}" class="pv-btn">Cancel</a>
                @unless($hasErrors)<button type="submit" class="pv-btn pri" id="pvGo"><i class="mdi mdi-check"></i> Import {{ count($preview) }} row(s)</button>@endunless
              </span>
            </div>
          </div>
        </form>
      @else
        <div class="mz-card"><div class="mz-empty">The file has no lead rows. Use the import template or an export from the leads page.</div></div>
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
