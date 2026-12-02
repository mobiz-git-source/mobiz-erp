@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@shift_create --}}
@include('partials.mz-master-form', [
  'title' => 'New shift', 'sub' => '',
  'action' => route('shift.store'), 'backUrl' => route('shift.index'),
  'fields' => [
    ['name' => 'name', 'label' => 'Name', 'required' => true, 'maxlength' => 255],
    ['name' => 'shift_hours', 'label' => 'Shift hours', 'type' => 'number', 'required' => true, 'step' => 'any'],
    ['name' => 'labor_hour_cost', 'label' => 'Labour cost per hour', 'type' => 'number', 'step' => 'any'],
    ['name' => 'shift_type', 'label' => 'Shift type', 'type' => 'select', 'options' => ['DAY' => 'Day', 'NIGHT' => 'Night', 'FULL_DAY' => 'Full day'], 'placeholder' => 'Select', 'required' => true],
    ['name' => 'production_store', 'label' => 'Location', 'type' => 'select', 'options' => $warehouse->pluck('name', 'id')->all(), 'placeholder' => 'Select location'],
    ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => [1 => 'Active', 0 => 'Inactive'], 'required' => true, 'value' => 1],
  ],
])
@endsection
