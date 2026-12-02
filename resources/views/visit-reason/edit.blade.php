@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@visitReason_edit --}}
@include('partials.mz-master-form', [
  'title' => 'Edit visit reason', 'sub' => $visit_reason->reasone,
  'action' => route('visit-reason.update', $visit_reason->id), 'method' => 'PUT', 'backUrl' => route('visit-reason.index'),
  'fields' => [
    ['name' => 'reasone', 'label' => 'Reason', 'required' => true, 'maxlength' => 255, 'value' => $visit_reason->reasone],
    ['name' => 'vistit_type', 'label' => 'Visit type', 'type' => 'select', 'options' => ['visit' => 'Visit', 'non-visit' => 'Non visit'], 'required' => true, 'value' => $visit_reason->vistit_type],
  ],
])
@endsection
