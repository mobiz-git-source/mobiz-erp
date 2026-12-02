@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@visitReason_create --}}
@include('partials.mz-master-form', [
  'title' => 'New visit reason', 'sub' => '',
  'action' => route('visit-reason.store'), 'backUrl' => route('visit-reason.index'),
  'fields' => [
    ['name' => 'reasone', 'label' => 'Reason', 'required' => true, 'maxlength' => 255],
    ['name' => 'vistit_type', 'label' => 'Visit type', 'type' => 'select', 'options' => ['visit' => 'Visit', 'non-visit' => 'Non visit'], 'required' => true],
  ],
])
@endsection
