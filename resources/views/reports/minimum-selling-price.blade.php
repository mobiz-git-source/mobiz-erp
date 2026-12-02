@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
.table-responsive {
    width: 100%;
    overflow-x: auto;
}

#minimumSellingPriceTable td,
#minimumSellingPriceTable th {
    padding: 4px 8px;
    font-size: 12.5px;
    vertical-align: middle;
}

#minimumSellingPriceTable td {
    max-width: 220px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.standard-margin-input {
    height: 26px;
    padding: 2px 6px;
    font-size: 12.5px;
}
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Minimum Selling Price Report</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    

                    {{-- Filters: Sales From and Sales To are mandatory --}}
                    <form method="GET" action="{{ route('minimum-selling-price.index') }}" id="filterForm">
                        <div class="row mz-filters">
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Sales From <span class="text-danger">*</span></label>
                                    <input type="date" name="from_date" class="form-control @error('from_date') is-invalid @enderror"
                                           value="{{ old('from_date', $fromDate ?? '') }}" max="{{ date('Y-m-d') }}" required>
                                    @error('from_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Sales To <span class="text-danger">*</span></label>
                                    <input type="date" name="to_date" class="form-control @error('to_date') is-invalid @enderror"
                                           value="{{ old('to_date', $toDate ?? '') }}" max="{{ date('Y-m-d') }}" required>
                                    @error('to_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Search</label>
                                    <div class="input-group">
                                        <input type="text" name="search" class="form-control"
                                               placeholder="Search by product..."
                                               value="{{ old('search', $search ?? '') }}">
                                        <div class="input-group-append">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fas fa-search"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>&nbsp;</label>
                                    <div>
                                        <a href="{{ route('minimum-selling-price.index') }}" class="btn btn-secondary">
                                            <i class="fas fa-redo"></i> Reset
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>&nbsp;</label>
                                    <div>
                                        <a href="#" id="exportExcelBtn" class="btn btn-success btn-block">
                                            <i class="fas fa-file-excel"></i> Export Excel
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>

                    @if(isset($rows))
                    <div class="table-responsive">
                        <table id="minimumSellingPriceTable" class="table table-bordered table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>SL No</th>
                                    <th>Product</th>
                                    <th>Unit</th>
                                    <th class="text-right">Cost</th>
                                    <th>Cost Ref</th>
                                    <th class="text-right">WTD AVG SP</th>
                                    <th class="text-right">Base Unit WTD AVG SP</th>
                                    <th class="text-right">Current Margin</th>
                                    <th class="text-right">C.Margin %</th>
                                    <th style="width:140px">Standard Margin %</th>
                                    <th class="text-right">Min SP</th>
                                    <th>Base Unit</th>
                                    <th class="text-right">Base Unit Min SP</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($rows as $row)
                                <tr data-product-id="{{ $row->product_id }}" data-cost="{{ $row->cost }}" data-base-cost="{{ $row->base_unit_cost }}">
                                    <td>{{ $loop->iteration }}</td>
                                    <td title="{{ $row->product_name }}">{{ $row->product_name }}</td>
                                    <td>{{ $row->unit_name }}</td>
                                    <td class="text-right">{{ number_format($row->cost, 2) }}</td>
                                    <td title="{{ $row->cost_ref }}">{{ $row->cost_ref }}</td>
                                    <td class="text-right">{{ $row->wtd_avg_sp !== null ? number_format($row->wtd_avg_sp, 2) : 'N/A' }}</td>
                                    <td class="text-right">{{ $row->base_unit_wtd_avg_sp !== null ? number_format($row->base_unit_wtd_avg_sp, 2) : 'N/A' }}</td>
                                    <td class="text-right {{ ($row->current_margin !== null && $row->current_margin < 0) ? 'text-danger font-weight-bold' : '' }}">
                                        {{ $row->current_margin !== null ? number_format($row->current_margin, 2) : 'N/A' }}
                                    </td>
                                    <td class="text-right {{ ($row->current_margin_pct !== null && $row->current_margin_pct < 0) ? 'text-danger font-weight-bold' : '' }}">
                                        {{ $row->current_margin_pct !== null ? $row->current_margin_pct . '%' : 'N/A' }}
                                    </td>
                                    <td>
                                        <div class="input-group input-group-sm">
                                            <input type="number" step="0.01" min="0" max="99.99"
                                                   class="form-control standard-margin-input"
                                                   value="{{ $row->standard_margin }}"
                                                   placeholder="e.g. 30">
                                            <div class="input-group-append">
                                                <button type="button" class="btn btn-outline-secondary save-standard-margin-btn" title="Save">
                                                    <i class="fas fa-save"></i>
                                                </button>
                                            </div>
                                        </div>
                                        <div class="text-danger standard-margin-error d-none" style="font-size:11px; white-space:normal;"></div>
                                    </td>
                                    <td class="text-right minimum-selling-price-cell">
                                        {{ $row->minimum_selling_price !== null ? number_format($row->minimum_selling_price, 2) : 'N/A' }}
                                    </td>
                                    <td>{{ $row->base_unit_name ?? 'N/A' }}</td>
                                    <td class="text-right base-unit-minimum-selling-price-cell">
                                        {{ $row->base_unit_minimum_selling_price !== null ? number_format($row->base_unit_minimum_selling_price, 2) : 'N/A' }}
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="13" class="text-center text-muted">No products with a resolvable cost were sold in this date range.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

@endsection
@section('script')
<script>
$(document).ready(function () {
    $('#minimumSellingPriceTable').DataTable({
        "order": [],
       
       
    });

    $('input[name="from_date"], input[name="to_date"]').on('change', function () {
        var from = $('input[name="from_date"]').val();
        var to   = $('input[name="to_date"]').val();
        if (from && to && from > to) {
            alert('Sales From cannot be greater than Sales To.');
            $(this).val('');
        }
    });

    $('#exportExcelBtn').on('click', function (e) {
        e.preventDefault();

        var from = $('input[name="from_date"]').val();
        var to   = $('input[name="to_date"]').val();

        if (!from || !to) {
            alert('Sales From and Sales To are required before exporting.');
            return;
        }

        var params = $.param({
            from_date: from,
            to_date: to,
            search: $('input[name="search"]').val()
        });

        window.location = '{{ url("minimum-selling-price/export") }}?' + params;
    });

    $(document).on('click', '.save-standard-margin-btn', function () {
        var row       = $(this).closest('tr');
        var productId = row.data('product-id');
        var input     = row.find('.standard-margin-input');
        var errorEl   = row.find('.standard-margin-error');
        var value     = parseFloat(input.val());

        errorEl.addClass('d-none').text('');

        if (isNaN(value) || value < 0 || value >= 100) {
            errorEl.removeClass('d-none').text('Enter a margin between 0 and 99.99%.');
            return;
        }

        $.ajax({
            url: '{{ url("minimum-selling-price") }}/' + productId + '/standard-margin',
            method: 'PATCH',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content'),
                standard_margin: value
            },
            dataType: 'json'
        }).done(function (res) {
            // The same product can appear on multiple rows (one per
            // unit) -- update all of them, each from its own Cost.
            $('#minimumSellingPriceTable tr[data-product-id="' + res.product_id + '"]').each(function () {
                var r = $(this);
                var cost = parseFloat(r.data('cost'));
                var baseCost = parseFloat(r.data('base-cost'));
                var mspCell = r.find('.minimum-selling-price-cell');
                var baseMspCell = r.find('.base-unit-minimum-selling-price-cell');
                var marginInput = r.find('.standard-margin-input');

                marginInput.val(res.standard_margin);

                if (!isNaN(cost) && res.standard_margin < 100) {
                    mspCell.text((cost / (1 - (res.standard_margin / 100))).toFixed(2));
                } else {
                    mspCell.text('N/A');
                }

                if (!isNaN(baseCost) && res.standard_margin < 100) {
                    baseMspCell.text((baseCost / (1 - (res.standard_margin / 100))).toFixed(2));
                } else {
                    baseMspCell.text('N/A');
                }
            });
        }).fail(function (xhr) {
            var message = (xhr.responseJSON && xhr.responseJSON.message) || 'Save failed.';
            errorEl.removeClass('d-none').text(message);
        });
    });
});
</script>
@endsection
