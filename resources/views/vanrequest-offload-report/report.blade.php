@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Van Offload Stock Request Report</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                    

                  <form class="form-sample" id="filterForm">
    @csrf
    <div class="row mz-filters">

        {{-- Invoice No --}}
        <div class="col-md-3 col-sm-6 col-xs-12">
            <label>Invoice No</label>
<input type="text" name="invoice_no" id="invoice_no" class="form-control"
                   placeholder="Invoice No"
                   value="{{ $invoice_no ?? '' }}">
        </div>

        {{-- Van --}}
        <div class="col-md-3 col-sm-6 col-xs-12">
            <label>Van</label>
<select class="form-control" name="van_id" id="van_id">
                <option value="0">Select Van</option>
                @foreach($van as $va)
                    <option value="{{ $va->id }}" {{ ($van_id ?? 0) == $va->id ? 'selected' : '' }}>
                        {{ $va->name }}
                    </option>
                @endforeach
            </select>
        </div>

        {{-- From Date --}}
        <div class="col-md-2 col-sm-6 col-xs-12">
            <label>From Date</label>
<input type="date" name="from_date" class="form-control" id="from_date"
                   value="{{ $from_date ?? '' }}">
        </div>

        {{-- To Date --}}
        <div class="col-md-2 col-sm-6 col-xs-12">
            <label>To Date</label>
<input type="date" name="to_date" class="form-control" id="to_date"
                   value="{{ $to_date ?? '' }}">
        </div>

        {{-- Buttons --}}
        <div class="col-md-2 col-sm-6 col-xs-12 mt-2">
            <div class="submitbutton">
                <button type="button" class="btn btn-primary mb-2 submit" id="filterBtn">
                    <i class="fa fa-filter"></i> Get
                </button>
                <button type="button" class="btn btn-primary mb-2" id="myexel"
                        onclick="exportTableToExcel('value-table', 'Van Offload Request Report')">
                    <i class="fa fa-file-excel-o"></i>
                </button>
            </div>
        </div>

    </div>
</form>   

                    @if($message = Session::get('success'))
                        <div class="alert alert-success">
                            <p>{{$message}}</p>
                        </div>
                    @endif

                    <div class="table-responsive">
                        <table class="table table-hover" id="value-table">
                            <thead>
                                <tr>
                                    <th>Invoice No</th>
                                    <th>Date</th>
                                    <th>User</th>
                                    <th>Van</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Data will be loaded via AJAX -->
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
$(document).ready(function() {
    var table;
    var dataLoaded = false; // ✅ prevent initial auto-load without filter

    function initializeDataTable() {
        table = $('#value-table').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ url('offload-request-report') }}",
                type: 'GET',
                data: function(d) {
                    d.van_id     = $('#van_id').val() || 0;
                    d.from_date  = $('#from_date').val() || '';
                    d.to_date    = $('#to_date').val() || '';
                    d.invoice_no = $('#invoice_no').val() || ''; // ✅ new
                    d._token     = "{{ csrf_token() }}";
                },
                dataSrc: function(json) {
                    return json.data || [];
                },
                error: function(xhr) {
                    if (xhr.responseJSON && xhr.responseJSON.error) {
                        alert('Error: ' + xhr.responseJSON.error);
                    } else {
                        alert('Error loading data. Please try again.');
                    }
                }
            },
            columns: [
                { data: 'invoice_no' },
                { data: 'in_date' },
                { data: 'user_name' },
                { data: 'van_name' },
                { data: 'status', orderable: false },
                { data: 'action', orderable: false, searchable: false }
            ],
            order: [[1, 'desc']],
            language: {
                processing: '<i class="fa fa-spinner fa-spin"></i> Loading...'
            },
            stateSave: false
        });
    }

    // ✅ Filter button
    $('#filterBtn').on('click', function() {
        var invoiceNo = $('#invoice_no').val().trim();
        var fromDate  = $('#from_date').val();
        var toDate    = $('#to_date').val();
        var vanId     = $('#van_id').val();

        // Date range validation
        if (fromDate && toDate) {
            if (new Date(fromDate) > new Date(toDate)) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Invalid Date Range',
                    text: 'From Date cannot be greater than To Date'
                });
                return false;
            }
        }

        // ✅ Require at least one filter
        if (!invoiceNo && (!vanId || vanId == 0) && !fromDate && !toDate) {
            Swal.fire({
                icon: 'info',
                title: 'No Filters Applied',
                text: 'Please enter Invoice No, select a Van, or choose a date range.'
            });
            return false;
        }

        dataLoaded = true;
        table.ajax.reload();
    });

    // Enter key support
    $('#filterForm input, #filterForm select').on('keypress', function(e) {
        if (e.which === 13) {
            e.preventDefault();
            $('#filterBtn').click();
        }
    });

    initializeDataTable();
});

// Export to Excel function
function exportTableToExcel(tableID, reportName) {
    // Get the table element
    let table = document.getElementById(tableID);
    
    // Clone the table to avoid modifying the original
    let clonedTable = table.cloneNode(true);
    
    // Remove the Action column (last column) for export
    const headerCells = clonedTable.rows[0].cells;
    let actionColIndex = -1;
    
    for (let i = 0; i < headerCells.length; i++) {
        if (headerCells[i].innerText.trim().toLowerCase() === 'action') {
            actionColIndex = i;
            break;
        }
    }
    
    if (actionColIndex !== -1) {
        // Remove action column from all rows
        for (let row of clonedTable.rows) {
            if (actionColIndex < row.cells.length) {
                row.deleteCell(actionColIndex);
            }
        }
    }
    
    // Remove any HTML tags from status badges and clean data
    const allCells = clonedTable.querySelectorAll('td');
    allCells.forEach(cell => {
        // If cell contains badge HTML, extract just the text
        const badge = cell.querySelector('.badge');
        if (badge) {
            cell.textContent = badge.textContent.trim();
        }
        // Clean any other HTML
        cell.textContent = cell.textContent.trim();
    });
    
    try {
        // Create workbook
        let workbook = XLSX.utils.table_to_book(clonedTable, { 
            sheet: reportName,
            raw: false
        });
        
        // Get first sheet
        let firstSheet = workbook.Sheets[workbook.SheetNames[0]];
        
        // Set column widths
        const colWidths = [];
        const range = XLSX.utils.decode_range(firstSheet['!ref']);
        for (let col = range.s.c; col <= range.e.c; col++) {
            let maxWidth = 10;
            for (let row = range.s.r; row <= range.e.r; row++) {
                const cellAddress = XLSX.utils.encode_cell({r: row, c: col});
                const cell = firstSheet[cellAddress];
                if (cell && cell.v) {
                    const cellValue = String(cell.v);
                    maxWidth = Math.max(maxWidth, cellValue.length + 2);
                }
            }
            colWidths.push({wch: Math.min(maxWidth, 30)});
        }
        firstSheet['!cols'] = colWidths;
        
        // Generate and download file
        XLSX.writeFile(workbook, `${reportName}.xlsx`);
        
        // Success message
        Swal.fire({
            icon: 'success',
            title: 'Export Successful',
            text: 'File has been downloaded successfully!',
            timer: 2000,
            showConfirmButton: false
        });
    } catch (error) {
        console.error('Export error:', error);
        Swal.fire({
            icon: 'error',
            title: 'Export Failed',
            text: 'An error occurred while exporting the report.'
        });
    }
}
</script>
@endsection