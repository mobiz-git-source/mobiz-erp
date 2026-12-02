@extends('layouts.layout')
@section('content')
<div class="container text-center">
    <h1>500</h1>
    <p>Something went wrong on our end.</p>
    @if(isset($message))
        <p>Error: {{ $message }}</p>
    @endif
    <a href="{{ url('/dashboard') }}" class="btn btn-primary">Go Home</a>
</div>
@endsection