@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@brand_edit --}}
@include('partials.mz-master-form', [
  'title' => 'Edit brand', 'sub' => $brand->name,
  'action' => route('brand.update', $brand->id), 'method' => 'PUT', 'backUrl' => route('brand.index'),
  'fields' => [
    ['name' => 'name', 'label' => 'Name', 'required' => true, 'maxlength' => 255, 'value' => $brand->name],
    ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => [1 => 'Active', 0 => 'Inactive'], 'required' => true, 'value' => $brand->status],
  ],
])
@endsection
