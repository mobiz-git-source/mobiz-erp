@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - WmsController@vasActivity_index --}}
@include('partials.mz-master-list', [
  'title' => 'VAS activities', 'sub' => 'Value-added services used in VAS definitions (labelling, kitting, repacking…)', 'icon' => 'mdi-package-variant',
  'newUrl' => route('vas-activity.create'), 'noun' => 'activity', 'heads' => ['Activity'],
  'rows' => $activities->map(fn ($a) => [
      'cells' => [$a->name], 'name' => $a->name,
      'edit' => route('vas-activity.edit', $a->id), 'delete' => route('vas-activity.destroy', $a->id),
  ])->values()->all(),
  'empty' => 'No VAS activities yet.',
])
@endsection
