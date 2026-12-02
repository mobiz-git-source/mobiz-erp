@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Shift Details</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
          <!-- Page Title -->
          <div class="row">
            <div class="col-md-12">
              
            </div>
            <!-- Filter Form -->
            <div class="col-md-12 text-right">
              <form class="form-sample" action="{{ url('shift-detail/list') }}" method="get">
                {{ csrf_field() }}
                <div class="form-row">
                  <div class="col-auto">
                    <input type="date" name="from_date" class="form-control" value="{{ request('from_date', date('Y-m-d')) }}">
                  </div>
                  <div class="col-auto">
                    <input type="date" name="to_date" class="form-control" value="{{ request('to_date', date('Y-m-d')) }}">
                  </div>
                  <div class="col-auto">
                    <select class="form-control" name="shift_id" id="shift_id">
                      <option value="0">Select Shift</option>
                      @foreach($shift as $shif)
                        <option value="{{ $shif->id }}" {{ request('shift_id') == $shif->id ? 'selected' : '' }}>
                          {{ $shif->name }}
                        </option>
                      @endforeach
                    </select>
                  </div>
                  <div class="col-auto">
                    <select class="form-control" name="product_id" id="product_id">
                      <option value="0">Select Product</option>
                      @foreach($products as $product)
                        <option value="{{ $product->id }}" {{ request('product_id') == $product->id ? 'selected' : '' }}>
                          {{ $product->name }}
                        </option>
                      @endforeach
                    </select>
                  </div>
                  <div class="col-auto">
        <select name="location" id="location" class="form-control" >
        <option value="">-- Select Location --</option>
          @foreach($warehouse as $location)
          <option value="{{ $location->id }}" {{ request('location') == $location->id ? 'selected' : '' }}>
          {{ $location->name }}
          </option>
         @endforeach
        </select>
      </div>
                  <div class="col-auto">
                    <button type="submit" class="btn btn-primary mb-2">Get</button>
                    <button type="button" class="btn btn-primary mb-2" id="myexel" target="_blank" onclick="exportTableToExcel('value-table', 'Shift Details Report')">
    <i class="fa fa-file-excel-o"></i>
</button>
                  </div>
                </div>
              </form>
            </div>
          </div>

          <!-- Success Message -->
          @if($message = Session::get('success'))
            <div class="alert alert-success">
              <p>{{ $message }}</p>
            </div>
          @endif

          <!-- Table Description -->
          <p class="card-description"></p>

          <!-- Table Section -->
          <div class="table-responsive">
            <table class="table table-hover" id="value-table">
              <thead>
                <tr>
                  <th>Date</th>
                  <th>Reference</th>
                  <th>Batch</th>
                  <th>Shift</th>
                  <th>No of Labors</th>
                  <th>Work Center</th>
                  <th>Product</th>
                  <th>Product Type</th>
                  <th>Consumed</th>
                  <th>Produced</th>
                  <th>Location</th>
                </tr>
              </thead>
              <tbody>
                @if(count($production))
                  @foreach($production as $key => $bm)
                    <tr>
                      <td class="name">{{ $bm->in_date }}</td>
                      <td class="name">{{ $bm->invoice_no }}</td>
                      <td class="name">{{ $bm->batch_no }}</td>
                      <td>@foreach($bm->shift as $shif){{ $shif->name }} @endforeach</td>
                      <td class="name">{{ $bm->no_of_labourse }}</td>
                      <td>@foreach($bm->workCenter as $center){{ $center->name }} @endforeach</td>
                      <td>@foreach($bm->products as $product){{ $product->name }} @endforeach</td>
                      <td>@foreach($bm->products as $product){{ $product->product_type }} @endforeach</td>
                      <td>@if($product->product_type == 'Raw-Materials'){{ $bm->quantity }} @else 0 @endif</td>
                      <td>@if($product->product_type == 'Raw-Materials') 0 @else {{ $bm->quantity }} @endif</td>
                      <td>@foreach($bm->warehouse as $warehous){{$warehous->name}} @endforeach</td>
                    </tr>
                    @foreach($bm->detail as $key => $deatl)
                    <tr>
                      <td class="name">{{ $bm->in_date }}</td>
                      <td class="name">{{ $bm->invoice_no }}</td>
                      <td class="name">{{ $bm->batch_no }}</td>
                      <td>@foreach($bm->shift as $shif){{ $shif->name }} @endforeach</td>
                      <td class="name">{{ $bm->no_of_labourse }}</td>
                      <td>@foreach($bm->workCenter as $center){{ $center->name }} @endforeach</td>
                      <td>{{ $deatl->producName }} </td>
                      <td>{{ $deatl->product_type }}</td>
                      <td>{{$deatl->bom_actual_quantity}}</td>
                      <td>0</td>
                      <td></td>
                    </tr>
                    @endforeach
                    @foreach($bm->bydetail as $key => $deatil)
                    <tr>
                      <td class="name">{{ $bm->in_date }}</td>
                      <td class="name">{{ $bm->invoice_no }}</td>
                      <td class="name">{{ $bm->batch_no }}</td>
                      <td>@foreach($bm->shift as $shif){{ $shif->name }} @endforeach</td>
                      <td class="name">{{ $bm->no_of_labourse }}</td>
                      <td>@foreach($bm->workCenter as $center){{ $center->name }} @endforeach</td>
                      <td>{{ $deatil->producName }} </td>
                      <td>{{ $deatil->product_type }}</td>
                       <td>0</td>
                      <td>{{ $deatil->by_actual_quantity }} </td>
                      <td></td>
                    </tr>
                    @endforeach
                  @endforeach
                @else
                  <tr><td colspan="10">Sorry, no records found!</td></tr>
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
