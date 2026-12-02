@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>New manual cost</h1><p>Opening cost for an item with no purchase, production or VAS</p></div>
        <div class="mz-right">@include('partials.back-link', ['url' => route('material-costs.index')])</div>
      </div>
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
      @if($errors->any())<div class="mz-alert err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
      <form class="mz-card" style="padding:18px" id="mcForm" action="{{ route('material-costs.store') }}" method="POST" autocomplete="off">
        @csrf
        
        <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
        @include('material-costs._form')
      </form>
    </div>
  </div>
</div>
@endsection
@section('script')
@stack('mcf-script')
@endsection
