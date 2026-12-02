<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Repost to Account Transactions</title>
<style>
body { font-family: Arial, sans-serif; background: #f4f6f9; padding: 30px; }
.container { max-width: 1000px; margin: auto; background: #fff; padding: 25px; border-radius: 6px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);}
h2 { margin-bottom: 20px; }
button { background: #007bff; color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; }
button:hover { background: #0056b3; }
.success { background: #d4edda; color: #155724; padding: 10px; margin-bottom: 15px; border-radius: 4px; }
.error { background: #f8d7da; color: #721c24; padding: 10px; margin-bottom: 15px; border-radius: 4px; }
table { width: 100%; border-collapse: collapse; margin-top: 15px; }
table, th, td { border: 1px solid #ddd; }
th, td { padding: 8px; text-align: left; }
th { background: #f2f2f2; }
td.amount { text-align: right; }
.status { font-weight: bold; color: #d9534f; }
.tabs { display: flex; border-bottom: 1px solid #ccc; margin-bottom: 15px; }
.tab { padding: 10px 20px; cursor: pointer; border: 1px solid #ccc; border-bottom: none; background: #f9f9f9; margin-right: 5px; border-radius: 6px 6px 0 0; }
.tab.active { background: #fff; font-weight: bold; }
.tab-content { display: none; }
.tab-content.active { display: block; }
</style>
<script>
function openTab(evt, tabName) {
    var i, tabcontent, tablinks;
    tabcontent = document.getElementsByClassName("tab-content");
    for (i = 0; i < tabcontent.length; i++) {
        tabcontent[i].classList.remove("active");
    }
    tablinks = document.getElementsByClassName("tab");
    for (i = 0; i < tablinks.length; i++) {
        tablinks[i].classList.remove("active");
    }
    document.getElementById(tabName).classList.add("active");
    evt.currentTarget.classList.add("active");
}
</script>
</head>
<body>

<div class="container">
<h2>Repost to Account Transactions</h2>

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

{{-- Tabs --}}
<div class="tabs">
    <div class="tab {{ ($defaultTab ?? 'web') == 'web' ? 'active' : '' }}" onclick="openTab(event, 'WebReceipts')">Web Receipts</div>
    <div class="tab {{ ($defaultTab ?? 'web') == 'app' ? 'active' : '' }}" onclick="openTab(event, 'AppReceipts')">App Receipts</div>
</div>

{{-- Web Receipts --}}
<div id="WebReceipts" class="tab-content {{ ($defaultTab ?? 'web') == 'web' ? 'active' : '' }}">
@if(isset($webReceipts) && count($webReceipts))
<table>
    <thead>
        <tr>
            <th>Reference No</th>
            <th>Date</th>
            <th>Amount</th>
            <th>Status</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
    @foreach($webReceipts as $receipt)
        <tr>
            <td>{{ $receipt->invoice_no }}</td>
            <td>{{ \Carbon\Carbon::parse($receipt->in_date)->format('d-M-Y') }}</td>
            <td class="amount">{{ number_format($receipt->amount,$currencyDecimals ?? 2) }}</td>
            <td class="status">Not Posted</td>
            <td>
                <form method="POST" action="{{ route('repost-single') }}">
                    @csrf
                    <input type="hidden" name="invoice_no" value="{{ $receipt->invoice_no }}">
                    <button type="submit">Post</button>
                </form>
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
@else
<p>No unposted web receipts found.</p>
@endif
</div>

{{-- App Receipts --}}
<div id="AppReceipts" class="tab-content {{ ($defaultTab ?? 'web') == 'app' ? 'active' : '' }}">
@if(isset($appReceipts) && count($appReceipts))
<table>
    <thead>
        <tr>
            <th>Reference No</th>
            <th>Date</th>
            <th>Amount</th>
            <th>Status</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
    @foreach($appReceipts as $receipt)
        <tr>
            <td>{{ $receipt->voucher_no ?? 'N/A' }}</td>
            <td>{{ \Carbon\Carbon::parse($receipt->in_date)->format('d-M-Y') }}</td>
            <td class="amount">{{ number_format($receipt->total_amount ?? 0,$currencyDecimals ?? 2) }}</td>
            <td class="status">Not Posted</td>
            <td>
                <form method="POST" action="{{ route('repost-app', $receipt->id) }}">
                    @csrf
                    <button type="submit">Post</button>
                </form>
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
@else
<p>No unposted app receipts found.</p>
@endif
</div>

</div>
</body>
</html>