@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Edit · {{ $lead->name }}</h1><p>Lead #{{ $lead->id }} · created {{ sys_date($lead->created_at) }}</p></div>
        <div class="mz-right">@include('partials.back-link', ['url' => route('leads.show', $lead->id)])</div>
      </div>

      @if($errors->any())<div class="mz-alert err"><b>Please check:</b><ul style="margin:4px 0 0 18px">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif

      <form id="leadForm" method="POST" action="{{ route('leads.update', $lead->id) }}" autocomplete="off">
        @csrf
        @method('PUT')
        <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
        @include('lead._form', ['lead' => $lead])
      </form>
    </div>
  </div>
</div>
@endsection
