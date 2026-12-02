@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - WmsController@containerType_create --}}
@include('partials.mz-master-form', [
  'title' => 'New container type', 'sub' => 'e.g. 20GP, 40HC, 20RF',
  'action' => route('container_master.store'), 'backUrl' => route('container_master.index'),
  'fields' => [['name' => 'name', 'label' => 'Name', 'required' => true, 'maxlength' => 255, 'placeholder' => 'Container type']],
])
@endsection
