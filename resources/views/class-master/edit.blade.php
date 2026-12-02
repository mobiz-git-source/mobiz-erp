@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@classMaster_edit --}}
@include('partials.mz-master-form', [
  'title' => 'Edit class', 'sub' => $class->name,
  'action' => route('class-master.update', $class->id), 'method' => 'PUT', 'backUrl' => route('class-master.index'),
  'fields' => [
    ['name' => 'name', 'label' => 'Class name', 'required' => true, 'maxlength' => 255, 'value' => $class->name],
    ['name' => 'description', 'label' => 'Description', 'type' => 'textarea', 'value' => $class->description],
  ],
])
@endsection
