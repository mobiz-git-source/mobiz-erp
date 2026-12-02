
@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Payroll List</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     
 <div class="col-6 text-end">
    <a href="{{ route('payroll.export') }}" class="btn btn-success btn-sm">
        <i class="fa fa-file-excel-o"></i> Export Excel
    </a>
</div>
            @if ($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Validation Error!</strong>
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Error!</strong> {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <strong>Success!</strong> {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif
                 
                  <p class="card-description">
                
                  </p>
                  <div class="table-responsive">
                    <table class="table table-hover" id="value-table">
                      <thead>
                        <tr>
                        <th>#</th>
            <th>Name</th>
           
            <th>Type</th>
            <th>Supplier</th>
            <th>Department</th>
            <th>Designation</th>
            <th>Status</th>
            <th>Actions & From Date</th>
                        </tr>
                      </thead>
                      
                      
                      <tbody>
                @forelse($payrolls as $index => $payroll)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                <td>{{ $payroll->name }}</td>
             
                <td>{{ $payroll->type }}</td>
                <td>{{ $payroll->supplier->name ?? 'Employee' }}</td>
           <td>{{ $payroll->department?->name ?? 'N/A' }}</td>
<td>{{ $payroll->designation?->name ?? 'N/A' }}</td>
                <td>{{ $payroll->status }}</td>
                        <td>
                    <form action="{{ route('payroll.toggleStatus', $payroll->id) }}" method="POST" class="d-flex">
                        @csrf
@php
    $latestHistory = \App\Models\PayrollMasterHistory::where('employee_id', $payroll->id)
                        ->orderBy('effective_date','desc')
                        ->first();

    if($latestHistory){
        $minDate = \Carbon\Carbon::parse($latestHistory->effective_date)->addDay()->format('Y-m-d');
    } elseif($payroll->contract_start_date){
        $minDate = \Carbon\Carbon::parse($payroll->contract_start_date)->addDay()->format('Y-m-d');
    } else {
        $minDate = '';
    }
@endphp

<input type="date"
       name="from_date"
       class="form-control form-control-sm me-2 date-input"
       min="{{ $minDate }}"
       data-min-date="{{ $minDate }}"
       required>                        
                        @if($payroll->status == 'Active')
                            <button type="submit" name="action" value="in_active" class="btn btn-primary btn-sm">
                                In Active
                            </button>
                        @else
                            <button type="submit" name="action" value="active" class="btn btn-warning btn-sm">
                                Active
                            </button>
                        @endif
                    </form>
                </td>
                    </tr>
                @empty
                   
                @endforelse
            </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>
            </div>
            </div>
            
@endsection
@section('script')
<script>
    $(document).ready( function () {
    $('#value-table').DataTable();
       let minDate = $(this).data('min-date');
    let selectedDate = $(this).val();

    if (minDate && selectedDate && selectedDate <= minDate) {
        alert("You cannot select this date. Please select a date after " + minDate);
        $(this).val('');
    }
    // Add this to your existing script section
$('.date-input').on('focus', function() {
    const minDate = $(this).data('min-date');
    if (minDate) {
        // This will make all dates before minDate unselectable
        $(this).attr('min', minDate);
        
        // For browsers that support it, this will disable past dates
        $(this).prop('min', minDate);
    }
});

// Prevent manual entry of invalid dates
$('.date-input').on('input', function() {
    const selectedDate = $(this).val();
    const minDate = $(this).data('min-date');
    
    if (selectedDate && minDate && selectedDate < minDate) {
        $(this).val('');
        showNotification('error', 'Cannot select date before ' + formatDate(minDate));
    }
});

// Also validate on blur
$('.date-input').on('blur', function() {
    const selectedDate = $(this).val();
    const minDate = $(this).data('min-date');
    
    if (selectedDate && minDate && selectedDate < minDate) {
        $(this).val('');
        showNotification('error', 'Cannot select date before ' + formatDate(minDate));
    }
});
} );
</script>
@endsection
