@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Card Reconciliation</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('card-reconciliation.create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
          

          @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
              <strong>Validation Error!</strong>
              <ul class="mb-0">
                @foreach ($errors->all() as $error)
                  <li>{{ $error }}</li>
                @endforeach
              </ul>
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
          @endif

          @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
              <strong>Error!</strong> {{ session('error') }}
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
          @endif

          @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
              <strong>Success!</strong> {{ session('success') }}
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
          @endif

          <div class="table-responsive">
            <table class="table table-hover" id="value-table" style="width:100%">
              <thead>
                <tr>
                  <th>S.No</th>
                  <th>Receipt No</th>
                  <th>Settlement No</th>
                  <th>Settled Date</th>
                  <th>Channel</th>
                  <th>Supplier</th>
                  <th>Bank</th>
                  <th class="text-right">Total</th>
                  <th class="text-right">Settled Amt</th>
                  <th class="text-right">Commission</th>
                  <th>Status</th>
                  <th class="text-left">Actions</th>
                </tr>
              </thead>
              <tbody>
                @forelse($reconciliations as $index => $reconciliation)
                  <tr>
                    <td class="sno"></td>
                    <td>{{ $reconciliation->invoice_no ?? '-' }}</td>
                    <td>{{ $reconciliation->settlement_no ?? '-' }}</td>
                    <td>{{ $reconciliation->settlement_date ? sys_date($reconciliation->settlement_date) : '-' }}</td>
                    <td>{{ $reconciliation->paymentChannel->channel_name ?? '-' }}</td>
                    <td title="{{ $reconciliation->paymentChannel->supplier->name ?? '' }}">
                        {{ Str::limit($reconciliation->paymentChannel->supplier->name ?? '-', 20) }}
                    </td>
                    <td title="{{ $reconciliation->paymentChannel->bank->bank_name ?? '' }}">
                        {{ Str::limit($reconciliation->paymentChannel->bank->bank_name ?? '-', 15) }}
                    </td>
                    <td class="text-right">{{ number_format($reconciliation->total_amount,$currencyDecimals?? 2) }}</td>
                    <td class="text-right">{{ number_format($reconciliation->settled_amount,$currencyDecimals?? 2) }}</td>
                    <td class="text-right">{{ number_format($reconciliation->applied_commission,$currencyDecimals?? 2) }}</td>
                    <td>
                      @php $statusInfo = $statusOptions[$reconciliation->status] ?? ['label' => 'Unknown', 'badge' => 'secondary']; @endphp
                      <span class="badge badge-{{ $statusInfo['badge'] }}">{{ $statusInfo['label'] }}</span>
                    </td>
                    <td class="text-left text-nowrap">
                      <div class="d-inline-flex gap-1">
                        <a href="{{ route('card-reconciliation.show', $reconciliation->id) }}"
                           class="btn btn-sm btn-outline-primary rounded-pill px-3"
                           data-bs-toggle="tooltip"
                           title="View details">
                          <i class="mdi mdi-eye-outline"></i> View
                        </a>
                        @if ($reconciliation->status == 3)
                          <button type="button"
                                  class="btn btn-sm btn-outline-danger rounded-pill px-3 btn-reverse-settlement"
                                  data-bs-toggle="tooltip"
                                  title="Reverse this settlement"
                                  data-id="{{ $reconciliation->id }}"
                                  data-settlement-no="{{ $reconciliation->settlement_no }}"
                                  data-settlement-date="{{ $reconciliation->settlement_date ? sys_date($reconciliation->settlement_date) : '' }}">
                            <i class="mdi mdi-undo-variant"></i> Reverse
                          </button>
                        @endif
                        @if (in_array($reconciliation->id, $idsWithAuditLogs ?? []))
                          <button type="button"
                                  class="btn btn-sm btn-outline-secondary rounded-pill px-3 btn-audit-log"
                                  data-bs-toggle="tooltip"
                                  title="View audit log"
                                  data-id="{{ $reconciliation->id }}">
                            <i class="mdi mdi-history"></i> Audit Log
                          </button>
                        @endif
                      </div>
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="12" class="text-center">No records found</td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>

        </div>
      </div>
    </div>
  </div>

  <!-- Reverse Settlement Modal -->
  <div class="modal fade" id="reverseSettlementModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
      <form id="reverseSettlementForm" method="POST" action="">
        @csrf
        <input type="hidden" name="idempotency_token" id="reversal_idempotency_token">
        <div class="modal-content">
          <div class="modal-header bg-warning-subtle border-warning-subtle">
            <h5 class="modal-title fw-semibold">Confirm Card Reconciliation Reversal</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <p class="text-muted small">Reversing settlement <strong id="reverse_settlement_no_display"></strong>.
               A new reversal document will be created and the underlying receipts will be
               returned to Pending so they can be reconciled again. The original settlement
               record is kept for audit purposes.</p>

            <div class="mb-3">
              <label for="reversal_date_display" class="form-label text-uppercase small fw-bold text-muted">Reversal Date*</label>
              <!-- Read-only: the reversal must always be posted on the original doc date. -->
              <input type="text" class="form-control bg-light" id="reversal_date_display" disabled>
              <input type="hidden" name="reversal_date" id="reversal_date">
            </div>

            <div class="mb-3">
              <label for="reversal_reason" class="form-label text-uppercase small fw-bold text-muted">Reason for Reversal*</label>
              <textarea class="form-control" name="reversal_reason" id="reversal_reason" rows="3" required
                        placeholder="Please provide a reason for reversing this settlement..."></textarea>
            </div>

            <div class="form-check">
              <input class="form-check-input" type="checkbox" id="reversal_confirm_checkbox">
              <label class="form-check-label small" for="reversal_confirm_checkbox">
                I confirm that this reversal is necessary and understand it will create reversal accounting entries
              </label>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Close</button>
            <button type="submit" class="btn btn-warning rounded-pill px-3" id="reverseSettlementSubmit" disabled>
              <i class="mdi mdi-undo-variant"></i> Confirm Reversal
            </button>
          </div>
        </div>
      </form>
    </div>
  </div>

  <!-- Audit Log Modal -->
  <div class="modal fade" id="auditLogModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title fw-semibold"><i class="mdi mdi-history me-1"></i> Audit Log</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div id="auditLogLoading" class="text-center text-muted py-4" style="display:none;">
            <i class="mdi mdi-loading mdi-spin"></i> Loading...
          </div>
          <div id="auditLogEmpty" class="text-center text-muted py-4" style="display:none;">
            No audit log entries found for this record.
          </div>
          <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0" id="auditLogTable" style="display:none;">
              <thead class="table-light">
                <tr>
                  <th>Date</th>
                  <th>Reference No</th>
                  <th>User</th>
                  <th>Remarks</th>
                </tr>
              </thead>
              <tbody id="auditLogTableBody"></tbody>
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
$(document).ready(function () {
    $('#value-table').DataTable({
      
        order: [[2, 'desc']],
        language: {
            search: 'Search:',
            lengthMenu: 'Show _MENU_ entries'
        },
        drawCallback: function() {
            var api = this.api();
            var pageInfo = api.page.info();
            api.rows({ page: 'current' }).every(function(rowIdx, tableLoop, rowLoop) {
                $(this.node()).find('td.sno').text(pageInfo.start + rowLoop + 1);
            });
            initTooltips();
        }
    });

    function initTooltips() {
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function(el) {
            const existing = bootstrap.Tooltip.getInstance(el);
            if (existing) existing.dispose();
            new bootstrap.Tooltip(el);
        });
    }
    initTooltips();

    // Generate a fresh idempotency token, same pattern used by PDC reversal.
    function generateIdempotencyToken() {
        if (window.crypto && window.crypto.randomUUID) {
            return window.crypto.randomUUID();
        }
        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
            var r = Math.random() * 16 | 0, v = c === 'x' ? r : (r & 0x3 | 0x8);
            return v.toString(16);
        });
    }

    // ===== Reverse Settlement =====
    $(document).on('click', '.btn-reverse-settlement', function() {
        const id = $(this).data('id');
        const settlementNo = $(this).data('settlement-no');
        const settlementDate = $(this).data('settlement-date'); // e.g. "24-Aug-2026"
        const $btn = $(this);

        // Pre-flight check (bank-reconciled / already-reversed / not-settled) —
        // show the alert right here on click, before the reversal modal even opens.
        $btn.prop('disabled', true);
        $.ajax({
            url: '{{ url("card-reconciliation") }}/' + id + '/check-reversal',
            method: 'GET',
            dataType: 'json',
            success: function(response) {
                $btn.prop('disabled', false);
                if (!response.success) {
                    alert(response.message || 'This settlement cannot be reversed.');
                    return;
                }

                $('#reverseSettlementForm').attr('action', '{{ url("card-reconciliation") }}/' + id + '/reverse');
                $('#reverse_settlement_no_display').text(settlementNo);

                // The reversal MUST use the original doc date — shown read-only here,
                // enforced again server-side regardless of what's submitted.
                $('#reversal_date_display').val(settlementDate || '-');
                $('#reversal_date').val(settlementDate || '');

                $('#reversal_reason').val('');
                $('#reversal_confirm_checkbox').prop('checked', false);
                $('#reverseSettlementSubmit').prop('disabled', true);
                $('#reversal_idempotency_token').val(generateIdempotencyToken());

                $('#reverseSettlementModal').modal('show');
            },
            error: function() {
                $btn.prop('disabled', false);
                alert('Could not check this settlement right now. Please try again.');
            }
        });
    });

    // Submit only unlocks once the confirmation checkbox is ticked.
    $(document).on('change', '#reversal_confirm_checkbox', function() {
        $('#reverseSettlementSubmit').prop('disabled', !$(this).is(':checked'));
    });

    $('#reverseSettlementForm').on('submit', function(e) {
        if (!$('#reversal_reason').val().trim()) {
            e.preventDefault();
            alert('Please provide a reason for reversal.');
            return false;
        }
        if (!$('#reversal_confirm_checkbox').is(':checked')) {
            e.preventDefault();
            return false;
        }
        $('#reverseSettlementSubmit').prop('disabled', true)
            .html('<i class="mdi mdi-loading mdi-spin"></i> Reversing...');
    });

    // ===== Audit Log =====
    $(document).on('click', '.btn-audit-log', function() {
        const id = $(this).data('id');

        $('#auditLogTable').hide();
        $('#auditLogEmpty').hide();
        $('#auditLogLoading').show();
        $('#auditLogTableBody').empty();
        $('#auditLogModal').modal('show');

        $.ajax({
            url: '{{ url("card-reconciliation") }}/' + id + '/audit-logs',
            method: 'GET',
            dataType: 'json',
            success: function(response) {
                $('#auditLogLoading').hide();

                if (response.success && response.data && response.data.length > 0) {
                    response.data.forEach(function(log) {
                        const userName = (log.user && (log.user.name || log.user.username)) || '-';
                        const row = '<tr>' +
                            '<td>' + (log.created_at ? log.created_at.substring(0, 19).replace('T', ' ') : '-') + '</td>' +
                            '<td>' + (log.reference_no || '-') + '</td>' +
                            '<td>' + userName + '</td>' +
                            '<td>' + (log.remarks || '-') + '</td>' +
                            '</tr>';
                        $('#auditLogTableBody').append(row);
                    });
                    $('#auditLogTable').show();
                } else {
                    $('#auditLogEmpty').show();
                }
            },
            error: function() {
                $('#auditLogLoading').hide();
                $('#auditLogEmpty').text('Failed to load audit log.').show();
            }
        });
    });
});
</script>
@endsection
