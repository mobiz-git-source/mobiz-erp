@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@classMaster_index --}}
@include('partials.mz-master-list', [
  'title' => 'Trademark classes', 'sub' => '', 'icon' => 'mdi-format-list-numbered',
  'newUrl' => route('class-master.create'), 'noun' => 'class', 'heads' => ['Name', 'Description'],
  'rows' => collect($classes)->map(fn ($c) => [
      'cells' => [
          $c->name,
          $c->description,
      ],
      'name' => $c->name,
      'edit' => route('class-master.edit', $c->id),
  ])->values()->all(),
  'empty' => 'No classs yet.',
])
@endsection
