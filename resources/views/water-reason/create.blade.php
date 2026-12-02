@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@waterReason_create --}}
@include('partials.mz-master-form', [
  'title' => 'New water reason', 'sub' => '',
  'action' => route('water-reason.store'), 'backUrl' => route('water-reason.index'),
  'fields' => [
    ['name' => 'reasone', 'label' => 'Reason', 'required' => true, 'maxlength' => 255],
  ],
])
@endsection
