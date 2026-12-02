@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@returnType_create --}}
@include('partials.mz-master-form', [
  'title' => 'New return type', 'sub' => '',
  'action' => route('return-type.store'), 'backUrl' => route('return-type.index'),
  'fields' => [
    ['name' => 'name', 'label' => 'Name', 'required' => true, 'maxlength' => 255],
    ['name' => 'add_to_stock', 'label' => 'Add to van stock', 'type' => 'select', 'options' => ['NO' => 'No', 'YES' => 'Yes'], 'required' => true],
    ['name' => 'type', 'label' => 'Type', 'type' => 'select', 'options' => array_merge(['Normal' => 'Normal', 'Damage' => 'Damage', 'Expiry' => 'Expiry', 'Others' => 'Others'], isset($return_type) && $return_type->type && !in_array($return_type->type, ['Normal', 'Damage', 'Expiry', 'Others']) ? [$return_type->type => $return_type->type] : []), 'required' => true],
    ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => [1 => 'Active', 0 => 'Inactive'], 'required' => true, 'value' => 1],
  ],
])
@endsection
