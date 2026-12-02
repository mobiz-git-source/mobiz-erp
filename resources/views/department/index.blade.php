@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@department_index --}}
@include('partials.mz-master-list', [
  'title' => 'Departments', 'sub' => '', 'icon' => 'mdi-domain',
  'newUrl' => route('department.create'), 'noun' => 'department', 'heads' => ['Name', 'Description', 'Status'],
  'rows' => collect($department)->map(fn ($d) => [
      'cells' => [
          $d->name,
          $d->description,
          [(string) $d->status === '0' ? '<span class="pill cancel">Inactive</span>' : '<span class="pill ok">Active</span>', '', true],
      ],
      'name' => $d->name,
      'edit' => route('department.edit', $d->id), 'delete' => route('department.destroy', $d->id),
  ])->values()->all(),
  'empty' => 'No departments yet.',
])
@endsection
