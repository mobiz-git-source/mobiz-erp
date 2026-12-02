@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - WmsController@vasDef_create --}}
@include('vas-definition._form', ['vd' => null])
@endsection
@section('script')
@include('vas-definition._form-js')
@endsection
