<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Customer Opening Summary</title>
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
        .text-success {
            color: #28a745 !important;
        }
        .fw-bold {
            font-weight: bold;
        }
        .sub-table {
            background-color: #f9f9f9;
            font-size: 11px;
        }
        .sub-table td {
            padding: 3px 8px;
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
    
    <h2 style="text-align:center;">Customer Opening Summary</h2>
    
    <table id="opening-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 5%">#</th>
                <th class="text-left" style="width: 25%">Customer Name</th>
                <th class="text-left" style="width: 20%">Sales Executive</th>
                <th class="text-right" style="width: 17%">Invoice Balance</th>
                <th class="text-right" style="width: 17%">PDC Balance</th>
                <th class="text-right" style="width: 16%">Net Balance</th>
            </tr>
        </thead>
        <tbody>
            @php $grand_invoice = 0; $grand_pdc = 0; $grand_net = 0; @endphp
            
            @forelse($summary_data as $index => $data)
                @php 
                    $invoiceBalance = $data['opening_invoice_balance'] ?? 0;
                    $pdcBalance = $data['opening_pdc_balance'] ?? 0;
                    $netBalance = $data['opening_balance'];
                    
                    $grand_invoice += $invoiceBalance;
                    $grand_pdc += $pdcBalance;
                    $grand_net += $netBalance;
                @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="text-left">{{ $data['customer_name'] }}</td>
                    <td class="text-left">{{ $data['salesman'] ?? 'N/A' }}</td>
                    <td class="text-right {{ $invoiceBalance < 0 ? 'text-danger' : ($invoiceBalance > 0 ? 'text-success' : '') }}">
                        {{ number_format($invoiceBalance, $currencyDecimals ?? 2) }}
                    </td>
                    <td class="text-right">
                        {{ number_format($pdcBalance,  $currencyDecimals ??2) }}
                    </td>
                    <td class="text-right fw-bold {{ $netBalance < 0 ? 'text-danger' : ($netBalance > 0 ? 'text-success' : '') }}">
                        {{ number_format($netBalance,  $currencyDecimals ??2) }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center" style="padding: 20px; color: #666;">
                        No opening balances found.
                    </td>
                </tr>
            @endforelse
        </tbody>
        @if(!empty($summary_data))
        <tfoot>
            <tr style="background-color: #f9f9f9; font-weight: bold;">
                <td colspan="3" class="text-right">GRAND TOTAL</td>
                <td class="text-right">{{ number_format($grand_invoice, $currencyDecimals ?? 2) }}</td>
                <td class="text-right">{{ number_format($grand_pdc, $currencyDecimals ?? 2) }}</td>
                <td class="text-right">{{ number_format($grand_net,  $currencyDecimals ??2) }}</td>
            </tr>
            <tr style="background-color: #e9ecef;">
                <td colspan="5" class="text-right">Total Customers</td>
                <td colspan="" class="text-right">{{ count($summary_data) }}</td>
            </tr>
        </tfoot>
        @endif
    </table>
    
    <!-- <div style="margin-top: 20px; padding: 10px; background-color: #f8f9fa; border-radius: 5px; font-size: 11px;">
        <p><strong>Note:</strong></p>
        <ul>
            <li><span class="text-success">Positive Balance (Green)</span> = Receivable from Customer (Dr)</li>
            <li><span class="text-danger">Negative Balance (Red)</span> = Payable to Customer (Cr)</li>
            <li>Invoice Balance includes all invoices with is_opening = 1</li>
            <li>PDC Balance includes all pending PDCs</li>
        </ul>
    </div> -->
</div>

<!-- Buttons -->
<div id="buttons" style="text-align: center; margin-top: 20px; padding: 10px; position: fixed; bottom: 0; left: 0; right: 0; background: white; border-top: 1px solid #ddd;">
    <button onclick="window.print(); return false" style="padding: 8px 16px; margin: 0 5px;">🖨️ Print</button>
    <button onclick="exportToExcel()" style="padding: 8px 16px; margin: 0 5px; background: #28a745; color: white; border: none; cursor: pointer; border-radius: 4px;">
        📊 Export to Excel
    </button>
    <button onclick="window.history.back(); return false" style="padding: 8px 16px; margin: 0 5px;">⬅️ Back</button>
</div>
<script>
var currencyDecimals = {{ (int)($currencyDecimals ?? 2) }};

var grandInvoice = {{ $grand_invoice ?? 0 }};
var grandPdc = {{ $grand_pdc ?? 0 }};
var grandNet = {{ $grand_net ?? 0 }};
</script>
<script>
function exportToExcel() {
    var table = document.getElementById('opening-table');
    var storeName = document.querySelector('.header h2')?.innerText || 'Store';
    var date = new Date().toLocaleDateString('en-IN', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric'
    });

    // Laravel currency decimal setting
    var currencyDecimals = {{ (int)($currencyDecimals ?? 2) }};

    var html = `
    <html>
    <head>
        <meta charset="UTF-8">
        <style>
            table {
                border-collapse: collapse;
                width: 100%;
                font-family: Arial, sans-serif;
                font-size: 11px;
            }

            th, td {
                border: 1px solid #000;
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

            .header-title {
                font-size: 16px;
                font-weight: bold;
                text-align: center;
                margin-bottom: 5px;
            }

            .sub-title {
                font-size: 12px;
                text-align: center;
                margin-bottom: 3px;
            }

            .date-title {
                font-size: 11px;
                text-align: center;
                color: #666;
                margin-bottom: 10px;
            }
        </style>
    </head>
    <body>
        <div class="header-title">${storeName}</div>
        <div class="sub-title"><strong>Customer Opening Summary</strong></div>
        <div class="sub-title">
            Opening balances from invoices (is_opening = 1) and PDCs
        </div>
        <div class="date-title">Generated on: ${date}</div>
        <br>`;

    var tableClone = table.cloneNode(true);

    // Remove colors/backgrounds
    var allCells = tableClone.querySelectorAll('*');

    for (var i = 0; i < allCells.length; i++) {
        allCells[i].style.color = '';
        allCells[i].style.backgroundColor = '';
    }

    /*
     * Excel numeric formatting.
     *
     * Invoice Balance = column 4
     * PDC Balance     = column 5
     * Net Balance     = column 6
     */
var rows = tableClone.querySelectorAll('tbody tr, tfoot tr');

rows.forEach(function(row) {
    var cells = row.querySelectorAll('td');

    // Normal customer rows
    if (cells.length === 6) {
        [3, 4, 5].forEach(function(index) {
            var cell = cells[index];

            if (!cell) return;

            var value = cell.innerText
                .replace(/,/g, '')
                .trim();

            var number = parseFloat(value);

            if (!isNaN(number)) {
                cell.innerText = number.toFixed(currencyDecimals);

                cell.setAttribute(
                    'style',
                    'mso-number-format:"0.' +
                    '0'.repeat(currencyDecimals) +
                    '"; text-align:right;'
                );
            }
        });
    }

    // Grand Total row
    // colspan="3" + Invoice + PDC + Net = 4 cells
    else if (cells.length === 4) {
        [1, 2, 3].forEach(function(index) {
            var cell = cells[index];

            if (!cell) return;

            var value = cell.innerText
                .replace(/,/g, '')
                .trim();

            var number = parseFloat(value);

            if (!isNaN(number)) {
                cell.innerText = number.toFixed(currencyDecimals);

                cell.setAttribute(
                    'style',
                    'mso-number-format:"0.' +
                    '0'.repeat(currencyDecimals) +
                    '"; text-align:right;'
                );
            }
        });
    }
});

    html += tableClone.outerHTML;

    html += `
        <br>
        <div style="text-align:center; font-size:10px; color:#666;">
            Generated on: ${date}
        </div>
    `;

    html += `</body></html>`;

    var blob = new Blob(
        [html],
        { type: 'application/vnd.ms-excel;charset=utf-8' }
    );

    var link = document.createElement('a');

    link.href = URL.createObjectURL(blob);
    link.download = 'Customer_Opening_Summary.xls';

    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);

    URL.revokeObjectURL(link.href);
}
</script>

<style>
    @media print {
        #buttons {
            display: none !important;
        }
    }
    
    button {
        padding: 10px 20px;
        border: none;
        cursor: pointer;
        border-radius: 4px;
        font-weight: bold;
        transition: all 0.2s;
    }
    
    button:hover {
        opacity: 0.85;
        transform: translateY(-1px);
        box-shadow: 0 2px 5px rgba(0,0,0,0.2);
    }
    
    button:active {
        transform: translateY(1px);
    }
</style>
</body>
</html>