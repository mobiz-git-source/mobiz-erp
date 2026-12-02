@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@qcParam_edit --}}
@include('partials.mz-master-form', [
  'title' => 'Edit QC parameter', 'sub' => $qcParameters->parameter,
  'action' => route('qc-parameters.updates'), 'method' => 'POST', 'backUrl' => route('qc-parameters.index'), 'hidden' => ['id' => $qcParameters->id],
  'fields' => [
    ['name' => 'qc_parameter_type_id', 'label' => 'Type', 'type' => 'select', 'options' => $types->pluck('name', 'id')->all(), 'placeholder' => 'Select type', 'required' => true, 'value' => $qcParameters->qc_parameter_type_id],
    ['name' => 'parameter', 'label' => 'Parameter', 'required' => true, 'maxlength' => 255, 'value' => $qcParameters->parameter],
    ['name' => 'spec_expectation', 'label' => 'Spec / expectation', 'required' => true, 'wide' => true, 'maxlength' => 255, 'value' => $qcParameters->spec_expectation],
  ],
])
@endsection
