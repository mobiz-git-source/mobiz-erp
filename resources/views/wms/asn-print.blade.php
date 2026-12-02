<!DOCTYPE html>
<html>
<head>
  <title>GRN {{ $header->doc_number }}</title>
  <style>
    body { font-family: Arial, sans-serif; font-size: 12px; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
    th, td { border: 1px solid #000; padding: 6px; text-align: left; }
    h2 { text-align: center; margin-bottom: 20px; }
    .no-border td, .no-border th { border: none !important; }
    .header-info { margin-bottom: 15px; }
  </style>
</head>
<body>
  <button onclick="window.print()" style="float:right; padding:6px 12px; margin:10px; background:#007bff; color:#fff; border:none; border-radius:4px;">🖨 Print</button>

  <h2>Goods Received Note (GRN)</h2>

  <div class="header-info">
    <table class="no-border">
      <tr>
        <th>Doc No</th><td>{{ $header->doc_number }}</td>
        <th>Customer</th><td>{{ $header->customer->name ?? '-' }}</td>
      </tr>
      <tr>
        <th>Date</th><td>{{ $header->created_at->format('d-m-Y') }}</td>
        <th>User</th><td>{{ $header->user->name ?? '-' }}</td>
      </tr>
      <tr>
        <th>Status</th><td colspan="3">{{ $header->status }}</td>
      </tr>
    </table>
  </div>

  <table class="table table-bordered table-sm">
    <thead>
        <tr>
            <th>#</th>
            <th>Item</th>
            <th>Description</th>
            <th>Qty</th>
            <th>ASN Qty</th>
            <th>Qty Damaged</th>
            <th>Package Type</th>
            <th>Volume</th>
            <th>Net Weight</th>
            <th>Gross Weight</th>
            <th>Price</th>
            <th>Serial</th>
        </tr>
    </thead>
    <tbody>
        @php
            $totalQty = 0;
            $totalAsnQty = 0;
            $totalDamaged = 0;
            $totalVolume = 0;
            $totalNetWeight = 0;
            $totalGrossWeight = 0;
        @endphp

        @foreach($details as $i => $d)
        @php
            $asnQty = $d->asnSubheaderDetail->qty ?? 0;
            $netWeight = ($d->unit_weight ?? 0) * ($d->qty ?? 0);
            $grossWeight = ($d->unit_weight ?? 0) * ($d->qty ?? 0); // change if logic differs
        @endphp

        <tr>
            <td>{{ $i+1 }}</td>
            <td>{{ $d->item_id }}</td>
            <td>{{ $d->description }}</td>
            <td>{{ $d->qty }}</td>
            <td>{{ $asnQty }}</td>
            <td>{{ $d->qty_damaged ?? 0 }}</td>
            <td>{{ $d->package_type ?? '-' }}</td>
            <td>{{ $d->unit_volume ?? 0 }}</td>
            <td>{{ $netWeight }}</td>
            <td>{{ $grossWeight }}</td>
            <td>{{ $d->price }}</td>
            <td>{{ $d->serial_no }}</td>
        </tr>

        @php
            $totalQty += $d->qty;
            $totalAsnQty += $asnQty;
            $totalDamaged += $d->qty_damaged ?? 0;
            $totalVolume += $d->unit_volume ?? 0;
            $totalNetWeight += $netWeight;
            $totalGrossWeight += $grossWeight;
        @endphp
        @endforeach
    </tbody>
    <tfoot>
        <tr>
            <th colspan="3" class="text-end">Total</th>
            <th>{{ $totalQty }}</th>
            <th>{{ $totalAsnQty }}</th>
            <th>{{ $totalDamaged }}</th>
            <th>-</th>
            <th>{{ $totalVolume }}</th>
            <th>{{ $totalNetWeight }}</th>
            <th>{{ $totalGrossWeight }}</th>
            <th colspan="2"></th>
        </tr>
    </tfoot>
</table>

  <p><strong>Total Qty:</strong> 
    {{ $header->subheaders->sum(fn($s) => $s->details->sum('qty')) }}
  </p>
</body>
</html>
