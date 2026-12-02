@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@routeMaster_edit --}}
@include('partials.mz-master-form', [
  'title' => 'Edit route', 'sub' => $route->name,
  'action' => route('route.update', $route->id), 'method' => 'PUT', 'backUrl' => route('route.index'),
  'fields' => [
    ['name' => 'code', 'label' => 'Code', 'required' => true, 'maxlength' => 50, 'value' => $route->code],
    ['name' => 'name', 'label' => 'Name', 'required' => true, 'maxlength' => 255, 'value' => $route->name],
    ['name' => 'description', 'label' => 'Description', 'type' => 'textarea', 'value' => $route->description],
    ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => [1 => 'Active', 0 => 'Inactive'], 'required' => true, 'value' => $route->status],
  ],
])
@endsection
