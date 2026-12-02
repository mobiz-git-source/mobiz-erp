@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<script src="https://cdnjs.cloudflare.com/ajax/libs/exceljs/4.4.0/exceljs.min.js"></script>
<script>
async function exportTableToExcel(tableID, reportName) {
    let table = document.getElementById(tableID);
    if (!table) { alert('Table not found!'); return; }

    let fromDate    = document.querySelector('input[name="from_date"]').value || '';
    let toDate      = document.querySelector('input[name="to_date"]').value   || '';
    let generatedOn = new Date().toLocaleDateString('en-GB');

    // Get currency decimals from PHP
    const decimals = {{ $currencyDecimals ?? 2 }};
    const numFmt  = '#,##0.' + '0'.repeat(decimals);
    const PURPLE  = 'FF3F3A82', LPURPLE = 'FFE8E8F5', MPURPLE = 'FFC8C8E8';
    const DPURPLE = 'FFD4D4EB', DARK    = 'FF2D3436', WHITE   = 'FFFFFFFF';

    function parseCell(cell, colIdx) {
        let val = cell.innerText.trim().replace(/\n/g, ' ');
        if (colIdx >= 2) {
            if (val === '-' || val === '') return null;
            let n = parseFloat(val.replace(/,/g, ''));
            return isNaN(n) ? null : n;
        }
        return val;
    }

    function buildRow(cells) {
        let row = [];
        cells.forEach(cell => {
            row.push(parseCell(cell, row.length));
            for (let s = 1; s < (cell.colSpan || 1); s++) row.push('');
        });
        while (row.length < 8) row.push(null);
        return row;
    }

    function styleRow(row, opts = {}) {
        row.eachCell({ includeEmpty: true }, (cell, c) => {
            if (opts.bg) cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: opts.bg } };
            cell.font = { bold: !!opts.bold, color: { argb: opts.fc || 'FF000000' }, size: opts.sz || 10, name: 'Calibri' };
            cell.alignment = { horizontal: c <= 2 ? 'left' : 'right', vertical: 'middle' };
            if (c >= 3 && typeof cell.value === 'number') cell.numFmt = numFmt;
        });
        if (opts.h) row.height = opts.h;
    }

    const wb = new ExcelJS.Workbook();
    const ws = wb.addWorksheet('Balance Sheet', { views: [{ state: 'frozen', ySplit: 4 }] });
    ws.columns = [{width:14},{width:44},{width:17},{width:17},{width:15},{width:15},{width:17},{width:17}];

    // Row 1: Company
    let r1 = ws.addRow(['Olmec Sweet LLC','','','','','','','']);
    ws.mergeCells(r1.number,1,r1.number,8);
    r1.getCell(1).value = 'Olmec Sweet LLC';
    r1.getCell(1).font  = { bold:true, size:14, color:{ argb:PURPLE }, name:'Calibri' };
    r1.getCell(1).alignment = { horizontal:'center' };
    r1.height = 24;

    // Row 2: Title
    let r2 = ws.addRow(['Balance Sheet','','','','','','','']);
    ws.mergeCells(r2.number,1,r2.number,8);
    r2.getCell(1).value = 'Balance Sheet';
    r2.getCell(1).font  = { bold:true, size:12, name:'Calibri' };
    r2.getCell(1).alignment = { horizontal:'center' };
    r2.height = 20;

    // Row 3: Period
    let r3 = ws.addRow(['Period: '+fromDate+' to '+toDate,'','','','','','Generated: '+generatedOn,'']);
    ws.mergeCells(r3.number,1,r3.number,6);
    r3.getCell(1).font = { italic:true, size:9, color:{ argb:'FF555555' }, name:'Calibri' };
    r3.getCell(1).alignment = { horizontal:'center' };
    r3.getCell(7).font = { italic:true, size:9, color:{ argb:'FF555555' }, name:'Calibri' };
    r3.getCell(7).alignment = { horizontal:'right' };

    // Row 4: Column headers
    let hdr = ws.addRow(['Account Code','Account Name','Opening Dr','Opening Cr','Period Debit','Period Credit','Closing Dr','Closing Cr']);
    hdr.eachCell({ includeEmpty:true }, (cell, c) => {
        cell.fill = { type:'pattern', pattern:'solid', fgColor:{ argb:PURPLE } };
        cell.font = { bold:true, color:{ argb:WHITE }, size:10, name:'Calibri' };
        cell.alignment = { horizontal: c <= 2 ? 'left' : 'center', vertical:'middle' };
    });
    hdr.height = 18;

    // Data rows
    table.querySelectorAll('tbody tr').forEach(row => {
        if (row.children.length <= 1) return;
        let data  = buildRow(Array.from(row.querySelectorAll('td,th')));
        let exRow = ws.addRow(data);
        let bg    = (row.getAttribute('style') || '').toLowerCase();
        if      (bg.includes('f8f9fa')) styleRow(exRow, { bg:LPURPLE, bold:true, fc:PURPLE });
        else if (bg.includes('f1f3f4')) styleRow(exRow, { bg:MPURPLE, bold:true });
        else if (bg.includes('e3e6e8') || bg.includes('dde1e3')) styleRow(exRow, { bg:DPURPLE, bold:true });
        else if (bg.includes('3f3a82')) styleRow(exRow, { bg:PURPLE,  bold:true, fc:WHITE });
        else styleRow(exRow);
    });

    ws.addRow([]);

    // Footer
    table.querySelectorAll('tfoot tr').forEach(row => {
        let fRow = ws.addRow(buildRow(Array.from(row.querySelectorAll('th,td'))));
        styleRow(fRow, { bg:DARK, bold:true, fc:WHITE, h:16 });
    });

    const buffer = await wb.xlsx.writeBuffer();
    const blob = new Blob([buffer], { type:'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
    const url  = URL.createObjectURL(blob);
    const a    = document.createElement('a');
    a.href     = url;
    a.download = 'Balance_Sheet_'+fromDate+'_to_'+toDate+'.xlsx';
    a.click();
    URL.revokeObjectURL(url);
}
</script>
<!-- Font Awesome CSS for icons -->
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">

<style>
    /* Right-align numeric columns */
    .text-end { text-align: right !important; }
    table td.text-end, table th.text-end { text-align: right !important; }

    /* Brand-colored buttons with same rounded corners as Bootstrap buttons */
    .btn-excel, .btn-pdf {
        border-radius: 0.25rem;
        color: white;
        font-weight: bold;
    }

    .btn-excel {
        background: #217346;
    }
    .btn-excel:hover {
        background: #1b5e2f;
    }

    .btn-pdf {
        background: #d32f2f;
    }
    .btn-pdf:hover {
        background: #b71c1c;
    }

    .btn-brand i {
        margin-right: 5px;
    }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Balance Sheet</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                    @if(session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Error!</strong> {{ session('error') }}
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    @endif
                    
                    <form method="GET" action="{{ route('balance.sheet') }}" class="row mb-3">
                        <div class="col-md-3">
                            <label>From Date</label>
                            <input type="date" name="from_date" value="{{ $fromDate }}" class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label>To Date</label>
                            <input type="date" name="to_date" value="{{ $toDate }}" class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label>&nbsp;</label>
                            <button type="submit" class="btn btn-primary form-control">Generate Report</button>
                        </div>

                        @if(isset($formSubmitted) && $formSubmitted && !empty($trialBalanceData))
                        <div class="col-md-3">
                            <label>&nbsp;</label>
                            <div class="d-flex gap-2">
                                <button type="button" onclick="exportTableToExcel('balanceSheetTable','Balance_Sheet')" 
                                        class="btn btn-excel btn-brand flex-fill">
                                    <i class="fa-solid fa-file-excel"></i> Excel
                                </button>
                                <button type="button" 
                                        onclick="window.location='{{ route('balance.sheet.pdf', ['from_date' => $fromDate, 'to_date' => $toDate]) }}'" 
                                        class="btn btn-pdf btn-brand flex-fill">
                                    <i class="fa-solid fa-file-pdf"></i> PDF
                                </button>
                            </div>
                        </div>
                        @endif
                    </form>

                    @if(isset($formSubmitted) && $formSubmitted)
                        @if(empty($trialBalanceData))
                            <div class="alert alert-info">
                                <h4>No Data Found</h4>
                                <p>No Balance sheet data found for the selected date range.</p>
                            </div>
                        @else
                            <div class="table-responsive">
                                
<table id="balanceSheetTable" class="table table-bordered">
                                    <thead>
                                        <tr>
                                            <th>Account Code</th>
                                            <th>Account Name</th>
                                            <th class="text-end">Opening Debit</th>
                                            <th class="text-end">Opening Credit</th>
                                            <th class="text-end">Debit</th>
                                            <th class="text-end">Credit</th>
                                            <th class="text-end">Closing Debit</th>
                                            <th class="text-end">Closing Credit</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @php $sectionTotals = []; @endphp
                                        @foreach($trialBalanceData as $loopIndex => $accountData)
                                            @php
                                                $account = $accountData['account'];
                                                $hasChildren = !empty($accountData['children']);
                                                $currentType = $account->account_type;
                                                if (!isset($sectionTotals[$currentType])) {
                                                    $sectionTotals[$currentType] = ['opDr'=>0,'opCr'=>0,'dr'=>0,'cr'=>0,'clDr'=>0,'clCr'=>0];
                                                }
                                                $sectionTotals[$currentType]['opDr'] += $accountData['total_opening_debit'];
                                                $sectionTotals[$currentType]['opCr'] += $accountData['total_opening_credit'];
                                                $sectionTotals[$currentType]['dr']   += $accountData['total_debit'];
                                                $sectionTotals[$currentType]['cr']   += $accountData['total_credit'];
                                                $sectionTotals[$currentType]['clDr'] += $accountData['total_closing_debit'];
                                                $sectionTotals[$currentType]['clCr'] += $accountData['total_closing_credit'];
                                            @endphp

                                            <!-- Parent Account Row -->
                                            <tr style="font-weight:bold; background-color:#f8f9fa;">
                                                <td>{{ $account->Code }}</td>
                                                <td>{{ $account->name }}</td>
                                                <td class="text-end">{{ number_format($accountData['opening_debit'],$currencyDecimals ?? 2) }}</td>
                                                <td class="text-end">{{ number_format($accountData['opening_credit'],$currencyDecimals ?? 2) }}</td>
                                                <td class="text-end">{{ number_format($accountData['debit'], $currencyDecimals ?? 2) }}</td>
                                                <td class="text-end">{{ number_format($accountData['credit'], $currencyDecimals ?? 2) }}</td>
                                                <td class="text-end">{{ number_format($accountData['closing_debit'],$currencyDecimals ?? 2) }}</td>
                                                <td class="text-end">{{ number_format($accountData['closing_credit'], $currencyDecimals ?? 2) }}</td>
                                            </tr>

                                            @if($hasChildren)
                                                @foreach($accountData['children'] as $childData)
                                                    @php
                                                        $child = $childData['account'];
                                                        $childHasChildren = !empty($childData['children']);
                                                    @endphp

                                                    @if($childHasChildren)
                                                        <!-- Child Group Header -->
                                                        <tr style="font-weight:bold; background-color:#f1f3f4;">
                                                            <td style="padding-left:30px;">{{ $child->Code }}</td>
                                                            <td style="padding-left:30px;">{{ $child->name }}</td>
                                                            <td class="text-end">{{ number_format($childData['opening_debit'], $currencyDecimals ?? 2) }}</td>
                                                            <td class="text-end">{{ number_format($childData['opening_credit'], $currencyDecimals ?? 2) }}</td>
                                                            <td class="text-end">{{ number_format($childData['debit'], $currencyDecimals ?? 2) }}</td>
                                                            <td class="text-end">{{ number_format($childData['credit'], $currencyDecimals ??2) }}</td>
                                                            <td class="text-end">{{ number_format($childData['closing_debit'], $currencyDecimals ??2) }}</td>
                                                            <td class="text-end">{{ number_format($childData['closing_credit'], $currencyDecimals ?? 2) }}</td>
                                                        </tr>

                                                        <!-- Grandchild Accounts -->
                                                        @foreach($childData['children'] as $grandchildData)
                                                            @php $grandchild = $grandchildData['account']; @endphp
                                                            <tr>
                                                                <td style="padding-left:60px;">{{ $grandchild->Code }}</td>
                                                                <td style="padding-left:60px;">{{ $grandchild->name }}</td>
                                                                <td class="text-end">{{ number_format($grandchildData['opening_debit'],$currencyDecimals ?? 2) }}</td>
                                                                <td class="text-end">{{ number_format($grandchildData['opening_credit'], $currencyDecimals ?? 2) }}</td>
                                                                <td class="text-end">{{ number_format($grandchildData['debit'], $currencyDecimals ?? 2) }}</td>
                                                                <td class="text-end">{{ number_format($grandchildData['credit'],$currencyDecimals ?? 2) }}</td>
                                                                <td class="text-end">{{ number_format($grandchildData['closing_debit'], $currencyDecimals ?? 2) }}</td>
                                                                <td class="text-end">{{ number_format($grandchildData['closing_credit'], $currencyDecimals ?? 2) }}</td>
                                                            </tr>
                                                        @endforeach

                                                        <!-- Child Subtotal -->
                                                        <tr style="font-weight:bold; background-color:#e3e6e8;">
                                                            <td colspan="2" style="padding-left:30px; text-align:right;">Sub Total {{ $child->name }}</td>
                                                            <td class="text-end">{{ number_format($childData['total_opening_debit'],$currencyDecimals ?? 2) }}</td>
                                                            <td class="text-end">{{ number_format($childData['total_opening_credit'],$currencyDecimals ?? 2) }}</td>
                                                            <td class="text-end">{{ number_format($childData['total_debit'],$currencyDecimals ?? 2) }}</td>
                                                            <td class="text-end">{{ number_format($childData['total_credit'],$currencyDecimals ?? 2) }}</td>
                                                            <td class="text-end">{{ number_format($childData['total_closing_debit'],$currencyDecimals ?? 2) }}</td>
                                                            <td class="text-end">{{ number_format($childData['total_closing_credit'], $currencyDecimals ?? 2) }}</td>
                                                        </tr>
                                                    @else
                                                        <!-- Regular Child Account -->
                                                        <tr>
                                                            <td style="padding-left:30px;">{{ $child->Code }}</td>
                                                            <td style="padding-left:30px;">{{ $child->name }}</td>
                                                            <td class="text-end">{{ number_format($childData['opening_debit'],$currencyDecimals ?? 2) }}</td>
                                                            <td class="text-end">{{ number_format($childData['opening_credit'], $currencyDecimals ??2) }}</td>
                                                            <td class="text-end">{{ number_format($childData['debit'],$currencyDecimals ?? 2) }}</td>
                                                            <td class="text-end">{{ number_format($childData['credit'],$currencyDecimals ?? 2) }}</td>
                                                            <td class="text-end">{{ number_format($childData['closing_debit'],$currencyDecimals ?? 2) }}</td>
                                                            <td class="text-end">{{ number_format($childData['closing_credit'],$currencyDecimals ?? 2) }}</td>
                                                        </tr>
                                                    @endif
                                                @endforeach
                                            @endif

                                            <!-- Accumulated Profit for Equity -->
                                            @if($account->account_type == 'Equity' && $accumulatedProfit != 0)
                                                <tr style="font-weight:bold; background:#f1f3f4;">
                                                    <td></td>
                                                    <td style="padding-left:30px;">Accumulated Profit</td>
                                                    <td class="text-end">0.00</td>
                                                    <td class="text-end">{{ number_format($accumulatedProfit,$currencyDecimals ?? 2) }}</td>
                                                    <td class="text-end">0.00</td>
                                                    <td class="text-end">0.00</td>
                                                    <td class="text-end">0.00</td>
                                                    <td class="text-end">{{ number_format($accumulatedProfit,$currencyDecimals ?? 2) }}</td>
                                                </tr>
                                            @endif

                                            <!-- Account Total Row -->
                                            <tr style="font-weight:bold; background-color:#dde1e3;">
                                                <td colspan="2" class="text-end">Total {{ $account->name }}</td>
                                                <td class="text-end">{{ number_format($accountData['total_opening_debit'],$currencyDecimals ?? 2) }}</td>
                                                <td class="text-end">{{ number_format($accountData['total_opening_credit'],$currencyDecimals ?? 2) }}</td>
                                                <td class="text-end">{{ number_format($accountData['total_debit'],$currencyDecimals ?? 2) }}</td>
                                                <td class="text-end">{{ number_format($accountData['total_credit'],$currencyDecimals ?? 2) }}</td>
                                                <td class="text-end">{{ number_format($accountData['total_closing_debit'],$currencyDecimals ?? 2) }}</td>
                                                <td class="text-end">{{ number_format($accountData['total_closing_credit'],$currencyDecimals ?? 2) }}</td>
                                            </tr>

                                            <!-- Spacer -->
                                            <tr><td colspan="8" style="height:6px; border:none;"></td></tr>

                                            @php
                                                $nextItem = $trialBalanceData[$loopIndex+1] ?? null;
                                                $nextType = $nextItem ? $nextItem['account']->account_type : null;
                                            @endphp
                                            @if($nextType !== $currentType)
                                                <tr style="font-weight:bold !important; background-color:#3f3a82 !important; color:white !important;">
                                                    <td colspan="2" class="text-end" style="background-color:#3f3a82 !important; color:white !important; font-weight:bold !important;">Total {{ $currentType }}</td>
                                                    <td class="text-end" style="background-color:#3f3a82 !important; color:white !important;">{{ number_format($sectionTotals[$currentType]['opDr'],$currencyDecimals ?? 2) }}</td>
                                                    <td class="text-end" style="background-color:#3f3a82 !important; color:white !important;">{{ number_format($sectionTotals[$currentType]['opCr'],$currencyDecimals ?? 2) }}</td>
                                                    <td class="text-end" style="background-color:#3f3a82 !important; color:white !important;">{{ number_format($sectionTotals[$currentType]['dr'],$currencyDecimals ?? 2) }}</td>
                                                    <td class="text-end" style="background-color:#3f3a82 !important; color:white !important;">{{ number_format($sectionTotals[$currentType]['cr'],$currencyDecimals ?? 2) }}</td>
                                                    <td class="text-end" style="background-color:#3f3a82 !important; color:white !important;">{{ number_format($sectionTotals[$currentType]['clDr'],$currencyDecimals ?? 2) }}</td>
                                                    <td class="text-end" style="background-color:#3f3a82 !important; color:white !important;">{{ number_format($sectionTotals[$currentType]['clCr'],$currencyDecimals ?? 2) }}</td>
                                                </tr>
                                                <tr><td colspan="8" style="height:14px; border:none;"></td></tr>
                                            @endif
                                        @endforeach
                                    </tbody>

                                    <tfoot style="background-color:#343a40;color:white;">
                                        @php
                                            $assetClosingDebit = $totalsByType['Asset']['closing_debit'] ?? 0;
                                            $assetClosingCredit = $totalsByType['Asset']['closing_credit'] ?? 0;
                                            $assetTotal = $assetClosingDebit - $assetClosingCredit;
                                            
                                            $liabilityClosingDebit = $totalsByType['Liability']['closing_debit'] ?? 0;
                                            $liabilityClosingCredit = $totalsByType['Liability']['closing_credit'] ?? 0;
                                            $liabilityTotal = $liabilityClosingCredit - $liabilityClosingDebit;
                                            
                                            $equityClosingDebit = $totalsByType['Equity']['closing_debit'] ?? 0;
                                            $equityClosingCredit = $totalsByType['Equity']['closing_credit'] ?? 0;
                                            $equityTotal = $equityClosingCredit - $equityClosingDebit;
                                            
                                            $liabilityEquityTotal = $liabilityTotal + $equityTotal + $currentYearProfit;
                                        @endphp

                                        <!-- Current Year Profit Row -->
                                        <tr style="background:#6c757d;font-weight:bold;color:white;">
                                            <th colspan="4" class="text-end">Current Year Profit</th>
                                            <th class="text-end">0.00</th>
                                            <th class="text-end">{{ number_format($currentYearProfit,$currencyDecimals ?? 2) }}</th>
                                            <th class="text-end">0.00</th>
                                            <th class="text-end">{{ number_format($currentYearProfit,$currencyDecimals ?? 2) }}</th>
                                        </tr>

                                        <!-- Total Asset Row -->
                                        <tr style="background:#495057;font-weight:bold;">
                                            <th colspan="6" class="text-end">Total Asset</th>
                                            <th class="text-end">{{ number_format($assetTotal,$currencyDecimals ?? 2) }}</th>
                                            <th class="text-end">0.00</th>
                                        </tr>

                                        <!-- Total Liabilities + Equity Row -->
                                        <tr style="background:#495057;font-weight:bold;">
                                            <th colspan="6" class="text-end">Total (Liabilities + Equity)</th>
                                            <th class="text-end">0.00</th>
                                            <th class="text-end">{{ number_format($liabilityEquityTotal,$currencyDecimals ?? 2) }}</th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        @endif
                    @else
                        <div class="alert alert-light text-center">
                            <h4>Please Select Date Range</h4>
                            <p>Select a date range and click "Generate Report" to view the balance sheet.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
@endsection
