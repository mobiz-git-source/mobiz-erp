@extends('layouts.layout')
@section('content')
{{-- (2026-12-05) trademark form: trademarks._form --}}
@include('partials.mz-style')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>{{ isset($trademark) ? 'Edit ' . $trademark->trademark : 'New trademark' }}</h1><p>{{ isset($trademark) ? 'Change the mark, its protection or its registration details' : 'Add a client\'s mark: what it is, where it is protected and where the application stands' }}</p></div>
        <div class="mz-right"><a class="mz-hb" href="{{ isset($trademark) ? route('trademarks.show', $trademark->id) : route('trademarks.index') }}"><i class="mdi mdi-arrow-left"></i> Back</a></div>
      </div>
      @include('trademarks._form')
    </div>
  </div>
</div>
@endsection
