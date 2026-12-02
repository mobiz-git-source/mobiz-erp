@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@unit_index --}}
@include('partials.mz-master-list', [
  'title' => 'Units of measure', 'sub' => 'PCS, CTN, KG … and whether a unit is a packing unit', 'icon' => 'mdi-scale-balance',
  'newUrl' => route('unit.create'), 'noun' => 'unit', 'heads' => ['Name', 'Packing unit', 'Description', 'Status'],
  'rows' => collect($unit)->map(fn ($u) => [
      'cells' => [
          $u->name,
          (string) $u->is_packing_unit === '1' ? 'Yes' : 'No',
          $u->description,
          [(string) $u->status === '0' ? '<span class="pill cancel">Inactive</span>' : '<span class="pill ok">Active</span>', '', true],
      ],
      'name' => $u->name,
      'edit' => route('unit.edit', $u->id), 'delete' => route('unit.destroy', $u->id),
  ])->values()->all(),
  'empty' => 'No units yet.',
])
@endsection
