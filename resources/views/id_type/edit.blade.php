@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@idType_edit --}}
@include('partials.mz-master-form', [
  'title' => 'Edit ID type', 'sub' => $idType->name,
  'action' => route('id-type.update', $idType->id), 'method' => 'PUT', 'backUrl' => route('id-type.index'),
  'fields' => [
    ['name' => 'name', 'label' => 'Name', 'required' => true, 'maxlength' => 255, 'value' => $idType->name],
    ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => [1 => 'Active', 0 => 'Inactive'], 'required' => true, 'value' => $idType->status],
  ],
])
@endsection
