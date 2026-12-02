@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Document Attachments</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                    
    <h4>Attachments for Document: {{ $document->reference_no }}</h4>
    @if($document->attachments->count())
    <ul class="list-group">
        @foreach ($document->attachments as $file)
        <li class="list-group-item">
            <a href="{{ asset('storage/documentsattachment/' . $file->file_path) }}" target="_blank">{{ $file->file_path }}</a>
        </li>
        @endforeach
    </ul>
    @else
    <p>No attachments found.</p>
    @endif
    </div>


</div>
</div>
</div>
</div>
</div>
@endsection
