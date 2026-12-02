<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Receipt Repost Tool</title>
<style>
body { font-family: Arial, sans-serif; background: #f4f6f9; padding: 30px; }
.container { max-width: 900px; margin: auto; background: #fff; padding: 25px; border-radius: 6px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);}
h2 { margin-bottom: 20px; }
button { background: #007bff; color: white; border: none; padding: 8px 14px; border-radius: 4px; cursor: pointer; }
button:hover { background: #0056b3; }
.success { background: #d4edda; color: #155724; padding: 10px; margin-bottom: 15px; border-radius: 4px; }
.error { background: #f8d7da; color: #721c24; padding: 10px; margin-bottom: 15px; border-radius: 4px; }
table { width: 100%; border-collapse: collapse; margin-top: 15px; }
table, th, td { border: 1px solid #ddd; }
th, td { padding: 8px; text-align: left; }
th { background: #f2f2f2; }
.status { font-weight: bold; color: #d9534f; }
</style>
</head>
<body>

<div class="container">

<h2>Repost Receipts to Accounts</h2>

{{-- Success/Error Messages --}}
@if(session('success'))
<div class="success">{{ session('success') }}</div>
@endif

@if(session('error'))
<div class="error">{{ session('error') }}</div>
@endif

@if ($errors->any())
<div class="error">
<ul style="margin:0; padding-left: 18px;">
@foreach ($errors->all() as $error)
<li>{{ $error }}</li>
@endforeach
</ul>
</div>
@endif

{{-- Active FYs Info --}}
@if(isset($activeFYs) && count($activeFYs))
<p><strong>Active Financial Year(s):</strong> 
@foreach($activeFYs as $fy)
{{ $fy->name }}@if(!$loop->last), @endif
@endforeach
</p>
@endif

{{-- Unposted Receipts Table --}}
@if(isset($unpostedReceipts) && count($unpostedReceipts))
<table>
    <thead>
        <tr>
            <th>Invoice No</th>
            <th>Date</th>
            <th>Customer</th>
            <th>Amount</th>
            <th>Status</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
    @foreach($unpostedReceipts as $receipt)
        <tr>
            <td>{{ $receipt->invoice_no }}</td>
            <td>{{ \Carbon\Carbon::parse($receipt->in_date)->format('d-M-Y') }}</td>
            <td>{{ $receipt->customer_name ?? 'Group' }}</td>
            <td>{{ number_format($receipt->amount, 2) }}</td>
            <td class="status">Not Posted</td>
            <td>
                <form method="POST" action="{{ url('tools/repost-receipt') }}">
                    @csrf
                    <input type="hidden" name="invoice_no" value="{{ $receipt->invoice_no }}">
                    <button type="submit" name="action" value="repost">Post</button>
                </form>
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
@else
<p>No unposted receipts found in the active financial year(s).</p>
@endif

</div>
</body>
</html>