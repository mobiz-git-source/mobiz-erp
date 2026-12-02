@extends('layouts.layout')
@section('content')

<div class="main-panel">
    <div class="content-wrapper">
  <div class="col-lg-12 grid-margin stretch-card">
              <div class="card">
                <div class="card-body">
                    
                     <div class="row">
                    <div class="col-6 col-md-6 col-sm-6 col-xs-12" >
                             <h4 class="card-title">Stock</h4>
                    </div>
                    <div class="col-6 col-md-6 col-sm-6 col-xs-12  heading" style="text-align:end;">
                    
                    </div>
                       
                   
                </div>
                <form class="form-sample"  action="{{url('van-stock-report')}}" method="get" >
                          {{csrf_field()}}
                    <div class="row">
                     
                     
                    <div class="col-md-3 col-sm-6 col-xs-12">
                    <select class="form-control" name="van_id" id="van_id">
                    <option>Select Van</option>
                    @foreach($van as $va)
                      <option value="{{$va->id}}">{{$va->name}}</option>
                    @endforeach
                    </select>
                    </div>
                    <div class="col-md-2 col-sm-6 col-xs-12 mt-2">
                    <div class="submitbutton">
                    <button type="submit" class="btn btn-primary mb-2 submit">Get


</button>

<button type="button" class="btn btn-primary mb-2" id="myexel" target="_blank" onclick="exportTableToExcel('value-table', 'Van Stock')">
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
                <th>Code</th>
                <th>Name</th>
                <th>Stock</th>
            </tr>
        </thead>
        <tbody>
            @if(count($results))
                @foreach($results as $key => $result)
                    <tr id="{{ $result['id'] }}">
                        <td>{{ 1 + $key }}</td>
                        <td>{{ $result['code'] }}</td>
                        <td>{{ $result['name'] }}</td>
                        <td class="name">
                            @foreach($result['details'] as $detail)
                                {{ $loop->first ? '' : ' | ' }} 
                                {{ $detail['unit_name'] }}: {{ $detail['final_stock'] }}
                            @endforeach
                        </td>
                    </tr>
                @endforeach
            @else
                <tr><td colspan="4">Sorry, No Records found!</td></tr>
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
  $(document).ready(function () {
    $('#value-table').DataTable({
        lengthMenu: [
            [10, 25, 50, 100, 200, 500, 1000],
            [10, 25, 50, 100, 200, 500, 1000]
        ]
    });
});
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
