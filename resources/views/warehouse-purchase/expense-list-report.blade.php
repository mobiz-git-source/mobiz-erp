@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Expense List</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ url('warehouse-purchase/list') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body"> 
                    
                    
                    @if($message = Session::get('success'))
                    <div class="alert alert-success">
                        <p>{{$message}}</p>
                    </div>
                    @endif 
                        
                    <!-- Main Filter Form -->
                    <form method="GET" action="{{ url('expense-list-report') }}">
                        <div class="row mb-4">
                            <!-- Date Period -->
                            <div class="col-md-2 mb-3">
                                <label class="form-label">From Date</label>
                                <input type="date" name="from_date" class="form-control" 
                                       value="{{ request('from_date') ?? $fromDate ?? date('Y-m-d') }}">
                            </div>
                            <div class="col-md-2 mb-3">
                                <label class="form-label">To Date</label>
                                <input type="date" name="to_date" class="form-control" 
                                       value="{{ request('to_date') ?? $toDate ?? date('Y-m-d') }}">
                            </div>

                            <!-- Supplier/Party -->
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Supplier</label>
                                <select name="supplier_id" class="form-control select2">
                                    <option value="">All Suppliers</option>
                                    @foreach($suppliers as $supplier)
                                        <option value="{{ $supplier->id }}" {{ request('supplier_id') == $supplier->id ? 'selected' : '' }}>
                                            {{ $supplier->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Expense Product -->
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Expense Type</label>
                                <select name="product_id" class="form-control select2">
                                    <option value="">All Expenses</option>
                                    @foreach($products as $product)
                                        <option value="{{ $product->id }}" {{ request('product_id') == $product->id ? 'selected' : '' }}>
                                            {{ $product->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                       
<!-- Source Filter -->
<div class="col-md-2 mb-3">
    <label class="form-label">Source</label>
    <select name="source" class="form-control">
        <option value="">All</option>
        <option value="purchase" {{ request('source') == 'purchase' ? 'selected' : '' }}>Purchase</option>
        <option value="payment" {{ request('source') == 'payment' ? 'selected' : '' }}>Payment</option>
    </select>
</div>
         </div>                <div class="row mb-5">
                            <div class="col-md-12">
                                <button type="submit" class="btn btn-primary me-2">Filter</button>
                                <a href="{{ url('expense-list-report') }}" class="btn btn-secondary">Reset</a>
                                <button type="button" id="exportExcel" class="btn btn-success">Export to Excel</button>
                            </div>
                        </div>
                    </form>
                    
                    <div class="table-responsive">
                        <table class="table table-hover" id="expense-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Voucher No</th>
                                    <th>Source</th>
                                    <th>Reference No</th>
                                    <th>Supplier</th>
                                    <th>Expense</th>
                                    <th>Description</th>
                                    <th>Qty</th>
                                    <th>Rate</th>
                                    <th>Taxable</th>
                                    <th>VAT</th>
                                    <th>Amount</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $totalTaxable = 0;
                                    $totalVat = 0;
                                    $totalAmount = 0;
                                @endphp
                                
                                @if(count($allExpenses) > 0)
                                    @foreach($allExpenses as $expense)
                                        @php
                                            $totalTaxable += $expense['taxable'];
                                            $totalVat += $expense['vat'];
                                            $totalAmount += $expense['amount'];
                                        @endphp
                                        <tr>
                                            <td>{{ $expense['date'] }}</td>
                                            <td>{{ $expense['voucher_no'] }}</td>
                                            <td>
                                                @if($expense['source'] == 'purchase')
                                                   Purchase
                                                @else
                                                    Payment
                                                @endif
                                            </td>
                                            <td>{{ $expense['ref_no'] }}</td>
                                            <td>{{ $expense['party_name'] }}</td>
                                            <td>{{ $expense['expense_name'] }}</td>
                                            <td>{{ $expense['description'] }}</td>
                                            <td class="text-right">{{ $expense['quantity'] > 0 ? number_format($expense['quantity'], 3) : '-' }}</td>
                                            <td class="text-right">{{ number_format($expense['rate'], $currencyDecimals ?? 2) }}</td>
                                            <td class="text-right">{{ number_format($expense['taxable'],$currencyDecimals ?? 2) }}</td>
                                            <td class="text-right">{{ number_format($expense['vat'],$currencyDecimals ?? 2) }}</td>
                                            <td class="text-right"><strong>{{ number_format($expense['amount'],$currencyDecimals ?? 2) }}</strong></td>
                                            <td>
                                                @if($expense['source'] == 'purchase')
                                                    <a class="btn btnsmall btn-outline-secondary btn-icon-text"
                                                       href="{{ url('warehouse-purchase.view', $expense['original_id']) }}">
                                                        View
                                                    </a>
                                                    <a class="btn btnsmall btn-outline-secondary btn-icon-text"
                                                       href="{{ url('warehouse-purchase.print', $expense['original_id']) }}">
                                                        Print
                                                    </a>
                                                @else
                                                    <a class="btn btnsmall btn-outline-secondary btn-icon-text"
                                                       href="{{ url('payment-view', $expense['original_id']) }}">
                                                        View
                                                    </a>
                                                    <a class="btn btnsmall btn-outline-secondary btn-icon-text"
                                                       href="{{ url('payment-print', $expense['original_id']) }}">
                                                        Print
                                                    </a>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                    
                                    <!-- Grand Total Row -->
                                    <tr style="font-weight: bold; background-color: #f8f9fa;">
                                        <td colspan="9" class="text-right"><strong>Grand Total:</strong></td>
                                        <td class="text-right"><strong>{{ number_format($totalTaxable, $currencyDecimals ??2) }}</strong></td>
                                        <td class="text-right"><strong>{{ number_format($totalVat,$currencyDecimals ?? 2) }}</strong></td>
                                        <td class="text-right"><strong>{{ number_format($totalAmount,$currencyDecimals ?? 2) }}</strong></td>
                                        <td></td>
                                    </tr>
                                @else
                                    <tr>
                                        <td colspan="13" class="text-center">No expense records found</td>
                                    </tr>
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
<!-- Include SheetJS library -->
<script src="https://cdn.sheetjs.com/xlsx-0.20.0/package/dist/xlsx.full.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function () {
    $('.select2').select2({
        placeholder: "Select",
        allowClear: true,
        width: '100%'
    });
});

// Export to Excel
document.getElementById('exportExcel').addEventListener('click', function () {
    let dataTable = document.getElementById('expense-table');

    // Clone table and remove the "Action" column before exporting
    let tableClone = dataTable.cloneNode(true);

    // Remove "Action" column cells (last column)
    Array.from(tableClone.querySelectorAll('tr')).forEach(row => {
        if (row.children.length > 0) {
            row.removeChild(row.lastElementChild);
        }
    });

    // Convert to SheetJS workbook
    let workbook = XLSX.utils.table_to_book(tableClone, { sheet: "Expense_List" });

    // Export to Excel with date in filename
    let today = new Date();
    let dateStr = today.getFullYear() + '-' + (today.getMonth() + 1) + '-' + today.getDate();
    XLSX.writeFile(workbook, "Expense_List_" + dateStr + ".xlsx");
});
</script>

<style>
.badge-info {
    background-color: #17a2b8;
    color: white;
    padding: 3px 8px;
    border-radius: 3px;
    font-size: 11px;
}
.badge-warning {
    background-color: #ffc107;
    color: #212529;
    padding: 3px 8px;
    border-radius: 3px;
    font-size: 11px;
}
.btnsmall {
    padding: 0.25rem 0.5rem;
    font-size: 0.75rem;
    line-height: 1.5;
    border-radius: 0.2rem;
    margin: 0 2px;
}
.table td {
    vertical-align: middle;
}
</style>
@endsection