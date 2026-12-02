@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@cashRegister_create --}}
@include('partials.mz-master-form', [
  'title' => 'New cash register', 'sub' => '',
  'action' => route('cash-register.store'), 'backUrl' => route('cash-register.index'),
  'fields' => [
    ['name' => 'code', 'label' => 'Code', 'required' => true, 'maxlength' => 50],
    ['name' => 'description', 'label' => 'Description', 'maxlength' => 255],
    ['name' => 'printer', 'label' => 'Printer', 'hint' => 'Printer name as set up on the counter PC', 'maxlength' => 255],
  ],
])
@endsection
