@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Create Lead Source</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('lead-sources.index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
          

          @if(session('success'))
              <div class="alert alert-success">{{ session('success') }}</div>
          @endif

          @if ($errors->any())
              <div class="alert alert-danger">
                  <ul>
                      @foreach ($errors->all() as $error)
                          <li>{{ $error }}</li>
                      @endforeach
                  </ul>
              </div>
          @endif
 <div class="col-md-12 text-right">
              
            </div>
          <form class="forms-sample" method="POST" action="{{ route('lead-sources.store') }}">
            @csrf
    <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

            <div class="form-group">
              <label for="source_name" class="required">Source Name</label>
              <input type="text" class="form-control" id="source_name" name="source_name" placeholder="Enter source name" value="{{ old('source_name') }}">
            </div>

            <div class="form-group">
              <label for="description">Description</label>
              <textarea class="form-control" id="description" name="description" placeholder="">{{ old('description') }}</textarea>
            </div>

            <button type="submit" class="btn btn-primary me-2">Submit</button>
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
