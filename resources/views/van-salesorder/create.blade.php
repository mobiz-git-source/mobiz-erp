@extends('layouts.layout')

@section('content')
<style>
    /* =========================================================
       Create Sales Order – compact, single-screen layout
       ========================================================= */
    .so-page {
        --so-primary: #4f46e5;
        --so-primary-600: #4338ca;
        --so-primary-50: #eef2ff;
        --so-primary-100: #e0e7ff;
        --so-ink: #0f172a;
        --so-text: #334155;
        --so-muted: #64748b;
        --so-faint: #94a3b8;
        --so-border: #e2e8f0;
        --so-bg: #f8fafc;
        --so-success: #16a34a;
        --so-success-50: #f0fdf4;
        --so-warn: #d97706;
        --so-warn-50: #fffbeb;
        --so-danger: #dc2626;
        --so-danger-50: #fef2f2;
        --so-radius: 10px;
        --so-radius-sm: 7px;
        --so-shadow: 0 1px 2px rgba(15, 23, 42, .05);
        --so-h: 32px;                  /* control height */
        color: var(--so-text);
        font-size: 13px;
    }
    .so-page .content-wrapper { background: var(--so-bg); padding: 16px !important; }

    /* Header */
    .so-header { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 10px; }
    .so-title { font-size: 18px; font-weight: 700; color: var(--so-ink); margin: 0; }
    .so-header-actions { display: flex; gap: 6px; }

    /* Buttons */
    .so-btn {
        display: inline-flex; align-items: center; gap: 6px; border-radius: var(--so-radius-sm);
        font-weight: 600; font-size: 13px; padding: 6px 12px; border: 1px solid transparent; min-height: var(--so-h);
        cursor: pointer; transition: background .15s, border-color .15s, color .15s; line-height: 1.2; white-space: nowrap;
    }
    .so-btn:focus-visible { outline: 3px solid var(--so-primary-100); outline-offset: 1px; }
    .so-btn-primary { background: var(--so-primary); color: #fff; }
    .so-btn-primary:hover { background: var(--so-primary-600); color: #fff; }
    .so-btn-primary:disabled { opacity: .65; cursor: not-allowed; }
    .so-btn-soft { background: var(--so-primary-50); color: var(--so-primary); }
    .so-btn-soft:hover { background: var(--so-primary-100); color: var(--so-primary-600); }
    .so-btn-soft.active { background: var(--so-primary); color: #fff; }
    .so-btn-ghost { background: #fff; color: var(--so-text); border-color: var(--so-border); }
    .so-btn-ghost:hover { border-color: #cbd5e1; background: var(--so-bg); }
    .so-btn-lg { min-height: 44px; padding: 8px 18px; font-size: 14px; }

    /* Cards */
    .so-card { background: #fff; border: 1px solid var(--so-border); border-radius: var(--so-radius); box-shadow: var(--so-shadow); margin-bottom: 12px; }

    /* Fields – all controls share one height so rows line up.
       !important is used because the ERP theme styles .form-control / select2 globally. */
    .so-page .form-control {
        border: 1px solid var(--so-border) !important; border-radius: var(--so-radius-sm) !important;
        height: var(--so-h) !important; min-height: var(--so-h) !important; line-height: 1.3 !important;
        padding: 0 10px !important; font-size: 13px !important; color: var(--so-ink) !important; background-color: #fff;
        box-shadow: none; transition: border-color .15s, box-shadow .15s;
    }
    .so-page select.form-control {
        -webkit-appearance: none !important; -moz-appearance: none !important; appearance: none !important;
        padding: 0 24px 0 9px !important; cursor: pointer; text-overflow: ellipsis;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6' viewBox='0 0 10 6'%3E%3Cpath d='M1 1l4 4 4-4' fill='none' stroke='%2364748b' stroke-width='1.5' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E") !important;
        background-repeat: no-repeat !important; background-position: right 9px center !important; background-size: 10px 6px !important;
    }
    .so-page input[type=date].form-control { padding: 0 8px !important; }
    .so-page textarea.form-control { padding: 6px 10px !important; }
    .so-page .form-control::placeholder { color: var(--so-faint); opacity: 1; }
    .so-page .form-control:focus { border-color: var(--so-primary) !important; box-shadow: 0 0 0 3px var(--so-primary-100) !important; outline: 0; }
    .so-page .form-control[readonly] { background-color: var(--so-bg) !important; }
    .so-field label, .oi-field label {
        display: flex !important; align-items: center; gap: 6px; height: 16px; margin: 0 0 4px !important;
        font-size: 11px !important; font-weight: 600 !important; color: var(--so-muted) !important; white-space: nowrap;
        text-transform: none; letter-spacing: 0;
    }
    .so-field label .req { color: var(--so-danger); }

    /* Order details: one row */
    .so-details { display: grid; grid-template-columns: 2.2fr 1.5fr 1.1fr 1.2fr 1fr 1fr; gap: 12px; padding: 10px 14px; align-items: end; }
    .so-details .so-f-full { grid-column: 1 / -1; }
    @media (max-width: 1199px) { .so-details { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width: 575px)  { .so-details { grid-template-columns: 1fr 1fr; } .so-details .so-f-cust { grid-column: 1 / -1; } }

    /* select2 – vertically centred text, clear (×) and arrow, whatever the theme sets */
    .so-page .select2-container { width: 100% !important; }
    .so-page .select2-container .select2-selection--single {
        height: var(--so-h) !important; min-height: 0 !important; padding: 0 !important; margin: 0 !important;
        border: 1px solid var(--so-border) !important; border-radius: var(--so-radius-sm) !important; background: #fff !important;
        display: flex !important; align-items: center !important; position: relative; outline: 0;
    }
    .so-page .select2-container .select2-selection--single .select2-selection__rendered {
        flex: 1 1 auto; min-width: 0; display: block !important; height: auto !important;
        line-height: 1.3 !important; padding: 0 44px 0 10px !important; margin: 0 !important;
        font-size: 13px !important; color: var(--so-ink) !important;
        white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    }
    .so-page .select2-container .select2-selection--single .select2-selection__placeholder { color: var(--so-faint) !important; }
    .so-page .select2-container .select2-selection--single .select2-selection__clear {
        position: absolute !important; right: 26px !important; top: 50% !important; transform: translateY(-50%);
        float: none !important; margin: 0 !important; padding: 0 !important; height: auto !important; line-height: 1 !important;
        font-size: 15px; color: var(--so-faint); background: none !important; border: 0 !important; z-index: 1;
    }
    .so-page .select2-container .select2-selection--single .select2-selection__clear:hover { color: var(--so-danger); }
    .so-page .select2-container .select2-selection--single .select2-selection__arrow {
        position: absolute !important; right: 6px !important; top: 50% !important; transform: translateY(-50%);
        height: 20px !important; width: 18px !important;
    }
    .so-page .select2-container--default.select2-container--focus .select2-selection--single,
    .so-page .select2-container--default.select2-container--open .select2-selection--single {
        border-color: var(--so-primary) !important; box-shadow: 0 0 0 3px var(--so-primary-100) !important;
    }
    .select2-container--default .select2-results__option { padding: 6px 10px; font-size: 13px; }
    .select2-container--default .select2-results__group { font-size: 11px; color: #64748b; text-transform: uppercase; letter-spacing: .05em; padding: 6px 10px 3px; }
    .select2-container--default .select2-results__option--highlighted[aria-selected],
    .select2-container--default .select2-results__option--highlighted.select2-results__option--selectable { background: #4f46e5 !important; color: #fff !important; }
    .select2-container--default .select2-search--dropdown .select2-search__field { border: 1px solid #e2e8f0; border-radius: 6px; height: 30px; padding: 0 8px; font-size: 13px; }
    .select2-dropdown { border-color: #e2e8f0 !important; border-radius: 7px !important; box-shadow: 0 10px 30px rgba(15,23,42,.14); overflow: hidden; }

    /* Items: fills the screen, scrolls inside */
    .so-items-head { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 6px 12px; border-bottom: 1px solid var(--so-border); }
    .so-items-head h2 { margin: 0; font-size: 13px; font-weight: 700; color: var(--so-ink); display: flex; align-items: center; gap: 8px; }
    .so-count { font-size: 12px; color: var(--so-muted); font-weight: 500; }
    .so-table-wrap { position: relative; overflow-x: auto; overflow-y: visible; }
    #editable-table { margin: 0 !important; border: 0 !important; min-width: 960px; }
    #editable-table thead th {
        position: sticky; top: 0; z-index: 2;
        background: var(--so-bg) !important; color: var(--so-muted) !important; border: 0 !important;
        border-bottom: 1px solid var(--so-border) !important; font-size: 10.5px !important; font-weight: 700 !important;
        letter-spacing: .05em; text-transform: uppercase; padding: 6px 5px !important; white-space: nowrap;
    }
    #editable-table tbody td { border: 0 !important; border-bottom: 1px solid #f1f5f9 !important; padding: 3px 4px !important; vertical-align: middle !important; }
    #editable-table tbody tr:hover td { background: #fcfcff; }
    #editable-table tbody td:first-child { color: var(--so-faint); font-weight: 600; font-size: 12px; }
    #editable-table .form-control { height: 30px !important; min-height: 30px !important; font-size: 13px !important; }
    #editable-table input.form-control { padding: 0 8px !important; }
    #editable-table .select2-container .select2-selection--single { height: 30px !important; }
    #editable-table .stock { margin: 0; font-size: 12px; color: var(--so-muted); text-align: center; }
    #editable-table .amount { font-weight: 700; text-align: right; }
    #editable-table .mrp, #editable-table .quantity { text-align: right; }
    #editable-table .delete-row {
        background: transparent !important; border: 0 !important; color: var(--so-faint) !important; padding: 0 !important;
        width: 28px; height: 28px; border-radius: 7px; display: inline-flex; align-items: center; justify-content: center;
    }
    #editable-table .delete-row:hover { background: var(--so-danger-50) !important; color: var(--so-danger) !important; }

    /* Footer card: line 1 narration, line 2 amounts + save. Sticks to the bottom when the list is long. */
    .so-footer {
        position: sticky; bottom: 12px; z-index: 20; margin: 0;
        background: #fff; border: 1px solid var(--so-border); border-radius: var(--so-radius);
        box-shadow: 0 12px 0 0 var(--so-bg), 0 -2px 18px rgba(15,23,42,.07);   /* 1st shadow hides rows under the 12px gap */
        padding: 10px 14px 12px;
    }
    .so-f-narr { margin-bottom: 10px; }
    .so-page #narration.form-control {
        width: 100%; height: var(--so-h) !important; min-height: var(--so-h) !important;
        resize: none; overflow: hidden; white-space: nowrap; line-height: 1.4 !important; padding: 7px 10px !important;
    }
    .so-sum {
        display: grid; gap: 10px; align-items: end;
        grid-template-columns: repeat(2, minmax(0, 1fr)) minmax(0, 1.35fr) repeat(3, minmax(0, 1fr)) minmax(0, 1.5fr) auto;
    }
    .so-sum .so-field .form-control { width: 100%; text-align: right; font-variant-numeric: tabular-nums; }
    .so-sum .so-field select.form-control { text-align: left; }
    .so-sum .so-disc { display: flex; }
    .so-page .so-sum .so-disc select.form-control { flex: 0 0 64px; width: 64px; border-radius: 7px 0 0 7px !important; border-right: 0 !important; background-color: var(--so-bg) !important; padding: 0 20px 0 9px !important; background-position: right 7px center !important; }
    .so-page .so-sum .so-disc input.form-control { flex: 1 1 auto; min-width: 0; border-radius: 0 7px 7px 0 !important; }
    .so-grand .so-grand-box {
        height: var(--so-h); padding: 0 12px; border-radius: var(--so-radius-sm);
        background: var(--so-primary-50); border: 1px solid var(--so-primary-100);
        display: flex; align-items: center; justify-content: flex-end;
    }
    .so-page .so-grand input.form-control {
        border: 0 !important; background: transparent !important; box-shadow: none !important; padding: 0 !important;
        height: auto !important; min-height: 0 !important; width: 100%; text-align: right;
        font-size: 18px !important; font-weight: 800; color: var(--so-primary-600) !important; font-variant-numeric: tabular-nums;
    }
    .so-grand label { color: var(--so-primary) !important; justify-content: flex-end; }
    .so-footer #submitBtn { height: var(--so-h); min-height: var(--so-h); padding: 0 22px; font-size: 14px; }
    @media (max-width: 1199px) {
        .so-sum { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .so-sum .so-grand { grid-column: span 2; }
    }
    @media (max-width: 767px) {
        .so-footer { position: static; }
        .so-sum { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .so-sum .so-grand { grid-column: 1 / -1; }
        .so-header .so-btn-text { display: none; }
    }

    /* Alerts */
    .so-alert { border-radius: var(--so-radius-sm); padding: 7px 12px; margin-bottom: 8px; font-size: 13px; border: 1px solid; }
    .so-alert p { margin: 0; }
    .so-alert-success { background: var(--so-success-50); border-color: #bbf7d0; color: #166534; }
    .so-alert-danger { background: var(--so-danger-50); border-color: #fecaca; color: #991b1b; }
</style>

<div class="main-panel so-page">
    <div class="content-wrapper">

        <div class="so-header">
            <h1 class="so-title">New Sales Order</h1>
            <div class="so-header-actions">
                <a href="{{ url('sales-order-index') }}" class="so-btn so-btn-ghost"><i class="fas fa-list"></i><span class="so-btn-text"> All orders</span></a>
                <button type="button" class="so-btn so-btn-soft" id="oi-open"><i class="fas fa-magic"></i> Import order</button>
            </div>
        </div>

        @if($message = Session::get('success'))
            <div class="so-alert so-alert-success"><p>{{ $message }}</p></div>
        @endif
        @if($message = Session::get('error'))
            <div class="so-alert so-alert-danger"><p>{{ $message }}</p></div>
        @endif
        @if($errors->any())
            <div class="so-alert so-alert-danger"><p>{{ $errors->first() }}</p></div>
        @endif

        {{-- Order import: paste text / drop PO files (no AI) --}}
        @include('van-salesorder.partials.order-import-panel')

        <form class="form-sample"
              action="{{ route('sales-order.store') }}"
              method="post"
              enctype="multipart/form-data"
              id="salesorderConfirmation">
            {{ csrf_field() }}
            <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
            <input type="hidden" name="store_id" value="{{ Auth::user()->store_id }}">
            <input type="hidden" name="validate_qty_in_so" id="validate_qty_in_so"
                   value="{{ $storeSettings->validate_qty_in_so ?? '' }}">

            {{-- Order details: one row --}}
            <div class="so-card so-details">
                <div class="so-field so-f-cust">
                    <label for="customer_id">Customer <span class="req">*</span></label>
                    <select class="form-control select2" name="customer_id" id="customer_id" required>
                        <option value="">Select Customer</option>
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}" @if(old('customer_id') == $customer->id) selected @endif>{{ $customer->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="so-field">
                    <label for="user_id">Sales Executive <span class="req">*</span></label>
                    <select class="form-control select2" name="user_id" id="user_id" required>
                        <option value="">Select Sales Executive</option>
                        @foreach($users as $user)
                            <option value="{{ $user->id }}" @if(old('user_id') == $user->id) selected @endif>{{ $user->name }}</option>
                        @endforeach
                    </select>
                </div>
                {{-- (2026-11-18) no Van here: a sales order is delivered from the warehouse (pick list / delivery note);
                     the van field came from the van sales screen. Orders taken in the app still carry the salesman's van. --}}
                <div class="so-field">
                    <label for="customer_order_no">Customer PO No</label>
                    <input type="text" class="form-control" name="customer_order_no" id="customer_order_no"
                           maxlength="50" value="{{ old('customer_order_no') }}" placeholder="PO / LPO no">
                </div>
                <div class="so-field">
                    <label for="customer_order_date">PO Date</label>
                    <input type="date" class="form-control" name="customer_order_date" id="customer_order_date" value="{{ old('customer_order_date') }}">
                </div>
                <div class="so-field">
                    <label for="scheduled_date">Delivery Date</label>
                    <input type="date" class="form-control" name="scheduled_date" id="scheduled_date" value="{{ old('scheduled_date') }}">
                </div>
                {{-- (2026-11-18) the currency the prices on this order are in (e.g. USD for an export); carried to the invoice --}}
                <div class="so-field so-f-full">
                    @include('partials.currency-pick', ['curId' => null, 'curRate' => null])
                </div>
                <div class="so-field so-f-full">
                    <label for="delivery_location">Delivery Location</label>
                    <input type="text" class="form-control" name="delivery_location" id="delivery_location" maxlength="200"
                           value="{{ old('delivery_location') }}" placeholder="Delivery address, branch, contact (filled from the PO when imported)">
                </div>
            </div>

            {{-- Items --}}
            <div class="so-card">
                <div class="so-items-head">
                    <h2>Items <span class="so-count" id="so-item-count">0 items</span></h2>
                    <button type="button" class="so-btn so-btn-soft" id="add-row"><i class="fas fa-plus"></i> Add item</button>
                </div>
                <div class="so-table-wrap table-responsive">
                    <table class="table" id="editable-table">
                        <thead>
                            <tr>
                                <th class="text-center" style="width: 3%;">#</th>
                                <th style="width: 29%;">Product</th>
                                <th style="width: 9%;">Unit</th>
                                <th class="text-center" style="width: 5%;">Stock</th>
                                <th class="text-right" style="width: 7%;">Qty</th>
                                <th style="width: 8%;">Type</th>
                                <th class="text-right" style="width: 8%;">Rate</th>
                                <th class="text-right" style="width: 9%;">Total</th>
                                <th style="width: 3%;"></th>
                                <th style="width: 19%;">Description</th>
                            </tr>
                        </thead>
                        <tbody>
                            {{-- rows appended by JS --}}
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Footer: narration + totals + save --}}
            <div class="so-footer">
                <div class="so-field so-f-narr">
                    <label for="narration">Narration</label>
                    <input type="text" class="form-control" id="narration" name="narration" maxlength="5000"
                           placeholder="Notes for this order (optional)" value="{{ old('narration') }}">
                </div>
                <div class="so-sum">
                    <div class="so-field">
                        <label for="vat_toggle">VAT</label>
                        @php
                            $vatOptions = $vatOptions ?? [];
                            $hasZero    = count(array_filter($vatOptions, function ($t) { return (float) $t['rate'] == 0.0; })) > 0;
                            $hasDefault = count(array_filter($vatOptions, function ($t) { return !empty($t['default']); })) > 0;
                        @endphp
                        {{-- if_vat keeps its old meaning (1 = VAT applied) for the save logic --}}
                        <input type="hidden" name="if_vat" id="if_vat" value="0">
                        <select class="form-control" id="vat_toggle">
                            @if(!$hasZero)
                                <option value="" data-rate="0" @if(!$hasDefault) selected @endif>No VAT</option>
                            @endif
                            @forelse($vatOptions as $t)
                                <option value="{{ $t['id'] }}" data-rate="{{ $t['rate'] }}" @if($t['default']) selected @endif>{{ $t['name'] }}</option>
                            @empty
                                <option value="vat5" data-rate="5">VAT 5%</option>
                            @endforelse
                        </select>
                    </div>
                    <div class="so-field">
                        <label for="total">Total</label>
                        <input type="text" class="form-control" id="total" name="total" value="0.00" step="any" readonly>
                    </div>
                    <div class="so-field">
                        <label for="discount">Discount</label>
                        <div class="so-disc">
                            <select class="form-control" name="discount_type" id="discount_type" aria-label="Discount type">
                                <option value="1">%</option>
                                <option value="0" selected>Amt</option>
                            </select>
                            <input type="text" class="form-control" id="discount" name="discount" value="0.00" step="any">
                        </div>
                    </div>
                    <div class="so-field">
                        <label for="sub_total">Sub total</label>
                        <input type="text" class="form-control" id="sub_total" name="sub_total" value="0.00" step="any" readonly>
                    </div>
                    <div class="so-field">
                        <label for="total_tax">Tax</label>
                        <input type="text" class="form-control" id="total_tax" name="total_tax" value="0.00" step="any" readonly>
                    </div>
                    <div class="so-field">
                        <label for="round_off">Round off</label>
                        <input type="text" class="form-control" id="round_off" name="round_off" value="0.00" step="any">
                    </div>
                <div class="so-field so-grand">
                    <label for="grand_total">Grand total</label>
                    <div class="so-grand-box">
                        <input type="text" class="form-control" id="grand_total" name="grand_total" value="0.00" readonly>
                    </div>
                </div>
                <div class="so-field">
                    <label>&nbsp;</label>
                    <button type="submit" class="so-btn so-btn-primary submit" id="submitBtn">
                        <i class="fas fa-save"></i> Save
                    </button>
                </div>
                </div>
            </div>
        </form>
    </div>
</div>
@include('partials.discount-hint')   {{-- (2026-11-20) live "10% of 253.75 = 25.38" under the discount box --}}
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
    document.querySelector('.form-sample').addEventListener('keydown', function (event) {
        if (event.key === 'Enter' && event.target.tagName !== 'TEXTAREA') {
            event.preventDefault();
        }
    });

    // ── Strip blank rows and disable the submit button on submit ──
    // NOTE: this handler is registered FIRST so it runs before the
    // "disable button" logic below. If a blank starter row is left in
    // the table, the server would receive quantity="" and crash with
    // "Column 'quantity' cannot be null" — so we drop those rows here.
    document.getElementById('salesorderConfirmation').addEventListener('submit', function (e) {
        var table = document.getElementById('editable-table');
        var rows = table.querySelectorAll('tbody tr');
        var kept = 0;

        rows.forEach(function (row) {
            var productSelect = row.querySelector('.item-select');
            var quantityInput = row.querySelector('.quantity');

            var hasProduct = productSelect && productSelect.value;
            var hasQty     = quantityInput && quantityInput.value !== '' && parseFloat(quantityInput.value) > 0;

            // A row is valid only if it has BOTH a product AND a quantity > 0.
            if (!hasProduct || !hasQty) {
                row.remove();
            } else {
                kept++;
            }
        });

        // Nothing left to submit → block and notify.
        if (kept === 0) {
            e.preventDefault();
            alert('Please add at least one product with quantity before submitting.');
            return false;
        }

        // Order import: remember the confirmed matches for next time
        if (window.OrderImport) { window.OrderImport.learn(); }

        // Only now disable the button (after validations pass).
        var submitButton = document.getElementById('submitBtn');
        submitButton.disabled = true;
        submitButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving…';
    });

    $(document).ready(function () {

        // Init select2 for static selectors
        $('#customer_id, #van_id, #user_id').select2({
            placeholder: "Select",
            allowClear: true,
            width: '100%'
        });

        // ---- Add Row ----
        function buildRow() {
            return `
            <tr>
                <td class="text-center">#</td>
                <td>
                    <select class="form-control item-select" name="item_id[]">
                        <option value="">Select Product</option>
                        @foreach($products as $product)
                            <option value="{{ $product->id }}">{{ $product->name }}</option>
                        @endforeach
                    </select>
                </td>
                <td>
                    <select class="form-control unit-select" name="unit[]">
                        <option value="">Select Unit</option>
                    </select>
                </td>
                <td><p class="stock">0.00</p></td>
                <td>
                    <input type="text" class="form-control quantity" name="quantity[]" step="any" inputmode="decimal" />
                    <input type="hidden" class="form-control available_qty" value="0" />
                    <input type="hidden" class="form-control approved_quantity" name="approved_quantity[]" value="0" step="any" />
                    <input type="hidden" class="form-control invoiced_quantity" name="invoiced_quantity[]" value="0" step="any" />
                </td>
                <td>
                    <select class="form-control product_type" name="product_type[]">
                        @foreach($productType as $type)
                            <option value="{{ $type->id }}">{{ $type->name }}</option>
                        @endforeach
                    </select>
                </td>
                <td><input type="text" class="form-control mrp" name="mrp[]" step="any" inputmode="decimal" /></td>
                <td>
                    <input type="hidden" class="form-control taxable" name="taxable[]" step="any" />
                    <input type="text" class="form-control amount" name="amount[]" step="any" readonly />
                </td>
                <td class="text-center"><button type="button" class="btn btn-sm delete-row" title="Remove line"><i class="fa fa-trash"></i></button></td>
                <td><input type="text" class="form-control description" name="description[]" /></td>
            </tr>`;
        }

        function addRow() {
            var $row = $(buildRow());
            $('#editable-table tbody').append($row);

            $row.find('.item-select').select2({
                placeholder: "Select a product",
                allowClear: true,
                width: '100%'
            });

            updateRowNumbers();
            return $row;
        }

        $('#add-row').on('click', function (event) {
            event.preventDefault();
            var $row = addRow();
            $row.find('.item-select').select2('open');
        });

        // Add one empty row on load
        addRow();
        calculateTotal();   // applies the default VAT (is_default = 1) straight away

        // ---- Delete row ----
        $(document).on('click', '.delete-row', function () {
            $(this).closest('tr').remove();
            updateRowNumbers();
            calculateTotal();
        });

        function updateRowNumbers() {
            $('#editable-table tbody tr').each(function (index) {
                $(this).find('td:first').text(index + 1);
            });
            updateBar();
        }

        // ---- Row calculation ----
        $(document).on('keyup change', '.quantity, .mrp', function () {
            var $row = $(this).closest('tr');
            calculateRowTotal($row);
            calculateTotal();
        });

        function calculateRowTotal($row) {
            var qty = parseFloat($row.find('.quantity').val()) || 0;
            var mrp = parseFloat($row.find('.mrp').val()) || 0;
            var rowAmount = qty * mrp;
            $row.find('.taxable').val(rowAmount.toFixed(2));
            $row.find('.amount').val(rowAmount.toFixed(2));
        }

        // ---- Stock validation ----
        function validateQuantity($quantityInput) {
            var qty = parseFloat($quantityInput.val()) || 0;
            var stck = parseFloat($quantityInput.closest('tr').find('.stock').text().trim()) || 0;
            var validate_qty_in_so = $('#validate_qty_in_so').val();

            if (validate_qty_in_so === 'validate_qty_in_so') {
                if (qty > stck) {
                    alert('Error: Quantity exceeds available stock.');
                    $quantityInput.val(stck);
                }
            }
        }

        $(document).on('keyup', '.quantity', function () {
            validateQuantity($(this));
        });

        // ---- Product type shortcut ----
        $(document).on('change', '.product_type', function () {
            var selectedType = $(this).val();
            var $row = $(this).closest('tr');
            if (selectedType == 2) {
                $row.find('.mrp').val(0);
                $row.find('.taxable').val(0);
                $row.find('.amount').val(0);
                calculateTotal();
            }
        });

        // ---- Totals ----
        function calculateTotal() {
            var taxableTotal = 0;
            $('.taxable').each(function () {
                taxableTotal += parseFloat($(this).val()) || 0;
            });

            $('#total').val(taxableTotal.toFixed(2));

            // Discount as percentage or amount
            var discountType = parseInt($('#discount_type').val()) || 0;
            var discount = parseFloat($('#discount').val()) || 0;
            var discountAmt = 0;

            if (discountType === 1) {
                discountAmt = (taxableTotal * discount) / 100;
            } else {
                discountAmt = discount;
            }

            var subTotal = taxableTotal - discountAmt;
            $('#sub_total').val(subTotal.toFixed(2));

            // VAT rate comes from the selected tax (tax master), e.g. 5 -> 0.05
            var ratePct = parseFloat($('#vat_toggle option:selected').data('rate')) || 0;
            var taxRate = ratePct / 100;
            $('#if_vat').val(ratePct > 0 ? 1 : 0);
            var totalTax = subTotal * taxRate;
            $('#total_tax').val(totalTax.toFixed(2));

            var roundOff = parseFloat($('#round_off').val()) || 0;
            var grandTotal = subTotal + totalTax + roundOff;
            $('#grand_total').val(grandTotal.toFixed(2));

            updateBar();
        }

        // Sticky bar: grand total + number of filled lines
        function updateBar() {
            var n = $('#editable-table tbody .item-select').filter(function () { return $(this).val(); }).length;
            $('#so-item-count').text(n + (n === 1 ? ' item' : ' items'));
        }
        $(document).on('change', '.item-select', updateBar);

        // VAT / discount / round-off trigger recalculation
        $(document).on('change keyup', '#vat_toggle, #discount_type, #discount, #round_off', function () {
            calculateTotal();
        });

        // ---- Product change -> load units & price ----
        $(document).on('change', '.item-select', function () {
            var selectedProductId = $(this).val();
            var $row = $(this).closest('tr');
            var $unitSelect = $row.find('.unit-select');

            $unitSelect.empty().append('<option value="">Select Unit</option>');

            if (!selectedProductId) return;

            $.ajax({
                url: '{{ route("get-product-units") }}',
                method: 'GET',
                data: { product_id: selectedProductId },
                success: function (response) {
                    if (response.units && response.units.length > 0) {
                        var firstUnitId = response.units[0].id;
                        $.each(response.units, function (index, unit) {
                            $unitSelect.append('<option value="' + unit.id + '">' + unit.name + '</option>');
                        });
                        $unitSelect.val(firstUnitId).trigger('change');
                    }
                },
                error: function (xhr, status, error) {
                    console.error("Error fetching units:", error);
                }
            });
        });

        // ---- Unit change -> get price & stock ----
        $(document).on('change', '.unit-select', function () {
            var $row = $(this).closest('tr');
            var selectedUnitId = $(this).val();
            var $mrp = $row.find('.mrp');
            var item_id = $row.find('.item-select').val();
            var customer_id = $('#customer_id').val();
            var $stock = $row.find('.stock');

            if (selectedUnitId && item_id) {
                $.ajax({
                    url: '{{ route("get-unit-price") }}',
                    method: 'GET',
                    data: {
                        unit_id: selectedUnitId,
                        customer_id: customer_id,
                        item_id: item_id
                    },
                    success: function (response) {
                        if (response) {
                            $mrp.val(response.price || '0.00');
                            $stock.text(response.stock || '0.00');
                        } else {
                            $mrp.val('0.00');
                            $stock.text('0.00');
                        }
                        calculateRowTotal($row);
                        calculateTotal();
                    },
                    error: function () {
                        $mrp.val('0.00');
                        $stock.text('0.00');
                        calculateRowTotal($row);
                        calculateTotal();
                    }
                });
            } else {
                $mrp.val('0.00');
                $stock.text('0.00');
                calculateRowTotal($row);
                calculateTotal();
            }
        });

        // Recalculate price when customer changes
        $('#customer_id').on('change', function () {
            $('.unit-select').trigger('change');
        });

        // Helpers used by the Order Import panel
        window.SO = {
            addRow: addRow,
            updateRowNumbers: updateRowNumbers,
            calculateRowTotal: calculateRowTotal,
            calculateTotal: calculateTotal
        };
    });
</script>

@include('van-salesorder.partials.order-import-js')
@endsection
