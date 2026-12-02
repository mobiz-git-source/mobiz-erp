@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Invoice Type Wise Collection Report</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    <div class="row">
                        <div class="col-6 col-md-6 col-sm-6 col-xs-12">
                            
                            <!-- <p class="card-description">Collections based on invoice type (Integration Type)</p> -->
                        </div>
                        <div class="col-6 col-md-6 col-sm-6 col-xs-12 text-right">

                        </div>
                    </div>

                    <form class="form-sample" action="{{ url('invoice-type-collection-report') }}" method="get">
                        <div class="row mz-filters">
                            <div class="col-md-3 col-sm-6 col-xs-12">
                                <label>From Date </label>
                                <input type="date" name="from_date" class="form-control" value="{{ $from_date ?? date('Y-m-d') }}">
                            </div>

                            <div class="col-md-3 col-sm-6 col-xs-12">
                                <label>To Date </label>
                                <input type="date" name="to_date" class="form-control" value="{{ $to_date ?? date('Y-m-d') }}">
                            </div>

 <div class="col-md-3 col-sm-6 col-xs-12">
    <label>Invoice Type</label>
   <select name="invoice_type_name" id="invoice_type_name" class="form-control select2">
    <option value="">-- All Invoice Types --</option>
    <option value="local" {{ ($invoice_type_name ?? '') == 'local' ? 'selected' : '' }}>
        Local
    </option>
    <option value="export" {{ ($invoice_type_name ?? '') == 'export' ? 'selected' : '' }}>
        Export
    </option>
</select>
</div>

                            <div class="col-md-3 col-sm-6 col-xs-12" style="padding-top: 28px;">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa fa-search"></i> Get Report
                                </button>
                                <button type="button" class="btn btn-success" onclick="exportTableToExcel('value-table', 'Invoice_Type_Collection_Report')">
                                    <i class="fa fa-file-excel-o"></i> Export Excel
                                </button>
                            </div>
                        </div>
                    </form>

                    @if($message = Session::get('success'))
                    <div class="alert alert-success mt-2">
                        <p>{{$message}}</p>
                    </div>
                    @endif

                    <!-- Summary Cards -->
                    <!-- <div class="row mt-3 mb-3">
                        <div class="col-md-4">
                            <div class="card text-white bg-info">
                                <div class="card-body">
                                    <h5 class="card-title">Total Collections</h5>
                                    <h3 class="card-text">{{ number_format($combined->count()) }} Transactions</h3>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card text-white bg-success">
                                <div class="card-body">
                                    <h5 class="card-title">Total Amount</h5>
                                    <h3 class="card-text">{{ number_format($sum_net_amount, 2) }}</h3>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card text-white bg-warning">
                                <div class="card-body">
                                    <h5 class="card-title">Total Round Off</h5>
                                    <h3 class="card-text">{{ number_format($sum_round_off, 2) }}</h3>
                                </div>
                            </div>
                        </div>
                    </div> -->

                    <div class="table-responsive mt-3">
                        <table class="table " id="value-table">
                            <thead class="thead-light">
                                <tr>
                                    <th>#</th>
                                    <th>Collection Date</th>
                                    <th>Receipt No</th>
                                    <th>Invoice No</th>
                                    <th>Invoice Date</th>
                                    <th>Invoice Type</th>
                                    <th>Customer Name</th>
                                    <th>Collected By</th>
                                    <!-- <th>Van</th> -->
                                    <th>Collection Type</th>
                                    <th style="text-align: right;">Amount</th>
                                    <th style="text-align: right;">Round Off</th>
                                    <th style="text-align: right;">Total</th>
                                    <th>Cheque No</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($combined as $index => $item)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>{{ $item->in_date ?? $item->created_at ?? '' }}</td>
                                    <td>{{ $item->voucher_no ?? '' }}</td>
                                    <td>
                                        @if($item->goods_out_id)
                                            <a href="{{ url('vanrsale/'.$item->goods_out_id.'/view') }}" target="_blank" class="text-primary">
                                                {{ $item->invoice_no ?? 'N/A' }}
                                            </a>
                                        @else
                                            {{ $item->invoice_no ?? 'N/A' }}
                                        @endif
                                    </td>
                                    <td>{{ $item->invoice_date ?? '' }}</td>
                                    <td>
                                        @if($item->integration_type_name)
                                            <span class="">{{ $item->integration_type_name }}</span>
                                        @else
                                            <span class="">Local</span>
                                        @endif
                                    </td>
         <td class="name">
    @if($item->source == 'results')
        @if($item->account_type == 'Employee')
            {{ $item->employee->name ?? '' }}
        @else
            @foreach($item->customer as $cust){{ $cust->name ?? '' }}@endforeach
        @endif
    @elseif($item->source == 'customerGroup')
        @foreach($item->customergroup as $cust){{ $cust->name ?? '' }}@endforeach
    @elseif($item->source == 'customerGroupCustomer')
        @foreach($item->customer as $cust){{ $cust->name ?? '' }}@endforeach
    @endif
</td>
                                   <td>@if($item->user)

    {{ $item->user->first()->name ?? '' }}

