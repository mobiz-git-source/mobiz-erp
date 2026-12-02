<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Sales Executive Summary Report</title>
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
            padding-bottom: 80px;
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
            background-color: #e9ecef;
            padding: 8px 12px;
            margin-top: 20px;
            margin-bottom: 10px;
            font-weight: bold;
            font-size: 14px;
            border-left: 4px solid #007bff;
        }
        .summary-title {
            background-color: #d4edda;
            padding: 8px 12px;
            margin-top: 25px;
            margin-bottom: 10px;
            font-weight: bold;
            font-size: 14px;
            color: #155724;
            border-left: 4px solid #28a745;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th, td {
            border: 1px solid black;
            padding: 6px 8px;
        }
        th {
            background-color: #f2f2f2;
            font-weight: bold;
            text-align: center;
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
        .total-row {
            background-color: #f9f9f9;
            font-weight: bold;
        }
        .grand-total {
            background-color: #d4edda;
            font-weight: bold;
        }
        .no-data {
            text-align: center;
            padding: 30px;
            color: #6c757d;
            font-size: 16px;
        }
        .export-btn {
            padding: 8px 16px;
            margin: 0 5px;
            background: #28a745;
            color: white;
            border: none;
            cursor: pointer;
            border-radius: 4px;
        }
        .export-btn:hover {
            background: #218838;
        }
        
        @media print {
            #buttons {
                display: none !important;
            }
            .section-title, .summary-title, .grand-total, .total-row {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            th {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .container {
                padding-bottom: 1cm !important;
            }
        }

        #buttons {
            text-align: center;
            margin-top: 20px;
            padding: 10px;
            background: white;
            border-top: 1px solid #ddd;
            width: 100%;
            position: relative;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <div>
            <h2>{{ $store->invoice_company_name ?? 'Company Name' }}</h2>
            <p><pre style="font-size: 12px; font-family: Arial, sans-serif;">{{ $store->address ?? '' }}</pre></p>
        </div>
        <div class="logo">
            @if(!empty($store->logo))
                <img src="{{ config('app.asset_base_url') }}/uploads/store/{{ $store->logo }}" style="width: 5cm; height: 2cm;" alt="Logo">
            @endif
        </div>
    </div>
    
    <h2 style="text-align:center;">
        @if($reportType == 'sales_executive')
            Sales Executive Summary Report
        @else
            Route Wise Summary Report
        @endif
    </h2>
    
    <table style="border: none; margin-bottom: 10px;">
        <tr>
            <td style="border: none; text-align: left;">Period: <strong>{{ $monthName }} {{ $year }}</strong></td>
            <td style="border: none; text-align: right;">Report Date: <strong>{{ date('d-m-Y H:i:s') }}</strong></td>
        </tr>
    </table>

    @if(count($results) > 0)
        @foreach($results as $data)
            <div class="section-title">
                @if($reportType == 'sales_executive')
                    Sales Executive: {{ $data['name'] ?? $data['salesman_name'] ?? 'N/A' }}
                @else
                    Route: {{ $data['name'] ?? 'N/A' }}
                @endif
                <span style="float: right; font-weight: normal; font-size: 12px;">
                    Total Sales: {{ number_format($data['total_sales'], $currencyDecimals ?? 2) }} | 
                    Returns: {{ number_format($data['total_returns'], $currencyDecimals ?? 2) }} | 
                    Collections: {{ number_format($data['total_collections'], $currencyDecimals ?? 2) }}
                </span>
            </div>
            
            <table class="data-table" data-name="{{ $data['name'] ?? $data['salesman_name'] ?? 'N/A' }}">
                <thead>
                    <tr>
                        <th style="width: 8%">S No</th>
                        <th style="width: 20%">Date</th>
                        <th style="width: 24%">Total Sales</th>
                        <th style="width: 24%">Total Returns</th>
                        <th style="width: 24%">Total Collections</th>
                    </tr>
                </thead>
                <tbody>
                    @php $sno = 1; @endphp
                    @forelse($data['daily_data'] as $dayData)
                        <tr>
                            <td class="text-center">{{ $sno++ }}</td>
                            <td class="text-left">{{ \Carbon\Carbon::parse($dayData['date'])->format('d-M-Y') }}</td>
                            <td class="text-right">{{ number_format($dayData['total_sales'], $currencyDecimals ?? 2) }}</td>
                            <td class="text-right">{{ number_format($dayData['total_returns'], $currencyDecimals ?? 2) }}</td>
                            <td class="text-right">{{ number_format($dayData['total_collections'], $currencyDecimals ?? 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center">No data available</td>
                        </tr>
                    @endforelse
                    
                    <!-- Total Row -->
                    @if($data['daily_data']->count() > 0)
                        <tr class="total-row">
                            <td colspan="2" class="text-right"><strong>TOTAL</strong></td>
                            <td class="text-right"><strong>{{ number_format($data['total_sales'], $currencyDecimals ?? 2) }}</strong></td>
                            <td class="text-right"><strong>{{ number_format($data['total_returns'], $currencyDecimals ?? 2) }}</strong></td>
                            <td class="text-right"><strong>{{ number_format($data['total_collections'], $currencyDecimals ?? 2) }}</strong></td>
                        </tr>
                    @endif
                </tbody>
            </table>
        @endforeach

        <!-- Grand Total Summary -->
        <div class="summary-title">
            Summary - Grand Total
        </div>
        
        <table class="grand-total-table">
            <thead>
                <tr>
                    <th class="text-left" style="width: 30%">
                        @if($reportType == 'sales_executive')
                            Sales Executive
                        @else
                            Route
                        @endif
                    </th>
                    <th class="text-right" style="width: 18%">Total Sales</th>
                    <th class="text-right" style="width: 18%">Total Returns</th>
                    <th class="text-right" style="width: 18%">Net Sales</th>
                    <th class="text-right" style="width: 16%">Total Collections</th>
                </tr>
            </thead>
            <tbody>
                @foreach($results as $data)
                    <tr>
                        <td class="text-left">{{ $data['name'] ?? $data['salesman_name'] ?? 'N/A' }}</td>
                        <td class="text-right">{{ number_format($data['total_sales'], $currencyDecimals ?? 2) }}</td>
                        <td class="text-right">{{ number_format($data['total_returns'], $currencyDecimals ?? 2) }}</td>
                        <td class="text-right">{{ number_format($data['total_sales'] - $data['total_returns'], $currencyDecimals ?? 2) }}</td>
                        <td class="text-right">{{ number_format($data['total_collections'], $currencyDecimals ?? 2) }}</td>
                    </tr>
                @endforeach
                <tr class="grand-total">
                    <td><strong>Grand Total</strong></td>
                    <td class="text-right"><strong>{{ number_format($grandTotals['total_sales'], $currencyDecimals ?? 2) }}</strong></td>
                    <td class="text-right"><strong>{{ number_format($grandTotals['total_returns'], $currencyDecimals ?? 2) }}</strong></td>
                    <td class="text-right"><strong>{{ number_format($grandTotals['total_sales'] - $grandTotals['total_returns'], $currencyDecimals ?? 2) }}</strong></td>
                    <td class="text-right"><strong>{{ number_format($grandTotals['total_collections'], $currencyDecimals ?? 2) }}</strong></td>
                </tr>
            </tbody>
        </table>
    @else
        <div class="no-data">
            <p>No data found for the selected filters.</p>
        </div>
    @endif
</div>

<!-- Buttons -->
<div id="buttons" style="text-align: center; margin-top: 20px; padding: 10px; background: white; border-top: 1px solid #ddd; width: 100%;">
    <button onclick="window.print(); return false" style="padding: 8px 16px; margin: 0 5px; background: #007bff; color: white; border: none; cursor: pointer; border-radius: 4px;">
        🖨️ Print
    </button>
    <button onclick="exportToExcel()" class="export-btn">
        📊 Export to Excel
    </button>
    <button onclick="window.history.back(); return false" style="padding: 8px 16px; margin: 0 5px; background: #6c757d; color: white; border: none; cursor: pointer; border-radius: 4px;">
        ⬅️ Back
    </button>
</div>

<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
<script>
function exportToExcel() {
    var form = document.createElement('form');
    form.method = 'POST';
    form.action = '{{ route("salesman-summary.export") }}';
    form.target = '_blank';
    
    var csrfInput = document.createElement('input');
    csrfInput.type = 'hidden';
    csrfInput.name = '_token';
    csrfInput.value = '{{ csrf_token() }}';
    form.appendChild(csrfInput);
    
    var yearInput = document.createElement('input');
    yearInput.type = 'hidden';
    yearInput.name = 'year';
    yearInput.value = '{{ $year }}';
    form.appendChild(yearInput);
    
    var monthInput = document.createElement('input');
    monthInput.type = 'hidden';
    monthInput.name = 'month';
    monthInput.value = '{{ $month }}';
    form.appendChild(monthInput);
    
    var reportTypeInput = document.createElement('input');
    reportTypeInput.type = 'hidden';
    reportTypeInput.name = 'report_type';
    reportTypeInput.value = '{{ $reportType }}';
    form.appendChild(reportTypeInput);
    
    @if($salesmanId)
        var salesmanInput = document.createElement('input');
        salesmanInput.type = 'hidden';
        salesmanInput.name = 'salesman_id';
        salesmanInput.value = '{{ $salesmanId }}';
        form.appendChild(salesmanInput);
    @endif
    
    @if($routeId)
        var routeInput = document.createElement('input');
        routeInput.type = 'hidden';
        routeInput.name = 'route_id';
        routeInput.value = '{{ $routeId }}';
        form.appendChild(routeInput);
    @endif
    
    document.body.appendChild(form);
    form.submit();
    document.body.removeChild(form);
}
</script>

</body>
</html>