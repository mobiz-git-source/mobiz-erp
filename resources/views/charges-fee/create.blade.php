@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@chargesFee_create --}}
@include('partials.mz-master-form', [
  'title' => 'New charge', 'sub' => '',
  'action' => url('charges-store'), 'backUrl' => route('charges.index'),
  'fields' => [
    ['name' => 'charges_name', 'label' => 'Charge / fee name', 'required' => true, 'maxlength' => 255],
  ],
])
@endsection
