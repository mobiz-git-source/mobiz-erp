@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<style>
    .dr-filters .form-label { font-size: 12px; font-weight: 600; color: #6c757d; margin-bottom: 4px; }
    .dr-badge { display:inline-block; padding:4px 10px; border-radius:999px; font-size:11px; font-weight:600; white-space:nowrap; }
    .dr-badge.pending   { background:#fff4e5; color:#b26a00; }
    .dr-badge.scheduled { background:#e7f1ff; color:#1d5fbf; }
    .dr-badge.delivered { background:#e6f7ee; color:#1a7f4b; }
    #value-table td { vertical-align: middle; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Delivery Report</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">

          

          <div class="row dr-filters align-items-end mz-filters">
            <div class="col-md-3 col-sm-6 mb-2">
              <label class="form-label" for="driver_id">Driver</label>
              <select class="form-control" id="driver_id">
                <option value="0">All drivers</option>
                @foreach($driver as $use)
                  <option value="{{ $use->id }}">{{ $use->name }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
              <label class="form-label" for="status">Status</label>
              <select class="form-control" id="status">
                <option value="">All</option>
                <option value="pending">Schedule pending</option>
                <option value="scheduled">Scheduled</option>
                <option value="delivered">Delivered</option>
              </select>
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
              <label class="form-label" for="from_date">From</label>
              <input type="date" class="form-control" id="from_date">
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
              <label class="form-label" for="to_date">To</label>
              <input type="date" class="form-control" id="to_date">
            </div>
            <div class="col-md-3 col-sm-12 mb-2">
              <button type="button" class="btn btn-primary" id="btn-apply">Apply</button>
              <button type="button" class="btn btn-light" id="btn-reset">Reset</button>
            </div>
          </div>

          @if($message = Session::get('success'))
            <div class="alert alert-success mt-2"><p class="mb-0">{{ $message }}</p></div>
          @endif

          <div class="table-responsive mt-3">
            <table class="table table-hover w-100" id="value-table">
              <thead>
                <tr>
                  <th>Date</th>
                  <th>Customer</th>
                  <th>Pick List No</th>
                  <th>Delivery Note No</th>
                  <th>SO No</th>
                  <th>Driver</th>
                  <th>Scheduled Date</th>
                  <th>Status</th>
                  <th></th>
                </tr>
              </thead>
              <tbody></tbody>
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
$(function () {
    var statusLabels = {
        pending:   'Schedule pending',
        scheduled: 'Scheduled',
        delivered: 'Delivered'
    };

    function esc(s) {
        return $('<div>').text(s == null ? '' : s).html();
    }

    var table = $('#value-table').DataTable({
        processing: true,
        serverSide: true,
  
        order: [[0, 'desc']],
        ajax: {
            url: "{{ route('delivery-report.data') }}",
            data: function (d) {
                d.driver_id = $('#driver_id').val();
                d.status    = $('#status').val();
                d.from_date = $('#from_date').val();
                d.to_date   = $('#to_date').val();
            },
            error: function (xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.error) || 'Could not load delivery report.';
                alert(msg);
            }
        },
        columns: [
            { data: 'in_date' },
            { data: 'customer_name', render: esc },
            { data: 'picklist_no', render: esc },
            { data: 'dn_no', render: esc },
            { data: 'so_no', render: esc },
            { data: 'driver_name', render: function (v) { return v ? esc(v) : '<span class="text-muted">—</span>'; } },
            { data: 'schedule_date', render: function (v) { return v ? esc(v) : '<span class="text-muted">—</span>'; } },
            { data: 'status', render: function (v) {
                return '<span class="dr-badge ' + v + '">' + (statusLabels[v] || v) + '</span>';
            }},
            { data: 'print_url', orderable: false, searchable: false, render: function (v) {
                return '<a href="' + v + '" target="_blank" class="btn btn-info btn-sm">Print</a>';
            }}
        ],
        language: {
            emptyTable: 'Sorry, no records found!',
            processing: 'Loading…'
        }
    });

    $('#btn-apply').on('click', function () { table.ajax.reload(); });
    $('#driver_id, #status').on('change', function () { table.ajax.reload(); });
    $('#btn-reset').on('click', function () {
        $('#driver_id').val('0');
        $('#status').val('');
        $('#from_date, #to_date').val('');
        table.search('').ajax.reload();
    });
});
</script>
@endsection
