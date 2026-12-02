@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - WmsController@vasActivity_create --}}
@include('partials.mz-master-form', [
  'title' => 'New VAS activity', 'action' => route('vas-activity.store'), 'backUrl' => route('vas-activity.index'),
  'fields' => [['name' => 'name', 'label' => 'Activity name', 'required' => true, 'maxlength' => 255]],
])
@endsection
