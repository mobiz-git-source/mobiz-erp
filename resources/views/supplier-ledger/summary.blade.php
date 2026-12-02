<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Supplier Ledger Summary</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        body {
            font-family: Verdana, sans-serif;
            font-size: 12px;
            margin: 0;
            padding: 0;
        }
        .container {
            width: 21cm;
            margin: 0 auto;
            padding: 1cm;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .logo {
            text-align: right;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th, td {
            border: 1px solid black;
            padding: 5px;
        }
        th {
            background-color: #f2f2f2;
            font-weight: bold;
        }
        .text-right {
            text-align: right;
        }
        .text-left {
            text-align: left;
        }
        .text-center {
            text-align: center;
        }
        .text-danger {
            color: #dc3545 !important;
        }
        .footer {
            margin-top: 1cm;
            display: flex;
            justify-content: space-between;
        }
        .footer div {
            width: 45%;
            border: 1px solid #000;
            padding: 35px;
        }
        
        @media print {
            #buttons {
                display: none;
            }
        }
    </style>
</head>
<body>

<div class="container" id="report-container">
    <div class="header">
        <div>
            <h2>{{ $store->invoice_company_name }}</h2>
            <p><pre style="font-size: 12px; font-family: Arial, sans-serif;">{{ $store->address }}</pre></p>
        </div>
        <div class="logo">
            <img src="{{ config('app.asset_base_url') }}/uploads/store/{{ $store->logo }}" style="width: 5cm; height: 2cm;" alt="Logo">
        </div>
    </div>
    
    <h2 style="text-align:center;">Supplier Ledger Summary</h2>
    
    <!-- Date Range Info -->
    <table style="border: none; margin-bottom: 10px; width:100%;">
        <tr>
            <td style="border: none; text-align: left; width:50%;">From Date: <strong>{{ sys_date($from_date) }}</strong></td>
            <td style="border: none; text-align: right;">To Date: <strong>{{ sys_date($to_date) }}</strong></td>
        </tr>
    </table>

    <!-- Summary Table -->
    <table id="ledger-table">
        <thead>
            <tr>
                <th class="text-left" style="width: 5%">#</th>
                <th class="text-left" style="width: 22%">Supplier Name</th>
                <th class="text-right" style="width: 12%">Opening Balance</th>
                <th class="text-right" style="width: 12%">Debit</th>
                <th class="text-right" style="width: 12%">Credit</th>
                <th class="text-right" style="width: 12%">Closing Balance</th>
                <th class="text-right" style="width: 12%">Uncleared PDC</th>
                <th class="text-right" style="width: 13%">Net Balance</th>
            </tr>
        </thead>
        <tbody>
            @php 
                $grandTotal = ['opening' => 0, 'debit' => 0, 'credit' => 0, 'closing' => 0, 'uncleared_pdc' => 0, 'net_balance' => 0]; 
            @endphp
            
            @forelse($summary_data as $index => $data)
                @php
                    $grandTotal['opening'] += $data['opening_balance'];
                    $grandTotal['debit'] += $data['period_debit'];
                    $grandTotal['credit'] += $data['period_credit'];
                    $grandTotal['closing'] += $data['closing_balance'];
                    $grandTotal['uncleared_pdc'] += $data['uncleared_pdc'] ?? 0;
                    $grandTotal['net_balance'] += $data['net_balance'] ?? $data['closing_balance'];
                @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="text-left">{{ $data['customer_name'] }}</td>
                    <td class="text-right {{ $data['opening_balance'] < 0 ? 'text-danger' : '' }}">
                        {{ number_format($data['opening_balance'],$currencyDecimals ?? 2) }}
                    </td>
                    <td class="text-right {{ $data['period_debit'] < 0 ? 'text-danger' : '' }}">
                        {{ number_format($data['period_debit'],$currencyDecimals ?? 2) }}
                    </td>
                    <td class="text-right {{ $data['period_credit'] < 0 ? 'text-danger' : '' }}">
                        {{ number_format($data['period_credit'],$currencyDecimals ?? 2) }}
                    </td>
                    <td class="text-right fw-bold {{ $data['closing_balance'] < 0 ? 'text-danger' : '' }}">
                        {{ number_format($data['closing_balance'],$currencyDecimals ?? 2) }}
                    </td>
                    <td class="text-right {{ ($data['uncleared_pdc'] ?? 0) > 0 ? 'text-warning' : '' }}">
                        {{ number_format($data['uncleared_pdc'] ?? 0,$currencyDecimals ?? 2) }}
                    </td>
                    <td class="text-right fw-bold {{ ($data['net_balance'] ?? $data['closing_balance']) < 0 ? 'text-danger' : '' }}">
                        {{ number_format($data['net_balance'] ?? $data['closing_balance'],$currencyDecimals ?? 2) }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center">No data found for the selected period</td>
                </tr>
            @endforelse
        </tbody>
        @if(!empty($summary_data))
        <tfoot>
            <tr style="background-color: #f9f9f9; font-weight: bold;">
                <td colspan="2" class="text-right">TOTAL</td>
                <td class="text-right">{{ number_format($grandTotal['opening'],$currencyDecimals ?? 2) }}</td>
                <td class="text-right">{{ number_format($grandTotal['debit'],$currencyDecimals ?? 2) }}</td>
                <td class="text-right">{{ number_format($grandTotal['credit'],$currencyDecimals ?? 2) }}</td>
                <td class="text-right">{{ number_format($grandTotal['closing'],$currencyDecimals ?? 2) }}</td>
                <td class="text-right">{{ number_format($grandTotal['uncleared_pdc'],$currencyDecimals ?? 2) }}</td>
                <td class="text-right">{{ number_format($grandTotal['net_balance'],$currencyDecimals ?? 2) }}</td>
            </tr>
        </tfoot>
        @endif
    </table>
</div>

<!-- Buttons -->
<div id="buttons" style="text-align: center; margin-top: 20px; padding: 10px;">
    <button onclick="window.print(); return false" style="padding: 8px 16px; margin: 0 5px;">Print</button>
    <button onclick="exportToExcel()" style="padding: 8px 16px; margin: 0 5px; background: #2196F3; color: white; border: none; cursor: pointer; border-radius: 4px;">
        📊 Export to Excel
    </button>
    <button onclick="window.history.back(); return false" style="padding: 8px 16px; margin: 0 5px;">Back</button>
    @if(Request::get('destination'))
        <button onclick="window.location='{{ URL::to(Request::get('destination')) }}'; return false" style="padding: 8px 16px; margin: 0 5px;">Close</button>
    @endif
</div>

<script>
    const currencyDecimals = {{ $currencyDecimals ?? 2 }};

    // Helper function to format currency with proper decimal places
    function formatCurrency(value) {
        if (isNaN(value) || value === null) return '0.' + '0'.repeat(currencyDecimals);
        return parseFloat(value).toFixed(currencyDecimals);
    }

    async function exportToExcel() {
        // Load ExcelJS for proper formatting
        if (typeof ExcelJS === 'undefined') {
            await new Promise((resolve, reject) => {
                const s = document.createElement('script');
                s.src = 'https://cdnjs.cloudflare.com/ajax/libs/exceljs/4.4.0/exceljs.min.js';
                s.onload = resolve; s.onerror = reject;
                document.head.appendChild(s);
            });
        }

        const PURPLE  = 'FF3F3A82';
        const WHITE   = 'FFFFFFFF';
        const LPURPLE = 'FFE8E8F5';
        const AMBER   = 'FFFFC000';
        const DARK    = 'FF2D3436';
        // ✅ Dynamic number format based on currency decimals
        const numFmt  = '#,##0.' + '0'.repeat(currencyDecimals);

        const wb = new ExcelJS.Workbook();
        wb.creator = '{{ $store->invoice_company_name }}';
        const ws = wb.addWorksheet('Ledger Summary', { views: [{ state: 'frozen', ySplit: 6 }] });

        ws.columns = [
            { width: 5 },
            { width: 45 },
            { width: 16 },
            { width: 14 },
            { width: 14 },
            { width: 16 },
            { width: 16 },
            { width: 16 },
        ];

        function addMergedHeader(rowNum, text, opts = {}) {
            const row = ws.getRow(rowNum);
            ws.mergeCells(rowNum, 1, rowNum, 8);
            const cell = row.getCell(1);
            cell.value = text;
            cell.font  = { bold: opts.bold || false, size: opts.size || 10, color: { argb: opts.fc || '000000' }, name: 'Calibri' };
            cell.fill  = opts.bg ? { type: 'pattern', pattern: 'solid', fgColor: { argb: opts.bg } } : undefined;
            cell.alignment = { horizontal: 'center', vertical: 'middle' };
            row.height = opts.h || 14;
        }

        // Row 1: Company
        addMergedHeader(1, '{{ $store->invoice_company_name }}', { bold: true, size: 14, fc: PURPLE, h: 22 });
        // Row 2: Report title
        addMergedHeader(2, 'Supplier Ledger Summary', { bold: true, size: 12, h: 18 });
        // Row 3: Period
        addMergedHeader(3, 'Period: {{ sys_date($from_date) }}  to  {{ sys_date($to_date) }}', { size: 10, fc: '555555', h: 14 });
        // Row 4: Generated
        addMergedHeader(4, 'Generated: ' + new Date().toLocaleDateString('en-GB'), { size: 9, fc: '888888', h: 12 });

        // Row 5: blank
        ws.addRow([]);

        // Row 6: Column headers
        const hdr = ws.addRow(['#', 'Supplier Name', 'Opening Balance', 'Debit', 'Credit', 'Closing Balance', 'Uncleared PDC', 'Net Balance']);
        hdr.eachCell({ includeEmpty: true }, (cell, c) => {
            cell.fill      = { type: 'pattern', pattern: 'solid', fgColor: { argb: PURPLE } };
            cell.font      = { bold: true, color: { argb: WHITE }, size: 10, name: 'Calibri' };
            cell.alignment = { horizontal: c <= 2 ? 'left' : 'center', vertical: 'middle' };
            cell.border    = { top:{style:'thin'}, bottom:{style:'thin'}, left:{style:'thin'}, right:{style:'thin'} };
        });
        hdr.height = 18;

        // ✅ Helper function to get formatted number with correct decimals
        function getFormattedNumber(value) {
            const num = parseFloat(value) || 0;
            return parseFloat(num.toFixed(currencyDecimals));
        }

        // Data rows
        const dataRows = [
            @foreach($summary_data as $idx => $data)
            [
                {{ $idx + 1 }},
                {!! json_encode($data['customer_name'] ?? '') !!},
                getFormattedNumber('{{ number_format($data["opening_balance"], $currencyDecimals, ".", "") }}'),
                getFormattedNumber('{{ number_format($data["period_debit"], $currencyDecimals, ".", "") }}'),
                getFormattedNumber('{{ number_format($data["period_credit"], $currencyDecimals, ".", "") }}'),
                getFormattedNumber('{{ number_format($data["closing_balance"], $currencyDecimals, ".", "") }}'),
                getFormattedNumber('{{ number_format($data["uncleared_pdc"] ?? 0, $currencyDecimals, ".", "") }}'),
                getFormattedNumber('{{ number_format($data["net_balance"] ?? $data["closing_balance"], $currencyDecimals, ".", "") }}')
            ],
            @endforeach
        ];

        dataRows.forEach((rowData, i) => {
            const row = ws.addRow(rowData);
            const isAlt = i % 2 === 1;
            row.eachCell({ includeEmpty: true }, (cell, c) => {
                if (isAlt) cell.fill = { type:'pattern', pattern:'solid', fgColor:{ argb: LPURPLE } };
                cell.font = { size: 10, name: 'Calibri' };
                cell.alignment = { horizontal: c <= 2 ? 'left' : 'right', vertical: 'middle' };
                if (c >= 3) cell.numFmt = numFmt;
                cell.border = { top:{style:'thin',color:{argb:'FFD0D0D0'}}, bottom:{style:'thin',color:{argb:'FFD0D0D0'}}, left:{style:'thin',color:{argb:'FFD0D0D0'}}, right:{style:'thin',color:{argb:'FFD0D0D0'}} };
                // Highlight uncleared PDC column
                if (c === 7 && cell.value > 0) cell.font = { ...cell.font, color: { argb: 'FF856404' }, bold: true };
                // Highlight negative net balance
                if (c === 8 && cell.value < 0) cell.font = { ...cell.font, color: { argb: 'FFDC3545' }, bold: true };
            });
            row.height = 15;
        });

        // Total row
        const totRow = ws.addRow([
            '',
            'GRAND TOTAL',
            getFormattedNumber('{{ number_format($grandTotal["opening"], $currencyDecimals, ".", "") }}'),
            getFormattedNumber('{{ number_format($grandTotal["debit"], $currencyDecimals, ".", "") }}'),
            getFormattedNumber('{{ number_format($grandTotal["credit"], $currencyDecimals, ".", "") }}'),
            getFormattedNumber('{{ number_format($grandTotal["closing"], $currencyDecimals, ".", "") }}'),
            getFormattedNumber('{{ number_format($grandTotal["uncleared_pdc"] ?? 0, $currencyDecimals, ".", "") }}'),
            getFormattedNumber('{{ number_format($grandTotal["net_balance"] ?? $grandTotal["closing"], $currencyDecimals, ".", "") }}')
        ]);
        totRow.eachCell({ includeEmpty: true }, (cell, c) => {
            cell.fill      = { type:'pattern', pattern:'solid', fgColor:{ argb: DARK } };
            cell.font      = { bold: true, color:{ argb: WHITE }, size: 10, name: 'Calibri' };
            cell.alignment = { horizontal: c <= 2 ? 'left' : 'right', vertical: 'middle' };
            if (c >= 3) cell.numFmt = numFmt;
            cell.border    = { top:{style:'medium'}, bottom:{style:'medium'}, left:{style:'thin'}, right:{style:'thin'} };
        });
        totRow.height = 18;

        const buffer = await wb.xlsx.writeBuffer();
        const blob   = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
        const url    = URL.createObjectURL(blob);
        const a      = document.createElement('a');
        a.href       = url;
        a.download   = 'Supplier_Ledger_Summary_{{ sys_date($from_date) }}_{{ sys_date($to_date) }}.xlsx';
        a.click();
        URL.revokeObjectURL(url);
    }
</script>

<style>
    @media print {
        #buttons {
            display: none !important;
        }
    }
    
    button:hover {
        opacity: 0.8;
        transform: translateY(-1px);
        transition: all 0.2s;
    }
    
    button:active {
        transform: translateY(1px);
    }
    
    .fw-bold {
        font-weight: bold;
    }
</style>
</body>
</html>