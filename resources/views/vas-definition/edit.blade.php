@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - WmsController@vasDef_edit --}}
@include('vas-definition._form', ['vd' => $vasDefinition, 'code' => null])
@endsection
@section('script')
@include('vas-definition._form-js')
@endsection
