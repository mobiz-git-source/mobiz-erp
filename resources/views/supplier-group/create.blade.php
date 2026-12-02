@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@supplierGroup_create --}}
@include('partials.mz-master-form', [
  'title' => 'New supplier group', 'sub' => '',
  'action' => route('supplier-group.store'), 'backUrl' => route('supplier-group.index'),
  'fields' => [
    ['name' => 'name', 'label' => 'Name', 'required' => true, 'maxlength' => 255],
    ['name' => 'w3review', 'label' => 'Description', 'type' => 'textarea'],
  ],
])
@endsection
