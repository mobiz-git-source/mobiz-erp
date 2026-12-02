@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
<style>
  .mz-tbl-wrap { padding:6px 12px 12px; }
  #bank-transfer-table { width:100% !important; border-collapse:collapse !important; font-size:.82rem; margin:0 !important; }
  #bank-transfer-table thead th { text-align:left; font-size:var(--mz-th-size); letter-spacing:.05em; text-transform:uppercase; color:var(--mz-th-color); font-weight:700;
               padding:8px 10px !important; border-bottom:1px solid var(--line) !important; background:var(--soft); white-space:nowrap; }
  #bank-transfer-table tbody td { padding:6px 10px !important; line-height:1.35; border-bottom:1px solid #f1f2f6; vertical-align:middle; white-space:nowrap; border-top:0 !important; }
  #bank-transfer-table tbody tr:hover td { background:#fafaff; }
  #bank-transfer-table th.n, #bank-transfer-table td.n { text-align:right; }
  #bank-transfer-table .mz-narr { max-width:280px; white-space:normal; overflow:hidden; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; color:#475569; }
  .mz .dataTables_wrapper .dataTables_filter input { height:32px; border:1px solid #e3e7ef; border-radius:9px; padding:0 11px; font-size:.8rem; margin-left:6px; outline:none; }
  .mz .dataTables_wrapper .dataTables_length select { height:32px; border:1px solid #e3e7ef; border-radius:9px; padding:0 26px 0 8px; font-size:.8rem; }
  .mz .dataTables_wrapper .dataTables_info, .mz .dataTables_wrapper .dataTables_length, .mz .dataTables_wrapper .dataTables_filter { font-size:.78rem; color:var(--muted); padding:6px 0; }
  .mz-acts { display:inline-flex; gap:6px; align-items:center; flex-wrap:nowrap; }
  #auditLogContent table { font-size:.8rem; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div>
          <h1>Bank transfers</h1>
          <p>Money moved between your own bank and cash accounts. Cancelling posts a reversal on the transfer's date.</p>
        </div>
        <div class="mz-right">
          <a href="{{ url('accounts-bank-transfer/create') }}" class="mz-hb solid"><i class="mdi mdi-plus"></i> New transfer</a>
        </div>
      </div>

      @if ($message = Session::get('success'))<div class="mz-alert ok">{{ $message }}</div>@endif
      @if ($message = Session::get('info'))<div class="mz-alert info">{{ $message }}</div>@endif
      @if ($message = Session::get('error'))<div class="mz-alert err">{{ $message }}</div>@endif

      <div class="mz-card">
        <div class="mz-tbl-wrap">
          <table class="table" id="bank-transfer-table">
            <thead>
              <tr>
                <th>#</th><th>Voucher</th><th>Date</th><th>From</th><th>To</th><th>Type</th><th>Narration</th><th class="n">Amount</th><th>Status</th>
              </tr>
            </thead>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Cancel Modal -->
<div class="modal fade mz-modal" id="cancelModal" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <form method="POST" id="cancelForm" style="width:100%">
      @csrf
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Cancel bank transfer <span id="cancel_voucher"></span></h5>
          <button type="button" class="close" data-bs-dismiss="modal" data-dismiss="modal" aria-label="Close">&times;</button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="transfer_id" id="transfer_id">
          <input type="hidden" name="idempotency_token" id="cancel_idempotency_token" value="">
          <div class="form-group mb-2">
            <label>Reversal date</label>
            <input type="date" name="in_date" id="cancel_in_date" class="form-control" required readonly>
            <div class="mz-sub" style="margin-top:4px">The reversal is posted on the transfer's own date.</div>
          </div>
          <div class="form-group">
            <label>Reason</label>
            <textarea name="cancel_reason" class="form-control" rows="3" minlength="3" required placeholder="Why is this transfer cancelled?"></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal" data-dismiss="modal">Close</button>
          <button type="submit" class="btn btn-danger">Cancel transfer</button>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- Audit Log Modal -->
<div class="modal fade mz-modal" id="auditLogModal" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Cancellation reason / audit log</h5>
        <button type="button" class="close" data-bs-dismiss="modal" data-dismiss="modal" aria-label="Close">&times;</button>
      </div>
      <div class="modal-body" id="auditLogContent"></div>
    </div>
  </div>
</div>
@endsection

@section('script')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/2.1.4/toastr.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/2.1.4/toastr.min.js"></script>
<script>
function btEsc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }

$(document).ready(function () {
    var table = $('#bank-transfer-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ url('accounts-bank-transfer') }}",
            type: 'GET',
            error: function (xhr) {
                toastr.error((xhr.responseJSON && xhr.responseJSON.error) || 'Could not load bank transfers. Please try again.');
            }
        },
        columns: [
            { data: 0, orderable: false, width: '36px' },
            { data: 1 },
            { data: 2 },
            { data: 3 },
            { data: 4 },
            { data: 5 },
            { data: 6, orderable: false },
            { data: 7, className: 'n' },
            {
                data: 8, orderable: false,
                render: function (r) {
                    var h = '<span class="mz-acts">' + (r.status == 0 ? '<span class="pill cancel">Cancelled</span>' : '<span class="pill ok">Confirmed</span>');
                    if (r.has_log) h += '<button type="button" class="mz-btn" onclick="showAuditLog(' + r.id + ')"><i class="mdi mdi-file-document-outline"></i> Log</button>';
                    if (r.status != 0) h += '<button type="button" class="mz-btn warn cancel-btn" data-id="' + r.id + '" data-voucher="' + btEsc(r.voucher) + '" data-date="' + btEsc(r.date) + '">Cancel</button>';
                    return h + '</span>';
                }
            }
        ],
        order: [[1, 'desc']],
        pageLength: 25,
        language: {
            processing: 'Loading…',
            emptyTable: 'No bank transfers yet.',
            zeroRecords: 'No matching bank transfers.',
            search: '',
            searchPlaceholder: 'Search voucher, bank, narration…'
        }
    });

    $('#bank-transfer-table').on('click', '.cancel-btn', function () {
        var token = (window.crypto && crypto.randomUUID) ? crypto.randomUUID()
            : 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) { var r = Math.random() * 16 | 0; return (c === 'x' ? r : (r & 0x3 | 0x8)).toString(16); });
        $('#transfer_id').val($(this).data('id'));
        $('#cancel_in_date').val($(this).data('date'));
        $('#cancel_voucher').text($(this).data('voucher'));
        $('#cancel_idempotency_token').val(token);
        $('#cancelModal').modal('show');
    });

    $('#cancelForm').on('submit', function (e) {
        e.preventDefault();
        var id = $('#transfer_id').val();
        var $btn = $(this).find('button[type="submit"]');
        $btn.prop('disabled', true).text('Cancelling…');

        $.ajax({
            url: "{{ url('accounts-bank-transfer-cancel') }}/" + id,
            type: 'POST',
            data: $(this).serialize(),
            success: function (res) {
                if (res.success) {
                    $('#cancelModal').modal('hide');
                    table.ajax.reload(null, false);
                    toastr.success(res.message || 'Bank transfer cancelled.');
                } else {
                    toastr.error(res.message || 'Could not cancel the bank transfer.');
                    if (res.message && res.message.indexOf('already') !== -1) {
                        $('#cancelModal').modal('hide');
                        table.ajax.reload(null, false);
                    }
                }
            },
            error: function (xhr) {
                var j = xhr.responseJSON || {};
                var msg = j.message || 'Unknown error';
                if (j.errors) { msg = Object.values(j.errors).map(function (a) { return a[0]; }).join(' '); }
                toastr.error(msg);
            },
            complete: function () { $btn.prop('disabled', false).text('Cancel transfer'); }
        });
    });

    $('#cancelModal').on('hidden.bs.modal', function () {
        $('#cancelForm')[0].reset();
        $('#transfer_id, #cancel_idempotency_token').val('');
    });
});

