@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@province_index --}}
@include('partials.mz-master-list', [
  'title' => 'Provinces', 'sub' => 'Emirates / provinces per country', 'icon' => 'mdi-map-outline',
  'newUrl' => route('province.create'), 'noun' => 'province', 'heads' => ['Name', 'Country', 'Status'],
  'rows' => collect($province)->map(fn ($p) => [
      'cells' => [
          $p->name,
          $p->country->name ?? '–',
          [(string) $p->status === '0' ? '<span class="pill cancel">Inactive</span>' : '<span class="pill ok">Active</span>', '', true],
      ],
      'name' => $p->name,
      'edit' => route('province.edit', $p->id), 'delete' => route('province.destroy', $p->id),
  ])->values()->all(),
  'empty' => 'No provinces yet.',
])
@endsection
