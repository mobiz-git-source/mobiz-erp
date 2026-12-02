<!DOCTYPE html>
<html>
    <head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">
        <title> Day Close Print </title>

        <meta name="viewport" content="width=device-width, initial-scale=1.0">
<style type="text/css">
    body{
        font-family:Verdana;
        font-size:12px;
        color:#222;
    }
    h2{ margin-bottom:5px; }
    h3{
        margin-top:22px;
        margin-bottom:8px;
        border-bottom:2px solid #444;
        padding-bottom:3px;
    }
    h5{ margin:2px 0; }

    /* ===== Company header (same as SOA) ===== */
    .header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 10px;
    }
    .header h2 { margin: 0 0 5px 0; }
    .header pre {
        line-height: 1.5;
        font-size: 12px;
        font-family: Arial, sans-serif;
        margin: 0;
        white-space: pre-wrap;
    }
    .header .logo { text-align: right; flex-shrink: 0; }
    .header .logo img {
        width: 5cm;
        height: 2cm;
        object-fit: contain;
    }

    /* Wrapper table used only to repeat header on each printed page */
    table.print-wrapper {
        width: 100%;
        border-collapse: collapse;
    }
    table.print-wrapper > thead > tr > td,
    table.print-wrapper > tbody > tr > td {
        border: none;
        padding: 0;
        vertical-align: top;
    }

