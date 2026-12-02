@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@activityGroup_edit --}}
@include('partials.mz-master-form', [
  'title' => 'Edit activity group', 'sub' => $activityGroup->name,
  'action' => route('activity-groups.update', $activityGroup->id), 'method' => 'PUT', 'backUrl' => route('activity-groups.index'),
  'fields' => [
    ['name' => 'name', 'label' => 'Name', 'required' => true, 'maxlength' => 255, 'value' => $activityGroup->name],
  ],
])
@endsection
