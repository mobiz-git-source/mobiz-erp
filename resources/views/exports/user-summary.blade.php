@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Sales Report</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    

                    <form class="form-sample" action="{{ url('user-statement') }}" method="get">
                        {{ csrf_field() }}
                        <div class="row mz-filters">
                            <div class="col-md-3 col-sm-6 col-xs-12">
                                <label>User</label>
<select class="form-control" name="user_id" id="user_id">
                                    <option value="0">Select User</option>
                                    @foreach($user as $use)
                                        <option value="{{ $use->id }}">{{ $use->name }}</option>
                                    @endforeach
                                </select>
                            </div>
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
                                    <button type="submit" class="btn btn-primary mb-2 submit">Get</button>
                                </div>
                            </div>
                        </div>
                    </form>
                    <button type="button" class="btn btn-primary mb-2" id="myexel" target="_blank" onclick="exportTableToExcel('value-table', 'User Statement Report')">
                                         <i class="fa fa-file-excel-o"></i>
                                            </button>

                    @if($message = Session::get('success'))
                        <div class="alert alert-success">
                            <p>{{ $message }}</p>
                        </div>
                    @endif

                    <p class="card-description"></p>
                    <div class="table-responsive">
                      
                  
                    @if($userFind)
                    <p>Sales Executive: {{ $userFind->name }}</p>
                    @endif
    <p> </p>
    <p> </p>

    <table class="table table-hover" id="value-table">
        <thead>
            <tr>
                <td>From Date:</td>
                <td>{{ $fromDate }}</td>
</tr>
<tr>
                <td>To Date:</td>
                <td>{{ $toDate }}</td>
</tr>
@if($sales && count($sales) > 0)
            <tr>
            <td><strong>Sales</strong></td>
</tr>
            <tr>
                <th>Invoice No</th>
                <th>Date</th>
                <th>Customer Code</th>
                <th>Name</th>
                <th>Van</th>
                <th>Total</th>
                <th>Discount</th>
                <th>Vat</th>
                <th>Roundoff</th>
                <th>Grand Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($sales as $sale)
            <tr>
                <td>{{ $sale->invoice_no }}</td>
                <td>{{ $sale->in_date }}</td>
                <td>
                @foreach($sale->customer as $cust)
                    {{ $cust->code }}
                @endforeach
                </td>
                <td> @foreach($sale->customer as $cust)
                   {{ $cust->name }}
             @endforeach</td>
                <td> @foreach($sale->van as $van)
                   {{ $van->name}}
                    @endforeach</td>
                <td>{{ $sale->total}}</td>
                <td>{{ $sale->discount }}</td>
                <td>{{ $sale->total_tax}}</td>
                <td>{{ $sale->round_off }}</td>
                <td>{{ $sale->grand_total }}</td>
            </tr>
            @endforeach
            <tr>
            <td  ><strong>Total</strong></td>
                <td><strong>{{ $sales->sum('grand_total') }}</strong></td>
            </tr>
            @endif
            @if($salesOrder && count($salesOrder) > 0)

            <tr>
                <th><strong>Sales Order </strong></th>
                
            </tr>
            <tr>
                <th>Invoice No</th>
                <th>Date</th>
                <th>Customer Code</th>
                <th>Name</th>
                <th>Van</th>
                <th>Total</th>
                <th>Discount</th>
                <th>Vat</th>
                <th>Roundoff</th>
                <th>Grand Total</th>
            </tr>
            @foreach($salesOrder as $order)
            <tr>
                <td>{{ $order->invoice_no }}</td>
                <td>{{ $order->in_date }}</td>
                <td>
                @foreach($order->customer as $cust)
                    {{ $cust->code }}
                @endforeach
                </td>
                <td> @foreach($order->customer as $cust)
                   {{ $cust->name }}
             @endforeach</td>
                <td> @foreach($order->van as $van)
                   {{ $van->name }}
                    @endforeach</td>
                <td>{{ $order->total }}</td>
                <td>{{ $order->discount }}</td>
                <td>{{ $order->total_tax }}</td>
                <td>{{ $order->round_off }}</td>
                <td>{{ $order->grand_total }}</td>
            </tr>
            @endforeach
            <tr>
            <td ><strong>Total</strong></td>
                <td><strong>{{ $salesOrder->sum('grand_total') }}</strong></td>
            </tr>
            @endif
            @if($salesReturn && count($salesReturn) > 0)
            <tr>
    <th ><strong>Sales Return</strong></th>
