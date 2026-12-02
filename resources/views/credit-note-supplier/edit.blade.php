@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz cn">
      <div class="mz-hero">
        <div><h1>Confirm supplier credit note {{ $creditNote->invoice_no }}</h1><p>Confirming posts the note and applies the settlement below in the same step</p></div>
        <div class="mz-right">@include('partials.back-link', ['url' => route('credit-note-supplier.index')])</div>
      </div>
      @if(session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
      @if($errors->any())<div class="mz-alert err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
      @include('credit-note-supplier._form', ['creditNote' => $creditNote])
    </div>
  </div>
</div>
@endsection
@section('script')
@stack('scn-scripts')
@endsection
