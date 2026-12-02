@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@routeMaster_index --}}
@include('partials.mz-master-list', [
  'title' => 'Routes', 'sub' => 'Sales routes', 'icon' => 'mdi-map-marker-path',
  'newUrl' => route('route.create'), 'noun' => 'route', 'heads' => ['Name', 'Code', 'Description', 'Status'],
  'rows' => collect($route)->map(fn ($r) => [
      'cells' => [
          $r->name,
          $r->code,
          $r->description,
          [(string) $r->status === '0' ? '<span class="pill cancel">Inactive</span>' : '<span class="pill ok">Active</span>', '', true],
      ],
      'name' => $r->name,
      'edit' => route('route.edit', $r->id), 'delete' => route('route.destroy', $r->id),
  ])->values()->all(),
  'empty' => 'No routes yet.',
])
@endsection
