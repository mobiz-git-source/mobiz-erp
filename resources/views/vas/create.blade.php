{{-- resources/views/vas/create.blade.php --}}
@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
@include('production.partials.pf-style')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>New VAS</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body prod-form vas-form">
                    @include('vas._form', ['vas' => null])
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
@section('script')
    @include('vas._form-script', ['vas' => null])
@endsection
