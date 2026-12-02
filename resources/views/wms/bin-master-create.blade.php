@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('wms.partials-skin')
<style>
  .required:after {
    content:" *";
    color: red;
  }
</style>

<div class="main-panel mz-panel wms-skin">
  <div class="content-wrapper">
    @include('wms.partials-nav', ['flash' => ['success', 'info', 'error']])
    <div class="col-12 grid-margin createtable">
      <div class="card">
        <div class="card-body">

          <div class="row">
            <div class="col-md-12">
              <div class="wk-head"><h4 class="card-title">New Bin</h4><div class="wk-back">@include('partials.back-link', ['url' => route('binmaster.index')])</div></div>
            </div>
            <div class="col-md-6 heading">
              
            </div>
          </div>

          @if ($errors->any())
            <div class="alert alert-danger">
              <ul>
                @foreach ($errors->all() as $error)
                  <li>{{ $error }}</li>
                @endforeach
              </ul>
            </div>
          @endif

          <form class="form-sample" action="{{ route('binmaster.store') }}" method="post">
            @csrf
            <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
            <div class="row">

              <div class="col-md-12">
                <div class="form-group row">
                  <label class="col-sm-2 col-form-label required">Name</label>
                  <div class="col-sm-9">
                    <input type="text" class="form-control" placeholder="Bin Name" name="name" required value="{{ old('name') }}">
                  </div>
                </div>
              </div>

              <div class="col-md-12">
                <div class="form-group row">
                  <label class="col-sm-2 col-form-label required">Warehouse</label>
                  <div class="col-sm-9">
                    <select class="form-control form-control-lg" name="parent_id" required>
                      <option value="">Select Warehouse</option>
                      @foreach($warehouses as $warehouse)
                        <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                      @endforeach
                    </select>
                  </div>
                </div>
              </div>

              <div class="col-md-12">
                <div class="form-group row">
                  <label class="col-sm-2 col-form-label required">Status</label>
                  <div class="col-sm-9">
                    <select class="form-control form-control-lg" name="status" required>
                      <option value="1">Active</option>
                      <option value="0">Deactive</option>
                    </select>
                  </div>
                </div>
              </div>

            </div>

            <div class="submitbutton">
              <button type="submit" class="btn btn-primary mb-2 submit">
                Submit <i class="fas fa-save"></i>
              </button>
            </div>
          </form>

        </div>
      </div>
    </div>
  </div>
</div>
@endsection
