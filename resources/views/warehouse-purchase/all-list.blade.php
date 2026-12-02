@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Purchase Cancel</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ url('warehouse-purchase/list') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     
                    
@if($message = Session::get('success'))
<div class="alert alert-sucess">
  <p>{{$message}}</p>
</div>
@endif

 
                 
                  <p class="card-description">
                
                  </p>
                  <div class="table-responsive">
                    <table class="table table-hover" id="value-table" style="table-layout: fixed; width: 100%;">
                      <thead>
                        <tr>
                   
                          <th style="width: 9%;">Date</th>
                          <th style="width: 11%;">Purchase No</th>
                         <th style="width: 10%;">Reference  No</th>
                          <th style="width: 19%;">Supplier</th>
                          <th style="width: 28%;">Narration</th>
                          <th style="width: 9%; text-align: right;">Total</th>
                          <th style="width: 7%;">Status</th>
                          <th style="width: 7%;">Action</th>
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
           <div class="modal fade" id="cancelReasonModal" tabindex="-1" role="dialog" aria-labelledby="cancelModalLabel" aria-hidden="true">
  <div class="modal-dialog custom-modal-width" role="document">
  <form method="POST" id="cancelForm">
  @csrf
  <input type="hidden" name="invoice_no" id="cancel_invoice_no">
  <input type="hidden" name="cancel_reason" id="cancel_reason">
  <input type="hidden" name="idempotency_token" id="cancel_idempotency_token">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="cancelModalLabel">Cancel Purchase</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button>
        </div>
   
        <div class="modal-body">
               <div class="form-group">
    <label>Cancel Date <span style="color:red">*</span></label>
    <input type="date" name="in_date" id="cancel_date" class="form-control" required Readonly>
</div>
          <div class="form-group">
            <label for="cancel_reason">Reason for Cancellation <span style="color:red">*</span></label>
            <textarea name="cancel_reason" id="cancel_reason" class="form-control" required></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" id="cancelSubmitBtn" class="btn btn-danger">Submit</button>
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
        </div>
      </div>
    </form>
  </div>
</div> 

<!-- Audit Log Modal -->
<div class="modal fade" id="auditLogModal" tabindex="-1" role="dialog" aria-labelledby="auditLogLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="auditLogLabel">Audit Log - Cancel Reason</h5>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
      </div>
      <div class="modal-body" id="auditLogContent">
        <p>Loading...</p>
      </div>
    </div>
  </div>
</div>
@endsection
@section('script')
<script>
$(document).ready(function() {
    $('#value-table').DataTable({
        processing: true,
        serverSide: true,
        autoWidth: false,
        ajax: {
            url: "{{ url('warehouse-purchase/all-list') }}",
            type: 'GET',
            data: function(d) {
                d.store_id = '{{ auth()->user()->store_id ?? '' }}'; // Add store filter if needed
            }
        },
        columns: [
            { data: 0, name: 'in_date' },
            { data: 1, name: 'invoice_no' },
            { data: 2, name: 'ref_no' },
            { data: 3, name: 'supplier_id',
              render: function (data) {
                  const safe = data || '';
                  return '<div class="text-truncate" style="width:100%;" title="' + safe + '">' + safe + '</div>';
              }
            },
            { data: 4, name: 'narration',
              render: function (data) {
                  // Fills the Narration column's actual width (see the th
                  // width % and table-layout:fixed above), ellipsis-truncated
                  // with the full text available via the native browser
                  // tooltip on hover - same pattern used on the purchase
                  // return list.
                  const safe = data || '';
                  return '<div class="text-truncate" style="width:100%;" title="' + safe + '">' + safe + '</div>';
              }
            },
            { data: 5, name: 'grand_total', className: 'text-right' },
            { data: 6, name: 'status' },
            { data: 7, name: 'action', orderable: false, searchable: false }
        ],
        order: [[0, 'desc']],
        language: {
            processing: '<div class="spinner-border text-primary" role="status"><span class="sr-only">Loading...</span></div>'
        },
        drawCallback: function() {
            // Re-initialize dropdowns if needed
        }
    });
});

// Your existing functions remain the same
function confirmDelete() {
    return confirm('Are you sure you want to delete this invoice? This action cannot be undone.');
}

function showAuditLog(purchaseId) {
    const baseUrl = "{{ url('/') }}";
    const url = `${baseUrl}/warehouse-purchase/audit-log/${purchaseId}`;

    fetch(url)
        .then(res => res.json())
        .then(data => {
            let html = '';

            if (data.success && data.logs.length > 0) {
                html += `
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>Reference No</th>
                                    <th>Reason</th>
                                    <th>Internal Remarks</th>
                                    <th>User</th>
                                    <th>Date</th>
                                    <th>Time</th>
                                </tr>
                            </thead>
                            <tbody>`;

                data.logs.forEach(log => {
                    html += `
                        <tr>
                            <td>${log.reference_no}</td>
                            <td>${log.remarks}</td>
                            <td>${log.internal_remarks}</td>
                            <td>${log.user}</td>
                            <td>${log.date}</td>
                            <td>${log.time}</td>
                        </tr>`;
                });

                html += `
                            </tbody>
                        </table>
                    </div>`;
            } else {
                html = '<p>No audit logs found for this purchase.</p>';
            }

            $('#auditLogContent').html(html);
            $('#auditLogModal').modal('show');
        })
        .catch(err => {
            console.error(err);
            $('#auditLogContent').html('<p>Error loading audit log.</p>');
            $('#auditLogModal').modal('show');
        });
}

// Generates a fresh UUID v4 per cancel attempt — this is what backs the
// idempotency_tokens guard server-side. A crypto-backed UUID is used when
// available, with a fallback for older browsers.
function generateIdempotencyToken() {
    if (window.crypto && typeof window.crypto.randomUUID === 'function') {
        return window.crypto.randomUUID();
    }
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
        const r = Math.random() * 16 | 0;
        const v = c === 'x' ? r : (r & 0x3 | 0x8);
        return v.toString(16);
    });
}

function openCancelModal(purchaseId, invoiceNo, inDate) {
    const baseUrl = "{{ url('/') }}";

    $.ajax({
        url: `${baseUrl}/warehouse-purchase/check-payment/${purchaseId}`,
        type: 'GET',
        success: function(response) {
            if (response.can_cancel) {
                $('#cancel_invoice_no').val(invoiceNo);
                $('#cancel_reason').val('');
                $('#cancel_date').val(inDate);

                // Fresh token per modal open — must NOT be reused across
                // opens/clicks, or a legitimate second cancellation later
                // in the session would get silently blocked as a "duplicate".
                $('#cancel_idempotency_token').val(generateIdempotencyToken());

                // Re-enable the submit button in case a previous attempt
                // on this same modal instance left it disabled.
                $('#cancelSubmitBtn').prop('disabled', false).text('Submit');

                let url = `${baseUrl}/warhouse-purchase/cancel/${purchaseId}`;
                $('#cancelForm').attr('action', url);

                $('#cancelReasonModal').modal('show');
            } else {
                alert(response.message || 'Payment is done, Cannot Cancel');
            }
        },
        error: function(xhr) {
            console.error(xhr.responseText);
            alert('Error checking payment. Please try again.');
        }
    });
}

// Disable the submit button the instant it's clicked, so a fast double-click
// can't fire two POSTs before the first one even reaches the server. The
// idempotency_token guard on the backend is the real safety net; this is
// just the first line of defense.
$(document).on('submit', '#cancelForm', function() {
    $('#cancelSubmitBtn').prop('disabled', true).text('Submitting...');
});
</script>
@endsection