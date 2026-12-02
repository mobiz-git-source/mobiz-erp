    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Employee Opening - All Employees</title>
        <style>
            body { font-family: Verdana, sans-serif; font-size: 11px; margin: 0; padding: 0; }
            .container { width: 21cm; margin: 0 auto; padding: 0.5cm; }
            .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
            .employee-section { margin-bottom: 30px; page-break-inside: avoid; }
            .employee-title { background-color: #e0e0e0; padding: 10px; margin-top: 20px; margin-bottom: 10px; font-weight: bold; font-size: 14px; }
            .section-title { background-color: #d4edda; padding: 8px 12px; margin-top: 15px; margin-bottom: 10px; font-weight: bold; font-size: 13px; color: #155724; border-left: 4px solid #28a745; }
            table { width: 100%; border-collapse: collapse; margin-top: 5px; margin-bottom: 10px; }
            th, td { border: 1px solid black; padding: 4px; }
            th { background-color: #f2f2f2; font-weight: bold; }
            .text-right { text-align: right; } .text-left { text-align: left; } .text-center { text-align: center; }
            .summary-row { background-color: #f9f9f9; font-weight: bold; }
            .summary-box { margin-top: 15px; padding: 10px 15px; border: 1px solid #ddd; border-radius: 5px; background-color: #f9f9f9; }
            .summary-box table { border: none; width: auto; margin: 0 auto; }
            .summary-box td { border: none; padding: 5px 15px; }
            @media print { #buttons { display: none; } .employee-section { page-break-inside: avoid; } }
        </style>
    </head>
    <body>
    <div class="container">
        <div class="header">
            <div>
                <h2>{{ $store->invoice_company_name }}</h2>
                <p><pre style="font-size: 11px; font-family: Arial, sans-serif;">{{ $store->address }}</pre></p>
            </div>
            <div>
                <img src="{{ config('app.asset_base_url') }}/uploads/store/{{ $store->logo }}" style="width: 4cm; height: 1.5cm;" alt="Logo">
            </div>
        </div>
        <h2 style="text-align:center;">Employee Opening Balance Report</h2>
        <p style="text-align:center;">All Employees</p>

        @forelse($all_ledger_data as $ledger)
            <div class="employee-section">
                <div class="employee-title">Employee: {{ $ledger['employee']->name }}</div>
                <div class="section-title">Opening Transactions</div>
                <table>
                    <thead>
                        <tr>
                            <th class="text-left" style="width:12%">Date</th>
                            <th class="text-left" style="width:15%">Reference</th>
                            <th class="text-left" style="width:28%">Remarks</th>
                            <th class="text-right" style="width:10%">Debit</th>
                            <th class="text-right" style="width:10%">Credit</th>
                            <th class="text-right" style="width:10%">Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $runningBalance = 0; @endphp
                        @forelse($ledger['transactions'] as $row)
                            @php $runningBalance += $row['debit'] - $row['credit']; @endphp
                            <tr>
                                <td>{{ date('d-m-Y', strtotime($row['date'])) }}</td>
                                <td>{{ $row['reference'] }}</td>
                                <td>{{ $row['remarks'] ?? '' }}</td>
                                <td class="text-right">{{ number_format($row['debit'],$currencyDecimals ?? 2) }}</td>
                               <td class="text-right">{{ number_format($row['credit'], $currencyDecimals ?? 2) }}</td>
                                <td class="text-right">{{ number_format($runningBalance,$currencyDecimals ?? 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center">No transactions found</td></tr>
                        @endforelse
                        <tr class="summary-row">
                            <td colspan="3" class="text-right"><strong>Total</strong></td>
                            <td class="text-right"><strong>{{ number_format($ledger['total_debit'], $currencyDecimals ??2) }}</strong></td>
                            <td class="text-right"><strong>{{ number_format($ledger['total_credit'],$currencyDecimals ?? 2) }}</strong></td>
                            <td class="text-right"><strong>{{ number_format($ledger['closing'],$currencyDecimals ?? 2) }}</strong></td>
                        </tr>
                    </tbody>
                </table>
                <div class="summary-box">
                    <table>
                        <tr>
                            <td><strong>Total Debit:</strong></td><td>{{ number_format($ledger['total_debit'],$currencyDecimals ?? 2) }}</td>
                            <td style="width:20px"></td>
                            <td><strong>Total Credit:</strong></td><td>{{ number_format($ledger['total_credit'],$currencyDecimals ?? 2) }}</td>
                            <td style="width:20px"></td>
                            <td><strong>Net Balance:</strong></td><td><strong>{{ number_format($ledger['closing'],$currencyDecimals ?? 2) }}</strong></td>
                        </tr>
                    </table>
                </div>
            </div>
        @empty
            <p style="text-align:center; padding:50px;">No employee opening data found.</p>
        @endforelse
    </div>
    <div id="buttons" style="text-align:center; padding:10px; position:fixed; bottom:0; left:0; right:0; background:white; border-top:1px solid #ddd;">
        <button onclick="window.print(); return false" style="padding:8px 16px; margin:0 5px;">🖨️ Print</button>
        <button onclick="exportToExcel()" style="padding:8px 16px; margin:0 5px; background:#28a745; color:white; border:none; cursor:pointer; border-radius:4px;">📊 Export Excel</button>
        <button onclick="window.history.back(); return false" style="padding:8px 16px; margin:0 5px;">⬅️ Back</button>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <script>
    function exportToExcel() {
        var storeName = '{{ $store->invoice_company_name }}';
        var date = new Date().toLocaleDateString('en-GB');
        var wsData = [];
        wsData.push([storeName]);
        wsData.push(['Employee Opening Balance Report - All Employees']);
        wsData.push(['Generated: ' + date]);
        wsData.push([]);

        document.querySelectorAll('.employee-section').forEach(function(section) {
            var title = section.querySelector('.employee-title');
            if (title) wsData.push([title.innerText.trim()]);
            wsData.push(['Date','Reference','Remarks','Debit','Credit','Balance']);

            var rows = section.querySelectorAll('tbody tr');
            rows.forEach(function(row) {
                if (row.classList.contains('summary-row')) return;
                var cells = row.querySelectorAll('td');
                if (cells.length < 7) return;
                wsData.push([
                    cells[0].innerText.trim(),
                    cells[1].innerText.trim(),
                    cells[2].innerText.trim(),
                    cells[3].innerText.trim(),
                    parseFloat(cells[4].innerText.replace(/,/g,'')) || 0,
                    parseFloat(cells[5].innerText.replace(/,/g,'')) || 0,
                    parseFloat(cells[6].innerText.replace(/,/g,'')) || 0
                ]);
            });

            var sumRow = section.querySelector('.summary-row');
            if (sumRow) {
                var sc = sumRow.querySelectorAll('td');
                wsData.push(['','','','Total',
                    parseFloat(sc[1] ? sc[1].innerText.replace(/,/g,'') : 0) || 0,
                    parseFloat(sc[2] ? sc[2].innerText.replace(/,/g,'') : 0) || 0,
                    parseFloat(sc[3] ? sc[3].innerText.replace(/,/g,'') : 0) || 0
                ]);
            }
            wsData.push([]);
        });

        var ws = XLSX.utils.aoa_to_sheet(wsData);
        ws['!cols'] = [{wch:14},{wch:18},{wch:40},{wch:14},{wch:14},{wch:14}];
        var range = XLSX.utils.decode_range(ws['!ref']);
        for (var R = 0; R <= range.e.r; R++) {
            for (var C = 4; C <= 6; C++) {
                var addr = XLSX.utils.encode_cell({r:R,c:C});
                if (ws[addr] && typeof ws[addr].v === 'number') ws[addr].z = '#,##0.00';
            }
        }
        var wb = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(wb, ws, 'Emp Opening All');
        XLSX.writeFile(wb, 'Emp_Opening_All.xlsx');
    }
    </script>
    </body>
    </html>
