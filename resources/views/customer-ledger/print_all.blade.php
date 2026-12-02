<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Customer Ledger - All Customers</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body {
            font-family: Verdana, sans-serif;
            font-size: 11px;
            margin: 0;
            padding: 0;
        }
        .container {
            width: 21cm;
            margin: 0 auto;
            padding: 0.5cm;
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
        .customer-section {
            margin-bottom: 30px;
            page-break-inside: avoid;
        }
        .customer-title {
            background-color: #e0e0e0;
            padding: 10px;
            margin-top: 20px;
            margin-bottom: 10px;
            font-weight: bold;
            font-size: 14px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 5px;
            margin-bottom: 10px;
        }
        th, td {
            border: 1px solid black;
            padding: 4px;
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
        .summary-row {
            background-color: #f9f9f9;
            font-weight: bold;
        }
        
        @media print {
            #buttons {
                display: none;
            }
            .customer-section {
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <div>
            <h2>{{ $store->invoice_company_name }}</h2>
            <p><pre style="font-size: 11px; font-family: Arial, sans-serif;">{{ $store->address }}</pre></p>
        </div>
        <div class="logo">
            <img src="{{ config('app.asset_base_url') }}/uploads/store/{{ $store->logo }}" style="width: 4cm; height: 1.5cm;" alt="Logo">
        </div>
    </div>
    
    <h2 style="text-align:center;">Customer Ledger Report (All Customers)</h2>
    <p style="text-align:center;">Period: {{ $from_date }} to {{ $to_date }}</p>
    
    @forelse($all_ledger_data as $ledger)
        <div class="customer-section">
            <div class="customer-title">
                Customer: {{ $ledger['customer']->name }} 
                @if($ledger['customer']->phone) | Phone: {{ $ledger['customer']->phone }} @endif
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th class="text-left" style="width: 12%">Date</th>
                        <th class="text-left" style="width: 15%">Reference</th>
                        <th class="text-left" style="width: 33%">Narration</th>
                        <th class="text-right" style="width: 12%">Debit (Dr)</th>
                        <th class="text-right" style="width: 12%">Credit (Cr)</th>
                        <th class="text-right" style="width: 16%">Balance</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Opening Balance -->
                    <tr style="background-color: #f9f9f9;">
                        <td colspan="5" class="text-right"><strong>Opening Balance</strong></td>
                        <td class="text-right"><strong>{{ number_format($ledger['opening'], $currencyDecimals ?? 2) }}</strong></td>
                    </tr>
                    
                    @php $runningBalance = $ledger['opening']; @endphp
                    
                    @forelse($ledger['transactions'] as $row)
                        @php $runningBalance += $row['debit'] - $row['credit']; @endphp
                        <tr>
                            <td class="text-left">{{ date('d-m-Y', strtotime($row['date'])) }}</td>
                            <td class="text-left">{{ $row['reference'] }}</td>
                            <td class="text-left">
                                @if(!empty($row['other_reference']))
                                    {{ $row['other_reference'] }} | 
                                @endif
                                {{ $row['narration'] }}
                            </td>
                            <td class="text-right">{{ number_format($row['debit'], $currencyDecimals ?? 2) }}</td>
                            <td class="text-right">{{ number_format($row['credit'], $currencyDecimals ?? 2) }}</td>
                            <td class="text-right">{{ number_format($runningBalance, $currencyDecimals ?? 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center">No transactions found for this period</td>
                        </tr>
                    @endforelse
                    
                    <!-- Closing Balance -->
                    <tr class="summary-row">
                        <td colspan="3" class="text-right"><strong>Closing Balance</strong></td>
                        <td class="text-right"><strong>{{ number_format($ledger['total_debit'], $currencyDecimals ?? 2) }}</strong></td>
                        <td class="text-right"><strong>{{ number_format($ledger['total_credit'], $currencyDecimals ?? 2) }}</strong></td>
                        <td class="text-right"><strong>{{ number_format($ledger['closing'], $currencyDecimals ?? 2) }}</strong></td>
                    </tr>
                </tbody>
            </table>
        </div>
    @empty
        <p style="text-align: center; padding: 50px;">No customer data found for the selected period.</p>
    @endforelse
</div>

<!-- Buttons -->
<div id="buttons" style="text-align: center; margin-top: 20px; padding: 10px; position: fixed; bottom: 0; left: 0; right: 0; background: white;">
    <button onclick="window.print(); return false" style="padding: 8px 16px; margin: 0 5px;">Print</button>
   <button onclick="exportToExcel()" style="padding: 10px 20px; margin: 0 5px; background: #2196F3; color: white; border: none; cursor: pointer; border-radius: 4px; font-size: 14px;">
        📊 Export to Excel
    </button>
    <button onclick="window.history.back(); return false" style="padding: 8px 16px; margin: 0 5px;">Back</button>
    @if(Request::get('destination'))
        <button onclick="window.location='{{ URL::to(Request::get('destination')) }}'; return false" style="padding: 8px 16px; margin: 0 5px;">Close</button>
    @endif
</div>
<script src="https://cdn.jsdelivr.net/npm/exceljs/dist/exceljs.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/FileSaver.js/2.0.5/FileSaver.min.js"></script>
<script>
async function exportToExcel() {

    const workbook = new ExcelJS.Workbook();
    const worksheet = workbook.addWorksheet('All Customers Ledger');

    // =========================================
    // Columns
    // =========================================
   worksheet.columns = [
    { key: 'date', width: 15 },
    { key: 'reference', width: 20 },
    { key: 'narration', width: 40 },
    { key: 'debit', width: 18 },
    { key: 'credit', width: 18 },
    { key: 'balance', width: 18 },
];

    // =========================================
    // Company Header
    // =========================================
    // worksheet.mergeCells('A1:F1');

    // worksheet.getCell('A1').value =
    //     {!! json_encode($store->invoice_company_name) !!};

    // worksheet.getCell('A1').font = {
    //     bold: true,
    //     size: 16
    // };

    // worksheet.getCell('A1').alignment = {
    //     horizontal: 'center'
    // };

    // worksheet.mergeCells('A2:F2');

    // worksheet.getCell('A2').value =
    //     {!! json_encode(str_replace(["\r","\n"], ' ', $store->address)) !!};

    // worksheet.getCell('A2').alignment = {
    //     horizontal: 'center',
    //     wrapText: true
    // };

    // =========================================
    // Report Title
    // =========================================
    worksheet.mergeCells('A4:F4');

    worksheet.getCell('A4').value =
        'CUSTOMER LEDGER REPORT (ALL CUSTOMERS)';

    worksheet.getCell('A4').font = {
        bold: true,
        size: 14
    };

    worksheet.getCell('A4').alignment = {
        horizontal: 'center'
    };

    worksheet.mergeCells('A5:F5');

    worksheet.getCell('A5').value =
        {!! json_encode('Period: '.$from_date.' to '.$to_date) !!};

    worksheet.getCell('A5').alignment = {
        horizontal: 'center'
    };

    let currentRow = 7;
    let runningBalance = 0;

    // =========================================
    // Customers Loop
    // =========================================
    @foreach($all_ledger_data as $ledger)

        // Customer Heading
        worksheet.mergeCells(`A${currentRow}:F${currentRow}`);

        worksheet.getCell(`A${currentRow}`).value =
            {!! json_encode(
                'Customer: '.$ledger['customer']->name .
                ($ledger['customer']->phone ? ' | Phone: '.$ledger['customer']->phone : '')
            ) !!};

        worksheet.getCell(`A${currentRow}`).font = {
            bold: true,
            size: 12
        };

        worksheet.getCell(`A${currentRow}`).fill = {
            type: 'pattern',
            pattern: 'solid',
            fgColor: { argb: 'D9D9D9' }
        };

        currentRow++;

        // =========================================
        // Table Header
        // =========================================
        worksheet.getRow(currentRow).values = [
            'Date',
            'Reference',
            'Narration',
            'Debit (Dr)',
            'Credit (Cr)',
            'Balance'
        ];

        worksheet.getRow(currentRow).font = {
            bold: true,
            color: { argb: 'FFFFFF' }
        };

        worksheet.getRow(currentRow).fill = {
            type: 'pattern',
            pattern: 'solid',
            fgColor: { argb: '4472C4' }
        };

        worksheet.getRow(currentRow).alignment = {
            horizontal: 'center',
            vertical: 'middle'
        };

        currentRow++;

        // =========================================
        // Opening Balance
        // =========================================
        worksheet.mergeCells(`A${currentRow}:E${currentRow}`);

        worksheet.getCell(`A${currentRow}`).value =
            'Opening Balance';

        worksheet.getCell(`A${currentRow}`).font = {
            bold: true
        };

        worksheet.getCell(`A${currentRow}`).alignment = {
            horizontal: 'right'
        };

        worksheet.getCell(`F${currentRow}`).value =
            parseFloat({{ $ledger['opening'] }});

        worksheet.getCell(`F${currentRow}`).numFmt =
            '#,##0.00';

        runningBalance =
            parseFloat({{ $ledger['opening'] }});

        currentRow++;

        // =========================================
        // Transactions
        // =========================================
        @foreach($ledger['transactions'] as $row)

            runningBalance +=
                parseFloat({{ $row['debit'] }}) -
                parseFloat({{ $row['credit'] }});

            worksheet.getCell(`A${currentRow}`).value =
                {!! json_encode(date('d-m-Y', strtotime($row['date']))) !!};

            worksheet.getCell(`B${currentRow}`).value =
                {!! json_encode($row['reference']) !!};

            worksheet.getCell(`C${currentRow}`).value =
                {!! json_encode(
                    (!empty($row['other_reference']) ? $row['other_reference'].' | ' : '')
                    .$row['narration']
                ) !!};

            worksheet.getCell(`D${currentRow}`).value =
                parseFloat({{ $row['debit'] }});

            worksheet.getCell(`E${currentRow}`).value =
                parseFloat({{ $row['credit'] }});

            worksheet.getCell(`F${currentRow}`).value =
                runningBalance;

            ['D','E','F'].forEach(col => {

                worksheet.getCell(`${col}${currentRow}`).numFmt =
                    '#,##0.00';

                worksheet.getCell(`${col}${currentRow}`).alignment = {
                    horizontal: 'right'
                };

            });

            currentRow++;

        @endforeach

        // =========================================
        // No Transactions
        // =========================================
        @if(count($ledger['transactions']) == 0)

            worksheet.mergeCells(`A${currentRow}:F${currentRow}`);

            worksheet.getCell(`A${currentRow}`).value =
                'No transactions found for this period';

            worksheet.getCell(`A${currentRow}`).alignment = {
                horizontal: 'center'
            };

            currentRow++;

        @endif

        // =========================================
        // Closing Balance
        // =========================================
        worksheet.getCell(`A${currentRow}`).value =
            'Closing Balance';

        worksheet.getCell(`A${currentRow}`).font = {
            bold: true
        };

        worksheet.getCell(`D${currentRow}`).value =
            parseFloat({{ $ledger['total_debit'] }});

        worksheet.getCell(`E${currentRow}`).value =
            parseFloat({{ $ledger['total_credit'] }});

        worksheet.getCell(`F${currentRow}`).value =
            parseFloat({{ $ledger['closing'] }});

        ['D','E','F'].forEach(col => {

            worksheet.getCell(`${col}${currentRow}`).numFmt =
                '#,##0.00';

            worksheet.getCell(`${col}${currentRow}`).font = {
                bold: true
            };

            worksheet.getCell(`${col}${currentRow}`).alignment = {
                horizontal: 'right'
            };

        });

        worksheet.getRow(currentRow).fill = {
            type: 'pattern',
            pattern: 'solid',
            fgColor: { argb: 'EAF2F8' }
        };

        // =========================================
        // Borders
        // =========================================
        for (let i = currentRow - ({{ count($ledger['transactions']) }} + 2); i <= currentRow; i++) {

            worksheet.getRow(i).eachCell((cell) => {

                cell.border = {
                    top: { style: 'thin' },
                    left: { style: 'thin' },
                    bottom: { style: 'thin' },
                    right: { style: 'thin' }
                };

            });

        }

        currentRow += 3;

    @endforeach

    // =========================================
    // Global Alignment
    // =========================================
    worksheet.eachRow((row) => {

        row.eachCell((cell) => {

            cell.alignment = {
                ...cell.alignment,
                vertical: 'middle'
            };

        });

    });

    // =========================================
    // Download File
    // =========================================
    const buffer = await workbook.xlsx.writeBuffer();

    saveAs(
        new Blob([buffer]),
        'All_Customers_Ledger.xlsx'
    );

}
</script>

<style>
    @media print {
        #buttons {
            display: none !important;
        }
        body {
            margin: 0;
            padding: 0;
        }
        .customer-section {
            page-break-inside: avoid;
        }
    }
    
    button {
        font-weight: bold;
    }
    
    button:hover {
        opacity: 0.85;
        transform: translateY(-1px);
        transition: all 0.2s;
        box-shadow: 0 2px 5px rgba(0,0,0,0.2);
    }
    
    button:active {
        transform: translateY(1px);
    }
</style>


</body>
</html>