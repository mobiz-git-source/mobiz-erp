@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<style>
  .crf { --ink:#0f172a; --muted:var(--mz-muted); --line:#e3e7ef; --soft:#f6f7fb; --accent:var(--mz-accent); }
  .crf-head { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px; margin-bottom:12px; }
  .crf-head h4 { margin:0 !important; }
  .crf-panel { background:var(--soft); border:1px solid #eceef4; border-radius:14px; padding:14px 14px 12px; margin-bottom:14px; }
  .crf-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(210px, 1fr)); gap:10px 12px; align-items:end; }
  .crf-f { min-width:0; }
  .crf-f.wide { grid-column:span 2; }
  @media (max-width:560px) { .crf-f.wide { grid-column:auto; } }
  .crf-f > label { display:block; font-size:.68rem !important; font-weight:700 !important; letter-spacing:.06em; text-transform:uppercase !important;
                   color:var(--muted) !important; margin:0 0 4px !important; text-align:left !important; }
  .crf .form-control { height:38px !important; border-radius:10px !important; border:1px solid var(--line) !important; font-size:.84rem !important;
                       color:var(--ink) !important; background-color:#fff !important; box-shadow:none !important; padding:0 12px !important; }
  .crf select.form-control { padding-right:28px !important; outline:none !important; }
  .crf .form-control:focus { border-color:var(--accent) !important; box-shadow:var(--mz-focus-ring) !important; }
  .crf-dates { display:grid; grid-template-columns:minmax(0, 1fr) minmax(0, 1fr); gap:6px; }
  .crf .select2-container { width:100% !important; }
  .crf .select2-container .select2-selection--single { height:38px !important; border-radius:10px !important; border:1px solid var(--line) !important;
                                                       display:flex !important; align-items:center !important; padding:0 !important; background:#fff !important; }
  .crf .select2-container .select2-selection--single .select2-selection__rendered { line-height:normal !important; padding:0 44px 0 12px !important;
                                                       font-size:.84rem; color:var(--ink) !important; width:100%; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
  .crf .select2-container .select2-selection__placeholder { color:#9aa3b2 !important; }
  .crf .select2-container .select2-selection--single .select2-selection__arrow { height:36px !important; top:1px !important; right:6px !important; }
  .crf .select2-container .select2-selection--single { position:relative !important; }
  .crf .select2-container .select2-selection--single .select2-selection__clear { position:absolute !important; right:28px; top:50%; transform:translateY(-50%); margin:0 !important; color:#9aa3b2; float:none !important; }
  .crf-actions { display:flex; flex-wrap:wrap; align-items:center; gap:8px; margin-top:12px; }
  .crf-btn { display:inline-flex; align-items:center; gap:7px; height:38px; padding:0 16px !important; border-radius:10px !important; font-size:.84rem !important;
             font-weight:600; border:1px solid var(--line); background:#fff; color:#334155 !important; text-decoration:none !important; cursor:pointer; }
  .crf-btn:hover { border-color:#c9cdf8; color:var(--accent) !important; }
  .crf-btn.primary { background:linear-gradient(135deg, #4f46e5, #6d5dfc) !important; border-color:transparent; color:#fff !important;
                     box-shadow:0 6px 14px -8px rgba(79,70,229,.8); }
  .crf-btn.primary:hover { filter:brightness(1.06); color:#fff !important; }
  .crf-btn.excel { color:#12805c !important; border-color:#cdeedd; }
  .crf-btn.excel:hover { background:#edfaf4; }
  .crf-note { display:none; align-items:center; gap:7px; font-size:.78rem; color:#1a4a8a; background:#eef5ff; border:1px solid #d6e6fb;
              border-radius:9px; padding:6px 10px; margin-left:auto; }
  .crf-note.on { display:inline-flex; }
  .crf-empty { text-align:center; color:var(--muted); font-size:.88rem; padding:26px 10px; border:1px dashed #dfe3ec; border-radius:12px; margin-bottom:14px; }
  .crf-pill { display:inline-block; font-size:.72rem; font-weight:700; padding:3px 9px; border-radius:99px; }
  .crf-pill.c { background:#fdecec; color:#c2362f; } .crf-pill.p { background:#eaf1ff; color:#2563eb; } .crf-pill.d { background:#e6f6ef; color:#12805c; }
  /* full width page + table that fits the screen */
  .main-panel.crf-page { flex:1 1 auto; width:auto !important; min-width:0; }
  .crf-page > .content-wrapper { padding:10px !important; width:100%; max-width:none !important; }
  .crf-page > .content-wrapper > .col-lg-12 { padding:0 !important; max-width:100% !important; flex:0 0 100%; margin-bottom:0 !important; }
  .crf-page .card { width:100%; border-radius:14px; }
  .crf-page .card-body.crf { padding:14px !important; }
  .crf .table-responsive { width:100%; border-radius:12px; }
  .crf #value-table { width:100% !important; margin:0; }
  .crf #value-table th, .crf #value-table td { padding:10px 10px !important; white-space:nowrap; font-size:.82rem; vertical-align:middle; }
  .crf #value-table th { white-space:normal !important; font-size:var(--mz-th-size) !important; letter-spacing:.03em !important; line-height:1.25; }
  .crf #value-table td:nth-child(3) { white-space:normal; min-width:160px; }
</style>

<div class="main-panel mz-panel crf-page">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Collection Report</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body crf">

          <div class="crf-head">
            
          </div>

          <form class="form-sample" action="{{ url('payment-collection-report') }}" method="get">
            @csrf
            <div class="crf-panel">
              <div class="crf-grid">
                <div class="crf-f">
                  <label for="receipt_no">Receipt no</label>
                  <select class="form-control" name="receipt_no" id="receipt_no">
                    <option value="">Receipt No</option>
                  </select>
                </div>

                <div class="crf-f wide">
                  <label for="customer_id">Customer</label>
                  <select name="customer_id" id="customer_id" class="form-control">
                    <option value="">-- Select Customer --</option>
                    @foreach($customers as $cust)
                      <option value="{{ $cust->id }}" {{ ($customer_id ?? '') == $cust->id ? 'selected' : '' }}>{{ $cust->name }}</option>
                    @endforeach
                  </select>
                </div>

                <div class="crf-f">
                  <label for="group_id">Customer group</label>
                  <select name="group_id" id="group_id" class="form-control">
                    <option value="">-- Select Group --</option>
                    @foreach($customerGroups as $groups)
                      <option value="{{ $groups->id }}" {{ ($group_id ?? '') == $groups->id ? 'selected' : '' }}>{{ $groups->name }}</option>
                    @endforeach
                  </select>
                </div>

                <div class="crf-f">
                  <label for="user_id">Collected by</label>
                  <select class="form-control" name="user_id" id="user_id">
                    <option value="">All</option>
                    @foreach($user as $use)
                      <option value="{{ $use->id }}" {{ (isset($user_id) && $user_id == $use->id) ? 'selected' : '' }}>{{ $use->name }}</option>
                    @endforeach
                  </select>
                </div>

                <div class="crf-f">
                  <label for="salesman_id">Sales executive</label>
                  <select class="form-control" name="salesman_id" id="salesman_id">
                    <option value="">All</option>
                    @foreach($salesman as $use)
                      <option value="{{ $use->id }}" {{ ($salesman_id ?? '') == $use->id ? 'selected' : '' }}>{{ $use->name }}</option>
                    @endforeach
                  </select>
                </div>

                <div class="crf-f">
                  <label for="date_filter_type">Date by</label>
                  <select name="date_filter_type" id="date_filter_type" class="form-control">
                    <option value="created_at" {{ ($date_filter_type ?? 'created_at') == 'created_at' ? 'selected' : '' }}>Created date</option>
                    <option value="in_date" {{ ($date_filter_type ?? '') == 'in_date' ? 'selected' : '' }}>Receipt date</option>
                  </select>
                </div>

                <div class="crf-f wide">
                  <label>From – To</label>
                  <div class="crf-dates">
                    <input type="date" name="from_date" class="form-control" value="{{ request('from_date') }}" aria-label="From date">
                    <input type="date" name="to_date" class="form-control" value="{{ request('to_date') }}" aria-label="To date">
                  </div>
                </div>

                <div class="crf-f">
                  <label for="payment_type">Collection type</label>
                  <select name="payment_type" id="payment_type" class="form-control">
                    <option value="All" {{ ($payment_type ?? '') == 'All' ? 'selected' : '' }}>All</option>
                    <option value="Cash" {{ ($payment_type ?? '') == 'Cash' ? 'selected' : '' }}>Cash</option>
                    <option value="Cheque" {{ ($payment_type ?? '') == 'Cheque' ? 'selected' : '' }}>Cheque</option>
                    <option value="Transfer" {{ ($payment_type ?? '') == 'Transfer' ? 'selected' : '' }}>Transfer</option>
                    <option value="Card" {{ ($payment_type ?? '') == 'Card' ? 'selected' : '' }}>Card</option>
                  </select>
                </div>

                <div class="crf-f">
                  <label for="status">Status</label>
                  <select name="status" id="status" class="form-control">
                    <option value="">All</option>
                    <option value="0" {{ ($status ?? '') === '0' ? 'selected' : '' }}>Cancel</option>
                    <option value="1" {{ ($status ?? '') === '1' ? 'selected' : '' }}>Pending</option>
                    <option value="2" {{ ($status ?? '') === '2' ? 'selected' : '' }}>Complete</option>
                  </select>
                </div>

                <div class="crf-f">
                  <label for="is_advance">Advance</label>
                  <select name="is_advance" id="is_advance" class="form-control">
                    <option value="">All</option>
                    <option value="1" {{ request('is_advance') === '1' ? 'selected' : '' }}>Yes</option>
                    <option value="0" {{ request('is_advance') === '0' ? 'selected' : '' }}>No</option>
                  </select>
                </div>

                <div class="crf-f">
                  <label for="country_filter">Country</label>
                  <select name="country_filter" id="country_filter" class="form-control">
                    <option value="all" {{ request('country_filter', 'all') == 'all' ? 'selected' : '' }}>All countries</option>
                    <option value="default" {{ request('country_filter') == 'default' ? 'selected' : '' }}>Default country</option>
                    <option value="other" {{ request('country_filter') == 'other' ? 'selected' : '' }}>Other countries</option>
                  </select>
                </div>
              </div>

              <div class="crf-actions">
                <button type="submit" class="crf-btn primary submit">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                  Get report
                </button>
                <a class="crf-btn" href="{{ url('payment-collection-report') }}">Reset</a>
                <button type="button" class="crf-btn excel" id="myexel" onclick="exportTableToExcel('value-table', 'Collection Report')">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M9 13l4 4M13 13l-4 4"/></svg>
                  Export
                </button>
                <span class="crf-note" id="crf-note">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
                  A receipt number finds that receipt only — the other filters are ignored.
                </span>
              </div>
            </div>
          </form>

          @if(!$hasFilter)
            <div class="crf-empty">Choose at least one filter and press <b>Get report</b>.</div>
          @endif
          @if($message = Session::get('success'))
            <div class="alert alert-success"><p>{{ $message }}</p></div>
          @endif

                  <div class="table-responsive">
                 <table class="table table-hover" id="value-table">
                      <thead>
                        <tr>
                            <th onclick="sortTable(0)" style="cursor:pointer;">Date ▲</th>
                            <th>Receipt No</th>
                   
                            <th> Name </th>
                            <th>Collected By</th>
                        
                             <th>Collection Type</th>
                             <th>Is Advance</th>
                           <th style="text-align: right;">Amount</th>
                           <th style="text-align: right;">Round off</th>
                           <th style="text-align: right;">Total</th>
                            <th>Cheque Date</th>
                            <th>Cheque No</th>
                           <th>Status</th>
                          <th>Action</th>
                          <!-- <th></th> -->
                        </tr>
                        <!-- test -->
                      </thead>
                      <tbody>
                      @php
    $sum_net_amount = 0;
    $sum_round_off = 0;
    $sum_total = 0;
@endphp
           

                        @php
    $sum_net_amount = 0;
    $sum_round_off = 0;
    $sum_total = 0;
@endphp

@foreach($combined as $item)
  @if($item->status != 0)
    @php
        $sum_net_amount += $item->net_amount;
        $sum_total += $item->total_amount ?? $item->amount;
        $sum_round_off += $item->round_off ?? 0;
    @endphp
@endif

    <tr>
        <td class="name">{{ sys_date($item->in_date) }}</td>
        <td class="name">{{ $item->voucher_no ?? $item->invoice_no }}</td>
     
        <td class="name">
            @if($item->source == 'results')
            @if($item->account_type == 'Employee')
              {{ $item->employee->name ?? '' }}
                @else
                  @foreach($item->customer as $cust){{ $cust->name ?? '' }}@endforeach
                @endif
            @elseif($item->source == 'customerGroup')
                @foreach($item->customergroup as $cust){{ $cust->name ?? ''  }}@endforeach
            @elseif($item->source == 'customerGroupCustomer')
                @foreach($item->customer as $cust){{ $cust->name ?? '' }}@endforeach
            @elseif($item->source == 'supplierRefund')
                {{ $item->supplier->name ?? '' }} <span class="badge badge-info">Supplier</span>
            @endif
        </td>
        <td class="name">@foreach($item->user as $user){{ $user->name ?? '' }}@endforeach</td>
    
        <td class="name">{{ $item->source == 'supplierRefund' ? 'Supplier Refund - ' . $item->collection_type : $item->collection_type }}</td>
        <td class="name">
    @if($item->source == 'customerGroup' || $item->source == 'customerGroupCustomer')
        {{ $item->isadvanceAmount == 1 ? 'Yes' : 'No' }}
    @else
        No
    @endif
</td>
        <td class="name" style="text-align: right;">{{ number_format($item->net_amount,$currencyDecimals) }}</td>
        <td class="name" style="text-align: right;">{{ number_format($item->round_off ?? '0.00', $currencyDecimals) }}</td>
        <td class="name" style="text-align: right;">{{ number_format($item->total_amount ?? $item->amount, $currencyDecimals) }}</td>
        <td class="name"> {{ sys_date($item->cheque_date) }}</td>
        <td class="name">{{ $item->cheque_no }}</td>

        
        <td class="name">
            @if($item->source == 'results')
                @if($item->status == 0)
                   <span class="crf-pill c">Cancel</span>
                   @elseif($item->status == 1)
                   <span class="crf-pill p">Pending</span>
                @else
                   <span class="crf-pill d">Complete</span>
                @endif
            @endif

               @if($item->source == 'customerGroupCustomer')
    @if($item->status == 0)
        <span class="crf-pill c">Cancel</span>
    @elseif($item->status == 1)
        <span class="crf-pill p">Pending</span>
    @elseif($item->status == 2)
        <span class="crf-pill d">Complete</span>
    @endif
@endif
               @if($item->source == 'supplierRefund')
    @if($item->status == 0)
        <span class="crf-pill c">Cancel</span>
    @else
        <span class="crf-pill d">Complete</span>
    @endif
@endif
               @if($item->source == 'customerGroup')
    @if($item->status == 0)
        <span class="crf-pill c">Cancel</span>
    @elseif($item->status == 1)
        <span class="crf-pill p">Pending</span>
    @elseif($item->status == 2)
        <span class="crf-pill d">Complete</span>
    @endif
@endif

        </td>
        
            <td>
 <div class="dropdown">
  <button class="btn btn-sm btn-light dropdown-toggle" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
    &#9776;
  </button>
  <div class="dropdown-menu dropdown-menu-right">
    @if($item->source == 'results')
      <a class="dropdown-item" href="{{ url('payment-collection/'.$item->id.'/view') }}">View</a>
      <a class="dropdown-item loggle-btn" 
   href="#" 
   data-id="{{ $item->id }}" 
   data-invoice="{{ $item->invoice_no }}"
   data-source="{{ $item->source }}">
   Audit Log
</a>

      <a class="dropdown-item" href="{{ url('payment-collection/'.$item->id.'/print') }}" target="_blank">Print</a>

    @elseif($item->source == 'customerGroup')
      <a class="dropdown-item" href="{{ url('payment-collection/group/'.$item->id.'/view') }}" target="_blank">View</a>
<a class="dropdown-item loggle-btn" 
   href="#" 
   data-id="{{ $item->id }}" 
   data-invoice="{{ $item->invoice_no }}"
   data-source="{{ $item->source }}">
   Audit Log
</a>
      <a class="dropdown-item" href="{{ url('payment-collection/'.$item->id.'/print-group') }}" target="_blank">Print</a>

    @elseif($item->source == 'customerGroupCustomer')
      <a class="dropdown-item" href="{{ url('payment-collection/group/'.$item->id.'/view') }}" target="_blank">View</a>
<a class="dropdown-item loggle-btn" 
   href="#" 
   data-id="{{ $item->id }}" 
   data-invoice="{{ $item->invoice_no }}"
   data-source="{{ $item->source }}">
   Audit Log
</a>
      <a class="dropdown-item" href="{{ url('payment-collection/'.$item->id.'/print-customer') }}" target="_blank">Print</a>

    @elseif($item->source == 'supplierRefund')
      <a class="dropdown-item" href="{{ route('supplier-refund.view', $item->id) }}" target="_blank">View</a>
      <a class="dropdown-item" href="{{ route('supplier-refund.print', $item->id) }}" target="_blank">Print</a>
    @endif
  </div>
</div>

</td>

    </tr>
@endforeach

                        <tr style="font-weight: bold; background-color: #f0f0f0;">
    <td colspan="6" class="text-right">Total:</td>
    <td style="text-align: right;">{{ number_format($sum_net_amount, $currencyDecimals) }}</td>
    <td style="text-align: right;">{{ number_format($sum_round_off, $currencyDecimals) }}</td>
    <td style="text-align: right;">{{ number_format($sum_total, $currencyDecimals) }}</td>
    <td colspan="2"></td>
</tr>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>
            </div>
            </div>
           
            

            <!-- Audit Log Modal -->
<div class="modal fade" id="auditLogModal" tabindex="-1" role="dialog" aria-labelledby="auditLogModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Audit Log (Cancel Details)</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span>&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <table class="table table-bordered table-sm">
          <thead>
            <tr>
              <th>Reference No</th>
              <th>Remarks</th>
              <th>Internal Remarks</th>
              <th>Program</th>
              <th>User</th>
              <th>Date</th>
              <th>Time</th>
            </tr>
          </thead>
          <tbody id="auditLogBody">
            <tr><td colspan="7" class="text-center">Loading...</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
@endsection
@section('script')
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
<script>
$(document).ready(function() {

    $('#receipt_no').select2({
        placeholder: "Search Receipt No",
        allowClear: true,
        minimumInputLength: 3,
        ajax: {
            url: "{{ url('search-receipt-no') }}",
            dataType: 'json',
            delay: 250,
            data: function(params) {
                return {
                    search: params.term
                };
            },
            processResults: function(data) {
                return {
                    results: data
                };
            },
            cache: true
        }
    });

    @if(request('receipt_no'))
        var option = new Option(
            "{{ request('receipt_no') }}",
            "{{ request('receipt_no') }}",
            true,
            true
        );

        $('#receipt_no').append(option).trigger('change');
    @endif

});
</script>
<script>
function sortTable(colIndex) {
    let table = document.getElementById("value-table");
    let rows = Array.from(table.rows).slice(1); // skip header
    let asc = table.getAttribute("data-sort-dir") !== "asc";
    table.setAttribute("data-sort-dir", asc ? "asc" : "desc");

    rows.sort((a, b) => {
        let dateA = new Date(a.cells[colIndex].innerText);
        let dateB = new Date(b.cells[colIndex].innerText);
        return asc ? dateA - dateB : dateB - dateA;
    });

    rows.forEach(row => table.appendChild(row));
}
</script>
<script>

    function exportTableToExcel(tableID, reportName) {
    // Get the table element by ID
    let table = document.getElementById(tableID);

    // Clone the table to avoid altering the original table in the DOM
    let clonedTable = table.cloneNode(true);

    // Find the "Action" column index by matching the header text
    let actionColIndex = -1;
    const headerCells = clonedTable.rows[0].cells;

    for (let i = 0; i < headerCells.length; i++) {
        if (headerCells[i].innerText.trim().toLowerCase() === 'action') {
            actionColIndex = i;
            break;
        }
    }

    // Remove the "Action" column if it exists
    if (actionColIndex !== -1) {
        for (let row of clonedTable.rows) {
            if (actionColIndex < row.cells.length) {
                row.deleteCell(actionColIndex);
            }
        }
    } else {
        console.warn("Action column not found. No column removed.");
    }

    // Style headers and right-align "Total" and "Grand Total" columns
    for (let header of clonedTable.rows[0].cells) {
        header.style.fontWeight = 'bold'; // Make headers bold
    }

    // Iterate over rows to style the "Total" and "Grand Total" cells
    for (let row of clonedTable.rows) {
        for (let cell of row.cells) {
            // Align "Total" and "Grand Total" cells to the right and bold them
            if (cell.innerText.toLowerCase().includes('total') || cell.innerText.toLowerCase().includes('grand total')) {
                cell.style.textAlign = 'right'; // Align text to the right
                cell.style.fontWeight = 'bold'; // Make bold
            }
        }
    }

    // Convert the styled cloned table to a workbook
    let workbook = XLSX.utils.table_to_book(clonedTable, { sheet: "Sheet 1" });

    // Use the report name as the filename for the Excel file
    XLSX.writeFile(workbook, `${reportName}.xlsx`);
}

    </script>
    <script>
    $(document).ready(function() {
        $('#group_id').select2({
            placeholder: "-- Select Group --",
            allowClear: true
        });

        $('#customer_id').select2({
            placeholder: "-- Select Customer --",
            allowClear: true
        });

        // a receipt number overrides every other filter (server side): say so
        function crfNote() { $('#crf-note').toggleClass('on', !!$('#receipt_no').val()); }
        $('#receipt_no').on('change', crfNote);
        crfNote();
    });
</script>
<script>
$(document).on('click', '.loggle-btn', function (e) {
    e.preventDefault();
    const id = $(this).data('id');

    $('#auditLogModal').modal('show');
    $('#auditLogBody').html('<tr><td colspan="7" class="text-center">Loading...</td></tr>');

    $.get(`{{ url('get-audit-logs') }}/${id}`, function (data) {
        if (data.length > 0) {
            let html = '';
            data.forEach(log => {
                html += `
                    <tr>
                        <td>${log.reference_no}</td>
                        <td>${log.remarks}</td>
                        <td>${log.internal_remarks}</td>
                        <td>${log.program}</td>
                        <td>${log.user?.name ?? 'N/A'}</td>
                        <td>${log.date}</td>
                        <td>${log.time}</td>
                    </tr>`;
            });
            $('#auditLogBody').html(html);
        } else {
            $('#auditLogBody').html('<tr><td colspan="7" class="text-center">No audit logs found.</td></tr>');
        }
    });
});


</script>
@endsection
