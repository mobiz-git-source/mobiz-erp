@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Credit / debit note report</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">

                    

                    @if($message = Session::get('success'))
                        <div class="alert alert-success"><p>{{ $message }}</p></div>
                    @endif

                    <form method="GET" action="{{ url('cn-dn-list') }}" id="filterForm">
                        <div class="row mb-3 mz-filters">
                            <div class="col-md-2 mb-3">
                                <label class="form-label">From Date</label>
                                <input type="date" name="from_date" class="form-control" value="{{ $from_date ?? '' }}">
                            </div>
                            <div class="col-md-2 mb-3">
                                <label class="form-label">To Date</label>
                                <input type="date" name="to_date" class="form-control" value="{{ $to_date ?? '' }}">
                            </div>
                            <div class="col-md-2 mb-3">
                                <label class="form-label">Type</label>
                                <select name="type" class="form-control">
                                    <option value="all"    {{ ($type_filter ?? 'all') == 'all'    ? 'selected' : '' }}>All</option>
                                    <option value="credit" {{ ($type_filter ?? 'all') == 'credit' ? 'selected' : '' }}>Credit Note</option>
                                    <option value="debit"  {{ ($type_filter ?? 'all') == 'debit'  ? 'selected' : '' }}>Debit Note</option>
                                </select>
                            </div>
                            <div class="col-md-2 mb-3">
                                <label class="form-label">Party</label>
                                <select name="party" class="form-control">
                                    <option value="all"      {{ ($party_filter ?? 'all') == 'all'      ? 'selected' : '' }}>All</option>
                                    <option value="customer" {{ ($party_filter ?? 'all') == 'customer' ? 'selected' : '' }}>Customer</option>
                                    <option value="supplier" {{ ($party_filter ?? 'all') == 'supplier' ? 'selected' : '' }}>Supplier</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary me-2">Filter</button>
                                <a href="{{ url('cn-dn-list') }}" class="btn btn-secondary me-2">Reset</a>
                                <button type="button" id="exportExcel" class="btn btn-success">Excel</button>
                            </div>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-hover report-table" id="value-table">
                            <colgroup>
                                <col style="width:3%">
                                <col style="width:6%">
                                <col style="width:4%">
                                <col style="width:10%">
                                <col style="width:18%">
                                <col style="width:5%">
                                <col style="width:11%">
                                <col style="width:17%">
                                <col style="width:6%">
                                <col style="width:5%">
                                <col style="width:7%">
                                <col style="width:5%">
                                <col style="width:5%">
                            </colgroup>
                            <thead>
                                <tr>
                                    <th>SLNO</th>
                                    <th class="">Date</th>
                                    <th>Note Type</th>
                                    <th>Invoice No</th>
                                    <th>Party</th>
                                    <th>Party Type</th>
                                    <th>Account Head</th>
                                    <th>Narration</th>
                                    <th class="text-end">Amount</th>
                                    <th class="text-end">VAT</th>
                                    <th class="text-end">Total</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if(count($results) > 0)
                                    @foreach($results as $key => $res)
                                        @php
                                            $statusLabel = 'Draft';
                                            $statusClass = 'badge bg-warning text-dark';
                                            if ((string)$res->status === '0') {
                                                $statusLabel = 'Reversed';
                                                $statusClass = 'badge bg-danger';
                                            } elseif ((string)$res->status === '2') {
                                                $statusLabel = 'Confirmed';
                                                $statusClass = 'badge bg-success';
                                            }

                                            $total_amount = (float)($res->total_amount ?? 0);
                                            if ($total_amount == 0) {
                                                $total_amount = (float)$res->amount + (float)$res->vat;
                                            }

                                            $partyName = $res->party_name ?? 'N/A';
                                            $narration = $res->narration ?? 'N/A';
                                        @endphp
                                      <tr data-type="{{ $res->note_type }}"
    data-party-type="{{ $res->party_type ?? '' }}"
    data-status="{{ (string) $res->status }}"
    data-amount="{{ $res->amount ?? 0 }}"
    data-vat="{{ $res->vat ?? 0 }}"
    data-total="{{ $total_amount }}">
                                            <td>{{ $key + 1 }}</td>
                                            <td class="">{{ sys_date($res->in_date) }}</td>
                                            <td>
                                                @if($res->note_type == 'Credit Note')
                                                    <span class="badge bg-success">Credit</span>
                                                @else
                                                    <span class="badge bg-info text-dark">Debit</span>
                                                @endif
                                            </td>
                                            <td class="cell-clip" title="{{ $res->invoice_no ?? 'N/A' }}">{{ $res->invoice_no ?? 'N/A' }}</td>
                                            <td class="cell-clip" title="{{ $partyName }}">{{ $partyName }}</td>
                                            <td>
                                                @if(($res->party_type ?? 'Customer') == 'Supplier')
                                                    <span class="badge bg-secondary">Supplier</span>
                                                @else
                                                    <span class="badge bg-info">Customer</span>
                                                @endif
                                            </td>
                                            <td class="cell-clip" title="{{ $res->accountHead->name ?? 'N/A' }}">{{ $res->accountHead->name ?? 'N/A' }}</td>
                                            <td class="cell-clip" title="{{ $narration }}">{{ $narration }}</td>
                                            <td class="text-end">{{ number_format($res->amount ?? 0, $currencyDecimals ?? 2) }}</td>
                                            <td class="text-end">{{ number_format($res->vat ?? 0, $currencyDecimals ?? 2) }}</td>
                                            <td class="text-end">{{ number_format($total_amount, $currencyDecimals ?? 2) }}</td>
                                            <td><span class="{{ $statusClass }}">{{ $statusLabel }}</span></td>
                                            <td class="text-nowrap no-print">
                                                <a class="btn btnsmall btn-outline-secondary btn-icon-text"
                                                   target="_blank"
                                                   href="{{ route($res->print_route, $res->id) }}">Print</a>
                                            </td>
                                        </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="13" class="text-center">No records found!</td>
                                    </tr>
                                @endif
                            </tbody>

                            @if(count($results) > 0)
                            <tfoot>
                                <tr style="font-weight: bold; background-color: #dde1e3;">
                                    <td colspan="8" class="text-end"><strong>GRAND TOTAL</strong></td>
                                    <td class="text-end"><strong id="total-amount">0.00</strong></td>
                                    <td class="text-end"><strong id="total-vat">0.00</strong></td>
                                    <td class="text-end"><strong id="total-grand">0.00</strong></td>
                                    <td colspan="2"></td>
                                </tr>
                            </tfoot>
                            @endif
                        </table>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

