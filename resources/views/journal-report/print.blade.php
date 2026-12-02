<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Journal Report</title>
    <style>
        :root{
            --pr-ink:#1e1b3a;
            --pr-muted:#6b7280;
            --pr-border:#dcdbe8;
            --pr-primary:#4f46e5;
            --pr-bg-soft:#f7f7fc;
        }
        *{ box-sizing: border-box; }
        html, body {
            height: 100%;
        }
        body {
            font-family: Verdana, sans-serif;
            font-size: 12px;
            margin: 0;
            padding: 0;
            color: var(--pr-ink);
            background: #e9e9f2;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-start;
            padding: 2.5rem 1rem;
        }
        .page {
            width: 21cm;
            max-width: 100%;
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 10px 15px -3px rgba(30,27,58,.08), 0 4px 6px -4px rgba(30,27,58,.08), 0 1px 0 rgba(30,27,58,.03);
            overflow: hidden;
        }
        .container {
            width: 100%;
            margin: 0 auto;
            padding: 1.5cm 1.5cm 1cm 1.5cm;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid var(--pr-primary);
            padding-bottom: 12px;
            margin-bottom: 4px;
        }
        .header h3 {
            margin: 0 0 4px 0;
            color: var(--pr-ink);
            font-size: 16px;
        }
        .header pre {
            font-size: 11px;
            font-family: Verdana, sans-serif;
            color: var(--pr-muted);
            margin: 0;
            white-space: pre-wrap;
        }
        .logo {
            text-align: right;
        }
        .logo img {
            width: 5cm;
            height: 2cm;
            object-fit: contain;
        }
        .report-title {
            text-align: center;
            margin: 18px 0 4px 0;
            font-size: 18px;
            font-weight: bold;
            color: var(--pr-ink);
        }
        .ref-line {
            text-align: center;
            margin: 0 0 16px 0;
            color: var(--pr-muted);
        }
        .ref-line strong {
            color: var(--pr-ink);
        }
        .ref-line .sep {
            display: inline-block;
            margin: 0 10px;
            color: var(--pr-border);
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
            table-layout: fixed;
        }
        th, td {
            border: 1px solid var(--pr-border);
            padding: 7px 8px;
            text-align: center;
        }
        thead th {
            background-color: var(--pr-primary);
            color: #fff;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: .03em;
        }
        tbody tr:nth-child(even) {
            background-color: var(--pr-bg-soft);
        }
        .text-left { text-align: left !important; }
        .text-right { text-align: right !important; }
        .nowrap { white-space: nowrap; }
        .wrap { white-space: normal; word-break: break-word; }
        .totals td {
            font-weight: bold;
            background-color: var(--pr-bg-soft);
            border-top: 2px solid var(--pr-primary);
        }
        .text-danger { color: #b91c1c; }

        #buttons {
            width: 100%;
            margin: 1rem auto 0 auto;
            text-align: right;
        }
        #buttons button {
            font-family: Verdana, sans-serif;
            font-size: 12px;
            padding: 8px 18px;
            margin-left: 8px;
            border-radius: 8px;
            border: 1px solid var(--pr-border);
            background: #fff;
            color: var(--pr-ink);
            cursor: pointer;
        }
        #buttons button:first-child {
            background: var(--pr-primary);
            border-color: var(--pr-primary);
            color: #fff;
        }

        @media print {
            body {
                background: #fff;
                padding: 0;
                display: block;
            }
            .page {
                box-shadow: none;
                border-radius: 0;
            }
            .container { padding: 0; }
            #buttons { display: none; }
        }
    </style>
</head>
<body>
@php
    // Works whether $transactions is a Collection, array or a Paginator.
    $txnItems = $transactions instanceof \Illuminate\Pagination\AbstractPaginator
        ? $transactions->getCollection()
        : collect($transactions);

    $firstDate = optional($txnItems->first())->date;
    $lastDate  = optional($txnItems->last())->date;

    if ($firstDate && $lastDate && $firstDate != $lastDate) {
        $dateLabel = sys_date($firstDate) . ' - ' . sys_date($lastDate);
    } elseif ($firstDate) {
        $dateLabel = sys_date($firstDate);
    } else {
        $dateLabel = '-';
    }
@endphp

<div style="width:100%; max-width:21cm;">
    <div class="page">
        <div class="container">
        <div class="header">
            <div>
                <h3>{{ $store->name }}</h3>
                <pre>{{ $store->address }}</pre>
            </div>
            <div class="logo">
                <img src="{{ config('app.asset_base_url') }}/uploads/store/{{ $store->logo }}" alt="Logo">
            </div>
        </div>

        <div class="report-title">Journal Report</div>
        <div class="ref-line">
            Reference No: <strong>{{ $reference_no }}</strong>
            <span class="sep">|</span>
            Date: <strong>{{ $dateLabel }}</strong>
        </div>

        <table>
            <colgroup>
                <col style="width:7%;">
                <col style="width:34%;">
                <col style="width:13%;">
                <col style="width:13%;">
                <col style="width:33%;">
            </colgroup>
            <thead>
                <tr>
                    <th class="nowrap">Sl No</th>
                    <th class="text-left">Account</th>
                    <th class="text-right">Dr</th>
                    <th class="text-right">Cr</th>
                    <th class="text-left">Narration</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transactions as $key => $txn)
                    <tr>
                        <td>{{ $key + 1 }}</td>
                        <td class="text-left wrap">{{ $txn->accountHead->Code ?? 'N/A' }} {{ $txn->accountHead->name ?? 'N/A' }}</td>
                        <td class="text-right nowrap">{{ $txn->dr ? number_format($txn->dr, $currencyDecimals) : '' }}</td>
                        <td class="text-right nowrap">{{ $txn->cr ? number_format($txn->cr, $currencyDecimals) : '' }}</td>
                        <td class="text-left wrap">{{ $txn->narration }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-danger">No records found</td>
                    </tr>
                @endforelse

                <tr class="totals">
                    <td colspan="2">Total</td>
                    <td class="text-right">{{ number_format($total_dr, $currencyDecimals) }}</td>
                    <td class="text-right">{{ number_format($total_cr, $currencyDecimals) }}</td>
                    <td></td>
                </tr>
            </tbody>
        </table>
        </div>
    </div>

    <div id="buttons">
        <button onclick="window.print(); return false">Print</button>
        <button onclick="window.close(); return false">Close</button>
    </div>
</div>
</body>
</html>