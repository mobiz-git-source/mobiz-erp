@extends('layouts.layout')

@section('content')
<style>
@media print {
  @page {
    size: A4 landscape;
    margin: 0mm;
  }

  body {
    margin-top: 20mm;
  }

  table {
    width: 100% !important;
    border-collapse: collapse;
    table-layout: fixed;
    font-size: 10px !important;
    page-break-inside: avoid;
  }

  th, td {
    border: 1px solid #000 !important;
    padding: 2px 4px !important;
    white-space: normal !important;
    word-wrap: break-word;
  }
}
</style>
<div class="main-panel">
<div class="content-wrapper">
<div class="col-12 grid-margin createtable">
              <div class="card">
                <div class="card-body">
<div class="container">
    <h2 class="mb-4">Aging Report (Invoice-wise)</h2>

   <form method="GET" action="{{ url('aging-report') }}">
        <div class="row mb-3">
            <div class="col-md-3">
                <label>As On Date</label>
                <input type="date" name="as_on_date" class="form-control" value="{{ $as_on_date }}">
            </div>
            <div class="col-md-3">
                <label>Search</label>
                <input type="text" name="searchQuery" class="form-control" value="{{ $searchQuery }}">
            </div>
          
              <div class="col-md-3">
                <label>User</label>
                <select name="user_id" class="form-control" id="user_id">
                     <option value="all" >All   </option>
                                            @foreach($user as $use)
                                            <option value="{{ $use->id }}" {{ request('user_id') == $use->id ? 'selected' : '' }}>
                                            {{ $use->name }}
                                            </option>
                                               @endforeach
                </select>
            </div>

            <div class="col-md-3">
                <label>Report Type</label>
                <select name="reportType" class="form-control">
                    <option value="All" {{ $reportType == 'All' ? 'selected' : '' }}>All</option>
                    <option value="Receivable" {{ $reportType == 'Receivable' ? 'selected' : '' }}>Receivable</option>
                    <option value="Payable" {{ $reportType == 'Payable' ? 'selected' : '' }}>Payable</option>
                </select>
            </div>
        
        </div>
         <div class="row mb-3">
             <div class="col-md-2">
                 <button type="submit" class="btn btn-primary">Filter</button>
                 
            </div>
            <div class="col-md-2">
                  <!-- <button onclick="printReport()" class="btn btn-secondary mb-3">Print Report</button> -->
            </div>
        </div>
    </form>

  <div class="table-responsive mt-4">
       <table class="table table-bordered mt-4">
          <thead>
         <th style="border:0px solid #000; text-align:center; font-size:30px;" colspan="9">Customer Ageing</th>
        </thead>
        </table>
        <table class="table table-bordered mt-4">
           
        <thead>
            <tr class="bg-secondary text-white">
                <th>Customer Name</th>
                  <th>Invoice Date</th>
                <th>Invoice No</th>

                 <th>Balance</th>
                <th>Days</th>
                <th>0-30</th>
                <th>31-60</th>
                <th>61-90</th>
                <th>91-120</th>
                <th>120+</th>
            </tr>
        </thead>
<tbody>
   
    @forelse($data as $row)
        @php
            $customerTotal = collect($row['invoices'])->sum(function($invoice) {
                return $invoice['amount'] - $invoice['paid'];
            });
        @endphp

        @foreach($row['invoices'] as $invoice)
            <tr>
                <td>{{ $row['name'] }}</td>
                <td>{{ $invoice['invoice_date'] }}</td>
                <td>{{ $invoice['invoice_no'] }}</td>
                <td class="text-end">{{ number_format($invoice['amount'] - $invoice['paid'], 2) }}</td>
                <td class="text-end">{{ $invoice['days'] }}</td>
                <td class="text-end">{{ $invoice['bucket'] == '0_30' ? number_format($invoice['unpaid'], 2) : '' }}</td>
                <td class="text-end">{{ $invoice['bucket'] == '31_60' ? number_format($invoice['unpaid'], 2) : '' }}</td>
                <td class="text-end">{{ $invoice['bucket'] == '61_90' ? number_format($invoice['unpaid'], 2) : '' }}</td>
                <td class="text-end">{{ $invoice['bucket'] == '91_120' ? number_format($invoice['unpaid'], 2) : '' }}</td>
                <td class="text-end">{{ $invoice['bucket'] == '120_plus' ? number_format($invoice['unpaid'], 2) : '' }}</td>
            </tr>
        @endforeach

@if($customerTotal != 0)
    <tr style="background-color: #f8f9fa;">
        <td colspan="3" class="text-end" style="font-weight: bold;">Total Balance for {{ $row['name'] }}</td>
        <td class="text-end" style="font-weight: bold;">{{ number_format($customerTotal, 2) }}</td>
        <td colspan="6"></td>
    </tr>
@endif

    @empty
        <tr>
            <td colspan="13" class="text-center">No data found</td>
        </tr>
    @endforelse
</tbody>


      
    <tr>
        <td colspan="5" class="text-end" style="border:1px solid #000;">Grand Total</td>
        <td class="text-end" style="border:1px solid #000;">{{ number_format($total['0_30'], 2) }}</td>
        <td class="text-end" style="border:1px solid #000;">{{ number_format($total['31_60'], 2) }}</td>
        <td class="text-end" style="border:1px solid #000;">{{ number_format($total['61_90'], 2) }}</td>
        <td class="text-end" style="border:1px solid #000;">{{ number_format($total['91_120'], 2) }}</td>
        <td class="text-end" style="border:1px solid #000;">{{ number_format($total['120_plus'], 2) }}</td>
    </tr>

    </table>
