@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@emJourney_create --}}
@include('partials.mz-master-form', [
  'title' => 'New emergency journey', 'sub' => '',
  'action' => route('emargency-journey.store'), 'backUrl' => route('emargency-journey.index'),
  'fields' => [
    ['name' => 'in_date', 'label' => 'Date', 'type' => 'date', 'required' => true],
    ['name' => 'customer_id', 'label' => 'Customer', 'type' => 'select', 'options' => $customers->pluck('name', 'id')->all(), 'placeholder' => 'Select customer', 'required' => true],
    ['name' => 'description', 'label' => 'Description', 'type' => 'textarea'],
  ],
])
@endsection
