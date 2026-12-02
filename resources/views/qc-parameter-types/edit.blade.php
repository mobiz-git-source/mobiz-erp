@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@qcParamType_edit --}}
@include('partials.mz-master-form', [
  'title' => 'Edit parameter type', 'sub' => $type->name,
  'action' => route('qc-parameter-types.updates'), 'method' => 'POST', 'backUrl' => route('qc-parameter-types.index'), 'hidden' => ['id' => $type->id],
  'fields' => [
    ['name' => 'name', 'label' => 'Name', 'required' => true, 'maxlength' => 255, 'value' => $type->name],
  ],
])
@endsection
