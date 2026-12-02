@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@category_create --}}
@include('partials.mz-master-form', [
  'title' => 'New category', 'sub' => '',
  'action' => route('category.store'), 'backUrl' => route('category.index'),
  'fields' => [
    ['name' => 'name', 'label' => 'Name', 'required' => true, 'maxlength' => 255],
    ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => [1 => 'Active', 0 => 'Inactive'], 'required' => true, 'value' => 1],
  ],
])
@endsection
