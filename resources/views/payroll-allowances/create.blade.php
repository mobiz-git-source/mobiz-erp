@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@allowance_create --}}
@include('partials.mz-master-form', [
  'title' => 'New allowance', 'sub' => '',
  'action' => url('allowance-store'), 'backUrl' => route('allowances.index'),
  'fields' => [
    ['name' => 'name', 'label' => 'Allowance', 'required' => true, 'maxlength' => 255],
    ['name' => 'allowance_type', 'label' => 'Type', 'type' => 'select', 'options' => ['Allowance' => 'Allowance', 'Deduction' => 'Deduction', 'Basic' => 'Basic'], 'required' => true],
    ['name' => 'frequency', 'label' => 'Frequency', 'type' => 'select', 'options' => ['Monthly' => 'Monthly', 'One Time' => 'One time'], 'required' => true],
    ['name' => 'leave_salary_applicable', 'label' => 'Leave salary applicable', 'type' => 'select', 'options' => ['Yes' => 'Yes', 'No' => 'No'], 'placeholder' => 'Select', 'required' => true],
    ['name' => 'pay_percentage', 'label' => 'Pay percentage', 'type' => 'select', 'options' => ['100' => '100', '50' => '50'], 'placeholder' => 'Select', 'required' => true],
  ],
])
@endsection
