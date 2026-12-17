@extends('layouts.layout')
@section('content')
{{-- (2026-12-17) fields and rules in service-types/_form (shared by create and edit) --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Edit expense type</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('expense-type.index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
          @if ($errors->any())
            <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
          @endif
          @if (session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
          @if (session('info'))<div class="alert alert-info">{{ session('info') }}</div>@endif
          <form action="{{ route('expense-type.update', $serviceType->id) }}" method="post">
            {{ csrf_field() }}
            @method('PUT')
            <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
            @include('service-types._form')
            <div class="submitbutton">
              <button type="submit" class="btn btn-primary mb-2 submit">Update <i class="fas fa-save"></i></button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
