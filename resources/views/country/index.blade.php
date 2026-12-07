@extends('layouts.layout')
@section('content')
{{-- (2026-12-07) Countries and their emirates / provinces (GeoController; partials.geo-countries). The Province page is
     gone: an emirate / province is added, renamed, switched off or deleted under its country here. --}}
@include('partials.mz-style')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Countries &amp; emirates</h1><p>Your company's countries and the emirates / provinces under each (used on customers and suppliers)</p></div>
        <div class="mz-right"><a class="mz-hb" href="{{ route('country.requirements.index') }}"><i class="mdi mdi-file-document-outline"></i> Document requirements</a></div>
      </div>
      @if ($m = session('success'))<div class="mz-alert ok">{{ $m }}</div>@endif
      @if ($m = session('error'))<div class="mz-alert err">{{ $m }}</div>@endif
      @if ($m = session('info'))<div class="mz-alert ok">{{ $m }}</div>@endif
      <div class="mz-card" style="overflow:visible">
        @include('partials.geo-countries', [
          'erp' => true,
          'r' => [
            'add' => fn ($id) => route('country.provinces.add', $id),
            'rename' => fn ($id) => route('province.rename', $id),
            'delete' => fn ($id) => route('province.delete', $id),
            'newCountry' => route('country.create'),
            'editCountry' => fn ($id) => route('country.edit', $id),
            'deleteCountry' => fn ($id) => route('country.destroy', $id),
          ],
        ])
      </div>
    </div>
  </div>
</div>
@endsection
