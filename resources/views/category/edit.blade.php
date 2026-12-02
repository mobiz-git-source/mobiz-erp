@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@category_edit --}}
@include('partials.mz-master-form', [
  'title' => 'Edit category', 'sub' => $category->name,
  'action' => route('category.update', $category->id), 'method' => 'PUT', 'backUrl' => route('category.index'),
  'fields' => [
    ['name' => 'name', 'label' => 'Name', 'required' => true, 'maxlength' => 255, 'value' => $category->name],
    ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => [1 => 'Active', 0 => 'Inactive'], 'required' => true, 'value' => $category->status],
  ],
])
@endsection
