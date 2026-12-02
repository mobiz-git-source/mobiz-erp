@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@brand_create --}}
@include('partials.mz-master-form', [
  'title' => 'New brand', 'sub' => '',
  'action' => route('brand.store'), 'backUrl' => route('brand.index'),
  'fields' => [
    ['name' => 'name', 'label' => 'Name', 'required' => true, 'maxlength' => 255],
    ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => [1 => 'Active', 0 => 'Inactive'], 'required' => true, 'value' => 1],
  ],
])
@endsection
