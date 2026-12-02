@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@qcParam_index --}}
@include('partials.mz-master-list', [
  'title' => 'QC parameters', 'sub' => 'Checklist lines used on QC inspections', 'icon' => 'mdi-clipboard-list-outline',
  'newUrl' => route('qc-parameters.create'), 'noun' => 'QC parameter', 'heads' => ['Type', 'Parameter', 'Spec / expectation'],
  'rows' => collect($qcparameters)->map(fn ($q) => [
      'cells' => [
          $q->type->name ?? '–',
          $q->parameter,
          $q->spec_expectation,
      ],
      'name' => $q->parameter,
      'edit' => route('qc-parameters.edit', $q->id), 'delete' => route('qc-parameters.destroy', $q->id),
  ])->values()->all(),
  'empty' => 'No QC parameters yet.',
])
@endsection
