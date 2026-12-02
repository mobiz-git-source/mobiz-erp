{{-- resources/views/bank-charge/index.blade.php --}}
@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Bank charges</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('bank-charge.create') }}"><i class="mdi mdi-plus"></i> New bank charge</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                    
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
                    
                    <div class="table-responsive">
                        <table class="table table-hover" id="value-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Invoice No</th>
                                    <th>Ref No</th>
                                    <th>Bank</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if(count($purchase) > 0)
                                    @foreach($purchase as $key => $invoice)
                                    <tr>
                                        <td>{{ \Carbon\Carbon::parse($invoice->invoice_date)->format('d-m-Y') }}</td>
                                        <td>{{ $invoice->invoice_no }}</td>
                                        <td>{{ $invoice->ref_no ?? 'N/A' }}</td>
                                        <td>{{ $invoice->bank->bank_name ?? 'N/A' }}</td>
                                        <td>{{ number_format($invoice->grand_total,$currencyDecimals ?? 2) }}</td>
                                        <td>
                                            @if($invoice->status == 0)
                                                <label class="badge badge-danger">Cancelled</label>
                                            @elseif($invoice->status == 1)
                                                <label class="badge badge-warning">Pending</label>
                                            @elseif($invoice->status == 2)
                                                <label class="badge badge-success">Confirmed</label>
                                            @else
                                                <label class="badge badge-secondary">Unknown</label>
                                            @endif
                                        </td>
                                        <!-- <td>
                                            <a class="btn btnsmall btn-outline-secondary btn-icon-text" href="">
                                                <i class="mdi mdi-eye"></i> View
                                            </a>
                                            <a class="btn btnsmall btn-outline-secondary btn-icon-text" href="" target="_blank">
                                                <i class="mdi mdi-printer"></i> Print
                                            </a>

                                            @if($invoice->status == 1)
                                                <a class="btn btnsmall btn-outline-secondary btn-icon-text" href="">
                                                    <i class="mdi mdi-pencil"></i> Edit
                                                </a>
                                                <button type="button" class="btn btnsmall btn-outline-success btn-icon-text confirm-invoice" 
                                                    data-id="{{ $invoice->id }}" 
                                                    data-invoice="{{ $invoice->invoice_no }}">
                                                    <i class="mdi mdi-check"></i> Confirm
                                                </button>
                                            @endif
                                            
                                            @if($invoice->status == 2)
                                                <button type="button" class="btn btnsmall btn-outline-info btn-icon-text view-payment" 
                                                    data-id="{{ $invoice->id }}">
                                                    <i class="mdi mdi-bank"></i> Payment
                                                </button>
                                            @endif
                                            
                                            <button type="button" class="btn btn-sm btn-outline-info btn-icon-text loggle-btn" 
                                                data-id="{{ $invoice->id }}" 
                                                data-source="bank_invoice" 
                                                data-invoice="{{ $invoice->invoice_no }}">
                                                <i class="bi bi-clock-history"></i> Audit Log
                                            </button>
                                        </td> -->
                                    </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="7" class="text-center">Sorry, No Records found!</td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Confirm Invoice Modal -->
<div class="modal fade" id="confirmInvoiceModal" tabindex="-1" role="dialog" aria-labelledby="confirmInvoiceModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="confirmInvoiceModalLabel">Confirm Bank Charges Invoice</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="confirmInvoiceForm" method="POST" action="">
                @csrf
                <div class="modal-body">
                    <p>Are you sure you want to confirm invoice <strong id="modalInvoiceNo"></strong>?</p>
                    <p class="text-warning"><small>This will post accounting entries and cannot be undone.</small></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Confirm Invoice</button>
                </div>
            </form>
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
                                <th>Time</th>
                                <th>User</th>
                                <th>Program</th>
                                <th>Reference No</th>
                                <th>Remarks</th>
                                <th>Internal Remarks</th>
                            </tr>
                        </thead>
                        <tbody id="auditLogBody">
                            <tr>
                                <td colspan="7" class="text-center">Click on Audit Log button to view details</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Payment Info Modal -->
<div class="modal fade" id="paymentModal" tabindex="-1" role="dialog" aria-labelledby="paymentModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="paymentModalLabel">Payment Information</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="paymentModalBody">
                Loading...
            </div>
        </div>
    </div>
</div>

