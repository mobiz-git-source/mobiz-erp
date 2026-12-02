@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@leaveType_edit --}}
@include('partials.mz-master-form', [
  'title' => 'Edit leave type', 'sub' => $leavetype->name,
  'action' => route('leave-types.update', $leavetype->id), 'method' => 'PUT', 'backUrl' => route('leave-types.index'),
  'fields' => [
    ['name' => 'name', 'label' => 'Leave type', 'required' => true, 'maxlength' => 255, 'value' => $leavetype->name],
    ['name' => 'leave_fraction', 'label' => 'Leave fraction', 'type' => 'select', 'options' => ['0' => '0 - Fully paid (no deduction)', '0.5' => '0.5 - Half pay (half day deducted per day)', '1' => '1 - Unpaid (full day deducted per day)'], 'required' => true, 'value' => $leavetype->leave_fraction],
  ],
])
@endsection
