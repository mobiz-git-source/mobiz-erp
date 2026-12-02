@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
    th.sortable {
        cursor: pointer;
        text-decoration: underline;
    }
    .btn-cancel {
        background-color: #dc3545;
        color: white;
        border: none;
        padding: 2px 8px;
        border-radius: 3px;
        cursor: pointer;
        font-size: 12px;
    }
    .btn-cancel:hover {
        background-color: #c82333;
    }
    .btn-reverse {
        background-color: #b03407;
        color: #f3f5f6f0;
        border: none;
        padding: 2px 8px;
        border-radius: 3px;
        cursor: pointer;
        font-size: 15px;
    }
    .btn-reverse:hover {
        background-color: #e0a800;
    }
    .action-buttons {
       
        gap: 5px;
    }
    .btn-audit {
    background-color: #17a2b8;
    color: white;
    border: none;
    padding: 2px 8px;
    border-radius: 3px;
    cursor: pointer;
    font-size: 15px;
    margin-right: 5px;
}
.btn-audit:hover {
    background-color: #138496;
}


/* Audit Log Modal Styles */
.audit-log-entry {
    border-left: 3px solid;
    margin-bottom: 15px;
    padding: 10px;
    background: #f8f9fa;
    border-radius: 4px;
}
.audit-log-clearance {
    border-left-color: #28a745;
}
.audit-log-reversal {
    border-left-color: #dc3545;
}
.audit-log-header {
    font-weight: bold;
    margin-bottom: 10px;
    padding-bottom: 5px;
    border-bottom: 1px solid #dee2e6;
}
.badge-clearance {
    background-color: #28a745;
    color: white;
    padding: 3px 8px;
    border-radius: 3px;
    font-size: 11px;
}
.badge-reversal {
    background-color: #dc3545;
    color: white;
    padding: 3px 8px;
    border-radius: 3px;
    font-size: 11px;
}
.audit-log-details {
    font-size: 12px;
    color: #666;
    margin-top: 8px;
    padding-top: 5px;
    border-top: 1px dashed #dee2e6;
    white-space: pre-wrap;
}
.datatable-search-wrapper {
    font-size: 14px;
}

.datatable-label {
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: normal;
    margin-bottom: 0;
}

.datatable-search {
    border: 1px solid #ced4da;
    border-radius: 4px;
    padding: 5px 10px;
    width: 220px;
    height: 35px;
    outline: none;
    transition: border-color 0.2s ease;
}

.datatable-search:focus {
    border-color: #80bdff;
    box-shadow: 0 0 3px rgba(0,123,255,.25);
}
</style>


<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>PDC list</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                  

<!-- ✅ FIXED FILTER FORM -->
<form method="GET" action="{{ route('pdc-list-report') }}" class="row mb-4">

    <div class="col-md-2">
        <label>From Date</label>
        <input type="date" name="from_date" value="{{ $from_date }}" class="form-control">
    </div>

    <div class="col-md-2">
        <label>To Date</label>
        <input type="date" name="to_date" value="{{ $to_date }}" class="form-control">
    </div>

    <div class="col-md-2">
        <label>Date Type</label>
        <select name="date_type" class="form-control">
            <option value="document">Document Date</option>
            <option value="cheque">Cheque Date</option>
        </select>
    </div>
<div class="col-md-2">
    <label>Document No</label>
    <input type="text"
           name="document_no"
           class="form-control"
           value="{{ $documentNo ?? '' }}"
           placeholder="Document No">
</div>
    <div class="col-md-1">
        <label>Status</label>
       <select name="status" class="form-control">
    <option value="" {{ $statusFilter == '' ? 'selected' : '' }}>All</option>
    <option value="cleared" {{ $statusFilter == 'cleared' ? 'selected' : '' }}>Cleared</option>
    <option value="not cleared" {{ $statusFilter == 'not cleared' ? 'selected' : '' }}>Not Cleared</option>
</select>
    </div>

    <div class="col-md-2">
        <label>Type</label>
        <select name="type" class="form-control">
            <option value="">All</option>
            <option value="payment">Only Payment</option>
            <option value="receipt">Only Receipt</option>
        </select>
    </div>

    <div class="col-md-1 d-flex align-items-end">
        <button type="submit" class="btn btn-primary ">Filter</button>
    </div>
 <div class="col-md-1 d-flex align-items-end">
<button class="btn btn-success btn-sm mb-2" onclick="exportTableToExcel('combinedTable', 'CombinedData')" >
    <i class="fas fa-file-excel"></i> Export to Excel
