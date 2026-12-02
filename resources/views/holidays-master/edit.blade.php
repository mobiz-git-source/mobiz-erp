@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@holiday_edit --}}
@include('partials.mz-master-form', [
  'title' => 'Edit holiday', 'sub' => $holiday->name,
  'action' => route('holidays-master.update', $holiday->id), 'method' => 'PUT', 'backUrl' => route('holidays-master.index'),
  'fields' => [
    ['name' => 'date', 'label' => 'Date', 'type' => 'date', 'required' => true, 'value' => $holiday->date ? \Carbon\Carbon::parse($holiday->date)->toDateString() : null],
    ['name' => 'name', 'label' => 'Name', 'required' => true, 'maxlength' => 255, 'value' => $holiday->name],
  ],
])
@endsection
