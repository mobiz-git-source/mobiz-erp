<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Customer Opening - All Customers</title>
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
        .section-title {
            background-color: #d4edda;
            padding: 8px 12px;
            margin-top: 15px;
            margin-bottom: 10px;
            font-weight: bold;
            font-size: 13px;
            color: #155724;
            border-left: 4px solid #28a745;
        }
        .pdc-section-title {
            background-color: #fff3cd;
            padding: 8px 12px;
            margin-top: 15px;
            margin-bottom: 10px;
            font-weight: bold;
            font-size: 13px;
            color: #856404;
            border-left: 4px solid #ffc107;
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
        .badge-invoice {
            background-color: #e3f2fd;
            color: #0d47a1;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 9px;
        }
        .badge-pdc {
            background-color: #fff3e0;
            color: #e65100;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 9px;
        }
        .summary-box {
            margin-top: 15px;
            padding: 10px 15px;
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
    
    <h2 style="text-align:center;">Customer Opening Balance Report</h2>
    <p style="text-align:center;">All Customers</p>
    
    @forelse($all_ledger_data as $ledger)
        <div class="customer-section">
            <div class="customer-title">
                Customer: {{ $ledger['customer']->name }} 
                @if($ledger['customer']->address) | Address: {{ $ledger['customer']->address }} @endif
                | Sales Executive: {{ $ledger['salesman'] ?? 'N/A' }}
            </div>
            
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
                        $invoiceTransactions = array_filter($ledger['transactions'], function($row) {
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
                            <td class="text-right">{{ number_format($row['debit'],  $currencyDecimals ?? 2) }}</td>
                            <td class="text-right">{{ number_format($row['credit'], $currencyDecimals ?? 2) }}</td>
                            <td class="text-right">{{ number_format($runningBalance, $currencyDecimals ?? 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center">No opening invoices found</td>
                        </tr>
                    @endforelse
                    
                    <!-- Invoice Summary Row -->
                    <tr class="summary-row">
                        <td colspan="3" class="text-right"><strong>Total Opening Invoices</strong></td>
                        <td class="text-right"><strong>{{ number_format($ledger['invoice_debit'], $currencyDecimals ?? 2) }}</strong></td>
                        <td class="text-right"><strong>{{ number_format($ledger['invoice_credit'], $currencyDecimals ?? 2) }}</strong></td>
                        <td class="text-right"><strong>{{ number_format($ledger['invoice_debit'] - $ledger['invoice_credit'], $currencyDecimals ?? 2) }}</strong></td>
                    </tr>
                </tbody>
            </table>
            
            <!-- Opening PDC Section -->
            @php
                $pdcTransactions = array_filter($ledger['transactions'], function($row) {
                    return $row['type'] == 'PDC';
                });
            @endphp
            
            @if(!empty($pdcTransactions))
                <div class="pdc-section-title">🏦 Opening PDC </div>
                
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
                        
                        <!-- PDC Summary Row -->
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
                        <td>{{ number_format($ledger['invoice_debit'] - $ledger['invoice_credit'], $currencyDecimals ?? 2) }}</td>
                        <td style="width: 30px;"></td>
                        <td><strong>Total Opening PDC:</strong></td>
                        <td>{{ number_format($ledger['total_pdc_amount'] ?? 0, $currencyDecimals ?? 2) }}</td>
                        <td style="width: 30px;"></td>
                        <td><strong>Net Opening Balance:</strong></td>
                        <td><strong>{{ number_format($ledger['closing'], $currencyDecimals ?? 2) }}</strong></td>
                    </tr>
                </table>
            </div>
        </div>
    @empty
        <p style="text-align: center; padding: 50px;">No customer opening data found.</p>
    @endforelse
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
    
    var exportInput = document.createElement('input');
    exportInput.type = 'hidden';
    exportInput.name = 'export_csv';
    exportInput.value = '1';
    form.appendChild(exportInput);
    
    @if(!empty($sales_executive_id))
    var salesExecInput = document.createElement('input');
    salesExecInput.type = 'hidden';
    salesExecInput.name = 'sales_executive_id';
    salesExecInput.value = '{{ $sales_executive_id }}';
    form.appendChild(salesExecInput);
    @endif
    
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
        body {
            margin: 0;
            padding: 0;
        }
        .customer-section {
            page-break-inside: avoid;
        }
        .section-title, .pdc-section-title {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        .badge-invoice, .badge-pdc {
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