</button>    </div>
</form>
                        
                        @if($message = Session::get('success'))
                        <div class="alert alert-success">
                            <p>{{$message}}</p>
                        </div>
                        @endif
                        
                        @if($message = Session::get('error'))
                        <div class="alert alert-danger">
                            <p>{{$message}}</p>
                        </div>
                        @endif
                        
                        <p class="card-description"></p>
                        <div class="d-flex justify-content-end mb-3">
    
    <div class="datatable-search-wrapper">
        <label class="datatable-label">
            Search:
            <input type="text"
                   id="searchInput"
                   class="datatable-search"
                   placeholder="">
        </label>
    </div>

</div>
                        <div class="table-responsive">
                            
                            
                            
                            {{-- Combined Table --}}
                            @if($combined->isNotEmpty())
                                <table class="table table-bordered table-striped table-sm" id="combinedTable">
                                    <thead>
                                        <tr>
                                            <th>Type</th>
                                            <th>Document No</th>
                                            <th>Document Date</th>
                                            <th>Cheque Date</th>
                                            <th>Cheque No</th>
                                            <th>Party</th>
                                            <th style="text-align: right">Amount</th>
                                            <th>Status</th>
                                            <th>Reference</th>
                                            <th>Cleared On</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($combined->sortBy('document_date') as $index => $row)
                                            <tr id="row_{{ $row['id'] ?? $index }}">
                                                <td>{{ $row['type'] }}</td>
                                                <td>
                                                    <a href="javascript:void(0)" onclick="showAllocations('{{ $row['id'] }}', '{{ $row['invoice_no'] }}')">
                                                        {{ $row['invoice_no'] }}
                                                    </a>
                                                </td>
                                                <td>{{ sys_date($row['document_date']) }}</td>
                                                <td class="cheque-date-{{ $row['id'] ?? $index }}">{{ sys_date($row['cheque_date']) }}</td>
                                                <td>{{ $row['cheque_number'] }}</td>
                                                <td>
    @if($row['type'] == 'Receipt')
        {{ $row['from'] }} {{ $row['customer_or_group'] }}
    @else
        {{ $row['to'] }} {{ $row['customer_or_group'] }}
    @endif
</td>
                                                <td style="text-align: right">{{ number_format($row['amount'], $currencyDecimals?? 2) }}</td>
                                                <td class="status-{{ $row['id'] ?? $index }}">{{ ucfirst($row['status']) }}</td>
                                                <td>{{ $row['reference'] }}</td>
                                                <td class="cleared-on-{{ $row['id'] ?? $index }}"> {{ sys_date($row['cleared_on']) }}</td>
<td class="action-buttons">

    {{-- CLEARED --}}
    @if($row['status'] == 'Cleared')

       

        <button type="button"
        class="btn-reverse"
        onclick="showReversalPopup(
            '{{ $row['id'] }}',
            '{{ $row['type'] }}',
            '{{ $row['invoice_no'] }}',
            '{{ $row['amount'] }}',
            '{{ $row['document_date'] }}'
        )">
    Cancel
</button>

    {{-- REVERSED --}}
    @elseif(!empty($row['reversal_invoice_no']))

        <button type="button"
                class="btn-audit"
                onclick="showAuditLogs('{{ $row['id'] }}', '{{ $row['invoice_no'] }}')">
            <i class="fa fa-history"></i> Audit
        </button>

    @endif

</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @else
                                <div class="alert alert-warning">No records found for the selected filters.</div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Reversal Confirmation Modal -->
<div class="modal fade" id="reversalModal" tabindex="-1" role="dialog">
    <div class="modal-dialog custom-modal-width" role="document">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <h5 class="modal-title">Confirm PDC Realization Cancel</h5>
                <button type="button" class="close" data-bs-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form id="reversalForm" method="POST" action="">
                @csrf
                @method('POST')
                                <input type="hidden" name="idempotency_token" id="reversal_idempotency_token" value="">

                <div class="modal-body">
                   
                    <div class="form-group">
                        <label>Cancel Date <span class="text-danger">*</span></label>
                        <input type="date" name="reversal_date" id="reversal_date" class="form-control" required Readonly>
                    </div>
                    <div class="form-group">
                        <label>Reason for Cancel <span class="text-danger">*</span></label>
                        <textarea name="reversal_reason" id="reversal_reason" class="form-control" rows="3" 
                                  placeholder="Please provide a reason for reversing this PDC realization..." required></textarea>
                    </div>
                    <div class="form-check mt-3">
                        <input type="checkbox" class="form-check-input" id="confirm_reversal_check" required>
                        <label class="form-check-label" for="confirm_reversal_check">
                            I confirm that this Cancel is necessary and understand it will create reversal accounting entries
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-warning" id="confirmReversalBtn" disabled>
                        <i class="fa fa-undo"></i> Confirm Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Error Modal for Reversal Validation -->
