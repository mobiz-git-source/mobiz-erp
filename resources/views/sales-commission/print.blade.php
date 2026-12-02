<!DOCTYPE html>
<html>
<head>
    <title>Sales Commission Print - {{ $commission->month }} {{ $commission->year }}</title>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            margin: 40px;
            color: #000;
        }
        table {
            border-collapse: collapse;
            width: 100%;
            font-size: 14px;
        }
        th, td {
            border: 1px solid #000;
            padding: 8px 12px;
            text-align: right;
        }
        th:first-child, td:first-child {
            text-align: left;
        }
        /* Left align Commission Type column (second column) */
        th:nth-child(2), td:nth-child(2) {
            text-align: left;
        }
        h2, h3 {
            text-align: center;
            margin: 5px 0;
        }
        .footer {
            margin-top: 30px;
            font-size: 14px;
        }
        .grand-total {
            font-weight: bold;
            background-color: #f2f2f2;
        }
        @media print {
            .no-print { display: none; }
            body {
                margin: 20px;
            }
        }
    </style>
</head>
<body>

<h2>Sales Commission Approval</h2>
<h3>Month: {{ $commission->month }} {{ $commission->year }}</h3>

<table>
    <thead>
        <tr>
            <th>Sales Executive</th>
            <th>Commission Type</th>
            <th>Total Sales (Net)</th>
            <th>Total Collection</th>
            <th>Commission (1%)</th>
        </tr>
    </thead>
    <tbody>
        @php
            $totalSales = 0;
            $totalCollection = 0;
            $totalCommission = 0;
        @endphp

        @foreach ($commission->details as $detail)
            @php
                // If total_sales is not in the details table, calculate it
                $salesAmount = isset($detail->total_sales) ? $detail->total_sales : 
                    (isset($detail->sales_net) ? $detail->sales_net : 0);
                
                // If sales amount is 0, try to get from commission data
                if ($salesAmount == 0 && isset($detail->commission_data)) {
                    $salesAmount = $detail->commission_data['sales_net'] ?? 0;
                }
                
                $totalSales += $salesAmount;
                $totalCollection += $detail->collection_amount ?? 0;
                $totalCommission += $detail->commission ?? 0;
            @endphp
            <tr>
                <td>{{ $detail->user->name ?? 'N/A' }}</td>
                <td>{{ ucfirst($detail->user->commission_type ?? '-') }}</td>
                <td>{{ number_format($salesAmount,$currencyDecimals ?? 2) }}</td>
                <td>{{ number_format($detail->collection_amount ?? 0, $currencyDecimals ??2) }}</td>
                <td>{{ number_format($detail->commission ?? 0, $currencyDecimals ??2) }}</td>
            </tr>
        @endforeach

        <tr class="grand-total">
            <th colspan="2" style="text-align:right">Grand Total</th>
            <th style="text-align:right">{{ number_format($totalSales,$currencyDecimals ?? 2) }}</th>
            <th style="text-align:right">{{ number_format($totalCollection,$currencyDecimals ?? 2) }}</th>
            <th style="text-align:right">{{ number_format($totalCommission, $currencyDecimals ??2) }}</th>
        </tr>
    </tbody>
</table>

<div class="footer">
    <p><strong>Approved By:</strong> Sales and Marketing Dept</p>
    <p><strong>Date:</strong> {{ date('d-m-Y') }}</p>
</div>

<div class="no-print" style="margin-top: 20px; text-align:center;">
    <button onclick="window.print()">Print</button>
    <button onclick="window.close()">Close</button>
</div>

</body>
</html>