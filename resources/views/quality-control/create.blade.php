@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('quality-control.partials.qc-style')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz qc">
      <div class="mz-hero">
        <div><h1>New QC inspection</h1><p>Record the checklist results and the decision for a received or produced lot</p></div>
        <div class="mz-right">@include('partials.back-link', ['url' => route('quality-control.index')])</div>
      </div>
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
      @if($errors->any())<div class="mz-alert err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
      @if(old('source', ($prefill ?? [])['source'] ?? '') === 'recycle')
        <div class="mz-alert ok">QC for recycled material from <b>{{ old('reference', ($prefill ?? [])['reference'] ?? '') }}</b>. Approve to let it into stock when the recycle is confirmed; Rejected keeps it out (its value is written off). Supplier and country are not needed.</div>
      @endif
      @include('quality-control.partials.qc-form', ['qc' => null])
    </div>
  </div>
</div>
@endsection
@section('script')
@stack('qc-scripts')
@endsection