<div class="modal fade" id="errorModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">
                    <i class="fa fa-exclamation-circle"></i> Cannot Cancel
                </h5>
                <button type="button" class="close" data-bs-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p id="errorModalMessage" style="font-size: 16px;"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">OK</button>
            </div>
        </div>
    </div>
</div>

<!-- Audit Log Modal -->
<div class="modal fade" id="auditLogModal" tabindex="-1" role="dialog" aria-labelledby="auditLogModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="auditLogModalLabel">Audit Log</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-sm">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <!-- <th>Time</th> -->
                                <th>User</th>
                                <th>Program</th>
                                <th>Reference No</th>
                                <th>Remarks</th>
                                <th>Internal Remarks</th>
                                <th>Cancelled On</th>
                            </tr>
                        </thead>
                        <tbody id="auditLogContent">
                            <tr>
                                <td colspan="7" class="text-center"></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="allocationModal" tabindex="-1" role="dialog" aria-labelledby="allocationModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="allocationModalLabel">Allocations for <span id="allocation_modal_doc_no"></span></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-sm">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Invoice No</th>
                                <th>Invoice Type</th>
                                <th style="text-align: right">Paid Amount</th>
                            </tr>
                        </thead>
                        <tbody id="allocationContent">
                            <tr>
                                <td colspan="4" class="text-center"></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('script')
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
<script>
$(document).ready(function () {

    $("#searchInput").on("keyup", function () {

        let value = $(this).val().toLowerCase();

        $("#combinedTable tbody tr").filter(function () {

            $(this).toggle(
                $(this).text().toLowerCase().indexOf(value) > -1
            );

        });

    });

});
</script>
<script>
document.addEventListener("DOMContentLoaded", function () {
    const getCellValue = (tr, idx) => tr.children[idx].innerText || tr.children[idx].textContent;

    const comparer = (idx, asc) => (a, b) => {
        let v1 = getCellValue(a, idx);
        let v2 = getCellValue(b, idx);

        let d1 = new Date(v1);
        let d2 = new Date(v2);
        if (!isNaN(d1) && !isNaN(d2)) {
            return (d1 - d2) * (asc ? 1 : -1);
        }

        return v1.localeCompare(v2, '', { numeric: true }) * (asc ? 1 : -1);
    };

    document.querySelectorAll("th.sortable").forEach(th => {
        let ascending = true;
        th.addEventListener("click", function () {
            const table = th.closest("table");
            Array.from(table.querySelectorAll("tbody > tr"))
                .sort(comparer(th.dataset.column, ascending = !ascending))
                .forEach(tr => table.querySelector("tbody").appendChild(tr));
        });
    });
});

function exportTableToExcel(tableID, filename = '') {
    let dataType = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet;charset=UTF-8';
    let table = document.getElementById(tableID);
    let wb = XLSX.utils.table_to_book(table, { sheet: "Sheet1" });
    XLSX.writeFile(wb, filename ? filename + '.xlsx' : 'export.xlsx');
}

function showReversalPopup(id, type, invoiceNo, amount, documentDate) {
    let baseUrl = "{{ url('/') }}";
    let checkUrl = `${baseUrl}/bank-reconciliation/${id}/check-reversal`;
    
    // Generate UUID for idempotency
    function generateUUID() {
        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
            var r = Math.random() * 16 | 0;
            var v = c === 'x' ? r : (r & 0x3 | 0x8);
            return v.toString(16);
        });
    }
    
    // Show loading state on the button
    let $btn = $('.btn-reverse[onclick*="' + id + '"]');
    let originalText = $btn.html();
    $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Checking...');
    
    // First, check if reversal is allowed
    $.ajax({
        url: checkUrl,
        type: "GET",
        dataType: "json",
        success: function(response) {
            // Reset button
            $btn.prop('disabled', false).html(originalText);
            
            if (response.success) {
                // If reversal is allowed, show the modal
                let actionUrl = `${baseUrl}/bank-reconciliation/${id}/reversal`;
                
                $('#reversalForm').attr('action', actionUrl);
                
                // Set modal values
                $('#modal_type').text(type);
                $('#modal_invoice_no').text(invoiceNo);
                $('#modal_amount').text(amount);
                
                // Set document date
                $('#reversal_date').val(documentDate);
                
                // ✅ Set idempotency token
                $('#reversal_idempotency_token').val(generateUUID());
                
                // Reset checkbox and button state
                $('#confirm_reversal_check').prop('checked', false);
                $('#confirmReversalBtn').prop('disabled', true);
                $('#reversal_reason').val('');
                
                // Show modal
                $('#reversalModal').modal('show');
            } else {
                // Show error message using Bootstrap modal
                $('#errorModalMessage').text(response.message);
                $('#errorModal').modal('show');
            }
        },
        error: function(xhr, status, error) {
            // Reset button
            $btn.prop('disabled', false).html(originalText);
            
            console.error('Error checking reversal:', error);
            console.log('Response:', xhr.responseText);
            
            // Show error using Bootstrap modal
            let errorMessage = 'An error occurred while checking the transaction. Please try again.';
            
            // Try to get error message from response
            try {
                let response = JSON.parse(xhr.responseText);
                if (response.message) {
                    errorMessage = response.message;
                }
            } catch(e) {
                // If response is not JSON, use default message
            }
            
            $('#errorModalMessage').text(errorMessage);
            $('#errorModal').modal('show');
        }
    });
}

