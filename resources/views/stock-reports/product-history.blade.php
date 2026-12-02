@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Product stock history</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     
               <form class="form-sample" action="{{ url('product-history') }}" method="get">
    <div class="row">
        <!-- Van Dropdown -->
        <div class="col-md-4 col-sm-6 col-xs-12">
            <select class="form-control select2" name="van_id">
                <option value="0">Select Van</option>
                @foreach($van as $va)
                    <option value="{{ $va->id }}" {{ request('van_id') == $va->id ? 'selected' : '' }}>
                        {{ $va->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <!-- User Dropdown -->
        <div class="col-md-4 col-sm-6 col-xs-12">
            <select class="form-control select2" name="user_id">
                <option value="0">Select User</option>
                @foreach($user as $usr)
                    <option value="{{ $usr->id }}" {{ request('user_id') == $usr->id ? 'selected' : '' }}>
                        {{ $usr->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <!-- Product Dropdown with Select2 -->
        <div class="col-md-4 col-sm-6 col-xs-12">
            <select class="form-control select2-product" name="product_id" id="product_id">
                <option value="">Select Product</option>
                @foreach($product as $pro)
                    <option value="{{ $pro->id }}" {{ request('product_id') == $pro->id ? 'selected' : '' }}>
                        {{ $pro->name }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="row mz-filters">
        <!-- From Date -->
        <div class="col-md-4 col-sm-6 col-xs-12 mt-2">
            <label>From Date</label>
<input type="date" name="from_date" class="form-control" value="{{ request('from_date', date('Y-m-d')) }}">
        </div>

        <!-- To Date -->
        <div class="col-md-4 col-sm-6 col-xs-12 mt-2">
            <label>To Date</label>
<input type="date" name="to_date" class="form-control" value="{{ request('to_date', date('Y-m-d')) }}">
        </div>

        <!-- Buttons -->
        <div class="col-md-4 col-sm-6 col-xs-12 mt-2">
            <div class="submitbutton d-flex gap-2">
                <button type="submit" class="btn btn-primary mb-2">Get</button>
                <button type="button" class="btn btn-success mb-2" id="myexel" onclick="exportTableToExcel('value-table', 'Product History')">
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
 
                 
                  <p class="card-description">
                
                  </p>
                  <div class="table-responsive">
                            <table class="table table-hover" id="value-table">
                      <thead>
                        <tr>
                        <th>Transaction No</th>
                          <th>Item</th>
                          <th>Date</th>
                          <th>Unit</th>
                          <th class="text-right">In</th>
                          <th class="text-right">Out</th>
                          <th class="text-right">Base Unit In</th>
                          <th class="text-right">Base Unit Out</th>
                          <th>Description</th>
                           <th>Van</th>
                            <th>User</th>
                        </tr>
                      </thead>
                      <tbody>
                           <tr>
                             <td>Opening Stock</td>
                            <td colspan="10"> @foreach($openingstock as $op) {{$op[0]}}:{{$op[1]}}   @endforeach</td>

                      </tr>
                      @if(count($results))
                        @foreach($results as $key=>$result)
                        <tr id="{{$result->id}}">
                             <td>{{$result->invoice_number}}</td>
                            <td class="name">@foreach($result->products as $p){{$p->name}}@endforeach</td>
                            <td>{{ sys_date($result->in_date) }} {{$result->in_time}}</td>
                            <td class="name">  @foreach($result->units as $uni){{$uni->name}}@endforeach</td>
                            <td class="name text-right">{{$result->in_qty}}</td>
                            <td class="name text-right">{{$result->out_qty}}</td>
                            <td class="name text-right">{{$result->converted_in_qty}}</td>
                            <td class="name text-right">{{$result->converted_out_qty}}</td>
                             <td>{{$result->description}}</td>
                              <td> @foreach($result->van as $va){{$va->name}}@endforeach</td>
                              <td> @foreach($result->user as $usr){{$usr->name}}@endforeach</td>
                           
                      </tr>
                     
                  
                        @endforeach
                        @else
                        <tr><td colspan="11">Sorry, No Records found!</td></tr>
                        @endif
                        <tr>
                             <td>Closing Stock</td>
                            <td colspan="10"> @foreach($closingstock as $close) {{$close[0]}}:{{$close[1]}}   @endforeach</td>

                      </tr>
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
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<!-- Add this if you want better styling with Bootstrap theme -->

<script>
    $(document).ready(function() {
        // Initialize DataTable
        // $('#value-table').DataTable();
        
        // Initialize Select2 for all dropdowns
        $('.select2').select2({
            theme: 'bootstrap',
            placeholder: 'Select an option',
            allowClear: true
        });
        
        // Special configuration for Product dropdown with search
        $('#product_id').select2({
            theme: 'bootstrap',
            placeholder: 'Search or select product',
            allowClear: true,
            width: '100%',
            dropdownAutoWidth: true,
            minimumResultsForSearch: 0, // Always show search
            // Optional: Add custom styling or functionality
            templateResult: formatProduct,
            templateSelection: formatProductSelection
        });
        
        // Optional: Format function for product display
        function formatProduct(product) {
            if (!product.id) {
                return product.text;
            }
            return $('<span>' + product.text + '</span>');
        }
        
        // Optional: Format function for selected product display
        function formatProductSelection(product) {
            return product.text;
        }
    });

    // Excel export function (keep your existing function)
   
</script>
<script>

    // NOTE: exportTableToExcel() below calls XLSX.utils / XLSX.writeFile,
    // which requires the SheetJS library. It was never loaded on this page,
    // causing "Uncaught ReferenceError: XLSX is not defined" when the
    // export button is clicked. Loading it here, before the function that
    // uses it, fixes that.
    //
    // Using xlsx-js-style (not the plain community xlsx.full.min.js) because
    // the plain community build silently DROPS cell styles (fill color,
    // font color, etc.) when writing the file — it can only read styles,
    // not write them. xlsx-js-style is an API-compatible fork that adds
    // style-writing support, which is required for the header background
    // color below to actually show up in the downloaded .xlsx file.
</script>
<script src="https://cdn.jsdelivr.net/npm/xlsx-js-style@1.2.0/dist/xlsx.bundle.js"></script>
<script>

    function exportTableToExcel(tableID, reportName) {
    // Get the table element by ID
    let table = document.getElementById(tableID);

    // Clone the table to avoid altering the original table in the DOM
    let clonedTable = table.cloneNode(true);

    // Find the "Action" column index by matching the header text
    let actionColIndex = -1;
    const headerCells = clonedTable.rows[0].cells;

    for (let i = 0; i < headerCells.length; i++) {
        if (headerCells[i].innerText.trim().toLowerCase() === 'action') {
            actionColIndex = i;
            break;
        }
    }

    // Remove the "Action" column if it exists
    if (actionColIndex !== -1) {
        for (let row of clonedTable.rows) {
            if (actionColIndex < row.cells.length) {
                row.deleteCell(actionColIndex);
            }
        }
    } else {
        console.warn("Action column not found. No column removed.");
    }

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
    let worksheet = workbook.Sheets["Sheet 1"];

    // Apply a background color + bold white font to the header row.
    // Also right-align any column whose header text suggests it holds a
    // quantity (In, Out, Base Unit In, Base Unit Out, Qty, etc.), matching
    // the on-screen table's right-aligned qty columns.
    const headerFillColor = "4472C4"; // change this hex to match your brand color
    const qtyHeaderPattern = /\b(in|out|qty|quantity)\b/i;
    const range = XLSX.utils.decode_range(worksheet["!ref"]);

    for (let col = range.s.c; col <= range.e.c; col++) {
        const headerCellAddress = XLSX.utils.encode_cell({ r: 0, c: col });
        const headerCell = worksheet[headerCellAddress];
        if (!headerCell) continue;

        headerCell.s = {
            fill: { fgColor: { rgb: headerFillColor } },
            font: { bold: true, color: { rgb: "FFFFFF" } },
            alignment: { horizontal: "center", vertical: "center" }
        };

        // If this column's header looks like a quantity column, right-align
        // its data cells too (real numeric cells already right-align by
        // default in Excel, but this keeps it consistent even if a value
        // ends up stored as text, e.g. an empty/zero cell).
        const headerText = (headerCell.v || "").toString();
        if (qtyHeaderPattern.test(headerText)) {
            for (let row = range.s.r + 1; row <= range.e.r; row++) {
                const dataCellAddress = XLSX.utils.encode_cell({ r: row, c: col });
                const dataCell = worksheet[dataCellAddress];
                if (dataCell) {
                    dataCell.s = { alignment: { horizontal: "right" } };
                }
            }
        }
    }

    // Use the report name as the filename for the Excel file
    XLSX.writeFile(workbook, `${reportName}.xlsx`);
}

    </script>
    <style>
    /* Increase the height of Select2 dropdown */
    .select2-container--bootstrap .select2-results > .select2-results__options {
        max-height: 400px !important; /* Adjust this value as needed */
    }
    
    /* Optional: Increase individual option height */
    .select2-container--bootstrap .select2-results__option {
        padding: 8px 12px !important;
        line-height: 1.5 !important;
    }
    
    /* Increase the select box height itself */
    .select2-container--bootstrap .select2-selection {
        min-height: 45px !important; /* Adjust this value */
        height: auto !important;
    }
    
    .select2-container--bootstrap .select2-selection--single {
        height: 45px !important; /* Adjust this value */
    }
    
    .select2-container--bootstrap .select2-selection--single .select2-selection__rendered {
        line-height: 45px !important; /* Should match the height */
        height: 100% !important;
        display: flex !important;
        align-items: center !important;
    }
    
    .select2-container--bootstrap .select2-selection__arrow {
        height: 45px !important; /* Adjust this value */
    }
    
    /* Adjust for multi-select if needed */
    .select2-container--bootstrap .select2-selection--multiple {
        min-height: 45px !important;
    }
</style>
@endsection
