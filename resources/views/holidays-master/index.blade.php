@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@holiday_index --}}
@include('partials.mz-master-list', [
  'title' => 'Holidays', 'sub' => 'Public holidays used by attendance and payroll', 'icon' => 'mdi-calendar-star',
  'newUrl' => route('holidays-master.create'), 'noun' => 'holiday', 'heads' => ['Date', 'Name'],
  'rows' => collect($holidays)->map(fn ($h) => [
      'cells' => [
          $h->date ? sys_date($h->date) : '',
          $h->name,
      ],
      'name' => $h->name,
      'edit' => route('holidays-master.edit', $h->id), 'delete' => route('holidays-master.destroy', $h->id),
  ])->values()->all(),
  'empty' => 'No holidays yet.',
])
@endsection
