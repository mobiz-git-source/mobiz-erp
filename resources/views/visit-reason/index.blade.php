@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@visitReason_index --}}
@include('partials.mz-master-list', [
  'title' => 'Visit reasons', 'sub' => 'Reasons a salesman records for a visit or a non-visit', 'icon' => 'mdi-map-marker-question-outline',
  'newUrl' => route('visit-reason.create'), 'noun' => 'visit reason', 'heads' => ['Reason', 'Type'],
  'rows' => collect($results)->map(fn ($r) => [
      'cells' => [
          $r->reasone,
          ucfirst(str_replace('-', ' ', $r->vistit_type)),
      ],
      'name' => $r->reasone,
      'edit' => route('visit-reason.edit', $r->id), 'delete' => route('visit-reason.destroy', $r->id),
  ])->values()->all(),
  'empty' => 'No visit reasons yet.',
])
@endsection