@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(document).ready(function () {
    // Initialize DataTable with proper options
    if (!$.fn.DataTable.isDataTable('#value-table')) {
        $('#value-table').DataTable({
            "order": [[0, "desc"]],
          
            "language": {
                "emptyTable": "No bank charges records available"
            },
            "columnDefs": [
                { "orderable": false, "targets": 6 } // Disable sorting on action column
            ]
        });
    }
    
    // Confirm invoice button click
    $(document).on('click', '.confirm-invoice', function (e) {
        e.preventDefault();
        const id = $(this).data('id');
        const invoiceNo = $(this).data('invoice');
        
        $('#modalInvoiceNo').text(invoiceNo);
        $('#confirmInvoiceForm').attr('action', '{{ url("bank-charge/confirm") }}/' + id);
        $('#confirmInvoiceModal').modal('show');
    });
    
    // Handle confirm form submission with AJAX
    $('#confirmInvoiceForm').on('submit', function(e) {
        e.preventDefault();
        
        const form = $(this);
        const url = form.attr('action');
        const formData = form.serialize();
        
        $.ajax({
            url: url,
            type: 'POST',
            data: formData,
            success: function(response) {
                $('#confirmInvoiceModal').modal('hide');
                
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: response.message,
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: response.message
                    });
                }
            },
            error: function(xhr) {
                $('#confirmInvoiceModal').modal('hide');
                
                let errorMessage = 'An error occurred while confirming the invoice.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = xhr.responseJSON.message;
                }
                
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: errorMessage
                });
            }
        });
    });
    
    // Audit Log functionality
    $(document).on('click', '.loggle-btn', function (e) {
        e.preventDefault();
        const id = $(this).data('id');
        const source = $(this).data('source');
        const invoice = $(this).data('invoice');
        
        // Update modal title
        $('#auditLogModalLabel').html('Audit Log - Invoice: ' + invoice);
        $('#auditLogModal').modal('show');
        
        // Show loading
        $('#auditLogBody').html('<tr><td colspan="7" class="text-center"><div class="spinner-border text-primary" role="status"><span class="sr-only">Loading...</span></div> Loading audit logs...</td></tr>');
        
        // Fetch audit logs via AJAX
        $.ajax({
            url: '{{ url("bank-charge/audit-log") }}/' + id,
            type: 'GET',
            data: {
                source: source,
                invoice: invoice
            },
            success: function (response) {
                if (response.success && response.logs && response.logs.length > 0) {
                    let rows = '';
                    response.logs.forEach(item => {
                        rows += `<tr>
                                    <td>${item.date || 'N/A'}</td>
                                    <td>${item.time || 'N/A'}</td>
                                    <td>${item.user || 'N/A'}</td>
                                    <td>${item.program || 'N/A'}</td>
                                    <td>${item.reference_no || 'N/A'}</td>
                                    <td>${item.remarks || 'N/A'}</td>
                                    <td>${item.internal_remarks || 'N/A'}</td>
                                </tr>`;
                    });
                    $('#auditLogBody').html(rows);
                } else {
                    $('#auditLogBody').html('<tr><td colspan="7" class="text-center">No audit logs found for this record.</td></tr>');
                }
            },
            error: function (xhr, status, error) {
                console.error('Error loading audit logs:', error);
                $('#auditLogBody').html('<tr><td colspan="7" class="text-danger text-center">Error loading audit logs. Please try again.</td></tr>');
            }
        });
    });
    
    // View payment information
    $(document).on('click', '.view-payment', function (e) {
        e.preventDefault();
        const id = $(this).data('id');
        
        $('#paymentModal').modal('show');
        $('#paymentModalBody').html('<div class="text-center"><div class="spinner-border text-primary" role="status"><span class="sr-only">Loading...</span></div> Loading payment details...</div>');
        
        $.ajax({
            url: '{{ url("bank-charge/payment-info") }}/' + id,
            type: 'GET',
            success: function (response) {
                if (response.success) {
                    $('#paymentModalBody').html(response.html);
                } else {
                    $('#paymentModalBody').html('<p class="text-danger text-center">' + response.message + '</p>');
                }
            },
            error: function () {
                $('#paymentModalBody').html('<p class="text-danger text-center">Error loading payment information.</p>');
            }
        });
    });
    
    // Delete invoice with confirmation
    $(document).on('click', '.delete-invoice', function (e) {
        e.preventDefault();
        const id = $(this).data('id');
        const invoiceNo = $(this).data('invoice');
        
        Swal.fire({
            title: 'Are you sure?',
            text: "You are about to delete invoice " + invoiceNo + ". This action cannot be undone!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: '{{ url("bank-charge/delete") }}/' + id,
                    type: 'DELETE',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        if (response.success) {
                            Swal.fire(
                                'Deleted!',
                                response.message,
                                'success'
                            ).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire(
                                'Error!',
                                response.message,
                                'error'
                            );
                        }
                    },
                    error: function() {
                        Swal.fire(
                            'Error!',
                            'An error occurred while deleting the invoice.',
                            'error'
                        );
                    }
                });
            }
        });
    });
});
</script>

<style>
    .btnsmall {
        padding: 0.25rem 0.5rem;
        font-size: 0.75rem;
        line-height: 1.5;
        border-radius: 0.2rem;
        margin: 2px;
    }
    .badge {
        font-size: 0.75rem;
        padding: 0.25rem 0.5rem;
    }
    .table td {
        vertical-align: middle;
    }
    .newicon i {
        font-size: 24px;
        color: #007bff;
    }
    .newicon:hover i {
        color: #0056b3;
    }
    .btn-outline-secondary {
        border: 1px solid #6c757d;
        color: #6c757d;
    }
    .btn-outline-secondary:hover {
        background-color: #6c757d;
        color: white;
    }
    .btn-outline-success {
        border: 1px solid #28a745;
        color: #28a745;
    }
    .btn-outline-success:hover {
        background-color: #28a745;
        color: white;
    }
    .btn-outline-info {
        border: 1px solid #17a2b8;
        color: #17a2b8;
    }
    .btn-outline-info:hover {
        background-color: #17a2b8;
        color: white;
    }
</style>
@endsection