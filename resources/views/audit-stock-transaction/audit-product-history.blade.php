@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Audit Product History</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                    

                    <form class="form-sample" action="{{ url('audit-product-history') }}" method="get">
                        {{ csrf_field() }}
                        <div class="row">
                            <div class="col-md-4 col-sm-6 col-xs-12">
                                <select class="form-control js-example-basic-single" name="user_id" id="user_id">
                                    <option value="0">Select User</option>
                                    @foreach($user as $usr)
                                        <option value="{{ $usr->id }}" {{ request('user_id') == $usr->id ? 'selected' : '' }}>
                                            {{ $usr->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-4 col-sm-6 col-xs-12">
                                <select class="form-control js-example-basic-single" name="product_id" id="product_id">
                                    <option value="0">Select Product</option>
                                    @foreach($product as $pro)
                                        <option value="{{ $pro->id }}" {{ request('product_id') == $pro->id ? 'selected' : '' }}>
                                            {{ $pro->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="row mz-filters">
                            <div class="col-md-4 col-sm-6 col-xs-12 mt-2">
                                <label>From Date</label>
<input type="date" name="from_date" class="form-control" 
                                    value="{{ old('from_date', request('from_date', date('Y-m-d'))) }}">
                            </div>

                            <div class="col-md-4 col-sm-6 col-xs-12 mt-2">
                                <label>To Date</label>
<input type="date" name="to_date" class="form-control" 
                                    value="{{ old('to_date', request('to_date', date('Y-m-d'))) }}">
                            </div>

                            <div class="col-md-2 col-sm-6 col-xs-12 mt-2">
                                <div class="submitbutton">
                                    <button type="submit" class="btn btn-primary mb-2 submit">Get</button>
                                    <button type="button" class="btn btn-primary mb-2" id="myexel" target="_blank" 
                                        onclick="exportTableToExcel('value-table', 'Audit Product History')">
                                        <i class="fa fa-file-excel-o"></i> Export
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
                     
                    <div class="table-responsive">
                        <table class="table table-hover" id="value-table">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Transaction No</th>
                                    <th>Date</th>
                                    <th>Unit</th>
                                    <th class="text-right">In</th>
                                    <th class="text-right">Out</th>
                                    <th>Base Unit</th>
                                    <th class="text-right">Base In</th>
                                    <th class="text-right">Base Out</th>
                                    <th>Balance</th>
                                    <th>Description</th>
                                    <th>User</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $balance = $runningBaseStock ?? 0;
                                @endphp
                                
                                <!-- Opening Stock Row -->
                                <tr>
                                    <td>Opening Stock</td>
                                    <td colspan="4">
                                        @foreach($openingstock as $op) 
                                            {{$op[0]}}:{{$op[1]}}   
                                        @endforeach
                                    </td>
                                </tr>
                                 
                                @if(count($results))
                                    @foreach($results as $key=>$result)
                                        @php
                                            $balance = $balance + $result->converted_in_qty - $result->converted_out_qty;
                                        @endphp
                                        <tr id="{{$result->id}}">
                                            <td class="name">{{ $result->item->name ?? 'N/A' }}</td>
                                            <td>{{ $result->invoice_number ?? '-' }}</td>
                                            <td>{{ Carbon\Carbon::parse($result->in_date)->format('d-m-Y') }} {{ $result->in_time ?? '' }}</td>
                                            <td class="name">{{ $result->unitdata->name ?? '-' }}</td>
                                            <td class="name text-right">{{ number_format($result->in_qty, 3) }}</td>
                                            <td class="name text-right">{{ number_format($result->out_qty, 3) }}</td>
                                            <td>{{ $result->item->baseUnit->name ?? '-' }}</td>
                                            <td class="name text-right">{{ number_format($result->converted_in_qty, 3) }}</td>
                                            <td class="name text-right">{{ number_format($result->converted_out_qty, 3) }}</td>
                                            <td>{{ number_format($balance,  $currencyDecimals) }}</td>
                                            <td>{{ $result->description ?? '-' }}</td>
                                            <td>{{ $result->user->name ?? '-' }}</td>
                                        </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="12">Sorry, No Records found!</td>
                                    </tr>
                                @endif
                                
                                <!-- Closing Stock Row -->
                                <tr>
                                    <td>Closing Stock</td>
                                    <td colspan="4">
                                        @foreach($closingstock as $close) 
                                            {{$close[0]}}:{{$close[1]}}   
                                        @endforeach
                                    </td>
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
<script>
    $(document).ready(function() {
        $('#value-table').DataTable({
            "order": [[2, "asc"]], // Sort by date column
            // "pageLength": 50,
            // "lengthMenu": [[25, 50, 100, -1], [25, 50, 100, "All"]]
        });
    });

    $(document).ready(function() {
        $('.js-example-basic-single').select2();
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
        }
        
        // Style headers and right-align "Total" and "Grand Total" columns
        for (let header of clonedTable.rows[0].cells) {
            header.style.fontWeight = 'bold';
        }
        
        // Iterate over rows to style the "Total" and "Grand Total" cells
        for (let row of clonedTable.rows) {
            for (let cell of row.cells) {
                if (cell.innerText.toLowerCase().includes('total') || cell.innerText.toLowerCase().includes('grand total')) {
                    cell.style.textAlign = 'right';
                    cell.style.fontWeight = 'bold';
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