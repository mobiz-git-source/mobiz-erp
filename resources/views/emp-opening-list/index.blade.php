@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); content and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Employee Opening List</h1></div><div class="mz-right mz-hero-acts"></div></div>
      <div class="skin-plain">
    

    <div class="card shadow-lg p-4 mt-3">
        @if(session('message'))
            <div class="alert alert-info">{{ session('message') }}</div>
        @endif

        <form action="{{ route('emp-opening.show') }}" method="POST" target="_blank">
            @csrf

            <div class="row g-3 align-items-end">
                <div class="col-md-6">
                    <label class="form-label">Employee</label>
                    <select id="employee_id" name="employee_id" class="form-control employee-select">
                        <option value="">All Employees</option>
                        @foreach($employees as $employee)
                            <option value="{{ $employee->id }}">{{ $employee->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label">Report Type</label>
                    <select name="report_type" class="form-control">
                        <option value="detailed">Detailed Report</option>
                        <option value="summary">Summary Report</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary w-100">
                        Generate
                    </button>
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
        $('.employee-select').select2({
            placeholder: 'Select Employee (Optional)',
            allowClear: true,
            width: '100%'
        });
    });
</script>

<style>
    .form-label {
        margin-bottom: 0.25rem !important;
    }
    
    .select2-container--default .select2-selection--single {
        height: 46px !important;
        padding: 0.375rem 0.75rem !important;
        line-height: 1.5 !important;
        border-radius: 0.25rem;
        border: 1px solid #ced4da;
        display: flex !important;
        align-items: center !important;
    }
    
    .select2-container--default .select2-selection__rendered {
        line-height: 1.5 !important;
        padding-left: 0 !important;
    }
    
    .select2-container--default .select2-selection__arrow {
        height: 100% !important;
        top: 0 !important;
        right: 0.75rem !important;
    }
</style>
@endsection