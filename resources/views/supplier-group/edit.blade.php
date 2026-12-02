@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@supplierGroup_edit --}}
@include('partials.mz-master-form', [
  'title' => 'Edit supplier group', 'sub' => $supplierGroup->name,
  'action' => route('supplier-group.update', $supplierGroup->id), 'method' => 'PUT', 'backUrl' => route('supplier-group.index'), 'hidden' => ['id' => $supplierGroup->id],
  'fields' => [
    ['name' => 'name', 'label' => 'Name', 'required' => true, 'maxlength' => 255, 'value' => $supplierGroup->name],
    ['name' => 'w3review', 'label' => 'Description', 'type' => 'textarea', 'value' => $supplierGroup->w3review],
  ],
])
@endsection
