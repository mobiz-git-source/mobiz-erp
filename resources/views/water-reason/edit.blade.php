@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@waterReason_edit --}}
@include('partials.mz-master-form', [
  'title' => 'Edit water reason', 'sub' => $water_reason->reasone,
  'action' => route('water-reason.update', $water_reason->id), 'method' => 'PUT', 'backUrl' => route('water-reason.index'),
  'fields' => [
    ['name' => 'reasone', 'label' => 'Reason', 'required' => true, 'maxlength' => 255, 'value' => $water_reason->reasone],
  ],
])
@endsection
