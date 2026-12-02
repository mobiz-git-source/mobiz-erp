@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Product Stock Reconciliation Report</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                    <!-- Page Title -->
                    <div class="row mb-3">
                        <div class="col-md-6"> 
                            
                            <p class="text-muted">Audit Stock vs Production Comparison</p>
                        </div>
                        <div class="col-md-6 text-right">
                            @if($generateClicked && count($results) > 0)
                                <button type="button" class="btn btn-success" onclick="exportTableToExcel('value-table', 'Product Stock Reconciliation')">
                                    <i class="fa fa-file-excel-o"></i> Export to Excel
                                </button>
                            @endif
                        </div>
                    </div>

                    <!-- Filters Form -->
                    <form method="GET" action="{{ url('prod-stock-reconciliation') }}">
                        <div class="form-row row mz-filters">
                            <div class="form-group col-md-3">
                                <label for="product_id">Product</label>
                                <select name="product_id" class="form-control" id="product-select">
                                    <option value="">-- Select Product --</option>
                                    @foreach($products as $pro)
                                        <option value="{{ $pro->id }}" {{ $productId == $pro->id ? 'selected' : '' }}>{{ $pro->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            
                            <div class="form-group col-md-3">
                                <label for="category_id">Category</label>
                                <select name="category_id" class="form-control" id="category-select">
                                    <option value="">All Categories</option>
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat->id }}" {{ $categoryId == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            
                            <div class="form-group col-md-2">
                                <label for="from_date">From Date</label>
                                <input type="date" name="from_date" class="form-control" 
                                    value="{{ $fromDate ?? '' }}">
                            </div>
                            
                            <div class="form-group col-md-2">
                                <label for="to_date">To Date</label>
                                <input type="date" name="to_date" class="form-control" 
                                    value="{{ $toDate ?? '' }}">
                            </div>
                            
                            <div class="form-group col-md-2">
                                <label>&nbsp;</label>
                                <div>
                                    <button type="submit" name="generate" value="1" class="btn btn-primary">
                                        <i class="fa fa-refresh"></i> Generate Report
                                    </button>
                                    <a href="{{ url('prod-stock-reconciliation') }}" class="btn btn-secondary">
                                        <i class="fa fa-times"></i> Clear
                                    </a>
                                </div>
                            </div>
                        </div>
                    </form>

                    <!-- Flash Message -->
                    @if($message = Session::get('success'))
                        <div class="alert alert-success">{{ $message }}</div>
                    @endif

                   <!-- Table Section -->
