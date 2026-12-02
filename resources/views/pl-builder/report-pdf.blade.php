<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Profit & Loss Report</title>

    <style>
        body {
            font-family: sans-serif;
            font-size: 11px;
            color: #000;
        }

        .header {
            text-align: center;
            margin-bottom: 15px;
        }

        .header h2 {
            margin: 0;
            font-size: 18px;
        }

        .header p {
            margin: 2px 0;
            font-size: 11px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background-color: #f2f2f2;
            font-weight: bold;
            border: 1px solid #000;
            padding: 6px;
            text-align: left;
        }

        td {
            border: 1px solid #000;
            padding: 6px;
        }

        .amount {
            text-align: right;
            white-space: nowrap;
        }

        .level-0 td {
            font-weight: bold;
            background-color: #e8e8e8;
        }

        .level-1 td {
            padding-left: 20px;
            font-weight: bold;
            background-color: #f7f7f7;
        }

        .level-2 td {
            padding-left: 40px;
        }

        .formula {
            font-style: italic;
            color: #444;
            font-size: 10px;
        }

        .total-row td {
            font-weight: bold;
            background-color: #d9edf7;
        }

        .footer {
            margin-top: 20px;
            font-size: 10px;
            text-align: right;
        }
    </style>
</head>
<body>

    {{-- HEADER --}}
    <div class="header">
        <h2>Profit &amp; Loss Statement</h2>
        <p><strong>Period:</strong> {{ $from }} to {{ $to }}</p>
        <p><strong>Generated On:</strong> {{ now()->format('d-m-Y H:i') }}</p>
    </div>

    {{-- TABLE --}}
    <table>
        <thead>
            <tr>
                <th>Description</th>
                <th class="amount">Amount</th>
            </tr>
        </thead>
        <tbody>

        @php
            /**
             * Recursive renderer for sections
             * Pass $currencyDecimals as a parameter
             */
            function renderPdfSection($section, $level = 0, $currencyDecimals = 2) {
                $html = '';

                $class = 'level-' . $level;
                $amount = number_format($section['value'], $currencyDecimals);

                $html .= "<tr class='{$class}'>";
                $html .= "<td>";

                $html .= e($section['title']);

                if (!empty($section['formula'])) {
                    $html .= "<br><span class='formula'>(" . e($section['formula']) . ")</span>";
                }

                $html .= "</td>";
                $html .= "<td class='amount'>{$amount}</td>";
                $html .= "</tr>";

                if (!empty($section['children'])) {
                    foreach ($section['children'] as $child) {
                        $html .= renderPdfSection($child, $level + 1, $currencyDecimals);
                    }
                }

                return $html;
            }

            $grandTotal = 0;
            // Get the currency decimals from the view variable
            $decimals = $currencyDecimals ?? 2;
        @endphp

        {{-- RENDER SECTIONS --}}
        @foreach ($report as $section)
            {!! renderPdfSection($section, 0, $decimals) !!}
            @php
                $grandTotal += $section['value'];
            @endphp
        @endforeach

        {{-- GRAND TOTAL --}}
        <tr class="total-row">
            <td>Total</td>
            <td class="amount">{{ number_format($grandTotal, $decimals) }}</td>
        </tr>

        </tbody>
    </table>

    {{-- FOOTER --}}
    <div class="footer">
        <p>System Generated Report</p>
    </div>

</body>
</html>