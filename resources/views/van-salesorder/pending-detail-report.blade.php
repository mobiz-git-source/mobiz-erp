@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Sales Backorders</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     
                @if($message = Session::get('success'))
<div class="alert alert-sucess">
  <p>{{$message}}</p>
</div>
@endif
<form class="form-sample"  action="{{url('sale-to-detail-picklist.store')}}" method="post" >
                          {{csrf_field()}}
                    <div class="row">
                     
                     
      
                     
                
                    <div class="col-md-2 col-sm-6 col-xs-12 mt-2">
                    <div class="submitbutton">
                    <button type="submit" class="btn btn-primary mb-2 submit">Create PickList</button>
</div>

                    </div></div>
 
                    <button type="button" class="btn btn-primary mb-2" id="myexel" target="_blank" onclick="exportTableToExcel('value-table', 'Pending SO Report')">
    <i class="fa fa-file-excel-o"></i>
</button>
 
                 
                  <p class="card-description">
                
                  </p>
                  <div class="table-responsive">
                
                  <!-- <form class="form-sample"  action="{{url('sale-to-picklist.store')}}" method="post" >
                  {{csrf_field()}} -->
                    <table class="table table-hover" id="value-table">
                      <thead>
                        <tr>
                          <th>SO No</th>
                          <th>Date</th>
                          <th> Customer code</th>
                          <th> Name </th>
                          <th>User</th>
                          <th>Product</th>
                           <th>Unit</th>
                           <th>Ordered Qty</th>
                           <th>Invoiced Qty </th>
                           <th>Action</th>
                          
                        </tr>
                      </thead>
                      <tbody>
                     @if(count($results))
                     @foreach($results as $res)
<tr id="{{ $res->id }}">
    <td class="name">
        @foreach($res->goodsOutOrder as $order)
            <input type="checkbox" class="orderCheckbox" name="order_id[{{ $res->id }}]" />
            {{ $order->invoice_no }}
        @endforeach
    </td>
    <td class="name">
        @foreach($res->goodsOutOrder as $order)
            {{ $order->in_date }}
        @endforeach
    </td>
    <td class="name">
        @foreach($res->goodsOutOrder as $order)
        @foreach($order->customer as $cust)
    {{ $cust->code }}
@endforeach
        @endforeach
    </td>
    <td class="name">
        @foreach($res->goodsOutOrder as $order)
           @foreach($order->customer as $cust)
    {{ $cust->name }}
@endforeach
        @endforeach
    </td>
    <td class="name">
        @foreach($res->user as $use)
            {{ $use->name }}
        @endforeach
    </td>
    <td>
        @foreach($res->product as $prod)
            {{ $prod->name }}
        @endforeach
    </td>
    <td>
        @foreach($res->units as $unit)
            {{ $unit->name }}
        @endforeach
    </td>
    <td>{{ $res->quantity }}</td>
    <td>{{ $res->approved_quantity }}</td>
    <td><a class="btn btn-minier btn-warning btn-edit" href="close/{{$res->id}}/so">Close SO</a></td>
</tr>
@endforeach

                        @else
                        <tr><td colspan="2">Sorry, No Records found!</td></tr>
                        @endif
                      </tbody>
                    </table>
                  
</form>
                  </div>
                </div>
              </div>
            </div>
            </div>
            </div>
            
@endsection
@section('script')
<script>
$(document).ready(function () {
    $('#value-table').DataTable({
        "ordering": true,  // Enables sorting on all columns
        "order": [],       // Default order (no initial sorting)
    });
})
</script>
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

    // Use the report name as the filename for the Excel file
    XLSX.writeFile(workbook, `${reportName}.xlsx`);
}

    </script>
@endsection