</div>
</div>

</div>
</div>
</div>
</div>
</div>
@endsection

@section('script')
<script src="https://cdn.sheetjs.com/xlsx-latest/package/dist/xlsx.full.min.js"></script>
<script>
document.getElementById('exportExcel').addEventListener('click', function () {
    // Select the table
    var table = document.getElementById('agingReportTable');

    // Convert HTML table to worksheet
    var workbook = XLSX.utils.book_new();
    var worksheet = XLSX.utils.table_to_sheet(table);

    XLSX.utils.book_append_sheet(workbook, worksheet, "Aging Report");

    // Export to file
    XLSX.writeFile(workbook, "Aging_Report.xlsx");
});
</script>

<!-- <script src="https://unpkg.com/table-to-excel@1.1.0/dist/tableToExcel.min.js"></script> -->
<script>
    // function exportTableToExcel(tableID, filename = 'invoice-report.xlsx') {
    //     let table = document.getElementById(tableID);
    //     let workbook = XLSX.utils.table_to_book(table, { sheet: "Sheet 1" });
    //     XLSX.writeFile(workbook, filename);
    // }
//     function exportTableToExcel(tableID, reportName) {
//     // Get the table element by ID
//     let table = document.getElementById(tableID);

//     // Clone the table to avoid altering the original table in the DOM
//     let clonedTable = table.cloneNode(true);

//     // Find the "Action" column index by matching the header text
//     let actionColIndex = -1;
//     const headerCells = clonedTable.rows[0].cells;

 

//     // Style headers and right-align "Total" and "Grand Total" columns
//     for (let header of clonedTable.rows[0].cells) {
//         header.style.fontWeight = 'bold'; // Make headers bold
//     }

//     // Iterate over rows to style the "Total" and "Grand Total" cells
//     for (let row of clonedTable.rows) {
//         for (let cell of row.cells) {
//             // Align "Total" and "Grand Total" cells to the right and bold them
//             if (cell.innerText.toLowerCase().includes('total') || cell.innerText.toLowerCase().includes('grand total')) {
//                 cell.style.textAlign = 'right'; // Align text to the right
//                 cell.style.fontWeight = 'bold'; // Make bold
//             }
//         }
//     }

//     // Convert the styled cloned table to a workbook
//     let workbook = XLSX.utils.table_to_book(clonedTable, { sheet: "Sheet 1" });

//     // Use the report name as the filename for the Excel file
//     XLSX.writeFile(workbook, `${reportName}.xlsx`);
// }
// function exportTableToExcel(tableID, reportName) {
//     // Get the table element by ID
//     let table = document.getElementById(tableID);

//     // Clone the table to avoid altering the original table in the DOM
//     let clonedTable = table.cloneNode(true);

//     // Find the "Action" column index by matching the header text
//     let actionColIndex = -1;
//     const headerCells = clonedTable.rows[0].cells;

//     // Style headers and right-align "Total" and "Grand Total" columns
//     for (let header of clonedTable.rows[0].cells) {
//         header.style.fontWeight = 'bold'; // Make headers bold
//     }

//     // Iterate over rows to style the "Total" and "Grand Total" cells
//     for (let row of clonedTable.rows) {
//         for (let cell of row.cells) {
//             // Align "Total" and "Grand Total" cells to the right and bold them
//             if (cell.innerText.toLowerCase().includes('total') || cell.innerText.toLowerCase().includes('grand total')) {
//                 cell.style.textAlign = 'right'; // Align text to the right
//                 cell.style.fontWeight = 'bold'; // Make bold
//             }

//             // Check if the cell contains a numeric value and convert it to a number
//             let cellValue = cell.innerText.trim();
//             if (!isNaN(cellValue) && cellValue !== "") {
//                 cell.innerText = parseFloat(cellValue); // Keep numeric values as numbers
//             } else {
//                 cell.innerText = cellValue.toString(); // Convert non-numeric values to strings
//             }
//         }
//     }

//     // Convert the cloned table to an array of arrays (AOA)
//     let aoa = [];
//     for (let row of clonedTable.rows) {
//         let rowData = [];
//         for (let cell of row.cells) {
//             // Add numeric values as numbers, non-numeric values as strings
//             let cellValue = cell.innerText.trim();
//             if (!isNaN(cellValue) && cellValue !== "") {
//                 rowData.push(parseFloat(cellValue)); // Keep numbers as numbers
//             } else {
//                 rowData.push(cellValue.toString()); // Convert text to string
//             }
//         }
//         aoa.push(rowData);
//     }

//     // Create a sheet from the AOA
//     let worksheet = XLSX.utils.aoa_to_sheet(aoa);

//     // Create a workbook with the sheet
//     let workbook = XLSX.utils.book_new();
//     XLSX.utils.book_append_sheet(workbook, worksheet, "Sheet 1");

//     // Use the report name as the filename for the Excel file
//     XLSX.writeFile(workbook, `${reportName}.xlsx`);
// }


//     

</script>
<script>
function printReport() {
    // Get the report container (the whole container div)
    var printContents = document.querySelector('.table-responsive').innerHTML;

    var originalContents = document.body.innerHTML;

    document.body.innerHTML = printContents;

    window.print();

    document.body.innerHTML = originalContents;

    // Reload scripts/styles if needed
    window.location.reload();
}
</script>

@endsection
