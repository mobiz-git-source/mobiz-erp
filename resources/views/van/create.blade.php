@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@van_create --}}
@include('partials.mz-master-form', [
  'title' => 'New van', 'sub' => '',
  'action' => route('van.store'), 'backUrl' => route('van.index'),
  'fields' => [
    ['name' => 'code', 'label' => 'Code', 'required' => true, 'maxlength' => 50],
    ['name' => 'name', 'label' => 'Name', 'required' => true, 'maxlength' => 255],
    ['name' => 'van_type', 'label' => 'Type', 'type' => 'select', 'options' => ['Van' => 'Van', 'Car' => 'Car'], 'required' => true],
    ['name' => 'description', 'label' => 'Description', 'type' => 'textarea'],
    ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => [1 => 'Active', 0 => 'Inactive'], 'required' => true, 'value' => 1],
  ],
])
@endsection
