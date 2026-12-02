@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@docType_edit --}}
@include('partials.mz-master-form', [
  'title' => 'Edit document type', 'sub' => $docType->name,
  'action' => route('doc-type.update', $docType->id), 'method' => 'PUT', 'backUrl' => route('doc-type.index'),
  'fields' => [
    ['name' => 'name', 'label' => 'Name', 'required' => true, 'maxlength' => 255, 'value' => $docType->name],
    ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => [1 => 'Active', 0 => 'Inactive'], 'required' => true, 'value' => $docType->status],
  ],
])
@endsection