@media print {
    #buttons { display: none; }

    @page {
        margin: 0.5cm 0.5cm 0.5cm 0.5cm;
    }

    body { font-size: 10pt; }

    /* Keep header intact on every page */
    table.print-wrapper > thead { display: table-header-group; }
    table.print-wrapper > tbody { display: table-row-group; }

    .header {
        page-break-inside: avoid;
        page-break-after: avoid;
    }
    .header .logo img {
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    h2[style*="text-align:center"] {
        font-size: 16pt !important;
    }
}

table {
    border-collapse: collapse;
    margin-bottom: 6px;
}
th, td {
    border: 1px solid #999;
    padding: 5px 8px;
}
th {
    background-color: #f2f2f2;
    text-align: left;
    font-weight: bold;
}
.text-right, td.amount, th.amount { text-align: right; }
.summary-table { width: 420px; }
.summary-table td { border: none; padding: 3px 4px; }
.summary-table tr.net-row td {
    border-top: 2px solid #444;
    border-bottom: 2px solid #444;
    font-size: 14px;
    font-weight: bold;
    padding-top: 6px;
    padding-bottom: 6px;
}
.summary-table td.label { text-align: left; }
.summary-table td.value {
    text-align: right;
    font-weight: bold;
    white-space: nowrap;
}
tfoot td {
    font-weight: bold;
    background-color: #f7f7f7;
}
.full-width-line {
    position: absolute;
    top: 9.5in;
    left: 0;
    right: 0;
    height: 1px;
    background-color: black;
    margin: 0;
}
</style>
    </head>
    <body>
        <div style="width:21cm; padding:0.5cm;margin:0cm;border:solid 0px #304346">

<!-- ===== Wrapper table: <thead> repeats on every printed page ===== -->
<table class="print-wrapper">
    <thead>
        <tr>
            <td>
                <!-- ===== Company header + report title (repeats) ===== -->
                <div class="header">
                    <div>
                        <h2>{{ $store->invoice_company_name }}</h2>
                        <pre>{{ $store->address }}</pre>
                    </div>
                    <div class="logo">
                        <img src="{{ config('app.asset_base_url') }}/uploads/store/{{ $store->logo }}" alt="Logo">
                    </div>
                </div>

                <h2 style="text-align:center; margin: 10px 0 8px 0;">Day Close Report</h2>
                <hr style="border: none; border-top: 1px solid #999; margin: 0 0 16px 0;">
            </td>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>
                <!-- ===== Everything below here can break across pages ===== -->
                <h5>{{ sys_date($data->in_date) }} | {{$data->invoice_no}}</h5>
                <h5>User: @foreach($data->user as $use){{ $use->name ?? 'N/A' }} @endforeach</h5>

@if(count($sales))
<h3>Sales</h3>
<table cellpadding="5" cellspacing="0" width="100%">
    <thead>
        <tr><th>Sl No</th><th>Customer</th><th>Invoice No</th><th class="amount">Amount</th></tr>
    </thead>
    <tbody>
       @foreach ($sales as $index => $sale)
    <tr>
        <td>{{ $index + 1 }}</td>
        <td>@foreach($sale->customer as $cust){{ $cust->name ?? 'N/A' }} @endforeach</td>
        <td>{{ $sale->invoice_no }}</td>
        <td class="amount">{{ number_format($sale->grand_total, $currencyDecimals) }}</td>
    </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr>
            <td colspan="3" class="amount">Total</td>
            <td class="amount">{{ number_format(collect($sales)->sum('grand_total'), $currencyDecimals) }}</td>
        </tr>
    </tfoot>
</table>
@endif

@if(count($sales_return))
<h3>Sales Return</h3>
<table cellpadding="5" cellspacing="0" width="100%">
    <thead>
        <tr><th>Sl No</th><th>Customer</th><th>Invoice No</th><th class="amount">Amount</th></tr>
    </thead>
    <tbody>
       @foreach ($sales_return as $index => $sale)
    <tr>
        <td>{{ $index + 1 }}</td>
        <td>@foreach($sale->customer as $cust){{ $cust->name ?? 'N/A' }} @endforeach</td>
        <td>{{ $sale->invoice_no }}</td>
        <td class="amount">{{ number_format($sale->grand_total, $currencyDecimals) }}</td>
    </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr>
            <td colspan="3" class="amount">Total</td>
            <td class="amount">{{ number_format(collect($sales_return)->sum('grand_total'), $currencyDecimals) }}</td>
        </tr>
    </tfoot>
</table>
@endif

@if(count($collection))
<h3>Collections</h3>
<table cellpadding="5" cellspacing="0" width="100%">
    <thead>
        <tr>
            <th>Sl No</th>
            <th>Customer</th>
            <th>Type</th>
            <th>Receipt No</th>
            <th>Reference</th>
            <th class="amount">Amount</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($collection as $index => $col)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>@foreach($col->customer as $cust){{ $cust->name ?? 'N/A' }} @endforeach</td>
                <td>{{ $col->collection_type ?? 'N/A' }}</td>
                <td>{{ $col->voucher_no }}</td>
                <td>@foreach($col->sales as $sal){{ $sal->invoice_no ?? 'N/A' }} | {{ $sal->amount ?? '0.00' }} @if(!$loop->last) , @endif  @endforeach</td>
                <td class="amount">{{ number_format($col->total_amount, $currencyDecimals) }}</td>
            </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr>
            <td colspan="5" class="amount">Total</td>
            <td class="amount">{{ number_format(collect($collection)->sum('total_amount'), $currencyDecimals) }}</td>
        </tr>
    </tfoot>
</table>
@endif

@if(count($expense))
<h3>Expenses</h3>
<table cellpadding="5" cellspacing="0" width="100%">
    <thead>
        <tr>
            <th>Sl No</th>
            <th>Expense</th>
            <th>Voucher No</th>
            <th class="amount">Amount</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($expense as $index => $col)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>@foreach($col->expense as $ex){{ $ex->name ?? 'N/A' }} @endforeach</td>
                <td>{{ $col->invoice_no ?? 'N/A' }}</td>
                <td class="amount">{{ number_format($col->total_amount, $currencyDecimals) }}</td>
            </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr>
            <td colspan="3" class="amount">Total</td>
            <td class="amount">{{ number_format(collect($expense)->sum('total_amount'), $currencyDecimals) }}</td>
        </tr>
    </tfoot>
</table>
@endif

<h3>Summary</h3>
<table class="summary-table" cellpadding="0" cellspacing="0">
    <tr><td class="label">Last Day Balance</td><td class="value">{{ number_format($data->last_day_balance_amount, $currencyDecimals) }}</td></tr>
    <tr><td class="label">Total Expense</td><td class="value">{{ number_format($data->amount_of_expense, $currencyDecimals) }}</td></tr>
    <tr><td class="label">Cash Deposited</td><td class="value">{{ number_format($data->cash_deposited, $currencyDecimals) }}</td></tr>
    <tr><td class="label">Cash Handed Over</td><td class="value">{{ number_format($data->cash_hand_over, $currencyDecimals) }}</td></tr>
    <tr><td class="label">No of Cheque Deposited</td><td class="value">{{ number_format($data->no_of_cheque_deposited, $currencyDecimals) }}</td></tr>
    <tr><td class="label">Cheque Deposited Amount</td><td class="value">{{ number_format($data->cheque_deposited_amount, $currencyDecimals) }}</td></tr>
    <tr><td class="label">No of Cheque Handed Over</td><td class="value">{{ number_format($data->no_of_cheque_hand_over, $currencyDecimals) }}</td></tr>
    <tr><td class="label">Cheque Handed Over Amount</td><td class="value">{{ number_format($data->cheque_hand_over_amount, $currencyDecimals) }}</td></tr>
    <tr><td class="label">Balance Cash in Hand</td><td class="value">{{ number_format($data->balance_cash_in_hand, $currencyDecimals) }}</td></tr>
    <tr><td class="label">No of Cheque in Hand</td><td class="value">{{ number_format($data->no_of_cheque_in_hand, $currencyDecimals) }}</td></tr>
    <tr><td class="label">Cheque Amount in Hand</td><td class="value">{{ number_format($data->cheque_amount_in_hand, $currencyDecimals) }}</td></tr>
    <tr><td class="label">Total Sales</td><td class="value">{{ number_format($data->amount_of_sales, $currencyDecimals) }}</td></tr>
    <tr><td class="label">Total Sales Return</td><td class="value">{{ number_format($data->amount_of_sales_return, $currencyDecimals) }}</td></tr>
    <tr><td class="label">Total Collection</td><td class="value">{{ number_format($data->amount_of_collection_cash, $currencyDecimals) }}</td></tr>
    <tr class="net-row">
        <td class="label">Net Cash Balance</td>
        <td class="value">{{ number_format($data->collection_cash_amount - $data->amount_of_expense, $currencyDecimals) }}</td>
    </tr>
</table>
                <!-- ===== end content ===== -->
            </td>
        </tr>
    </tbody>
</table>
<!-- ===== end wrapper table ===== -->

        </div>
        <div style="padding-left:18px" id="buttons">
            <button onclick="window.print(); return false">Print</button>
            @if(Request::get('destination'))
            <button onclick="window.location='{{URL::to(Request::get('destination'))}}'; return false">Close</button>
            @else
            <button onclick="window.close(); return false">Close</button>
            @endif
        </div>
    </body>
</html>