@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Warehouse stock</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     <div class="row">
                    <div class="col-6 col-md-6 col-sm-6 col-xs-12" >
                             
                    </div>
                    <div class="col-6 col-md-6 col-sm-6 col-xs-12  heading" style="text-align:end;">
                    <form method="GET" action="{{ url('current-stock-report') }}">
    <div class="form-group">
        <label for="filter_stock">Filter by Stock:</label>
        <select name="filter_stock" id="filter_stock" class="form-control" onchange="this.form.submit()">
            <!-- <option value="all" {{ $filterStock == 'all' ? 'selected' : '' }}>All Stock</option> -->
            <option value="warehouse_stock" {{ $filterStock == 'warehouse_stock' ? 'selected' : '' }}>Warehouse Stock</option>
            <!-- <option value="van_stock" {{ $filterStock == 'van_stock' ? 'selected' : '' }}>Van Stock</option> -->
            <option value="location_wise" {{ $filterStock == 'location_wise' ? 'selected' : '' }}>Location Wise </option>
        </select>
    </div>
</form>
                    </div>
                       
                    <button type="button" class="btn btn-primary mb-2" id="myexel" target="_blank" onclick="exportTableToExcel('value-table', 'Stock Report')">
    <i class="fa fa-file-excel-o"></i>
</button>
                </div>

                    
@if($message = Session::get('success'))
<div class="alert alert-sucess">
  <p>{{$message}}</p>
</div>
@endif
 
                 
                  <p class="card-description">
                
                  </p>
                  <div class="table-responsive">
   <table class="table table-bordered">
    <thead>
        <tr>
            <th>Product</th>
            <th>Unit</th>
            <th>Location Type</th>
            <th>Location Name</th>
            <th>Stock</th>
        </tr>
    </thead>
    <tbody>
        @foreach($products as $product)
            @foreach($product->productDetail as $detail)

                {{-- Warehouse Stock --}}
                @php
                    $warehouseGroups = $detail->warehouseStockTransactions
                        ->where('item_id', $detail->product_id)
                        ->groupBy('warehouse_id');
                @endphp

                @foreach($warehouseGroups as $warehouseId => $transactions)
                    @php
                        $warehouse = $warehouses->firstWhere('id', $warehouseId);
                        $totalIn = $transactions->sum('total_in');
                        $totalOut = $transactions->sum('total_out');
                        $stock = $detail->qty != 0 ? ($totalIn - $totalOut) / $detail->qty : 0;
                    @endphp
                    @if($stock != 0)
                        <tr>
                            <td>{{ $product->product_name }} ({{ $product->code }})</td>
                            <td>{{ $detail->unit_name }}</td>
                            <td>Warehouse</td>
                            <td>{{ $warehouse->name ?? 'N/A' }}</td>
                            <td>{{ number_format($stock, 2) }}</td>
                        </tr>
                    @endif
                @endforeach

                {{-- Van Stock --}}
                @php
                    $vanGroups = $detail->stockTransactions
                        ->where('item_id', $detail->product_id)
                        ->groupBy('van_id');
                @endphp

                @foreach($vanGroups as $vanId => $transactions)
                    @php
                        $van = $vans->firstWhere('id', $vanId);
                        $totalIn = $transactions->sum('total_in');
                        $totalOut = $transactions->sum('total_out');
                        $stock = $detail->qty != 0 ? ($totalIn - $totalOut) / $detail->qty : 0;
                    @endphp
                    @if($stock != 0)
                        <tr>
                            <td>{{ $product->product_name }} ({{ $product->code }})</td>
                            <td>{{ $detail->unit_name }}</td>
                            <td>Van</td>
                            <td>{{ $van->name ?? 'N/A' }}</td>
                            <td>{{ number_format($stock, 2) }}</td>
                        </tr>
                    @endif
                @endforeach

            @endforeach
        @endforeach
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
