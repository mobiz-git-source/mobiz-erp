@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@qcParam_create --}}
@include('partials.mz-master-form', [
  'title' => 'New QC parameter', 'sub' => '',
  'action' => route('qc-parameters.store'), 'backUrl' => route('qc-parameters.index'),
  'fields' => [
    ['name' => 'qc_parameter_type_id', 'label' => 'Type', 'type' => 'select', 'options' => $types->pluck('name', 'id')->all(), 'placeholder' => 'Select type', 'required' => true],
    ['name' => 'parameter', 'label' => 'Parameter', 'required' => true, 'maxlength' => 255],
    ['name' => 'spec_expectation', 'label' => 'Spec / expectation', 'required' => true, 'wide' => true, 'maxlength' => 255],
  ],
])
@endsection
