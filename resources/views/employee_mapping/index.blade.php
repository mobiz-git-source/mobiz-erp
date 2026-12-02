@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Linked employees</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('employee-mapping.create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     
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
     <form action="{{ route('employee-mapping.update') }}" method="POST">
    @csrf
    <div class="table-responsive">
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Machine Employee ID</th>
                     <th>Machine Employee Name</th>
                    <th>Machine</th>
                    <th>Employee</th>
                </tr>
            </thead>
            <tbody>
                @php
                    // (2026-11-23) the employee list is built once and reused in every row (it was rebuilt per row:
                    // rows x employees options, 3-4 s for store 16, almost all outside the database)
                    $empOptions = '';
                    foreach ($employees as $employee) {
                        $empOptions .= '<option value="' . e($employee->id) . '">' . e($employee->name) . '</option>';
                    }
                @endphp
                @foreach($uniqueMachineEmployeeIds as $emp)
                    @php
                        $mapping = $mappings->get($emp->employeeID);
                        $machineMaster = $machineBySerial->get($emp->deviceSN);
                        $mappedeDeviceemployye = null;
                        if ($machineMaster) {
                            // (2026-11-21) from the map loaded once in the controller (was one query per row)
                            $mappedeDeviceemployye = $mappingByPair->get($emp->employeeID . '|' . $machineMaster->id);
                        }
                    @endphp
                    <tr>
                        <td>
                            {{ $emp->employeeID }}
                            <input type="hidden" name="machine_employee_id[]" value="{{ $emp->employeeID }}">
                        </td>
                          <td>
                            {{ $emp->personName }} 
            
                        </td>
                        <td>
                            {{ $machineMaster->name ?? '' }}
                            <input type="hidden" name="machine_master_id[]" value="{{ $machineMaster->id ?? '' }}">
                           
                        </td>
                        <td>
                            <select name="employee_id[]" class="form-control product-select" >
                                <option value="">Select Employee</option>
                                @php
                                    $selId = optional($mappedeDeviceemployye)->employee_id;
                                    $rowOptions = $selId
                                        ? str_replace('<option value="' . e($selId) . '">', '<option value="' . e($selId) . '" selected>', $empOptions)
                                        : $empOptions;
                                @endphp
                                {!! $rowOptions !!}
                            </select>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="text-end">
            <button class="btn btn-success" type="submit">Update All</button>
        </div>
    </div>
</form>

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

});
</script>



@endsection
