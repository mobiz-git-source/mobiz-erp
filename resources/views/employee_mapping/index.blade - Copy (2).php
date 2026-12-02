@extends('layouts.layout')
@section('content')

<div class="main-panel">
    <div class="content-wrapper">
  <div class="col-lg-12 grid-margin stretch-card">
              <div class="card">
                <div class="card-body">
                    
                     <div class="row">
                    <div class="col-6 col-md-6 col-sm-6 col-xs-12" >
                             <h4 class="card-title">Linked Employees</h4>
                      
                    </div>
                    <!-- <div class="col-6 col-md-6 col-sm-6 col-xs-12  heading" style="text-align:end;">
                    <a href="{{ route('employee-mapping.create') }}" class="newicon"><i class="mdi mdi-new-box"></i></a>
                    </div> -->
                       
                   
                </div>
                    <form method="GET" action="{{ route('employee-mapping.index') }}" class="form-inline mb-3">
    <div class="row g-2">
        <div class="col-auto">
            <select name="filter" class="form-control" onchange="this.form.submit()">
                <option value="all" {{ request('filter') == 'all' ? 'selected' : '' }}>All</option>
                <option value="linked" {{ request('filter') == 'linked' ? 'selected' : '' }}>Linked</option>
                <option value="not_linked" {{ request('filter') == 'not_linked' ? 'selected' : '' }}>Not Linked</option>
            </select>
        </div>

        <div class="col-auto">
            <select name="machine_id" class="form-control" onchange="this.form.submit()">
                <option value="">All Machines</option>
                @foreach($machines as $machine)
                    <option value="{{ $machine->id }}" {{ request('machine_id') == $machine->id ? 'selected' : '' }}>
                        {{ $machine->name }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>
</form>
@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
                 
                  <p class="card-description">
                
                  </p>
                  <div class="table-responsive">
      <table class="table table-bordered">
    <thead>
        <tr>
            <th>Employee</th>
            <th>Machine</th>
            <th>Machine Employee ID</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
    @foreach($employees as $emp)
        @php
            $mapping = $mappings->get($emp->id);
        @endphp
        <tr>
            <form action="{{ route('employee-mapping.update') }}" method="POST">
                @csrf
                <td>
                    {{ $emp->name }}
                    <input type="hidden" name="employee_id" value="{{ $emp->id }}">
                </td>
                <td>
                   <select name="machine_master_id" class="form-control machine-master" required>
                <option value="">Select Machine</option>
                @foreach($machines as $machine)
                    <option value="{{ $machine->id }}"
                        data-serial="{{ $machine->device_serial }}"
                        {{ ($mapping && $mapping->machine_master_id == $machine->id) ? 'selected' : '' }}>
                        {{ $machine->name }}
                    </option>
                @endforeach
            </select>
                </td>
                <td>
                    <select name="machine_employee_id" class="form-control product-select" required>
                <option value="">Select Machine Emp ID</option>
                @foreach($uniqueMachineEmployeeIds as $personName => $employeeID)
                    <option value="{{ $employeeID }}"
                        {{ ($mapping && $mapping->machine_employee_id == $employeeID) ? 'selected' : '' }}>
                        {{ $personName }} ({{ $employeeID }})
                    </option>
                @endforeach
            </select>
                </td>
                <td>
                    <button class="btn btn-sm btn-primary" type="submit">Update</button>
                </td>
            </form>
        </tr>
    @endforeach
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
<!-- Select2 CSS -->
 
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function() {
  $('.product-select').select2({
        placeholder: '-- Select --',
        allowClear: true,
        width: '100%'
    });
$('.machine-master').change(function() {
        // Get the selected option's device serial
        let deviceSerial = $(this).find(':selected').data('serial');

        // Find the corresponding row and employee select inside it
        let $row = $(this).closest('tr');
        let $empSelect = $row.find('.product-select');

        if (deviceSerial) {
            $.ajax({
                url: "{{ url('/get-machine-employees') }}/" + deviceSerial,
                method: 'GET',
                success: function(data) {
                    $empSelect.empty().append('<option value="">Select Machine Emp ID</option>');

                    $.each(data, function(index, emp) {
                        $empSelect.append(`<option value="${emp.employeeID}">${emp.personName} (${emp.employeeID})</option>`);
                    });

                    // Re-initialize Select2 if needed
                    $empSelect.select2({
                        placeholder: '-- Select --',
                        allowClear: true,
                        width: '100%'
                    });
                }
            });
        } else {
            $empSelect.html('<option value="">Select Machine Emp ID</option>');
        }
    });
});
</script>



@endsection
