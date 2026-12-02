@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@leaveType_create --}}
@include('partials.mz-master-form', [
  'title' => 'New leave type', 'sub' => '',
  'action' => url('leave-type-store'), 'backUrl' => route('leave-types.index'),
  'fields' => [
    ['name' => 'name', 'label' => 'Leave type', 'required' => true, 'maxlength' => 255],
    ['name' => 'leave_fraction', 'label' => 'Leave fraction', 'type' => 'select', 'options' => ['0' => '0 - Fully paid (no deduction)', '0.5' => '0.5 - Half pay (half day deducted per day)', '1' => '1 - Unpaid (full day deducted per day)'], 'required' => true],
  ],
])
@endsection
