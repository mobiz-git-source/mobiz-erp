@extends('layouts.layout')
@section('title', 'Receipt Cancel')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
  a[disabled], a[disabled]:hover {
    pointer-events: none;
    opacity: 0.6;
    cursor: not-allowed;
}



</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Receipt Cancel</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     <div class="row">
                    <div class="col-6 col-md-6 col-sm-6 col-xs-12" >
                             
                    </div>
                    <div class="col-6 col-md-6 col-sm-6 col-xs-12" style="text-align:end;">
                        <button type="button" class="btn btn-primary mb-2" id="myexel" target="_blank" onclick="exportTableToExcel('value-table', 'Collection Report')">
                            <i class="fa fa-file-excel-o"></i> Export
                        </button>
                    </div>
                </div>
                                    @if ($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Validation Error!</strong>
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Error!</strong> {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <strong>Success!</strong> {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif
 
                 
                  <p class="card-description">
                
                  </p>
                  <div class="table-responsive">
                    <table class="table table-hover" id="value-table">
                      <thead>
                        <tr>
                            <th>Date</th>
                            <th> Name </th>
                            <th>Invoice No</th>
                            <th>User</th>
                             <th>Collection Type</th>
                           <th>Amount</th>
                           <th>Round off</th>
                           <th>Total</th>
                              <th>Cheque Date</th>
                            <th>Cheque No</th>
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>
            </div>
            </div>
            <!-- Cancel Confirmation Modal -->
<div class="modal fade" id="cancelModal" tabindex="-1" role="dialog" aria-labelledby="cancelModalLabel" aria-hidden="true">
 <div class="modal-dialog custom-modal-width" role="document">
    <form id="cancelForm" method="POST" action="">
      @csrf
      <input type="hidden" name="idempotency_token" id="cancelFormToken" value="">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="cancelModalLabel">Cancel Receipt</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span>&times;</span>
          </button>
        </div> 
        <div class="modal-body">
          
          <input type="hidden" name="cancel_id" id="cancel_id">
          <input type="hidden" name="invoice_no" id="invoice_no">
          <input type="hidden" name="source" id="cancel_source">
          {{-- ✅ CONFIRMED FIX (2026-08-04, improved 2026-08-05): allocations
               preview, per store owner -- checkReceiptCancellable() no
               longer blocks outright when this receipt's money is allocated
               against real invoices; it now always returns cancellable=true
               plus an `allocations` array so the user can see exactly what
               will be freed up before confirming. Hidden by default; shown
               by showCancelPopup() below only when allocations exist. --}}
          <div id="cancelAllocationsSection" style="display:none;">
            <div class="alert alert-warning d-flex align-items-center mb-2" id="cancelAllocationsMessage">
              <i class="mdi mdi-alert-outline mr-2" style="font-size: 1.2rem;"></i>
              <span></span>
            </div>
            <div class="card mb-3">
              <div class="table-responsive">
                <table class="table table-sm table-striped mb-0" style="font-size: 0.9rem;">
                  <thead style="background-color: #f4f4f8;">
                    <tr>
                      <th class="pl-3">Invoice No</th>
                      <th class="text-right">Invoice Amount</th>
                      <th class="text-right">Currently Paid</th>
                      <th class="text-right pr-3">Allocated From This Receipt</th>
                    </tr>
                  </thead>
                  <tbody id="cancelAllocationsBody"></tbody>
                </table>
              </div>
            </div>
          </div>
          {{-- ✅ CONFIRMED FIX (2026-08-05): clear visual separation before
               the Cancel Date / reason fields, per store owner -- these
               previously ran straight into the allocations table with no
               heading or spacing. --}}
          <hr class="mt-1 mb-3">
          <h6 class="text-muted mb-3" style="letter-spacing: 0.03em; text-transform: uppercase; font-size: 0.8rem;">Cancellation Details</h6>
          <div class="form-group mb-2">
        <label>Cancel Date </label>
        <input type="date" name="in_date" id="cancel_in_date" class="form-control" required Readonly>
    </div>
    <p>Please enter the reason for cancellation:</p>
          <textarea name="cancel_reason" class="form-control" required></textarea>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-danger">Confirm Cancel</button>
        </div>
      </div>
    </form> 
  </div>
</div>

     <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.6.2/js/bootstrap.min.js"></script> 
@endsection
@section('script')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
       var currencyDecimals = {{ $currencyDecimals ?? 2 }};
// Server-side ajax DataTable: search box + pagination are provided by
// DataTables itself; the actual filtering/sorting/paging happens on the
// server (see PaymentCollectionReportController@receiptDatatable), one
// request per page/search/sort change instead of loading everything up front.
$(document).ready(function () {
    $('#value-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('receipt.data') }}",
            type: 'GET'
        },
        order: [[0, 'desc']],
        columns: [
            { data: 'in_date', name: 'in_date' },
            { data: 'customer_name', name: 'customer_name' },
            { data: 'voucher_no', name: 'voucher_no' },
            { data: 'user_name', name: 'user_name' },
            { data: 'collection_type', name: 'collection_type' },
            {
                data: 'net_amount', name: 'net_amount', className: 'text-right',
                render: function (data) { return Number(data ?? 0).toFixed(currencyDecimals); }
            },
            {
                data: 'round_off', name: 'round_off', className: 'text-right',
                render: function (data) { return Number(data ?? 0).toFixed(currencyDecimals); }
            },
            {
                data: 'total_amount', name: 'total_amount', className: 'text-right',
                render: function (data) { return Number(data ?? 0).toFixed(currencyDecimals); }
            },
            { data: 'cheque_date', name: 'cheque_date' },
            { data: 'cheque_no', name: 'cheque_no' },
            {
                data: null,
                orderable: false,
                searchable: false,
                render: function (data, type, row) {
                    return '<a class="btn btn-danger" href="javascript:void(0)" '
                        + 'onclick="showCancelPopup(this, \'' + row.id + '\', \'' + row.voucher_no + '\', \''
                        + row.source + '\', \'' + row.in_date_raw + '\')">Cancel</a>';
                }
            }
        ]
    });
});

// Generates a fresh idempotency token each time the cancel/reversal modal is
// opened. This MUST be regenerated per click, not rendered once by Blade -
// the same modal/form is reused for every row on this page, so a token
// baked in at page-render time would only work for the first submission
// and cause every subsequent legitimate cancel/reversal to be rejected as
// a duplicate.
function generateIdempotencyToken() {
    if (window.crypto && crypto.randomUUID) {
        return crypto.randomUUID();
    }
    // Fallback for older browsers without crypto.randomUUID
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
        let r = Math.random() * 16 | 0;
        let v = c === 'x' ? r : (r & 0x3 | 0x8);
        return v.toString(16);
    });
}

