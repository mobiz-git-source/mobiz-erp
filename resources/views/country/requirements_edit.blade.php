@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<style>
    .required:after { content: " *"; color: red; }

    textarea {
        resize: both;
        min-height: 100px;
    }

    .form-group { margin-bottom: 1.5rem; }

    @media (max-width: 768px) {
        .col-form-label { margin-bottom: 0.5rem; }
    }

    .country-chip {
        display: inline-block;
        padding: .35rem .8rem;
        background: #e9f2ff;
        color: #0d6efd;
        border-radius: 20px;
        font-weight: 600;
        font-size: .9rem;
    }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Country requirements</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('country.requirements.index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">

                    

                    <div class="row">
                        <div class="col-12"><hr></div>
                    </div>

                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if($message = Session::get('error'))
                        <div class="alert alert-danger"><p class="mb-0">{{ $message }}</p></div>
                    @endif

                    <form class="form-sample"
                          action="{{ route('country.requirements.update', $country->id) }}"
                          method="post"
                          enctype="multipart/form-data">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

                        <div class="row">

                            {{-- Time Frame --}}
                            <div class="col-md-12">
                                <div class="form-group row align-items-center">
                                    <label class="col-sm-2 col-form-label">Time Frame</label>
                                    <div class="col-sm-10">
                                        <input type="text"
                                               class="form-control"
                                               name="time_frame"
                                               placeholder="Enter time frame (e.g. 5-7 business days)"
                                               value="{{ old('time_frame', $country->time_frame) }}">
                                    </div>
                                </div>
                            </div>

                            {{-- Payment Terms --}}
                            <div class="col-md-12">
                                <div class="form-group row">
                                    <label class="col-sm-2 col-form-label">Payment Terms</label>
                                    <div class="col-sm-10">
                                        <textarea name="payment_terms"
                                                  class="form-control"
                                                  rows="4"
                                                  placeholder="Enter payment terms"
                                                  style="resize: both; overflow: auto;">{{ old('payment_terms', $country->payment_terms) }}</textarea>
                                    </div>
                                </div>
                            </div>

                            {{-- Required Documents --}}
                            <div class="col-md-12">
                                <div class="form-group row">
                                    <label class="col-sm-2 col-form-label">Required Documents</label>
                                    <div class="col-sm-10">
                                        <textarea name="required_documents"
                                                  class="form-control"
                                                  rows="4"
                                                  placeholder="Enter required documents (one per line)"
                                                  style="resize: both; overflow: auto;">{{ old('required_documents', $country->required_documents) }}</textarea>
                                        <small class="text-muted">Tip: put one document per line.</small>
                                    </div>
                                </div>
                            </div>

                        </div>

                        <div class="row">
                            <div class="col-12 text-end">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Update
                                </button>
                                <a href="{{ route('country.requirements.index') }}" class="btn btn-secondary">
                                    <i class="fas fa-times"></i> Cancel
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
<script>
    // Auto-resize textareas on load and on input
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('textarea').forEach(function (ta) {
            ta.style.height = 'auto';
            ta.style.height = ta.scrollHeight + 'px';
            ta.addEventListener('input', function () {
                this.style.height = 'auto';
                this.style.height = this.scrollHeight + 'px';
            });
        });
    });
</script>
@endsection