@endsection
@section('script')
<script>
    const currencyDecimals = {{ $currencyDecimals ?? 2 }};

    $(document).ready(function () {
    function updateGrandTotals() {
        let tAmount = 0, tVat = 0, tTotal = 0;

        $('#value-table tbody tr:visible').each(function () {
            // use .attr() so "0" stays a string — .data() coerces it to a number
            if ($(this).attr('data-status') === '0') return;   // skip Reversed

            tAmount += parseFloat($(this).attr('data-amount')) || 0;
            tVat    += parseFloat($(this).attr('data-vat'))    || 0;
            tTotal  += parseFloat($(this).attr('data-total'))  || 0;
        });

        $('#total-amount').text(tAmount.toFixed(currencyDecimals));
        $('#total-vat').text(tVat.toFixed(currencyDecimals));
        $('#total-grand').text(tTotal.toFixed(currencyDecimals));
    }

    updateGrandTotals();
});
</script>

<script src="https://cdn.sheetjs.com/xlsx-0.20.0/package/dist/xlsx.full.min.js"></script>

<script>
document.getElementById('exportExcel').addEventListener('click', function () {
    let table = document.getElementById('value-table');
    let clone = table.cloneNode(true);

    clone.querySelectorAll("tr").forEach(row => {
        if (row.cells.length > 0) row.deleteCell(-1);
    });

    clone.querySelectorAll("tbody tr").forEach(row => {
        let cell = row.cells[1];
        if (cell) {
            let parts = cell.innerText.split('-');
            if (parts.length === 3) {
                cell.innerText = `${parts[2]}-${parts[1]}-${parts[0]}`;
            }
        }
    });

    let workbook = XLSX.utils.table_to_book(clone, { sheet: "DN_CN_Report" });
    XLSX.writeFile(workbook, "dn_cn_report.xlsx");
});
</script>

<style>
    .report-table { table-layout: fixed; width: 100%; margin-bottom: 0; }
    .report-table th,
    .report-table td { vertical-align: middle; padding: .4rem .35rem; font-size: .82rem; }
    .report-table td.cell-clip {
        overflow: hidden; text-overflow: ellipsis; white-space: nowrap; cursor: help;
    }
    .report-table td .badge { white-space: nowrap; }
    .report-table td.no-print { overflow: visible; white-space: nowrap; text-align: center; }
    .btn.btnsmall { padding: 0.2rem 0.45rem; font-size: 0.75rem; line-height: 1.4; border-radius: 0.2rem; }
    .text-end { text-align: right !important; }
    table th.text-end { text-align: right !important; }
    tfoot td, tfoot th { font-weight: bold; }
    .table tfoot tr { border-top: 2px solid #dee2e6; background-color: #f8f9fa; }
</style>
@endsection