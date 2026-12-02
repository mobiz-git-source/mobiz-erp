@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('wms.partials-skin')

<style>
    .select2-container {
        width: 100% !important;
    }
    .select2-container .select2-selection--single {
        height: 38px;
        line-height: 38px;
    }
</style>

<div class="main-panel mz-panel wms-skin">
    <div class="content-wrapper">
    @include('wms.partials-nav')
        <div class="col-12 grid-margin createtable">
            <div class="card">
                <div class="card-body">
                    <div class="wk-head"><h4 class="card-title">Edit Charge Master</h4><div class="wk-back">@include('partials.back-link', ['url' => route('charge-masters.index')])</div></div>
@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

@if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif
 @if ($errors->any())
          <div class="alert alert-danger">
            <ul>
              @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div><br />
          @endif
                    <form action="{{ route('charge-masters.update', $charge->id) }}" method="post" enctype="multipart/form-data">
                        @csrf
                         @method('PUT')
                            <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

                        <!-- Name -->
                        <div class="col-md-12">
                            <div class="form-group row">
                                <label class="col-sm-2 col-form-label required">Charge Name:</label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="name" value="{{ old('name', $charge->name) }}" required />
                                </div>
                            </div>
                        </div>

                        <!-- GL Account -->
                        <div class="col-md-12">
                            <div class="form-group row">
                                <label class="col-sm-2 col-form-label required">GL Account:</label>
                                <div class="col-sm-9">
                                    <select name="gl_id" class="form-control select2" id="gl_id" required>
                                        <option value="">-- Select GL Account --</option>
                                        @foreach($accounts as $account)
                                            <option value="{{ $account->id }}" {{ $charge->gl_id == $account->id ? 'selected' : '' }}>
                                                {{ $account->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Submit -->
                        <div class="submitbutton mt-4">
                            <button type="submit" class="btn btn-primary">
                                Update <i class="fas fa-save"></i>
                            </button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>

<!-- jQuery + Select2 -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function() {
        $('#gl_id').select2({
            placeholder: "-- Select GL Account --",
            allowClear: true
        });
    });
</script>

@endsection
