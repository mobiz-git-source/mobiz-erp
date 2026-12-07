@extends('admin::layouts.layout')
@section('content')
{{-- (2026-12-07) Mobiz's own countries and their emirates / provinces (used for the companies' address on the
     Companies page). Each company keeps its own lists in the ERP (Countries & emirates). --}}
<style>
  .gxa-hero { display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; background:linear-gradient(120deg,#3730a3,#6366f1); color:#fff; border-radius:16px; padding:18px 22px; margin-bottom:14px; }
  .gxa-hero h1 { margin:0; font-size:1.35rem; font-weight:800; color:#fff; } .gxa-hero p { margin:2px 0 0; opacity:.85; font-size:.85rem; }
  .gxa-card { background:#fff; border:1px solid #e6e8f0; border-radius:14px; overflow:hidden; }
  .gxa-msg { padding:10px 14px; border-radius:10px; margin-bottom:10px; font-size:.86rem; } .gxa-msg.ok { background:#ecfdf5; color:#065f46; } .gxa-msg.err { background:#fef2f2; color:#991b1b; }
</style>
<div class="main-panel">
  <div class="content-wrapper">
    <div class="gxa-hero"><div><h1>Countries &amp; emirates</h1><p>Mobiz's list for the companies' address. Companies keep their own countries and emirates in the ERP.</p></div></div>
    @if ($m = session('success'))<div class="gxa-msg ok">{{ $m }}</div>@endif
    @if ($m = session('error'))<div class="gxa-msg err">{{ $m }}</div>@endif
    @if ($errors->any())<div class="gxa-msg err">{{ $errors->first() }}</div>@endif
    <div class="gxa-card">
      @include('partials.geo-countries', [
        'erp' => false,
        'r' => [
          'add' => fn ($id) => route('admin.country.provinces.add', $id),
          'rename' => fn ($id) => route('admin.province.rename', $id),
          'delete' => fn ($id) => route('admin.province.delete', $id),
          'newCountry' => route('admin.country.create'),
          'editCountry' => fn ($id) => route('admin.country.edit', $id),
          'deleteCountry' => fn ($id) => route('admin.country.destroy', $id),
        ],
      ])
    </div>
  </div>
</div>
@endsection
