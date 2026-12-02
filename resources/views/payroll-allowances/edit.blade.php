@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@allowance_edit --}}
@include('partials.mz-master-form', [
  'title' => 'Edit allowance', 'sub' => $allowance->name,
  'action' => route('allowances.update', $allowance->id), 'method' => 'PUT', 'backUrl' => route('allowances.index'),
  'fields' => [
    ['name' => 'name', 'label' => 'Allowance', 'required' => true, 'maxlength' => 255, 'value' => $allowance->name],
    ['name' => 'gl_id', 'label' => 'GL account', 'type' => 'select', 'options' => $accounts->mapWithKeys(fn ($x) => [$x->id => trim(($x->Code ?? '') . ' ' . $x->name)])->all(), 'placeholder' => 'Select GL account', 'value' => $allowance->gl_id],
    ['name' => 'allowance_type', 'label' => 'Type', 'type' => 'select', 'options' => ['Allowance' => 'Allowance', 'Deduction' => 'Deduction', 'Basic' => 'Basic'], 'required' => true, 'value' => $allowance->allowance_type],
    ['name' => 'frequency', 'label' => 'Frequency', 'type' => 'select', 'options' => ['Monthly' => 'Monthly', 'One Time' => 'One time'], 'required' => true, 'value' => $allowance->frequency],
    ['name' => 'leave_salary_applicable', 'label' => 'Leave salary applicable', 'type' => 'select', 'options' => ['Yes' => 'Yes', 'No' => 'No'], 'placeholder' => 'Select', 'required' => true, 'value' => $allowance->leave_salary_applicable],
    ['name' => 'pay_percentage', 'label' => 'Pay percentage', 'type' => 'select', 'options' => ['100' => '100', '50' => '50'], 'placeholder' => 'Select', 'required' => true, 'value' => $allowance->pay_percentage],
  ],
])
@endsection
