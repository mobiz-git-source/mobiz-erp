@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Suppliers</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('supplier.create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     <div class="row">
                    <div class="col-6 col-md-6 col-sm-6 col-xs-12" >
                             
                    </div>
                    <div class="col-6 col-md-6 col-sm-6 col-xs-12  heading" style="text-align:end;">
                    
                    </div>
                    
                    <a href="{{ url('export-suppliers') }}" title="Export to Excel">
                                <button type="button" class="btn btn-success btn-export mb-0">
                                    <i class="fa fa-file-excel-o"></i>
                                    <span>Export</span>
                                </button>
                            </a>
                    <!-- <button type="button" class="btn btn-primary mb-2" id="myexel" target="_blank" onclick="exportTableToExcel('value-table', 'Customer List')">
                                       
                                            </button> -->
                </div>
                    
@if(session('error'))
<div class="alert alert-danger">
    {{ session('error') }}
</div>
@endif

@if(session('success'))
<div class="alert alert-success">
    {{ session('success') }}
</div>
@endif
 
                 
                  <p class="card-description">
                
                  </p>
                  <div class="table-responsive">
                    <table class="table table-hover" id="value-table">
                      <thead>
                        <tr>
                          <th>No</th>
                          <!-- <th>Code</th> -->
                          <th>Name</th>
                          <th>Address</th>
             
                          <th>Bill Type</th>
                          <th>Contact</th>
                          <th>E Mail</th>
                          <th>Country</th>
                          <th>Province</th>
                          @php
    $store = \App\Models\Store::find(Auth::user()->store_id);
@endphp
<th>{{ $store->vat_label ?? 'TRN' }}</th>
            {{-- (2026-11-16) Sales Executive column removed: it belongs to customers (only asked when a supplier is also a customer) --}}
                          <th>Credit Limit</th>
                          {{-- Price Group removed (2026-11-16): a customer setting, not on the supplier form and not used by purchasing --}}
                          <!-- <th>Is Customer</th> -->
                          <!-- <th>Is Supplier</th> -->
                          <!-- <th>Receivable GL</th> -->
                          <th>Payable GL</th>
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody>
                      @if(count($customer))
                        @foreach($customer as $key=>$customer)
                        <tr id="{{$customer->id}}">
                            <td>{{1+$key}}  </td>
                            <!-- <td class="name">{{$customer->code}}</td> -->
                            <td class="name">{{$customer->name}}</td>
                            <td class="name">{!! nl2br(e(wordwrap($customer->address, 30, "\n", true))) !!}</td>
                  
                            <td class="name">{{$customer->payment_terms}}</td>
                            <td class="name">{{$customer->contact_number}}</td>
                            <td class="name">{{$customer->email}}</td>
                            <td class="name"> @foreach($customer->country as $countr){{$countr->name}} @endforeach</td>
                            <td class="name"> @foreach($customer->province as $province){{$province->name}} @endforeach</td>
                            <td class="name">{{$customer->trn}}</td>
                            <td class="name">{{$customer->credit_limit}}</td>
                           <!-- <td>{{$customer->is_customer}}</td> -->
                            <!-- <td>{{$customer->is_supplier}}</td> -->
                            <!-- <td class="name"> @foreach($customer->receivable as $recei){{$recei->name}} @endforeach</td> -->
                            <td class="name"> @foreach($customer->payble as $payb){{$payb->name}} @endforeach</td>
                            <td><form action="{{ route('supplier.destroy',$customer->id) }}" method="post" onsubmit="return confirm('Are you sure you want to delete this supplier?');">
                            <a class="btn btn-minier btn-warning btn-edit" href="{{ route('supplier.edit',$customer->id) }}"><i class="fa fa-edit"></i> Edit</a>
                            <!-- <a class="btn btn-minier btn-warning btn-edit" href="{{ route('customers.link-price-group',$customer->id) }}"> Link Price Group</a> -->
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                            <button type="submit" class="btn btn-danger">Delete</button>
                              </form>

                            </td>
                      </tr>
                        @endforeach
                        @else
                        {{-- empty: DataTables shows "No data available" (a colspan row breaks DataTables) --}}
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
