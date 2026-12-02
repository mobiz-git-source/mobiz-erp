@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>POS</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ url('pos-sales/create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     
                    
@if($message = Session::get('success'))
<div class="alert alert-sucess">
  <p>{{$message}}</p>
</div>
@endif
<!-- id="value-table" -->
                 
                  <p class="card-description">
                
                  </p>
                  <div class="table-responsive">
                    <table class="table table-hover" id="value-table">
                      <thead>
                        <tr>
                   
                          <th>Date</th>
                          <th>Invoice No</th>
                          <th>Mode</th>
                          <th>Type</th>
                          <th>Name</th>
                          <th>Receipt No</th>
                          <th style="text-align:right">Bank Charge</th>
                          <th style="text-align:right">Total</th>
                          <th style="text-align:right">Paid Amount</th>
                          <th>Status</th>
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody>
                        <!-- Rows are loaded via AJAX by DataTables (see script below) -->
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>
            </div>
            </div>
            <!-- Cancel Reason Modal -->
<div class="modal fade" id="cancelReasonModal" tabindex="-1" role="dialog" aria-labelledby="cancelReasonModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="cancelReasonModalLabel">Cancel POS Sale</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="cancelForm" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label for="cancel_reason">Reason for Cancellation *</label>
                        <textarea class="form-control" id="cancel_reason" name="cancel_reason" rows="4" placeholder="Enter reason for cancellation..." required></textarea>
                        <small class="form-text text-muted">Please provide a detailed reason for cancelling this sale.</small>
                    </div>
                    <div class="form-group">
                        <label>Invoice No:</label>
                        <p class="font-weight-bold" id="modalInvoiceNo"></p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-danger">Confirm Cancellation</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Audit Log Modal -->
<div class="modal fade" id="auditLogModal" tabindex="-1" role="dialog" aria-labelledby="auditLogModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="auditLogModalLabel">Audit Log Details</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div id="auditLogContent">
                    <!-- Audit log content will be loaded here -->
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
            
@endsection
@section('script')
<script>
    $(document).ready(function () {

        // Server-side DataTable: gives the same built-in search box as the
        // Asset Type list, plus AJAX-driven pagination instead of loading
        // every sale up front.
        $('#value-table').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ url('pos-sales/list') }}",
                type: 'GET'
            },
            order: [[0, 'desc']],
            columnDefs: [
                { targets: [10], orderable: false, searchable: false }, // Action column
                {
                    targets: [6, 7, 8], // Bank Charge / Total / Paid Amount
                    createdCell: function (td) {
                        $(td).css('text-align', 'right');
                    }
                }
            ]
        });

        // Cancel button click handler (event-delegated since rows are
        // injected by DataTables via AJAX, not present on initial load)
        $('#value-table').on('click', '.cancel-btn', function() {
            var saleId = $(this).data('id');
            var invoiceNo = $(this).data('invoice');
            
            // Set the form action and invoice details
            $('#cancelForm').attr('action', "{{ url('pos-sales.cancel') }}/" + saleId);
            $('#modalInvoiceNo').text(invoiceNo);
            
            // Show the modal
            $('#cancelReasonModal').modal('show');
        });

        // Audit log button click handler (event-delegated)
        $('#value-table').on('click', '.audit-log-btn', function() {
            var saleId = $(this).data('id');
            
            // Show loading
            $('#auditLogContent').html('<div class="text-center"><div class="spinner-border" role="status"></div><p>Loading audit log...</p></div>');
            
            // Show modal
            $('#auditLogModal').modal('show');
            
            // Load audit log data via AJAX
            $.ajax({
                url: "{{ url('pos-sales/audit-log') }}/" + saleId,
                type: 'GET',
                success: function(response) {
                    $('#auditLogContent').html(response);
                },
                error: function(xhr) {
                    $('#auditLogContent').html('<div class="alert alert-danger">Error loading audit log details.</div>');
                }
            });
        });

        // Form submission handling
        $('#cancelForm').on('submit', function(e) {
            var reason = $('#cancel_reason').val().trim();
            if (!reason) {
                e.preventDefault();
                alert('Please enter a cancellation reason.');
                return false;
            }
            
            // Show loading state
            $('.modal-footer button[type="submit"]').html('<span class="spinner-border spinner-border-sm" role="status"></span> Processing...').prop('disabled', true);
        });
    });
</script>
@endsection