function showAuditLog(transferId) {
    $('#auditLogContent').html('<div class="text-center mz-sub" style="padding:20px">Loading…</div>');
    $('#auditLogModal').modal('show');

    fetch("{{ url('accounts-bank-transfer/audit-log') }}/" + transferId)
        .then(function (res) { return res.json(); })
        .then(function (data) {
            if (!(data.success && data.logs.length)) {
                $('#auditLogContent').html('<div class="mz-alert info">No audit log for this bank transfer.</div>');
                return;
            }
            var h = '<div class="table-responsive"><table class="table table-sm"><thead><tr><th>Reference</th><th>Reason</th><th>Internal remarks</th><th>User</th><th>Date</th><th>Time</th><th>Logged on</th></tr></thead><tbody>';
            data.logs.forEach(function (l) {
                h += '<tr><td>' + btEsc(l.reference_no) + '</td><td style="white-space:normal">' + btEsc(l.remarks) + '</td><td style="white-space:normal">' + btEsc(l.internal_remarks || '–') + '</td><td>' + btEsc(l.user) + '</td><td>' + btEsc(l.date) + '</td><td>' + btEsc(l.time) + '</td><td>' + btEsc(l.created_at) + '</td></tr>';
            });
            $('#auditLogContent').html(h + '</tbody></table></div>');
        })
        .catch(function () { $('#auditLogContent').html('<div class="mz-alert err">Could not load the audit log. Please try again.</div>'); });
}
</script>
@endsection
