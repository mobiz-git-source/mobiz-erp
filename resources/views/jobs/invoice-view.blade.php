{{-- resources/views/jobs/invoice-view.blade.php --}}
@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
@media print {
  .no-print {
    display: none !important;
  }
  .watermark-draft {
    position: fixed;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%) rotate(-45deg);
    font-size: 80px;
    font-weight: bold;
    color: rgba(255, 0, 0, 0.15);
    z-index: 999;
    pointer-events: none;
    white-space: nowrap;
  }
}

.watermark-draft {
  position: fixed;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%) rotate(-45deg);
  font-size: 80px;
  font-weight: bold;
  color: rgba(255, 0, 0, 0.1);
  z-index: 999;
  pointer-events: none;
  white-space: nowrap;
}

.invoice-container {
  position: relative;
  background: white;
  padding: 20px;
}

.invoice-header {
  text-align: center;
  margin-bottom: 30px;
  border-bottom: 2px solid #ddd;
  padding-bottom: 20px;
}

.company-name {
  font-size: 24px;
  font-weight: bold;
}

.invoice-title {
  font-size: 20px;
  margin-top: 10px;
}

.draft-badge {
  background: #ffc107;
  color: #856404;
  padding: 5px 15px;
  border-radius: 20px;
  font-weight: bold;
  display: inline-block;
  margin-top: 10px;
}

.info-section {
  margin-bottom: 20px;
}

.info-box {
  background: #f8f9fa;
  padding: 15px;
  border-radius: 5px;
}

.summary-box {
  background: #e9ecef;
  padding: 15px;
  border-radius: 5px;
  margin-top: 20px;
}

.summary-table {
  width: 100%;
  max-width: 400px;
  margin-left: auto;
}

.summary-table td {
  padding: 8px;
}

.summary-table td:last-child {
  text-align: right;
  font-weight: bold;
}

.grand-total {
  font-size: 18px;
  font-weight: bold;
  background: #28a745;
  color: white;
}

.grand-total td {
  padding: 10px;
}

.status-badge {
  display: inline-block;
  padding: 5px 10px;
  border-radius: 4px;
  font-weight: bold;
}

.status-draft {
  background: #ffc107;
  color: #856404;
}

.status-approved {
  background: #28a745;
  color: white;
}

.status-rejected {
  background: #dc3545;
  color: white;
}

.action-buttons {
  margin-top: 30px;
  padding-top: 20px;
  border-top: 1px solid #ddd;
}

