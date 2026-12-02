@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@payMethod_create --}}
@include('partials.mz-master-form', [
  'title' => 'New payment method', 'sub' => '',
  'action' => route('payment-method.store'), 'backUrl' => route('payment-method.index'),
  'fields' => [
    ['name' => 'name', 'label' => 'Name', 'required' => true, 'maxlength' => 255],
    ['name' => 'type', 'label' => 'Type', 'type' => 'select', 'options' => ['cash' => 'Cash', 'card' => 'Card', 'QR' => 'QR'], 'placeholder' => 'Select type', 'required' => true],
  ],
])
@endsection