@if($generateClicked)
    <div class="mt-4">
        <h5 class="mb-3">
            @if(count($results) > 0)
                Showing {{ count($results) }} record(s)
            @else
                No records found
            @endif
        </h5>
        
        @if(count($results) > 0)
            @php
                // Calculate totals and counts from array results
                $totalStockQty = 0;
                $totalProdPending = 0;
                $totalProdConfirmed = 0;
                $totalProdTotal = 0;
                $totalDifference = 0;
                $matchedCount = 0;
                $excessCount = 0;
                $shortageCount = 0;
                $pendingCount = 0;
                
                foreach($results as $row) {
                    $totalStockQty += $row->Stock_Qty ?? 0;
                    $totalProdPending += $row->Prod_Pending_Qty ?? 0;
                    $totalProdConfirmed += $row->Prod_Confirmed_Qty ?? 0;
                    $totalProdTotal += $row->Prod_Total_Qty ?? 0;
                    $totalDifference += $row->Difference ?? 0;
                    
                    if($row->Status == 'Matched') $matchedCount++;
                    if($row->Status == 'Excess') $excessCount++;
                    if($row->Status == 'Shortage') $shortageCount++;
                    if($row->Production_Status == 'Pending') $pendingCount++;
                }
            @endphp
            
            <div class="table-responsive">
                <table id="value-table" class="table table-bordered table-striped table-hover">
                    <thead class="thead-dark text-center">
                        <tr>
                            <th>#</th>
                            <th>Item</th>
                            <th>Product Type</th>
                            <th>Category</th>
                            <th>Sub Category</th>
                            <th>Stock Unit</th>
                            <th style="text-align:right">Stock Qty</th>
                            <th style="text-align:center">Prod Reference</th>
                            <th style="text-align:right">Prod Pending Qty</th>
                            <th style="text-align:right">Prod Confirmed Qty</th>
                            <th style="text-align:right">Prod Total Qty</th>
                            <th style="text-align:right">Difference</th>
                            <th>Status</th>
                            <th>Production Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($results as $index => $row)
                            @php
                                $statusClass = '';
                                $statusIcon = '';
                                if($row->Status == 'Matched') {
                                    $statusClass = 'badge-success';
                                    $statusIcon = '✓';
                                } elseif($row->Status == 'Excess') {
                                    $statusClass = 'badge-warning';
                                    $statusIcon = '▲';
                                } else {
                                    $statusClass = 'badge-danger';
                                    $statusIcon = '▼';
                                }
                                
                                $prodStatusClass = $row->Production_Status == 'Complete' ? 'badge-success' : 'badge-warning';
                            @endphp
                            <tr>
                                <td class="text-center">{{ $index + 1 }}</td>
                                <td>{{ $row->Item }}</td>
                                <td>{{ $row->Product_Type ?? '-' }}</td>
                                <td>{{ $row->Category ?? '-' }}</td>
                                <td>{{ $row->Sub_Category ?? '-' }}</td>
                                <td>{{ $row->Stock_Unit ?? '-' }}</td>  <!-- Changed from $row->unit to $row->Stock_Unit -->
                                <td class="text-end" style="text-align:right; font-weight:bold;">
                                    {{ number_format($row->Stock_Qty, 3) }}
                                </td>
                                <td class="text-center">
                                    <span class="badge badge-info" style="font-size: 11px;">
                                        {{ $row->Prod_Reference ?? '-' }}
                                    </span>
                                </td>
                                <td class="text-end" style="text-align:right; color: #ffc107; font-weight:bold;">
                                    {{ number_format($row->Prod_Pending_Qty, 3) }}
                                </td>
                                <td class="text-end" style="text-align:right; color: #28a745; font-weight:bold;">
                                    {{ number_format($row->Prod_Confirmed_Qty, 3) }}
                                </td>
                                <td class="text-end" style="text-align:right; font-weight:bold;">
                                    {{ number_format($row->Prod_Total_Qty, 3) }}
                                </td>
                                <td class="text-end" style="text-align:right; font-weight:bold; 
                                    @if($row->Difference > 0) color: #ffc107;
                                    @elseif($row->Difference < 0) color: #dc3545;
                                    @else color: #28a745;
                                    @endif">
                                    {{ number_format($row->Difference, 3) }}
                                </td>
                                <td class="text-center">
                                    <span class="badge {{ $statusClass }}" style="font-size: 12px; padding: 5px 10px;">
                                        {{ $statusIcon }} {{ $row->Status }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    <span class="badge {{ $prodStatusClass }}" style="font-size: 12px; padding: 5px 10px;">
                                        {{ $row->Production_Status }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="font-weight-bold bg-light">
                        <tr>
                            <td colspan="6" class="text-right"><strong>Total:</strong></td>
                            <td class="text-end" style="text-align:right"><strong>{{ number_format($totalStockQty, 3) }}</strong></td>
                            <td></td>
                            <td class="text-end"><strong>{{ number_format($totalProdPending, 3) }}</strong></td>
                            <td class="text-end"><strong>{{ number_format($totalProdConfirmed, 3) }}</strong></td>
                            <td class="text-end"><strong>{{ number_format($totalProdTotal, 3) }}</strong></td>
                            <td class="text-end"><strong>{{ number_format($totalDifference, 3) }}</strong></td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            
            <!-- Summary Cards -->
            <div class="row mt-4">
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <h5 class="card-title">Matched Products</h5>
                            <h2>{{ $matchedCount }}</h2>
                            <small>Stock equals Production</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-warning text-white">
                        <div class="card-body">
                            <h5 class="card-title">Excess Stock</h5>
                            <h2>{{ $excessCount }}</h2>
                            <small>Stock > Production</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-danger text-white">
                        <div class="card-body">
                            <h5 class="card-title">Shortage</h5>
                            <h2>{{ $shortageCount }}</h2>
                            <small>Stock < Production</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-info text-white">
                        <div class="card-body">
                            <h5 class="card-title">Production Pending</h5>
                            <h2>{{ $pendingCount }}</h2>
                            <small>Items with pending production</small>
                        </div>
                    </div>
                </div>
            </div>
        @else
            <div class="alert alert-info">
                <i class="fa fa-info-circle"></i> No records found for the selected filters.
            </div>
        @endif
    </div>
@endif
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('script')
<script>
    $(document).ready(function() {
        $('#value-table').DataTable({
            // "pageLength": 25,
            // "lengthMenu": [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
            "order": [[1, "asc"]],
            "columnDefs": [
                { "orderable": false, "targets": [0] }
            ]
        });
        
        $('#product-select, #category-select').select2({
            placeholder: 'Select option',
            allowClear: true,
            width: '100%'
        });
    });
    
    function exportTableToExcel(tableID, reportName) {
        let table = document.getElementById(tableID);
        let clonedTable = table.cloneNode(true);
        
        // Style headers
        for (let header of clonedTable.rows[0].cells) {
            header.style.fontWeight = 'bold';
            header.style.backgroundColor = '#343a40';
            header.style.color = '#ffffff';
        }
        
        let workbook = XLSX.utils.table_to_book(clonedTable, { sheet: "Reconciliation Report" });
        XLSX.writeFile(workbook, `${reportName}.xlsx`);
    }
</script>

<style>
    .badge-success {
        background-color: #28a745;
        color: white;
    }
    .badge-warning {
        background-color: #ffc107;
        color: #212529;
    }
    .badge-danger {
        background-color: #dc3545;
        color: white;
    }
    .badge-info {
        background-color: #17a2b8;
        color: white;
    }
    .table th {
        background-color: #343a40;
        color: white;
        font-weight: 600;
    }
    .table-hover tbody tr:hover {
        background-color: #f5f5f5;
    }
    .card {
        transition: transform 0.3s;
    }
    .card:hover {
        transform: translateY(-5px);
    }
    .text-end {
        text-align: right !important;
    }
    .text-center {
        text-align: center !important;
    }
</style>
@endsection