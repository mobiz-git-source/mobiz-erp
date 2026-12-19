@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Current stock</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                    <!-- Page Title -->
                    <div class="row mb-3">
                        <div class="col-md-6"> 
                            
                        </div>
                        <div class="col-md-6 text-right">
                            @if($generateClicked && count($results) > 0)
                                <button type="button" class="btn btn-success" id="myexel" onclick="exportTableToExcel('value-table', 'Stock Report')">
                                    <i class="fa fa-file-excel-o"></i> Export
                                </button>
                            @endif
                        </div>
                    </div>

                    <!-- Filters Form -->
<form method="GET" action="{{ url('current-stock-report') }}">
    <div class="form-row row mz-filters">
        <div class="form-group col-md-2">
            <label for="filter_stock">Filter Stock Type</label>
            <select name="filter_stock" id="filter_stock" class="form-control">
                <option value="warehouse_stock" {{ $filterStock == 'warehouse_stock' ? 'selected' : '' }}>Warehouse Stock</option>
                <option value="location_wise" {{ $filterStock == 'location_wise' ? 'selected' : '' }}>Location Wise</option>
            </select>
        </div>

        <div class="form-group col-md-2">
            <label for="filter_type">Filter Type</label>
            <select name="filter_type" id="filter_type" class="form-control">
                <option value="summary" {{ $filterType == 'summary' ? 'selected' : '' }}>Summary</option>
                <option value="detail" {{ $filterType == 'detail' ? 'selected' : '' }}>Detail</option>

            </select>
        </div>

        <div class="form-group col-md-6 mz-wide">
            <label for="product-select">Product</label>
            <select name="product_id" class="form-control" id="product-select">
               <option value="">-- Select Product --</option>
                @foreach($products as $pro)
                    <option value="{{ $pro->id }}" {{ $productId == $pro->id ? 'selected' : '' }}>{{ $pro->name }}</option>
                @endforeach
            </select>
        </div>
        
        <div class="form-group col-md-2">
            <label for="product_type">Product Type</label>
            <select name="product_type" class="form-control">
                <option value="">All Types</option>
                @foreach($productTypes as $type)
                    <option value="{{ $type }}" {{ $productType == $type ? 'selected' : '' }}>{{ $type }}</option>
                @endforeach
            </select>
        </div>
        
        <div class="form-group col-md-2">
            <label for="category_id">Category</label>
            <select name="category_id" class="form-control">
                <option value="">All Categories</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ $categoryId == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="form-group col-md-2">
            <label for="sub_category_id">Subcategory</label>
            <select name="sub_category_id" class="form-control">
                <option value="">All Subcategories</option>
                @foreach($subCategories as $sub)
                    <option value="{{ $sub->id }}" {{ $subCategoryId == $sub->id ? 'selected' : '' }}>{{ $sub->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="form-group col-md-2">
            <label for="warehouse_id">Warehouse</label>
            <select name="warehouse_id" class="form-control">
                <option value="">All Warehouses</option>
                @foreach($warehouses as $wh)
                    <option value="{{ $wh->id }}" {{ $warehouseId == $wh->id ? 'selected' : '' }}>{{ $wh->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group col-md-2">
    <label for="location_type">Location Type</label>
    <select name="location_type" class="form-control">
        <option value="store" {{ request('location_type', 'store') == 'store' ? 'selected' : '' }}>Store</option>
        <option value="production" {{ request('location_type') == 'production' ? 'selected' : '' }}>Production</option>
        <option value="all" {{ request('location_type') == 'all' ? 'selected' : '' }}>All</option>
    </select>
</div>
        <div class="form-group col-md-3">
            <label>&nbsp;</label>
            <div>
                <button type="submit" name="generate" value="1" class="btn btn-primary">
                    <i class="fa fa-refresh"></i> Generate Report
                </button>
                <a href="{{ url('current-stock-report') }}" class="btn btn-secondary">
                    <i class="fa fa-times"></i> Clear Filters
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
                  <!-- Table Section -->
@if($generateClicked)
    <div class="mt-4">
        <h5 class="mb-3">
            @if(count($results) > 0)
                Showing {{ count($results) }} record(s) - {{ $filterType == 'summary' ? 'Summary View' : 'Detailed View' }}
            @else
                No records found
            @endif
        </h5>
        
        @if(count($results) > 0)
            <div class="table-responsive">
                <table id="value-table" class="table table-bordered table-striped table-hover">
                    <thead class="thead-dark text-center">
                        <tr>
                            <th>#</th>
                            <th>Warehouse</th>
                            <th>Item</th>
                            <th>Product Type</th>
                            <th>Category</th>
                            <th>Sub Category</th>
                            @if($filterType == 'detail')
                                <th>Batch</th>
                                <th>Expiry</th>
                            @endif
                            <th>Unit 1</th>
                            <th style="text-align:right">Qty 1</th>
                            <th >Unit 2</th>
                            <th style="text-align:right">Qty 2</th>
                            <th>Unit 3</th>
                            <th style="text-align:right">Qty 3</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
    $totalQty1 = 0;
    $totalQty2 = 0;
    $totalQty3 = 0;

    // A column total only means something when every row in it is the same unit
    // (e.g. all KG). That's always true when one product is selected, and also
    // when the rows simply share one unit. Mixed units (KG + PCS) → no total.
    $rowsCollection = collect($results);
    $sameUnit = function ($col) use ($rowsCollection) {
        $units = $rowsCollection->pluck($col)->map(fn($u) => $u === null ? null : strtolower(trim($u)))->unique();
        return $units->count() === 1 && $units->first() !== null && $units->first() !== '';
    };
    $showTotal1 = $sameUnit('Unit_1');
    $showTotal2 = $sameUnit('Unit_2');
    $showTotal3 = $sameUnit('Unit_3');
@endphp
                        @foreach($results as $index => $row)
                        @php
    $totalQty1 += $row->Qty_1 ?? 0;
    $totalQty2 += $row->Qty_2 ?? 0;
    $totalQty3 += $row->Qty_3 ?? 0;
@endphp
                            <tr>
                                <td class="text-center">{{ $index + 1 }}</td>
                                <td>{{ $row->Warehouse }}</td>
                                <td>{{ $row->Item }}</td>
                                <td>{{ $row->Product_Type ?? '-' }}</td>
                                <td>{{ $row->Category ?? '-' }}</td>
                                <td>{{ $row->Sub_Category ?? '-' }}</td>
                                
                                @if($filterType == 'detail')
                                    <td>{{ $row->batch_code ?? '-' }}</td>
                                    <td>{{ $row->expiry ? sys_date($row->expiry) : '-' }}</td>
                                @endif

                                <td>{{ $row->Unit_1 ?? '-' }}</td>
                                <td class="text-end" style="text-align:right">{{ number_format($row->Qty_1, 3) }}</td>

                                <td>{{ $row->Unit_2 ?? '-' }}</td>
                                <td class="text-end" style="text-align:right">
                                    {{ $row->Qty_2 !== null ? number_format($row->Qty_2, 3) : '-' }}
                                </td>

                                <td>{{ $row->Unit_3 ?? '-' }}</td>
                                <td class="text-end" style="text-align:right">
                                    {{ $row->Qty_3 !== null ? number_format($row->Qty_3, 3) : '-' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
    <tr class="font-weight-bold bg-light">
        <td colspan="{{ $filterType == 'detail' ? 8 : 6 }}" class="text-right">Total</td>

        <td>{{ $showTotal1 ? $results[0]->Unit_1 : '' }}</td>
        <td class="text-end" style="text-align:right">{{ $showTotal1 ? number_format($totalQty1, 3) : '-' }}</td>

        <td>{{ $showTotal2 ? $results[0]->Unit_2 : '' }}</td>
        <td class="text-end" style="text-align:right">{{ $showTotal2 ? number_format($totalQty2, 3) : '-' }}</td>

        <td>{{ $showTotal3 ? $results[0]->Unit_3 : '' }}</td>
        <td class="text-end" style="text-align:right">{{ $showTotal3 ? number_format($totalQty3, 3) : '-' }}</td>
    </tr>
    @if(!$showTotal1)
    <tr>
        <td colspan="{{ $filterType == 'detail' ? 14 : 12 }}" class="text-muted small">
            Totals are shown only when all rows are in the same unit — select one product to see them.
        </td>
    </tr>
    @endif
</tfoot>
                </table>
            </div>
        @else
            <div class="alert alert-info">
                <i class="fa fa-info-circle"></i> No stock records found for the selected filters.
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
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
<script>
    $(document).ready(function() {
        $('#product-select').select2({
            placeholder: 'Select a product',
            allowClear: true,
            width: '100%',
            dropdownAutoWidth: true   // long product names show in full in the list
        });
        // the full name on hover when it is cut in the box
        $('#product-select').next('.select2').find('.select2-selection__rendered').each(function () { this.title = $(this).text().replace(/^×/, '').trim(); });

        // Automatically submit form when product is selected
        $('#product-select').on('change', function() {
            this.form.submit();
        });
    });
</script>
<!-- <script src="https://unpkg.com/table-to-excel@1.1.0/dist/tableToExcel.min.js"></script> -->
<script>
    // function exportTableToExcel(tableID, filename = 'invoice-report.xlsx') {
    //     let table = document.getElementById(tableID);
    //     let workbook = XLSX.utils.table_to_book(table, { sheet: "Sheet 1" });
    //     XLSX.writeFile(workbook, filename);
    // }
    function exportTableToExcel(tableID, reportName) {
    // Get the table element by ID
    let table = document.getElementById(tableID);

    // Clone the table to avoid altering the original table in the DOM
    let clonedTable = table.cloneNode(true);

    // Find the "Action" column index by matching the header text
    let actionColIndex = -1;
    const headerCells = clonedTable.rows[0].cells;

 

    // Style headers and right-align "Total" and "Grand Total" columns
    for (let header of clonedTable.rows[0].cells) {
        header.style.fontWeight = 'bold'; // Make headers bold
    }

    // Iterate over rows to style the "Total" and "Grand Total" cells
    for (let row of clonedTable.rows) {
        for (let cell of row.cells) {
            // Align "Total" and "Grand Total" cells to the right and bold them
            if (cell.innerText.toLowerCase().includes('total') || cell.innerText.toLowerCase().includes('grand total')) {
                cell.style.textAlign = 'right'; // Align text to the right
                cell.style.fontWeight = 'bold'; // Make bold
            }
        }
    }

    // Convert the styled cloned table to a workbook
    let workbook = XLSX.utils.table_to_book(clonedTable, { sheet: "Sheet 1" });

    // Use the report name as the filename for the Excel file
    XLSX.writeFile(workbook, `${reportName}.xlsx`);
}

    </script>
@endsection
