@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@van_edit --}}
@include('partials.mz-master-form', [
  'title' => 'Edit van', 'sub' => $van->name,
  'action' => route('van.update', $van->id), 'method' => 'PUT', 'backUrl' => route('van.index'),
  'fields' => [
    ['name' => 'name', 'label' => 'Name', 'required' => true, 'maxlength' => 255, 'value' => $van->name],
    ['name' => 'van_type', 'label' => 'Type', 'type' => 'select', 'options' => ['Van' => 'Van', 'Car' => 'Car'], 'required' => true, 'value' => $van->van_type],
    ['name' => 'description', 'label' => 'Description', 'type' => 'textarea', 'value' => $van->description],
    ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => [1 => 'Active', 0 => 'Inactive'], 'required' => true, 'value' => $van->status],
  ],
])
@endsection
