@extends('layouts.layout')
@section('content')
{{-- (2026-11-18) page refused by App\Http\Middleware\MenuAccess --}}
@include('partials.mz-style')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-card" style="max-width:560px;margin:40px auto;padding:28px;text-align:center">
        <div style="font-size:42px;line-height:1;color:#b91c1c"><i class="mdi mdi-lock-outline"></i></div>
        <h2 style="margin:10px 0 6px;font-weight:800">No access</h2>
        <p style="color:#4b5563">{{ $message }}</p>
        {{-- (2026-11-22) the page address is internal: not shown here (it is still in the access log) --}}
        <a class="mz-hb" href="{{ \App\Http\Controllers\MobizErpController::homeUrl() }}" style="display:inline-flex;margin-top:8px">Go home</a>
      </div>
    </div>
  </div>
</div>
@endsection