@endif</td>
                                    <!-- <td>{{ $item->van->first()->name ?? '' }}</td> -->
                                    <td>
                                        @if($item->collection_type == 'Cash')
                                            <span class="">Cash</span>
                                        @elseif($item->collection_type == 'Cheque')
                                            <span class="">Cheque</span>
                                        @elseif($item->collection_type == 'Transfer')
                                            <span class="">Transfer</span>
                                        @else
                                            <span class="">{{ $item->collection_type }}</span>
                                        @endif
                                    </td>
                                    <td style="text-align: right;">{{ number_format($item->net_amount, $currencyDecimals ?? 2) }}</td>
                                    <td style="text-align: right;">{{ number_format($item->round_off ?? 0, $currencyDecimals ??  2) }}</td>
                                    <td style="text-align: right;">{{ number_format($item->total_amount ?? $item->amount ?? 0,$currencyDecimals ??  2) }}</td>
                                    <td>{{ $item->cheque_no ?? '' }}</td>
                                    <td>
                                        @if($item->status == 0)
                                            <label class="badge badge-danger">Cancelled</label>
                                        @elseif($item->status == 1)
                                            <label class="badge badge-warning">Pending</label>
                                        @else
                                            <label class="badge badge-success">Complete</label>
                                        @endif
                                    </td>
                                  <td>
    <div class="dropdown">
        <button class="btn btn-sm btn-light dropdown-toggle" type="button" data-toggle="dropdown">
            Action
        </button>
        <div class="dropdown-menu">
            @if($item->source == 'results')
                <a class="dropdown-item" href="{{ url('payment-collection/'.$item->id.'/view') }}">
                    <i class="fa fa-eye"></i> View
                </a>
                <a class="dropdown-item" href="{{ url('payment-collection/'.$item->id.'/print') }}" target="_blank">
                    <i class="fa fa-print"></i> Print
                </a>
            @elseif($item->source == 'customerGroup')
                <a class="dropdown-item" href="{{ url('payment-collection/group/'.$item->id.'/view') }}">
                    <i class="fa fa-eye"></i> View
                </a>
                <a class="dropdown-item" href="{{ url('payment-collection/group/'.$item->id.'/print') }}" target="_blank">
                    <i class="fa fa-print"></i> Print
                </a>
            @elseif($item->source == 'customerGroupCustomer')
                <a class="dropdown-item" href="{{ url('payment-collection/customer/'.$item->id.'/view') }}">
                    <i class="fa fa-eye"></i> View
                </a>
                <a class="dropdown-item" href="{{ url('payment-collection/customer/'.$item->id.'/print') }}" target="_blank">
                    <i class="fa fa-print"></i> Print
                </a>
            @endif
        </div>
    </div>
</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="15" class="text-center text-danger">
                                        <strong>No records found for the selected criteria</strong>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                            <tfoot>
                                <tr style="font-weight: bold; background-color: #f0f0f0;">
                                    <td colspan="9" class="text-right"><strong>Total:</strong></td>
                                    <td style="text-align: right;"><strong>{{ number_format($sum_net_amount,$currencyDecimals ??  2) }}</strong></td>
                                    <td style="text-align: right;"><strong>{{ number_format($sum_round_off,$currencyDecimals ??  2) }}</strong></td>
                                    <td style="text-align: right;"><strong>{{ number_format($sum_total,$currencyDecimals ??  2) }}</strong></td>
                                    <td colspan="3"></td>
                                </tr>
                            </tfoot>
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
$(document).ready(function() {
    $('.select2').select2({
        placeholder: "-- Select --",
        allowClear: true
    });
});

function exportTableToExcel(tableID, reportName) {
    let table = document.getElementById(tableID);
    let clonedTable = table.cloneNode(true);
    
    // Find and remove Action column
    let actionColIndex = -1;
    const headerCells = clonedTable.rows[0].cells;
    
    for (let i = 0; i < headerCells.length; i++) {
        if (headerCells[i].innerText.trim().toLowerCase() === 'action') {
            actionColIndex = i;
            break;
        }
    }
    
    if (actionColIndex !== -1) {
        for (let row of clonedTable.rows) {
            if (actionColIndex < row.cells.length) {
                row.deleteCell(actionColIndex);
            }
        }
    }
    
    // Remove the # column as well
    let indexColIndex = -1;
    for (let i = 0; i < headerCells.length; i++) {
        if (headerCells[i].innerText.trim() === '#') {
            indexColIndex = i;
            break;
        }
    }
    
    if (indexColIndex !== -1) {
        for (let row of clonedTable.rows) {
            if (indexColIndex < row.cells.length && indexColIndex !== actionColIndex) {
                row.deleteCell(indexColIndex);
            }
        }
    }
    
    // Style headers
    for (let header of clonedTable.rows[0].cells) {
        header.style.fontWeight = 'bold';
        header.style.backgroundColor = '#f0f0f0';
    }
    
    let workbook = XLSX.utils.table_to_book(clonedTable, { sheet: "Invoice Type Collection Report" });
    XLSX.writeFile(workbook, `${reportName}_${new Date().toISOString().slice(0,19)}.xlsx`);
}
</script>
@endsection