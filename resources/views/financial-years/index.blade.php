@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@finYear_index --}}
@include('partials.mz-master-list', [
  'title' => 'Financial years', 'sub' => 'Close a year once its books are final', 'icon' => 'mdi-calendar-range',
  'newUrl' => route('financial-years.create'), 'noun' => 'financial year', 'heads' => ['Name', 'Start', 'End', 'Status'],
  'rows' => collect($financialYears)->map(fn ($y) => [
      'cells' => [
          $y->name,
          $y->start_date ? sys_date($y->start_date) : '',
          $y->end_date ? sys_date($y->end_date) : '',
          [$y->status === 'active' ? '<span class="pill ok">Active</span>' : '<span class="pill cancel">' . e(ucfirst($y->status)) . '</span>', '', true],
      ],
      'name' => $y->name,
      'edit' => route('financial-years.edit', $y->id), 'delete' => route('financial-years.destroy', $y->id), 'extra' => $y->status === 'active' ? [['url' => route('financial-years.close', $y->id), 'icon' => 'mdi-lock-outline', 'title' => 'Close year', 'method' => 'POST', 'confirm' => 'Close financial year ' . $y->name . '? Postings into it will be blocked.']] : [],
  ])->values()->all(),
  'empty' => 'No financial years yet.',
])
@endsection
