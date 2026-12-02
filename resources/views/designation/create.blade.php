@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@designation_create --}}
@include('partials.mz-master-form', [
  'title' => 'New designation', 'sub' => '',
  'action' => route('designation.store'), 'backUrl' => route('designation.index'),
  'fields' => [
    ['name' => 'name', 'label' => 'Name', 'required' => true, 'maxlength' => 255],
    ['name' => 'description', 'label' => 'Description', 'type' => 'textarea'],
    ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => [1 => 'Active', 0 => 'Inactive'], 'required' => true, 'value' => 1],
  ],
])
@endsection
