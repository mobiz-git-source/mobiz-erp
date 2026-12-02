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
      <div class="mz-hero"><div><h1>Edit Factory Overhead</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('factory.overheads.index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
          
          
          <div class="row">
            <br>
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
          
          @if($overhead->trashed())
            <div class="alert alert-warning">
              <i class="mdi mdi-alert-circle-outline"></i> 
              This overhead is currently deleted. Saving will restore it.
            </div>
          @endif
          
          <form class="form-sample" action="{{ route('factory.overheads.update', $overhead->id) }}" method="post">
            @csrf
            @method('PUT')
            <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
            <div class="row">
              <div class="col-md-12">
                <div class="form-group row">
                  <label class="col-sm-2 col-form-label required">Overhead Name</label>
                  <div class="col-sm-9">
                    <input type="text" class="form-control" placeholder="Enter overhead name" 
                           name="overhead_name" required value="{{ old('overhead_name', $overhead->overhead_name) }}" />
                  </div>
                </div>
              </div>
              
              <div class="col-md-12">
                <div class="form-group row">
                  <label class="col-sm-2 col-form-label required">Status</label>
                  <div class="col-sm-9">
                    <select class="form-control form-control-lg" id="is_active" name="is_active" required>
                      <option value="1" {{ old('is_active', $overhead->is_active) == 1 ? 'selected' : '' }}>Active</option>
                      <option value="0" {{ old('is_active', $overhead->is_active) == 0 ? 'selected' : '' }}>Inactive</option>
                    </select>
                  </div>
                </div>
              </div>
            </div>
            
            <div class="submitbutton">
              <button type="submit" class="btn btn-primary mb-2 submit">
                Update <i class="mdi mdi-content-save"></i>
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
  $(document).ready(function() {
    // Auto-hide warning alert after 10 seconds
    setTimeout(function() {
      $('.alert-warning').alert('close');
    }, 10000);
  });
</script>
@endsection