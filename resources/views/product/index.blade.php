@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Product</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('product.create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    <div class="row">
                        <div class="col-6 col-md-6 col-sm-6 col-xs-12">
                            
                        </div>
                        @if($storeSettings && $storeSettings->allow_new_product == 'Enable')
                            @if(optional(Auth::user()->role)->is_admin == 1)
                                <div class="col-6 col-md-6 col-sm-6 col-xs-12 heading" style="text-align:end;">
                                    
                                </div>
                            @endif
                        @endif
                    </div>
                    
                    @if($message = Session::get('success'))
                        <div class="alert alert-success">
                            <p>{{$message}}</p>
                        </div>
                    @endif
                    
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <a href="{{ route('product.export') }}" class="btn btn-success btn-sm">
                            <i class="fa fa-file-excel-o"></i> Export Excel
                        </a>

                        <div class="position-relative">
                            <button type="button" class="btn btn-outline-secondary btn-sm filter-toggle-btn" id="toggleTypeFilter" title="Filter products">
                                <i class="fa fa-filter"></i> Filters
                                <span class="filter-count-badge" id="filterCountBadge" style="display:none;"></span>
                            </button>
                            <div id="typeFilterPanel" class="filter-panel">
                                <div class="filter-panel-header">
                                    <span>Filter Products</span>
                                    <button type="button" class="filter-panel-close" id="closeTypeFilter">&times;</button>
                                </div>
                                <div class="filter-panel-body">
                                    <div class="filter-field">
                                        <label>Product Type</label>
                                        <select class="form-select form-select-sm" id="productTypeSelect">
                                            <option value="">All Product Types</option>
                                            @foreach($productTypes as $type)
                                                <option value="{{ $type }}" {{ $selectedType == $type ? 'selected' : '' }}>
                                                    {{ $type }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="filter-field">
                                        <label>Category</label>
                                        <select class="form-select form-select-sm" id="categorySelect">
                                            <option value="">All Categories</option>
                                            @foreach($categories as $cat)
                                                <option value="{{ $cat->id }}" {{ (string) $selectedCategoryId === (string) $cat->id ? 'selected' : '' }}>
                                                    {{ $cat->name }}
                                                </option>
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
                    
                    <p class="card-description"></p>
                    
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
                            width: 270px;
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
                        .filter-panel-body { padding: 14px; }
                        .filter-field { margin-bottom: 14px; }
                        .filter-field:last-child { margin-bottom: 0; }
                        .filter-field label {
                            display: block;
                            font-size: 0.7rem;
                            font-weight: 700;
                            text-transform: uppercase;
                            letter-spacing: .04em;
                            color: #9aa0a6;
                            margin-bottom: 5px;
                        }
                        .filter-panel-footer {
                            padding: 8px 14px;
                            border-top: 1px solid #eef0f3;
                            background: #fafbfc;
                            text-align: right;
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
                        .action-icon-delete {
                            background: #fdecea;
                            color: #e5484d;
                        }
                        .action-icon-delete:hover:not(:disabled) {
                            background: #fbdcd9;
                            color: #e5484d;
                        }
                        .action-icon-delete:disabled {
                            background: #f3f3f5;
                            color: #b8bcc4;
                            cursor: not-allowed;
                        }
                    </style>

                    <div class="table-responsive">
                        <!-- DataTable: its own Search box (top-right) also matches barcodes -->
                        <table class="table table-hover" id="value-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Name</th>
                                    <th>Type</th>
                                    <th>Category</th>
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
            url: '{{ route("product.index") }}',
            type: 'GET',
            data: function(d) {
                // Product Type & Category filters (barcode search is handled by
                // DataTables' own search box below, matched server-side too)
                d.product_type = $('#productTypeSelect').val();
                d.category_id  = $('#categorySelect').val();
            }
        },
        columns: [
            { 
                data: 0,
                orderable: false,
                searchable: false,
                render: function(data, type, row, meta) {
                    return meta.row + meta.settings._iDisplayStart + 1;
                }
            },
            { data: 1, name: 'name' },
            { data: 2, name: 'product_type' },
            { data: 3, name: 'category', orderable: false },
            { data: 4, name: 'status', orderable: false },
            { data: 5, name: 'action', orderable: false, searchable: false }
        ],
        order: [[1, 'asc']],
       
        language: {
            processing: '<i class="fas fa-spinner fa-spin"></i> Loading...',
        },
        info: 'Showing _START_ to _END_ of _TOTAL_ products',
        infoEmpty: 'No products available',
        drawCallback: function () {
            // Action icons are injected fresh on every AJAX draw, so their
            // tooltips need to be (re)initialized each time. Safe no-op if
            // Bootstrap's tooltip plugin isn't loaded on this page.
            if ($.fn.tooltip) {
                $('[data-bs-toggle="tooltip"]').tooltip('dispose').tooltip();
            }
        },
    });

    // Reflect the active filters on the toggle button (count badge + highlight)
    function updateFilterButton() {
        const activeCount = [$('#productTypeSelect').val(), $('#categorySelect').val()]
            .filter(v => !!v).length;

        $('#toggleTypeFilter').toggleClass('is-active', activeCount > 0);

        if (activeCount > 0) {
            $('#filterCountBadge').text(activeCount).show();
        } else {
            $('#filterCountBadge').hide();
        }
    }
    updateFilterButton();

    // Toggle the filter panel
    $('#toggleTypeFilter').on('click', function(e) {
        e.stopPropagation();
        $('#typeFilterPanel').toggle();
    });

    $('#closeTypeFilter').on('click', function() {
        $('#typeFilterPanel').hide();
    });

    // Close the panel when clicking elsewhere
    $(document).on('click', function(e) {
        if (!$(e.target).closest('#typeFilterPanel, #toggleTypeFilter').length) {
            $('#typeFilterPanel').hide();
        }
    });

    // Apply Product Type / Category filters as soon as either changes
    $('#productTypeSelect, #categorySelect').on('change', function() {
        const productType = $('#productTypeSelect').val();
        const categoryId  = $('#categorySelect').val();

        const params = new URLSearchParams(window.location.search);
        productType ? params.set('product_type', productType) : params.delete('product_type');
        categoryId  ? params.set('category_id', categoryId)   : params.delete('category_id');

        const qs = params.toString();
        window.history.pushState({}, '', window.location.pathname + (qs ? '?' + qs : ''));

        table.ajax.reload();
        updateFilterButton();
    });

    // Clear both filters at once
    $('#clearFiltersBtn').on('click', function() {
        $('#productTypeSelect').val('');
        $('#categorySelect').val('');

        window.history.pushState({}, '', window.location.pathname);

        table.ajax.reload();
        updateFilterButton();
        $('#typeFilterPanel').hide();
    });

    // Delete a product (the delete icon in the action column is only ever
    // rendered enabled when the server has confirmed there are no
    // transactions for it — see ProductController@index / productHasTransactions).
    // destroy() still re-checks and blocks server-side too, so this is a
    // UX convenience, not the actual guard.
    var deleteUrlTemplate = '{{ route("product.destroy", ["product" => "__ID__"]) }}';

    $(document).on('click', '.btn-delete-product', function () {
        const id = $(this).data('id');
        const name = $(this).data('name');

        if (!confirm('Delete "' + name + '"? This cannot be undone.')) {
            return;
        }

        $.ajax({
            url: deleteUrlTemplate.replace('__ID__', id),
            type: 'DELETE',
            data: { _token: '{{ csrf_token() }}' },
            success: function (response) {
                table.ajax.reload(null, false);
                alert((response && response.message) || 'Product deleted successfully');
            },
            error: function (xhr) {
                const msg = (xhr.responseJSON && xhr.responseJSON.message)
                    ? xhr.responseJSON.message
                    : 'Unable to delete product.';
                alert(msg);
            }
        });
    });
});
</script>
@endsection