function showCancelPopup(button, id, invoiceNo, source, inDate) {
    if (button.dataset.clicked === "true") return;

    button.dataset.clicked = "true";
    button.disabled = true;

    var originalText = button.innerText;
    button.innerText = "Checking...";

    var baseUrl = "{{ url('/') }}";
    var checkUrl = baseUrl + "/receipt/" + encodeURIComponent(source) + "/" + id + "/check-cancellable";

    fetch(checkUrl)
        .then(response => response.json())
        .then(data => {
            if (data.cancellable) {

                // One cancel route for every receipt type; the server picks
                // cancel vs. reversal from the source and the store's posting.
                document.getElementById('cancelForm').action =
                    baseUrl + "/receipt/" + encodeURIComponent(source) + "/" + id + "/cancel";
                document.getElementById('cancelFormToken').value = generateIdempotencyToken();

                document.getElementById('cancel_id').value = id;
                document.getElementById('invoice_no').value = invoiceNo;
                document.getElementById('cancel_source').value = source;

                // ✅ SET DATE VALUE
                document.getElementById('cancel_in_date').value = inDate;

                // Invoices this receipt will free up (from checkReceiptCancellable()).
                const allocations = data.allocations || [];
                const $section = $('#cancelAllocationsSection');
                const $msgText = $('#cancelAllocationsMessage span');
                const $body = $('#cancelAllocationsBody');

                if (allocations.length > 0) {
                    $msgText.text(data.message || '');
                    let rows = '';
                    allocations.forEach(function (a) {
                        rows += '<tr>'
                            + '<td class="pl-3">' + a.invoice_no + '</td>'
                            + '<td class="text-right">' + Number(a.invoice_amount ?? 0).toFixed(2) + '</td>'
                            + '<td class="text-right">' + Number(a.invoice_paid ?? 0).toFixed(2) + '</td>'
                            + '<td class="text-right pr-3">' + Number(a.allocated_amount ?? 0).toFixed(2) + '</td>'
                            + '</tr>';
                    });
                    $body.html(rows);
                    $section.show();
                } else {
                    $body.empty();
                    $section.hide();
                }

                $('#cancelModal').modal('show');

            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Cannot Cancel Receipt',
                    text: data.message,
                    confirmButtonColor: '#d33',
                });
            }

            button.disabled = false;
            button.innerText = originalText;
            button.dataset.clicked = "false";
        })
        .catch(error => {
            console.error('Error:', error);

            button.disabled = false;
            button.innerText = originalText;
            button.dataset.clicked = "false";
        });
}

// Reset button state when modal is closed
$('#cancelModal').on('hidden.bs.modal', function () {
    // Reset any pending button states if needed
    $('.btn-danger').each(function() {
        if ($(this).data('clicked') === "true") {
            $(this).data('clicked', "false");
            $(this).prop('disabled', false);
            $(this).text('Cancel');
        }
    });
    // ✅ CONFIRMED FIX (2026-08-04): clear the allocations preview so it
    // doesn't flash stale data from a previous row for a split second the
    // next time the modal opens.
    $('#cancelAllocationsSection').hide();
    $('#cancelAllocationsMessage span').text('');
    $('#cancelAllocationsBody').empty();
});

// Prevent multiple form submissions
document.getElementById('cancelForm').addEventListener('submit', function(e) {
    const submitBtn = document.querySelector('#cancelForm button[type="submit"]');
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerText = 'Cancelling...';
    }
});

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
@endsection