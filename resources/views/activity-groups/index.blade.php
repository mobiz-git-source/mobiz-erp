@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern; (2026-12-05) where each group is used - JobSetupController@groups --}}
@include('partials.mz-master-list', [
  'title' => 'Activity groups', 'sub' => 'Group the stages of a job type (e.g. Government fees, Professional fees) on quotations and proposals', 'icon' => 'mdi-folder-multiple-outline',
  'newUrl' => route('activity-groups.create'), 'noun' => 'activity group',
  'extraRight' => '<a class="mz-hb" href="' . route('job-master.index') . '"><i class="mdi mdi-briefcase-outline"></i> Job types</a>',
  'heads' => ['Name', 'Used in job types', ['Stages', 'n']],
  'rows' => collect($groups)->map(fn ($g) => [
      'cells' => [
          ['<b>' . e($g->name) . '</b>', '', true],
          isset($use[$g->id]) ? collect(explode('|', $use[$g->id]->names))->take(4)->implode(', ') . ((int) $use[$g->id]->types > 4 ? ' +' . ((int) $use[$g->id]->types - 4) : '') : '–',
          [(int) ($use[$g->id]->n ?? 0) ?: '–', 'n'],
      ],
      'name' => $g->name,
      'edit' => route('activity-groups.edit', $g->id),
      'delete' => isset($use[$g->id]) ? null : route('activity-groups.destroy', $g->id),
  ])->values()->all(),
  'empty' => 'No activity groups yet.',
])
@endsection