.info-label {
  font-weight: 600;
  color: #495057;
  margin-bottom: 5px;
  font-size: 0.85rem;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.info-value {
  color: #212529;
  margin-bottom: 10px;
  font-weight: 500;
  font-size: 0.95rem;
}

.customer-card {
  background: #f8f9fa;
  border-radius: 8px;
  padding: 15px;
}

/* New compact header styles */
.compact-header-grid {
  display: flex;
  flex-wrap: wrap;
  background: #f8f9fa;
  border-radius: 12px;
  padding: 0;
  margin-bottom: 24px;
  border: 1px solid #e9ecef;
  overflow: hidden;
}

.header-info-block {
  flex: 1;
  min-width: 180px;
  padding: 12px 16px;
  border-right: 1px solid #e9ecef;
  background: white;
}

.header-info-block:last-child {
  border-right: none;
}

.header-info-block .header-label {
  font-size: 0.7rem;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  color: #6c757d;
  margin-bottom: 4px;
  font-weight: 600;
}

.header-info-block .header-value {
  font-size: 0.95rem;
  font-weight: 600;
  color: #2c3e50;
  word-break: break-word;
}

.header-info-block .header-value-sm {
  font-size: 0.85rem;
  font-weight: 500;
  color: #495057;
}

/* Responsive adjustments */
@media (max-width: 768px) {
  .compact-header-grid {
    flex-direction: column;
  }
  .header-info-block {
    border-right: none;
    border-bottom: 1px solid #e9ecef;
  }
  .header-info-block:last-child {
    border-bottom: none;
  }
}

.info-grid-2cols {
  display: grid;
  grid-template-columns: repeat(5, 1fr);
  gap: 16px;
  background: #f8f9fa;
  padding: 16px;
  border-radius: 12px;
  margin-bottom: 24px;
  border: 1px solid #e9ecef;
}

@media (max-width: 800px) {
  .info-grid-2cols {
    grid-template-columns: repeat(2, 1fr);
  }
}

.customer-card {
  background: #f8f9fa;
  border-radius: 12px;
  padding: 16px;
  margin-bottom: 24px;
  border: 1px solid #e9ecef;
}

.customer-card h6 {
  font-size: 0.85rem;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  color: #6c757d;
  margin-bottom: 12px;
}

.table th {
  font-size: 0.8rem;
  text-transform: uppercase;
  letter-spacing: 0.3px;
  background-color: #f8f9fa;
}

.summary-section {
  background: #f8f9fa;
  border-radius: 12px;
  padding: 20px;
  margin-top: 24px;
  border: 1px solid #e9ecef;
}

.totals-row-grid {
  display: flex;
  flex-wrap: wrap;
  background: #f8f9fa;
  border-radius: 12px;
  border: 1px solid #e9ecef;
  overflow: hidden;
}

.totals-cell {
  flex: 1;
  min-width: 140px;
  padding: 12px 16px;
  border-right: 1px solid #e9ecef;
  background: white;
}

.totals-cell:last-child {
  border-right: none;
}

.totals-label {
  font-size: 0.7rem;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  color: #6c757d;
  margin-bottom: 6px;
  font-weight: 600;
}

.totals-input {
  height: calc(1.5em + 0.5rem + 2px);
  padding: 0.25rem 0.5rem;
  font-size: 0.9rem;
}

.totals-cell-highlight {
  background: #eef0fd;
}

.totals-label-highlight {
  color: #4b3fd1;
}

.totals-input-highlight {
  background: #eef0fd !important;
  border-color: #c8cbf5;
  font-weight: 600;
  color: #2c2a4a;
}

@media (max-width: 1000px) {
  .totals-row-grid {
    flex-direction: column;
  }
  .totals-cell {
    border-right: none;
    border-bottom: 1px solid #e9ecef;
  }
  .totals-cell:last-child {
    border-bottom: none;
  }
}
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>View Invoices</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                        

          {{-- Error Display --}}
          @if ($errors->any())
            <div class="alert alert-danger">
              <ul class="mb-0">
                @foreach ($errors->all() as $error)
                  <li>{{ $error }}</li>
                @endforeach
              </ul>
            </div>
          @endif

          @if(session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
          @endif
<form id="approveForm" method="POST" action="{{ route('invoices.approve', $invoice->id) }}">
     @csrf
     <input type="hidden" name="idempotency_token" id="approveFormToken" value="">

          {{-- Compact Header Section --}}
          <div class="compact-header-grid">
            <div class="header-info-block">
              <div class="header-label">Invoice Number</div>
              <div class="header-value">{{ $invoice->invoice_no }}</div>
            </div>
            <div class="header-info-block">
              <div class="header-label">Invoice Date</div>
              <div class="header-value">{{ sys_date($invoice->in_date) }}</div>
            </div>
            <div class="header-info-block">
              <div class="header-label">Invoice Type</div>
              <div class="header-value">{{ $invoice->integration_type_name ?? 'Local' }}</div>
            </div>
            <div class="header-info-block">
              <div class="header-label">PO Reference</div>
              <div class="header-value">{{ $invoice->po_reference ?? 'N/A' }}</div>
            </div>
            <div class="header-info-block">
              <div class="header-label">VAT</div>
              <div class="header-value">{{ $invoice->if_vat == 1 ? 'VAT' : 'Non VAT' }}</div>
            </div>
            <div class="header-info-block">
              <div class="header-label">Status</div>
              <div class="header-value">
                <span class="status-badge status-{{ $invoice->approval_status }}">
                  {{ ucfirst($invoice->approval_status) }}
                </span>
              </div>
            </div>
          </div>

          {{-- Financial & Banking Info Grid --}}
          <div class="info-grid-2cols">
            <div>
              <div class="info-label">Bank</div>
              <div class="info-value">{{ $invoice->bank->bank_name ?? 'N/A' }}</div>
            </div>
            <div>
              <div class="info-label">Currency</div>
              <div class="info-value">{{ $invoice->currency_code ?? '' }}</div>
            </div>
            <div>
              <div class="info-label">Exchange Rate</div>
              <div class="info-value">{{ $invoice->exchange_rate ?? 1 }}</div>
            </div>
            <div>
              <div class="info-label">Amount </div>
              <div class="info-value">{{ number_format($invoice->grand_total,$currencyDecimals ?? 2) }}</div>
            </div>
            <div>
              <div class="info-label">Base Amount </div>
              <div class="info-value">{{ number_format($invoice->grand_total * ($invoice->exchange_rate ?? 1),$currencyDecimals ?? 2) }}</div>
            </div>
             <div>
             <div class="info-label">Customer Name</div>
                <div class="info-value">{{ $invoice->cust->name ?? 'N/A' }}</div>
            </div>
          </div>

        

          {{-- Invoice Items Table --}}
          <div class="table-responsive mt-2">
            <table class="table table-bordered">
              <thead class="table-light">
                <tr>
                  <th width="5%">#</th>
                  <th width="25%">Activity</th>
                  <th width="10%">Quantity</th>
                  <th width="8%">Currency</th>
                  <th width="12%">Rate</th>
                  <th width="10%">Tax</th>
                  <th width="15%">Amount</th>
                  <th width="15%">Base Amount</th>
                  <th width="20%">Description</th>
                </tr>
              </thead>
              <tbody>
                @foreach($invoice->goodsoutdetail as $index => $detail)
                <tr>
                  <td class="text-center">{{ $index + 1 }}</td>
                  <td>
                    <strong>{{ $detail->prodt->name ?? 'Product' }}</strong>
                   </td>
                  <td class="text-center">{{ $detail->quantity }}</td>
                  <td>
                    <span class="badge bg-info text-dark">{{ $invoice->currency_code ?? '' }}</span>
                   </td>
                  <td class="text-end">{{ number_format($detail->mrp,$currencyDecimals ?? 2) }}</td>
                  <td class="text-end">{{ number_format($detail->tax_amt,$currencyDecimals ?? 2) }}</td>
                  <td class="text-end">{{ number_format($detail->amount,$currencyDecimals ?? 2) }}</td>
                  <td class="text-end">{{ number_format($detail->amount * ($invoice->exchange_rate ?? 1),$currencyDecimals ?? 2) }}</td>
                  <td class="text-truncate" style="max-width: 200px;">{{ $detail->product_description ?? 'N/A' }}</td>
                </tr>
                @endforeach
              </tbody>
            </table>
          </div>

          {{-- Summary Section --}}
          <div class="totals-row-grid mt-4">
            <div class="totals-cell">
              <div class="totals-label">Total</div>
              <input type="text" class="form-control totals-input" value="{{ number_format($invoice->total,$currencyDecimals ?? 2) }}" readonly>
            </div>
            <div class="totals-cell">
              <div class="totals-label">Discount Type</div>
              <input type="text" class="form-control totals-input" value="{{ ucfirst($invoice->discount_type) }}" readonly>
            </div>
            <div class="totals-cell">
              <div class="totals-label">Discount %</div>
              <input type="text" class="form-control totals-input" value="{{ $invoice->discount_percentage ?? 0 }}" readonly>
            </div>
            <div class="totals-cell">
              <div class="totals-label">Discount Amount</div>
              <input type="text" class="form-control totals-input" value="{{ number_format($invoice->discount,$currencyDecimals ?? 2) }}" readonly>
            </div>
            <div class="totals-cell">
              <div class="totals-label">Sub Total</div>
              <input type="text" class="form-control totals-input" value="{{ number_format($invoice->discounted_amount,$currencyDecimals ?? 2) }}" readonly>
            </div>
            <div class="totals-cell">
              <div class="totals-label">Total Tax</div>
              <input type="text" class="form-control totals-input" value="{{ number_format($invoice->total_tax,$currencyDecimals ?? 2) }}" readonly>
            </div>
            <div class="totals-cell">
              <div class="totals-label">Round Off</div>
              <input type="text" class="form-control totals-input" value="{{ number_format($invoice->round_off,$currencyDecimals ?? 2) }}" readonly>
            </div>
            <div class="totals-cell totals-cell-highlight">
              <div class="totals-label totals-label-highlight">Grand Total</div>
              <input type="text" class="form-control totals-input totals-input-highlight" value="{{ number_format($invoice->grand_total,$currencyDecimals ?? 2) }}" readonly>
            </div>
          </div>

          <div class="summary-section">
            <div class="row">
              <div class="col-md-12">
                <div class="form-group mb-0">
                  <label class="info-label">Narration</label>
                  <textarea class="form-control form-control-sm" rows="2" readonly>{{ $invoice->narration ?? 'N/A' }}</textarea>
                </div>
              </div>
            </div>
          </div>

          {{-- Action Buttons --}}
          <div class="action-buttons text-end no-print">
            <a href="{{ route('invoices.draft.index') }}" class="btn btn-secondary btn-sm">
              <i class="mdi mdi-arrow-left"></i> Back to List
            </a>
            
            @if($invoice->approval_status == 'draft')
<button type="button" class="btn btn-success btn-sm" onclick="confirmApprove()">
    <i class="mdi mdi-check"></i> Confirm & Approve Invoice
</button>
<button type="button" class="btn btn-danger btn-sm" data-toggle="modal" data-target="#rejectModal">
    <i class="mdi mdi-close"></i> Reject Invoice
</button>
            @endif
          
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
  </form>
{{-- Approve Modal --}}
<div class="modal fade" id="approveModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST" action="{{ route('invoices.approve', $invoice->id) }}" id="approveModalForm">
        @csrf
        <input type="hidden" name="idempotency_token" id="approveModalFormToken" value="">
        <div class="modal-header">
          <h5 class="modal-title">Confirm Invoice Approval</h5>
          <button type="button" class="close" data-dismiss="modal">&times;</button>
        </div>
        <div class="modal-body">
          <p>Are you sure you want to approve invoice <strong>{{ $invoice->invoice_no }}</strong>?</p>
          <div class="alert alert-info">
            <i class="mdi mdi-information-outline"></i>
            <strong>This action will:</strong>
            <ul class="mb-0 mt-2">
              <li>Post accounting entries to General Ledger</li>
              <li>Update outstanding records</li>
              <li>Finalize the invoice (cannot be edited after approval)</li>
            </ul>
          </div>
          <div class="form-group">
            <label>Confirm Approval</label>
            <input type="text" class="form-control" placeholder="Type 'APPROVE' to confirm" id="approveConfirmText" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-success" id="approveBtn" disabled>Approve Invoice</button>
        </div>
      </form>
    </div>
  </div>
</div>

{{-- Reject Modal --}}
<div class="modal fade" id="rejectModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST" action="{{ route('invoices.reject', $invoice->id) }}" id="rejectForm">
        @csrf
        <input type="hidden" name="idempotency_token" id="rejectFormToken" value="">
        <div class="modal-header">
          <h5 class="modal-title">Reject Invoice</h5>
          <button type="button" class="close" data-dismiss="modal">&times;</button>
        </div>
        <div class="modal-body">
          <p>Are you sure you want to reject invoice <strong>{{ $invoice->invoice_no }}</strong>?</p>
          <div class="alert alert-warning">
            <i class="mdi mdi-alert-outline"></i>
            This invoice will be marked as rejected and no accounting entries will be posted.
          </div>
          <div class="form-group">
            <label for="rejection_reason">Rejection Reason <span class="text-danger">*</span></label>
            <textarea class="form-control" id="rejection_reason" name="rejection_reason" rows="3"
                      maxlength="500" required placeholder="Explain why this invoice is being rejected"></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-danger" id="rejectBtn">Reject Invoice</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function generateIdempotencyToken() {
    if (window.crypto && crypto.randomUUID) {
        return crypto.randomUUID();
    }
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
        let r = Math.random() * 16 | 0;
        let v = c === 'x' ? r : (r & 0x3 | 0x8);
        return v.toString(16);
    });
}

