@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@finYear_create --}}
@include('partials.mz-master-form', [
  'title' => 'New financial year', 'sub' => '',
  'action' => route('financial-years.store'), 'backUrl' => route('financial-years.index'), 'hidden' => ['store_id' => $store_id],
  'fields' => [
    ['name' => 'name', 'label' => 'Name', 'required' => true, 'maxlength' => 255],
    ['name' => 'start_date', 'label' => 'Start date', 'type' => 'date', 'required' => true],
    ['name' => 'end_date', 'label' => 'End date', 'type' => 'date', 'required' => true],
    ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => ['active' => 'Active'], 'required' => true],
  ],
])
@endsection