function showAuditLogs(id, invoiceNo) {
    if (!id) {
        alert('Invalid transaction ID');
        return;
    }
    
    let baseUrl = "{{ url('/') }}";
    let url = `${baseUrl}/bank-reconciliation/${id}/audit-logs`;
    
    // Show modal with loading state
    $('#auditLogModal').modal('show');
$('#auditLogContent').html(`
    <tr>
        <td colspan="7" class="text-center">
            <i class="fa fa-spinner fa-spin"></i> Loading...
        </td>
    </tr>
`);    
    $.ajax({
        url: url,
        type: "GET",
        dataType: "json",
       success: function(response) {
    if (response.success && response.data.length > 0) {

        let rows = '';

        response.data.forEach(function(log) {

            rows += `
                <tr>
                    <td>${log.date.split(' ')[0]}</td>
                   
                    <td>${log.user ? log.user.name : 'N/A'}</td>
                    <td>${log.program}</td>
                    <td>${log.reference_no}</td>
                    <td>${log.remarks ?? ''}</td>
                    <td>${log.internal_remarks ?? ''}</td>
                <td>${log.created_at ? new Date(log.created_at).toISOString().split('T')[0] : ''}</td>
                    
                </tr>
            `;
        });

        $('#auditLogContent').html(rows);

    } else {
        $('#auditLogContent').html(`
            <tr>
                <td colspan="7" class="text-center text-muted">
                    No audit logs found
                </td>
            </tr>
        `);
    }
},
        error: function(xhr, status, error) {
            console.log('Error:', xhr.responseText);
            $('#auditLogContent').html(`
                <div class="alert alert-danger">
                    <i class="fa fa-exclamation-triangle"></i> Error loading audit logs: ${error}<br>
                    Please check if the transaction ID is valid.
                </div>
            `);
        }
    });
}

function showAllocations(id, docNo) {
    if (!id) {
        alert('Invalid transaction ID');
        return;
    }

    let baseUrl = "{{ url('/') }}";
    let url = `${baseUrl}/bank-reconciliation/${id}/allocations`;

    $('#allocation_modal_doc_no').text(docNo);
    $('#allocationModal').modal('show');
    $('#allocationContent').html(`
        <tr>
            <td colspan="4" class="text-center">
                <i class="fa fa-spinner fa-spin"></i> Loading...
            </td>
        </tr>
    `);

    $.ajax({
        url: url,
        type: "GET",
        dataType: "json",
        success: function (response) {
            if (response.success && response.data.length > 0) {
                let rows = '';
                response.data.forEach(function (alloc) {
                    rows += `
                        <tr>
                            <td>${alloc.invoice_date ?? ''}</td>
                            <td>${alloc.invoice_no ?? ''}</td>
                            <td>${alloc.invoice_type ?? ''}</td>
                            <td style="text-align: right">${alloc.paid_amount !== undefined && alloc.paid_amount !== null ? Number(alloc.paid_amount).toFixed(2) : ''}</td>
                        </tr>
                    `;
                });
                $('#allocationContent').html(rows);
            } else {
                $('#allocationContent').html(`
                    <tr>
                        <td colspan="4" class="text-center text-muted">
                            ${response.message ?? 'No allocations found'}
                        </td>
                    </tr>
                `);
            }
        },
        error: function (xhr, status, error) {
            console.log('Error:', xhr.responseText);
            $('#allocationContent').html(`
                <tr>
                    <td colspan="4" class="text-center text-danger">
                        Error loading allocations: ${error}
                    </td>
                </tr>
            `);
        }
    });
}
// Enable confirm button when checkbox is checked
$(document).ready(function () {
    $('#confirm_reversal_check').on('change', function() {
        $('#confirmReversalBtn').prop('disabled', !$(this).is(':checked'));
    });
    
    // Prevent double submit
    $('#reversalForm').on('submit', function () {
        let $btn = $('#confirmReversalBtn');
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Processing...');
    });
});
</script>
@endsection