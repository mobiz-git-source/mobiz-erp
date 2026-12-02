@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@unitType_edit --}}
@include('partials.mz-master-form', [
  'title' => 'Edit unit type', 'sub' => $unitType->name,
  'action' => route('unit-type.update', $unitType->id), 'method' => 'PUT', 'backUrl' => route('unit-type.index'),
  'fields' => [
    ['name' => 'name', 'label' => 'Name', 'required' => true, 'maxlength' => 255, 'value' => $unitType->name],
    ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => [1 => 'Active', 0 => 'Inactive'], 'required' => true, 'value' => $unitType->status],
  ],
])
@endsection
