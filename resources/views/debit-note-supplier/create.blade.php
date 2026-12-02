@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz cn">
      <div class="mz-hero">
        <div><h1>New supplier debit note</h1><p>Saved as a draft; it is posted (and any settlement applied) when it is confirmed</p></div>
        <div class="mz-right">@include('partials.back-link', ['url' => route('supplier-debit-note.index')])</div>
      </div>
      @if(session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
      @if($errors->any())<div class="mz-alert err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
      @include('debit-note-supplier._form', ['debitNote' => null])
    </div>
  </div>
</div>
@endsection
@section('script')
@stack('sdn-scripts')
@endsection
