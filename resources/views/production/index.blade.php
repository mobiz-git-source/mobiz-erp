@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<style>
    /* Table always fills the full card width. */
    #productionTable { width: 100% !important; }
    #productionTable th, #productionTable td { vertical-align: middle; }

    /* Fixed-length Product column: long names are cut with "…" instead of
       stretching the row; the full name shows on hover (title attribute). */
    /* (2026-11-16) the product column takes the room left over (was a fixed 420px that pushed Action off screen) */
    #productionTable th.col-product { min-width: 220px; }
    #productionTable .prod-name {
        display: block;
        max-width: 20vw;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        vertical-align: middle;
    }
    /* (2026-11-16) filter bar */
    .pr-filters { display:grid; grid-template-columns:repeat(auto-fill, minmax(190px, 1fr)); gap:12px 14px; align-items:end;
                  padding:14px 16px; margin-bottom:14px; background:#f8f9fc; border:1px solid var(--line); border-radius:12px; }
    .pr-filters .f { display:flex; flex-direction:column; min-width:0; }
    .pr-filters .f label { margin-bottom:5px; }
    .pr-filters .form-control { height:38px; }
    .pr-clear { position:relative; }
    /* (2026-11-18) the clear button sat on the calendar icon: it now sits to the left of it, shows only when there is a date,
       and a click anywhere on the field opens the calendar */
    .pr-clear .form-control { padding-right:58px; cursor:pointer; }
    .pr-clear .form-control::-webkit-calendar-picker-indicator { cursor:pointer; }
    .pr-clear button { position:absolute; right:36px; top:50%; transform:translateY(-50%); z-index:2; border:0; background:none; color:#9ca3af; font-size:1.05rem; line-height:1; padding:2px 4px; cursor:pointer; }
    .pr-clear input:placeholder-shown + button, .pr-clear input.pr-empty + button { display:none; }
    .pr-clear button:hover { color:#c2362f; }
    .pr-filters .acts { flex-direction:row; gap:8px; }
    .pr-filters .acts .btn { height:38px; display:inline-flex; align-items:center; gap:6px; padding:0 16px; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Productions</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">


                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show">
                            {{ session('success') }}
                            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                        </div>
                    @endif

                    {{-- FILTERS (2026-11-16: one even grid; the date "x" sits inside the field) --}}
                    <div class="pr-filters">
                        <div class="f">
                            <label for="date_type">Date Type</label>
                            <select id="date_type" class="form-control">
                                <option value="created_date" {{ ($filters['date_type'] ?? 'created_date') == 'created_date' ? 'selected' : '' }}>Created Date</option>
                                <option value="prod_date"    {{ ($filters['date_type'] ?? '') == 'prod_date' ? 'selected' : '' }}>Prod Date</option>
                            </select>
                        </div>
                        <div class="f">
                            <label for="from_date">From Date</label>
                            <div class="pr-clear">
                                <input type="date" id="from_date" class="form-control"
                                       value="{{ $filters['from_date'] ? \Carbon\Carbon::parse($filters['from_date'])->format('Y-m-d') : '' }}">
                                <button type="button" title="Clear" onclick="$('#from_date').val('').trigger('change')">&times;</button>
                            </div>
                        </div>
                        <div class="f">
                            <label for="to_date">To Date</label>
                            <div class="pr-clear">
                                <input type="date" id="to_date" class="form-control"
                                       value="{{ $filters['to_date'] ? \Carbon\Carbon::parse($filters['to_date'])->format('Y-m-d') : '' }}">
                                <button type="button" title="Clear" onclick="$('#to_date').val('').trigger('change')">&times;</button>
                            </div>
                        </div>
                        <div class="f">
                            <label for="production_no">Production No</label>
                            <input type="text" id="production_no" class="form-control" placeholder="e.g. PD25113" value="{{ $filters['production_no'] }}">
                        </div>
                        <div class="f">
                            <label for="status_filter">Status</label>
                            <select id="status_filter" class="form-control">
                                <option value="all"  {{ $filters['status_filter']=='all'  ? 'selected':'' }}>All Status</option>
                                <option value="0"    {{ $filters['status_filter']=='0'    ? 'selected':'' }}>Cancelled</option>
                                <option value="1"    {{ $filters['status_filter']=='1'    ? 'selected':'' }}>Pending</option>
                                <option value="2"    {{ $filters['status_filter']=='2'    ? 'selected':'' }}>Confirmed</option>
                                <option value="5"    {{ $filters['status_filter']=='5'    ? 'selected':'' }}>Awaiting Approval</option>
                                <option value="approved" {{ $filters['status_filter']=='approved' ? 'selected':'' }}>Approved (cost check)</option>
                            </select>
                        </div>
                        <div class="f">
                            <label for="location_filter">Location</label>
                            <select id="location_filter" class="form-control">
                                <option value="all">All Locations</option>
                                @foreach($locations as $loc)
                                    <option value="{{ $loc->id }}" {{ $filters['location_filter']==$loc->id ? 'selected':'' }}>{{ $loc->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="f">
                            <label for="shift_filter">Shift</label>
                            <select id="shift_filter" class="form-control">
                                <option value="all">All Shifts</option>
                                @foreach($shifts as $shift)
                                    <option value="{{ $shift->id }}" {{ $filters['shift_filter']==$shift->id ? 'selected':'' }}>{{ $shift->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="f">
                            <label for="work_center_filter">Work Center</label>
                            <select id="work_center_filter" class="form-control">
                                <option value="all">All Work Centers</option>
                                @foreach($workCenters as $wc)
                                    <option value="{{ $wc->id }}" {{ $filters['work_center_filter']==$wc->id ? 'selected':'' }}>{{ $wc->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="f acts">
                            <button id="applyFilters" class="btn btn-primary"><i class="mdi mdi-filter-outline"></i> Apply</button>
                            <button id="resetFilters" class="btn btn-light"><i class="mdi mdi-refresh"></i> Reset</button>
                        </div>
                    </div>

                    {{-- TABLE --}}
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered thead-dark" id="productionTable" style="width:100%">
                            <thead class="thead-dark">
                                <tr>
                                    <th>Created</th>
                                    <th>Prod Date</th>
                                    <th>Prod No</th>
                                    <th>Order No</th>
                                    <th class="col-product">Product</th>
                                    <th>Unit</th>
                                    <th class="text-right">Qty</th>
                                    <th>Status</th>
                                    <th>Shift</th>
                                    <th>Location</th>
                                    <th>Work Center</th>
                                    <th>Action</th>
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
    var table = $('#productionTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '{{ route("production.index.ajax") }}',
            type: 'GET',
            data: function (d) {
                d.from_date          = $('#from_date').val();
                d.to_date            = $('#to_date').val();
                d.date_type          = $('#date_type').val();
                d.production_no      = $('#production_no').val();
                d.status_filter      = $('#status_filter').val();
                d.location_filter    = $('#location_filter').val();
                d.shift_filter       = $('#shift_filter').val();
                d.work_center_filter = $('#work_center_filter').val();
            }
        },
        columns: [
            { data: 0 },                                  // Created Date
            { data: 1 },                                  // Prod Date
            { data: 2 },                                  // Production No
            { data: 3 },                                  // Order No
            { data: 4, className: 'col-product-cell',     // Product (fixed width, ellipsis + hover title)
              render: function (data, type) {
                  if (type !== 'display') return data;
                  var safe = $('<div>').text(data == null ? '' : data).html().replace(/"/g, '&quot;');
                  return '<span class="prod-name" title="' + safe + '">' + safe + '</span>';
              } },
            { data: 5 },                                  // Unit
            { data: 6, className: 'text-right' },         // Quantity
            { data: 7, orderable: false },                // Status
            { data: 8 },                                  // Shift
            { data: 9 },                                  // Location
            { data: 10 },                                 // Work Center
            { data: 11, orderable: false },               // Action
        ],
        autoWidth: false,   // let the table stretch to 100% instead of DataTables' computed widths
        order: [[0, 'desc']],
        language: {
            processing: 'Loading...',
            zeroRecords: 'No productions found for the selected filters.',
            search: '',
            searchPlaceholder: 'Search production, product...'
        },
        dom: '<"d-flex justify-content-between align-items-center mb-2"lf>rtip'
    });

    // Apply filters
    $('#applyFilters').on('click', function () {
        table.ajax.reload();
    });

    // When production_no is typed, dim the date fields to show they're ignored
    $('#production_no').on('input', function () {
        var hasProdNo = $(this).val().trim().length > 0;
        $('#from_date, #to_date').closest('.input-group').css('opacity', hasProdNo ? 0.4 : 1);
        $('#from_date, #to_date').prop('disabled', hasProdNo);
        if (hasProdNo) {
            $('#from_date, #to_date').closest('.f').find('label small').text('(ignored)').css('color','orange');
        } else {
            $('#from_date, #to_date').closest('.f').find('label small').text('(Prod Date)').css('color','');
        }
    });

    // Enter key on production_no triggers reload
    $('#production_no').on('keydown', function (e) {
        if (e.key === 'Enter') table.ajax.reload();
    });

    // Reset all filters
    $('#resetFilters').on('click', function () {
        $('#from_date, #to_date, #production_no').val('');
        $('#status_filter, #location_filter, #shift_filter, #work_center_filter').val('all');
        table.ajax.reload();
    });

    // Date validation
    // (2026-11-18) whole field opens the calendar; the clear button only when there is a date
    $('.pr-clear input[type=date]').each(function () {
        var i = this, sync = function () { $(i).toggleClass('pr-empty', !i.value); };
        sync(); $(i).on('change input', sync);
        $(i).on('click', function () { try { if (i.showPicker && !i.disabled) i.showPicker(); } catch (e) {} });
    });
    $('#from_date, #to_date').on('change', function () {
        var from = $('#from_date').val(), to = $('#to_date').val();
        if (from && to && from > to) {
            alert('From Date cannot be greater than To Date');
            $(this).val('');
        }
    });
});
</script>
@endsection
