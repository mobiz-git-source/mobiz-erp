<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Supplier Ledger - {{ $customer->name }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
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

<div class="container">
    <div class="header">
        <div>
            <h2>{{ $store->invoice_company_name }}</h2>
            <p><pre style="font-size: 12px; font-family: Arial, sans-serif;">{{ $store->address }}</pre></p>
        </div>
        <div class="logo">
            <img src="{{ config('app.asset_base_url') }}/uploads/store/{{ $store->logo }}" style="width: 5cm; height: 2cm;" alt="Logo">
        </div>
    </div>
    
    <h2 style="text-align:center;">Supplier Ledger</h2>
    
    <!-- Customer Info -->
    <table style="border: none; margin-bottom: 10px;">
        <tr>
            <td style="border: none; text-align: left; width: 50%;">Supplier Name: <strong>{{ $customer->name }}</strong></td>
            <td style="border: none; text-align: right;">From Date: <strong>{{ sys_date($from_date) }}</strong></td>
        </tr>
        <tr>
            <td style="border: none; text-align: left;">Address: <strong>{{ $customer->address }}</strong></td>
            <td style="border: none; text-align: right;">To Date: <strong>{{ sys_date($to_date) }}</strong></td>
        </tr>
        <!-- <tr>
            <td style="border: none; text-align: left;">Phone: <strong>{{ $customer->phone }}</strong></td>
            <td style="border: none; text-align: left;">GST: <strong>{{ $customer->gst_no ?? 'N/A' }}</strong></td>
        </tr> -->
    </table>

    <!-- Transaction Table -->
    <table>
        <thead>
            <tr>
                <th class="text-left" style="width: 10%; white-space:nowrap;">Date</th>
                <th class="text-left" style="width: 15%">Reference</th>
                <th class="text-left" style="width: 33%">Narration</th>
                <th class="text-right" style="width: 12%">Debit (Dr)</th>
                <th class="text-right" style="width: 12%">Credit (Cr)</th>
                <th class="text-right" style="width: 12%">Balance</th>
                <th class="text-right" style="width: 12%">Uncleared PDC</th>
                <th class="text-right" style="width: 12%">Net Balance</th>
            </tr>
        </thead>
        <tbody>
            <!-- Opening Balance Row -->
            <tr style="background-color: #f9f9f9;">
                <td colspan="5" class="text-right"><strong>Opening Balance</strong></td>
                <td class="text-right"><strong>{{ number_format($opening,$currencyDecimals ?? 2) }}</strong></td>
            </tr>
            
            @php $runningBalance = $opening; $runningPdc = 0; @endphp
            
            @forelse($report_data as $row)
                @php
                    // Running balance uses amount-paid per row to stay consistent with closing
                    $rowBalance = $row['debit'] > 0 ? $row['debit'] : -$row['credit'];
                    $runningBalance += $rowBalance;
                @endphp
                <tr>
                    <td class="text-left" style="white-space:nowrap;">{{ sys_date($row['date']) }}</td>
                    <td class="text-left">{{ $row['reference'] }}</td>
                    <td class="text-left">
                        @if(!empty($row['other_reference']))
                            {{ $row['other_reference'] }} | 
                        @endif
                        {{ $row['narration'] }}
                    </td>
                    <td class="text-right">{{ number_format($row['debit'],$currencyDecimals ?? 2) }}</td>
                    <td class="text-right">{{ number_format($row['credit'],$currencyDecimals ?? 2) }}</td>
                    <td class="text-right">{{ number_format($runningBalance,$currencyDecimals ?? 2) }}</td>
                    @if(!empty($row['is_uncleared_pdc']) && $row['is_uncleared_pdc'])
                        @php $runningPdc += $row['pdc_amount']; @endphp
                        <td class="text-right" style="color:#856404;"><strong>{{ number_format($row['pdc_amount'],$currencyDecimals ?? 2) }}</strong></td>
                    @else
                        <td></td>
                    @endif
                    <td class="text-right">{{ number_format($runningBalance - $runningPdc,$currencyDecimals ?? 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center">No transactions found for this period</td>
                </tr>
            @endforelse
            
            <!-- Closing Balance Row -->
            <tr style="background-color: #f9f9f9; font-weight: bold;">
                <td colspan="3" class="text-right"><strong>Closing Balance</strong></td>
                <td class="text-right"><strong>{{ number_format($total_debit,$currencyDecimals ?? 2) }}</strong></td>
                <td class="text-right"><strong>{{ number_format($total_credit,$currencyDecimals ?? 2) }}</strong></td>
                <td class="text-right"><strong>{{ number_format($closing,$currencyDecimals ?? 2) }}</strong></td>
                <td class="text-right" style="color:#856404;"><strong>{{ isset($uncleared_pdc) && $uncleared_pdc > 0 ? number_format($uncleared_pdc, $currencyDecimals ?? 2) : '' }}</strong></td>
                <td class="text-right"><strong>{{ isset($net_balance) ? number_format($net_balance, $currencyDecimals ?? 2) : number_format($closing,$currencyDecimals ?? 2) }}</strong></td>
            </tr>
        </tbody>
    </table>
    
    <table style="margin-top: 20px; border: none;">
        <tr>
            <td style="border: none;">Total Debit: <strong>{{ number_format($total_debit,$currencyDecimals ?? 2) }}</strong></td>
            <td style="border: none;">Total Credit: <strong>{{ number_format($total_credit,$currencyDecimals ?? 2) }}</strong></td>
            <td style="border: none;">Closing Balance: <strong>{{ number_format($closing,$currencyDecimals ?? 2) }}</strong></td>
            @if(isset($uncleared_pdc) && $uncleared_pdc > 0)
            <td style="border: none; color: #856404;">Uncleared PDC: <strong>{{ number_format($uncleared_pdc,$currencyDecimals ?? 2) }}</strong></td>
            <td style="border: none;">Net Balance: <strong>{{ number_format($net_balance ?? $closing,$currencyDecimals ?? 2) }}</strong></td>
            @endif
        </tr>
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

<script src="https://cdnjs.cloudflare.com/ajax/libs/exceljs/4.4.0/exceljs.min.js"></script>

<script>
    const currencyDecimals = {{ $currencyDecimals ?? 2 }};

    // Helper function to format currency with proper decimal places
    function formatCurrency(value) {
        if (isNaN(value) || value === null) return '0.' + '0'.repeat(currencyDecimals);
        return parseFloat(value).toFixed(currencyDecimals);
    }

    // ✅ Dynamic number format based on currency decimals
    const numFmt = '#,##0.' + '0'.repeat(currencyDecimals);

    async function exportToExcel() {
        const workbook = new ExcelJS.Workbook();
        const worksheet = workbook.addWorksheet('Supplier Ledger');

        // =========================================
        // Column Widths
        // =========================================
        worksheet.columns = [
            { key: 'date', width: 15 },
            { key: 'reference', width: 20 },
            { key: 'narration', width: 40 },
            { key: 'debit', width: 15 },
            { key: 'credit', width: 15 },
            { key: 'balance', width: 15 },
            { key: 'uncleared_pdc', width: 16 },
            { key: 'net_balance', width: 16 },
        ];

        // =========================================
        // Report Title
        // =========================================
        worksheet.mergeCells('A4:F4');
        worksheet.getCell('A4').value = 'SUPPLIER LEDGER REPORT';
        worksheet.getCell('A4').font = {
            bold: true,
            size: 14
        };
        worksheet.getCell('A4').alignment = {
            horizontal: 'center'
        };

        worksheet.mergeCells('A5:F5');
        worksheet.getCell('A5').value =
            'Period: {{ sys_date($from_date) }} to {{ sys_date($to_date) }}';

        worksheet.getCell('A5').alignment = {
            horizontal: 'center'
        };

        // =========================================
        // Supplier Details
        // =========================================
        worksheet.getCell('A7').value = 'Supplier Name';
        worksheet.getCell('B7').value = '{{ $customer->name }}';

        worksheet.getCell('A8').value = 'Address';
        worksheet.getCell('B8').value = '{{ $customer->address }}';

        // =========================================
        // Table Header
        // =========================================
        const headerRow = 11;

        worksheet.getRow(headerRow).values = [
            'Date',
            'Reference',
            'Narration',
            'Debit (Dr)',
            'Credit (Cr)',
            'Balance',
            'Uncleared PDC',
            'Net Balance'
        ];

        worksheet.getRow(headerRow).font = {
            bold: true,
            color: { argb: 'FFFFFF' }
        };

        worksheet.getRow(headerRow).fill = {
            type: 'pattern',
            pattern: 'solid',
            fgColor: { argb: '4472C4' }
        };

        worksheet.getRow(headerRow).alignment = {
            horizontal: 'center',
            vertical: 'middle'
        };

        // =========================================
        // Borders for Header
        // =========================================
        worksheet.getRow(headerRow).eachCell((cell) => {
            cell.border = {
                top: { style: 'thin' },
                left: { style: 'thin' },
                bottom: { style: 'thin' },
                right: { style: 'thin' }
            };
        });

        // =========================================
        // Opening Balance
        // =========================================
        let currentRow = headerRow + 1;

        worksheet.mergeCells(`A${currentRow}:E${currentRow}`);

        worksheet.getCell(`A${currentRow}`).value = 'Opening Balance';
        worksheet.getCell(`A${currentRow}`).font = {
            bold: true
        };

        worksheet.getCell(`A${currentRow}`).alignment = {
            horizontal: 'right'
        };

        // ✅ Use dynamic number format
        worksheet.getCell(`F${currentRow}`).value = parseFloat('{{ $opening }}');
        worksheet.getCell(`F${currentRow}`).numFmt = numFmt;

        // =========================================
        // Transactions
        // =========================================
        let runningBalance = parseFloat('{{ $opening }}');
        let runningExcelPdc = 0;

        @foreach($report_data as $row)
            currentRow++;

            runningBalance +=
                parseFloat('{{ $row["debit"] }}') -
                parseFloat('{{ $row["credit"] }}');

            worksheet.getCell(`A${currentRow}`).value = '{{ sys_date($row["date"]) }}';
            worksheet.getCell(`B${currentRow}`).value = '{{ $row["reference"] }}';
            worksheet.getCell(`C${currentRow}`).value = `{{ !empty($row['other_reference']) ? $row['other_reference'].' | ' : '' }}{{ $row['narration'] }}`;

            worksheet.getCell(`D${currentRow}`).value = parseFloat('{{ $row["debit"] }}');
            worksheet.getCell(`E${currentRow}`).value = parseFloat('{{ $row["credit"] }}');
            worksheet.getCell(`F${currentRow}`).value = runningBalance;

            var rowPdc = parseFloat('{{ !empty($row["is_uncleared_pdc"]) && $row["is_uncleared_pdc"] ? number_format($row["pdc_amount"] ?? 0, $currencyDecimals, ".", "") : "0" }}') || 0;
            if (rowPdc > 0) {
                runningExcelPdc += rowPdc;
                worksheet.getCell(`G${currentRow}`).value = rowPdc;
                // ✅ Use dynamic number format
                worksheet.getCell(`G${currentRow}`).numFmt = numFmt;
                worksheet.getCell(`G${currentRow}`).alignment = { horizontal: 'right' };
            }
            worksheet.getCell(`H${currentRow}`).value = runningBalance - runningExcelPdc;

            // ✅ Use dynamic number format for all number columns
            ['D','E','F','H'].forEach(col => {
                worksheet.getCell(`${col}${currentRow}`).numFmt = numFmt;
                worksheet.getCell(`${col}${currentRow}`).alignment = { horizontal: 'right' };
            });
            if (typeof worksheet.getCell(`G${currentRow}`).value === 'number') {
                worksheet.getCell(`G${currentRow}`).numFmt = numFmt;
                worksheet.getCell(`G${currentRow}`).alignment = { horizontal: 'right' };
            }
        @endforeach

        // =========================================
        // Closing Balance Row
        // =========================================
        currentRow++;

        worksheet.getCell(`A${currentRow}`).value = 'Closing Balance';
        worksheet.getCell(`A${currentRow}`).font = {
            bold: true
        };

        // ✅ Use dynamic number format
        worksheet.getCell(`D${currentRow}`).value = parseFloat('{{ $total_debit }}');
        worksheet.getCell(`E${currentRow}`).value = parseFloat('{{ $total_credit }}');
        worksheet.getCell(`F${currentRow}`).value = parseFloat('{{ $closing }}');
        worksheet.getCell(`G${currentRow}`).value = parseFloat('{{ number_format($uncleared_pdc ?? 0, $currencyDecimals, ".", "") }}') || 0;
        worksheet.getCell(`H${currentRow}`).value = parseFloat('{{ number_format($net_balance ?? $closing, $currencyDecimals, ".", "") }}');

        ['D','E','F','G','H'].forEach(col => {
            worksheet.getCell(`${col}${currentRow}`).numFmt = numFmt;
            worksheet.getCell(`${col}${currentRow}`).font = { bold: true };
            worksheet.getCell(`${col}${currentRow}`).alignment = { horizontal: 'right' };
        });

        worksheet.getRow(currentRow).fill = {
            type: 'pattern',
            pattern: 'solid',
            fgColor: { argb: 'D9EAF7' }
        };

        // =========================================
        // Apply Borders
        // =========================================
        for (let i = headerRow; i <= currentRow; i++) {
            worksheet.getRow(i).eachCell({ includeEmpty: true }, (cell) => {
                cell.border = {
                    top: { style: 'thin' },
                    left: { style: 'thin' },
                    bottom: { style: 'thin' },
                    right: { style: 'thin' }
                };
            });
        }

        // =========================================
        // Alignment
        // =========================================
        worksheet.eachRow((row) => {
            row.eachCell((cell) => {
                cell.alignment = {
                    vertical: 'middle'
                };
            });
        });

        // =========================================
        // Download Excel File
        // =========================================
        const buffer = await workbook.xlsx.writeBuffer();
        const blob = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
        const url  = URL.createObjectURL(blob);
        const a    = document.createElement('a');
        a.href     = url;
        a.download = 'Supplier_Ledger_{{ preg_replace("/[^a-zA-Z0-9]/", "_", $customer->name) }}.xlsx';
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
</style>
</body>
</html>