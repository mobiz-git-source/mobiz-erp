@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Supplier opening balances</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('opening-balance-supplier.create') }}"><i class="mdi mdi-plus"></i> New opening balance</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     
                    
@if($message = Session::get('success'))
<div class="alert alert-sucess">
  <p>{{$message}}</p>
</div>
@endif
 
@if (session('success'))
    <div class="alert alert-success">
        {{ session('success') }}
    </div>
@endif

@if (session('error'))
    <div class="alert alert-danger">
        {{ session('error') }}
    </div>
@endif     
                  <p class="card-description">
                
                  </p>
                  <div class="table-responsive">
                   <a href="{{ url('/opening-balance-supplier-export-invoices') }}" class="btn btn-success mb-3">
    <i class="fa fa-file-excel-o"></i> Export All to Excel
</a>
                    <table class="table table-hover" id="value-table">
                      <thead>
                        <tr>
                          <th>No</th>
                          <th>Date</th>
                          <th>Supplier</th>
                          <th>Invoice Number</th>
                          <th>Balance Amount</th>
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody>
                      @if(count($invoice))
                        @foreach($invoice as $key=>$pay)
                        <tr id="">
                            <td>{{1+$key}}</td>
                            <td class="name">{{$pay->invoice_date}}</td>
                            <td class="name"> @foreach($pay->customer as $cust){{$cust->name}} @endforeach</td>
                            <td class="name">{{$pay->invoice_no}}</td>
                            <td class="name">{{$pay->balance_amount}}</td>
                           <td>
<form method="POST"
      action="{{ route('opening-balance-supplier.destroy', $pay->id) }}"
      style="display:inline-block"
      onsubmit="if(!confirm('Are you sure you want to delete this invoice?')) return false;
                this.querySelector('button').disabled = true;">
    @csrf
    @method('DELETE')
    <input type="hidden" name="idempotency_token"
           value="{{ (string) \Illuminate\Support\Str::uuid() }}">
    <button type="submit" class="btn btn-minier btn-warning btn-edit">Delete</button>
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
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
<script>
function exportTableToExcel(tableID, filename = '') {
    let table = document.getElementById(tableID);

    // Clone the original table
    let clonedTable = table.cloneNode(true);

    // Remove the last column from the header
    for (let row of clonedTable.rows) {
        row.deleteCell(-1); // Remove last cell (Action)
    }

    // Convert the cleaned table to a worksheet
    let wb = XLSX.utils.table_to_book(clonedTable, {sheet: "Sheet1"});

    // Export to Excel
    XLSX.writeFile(wb, filename + ".xlsx");
}
</script>

<script>
    $(document).ready( function () {
    $('#value-table').DataTable();
} );
</script>
@endsection
