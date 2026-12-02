@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('wms.partials-skin')
<div class="main-panel mz-panel wms-skin">
  <div class="content-wrapper">
    @include('wms.partials-nav', ['flash' => ['success', 'info', 'error'], 'flashErrors' => true])
    <div class="col-12 grid-margin createtable">
      <div class="card">
        <div class="card-body">

          <div class="row">
            <div class="col-md-12">
              <div class="wk-head"><h4 class="card-title">New Package Type</h4><div class="wk-back">@include('partials.back-link', ['url' => route('package-type.index')])</div></div>
            </div>
            <div class="col-md-6 heading">
              
            </div>
          </div>

          <form action="{{ route('package-type.store') }}" method="POST">
            @csrf
             <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
            <div class="form-group row">
              <label class="col-sm-2 col-form-label">Name</label>
              <div class="col-sm-9">
                <input type="text" class="form-control" name="name" required>
              </div>
            </div>

            <div class="form-group row">
              <label class="col-sm-2 col-form-label">Status</label>
              <div class="col-sm-9">
                <select class="form-control" name="status" required>
                  <option value="Active">Active</option>
                  <option value="Inactive">Inactive</option>
                </select>
              </div>
            </div>

            <button type="submit" class="btn btn-primary">Save</button>
          </form>

        </div>
      </div>
    </div>
  </div>
</div>
@endsection
