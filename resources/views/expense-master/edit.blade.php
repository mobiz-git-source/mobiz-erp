@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Edit expense type · {{ $expenseMaster->name }}</h1><p>The expense head salesmen pick, and the GL account it posts to when approved</p></div>
        <div class="mz-right">@include('partials.back-link', ['url' => route('expense-master.index')])</div>
      </div>
      @if($message = Session::get('error'))<div class="mz-alert err">{{ $message }}</div>@endif
      @if($message = Session::get('success'))<div class="mz-alert ok">{{ $message }}</div>@endif
      @if ($errors->any())
        <div class="mz-alert err"><b>Please check:</b><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
      @endif
      <div class="mz-card">
        <form action="{{ route('expense-master.update', $expenseMaster->id) }}" method="post">
          @csrf
          @method('PUT')
          <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
          @include('expense-master._form')
        </form>
      </div>
    </div>
  </div>
</div>
@endsection
