@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@qcParamType_create --}}
@include('partials.mz-master-form', [
  'title' => 'New parameter type', 'sub' => '',
  'action' => route('qc-parameter-types.store'), 'backUrl' => route('qc-parameter-types.index'),
  'fields' => [
    ['name' => 'name', 'label' => 'Name', 'required' => true, 'maxlength' => 255],
  ],
])
@endsection
