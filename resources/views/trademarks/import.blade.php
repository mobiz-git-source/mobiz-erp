@extends('layouts.layout')
@section('content')
{{-- (2026-12-05) import trademarks from Excel / CSV: upload, check, import (TrademarkImportController) --}}
@include('partials.mz-style')
@php
    $rows = collect($rows ?? []);
    $good = $rows->filter(fn ($r) => !$r['errors'])->count(); $bad = $rows->count() - $good;
@endphp
<style>
  .ti-steps { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:10px; margin-bottom:12px; }
  @media (max-width: 760px) { .ti-steps { grid-template-columns:minmax(0, 1fr); } }
  .ti-step { background:#fff; border:1px solid var(--line); border-radius:14px; padding:14px 16px; }
  .ti-step b { display:flex; align-items:center; gap:8px; font-size:.88rem; } .ti-step b i { width:26px; height:26px; border-radius:8px; display:grid; place-items:center; background:#eef0ff; color:#4338ca; font-style:normal; font-size:.76rem; }
  .ti-step p { margin:6px 0 10px; font-size:.78rem; color:var(--muted); }
  .ti-step input[type=file] { width:100%; font-size:.8rem; margin-bottom:8px; }
  .ti-tbl td.e { color:#c2362f; font-size:.74rem; } .ti-tbl tr.bad td { background:#fff8f8; } .ti-tbl td.n { white-space:nowrap; }
  .ti-ok { color:#12805c; font-weight:700; } .ti-auto { font-size:.66rem; color:#4338ca; font-weight:700; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Import trademarks</h1><p>Bring in a client's existing marks from Excel or CSV; every row is checked before anything is saved</p></div>
        <div class="mz-right"><a class="mz-hb" href="{{ route('trademarks.index') }}"><i class="mdi mdi-arrow-left"></i> Trademarks</a></div>
      </div>
      @foreach(['success' => 'ok', 'error' => 'err'] as $k => $c)@if(session($k))<div class="mz-alert {{ $c }}">{{ session($k) }}</div>@endif @endforeach
      @if($errors->any())<div class="mz-alert err">{{ $errors->first() }}</div>@endif

      <div class="ti-steps">
        <div class="ti-step"><b><i>1</i> Download the template</b><p>One row per mark: client, mark, class, country, status, application and registration numbers and dates. The Help sheet explains each column.</p><a class="mz-btn" href="{{ route('trademarks.import.template') }}"><i class="mdi mdi-download"></i> Template (Excel)</a></div>
        <div class="ti-step"><b><i>2</i> Upload and check</b><p>Excel or CSV. The clients must already be in the system. Nothing is saved yet.</p>
          <form method="POST" action="{{ route('trademarks.import.preview') }}" enctype="multipart/form-data">@csrf<input type="file" name="file" accept=".xlsx,.xls,.csv" required><button class="mz-btn pri" type="submit"><i class="mdi mdi-file-search-outline"></i> Check the file</button></form></div>
        <div class="ti-step"><b><i>3</i> Import</b><p>@if($rows->count())<span class="ti-ok">{{ $good }} ready</span>@if($bad) · <span style="color:#c2362f;font-weight:700">{{ $bad }} with problems (left out)</span>@endif @else Upload a file to see what will be imported.@endif</p>
          @if($good)<form method="POST" action="{{ route('trademarks.import.confirm') }}" style="display:inline">@csrf<button class="mz-btn pri" type="submit" style="background:#10b981;border-color:#10b981"><i class="mdi mdi-database-import-outline"></i> Import {{ $good }} mark{{ $good === 1 ? '' : 's' }}</button></form>@endif
          @if($rows->count())<form method="POST" action="{{ route('trademarks.import.clear') }}" style="display:inline">@csrf<button class="mz-btn" type="submit">Start over</button></form>@endif</div>
      </div>

      @if($rows->count())
        <div class="mz-card"><div class="mz-card-h"><h3>{{ $file }}</h3><span style="font-size:.74rem;color:var(--muted)">{{ $rows->count() }} rows</span></div>
          <div class="mz-scroll" style="max-height:calc(100vh - 360px)"><table class="mz-tbl ti-tbl"><thead><tr><th>Row</th><th>Client</th><th>Trademark</th><th>Class</th><th>Country</th><th>Status</th><th>Application</th><th>Registration</th><th>Renewal</th><th>Check</th></tr></thead><tbody>
            @foreach($rows as $r)
              <tr class="{{ $r['errors'] ? 'bad' : '' }}"><td class="n">{{ $r['line'] }}</td><td>{{ $r['client'] }}</td><td><b>{{ $r['trademark'] }}</b>@if($r['mark_type'])<br><small style="color:var(--muted)">{{ $r['mark_type'] }}</small>@endif</td>
                <td>{{ $r['class'] }}</td><td>{{ $r['country'] }}</td><td>{{ $r['status'] }}</td>
                <td class="n">{{ $r['application_no'] ?: '–' }}@if($r['application_date'])<br><small>{{ \Carbon\Carbon::parse($r['application_date'])->format('d M Y') }}</small>@endif</td>
                <td class="n">{{ $r['registration_no'] ?: '–' }}@if($r['registration_date'])<br><small>{{ \Carbon\Carbon::parse($r['registration_date'])->format('d M Y') }}</small>@endif</td>
                <td class="n">{{ $r['renewal_date'] ? \Carbon\Carbon::parse($r['renewal_date'])->format('d M Y') : '–' }}@if($r['auto_renewal'])<br><span class="ti-auto">filled in</span>@endif</td>
                <td class="{{ $r['errors'] ? 'e' : '' }}">@if($r['errors']){{ implode('; ', $r['errors']) }}@else<span class="ti-ok">✓ ready</span>@endif</td></tr>
            @endforeach
          </tbody></table></div>
        </div>
      @endif
    </div>
  </div>
</div>
@endsection
