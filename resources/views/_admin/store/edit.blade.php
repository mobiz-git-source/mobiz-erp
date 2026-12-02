@extends('admin::layouts.layout')
@section('content')
{{-- (2026-12-01) sections instead of one long list: see store/_form --}}
<div class="main-panel">
  <div class="content-wrapper">
    @include('admin::store._form', ['s' => $store])
  </div>
</div>
@endsection
