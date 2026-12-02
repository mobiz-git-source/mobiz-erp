@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Print Jobs</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                    @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show">
                        {{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    @endif
                    @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show">
                        {{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    @endif

                    <form id="bulkForm" action="{{ route('print-jobs.bulk-update') }}" method="POST">
                        @csrf
                        {{-- Toolbar: Bulk Action | Apply | Filter  (all on one row) --}}
                        <div class="d-flex align-items-center mb-2" style="gap:8px;">
                            <select name="bulk_status" class="form-select form-control" id="bulkStatus" style="width:180px;">
                                <option value="">Bulk Action</option>
                                <option value="pending">Mark as Pending</option>
                                <option value="done">Mark as Done</option>
                                <option value="error">Mark as Error</option>
                                <option value="cancelled">Mark as Cancelled</option>
                            </select>
                            <div id="errorRemarksContainer" style="display:none;">
                                <input type="text" name="bulk_error_remarks" class="form-control" placeholder="Error remarks..." style="width:200px;">
                            </div>
                            <button type="button" class="btn btn-primary" onclick="applyBulkAction()">Apply</button>
                            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#filterModal">
                                <i class="mdi mdi-filter"></i> Filter
                            </button>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover" id="value-table" style="width:100%">
                                <thead class="thead-dark">
                                    <tr>
                                        <th width="40"><input type="checkbox" id="selectAll"></th>
                                        <th>No</th>
                                        <th>Job ID</th>
                                        <th>Type</th>
                                        <th>Product Name</th>
                                        <th>Location</th>
                                        <th>Qty</th>
                                        <th>Printed</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                        <th>Error Remarks</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filter Modal -->
<div class="modal fade" id="filterModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Filter Print Jobs</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-3">
                        <label class="form-label">Status</label>
                        <select class="form-select form-control" id="filter_status">
                            <option value="all">All</option>
                            <option value="pending">Pending</option>
                            <option value="done">Done</option>
                            <option value="error">Error</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">From Date</label>
                        <input type="date" class="form-control" id="filter_date_from">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">To Date</label>
                        <input type="date" class="form-control" id="filter_date_to">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Location</label>
                        <select class="form-select form-control" id="filter_location">
                            <option value="all">All</option>
                            @foreach($locations as $loc)
                            <option value="{{ $loc->code ?? $loc->id }}">{{ $loc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="resetFilters()" data-bs-dismiss="modal">Reset</button>
                <button type="button" class="btn btn-primary" onclick="applyFilters()" data-bs-dismiss="modal">Apply</button>
            </div>
        </div>
    </div>
</div>

<!-- ZPL Data Modal -->
<div class="modal fade" id="zplModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">ZPL Data</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <pre id="zplModalContent" style="white-space:pre-wrap; word-break:break-word; max-height:60vh; overflow:auto; background:#f8f9fa; padding:10px; border-radius:4px;"></pre>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Error Modal -->
<div class="modal fade" id="errorModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Mark as Error</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="errorForm">
                <div class="modal-body">
                    <input type="hidden" id="errorJobId">
                    <div class="mb-3">
                        <label class="form-label">Error Remarks <span class="text-danger">*</span></label>
                        <textarea id="error_remarks" class="form-control" rows="3" placeholder="Describe the error..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Mark as Error</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
var CSRF_TOKEN = '{{ csrf_token() }}';
var AJAX_URL  = '{{ route("print-jobs.data") }}';
var storeId   = '{{ $storeId }}';
var activeFilters = { status: 'all', date_from: '', date_to: '', location_code: 'all' };

(function initTable() {
    function tryInit() {
        if (typeof $ === 'undefined' || typeof $.fn.DataTable === 'undefined') {
            setTimeout(tryInit, 150); return;
        }
        var table = $('#value-table').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: AJAX_URL,
                type: 'GET',
                data: function (d) {
                    d.store_id      = storeId;
                    d.status        = activeFilters.status;
                    d.date_from     = activeFilters.date_from;
                    d.date_to       = activeFilters.date_to;
                    d.location_code = activeFilters.location_code;
                },
                error: function (xhr) { console.error('AJAX error:', xhr.status, xhr.responseText); }
            },
            columns: [
                { data: 0,  orderable: false, width: '40px' },   // checkbox
                { data: 1,  width: '45px' },                     // no
                { data: 2,  width: '90px' },                     // job id
                { data: 3,  width: '70px' },                     // type
                { data: 4,  width: '220px' },                    // product name
                                             // zpl data
                { data: 6,  width: '70px' },                     // location
                { data: 7,  width: '45px' },                     // qty
                { data: 8,  width: '55px' },                     // printed
                { data: 9,  width: '80px', orderable: false },   // status
                { data: 10, width: '85px' },                     // date
                { data: 11, width: '120px' },                    // error remarks
                { data: 12, width: '120px', orderable: false }   // action
            ],
         
            order: [[1, 'desc']],
            dom: '<"d-flex align-items-center justify-content-between mb-2"lf>rtip',
            language: {
                search: '',
                searchPlaceholder: 'Search job ID, status, location...',
                processing: 'Loading...',
                zeroRecords: 'No print jobs found',
                emptyTable: 'No print jobs available',
                lengthMenu: 'Show _MENU_ entries'
            }
        });
        window._printJobTable = table;

        $('#selectAll').on('change', function () {
            $('.job-checkbox').prop('checked', $(this).prop('checked'));
        });
        $('#bulkStatus').on('change', function () {
            $('#errorRemarksContainer').toggle($(this).val() === 'error');
        });
        $(document).on('click', '.status-change', function (e) {
            e.preventDefault();
            var jobId = $(this).data('id'), status = $(this).data('status');
            if (status === 'error') { $('#errorJobId').val(jobId); $('#error_remarks').val(''); return; }
            updateJobStatus(jobId, status);
        });
        $(document).on('click', '.view-zpl-btn', function () {
            var zpl = $(this).attr('data-zpl');
            try {
                var parsed = JSON.parse(zpl);
                $('#zplModalContent').text(JSON.stringify(parsed, null, 2));
            } catch (e) {
                $('#zplModalContent').text(zpl);
            }
            $('#zplModal').modal('show');
        });
        $('#errorForm').on('submit', function (e) {
            e.preventDefault();
            var remarks = $('#error_remarks').val().trim();
            if (!remarks) { alert('Please enter error remarks'); return; }
            updateJobStatus($('#errorJobId').val(), 'error', remarks);
        });
    }
    document.readyState === 'loading'
        ? document.addEventListener('DOMContentLoaded', tryInit)
        : tryInit();
})();

function applyFilters() {
    activeFilters = {
        status:        $('#filter_status').val(),
        date_from:     $('#filter_date_from').val(),
        date_to:       $('#filter_date_to').val(),
        location_code: $('#filter_location').val()
    };
    if (window._printJobTable) window._printJobTable.ajax.reload();
}
function resetFilters() {
    activeFilters = { status: 'all', date_from: '', date_to: '', location_code: 'all' };
    $('#filter_status').val('all'); $('#filter_date_from').val('');
    $('#filter_date_to').val(''); $('#filter_location').val('all');
    if (window._printJobTable) window._printJobTable.ajax.reload();
}
function applyBulkAction() {
    var checked = $('.job-checkbox:checked');
    if (!checked.length) { alert('Please select at least one job'); return; }
    var status = $('#bulkStatus').val();
    if (!status) { alert('Please select an action'); return; }
    if (status === 'error' && !$('input[name="bulk_error_remarks"]').val().trim()) {
        alert('Please enter error remarks'); return;
    }
    if (confirm('Update ' + checked.length + ' job(s) to ' + status + '?')) $('#bulkForm').submit();
}
function updateJobStatus(jobId, status, errorRemarks) {
    if (status !== 'error' && !confirm('Change status to ' + status + '?')) return;
    $.ajax({
        url: '{{ url("print-jobs") }}/' + jobId + '/update-status',
        type: 'POST', dataType: 'json',
        data: { _token: CSRF_TOKEN, status: status, error_remarks: errorRemarks },
        success: function (r) {
            if (!r.success) { showAlert(r.message || 'Update failed', 'error'); return; }
            $('#errorModal').modal('hide');
            showAlert('Status updated successfully', 'success');
            if (window._printJobTable) window._printJobTable.ajax.reload(null, false);
        },
        error: function (xhr) {
            showAlert(xhr.status === 404 ? 'Job not found' : xhr.status === 422 ? 'Validation failed' : 'Server error', 'error');
            $('#errorModal').modal('hide');
        }
    });
}
function showAlert(message, type) {
    $('.alert-dismissible').alert('close');
    var html = '<div class="alert alert-' + (type === 'success' ? 'success' : 'danger') + ' alert-dismissible fade show mt-2">'
        + message + '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    $('.card-title').after(html);
    setTimeout(function () { $('.alert').alert('close'); }, 4000);
}
</script>
<style>
.text-truncate { white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.badge { padding:6px 12px; font-weight:500; }
.dataTables_wrapper .dataTables_length { float: left; }
.dataTables_wrapper .dataTables_filter { float: right; }
.dataTables_wrapper .dataTables_filter input { margin-left: 6px; }
</style>
@endsection