@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Material Expense List</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('material-expenses.create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    

                    @if($message = Session::get('success'))
                        <div class="alert alert-success">
                            <p>{{ $message }}</p>
                        </div>
                    @endif
                    
                    @if($message = Session::get('error'))
                        <div class="alert alert-danger">
                            <p>{{ $message }}</p>
                        </div>
                    @endif

                    <div class="table-responsive">
                        <table class="table table-hover" id="value-table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Date</th>
                                    <th>Expense No</th>
                                    <th>Narration</th>
                                    <th>Status</th>
                                    <th style="text-align: right">Total Amount</th>
                                    <th>Created By</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if(count($materialExpenses))
                                    @foreach($materialExpenses as $key => $expense)
                                    <tr id="{{ $expense->id }}">
                                        <td>{{ 1 + $key }}</td>
                                        <td>{{ \Carbon\Carbon::parse($expense->date)->format('d-m-Y') }}</td>
                                        <td>{{ $expense->invoice_no?? 'N/A' }}</td>
                                        <td class="narration">{{ Str::limit($expense->narration, 30) }}</td>
                                        <td>
    @if($expense->status == 2)
        <span class="badge badge-success">Confirmed</span>
    @elseif($expense->status == 0)
        <span class="badge badge-danger">Cancelled</span>
    @else
        <span class="badge badge-warning">Draft</span>
    @endif
</td>
                                        <td style="text-align: right">{{ number_format($expense->total_amount,$currencyDecimals ?? 2) }}</td>
                                        <td>{{ $expense->user->name ?? 'N/A' }}</td>
                                        <td>
                                            <div class="" role="">
                                                <a class="btn btn-sm btn-info btn-view" href="{{ route('material-expenses.show', $expense->id) }}">
                                                    <i class="mdi mdi-eye"></i>
                                                </a>
                                                
                                                @if($expense->status == '1')
                                                    <a class="btn btn-sm btn-warning btn-edit" href="{{ route('material-expenses.edit', $expense->id) }}">
                                                        <i class="mdi mdi-pencil"></i>
                                                    </a>
                                                    
                                                    <form action="{{ route('material-expenses.confirm', $expense->id) }}" method="POST" style="display:inline;">
                                                        @csrf
                                                         <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
                                                        <button type="submit" class="btn btn-sm btn-success" onclick="return confirm('Confirm this expense?')" title="Confirm">
                                                           confirm
                                                        </button>
                                                    </form>
                                                    
                                                    <form action="{{ route('material-expenses.destroy', $expense->id) }}" method="POST" style="display:inline;">
                                                        @csrf
                                                        @method('DELETE')
                                                         <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
                                                        <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">
                                                            <i class="mdi mdi-delete"></i>
                                                        </button>
                                                    </form>
                                                @elseif($expense->status == '2')
                                                   <button
    type="button"
    class="btn btn-sm btn-danger"
    onclick="openCancelModal(
        {{ $expense->id }},
        '{{ $expense->invoice_no }}',
        '{{ \Carbon\Carbon::parse($expense->date)->format('Y-m-d') }}'
    )">
    <i class="mdi mdi-close-circle"></i> Cancel
</button>
                                                @elseif($expense->status == '0')
                                                    <button type="button" class="btn btn-sm btn-info" onclick="showAuditLog({{ $expense->id }})">
                                                        <i class="mdi mdi-clipboard-list"></i> Audit Log
                                                    </button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="9" class="text-center">Sorry, No Records found!</td>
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

<!-- Cancel Reason Modal -->
<div class="modal fade" id="cancelReasonModal" tabindex="-1" role="dialog" aria-labelledby="cancelModalLabel" aria-hidden="true">
    <div class="modal-dialog custom-modal-width" role="document">
        <form method="POST" id="cancelForm">
            @csrf
                <input type="hidden" name="idempotency_token" id="cancel_idempotency_token" value="">

            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="cancelModalLabel">Cancel Material Expense</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Cancel Date <span style="color:red">*</span></label>
                        <input type="date" name="cancel_date" id="cancel_date" class="form-control" required Readonly>
                    </div>
                    <div class="form-group">
                        <label for="cancel_reason">Reason for Cancellation <span style="color:red">*</span></label>
                        <textarea name="cancel_reason" id="cancel_reason" class="form-control" rows="4" required></textarea>
                    </div>
                    <input type="hidden" name="expense_id" id="expense_id">
                    <input type="hidden" name="invoice_no" id="cancel_invoice_no">
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-danger">Submit Cancellation</button>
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
                <h5 class="modal-title" id="auditLogLabel">Audit Log - Cancellation Details</h5>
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
    $(document).ready( function () {
    $('#value-table').DataTable();
} );
</script>
<script>
$(document).ready(function () {
    $('#expense-table').DataTable({
        "paging": false,
        "searching": true,
        "ordering": true,
        "info": false,
        "columnDefs": [
            { "orderable": false, "targets": [8] }
        ]
    });
    
    // View full narration on hover
    $('.narration').hover(function() {
        var fullText = $(this).data('full-text') || $(this).text();
        $(this).data('full-text', fullText);
        $(this).attr('title', fullText);
    });
});

function openCancelModal(expenseId, invoiceNo, expenseDate) {
    // ✅ Generate a fresh idempotency token each time the modal opens
    const uuid = 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
        const r = Math.random() * 16 | 0;
        const v = c === 'x' ? r : (r & 0x3 | 0x8);
        return v.toString(16);
    });
    $('#cancel_idempotency_token').val(uuid);

    $('#expense_id').val(expenseId);
    $('#cancel_invoice_no').val(invoiceNo);
    $('#cancel_reason').val('');

    // Set program/expense date
    $('#cancel_date').val(expenseDate);

    let url = "{{ route('material-expenses.cancel', ':id') }}".replace(':id', expenseId);
    $('#cancelForm').attr('action', url);

    $('#cancelReasonModal').modal('show');
}

function showAuditLog(expenseId) {
    const baseUrl = "{{ url('/') }}";
    const url = `${baseUrl}/material-expenses/audit-log/${expenseId}`;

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
                                    <th>User</th>
                                    <th>Date</th>
                                    <th>Time</th>
                                     <th>Cancelled On</th>
                                </tr>
                            </thead>
                            <tbody>`;

                data.logs.forEach(log => {
                    html += `
                        <tr>
                            <td>${log.reference_no}</td>
                            <td>${log.remarks}</td>
                            <td>${log.user}</td>
                            <td>${log.date}</td>
                            <td>${log.time}</td>
                            <td>${log.created_at}</td>
                        </tr>`;
                });
 
                html += `
                            </tbody>
                        </table>
                    </div>`;
            } else {
                html = '<p class="text-center">No audit logs found for this expense.</p>';
            }

            $('#auditLogContent').html(html);
            $('#auditLogModal').modal('show');
        })
        .catch(err => {
            console.error(err);
            $('#auditLogContent').html('<p class="text-center text-danger">Error loading audit log.</p>');
            $('#auditLogModal').modal('show');
        });
}
</script>
@endsection