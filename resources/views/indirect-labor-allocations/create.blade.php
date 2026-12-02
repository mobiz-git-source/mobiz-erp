@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Create Indirect Labor Allocation</h1></div><div class="mz-right"></div></div>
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
          
          <form action="{{ route('indirect-labor-allocations.store') }}" method="POST" id="allocationForm">
            @csrf
                <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

            <div class="row mb-3">
              <div class="col-md-3">
                <label for="from_date" class="form-label">From Date *</label>
                <input type="date" class="form-control" id="from_date" name="from_date" 
                       value="{{ old('from_date', $defaultFromDate) }}" required>
              </div>
              
              <div class="col-md-3">
                <label for="to_date" class="form-label">To Date *</label>
                <input type="date" class="form-control" id="to_date" name="to_date" 
                       value="{{ old('to_date', $defaultToDate) }}" required>
              </div>
            </div>

            <div class="row mb-3">
              <div class="col-12">
                <h5>Employee Allocation</h5>
                <div id="employeeSection">
                  @if($productionUnits->count() > 0)
                    <div class="alert alert-info">Select date range to load employees.</div>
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
                  Save Allocation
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
  $('#from_date, #to_date').change(function () {
    loadEmployees();
  });

  if ($('#from_date').val() && $('#to_date').val()) {
    loadEmployees();
  }

  function loadEmployees() {
    let fromDate = $('#from_date').val();
    let toDate = $('#to_date').val();

    if (!fromDate || !toDate) {
      $('#employeeSection').html(
        '<div class="alert alert-info">Select date range to load employees.</div>'
      );
      return;
    }

    if (new Date(toDate) < new Date(fromDate)) {
      $('#employeeSection').html(
        '<div class="alert alert-danger">To Date must be greater than or equal to From Date.</div>'
      );
      return;
    }

    // Clear previous content
    $('#employeeSection').html('<div class="text-center"><i class="fa fa-spinner fa-spin"></i> Loading employees...</div>');

    $.ajax({
      url: "{{ route('indirect-labor.getEmployees') }}",
      type: "GET",
      data: {
        from_date: fromDate,
        to_date: toDate
      },
      success: function (response) {
        let employees = response.employees;
        let allocatedDetails = response.allocatedDetails;
        let productionUnits = response.productionUnits;
        let presentEmployees = response.presentEmployees || [];
        let existingAllocation = response.existingAllocation;
        let existingId = response.existingId;

        // Update form action if allocation exists
        if (existingAllocation) {
          $('#allocationForm').attr('action', "{{ url('indirect-labor-allocations') }}/" + existingId);
          $('#allocationForm').append('<input type="hidden" name="_method" value="PUT">');
          $('button[type="submit"]').text('Update Allocation');
        } else {
          $('#allocationForm').attr('action', "{{ route('indirect-labor-allocations.store') }}");
          $('input[name="_method"]').remove();
          $('button[type="submit"]').text('Save Allocation');
        }
        
        renderEmployees(employees, allocatedDetails, productionUnits, presentEmployees, existingAllocation);
      },
      error: function (xhr) {
        $('#employeeSection').html(
          '<div class="alert alert-danger">Error loading employees. Please try again.</div>'
        );
      }
    });
  }

  function renderEmployees(employees, allocatedDetails, productionUnits, presentEmployees, existingAllocation) {
    let html = '';
    
    if (existingAllocation) {
      html += `
        <div class="alert alert-info">
          <i class="fas fa-info-circle"></i> Loading existing allocation for edit. You can modify the details.
        </div>
      `;
    } else {
      html += `
      
      `;
    }
    
    html += `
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
    `;

    if (employees.length === 0) {
      html += `
        <tr>
          <td colspan="4" class="text-center">No employees found.</td>
        </tr>
      `;
    } else {
      // Sort employees: present employees first
      employees.sort((a, b) => {
        let aPresent = presentEmployees.includes(a.id) ? 1 : 0;
        let bPresent = presentEmployees.includes(b.id) ? 1 : 0;
        return bPresent - aPresent; // Present employees first
      });
      
      employees.forEach((emp, index) => {
        // Check if employee was present in latest/selected allocation
        let isPresent = presentEmployees.includes(emp.id);
        let checked = isPresent ? 'checked' : '';
        
        // Get production units from allocated details
        let allocated = allocatedDetails[emp.id];
        let selectedUnits = [];
        if (allocated && allocated.production_units) {
          try {
            selectedUnits = JSON.parse(allocated.production_units);
          } catch (e) {
            selectedUnits = [];
          }
        }
        
        // Production units are only enabled if employee is present
        let isDisabled = !isPresent ? 'disabled' : '';

        // Build production unit checkboxes
        let productionCheckboxes = '<div class="row production-checkbox-container">';
        productionUnits.forEach((unit, unitIndex) => {
          let isChecked = selectedUnits.includes(unit.id.toString()) || 
                         (isPresent && selectedUnits.length === 0 && unitIndex < 3); // Auto-check first 3 if present and no previous selection
          
          let checkboxId = `prod_${emp.id}_${unit.id}`;
          
          if (unitIndex % 3 === 0 && unitIndex > 0) {
            productionCheckboxes += '</div><div class="row production-checkbox-container mt-1">';
          }
          
          productionCheckboxes += `
            <div class="col-md-4">
              <div class="form-check">
                <input type="checkbox" class="form-check-input production-checkbox" 
                       id="${checkboxId}" 
                       name="employees[${index}][production_units][]" 
                       value="${unit.id}" ${isChecked ? 'checked' : ''} ${isDisabled}>
                <label class="form-check-label" for="${checkboxId}">${unit.name}</label>
              </div>
            </div>
          `;
        });
        productionCheckboxes += '</div>';

        html += `
          <tr>
            <td>${index + 1}</td>
            <td>
              ${emp.name}
              <input type="hidden" name="employees[${index}][employee_id]" value="${emp.id}">
            </td>
            <td>
              <input type="checkbox" class="present-checkbox"
                     name="employees[${index}][is_present]" value="1" ${checked}>
            </td>
            <td>
              ${productionCheckboxes}
            </td>
          </tr>
        `;
      });
    }

    html += `
          </tbody>
        </table>
      </div>
      <div class="mt-3">
        <div class="form-check">
          <input type="checkbox" class="form-check-input" id="checkAllPresent">
          <label class="form-check-label" for="checkAllPresent">Check All as Present</label>
        </div>
      </div>
    `;

    $('#employeeSection').html(html);
    $('button[type="submit"]').prop('disabled', false);
    bindEvents();
  }

  function bindEvents() {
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
    
    // Initialize checkboxes on load
    $('.present-checkbox').each(function() {
      if ($(this).is(':checked')) {
        let row = $(this).closest('tr');
        let checkboxes = row.find('.production-checkbox');
        checkboxes.prop('disabled', false);
        
        // If no production units are checked, auto-check first 3
        if (checkboxes.filter(':checked').length === 0) {
          checkboxes.slice(0, 3).prop('checked', true);
        }
      }
    });
  }

  // Auto-dismiss alerts
  setTimeout(function() {
    $('.alert-dismissible').alert('close');
  }, 5000);
});
</script>
@endsection
