@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Purchase Return Confirm List</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ url('warehouse-purchase-return/list') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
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
                    <table class="table table-hover" id="value-table">
                      <thead>
                        <tr>
                   
                          <th>Date</th>
                          <th>Purchase No</th>
                        
                          <th>Supplier</th>
                          <th style="text-align: right;">Total</th>
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody>
                      @if(count($purchase))
                        @foreach($purchase as $key=>$purchase)
                        <tr>
                         
                            <td class="name">{{$purchase->in_date}}</td>
                            <td class="name">{{$purchase->invoice_no}}</td>
                          
                            <td class="name">@foreach($purchase->supplier as $sup){{$sup->name}} @endforeach</td>
                          <td class="name" style="text-align: right;">{{ number_format($purchase->grand_total,$currencyDecimals ?? 2) }}</td>
                            <td>
                          
                            <a class="btn btnsmall btn-outline-secondary btn-icon-text" href="{{ url('warehouse-purchase-return.view',$purchase->id) }}"> View</a>
                          <a class="btn btnsmall btn-outline-secondary btn-icon-text" href="{{ url('warehouse-purchase-return.print',$purchase->id) }}"> print</a>
<!-- Cancel Modal -->
<div class="modal fade" id="cancelModal" tabindex="-1" role="dialog" aria-labelledby="cancelModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="cancelModalLabel">Cancel Purchase Return</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="cancelForm" method="POST">
                @csrf
                <div class="modal-body">
                    <p>Are you sure you want to cancel this purchase return?</p>
                    <div class="form-group">
                        <label for="cancel_reason">Cancel Reason <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="cancel_reason" name="cancel_reason" rows="3" 
                                  placeholder="Enter reason for cancellation..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-danger">Confirm Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Audit Log Modal (existing code) -->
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
        <table class="table table-bordered table-sm">
          <thead>
            <tr>
              <th>Date</th>
              <th>Time</th>
              <th>User</th>
              <th>Program</th>
              <th>Reference No</th>
              <th>Remarks</th>
              <th>Internal Remarks</th>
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

<!-- In your action buttons section -->

    <!-- Cancel Button -->
   <!-- Cancel Button -->
<button type="button" class="btn btn-sm btn-outline-danger btn-icon-text cancel-btn" 
        data-id="{{ $purchase->id }}" 
        data-invoice="{{ $purchase->invoice_no }}" 
        data-date="{{ $purchase->in_date }}">
    <i class="bi bi-x-circle"></i> Cancel Return
