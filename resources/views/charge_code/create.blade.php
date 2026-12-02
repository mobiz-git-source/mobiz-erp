@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@chargeCode_create --}}
@include('partials.mz-master-form', [
  'title' => 'New charge code', 'sub' => '',
  'action' => route('charge-code.store'), 'backUrl' => route('charge-code.index'),
  'fields' => [
    ['name' => 'name', 'label' => 'Name', 'required' => true, 'maxlength' => 255],
    ['name' => 'charge_code_type', 'label' => 'Charge code type', 'type' => 'select', 'options' => $chargeCodeType->pluck('type', 'id')->all(), 'placeholder' => 'Select type'],
    ['name' => 'vat_percentage', 'label' => 'VAT %', 'type' => 'number', 'step' => '0.01'],
    ['name' => 'if_vat', 'label' => 'Apply VAT', 'type' => 'checkbox'],
    ['name' => 'refundable', 'label' => 'Refundable', 'type' => 'checkbox'],
  ],
])
@endsection
