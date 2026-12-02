@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@province_edit --}}
@include('partials.mz-master-form', [
  'title' => 'Edit province', 'sub' => $province->name,
  'action' => route('province.update', $province->id), 'method' => 'PUT', 'backUrl' => route('province.index'),
  'fields' => [
    ['name' => 'name', 'label' => 'Name', 'required' => true, 'maxlength' => 255, 'value' => $province->name],
    ['name' => 'country_id', 'label' => 'Country', 'type' => 'select', 'options' => (isset($countries) ? $countries : $country)->pluck('name', 'id')->all(), 'placeholder' => 'Select country', 'required' => true, 'value' => $province->country_id],
    ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => [1 => 'Active', 0 => 'Inactive'], 'required' => true, 'value' => $province->status],
  ],
])
@endsection
