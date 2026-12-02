@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Profit and loss</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     <div class="row">
                    <div class="col-6 col-md-6 col-sm-6 col-xs-12" >
                             
                    </div>
                    <div class="col-6 col-md-6 col-sm-6 col-xs-12  heading" style="text-align:end;">
                    <button onclick="exportTableToExcel('profiandloss', 'Profit_and_Loss')" class="btn btn-success">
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

                  <form method="GET" action="{{ route('profit-and-loss.index') }}" class="mb-3">
        <label for="date">Select Date:</label>
        <input type="date" name="date" value="{{ $selectedDate }}" class="form-control d-inline-block w-auto">
        <button type="submit" class="btn btn-primary">Filter</button>
    </form>

    <table  id="profiandloss" class="table table-bordered">
        <thead>
            <tr>
                <th>Account Code</th>
                <th>Account Name</th>
                <th>Debit</th>
                <th>Credit</th>
            </tr>
        </thead>
        <tbody>
        <tr>
                <th colspan="4" class="text-left">Income</th>
               
            </tr>
            @foreach($profitAndlossIncome as $row)
            @if($row['classification'] == 'Group' || $row['classification'] == 'Sub Group')
        <tr style="font-weight: bold; font-size: 15px;">
            <td>{{ $row['account_code'] }}</td>
            <td>{{ $row['account_name'] }}</td>
            <td></td>
            <td></td>
        </tr>
    @else
            <tr>
                <td>{{ $row['account_code'] }}</td>
                <td>{{ $row['account_name'] }}</td>
                <td>{{ number_format($row['debit'], $currencyDecimals) }}</td>
                <td>{{ number_format($row['credit'], $currencyDecimals) }}</td>
            </tr>
            @endif
            @endforeach
            @php
    $result = $totalDebitIncome - $totalCreditIncome;
@endphp
<tr>
    <th colspan="2" class="text-right">Total Income</th>
    @if($result > 0)
        <th>{{ number_format($result, $currencyDecimals) }}</th>
        <th></th>
    @elseif($result < 0)
        <th></th>
        <th>{{ number_format(abs($result), $currencyDecimals) }}</th>
    @else
        <th></th>
        <th></th>
    @endif
</tr>
        </tbody>

    
           

        <!-- Expense -->
             <tr>
                <th colspan="4" class="text-left">Expense</th>
               
            </tr>
        @foreach($profitAndlossExpense as $row)
            @if($row['classification'] == 'Group' || $row['classification'] == 'Sub Group')
        <tr style="font-weight: bold; font-size: 15px;">
            <td>{{ $row['account_code'] }}</td>
            <td>{{ $row['account_name'] }}</td>
            <td></td>
            <td></td>
        </tr>
    @else
            <tr>
                <td>{{ $row['account_code'] }}</td>
                <td>{{ $row['account_name'] }}</td>
                <td>{{ number_format($row['debit'], $currencyDecimals) }}</td>
                <td>{{ number_format($row['credit'], $currencyDecimals) }}</td>
            </tr>
            @endif
            @endforeach
            @php
    $result = $totalDebitExpense - $totalCreditExpense;
@endphp
<tr>
    <th colspan="2" class="text-right">Total Expense</th>
    @if($result > 0)
        <th>{{ number_format($result, $currencyDecimals) }}</th>
        <th></th>
    @elseif($result < 0)
        <th></th>
        <th>{{ number_format(abs($result), $currencyDecimals) }}</th>
    @else
        <th></th>
        <th></th>
    @endif
</tr>
        </tbody>
      
         

        <!-- Equity -->
       
        </tbody>
     
           
      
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
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.17.3/xlsx.full.min.js"></script>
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

