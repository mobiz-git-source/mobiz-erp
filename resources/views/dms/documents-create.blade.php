@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
  .required:after {
    content:" *";
    color: red;
  }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>New document</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('documents.index')])</div></div>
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
            @if(session('error'))
    <div class="alert alert-danger">
        {{ session('error') }}
    </div>
@endif

          </div>

          <form action="{{ route('documents.store') }}" method="POST" enctype="multipart/form-data" class="form-sample">
            @csrf
<input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
            <div class="col-md-12">
              <div class="form-group row">
                <label class="col-sm-2 col-form-label required">Type</label>
                <div class="col-sm-9">
                  <select class="form-control" name="dms_type_id" required>
                    <option value="">Select Type</option>
                    @foreach($types as $type)
                      <option value="{{ $type->id }}">{{ $type->name }}</option>
                    @endforeach
                  </select>
                </div>
              </div>
            </div>

            <div class="col-md-12">
              <div class="form-group row">
                <label class="col-sm-2 col-form-label required">Reference No</label>
                <div class="col-sm-9">
                  <input type="text" name="reference_no" class="form-control" placeholder="Reference Number" required>
                </div>
              </div>
            </div>

            <div class="col-md-12">
              <div class="form-group row">
                <label class="col-sm-2 col-form-label required">Issue Date</label>
                <div class="col-sm-9">
                  <input type="date" name="issue_date" class="form-control" required>
                </div>
              </div>
            </div>

            <div class="col-md-12">
              <div class="form-group row">
                <label class="col-sm-2 col-form-label">Expiry Date</label>
                <div class="col-sm-9">
                  <input type="date" name="expired_date" class="form-control">
                </div>
              </div>
            </div>

            <div class="col-md-12">
              <div class="form-group row">
                <label class="col-sm-2 col-form-label required">Upload Files</label>
                <div class="col-sm-9">
                  <input type="file" name="files[]" class="form-control" multiple required>
                </div>
              </div>
            </div>

            <div class="submitbutton">
              <button type="submit" class="btn btn-primary mb-2 submit">Submit <i class="fas fa-save"></i></button>
            </div>

          </form>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
