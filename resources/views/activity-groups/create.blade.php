@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@activityGroup_create --}}
@include('partials.mz-master-form', [
  'title' => 'New activity group', 'sub' => '',
  'action' => route('activity-groups.store'), 'backUrl' => route('activity-groups.index'),
  'fields' => [
    ['name' => 'name', 'label' => 'Name', 'required' => true, 'maxlength' => 255],
  ],
])
@endsection
