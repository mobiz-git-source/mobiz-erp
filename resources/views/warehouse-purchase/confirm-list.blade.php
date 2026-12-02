@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
{{-- UI_FIX 2026-10-23: filter styles load here, BEFORE the form, so the page
     no longer shows the plain stacked form first (the script section, where
     they used to be, is rendered at the very end of the page). --}}
<style>
    /* UI_FIX 2026-10-23: filter panel */
    .pl-filter-panel {
        background: #fff;
        border: 1px solid var(--line);
        border-radius: 14px;
        padding: 14px 16px 12px;
        margin-bottom: 10px !important;
    }
    .pl-filter-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(210px, 1fr));
        gap: 14px 18px;
    }
    .pl-field { display: flex; flex-direction: column; min-width: 0; }
    .pl-field label {
        font-size: 10.5px;
        font-weight: 700;
        letter-spacing: .05em;
        text-transform: uppercase;
        color: #8a93a3;
        margin-bottom: 6px;
    }
    .pl-field .form-control {
        height: 38px;
        border: 1px solid #e3e7ef;
        border-radius: 9px;
        background-color: #fff;
        font-size: 14px;
        color: #2c2e3e;
    }
    .pl-field select.form-control { padding-top: 0; padding-bottom: 0; }
    .pl-field .form-control:focus { border-color: #4f46e5; box-shadow: var(--mz-focus-ring); }

    /* Select2 boxes: same height as the other fields, text centred,
       clear (x) and arrow kept inside on the right */
    .pl-filter-panel .select2-container { width: 100% !important; }
    .pl-filter-panel .select2-container--default .select2-selection--single {
        position: relative;
        display: flex;
        align-items: center;
        height: 38px;
        border: 1px solid #e3e7ef;
        border-radius: 9px;
        background-color: #fff;
        box-sizing: border-box;
    }
    .pl-filter-panel .select2-container--default .select2-selection--single .select2-selection__rendered {
        position: static;
        display: block;
        width: 100%;
        margin: 0;
        padding: 0 54px 0 12px;
        line-height: normal;
        font-size: 14px;
        color: #2c2e3e;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .pl-filter-panel .select2-container--default .select2-selection--single .select2-selection__clear {
        position: absolute;
        top: 50%;
        right: 30px;
        transform: translateY(-50%);
        float: none;
        margin: 0;
        padding: 0;
        height: auto;
        line-height: 1;
        font-size: 16px;
        color: #9a9db0;
        background: transparent;
        border: 0;
    }
    .pl-filter-panel .select2-container--default .select2-selection--single .select2-selection__arrow {
        position: absolute;
        top: 50%;
        right: 8px;
        transform: translateY(-50%);
        height: 20px;
    }

    /* Buttons sit in the grid, on the right of the last row of filters */
    .pl-filter-actions {
        grid-column: -3 / -1;
        display: flex;
        justify-content: flex-end;
        align-items: flex-end;
        gap: 8px;
    }
    .pl-filter-actions .btn { box-sizing: border-box; height: 38px; padding: 0 16px; border-radius: 9px; font-weight: 600; font-size: .84rem; display: inline-flex; align-items: center; justify-content: center; gap: 4px; white-space: nowrap; text-decoration: none; }
    .pl-filter-actions .btn-primary { background: #4f46e5; border-color: #4f46e5; }
    .pl-filter-actions .btn-success { background: #fff; color: #12805c; border: 1px solid #bfe6d3; }
    .pl-filter-actions .btn-success:hover { background: #e6f6ef; }
    .cl-tbl tfoot td { background: #fafbff !important; }
    .cl-tbl td.text-end, .cl-tbl th.text-end { text-align: right !important; }
    .cl-tbl .pill.ret { background: var(--amber-soft); color: var(--amber); }
    .cl-tbl .pill.inv { background: #e8f1ff; color: #1d4ed8; }
    .cl-tbl tr[data-source="Return"] td.taxable-cell, .cl-tbl tr[data-source="Return"] td.tax-amt-cell, .cl-tbl tr[data-source="Return"] td.amount-cell { color: var(--amber); }
    .cl-act { display: inline-flex; gap: 4px; }
    @media (max-width: 767px) {
        .pl-filter-actions { grid-column: 1 / -1; flex-wrap: wrap; }
        .pl-filter-actions .btn { flex: 1 1 auto; }
    }


</style>


<div class="main-panel mz-panel">
    <div class="content-wrapper">
        <div class="mz">
            <div class="mz-hero">
                <div><h1>Purchase report</h1><p>Confirmed purchase invoices and returns by supplier, product or line</p></div>
                <div class="mz-right">
                    <a href="{{ url('warehouse-purchase/list') }}" class="mz-hb"><i class="mdi mdi-format-list-bulleted"></i> Purchase invoices</a>
                    <a href="{{ route('warehouse-purchase.create') }}" class="mz-hb solid"><i class="mdi mdi-plus"></i> New purchase</a>
                </div>
            </div>
            @if($message = Session::get('success'))<div class="mz-alert ok">{{ $message }}</div>@endif
            <div>
                <div>
                    <!-- Filters (UI_FIX 2026-10-23: one compact panel) -->
                    <form method="GET" action="{{ url('warehouse-purchase/confirm-list') }}" id="filterForm" class="pl-filter-panel mb-4">
                        <div class="pl-filter-grid">
                            <div class="pl-field">
                                <label for="doc_no">Doc No</label>
                                <input type="text" id="doc_no" name="doc_no" class="form-control"
                                       placeholder="e.g. PI5091 or PR0108" autocomplete="off"
                                       value="{{ $doc_no ?? request('doc_no') }}">
                            </div>
                            <div class="pl-field">
                                <label for="from_date">From Date</label>
                                <input type="date" id="from_date" name="from_date" class="form-control"
                                       value="{{ request('from_date', date('Y-m-d')) }}">
                            </div>
                            <div class="pl-field">
                                <label for="to_date">To Date</label>
                                <input type="date" id="to_date" name="to_date" class="form-control"
                                       value="{{ request('to_date', date('Y-m-d')) }}">
                            </div>
                            <div class="pl-field">
                                <label for="filter_type">View Type</label>
                                <select name="filter_type" class="form-control" id="filter_type">
                                    <option value="supplier-wise" {{ request('filter_type') == 'supplier-wise' ? 'selected' : '' }}>Supplier Wise</option>
                                    <option value="product-wise" {{ request('filter_type') == 'product-wise' ? 'selected' : '' }}>Product Wise</option>
                                    <option value="detailed" {{ request('filter_type') == 'detailed' || !request('filter_type') ? 'selected' : '' }}>Detailed View</option>
                                </select>
                            </div>
                            <div class="pl-field">
                                <label for="source">Source</label>
                                <select name="source" class="form-control" id="source">
                                    <option value="all"     {{ ($source ?? 'all') == 'all'     ? 'selected' : '' }}>All</option>
                                    <option value="invoice" {{ ($source ?? 'all') == 'invoice' ? 'selected' : '' }}>Only Invoice</option>
                                    <option value="return"  {{ ($source ?? 'all') == 'return'  ? 'selected' : '' }}>Only Return</option>
                                </select>
                            </div>
                            <div class="pl-field">
                                <label>Supplier</label>
                                <select name="supplier_id" class="form-control select2">
                                    <option value="0">All Suppliers</option>
                                    @foreach($suppliers as $supplier)
                                        <option value="{{ $supplier->id }}" {{ request('supplier_id') == $supplier->id ? 'selected' : '' }}>{{ $supplier->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="pl-field">
                                <label>Product</label>
                                <select name="product_id" class="form-control select2">
                                    <option value="0">All Products</option>
                                    @foreach($products as $product)
                                        <option value="{{ $product->id }}" {{ request('product_id') == $product->id ? 'selected' : '' }}>{{ $product->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @if($filter_type == 'detailed')
                            <div class="pl-field">
                                {{-- Client-side only (no name): filters the rows already loaded --}}
                                <label for="typeFilter">Type</label>
                                <select id="typeFilter" class="form-control">
                                    <option value="">All</option>
                                    <option value="Asset">Asset</option>
                                    <option value="Expense">Expense</option>
                                    <option value="Product">Product</option>
                                </select>
                            </div>
                            @endif
                            <div class="pl-filter-actions">
                            <a href="{{ url('warehouse-purchase/confirm-list') }}" class="btn btn-light border">Reset</a>
                            <button type="button" id="exportExcel" class="btn btn-success">
                                <i class="mdi mdi-file-excel"></i> Excel
                            </button>
                            <button type="submit" class="btn btn-primary">
                                <i class="mdi mdi-filter-variant"></i> Apply Filters
                            </button>
                            </div>
                        </div>
                    </form>

                    <div class="mz-card" style="overflow:hidden"><div class="mz-scroll">
                        <table class="mz-tbl cl-tbl" id="value-table">
                            <thead>
                                <tr>
                                    <th>SLNO</th>
                                    
                                    @if($filter_type == 'supplier-wise')
                                        <th>Supplier</th>
                                        <th class="text-end">Invoices</th>
                                        <th class="text-end">Taxable Amount</th>
                                        <th class="text-end">Tax Amount</th>
                                        <th class="text-end">Total Amount</th>
                                    
                                    @elseif($filter_type == 'product-wise')
                                        <th>Product</th>
                                        <th>Unit</th>
                                        <th class="text-end">Quantity</th>
                                        <th class="text-end">Avg. Rate</th>
                                        <th class="text-end">Taxable Amount</th>
                                        <th class="text-end">Tax Amount</th>
                                        <th class="text-end">Total Amount</th>
                                    
                                    @else
                                        {{-- ✅ Detailed view: added "Source" column --}}
                                        <th class="text-end">Date</th>
                                        <th>Invoice No</th>
                                        <th>Ref No</th>
                                        <th>Supplier</th>
                                        <th>Product</th>
                                        <th>Description</th>
                                        <th>Type</th>
                                        <th>Source</th>
                                        <th>Unit</th>
                                        <th class="text-end">Qty</th>
                                        <th class="text-end">Rate</th>
                                        <th class="text-end">Taxable</th>
                                        <th class="text-end">VAT</th>
                                        <th class="text-end">Total</th>
                                        <th>Action</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $grand_total_taxable = 0;
                                    $grand_total_tax_amt = 0;
                                    $grand_total_amount = 0;
                                    $grand_total_qty = 0;
                                @endphp

                                @if(count($results) > 0)
                                    @foreach($results as $key => $res)
                                        @php
                                            $type_display = 'Product';
                                            if(isset($res->product_type)) {
                                                if($res->product_type == 'Asset') {
                                                    $type_display = 'Asset';
                                                } elseif($res->product_type == 'Service') {
                                                    $type_display = 'Expense';
                                                } else {
                                                    $type_display = 'Product';
                                                }
                                            }
                                            
                                            $taxable_val = 0;
                                            $tax_amt_val = 0;
                                            $amount_val = 0;
                                            $qty_val = 0;
                                            
                                            if($filter_type == 'supplier-wise') {
                                                $taxable_val = $res->total_taxable ?? 0;
                                                $tax_amt_val = $res->total_tax_amt ?? 0;
                                                $amount_val = $res->total_amount ?? 0;
                                            } elseif($filter_type == 'product-wise') {
                                                $taxable_val = $res->total_taxable ?? 0;
                                                $tax_amt_val = $res->total_tax_amt ?? 0;
                                                $amount_val = $res->total_amount ?? 0;
                                                $qty_val = $res->total_quantity ?? 0;
                                            } else {
                                                $taxable_val = $res->taxable ?? 0;
                                                $tax_amt_val = $res->tax_amt ?? 0;
                                                $amount_val = $res->amount ?? 0;
                                                $qty_val = $res->quantity ?? 0;
                                            }
                                        @endphp
                                        
                                        {{-- ✅ Added data-source attribute --}}
                                        <tr data-type="{{ $type_display }}" 
                                            data-source="{{ $res->source ?? 'Invoice' }}"
                                            data-taxable="{{ $taxable_val }}"
                                            data-tax-amt="{{ $tax_amt_val }}"
                                            data-amount="{{ $amount_val }}"
                                            data-qty="{{ $qty_val }}">
                                            <td>{{ $key + 1 }}</td>
                                            
                                            @if($filter_type == 'supplier-wise')
                                                <td>{{ $res->supplier_name ?? 'N/A' }}</td>
                                                <td class="text-end">{{ $res->invoice_count ?? 0 }}</td>
                                                <td class="text-end taxable-cell">{{ number_format($res->total_taxable ?? 0,$currencyDecimals ?? 2) }}</td>
                                                <td class="text-end tax-amt-cell">{{ number_format($res->total_tax_amt ?? 0,$currencyDecimals ?? 2) }}</td>
                                                <td class="text-end amount-cell">{{ number_format($res->total_amount ?? 0,$currencyDecimals ?? 2) }}</td>
                                            
                                            @elseif($filter_type == 'product-wise')
                                                <td>{{ $res->product_name ?? 'N/A' }}</td>
                                                <td>{{ $res->unit_name ?? 'N/A' }}</td>
                                                <td class="text-end qty-cell">{{ number_format($res->total_quantity ?? 0, 3) }}</td>
                                                <td class="text-end">{{ number_format($res->avg_rate ?? 0,$currencyDecimals ?? 2) }}</td>
                                                <td class="text-end taxable-cell">{{ number_format($res->total_taxable ?? 0,$currencyDecimals ?? 2) }}</td>
                                                <td class="text-end tax-amt-cell">{{ number_format($res->total_tax_amt ?? 0,$currencyDecimals ?? 2) }}</td>
                                                <td class="text-end amount-cell">{{ number_format($res->total_amount ?? 0,$currencyDecimals ?? 2) }}</td>
                                            
                                            @else
                                                <td class="text-end">{{ \Carbon\Carbon::parse($res->in_date)->format('d-m-Y') }}</td>
                                                <td>{{ $res->invoice_no ?? 'N/A' }}</td>
                                                <td>{{ $res->ref_no ?? 'N/A' }}</td>
                                                <td>{{ $res->supplier_name ?? 'N/A' }}</td>
                                                <td>{{ $res->product_name ?? 'N/A' }}</td>
                                                <td>{{ $res->product_description ?? 'N/A' }}</td>
                                                <td class="type-cell">{{ $type_display }}</td>
                                                {{-- ✅ NEW: Source badge column --}}
                                                <td>
                                                    @if(($res->source ?? 'Invoice') == 'Return')
                                                        <span class="pill ret">Return</span>
                                                    @else
                                                        <span class="pill inv">Invoice</span>
                                                    @endif
                                                </td>
                                                <td>{{ $res->unit_name ?? 'N/A' }}</td>
                                                <td class="text-end qty-cell">{{ number_format($res->quantity ?? 0, 3) }}</td>
                                                <td class="text-end">{{ number_format($res->rate ?? 0,$currencyDecimals ?? 2) }}</td>
                                                <td class="text-end taxable-cell">{{ number_format($res->taxable ?? 0,$currencyDecimals ?? 2) }}</td>
                                                <td class="text-end tax-amt-cell">{{ number_format($res->tax_amt ?? 0, $currencyDecimals ??2) }}</td>
                                                <td class="text-end amount-cell">{{ number_format($res->amount ?? 0,$currencyDecimals ?? 2) }}</td>
                                                <td class="text-nowrap"><span class="cl-act">
                                                    {{-- ✅ Different routes for return vs invoice --}}
                                                    @if(($res->source ?? 'Invoice') == 'Return')
                                                        <a class="mz-btn" href="{{ url('warehouse-purchase-return.view/'.$res->purchase_id) }}">
                                                            View
                                                        </a>
                                                        <a class="mz-btn" href="{{ url('warehouse-purchase-return.print/'.$res->purchase_id) }}" target="_blank">
                                                            Print
                                                        </a>
                                                    @else
                                                        <a class="mz-btn" href="{{ url('warehouse-purchase.view/'.$res->purchase_id) }}">
                                                            View
                                                        </a>
                                                        <a class="mz-btn" href="{{ url('warehouse-purchase.print/'.$res->purchase_id) }}" target="_blank">
                                                            Print
                                                        </a>
                                                    @endif
                                                </span></td>
                                            @endif
                                        </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        {{-- ✅ Detailed colspan changed 15 -> 16 --}}
                                        <td colspan="{{ $filter_type == 'supplier-wise' ? 6 : ($filter_type == 'product-wise' ? 8 : 16) }}" class="mz-empty">
                                            No records found!
                                        </td>
                                    </tr>
                                @endif
                            </tbody>
                            
                            <!-- Grand Total Footer -->
                            @if(count($results) > 0)
                            <tfoot>
                                @if($filter_type == 'supplier-wise')
                                <tr>
                                    <td colspan="3" class="text-end"><strong>GRAND TOTAL</strong></td>
                                    <td class="text-end"><strong id="total-taxable">0.00</strong></td>
                                    <td class="text-end"><strong id="total-tax-amt">0.00</strong></td>
                                    <td class="text-end"><strong id="total-amount">0.00</strong></td>
                                </tr>
                                
                                @elseif($filter_type == 'product-wise')
                                <tr>
                                    <td colspan="3" class="text-end"><strong>GRAND TOTAL</strong></td>
                                    <td class="text-end"><strong id="total-qty">0.00</strong></td>
                                    <td class="text-end"><strong>-</strong></td>                   
                                    <td class="text-end"><strong id="total-taxable">0.00</strong></td>
                                    <td class="text-end"><strong id="total-tax-amt">0.00</strong></td>
                                    <td class="text-end"><strong id="total-amount">0.00</strong></td>
                                </tr>
                                
                                @else
                                {{-- ✅ Detailed view: colspan 9 -> 10 (because of new Source column) --}}
                                <tr>
                                    <td colspan="10" class="text-end"><strong>GRAND TOTAL</strong></td>
                                    <td class="text-end"><strong id="total-qty">0.00</strong></td>
                                    <td class="text-end"><strong>-</strong></td>
                                    <td class="text-end"><strong id="total-taxable">0.00</strong></td>
                                    <td class="text-end"><strong id="total-tax-amt">0.00</strong></td>
                                    <td class="text-end"><strong id="total-amount">0.00</strong></td>
                                    <td></td>
                                </tr>
                                @endif
                            </tfoot>
                            @endif
                        </table>
                    </div></div>

                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('script')
<script>
    const currencyDecimals = {{ $currencyDecimals ?? 2 }};
    const sourceMode = "{{ $source ?? 'all' }}";   // ✅ NEW: source mode

    function formatCurrency(value) {
        if (isNaN(value) || value === null) return '0.' + '0'.repeat(currencyDecimals);
        return value.toFixed(currencyDecimals);
    }
    
    $(document).ready(function () {
        // DOC_NO_FILTER: the date range is ignored when a document number is given
        function syncDocNo() {
            const hasDoc = $.trim($('#doc_no').val()) !== '';
            $('#from_date, #to_date').prop('readonly', hasDoc).css('opacity', hasDoc ? .5 : 1)
                .attr('title', hasDoc ? 'Ignored while Doc No is filled' : '');
        }
        $('#doc_no').on('input', syncDocNo);
        syncDocNo();

        $('.select2').select2({
            placeholder: "Select",
            allowClear: true,
            width: '100%'
        });
        
        // ✅ NEW: subtract returns in "all" mode
        function updateGrandTotals() {
            let totalTaxable = 0;
            let totalTaxAmt = 0;
            let totalAmount = 0;
            let totalQty = 0;
            
            $('#value-table tbody tr:visible').each(function() {
                let rowSource = ($(this).data('source') || 'Invoice').toString();
                // In "all" mode, returns subtract; otherwise they add
                let sign = (sourceMode === 'all' && rowSource === 'Return') ? -1 : 1;
                
                let taxable = parseFloat($(this).data('taxable')) || 0;
                let taxAmt  = parseFloat($(this).data('tax-amt')) || 0;
                let amount  = parseFloat($(this).data('amount'))  || 0;
                let qty     = parseFloat($(this).data('qty'))     || 0;
                
                totalTaxable += sign * taxable;
                totalTaxAmt  += sign * taxAmt;
                totalAmount  += sign * amount;
                totalQty     += sign * qty;
            });
            
            if ($('#total-taxable').length)  $('#total-taxable').text(totalTaxable.toFixed(currencyDecimals));
            if ($('#total-tax-amt').length)  $('#total-tax-amt').text(totalTaxAmt.toFixed(currencyDecimals));
            if ($('#total-amount').length)   $('#total-amount').text(totalAmount.toFixed(currencyDecimals));
            if ($('#total-qty').length)      $('#total-qty').text(totalQty.toFixed(currencyDecimals));
        }
        
        @if($filter_type == 'detailed')

        updateGrandTotals();

        $('#typeFilter').on('change', function () {
            let selected = $(this).val();
            if (selected === '' || selected === null) {
                $('#value-table tbody tr').show();
            } else {
                $('#value-table tbody tr').hide();
                $('#value-table tbody tr[data-type="' + selected + '"]').show();
            }
            updateGrandTotals();
        });

        @else

        updateGrandTotals();

        @endif
        
        $('table tbody tr').each(function() {
            $(this).find('td').each(function(index) {
                let cellText = $(this).text().trim();
                if (/^[\d,]+\.?\d*$/.test(cellText.replace(/,/g, '')) && cellText !== 'N/A') {
                    $(this).addClass('text-end');
                }
            });
        });
    });
</script>

<script src="https://cdn.sheetjs.com/xlsx-0.20.0/package/dist/xlsx.full.min.js"></script>

<script>
// EXPORT_FIX 2026-10-23: export exactly what the page shows.
// The old export cloned the table and deleted cells by position: it removed
// "Total Amount" in the supplier/product views (there is no Action column
// there), removed "Type" instead of "Source" in the detailed view (shifting
// the grand total one column), and exported rows hidden by the Type filter.
// Now the sheet is built from the visible rows and the on-screen grand total,
// column by column, with numbers stored as real numbers.
document.getElementById('exportExcel').addEventListener('click', function () {
    const table = document.getElementById('value-table');
    // textContent, not innerText: innerText returns the CSS-uppercased text
    // ("ACTION"), which is why the Action column slipped through before.
    const txt = el => String(el.textContent).replace(/\s+/g, ' ').trim();
    const headerCells = Array.from(table.tHead.rows[0].cells);
    const headers = headerCells.map(txt);

    const keep = headers.map(h => h.toLowerCase() !== 'action');
    // Columns that become negative on a return row (rate stays positive)
    const signed = headers.map(h => /^(qty|quantity|taxable|taxable amount|vat|tax amount|total|total amount)$/i.test(h));
    const numeric = headerCells.map((th, i) => th.classList.contains('text-end') && headers[i] !== 'Date');

    const zeros = '0'.repeat(currencyDecimals);
    const formatFor = h => /^(Qty|Quantity)$/i.test(h) ? '#,##0.000'
                         : /^Invoices$/i.test(h)       ? '0'
                         : '#,##0' + (currencyDecimals > 0 ? '.' + zeros : '');

    // One row of the table -> array aligned with the header (colspans expanded)
    const rowValues = tr => {
        const out = [];
        Array.from(tr.cells).forEach(td => {
            out.push(txt(td));
            for (let k = 1; k < (td.colSpan || 1); k++) out.push('');
        });
        return out;
    };
    // sign = -1 for return rows when Source is "All" (same as the grand total)
    const toCells = (values, sign = 1) => values
        .map((v, i) => {
            if (!numeric[i] || v === '' || v === '-') return v;
            const n = Number(String(v).replace(/,/g, ''));
            if (!isFinite(n)) return v;
            return signed[i] ? sign * n : n;
        })
        .filter((v, i) => keep[i]);

    const aoa = [headers.filter((h, i) => keep[i])];

    table.querySelectorAll('tbody tr').forEach(tr => {
        if (tr.style.display === 'none' || !$(tr).is(':visible')) return;   // hidden by the Type filter
        if (tr.cells.length === 1 && tr.cells[0].colSpan > 1) return;      // "No records found!"
        const isReturn = (tr.dataset.source || 'Invoice') === 'Return';
        aoa.push(toCells(rowValues(tr), (sourceMode === 'all' && isReturn) ? -1 : 1));
    });

    if (table.tFoot) {
        table.tFoot.querySelectorAll('tr').forEach(tr => aoa.push(toCells(rowValues(tr))));
    }

    const ws = XLSX.utils.aoa_to_sheet(aoa);

    // Number formats per column, matching the screen
    const keptHeaders = headers.filter((h, i) => keep[i]);
    const keptNumeric = numeric.filter((n, i) => keep[i]);
    for (let r = 1; r < aoa.length; r++) {
        keptHeaders.forEach((h, c) => {
            if (!keptNumeric[c]) return;
            const cell = ws[XLSX.utils.encode_cell({ r: r, c: c })];
            if (cell && cell.t === 'n') cell.z = formatFor(h).replace(/^(.*)$/, '$1;-$1');
        });
    }
    ws['!cols'] = keptHeaders.map(h => ({ wch: Math.max(10, h.length + 2) }));

    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, 'Purchase');
    XLSX.writeFile(wb, 'purchase_list.xlsx');
});
</script>

<style>
    .select2-container--default .select2-selection--single {
        height: 38px;
        border: 1px solid #ced4da;
    }
    
    .table tfoot tr {
        border-top: 2px solid #dee2e6;
        background-color: #f8f9fa;
    }
    
    .btn.btnsmall {
        padding: 0.25rem 0.5rem;
        font-size: 0.875rem;
        line-height: 1.5;
        border-radius: 0.2rem;
    }
    
    .text-end {
        text-align: right !important;
    }
    
    table th.text-end {
        text-align: right !important;
    }
    
    .text-nowrap {
        white-space: nowrap;
    }
    
    tfoot td, tfoot th {
        font-weight: bold;
    }
</style>
@endsection