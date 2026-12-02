@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@emJourney_index --}}
@include('partials.mz-master-list', [
  'title' => 'Emergency journeys', 'sub' => 'Unplanned customer visits added to a route for a day', 'icon' => 'mdi-car-emergency',
  'newUrl' => route('emargency-journey.create'), 'noun' => 'emergency journey', 'heads' => ['Date', 'Customer', 'Route', 'User'],
  'rows' => collect($emargency_journey)->map(fn ($j) => [
      'cells' => [
          $j->in_date ? sys_date($j->in_date) : '',
          collect($j->customer)->pluck('name')->implode(', '),
          collect($j->route)->pluck('name')->implode(', '),
          collect($j->user)->pluck('name')->implode(', '),
      ],
      'name' => 'of ' . ($j->in_date ? sys_date($j->in_date) : ''),
      'delete' => route('emargency-journey.destroy', $j->id),
  ])->values()->all(),
  'empty' => 'No emergency journeys yet.',
])
@endsection
