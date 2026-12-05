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

            {{-- (2026-12-05) who looks after it and when to be reminded --}}
            @if(\Illuminate\Support\Facades\Schema::hasColumn('dms_documents', 'owner_user_id'))
            <div class="col-md-12">
              <div class="form-group row">
                <label class="col-sm-2 col-form-label">Responsible</label>
                <div class="col-sm-4">
                  <select name="owner_user_id" class="form-control"><option value="">–</option>@foreach(\App\Models\User::where('store_id', auth()->user()->store_id)->orderBy('name')->get(['id', 'name']) as $u)<option value="{{ $u->id }}" @selected(old('owner_user_id', auth()->id()) == $u->id)>{{ $u->name }}</option>@endforeach</select>
                </div>
                <label class="col-sm-2 col-form-label">Remind days before</label>
                <div class="col-sm-3"><input type="number" name="remind_days" min="1" max="365" class="form-control" placeholder="30" value="{{ old('remind_days') }}"></div>
              </div>
            </div>
            @endif

            <div class="col-md-12">
              <div class="form-group row">
                <label class="col-sm-2 col-form-label required">Upload Files</label>
                <div class="col-sm-9">
                  <input type="file" name="files[]" id="dmsFiles" class="form-control" multiple required>
                  {{-- (2026-12-05) say it before uploading, instead of the server's "413 Content Too Large" page --}}
                  <small class="text-muted d-block mt-1">Up to 20 MB per file, 60 MB in total. Photos and large PDFs are compressed automatically.</small>
                  <small class="d-block mt-1" id="dmsFilesErr" style="color:#dc2626;display:none"></small>
                </div>
              </div>
            </div>

            <div class="submitbutton">
              <button type="submit" class="btn btn-primary mb-2 submit">Submit <i class="fas fa-save"></i></button>
            </div>

          </form>
          <script>
            (function () {
              var inp = document.getElementById('dmsFiles'), err = document.getElementById('dmsFilesErr'), form = inp.form;
              var MB = 1024 * 1024, PER = 20 * MB, TOTAL = 60 * MB;
              function check() {
                var big = [], tot = 0;
                Array.prototype.forEach.call(inp.files || [], function (f) { tot += f.size; if (f.size > PER) big.push(f.name + ' (' + (f.size / MB).toFixed(1) + ' MB)'); });
                var msg = big.length ? 'Too large (max 20 MB each): ' + big.join(', ')
                        : (tot > TOTAL ? 'Files total ' + (tot / MB).toFixed(1) + ' MB: upload at most 60 MB at a time.' : '');
                err.textContent = msg; err.style.display = msg ? 'block' : 'none';
                return !msg;
              }
              inp.addEventListener('change', check);
              form.addEventListener('submit', function (e) { if (!check()) { e.preventDefault(); e.stopImmediatePropagation(); } }, true);
            })();
          </script>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
