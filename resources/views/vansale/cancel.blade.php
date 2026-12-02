@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Invoice Cancel</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                    
                    
                    <!-- <form class="form-sample" action="{{url('invoice-cancel')}}" method="get" id="filterForm">
                        {{csrf_field()}}
                        <div class="row mz-filters">
                            <div class="col-md-3 col-sm-6 col-xs-12">
                                <label>User</label>
<select class="form-control" name="user_id" id="user_id">
                                    <option value="0">Select User</option>
                                    @foreach($user as $use)
                                        <option value="{{$use->id}}" 
                                            {{ request('user_id') == $use->id ? 'selected' : '' }}>
                                            {{$use->name}}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3 col-sm-6 col-xs-12">
                                <label>From Date</label>
<input type="date" name="from_date" class="form-control" id="from_date"
                                       value="{{ $from_date ?? date('Y-m-d') }}">
                            </div>
                            <div class="col-md-3 col-sm-6 col-xs-12">
                                <label>To Date</label>
<input type="date" name="to_date" class="form-control" id="to_date"
                                       value="{{ $to_date ?? date('Y-m-d') }}">
                            </div>
                            <div class="col-md-3 col-sm-6 col-xs-12 mt-2">
                                <div class="d-flex gap-2">
                                    <button type="button" class="btn btn-primary mb-2" id="filterBtn">Filter</button>
                                    <button type="button" class="btn btn-secondary mb-2" id="resetBtn">Reset</button>
                                </div>
                            </div>
                        </div>
                    </form>        -->
        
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
                                    <th>Invoice No</th>
                                    <th>Type</th>
                                    <th>Date</th>
                                    <th>Customer</th>
                                    <th class="text-right">Amount</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Data will be loaded via AJAX -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Regular Cancel/Reversal Modal -->
<div class="modal fade" id="cancelModal" tabindex="-1" role="dialog">
    <div class="modal-dialog custom-modal-width" role="document">
        <form id="cancelForm" method="POST" action="">
            @csrf
            <input type="hidden" name="idempotency_token" id="cancelFormToken" value="">
            <input type="hidden" name="_method" value="POST">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Cancel/Reversal Invoice</h5>
                    <button type="button" class="close" data-bs-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Cancel Date</label>
                        {{-- Shown in the system date format (same sys_date() format as
                             the list's Date column - the controller sends it as
                             row.in_date). A native <input type="date"> can't display
                             that format, so the visible box is plain read-only text
                             and the raw Y-m-d value rides along in the hidden field. --}}
                        <input type="text" id="cancel_in_date_display" class="form-control" readonly>
                        <input type="hidden" name="in_date" id="cancel_in_date">
                    </div>
                    <input type="hidden" name="invoice_id" id="invoice_id">
                    <input type="hidden" name="action_type" id="action_type">
                    <div class="form-group">
                        <label>Reason for Cancellation</label>
                        <textarea name="cancel_reason" class="form-control" placeholder="Enter reason..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-danger prevent-double">Confirm</button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Job Invoice Cancel Modal -->
<div class="modal fade" id="jobInvoiceCancelModal" tabindex="-1" role="dialog">
    <div class="modal-dialog custom-modal-width" role="document">
        <form id="jobInvoiceCancelForm" method="POST" action="">
            @csrf
            <input type="hidden" name="idempotency_token" id="jobInvoiceCancelFormToken" value="">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">Cancel Job Invoice</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Invoice Number</label>
                        <input type="text" id="job_invoice_no" class="form-control" readonly disabled>
                    </div>
                    
                    <div class="form-group">
                        <label>Cancellation Date <span class="text-danger">*</span></label>
                        <input type="date" name="in_date" id="job_cancel_in_date" class="form-control" required>
                    </div>
                    
                    <input type="hidden" name="job_invoice_id" id="job_invoice_id">
                    
                    <div class="form-group">
                        <label>Cancellation Reason <span class="text-danger">*</span></label>
                        <textarea name="cancel_reason" class="form-control" rows="4" 
                                  placeholder="Please provide a reason for cancelling this job invoice..." required></textarea>
                    </div>
                    
                    <div class="form-check mt-3">
                        <input type="checkbox" class="form-check-input" id="confirm_check" required>
                        <label class="form-check-label" for="confirm_check">
                            I understand that this action cannot be undone and will affect job activities
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-danger" id="confirmJobCancelBtn" disabled>
                        <i class="fa fa-times-circle"></i> Confirm Cancellation
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

