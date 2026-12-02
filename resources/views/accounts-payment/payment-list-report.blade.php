@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('accounts-payment._style')
@php
    $dec = (int) ($currencyDecimals ?? 2);
    $m = fn ($v) => number_format((float) $v, $dec);
    $live = $payments->where('status', '<>', 0);
@endphp
<style>
  .rp-filter { display:grid; grid-template-columns:repeat(auto-fill, minmax(190px, 1fr)); gap:10px 12px; padding:12px 14px; border-bottom:1px solid var(--line); align-items:end; }
  .rp-go { display:flex; gap:6px; }
  .rp-go .btn { height:38px; display:inline-flex; align-items:center; gap:4px; }
  .rp-tbl td { vertical-align:middle; }
  .rp-tbl tr.cx td { color:#9aa1ad; } .rp-tbl tr.cx td.n { text-decoration:line-through; }
  .rp-act { display:inline-flex; gap:4px; justify-content:flex-end; width:100%; }
  .rp-act .mz-btn { height:26px; } .rp-act .ic { width:26px; padding:0; justify-content:center; font-size:.9rem; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz ap-form">
      <div class="mz-hero">
        <div><h1>Payment report</h1><p>{{ sys_date($fromDate ?? date('Y-m-d')) }} – {{ sys_date($toDate ?? date('Y-m-d')) }}</p></div>
        <div class="mz-right heading">
          <button type="button" id="exportExcelBtn" class="mz-hb"><i class="mdi mdi-file-excel"></i> Excel</button>
          @include('partials.back-link', ['url' => url('accounts-payment')])
        </div>
      </div>

      @if ($message = Session::get('success'))<div class="mz-alert ok">{{ $message }}</div>@endif

      @if($payments->isNotEmpty())
        <div class="mz-kpis">
          <div class="mz-kpi"><span>Payments</span><b>{{ $live->count() }}</b><small>{{ $payments->count() - $live->count() ? ($payments->count() - $live->count()) . ' cancelled not counted' : 'in this period' }}</small></div>
          <div class="mz-kpi"><span>Amount</span><b>{{ $m($live->sum('local_amount')) }}</b><small>{{ $m($live->sum('vat_amount')) }} VAT</small></div>
          @php $advC = $live->where('is_advance', 1); @endphp
          @if($advC->count())<div class="mz-kpi amber"><span>Advances</span><b>{{ $m($advC->sum('local_amount')) }}</b><small>{{ $advC->count() }} payment(s)</small></div>@endif
        </div>
      @endif

      <div class="mz-card" style="overflow:hidden">
        <form method="GET" action="{{ route('accounts.payment.report') }}" id="filterForm" class="rp-filter">
          <div><label>From</label><input type="date" name="from_date" class="form-control" value="{{ $fromDate ?? date('Y-m-d') }}"></div>
          <div><label>To</label><input type="date" name="to_date" class="form-control" value="{{ $toDate ?? date('Y-m-d') }}"></div>
          <div><label>Type</label>
            <select name="account_type" id="account_type" class="form-control select2">
              <option value="">All types</option>
              <option value="Supplier" {{ request('account_type') == 'Supplier' ? 'selected' : '' }}>Supplier</option>
              <option value="Employee" {{ request('account_type') == 'Employee' ? 'selected' : '' }}>Employee</option>
              <option value="Expense" {{ request('account_type') == 'Expense' ? 'selected' : '' }}>Expense</option>
            </select>
          </div>
          <div><label>Party</label>
            <select name="gl_id" id="partyDropdown" class="form-control select2">
              <option value="">All parties</option>
              @if($partyId && $parties->isNotEmpty())
                @foreach($parties as $party)
                  <option value="{{ $party->id }}" {{ $partyId == $party->id ? 'selected' : '' }}>{{ $party->name }}</option>
                @endforeach
              @endif
            </select>
          </div>
          <div><label>Advance</label>
            <select name="is_advance" id="is_advance" class="form-control select2">
              <option value="">All</option>
              <option value="1" {{ request('is_advance') === '1' ? 'selected' : '' }}>Advances only</option>
              <option value="0" {{ request('is_advance') === '0' ? 'selected' : '' }}>Not advances</option>
            </select>
          </div>
          <div class="rp-go">
            <button type="submit" class="btn btn-primary"><i class="mdi mdi-filter"></i> Filter</button>
            <a href="{{ route('accounts.payment.report') }}" class="btn btn-light border">Reset</a>
          </div>
        </form>

        <div class="mz-scroll">
          <table class="mz-tbl rp-tbl" id="paymentTable">
            <thead>
              <tr><th>Date</th><th>Voucher</th><th>Type</th><th>Paid to</th><th>Mode</th><th class="n">Amount</th><th class="n">VAT</th><th class="n">Total</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
              @forelse($payments as $payment)
                @php
                    $payee = $payment->resolvePayee();
                    $totalWithVat = $payment->local_amount + ($payment->vat_amount ?? 0);
                    $tp = ['Supplier' => 'warn', 'Employee' => 'vio', 'Expense' => 'mute', 'Customer' => 'info'][$payment->account_type] ?? 'mute';
                @endphp
                <tr class="{{ $payment->status == 0 ? 'cx' : '' }}">
                  <td>{{ $payment->formatted_in_date }}</td>
                  <td><a href="{{ url('payment-view', $payment->id) }}" style="color:var(--ink);font-weight:700">{{ $payment->voucher_no }}</a></td>
                  <td><span class="ap-pill {{ $tp }}">{{ ucfirst($payment->account_type) }}</span>@if($payment->is_advance == 1) <span class="ap-pill info">Advance</span>@endif</td>
                  <td class="wrap"><b>{{ $payee->name ?? $payee->bank_name ?? 'N/A' }}</b>@if($payment->narration)<span class="mz-note">{{ $payment->narration }}</span>@endif</td>
                  <td>{{ ucfirst($payment->payment_type) }}</td>
                  <td class="n">{{ $m($payment->local_amount) }}</td>
                  <td class="n">{{ $m($payment->vat_amount ?? 0) }}</td>
                  <td class="n"><b>{{ $m($totalWithVat) }}</b></td>
                  <td>
                    @if($payment->status == 0)<span class="ap-pill bad">Cancelled</span>
                    @elseif($payment->status == 2)<span class="ap-pill ok">Confirmed</span>
                    @else<span class="ap-pill ok">Confirmed</span>@endif
                  </td>
                  <td><span class="rp-act">
                    <a class="mz-btn" href="{{ url('payment-view', $payment->id) }}">View</a>
                    @if($payment->status != 0)<a class="mz-btn ic" href="{{ url('payment-print', $payment->id) }}" target="_blank" title="Print"><i class="mdi mdi-printer"></i></a>@endif
                    @if($payment->payment_type == 'Cheque' && $payment->status != 0)<a class="mz-btn ic" href="{{ url('cheque-print', $payment->id) }}" target="_blank" title="Cheque print"><i class="mdi mdi-credit-card"></i></a>@endif
                    <a class="mz-btn ic loggle-btn" href="#" data-id="{{ $payment->id }}" data-source="payment" title="Audit log"><i class="mdi mdi-history"></i></a>
                  </span></td>
                </tr>
              @empty
                <tr><td colspan="10" class="mz-empty">No payments for these filters.</td></tr>
              @endforelse
            </tbody>
            @if($payments->isNotEmpty())
              <tfoot>
                <tr>
                  <td colspan="5">Total</td>
                  <td class="n">{{ $m($payments->sum('local_amount')) }}</td>
                  <td class="n">{{ $m($payments->sum('vat_amount')) }}</td>
                  <td class="n">{{ $m($payments->sum(fn ($p) => $p->local_amount + ($p->vat_amount ?? 0))) }}</td>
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

<div class="modal fade ap-md" id="auditLogModal" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-xl" role="document">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">Audit log</h5><button type="button" class="close btn-close" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close"><span aria-hidden="true"></span></button></div>
      <div class="modal-body" style="max-height:500px;overflow-y:auto">
        <table class="ap-mt"><thead><tr><th>Date</th><th>Time</th><th>User</th><th>Program</th><th>Reference</th><th>Remarks</th><th>Internal remarks</th></tr></thead>
          <tbody id="auditLogBody"><tr><td colspan="7" class="ap-empty">Loading…</td></tr></tbody></table>
      </div>
    </div>
  </div>
</div>

@endsection

@section('script')

<!-- Include Select2 -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
<!-- Include SheetJS for Excel export -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/exceljs/4.4.0/exceljs.min.js"></script>

<script>
$(document).ready(function () {
    // Initialize Select2
    $('.select2').select2({
        width: '100%',
        placeholder: 'Select option',
        allowClear: true
    });

    // Auto-submit on filter change (optional)
    $('#account_type, #partyDropdown').on('change', function() {
        if ($(this).val() !== '') {
            $('#filterForm').submit();
        }
    });

    // Party dropdown loading based on account type
    function loadParties(type, selectedId = null) {
        var partyDropdown = $('#partyDropdown');
        
        // If no type selected, reset dropdown
        if (!type || type === '') {
            partyDropdown.html('<option value="">All Parties</option>').val('').trigger('change');
            return;
        }
        
        // Show loading state
        partyDropdown.html('<option value="">Loading...</option>').trigger('change');
        
        // Make AJAX request
        $.ajax({
            url: "{{ url('get-gl-options') }}",
            type: 'GET',
            data: { type: type },
            dataType: 'json',
            success: function(response) {
                
                let options = '<option value="">All Parties</option>';
                
                if (response && response.length > 0) {
                    $.each(response, function(index, item) {
                        var isSelected = (selectedId && selectedId == item.id) ? 'selected' : '';
                        options += `<option value="${item.id}" ${isSelected}>${item.name}</option>`;
                    });
                } else {
                    options = '<option value="">No parties found</option>';
                }
                
                partyDropdown.html(options);
                
                // If we have a selected ID, set it
                if (selectedId) {
                    partyDropdown.val(selectedId);
                }
                
                partyDropdown.trigger('change');
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', error);
                console.error('Response:', xhr.responseText);
                partyDropdown.html('<option value="">Error loading data</option>').trigger('change');
            }
        });
    }

    // On account type change - load parties
    $('#account_type').on('change', function() {
        var type = $(this).val();
        // Get the currently selected party ID from the URL or form
        var selectedPartyId = '{{ $partyId ?? '' }}';
        loadParties(type, selectedPartyId);
    });

    // Initial load if account type is preselected
    var initialType = $('#account_type').val();
    if (initialType && initialType !== '') {
        var selectedPartyId = '{{ $partyId ?? '' }}';
        loadParties(initialType, selectedPartyId);
    }

    // Export to Excel - built from clean underlying data (not scraped from the
    // HTML table), so numbers stay numeric, dates stay in one consistent
    // format, and badge/markup text never leaks into the spreadsheet.
    // Uses ExcelJS (not SheetJS) because the free SheetJS build cannot write
    // cell styling like fills/colors into the .xlsx file.
  $('#exportExcelBtn').on('click', async function () {

    var exportRows = @json($exportRows ?? []);

    if (!exportRows.length) {
        alert('No data available to export');
        return;
    }

    var headers = [
        '#', 'Voucher No', 'Date', 'Type', 'Party', 'Payment Type',
        'Is Advance', 'Amount', 'VAT', 'Total', 'Status', 'Narration'
    ];

    var workbook = new ExcelJS.Workbook();
    var sheet = workbook.addWorksheet('Payment Report');

    // Column widths
    sheet.columns = [
        { width: 5 },  // #
        { width: 14 }, // Voucher No
        { width: 12 }, // Date
        { width: 10 }, // Type
        { width: 25 }, // Party
        { width: 14 }, // Payment Type
        { width: 11 }, // Is Advance
        { width: 14 }, // Amount
        { width: 12 }, // VAT
        { width: 14 }, // Total
        { width: 12 }, // Status
        { width: 30 }  // Narration
    ];

    // Header row - black background, white bold text
    var headerRow = sheet.addRow(headers);
    headerRow.eachCell(function (cell) {
        cell.fill = {
            type: 'pattern',
            pattern: 'solid',
            fgColor: { argb: 'FF000000' }
        };
        cell.font = { color: { argb: 'FFFFFFFF' }, bold: true };
        cell.alignment = { vertical: 'middle', horizontal: 'center' };
    });

    // Data rows
    exportRows.forEach(function (row) {
        sheet.addRow(row);
    });

    // Grand total row (mirrors the Totals row shown in the on-screen table)
    var totalAmount = 0, totalVat = 0, totalWithVat = 0;
    exportRows.forEach(function (row) {
        totalAmount += Number(row[7]) || 0;
        totalVat += Number(row[8]) || 0;
        totalWithVat += Number(row[9]) || 0;
    });

    var totalRow = sheet.addRow([
        'Totals:', '', '', '', '', '', '',
        totalAmount, totalVat, totalWithVat, '', ''
    ]);
    sheet.mergeCells(totalRow.number, 1, totalRow.number, 7);
    totalRow.eachCell({ includeEmpty: true }, function (cell) {
        cell.font = { bold: true };
    });
    totalRow.getCell(1).alignment = { horizontal: 'right' };

    // Numeric formatting for Amount / VAT / Total columns
    [8, 9, 10].forEach(function (colIdx) {
        sheet.getColumn(colIdx).numFmt = '#,##0.00';
    });

    // Freeze the header row so it stays visible while scrolling
    sheet.views = [{ state: 'frozen', ySplit: 1 }];

    var buffer = await workbook.xlsx.writeBuffer();
    var blob = new Blob([buffer], {
        type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
    });

    let today = new Date();

    let dateStr =
        today.getFullYear() + '-' +
        String(today.getMonth() + 1).padStart(2, '0') + '-' +
        String(today.getDate()).padStart(2, '0');

    var link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = 'Payment_Report_' + dateStr + '.xlsx';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
});

    // Audit Log
    $(document).on('click', '.loggle-btn', function (e) {
        e.preventDefault();
        const id = $(this).data('id');
        
        $('#auditLogModal').modal('show');
        $('#auditLogBody').html('<tr><td colspan="7" class="text-center">Loading...</td></tr>');

        $.get(`{{ url('get-audit-logs') }}/${id}?source=payment`, function (data) {
            if (data.length === 0) {
                $('#auditLogBody').html('<tr><td colspan="7" class="text-center">No logs found.</td></tr>');
            } else {
                let rows = '';
                data.forEach(item => {
                    rows += `<tr>
                        <td>${item.date || ''}</td>
                        <td>${item.time || ''}</td>
                        <td>${item.user_name || ''}</td>
                        <td>${item.program || ''}</td>
                        <td>${item.reference_no || ''}</td>
                        <td>${item.remarks || ''}</td>
                        <td>${item.internal_remarks || ''}</td>
                    </tr>`;
                });
                $('#auditLogBody').html(rows);
            }
        }).fail(function() {
            $('#auditLogBody').html('<tr><td colspan="7" class="text-danger text-center">Error loading logs.</td></tr>');
        });
    });
});
</script>

<style>
@media print {
  .mz-hero .mz-right, #filterForm, .modal, .rp-act { display:none !important; }
  .mz-scroll { overflow:visible !important; }
}
</style>
@endsection