<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Balance Sheet</title>

<style>
@page { size: A4 landscape; margin: 10mm 8mm; }
body { font-family: DejaVu Sans, sans-serif; font-size: 8px; }
h3 { text-align: center; font-size: 13px; margin: 4px 0; }
.company { text-align: center; font-size: 11px; font-weight: bold; margin-bottom: 2px; }
.period { text-align: center; font-size: 9px; color: #333; margin-bottom: 6px; }
table { width: 100%; border-collapse: collapse; }
th, td { border: 1px solid #ccc; padding: 3px 4px; }
th { background: #3f3a82; color: #fff; font-size: 8px; font-weight: bold; }
.text-end { text-align: right; }
.group { font-weight: bold; background: #e8e8f5; font-size: 9px; }
.subgroup { font-weight: bold; background: #f1f1f8; }
.subtotal { font-weight: bold; background: #d4d4eb; }
.total { font-weight: bold; background: #3f3a82; color: #fff; }
.type-header { font-weight: bold; background: #c8c8e8; font-size: 9px; letter-spacing: 0.5px; }
td:nth-child(1) { width: 8%; }
td:nth-child(2) { width: 28%; }
td:nth-child(3), td:nth-child(4), td:nth-child(5),
td:nth-child(6), td:nth-child(7), td:nth-child(8) { width: 10.7%; }
</style>

</head>

<body>

<div class="company">Olmec Sweet LLC</div>
<h3>Balance Sheet</h3>
<div class="period">Period: {{ $fromDate }} &nbsp;&ndash;&nbsp; {{ $toDate }} &nbsp;&nbsp;|&nbsp;&nbsp; Generated: {{ date('d/m/Y') }}</div>


<table>

<thead>
<tr>
<th style="text-align:left">Account Code</th>
<th style="text-align:left">Account Name</th>
<th style="text-align:center">Opening Dr</th>
<th style="text-align:center">Opening Cr</th>
<th style="text-align:center">Debit</th>
<th style="text-align:center">Credit</th>
<th style="text-align:center">Closing Dr</th>
<th style="text-align:center">Closing Cr</th>
</tr>
</thead>

<tbody>

@foreach($trialBalanceData as $accountData)

@php
$account = $accountData['account'];
$hasChildren = !empty($accountData['children']);
@endphp


<tr class="group">
<td>{{ $account->Code }}</td>
<td>{{ $account->name }}</td>
<td class="text-end">{{ $accountData['opening_debit'] > 0 ? number_format($accountData['opening_debit'],2) : '' }}</td>
<td class="text-end">{{ $accountData['opening_credit'] > 0 ? number_format($accountData['opening_credit'],2) : '' }}</td>
<td class="text-end">{{ $accountData['debit'] > 0 ? number_format($accountData['debit'],2) : '' }}</td>
<td class="text-end">{{ $accountData['credit'] > 0 ? number_format($accountData['credit'],2) : '' }}</td>
<td class="text-end">{{ $accountData['closing_debit'] > 0 ? number_format($accountData['closing_debit'],2) : '' }}</td>
<td class="text-end">{{ $accountData['closing_credit'] > 0 ? number_format($accountData['closing_credit'],2) : '' }}</td>
</tr>


@if($hasChildren)

@foreach($accountData['children'] as $childData)

@php
$child = $childData['account'];
$childHasChildren = !empty($childData['children']);
@endphp


@if($childHasChildren)

<tr class="subgroup">
<td style="padding-left:30px;">{{ $child->Code }}</td>
<td style="padding-left:30px;">{{ $child->name }}</td>
<td class="text-end">{{ $childData['opening_debit'] > 0 ? number_format($childData['opening_debit'],2) : '' }}</td>
<td class="text-end">{{ $childData['opening_credit'] > 0 ? number_format($childData['opening_credit'],2) : '' }}</td>
<td class="text-end">{{ $childData['debit'] > 0 ? number_format($childData['debit'],2) : '' }}</td>
<td class="text-end">{{ $childData['credit'] > 0 ? number_format($childData['credit'],2) : '' }}</td>
<td class="text-end">{{ $childData['closing_debit'] > 0 ? number_format($childData['closing_debit'],2) : '' }}</td>
<td class="text-end">{{ $childData['closing_credit'] > 0 ? number_format($childData['closing_credit'],2) : '' }}</td>
</tr>


@foreach($childData['children'] as $grandchildData)

@php
$grandchild = $grandchildData['account'];
@endphp

<tr>
<td style="padding-left:60px;">{{ $grandchild->Code }}</td>
<td style="padding-left:60px;">{{ $grandchild->name }}</td>
<td class="text-end">{{ $grandchildData['opening_debit'] > 0 ? number_format($grandchildData['opening_debit'],2) : '' }}</td>
<td class="text-end">{{ $grandchildData['opening_credit'] > 0 ? number_format($grandchildData['opening_credit'],2) : '' }}</td>
<td class="text-end">{{ $grandchildData['debit'] > 0 ? number_format($grandchildData['debit'],2) : '' }}</td>
<td class="text-end">{{ $grandchildData['credit'] > 0 ? number_format($grandchildData['credit'],2) : '' }}</td>
<td class="text-end">{{ $grandchildData['closing_debit'] > 0 ? number_format($grandchildData['closing_debit'],2) : '' }}</td>
<td class="text-end">{{ $grandchildData['closing_credit'] > 0 ? number_format($grandchildData['closing_credit'],2) : '' }}</td>
</tr>

@endforeach


<tr class="subtotal">
<td colspan="2" style="text-align:right;padding-right:10px;">
Sub Total {{ $child->name }}
</td>
<td class="text-end">{{ $childData['total_opening_debit'] > 0 ? number_format($childData['total_opening_debit'],2) : '' }}</td>
<td class="text-end">{{ $childData['total_opening_credit'] > 0 ? number_format($childData['total_opening_credit'],2) : '' }}</td>
<td class="text-end">{{ $childData['total_debit'] > 0 ? number_format($childData['total_debit'],2) : '' }}</td>
<td class="text-end">{{ $childData['total_credit'] > 0 ? number_format($childData['total_credit'],2) : '' }}</td>
<td class="text-end">{{ $childData['total_closing_debit'] > 0 ? number_format($childData['total_closing_debit'],2) : '' }}</td>
<td class="text-end">{{ $childData['total_closing_credit'] > 0 ? number_format($childData['total_closing_credit'],2) : '' }}</td>
</tr>


@else


<tr>
<td style="padding-left:30px;">{{ $child->Code }}</td>
<td style="padding-left:30px;">{{ $child->name }}</td>
<td class="text-end">{{ $childData['opening_debit'] > 0 ? number_format($childData['opening_debit'],2) : '' }}</td>
<td class="text-end">{{ $childData['opening_credit'] > 0 ? number_format($childData['opening_credit'],2) : '' }}</td>
<td class="text-end">{{ $childData['debit'] > 0 ? number_format($childData['debit'],2) : '' }}</td>
<td class="text-end">{{ $childData['credit'] > 0 ? number_format($childData['credit'],2) : '' }}</td>
<td class="text-end">{{ $childData['closing_debit'] > 0 ? number_format($childData['closing_debit'],2) : '' }}</td>
<td class="text-end">{{ $childData['closing_credit'] > 0 ? number_format($childData['closing_credit'],2) : '' }}</td>
</tr>


@endif

@endforeach


<tr class="subtotal">
<td colspan="2" class="text-end">
Total {{ $account->name }}
</td>
<td class="text-end">{{ $accountData['total_opening_debit'] > 0 ? number_format($accountData['total_opening_debit'],2) : '' }}</td>
<td class="text-end">{{ $accountData['total_opening_credit'] > 0 ? number_format($accountData['total_opening_credit'],2) : '' }}</td>
<td class="text-end">{{ $accountData['total_debit'] > 0 ? number_format($accountData['total_debit'],2) : '' }}</td>
<td class="text-end">{{ $accountData['total_credit'] > 0 ? number_format($accountData['total_credit'],2) : '' }}</td>
<td class="text-end">{{ $accountData['total_closing_debit'] > 0 ? number_format($accountData['total_closing_debit'],2) : '' }}</td>
<td class="text-end">{{ $accountData['total_closing_credit'] > 0 ? number_format($accountData['total_closing_credit'],2) : '' }}</td>
</tr>


@endif

@endforeach


@if(isset($accumulatedProfit) || isset($currentYearProfit))

<tr>
<td></td>
<td style="padding-left:30px;">Accumulated Profit</td>
<td class="text-end">{{ ($accumulatedProfit ?? 0) < 0 ? number_format(abs($accumulatedProfit),2) : '' }}</td>
<td class="text-end">{{ ($accumulatedProfit ?? 0) > 0 ? number_format($accumulatedProfit,2) : '' }}</td>
<td class="text-end"></td>
<td class="text-end"></td>
<td class="text-end">{{ ($accumulatedProfit ?? 0) < 0 ? number_format(abs($accumulatedProfit),2) : '' }}</td>
<td class="text-end">{{ ($accumulatedProfit ?? 0) > 0 ? number_format($accumulatedProfit,2) : '' }}</td>
</tr>

<tr>
<td></td>
<td style="padding-left:30px;">Current Year Profit</td>
<td class="text-end"></td>
<td class="text-end"></td>
<td class="text-end">{{ ($currentYearProfit ?? 0) < 0 ? number_format(abs($currentYearProfit),2) : '' }}</td>
<td class="text-end">{{ ($currentYearProfit ?? 0) > 0 ? number_format($currentYearProfit,2) : '' }}</td>
<td class="text-end">{{ ($currentYearProfit ?? 0) < 0 ? number_format(abs($currentYearProfit),2) : '' }}</td>
<td class="text-end">{{ ($currentYearProfit ?? 0) > 0 ? number_format($currentYearProfit,2) : '' }}</td>
</tr>

@endif


</tbody>


@php
$assetTotal = ($totalsByType['Asset']['closing_debit'] ?? 0) - ($totalsByType['Asset']['closing_credit'] ?? 0);
$liabilityTotal = ($totalsByType['Liability']['closing_credit'] ?? 0) - ($totalsByType['Liability']['closing_debit'] ?? 0);
$equityTotal = ($totalsByType['Equity']['closing_credit'] ?? 0) - ($totalsByType['Equity']['closing_debit'] ?? 0);
$liabilityEquityTotal = $liabilityTotal + $equityTotal + ($currentYearProfit ?? 0) + ($accumulatedProfit ?? 0);
@endphp


<tfoot>

<tr class="total">
<th colspan="7" class="text-end">Total Asset</th>
<th class="text-end">{{ number_format(abs($assetTotal),2) }}</th>
</tr>

<tr class="total">
<th colspan="7" class="text-end">Total (Liabilities + Equity)</th>
<th class="text-end">{{ number_format(abs($liabilityEquityTotal),2) }}</th>
</tr>

</tfoot>


</table>


</body>
</html>