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
  .form-row {
    margin-bottom: 15px;
  }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>New salesman opening cash</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('salesman-opening-cash.index')])</div></div>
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

          <form class="form-sample" action="{{ route('salesman-opening-cash.store') }}" method="post" id="openingCashForm">
            @csrf
 <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
            <div class="row form-row">
              <div class="col-md-6">
                <div class="form-group">
                  <label class="required">User</label>
                  <select class="form-control searchable-dropdown" id="user_id" name="user_id" required>
                    <option value="">Select User</option>
                    @foreach($user as $u)
                    <option value="{{ $u->id }}" {{ old('user_id') == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                    @endforeach
                  </select>
                </div>
              </div>

              <div class="col-md-6">
                <div class="form-group">
                  <label class="required">Opening Cash</label>
                  <input type="number" class="form-control" placeholder="Opening Cash Amount" id="opening_cash" name="opening_cash" step="0.01" min="0.01" required value="{{ old('opening_cash') }}" />
                </div>
              </div>
            </div>

            <div class="row form-row">
              <div class="col-md-12">
                <div class="form-group">
                  <label>Remarks</label>
                  <input type="text" class="form-control" placeholder="Optional remarks" id="remarks" name="remarks" value="{{ old('remarks') }}" />
                </div>
              </div>
            </div>

            <div class="row mt-4">
              <div class="col-md-12 submitbutton text-lefy">
                <button type="submit" class="btn btn-primary mb-2 submit">
                  Submit <i class="fas fa-save ml-2"></i>
                </button>
                <a href="{{ route('salesman-opening-cash.index') }}" class="btn btn-light mb-2 ml-2">
                  Cancel
                </a>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

@endsection

@section('script')
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>

<script>
  $(document).ready(function() {
    $('.searchable-dropdown').select2({
      placeholder: "Select a user",
      allowClear: true
    });
  });
</script>
@endsection
