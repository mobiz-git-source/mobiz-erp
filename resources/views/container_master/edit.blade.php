@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) new - WmsController@containerType_edit --}}
@include('partials.mz-master-form', [
  'title' => 'Edit container type', 'sub' => $container->name,
  'action' => route('container_master.update', $container->id), 'method' => 'PUT', 'backUrl' => route('container_master.index'),
  'fields' => [['name' => 'name', 'label' => 'Name', 'required' => true, 'maxlength' => 255, 'value' => $container->name]],
])
@endsection
