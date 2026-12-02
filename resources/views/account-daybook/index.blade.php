@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Day book</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     <div class="row">
                    <div class="col-6 col-md-6 col-sm-6 col-xs-12" >
                             
                    </div>
                    <div class="col-6 col-md-6 col-sm-6 col-xs-12  heading" style="text-align:end;">
                    <button onclick="exportTableToExcel('cashflowTable', 'Day Book Statement')" class="btn btn-success">
    Excel
</button>
                    </div>
                       
                   
                </div>
                    
@if($message = Session::get('success'))
<div class="alert alert-sucess">
  <p>{{$message}}</p>
</div>
@endif
 
                 
                  <p class="card-description">
                
                  </p>
                  <div class="table-responsive">
                
                  </div>
                  <!-- <h4>New </a> -->
<form method="GET" action="{{ route('day-book-statement') }}" class="mb-3 row">
    <div class="col-md-3">
        <label for="from_date">From:</label>
        <input type="date" name="from_date" class="form-control" value="{{ request('from_date', date('Y-m-01')) }}" required>
    </div>
    <div class="col-md-3">
        <label for="to_date">To:</label>
        <input type="date" name="to_date" class="form-control" value="{{ request('to_date', date('Y-m-d')) }}" required>
    </div>
    <div class="col-md-3 align-self-end">
        <button type="submit" class="btn btn-primary">Filter</button>
    </div>
</form>


    <div class="table-responsive">
<table id="cashflowTable" class="table table-bordered">
    <thead>
        <tr>
            <th>S No</th>
            <th>Type</th>
            <th>Date</th>
            <th>Reference</th>
            <th>Party</th>
            <th class="text-right">Debit</th>
            <th class="text-right">Credit</th>
            <th>Narration</th>
        </tr>
    </thead>

    <tbody>
        @forelse ($flows as $row)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $row['type'] }}</td>
                <td>{{ $row['date']->format('Y-m-d') }}</td>
                <td>{{ $row['reference'] }}</td>
                <td>{{ $row['party'] }}</td>
                <td class="text-right">{{ $row['debit']  ? number_format($row['debit'], $currencyDecimals ?? 2) : '' }}</td>
                <td class="text-right">{{ $row['credit'] ? number_format($row['credit'], $currencyDecimals ?? 2) : '' }}</td>
               <td>{{ $row['narration'] }}</td>
                
            </tr>
        @empty
            <tr><td colspan="6" class="text-center">No cash-flow records found</td></tr>
        @endforelse

        <tr class="fw-bold">
            <td colspan="5" class="text-end">Total</td>
            <td class="text-right">{{ number_format($totalDebit, $currencyDecimals ?? 2) }}</td>
            <td class="text-right">{{ number_format($totalCredit,$currencyDecimals ?? 2) }}</td>
             <td class="text-right"></td>
        </tr>
    </tbody>
</table>
</div>

</div>

    </div>

  
                </div>
              </div>
            </div>
            </div>
            </div>
            
@endsection
@section('script')
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.17.3/xlsx.full.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
function exportTableToExcel(tableID, reportName) {
    let table = document.getElementById(tableID);
    if (!table) {
        alert("Table not found!");
        return;
    }

    let selectedDate = document.querySelector("input[name='date']").value || 'All Dates';

    let wsData = [];

    // Add date at the top
    wsData.push(["Trial Balance as of:", selectedDate]);
    wsData.push([]); // Empty row for spacing

    // Add table headers
    let headers = [];
    table.querySelectorAll("thead tr th").forEach(th => {
        headers.push(th.innerText);
    });
    wsData.push(headers);

    // Add table body (only visible rows)
    let rows = table.querySelectorAll("tbody tr");
    rows.forEach(row => {
        let rowData = [];
        row.querySelectorAll("td").forEach(td => {
            rowData.push(td.innerText);
        });
        wsData.push(rowData);
    });

    // Add footer (totals)
    let totalRow = [];
    let footerCells = table.querySelectorAll("tfoot tr th");

    totalRow.push(""); // Empty cell for Account Code
    totalRow.push(footerCells[0].innerText); // "Total" text
    totalRow.push(footerCells[1].innerText); // Total Debit
    totalRow.push(footerCells[2].innerText); // Total Credit
    wsData.push([]);
    wsData.push(totalRow);

    // Create worksheet and workbook
    let ws = XLSX.utils.aoa_to_sheet(wsData);
    ws["!cols"] = [
        { wch: 15 }, // Account Code
        { wch: 30 }, // Account Name
        { wch: 15 }, // Debit
        { wch: 15 }  // Credit
    ];

    let wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, "Trial Balance");

    XLSX.writeFile(wb, `${reportName}_${selectedDate}.xlsx`);
}

$(document).ready(function () {
    $('#trialBalanceTable').DataTable({
        paging: false,  // Removes pagination
        searching: false, // Optional: Removes the search box
        info: false,  // Optional: Removes "Showing X entries" text
        order: [[0, 'asc']]
    });
});
</script>

@endsection

