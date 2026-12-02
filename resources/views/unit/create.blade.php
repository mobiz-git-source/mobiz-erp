@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@unit_create --}}
@include('partials.mz-master-form', [
  'title' => 'New unit', 'sub' => '',
  'action' => route('unit.store'), 'backUrl' => route('unit.index'),
  'fields' => [
    ['name' => 'name', 'label' => 'Name', 'required' => true, 'maxlength' => 255],
    ['name' => 'is_packing_unit', 'label' => 'Packing unit', 'type' => 'select', 'options' => ['1' => 'Yes', '0' => 'No'], 'placeholder' => 'Select', 'required' => true, 'hint' => 'Yes for cartons / boxes that hold a number of base units'],
    ['name' => 'description', 'label' => 'Description', 'type' => 'textarea'],
    ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => [1 => 'Active', 0 => 'Inactive'], 'required' => true, 'value' => 1],
  ],
])
@endsection
