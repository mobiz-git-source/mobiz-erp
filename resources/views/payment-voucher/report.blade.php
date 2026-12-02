@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Payment voucher report</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     
                <form class="form-sample"  action="{{url('payment-voucher-report')}}" method="get" >
                          {{csrf_field()}}
                    <div class="row mz-filters">
                     
                     

                      <div class="col-md-4 col-sm-6 col-xs-12 mt-2">
                        <label>From Date</label>
<input type="date" name="from_date" class="form-control">
                    </div>
                    <div class="col-md-4 col-sm-6 col-xs-12 mt-2">
                        <label>To Date</label>
<input type="date" name="to_date" class="form-control">
                    </div>
                    <div class="col-md-2 col-sm-6 col-xs-12 mt-2">
                    <div class="submitbutton">
                    <button type="submit" class="btn btn-primary mb-2 submit">Get


</button>
<button type="button" class="btn btn-primary mb-2" id="myexel" target="_blank" onclick="exportTableToExcel('value-table', 'Payment Voucher Report')">
    <i class="fa fa-file-excel-o"></i>
</button>
</div>

                    </div></div>
</form>       
@if($message = Session::get('success'))
<div class="alert alert-sucess">
  <p>{{$message}}</p>
</div>
@endif
 
                 
                  <p class="card-description">
                
                  </p>
                  <div class="table-responsive">
                    <table class="table table-hover" id="value-table">
                      <thead>
                        <tr>
                          <th>No</th>
                          <th>Date</th>
                          <th>Customer</th>
                          <th>Amount</th>
                          <th>Vat</th>
                          <th>Total</th>
                        </tr>
                      </thead>
                      <tbody>
                      @if(count($results))
                        @foreach($results as $key=>$data)
                        <tr id="">
                            <td>{{$data->invoice_no}}</td>
                            <td class="name">{{$data->in_date}}</td>
                            <td class="name">@foreach($data->customer as $cust){{$cust->name}}@endforeach</td>
                            <td class="name">{{$data->amount}}</td>
                            <td class="name">{{$data->vat_amount}}</td>
                            <td class="name">{{$data->total_amount}}</td>
                          
                              </form>
                            </td>
                      </tr>
                        @endforeach
                        @else
                        <tr><td colspan="2">Sorry, No Records found!</td></tr>
                        @endif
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
    $('#value-table').DataTable();
} );
</script>
<script>

    function exportTableToExcel(tableID, reportName) {
    // Get the table element by ID
    let table = document.getElementById(tableID);

    // Clone the table to avoid altering the original table in the DOM
    let clonedTable = table.cloneNode(true);

    // Find the "Action" column index by matching the header text
    let actionColIndex = -1;
    const headerCells = clonedTable.rows[0].cells;

    // for (let i = 0; i < headerCells.length; i++) {
    //     if (headerCells[i].innerText.trim().toLowerCase() === 'action') {
    //         actionColIndex = i;
    //         break;
    //     }
    // }

    // Remove the "Action" column if it exists
    // if (actionColIndex !== -1) {
    //     for (let row of clonedTable.rows) {
    //         if (actionColIndex < row.cells.length) {
    //             row.deleteCell(actionColIndex);
    //         }
    //     }
    // } else {
    //     console.warn("Action column not found. No column removed.");
    // }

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
