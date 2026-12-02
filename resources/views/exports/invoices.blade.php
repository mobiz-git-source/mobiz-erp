<table>
    <thead>
        <tr>
           
            <th>Invoice No</th>
            <th>Customer</th>
            <th>Date</th>
            <th >Total Amount</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($invoices as $invoice)
            <tr>
              
                <td>{{ $invoice->invoice_no }}</td>
                <td > @foreach($invoice->customer as $cust){{$cust->name}} @endforeach</td>
                <td>{{ $invoice->invoice_date }}</td>
                <td>{{ $invoice->balance_amount }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
