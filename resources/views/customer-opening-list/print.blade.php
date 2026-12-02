<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Customer Opening - {{ $customer->name }}</title>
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
        .section-title {
            background-color: #d4edda;
            padding: 8px 12px;
            margin-top: 20px;
            margin-bottom: 10px;
            font-weight: bold;
            font-size: 13px;
            color: #155724;
            border-left: 4px solid #28a745;
        }
        .pdc-section-title {
            background-color: #fff3cd;
            padding: 8px 12px;
            margin-top: 20px;
            margin-bottom: 10px;
            font-weight: bold;
            font-size: 13px;
            color: #856404;
            border-left: 4px solid #ffc107;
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
        .summary-row {
            background-color: #f9f9f9;
            font-weight: bold;
        }
        .summary-box {
            margin-top: 20px;
            padding: 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
            background-color: #f9f9f9;
        }
        .summary-box table {
            border: none;
            width: auto;
            margin: 0 auto;
        }
        .summary-box td {
            border: none;
            padding: 5px 15px;
        }
        .pdc-table {
            background-color: #fefefe;
        }
        .pdc-table th {
            background-color: #fff3cd;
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
    
    <h2 style="text-align:center;">Customer Opening Balance</h2>
    
    <!-- Customer Info -->
    <table style="border: none; margin-bottom: 10px;">
        <tr>
            <td style="border: none; text-align: left; width: 50%;">Customer Name: <strong>{{ $customer->name }}</strong></td>
        </tr>
        <tr>
            <td style="border: none; text-align: left;">Address: <strong>{{ $customer->address ?? 'N/A' }}</strong></td>
        </tr>
        <tr>
            <td style="border: none; text-align: left;">Sales Executive: <strong>{{ $salesman ?? 'N/A' }}</strong></td>
        </tr>
    </table>

    <!-- Opening Invoices Section -->
    <div class="section-title">📋 Opening Invoices</div>
    
    <table>
        <thead>
            <tr>
                <th class="text-left" style="width: 12%">Date</th>
                <th class="text-left" style="width: 15%">Reference</th>
                <th class="text-left" style="width: 35%">Narration</th>
                <th class="text-right" style="width: 13%">Debit (Dr)</th>
                <th class="text-right" style="width: 13%">Credit (Cr)</th>
                <th class="text-right" style="width: 12%">Balance</th>
            </tr>
        </thead>
        <tbody>
            @php $runningBalance = 0; @endphp
            
            @php
                $invoiceTransactions = array_filter($report_data, function($row) {
                    return $row['type'] == 'Invoice';
                });
            @endphp
            
            @forelse($invoiceTransactions as $row)
                @php $runningBalance += $row['debit'] - $row['credit']; @endphp
                <tr>
                    <td class="text-left">{{ sys_date($row['date']) }}</td>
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
                    <td colspan="6" class="text-center">No opening invoices found</td>
                </tr>
            @endforelse
            
            <tr class="summary-row">
                <td colspan="3" class="text-right"><strong>Total Opening Invoices</strong></td>
                <td class="text-right"><strong>{{ number_format($invoice_debit, $currencyDecimals ?? 2) }}</strong></td>
                <td class="text-right"><strong>{{ number_format($invoice_credit, $currencyDecimals ?? 2) }}</strong></td>
                <td class="text-right"><strong>{{ number_format($invoice_debit - $invoice_credit,  $currencyDecimals ?? 2) }}</strong></td>
            </tr>
        </tbody>
    </table>

    <!-- Opening PDC Section -->
    @php
        $pdcTransactions = array_filter($report_data, function($row) {
            return $row['type'] == 'PDC';
        });
    @endphp
    
    @if(!empty($pdcTransactions))
        <div class="pdc-section-title">🏦 Opening PDC<div>
        
        <table class="pdc-table">
            <thead>
                <tr>
                    <th class="text-left" style="width: 12%">Date</th>
                    <th class="text-left" style="width: 15%">Reference</th>
                    <th class="text-left" style="width: 35%">Bank / Cheque Details</th>
                    <th class="text-left" style="width: 20%">Narration</th>
                    <th class="text-right" style="width: 18%">Amount</th>
                </tr>
            </thead>
            <tbody>
                @php $pdcTotal = 0; @endphp
                
                @foreach($pdcTransactions as $row)
                    @php $pdcTotal += $row['credit']; @endphp
                    <tr>
                        <td class="text-left">{{ sys_date($row['date']) }}</td>
                        <td class="text-left">{{ $row['reference'] }}</td>
                        <td class="text-left">{{ $row['other_reference'] }}</td>
                        <td class="text-left">{{ $row['narration'] }}</td>
                        <td class="text-right">{{ number_format($row['credit'], $currencyDecimals ?? 2) }}</td>
                    </tr>
                @endforeach
                
                <tr class="summary-row">
                    <td colspan="4" class="text-right"><strong>Total Opening PDC</strong></td>
                    <td class="text-right"><strong>{{ number_format($pdcTotal, $currencyDecimals ?? 2) }}</strong></td>
                </tr>
            </tbody>
        </table>
    @endif
    
    <!-- Overall Summary -->
    <div class="summary-box">
        <table>
            <tr>
                <td><strong>Total Opening Invoices:</strong></td>
                <td>{{ number_format($invoice_debit - $invoice_credit, $currencyDecimals ?? 2) }}</td>
                <td style="width: 30px;"></td>
                <td><strong>Total Opening PDC:</strong></td>
                <td>{{ number_format($total_pdc_amount ?? 0, $currencyDecimals ?? 2)}}</td>
                <td style="width: 30px;"></td>
                <td><strong>Net Opening Balance:</strong></td>
                <td><strong>{{ number_format($closing,  $currencyDecimals ?? 2) }}</strong></td>
            </tr>
        </table>
    </div>
</div>

<!-- Buttons -->
<div id="buttons" style="text-align: center; margin-top: 20px; padding: 10px; position: fixed; bottom: 0; left: 0; right: 0; background: white; border-top: 1px solid #ddd;">
    <button onclick="window.print(); return false" style="padding: 8px 16px; margin: 0 5px;">🖨️ Print</button>
    <button onclick="exportToExcel()" style="padding: 8px 16px; margin: 0 5px; background: #2196F3; color: white; border: none; cursor: pointer; border-radius: 4px;">
        📊 Export to Excel
    </button>
    <button onclick="window.history.back(); return false" style="padding: 8px 16px; margin: 0 5px;">⬅️ Back</button>
</div>

<script>
function exportToExcel() {
    var form = document.createElement('form');
    form.method = 'POST';
    form.action = '{{ route("customer-opening.show") }}';
    form.target = '_blank';
    
    var csrfInput = document.createElement('input');
    csrfInput.type = 'hidden';
    csrfInput.name = '_token';
    csrfInput.value = '{{ csrf_token() }}';
    form.appendChild(csrfInput);
    
    var customerIdInput = document.createElement('input');
    customerIdInput.type = 'hidden';
    customerIdInput.name = 'customer_id';
    customerIdInput.value = '{{ $customer->id }}';
    form.appendChild(customerIdInput);
    
    var exportInput = document.createElement('input');
    exportInput.type = 'hidden';
    exportInput.name = 'export_csv';
    exportInput.value = '1';
    form.appendChild(exportInput);
    
    document.body.appendChild(form);
    form.submit();
    document.body.removeChild(form);
}
</script>

<style>
    @media print {
        #buttons {
            display: none !important;
        }
        .section-title, .pdc-section-title {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
    }
    
    button:hover {
        opacity: 0.85;
        transform: translateY(-1px);
        transition: all 0.2s;
    }
    
    button:active {
        transform: translateY(1px);
    }
</style>
</body>
</html>