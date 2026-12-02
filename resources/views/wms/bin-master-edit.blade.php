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
              <div class="wk-head"><h4 class="card-title">Edit Bin</h4><div class="wk-back">@include('partials.back-link', ['url' => route('binmaster.index')])</div></div>
            </div>
            <div class="col-md-6 heading">
              
            </div>
          </div>

          <form class="form-sample" action="{{ route('binmaster.update', $bin->id) }}" method="post">
            @csrf
           <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
            <div class="row">

              <div class="col-md-12">
                <div class="form-group row">
                  <label class="col-sm-2 col-form-label required">Name</label>
                  <div class="col-sm-9">
                    <input type="text" class="form-control" name="name" value="{{ old('name', $bin->name) }}" required>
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
                        <option value="{{ $warehouse->id }}" {{ $bin->parent_id == $warehouse->id ? 'selected' : '' }}>
                          {{ $warehouse->name }}
                        </option>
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
                      <option value="1" {{ $bin->status == 1 ? 'selected' : '' }}>Active</option>
                      <option value="0" {{ $bin->status == 0 ? 'selected' : '' }}>Deactive</option>
                    </select>
                  </div>
                </div>
              </div>

            </div>

            <div class="submitbutton">
              <button type="submit" class="btn btn-primary mb-2 submit">
                Update <i class="fas fa-save"></i>
              </button>
            </div>
          </form>

        </div>
      </div>
    </div>
  </div>
</div>
@endsection
