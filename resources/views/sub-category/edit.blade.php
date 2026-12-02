@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@subCategory_edit --}}
@include('partials.mz-master-form', [
  'title' => 'Edit sub-category', 'sub' => $subCategory->name,
  'action' => route('sub-category.update', $subCategory->id), 'method' => 'PUT', 'backUrl' => route('sub-category.index'),
  'fields' => [
    ['name' => 'name', 'label' => 'Name', 'required' => true, 'maxlength' => 255, 'value' => $subCategory->name],
    ['name' => 'category_id', 'label' => 'Category', 'type' => 'select', 'options' => $category->pluck('name', 'id')->all(), 'placeholder' => 'Select category', 'required' => true, 'value' => $subCategory->category_id],
    ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => [1 => 'Active', 0 => 'Inactive'], 'required' => true, 'value' => $subCategory->status],
  ],
])
@endsection
