@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Purchase Budgets</h1></div><div class="mz-right"></div></div>
      <div class="mz-card cvr-card">
        <div class="skin-body">
                    <div class="row mb-4">
                        <div class="col-6 col-md-6 col-sm-6 col-xs-12">
                            
                            <p class="cvr-subtitle">Set the purchase cost target per product and supplier, by month or year.</p>
                        </div>
                        <div class="col-6 col-md-6 col-sm-6 col-xs-12" style="text-align:end;">
                            <a href="{{ url('warehouse-purchase/cost-variance-report') }}" class="btn btnsmall btn-outline-secondary btn-icon-text">
                                <i class="mdi mdi-chart-line"></i> Cost Variance Report
                            </a>
                            <button type="button" class="btn btn-primary" id="addBudgetBtn">
                                <i class="mdi mdi-plus"></i> Add Budget
                            </button>
                        </div>
                    </div>

                    @if($message = Session::get('success'))
                    <div class="alert alert-success">
                        <p>{{$message}}</p>
                    </div>
                    @endif

                    <!-- Filter Form -->
                    <div class="row mb-4 mz-filters">
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Product</label>
                            <select id="filterProduct" class="form-control select2">
                                <option value="">All Products</option>
                                @foreach ($products as $product)
                                    <option value="{{ $product->id }}">{{ $product->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Supplier</label>
                            <select id="filterSupplier" class="form-control select2">
                                <option value="">All Suppliers</option>
                                @foreach ($suppliers as $supplier)
                                    <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2 mb-3">
                            <label class="form-label">Year</label>
                            <input type="number" id="filterYear" class="form-control" placeholder="e.g. 2026" min="2000" max="2100">
                        </div>
                        <div class="col-md-2 mb-3 d-flex align-items-end">
                            <button type="button" class="btn btn-secondary w-100" id="applyFilterBtn">Filter</button>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover cvr-table" id="budget-table" style="width:100%">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Supplier</th>
                                    <th>Period</th>
                                    <th class="text-right">Budget Amount</th>
                                    <th class="text-right">Action</th>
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

<!-- Add / Edit Budget Modal -->
<div class="modal fade" id="budgetModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="budgetForm">
                <input type="hidden" name="id" id="budget_id">
                <div class="modal-header">
                    <h5 class="modal-title" id="budgetModalTitle">Add Budget</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="budgetFormError" class="alert alert-danger d-none"></div>

                    <div class="cvr-form-section">
                        <span class="cvr-form-section-label">Item</span>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Product <span class="text-danger">*</span></label>
                                <select name="product_id" id="form_product_id" class="form-control select2" required>
                                    <option value="">Select Product</option>
                                    @foreach ($products as $product)
                                        <option value="{{ $product->id }}">{{ $product->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Supplier <span class="text-danger">*</span></label>
                                <select name="supplier_id" id="form_supplier_id" class="form-control select2" required>
                                    <option value="">Select Product first</option>
                                </select>
                            </div>
                        </div>
                        <small class="text-muted">Supplier list narrows to suppliers who have already supplied the selected product.</small>
                    </div>

                    <div class="cvr-form-section">
                        <span class="cvr-form-section-label">Period</span>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Type <span class="text-danger">*</span></label>
                                <select name="period_type" id="form_period_type" class="form-control" required>
                                    <option value="1">Monthly</option>
                                    <option value="2">Yearly</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Year <span class="text-danger">*</span></label>
                                <input type="number" name="period_year" id="form_period_year" class="form-control" min="2000" max="2100" value="{{ date('Y') }}" required>
                            </div>
                            <div class="col-md-4 mb-3" id="monthWrapper">
                                <label class="form-label">Month <span class="text-danger">*</span></label>
                                <select name="period_month" id="form_period_month" class="form-control">
                                    @foreach (range(1, 12) as $m)
                                        <option value="{{ $m }}" {{ $m == date('n') ? 'selected' : '' }}>
                                            {{ \Carbon\Carbon::create()->month($m)->format('F') }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="cvr-form-section">
                        <span class="cvr-form-section-label">Amount</span>
                        <div class="mb-3">
                            <label class="form-label">Budget Amount <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" name="budget_amount" id="form_budget_amount" class="form-control cvr-amount-input" placeholder="0.00" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="mdi mdi-check"></i> Save Budget
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@section('script')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

<script>
$(document).ready(function () {
    const csrfToken = '{{ csrf_token() }}';

    $('.select2').select2({
        placeholder: "Select",
        allowClear: true,
        width: '100%',
        dropdownParent: $('body')
    });

    const table = $('#budget-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ url('warehouse-purchase/budget/data') }}",
            data: function (d) {
                d.product_id  = $('#filterProduct').val();
                d.supplier_id = $('#filterSupplier').val();
                d.period_year = $('#filterYear').val();
            }
        },
        columns: [
            { data: 'product' },
            { data: 'supplier' },
            { data: 'period', render: function (data, type, row) {
                return `<span class="cvr-badge">${row.period_type}</span> ${data}`;
            } },
            { data: 'budget_amount', className: 'text-right' },
            { data: 'action', orderable: false, searchable: false, className: 'text-right' },
        ]
    });

    $('#applyFilterBtn').on('click', function () {
        table.ajax.reload();
    });

    function toggleMonthField() {
        if ($('#form_period_type').val() == '2') {
            $('#monthWrapper').hide();
            $('#form_period_month').prop('required', false);
        } else {
            $('#monthWrapper').show();
            $('#form_period_month').prop('required', true);
        }
    }
    $('#form_period_type').on('change', toggleMonthField);
    toggleMonthField();

    $('#form_product_id').on('change', function () {
        const productId = $(this).val();
        const $supplierSelect = $('#form_supplier_id');
        $supplierSelect.html('<option value="">Loading...</option>').trigger('change');

        if (!productId) {
            $supplierSelect.html('<option value="">Select Product first</option>').trigger('change');
            return;
        }

        $.get("{{ url('warehouse-purchase/budget-suppliers-for-product') }}", { product_id: productId }, function (res) {
            let options = '<option value="">Select Supplier</option>';
            (res.suppliers || []).forEach(function (s) {
                options += `<option value="${s.id}">${s.name}</option>`;
            });
            $supplierSelect.html(options).trigger('change');
        });
    });

    $('#addBudgetBtn').on('click', function () {
        $('#budgetForm')[0].reset();
        $('#budget_id').val('');
        $('#form_product_id').val('').trigger('change');
        $('#form_supplier_id').html('<option value="">Select Product first</option>').trigger('change');
        $('#budgetModalTitle').text('Add Budget');
        $('#budgetFormError').addClass('d-none').text('');
        toggleMonthField();
        new bootstrap.Modal(document.getElementById('budgetModal')).show();
    });

    $(document).on('click', '.edit-budget-btn', function () {
        const id = $(this).data('id');

        $.get("{{ url('warehouse-purchase/budget') }}/" + id, function (res) {
            const b = res.budget;
            $('#budget_id').val(b.id);
            $('#form_period_type').val(b.period_type).trigger('change');
            $('#form_period_year').val(b.period_year);
            $('#form_period_month').val(b.period_month);
            $('#form_budget_amount').val(b.budget_amount);
            $('#form_product_id').val(b.product_id).trigger('change.select2');

            $.get("{{ url('warehouse-purchase/budget-suppliers-for-product') }}", { product_id: b.product_id }, function (res2) {
                let options = '<option value="">Select Supplier</option>';
                (res2.suppliers || []).forEach(function (s) {
                    options += `<option value="${s.id}" ${s.id == b.supplier_id ? 'selected' : ''}>${s.name}</option>`;
                });
                $('#form_supplier_id').html(options).trigger('change');
            });

            $('#budgetModalTitle').text('Edit Budget');
            $('#budgetFormError').addClass('d-none').text('');
            new bootstrap.Modal(document.getElementById('budgetModal')).show();
        });
    });

    $(document).on('click', '.delete-budget-btn', function () {
        const id = $(this).data('id');
        if (!confirm('Delete this budget entry?')) return;

        $.ajax({
            url: "{{ url('warehouse-purchase/budget') }}/" + id + "/delete",
            type: 'POST',
            data: { _token: csrfToken },
            success: function () {
                table.ajax.reload();
            },
            error: function () {
                alert('Unable to delete this budget.');
            }
        });
    });

    $('#budgetForm').on('submit', function (e) {
        e.preventDefault();
        $('#budgetFormError').addClass('d-none').text('');

        $.ajax({
            url: "{{ url('warehouse-purchase/budget/store') }}",
            type: 'POST',
            data: $(this).serialize() + '&_token=' + csrfToken,
            success: function () {
                bootstrap.Modal.getInstance(document.getElementById('budgetModal')).hide();
                table.ajax.reload();
            },
            error: function (xhr) {
                const msg = xhr.responseJSON?.message
                    || Object.values(xhr.responseJSON?.errors || {}).flat().join(' ')
                    || 'Unable to save budget.';
                $('#budgetFormError').removeClass('d-none').text(msg);
            }
        });
    });
});
</script>

<style>
/* ---- modern polish, layered on top of the existing look ---- */
.cvr-card {
    border: none;
    border-radius: 10px;
    box-shadow: 0 1px 3px rgba(20, 30, 60, 0.08);
}
.cvr-subtitle {
    margin: 2px 0 0;
    color: #7a8699;
    font-size: 0.85rem;
}
.cvr-table thead th {
    font-size: 0.75rem;
    font-weight: 600;
    color: #7a8699;
    border-bottom: 2px solid #eef1f6;
}
.cvr-table td {
    vertical-align: middle;
}
.cvr-badge {
    display: inline-block;
    padding: 1px 8px;
    border-radius: 999px;
    font-size: 0.72rem;
    font-weight: 600;
    background: #eaf0f8;
    color: #1b3358;
    margin-right: 6px;
}
.cvr-form-section {
    margin-bottom: 18px;
}
.cvr-form-section:last-child {
    margin-bottom: 0;
}
.cvr-form-section-label {
    display: block;
    font-size: 0.75rem;
    font-weight: 600;
    color: #7a8699;
    margin-bottom: 8px;
}
.cvr-amount-input {
    font-size: 1.1rem;
    font-weight: 600;
}
.table td {
    vertical-align: middle;
}
.btnsmall {
    padding: 0.25rem 0.5rem;
    font-size: 0.75rem;
    line-height: 1.5;
    border-radius: 0.2rem;
    margin: 0 2px;
}
</style>
@endsection
