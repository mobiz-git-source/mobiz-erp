@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>User Login Logs Report</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                    
                    
                    <form method="GET" action="{{ route('reports.user-logs') }}">
                        <div class="row mb-3">
                            <div class="col-md-3">
                                <label for="from_date">From Date</label>
                                <input type="date" name="from_date" id="from_date" class="form-control" value="{{ request('from_date') }}">
                            </div>
                            <div class="col-md-3">
                                <label for="to_date">To Date</label>
                                <input type="date" name="to_date" id="to_date" class="form-control" value="{{ request('to_date') }}">
                            </div>
                            <div class="col-md-3">
                                <label for="user_id">User</label>
                                <select name="user_id" id="user_id" class="form-control select2">
                                    <option value="">-- Select User --</option>
                                    @foreach($users as $user)
                                        <option value="{{ $user->id }}" {{ request('user_id') == $user->id ? 'selected' : '' }}>
                                            {{ $user->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                           
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-3 align-self-end">
                                <button type="submit" class="btn btn-primary">Filter</button>
                                <a href="{{ route('reports.user-logs') }}" class="btn btn-secondary">Reset</a>
                                <button type="button" class="btn btn-primary" id="myexel" target="_blank" onclick="exportTableToExcel('value-table', 'User Login Logs Report')">
                                    <i class="fa fa-file-excel-o"></i>
                                </button>
                            </div>
                        </div>
                    </form>

                    @if($message = Session::get('success'))
                    <div class="alert alert-success">
                        <p>{{ $message }}</p>
                    </div>
                    @endif

                 
                 
                    <p class="card-description"></p>
                    
                    <div class="table-responsive">
                        <table class="table table-hover" id="value-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>User Name</th>
                                    <th>Login Date</th>
                                    <th>Login Time</th>
                                    <th>Logout Date</th>
                                    <th>Logout Time</th>
                                    <th>Duration</th>
                                    <!-- <th>IP Address</th> -->
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if(count($logs))
                                    @foreach($logs as $key => $data)
                                    <tr>
                                        <td>{{1+$key}}</td>
                                        <td class="name">{{ $data->user->name ?? 'N/A' }}</td>
                                        <td>
                                            @if($data->login_at)
                                                {{ sys_date( strtotime($data->login_at)) }}
                                            @else
                                                N/A
                                            @endif
                                        </td>
                                        <td>
                                            @if($data->login_at)
                                                {{ date('H:i:s', strtotime($data->login_at)) }}
                                            @else
                                                N/A
                                            @endif
                                        </td>
                                        <td>
                                            @if($data->logout_at)
                                                {{ sys_date( strtotime($data->logout_at)) }}
                                            @else
                                                N/A
                                            @endif
                                        </td>
                                        <td>
                                            @if($data->logout_at)
                                                {{ date('H:i:s', strtotime($data->logout_at)) }}
                                            @else
                                                N/A
                                            @endif
                                        </td>
                                        <td>
                                            @if($data->logout_at)
                                                {{ $data->getSessionDuration() }}
                                            @else
                                                <label class="badge badge-success">Active</label>
                                            @endif
                                        </td>
                                        <!-- <td>{{ $data->ip_address ?? 'N/A' }}</td> -->
                                        <td>
                                            @if($data->logout_at)
                                                <label class="badge badge-secondary">Logged Out</label>
                                            @else
                                                <label class="badge badge-success">Active</label>
                                            @endif
                                        </td>
                                    </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="10" class="text-center">Sorry, No Records found!</td>
                                    </tr>
                                @endif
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
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>

<script>
     $(document).ready(function () {
    $('#value-table').DataTable({
        paging: false,        // Disable pagination
        info: true,          // Hide "Showing x of y entries"
        lengthChange: true,  // Hide page length dropdown
        ordering: true,       // Keep sorting
        searching: true,      // Show search box
        responsive: true
    });
});

   function exportTableToExcel(tableID, reportName) {
    // Get the table element by ID
    let table = document.getElementById(tableID);

    // Clone the table to avoid altering the original table in the DOM
    let clonedTable = table.cloneNode(true);

    // Find and remove the "Status" column
    let statusColIndex = -1;
    const headerCells = clonedTable.rows[0].cells;

    // Find the index of the "Status" column
    for (let i = 0; i < headerCells.length; i++) {
        if (headerCells[i].innerText.trim().toLowerCase() === 'status') {
            statusColIndex = i;
            break;
        }
    }

    // Remove the Status column if it exists
    if (statusColIndex !== -1) {
        for (let row of clonedTable.rows) {
            if (statusColIndex < row.cells.length) {
                row.deleteCell(statusColIndex);
            }
        }
    }

    // Style headers
    for (let header of clonedTable.rows[0].cells) {
        header.style.fontWeight = 'bold';
        header.style.backgroundColor = '#f0f0f0';
    }

    // Convert the styled cloned table to a workbook
    let workbook = XLSX.utils.table_to_book(clonedTable, { sheet: "Sheet 1" });

    // Use the report name as the filename for the Excel file
    XLSX.writeFile(workbook, `${reportName}.xlsx`);
}
</script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function () {
    $('#user_id').select2({
        placeholder: '-- Select User --',
        allowClear: true,
        width: '100%'
    });
});
</script>
@endsection