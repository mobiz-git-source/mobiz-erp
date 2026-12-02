@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@unit_edit --}}
@include('partials.mz-master-form', [
  'title' => 'Edit unit', 'sub' => $unit->name,
  'action' => route('unit.update', $unit->id), 'method' => 'PUT', 'backUrl' => route('unit.index'),
  'fields' => [
    ['name' => 'name', 'label' => 'Name', 'required' => true, 'maxlength' => 255, 'value' => $unit->name],
    ['name' => 'is_packing_unit', 'label' => 'Packing unit', 'type' => 'select', 'options' => ['1' => 'Yes', '0' => 'No'], 'placeholder' => 'Select', 'required' => true, 'hint' => 'Yes for cartons / boxes that hold a number of base units', 'value' => $unit->is_packing_unit],
    ['name' => 'description', 'label' => 'Description', 'type' => 'textarea', 'value' => $unit->description],
    ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => [1 => 'Active', 0 => 'Inactive'], 'required' => true, 'value' => $unit->status],
  ],
])
@endsection
