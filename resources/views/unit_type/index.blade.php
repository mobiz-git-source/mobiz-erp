@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@unitType_index --}}
@include('partials.mz-master-list', [
  'title' => 'Unit types', 'sub' => 'Property unit types (flat, shop, office …)', 'icon' => 'mdi-home-city-outline',
  'newUrl' => route('unit-type.create'), 'noun' => 'unit type', 'heads' => ['Name', 'Status'],
  'rows' => collect($unitTypes)->map(fn ($t) => [
      'cells' => [
          $t->name,
          [(string) $t->status === '0' ? '<span class="pill cancel">Inactive</span>' : '<span class="pill ok">Active</span>', '', true],
      ],
      'name' => $t->name,
      'edit' => route('unit-type.edit', $t->id), 'delete' => route('unit-type.destroy', $t->id),
  ])->values()->all(),
  'empty' => 'No unit types yet.',
])
@endsection
