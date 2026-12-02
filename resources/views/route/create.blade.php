@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@routeMaster_create --}}
@include('partials.mz-master-form', [
  'title' => 'New route', 'sub' => '',
  'action' => route('route.store'), 'backUrl' => route('route.index'),
  'fields' => [
    ['name' => 'code', 'label' => 'Code', 'required' => true, 'maxlength' => 50],
    ['name' => 'name', 'label' => 'Name', 'required' => true, 'maxlength' => 255],
    ['name' => 'description', 'label' => 'Description', 'type' => 'textarea'],
    ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => [1 => 'Active', 0 => 'Inactive'], 'required' => true, 'value' => 1],
  ],
])
@endsection
