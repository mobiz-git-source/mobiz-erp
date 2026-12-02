@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@designation_index --}}
@include('partials.mz-master-list', [
  'title' => 'Designations', 'sub' => '', 'icon' => 'mdi-badge-account-horizontal-outline',
  'newUrl' => route('designation.create'), 'noun' => 'designation', 'heads' => ['Name', 'Description', 'Status'],
  'rows' => collect($designation)->map(fn ($d) => [
      'cells' => [
          $d->name,
          $d->description,
          [(string) $d->status === '0' ? '<span class="pill cancel">Inactive</span>' : '<span class="pill ok">Active</span>', '', true],
      ],
      'name' => $d->name,
      'edit' => route('designation.edit', $d->id), 'delete' => route('designation.destroy', $d->id),
  ])->values()->all(),
  'empty' => 'No designations yet.',
])
@endsection
