@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Edit Lead Source</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
          

          @if ($errors->any())
              <div class="alert alert-danger">
                  <ul>
                      @foreach ($errors->all() as $error)
                          <li>{{ $error }}</li>
                      @endforeach
                  </ul>
              </div>
          @endif

          <form class="forms-sample" method="POST" action="{{ route('lead-sources.update', $leadSource->id) }}">
            @csrf
    <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

            <div class="form-group">
              <label class="required" for="source_name">Source Name</label>
              <input type="text" class="form-control" id="source_name" name="source_name"
                     value="{{ old('source_name', $leadSource->source_name) }}" required>
            </div>

            <div class="form-group">
              <label for="description">Description</label>
              <textarea class="form-control" id="description" name="description">{{ old('description', $leadSource->description) }}</textarea>
            </div>

            <button type="submit" class="btn btn-success me-2">Update</button>
            <a href="{{ route('lead-sources.index') }}" class="btn btn-light">Back</a>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

<style>
  .required:after {
      content: " *";
      color: red;
  }
</style>
