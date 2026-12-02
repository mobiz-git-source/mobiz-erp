@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); content and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Import Attendance</h1></div><div class="mz-right mz-hero-acts"></div></div>
      <div class="skin-plain">
    <h2>Import Attendance Excel</h2>
@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

@if(session('warning'))
    <div class="alert alert-warning">{!! session('warning') !!}</div>
@endif

    <form action="{{ route('attendance.import') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="form-group">
            <label for="file">Select Excel File:</label>
            <input type="file" name="file" class="form-control" required>
        </div>
        <button class="btn btn-primary mt-2" type="submit">Import</button>
        <label>Excel Format : S.No, Name, Date, Shift, In Time, Out Time</label>
    </form>
</div>
    </div>
  </div>
</div>
@endsection
