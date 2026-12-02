@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@activityGroup_index --}}
@include('partials.mz-master-list', [
  'title' => 'Activity groups', 'sub' => 'Groups of job activities', 'icon' => 'mdi-folder-multiple-outline',
  'newUrl' => route('activity-groups.create'), 'noun' => 'activity group', 'heads' => ['Name'],
  'rows' => collect($activityGroups)->map(fn ($g) => [
      'cells' => [
          $g->name,
      ],
      'name' => $g->name,
      'edit' => route('activity-groups.edit', $g->id), 'delete' => route('activity-groups.destroy', $g->id),
  ])->values()->all(),
  'empty' => 'No activity groups yet.',
])
@endsection
