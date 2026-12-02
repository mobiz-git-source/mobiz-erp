@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
<style>
  .imp { margin:0 0 14px; }
  .imp summary { cursor:pointer; list-style:none; display:inline-flex; align-items:center; gap:6px; font-weight:600; font-size:.84rem; color:var(--accent); }
  .imp summary::-webkit-details-marker { display:none; }
  .imp form { display:flex; flex-wrap:wrap; gap:10px; align-items:center; margin-top:10px; padding:12px 14px; border:1px dashed #c9cfe0; border-radius:12px; background:#fff; }
  .imp input[type=file] { font-size:.84rem; }
  .imp-btn { height:36px; padding:0 16px; border-radius:9px; border:1px solid var(--accent); background:var(--accent); color:#fff; font-weight:600; font-size:.84rem; cursor:pointer; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>New lead</h1><p>Company, contacts and the first activity. Leads from Meta forms and WhatsApp are created automatically.</p></div>
        <div class="mz-right">
          <a href="{{ route('leads.download-template') }}" class="mz-hb"><i class="mdi mdi-download"></i> Import template</a>
          @include('partials.back-link', ['url' => route('leads.index')])
        </div>
      </div>

      @if($errors->any())<div class="mz-alert err"><b>Please check:</b><ul style="margin:4px 0 0 18px">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
      @if(session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif

      <details class="imp">
        <summary><i class="mdi mdi-file-excel-outline"></i> Import several leads from Excel</summary>
        <form action="{{ route('leads.preview') }}" method="POST" enctype="multipart/form-data">
          @csrf
          <input type="file" name="file" accept=".xlsx,.xls,.csv" required>
          <button type="submit" class="imp-btn"><i class="mdi mdi-eye-outline"></i> Preview import</button>
          <span class="mz-sub">You'll see every row checked before anything is saved.</span>
        </form>
      </details>

      <form id="leadForm" method="POST" action="{{ route('leads.store') }}" autocomplete="off">
        @csrf
        <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
        @include('lead._form')
      </form>
    </div>
  </div>
</div>
@endsection