</tr>
<tr>
                <th>Invoice No</th>
                <th>Date</th>
                <th>Customer Code</th>
                <th>Name</th>
                <th>Van</th>
                <th>Total</th>
                <th>Discount</th>
                <th>Vat</th>
                <th>Roundoff</th>
                <th>Grand Total</th>
            </tr>
            @foreach($salesReturn as $return)
            <tr>
                <td>{{ $return->invoice_no }}</td>
                <td>{{ $return->in_date }}</td>
                <td>
                @foreach($return->customer as $cust)
                    {{ $cust->code }}
                @endforeach
                </td>
                <td> @foreach($return->customer as $cust)
                   {{ $cust->name }}
             @endforeach</td>
                <td> @foreach($return->van as $van)
                   {{ $van->name }}
                    @endforeach</td>
                <td>{{ $return->total }}</td>
                <td>{{ $return->discount }}</td>
                <td>{{ $return->total_tax }}</td>
                <td>{{ $return->round_off }}</td>
                <td>{{ $return->grand_total }}</td>
            </tr>
            @endforeach
            <tr>
            <td><strong>Total</strong></td>
                <td><strong>{{ $salesReturn->sum('grand_total') }}</strong></td>
            </tr>
            @endif
            @if($payment && count($payment) > 0)
            <tr>
                <th><strong>Collection</strong></th>
               
            </tr>
            <tr>
                <th>Receipt No</th>
                <th>Date</th>
                <th>Customer Code</th>
                <th>Name</th>
                <th>Van</th>
                <th>Type</th>
                <th>Cheque Date</th>
                <th>Bank</th>
                <th>Amount</th>
            </tr>
            @foreach($payment as $pay)
            <tr>
                <td>{{ $pay->voucher_no }}</td>
                <td>{{ $pay->in_date }}</td>
                <td>
                @foreach($pay->customer as $cust)
                    {{ $cust->code }}
                @endforeach
                </td>
                <td> @foreach($pay->customer as $cust)
                   {{ $cust->name }}
             @endforeach</td>
                <td> @foreach($pay->van as $van)
                   {{ $van->name }}
                    @endforeach</td>
                <td>{{ $pay->collection_type }}</td>
                <td>{{ $pay->cheque_date }}</td>
                <td>{{ $pay->bank }}</td>
                <td>{{ $pay->total_amount }}</td>
            </tr>
            @endforeach
            <tr>
            <td><strong>Total</strong></td>
                <td><strong>{{ $payment->sum('amount')  }}</strong></td>
            </tr>
            @endif  
            @if($expense && count($expense) > 0)
            <tr>
                <th><strong>Expense</strong></th>
               
            </tr>
            <tr>
                <th>Expense No</th>
                <th>Date</th>
                <th>Type</th>
                <th>Description</th>
                <th>Van</th>
                <th>Amount</th>
            </tr>
            @foreach($expense as $exp)
            <tr>
                <td>{{ $exp->invoice_no }}</td>
                <td>{{ $exp->in_date }}</td>
                <td>{{ $exp->type }}</td>
                <td>{{ $exp->description }}</td>
                <td> @foreach($exp->van as $van)
                   {{ $van->name }}
                    @endforeach</td>
                <td>{{ $exp->amount }}</td>
            </tr>
            @endforeach
            <tr>
            <td ><strong>Total</strong></td>
                <td><strong>{{ $expense->sum('amount') }}</strong></td>
            </tr>
            @endif
            <tr>
            <td>Summary</td>
            </tr>
            @if($sales->sum('grand_total')>0)
            <tr>
               
                <td  ><strong>Sales</strong></td>
                <td><strong>{{ $sales->sum('grand_total') }}</strong></td>
            </tr>
            @endif
            @if($salesOrder->sum('grand_total')>0)
            <tr>
                <td ><strong>Sales Order</strong></td>
                <td><strong>{{ $salesOrder->sum('grand_total') }}</strong></td>
            </tr>
            @endif
            @if($salesReturn->sum('grand_total')>0)
            <tr>
                <td ><strong>Sales Return</strong></td>
                <td><strong>{{ $salesReturn->sum('grand_total') }}</strong></td>
            </tr>
            @endif
            @if($payment->sum('amount')>0)
            <tr>
                <td><strong>Collection</strong></td>
                <td><strong>{{ $payment->sum('amount') }}</strong></td>
            </tr>
            @endif
            @if($expense->sum('amount')>0)
            <tr>
                <td ><strong>Expense</strong></td>
                <td><strong>{{ $expense->sum('amount') }}</strong></td>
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

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>

</script>
<script>
    $(document).ready(function() {
        $('#user_id').change(function() {
            var userId = $(this).val();

            $.ajax({
                url: "{{ str_replace('/__ID__', '', route('get.customers.by.user', '__ID__')) }}/" + userId,
                method: 'GET',
                success: function(data) {
                    $('#customer_id').empty();
                    $('#customer_id').append('<option value="">Select Customer</option>');
                    
                    $.each(data, function(key, customer) {
                        $('#customer_id').append('<option value="' + customer.id + '">' + customer.name + '</option>');
                    });
                },
                error: function(xhr, status, error) {
                    console.error(xhr.responseText);
                }
            });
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
