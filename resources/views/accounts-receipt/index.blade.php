@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Employee Receipt List</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ url('accounts-receipt/create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    

                    @if ($message = Session::get('success'))
                        <div class="alert alert-success">
                            {{ $message }}
                        </div>
                    @endif

                    @if ($message = Session::get('error'))
                        <div class="alert alert-danger">
                            {{ $message }}
                        </div>
                    @endif
                    

                    <div class="table-responsive" >
                        <table class="table table-hover" id="value-table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Voucher No</th>
                                    <th>Date</th>
                                    <th style="text-align:left">Party</th>
                                    <th style="text-align:left">Payment Type</th>
                                    <th style="text-align:right">Local Amount</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($payments as $key => $payment)
                                    @php
                                        $payee = null;
                                        if ($payment->account_type === 'Employee') {
                                            $payee = \App\Models\Payroll::find($payment->customer_id);
                                        } elseif ($payment->account_type === 'Customer') {
                                            $payee = \App\Models\Customer::find($payment->customer_id);
                                        }
                                    @endphp
                                    <tr>
                                        <td>{{ $key + 1 }}</td>
                                        <td>{{ $payment->voucher_no }}</td>
                                        <td>{{ $payment->in_date }}</td>
                                        <td style="text-align:left">{{ $payee->name ?? 'N/A' }}</td>
                                        <td style="text-align:left">{{ ucfirst($payment->collection_type) }}</td>
                                        <td style="text-align:right">{{ number_format($payment->total_amount, $currencyDecimals ?? 2) }}</td>
                                        <td>
                                            @if($payment->status == 0)
                                                <label class="btn btn-danger btn-sm">Cancelled</label>
                                            @else
                                                <label class="btn btn-success btn-sm">Confirmed</label>
                                            @endif
                                        </td>
                                        
                                        <td>
                                             <a href="{{ url('accounts-receipt/' . $payment->id . '/details') }}" 
       class="btn btn-info btn-sm" title="View ">
        View
    </a>
                                              @if($payment->status == 0)
                                            <a href="javascript:void(0)" 
                                               class="btn btn-warning btn-sm loggle-btn" 
                                               data-id="{{ $payment->id }}" 
                                               data-source="accounts_receipt"
                                               data-voucher="{{ $payment->voucher_no }}">
                                                <i class="mdi mdi-history"></i> Audit
                                            </a>
                                            
                                          
                                            @else
                                            
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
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
                                 <th>Cancelled On</th>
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

<style>
    .btn-sm {
        padding: 3px 8px;
        font-size: 11px;
    }
    .newicon i {
        font-size: 30px;
    }
    .badge-danger {
        background-color: #dc3545;
        color: white;
        padding: 5px 10px;
        border-radius: 4px;
        font-size: 11px;
    }
</style>

@endsection

@section('script')
<script>
$(document).ready(function() {
    // Initialize DataTable
  $('#value-table').DataTable({
    ordering: false,
   
    language: {
        emptyTable: 'No receipt records available'
    }
});

    // ── Audit Log Handler ─────────────────────────────────────────────
    $(document).on('click', '.loggle-btn', function(e) {
        e.preventDefault();
        
        const id = $(this).data('id');
        const source = $(this).data('source');
        const voucher = $(this).data('voucher');

        // Update modal title
        $('#auditLogModalLabel').html('Audit Log - Voucher: ' + voucher);
        $('#auditLogModal').modal('show');

        // Show loading state
        $('#auditLogBody').html(
            '<tr><td colspan="7" class="text-center">' +
            '<div class="spinner-border text-primary" role="status">' +
            '<span class="sr-only">Loading...</span></div> Loading audit logs...</td></tr>'
        );

        // Fetch audit logs via AJAX
        $.ajax({
            url: '{{ url("accounts-receipt/audit-log") }}/' + id,
            type: 'GET',
            data: { source: source, voucher: voucher },
            success: function(response) {
                if (response.success && response.logs.length > 0) {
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
                             <td>${item.created_at || ''}</td>
                        </tr>`;
                    });
                    $('#auditLogBody').html(rows);
                } else {
                    $('#auditLogBody').html(
                        '<tr><td colspan="7" class="text-center">No audit logs found for this record.</td></tr>'
                    );
                }
            },
            error: function(xhr, status, error) {
                console.error('Error loading audit logs:', error);
                $('#auditLogBody').html(
                    '<tr><td colspan="7" class="text-danger text-center">Error loading audit logs. Please try again.</td></tr>'
                );
            }
        });
    });
});
</script>
@endsection