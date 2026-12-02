<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Van Stock Request - {{ $vansale->invoice_no }}</title>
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
            <div class="voucher-title">Van Stock Request</div>
            <div class="voucher-ref">
                Request No <strong>{{ $vansale->invoice_no }}</strong>
            </div>
        </div>

        <div class="info-grid">
            <div class="info-block">
                <h4>Request Details</h4>
                <div class="info-row">
                    <span class="label">Date</span>
                    <span class="value">{{ sys_date($vansale->in_date) }}</span>
                </div>
                <div class="info-row">
                    <span class="label">Status</span>
                    <span class="value">{{ $statusLabel }}</span>
                </div>
            </div>
            <div class="info-block">
                <h4>Van</h4>
                <div class="info-row">
                    <span class="label">Name</span>
                    <span class="value">
                        @foreach($vansale->van as $van_detail)
                            {{ $van_detail->name }}
                        @endforeach
                    </span>
                </div>
            </div>
            <div class="info-block">
                <h4>Requested By</h4>
                <div class="info-row">
                    <span class="label">User</span>
                    <span class="value">
                        @foreach($vansale->user as $user)
                            {{ $user->name }}
                        @endforeach
                    </span>
                </div>
            </div>
        </div>

        <table class="items">
            <thead>
                <tr>
                    <th class="num">No</th>
                    <th>Product</th>
                    <th>Unit</th>
                    <th class="amount">Qty</th>
                    <th class="amount">Approved Qty</th>
                </tr>
            </thead>
            <tbody>
                @forelse($vansale->detail as $key => $item)
                <tr>
                    <td class="num">{{ 1 + $key }}</td>
                    <td>{{ $item->product_name }}</td>
                    <td>{{ $item->unitMaster->name ?? '' }}</td>
                    <td class="amount">{{ $item->quantity }}</td>
                    <td class="amount">{{ $item->approved_quantity }}</td>
                </tr>
                @empty
                <tr><td colspan="5">No items found for this request.</td></tr>
                @endforelse
            </tbody>
        </table>

        <div class="generated-note">
            Generated by {{ $generatedBy }} on {{ $generatedAt->format('Y-m-d H:i') }}<br>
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
