@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
  .required:after {
    content: " *";
    color: red;
  }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Edit Document</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('documents.index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
          

          <div class="row">
            <br>
          </div>

          <div class="col-xl-12 col-md-12 col-sm-12 col-12">
            @if ($errors->any())
              <div class="alert alert-danger">
                <ul>
                  @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                  @endforeach
                </ul>
              </div><br />
            @endif
          </div>

          <form class="form-sample" action="{{ route('documents.update', $document->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
          <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
            @php $isReadOnly = $document->status === 'Renewed'; @endphp

            <div class="col-md-12">
              <div class="form-group row">
                <label class="col-sm-2 col-form-label required">Type</label>
                <div class="col-sm-9">
                  <select name="dms_type_id" class="form-control" {{ $isReadOnly ? 'disabled' : '' }}>
                    <option value="">Select Type</option>
                    @foreach($types as $type)
                      <option value="{{ $type->id }}" {{ $document->dms_type_id == $type->id ? 'selected' : '' }}>{{ $type->name }}</option>
                    @endforeach
                  </select>
                </div>
              </div>
            </div>

            <div class="col-md-12">
              <div class="form-group row">
                <label class="col-sm-2 col-form-label required">Reference No</label>
                <div class="col-sm-9">
                  <input type="text" name="reference_no" class="form-control" value="{{ $document->reference_no }}" {{ $isReadOnly ? 'readonly' : '' }}>
                </div>
              </div>
            </div>

            <div class="col-md-12">
              <div class="form-group row">
                <label class="col-sm-2 col-form-label required">Issue Date</label>
                <div class="col-sm-9">
                  <input type="date" name="issue_date" class="form-control" value="{{ $document->issue_date }}" {{ $isReadOnly ? 'readonly' : '' }}>
                </div>
              </div>
            </div>

            <div class="col-md-12">
              <div class="form-group row">
                <label class="col-sm-2 col-form-label">Expiry Date</label>
                <div class="col-sm-9">
                  <input type="date" name="expired_date" class="form-control" value="{{ $document->expired_date }}" {{ $isReadOnly ? 'readonly' : '' }}>
                </div>
              </div>
            </div>

            @if(!$isReadOnly)
            <div class="submitbutton">
              <button type="submit" class="btn btn-primary mb-2 submit">Update<i class="fas fa-save"></i></button>
            </div>
            @else
            <div class="alert alert-info col-md-12 mt-3">This document is renewed and cannot be edited.</div>
            @endif

          </form>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
