@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Edit Indirect Labor Allocation</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
          
          
          @if(session('error'))
          <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
          @endif
          
          @if ($errors->any())
          <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <ul class="mb-0">
              @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
              @endforeach
            </ul>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
          @endif
          
          <form action="{{ route('indirect-labor-allocations.update', $allocation->id) }}" method="POST" id="allocationForm">
            @csrf
            @method('PUT')
                <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

            <div class="row mb-3">
              <div class="col-md-3">
                <label for="from_date" class="form-label">From Date *</label>
                <input type="date" class="form-control" id="from_date" name="from_date" 
                       value="{{ old('from_date', $allocation->from_date->format('Y-m-d')) }}" required>
              </div>
              
              <div class="col-md-3">
                <label for="to_date" class="form-label">To Date *</label>
                <input type="date" class="form-control" id="to_date" name="to_date" 
                       value="{{ old('to_date', $allocation->to_date->format('Y-m-d')) }}" required>
              </div>
            </div>

            <div class="row mb-3">
              <div class="col-12">
                <h5>Employee Allocation</h5>
                <div id="employeeSection">
                  @if($productionUnits->count() > 0)
                    <div class="alert alert-info">
                      <i class="fas fa-info-circle"></i> Editing existing allocation for {{ $allocation->from_date->format('Y-m-d') }} to {{ $allocation->to_date->format('Y-m-d') }}
                    </div>
                    <div class="table-responsive">
                      <table class="table table-bordered" id="employeeAllocationTable">
                        <thead>
                          <tr>
                            <th>S.No</th>
                            <th>Employee Name</th>
                            <th>Present</th>
                            <th>Production Units</th>
                          </tr>
                        </thead>
                        <tbody id="employeeAllocationBody">
                          @php
                            // Get present employees for sorting
                            $presentEmployeeIds = $allocation->details->where('is_present', 1)->pluck('employee_id')->toArray();
                            
                            // Sort employees: present ones first
                            $sortedEmployees = $employees->sortByDesc(function($emp) use ($presentEmployeeIds) {
                                return in_array($emp->id, $presentEmployeeIds) ? 1 : 0;
                            });
                          @endphp
                          
                          @foreach($sortedEmployees as $index => $emp)
                          @php
                            $detail = $allocation->details->where('employee_id', $emp->id)->first();
                            $isPresent = $detail ? $detail->is_present : 0;
                            $selectedUnits = $detail && $detail->production_units ? json_decode($detail->production_units, true) : [];
                          @endphp
                          <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>
                              {{ $emp->name }}
                              <input type="hidden" name="employees[{{ $index }}][employee_id]" value="{{ $emp->id }}">
                            </td>
                            <td>
                              <input type="checkbox" class="present-checkbox"
                                     name="employees[{{ $index }}][is_present]" value="1" 
                                     {{ $isPresent ? 'checked' : '' }}>
                            </td>
                            <td>
                              <div class="row production-checkbox-container">
                                @foreach($productionUnits as $unitIndex => $unit)
                                @php
                                  $isChecked = in_array($unit->id, $selectedUnits);
                                  $checkboxId = 'prod_' . $emp->id . '_' . $unit->id;
                                  $isDisabled = !$isPresent ? 'disabled' : '';
                                @endphp
                                @if($unitIndex % 3 === 0 && $unitIndex > 0)
                              </div>
                              <div class="row production-checkbox-container mt-1">
                                @endif
                                <div class="col-md-4">
                                  <div class="form-check">
                                    <input type="checkbox" class="form-check-input production-checkbox" 
                                           id="{{ $checkboxId }}" 
                                           name="employees[{{ $index }}][production_units][]" 
                                           value="{{ $unit->id }}" 
                                           {{ $isChecked ? 'checked' : '' }} 
                                           {{ $isDisabled }}>
                                    <label class="form-check-label" for="{{ $checkboxId }}">{{ $unit->name }}</label>
                                  </div>
                                </div>
                                @endforeach
                              </div>
                            </td>
                          </tr>
                          @endforeach
                        </tbody>
                      </table>
                    </div>
                    <div class="mt-3">
                      <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="checkAllPresent">
                        <label class="form-check-label" for="checkAllPresent">Check All as Present</label>
                      </div>
                    </div>
                  @else
                    <div class="alert alert-warning">No production units found. Please setup production units first.</div>
                  @endif
                </div>
              </div>
            </div>

            <div class="row">
              <div class="col-12">
                <button type="submit" class="btn btn-primary" 
                        {{ $productionUnits->count() == 0 ? 'disabled' : '' }}>
                  Update Allocation
                </button>
                <a href="{{ route('indirect-labor-allocations.index') }}" class="btn btn-secondary">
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
<script>
$(document).ready(function () {
  // Enable/disable production checkboxes when present checkbox toggles
  $(document).on('change', '.present-checkbox', function () {
    let row = $(this).closest('tr');
    let checkboxes = row.find('.production-checkbox');
    
    if ($(this).is(':checked')) {
      checkboxes.prop('disabled', false);
      
      // If no production units are checked, auto-check first 3
      if (checkboxes.filter(':checked').length === 0) {
        checkboxes.slice(0, 3).prop('checked', true);
      }
    } else {
      checkboxes.prop('checked', false).prop('disabled', true);
    }
  });

  // Check All Present functionality
  $(document).on('change', '#checkAllPresent', function() {
    let isChecked = $(this).is(':checked');
    $('.present-checkbox').prop('checked', isChecked).trigger('change');
  });

  // Initialize all rows
  $('.present-checkbox').each(function() {
    let row = $(this).closest('tr');
    let checkboxes = row.find('.production-checkbox');
    
    if ($(this).is(':checked')) {
      checkboxes.prop('disabled', false);
      
      // If no production units are checked, auto-check first 3
      if (checkboxes.filter(':checked').length === 0) {
        checkboxes.slice(0, 3).prop('checked', true);
      }
    } else {
      checkboxes.prop('checked', false).prop('disabled', true);
    }
  });

  // Auto-dismiss alerts
  setTimeout(function() {
    $('.alert-dismissible').alert('close');
  }, 5000);
  
  // Handle date change to check for existing allocations
  $('#from_date, #to_date').change(function() {
    checkDateAvailability();
  });
  
  function checkDateAvailability() {
    let fromDate = $('#from_date').val();
    let toDate = $('#to_date').val();
    let currentId = "{{ $allocation->id }}";
    
    if (!fromDate || !toDate) return;
    
    if (new Date(toDate) < new Date(fromDate)) {
      return;
    }
    
    // Check if another allocation exists for these dates
    $.ajax({
      url: "{{ route('indirect-labor.checkExisting') }}",
      type: "GET",
      data: {
        from_date: fromDate,
        to_date: toDate,
        exclude_id: currentId
      },
      success: function(response) {
        if (response.exists) {
          $('#employeeSection').prepend(`
            <div class="alert alert-warning">
              <i class="fas fa-exclamation-triangle"></i> 
              Another allocation already exists for selected date range (${fromDate} to ${toDate}). 
              <a href="${response.editUrl}" class="alert-link">View existing allocation</a>
            </div>
          `);
        }
      }
    });
  }
});
</script>
@endsection