@endsection

@section('script')

<script>
$(document).ready(function() {
    var table;
    var baseUrl = "{{ url('/') }}";
    
    // Initialize DataTable with server-side processing
    function initializeDataTable() {
        table = $('#value-table').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ url('invoice-cancel') }}",
                type: 'GET',
                data: function(d) {
                    d.user_id = $('#user_id').val();
                    d.from_date = $('#from_date').val();
                    d.to_date = $('#to_date').val();
                    d._token = "{{ csrf_token() }}";
                },
                dataSrc: function(json) {
                    // Update filter values for the form
                    if (json.from_date) {
                        $('#from_date').val(json.from_date);
                    }
                    if (json.to_date) {
                        $('#to_date').val(json.to_date);
                    }
                    if (json.user_id) {
                        $('#user_id').val(json.user_id);
                    }
                    return json.data;
                },
                error: function(xhr, error, thrown) {
                    console.log('DataTable error:', xhr);
                    alert('Error loading data. Please try again.');
                }
            },
            columns: [
                {
                    data: 'invoice_no',
                    render: function(data, type, row) {
                        return data || '';
                    }
                },
                {
                    // ROUTE_CONSOLIDATION_FIX: new column - this page now
                    // merges in what the discarded so-cancel page used to
                    // show (SO/POS invoices) alongside VAN sales.
                    data: 'bill_type',
                    render: function(data, type, row) {
                        return data || '';
                    }
                },
                {
                    data: 'in_date',
                    render: function(data, type, row) {
                        return data || '';
                    }
                },
                {
                    // BLADE_CONSOLIDATION_FIX: "Sale to Employee" POS
                    // invoices have no customer (customer_id is null by
                    // design) - fall back to the employee name so this
                    // column isn't blank for them, same fix already applied
                    // on invoice_list()/invoice.index.
                    data: 'customer_name',
                    render: function(data, type, row) {
                        return data || row.employee_name || '';
                    }
                },
                {
                    // BLADE_CONSOLIDATION_FIX: Van / SO Ref and Sales
                    // Executive columns removed (not used).
                    data: 'grand_total',
                    className: 'text-right',
                    render: function(data, type, row) {
                        return data || '0.00';
                    }
                },
                {
                    data: null,
                    orderable: false,
                    render: function(data, type, row) {
                        let html = '';
                        
                        // View Button
                        html += `<a class="btn btn-minier btn-info btn-edit" href="${row.view_url}">
                                    <i class="fa fa-eye"></i>
                                </a> `;
                        
                        // Conditional Cancel/Reversal Button
                        if (row.is_job_invoice == 1) {
                            html += `<a class="btn btn-danger" href="javascript:void(0)"
                                       onclick="showJobInvoiceCancelPopup('${row.id}', '${row.in_date_raw}', '${row.invoice_no}')">
                                        <i class="fa fa-times-circle"></i> Cancel Job Invoice
                                    </a>`;
                        } else if (row.has_allocation) {
                            html += `<button type="button" class="btn btn-secondary" disabled
                                            title="A payment has already been allocated against this invoice. Reverse or cancel that payment first.">
                                        <i class="fa fa-lock"></i> Cancel
                                    </button>
                                    <div class="small text-danger mt-1">Payment allocated</div>`;
                        } else {
                            if (row.storeSettings_account_posting == 'Yes') {
                                html += `<a href="javascript:void(0)" class="btn btn-warning"
                                           onclick="showCancelPopup('${row.id}', 'reversal', '${row.in_date_raw}', '${row.invoice_no}', '${row.in_date}')">
                                            Reversal
                                        </a>`;
                            } else {
                                html += `<a class="btn btn-danger" href="javascript:void(0)"
                                           onclick="showCancelPopup('${row.id}', 'cancel', '${row.in_date_raw}', '${row.invoice_no}', '${row.in_date}')">
                                            <i class="fa fa-trash"></i> Cancel
                                        </a>`;
                            }
                        }
                        
                        return html;
                    }
                }
            ],
            order: [[0, 'desc']],
            drawCallback: function(settings) {
                // Nothing else needed since we use onclick functions
            }
        });
    }
    
    // Generates a fresh idempotency token
    function generateIdempotencyToken() {
        if (window.crypto && crypto.randomUUID) {
            return crypto.randomUUID();
        }
        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
            let r = Math.random() * 16 | 0;
            let v = c === 'x' ? r : (r & 0x3 | 0x8);
            return v.toString(16);
        });
    }

    // Regular invoice cancel/reversal popup
    window.showCancelPopup = function(id, actionType, inDate, invoiceNo, inDateDisplay) {
        $.ajax({
            url: `${baseUrl}/invoice/check-payment/${id}`,
            type: "GET",
            success: function(response) {
                if (response.status === 'blocked') {
                    let message = response.message;
                    if (response.receipt_no) {
                        message += '\nReceipt No: ' + response.receipt_no;
                    }
                    alert(message);
                    return;
                }

                if (response.status === 'ok') {
                    let actionUrl = (actionType === 'reversal')
                        ? `${baseUrl}/invoice/${id}/reversal`
                        : `${baseUrl}/invoice/${id}/confirm-cancel`;

                    $('#cancelForm').attr('action', actionUrl);
                    $('#cancelFormToken').val(generateIdempotencyToken());
                    $('#invoice_id').val(id);
                    $('#action_type').val(actionType);
                    $('#cancel_in_date').val(inDate);                 // raw Y-m-d, submitted
                    $('#cancel_in_date_display').val(inDateDisplay);  // sys_date() format, shown
                    $('#cancelModal').modal('show');
                }
            },
            error: function(xhr, status, error) {
                alert('Error checking payment: ' + error);
            }
        });
    };

    // Job invoice cancel popup
    window.showJobInvoiceCancelPopup = function(id, inDate, invoiceNo) {
        $.ajax({
            url: `${baseUrl}/invoice/check-payment/${id}`,
            type: "GET",
            success: function(response) {
                if (response.status === 'blocked') {
                    alert(response.message);
                    return;
                }
                
                if (response.status === 'ok') {
                    let actionUrl = `${baseUrl}/job-invoice/${id}/cancel`;
                    $('#jobInvoiceCancelForm').attr('action', actionUrl);
                    $('#jobInvoiceCancelFormToken').val(generateIdempotencyToken());
                    $('#job_invoice_id').val(id);
                    $('#job_invoice_no').val(invoiceNo);
                    $('#job_cancel_in_date').val(inDate);
                    
                    $('#confirm_check').prop('checked', false);
                    $('#confirmJobCancelBtn').prop('disabled', true);
                    
                    $('#jobInvoiceCancelModal').modal('show');
                }
            },
            error: function(xhr, status, error) {
                alert('Error checking payment: ' + error);
            }
        });
    };
    
    // Filter button click
    $('#filterBtn').on('click', function() {
        // Validate dates
        const fromDate = new Date($('#from_date').val());
        const toDate = new Date($('#to_date').val());
        
        if ($('#from_date').val() && $('#to_date').val() && fromDate > toDate) {
            alert('From Date cannot be greater than To Date');
            return false;
        }
        
        table.ajax.reload();
    });
    
    // Reset button
    $('#resetBtn').on('click', function() {
        $('#user_id').val('0');
        $('#from_date').val('{{ date('Y-m-d') }}');
        $('#to_date').val('{{ date('Y-m-d') }}');
        table.ajax.reload();
    });
    
    // Enable/disable job invoice cancel button based on checkbox
    $('#confirm_check').on('change', function() {
        $('#confirmJobCancelBtn').prop('disabled', !$(this).is(':checked'));
    });
    
    // Prevent double submit for regular form
    $('#cancelForm').on('submit', function() {
        let $btn = $(this).find('.prevent-double');
        $btn.prop('disabled', true).text('Processing...');
    });
    
    // Prevent double submit for job invoice cancel form
    $('#jobInvoiceCancelForm').on('submit', function() {
        let $btn = $('#confirmJobCancelBtn');
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Processing...');
    });
    
    // Initialize DataTable
    initializeDataTable();
});
</script>





@endsection