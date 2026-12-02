@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@prodMachine_create --}}
@include('partials.mz-master-form', [
  'title' => 'New machine', 'sub' => '',
  'action' => route('production-machines.store'), 'backUrl' => route('production-machines.index'),
  'fields' => [
    ['name' => 'name', 'label' => 'Name', 'required' => true, 'maxlength' => 255],
    ['name' => 'production_area_id', 'label' => 'Production area', 'type' => 'select', 'options' => $productionAreas->pluck('name', 'id')->all(), 'placeholder' => 'Select production area', 'required' => true],
    ['name' => 'work_center_id', 'label' => 'Work center', 'type' => 'select', 'options' => $workCenters->pluck('name', 'id')->all(), 'placeholder' => 'Select work center', 'required' => true],
  ],
])
@endsection