function confirmApprove() {
    if (confirm("Are you sure you want to approve this invoice?")) {
        var form = document.getElementById('approveForm');
        var token = document.getElementById('approveFormToken');
        if (token) { token.value = generateIdempotencyToken(); }

        // Find the visible "Confirm & Approve" button and disable it so a
        // second click (before the page navigates away) can't submit twice.
        var btn = form.querySelector('button[onclick="confirmApprove()"]');
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Approving...';
        }

        form.submit();
    }
}

// NOTE: #approveModal below has no visible trigger anywhere in this page -
// it appears to be leftover/orphaned from an earlier version of this view,
// since confirmApprove() submits #approveForm directly instead of opening
// this modal. Left the modal's own submit protected below in case it's
// still reachable some other way, but this is worth removing if it's
// confirmed dead code, since two separate paths to the same approve route
// is a duplication risk in itself.
document.addEventListener('DOMContentLoaded', function () {
    var modalForm = document.getElementById('approveModalForm');
    if (modalForm) {
        modalForm.addEventListener('submit', function () {
            var token = document.getElementById('approveModalFormToken');
            if (token) { token.value = generateIdempotencyToken(); }
            var btn = document.getElementById('approveBtn');
            if (btn) { btn.disabled = true; btn.textContent = 'Approving...'; }
        });
    }

    var rejectForm = document.getElementById('rejectForm');
    if (rejectForm) {
        rejectForm.addEventListener('submit', function (e) {
            var reasonField = document.getElementById('rejection_reason');
            if (!reasonField.value.trim()) {
                e.preventDefault();
                reasonField.classList.add('is-invalid');
                return;
            }
            var token = document.getElementById('rejectFormToken');
            if (token) { token.value = generateIdempotencyToken(); }
            var btn = document.getElementById('rejectBtn');
            if (btn) { btn.disabled = true; btn.textContent = 'Rejecting...'; }
        });
    }
});
</script>
@endsection