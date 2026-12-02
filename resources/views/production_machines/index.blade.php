@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@prodMachine_index --}}
@include('partials.mz-master-list', [
  'title' => 'Production machines', 'sub' => '', 'icon' => 'mdi-cog-outline',
  'newUrl' => route('production-machines.create'), 'noun' => 'machine', 'heads' => ['Name', 'Production area', 'Work center'],
  'rows' => collect($machines)->map(fn ($m) => [
      'cells' => [
          $m->name,
          $m->productionArea->name ?? '–',
          $m->workCenter->name ?? '–',
      ],
      'name' => $m->name,
      'edit' => route('production-machines.edit', $m->id), 'delete' => route('production-machines.destroy', $m->id),
  ])->values()->all(),
  'empty' => 'No machines yet.',
])
@endsection
