@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@chargesFee_edit --}}
@include('partials.mz-master-form', [
  'title' => 'Edit charge', 'sub' => $charge->charges_name,
  'action' => route('charges.update', $charge->id), 'method' => 'PUT', 'backUrl' => route('charges.index'),
  'fields' => [
    ['name' => 'charges_name', 'label' => 'Charge / fee name', 'required' => true, 'maxlength' => 255, 'value' => $charge->charges_name],
  ],
])
@endsection
