@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); content and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Sales Executive Summary Report</h1></div><div class="mz-right mz-hero-acts"></div></div>
      <div class="skin-plain">
    

    <div class="card shadow-lg p-4 mt-3">
        @if(session('message'))
            <div class="alert alert-info">{{ session('message') }}</div>
        @endif

        <form action="{{ route('salesman-summary.show') }}" method="POST" target="_blank">
            @csrf

            <div class="row g-3 align-items-end">
                <div class="col-md-2">
                    <label class="form-label">Year</label>
                    <select name="year" class="form-control" required>
                        @foreach($years as $y)
                            <option value="{{ $y }}" {{ $y == date('Y') ? 'selected' : '' }}>
                                {{ $y }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label">Month</label>
                    <select name="month" class="form-control" required>
                        @foreach($months as $key => $monthName)
                            <option value="{{ $key }}" {{ $key == date('n') ? 'selected' : '' }}>
                                {{ $monthName }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label">Report Type</label>
                    <select name="report_type" class="form-control" id="report_type" required>
                        <option value="sales_executive" selected>Sales Executive</option>
                        <option value="route">Route</option>
                    </select>
                </div>

                <div class="col-md-3" id="sales_executive_div">
                    <label class="form-label">Sales Executive</label>
                    <select name="salesman_id" class="form-control salesman-select">
                        <option value="">All Sales Executive</option>
                        @foreach($salesmen as $salesman)
                            <option value="{{ $salesman->id }}">{{ $salesman->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3" id="route_div" style="display: none;">
                    <label class="form-label">Route</label>
                    <select name="route_id" class="form-control route-select">
                        <option value="">All Routes</option>
                        @foreach($routes as $route)
                            <option value="{{ $route->id }}">{{ $route->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fa fa-search"></i> Generate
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
        $('.salesman-select').select2({
            placeholder: 'Select Sales Executive (Optional)',
            allowClear: true,
            width: '100%'
        });

        $('.route-select').select2({
            placeholder: 'Select Route (Optional)',
            allowClear: true,
            width: '100%'
        });

        // Toggle between Sales Executive and Route
        $('#report_type').on('change', function() {
            if ($(this).val() == 'sales_executive') {
                $('#sales_executive_div').show();
                $('#route_div').hide();
                // Reset route select
                $('.route-select').val('').trigger('change');
            } else {
                $('#sales_executive_div').hide();
                $('#route_div').show();
                // Reset salesman select
                $('.salesman-select').val('').trigger('change');
            }
        });

        // Trigger change on load to set initial state
        $('#report_type').trigger('change');
    });
</script>

<style>
    .form-label {
        margin-bottom: 0.25rem !important;
        font-weight: 500;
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
    
    /* Make all selects same height */
    .form-control {
        height: 46px !important;
    }
</style>
@endsection