@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@province_create --}}
@include('partials.mz-master-form', [
  'title' => 'New province', 'sub' => '',
  'action' => route('province.store'), 'backUrl' => route('province.index'),
  'fields' => [
    ['name' => 'name', 'label' => 'Name', 'required' => true, 'maxlength' => 255],
    ['name' => 'country_id', 'label' => 'Country', 'type' => 'select', 'options' => (isset($countries) ? $countries : $country)->pluck('name', 'id')->all(), 'placeholder' => 'Select country', 'required' => true],
    ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => [1 => 'Active', 0 => 'Inactive'], 'required' => true, 'value' => 1],
  ],
])
@endsection
