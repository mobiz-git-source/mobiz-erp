<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>{{ $report_view->invoice_no ?? 'Receipt Voucher' }}</title>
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
            margin-bottom: 18px;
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

        /* ---------- Summary panel (invoice / rebate / round off) ---------- */
        .summary-panel {
            background: #fafafa;
            border: 1px solid #e2e2e2;
            border-radius: 3px;
            padding: 12px 16px;
            margin-bottom: 22px;
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
        }

        .summary-item {
            text-align: center;
            flex: 1;
        }

        .summary-item .label {
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #888;
            margin-bottom: 4px;
        }

        .summary-item .value {
            font-size: 13.5px;
            font-weight: 700;
            color: #222;
        }

        .summary-item.grand .value {
            color: #2b2b2b;
            font-size: 15px;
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

        table.items td.subtotal-label {
            text-align: right;
            font-weight: 700;
        }

        table.items tr.customer-group-row td {
            background: #eef0f5 !important;
            font-weight: 700;
            font-size: 11.5px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #444;
            border-top: 1px solid #d5d8e0;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        table.items tr.customer-subtotal-row td {
            background: #fbfbfc !important;
            border-top: 1px dashed #ccc;
            border-bottom: 2px solid #ccc;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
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

            .summary-panel {
                background: #fafafa !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>

    @php
        $roundOff = $chequeCollectionMaster->round_off ?? 0;
        $invoiceTotal = $chequeCollectionMaster->amount ?? 0;
        $rebateAmount = $rebate->amount ?? 0;
        $grandTotal = ($chequeCollectionMaster->allocated_amount ?? 0) + $roundOff;
    @endphp

    <div class="sheet">

        <div class="header">
            <div class="company">
                <h3>{{ $store->name }}</h3>
                <address>{{ $store->address }}</address>
            </div>
            <div class="logo">
                <img src="{{ config('app.asset_base_url') }}/uploads/store/{{ $store->logo }}" alt="Logo">
            </div>
        </div>

        <div class="band">
            <div class="voucher-title">
                {{ $report_view->collection_type == 'Cash' ? 'Cash Receipt' : 'Bank Receipt' }}
            </div>
            <div class="voucher-ref">
                Reference No <strong>{{ $report_view->invoice_no }}</strong>
            </div>
        </div>

        <div class="info-grid">
            <div class="info-block">
                <h4>Customer</h4>
                <div class="info-row">
                    <span class="label">Name</span>
                    <span class="value">
                        @foreach($report_view->customergroup as $cust)
                            {{ $cust->name }}
                        @endforeach
                    </span>
                </div>
            </div>
            <div class="info-block">
                <h4>Receipt Details</h4>
                <div class="info-row">
                    <span class="label">Date</span>
                    <span class="value">{{ sys_date($report_view->in_date) }}</span>
                </div>
                <div class="info-row">
                    <span class="label">Collection Type</span>
                    <span class="value">{{ $report_view->collection_type }}</span>
                </div>
                <div class="info-row">
                    <span class="label">Amount</span>
                    <span class="value">{{ number_format($grandTotal, $currencyDecimals) }}</span>
                </div>
                {{-- (2026-11-28 v2) cheque / transfer details for the customer: cheque no, date and the customer's bank.
                     Our own bank (where it is deposited) is internal and is not printed. --}}
                @if(empty($isSupplierRefund) && in_array($report_view->collection_type, ['Cheque', 'Transfer', 'PDC'], true))
                    @if($report_view->collection_type === 'Transfer')
                        @if($report_view->transfer_id ?? null)<div class="info-row"><span class="label">Transfer Ref</span><span class="value">{{ $report_view->transfer_id }}</span></div>@endif
                        @if($report_view->bank_reference ?? null)<div class="info-row"><span class="label">Bank Ref</span><span class="value">{{ $report_view->bank_reference }}</span></div>@endif
                    @else
                        <div class="info-row"><span class="label">Cheque No</span><span class="value">{{ $report_view->cheque_no }}</span></div>
                        <div class="info-row"><span class="label">Cheque Date</span><span class="value">{{ $report_view->cheque_date ? sys_date($report_view->cheque_date) : '' }}</span></div>
                        @if($report_view->bank_reference ?? null)<div class="info-row"><span class="label">Bank</span><span class="value">{{ $report_view->bank_reference }}</span></div>@endif
                    @endif
                @endif
            </div>
        </div>

        <div class="summary-panel">
            <div class="summary-item">
                <div class="label">Invoice Total</div>
                <div class="value">{{ number_format($invoiceTotal, $currencyDecimals) }}</div>
            </div>
            <div class="summary-item">
                <div class="label">Rebate</div>
                <div class="value">{{ number_format($rebateAmount, $currencyDecimals) }}</div>
            </div>
            <div class="summary-item">
                <div class="label">Round Off</div>
                <div class="value">{{ number_format($roundOff, $currencyDecimals) }}</div>
            </div>
            <div class="summary-item grand">
                <div class="label">Total</div>
                <div class="value">
                    {{ number_format($grandTotal, $currencyDecimals) }}
                </div>
            </div>
        </div>

        @if(!empty($report_view->narration))
            <div class="row mt-2">
                <div class="col-md-12">
                        <span class=" font-weight-bold">Narration:</span>
                        <span class=""><strong>{{ $report_view->narration }}</strong></span>
                </div>
            </div>
            <br>
        @endif

        @if($report_view)
            <table class="items">
                <thead>
                    <tr>
                        <th class="num">No</th>
                        <th>Reference Date</th>
                        <th>Reference No</th>
                        <th class="amount">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @php $rowNum = 0; @endphp
                    @foreach($groupedDetail as $group)
                        <tr class="customer-group-row">
                            <td colspan="4">{{ $group['customer_name'] }}</td>
                        </tr>
                        @foreach($group['rows'] as $line)
                            @php $rowNum++; @endphp
                            <tr>
                                <td class="num">{{ $rowNum }}</td>
                                <td>{{ $line->invoice_date ? sys_date($line->invoice_date) : '' }}</td>
                                <td>{{ $line->invoive_no }}</td>
                                <td class="amount">{{ number_format($line->amount, $currencyDecimals) }}</td>
                            </tr>
                        @endforeach
                        <tr class="customer-subtotal-row">
                            <td colspan="3" class="subtotal-label">Subtotal</td>
                            <td class="amount">{{ number_format($group['subtotal'], $currencyDecimals) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="totals-wrap">
                <table class="totals">
                    <tr class="grand">
                        <td class="label">Total</td>
                        <td class="amount">{{ number_format($grandTotal, $currencyDecimals) }}</td>
                    </tr>
                    @if(($advanceKept['kept'] ?? 0) > 0)
                        {{-- (2026-12-12) the excess of the group receipt, kept as advance of these customers --}}
                        @foreach($advanceKept['lines'] as $ak)
                            <tr>
                                <td class="label">Kept as advance: {{ $ak['name'] }}</td>
                                <td class="amount">{{ number_format($ak['kept'], $currencyDecimals) }}</td>
                            </tr>
                        @endforeach
                        <tr class="grand">
                            <td class="label">Receipt amount</td>
                            <td class="amount">{{ number_format($grandTotal + $advanceKept['kept'], $currencyDecimals) }}</td>
                        </tr>
                    @endif
                </table>
            </div>
        @endif

        <div class="generated-note">
            This is a computer generated document and does not require a signature.
        </div>

    </div>

    <div id="buttons">
        <button onclick="window.print(); return false">Print</button>
        <a class="btn-excel" href="{{ url('payment-collection/group/'.$report_view->id.'/export') }}" target="_blank">Export to Excel</a>
        @if(Request::get('destination'))
            <button onclick="window.location='{{ URL::to(Request::get('destination')) }}'; return false">Close</button>
        @else
            <button onclick="window.close(); return false">Close</button>
        @endif
    </div>

</body>
</html>
