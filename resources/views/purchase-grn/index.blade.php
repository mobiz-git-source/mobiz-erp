@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Purchase GRN</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ url('purchase-grn/create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    

                    @if($message = Session::get('success'))
                        <div class="alert alert-success">
                            <p>{{$message}}</p>
                        </div>
                    @endif

                    <!-- Filter Button and Panel -->
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                        <div></div>

                        <div class="position-relative">
                            <button type="button" class="btn btn-outline-secondary btn-sm filter-toggle-btn" id="toggleFilter" title="Filter GRN records">
                                <i class="fa fa-filter"></i> Filters
                                <span class="filter-count-badge" id="filterCountBadge" style="display:none;"></span>
                            </button>
                            <div id="filterPanel" class="filter-panel">
                                <div class="filter-panel-header">
                                    <span>Filter GRN Records</span>
                                    <button type="button" class="filter-panel-close" id="closeFilter">&times;</button>
                                </div>
                                <div class="filter-panel-body">
                                    <!-- Date Range Filter -->
                                    <div class="filter-field">
                                        <label>Date Range</label>
                                        <div class="row g-2">
                                            <div class="col-6">
                                                <input type="date" class="form-control form-control-sm" id="dateFrom" placeholder="From">
                                            </div>
                                            <div class="col-6">
                                                <input type="date" class="form-control form-control-sm" id="dateTo" placeholder="To">
                                            </div>
                                        </div>
                                    </div>

                                    <!-- GRN No Filter -->
                                    <div class="filter-field">
                                        <label>GRN No</label>
                                        <input type="text" class="form-control form-control-sm" id="grnNoFilter" placeholder="Search GRN No...">
                                    </div>

                                    <!-- Supplier Filter with Select2 -->
                                    <div class="filter-field">
                                        <label>Supplier</label>
                                        <select class="form-select form-select-sm select2-filter" id="supplierFilter" style="width: 100%;">
                                            <option value="">All Suppliers</option>
                                            @foreach($suppliers ?? [] as $supplier)
                                                <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <!-- Warehouse Filter with Select2 -->
                                    <div class="filter-field">
                                        <label>Warehouse</label>
                                        <select class="form-select form-select-sm " id="warehouseFilter" style="width: 100%;">
                                            <option value="">All Warehouses</option>
                                            @foreach($warehouses ?? [] as $warehouse)
                                                <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="filter-panel-footer">
                                    <button type="button" class="btn btn-link btn-sm p-0" id="clearFiltersBtn">Clear all</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <style>
                    
                        .filter-toggle-btn {
                            display: inline-flex;
                            align-items: center;
                            gap: 6px;
                            border-radius: 20px;
                            font-weight: 500;
                            transition: border-color .15s ease, color .15s ease;
                        }
                        .filter-toggle-btn.is-active {
                            border-color: #6f42c1;
                            color: #6f42c1;
                            background: #f5f1fb;
                        }
                        .filter-count-badge {
                            display: inline-flex;
                            align-items: center;
                            justify-content: center;
                            min-width: 18px;
                            height: 18px;
                            padding: 0 5px;
                            border-radius: 999px;
                            background: #6f42c1;
                            color: #fff;
                            font-size: 11px;
                            line-height: 1;
                        }
                        .filter-panel {
                            display: none;
                            position: absolute;
                            top: calc(100% + 10px);
                            right: 0;
                            z-index: 30;
                            width: 340px;
                            background: #fff;
                            border: 1px solid #e7e8ec;
                            border-radius: 12px;
                            box-shadow: 0 12px 28px rgba(20, 20, 43, 0.12);
                            overflow: hidden;
                        }
                        .filter-panel::before {
                            content: "";
                            position: absolute;
                            top: -7px;
                            right: 18px;
                            width: 13px;
                            height: 13px;
                            background: #fff;
                            border-left: 1px solid #e7e8ec;
                            border-top: 1px solid #e7e8ec;
                            transform: rotate(45deg);
                        }
                        .filter-panel-header {
                            display: flex;
                            align-items: center;
                            justify-content: space-between;
                            padding: 10px 14px;
                            background: #f8f8fb;
                            border-bottom: 1px solid #eef0f3;
                            font-size: 0.85rem;
                            font-weight: 600;
                            color: #343a40;
                        }
                        .filter-panel-close {
                            border: none;
                            background: none;
                            font-size: 1.1rem;
                            line-height: 1;
                            color: #9aa0a6;
                            cursor: pointer;
                            padding: 0;
                        }
                        .filter-panel-close:hover { color: #495057; }
                        .filter-panel-body { 
                            padding: 14px; 
                            max-height: 400px;
                            overflow-y: auto;
                        }
                        .filter-field { 
                            margin-bottom: 14px; 
                        }
                        .filter-field:last-child { 
                            margin-bottom: 0; 
                        }
                        .filter-field label {
                            display: block;
                            font-size: 0.7rem;
                            font-weight: 700;
                            text-transform: uppercase;
                            letter-spacing: .04em;
                            color: #9aa0a6;
                            margin-bottom: 5px;
                        }
                        .filter-field .row {
                            margin-left: 0;
                            margin-right: 0;
                        }
                        .filter-field .row > [class*="col-"] {
                            padding-left: 4px;
                            padding-right: 4px;
                        }
                        .filter-field .row > [class*="col-"]:first-child {
                            padding-left: 0;
                        }
                        .filter-field .row > [class*="col-"]:last-child {
                            padding-right: 0;
                        }
                        .filter-panel-footer {
                            padding: 8px 14px;
                            border-top: 1px solid #eef0f3;
                            background: #fafbfc;
                            text-align: right;
                        }

                        .btn.btnsmall {
                            padding: 0.25rem 0.5rem;
                            font-size: 0.75rem;
                            border-radius: 4px;
                        }
                        .btn-icon-text {
                            display: inline-flex;
                            align-items: center;
                            gap: 4px;
                        }
                        
                        /* Fix for Select2 inside the panel */
                        .select2-container--default .select2-selection--single .select2-selection__clear {
                            margin-right: 24px !important;
                        }
                           /* Modernized action icons (View / Edit / Delete) */
                        .action-icons .btn-icon {
                            display: inline-flex;
                            align-items: center;
                            justify-content: center;
                            width: 34px;
                            height: 34px;
                            padding: 0;
                            border: none;
                            border-radius: 10px;
                            margin-right: 6px;
                            font-size: 14px;
                            line-height: 1;
                            transition: transform .15s ease, box-shadow .15s ease, background-color .15s ease;
                        }
                        .action-icons .btn-icon:last-child { margin-right: 0; }
                        .action-icons .btn-icon:hover:not(:disabled) {
                            transform: translateY(-2px);
                            box-shadow: 0 6px 14px rgba(20, 20, 43, 0.12);
                        }
                        .action-icons .btn-icon:focus {
                            box-shadow: 0 0 0 3px rgba(111, 66, 193, 0.15);
                        }
                        .action-icon-view {
                            background: #eef2ff;
                            color: #4f5bd5;
                        }
                        .action-icon-view:hover {
                            background: #e1e7ff;
                            color: #4f5bd5;
                        }
                        .action-icon-edit {
                            background: #eaf6f0;
                            color: #1a9d63;
                        }
                        .action-icon-edit:hover {
                            background: #dcf1e6;
                            color: #1a9d63;
                        }
                        .action-icon-print {
                            background: #eaf6f0;
                            color: #0f0946;
                        }
                        .action-icon-print:hover {
                            background: #dcf1e6;
                            color: #0f0946;
                        }
                        /* Add to your existing styles */
#value-table {
    width: 100% !important;
}

.narration-cell {
    display: inline-block;
    max-width: 150px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    cursor: help;
}

/* Optional: Style for when hovering */
.narration-cell:hover {
    overflow: visible;
    white-space: normal;
    word-break: break-word;
    background: #fff;
    position: relative;
    z-index: 10;
    box-shadow: 0 2px 8px rgba(0,0,0,0.15);
    padding: 4px 8px;
    border-radius: 4px;
    max-width: 300px;
}
                    </style>

                    <div class="table-responsive">
                        <table class="table table-hover" id="value-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>GRN No</th>
                                    <th>Ref No</th>
                                    <th>Supplier</th>
                                    <th>Narration</th>
                                    <th>Warehouse</th>
                                    <th class="text-right">Total</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                    
                                </tr>
                            </thead>
                            <tbody>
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
<!-- Include Select2 CSS and JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>

<script>
$(document).ready(function () {
    // Initialize Select2 for Supplier and Warehouse
    $('.select2-filter').select2({
        placeholder: 'Search...',
        allowClear: true,
        width: '100%',
        dropdownParent: $('#filterPanel'),
        minimumResultsForSearch: 1,
        language: {
            noResults: function() {
                return 'No results found';
            }
        }
    });

    // Initialize DataTable
    var table = $('#value-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '{{ url("purchase-grn/list") }}',
            type: 'GET',
            data: function(d) {
                d.date_from = $('#dateFrom').val();
                d.date_to = $('#dateTo').val();
                d.grn_no = $('#grnNoFilter').val();
                d.supplier_id = $('#supplierFilter').val();
                d.warehouse_id = $('#warehouseFilter').val();
            }
        },
      columns: [
    { data: 0, name: 'in_date' },
    { data: 1, name: 'invoice_no' },
    { data: 2, name: 'ref_no' },
    { data: 3, name: 'supplier' },
    { 
        data: 8,  // Narration column
        name: 'narration',
        render: function(data) {
            if (!data) return '';
            // Truncate to 30 characters and add ellipsis
            const maxLength = 30;
            const truncated = data.length > maxLength ? data.substring(0, maxLength) + '...' : data;
            return `<span class="narration-cell" title="${data.replace(/"/g, '&quot;')}">${truncated}</span>`;
        }
    },
    { data: 4, name: 'warehouse' },
    { 
        data: 5, 
        name: 'grand_total',
        className: 'text-right'
    },
    {
        data: 6,
        name: 'status',
        orderable: false,
        searchable: false
    },
    {
        data: 7,
        name: 'action',
        orderable: false,
        searchable: false
    }
],
        order: [[0, 'desc']],
       
        language: {
            processing: '<i class="fa fa-spinner fa-spin"></i> Loading...'
        },
        drawCallback: function() {
            if ($.fn.tooltip) {
                $('[data-bs-toggle="tooltip"]').tooltip('dispose').tooltip();
            }
        }
    });

    // Update filter button badge and highlight
    function updateFilterButton() {
        const activeCount = [
            $('#dateFrom').val(),
            $('#dateTo').val(),
            $('#grnNoFilter').val(),
            $('#supplierFilter').val(),
            $('#warehouseFilter').val()
        ].filter(v => v && v.length > 0).length;

        $('#toggleFilter').toggleClass('is-active', activeCount > 0);

        if (activeCount > 0) {
            $('#filterCountBadge').text(activeCount).show();
        } else {
            $('#filterCountBadge').hide();
        }
    }
    updateFilterButton();

    // Toggle the filter panel
    $('#toggleFilter').on('click', function(e) {
        e.stopPropagation();
        $('#filterPanel').toggle();
        
        // Refresh Select2 dropdown positioning when panel opens
        if ($('#filterPanel').is(':visible')) {
            $('.select2-filter').each(function() {
                $(this).select2('dropdown', { dropdownParent: $('#filterPanel') });
            });
        }
    });

    $('#closeFilter').on('click', function() {
        $('#filterPanel').hide();
    });

    // Close the panel when clicking elsewhere
    $(document).on('click', function(e) {
        if (!$(e.target).closest('#filterPanel, #toggleFilter').length) {
            $('#filterPanel').hide();
        }
    });

    // Apply filters when any filter changes
    $('#dateFrom, #dateTo, #grnNoFilter').on('change keyup', function(e) {
        if (e.type === 'keyup') {
            clearTimeout(window.filterTimeout);
            window.filterTimeout = setTimeout(function() {
                applyFilters();
            }, 500);
        } else {
            applyFilters();
        }
    });

    // Select2 change events
    $('#supplierFilter, #warehouseFilter').on('change', function() {
        applyFilters();
    });

    function applyFilters() {
        const params = new URLSearchParams(window.location.search);
        
        const dateFrom = $('#dateFrom').val();
        const dateTo = $('#dateTo').val();
        const grnNo = $('#grnNoFilter').val();
        const supplierId = $('#supplierFilter').val();
        const warehouseId = $('#warehouseFilter').val();

        dateFrom ? params.set('date_from', dateFrom) : params.delete('date_from');
        dateTo ? params.set('date_to', dateTo) : params.delete('date_to');
        grnNo ? params.set('grn_no', grnNo) : params.delete('grn_no');
        supplierId ? params.set('supplier_id', supplierId) : params.delete('supplier_id');
        warehouseId ? params.set('warehouse_id', warehouseId) : params.delete('warehouse_id');

        const qs = params.toString();
        window.history.pushState({}, '', window.location.pathname + (qs ? '?' + qs : ''));

        table.ajax.reload();
        updateFilterButton();
    }

    // Clear all filters
    $('#clearFiltersBtn').on('click', function() {
        $('#dateFrom').val('');
        $('#dateTo').val('');
        $('#grnNoFilter').val('');
        
        // Clear Select2 selections
        $('#supplierFilter').val('').trigger('change');
        $('#warehouseFilter').val('').trigger('change');

        window.history.pushState({}, '', window.location.pathname);

        table.ajax.reload();
        updateFilterButton();
        $('#filterPanel').hide();
    });

    // Handle filter panel scroll to keep Select2 dropdown properly positioned
    $('#filterPanel').on('scroll', function() {
        $('.select2-filter').each(function() {
            $(this).select2('close');
        });
    });
});
</script>


@endsection