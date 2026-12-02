<!DOCTYPE html>
<html>
<head>
    <title>Final Settlement - {{ $employee_name }}</title>

    <style>
        body {
            font-family: 'Arial', sans-serif;
            font-size: 14px;
            color: #333;
        }

        .container {
            width: 800px;
            margin: 0 auto;
        }

        .header-table {
            width: 100%;
            margin-bottom: 20px;
        }

        .header-left h2 {
            margin: 0 0 5px 0;
        }

        .header-left pre {
            font-family: 'Arial', sans-serif;
            font-size: 12px;
            margin: 0;
        }

        .logo {
            width: 5cm;
            height: 2cm;
            object-fit: contain;
        }

        .text-center {
            text-align: center;
        }

        .btn-print {
            margin: 20px 0;
            display: inline-block;
            padding: 6px 12px;
            background: #4CAF50;
            color: #fff;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }

        @media print {
            .btn-print {
                display: none;
            }
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        .table th, .table td {
            border: 1px solid #999;
            padding: 8px;
        }

        .table th {
            background-color: #f2f2f2;
        }

        .summary-row td {
            font-weight: bold;
            background-color: #f9f9f9;
        }

        /* RIGHT ALIGN FIX */
        .text-end,
        .table td.text-end,
        .table th.text-end {
            text-align: right !important;
        }

        /* SIGNATURE */
        .signature-section {
            margin-top: 60px;
            width: 100%;
        }

        .signature-table {
            width: 100%;
        }

        .signature-box {
            width: 50%;
            text-align: center;
        }

        .signature-line {
            margin-top: 60px;
            border-top: 1px solid #000;
            width: 70%;
            margin-left: auto;
            margin-right: auto;
        }

        .signature-label {
            margin-top: 8px;
            font-weight: bold;
        }

        /* CONFIRMATION */
        .confirmation-box {
            margin-top: 30px;
            font-size: 14px;
            line-height: 1.6;
        }

        .dotted-line {
            border-top: 1px dashed #000;
            width: 40%;
            margin-top: 20px;
        }
    </style>
</head>

<body>

<div class="container">

    <!-- HEADER -->
    <table class="header-table">
        <tr>
            <td width="70%">
                <h2>{{ $store->name }}</h2>
                <pre>{{ $store->address }}</pre>
            </td>
            <td align="right">
                <img src="https://erpadmin.mobiz.ae/uploads/store/{{ $store->logo }}" class="logo">
            </td>
        </tr>

        <tr>
            <td colspan="2" class="text-center">
                <h2>Final Settlement</h2>
                <strong>Employee: {{ $employee_name }}</strong><br>
                <strong>Type: {{ $settlement->type }}</strong><br>
                <strong>
                    Resign Date: {{ \Carbon\Carbon::parse($settlement->resign_date)->format('d M Y') }}
                    &nbsp;&nbsp; Last Working Date: {{ \Carbon\Carbon::parse($settlement->last_working_date)->format('d M Y') }}
                </strong>
            </td>
        </tr>
    </table>

    <button class="btn-print" onclick="window.print()">🖨️ Print</button>

    <!-- TABLE -->
    <table class="table">
        <thead>
        <tr>
            <th>S No</th>
            <th>Component</th>
            <th>Type</th>
            <th class="text-end">Amount</th>
        </tr>
        </thead>

        <tbody>
        @php
            $total = 0;
            $sno = 1;
        @endphp

        @foreach($finalSettlementDetail as $detail)
            <tr>
                <td>{{ $sno++ }}</td>

                <td>{{ $detail->allowance->name ?? '' }}</td>

                <td style="font-size: 12px; color: #666;">
                    {{ optional($detail->allowance)->allowance_type ?? '-' }}
                </td>

                <td class="text-end">
                    {{ number_format($detail->amount,$currencyDecimals ?? 2, '.', ',') }}
                </td>

                @php
                    if(optional($detail->allowance)->allowance_type === 'Deduction') {
                        $total -= $detail->amount;
                    } else {
                        $total += $detail->amount;
                    }
                @endphp
            </tr>
        @endforeach

        <tr class="summary-row">
            <td colspan="3" class="text-end">Net Settlement Amount</td>

            <td class="text-end">
                {{ number_format($total, $currencyDecimals ??2, '.', ',') }}
            </td>
        </tr>
        </tbody>
    </table>

    <!-- CONFIRMATION -->
    <div class="confirmation-box">
        <strong>
            I hereby acknowledge receipt of the above final settlement amount of
            <span style="text-decoration: underline;">
                {{ number_format($total,$currencyDecimals ?? 2, '.', ',') }}
            </span>
            in full and final settlement of all dues from {{ $store->name }}, and confirm that
            I have no further claims against the company.
        </strong>
    </div>

    <!-- SIGNATURES -->
    <div class="signature-section">
        <table class="signature-table">
            <tr>
                <td class="signature-box">
                    <div class="signature-line"></div>
                    <div class="signature-label">{{ $employee_name }}</div>
                    <div>Employee Signature</div>
                </td>

                <td class="signature-box">
                    <div class="signature-line"></div>
                    <div class="signature-label">Accountant</div>
                    <div>Authorized Signature</div>
                </td>
            </tr>
        </table>
    </div>

</div>

</body>
</html>
