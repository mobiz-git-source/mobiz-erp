<!-- File: resources/views/exports/sales_report.blade.php -->
<!DOCTYPE html>
<html>
<head>
    <title>Sales Report</title>
</head>
<body>

<h1>Sales Report</h1>
    <p>Sales Executive: {{ $user->name }}</p>
    <p>From Date: {{ $fromDate }}</p>
    <p>To Date: {{ $toDate }}</p>

    <h2>Sales</h2>
    <table>
        <thead>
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
                <td>{{ $sale->date }}</td>
                <td>{{ $sale->customer_code }}</td>
                <td>{{ $sale->name }}</td>
                <td>{{ $sale->van }}</td>
                <td>{{ $sale->total }}</td>
                <td>{{ $sale->discount }}</td>
                <td>{{ $sale->vat }}</td>
                <td>{{ $sale->roundoff }}</td>
                <td>{{ $sale->grand_total }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <h2>Sales Order</h2>
    <table>
        <thead>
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
            @foreach($salesOrder as $order)
            <tr>
                <td>{{ $order->invoice_no }}</td>
                <td>{{ $order->date }}</td>
                <td>{{ $order->customer_code }}</td>
                <td>{{ $order->name }}</td>
                <td>{{ $order->van }}</td>
                <td>{{ $order->total }}</td>
                <td>{{ $order->discount }}</td>
                <td>{{ $order->vat }}</td>
                <td>{{ $order->roundoff }}</td>
                <td>{{ $order->grand_total }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <h2>Sales Return</h2>
    <table>
        <thead>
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
            @foreach($salesReturn as $return)
            <tr>
                <td>{{ $return->invoice_no }}</td>
                <td>{{ $return->date }}</td>
                <td>{{ $return->customer_code }}</td>
                <td>{{ $return->name }}</td>
                <td>{{ $return->van }}</td>
                <td>{{ $return->total }}</td>
                <td>{{ $return->discount }}</td>
                <td>{{ $return->vat }}</td>
                <td>{{ $return->roundoff }}</td>
                <td>{{ $return->grand_total }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <h2>Collection</h2>
    <table>
        <thead>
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
        </thead>
        <tbody>
            @foreach($payment as $pay)
            <tr>
                <td>{{ $pay->receipt_no }}</td>
                <td>{{ $pay->date }}</td>
                <td>{{ $pay->customer_code }}</td>
                <td>{{ $pay->name }}</td>
                <td>{{ $pay->van }}</td>
                <td>{{ $pay->type }}</td>
                <td>{{ $pay->cheque_date }}</td>
                <td>{{ $pay->bank }}</td>
                <td>{{ $pay->amount }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <h2>Expense</h2>
    <table>
        <thead>
            <tr>
                <th>Expense No</th>
                <th>Date</th>
                <th>Type</th>
                <th>Description</th>
                <th>Van</th>
                <th>Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach($expense as $exp)
            <tr>
                <td>{{ $exp->expense_no }}</td>
                <td>{{ $exp->date }}</td>
                <td>{{ $exp->type }}</td>
                <td>{{ $exp->description }}</td>
                <td>{{ $exp->van }}</td>
                <td>{{ $exp->amount }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <h2>Summary</h2>
    <table>
        <tbody>
            <tr>
                <td>Sales</td>
                <td>{{ $sales->sum('grand_total') }}</td>
            </tr>
            <tr>
                <td>Sales Order</td>
                <td>{{ $salesOrder->sum('grand_total') }}</td>
            </tr>
            <tr>
                <td>Sales Return</td>
                <td>{{ $salesReturn->sum('grand_total') }}</td>
            </tr>
            <tr>
                <td>Collection</td>
                <td>{{ $payment->sum('amount') }}</td>
            </tr>
            <tr>
                <td>Expense</td>
                <td>{{ $expense->sum('amount') }}</td>
            </tr>
        </tbody>
    </table>

</body>
</html>