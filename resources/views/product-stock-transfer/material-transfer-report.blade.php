@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Material Transfer Report</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                </div>

                <!-- Filter Section -->
                <div class="card-body border-bottom">
                    <form id="filterForm" method="GET" action="{{ route('material.transfer.report') }}">
                        <div class="row">
                            <!-- Date Range -->
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="from_date">From Date</label>
                                    <input type="date" class="form-control" id="from_date" name="from_date" 
                                           value="{{ request('from_date') }}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="to_date">To Date</label>
                                    <input type="date" class="form-control" id="to_date" name="to_date" 
                                           value="{{ request('to_date') }}">
                                </div>
                            </div>

                            <!-- From Location -->
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="from_location">From Location</label>
                                    <select class="form-control select2" id="from_location" name="from_location">
                                        <option value="">All From Locations</option>
                                        @foreach($warehouses as $warehouse)
                                            <option value="{{ $warehouse->name }}" 
                                                {{ request('from_location') == $warehouse->name ? 'selected' : '' }}>
                                                {{ $warehouse->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <!-- To Location -->
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="to_location">To Location</label>
                                    <select class="form-control select2" id="to_location" name="to_location">
                                        <option value="">All To Locations</option>
                                        @foreach($warehouses as $warehouse)
                                            <option value="{{ $warehouse->name }}" 
                                                {{ request('to_location') == $warehouse->name ? 'selected' : '' }}>
                                                {{ $warehouse->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <!-- Product -->
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="product">Product</label>
                                   <select class="form-control select2" id="product_id" name="product_id">
    <option value="">All Products</option>
    @foreach($products as $product)
        <option value="{{ $product->id }}"
            {{ request('product_id') == $product->id ? 'selected' : '' }}>
            {{ $product->name }}
        </option>
    @endforeach
</select>

                                </div>
                            </div>

                            <!-- Batch Code -->
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="batch_code">Batch Code</label>
                                    <input type="text" class="form-control" id="batch_code" name="batch_code" 
                                           placeholder="Enter batch code" value="{{ request('batch_code') }}">
                                </div>
                            </div>

                            <!-- Invoice No -->
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="invoice_no">Invoice No</label>
                                    <input type="text" class="form-control" id="invoice_no" name="invoice_no" 
                                           placeholder="Enter invoice no" value="{{ request('invoice_no') }}">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <!-- Show Per Page -->
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="show_per_page">Show Per Page</label>
                                    <select class="form-control" id="show_per_page" name="show_per_page">
                                       <!-- <option value="10" {{ request('show_per_page', 10) == 10 ? 'selected' : '' }}>10</option> -->

                                        <option value="20" {{ request('show_per_page', 20) == 20 ? 'selected' : '' }}>20</option>
                                        <option value="50" {{ request('show_per_page') == 50 ? 'selected' : '' }}>50</option>
                                        <option value="100" {{ request('show_per_page') == 100 ? 'selected' : '' }}>100</option>
                                        <option value="all" {{ request('show_all') || request('show_per_page') == 'all' ? 'selected' : '' }}>All</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Action Buttons -->
                            <div class="col-md-9 d-flex align-items-end justify-content-end">
                                <button type="submit" class="btn btn-primary mr-2">
                                    <i class="fas fa-search mr-1"></i> Search
                                </button>
                                <a href="{{ route('material.transfer.report') }}" class="btn btn-secondary mr-2">
                                    <i class="fas fa-redo mr-1"></i> Reset
                                </a>
                                @if($transfers->isNotEmpty())
                                    <button type="button" class="btn btn-success" onclick="exportToExcel()">
                                        <i class="fas fa-file-excel mr-1"></i> Export Excel
                                    </button>
                                @endif
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Summary Cards
                <div class="card-body bg-light">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="info-box bg-info">
                                <span class="info-box-icon"><i class="fas fa-boxes"></i></span>
                                <div class="info-box-content">
                                    <span class="info-box-text">Total Products</span>
                                    <span class="info-box-number">{{ $totalProducts }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="info-box bg-success">
                                <span class="info-box-icon"><i class="fas fa-weight-hanging"></i></span>
                                <div class="info-box-content">
                                    <span class="info-box-text">Total Quantity</span>
                                    <span class="info-box-number">{{ number_format($totalQuantity, 2) }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="info-box bg-warning">
                                <span class="info-box-icon"><i class="fas fa-exchange-alt"></i></span>
                                <div class="info-box-content">
                                    <span class="info-box-text">Total Transfers</span>
                                    <span class="info-box-number">
                                        @if($transfers instanceof \Illuminate\Pagination\LengthAwarePaginator)
                                            {{ $transfers->total() }}
                                        @else
                                            {{ $transfers->count() }}
                                        @endif
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div> -->

                <!-- Data Table -->
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-hover">
                            <thead class="thead-dark">
                                <tr>
                                    <th>#</th>
                                    <th> Date</th>
                                    <th>Invoice No</th>
                                    <th>From Location</th>
                                    <th>To Location</th>
                                    <th>Product</th>
                                    <th>Batch Code</th>
                                    <th>Quantity</th>
                                    <th>Unit</th>
                                    <th>Expiry</th>
                                    <th>Remarks</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($transfers as $index => $detail)
                                    <tr>
                                        <td>{{ $index + 1 }}</td>
                                        <td>
                                            @if($detail->masterr && $detail->masterr->in_date)
                                                {{ \Carbon\Carbon::parse($detail->masterr->in_date)->format('d-m-Y') }}
                                            @else
                                                N/A
                                            @endif
                                        </td>
                                        <td>
                                            {{ $detail->masterr->invoice_no ?? 'N/A' }}
                                        </td>
                                        <td>
                                            {{ $detail->masterr->fromLocation->name ?? 'N/A' }}
                                        </td>
                                        <td>
                                            {{ $detail->masterr->toLocation->name ?? 'N/A' }}
                                        </td>
                                        <td>
                                            {{$detail->item->name ?? 'N/A' }}
                                        </td>
                                        <td>{{ $detail->batch_code ?? 'N/A' }}</td>
                                        <td class="text-right">{{ number_format($detail->quantity, 3) }}</td>
                                        <td>{{ $detail->units->first()->name ?? 'N/A' }}</td>
                                       <td>{{ $detail->expiry ?? '-' }}</td>
                                        <td>{{ $detail->remarks ?? '-' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="11" class="text-center text-muted py-4">
                                            <i class="fas fa-database fa-2x mb-2"></i><br>
                                            No transfer records found for the selected filters.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    @if($transfers instanceof \Illuminate\Pagination\LengthAwarePaginator && $transfers->hasPages())
    <div class="row mt-3">
        <div class="col-md-6">
            <p class="text-muted">
                Showing {{ $transfers->firstItem() }} to {{ $transfers->lastItem() }} 
                of {{ $transfers->total() }} entries
            </p>
        </div>
        <div class="col-md-6">
            <div class="float-right">
                {{ $transfers->appends(request()->except('page'))->links('pagination::bootstrap-4') }}
            </div>
        </div>
    </div>
@endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

<style>
    .select2-container--default .select2-selection--single {
        height: 45px !important;
        border: 1px solid #ced4da;
    }

    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 36px !important;
    }
    .info-box {
        min-height: 80px;
    }
    .info-box-icon {
        width: 70px;
        font-size: 30px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .table th {
        background-color: #f8f9fa;
        border-bottom: 2px solid #dee2e6;
    }
</style>

@section('script')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
<script>
    $(document).ready(function() {
        // Initialize Select2
        $('.select2').select2({
            placeholder: 'Select ',
                allowClear: true,
                width: '100%' 
        });

        // Date validation
        $('#from_date, #to_date').change(function() {
            let fromDate = $('#from_date').val();
            let toDate = $('#to_date').val();
            
            if (fromDate && toDate && fromDate > toDate) {
                alert('From date cannot be greater than To date');
                $(this).val('');
            }
        });

        // Auto-submit on per page change
        $('#show_per_page').change(function() {
            if ($(this).val() === 'all') {
                $('#filterForm').append('<input type="hidden" name="show_all" value="1">');
            }
            $('#filterForm').submit();
        });
    });

    function exportToExcel() {
        // Get table data
        const table = document.querySelector('table');
        const workbook = XLSX.utils.table_to_book(table, {sheet: "Material Transfer Report"});
        
        // Generate file name with current date
        const date = new Date().toISOString().split('T')[0];
        const fileName = `Material_Transfer_Report_${date}.xlsx`;
        
        // Download the file
        XLSX.writeFile(workbook, fileName);
    }

    // Function to print report
    function printReport() {
        window.print();
    }
</script>
@endsection
