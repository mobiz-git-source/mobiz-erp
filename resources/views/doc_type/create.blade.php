@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@docType_create --}}
@include('partials.mz-master-form', [
  'title' => 'New document type', 'sub' => '',
  'action' => route('doc-type.store'), 'backUrl' => route('doc-type.index'),
  'fields' => [
    ['name' => 'name', 'label' => 'Name', 'required' => true, 'maxlength' => 255],
    ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => [1 => 'Active', 0 => 'Inactive'], 'required' => true, 'value' => 1],
  ],
])
@endsection
