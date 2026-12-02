{{-- resources/views/reports/receipt-allocation.blade.php --}}
@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Receipt allocation report</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    <div class="d-flex justify-content-between align-items-center">
                        
                        <div>
                            <button onclick="exportToExcel()" class="btn btn-success btn-sm">
                                <i class="fas fa-file-excel"></i> Export to Excel
                            </button>
                            <!-- <button onclick="window.print()" class="btn btn-primary btn-sm">
                                <i class="fas fa-print"></i> Print
                            </button> -->
                        </div>
                    </div>

                    <!-- Filter Form -->
                    <form method="GET" action="{{ route('reports.receipt-allocation.index') }}" class="mb-4 mt-3" id="filterForm">
                        <div class="row">
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>From Date <span class="text-danger">*</span></label>
                                    <input type="date" name="from_date" class="form-control" 
                                           value="{{ request('from_date') }}">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>To Date <span class="text-danger">*</span></label>
                                    <input type="date" name="to_date" class="form-control" 
                                           value="{{ request('to_date') }}">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Receipt Type</label>
                                    <select name="collection_type" class="form-control" id="collection_type">
                                        <option value="">All</option>
                                        @foreach($collectionTypes as $type)
                                            <option value="{{ $type }}" 
                                                {{ request('collection_type') == $type ? 'selected' : '' }}>
                                                {{ ucfirst($type) }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Account Type</label>
                                    <select name="account_type" class="form-control" id="account_type">
                                        <option value="">All</option>
                                        @foreach($accountTypes as $type)
                                            <option value="{{ $type }}" 
                                                {{ request('account_type') == $type ? 'selected' : '' }}>
                                                {{ $type }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Customer/Employee</label>
                                    <select name="customer_id" class="form-control select2" id="customer_id">
                                        <option value="">All</option>
                                        @foreach($customers as $customer)
                                            <option value="{{ $customer->id }}" 
                                                {{ request('customer_id') == $customer->id ? 'selected' : '' }}>
                                                {{ $customer->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Search</label>
                                    <input type="text" name="search" class="form-control" 
                                           placeholder="Voucher or Invoice No" 
                                           value="{{ request('search') }}">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-filter"></i> Filter
                                    </button>
                                    <a href="{{ route('reports.receipt-allocation.index') }}" class="btn btn-secondary">
                                        <i class="fas fa-undo"></i> Reset
                                    </a>
                                </div>
                            </div>
                        </div>
                    </form>

                 

                    <!-- Report Table -->
                    <div class="table-responsive" id="report-table">
                        <table class="table table-bordered table-striped" id="allocation-table">
                           <thead>
    <tr>
        <th>#</th>
        <th>Date</th>
        <th>Voucher No</th>
        <th>Receipt Amount</th>
        <th>Receipt Type</th>
        <th>Name</th>
        <th>Type</th>
        <th>Invoice No</th>
        <th>Invoice Amount</th>
        <th>Allocated Amount</th>
        <th>Status</th>
    </tr>
</thead>
                            <tbody>
                                @if(request()->hasAny(['from_date', 'to_date', 'collection_type', 'account_type', 'customer_id', 'search']))
                                    @forelse($allAllocations as $index => $item)
                                  <tr>
    <td>{{ $loop->iteration }}</td>

    <td>
        {{ sys_date($item->date) ?? 'N/A' }}
    </td>

    <td>
        <strong>{{ $item->voucher_no }}</strong>
    </td>

    {{-- Receipt Amount = SUM of voucher allocations --}}
    <td class="text-right">
        {{ number_format($item->receipt_amount ?? 0,$currencyDecimals ?? 2) }}
    </td>

    <td>
        {{ $item->collection_type }}
    </td>

    <td>
        {{ $item->customer }}
    </td>

    <td>
        <span class="badge {{ $item->account_type == 'Employee' ? 'badge-info' : 'badge-primary' }}">
            {{ $item->account_type ?? 'Customer' }}
        </span>
    </td>

    <td>
        {{ $item->invoice_no }}
    </td>

    {{-- Invoice Amount = amount from outstanding table --}}
    <td class="text-right">
        {{ number_format($item->invoice_amount ?? 0,$currencyDecimals ?? 2) }}
    </td>

    {{-- Allocated Amount = individual allocation --}}
    <td class="text-right">
        {{ number_format($item->amount ?? 0,$currencyDecimals ?? 2) }}
    </td>

    <td>
        @if($item->status == 1)
            <span class="badge badge-success">Active</span>
        @else
            <span class="badge badge-danger">Inactive</span>
        @endif
    </td>
</tr>
                                    @empty
                                    <tr>
                                        <td colspan="9" class="text-center">No records found</td>
                                    </tr>
                                    @endforelse
                                @else
                                    <tr>
                                        <td colspan="9" class="text-center text-muted">
                                            <i class="fas fa-info-circle"></i> 
                                            Please apply at least one filter to view data. Date filters are recommended.
                                        </td>
                                    </tr>
                                @endif
                            </tbody>
                            @if($allAllocations->count() > 0)
                          <tfoot>
    <tr class="font-weight-bold">

        <td colspan="3" class="text-right">
            TOTAL:
        </td>
<td class="text-right">
           <!-- {{ number_format($item->receipt_amount ?? 0,$currencyDecimals ?? 2) }} -->
        </td>
        <td></td> <td></td> <td></td> <td></td>
        {{-- Invoice Amount total --}}
        <td class="text-right" >
            <!-- {{ number_format($allAllocations->sum('invoice_amount'),$currencyDecimals ?? 2) }} -->
        </td>

        {{-- Allocated Amount total --}}
        <td class="text-right">
            {{ number_format($allAllocations->sum('amount'),$currencyDecimals ?? 2) }}
        </td>

        <td></td>

    </tr>
</tfoot>
                            @endif
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@section('script')
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
<script>
function exportToExcel() {
    if (typeof XLSX === 'undefined') {
        Swal.fire({
            icon: 'error',
            title: 'Library Not Loaded',
            text: 'Excel library is still loading. Please try again in a moment.'
        });
        return;
    }

    const url = '{{ route("reports.receipt-allocation.export") }}' + window.location.search;
    
    fetch(url)
        .then(response => response.json())
        .then(data => {
            if (data.data && data.data.length > 0) {
                const ws = XLSX.utils.json_to_sheet(data.data);
                const wb = XLSX.utils.book_new();
                XLSX.utils.book_append_sheet(wb, ws, "Receipt Allocations");
                
                const colWidths = [];
                const headers = Object.keys(data.data[0]);
                headers.forEach((header, index) => {
                    let maxWidth = header.length;
                    data.data.forEach(row => {
                        const value = row[header] ? String(row[header]) : '';
                        maxWidth = Math.max(maxWidth, value.length);
                    });
                    colWidths.push({ wch: Math.min(maxWidth + 2, 30) });
                });
                ws['!cols'] = colWidths;

                XLSX.writeFile(wb, 'receipt-allocation-report.xlsx');
                
                Swal.fire({
                    icon: 'success',
                    title: 'Export Successful',
                    text: 'File has been downloaded successfully!'
                });
            } else {
                Swal.fire({
                    icon: 'warning',
                    title: 'No Data',
                    text: 'No records found to export!'
                });
            }
        })
        .catch(error => {
            console.error('Error exporting:', error);
            Swal.fire({
                icon: 'error',
                title: 'Export Failed',
                text: 'An error occurred while exporting the report.'
            });
        });
}

$(document).ready(function() {
    // Initialize Select2 for customer dropdown
    $('.select2').select2({
        placeholder: "Search and select...",
        allowClear: true
    });

    // Update dropdown based on account type selection
    $('#account_type').on('change', function() {
        var accountType = $(this).val();
        var customerSelect = $('#customer_id');
        var label = $('label[for="customer_id"]');
        
        // Clear current options
        customerSelect.empty().append('<option value="">All</option>');
        
        // Update label
        if (accountType == 'Employee') {
            label.text('Employee');
            // Load employees
            loadCustomersOrEmployees('employee');
        } else if (accountType == 'Customer') {
            label.text('Customer');
            // Load customers
            loadCustomersOrEmployees('customer');
        } else {
            label.text('Customer/Employee');
            // Load both
            loadCustomersOrEmployees('all');
        }
    });

    // Function to load customers or employees
    function loadCustomersOrEmployees(type) {
        var customerSelect = $('#customer_id');
        
        $.ajax({
            url: '{{ route("get.customers.employees") }}',
            type: 'GET',
            data: { type: type },
            dataType: 'json',
            success: function(data) {
                if (data.length > 0) {
                    $.each(data, function(key, item) {
                        customerSelect.append('<option value="' + item.id + '">' + item.name + '</option>');
                    });
                }
                customerSelect.trigger('change');
            },
            error: function(xhr) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Failed to load data: ' + (xhr.responseJSON?.message || 'Unknown error')
                });
            }
        });
    }

    // Load initial data based on selected account type
    var initialAccountType = $('#account_type').val();
    if (initialAccountType) {
        $('#account_type').trigger('change');
    }

    // Validate form before submit - at least one filter should be applied
    $('#filterForm').on('submit', function(e) {
        var hasFilter = false;
        $(this).find('input, select').each(function() {
            if ($(this).val() && $(this).val() !== '') {
                hasFilter = true;
                return false;
            }
        });
        
        if (!hasFilter) {
            e.preventDefault();
            Swal.fire({
                icon: 'warning',
                title: 'No Filters Applied',
                text: 'Please apply at least one filter to view data.',
                confirmButtonText: 'OK'
            });
        }
    });
});
</script>
@endsection

<style>
@media print {
    .btn, .card-tools, form, .info-box, .dataTables_filter, .dataTables_paginate {
        display: none !important;
    }
}

/* Custom badge colors for receipt types */
.badge-warning {
    background-color: #ffc107;
    color: #212529;
}
.badge-success {
    background-color: #28a745;
    color: #fff;
}
.badge-info {
    background-color: #17a2b8;
    color: #fff;
}
.badge-primary {
    background-color: #007bff;
    color: #fff;
}

.info-box {
    display: flex;
    align-items: center;
    padding: 15px;
    background: #fff;
    border-radius: 4px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    border: 1px solid #e9ecef;
}

.info-box-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 60px;
    height: 60px;
    border-radius: 4px;
    margin-right: 15px;
    font-size: 24px;
    color: #fff;
}

.info-box-content {
    flex: 1;
}

.info-box-text {
    display: block;
    font-size: 14px;
    color: #6c757d;
}

.info-box-number {
    display: block;
    font-size: 20px;
    font-weight: 700;
}
</style>
@endsection