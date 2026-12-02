@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
    #value-table td.truncate-cell {
        max-width: 160px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    #value-table td.truncate-cell.narration-cell {
        max-width: 220px;
    }
</style>
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Employee Expense</h1></div><div class="mz-right"></div></div>
      <div class="mz-card skin-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="mb-0">Employee Expense</h4>
                <a href="{{ route('payroll-expense.create') }}" class="btn btn-primary">Add New</a>
            </div>

            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif

            <div class="table-responsive">
                <table class="table table-bordered" id="value-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Reference</th>
                            <th>Employee</th>
                            <th>Type</th>
                            <th>Narration</th>
                            <th class="text-right">Amount</th>
                            <th class="text-right">VAT</th>
                            <th class="text-right">Total</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($discounts as $row)
                        <tr>
                            <td>{{ $row->in_date }}</td>
                            <td>{{ $row->invoice_no }}</td>
                            <td class="truncate-cell" title="{{ $row->customer->name ?? '' }}">{{ $row->customer->name ?? '' }}</td>
                            <td>{{ $row->accountHead->name ?? '' }}</td>
                            <td class="truncate-cell narration-cell" title="{{ $row->narration }}">{{ $row->narration }}</td>
                            <td class="text-right">{{ number_format($row->amount,$currencyDecimals ?? 2) }}</td>
                            <td class="text-right">{{ number_format($row->vat,$currencyDecimals ?? 2) }}</td>
                            <td class="text-right">{{ number_format($row->amount + $row->vat,$currencyDecimals ?? 2) }}</td>
                            <td>
                                @if($row->status == 0)
                                    <span class="badge bg-danger">Cancelled</span>
                                @elseif($row->status == 1)
                                    <span class="badge bg-warning text-dark">Draft</span>
                                @elseif($row->status == 2)
                                    <span class="badge bg-success">Posted</span>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex gap-1">
                                    {{-- Edit button: only for drafts (status=1) --}}
                                    @if($row->status == 1)
                                        <a href="{{ route('payroll-expense.edit', $row->id) }}" class="btn btn-warning btn-sm">Edit</a>
                                    @endif

                                    {{-- Confirm button: only for drafts (status=1) --}}
                                    @if($row->status == 1)
                                        <form method="POST" action="{{ route('payroll-expense.confirm', $row->id) }}" style="display:inline;">
                                            @csrf
                                                                        <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

                                            <button type="submit" class="btn btn-success btn-sm"
                                                onclick="return confirm('Post this expense to the ledger?')">
                                                Confirm
                                            </button>
                                        </form>
                                    @endif

                                    {{-- Print: only for posted records (status=2) --}}
                                    @if($row->status == 2)
                                        <a href="{{ route('payroll-expense.print', $row->id) }}" class="btn btn-info btn-sm">Print</a>
                                    @endif

                                    {{-- Cancel button: draft (status=1) or posted (status=2) only --}}
                                    @if($row->status == 1 || $row->status == 2)
                                        <button type="button" class="btn btn-sm btn-danger"
                                            onclick="showCancelPopup({{ $row->id }}, {{ $row->status == 1 ? 'true' : 'false' }})">
                                            Cancel
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

        </div>
    </div>
</div>

{{-- Cancel / Delete Modal --}}
<div class="modal fade" id="cancelModal" tabindex="-1" aria-labelledby="cancelModalLabel" aria-hidden="true">
  <div class="modal-dialog custom-modal-width">
    <form id="cancelForm" method="POST">
      @csrf
      @method('DELETE')
        <input type="hidden" name="idempotency_token" id="cancel_idempotency_token" value="">

      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="cancelModalLabel">Cancel Payroll Expense</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="invoice_id" id="cancelInvoiceId">
          <div id="cancelDateGroup" class="form-group mb-3">
            <label>Cancel Date <span class="text-danger">*</span></label>
            <input type="date" name="cancel_date" id="cancel_date" class="form-control" Readonly>
          </div>
          <div class="mb-3">
            <label for="cancel_reason" class="form-label">Reason <span class="text-danger">*</span></label>
            <textarea name="cancel_reason" id="cancel_reason" class="form-control" rows="3" required></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
          <button type="submit" class="btn btn-danger" id="cancelSubmitBtn">Confirm</button>
        </div>
      </div>
    </form>
  </div>
</div>

@endsection
@section('script')
<script>
function showCancelPopup(id, isDraft) {
    const today = new Date().toISOString().split('T')[0];
    document.getElementById('cancel_date').value = today;

    // ✅ Generate a fresh idempotency token each time the modal opens
    const uuid = 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
        const r = Math.random() * 16 | 0;
        const v = c === 'x' ? r : (r & 0x3 | 0x8);
        return v.toString(16);
    });
    document.getElementById('cancel_idempotency_token').value = uuid;

    const baseUrl = "{{ url('/') }}";
    document.getElementById('cancelForm').action = `${baseUrl}/payroll-expense/${id}/destroy-with-reason`;
    document.getElementById('cancelInvoiceId').value = id;
    document.getElementById('cancel_reason').value = '';

    // For drafts, cancel date is not needed (record is just deleted)
    const dateGroup = document.getElementById('cancelDateGroup');
    const cancelDateInput = document.getElementById('cancel_date');
    const modalTitle = document.getElementById('cancelModalLabel');
    const submitBtn = document.getElementById('cancelSubmitBtn');

    if (isDraft) {
        dateGroup.style.display = 'none';
        cancelDateInput.removeAttribute('required');
        modalTitle.textContent = 'Cancel Draft';
        submitBtn.textContent = 'Cancel Draft';
    } else {
        dateGroup.style.display = 'block';
        cancelDateInput.setAttribute('required', 'required');
        modalTitle.textContent = 'Cancel Payroll Expense';
        submitBtn.textContent = 'Confirm Cancel';
    }

    $('#cancelModal').modal('show');
}

document.getElementById('cancelForm').addEventListener('submit', function (e) {
    const cancelDateInput = document.getElementById('cancel_date');
    if (cancelDateInput.hasAttribute('required')) {
        const cancelDate = cancelDateInput.value;
        const today = new Date().toISOString().split('T')[0];
        if (cancelDate > today) {
            e.preventDefault();
            alert('Cancel date cannot be a future date!');
        }
    }
});
</script>

<script>
$(document).ready(function () {
    $('#value-table').DataTable({
        order: [] // Preserve server-side order (id desc, from controller)
    });
});
</script>
@endsection
