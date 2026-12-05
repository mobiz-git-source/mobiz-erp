@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
  .required:after {
    content:" *";
    color: red;
  }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Attach files · {{ $document->type->name ?? '' }}</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('documents.index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
           
                  
                        
                    
                    <div class="row">
                    <br>
                   </div>
                
                  <div class="col-xl-12 col-md-12 col-sm-12 col-12">
           
          @if ($errors->any())
          <div class="alert alert-danger">
            <ul>
              @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div><br />
          @endif
          
        </div>

    

   

    <form action="{{ route('documents.attachFiles', $document->id) }}" method="POST" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
<input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
        <div class="col-lg-6 mb-3">
            <label>Upload Files</label>
            <input type="file" name="files[]" class="form-control" multiple required>
            <small class="text-muted d-block mt-1">Up to 20 MB per file. Photos and large PDFs are compressed automatically.</small>
        </div>

        <button type="submit" class="btn btn-success">Upload</button>
    </form>
    </div>
              </div>
            </div>
          </div>
            </div>
@endsection
