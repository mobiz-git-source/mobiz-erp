<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Loan Register</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Verdana, Arial, sans-serif;
            font-size: 13px;
            color: #222;
            margin: 0;
            padding: 0;
            background: #f2f2f2;
        }

        .sheet {
            width: 29.7cm;   /* landscape A4 — register table has many columns */
            min-height: 21cm;
            margin: 1cm auto;
            padding: 1.2cm;
            background: #fff;
            box-shadow: 0 0 8px rgba(0, 0, 0, 0.15);
        }

        /* ---------- Header ---------- */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding-bottom: 16px;
        }

        .header .company h3 {
            margin: 0 0 6px 0;
            font-size: 19px;
            letter-spacing: 0.3px;
            color: #111;
        }

        .header .company address {
            font-style: normal;
            font-size: 11px;
            line-height: 1.6;
            color: #666;
            white-space: pre-line;
        }

        .header .logo img {
            width: 4.5cm;
            height: 1.8cm;
            object-fit: contain;
        }

        .band {
            background: #2b2b2b;
            color: #fff;
            padding: 10px 18px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-radius: 3px;
            margin-bottom: 16px;
        }

        .band .voucher-title {
            font-size: 15px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1.2px;
        }

        .band .voucher-ref {
            font-size: 12.5px;
            text-align: right;
        }

        .band .voucher-ref strong {
            font-size: 14px;
        }

        /* ---------- Filters summary ---------- */
        .filters-line {
            font-size: 11px;
            color: #666;
            margin-bottom: 14px;
        }

        .filters-line strong {
            color: #333;
        }

        /* ---------- Register table ---------- */
        table.items {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
        }

        table.items th {
            background: #2b2b2b;
            color: #fff;
            text-transform: uppercase;
            font-size: 10.5px;
            letter-spacing: 0.5px;
            text-align: left;
            padding: 9px 8px;
        }

        table.items td {
            padding: 7px 8px;
            font-size: 11.5px;
            border-bottom: 1px solid #e2e2e2;
        }

        table.items tbody tr:nth-child(even) {
            background: #fafafa;
        }

        table.items td.amount,
        table.items th.amount {
            text-align: right;
            white-space: nowrap;
        }

        /* (2026-11-07) dates, numbers and short codes never wrap */
        table.items .nw { white-space: nowrap; }

        table.items tfoot td {
            border-top: 2px solid #2b2b2b;
            font-weight: 700;
            background: #f5f5f5;
        }

        /* ---------- Footer note ---------- */
        .generated-note {
            margin-top: 30px;
            text-align: center;
            font-size: 11px;
            color: #888;
            font-style: italic;
            border-top: 1px solid #ddd;
            padding-top: 12px;
        }

        /* ---------- Buttons (screen only) ---------- */
        #buttons {
            width: 29.7cm;
            margin: 0 auto 1cm auto;
            text-align: right;
        }

        #buttons button {
            font-size: 13px;
            padding: 8px 18px;
            margin-left: 8px;
            border: 1px solid #444;
            background: #fff;
            border-radius: 4px;
            cursor: pointer;
        }

        #buttons button:hover {
            background: #eee;
        }

        @media print {
            @page {
                size: A4 landscape;
            }

            body {
                background: #fff;
                font-size: 11pt;
            }

            .sheet {
                box-shadow: none;
                margin: 0;
                padding: 0.5cm;
                width: auto;
                min-height: 0;
            }

            #buttons {
                display: none;
            }

            .band {
                background: #2b2b2b !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            table.items th {
                background: #2b2b2b !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            table.items tbody tr:nth-child(even) {
                background: #f5f5f5 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>

    <div class="sheet">

        <div class="header">
            <div class="company">
                <h3>{{ $store->name ?? '' }}</h3>
                <address>{{ $store->address ?? '' }}</address>
            </div>
            @if(!empty($store->logo))
            <div class="logo">
                <img src="{{ config('app.asset_base_url') }}/uploads/store/{{ $store->logo }}" alt="Logo">
            </div>
            @endif
        </div>

        <div class="band">
            <div class="voucher-title">Loan Register</div>
            <div class="voucher-ref">
                Generated by <strong>{{ $generatedBy }}</strong><br>
                {{ $generatedAt->format('Y-m-d H:i') }}
            </div>
        </div>

        @if(array_filter($filters))
        <div class="filters-line">
            <strong>Filters:</strong>
            @foreach($filters as $key => $value)
                @if($value)
                    {{ ucfirst(str_replace('_', ' ', $key)) }}: {{ $value }}&nbsp;&nbsp;
                @endif
            @endforeach
        </div>
        @endif

        <table class="items">
            <thead>
                <tr>
                    <th class="nw">Loan No</th>
                    <th class="nw">Date</th>
                    <th>Borrower / Lender</th>
                    <th class="nw">Type</th>
                    <th class="amount">Principal</th>
                    <th class="amount">Interest</th>
                    <th class="amount">Charges</th>
                    <th class="amount">Total</th>
                    <th class="amount">Paid</th>
                    <th class="amount">Outstanding</th>
                    <th class="nw">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($loans as $loan)
                <tr>
                    <td class="nw">{{ $loan->invoice_no }}</td>
                    <td class="nw">{{ sys_date($loan->date) }}</td>
                    <td>{{ $loan->loan_type === 'Personal' ? ($loan->employee->name ?? '—') : ($loan->bank->bank_name ?? '—') }}</td>
                    <td class="nw">{{ $loan->loan_type }}</td>
                    <td class="amount">{{ number_format($loan->principal, $currencyDecimals) }}</td>
                    <td class="amount">{{ number_format($loan->interest, $currencyDecimals) }}</td>
                    <td class="amount">{{ number_format($loan->charges_fee, $currencyDecimals) }}</td>
                    <td class="amount">{{ number_format($loan->total, $currencyDecimals) }}</td>
                    <td class="amount">{{ number_format($loan->paid, $currencyDecimals) }}</td>
                    <td class="amount">{{ number_format($loan->outstanding, $currencyDecimals) }}</td>
                    <td class="nw">{{ $loan->status }}</td>
                </tr>
                @empty
                <tr><td colspan="11">No loans found for the selected filters.</td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="4">Totals ({{ $totals['loan_count'] }} loans)</td>
                    <td class="amount">{{ number_format($totals['total_principal'], $currencyDecimals) }}</td>
                    <td class="amount">{{ number_format($totals['total_interest'], $currencyDecimals) }}</td>
                    <td class="amount">{{ number_format($totals['total_charges'], $currencyDecimals) }}</td>
                    <td class="amount">{{ number_format($totals['total_amount'], $currencyDecimals) }}</td>
                    <td class="amount">{{ number_format($totals['total_paid'], $currencyDecimals) }}</td>
                    <td class="amount">{{ number_format($totals['total_outstanding'], $currencyDecimals) }}</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>

        <div class="generated-note">
            This is a computer generated document and does not require a signature.
        </div>

    </div>

    <div id="buttons">
        <button onclick="window.print(); return false">Print</button>
        @if(Request::get('destination'))
            <button onclick="window.location='{{ URL::to(Request::get('destination')) }}'; return false">Close</button>
        @else
            <button onclick="window.close(); return false">Close</button>
        @endif
    </div>

</body>
</html>
