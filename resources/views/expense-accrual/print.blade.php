<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>{{ $a->voucher_no }} - Expense Accrual</title>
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
            width: 21cm;
            min-height: 29.7cm;
            margin: 1cm auto;
            padding: 1.4cm;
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
            margin-bottom: 20px;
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

        /* ---------- Info grid ---------- */
        .info-grid {
            display: flex;
            justify-content: space-between;
            gap: 30px;
            margin-bottom: 22px;
        }

        .info-block {
            flex: 1;
        }

        .info-block h4 {
            margin: 0 0 8px 0;
            font-size: 10.5px;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #888;
            border-bottom: 1px solid #ddd;
            padding-bottom: 4px;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 3px 0;
            font-size: 12.5px;
        }

        .info-row .label {
            color: #666;
        }

        .info-row .value {
            font-weight: 600;
            text-align: right;
        }

        /* ---------- Items table ---------- */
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
            padding: 9px 10px;
        }

        table.items td {
            padding: 8px 10px;
            font-size: 12.5px;
            border-bottom: 1px solid #e2e2e2;
        }

        table.items tbody tr:nth-child(even) {
            background: #fafafa;
        }

        table.items td.num {
            text-align: center;
            width: 40px;
            color: #888;
        }

        table.items td.amount,
        table.items th.amount {
            text-align: right;
            white-space: nowrap;
        }

        /* ---------- Totals ---------- */
        .totals-wrap {
            display: flex;
            justify-content: flex-end;
            margin-top: 4px;
        }

        table.totals {
            width: 260px;
            border-collapse: collapse;
        }

        table.totals td {
            padding: 7px 10px;
            font-size: 12.5px;
        }

        table.totals .label {
            color: #666;
        }

        table.totals .amount {
            text-align: right;
            white-space: nowrap;
        }

        table.totals tr.grand td {
            border-top: 2px solid #2b2b2b;
            font-weight: 700;
            font-size: 14.5px;
            padding-top: 10px;
        }

        /* ---------- Footer note ---------- */
        .generated-note {
            margin-top: 60px;
            text-align: center;
            font-size: 11px;
            color: #888;
            font-style: italic;
            border-top: 1px solid #ddd;
            padding-top: 12px;
        }

        /* ---------- Buttons (screen only) ---------- */
        #buttons {
            width: 21cm;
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

        #buttons a.btn-excel {
            display: inline-block;
            font-size: 13px;
            padding: 8px 18px;
            margin-left: 8px;
            border: 1px solid #1e7e34;
            background: #28a745;
            color: #fff;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            vertical-align: middle;
        }

        #buttons a.btn-excel:hover {
            background: #218838;
        }

        @media print {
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
    <style>
.info-row {
    padding: 8px 0;
    border-bottom: 1px dashed #e0e0e0;
}
.info-row:last-child {
    border-bottom: none;
}
.info-label {
    display: inline-block;
    min-width: 100px;
    color: #555;
}
.info-value {
    color: #333;
    margin-left: 10px;
}
</style>
    <style>
        .stamp { display:inline-block; padding:2px 10px; border-radius:3px; font-size:11px; font-weight:700; letter-spacing:.5px; text-transform:uppercase; }
        .stamp.cancelled { border:2px solid #c0392b; color:#c0392b; }
        .narration { margin:0 0 18px; font-size:12.5px; }
        .narration span { color:#666; }
        h5.sub { margin:24px 0 6px; font-size:10.5px; text-transform:uppercase; letter-spacing:.6px; color:#888; }
        table.items td.gl { color:#666; font-size:11.5px; }
        .signs { display:flex; justify-content:space-between; gap:30px; margin-top:70px; }
        .signs div { flex:1; border-top:1px solid #999; padding-top:6px; text-align:center; font-size:11px; color:#666; }
    </style>
</head>
<body>
@php
    $dec = (int) $currencyDecimals;
    $m = fn ($v) => number_format((float) $v, $dec);
    $open = round((float) $a->total - (float) $a->settled, $dec);
@endphp
    <div class="sheet">

        <div class="header">
            <div class="company">
                <h3>{{ $store->name ?? '' }}</h3>
                <address>{{ $store->address ?? '' }}</address>
                @if(!empty($store->trn))<address>TRN: {{ $store->trn }}</address>@endif
            </div>
            <div class="logo">
                @if(!empty($store->logo))<img src="{{ config('app.asset_base_url') }}/uploads/store/{{ $store->logo }}" alt="Logo">@endif
            </div>
        </div>

        <div class="band">
            <div class="voucher-title">Expense Accrual Voucher</div>
            <div class="voucher-ref">Voucher No <strong>{{ $a->voucher_no }}</strong></div>
        </div>

        <div class="info-grid">
            <div class="info-block">
                <h4>Owed to</h4>
                <div class="info-row"><span class="label">Name</span><span class="value">{{ $a->party_name ?: '–' }}</span></div>
                <div class="info-row"><span class="label">Payable account</span><span class="value">{{ $payableName }}</span></div>
                <div class="info-row"><span class="label">Reference</span><span class="value">{{ $a->reference ?: '–' }}</span></div>
            </div>
            <div class="info-block">
                <h4>Voucher Details</h4>
                <div class="info-row"><span class="label">Date</span><span class="value">{{ sys_date($a->voucher_date) }}</span></div>
                <div class="info-row"><span class="label">For month</span><span class="value">{{ $a->period_month ? \Carbon\Carbon::parse($a->period_month)->format('F Y') : '–' }}</span></div>
                <div class="info-row"><span class="label">Amount</span><span class="value">{{ $m($a->total) }}</span></div>
                <div class="info-row"><span class="label">Status</span><span class="value">
                    @if($a->status === 'Cancelled')<span class="stamp cancelled">Cancelled</span>@else{{ $a->status }}@endif
                </span></div>
            </div>
        </div>

        <div class="narration"><span>Narration:</span> <strong>{{ $a->narration }}</strong></div>

        <table class="items">
            <thead>
                <tr><th class="num">No</th><th>Expense</th><th>Account</th><th>Description</th><th class="amount">Amount</th></tr>
            </thead>
            <tbody>
                @foreach($lines as $i => $l)
                    <tr>
                        <td class="num">{{ $i + 1 }}</td>
                        <td>{{ $l->item_name ?: '–' }}</td>
                        <td class="gl">{{ $l->account_code ? $l->account_code . ' – ' : '' }}{{ $l->account_name }}</td>
                        <td>{{ $l->description }}</td>
                        <td class="amount">{{ $m($l->amount) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="totals-wrap">
            <table class="totals">
                @if($settlements->isNotEmpty() && $a->status !== 'Cancelled')
                    <tr><td class="label">Total</td><td class="amount">{{ $m($a->total) }}</td></tr>
                    <tr><td class="label">Paid</td><td class="amount">{{ $m($a->settled) }}</td></tr>
                    <tr class="grand"><td class="label">Balance</td><td class="amount">{{ $m($open) }}</td></tr>
                @else
                    <tr class="grand"><td class="label">Total</td><td class="amount">{{ $m($a->total) }}</td></tr>
                @endif
            </table>
        </div>

        @if($settlements->isNotEmpty())
            <h5 class="sub">Payments</h5>
            <table class="items">
                <thead><tr><th class="num">No</th><th>Voucher</th><th>Date</th><th>Paid from</th><th>Reference</th><th class="amount">Amount</th></tr></thead>
                <tbody>
                    @foreach($settlements as $i => $s)
                        <tr>
                            <td class="num">{{ $i + 1 }}</td><td>{{ $s->voucher_no }}</td><td>{{ sys_date($s->pay_date) }}</td>
                            <td>{{ $s->bank_name }}</td><td>{{ $s->reference }}</td><td class="amount">{{ $m($s->amount) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <div class="signs">
            <div>Prepared by{{ $userName ? ': ' . $userName : '' }}</div>
            <div>Checked by</div>
            <div>Approved by</div>
        </div>

        <div class="generated-note">
            This is a computer generated document.
        </div>
    </div>

    <div id="buttons">
        <button onclick="window.print(); return false">Print</button>
        <button onclick="if (window.opener) { window.close(); } else { window.location='{{ route('expense-accrual.show', $a->id) }}'; } return false">Close</button>
    </div>

</body>
</html>
