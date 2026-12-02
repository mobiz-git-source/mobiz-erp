@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@subCategory_create --}}
@include('partials.mz-master-form', [
  'title' => 'New sub-category', 'sub' => '',
  'action' => route('sub-category.store'), 'backUrl' => route('sub-category.index'),
  'fields' => [
    ['name' => 'name', 'label' => 'Name', 'required' => true, 'maxlength' => 255],
    ['name' => 'category_id', 'label' => 'Category', 'type' => 'select', 'options' => $category->pluck('name', 'id')->all(), 'placeholder' => 'Select category', 'required' => true],
    ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => [1 => 'Active', 0 => 'Inactive'], 'required' => true, 'value' => 1],
  ],
])
@endsection
