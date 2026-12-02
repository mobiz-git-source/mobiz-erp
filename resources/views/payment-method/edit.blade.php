@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@payMethod_edit --}}
@include('partials.mz-master-form', [
  'title' => 'Edit payment method', 'sub' => $paymentMethod->name,
  'action' => route('payment-method.update', $paymentMethod->id), 'method' => 'POST', 'backUrl' => route('payment-method.index'),
  'fields' => [
    ['name' => 'name', 'label' => 'Name', 'required' => true, 'maxlength' => 255, 'value' => $paymentMethod->name],
    ['name' => 'type', 'label' => 'Type', 'type' => 'select', 'options' => ['cash' => 'Cash', 'card' => 'Card', 'QR' => 'QR'], 'placeholder' => 'Select type', 'required' => true, 'value' => $paymentMethod->type],
  ],
])
@endsection
