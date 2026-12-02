@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Audit Stock Report</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                    <!-- Page Title -->
                    <div class="row mb-3">
                        <div class="col-md-6"> 
                            
                        </div>
                        <div class="col-md-6 text-right">
                            @if($generateClicked && count($results) > 0)
                                <button type="button" class="btn btn-success" id="myexel" onclick="exportTableToExcel('value-table', 'Audit Stock Report')">
                                    <i class="fa fa-file-excel-o"></i> Export
                                </button>
                            @endif
                        </div>
                    </div>

                    <!-- Error Messages -->
                    @if($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <ul class="mb-0">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    @endif

                    @if($message = Session::get('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fa fa-warning"></i> {{ $message }}
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    @endif

                    @if($message = Session::get('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fa fa-check"></i> {{ $message }}
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    @endif

                    <!-- Filters Form -->
                    <form method="GET" action="{{ url('audit-stock-report') }}" id="reportForm">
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
                                <label for="from_date">From Date <span class="text-danger">*</span></label>
                                <input type="date" name="from_date" class="form-control" value="{{ $fromDate ?? now()->toDateString() }}" required>

                            </div>
                            
                            <div class="form-group col-md-2">
                                <label for="to_date">To Date <span class="text-danger">*</span></label>
<input type="date" name="to_date" class="form-control" value="{{ $toDate ?? now()->toDateString() }}" required>                            </div>
                            
                            <div class="form-group col-md-2">
                                <label>&nbsp;</label>
                                <div>
                                    <button type="submit" name="generate" value="1" class="btn btn-primary">
                                        <i class="fa fa-refresh"></i> Generate Report
                                    </button>
                                    <a href="{{ url('audit-stock-report') }}" class="btn btn-secondary">
                                        <i class="fa fa-times"></i> Clear
                                    </a>
                                </div>
                            </div>
                        </div>
                    </form>

                    <!-- Table Section -->
                    @if($generateClicked)
                        <div class="mt-4">
                            @if(count($results) > 0)
                                <div class="table-responsive">
                                    <table id="value-table" class="table table-bordered table-striped table-hover">
                                        <thead class="thead-dark text-center">
                                            <tr>
                                                <th>#</th>
                                                <th>Item</th>
                                                <th>Product Type</th>
                                                <th>Category</th>
                                                <th>Unit</th>
                                                <th style="text-align:right">Opening Qty</th>
                                                <th style="text-align:right">In Qty</th>
                                                <th style="text-align:right">Out Qty</th>
                                                <th style="text-align:right">Balance Qty</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @php
                                                $totalOpening = 0;
                                                $totalIn = 0;
                                                $totalOut = 0;
                                                $totalBalance = 0;
                                            @endphp
                                            @foreach($results as $index => $row)
                                            @php
                                                $totalOpening += $row->Opening_Qty ?? 0;
                                                $totalIn += $row->In_Qty ?? 0;
                                                $totalOut += $row->Out_Qty ?? 0;
                                                $totalBalance += $row->Balance_Qty ?? 0;
                                            @endphp
                                                <tr>
                                                    <td class="text-center">{{ $index + 1 }}</td>
                                                    <td>{{ $row->Item ?? '-' }}</td>
                                                    <td>{{ $row->Product_Type ?? '-' }}</td>
                                                    <td>{{ $row->Category ?? '-' }}</td>
                                                    <td>{{ $row->Unit ?? '-' }}</td>
                                                    <td class="text-end" style="text-align:right">{{ number_format($row->Opening_Qty ?? 0, 3) }}</td>
                                                    <td class="text-end" style="text-align:right">{{ number_format($row->In_Qty ?? 0, 3) }}</td>
                                                    <td class="text-end" style="text-align:right">{{ number_format($row->Out_Qty ?? 0, 3) }}</td>
                                                    <td class="text-end" style="text-align:right">{{ number_format($row->Balance_Qty ?? 0, 3) }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                        <tfoot>
                                            <tr class="font-weight-bold bg-light">
                                                <td colspan="5" class="text-right"><strong>Total</strong></td>
                                                <td class="text-end" style="text-align:right"><strong>{{ number_format($totalOpening, 3) }}</strong></td>
                                                <td class="text-end" style="text-align:right"><strong>{{ number_format($totalIn, 3) }}</strong></td>
                                                <td class="text-end" style="text-align:right"><strong>{{ number_format($totalOut, 3) }}</strong></td>
                                                <td class="text-end" style="text-align:right"><strong>{{ number_format($totalBalance, 3) }}</strong></td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            @else
                                <div class="alert alert-info">
                                    <i class="fa fa-info-circle"></i> No audit stock records found for the selected filters.
                                </div>
                            @endif
                        </div>
                    @endif
                </div> <!-- .card-body -->
            </div> <!-- .card -->
        </div> <!-- .grid-margin -->
    </div> <!-- .content-wrapper -->
</div> <!-- .main-panel -->

@endsection

@section('script')
<script>
    $(document).ready(function() {
        $('#product-select').select2({
            placeholder: 'Select a product',
            allowClear: true,
            width: '100%'
        });
        
        $('#category-select').select2({
            placeholder: 'Select a category',
            allowClear: true,
            width: '100%'
        });
        
        // Validate form before submission
        $('#reportForm').on('submit', function(e) {
            var fromDate = $('input[name="from_date"]').val();
            var toDate = $('input[name="to_date"]').val();
            
            if (!fromDate || !toDate) {
                e.preventDefault();
                alert('Please select both From Date and To Date');
                return false;
            }
            
            if (fromDate > toDate) {
                e.preventDefault();
                alert('From Date must be less than or equal to To Date');
                return false;
            }
        });
    });
</script>

<script>
    function exportTableToExcel(tableID, reportName) {
        let table = document.getElementById(tableID);
        let clonedTable = table.cloneNode(true);
        
        for (let header of clonedTable.rows[0].cells) {
            header.style.fontWeight = 'bold';
        }
        
        let workbook = XLSX.utils.table_to_book(clonedTable, { sheet: "Sheet 1" });
        XLSX.writeFile(workbook, `${reportName}.xlsx`);
    }
</script>
@endsection