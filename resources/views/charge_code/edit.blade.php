@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@chargeCode_edit --}}
@include('partials.mz-master-form', [
  'title' => 'Edit charge code', 'sub' => $chargeCode->name,
  'action' => route('charge-code.update', $chargeCode->id), 'method' => 'PUT', 'backUrl' => route('charge-code.index'),
  'fields' => [
    ['name' => 'name', 'label' => 'Name', 'required' => true, 'maxlength' => 255, 'value' => $chargeCode->name],
    ['name' => 'charge_code_type', 'label' => 'Charge code type', 'type' => 'select', 'options' => $chargeCodeType->pluck('type', 'id')->all(), 'placeholder' => 'Select type', 'value' => $chargeCode->charge_code_type],
    ['name' => 'vat_percentage', 'label' => 'VAT %', 'type' => 'number', 'step' => '0.01', 'value' => $chargeCode->vat_percentage],
    ['name' => 'if_vat', 'label' => 'Apply VAT', 'type' => 'checkbox', 'value' => $chargeCode->if_vat],
    ['name' => 'refundable', 'label' => 'Refundable', 'type' => 'checkbox', 'value' => $chargeCode->refundable],
    ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => [1 => 'Active', 0 => 'Inactive'], 'required' => true, 'value' => $chargeCode->status],
  ],
])
@endsection
