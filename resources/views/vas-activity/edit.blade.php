@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - WmsController@vasActivity_edit --}}
@include('partials.mz-master-form', [
  'title' => 'Edit VAS activity', 'sub' => $activity->name,
  'action' => route('vas-activity.update', $activity->id), 'method' => 'PUT', 'backUrl' => route('vas-activity.index'),
  'fields' => [['name' => 'name', 'label' => 'Activity name', 'required' => true, 'maxlength' => 255, 'value' => $activity->name]],
])
@endsection
