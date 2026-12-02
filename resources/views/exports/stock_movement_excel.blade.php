<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Stock Movement Report</title>
</head>
<body>

<table border="1">
    <thead>
        <tr>
            <th colspan="9" style="text-align:center;font-weight:bold;font-size:16px;">
                STOCK MOVEMENT REPORT
            </th>
        </tr>

        <tr>
            <th colspan="9" style="text-align:center;">
                From:
                {{ request('from_date') ?? now()->startOfMonth()->format('d-m-Y') }}
                To:
                {{ request('to_date') ?? now()->endOfMonth()->format('d-m-Y') }}
            </th>
        </tr>

        <tr>
            <th>#</th>
            <th>Warehouse</th>
            <th>Product</th>
            <th>Category</th>
            <th>Unit</th>
            <th>Opening Stock</th>
            <th>Stock In</th>
            <th>Stock Out</th>
            <th>Closing Stock</th>
        </tr>
    </thead>

    <tbody>
        @php
            $totalOpening = 0;
            $totalIn = 0;
            $totalOut = 0;
            $totalClosing = 0;
        @endphp

        @forelse($stockReport as $key => $row)

            @php
                $totalOpening += $row->opening_stock;
                $totalIn += $row->stock_in;
                $totalOut += $row->stock_out;
                $totalClosing += $row->closing_stock;
            @endphp

            <tr>
                <td>{{ $key + 1 }}</td>
                <td>{{ $row->warehouse }}</td>
                <td>{{ $row->product }}</td>
                <td>{{ $row->category }}</td>
                <td>{{ $row->unit }}</td>
                <td>{{ number_format($row->opening_stock, 2, '.', '') }}</td>
                <td>{{ number_format($row->stock_in, 2, '.', '') }}</td>
                <td>{{ number_format($row->stock_out, 2, '.', '') }}</td>
                <td>{{ number_format($row->closing_stock, 2, '.', '') }}</td>
            </tr>

        @empty

            <tr>
                <td colspan="9" style="text-align:center;">
                    No Records Found
                </td>
            </tr>

        @endforelse

        @if(count($stockReport) > 0)
            <tr>
                <td colspan="5" style="font-weight:bold;text-align:center;">
                    TOTAL
                </td>
                <td style="font-weight:bold;">
                    {{ number_format($totalOpening, 2, '.', '') }}
                </td>
                <td style="font-weight:bold;">
                    {{ number_format($totalIn, 2, '.', '') }}
                </td>
                <td style="font-weight:bold;">
                    {{ number_format($totalOut, 2, '.', '') }}
                </td>
                <td style="font-weight:bold;">
                    {{ number_format($totalClosing, 2, '.', '') }}
                </td>
            </tr>
        @endif
    </tbody>
</table>

</body>
</html>