@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@prodMachine_edit --}}
@include('partials.mz-master-form', [
  'title' => 'Edit machine', 'sub' => $productionMachine->name,
  'action' => route('production-machines.update', $productionMachine->id), 'method' => 'PUT', 'backUrl' => route('production-machines.index'),
  'fields' => [
    ['name' => 'name', 'label' => 'Name', 'required' => true, 'maxlength' => 255, 'value' => $productionMachine->name],
    ['name' => 'production_area_id', 'label' => 'Production area', 'type' => 'select', 'options' => $productionAreas->pluck('name', 'id')->all(), 'placeholder' => 'Select production area', 'required' => true, 'value' => $productionMachine->production_area_id],
    ['name' => 'work_center_id', 'label' => 'Work center', 'type' => 'select', 'options' => $workCenters->pluck('name', 'id')->all(), 'placeholder' => 'Select work center', 'required' => true, 'value' => $productionMachine->work_center_id],
  ],
])
@endsection
