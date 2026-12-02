@extends('layouts.layout')
@section('content')

<div class="main-panel">
    <div class="content-wrapper">
        <div class="col-lg-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    
                    <!-- Page Title -->
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <h4 class="card-title">Stock Report</h4>
                        </div>
                        <div class="col-md-6 text-right">
                            <button type="button" class="btn btn-success" id="myexel" onclick="exportTableToExcel('value-table', 'Stock Report')">
                                <i class="fa fa-file-excel-o"></i> Export
                            </button>
                        </div>
                    </div>

                    <!-- Filters Form -->
                    <form method="GET" action="{{ url('current-stock-report') }}">
                        <div class="form-row row">
                            <div class="form-group col-md-3">
                                <label for="filter_stock">Filter Stock Type</label>
                                <select name="filter_stock" id="filter_stock" class="form-control" onchange="this.form.submit()">
                                    <!-- <option value="all" {{ $filterStock == 'all' ? 'selected' : '' }}>All Stock</option> -->
                                    <option value="warehouse_stock" {{ $filterStock == 'warehouse_stock' ? 'selected' : '' }}>Warehouse Stock</option>
                                    <!-- <option value="van_stock" {{ $filterStock == 'van_stock' ? 'selected' : '' }}>Van Stock</option> -->
                                    <option value="location_wise" {{ $filterStock == 'location_wise' ? 'selected' : '' }}>Location Wise</option>
                                </select>
                            </div>

                            <div class="form-group col-md-3">
                                <label for="category_id">Category</label>
                                <select name="category_id" class="form-control" onchange="this.form.submit()">
                                    <option value="">All Categories</option>
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat->id }}" {{ $categoryId == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="form-group col-md-3">
                                <label for="sub_category_id">Subcategory</label>
                                <select name="sub_category_id" class="form-control" onchange="this.form.submit()">
                                    <option value="">All Subcategories</option>
                                    @foreach($subCategories as $sub)
                                        <option value="{{ $sub->id }}" {{ $subCategoryId == $sub->id ? 'selected' : '' }}>{{ $sub->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="form-group col-md-3">
                                <label for="warehouse_id">Warehouse</label>
                                <select name="warehouse_id" class="form-control" onchange="this.form.submit()">
                                    <option value="">All Warehouses</option>
                                    @foreach($warehouses as $wh)
                                        <option value="{{ $wh->id }}" {{ $warehouseId == $wh->id ? 'selected' : '' }}>{{ $wh->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </form>

                    <!-- Flash Message -->
                    @if($message = Session::get('success'))
                        <div class="alert alert-success">{{ $message }}</div>
                    @endif

                    <!-- Table Section -->
                    <div class="table-responsive mt-4">
                        <table class="table table-hover" id="value-table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Code</th>
                                    <th>Name</th>
                                    <th>Type</th>
                                    <th>Unit</th>
                                    <th>Stock</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if($filterStock === 'location_wise')
                                    @forelse($results as $key => $row)
                                        <tr>
                                            <td>{{ $key + 1 }}</td>
                                            <td>{{ $row->code }}</td>
                                            <td>{{ $row->name }}</td>
                                            <td>{{ $row->product_type }}</td>
                                            <td>{{ $row->unit_name }}</td>
                                            <td>{{ number_format($row->stock, 2) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6">No location-wise stock records found.</td>
                                        </tr>
                                    @endforelse
                                @else
                                    @forelse($results as $key => $product)
                                        <tr id="{{ $product->id }}">
                                            <td>{{ $key + 1 }}</td>
                                            <td>{{ $product->code }}</td>
                                            <td>{{ $product->name }}</td>
                                            <td>{{ $product->product_type }}</td>
                                            <td>
                                                @foreach($product->productDetail as $i => $detail)
                                                    @if($i > 0) | @endif
                                                    {{ $detail->unit_name }}
                                                @endforeach
                                            </td>
                                            <td>
                                                @foreach($product->productDetail as $i => $detail)
                                                    @if($i > 0) | @endif
                                                    @php
                                                        if ($detail->base_unit === 'Yes') {
                                                            $stock = ($detail->in_qty ?? 0) - ($detail->out_qty ?? 0);
                                                        } elseif ($detail->qty != 0) {
                                                            if ($filterStock === 'all') {
                                                                $totalIn = ($detail->wh_in_qty ?? 0) + ($detail->van_in_qty ?? 0);
                                                                $totalOut = ($detail->wh_out_qty ?? 0) + ($detail->van_out_qty ?? 0);
                                                                $stock = ($totalIn - $totalOut) / $detail->qty;
                                                            } else {
                                                                $stock = (($detail->in_qty ?? 0) - ($detail->out_qty ?? 0)) / $detail->qty;
                                                            }
                                                        } else {
                                                            $stock = 0;
                                                        }
                                                    @endphp
                                                    {{ number_format($stock, 2) }}
                                                @endforeach
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6">Sorry, no records found!</td>
                                        </tr>
                                    @endforelse
                                @endif
                            </tbody>
                        </table>
                    </div> <!-- .table-responsive -->

                </div> <!-- .card-body -->
            </div> <!-- .card -->
        </div> <!-- .grid-margin -->
    </div> <!-- .content-wrapper -->
</div> <!-- .main-panel -->

            
@endsection
@section('script')
<script>
    $(document).ready( function () {
    $('#value-table1').DataTable();
} );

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
