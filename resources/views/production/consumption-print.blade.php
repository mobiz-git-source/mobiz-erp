<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Consumption Report</title>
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
        }
        .header-info p {
            margin: 3px 0;
            font-size: 12px;
        }
        @media print {
            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <h2>Consumption Report</h2>
    <h4>(From {{ request('from_date') }} to {{ request('to_date') }})</h4>
    
   <div class="header-info">
    <p><strong>Location:</strong> 
        @if(request('warehouse_id'))
            {{ \App\Models\Warehouse::find(request('warehouse_id'))->name ?? '' }}
        @else
            All Locations
        @endif
    </p>
    <p><strong>Shift:</strong> 
        @if(request('shift_id'))
            {{ \App\Models\Shift::find(request('shift_id'))->name ?? '' }}
        @else
            All Shifts
        @endif
    </p>
</div>
<table>
  <thead>
    <tr>
      <th>Date</th>
      <th>Reference</th>
      <th>Batch</th>
      <th>Shift</th>
      <th>No of Labors</th>
      <th>Work Center</th>
      <th>Product</th>
      <th>Product Type</th>
      <th>Consumed</th>
      <th>Unit</th>
      <th>Qty in Pcs</th>
      <th>Qty in Kg</th>
      <th>Location</th>
      <th>Cost</th>
    </tr>
  </thead>
  <tbody>
    <!-- Raw Materials -->
    <tr><td colspan="13"><b>Raw-Materials</b></td></tr>
    @php $rawPcsTotal = 0; $rawKgTotal = 0; $rawCostTotal = 0; @endphp
   @foreach($consumptions as $bm)
  @foreach($bm->detail as $detail)
    @if($detail->product_type == 'Raw-Materials')
      @php 
        $pcsQty = (strtoupper($detail->unit) == 'PCS') ? $detail->bom_actual_quantity : 0;
        $kgQty = (strtoupper($detail->unit) == 'KG') 
                  ? $detail->bom_actual_quantity 
                  : (($detail->kg_unit ?? 1) * $pcsQty);
      @endphp

      @if($pcsQty > 0 || $kgQty > 0)   <!-- ✅ Show only if > 0 -->
        @php
          $rawPcsTotal += $pcsQty;
          $rawKgTotal  += $kgQty;
          $rawCostTotal += $detail->calculated_cost ?? 0;
        @endphp
        <tr>
          <td>{{ $bm->in_date }}</td>
          <td>{{ $bm->invoice_no }}</td>
          <td>{{ $bm->batch_no }}</td>
          <td>@foreach($bm->shift as $s) {{ $s->name }} @endforeach</td>
          <td>{{ $bm->no_of_labourse }}</td>
          <td>@foreach($bm->workCenter as $c) {{ $c->name }} @endforeach</td>
          <td>{{ $detail->producName }}</td>
          <td>{{ $detail->product_type }}</td>
          <td>{{ $detail->bom_actual_quantity }}</td>
          <td>{{ $detail->unit }}</td>
          <td>{{ $pcsQty }}</td>
          <td>{{ $kgQty }}</td>
          <td>@foreach($bm->warehouse as $w) {{ $w->name }} @endforeach</td>
          <td>{{ number_format($detail->calculated_cost ?? 0, 2) }}</td>
        </tr>
      @endif
    @endif
  @endforeach
@endforeach

    <tr>
      <td colspan="10" class="text-right"><b>Total</b></td>
      <td><b>{{ number_format($rawPcsTotal,2) }}</b></td>
      <td><b>{{ number_format($rawKgTotal,2) }}</b></td>
      <td></td>
      <td><b>{{ number_format($rawCostTotal,2) }}</b></td>
    </tr>

    <!-- Semi-Finished -->
    <tr><td colspan="13"><b>Semi-Finished</b></td></tr>
    @php $semiPcsTotal = 0; $semiKgTotal = 0; $semiCostTotal = 0; @endphp
   @foreach($consumptions as $bm)
  @foreach($bm->detail as $detail)
    @if($detail->product_type == 'Semi-Finished')
      @php 
        $pcsQty = (strtoupper($detail->unit) == 'PCS') ? $detail->bom_actual_quantity : 0;
        $kgQty = (strtoupper($detail->unit) == 'KG') 
                  ? $detail->bom_actual_quantity 
                  : (($detail->kg_unit ?? 1) * $pcsQty);
      @endphp

      @if($pcsQty > 0 || $kgQty > 0)  
        @php
          $semiPcsTotal += $pcsQty;
          $semiKgTotal  += $kgQty;
          $semiCostTotal += $detail->calculated_cost ?? 0;
        @endphp
        <tr>
          <td>{{ $bm->in_date }}</td>
          <td>{{ $bm->invoice_no }}</td>
          <td>{{ $bm->batch_no }}</td>
          <td>@foreach($bm->shift as $s) {{ $s->name }} @endforeach</td>
          <td>{{ $bm->no_of_labourse }}</td>
          <td>@foreach($bm->workCenter as $c) {{ $c->name }} @endforeach</td>
          <td>{{ $detail->producName }}</td>
          <td>{{ $detail->product_type }}</td>
          <td>{{ $detail->bom_actual_quantity }}</td>
          <td>{{ $detail->unit }}</td>
          <td>{{ $pcsQty }}</td>
          <td>{{ $kgQty }}</td>
          <td>@foreach($bm->warehouse as $w) {{ $w->name }} @endforeach</td>
          <td>{{ number_format($detail->calculated_cost ?? 0, 2) }}</td>
        </tr>
      @endif
    @endif
  @endforeach
@endforeach

    <tr>
      <td colspan="10" class="text-right"><b>Total</b></td>
      <td><b>{{ number_format($semiPcsTotal,2) }}</b></td>
      <td><b>{{ number_format($semiKgTotal,2) }}</b></td>
      <td></td>
      <td><b>{{ number_format($semiCostTotal,2) }}</b></td>
    </tr>

    <!-- Grand Total -->
    <tr>
      <td colspan="10" class="text-right"><b>Grand Total</b></td>
      <td><b>{{ number_format($rawPcsTotal + $semiPcsTotal,2) }}</b></td>
      <td><b>{{ number_format($rawKgTotal + $semiKgTotal,2) }}</b></td>
      <td></td>
      <td><b>{{ number_format($rawCostTotal + $semiCostTotal,2) }}</b></td>
    </tr>
  </tbody>
</table>

</div>

<script>
    window.print();
</script>
</body>
</html>
