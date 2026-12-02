@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@cashRegister_edit --}}
@include('partials.mz-master-form', [
  'title' => 'Edit cash register', 'sub' => $CashRegister->code,
  'action' => route('cash-register.update', $CashRegister->id), 'method' => 'POST', 'backUrl' => route('cash-register.index'),
  'fields' => [
    ['name' => 'code', 'label' => 'Code', 'required' => true, 'maxlength' => 50, 'value' => $CashRegister->code],
    ['name' => 'description', 'label' => 'Description', 'maxlength' => 255, 'value' => $CashRegister->description],
    ['name' => 'printer', 'label' => 'Printer', 'hint' => 'Printer name as set up on the counter PC', 'maxlength' => 255, 'value' => $CashRegister->printer],
  ],
])
@endsection
