@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@designation_edit --}}
@include('partials.mz-master-form', [
  'title' => 'Edit designation', 'sub' => $designation->name,
  'action' => route('designation.update', $designation->id), 'method' => 'PUT', 'backUrl' => route('designation.index'),
  'fields' => [
    ['name' => 'name', 'label' => 'Name', 'required' => true, 'maxlength' => 255, 'value' => $designation->name],
    ['name' => 'description', 'label' => 'Description', 'type' => 'textarea', 'value' => $designation->description],
    ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => [1 => 'Active', 0 => 'Inactive'], 'required' => true, 'value' => $designation->status],
  ],
])
@endsection
