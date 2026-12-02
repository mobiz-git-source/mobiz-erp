<!DOCTYPE html>
<html>
<head>
    <title>Payslip - {{ $employee_name }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Inter+Tight:wght@600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --ink:        #1e1b3a;
            --primary:    #4f46c7;
            --primary-50: #f0eefb;
            --line:       #e7e5f0;
            --muted:      #7c7a92;
            --bg:         #f0f0f4;
            --allow:      #0d9367;
            --allow-bg:   #e9f9f2;
            --ded:        #d64545;
            --ded-bg:     #fcecec;
        }

        html, body {
            font-family: 'Inter', Arial, sans-serif;
            font-size: 14px;
            color: var(--ink);
            background: var(--bg);
            margin: 0;
            padding: 0;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
            color-adjust: exact;
        }

        * {
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
            color-adjust: exact;
        }

        h2, .brand-name { font-family: 'Inter Tight', 'Inter', sans-serif; }

        .container {
            width: 800px;
            margin: 30px auto;
            background: #fff;
            padding: 45px 55px;
            box-shadow: 0 4px 24px rgba(30,27,58,0.10);
            border-radius: 10px;
        }

        @media print {
            .btn-print { display: none; }
            html, body { background: #fff; }
            .container {
                margin: 0;
                padding: 0;
                box-shadow: none;
                border-radius: 0;
                width: auto;
            }
        }

        /* HEADER */
        .header-table { width: 100%; margin-bottom: 6px; }
        .brand-name { font-size: 20px; font-weight: 700; margin: 0 0 4px 0; color: var(--ink); }
        .brand-address {
            font-family: 'Inter', Arial, sans-serif;
            font-size: 12px;
            color: var(--muted);
            margin: 0;
            white-space: pre-wrap;
        }
        .logo { width: 5cm; height: 2cm; object-fit: contain; }

        .doc-title-bar {
            margin: 22px 0 20px 0;
            padding: 14px 0 14px 16px;
            border-left: 4px solid var(--primary);
            background: var(--primary-50);
            border-radius: 0 6px 6px 0;
        }
        .doc-title-bar h2 {
            margin: 0;
            font-size: 17px;
            font-weight: 700;
            color: var(--primary);
            letter-spacing: 0.01em;
        }
        .doc-title-bar .employee-line {
            font-size: 15px;
            font-weight: 600;
            color: var(--ink);
            margin-top: 3px;
        }

        /* INFO GRID */
        .info-grid { width: 100%; border-collapse: collapse; margin-bottom: 28px; }
        .info-grid td { padding: 10px 4px; border-bottom: 1px solid var(--line); vertical-align: top; }
        .info-grid tr:last-child td { border-bottom: none; }
        .info-label {
            width: 24%;
            color: var(--muted);
            font-size: 10.5px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-weight: 600;
        }
        .info-value { width: 26%; font-weight: 600; color: var(--ink); font-size: 13.5px; }

        .text-center { text-align: center; }
        .text-end,
        .table td.text-end,
        .table th.text-end { text-align: right !important; }

        .btn-print {
            margin: 4px 0 22px 0;
            display: inline-block;
            padding: 8px 18px;
            background: var(--primary);
            color: #fff;
            border: none;
            border-radius: 8px;
            font-family: 'Inter', Arial, sans-serif;
            font-weight: 600;
            font-size: 13px;
            cursor: pointer;
        }

        /* COMPONENT TABLE */
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
        }
        .table thead th {
            background: var(--primary);
            color: #fff;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            padding: 10px 12px;
            border: none;
            text-align: left;
        }
        .table tbody td {
            padding: 10px 12px;
            border-bottom: 1px solid var(--line);
            font-size: 13.5px;
        }
        .table tbody tr:last-of-type td { border-bottom: none; }
        .row-deduction td:nth-child(2),
        .row-deduction td.amount-cell { color: var(--ded); }
        .amount-cell { font-variant-numeric: tabular-nums; font-weight: 600; }

        /* TYPE BADGE */
        .type-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 10.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }
        .type-badge.allowance {
            color: var(--allow);
            background: var(--allow-bg);
        }
        .type-badge.deduction {
            color: var(--ded);
            background: var(--ded-bg);
        }

        .summary-row td {
            font-weight: 700;
            background: var(--primary-50);
            font-size: 15px;
            color: var(--primary);
            border-top: 2px solid var(--primary);
            padding: 14px 12px;
        }

        /* CONFIRMATION */
        .confirmation-box {
            margin-top: 34px;
            padding: 16px 18px;
            background: var(--bg);
            border-radius: 8px;
            font-size: 13.5px;
            line-height: 1.7;
            color: var(--ink);
        }
        .confirmation-box .amount-highlight {
            color: var(--primary);
            font-weight: 700;
            font-size: 15px;
        }

        /* SIGNATURES */
        .signature-section { margin-top: 55px; width: 100%; }
        .signature-table { width: 100%; }
        .signature-box { width: 50%; text-align: center; }
        .signature-line {
            margin-top: 55px;
            border-top: 1px solid #ccc;
            width: 70%;
            margin-left: auto;
            margin-right: auto;
        }
        .signature-label { margin-top: 10px; font-weight: 700; font-size: 13.5px; color: var(--ink); }
        .signature-role { font-size: 11.5px; color: var(--muted); margin-top: 2px; }
    </style>