</button>
    
    <!-- Audit Log Button -->
    <!-- <button type="button" class="btn btn-sm btn-outline-info btn-icon-text loggle-btn" 
            data-id="{{ $purchase->id }}" 
            data-source="purchase_return" 
            data-invoice="{{ $purchase->invoice_no }}">
        <i class="bi bi-clock-history"></i> Audit Log
    </button> -->
                     
                            </td>
                      </tr>
                        @endforeach
                        @else
                        <tr><td colspan="2">Sorry, No Records found!</td></tr>
                        @endif
                      </tbody>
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
$(document).ready(function() {
    let cancelPurchaseId = null;
    
    // Cancel button click - Check payment first
    $(document).on('click', '.cancel-btn', function() {
        cancelPurchaseId = $(this).data('id');
        const invoiceNo = $(this).data('invoice');
        const inDate = $(this).data('date');
        
        // First check if payment is done
        const baseUrl = "{{ url('/') }}";
        
        // Show loading state on button
        const $btn = $(this);
        const originalText = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Checking...');
        
        $.ajax({
            url: `${baseUrl}/warehouse-purchase-return/check-payment/${cancelPurchaseId}`,
            type: 'GET',
            success: function(response) {
                // Re-enable button
                $btn.prop('disabled', false).html(originalText);
                
                if (response.can_cancel) {
                    // No payment done - show cancel modal
                    $('#cancelModalLabel').text('Cancel Purchase Return - ' + invoiceNo);
                    $('#cancel_reason').val('');
                    
                    // Store the purchase ID and date for form submission
                    $('#cancelForm').data('purchase-id', cancelPurchaseId);
                    $('#cancelForm').data('purchase-date', inDate);
                    
                    $('#cancelModal').modal('show');
                } else {
                    // Payment is done - show error message without popup
                    Swal.fire({
                        icon: 'error',
                        title: 'Cannot Cancel',
                        text: 'Payment has been made against this purchase return. Cannot cancel this transaction.',
                        confirmButtonColor: '#d33'
                    });
                }
            },
            error: function(xhr) {
                // Re-enable button
                $btn.prop('disabled', false).html(originalText);
                
                console.error(xhr.responseText);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Error checking payment status. Please try again.',
                    confirmButtonText: 'OK'
                });
            }
        });
    });
    
    // Cancel form submission
    $('#cancelForm').on('submit', function(e) {
        e.preventDefault();
        
        const purchaseId = $(this).data('purchase-id');
        const cancelReason = $('#cancel_reason').val().trim();
        
        if (!purchaseId) {
            alert('Error: No purchase ID selected');
            return;
        }
        
        if (!cancelReason) {
            alert('Please enter a cancel reason');
            return;
        }
        
        // Show loading
        const submitBtn = $(this).find('button[type="submit"]');
        const originalText = submitBtn.html();
        submitBtn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Processing...');
        
        // Send AJAX request
        $.ajax({
            url: '{{ route("warehouse-purchase-return.cancel-with-reason", ":id") }}'.replace(':id', purchaseId),
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                cancel_reason: cancelReason
            },
            success: function(response) {
                if (response.success) {
                    $('#cancelModal').modal('hide');
                    Swal.fire({
                        icon: 'success',
                        title: 'Cancelled!',
                        text: 'Purchase return cancelled successfully!',
                        confirmButtonText: 'OK'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            location.reload();
                        }
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: response.message || 'Failed to cancel purchase return',
                        confirmButtonText: 'OK'
                    });
                    submitBtn.prop('disabled', false).html(originalText);
                }
            },
            error: function(xhr) {
                let errorMessage = 'An error occurred. Please try again.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = xhr.responseJSON.message;
                }
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: errorMessage,
                    confirmButtonText: 'OK'
                });
                submitBtn.prop('disabled', false).html(originalText);
            }
        });
    });
    
    // Reset modal when closed
    $('#cancelModal').on('hidden.bs.modal', function() {
        $('#cancel_reason').val('');
        $('#cancelForm').removeData('purchase-id');
        const submitBtn = $('#cancelForm').find('button[type="submit"]');
        submitBtn.prop('disabled', false).html('Confirm Cancel');
    });
    
    // Existing audit log code (keep as is)
    $(document).on('click', '.loggle-btn', function (e) {
        e.preventDefault();
        const id = $(this).data('id');
        const source = $(this).data('source');
        const invoice = $(this).data('invoice');

        $('#auditLogModal').modal('show');
        $('#auditLogBody').html('<tr><td colspan="7" class="text-center">Loading...</td></tr>');

        $.get(`{{ url('get-audit-logs') }}/${id}?source=${source}&invoice=${invoice}`, function (data) {
            if (data.length === 0) {
                $('#auditLogBody').html('<tr><td colspan="7" class="text-center">No logs found.</td></tr>');
            } else {
                let rows = '';
                data.forEach(item => {
                    rows += `<tr>
                                <td>${item.date}</td>
                                <td>${item.time}</td>
                                <td>${item.user_name}</td>
                                <td>${item.program}</td>
                                <td>${item.reference_no}</td>
                                <td>${item.remarks}</td>
                                <td>${item.internal_remarks}</td>
                             </tr>`;
                });
                $('#auditLogBody').html(rows);
            }
        }).fail(function(xhr, status, error) {
            console.error('Audit log fetch failed:', error);
            $('#auditLogBody').html('<tr><td colspan="7" class="text-danger text-center">Error loading logs.</td></tr>');
        });
    });
});
</script>

<!-- Make sure to include SweetAlert2 CSS and JS in your layout -->
<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- If SweetAlert2 is not available, you can use simple alert instead -->
<!-- Replace Swal.fire with alert if needed -->

<!-- Remove the old openCancelModal function since we're not using it anymore -->
@endsection