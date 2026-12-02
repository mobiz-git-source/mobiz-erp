@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@shift_edit --}}
@include('partials.mz-master-form', [
  'title' => 'Edit shift', 'sub' => $shift->name,
  'action' => route('shift.update', $shift->id), 'method' => 'PUT', 'backUrl' => route('shift.index'),
  'fields' => [
    ['name' => 'name', 'label' => 'Name', 'required' => true, 'maxlength' => 255, 'value' => $shift->name],
    ['name' => 'shift_hours', 'label' => 'Shift hours', 'type' => 'number', 'required' => true, 'step' => 'any', 'value' => $shift->shift_hours],
    ['name' => 'shift_type', 'label' => 'Shift type', 'type' => 'select', 'options' => ['DAY' => 'Day', 'NIGHT' => 'Night', 'FULL_DAY' => 'Full day'], 'placeholder' => 'Select', 'required' => true, 'value' => $shift->shift_type],
    ['name' => 'production_store', 'label' => 'Location', 'type' => 'select', 'options' => $warehouse->pluck('name', 'id')->all(), 'placeholder' => 'Select location', 'value' => $shift->production_store],
    ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => [1 => 'Active', 0 => 'Inactive'], 'required' => true, 'value' => $shift->status],
  ],
])
@endsection
