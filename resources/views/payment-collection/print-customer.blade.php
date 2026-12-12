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
</head>
<body>

    @php
        $roundOff = $chequeCollectionMaster->round_off ?? 0;
        $invoiceTotal = $chequeCollectionMaster->allocated_amount ?? $report_view->amount;
        $grandTotal = $roundOff != 0 ? ($invoiceTotal + $roundOff) : $report_view->amount;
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
                {{ $report_view->collection_type == 'Cash' ? 'Cash Receipt' : 'Bank Receipt' }}@if(!empty($isSupplierRefund)) &ndash; Supplier Refund @endif
            </div>
            <div class="voucher-ref">
                Reference No <strong>{{ $report_view->invoice_no }}</strong>
            </div>
        </div>

        <div class="info-grid">
            <div class="info-block">
                <h4>{{ !empty($isSupplierRefund) ? 'Supplier' : 'Customer' }}</h4>
                <div class="info-row">
                    <span class="label">Name</span>
                    <span class="value">
                        @foreach($report_view->customer as $cust)
                            {{ $cust->name }}
                        @endforeach
                    </span>
                </div>
                <div class="info-row">
                    <span class="label">TRN</span>
                    <span class="value">
                        @foreach($report_view->customer as $cust)
                            {{ $cust->trn }}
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
                @if(!empty($isSupplierRefund))
                    @if($report_view->collection_type == 'Cheque')
                        <div class="info-row"><span class="label">Bank</span><span class="value">{{ $report_view->bank }}</span></div>
                        <div class="info-row"><span class="label">Cheque No</span><span class="value">{{ $report_view->cheque_no }}</span></div>
                        <div class="info-row"><span class="label">Cheque Date</span><span class="value">{{ $report_view->cheque_date ? sys_date($report_view->cheque_date) : '' }}</span></div>
                    @elseif($report_view->collection_type == 'Transfer')
                        <div class="info-row"><span class="label">Bank</span><span class="value">{{ $report_view->bank }}</span></div>
                        <div class="info-row"><span class="label">Transfer Ref</span><span class="value">{{ $report_view->transfer_id }}</span></div>
                    @endif
                    @if((int) $report_view->status === 0)
                        <div class="info-row"><span class="label">Status</span><span class="value" style="color:#c0392b;">Cancelled {{ $report_view->reversal_invoice_no }}</span></div>
                    @endif
                @endif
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
                        @if(!empty($isSupplierRefund))<th>Type</th>@endif
                        <th class="amount">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($detail as $key => $van)
                        <tr>
                            <td class="num">{{ 1 + $key }}</td>
                            <td>{{ $van->invoice_date ? sys_date($van->invoice_date) : '' }}</td>
                            <td>{{ $van->invoive_no }}</td>
                            @if(!empty($isSupplierRefund))<td>{{ ['Payment' => 'Advance / Payment', 'CreditNote' => 'Credit Note', 'purchase_return' => 'Purchase Return', 'Balance' => 'Opening Balance'][$van->invoice_type] ?? $van->invoice_type }}</td>@endif
                            <td class="amount">{{ number_format($van->amount, $currencyDecimals) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="totals-wrap">
                <table class="totals">
                    @if($roundOff != 0)
                        <tr>
                            <td class="label">Invoice Total</td>
                            <td class="amount">{{ number_format($invoiceTotal, $currencyDecimals) }}</td>
                        </tr>
                        <tr>
                            <td class="label">Round Off</td>
                            <td class="amount">{{ number_format($roundOff, $currencyDecimals) }}</td>
                        </tr>
                        <tr class="grand">
                            <td class="label">Total</td>
                            <td class="amount">{{ number_format($grandTotal, $currencyDecimals) }}</td>
                        </tr>
                    @else
                        <tr class="grand">
                            <td class="label">Total</td>
                            <td class="amount">{{ number_format($grandTotal, $currencyDecimals) }}</td>
                        </tr>
                    @endif
                    @if(($advanceKept['kept'] ?? 0) > 0)
                        {{-- (2026-12-12) what was paid over the invoices, kept on the customer's account --}}
                        <tr>
                            <td class="label">Invoices settled</td>
                            <td class="amount">{{ number_format((float) $report_view->amount - (float) $roundOff - $advanceKept['kept'], $currencyDecimals) }}</td>
                        </tr>
                        <tr>
                            <td class="label">Kept as advance (excess)</td>
                            <td class="amount">{{ number_format($advanceKept['kept'], $currencyDecimals) }}</td>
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
        @if(empty($isSupplierRefund))
        <a class="btn-excel" href="{{ url('payment-collection/group/'.$report_view->id.'/export') }}" target="_blank">Export to Excel</a>
        @endif
        @if(Request::get('destination'))
            <button onclick="window.location='{{ URL::to(Request::get('destination')) }}'; return false">Close</button>
        @else
            <button onclick="window.close(); return false">Close</button>
        @endif
    </div>

</body>
</html>
