@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@department_edit --}}
@include('partials.mz-master-form', [
  'title' => 'Edit department', 'sub' => $department->name,
  'action' => route('department.update', $department->id), 'method' => 'PUT', 'backUrl' => route('department.index'),
  'fields' => [
    ['name' => 'name', 'label' => 'Name', 'required' => true, 'maxlength' => 255, 'value' => $department->name],
    ['name' => 'description', 'label' => 'Description', 'type' => 'textarea', 'value' => $department->description],
    ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => [1 => 'Active', 0 => 'Inactive'], 'required' => true, 'value' => $department->status],
  ],
])
@endsection
