@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Material Requests</h1></div><div class="mz-right"><a class="mz-hb" href="{{ url('material-request/orders') }}"><i class="mdi mdi-view-dashboard-outline"></i> By production order</a> <a class="mz-hb solid" href="{{ url('material-request/create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    

                    @if(session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif

                    <!-- Filter Form -->
                    <form id="filter-form" method="GET" class="mb-3">
                        <div class="row">
                            <div class="col-md-3">
                                <select name="from_warehouse" class="form-control filter-input">
                                    <option value="">From Warehouse</option>
                                    @foreach($warehouses as $warehouse)
                                        <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <select name="to_warehouse" class="form-control filter-input">
                                    <option value="">To Warehouse</option>
                                    @foreach($warehouses as $warehouse)
                                        <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <select name="workcenter_id" class="form-control filter-input">
                                    <option value="">Workcenter</option>
                                    @foreach($workcenters as $workcenter)
                                        <option value="{{ $workcenter->id }}">{{ $workcenter->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <select name="shift_id" class="form-control filter-input">
                                    <option value="">Shift</option>
                                    @foreach($shifts as $shift)
                                        <option value="{{ $shift->id }}">{{ $shift->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="row mt-2 mz-filters">
                            <div class="col-md-3">
                                <label>From Date</label>
<input type="date" name="from_date" class="form-control filter-input" placeholder="From Date">
                            </div>
                            <div class="col-md-3">
                                <label>To Date</label>
<input type="date" name="to_date" class="form-control filter-input" placeholder="To Date">
                            </div>
                            <div class="col-md-3">
                                <label>Status</label>
<select name="status" class="form-control filter-input">
                                    <option value="">All Status</option>
                                    <option value="Draft">Draft</option>
                                    <option value="Approved">Approved</option>
                                    <option value="Rejected">Rejected</option>
                                    <option value="Request">Request</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <button type="button" id="apply-filters" class="btn btn-primary">Filter</button>
                                <button type="button" id="reset-filters" class="btn btn-secondary">Reset</button>
                            </div>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-hover" id="value-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Request No</th>
                                    <th>Production Order</th>
                                    <th>From Location</th>
                                    <th>To Location</th>
                                    <th>Workcenter</th>
                                    <th>Shift</th>
                                    <th>Status</th>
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
@endsection

@section('script')
<script>
$(document).ready(function () {
    // Initialize DataTable
    var table = $('#value-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '{{ route("material-request.list") }}',
            type: 'GET',
            data: function(d) {
                // Add filter values to the request
                d.from_warehouse = $('#filter-form select[name="from_warehouse"]').val();
                d.to_warehouse = $('#filter-form select[name="to_warehouse"]').val();
                d.workcenter_id = $('#filter-form select[name="workcenter_id"]').val();
                d.shift_id = $('#filter-form select[name="shift_id"]').val();
                d.from_date = $('#filter-form input[name="from_date"]').val();
                d.to_date = $('#filter-form input[name="to_date"]').val();
                d.status = $('#filter-form select[name="status"]').val();
            }
        },
        columns: [
            { data: 0, name: 'request_date' },
            { data: 1, name: 'request_no' },
            { data: 2, name: 'production_order_id' },
            { data: 3, name: 'from_warehouse_id' },
            { data: 4, name: 'to_warehouse_id' },
            { data: 5, name: 'workcenter_id' },
            { data: 6, name: 'shift_id' },
            { data: 7, name: 'status', orderable: false },
            { data: 8, name: 'action', orderable: false, searchable: false }
        ],
        order: [[0, 'desc']],
        search: { search: @json((string) request('order', '')) },   // (2026-11-28) opened from "Materials by production order"
       
        language: {
            processing: '<i class="fas fa-spinner fa-spin"></i> Loading...',
            emptyTable: 'No records found!'
        },
        drawCallback: function() {
            // Any additional processing after table draw
        }
    });

    // Apply filters
    $('#apply-filters').on('click', function() {
        table.ajax.reload();
    });

    // Reset filters
    $('#reset-filters').on('click', function() {
        $('#filter-form select[name="from_warehouse"]').val('');
        $('#filter-form select[name="to_warehouse"]').val('');
        $('#filter-form select[name="workcenter_id"]').val('');
        $('#filter-form select[name="shift_id"]').val('');
        $('#filter-form input[name="from_date"]').val('');
        $('#filter-form input[name="to_date"]').val('');
        $('#filter-form select[name="status"]').val('');
        table.ajax.reload();
    });

    // Trigger filter on Enter key in date inputs
    $('#filter-form input').on('keypress', function(e) {
        if (e.which == 13) {
            table.ajax.reload();
        }
    });
});
</script>
@endsection