@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Edit {{ 'MC-'.$materialCost->id }}</h1><p>Manual opening cost</p></div>
        <div class="mz-right">@include('partials.back-link', ['url' => route('material-costs.index')])</div>
      </div>
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
      @if(!empty($used))<div class="mz-alert" style="background:#fff7e6;color:#b45309;border:1px solid #f3dcaa">Posted sales / productions / VAS have used this item's cost. Saving a change to the item, unit, date or cost recalculates them in the background.</div>@endif
      @if($errors->any())<div class="mz-alert err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
      <form class="mz-card" style="padding:18px" id="mcForm" action="{{ route('material-cost.update', $materialCost->id) }}" method="POST" autocomplete="off">
        @csrf
        @method('PUT')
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
