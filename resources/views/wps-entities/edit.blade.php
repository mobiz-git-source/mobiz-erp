@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Edit WPS Entity</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
          

          <form action="{{ route('wps-entities.update', $wpsEntity->id) }}" method="POST">
            @csrf
            @method('PUT')
 <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
            <div class="mb-3">
              <label>Name</label>
              <input type="text" name="name" class="form-control" value="{{ $wpsEntity->name }}" required>
            </div>

            <div class="mb-3">
              <label>Description</label>
              <input type="text" name="description" class="form-control" value="{{ $wpsEntity->description }}" required>
            </div>

          

            <div class="text-end">
              <button type="submit" class="btn btn-primary">Update</button>
              <a href="{{ route('wps-entities.index') }}" class="btn btn-light">Cancel</a>
            </div>
          </form>

        </div>
      </div>
    </div>
  </div>
</div>

@endsection