</head>

<body>

<div class="container">

    <!-- HEADER -->
    <table class="header-table">
        <tr>
            <td width="70%">
                <p class="brand-name">{{ $store->name }}</p>
                <p class="brand-address">{{ $store->address }}</p>
            </td>
            <td align="right">
                <img src="https://erpadmin.mobiz.ae/uploads/store/{{ $store->logo }}" class="logo">
            </td>
        </tr>
    </table>

    <div class="doc-title-bar">
        <h2>Payslip</h2>
        <div class="employee-line">{{ $employee_name }}</div>
    </div>

    <table class="info-grid">
        <tr>
            <td class="info-label">Month</td>
            <td class="info-value">{{ $calculation->month }}</td>
            <td class="info-label">Year</td>
            <td class="info-value">{{ $calculation->year }}</td>
        </tr>
    </table>

    <button class="btn-print" id="printBtn" onclick="doPrint()">🖨️ Print</button>

    <script>
        function doPrint() {
            var btn = document.getElementById('printBtn');
            btn.style.display = 'none';

            window.print();

            // Restore the button afterward. 'afterprint' fires reliably in
            // most browsers once the print/Save-as-PDF dialog closes, but
            // isn't 100% guaranteed everywhere - the timeout is a fallback
            // so the button doesn't stay hidden if that event never fires.
            window.onafterprint = function () {
                btn.style.display = 'inline-block';
            };
            setTimeout(function () {
                btn.style.display = 'inline-block';
            }, 1000);
        }
    </script>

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

        @foreach($allowances as $allowance)
            @php $isDeduction = optional($allowance->allowanceMaster)->allowance_type === 'Deduction'; @endphp
            <tr class="{{ $isDeduction ? 'row-deduction' : '' }}">
                <td>{{ $sno++ }}</td>

                <td>{{ $allowance->allowanceMaster->name ?? '' }}</td>

                <td>
                    <span class="type-badge {{ $isDeduction ? 'deduction' : 'allowance' }}">
                        {{ $isDeduction ? 'Deduction' : 'Allowance' }}
                    </span>
                </td>

                <td class="text-end amount-cell">
                    {{ $isDeduction ? '-' : '' }}{{ number_format($allowance->amount,  $currencyDecimals) }}
                </td>

                @php
                    if ($isDeduction) {
                        $total -= $allowance->amount;
                    } else {
                        $total += $allowance->amount;
                    }
                @endphp
            </tr>
        @endforeach

        <tr class="summary-row">
            <td colspan="3" class="text-end">Net Salary</td>

            <td class="text-end">
                {{ number_format($total,  $currencyDecimals) }}
            </td>
        </tr>
        </tbody>
    </table>

    <!-- CONFIRMATION -->
    <div class="confirmation-box">
        I hereby acknowledge receipt of the above net salary amount of
        <span class="amount-highlight">{{ number_format($total,  $currencyDecimals) }}</span>
    </div>

    <!-- SIGNATURES -->
    <div class="signature-section">
        <table class="signature-table">
            <tr>
                <td class="signature-box">
                    <div class="signature-line"></div>
                    <div class="signature-label">{{ $employee_name }}</div>
                    <div class="signature-role">Employee Signature</div>
                </td>

                <td class="signature-box">
                    <div class="signature-line"></div>
                    <div class="signature-label">Accountant</div>
                    <div class="signature-role">Authorized Signature</div>
                </td>
            </tr>
        </table>
    </div>

</div>

</body>
</html>
