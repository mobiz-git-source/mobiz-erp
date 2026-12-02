@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@shift_index --}}
@include('partials.mz-master-list', [
  'title' => 'Shifts', 'sub' => 'Production shifts per location', 'icon' => 'mdi-clock-outline',
  'newUrl' => route('shift.create'), 'noun' => 'shift', 'heads' => ['Name', ['Hours', 'n'], 'Type', 'Location', 'Status'],
  'rows' => collect($shift)->map(fn ($s) => [
      'cells' => [
          $s->name,
          [$s->shift_hours, 'n'],
          str_replace('_', ' ', $s->shift_type),
          collect($s->warehouse)->pluck('name')->implode(', '),
          [(string) $s->status === '0' ? '<span class="pill cancel">Inactive</span>' : '<span class="pill ok">Active</span>', '', true],
      ],
      'name' => $s->name,
      'edit' => route('shift.edit', $s->id), 'delete' => route('shift.destroy', $s->id),
  ])->values()->all(),
  'empty' => 'No shifts yet.',
])
@endsection
