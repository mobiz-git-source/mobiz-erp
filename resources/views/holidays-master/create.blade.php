@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@holiday_create --}}
@include('partials.mz-master-form', [
  'title' => 'New holiday', 'sub' => '',
  'action' => route('holidays-master.store'), 'backUrl' => route('holidays-master.index'),
  'fields' => [
    ['name' => 'from_date', 'label' => 'From date', 'type' => 'date', 'required' => true],
    ['name' => 'to_date', 'label' => 'To date', 'type' => 'date', 'required' => true, 'hint' => 'One holiday is created for each day in the range'],
    ['name' => 'name', 'label' => 'Name', 'required' => true, 'wide' => true, 'maxlength' => 255],
  ],
])
@endsection
