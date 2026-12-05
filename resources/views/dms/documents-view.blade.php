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
      <div class="mz-hero"><div><h1>Document files · {{ $document->type->name ?? '' }}</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('documents.index')])</div></div>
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

    

    <table class="table table mt-3">
        <thead>
            <tr>
                <th>File Name</th>
                <!-- <th>Preview (if Image)</th> -->
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
    @foreach($document->details as $file)
    <tr>
        <td>
            <a href="{{ asset('storage/documents/' . $file->file_path) }}" target="_blank">
                {{ preg_replace('/^\\d+-[a-z0-9]{6}-/', '', $file->file_path) }}
            </a>
        </td>
        <td>
            <form action="{{ route('documents.file.remove', $file->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to remove this file?');">
                @csrf
                @method('DELETE')
                <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
                <button type="submit" class="btn btn-danger btn-sm">Remove</button>
            </form>
        </td>
    </tr>
    @endforeach
</tbody>

    </table>

    </div>
              </div>
            </div>
          </div>
            </div>
@endsection
