<table class="table table-bordered">
    <thead>
        <tr>
            <th>#</th>
            <th>Customer Name</th>
            <th>Invoice Number</th>
            <th>Invoice Date</th>
            <th>Invoice Amount</th>
            <th>Balance</th>
            <th>Collected Amount</th>
        </tr>
    </thead>
    <tbody>
        @foreach($customerGroupCustomers as $groupCustomer)
            @foreach($groupCustomer->customer->invoices as $invoice)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $groupCustomer->customer->name }}</td>
                    <td>{{ $invoice->invoice_no }}</td>
                    <td>{{ $invoice->invoice_date }}</td>
                    <td>{{ $invoice->amount }}</td>
                    <td>
                        <span>{{ $invoice->amount - $invoice->paid }}</span>
                        <input type="hidden" class="balance" name="balance[{{ $invoice->id }}]" value="{{ $invoice->amount - $invoice->paid }}">
                    </td>
                    <td>
                        <input class="invoice-type" type="hidden" name="invoice_type[{{ $invoice->id }}]" value="{{ $invoice->invoice_type }}">
                        <input type="number" class="form-control collected-amount" name="collected_amount[{{ $invoice->id }}]" class="form-control" step="any" value="0">
                    </td>
                </tr>
            @endforeach
        @endforeach
    </tbody>
</table>
