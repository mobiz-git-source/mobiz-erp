@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@waterReason_index --}}
@include('partials.mz-master-list', [
  'title' => 'Water reasons', 'sub' => '', 'icon' => 'mdi-water-outline',
  'newUrl' => route('water-reason.create'), 'noun' => 'water reason', 'heads' => ['Reason'],
  'rows' => collect($results)->map(fn ($r) => [
      'cells' => [
          $r->reasone,
      ],
      'name' => $r->reasone,
      'edit' => route('water-reason.edit', $r->id), 'delete' => route('water-reason.destroy', $r->id),
  ])->values()->all(),
  'empty' => 'No water reasons yet.',
])
@endsection
