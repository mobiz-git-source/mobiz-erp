@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Payment allocation report</h1></div><div class="mz-right"></div></div>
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
                </div>

                <div class="card-body">
                    <!-- Filter Form -->
                    <form method="GET" action="{{ route('reports.payment-allocation.index') }}" class="mb-4" id="filterForm">
                        <div class="row mz-filters">
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>From Date</label>
                                    <input type="date" name="from_date" class="form-control" 
                                           value="{{ request('from_date') }}">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>To Date</label>
                                    <input type="date" name="to_date" class="form-control" 
                                           value="{{ request('to_date') }}">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Payment Type</label>
                                    <select name="payment_type" class="form-control">
                                        <option value="">All</option>
                                        @foreach($paymentTypes as $type)
                                            <option value="{{ $type }}" 
                                                {{ request('payment_type') == $type ? 'selected' : '' }}>
                                                {{ $type }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                           
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Status</label>
                                    <select name="status" class="form-control">
                                        <option value="">All</option>
                                        <option value="2" {{ request('status') == '2' ? 'selected' : '' }}>Completed</option>
                                        <option value="0" {{ request('status') == '0' ? 'selected' : '' }}>Cancelled</option>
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
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>&nbsp;</label>
                                    <div>
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-filter"></i> Filter
                                        </button>
                                        <a href="{{ route('reports.payment-allocation.index') }}" class="btn btn-secondary">
                                            <i class="fas fa-undo"></i> Reset
                                        </a>
                                    </div>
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
        <th>Payment Type</th>
        <th>Supplier</th>
        <th>Invoice</th>
        <th>Invoice Amount</th>
        <th>Currency</th>
        <th>Allocated Amount</th>
        <th>Status</th>
        <th>Bank</th>
    </tr>
</thead>
                            <tbody>
                                @if(request()->hasAny(['from_date', 'to_date', 'payment_type', 'account_type', 'status', 'bank_id', 'search']))
                                    @forelse($allocations as $allocation)
                                  <tr>
    <td>{{ $loop->iteration }}</td>

    <td>
        {{ $allocation->display->date ? sys_date($allocation->display->date) : 'N/A' }}
    </td>

    <td>
        @if($allocation->display->isLinkable)
            <a href="{{ route('payment-view', $allocation->accounts_payment_id) }}">
                {{ $allocation->display->voucherNo }}
            </a>
        @else
            {{ $allocation->display->voucherNo }}
        @endif
    </td>

    {{-- Receipt Amount --}}
    <td class="text-right">
        {{ number_format($allocation->display->receiptAmount, $currencyDecimals ?? 2) }}
    </td>

    <td>
        {{ $allocation->display->paymentType }}
    </td>

    <td>
        {{ $allocation->display->payeeName }}
    </td>

    {{-- Invoice No --}}
    <td>
        {{ $allocation->display->invoiceNo }}
    </td>

    {{-- Invoice Amount --}}
    <td class="text-right">
        {{ number_format($allocation->display->invoiceAmount, $currencyDecimals ?? 2) }}
    </td>

    <td>
        {{ $allocation->display->currency }}
    </td>

    {{-- Allocated Amount --}}
    <td class="text-right">
        {{ number_format($allocation->local_amount ?? 0,$currencyDecimals ?? 2) }}
    </td>

    <td>
        <span class="badge badge-{{ $allocation->display->statusBadge }}">
            {{ $allocation->display->statusText }}
        </span>
    </td>

    <td>
        {{ $allocation->display->bankName ?? 'N/A' }}
    </td>
</tr>
                                    @empty
                                    <tr>
                                        <td colspan="12" class="text-center">No records found</td>
                                    </tr>
                                    @endforelse
                                @else
                                    <tr>
                                        <td colspan="12" class="text-center text-muted">
                                            <i class="fas fa-info-circle"></i> 
                                            Please apply at least one filter to view data. Date filters are recommended.
                                        </td>
                                    </tr>
                                @endif
                            </tbody>
                           @if($allocations->count() > 0)
<tfoot>
    <tr class="font-weight-bold" style="background-color: #f8f9fa;">
        <td colspan="1" class="text-right">TOTAL :</td>
        <td colspan="9" class="text-right">
            {{ number_format($allocations->sum('local_amount'), $currencyDecimals ?? 2) }}
        </td>
        <td colspan="2"></td>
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

    const url = '{{ route("reports.payment-allocation.export") }}' + window.location.search;
    
    fetch(url)
        .then(response => response.json())
        .then(data => {
            if (data.data && data.data.length > 0) {
                const ws = XLSX.utils.json_to_sheet(data.data);
                const wb = XLSX.utils.book_new();
                XLSX.utils.book_append_sheet(wb, ws, "Payment Allocations");
                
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

                XLSX.writeFile(wb, 'payment-allocation-report.xlsx');
                
                Swal.fire({
                    icon: 'success',
                    title: 'Export Successful',
                    text: 'File has been downloaded successfully!'
                });
            } else {
                Swal.fire({
                    icon: 'warning',
                    title: 'No Data',
                    text: data.message || 'No records found to export!'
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

function printReport() {
    window.print();
}

$(document).ready(function() {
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
    .btn, .card-tools, form, .info-box {
        display: none !important;
    }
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

.badge-warning {
    background-color: #ffc107;
    color: #212529;
}
.badge-success {
    background-color: #28a745;
    color: #fff;
}
.badge-danger {
    background-color: #dc3545;
    color: #fff;
}
</style>
@endsection