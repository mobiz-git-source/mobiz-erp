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

          <div class="wk-head"><h4 class="card-title">Edit Package Type</h4><div class="wk-back">@include('partials.back-link', ['url' => route('package-type.index')])</div></div>

          <form action="{{ route('package-type.update', $packageType->id) }}" method="POST">
            @csrf
            @method('PUT')
 <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
            <div class="form-group row">
              <label class="col-sm-2 col-form-label">Name</label>
              <div class="col-sm-9">
                <input type="text" class="form-control" name="name" value="{{ $packageType->name }}" required>
              </div>
            </div>

            <div class="form-group row">
              <label class="col-sm-2 col-form-label">Status</label>
              <div class="col-sm-9">
                <select class="form-control" name="status" required>
                  <option value="Active" {{ $packageType->status == 'Active' ? 'selected' : '' }}>Active</option>
                  <option value="Inactive" {{ $packageType->status == 'Inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
              </div>
            </div>

            <button type="submit" class="btn btn-success">Update</button>
          </form>

        </div>
      </div>
    </div>
  </div>
</div>
@endsection
