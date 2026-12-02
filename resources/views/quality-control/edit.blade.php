@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('quality-control.partials.qc-style')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz qc">
      <div class="mz-hero">
        <div><h1>Edit QC {{ $qc->qc_number }}</h1><p>Changes are saved on this record; the printed form follows its date and location</p></div>
        <div class="mz-right">@include('partials.back-link', ['url' => route('quality-control.show', $qc->id)])</div>
      </div>
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
      @if($errors->any())<div class="mz-alert err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
      @include('quality-control.partials.qc-form', ['qc' => $qc])
    </div>
  </div>
</div>
@endsection
@section('script')
@stack('qc-scripts')
@endsection
