@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@classMaster_create --}}
@include('partials.mz-master-form', [
  'title' => 'New class', 'sub' => '',
  'action' => route('class-master.store'), 'backUrl' => route('class-master.index'),
  'fields' => [
    ['name' => 'name', 'label' => 'Class name', 'required' => true, 'maxlength' => 255],
    ['name' => 'description', 'label' => 'Description', 'type' => 'textarea'],
  ],
])
@endsection
