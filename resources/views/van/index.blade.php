@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@van_index --}}
@include('partials.mz-master-list', [
  'title' => 'Vans', 'sub' => 'Vans and cars used for van sales; reset clears the last odometer check-in', 'icon' => 'mdi-truck-outline',
  'newUrl' => route('van.create'), 'noun' => 'van', 'heads' => ['Name', 'Code', 'Type', ['Last odometer', 'n'], 'Description', 'Status'],
  'rows' => collect($van)->map(fn ($v) => [
      'cells' => [
          $v->name,
          $v->code,
          $v->van_type,
          [$v->last_odometer_reading, 'n'],
          $v->description,
          [(string) $v->status === '0' ? '<span class="pill cancel">Inactive</span>' : '<span class="pill ok">Active</span>', '', true],
      ],
      'name' => $v->name,
      'edit' => route('van.edit', $v->id), 'delete' => route('van.destroy', $v->id), 'extra' => [['url' => route('van.reset', $v->id), 'icon' => 'mdi-counter', 'title' => 'Reset odometer', 'method' => 'POST', 'confirm' => 'Reset the last odometer check-in of ' . $v->name . '?']],
  ])->values()->all(),
  'empty' => 'No vans yet.',
])
@endsection
