@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@finYear_edit --}}
@include('partials.mz-master-form', [
  'title' => 'Edit financial year', 'sub' => $financialYear->name,
  'action' => route('financial-years.update', $financialYear->id), 'method' => 'PUT', 'backUrl' => route('financial-years.index'), 'hidden' => ['store_id' => $store_id],
  'fields' => [
    ['name' => 'name', 'label' => 'Name', 'required' => true, 'maxlength' => 255, 'value' => $financialYear->name],
    ['name' => 'start_date', 'label' => 'Start date', 'type' => 'date', 'required' => true, 'value' => optional($financialYear->start_date)->toDateString()],
    ['name' => 'end_date', 'label' => 'End date', 'type' => 'date', 'required' => true, 'value' => optional($financialYear->end_date)->toDateString()],
  ],
])
@endsection
