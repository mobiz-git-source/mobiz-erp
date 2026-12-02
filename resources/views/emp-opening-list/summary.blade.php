<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Employee Opening Summary</title>
    <style>
        body { font-family: Verdana, sans-serif; font-size: 12px; margin: 0; padding: 0; }
        .container { width: 21cm; margin: 0 auto; padding: 1cm; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid black; padding: 5px; }
        th { background-color: #f2f2f2; font-weight: bold; }
        .text-right { text-align: right; } .text-left { text-align: left; } .text-center { text-align: center; }
        .text-danger { color: #dc3545; } .text-success { color: #28a745; } .fw-bold { font-weight: bold; }
        @media print { #buttons { display: none; } }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <div>
            <h2>{{ $store->invoice_company_name }}</h2>
            <p><pre style="font-size: 12px; font-family: Arial, sans-serif;">{{ $store->address }}</pre></p>
        </div>
        <div>
            <img src="{{ config('app.asset_base_url') }}/uploads/store/{{ $store->logo }}" style="width: 5cm; height: 2cm;" alt="Logo">
        </div>
    </div>

    <h2 style="text-align:center;">Employee Opening Summary</h2>

    <table id="opening-table">
        <thead>
            <tr>
                <th class="text-center" style="width:5%">#</th>
                <th class="text-left" style="width:45%">Employee Name</th>
                <th class="text-right" style="width:16%">Debit</th>
                <th class="text-right" style="width:16%">Credit</th>
                <th class="text-right" style="width:18%">Net Balance</th>
            </tr>
        </thead>
        <tbody>
            @php $grand_debit = 0; $grand_credit = 0; $grand_net = 0; @endphp

            @forelse($summary_data as $index => $data)
                @php
                    $debit   = $data['debit'] ?? 0;
                    $credit  = $data['credit'] ?? 0;
                    $balance = $data['balance'] ?? 0;
                    $grand_debit  += $debit;
                    $grand_credit += $credit;
                    $grand_net    += $balance;
                @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="text-left">{{ $data['employee']->name }}</td>
                    <td class="text-right">{{ number_format($debit, $currencyDecimals ??2) }}</td>
                    <td class="text-right">{{ number_format($credit,$currencyDecimals ?? 2) }}</td>
                    <td class="text-right fw-bold {{ $balance < 0 ? 'text-danger' : ($balance > 0 ? 'text-success' : '') }}">
                        {{ number_format($balance, $currencyDecimals ??2) }}
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center" style="padding:20px; color:#666;">No opening balances found.</td></tr>
            @endforelse
        </tbody>
        @if(!empty($summary_data))
        <tfoot>
            <tr style="background-color:#f9f9f9; font-weight:bold;">
                <td colspan="2" class="text-right">GRAND TOTAL</td>
                <td class="text-right">{{ number_format($grand_debit,$currencyDecimals ?? 2) }}</td>
                <td class="text-right">{{ number_format($grand_credit,$currencyDecimals ?? 2) }}</td>
                <td class="text-right">{{ number_format($grand_net,$currencyDecimals ?? 2) }}</td>
            </tr>
            <tr style="background-color:#e9ecef;">
                <td colspan="4" class="text-right">Total Employees</td>
                <td class="text-right">{{ count($summary_data) }}</td>
            </tr>
        </tfoot>
        @endif
    </table>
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
    wsData.push(['Employee Opening Summary']);
    wsData.push(['Generated: ' + date]);
    wsData.push([]);
    wsData.push(['#','Employee Name','Debit','Credit','Net Balance']);

    var table = document.getElementById('opening-table');
    table.querySelectorAll('tbody tr').forEach(function(row) {
        var cells = row.querySelectorAll('td');
        if (cells.length < 5) return;
        wsData.push([
            cells[0].innerText.trim(),
            cells[1].innerText.trim(),
            parseFloat(cells[2].innerText.replace(/,/g,'')) || 0,
            parseFloat(cells[3].innerText.replace(/,/g,'')) || 0,
            parseFloat(cells[4].innerText.replace(/,/g,'')) || 0
        ]);
    });

    table.querySelectorAll('tfoot tr').forEach(function(row) {
        var cells = row.querySelectorAll('td');
        if (cells.length >= 3) {
            wsData.push([
                '', cells[0].innerText.trim(),
                parseFloat(cells[1] ? cells[1].innerText.replace(/,/g,'') : 0) || 0,
                parseFloat(cells[2] ? cells[2].innerText.replace(/,/g,'') : 0) || 0,
                parseFloat(cells[3] ? cells[3].innerText.replace(/,/g,'') : 0) || 0
            ]);
        }
    });

    var ws = XLSX.utils.aoa_to_sheet(wsData);
    ws['!cols'] = [{wch:6},{wch:50},{wch:18},{wch:18},{wch:18}];
    ws['!merges'] = [{s:{r:0,c:0},e:{r:0,c:4}},{s:{r:1,c:0},e:{r:1,c:4}}];
    var range = XLSX.utils.decode_range(ws['!ref']);
    for (var R = 5; R <= range.e.r; R++) {
        for (var C = 2; C <= 4; C++) {
            var addr = XLSX.utils.encode_cell({r:R,c:C});
            if (ws[addr] && typeof ws[addr].v === 'number') ws[addr].z = '#,##0.00';
        }
    }
    var wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, 'Emp Summary');
    XLSX.writeFile(wb, 'Emp_Opening_Summary.xlsx');
}
</script>
</body>
</html>
