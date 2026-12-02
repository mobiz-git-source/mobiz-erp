@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@returnType_edit --}}
@include('partials.mz-master-form', [
  'title' => 'Edit return type', 'sub' => $return_type->name,
  'action' => route('return-type.update', $return_type->id), 'method' => 'PUT', 'backUrl' => route('return-type.index'),
  'fields' => [
    ['name' => 'name', 'label' => 'Name', 'required' => true, 'maxlength' => 255, 'value' => $return_type->name],
    ['name' => 'add_to_stock', 'label' => 'Add to van stock', 'type' => 'select', 'options' => ['NO' => 'No', 'YES' => 'Yes'], 'required' => true, 'value' => $return_type->add_to_stock],
    ['name' => 'type', 'label' => 'Type', 'type' => 'select', 'options' => array_merge(['Normal' => 'Normal', 'Damage' => 'Damage', 'Expiry' => 'Expiry', 'Others' => 'Others'], isset($return_type) && $return_type->type && !in_array($return_type->type, ['Normal', 'Damage', 'Expiry', 'Others']) ? [$return_type->type => $return_type->type] : []), 'required' => true, 'value' => $return_type->type],
    ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => [1 => 'Active', 0 => 'Inactive'], 'required' => true, 'value' => $return_type->status],
  ],
])
@endsection
