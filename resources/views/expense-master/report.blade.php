@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
<style>
  .ex-f { display:flex; flex-wrap:wrap; gap:10px; align-items:flex-end; padding:12px 14px; border-bottom:1px solid var(--line); }
  .ex-f label { display:block; font-size:.64rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); margin-bottom:3px; }
  .ex-f .fc { height:34px; border:1px solid #e3e7ef; border-radius:9px; padding:0 10px; font-size:.82rem; background:#fff; width:100%; }
  .ex-f .w1 { width:150px; } .ex-f .w2 { width:210px; }
  .ex-f .go { height:34px; padding:0 16px; border-radius:9px; border:1px solid var(--accent); background:var(--accent); color:#fff; font-weight:600; font-size:.82rem; cursor:pointer; }
  .ex-f .rs { height:34px; display:inline-flex; align-items:center; padding:0 12px; border-radius:9px; border:1px solid #e3e7ef; background:#fff; color:#334155; font-size:.82rem; font-weight:600; cursor:pointer; }
  .pill.pend { background:var(--amber-soft); color:var(--amber); } .pill.bad { background:var(--bad-soft); color:var(--bad); } .pill.mute { background:#eceef2; color:#4b5563; }
  .ex-btn { display:inline-flex; align-items:center; gap:3px; font-size:.74rem; height:26px; padding:0 9px; border-radius:7px; border:1px solid var(--line); background:#fff; color:var(--ink) !important; cursor:pointer; }
  .ex-btn:hover { border-color:#c9cdf8; color:var(--accent) !important; }
  .mz-hb[disabled] { opacity:.6; pointer-events:none; }
  /* DataTables inside the modern card */
  #exTable_wrapper { padding:0; }
  #exTable_wrapper .dataTables_length, #exTable_wrapper .dataTables_filter { padding:10px 14px 0; font-size:.8rem; color:var(--muted); }
  #exTable_wrapper .dataTables_filter input, #exTable_wrapper .dataTables_length select { border:1px solid #e3e7ef; border-radius:8px; height:30px; padding:0 8px; }
  #exTable_wrapper .dataTables_info { padding:10px 14px; font-size:.78rem; color:var(--muted); }
  #exTable_wrapper .dataTables_paginate { padding:8px 14px; }
  #exTable_wrapper .paginate_button { border-radius:8px !important; }
  #exTable_wrapper .dataTables_processing { background:#fff; border:1px solid var(--line); border-radius:10px; box-shadow:0 8px 24px -12px rgba(30,27,58,.3); }
  table#exTable.dataTable thead th { border-bottom:1px solid var(--line); }
  table#exTable.dataTable td { border-top:0; }
  .al-tbl { width:100%; border-collapse:collapse; font-size:.82rem; }
  .al-tbl th { text-align:left; font-size:var(--mz-th-size); letter-spacing:.05em; text-transform:uppercase; color:#8a93a3; padding:6px 8px; border-bottom:1px solid #e8eaf0; }
  .al-tbl td { padding:7px 8px; border-bottom:1px solid #f1f2f6; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Expense report</h1><p>Salesman expenses booked from the vans, with VAT and approval status</p></div>
        <div class="mz-right">
          <button type="button" class="mz-hb" id="myexel" onclick="exportTableToExcel('Expense Report')"><i class="mdi mdi-file-excel-outline"></i> Excel</button>
          <a href="{{ route('expense-master.index') }}" class="mz-hb"><i class="mdi mdi-tag-multiple-outline"></i> Expense types</a>
        </div>
      </div>

      @if($message = Session::get('success'))<div class="mz-alert ok">{{ $message }}</div>@endif
      @if($message = Session::get('error'))<div class="mz-alert err">{{ $message }}</div>@endif

      <div class="mz-kpis">
        <div class="mz-kpi"><span>Expenses</span><b id="kCount">–</b><small>matching the filters</small></div>
        <div class="mz-kpi"><span>Total</span><b id="kTotal">–</b><small id="kSplit">amount + VAT</small></div>
        <div class="mz-kpi good"><span>Approved</span><b id="kApproved">–</b><small>posted to the accounts</small></div>
        <div class="mz-kpi amber"><span>Pending</span><b id="kPending">–</b><small id="kPendingN">waiting for approval</small></div>
      </div>

      {{-- (2026-11-25) weekly / monthly / ... comparison, with the filters below --}}
      @include('partials.period-split')
      <div id="exSplit"></div>

      <div class="mz-card" style="overflow:hidden">
        <form method="GET" action="{{ url('expense-report') }}" id="filter-form" class="ex-f">
          <div class="w1"><label for="from_date">From</label><input type="date" name="from_date" id="from_date" class="fc" value="{{ request('from_date') }}"></div>
          <div class="w1"><label for="to_date">To</label><input type="date" name="to_date" id="to_date" class="fc" value="{{ request('to_date') }}"></div>
          <div class="w2"><label for="user_id">Salesman</label>
            <select name="user_id" id="user_id" class="fc"><option value="">All</option>
              @foreach($users as $user)<option value="{{ $user->id }}" @selected(request('user_id') == $user->id)>{{ $user->name }}</option>@endforeach
            </select></div>
          <div class="w2"><label for="expense_id">Expense</label>
            <select name="expense_id" id="expense_id" class="fc"><option value="">All</option>
              @foreach($expenses as $expense)<option value="{{ $expense->id }}" @selected(request('expense_id') == $expense->id)>{{ $expense->name }}</option>@endforeach
            </select></div>
          <div class="w1"><label for="docs">Documents</label>
            <select name="docs" id="docs" class="fc"><option value="">All</option>
              <option value="none" @selected(request('docs') === 'none')>Without documents</option>
              <option value="with" @selected(request('docs') === 'with')>With documents</option>
            </select></div>
          <div><button type="submit" class="go"><i class="mdi mdi-filter-outline"></i> Filter</button> <button type="button" class="rs" id="exReset">Reset</button></div>
        </form>
        <div class="mz-scroll">
          <table class="mz-tbl" id="exTable" style="width:100%">
            <thead>
              <tr><th>No</th><th>Date</th><th>Salesman</th><th>Expense</th><th class="n">Amount</th><th class="n">VAT</th><th class="n">Total</th><th>Status</th><th></th></tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="modal fade mz-modal" id="auditLogModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="mdi mdi-clipboard-list-outline"></i> Cancellation log</h5>
        <button type="button" class="close" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close">&times;</button>
      </div>
      <div class="modal-body" id="auditLogContent"></div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
<script>
  var reportTable;
  var DEC = {{ (int) ($currencyDecimals ?? 2) }};
  var nf = new Intl.NumberFormat(undefined, { minimumFractionDigits: DEC, maximumFractionDigits: DEC });
  var esc = function (v) { return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };

  function reportFilters() {
    return { from_date: $('#from_date').val(), to_date: $('#to_date').val(), user_id: $('#user_id').val(), expense_id: $('#expense_id').val(), docs: $('#docs').val() };
  }

  function showSummary(s) {
    if (!s) { return; }
    $('#kCount').text(Number(s.count).toLocaleString());
    $('#kTotal').text(nf.format(s.total));
    $('#kSplit').text(nf.format(s.amount) + ' + VAT ' + nf.format(s.vat));
    $('#kApproved').text(nf.format(s.approved));
    $('#kPending').text(nf.format(s.pending));
    $('#kPendingN').text(s.pending_count + ' waiting for approval');
  }

  $(document).ready(function () {
    reportTable = $('#exTable').DataTable({
      processing: true, serverSide: true, searchDelay: 400, order: [], pageLength: 25, lengthMenu: [10, 25, 50, 100],
      ajax: {
        url: "{{ url('expense-report') }}",
        data: function (d) { $.extend(d, reportFilters()); },
        dataSrc: function (json) { showSummary(json.summary); return json.data; }
      },
      columns: [
        { data: 'invoice_no' }, { data: 'in_date' },
        { data: 'user', orderable: false }, { data: 'expense', orderable: false },
        { data: 'amount', className: 'n' }, { data: 'vat_amount', className: 'n' }, { data: 'total', className: 'n' },
        { data: 'status' }, { data: 'action', orderable: false, searchable: false }
      ],
      language: { emptyTable: 'No expenses for these filters', search: '', searchPlaceholder: 'Search…' }
    });
    // (2026-11-25) period comparison, same filters as the table
    var exSplit = MzSplit.create({
      el: document.getElementById('exSplit'), key: 'expenses', file: 'Expense_comparison', dec: {{ (int) $currencyDecimals }},
      title: 'Period comparison',
      sub: 'Expenses per period with the filters below (no dates: from the first expense to today). Click a period to filter the list to it.',
      url: function (split) {
        return @json(route('expense-report.split')) + '?' + new URLSearchParams({ from_date: $('#from_date').val() || '', to_date: $('#to_date').val() || '',
          user_id: $('#user_id').val() || '', expense_id: $('#expense_id').val() || '', docs: $('#docs').val() || '', split: split });
      },
      cols: [
        { k: 'count', label: 'Expenses', total: 'sum', fmt: function (v) { return Number(v || 0).toLocaleString(); }, csv: function (v) { return v; } },
        { k: 'amount', label: 'Amount', total: 'sum' },
        { k: 'vat', label: 'VAT', total: 'sum' },
        { k: 'total', label: 'Total', chart: 'bar', color: '#f0b67f', total: 'sum' },
        { k: 'approved', label: 'Approved', chart: 'line', color: '#047857', total: 'sum' },
        { k: 'pending', label: 'Pending', total: 'sum' },
      ],
      change: 'total',
      onPick: function (b) { $('#from_date').val(b.start); $('#to_date').val(b.end); reportTable.ajax.reload(); exSplit.load(); },
    });
    exSplit.load();
    $('#filter-form').on('submit', function (e) { e.preventDefault(); reportTable.ajax.reload(); exSplit.load(); });
    $('#exReset').on('click', function () { $('#from_date,#to_date,#user_id,#expense_id,#docs').val(''); reportTable.search('').ajax.reload(); exSplit.load(); });
  });

  // Exports ALL rows matching the filters and the search box, not just the visible page
  function exportTableToExcel(reportName) {
    if (typeof XLSX === 'undefined') { alert('The Excel library did not load. Check the internet connection and reload the page.'); return; }
    var btn = $('#myexel').prop('disabled', true);
    var params = $.extend(reportFilters(), { export: 1, 'search[value]': reportTable.search() });
    $.ajax({ url: "{{ url('expense-report') }}", data: params, dataType: 'json', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .done(function (res) {
        var rows = [['No', 'Date', 'Salesman', 'Expense', 'Amount', 'VAT', 'Total', 'Status']].concat(res.data || []);
        var ws = XLSX.utils.aoa_to_sheet(rows);
        ws['!cols'] = [{ wch: 12 }, { wch: 12 }, { wch: 24 }, { wch: 24 }, { wch: 12 }, { wch: 10 }, { wch: 12 }, { wch: 11 }];
        var wb = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(wb, ws, 'Expenses');
        var f = reportFilters();
        XLSX.writeFile(wb, reportName + (f.from_date ? ' ' + f.from_date : '') + (f.to_date ? ' to ' + f.to_date : '') + '.xlsx');
      })
      .fail(function (xhr) { alert('Export failed' + (xhr.responseJSON && xhr.responseJSON.error ? ': ' + xhr.responseJSON.error : '. Please try again.')); })
      .always(function () { btn.prop('disabled', false); });
  }

  function showAuditLog(expenseId) {
    $('#auditLogContent').html('<p class="text-muted">Loading…</p>');
    $('#auditLogModal').modal('show');
    fetch("{{ url('expense-audit-log') }}/" + expenseId, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (!(data.success && data.logs && data.logs.length)) { $('#auditLogContent').html('<div class="mz-alert info">No cancellation log for this expense.</div>'); return; }
        var h = '<table class="al-tbl"><thead><tr><th>Reversal no</th><th>Reason</th><th>By</th><th>Date</th><th>Time</th><th>Recorded</th></tr></thead><tbody>';
        data.logs.forEach(function (l) {
          h += '<tr><td>' + esc(l.reference_no || '–') + '</td><td>' + esc(l.remarks || '–') + '</td><td>' + esc(l.user || 'System') + '</td><td>' + esc(l.date || '–') + '</td><td>' + esc(l.time || '–') + '</td><td>' + esc(l.created_at || '–') + '</td></tr>';
        });
        $('#auditLogContent').html(h + '</tbody></table>');
      })
      .catch(function () { $('#auditLogContent').html('<div class="mz-alert err">Could not load the log. Please try again.</div>'); });
  }
</script>
@endsection
