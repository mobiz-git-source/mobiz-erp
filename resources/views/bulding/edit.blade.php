@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Edit building</h1><p>{{ $bulding->name ?? '' }} · details and documents</p></div><div class="mz-right">@include('partials.back-link', ['url' => route('bulding.index')])</div></div>
@if ($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Validation Error!</strong>
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Error!</strong> {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <strong>Success!</strong> {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif
      <div class="mz-card">
        <div class="card-body p-4">
            <form action="{{ route('bulding.update', $bulding->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                        <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

                @include('bulding.partials.form', ['bulding' => $bulding, 'docTypes' => $docTypes])

                <div class="d-flex justify-content-end gap-2 mt-4">
                    <a href="{{ route('bulding.index') }}" class="btn btn-outline-secondary rounded-pill px-4">Cancel</a>
                    <button type="submit" class="btn btn-primary rounded-pill px-4">
                        <i class="fa fa-save me-2"></i>Update Building
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
  </div>
</div>
@endsection