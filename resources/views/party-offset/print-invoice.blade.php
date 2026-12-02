<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Party Offset Voucher</title>
    <style>
        @media print {
            @page { size: A4; margin: 1cm; }
            #buttons { display: none; }
            body { font-size: 10pt; background: #fff !important; padding: 0 !important; }
            table.items, table.items th, table.items td { border: 1px solid #000 !important; }
            table.items th, table.items td { background: none !important; color: #000 !important; }
            .meta-table, .meta-table td { border: none !important; }
            .container {
                width: 100% !important;
                min-height: auto !important;
                box-shadow: none !important;
                margin: 0 !important;
                border-radius: 0 !important;
                padding: 0 !important;
            }
        }

        body {
            font-family: Verdana, sans-serif;
            font-size: 12px;
            margin: 0;
            padding: 24px 0;
            color: #222;
            background: #e9ecef;
            min-height: 100vh;
        }

        .container {
            width: 21cm;
            min-height: 29.7cm;
            margin: 0 auto;
            padding: 1cm;
            background: #fff;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.15);
            border-radius: 6px;
            box-sizing: border-box;
        }

        .header { display: flex; justify-content: space-between; border-bottom: 2px solid #333; padding-bottom: 10px; margin-bottom: 15px; }
        .logo img { max-width: 5cm; max-height: 2cm; }
        .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        .meta-table td { padding: 4px 8px; border: none; }
        table.items { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        table.items th, table.items td { border: 1px solid #ccc; padding: 6px 8px; }
        table.items th { background: #3f3a82; color: #fff; text-align: left; }
        .text-right { text-align: right; }
        .paid-amount-box { background: #f4f4f4; border: 1px solid #ddd; padding: 10px; margin-bottom: 15px; }
        .side-heading { background: #3f3a82; color: #fff; padding: 6px 10px; font-weight: bold; margin-top: 10px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div>
                <h3>{{ $store->name ?? 'STORE NAME' }}</h3>
                <pre style="font-size: 12px; font-family: inherit; margin:0;">{{ $store->address ?? '' }}</pre>
            </div>
            <div class="logo">
                <img src="{{ config('app.asset_base_url', '') }}/uploads/store/{{ $store->logo ?? 'default-logo.png' }}" alt="Logo" onerror="this.style.display='none'">
            </div>
        </div>

        <h3 style="text-align:center">Party Offset Voucher</h3>

        <table class="meta-table">
            <tr>
                <td><strong>Voucher No:</strong> {{ $offset->voucher_no }}</td>
                <td><strong>Date:</strong> {{ sys_date($offset->in_date) }}</td>
            </tr>
            <tr>
                <td><strong>Supplier:</strong> {{ $offset->supplierCustomer->supplier->name ?? '-' }}</td>
                <td><strong>Customer:</strong> {{ $offset->supplierCustomer->customer->name ?? '-' }}</td>
            </tr>
            <tr>
                <td colspan="2"><strong>Narration:</strong> {{ $offset->narration }}</td>
            </tr>
        </table>

        <div class="paid-amount-box">
            <strong>Offset amount: {{ number_format($offset->amount, $currencyDecimals) }}</strong>
        </div>

        <div class="side-heading">Payable side — settled against supplier invoices</div>
        <table class="items">
            <thead>
                <tr><th>Invoice No</th><th>Invoice Date</th><th class="text-right">Amount</th></tr>
            </thead>
            <tbody>
                @forelse($apLines as $line)
                    <tr>
                        <td>{{ $line->invoice_no }}</td>
                        <td>{{ sys_date($line->invoice_date) }}</td>
                        <td class="text-right">{{ number_format($line->amount, $currencyDecimals) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-center">No lines</td></tr>
                @endforelse
            </tbody>
        </table>

        <div class="side-heading">Receivable side — settled against customer invoices</div>
        <table class="items">
            <thead>
                <tr><th>Invoice No</th><th>Invoice Date</th><th class="text-right">Amount</th></tr>
            </thead>
            <tbody>
                @forelse($arLines as $line)
                    <tr>
                        <td>{{ $line->invoice_no }}</td>
                        <td>{{ sys_date($line->invoice_date) }}</td>
                        <td class="text-right">{{ number_format($line->amount, $currencyDecimals) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-center">No lines</td></tr>
                @endforelse
            </tbody>
        </table>

        <p style="margin-top:20px; font-size:11px; color:#666">
            GL: Dr {{ $offset->supplierCustomer->supplier->name ?? 'Supplier' }} Payable /
            Cr {{ $offset->supplierCustomer->customer->name ?? 'Customer' }} Receivable —
            {{ number_format($offset->amount, $currencyDecimals) }}
        </p>
    </div>

<div style="padding-left:18px" id="buttons">
    <button onclick="window.print()">Print</button>
</div>
</body>
</html>
