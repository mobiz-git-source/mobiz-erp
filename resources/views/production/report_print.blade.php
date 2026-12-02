<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Production Report</title>
    <style>
        body {
            font-family: Verdana, sans-serif;
            font-size: 12px;
            margin: 0;
            padding: 20px;
        }
        .container {
            width: 21cm;
            min-height: 29.7cm;
            margin: auto;
        }
        h2, h4 {
            text-align: center;
            margin: 5px 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
        }
        table, th, td {
            border: 1px solid #000;
        }
        th, td {
            padding: 5px;
            text-align: center;
        }
        .header-info {
            margin-bottom: 15px;
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
        }
        .header-info p {
            margin: 3px 0;
            font-size: 12px;
        }
        .filter-info {
            background: #f5f5f5;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 15px;
        }
        .filter-row {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
        }
        .filter-item {
            min-width: 200px;
        }
        .text-right {
            text-align: right;
        }
        @media print {
            .no-print {
                display: none;
            }
            .container {
                width: 100%;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <h2>Production Report</h2>
    <h4>(From {{ $from_date }} to {{ $to_date }})</h4>
    
    <div class="filter-info">
        <div class="filter-row">
            <div class="filter-item">
                <strong>Date Type:</strong> {{ ucfirst(str_replace('_', ' ', $date_type)) }}
            </div>
            <div class="filter-item">
                <strong>Location:</strong> 
                @if($request->warehouse_id)
                    {{ \App\Models\Warehouse::find($request->warehouse_id)->name ?? 'All Locations' }}
                @else
                    All Locations
                @endif
            </div>
            <div class="filter-item">
                <strong>Shift:</strong> 
                @if($request->shift_id)
                    {{ \App\Models\Shift::find($request->shift_id)->name ?? 'All Shifts' }}
                @else
                    All Shifts
                @endif
            </div>
            <div class="filter-item">
                <strong>Product Type:</strong> 
                @if($request->product_type)
                    {{ $request->product_type }}
                @else
                    All Product Types
                @endif
            </div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Prod Date</th>
                <th>Created Date</th>
                <th>Reference</th>
                <th>Batch</th>
                <th>Shift</th>
                <th>No of Labors</th>
                <th>Work Center</th>
                <th>Product</th>
                <th>Product Type</th>
                <th>Produced</th>
                <th>Unit</th>
                <th>Qty in KG</th>
                <th>Location</th>
                <th>Cost</th>
            </tr>
        </thead>
        <tbody>
            @php
                $grandTotalKg = 0;
                $grandTotalCost = 0;
            @endphp
            
            @foreach($productions as $p)
                {{-- Main Production Row (for Finished, Semi-Finished, Raw-Materials) --}}
                @if(!isset($p->is_byproduct) || !$p->is_byproduct)
                    @php
                        $grandTotalKg += $p->quantity_kg ?? 0;
                        $grandTotalCost += $p->total_cost ?? 0;
                    @endphp
                    <tr>
                        <td>{{ $p->in_date }}</td>
                        <td>{{ $p->created_at ? $p->created_at->format('Y-m-d') : '' }}</td>
                        <td>{{ $p->invoice_no }}</td>
                        <td>{{ $p->batch_no }}</td>
                        <td>{{ $p->shifts->name ?? '' }}</td>
                        <td>{{ $p->no_of_labourse }}</td>
                        <td>{{ $p->workCenters->name ?? '' }}</td>
                        <td>{{ $p->product->name ?? '' }}</td>
                        <td>{{ $p->product->product_type ?? '' }}</td>
                        <td>{{ $p->quantity }}</td>
                        <td>{{ optional($p->unitData)->name }}</td>
                        <td>{{ number_format($p->quantity_kg, 3) }}</td> 
                        <td>{{ $p->warehouses->name ?? '' }}</td>
                        <td>{{ number_format($p->total_cost, 2) }}</td>
                    </tr>
                @endif

                {{-- By-Product Rows (when showing all or By-Product filter) --}}
                @if((!$request->product_type || $request->product_type == 'By-Product') && $p->bydetail->count() > 0)
                    @foreach($p->bydetail as $by)
                        @php
                            $grandTotalKg += $by->quantity_kg ?? 0;
                            $grandTotalCost += $by->total_cost ?? 0;
                        @endphp
                        <tr>
                            <td>{{ $p->in_date }}</td>
                            <td>{{ $p->created_at ? $p->created_at->format('Y-m-d') : '' }}</td>
                            <td>{{ $p->invoice_no }}</td>
                            <td>{{ $p->batch_no }}</td>
                            <td>{{ $p->shifts->name ?? '' }}</td>
                            <td>{{ $p->no_of_labourse }}</td>
                            <td>{{ $p->workCenters->name ?? '' }}</td>
                            <td>{{ $by->product->name ?? '' }}</td>
                            <td>{{ $by->product->product_type ?? '' }}</td>
                            <td>{{ $by->by_quantity }}</td>
                            <td>{{ $by->unitRelation->name ?? '' }}</td>
                            <td>{{ number_format($by->quantity_kg, 3) }}</td>
                            <td>{{ $p->warehouses->name ?? '' }}</td>
                            <td>{{ number_format($by->total_cost, 2) }}</td>
                        </tr>
                    @endforeach
                @elseif(isset($p->is_byproduct) && $p->is_byproduct)
                    {{-- This is a by-product row from the By-Product filter --}}
                    @php
                        $grandTotalKg += $p->quantity_kg ?? 0;
                        $grandTotalCost += $p->total_cost ?? 0;
                    @endphp
                    <tr>
                        <td>{{ $p->in_date }}</td>
                        <td>{{ $p->created_at ? $p->created_at->format('Y-m-d') : '' }}</td>
                        <td>{{ $p->invoice_no }}</td>
                        <td>{{ $p->batch_no }}</td>
                        <td>{{ $p->shifts->name ?? '' }}</td>
                        <td>{{ $p->no_of_labourse }}</td>
                        <td>{{ $p->workCenters->name ?? '' }}</td>
                        <td>{{ $p->product->name ?? '' }}</td>
                        <td>{{ $p->product->product_type ?? '' }}</td>
                        <td>{{ $p->quantity }}</td>
                        <td>{{ $p->unitData->name ?? '' }}</td>
                        <td>{{ number_format($p->quantity_kg, 3) }}</td> 
                        <td>{{ $p->warehouses->name ?? '' }}</td>
                        <td>{{ number_format($p->total_cost, 2) }}</td>
                    </tr>
                @endif
            @endforeach
            
            @if($productions->count() == 0)
                <tr>
                    <td colspan="14" class="text-center">No data found</td>
                </tr>
            @else
                {{-- Grand Total Row --}}
                <tr style="font-weight: bold; background-color: #f0f0f0;">
                    <td colspan="11" class="text-right">Grand Total</td>
                    <td>{{ number_format($grandTotalKg, 2) }}</td>
                    <td></td>
                    <td>{{ number_format($grandTotalCost, 2) }}</td>
                </tr>
            @endif
        </tbody>
    </table>

</div>

<script>
    window.print();
</script>
</body>
</html>