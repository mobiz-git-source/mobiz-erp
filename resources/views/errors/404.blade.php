@extends('layouts.layout')
@section('content')
<div class="container text-center">
    <h1>404 - Page Not Found</h1>
    <p>Sorry, the page you are looking for doesn't exist.</p>
    <a href="{{ url('/dashboard') }}" class="btn btn-primary">Go Home</a>
</div>
@endsection