@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('accounts-payment._style')
@php
  // ✅ FIX (2026-09-11): defensive default. $currencyDecimals is passed by
  // payment_collection_new() and payment_collection_new_filter() in
  // CustomerGroupController — but this view has still thrown "Undefined
  // variable $currencyDecimals" from at least one other render path (seen
  // on a save/POST flow, not just the GET page load those two methods
  // cover). Rather than keep chasing every controller/route that might
  // render this view, default it here so the page can never hard-fail on
  // this specific variable regardless of who renders it. If a real
  // per-currency decimal count is missing, the controller-side fix should
  // still be the source of truth -- this is a safety net, not a
  // replacement for passing it correctly.
  $currencyDecimals = $currencyDecimals ?? 2;
@endphp
<style>
  /* ✅ CONFIRMED FIX (2026-08-01): this project runs Bootstrap 5 (confirmed
     via data-bs-toggle/data-bs-dismiss, .btn-close, .ms-2/.me-2 elsewhere in
     this app), which removed .text-left/.text-right in favor of
     .text-start/.text-end. This file uses .text-right (matching the rest of
     this codebase's convention, e.g. advance-allocation.blade.php), which
     needs this same manual fallback rule -- already proven to work there --
     since Bootstrap 5 itself no longer provides it.
  */
  .text-right {
    text-align: right !important;
  }

  /* ✅ CONFIRMED FIX (2026-08-01): redesigned invoice detail table -- card
     styling, Dr/Cr badges instead of raw +/- signs, tabular number
     alignment, and a highlight on rows currently being collected against. */
  .invoice-table-card {
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    /* 2026-10-12: was overflow:hidden, which overrode .table-responsive's
       horizontal scroll and silently CLIPPED the Collected Amount column on
       narrower screens. Text columns now wrap (below), so the table fits at
       100%; if it ever still doesn't, it scrolls instead of being cut off. */
    overflow-x: auto;
    box-shadow: 0 1px 3px rgba(0,0,0,0.06);
  }
  .invoice-table-card table { margin-bottom: 0; width: 100%; table-layout: auto; }
  /* 2026-10-12: text columns wrap; figure / input columns stay compact. */
  .invoice-table-card .col-text {
    white-space: normal;
    word-break: break-word;
    overflow-wrap: anywhere;
    min-width: 120px;
  }
  .invoice-table-card .col-narration { min-width: 160px; max-width: 280px; }
  .invoice-table-card .col-fig {
    white-space: nowrap;
    width: 1%;
  }
  .invoice-table-card .col-collected { min-width: 190px; }
  .invoice-table-card thead th.col-text { white-space: normal; }

  /* 2026-10-12: compact rows -- tighter padding, smaller type and a short
     amount box, so ~2x more invoices fit on screen. Customer Name gets more
     room so long Nesto branch names wrap less (fewer 2-3 line rows). */
  .invoice-table-card table thead th { padding: 0.5rem 0.6rem; font-size: 0.68rem; }
  .invoice-table-card table tbody td {
    padding: 0.22rem 0.6rem;
    font-size: 0.8rem;
    line-height: 1.25;
  }
  .invoice-table-card td.col-text:not(.col-narration) { min-width: 240px; }
  .invoice-table-card td.col-narration { font-size: 0.75rem; color: #64748b; }
  .invoice-table-card .collected-amount-input {
    height: 26px;
    padding: 0.15rem 0.45rem;
    font-size: 0.8rem;
  }
  .invoice-table-card .badge-dr, .invoice-table-card .badge-cr,
  .invoice-table-card .collected-direction-badge { font-size: 0.6rem; padding: 0.08rem 0.32rem; }
  .invoice-table-card thead th {
    background: #f8fafc;
    color:var(--mz-th-color);
    font-size: 0.72rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    font-weight: 700;
    border-bottom: 2px solid #e2e8f0;
    padding: 0.85rem 1rem;
    white-space: nowrap;
  }
  .invoice-table-card tbody td {
    padding: 0.7rem 1rem;
    vertical-align: middle;
    border-color: #f1f5f9;
  }
  .invoice-table-card tbody tr {
    transition: background-color 0.12s ease-in;
  }
  .invoice-table-card tbody tr:hover { background-color: #f8fafc; }
  .invoice-table-card tbody tr.row-active { background-color: #eff6ff; }
  .invoice-table-card tr.total-row {
    background: #f8fafc;
    font-weight: 700;
  }
  .amount-figure {
    font-variant-numeric: tabular-nums;
    font-weight: 500;
  }
  .badge-dr, .badge-cr {
    display: inline-block;
    font-size: 0.64rem;
    font-weight: 700;
    padding: 0.12rem 0.4rem;
    border-radius: 4px;
    margin-left: 0.4rem;
    letter-spacing: 0.03em;
    vertical-align: middle;
  }
  .badge-dr { background: #eef2ff; color: #4338ca; }
  .badge-cr { background: #fef2f2; color: #b91c1c; }
  /* ✅ CONFIRMED FIX (2026-08-01): Collected Amount is now a magnitude-only
     input (min=0) with a read-only Dr/Cr direction badge -- the user never
     types a sign; the correct signed value is written to a hidden field
     by JS. See collected-amount-wrap below. */
  .fx-box { margin-top:4px; text-align:left; font-size:.72rem; line-height:1.35; }
  .fx-box .fx-doc { display:inline-block; padding:0 6px; border-radius:999px; background:#eef2ff; color:#3730a3; font-weight:800; }
  .fx-box .fx-tick { display:block; margin:3px 0 0; font-weight:600; color:#374151; cursor:pointer; }
  .fx-box .fx-diff { display:block; font-weight:800; }
  .fx-box .fx-diff.loss { color:#b91c1c; } .fx-box .fx-diff.gain { color:#047857; }
  .collected-amount-wrap {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    justify-content: flex-end;
    width: 100%;
  }
  .collected-direction-badge {
    display: inline-block;
    font-size: 0.64rem;
    font-weight: 700;
    padding: 0.12rem 0.4rem;
    border-radius: 4px;
    letter-spacing: 0.03em;
    flex-shrink: 0;
  }
  .collected-amount-input, .sr-refund-input {
    max-width: 140px;
    text-align: right;
    font-variant-numeric: tabular-nums;
  }
  .required:after {
    content:" *";
    color: red;
  }
  .ap-form #invoiceFilterForm .row { background:var(--soft); border:1px solid var(--line); border-radius:12px; padding:12px 8px 12px; margin:0 0 14px !important; }
  .ap-form #filterBtn { height:38px; }
  .backicon {
    font-size: 1.4rem;
    color: #6c757d;
    line-height: 1;
  }
  .backicon:hover { color: #343a40; }
  /* Remove spinner arrows from Collected Amount */
  input[type=number].collected-amount-input::-webkit-outer-spin-button,
  input[type=number].collected-amount-input::-webkit-inner-spin-button,
  input[type=number].sr-refund-input::-webkit-outer-spin-button,
  input[type=number].sr-refund-input::-webkit-inner-spin-button {
    -webkit-appearance: none;
    margin: 0;
  }
  input[type=number].collected-amount-input,
  input[type=number].sr-refund-input {
    -moz-appearance: textfield;
    text-align: right;
  }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz ap-form">
      <div class="mz-hero">
        <div><h1>New receipt</h1><p>Collect from a customer or a group against their invoices, or record a supplier refund</p></div>
        <div class="mz-right">
          <a href="{{ url('advance-receipt-allocation') }}" class="mz-hb"><i class="mdi mdi-swap-horizontal"></i> Allocate an advance</a>
          @include('partials.back-link', ['url' => url('group-cheque-collection')])
        </div>
      </div>
      <div class="mz-card">
        <div class="ap-body">
           @if ($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Validation Error!</strong>
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Error!</strong> {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <strong>Success!</strong> {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

          <!-- ══ Upload Modal ══════════════════════════════════════════ -->
          <div class="modal fade" id="uploadModal" tabindex="-1" aria-labelledby="uploadModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg">
              <div class="modal-content">
                <div class="modal-header">
                  <h5 class="modal-title" id="uploadModalLabel">Upload</h5>
                  <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                  <div class="mb-3">
                    <label for="invoice_file" class="form-label">Upload CSV File:</label>
                    <input type="file" id="invoice_file" accept=".csv" class="form-control">
                  </div>
                  <div class="mb-3">
                    <label for="invoiceTextarea" class="form-label">Or Invoice Numbers (comma-separated):</label>
                    <textarea id="invoiceTextarea" class="form-control" rows="3">{{ request('invoiceTextarea') }}</textarea>
                  </div>

                  {{-- Payment Advice (2026-10-12): group receipts (Nesto etc.) only, once the
                       group's invoices are loaded. Results + script live in
                       partials/payment-advice-import.blade.php (included above the invoice table). --}}
                  @if(($customerType ?? '') == 'Group' && !empty($groupId) && isset($customerGroupCustomers))
                    <hr>
                    <div class="mb-1">
                      <label for="pa-file" class="form-label">Payment Advice (Excel):</label>
                      <input type="file" id="pa-file" accept=".xlsx,.xls,.csv" class="form-control">
                      <small class="text-muted">
                        Company Code is matched to the customer, Reference to the invoice. The total of all rebate (RBT) lines
                        must equal the group Rebate Amount. Exceptions are highlighted, everything else is allocated for you to verify.
                      </small>
                    </div>
                  @endif
                </div>
                <div class="modal-footer">
                  <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                  @if(($customerType ?? '') == 'Group' && !empty($groupId) && isset($customerGroupCustomers))
                    <button type="button" class="btn btn-success" id="pa-match">Match Payment Advice</button>
                  @endif
                  <button type="button" class="btn btn-primary" id="applyUploadBtn">Apply &amp; Filter</button>
                </div>
              </div>
            </div>
          </div>

          <!-- ══ Filter Form ══════════════════════════════════════════ -->
          <div class="ap-sec">Receive from</div>
          <form id="invoiceFilterForm" method="GET" action="{{ url('payment-collection-new-filter') }}" enctype="multipart/form-data" onsubmit="return beforeSubmit();">
            <!-- Hidden carrier for invoice numbers typed/pasted in the modal -->
            <input type="hidden" id="hiddenInvoiceTextarea" name="invoiceTextarea" value="{{ request('invoiceTextarea') }}">
            <div class="row align-items-end mb-3">

              <!-- Type -->
              <div class="col-md-2">
                <label class="form-label">Type</label>
                <select class="form-control" id="filter_customer_type" name="customer_type">
                  <option value="Individual" {{ request('customer_type') == 'Individual' ? 'selected' : '' }}>Individual</option>
                  <option value="Group" {{ request('customer_type') == 'Group' ? 'selected' : '' }}>Group</option>
                  {{-- Supplier Refund (2026-10-07): money received back from a
                       supplier. Separate type, separate supplier dropdown and
                       separate form below -- a supplier id is never sent in
                       the customer_id / group_id fields. --}}
                  <option value="SupplierRefund" {{ request('customer_type') == 'SupplierRefund' ? 'selected' : '' }}>Supplier Refund</option>
                </select>
              </div>

              <!-- Customer -->
              <div class="col customer-section">
                <label class="form-label required">Customer</label>
                <select class="form-control select2" id="filter_customer_id" name="customer_id">
                  <option value="">Select Customer</option>
                  @foreach($customer as $custome)
                    <option value="{{ $custome->id }}" {{ request('customer_id') == $custome->id ? 'selected' : '' }}>
                      {{ $custome->name }}
                    </option>
                  @endforeach
                </select>
              </div>

              <!-- Group -->
              <div class="col group-section" style="display:none;">
                <label class="form-label required">Group</label>
                <select class="form-control select2" id="filter_group_id" name="group_id">
                  <option value="">Select Group</option>
                  @foreach($customerGroup as $group)
                    <option value="{{ $group->id }}" {{ request('group_id') == $group->id ? 'selected' : '' }}>
                      {{ $group->name }}
                    </option>
                  @endforeach
                </select>
              </div>

              <!-- Supplier (Supplier Refund only) -->
              <div class="col supplier-section" style="display:none;">
                <label class="form-label required">Supplier</label>
                <select class="form-control select2" id="filter_supplier_id" name="supplier_id">
                  <option value="">Select Supplier</option>
                  @foreach(($suppliers ?? []) as $sup)
                    <option value="{{ $sup->id }}" {{ request('supplier_id') == $sup->id ? 'selected' : '' }}>
                      {{ $sup->name }}
                    </option>
                  @endforeach
                </select>
              </div>

              <!-- Filter button -->
              <div class="col-auto">
                <button type="submit" class="btn btn-primary" id="filterBtn">Filter</button>
              </div>

            </div>
            <input type="hidden" name="payment_type_filter" id="payment_type_filter" value="{{ request('payment_type_filter') }}">
          </form>

          <!-- Validation Errors -->
          @if ($errors->any())
            <div class="alert alert-danger">
              <ul class="mb-0">
                @foreach ($errors->all() as $error)
                  <li>{{ $error }}</li>
                @endforeach
              </ul>
            </div>
          @endif

          <!-- ══ Supplier Refund Form (2026-10-07) ══════════════════════ -->
          @if(($customerType ?? '') === 'SupplierRefund')
            @if(!($supplierId ?? null))
              <div class="alert alert-info">Select a supplier to see the balances that can be refunded.</div>
            @elseif(collect($supplierRows ?? [])->isEmpty())
              <div class="alert alert-warning">This supplier has no advance payment, credit note, purchase return or opening credit with an unused balance, so there is nothing to refund against.</div>
            @else
            <form class="form-sample" action="{{ route('supplier-refund.store') }}" method="POST" id="supplierRefundForm">
              @csrf
              <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
              <input type="hidden" name="supplier_id" value="{{ $supplierId }}">
              <input type="hidden" name="customer_type" value="SupplierRefund">

              <div class="alert alert-secondary py-2 px-3 mb-3" style="font-size:.85rem;">
                <i class="mdi mdi-information-outline"></i>
                Money received <strong>back from the supplier</strong>. Allocate it against the supplier balances it refunds.
              </div>

              <div class="row align-items-end mb-3">
                <div class="col">
                  <label class="form-label required">Date</label>
                  <input type="date" class="form-control" name="in_date" required value="{{ old('in_date', date('Y-m-d')) }}">
                </div>
                <div class="col">
                  <label class="form-label required">Mode</label>
                  <select class="form-control" id="sr_payment_type" name="payment_type" required>
                    <option value="">Select Mode</option>
                    <option value="Cash" {{ old('payment_type') == 'Cash' ? 'selected' : '' }}>Cash</option>
                    <option value="Transfer" {{ old('payment_type') == 'Transfer' ? 'selected' : '' }}>Transfer</option>
                    <option value="Cheque" {{ old('payment_type') == 'Cheque' ? 'selected' : '' }}>Cheque</option>
                  </select>
                </div>
                <div class="col d-none" id="sr_bank_section">
                  <label class="form-label required">Bank</label>
                  <select class="form-control" id="sr_bank" name="bank">
                    <option value="">-- Select Bank --</option>
                    @foreach($banks as $bank)
                      <option value="{{ $bank->id }}" {{ old('bank') == $bank->id ? 'selected' : '' }}>{{ $bank->bank_name }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="col d-none" id="sr_cheque_date_section">
                  <label class="form-label required">Cheque Date</label>
                  <input type="date" class="form-control" id="sr_cheque_date" name="cheque_date" value="{{ old('cheque_date') }}">
                </div>
                <div class="col d-none" id="sr_cheque_no_section">
                  <label class="form-label required">Cheque No</label>
                  <input type="text" class="form-control" id="sr_cheque_no" name="cheque_no" value="{{ old('cheque_no') }}">
                </div>
                <div class="col d-none" id="sr_transfer_section">
                  <label class="form-label required">Transfer ID</label>
                  <input type="text" class="form-control" id="sr_transfer_id" name="transfer_id" value="{{ old('transfer_id') }}">
                </div>
                <div class="col d-none" id="sr_reference_section">
                  <label class="form-label">Bank Reference</label>
                  <input type="text" class="form-control" name="bank_reference" value="{{ old('bank_reference') }}">
                </div>
              </div>

              <div class="row row-cols-3 g-3 mb-3">
                <div class="col">
                  <label class="form-label required">Refund Amount</label>
                  <input type="text" class="form-control" name="amount" id="sr_amount" required style="text-align:right;" value="{{ old('amount') }}">
                </div>
                <div class="col">
                  <label class="form-label">Allocated Amount</label>
                  <input type="text" class="form-control" id="sr_allocated" readonly style="text-align:right;">
                </div>
                <div class="col">
                  <label class="form-label">Balance Amount</label>
                  <input type="text" class="form-control" id="sr_balance" readonly style="text-align:right;">
                </div>
              </div>

              <div class="mb-3">
                <label class="form-label required">Narration</label>
                <input type="text" class="form-control" name="narration" required value="{{ old('narration') }}">
              </div>

              <div class="row mt-3 mb-3">
                <div class="col-md-12 d-flex justify-content-end">
                  <button type="submit" class="btn btn-primary" id="sr_submitBtn" disabled>
                    Submit Supplier Refund <i class="fas fa-save"></i>
                  </button>
                </div>
              </div>

              {{-- Long narrations used to push Unused Balance / Refund Amount
                   off-screen: narration now wraps inside a capped width and
                   the figure columns never wrap or shrink. --}}
              <style>
                .sr-table { table-layout: auto; width: 100%; }
                .sr-table .sr-narration { white-space: normal; word-break: break-word; max-width: 320px; min-width: 160px; }
                .sr-table .sr-fig, .sr-table th.sr-fig { white-space: nowrap; width: 1%; }
                .sr-table .sr-nowrap { white-space: nowrap; }
                .sr-table .sr-refund-input { min-width: 130px; }
              </style>
              <div class="table-responsive invoice-table-card">
                <table class="table table-bordered sr-table">
                  <thead>
                    <tr>
                      <th>#</th>
                      <th>Document</th>
                      <th>Type</th>
                      <th>Date</th>
                      <th class="sr-narration">Narration</th>
                      <th class="text-right sr-fig">Amount</th>
                      <th class="text-right sr-fig">Unused Balance</th>
                      <th class="text-right sr-fig">Refund Amount</th>
                    </tr>
                  </thead>
                  <tbody>
                    @php $srTotal = 0; @endphp
                    @foreach($supplierRows as $i => $row)
                      @php $unused = round($row->amount - $row->paid, $currencyDecimals); $srTotal += $unused; @endphp
                      <tr data-invoice-row="{{ $row->id }}">
                        <td>{{ $i + 1 }}</td>
                        <td class="sr-nowrap">{{ $row->invoice_no }}</td>
                        <td class="sr-nowrap">{{ $row->invoice_type === 'Payment' ? 'Advance / Payment' : $row->invoice_type }}</td>
                        <td class="sr-nowrap">{{ sys_date($row->invoice_date) }}</td>
                        <td class="sr-narration">{{ $row->narration }}</td>
                        <td class="text-right amount-figure sr-fig">{{ number_format($row->amount, $currencyDecimals) }}</td>
                        <td class="text-right amount-figure sr-fig">{{ number_format($unused, $currencyDecimals) }}</td>
                        <td class="text-right sr-fig">
                          {{-- No collected-amount-input class: the customer-receipt handlers bound to
                               that class clamp to the row's .balance field, which this
                               table doesn't have, so they reset every value to 0. --}}
                          <input type="number" class="form-control sr-refund-input" min="0" step="any"
                                 name="refund[{{ $row->id }}]" data-max="{{ $unused }}"
                                 value="{{ old('refund.'.$row->id, 0) }}">
                        </td>
                      </tr>
                    @endforeach
                    <tr class="total-row">
                      <td colspan="6" class="text-right">Total unused</td>
                      <td class="text-right sr-fig">{{ number_format($srTotal, $currencyDecimals) }}</td>
                      <td></td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </form>
            @endif

          <!-- ══ Main Form ══════════════════════════════════════════════ -->
          @elseif(isset($invoices) || isset($customerGroupCustomers))
          <form class="form-sample" action="{{ route('payment-collection-new.store') }}" method="POST" enctype="multipart/form-data" id="invoiceConfirmation">
            @csrf
            {{-- Idempotency: one UUID minted per page load.
                 The controller's insertOrIgnore on this token
                 prevents duplicate receipts from double-clicks,
                 back-button resubmits, or multi-tab submissions. --}}
            <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

            <input type="hidden" name="rebet_id"       value="{{ $rebetVoucher->id ?? 0 }}">
            <input type="hidden" name="group_id"        id="main_group_id"      value="{{ $groupId ?? '' }}">
            <input type="hidden" name="customer_id"     id="main_customer_id"   value="{{ $customerID ?? '' }}">
            <input type="hidden" name="customer_type"   id="main_customer_type" value="{{ $customerType ?? '' }}">

            <!-- Date + Mode — stacked labels, equal columns, left-aligned -->
            <div class="row align-items-end mb-2">
              <div class="col">
                <label class="form-label required">Date</label>
                <input type="date" class="form-control" name="in_date" id="in_date" required value="{{ old('in_date', date('Y-m-d')) }}">
              </div>
              <div class="col">
                <label class="form-label required">Mode</label>
                <select class="form-control" id="payment_type" name="payment_type" required>
                  <option value="">Select Payment Type</option>
                  <option value="Cash"     {{ old('payment_type') == 'Cash'     ? 'selected' : '' }}>Cash</option>
                  <option value="Cheque"   {{ old('payment_type') == 'Cheque'   ? 'selected' : '' }}>Cheque</option>
                  <option value="Transfer" {{ old('payment_type') == 'Transfer' ? 'selected' : '' }}>Transfer</option>
                  <option value="Card"     {{ old('payment_type') == 'Card'     ? 'selected' : '' }}>Card</option>
                </select>
              </div>
              <!-- spacer to fill the rest of the row so Date/Mode don't stretch full-width -->
              <div class="col-md-8"></div>
            </div>

            <!-- ✅ CONFIRMED FIX (2026-08-01): full-width warning row, moved
                 out of the narrow Date column -- squeezed inside a single
                 col, this wrapped to 5 lines and threw off the Date/Mode
                 row height. Client-side warning for dates falling inside an
                 already-calculated commission period -- server-side reject
                 (cheque_collection_store / payment_collection_new_store)
                 remains the actual enforcement; this just tells the user
                 before they bother filling out the rest of the form.

                 ⚠️ IMPORTANT: do NOT put d-flex (or any Bootstrap display
                 utility) directly on #commission_lock_warning itself.
                 Bootstrap's .d-flex is `display: flex !important`, which
                 permanently overrides any plain inline display:none -- both
                 the one below AND every jQuery .toggle()/.hide() call at
                 runtime, since neither sets !important. This caused a real
                 bug (2026-08-01/02) where the banner was permanently stuck
                 visible regardless of what the date logic computed, even
                 though the logic itself was correct the whole time. Flex
                 layout lives on the INNER div instead -- its own display
                 never gets toggled, only the outer div's does. -->
            <div class="row mb-3">
              <div class="col-12">
                <div id="commission_lock_warning" class="alert alert-danger py-2 px-3 mb-0" style="display:none; font-size: 0.85rem;">
                  <div class="d-flex align-items-center gap-2">
                    <i class="mdi mdi-alert"></i>
                    <span id="commission_lock_warning_text">Sales commission has already been calculated up to this date. Collections can only be recorded after that date.</span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Bank Section — all dynamic fields on one row -->
            <div class="row align-items-end mb-3">

              <div class="col d-none" id="bank_section">
                {{-- (2026-11-28) our bank account a TRANSFER came into. Not asked for a cheque: where it is deposited is chosen when it is cleared --}}
                <label class="form-label required" id="bank_label">Bank</label>
                <select class="form-control" id="bank" name="bank">
                  <option value="">-- Select Bank --</option>
                  @foreach($banks as $bank)
                    <option value="{{ $bank->id }}" data-gl="{{ $bank->gl }}" {{ old('bank') == $bank->id ? 'selected' : '' }}>{{ $bank->bank_name }}</option>
                  @endforeach
                </select>
              </div>

              <div class="col d-none" id="bank_charge_section">
                <label class="form-label">Bank Charge 2%</label>
                <input type="text" class="form-control" id="bank_charge" name="bank_charge" value="0" readonly>
              </div>

              <div class="col d-none" id="payment_channel_section">
                <label class="form-label required">Payment Channel</label>
                <select class="form-control" id="payment_channel_id" name="payment_channel_id">
                  <option value="">-- Select Payment Channel --</option>
                  @foreach($paymentChannels as $channel)
                    <option value="{{ $channel->id }}" data-commission="{{ $channel->commission_percent }}" {{ old('payment_channel_id') == $channel->id ? 'selected' : '' }}>
                      {{ $channel->channel_name }}
                      @if($channel->commission_percent > 0) ({{ $channel->commission_percent }}%) @endif
                    </option>
                  @endforeach
                </select>
              </div>

              {{-- (2026-11-28) for a cheque this is the customer's bank (the same column the mobile app fills); for a card, the bank reference --}}
              @php
                $chqBanks = [];
                try {
                  $chqBanks = \Illuminate\Support\Facades\DB::table('cheque_collection_group_customer')->where('store_id', auth()->user()->store_id)
                    ->where('collection_type', 'Cheque')->whereNotNull('bank_reference')->where('bank_reference', '<>', '')
                    ->distinct()->orderBy('bank_reference')->limit(300)->pluck('bank_reference')->all();
                } catch (\Throwable $e) {}
              @endphp
              <div class="col d-none" id="bank_reference_section">
                <label class="form-label" id="bank_reference_label">Bank Reference</label>
                <input type="text" class="form-control" id="bank_reference" name="bank_reference" autocomplete="off">
                <datalist id="chq_bank_list">@foreach($chqBanks as $cb)<option value="{{ $cb }}">@endforeach</datalist>
              </div>

              <div class="col d-none" id="cheque_date_section">
                <label class="form-label required">Cheque Date</label>
                <input type="date" class="form-control" name="cheque_date">
              </div>

              <div class="col d-none" id="cheque_no_section">
                <label class="form-label required">Cheque No</label>
                <input type="text" class="form-control" name="cheque_no">
              </div>

              <div class="col d-none" id="transfer_id_section">
                <label class="form-label required">Transfer ID</label>
                <input type="text" class="form-control" name="transfer_id">
              </div>

            </div>

            <!-- Amounts — equal width, right-aligned values -->
            <div class="row row-cols-5 g-3 mb-3">
              <div class="col">
                <label class="form-label">Collection Amount</label>
                <input type="text" class="form-control" name="amount" id="amount" required style="text-align:right;" value="{{ old('amount') }}">
              </div>
              <div class="col">
                <label class="form-label">Allocated Amount</label>
                <input type="text" class="form-control" name="allocated_amount" id="allocated_amount" required readonly style="text-align:right;">
              </div>
              <div class="col">
                <label class="form-label">Rebate Amount</label>
                <input type="text" class="form-control" name="rebet_amount" id="rebet_amount" value="{{ optional($rebetVoucher)->total_amount - optional($rebetVoucher)->paid_amount ?? 0 }}" readonly style="text-align:right;">
              </div>
              <div class="col">
                <label class="form-label">Balance Amount</label>
                <input type="text" class="form-control" name="balance_amount" id="balance_amount" readonly style="text-align:right;">
              </div>
              <div class="col">
                <label class="form-label">Round Off</label>
                <input type="text" class="form-control" name="round_off" id="round_off" style="text-align:right;" value="{{ old('round_off') }}">
              </div>
            </div>

            <!-- (2026-12-12) switches; only for a receipt from one customer (a group cannot keep an advance / excess) -->
            <style>
              .rc-sw { display:inline-flex; align-items:center; gap:10px; padding:7px 14px 7px 10px; border:1px solid #e5e7eb; border-radius:999px; cursor:pointer; margin:0; font-weight:600; font-size:.84rem; color:#1e1b4b; background:#fff; user-select:none; }
              .rc-sw input { position:absolute; opacity:0; width:0; height:0; }
              .rc-sw .tr { position:relative; width:36px; height:20px; border-radius:999px; background:#d1d5db; transition:background .15s; flex-shrink:0; }
              .rc-sw .tr::after { content:''; position:absolute; top:2px; left:2px; width:16px; height:16px; border-radius:50%; background:#fff; box-shadow:0 1px 2px rgba(0,0,0,.25); transition:transform .15s; }
              .rc-sw input:checked + .tr { background:#4f46e5; }
              .rc-sw input:checked + .tr::after { transform:translateX(16px); }
              .rc-sw input:focus-visible + .tr { outline:2px solid #a5a0ff; outline-offset:2px; }
              .rc-sw.off { opacity:.45; cursor:not-allowed; }
              .rc-sw small { font-weight:500; color:#6b7280; }
            </style>
            <div class="d-flex align-items-center flex-wrap mb-3" style="gap:10px;">
              <label class="rc-sw" id="advanceSw" title="The whole receipt is kept as the customer's advance">
                <input type="checkbox" value="1" id="advance_amount" name="advance_amount" {{ old('advance_amount') ? 'checked' : '' }}><span class="tr"></span>
                Advance <small>whole amount</small>
              </label>
              <label class="rc-sw" id="excessSw" title="What is left after every invoice is paid in full is kept as the customer's advance">
                <input type="checkbox" value="1" id="excess_amount" name="excess_amount" {{ old('excess_amount') ? 'checked' : '' }}><span class="tr"></span>
                Keep excess <small>as advance</small>
              </label>
              <span id="groupNoExcess" style="display:none;font-size:.8rem;color:#6b7280">For a group, the excess is kept by the customers you choose below.</span>
            </div>
            {{-- (2026-12-12) group receipt: who keeps the excess (customers of the group whose invoices are all paid) --}}
            @if(($customerType ?? '') == 'Group' && isset($customerGroupCustomers))
              <div id="groupExcessBox" style="display:none;border:1px solid #e5e7eb;border-radius:12px;padding:10px 12px;margin:-4px 0 12px;background:#fafaff">
                <div style="font-size:.8rem;font-weight:700;color:#1e1b4b;margin-bottom:6px">Keep the excess as advance of <span id="gxLeft" style="font-weight:600;color:#6b7280"></span></div>
                <div id="gxRows"></div>
                <button type="button" class="btn btn-sm btn-light" id="gxAdd" style="margin-top:4px">+ Another customer</button>
                <div id="gxHint" style="font-size:.78rem;color:#b45309;margin-top:6px;display:none"></div>
                <template id="gxTpl">
                  <div class="gx-row d-flex align-items-center" style="gap:8px;margin-bottom:6px">
                    {{-- (2026-12-12) each customer's FULL open balance (every open invoice, also the ones not listed on this
                         page when the list is filtered by invoice numbers): the same rows the server checks at Save --}}
                    @php
                      $gxIds = collect($customerGroupCustomers)->filter(fn ($g) => $g->customer)->map(fn ($g) => $g->customer->id)->unique()->values()->all();
                      $gxOpen = $gxIds ? \App\Models\InvoiceOutstanding::whereIn('customer_id', $gxIds)->where('store_id', auth()->user()->store_id)
                          ->where('status', 1)->whereRaw('(amount - paid) > 0')->groupBy('customer_id')
                          ->selectRaw('customer_id, SUM(amount - paid) AS open_bal')->pluck('open_bal', 'customer_id') : collect();
                    @endphp
                    <select class="form-control form-control-sm gx-cust" style="max-width:340px">
                      <option value="">Customer…</option>
                      @foreach($customerGroupCustomers as $gcx)
                        @if($gcx->customer)<option value="{{ $gcx->customer->id }}" data-name="{{ $gcx->customer->name }}" data-open="{{ round((float) ($gxOpen[$gcx->customer->id] ?? 0), 3) }}">{{ $gcx->customer->name }}</option>@endif
                      @endforeach
                    </select>
                    <input type="number" class="form-control form-control-sm gx-amt" min="0" step="any" placeholder="Amount" style="max-width:140px;text-align:right">
                    <button type="button" class="btn btn-sm btn-light gx-del" title="Remove">&times;</button>
                  </div>
                </template>
              </div>
            @endif
            {{-- (2026-12-06) excess only after every invoice is paid in full --}}
            <div id="excessHint" style="display:none;margin:-6px 0 12px;font-size:.8rem;color:#b45309;">Excess is kept only when the customer pays more than the total outstanding: collect every invoice in full first.</div>

            <!-- Narration -->
            <div class="mb-3">
              <label class="form-label required">Narration</label>
              <input type="text" class="form-control" name="narration" value="{{ old('narration') }}">
            </div>

            <!-- Submit -->
            <div class="row mt-3 mb-3">
              <div class="col-md-12 d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-secondary" data-bs-toggle="modal" data-bs-target="#uploadModal">
                  <i class="mdi mdi-upload"></i> Upload
                </button>
                <button type="submit" class="btn btn-primary" id="submitBtn" disabled>
                  Submit <i class="fas fa-save"></i>
                </button>
              </div>
            </div>

            <!-- Invoice Table -->
            @php
              $slno = 1;
              $totalAmount = 0;
              $totalBal = 0;
              // ✅ CONFIRMED FIX (2026-08-01): renders an amount as an
              // unsigned figure with a Dr/Cr badge instead of a raw +/-
              // sign. Matches how every real accounting-backed ERP presents
              // signed ledger values to end users (see discussion 2026-08-01)
              // -- the underlying value stays signed exactly as before,
              // this only changes the display.
              $drCr = function ($value) use ($currencyDecimals) { 
                  $formatted = number_format(abs($value), $currencyDecimals);
                  $isCredit = $value < 0;
                  $badgeClass = $isCredit ? 'badge-cr' : 'badge-dr';
                  $badgeText = $isCredit ? 'CR' : 'DR';
                  return '<span class="amount-figure">' . $formatted . '</span><span class="' . $badgeClass . '">' . $badgeText . '</span>';
              };
            @endphp

            {{-- Payment Advice import (2026-10-12): Nesto & other groups --}}
            @if(($customerType ?? '') == 'Group' && !empty($groupId))
              @include('group-cheque-collection.partials.payment-advice-import')
            @endif

            <div class="table-responsive invoice-table-card">
              @if(($customerType ?? '') == 'Group')
                <table class="table table-bordered">
                  <thead>
                    <tr>
                      <th class="col-fig">#</th>
                      <th class="col-text">Customer Name</th>
                      <th class="col-fig">Invoice Number</th>
                      <th class="col-fig">Invoice Date</th>
                      <th class="col-text col-narration">Narration</th>
                      <th class="text-right col-fig">Invoice Amount</th>
                      <th class="text-right col-fig">Balance</th>
                      <th class="text-right col-fig col-collected">Collected Amount</th>
                    </tr>
                  </thead>
                  <tbody>
                    @php $fxMap = \App\Services\SalesDocCurrency::fxForOutstanding(collect($customerGroupCustomers)->filter(fn ($gc) => $gc->customer)->flatMap(fn ($gc) => $gc->customer->invoices)); @endphp
                    @foreach($customerGroupCustomers as $groupCustomer)
                      @if($groupCustomer->customer)
                        @foreach($groupCustomer->customer->invoices as $invoice)
                          @php
                            $totalAmount += $invoice->amount;
                            $rowBal = $invoice->amount - $invoice->paid;
                            $totalBal += $rowBal;
                          @endphp
                          <tr data-invoice-row="{{ $invoice->id }}" data-customer="{{ $groupCustomer->customer->id }}">
                            <td class="col-fig">{{ $slno++ }}</td>
                            <td class="col-text">{{ $groupCustomer->customer->name }}</td>
                            <td class="col-fig">{{ $invoice->invoice_no }}</td>
                            <td class="col-fig">{{ sys_date($invoice->invoice_date) }}</td>
                            <td class="col-text col-narration">{{ $invoice->narration }}</td>
                            <td class="text-right col-fig">{!! $drCr($invoice->amount) !!}</td>
                            <td class="text-right col-fig">
                              {!! $drCr($invoice->amount - $invoice->paid) !!}
                              <input type="hidden" class="balance" name="balance[{{ $invoice->id }}]" value="{{ $invoice->amount - $invoice->paid }}">
                            </td>
                            <td class="text-right col-fig col-collected">
                              <input class="invoice-type" type="hidden" name="invoice_type[{{ $invoice->id }}]" value="{{ $invoice->invoice_type }}">
                              @php $isCreditRow = $invoice->amount < 0; @endphp
                              <div class="collected-amount-wrap">
                                <span class="{{ $isCreditRow ? 'badge-cr' : 'badge-dr' }} collected-direction-badge">{{ $isCreditRow ? 'CR' : 'DR' }}</span>
                                <input type="number" class="form-control collected-amount-input" min="0" step="any" value="{{ number_format(abs(old('collected_amount.'.$invoice->id, 0)), $currencyDecimals, '.', '') }}" data-direction="{{ $isCreditRow ? '-1' : '1' }}">
                                <input type="hidden" class="collected-amount" name="collected_amount[{{ $invoice->id }}]" value="{{ old('collected_amount.'.$invoice->id, 0) }}">
                              </div>
                              {{-- (2026-11-18) foreign-currency invoice: close the exchange difference on this receipt --}}
                              @if(isset($fxMap[$invoice->id]))
                                @php $fxi = $fxMap[$invoice->id]; @endphp
                                <div class="fx-box" data-fx-cap="{{ round(abs((float) $invoice->amount) * \App\Services\SalesDocCurrency::FX_CAP, $currencyDecimals) }}">
                                  <span class="fx-doc">{{ $fxi->code }} {{ number_format($fxi->fc, 2) }} @ {{ rtrim(rtrim(number_format($fxi->rate, 6, '.', ''), '0'), '.') }}</span>
                                  <label class="fx-tick"><input type="checkbox" class="fx-settle" name="fx_settle[{{ $invoice->id }}]" value="1" {{ old('fx_settle.'.$invoice->id) ? 'checked' : '' }}> Paid in full — close exchange difference</label>
                                  <span class="fx-diff"></span>
                                </div>
                              @endif
                            </td>
                          </tr>
                        @endforeach
                      @endif
                    @endforeach
                    <tr class="total-row">
                      <td colspan="5" class="text-right">Total</td>
                      <td class="text-right">{{ number_format($totalAmount, $currencyDecimals) }}</td>
                      <td class="text-right">{{ number_format($totalBal, $currencyDecimals) }}</td>
                      <td></td>
                    </tr>
                  </tbody>
                </table>
              @else
                <table class="table table-bordered">
                  <thead>
                    <tr>
                      <th class="col-fig">#</th>
                      <th class="col-fig">Invoice Number</th>
                      <th class="col-fig">Invoice Date</th>
                      <th class="col-text col-narration">Narration</th>
                      <th class="text-right col-fig">Invoice Amount</th>
                      <th class="text-right col-fig">Balance</th>
                      <th class="text-right col-fig col-collected">Collected Amount</th>
                    </tr>
                  </thead>
                  <tbody>
                    @php $fxMap = \App\Services\SalesDocCurrency::fxForOutstanding($invoices); @endphp
                    @foreach($invoices as $invoice)
                      @php
                        $totalAmount += $invoice->amount;
                        $rowBal = $invoice->amount - $invoice->paid;
                        $totalBal += $rowBal;
                      @endphp
                      <tr data-invoice-row="{{ $invoice->id }}">
                        <td class="col-fig">{{ $slno++ }}</td>
                        <td class="col-fig">{{ $invoice->invoice_no }}</td>
                        <td class="col-fig">{{ sys_date($invoice->invoice_date) }}</td>
                        <td class="col-text col-narration">{{ $invoice->narration }}</td>
                        <td class="text-right col-fig">{!! $drCr($invoice->amount) !!}</td>
                        <td class="text-right col-fig">
                          {!! $drCr($invoice->amount - $invoice->paid) !!}
                          <input type="hidden" class="balance" name="balance[{{ $invoice->id }}]" value="{{ $invoice->amount - $invoice->paid }}">
                        </td>
                        <td class="text-right col-fig col-collected">
                          <input class="invoice-type" type="hidden" name="invoice_type[{{ $invoice->id }}]" value="{{ $invoice->invoice_type }}">
                          @php $isCreditRow = $invoice->amount < 0; @endphp
                          <div class="collected-amount-wrap">
                            <span class="{{ $isCreditRow ? 'badge-cr' : 'badge-dr' }} collected-direction-badge">{{ $isCreditRow ? 'CR' : 'DR' }}</span>
                            <input type="number" class="form-control collected-amount-input" min="0" step="any" value="{{ number_format(abs(old('collected_amount.'.$invoice->id, 0)), $currencyDecimals, '.', '') }}" data-direction="{{ $isCreditRow ? '-1' : '1' }}">
                            <input type="hidden" class="collected-amount" name="collected_amount[{{ $invoice->id }}]" value="{{ old('collected_amount.'.$invoice->id, 0) }}">
                          </div>
                          {{-- (2026-11-18) foreign-currency invoice: close the exchange difference on this receipt --}}
                          @if(isset($fxMap[$invoice->id]))
                            @php $fxi = $fxMap[$invoice->id]; @endphp
                            <div class="fx-box" data-fx-cap="{{ round(abs((float) $invoice->amount) * \App\Services\SalesDocCurrency::FX_CAP, $currencyDecimals) }}">
                              <span class="fx-doc">{{ $fxi->code }} {{ number_format($fxi->fc, 2) }} @ {{ rtrim(rtrim(number_format($fxi->rate, 6, '.', ''), '0'), '.') }}</span>
                              <label class="fx-tick"><input type="checkbox" class="fx-settle" name="fx_settle[{{ $invoice->id }}]" value="1" {{ old('fx_settle.'.$invoice->id) ? 'checked' : '' }}> Paid in full — close exchange difference</label>
                              <span class="fx-diff"></span>
                            </div>
                          @endif
                        </td>
                      </tr>
                    @endforeach
                    <tr class="total-row">
                      <td colspan="4" class="text-right">Total</td>
                      <td class="text-right">{{ number_format($totalAmount, $currencyDecimals) }}</td>
                      <td class="text-right">{{ number_format($totalBal, $currencyDecimals) }}</td>
                      <td></td>
                    </tr>
                  </tbody>
                </table>
              @endif
            </div>

          </form>
          @endif

        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
    const currencyDecimals = {{ $currencyDecimals ?? 2 }};

// Helper function to format currency
function formatCurrency(value) {
    if (isNaN(value) || value === null) return '0.' + '0'.repeat(currencyDecimals);
    return value.toFixed(currencyDecimals);
}
// ── Supplier Refund form (2026-10-07) — independent of the customer form ──
$(function () {
  if (!document.getElementById('supplierRefundForm')) return;
  const scale = Math.pow(10, currencyDecimals);
  const toScaled = v => Math.round((parseFloat(v) || 0) * scale);

  function srToggleMode() {
    const mode = $('#sr_payment_type').val();
    const isTransfer = mode === 'Transfer';
    const isCheque = mode === 'Cheque';
    $('#sr_bank_section, #sr_reference_section').toggleClass('d-none', !(isTransfer || isCheque));
    $('#sr_transfer_section').toggleClass('d-none', !isTransfer);
    $('#sr_cheque_date_section, #sr_cheque_no_section').toggleClass('d-none', !isCheque);
    $('#sr_bank').prop('required', isTransfer || isCheque);
    $('#sr_transfer_id').prop('required', isTransfer);
    $('#sr_cheque_date, #sr_cheque_no').prop('required', isCheque);
    srRecalc();
  }

  function srRecalc() {
    let allocated = 0;
    $('.sr-refund-input').each(function () {
      const max = parseFloat($(this).data('max')) || 0;
      let v = parseFloat($(this).val());
      if (isNaN(v) || v < 0) v = 0;
      if (v > max) { v = max; $(this).val(max.toFixed(currencyDecimals)); }
      allocated += toScaled(v);
      $(this).closest('tr').toggleClass('row-active', v > 0);
    });
    const amount = toScaled($('#sr_amount').val());
    $('#sr_allocated').val((allocated / scale).toFixed(currencyDecimals));
    $('#sr_balance').val(((amount - allocated) / scale).toFixed(currencyDecimals));

    const mode = $('#sr_payment_type').val();
    const modeOk = mode === 'Cash'
      || (mode === 'Transfer' && $('#sr_bank').val() && $('#sr_transfer_id').val())
      || (mode === 'Cheque' && $('#sr_bank').val() && $('#sr_cheque_no').val() && $('#sr_cheque_date').val());
    $('#sr_submitBtn').prop('disabled', !(amount > 0 && allocated === amount && modeOk));
  }

  $('#sr_payment_type').on('change', srToggleMode);
  $('#sr_bank, #sr_transfer_id, #sr_cheque_no, #sr_cheque_date').on('change keyup', srRecalc);
  $('#sr_amount').on('keyup change', srRecalc);
  $(document).on('keyup change blur', '.sr-refund-input', srRecalc);
  $(document).on('click', '.sr-refund-input', function () {
    if ((parseFloat($(this).val()) || 0) === 0) {
      $(this).val((parseFloat($(this).data('max')) || 0).toFixed(currencyDecimals));
      srRecalc();
    }
  });
  $(document).on('wheel', '.sr-refund-input', function () { $(this).blur(); });
  $(document).on('keydown', '.sr-refund-input', function (e) {
    if (e.key === 'ArrowUp' || e.key === 'ArrowDown') e.preventDefault();
  });
  $('#supplierRefundForm').on('keydown', function (e) { if (e.key === 'Enter' && e.target.tagName !== 'TEXTAREA') e.preventDefault(); });

  $('#supplierRefundForm').on('submit', function (e) {
    const btn = $('#sr_submitBtn');
    if (btn.data('clicked')) { e.preventDefault(); return false; }
    if (!confirm('Record a SUPPLIER REFUND of ' + $('#sr_amount').val() + ' received by ' + $('#sr_payment_type').val() + '?')) {
      e.preventDefault(); return false;
    }
    btn.data('clicked', true).prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Processing...');
    return true;
  });

  srToggleMode();
});

$(document).ready(function () {

  // ✅ CONFIRMED FIX (2026-08-01): locked commission periods for this
  // store, passed from the controller (CustomerGroupController::
  // getLockedCommissionPeriods) so the date can be checked entirely
  // client-side with no extra request. Server-side reject remains the
  // actual enforcement -- this is UX only, to warn before the user
  // bothers filling out the rest of the form.
  const lockedCommissionPeriods = @json($lockedCommissionPeriods ?? []);

  function isDateLockedByCommission(dateStr) {
    if (!dateStr) return false;
    return lockedCommissionPeriods.some(function (period) {
      return dateStr >= period.start && dateStr <= period.end;
    });
  }

  // Formats a 'YYYY-MM-DD' string as 'DD-Mon-YYYY' for display (e.g.
  // '2026-07-25' -> '25-Jul-2026'), matching the app's sys_date() format.
  const MONTH_ABBR = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  function formatDisplayDate(dateStr) {
    const parts = dateStr.split('-');
    const day = parts[2];
    const month = MONTH_ABBR[parseInt(parts[1], 10) - 1];
    const year = parts[0];
    return day + '-' + month + '-' + year;
  }

  // Adds one calendar day to a 'YYYY-MM-DD' string and returns it in the
  // same format.
  function addOneDay(dateStr) {
    const d = new Date(dateStr + 'T00:00:00');
    d.setDate(d.getDate() + 1);
    const yyyy = d.getFullYear();
    const mm = String(d.getMonth() + 1).padStart(2, '0');
    const dd = String(d.getDate()).padStart(2, '0');
    return yyyy + '-' + mm + '-' + dd;
  }

  function checkCommissionLock() {
    const dateStr = $('#in_date').val();
    const matchedPeriod = lockedCommissionPeriods.find(function (period) {
      return dateStr >= period.start && dateStr <= period.end;
    });
    const locked = !!matchedPeriod;

    if (locked) {
      const calcDate = formatDisplayDate(matchedPeriod.end);
      const nextAllowedDate = formatDisplayDate(addOneDay(matchedPeriod.end));
      $('#commission_lock_warning_text').text(
        'Sales commission has already been calculated up to ' + calcDate +
        '. Collections can only be recorded on or after ' + nextAllowedDate + '.'
      );
    }

    $('#commission_lock_warning').toggle(locked);
    checkSubmitButtonStatus();
    return locked;
  }

  $('#in_date').on('change', checkCommissionLock);
  checkCommissionLock();

  // ✅ CONFIRMED FIX (2026-08-01): auto-submit guard. initializeFormValues()
  // below programmatically restores the filter selection on page load and
  // re-triggers a plain 'change' event to redraw the UI -- without this flag,
  // that restore would itself immediately resubmit the form again, causing
  // a redundant reload loop on every page visit. Set back to false right
  // after restoration completes, so any change from that point on is a
  // genuine user action.
  let suppressAutoSubmit = true;

  function autoSubmitFilterIfReady() {
    if (suppressAutoSubmit) return;
    var type = $('#filter_customer_type').val();
    var ready = (type === 'Individual' && $('#filter_customer_id').val())
             || (type === 'Group' && $('#filter_group_id').val())
             || (type === 'SupplierRefund' && $('#filter_supplier_id').val());
    if (ready) {
      $('#invoiceFilterForm').trigger('submit');
    }
  }

  // ── Restore filter state after page reload ──────────────────────
  function initializeFormValues() {
    const customerType = '{{ $customerType ?? "" }}';
    const customerId   = '{{ $customerID ?? "" }}';
    const groupId      = '{{ $groupId ?? "" }}';

    if (customerType) {
      $('#main_customer_type').val(customerType);
      $('#main_customer_id').val(customerId);
      $('#main_group_id').val(groupId);
      $('#filter_customer_type').val(customerType);

      if (customerType === 'SupplierRefund') {
        $('#filter_supplier_id').val('{{ $supplierId ?? "" }}').trigger('change');
      } else if (customerType === 'Individual') {
        $('#filter_customer_id').val(customerId).trigger('change');
      } else {
        $('#filter_group_id').val(groupId).trigger('change');
      }
    }

    let savedPaymentType = '{{ request("payment_type_filter") }}';
    if (savedPaymentType) {
      $('#payment_type').val(savedPaymentType).trigger('change');
    }
  }

  initializeFormValues();
  suppressAutoSubmit = false; // any change from here on is user-driven

  // Prevent Enter key submitting main form
  document.querySelector('.form-sample')?.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') e.preventDefault();
  });

  // Select2
  $('.select2').select2({ width: '100%' });

  // ── Customer type toggle ────────────────────────────────────────
  function toggleSections() {
    var type = $('#filter_customer_type').val();
    $('.supplier-section').toggle(type === 'SupplierRefund');
    if (type === 'SupplierRefund') {
      $('.customer-section').hide();
      $('.group-section').hide();
      $('#filter_supplier_id').trigger('change.select2');
    } else if (type === 'Individual') {
      $('.customer-section').show();
      $('.group-section').hide();
      $('#filter_customer_id').trigger('change.select2');
    } else {
      $('.customer-section').hide();
      $('.group-section').show();
      $('#filter_group_id').trigger('change.select2');
    }
  }

  $('#filter_customer_type').on('change', toggleSections);
  toggleSections();

  $('#filter_customer_id').on('change', function () { $('#main_customer_id').val($(this).val()); autoSubmitFilterIfReady(); });
  $('#filter_group_id').on('change',    function () { $('#main_group_id').val($(this).val()); autoSubmitFilterIfReady(); });
  $('#filter_supplier_id').on('change', function () { autoSubmitFilterIfReady(); });
  $('#filter_customer_type').on('change', function () { $('#main_customer_type').val($(this).val()); updateCheckboxState(); checkSubmitButtonStatus(); });

  // ── Payment fields toggle ───────────────────────────────────────
  function togglePaymentFields() {
    const val = $('#payment_type').val();

    $('#bank_section, #bank_charge_section, #payment_channel_section, #bank_reference_section, #cheque_date_section, #cheque_no_section, #transfer_id_section').addClass('d-none');
    $('#bank_label').text(val === 'Transfer' ? 'Received in (our bank)' : 'Bank');
    // cheque: the customer's bank, with the names used before as suggestions
    $('#bank_reference_label').text(val === 'Cheque' ? "Customer's bank" : 'Bank Reference');
    $('#bank_reference').attr('list', val === 'Cheque' ? 'chq_bank_list' : null).attr('placeholder', val === 'Cheque' ? 'e.g. RAK Bank' : '');
    $('#payment_channel_id, #bank').prop('required', false);
    $('[name="cheque_date"], [name="cheque_no"], [name="transfer_id"]').prop('required', false);

    if (val === 'Cheque') {
      $('#bank_reference_section, #cheque_date_section, #cheque_no_section').removeClass('d-none');
      $('[name="cheque_date"], [name="cheque_no"]').prop('required', true);
      $('#bank').val('');   // not asked for a cheque (the server registers it against the default bank)
    } else if (val === 'Transfer') {
      $('#bank_section, #transfer_id_section').removeClass('d-none');
      $('[name="transfer_id"]').prop('required', true);
      $('#bank').prop('required', true);
    } else if (val === 'Card') {
      $('#bank_charge_section, #payment_channel_section, #bank_reference_section').removeClass('d-none');
      $('#payment_channel_id').prop('required', true);
      const amt  = parseFloat($('#amount').val()) || 0;
      const comm = $('#payment_channel_id').find('option:selected').data('commission') || 2;
      $('#bank_charge').val(((amt * comm) / 100).toFixed(currencyDecimals));
    }

    checkSubmitButtonStatus();
  }

  $('#payment_channel_id').on('change', function () {
    if ($('#payment_type').val() === 'Card') {
      const amt  = parseFloat($('#amount').val()) || 0;
      const comm = $(this).find('option:selected').data('commission') || 2;
      $('#bank_charge').val(((amt * comm) / 100).toFixed(currencyDecimals));
    }
  });

  $('#amount').on('keyup change', function () {
    if ($('#payment_type').val() === 'Card') {
      const amt  = parseFloat($(this).val()) || 0;
      const comm = $('#payment_channel_id').find('option:selected').data('commission') || 2;
      $('#bank_charge').val(((amt * comm) / 100).toFixed(currencyDecimals));
    }
    calculateAmounts();
  });

  $('#payment_type').on('change', togglePaymentFields);
  togglePaymentFields();

  // ── Checkbox state ──────────────────────────────────────────────
  function updateCheckboxState() {
    var type         = $('#main_customer_type').val();
    var invoiceCount = {{ $totalInvoices ?? 0 }};

    if (type === 'Individual') {
      // ✅ CONFIRMED FIX (2026-08-01): Advance is no longer disabled just
      // because this customer already has invoices -- the server never
      // enforced that rule (payment_collection_new_store only blocks
      // Group-type advances), and the disable-on-invoiceCount>0 behavior
      // raced with auto-submit-on-customer-select: the reload could
      // disable/uncheck Advance before the user got a chance to use it.
      // Excess Amount keeps its existing invoiceCount requirement, since
      // "excess" only makes sense as an overpayment beyond what's owed.
      $('#advance_amount').prop('disabled', false);
      if (invoiceCount > 0) {
        $('#excess_amount').prop('disabled', false);
      } else {
        $('#excess_amount').prop('disabled', true).prop('checked', false);
      }
    } else if (type === 'Group' && $('#groupExcessBox').length) {
      // (2026-12-12) a group has no advance of its own; its excess goes to customers chosen below
      $('#advance_amount').prop('disabled', true).prop('checked', false);
      $('#excess_amount').prop('disabled', false);
    } else {
      $('#advance_amount').prop('disabled', true).prop('checked', false);
      $('#excess_amount').prop('disabled', true).prop('checked', false);
    }
    $('#groupExcessBox').toggle(type === 'Group' && $('#excess_amount').is(':checked'));
    $('#advanceSw').toggleClass('off', $('#advance_amount').prop('disabled'));
    $('#excessSw').toggleClass('off', $('#excess_amount').prop('disabled'));
    $('#groupNoExcess').toggle(type === 'Group');
  }

  updateCheckboxState();
  $('#main_customer_type').on('change', updateCheckboxState);

  // ── Amount calculations ─────────────────────────────────────────
  function calculateAmounts() {
    // The customer form is not on the page (first load, or Supplier Refund).
    if (!document.getElementById('rebet_amount')) return;
    const collected = document.querySelectorAll('.collected-amount');
    const rbtAmount = parseFloat(document.getElementById('rebet_amount').value) || 0;
    let totalCollected = 0;

    collected.forEach(function (input) {
      // ✅ CONFIRMED FIX (2026-08-01): sum the hidden SIGNED field, not the
      // visible magnitude input -- the visible one is always >= 0.
      const value = parseFloat(input.value) || 0;
      totalCollected += value;

      // Highlight any invoice row currently being collected against.
      const row = input.closest('tr[data-invoice-row]');
      if (row) row.classList.toggle('row-active', value !== 0);
    });

    const totalAmount = parseFloat(document.getElementById('amount').value) || 0;
    const roundOff    = parseFloat(document.getElementById('round_off').value) || 0;
    const balance     = totalAmount - (totalCollected - rbtAmount) - roundOff;

    document.getElementById('allocated_amount').value = totalCollected.toFixed(currencyDecimals);
    document.getElementById('balance_amount').value   = balance.toFixed(currencyDecimals);

    checkSubmitButtonStatus();
  }

  // (2026-12-12) Keep excess for a group: rows of customer + amount, named excess_split[customer]
  // (2026-12-12) what each customer of the group still owes after this receipt; a customer who owes cannot keep
  // excess, so they are greyed out in the list. Run on every change, even before the amount / bank are filled in.
  function gxOwes() {
    const tol = Math.pow(10, -currencyDecimals) / 2;
    // what each customer still owes after this receipt: a customer who owes cannot keep excess, so they are shown
    // greyed out in the list ("still owes ...") instead of being refused only at Save
    // owed after this receipt = the customer's full open balance (all open invoices, from the server, also those not
    // listed on the page) less what this receipt collects on them
    const paidHere = {};
    $('tr[data-customer]').each(function () {
      const c = $(this).data('customer'), bal = parseFloat($(this).find('.balance').val()) || 0,
            col = parseFloat($(this).find('.collected-amount').val()) || 0;
      if (bal > 0) paidHere[c] = (paidHere[c] || 0) + Math.min(Math.max(col, 0), bal);
    });
    const owes = {};
    $('#gxRows .gx-cust option[value!=""]').first().closest('select').find('option[value!=""]').each(function () {
      owes[this.value] = Math.max(0, (parseFloat($(this).data('open')) || 0) - (paidHere[this.value] || 0));
    });
    $('#gxRows .gx-cust option[value!=""]').each(function () {
      const o = owes[this.value] || 0, name = $(this).data('name');
      $(this).prop('disabled', o > tol).text(o > tol ? name + ' — still owes ' + o.toFixed(currencyDecimals) : name);
    });
    // a customer already chosen who now owes is taken off (their amount stays, to give to someone else)
    $('#gxRows .gx-cust').each(function () { if ($(this).find('option:selected').prop('disabled')) $(this).val(''); });
    return owes;
  }

  function groupExcessState(balanceAmount) {
    const tol = Math.pow(10, -currencyDecimals) / 2;
    let sum = 0, hint = '', seen = {};
    const owes = gxOwes();
    $('#gxRows .gx-row').each(function () {
      const c = $(this).find('.gx-cust').val(), a = parseFloat($(this).find('.gx-amt').val()) || 0;
      $(this).find('.gx-amt').attr('name', c ? 'excess_split[' + c + ']' : null);
      if (!c || a <= 0) return;
      if (seen[c]) hint = 'A customer is chosen twice.';
      seen[c] = 1; sum += a;
      // every open invoice of that customer must be paid in full on this receipt (also the ones not listed here)
      if ((owes[c] || 0) > tol) hint = $(this).find('.gx-cust option:selected').data('name') + ' still owes ' + owes[c].toFixed(currencyDecimals) + ': collect all their invoices in full, or choose another customer.';
    });
    if (balanceAmount <= tol) return { ok: Math.abs(balanceAmount) <= tol && sum <= tol, hint: sum > tol ? 'Nothing is left after the invoices to keep as excess.' : '' };
    if (!hint && Math.abs(sum - balanceAmount) > tol) hint = 'Split ' + balanceAmount.toFixed(currencyDecimals) + ' among the customers (now ' + sum.toFixed(currencyDecimals) + ').';
    return { ok: !hint, hint };
  }
  function gxAddRow() {
    const t = document.getElementById('gxTpl'); if (!t) return;
    $('#gxRows').append(t.content.cloneNode(true));
  }
  if ($('#gxTpl').length) {
    gxAddRow();
    $('#gxAdd').on('click', function () { gxAddRow(); checkSubmitButtonStatus(); });
    $('#gxRows').on('click', '.gx-del', function () { $(this).closest('.gx-row').remove(); checkSubmitButtonStatus(); });
    $('#gxRows').on('input change', '.gx-cust, .gx-amt', function () { checkSubmitButtonStatus(); });
    $('#gxRows').on('focus mousedown', '.gx-cust', function () { gxOwes(); });
    $('#excess_amount').on('change', function () { $('#groupExcessBox').toggle(this.checked && $('#main_customer_type').val() === 'Group'); });
  }

  function checkSubmitButtonStatus() {
    if ($('#gxTpl').length) gxOwes();
    const balanceAmount  = parseFloat($('#balance_amount').val()) || 0;
    const isExcess       = $('#excess_amount').is(':checked');
    const isAdvance      = $('#advance_amount').is(':checked');
    const customerType   = $('#main_customer_type').val();
    const paymentType    = $('#payment_type').val();
    const totalAmount    = parseFloat($('#amount').val()) || 0;
    const paymentChannel = $('#payment_channel_id').val();
    const bank           = $('#bank').val();

    // ✅ CONFIRMED FIX (2026-08-01): blocked outright if the chosen date
    // falls inside an already-calculated commission period -- checked
    // first, before any other gating condition.
    if (isDateLockedByCommission($('#in_date').val())) { $('#submitBtn').prop('disabled', true); return; }

    if (!paymentType || totalAmount <= 0) { $('#submitBtn').prop('disabled', true); return; }
    if (paymentType === 'Transfer' && !bank) { $('#submitBtn').prop('disabled', true); return; }
    if (paymentType === 'Card' && !paymentChannel) { $('#submitBtn').prop('disabled', true); return; }

    if (customerType === 'Group') {
      // (2026-12-12) a group receipt must use the whole amount: on invoices, or kept as advance of customers of the
      // group chosen under Keep excess. It used to be savable with any balance left (GR0893). The server checks the same.
      const tol = Math.pow(10, -currencyDecimals) / 2;
      let ok = Math.abs(balanceAmount) <= tol;
      $('#groupExcessBox').toggle(isExcess);
      if (isExcess) {
        const gx = groupExcessState(balanceAmount);
        $('#gxLeft').text('(' + balanceAmount.toFixed(currencyDecimals) + ' left after the invoices)');
        $('#gxHint').text(gx.hint).toggle(!!gx.hint);
        ok = gx.ok;
      }
      $('#submitBtn').prop('disabled', !ok);
    } else if (customerType === 'Individual') {
      // (2026-12-06) Excess only when every open invoice is collected in full (the server checks it too)
      let invoiceLeftOpen = false;
      if (isExcess) {
        $('.collected-amount').each(function () {
          const bal = parseFloat($(this).closest('tr').find('.balance').val()) || 0;
          if (bal > 0 && (parseFloat($(this).val()) || 0) < bal - 0.0005) invoiceLeftOpen = true;
        });
      }
      $('#excessHint').toggle(isExcess && invoiceLeftOpen);
      if (isExcess && invoiceLeftOpen) { $('#submitBtn').prop('disabled', true); return; }
      if (balanceAmount === 0 || isExcess || isAdvance) {
        $('#submitBtn').prop('disabled', false);
      } else {
        $('#submitBtn').prop('disabled', true);
      }
    }
  }

  // ✅ CONFIRMED FIX (2026-08-01): Collected Amount is a magnitude-only input
  // (min=0) with a fixed Dr/Cr direction badge per row (see design note,
  // 2026-08-01) -- the user only ever types "how much am I collecting
  // against this document", never a sign. This function reads the typed
  // magnitude, clamps it to the row's available balance (in magnitude
  // terms), and writes the correctly-SIGNED value into the row's hidden
  // .collected-amount field, which is what actually gets submitted and
  // summed. The server-side reject (cheque_collection_store /
  // payment_collection_new_store) remains the real enforcement -- this is
  // UX convenience only.
  function syncCollectedAmount(input, isBlur) {
    const $input = $(input);
    const $row = $input.closest('tr');
    const direction = parseFloat($input.data('direction')) || 1;
    const balanceSigned = parseFloat($row.find('.balance').val()) || 0;
    // (2026-11-18) a foreign invoice ticked "paid in full": up to the exchange-difference cap over the balance
    const $fx = $row.find('.fx-box');
    const fxOn = $fx.length && $fx.find('.fx-settle').is(':checked');
    const maxMagnitude = Math.abs(balanceSigned) + (fxOn ? (parseFloat($fx.data('fx-cap')) || 0) : 0);

    let magnitude = parseFloat($input.val());
    if (isNaN(magnitude) || magnitude < 0) magnitude = 0;

    // ✅ CONFIRMED FIX (2026-08-02): only rewrite the VISIBLE input when
    // clamping actually kicks in (exceeded max) or on blur (final
    // cleanup formatting). Previously this rewrote $input.val() to a
    // .toFixed(currencyDecimals) string on EVERY keystroke (bound to 'keyup') --
    // typing "2" instantly became "2.00", and every subsequent digit
    // landed after the decimal point instead of building up the
    // intended number, so "200" could never actually be typed. The
    // underlying hidden signed field and totals still update in
    // real-time on every keystroke either way -- only the visible text
    // is left alone during normal typing now.
    let wasClamped = false;
    if (magnitude > maxMagnitude) {
      magnitude = maxMagnitude;
      wasClamped = true;
    }

    if (wasClamped || isBlur) {
      $input.val(magnitude === 0 ? '0' : magnitude.toFixed(currencyDecimals));
    }
    $row.find('.collected-amount').val((magnitude * direction).toFixed(currencyDecimals));
    if ($fx.length) {
      const diff = Math.abs(balanceSigned) - magnitude;   // + loss (short), - gain (over)
      const $d = $fx.find('.fx-diff').removeClass('loss gain');
      if (fxOn && magnitude > 0 && Math.abs(diff) >= Math.pow(10, -currencyDecimals)) {
        const cap = parseFloat($fx.data('fx-cap')) || 0;
        if (Math.abs(diff) > cap + 1e-9) $d.addClass('loss').text('Difference ' + Math.abs(diff).toFixed(currencyDecimals) + ' is over 5% (' + cap.toFixed(currencyDecimals) + '): not an exchange difference');
        else $d.addClass(diff > 0 ? 'loss' : 'gain').text('Exchange ' + (diff > 0 ? 'loss ' : 'gain ') + Math.abs(diff).toFixed(currencyDecimals) + ' posted on this receipt');
      } else if (!fxOn && magnitude > 0 && diff > Math.pow(10, -currencyDecimals) && diff <= (parseFloat($fx.data('fx-cap')) || 0)) {
        $d.addClass('loss').text(diff.toFixed(currencyDecimals) + ' would stay open: if paid in full, tick the box above');
      } else $d.text('');
    }
  }
  $(document).on('change', '.fx-settle', function () {
    const $i = $(this).closest('tr').find('.collected-amount-input');
    if ($i.length) { syncCollectedAmount($i[0], true); if (typeof calculateAmounts === 'function') calculateAmounts(); }
  });

  $(document).on('keyup change', '.collected-amount-input', function () {
    syncCollectedAmount(this, false);
    calculateAmounts();
  });
  $(document).on('blur', '.collected-amount-input', function () {
    syncCollectedAmount(this, true);
    calculateAmounts();
  });
  $('#round_off').on('keyup change blur', calculateAmounts);
  $('#excess_amount, #advance_amount').on('change', checkSubmitButtonStatus);
  $('#payment_type').on('change', checkSubmitButtonStatus);
  $('#main_customer_type').on('change', checkSubmitButtonStatus);

  // Click a Collected Amount input to auto-fill the full remaining balance
  // (in magnitude terms -- the direction badge already shows Dr/Cr).
  $(".collected-amount-input").on("click", function () {
    const $row = $(this).closest("tr");
    const balanceSigned = parseFloat($row.find(".balance").val()) || 0;
    $(this).val(Math.abs(balanceSigned).toFixed(currencyDecimals));
    syncCollectedAmount(this, true);
    calculateAmounts();
  });

  // Prevent arrow keys from silently changing filled values
  $(document).on("keydown", ".collected-amount-input", function (e) {
    if (e.key === "ArrowUp" || e.key === "ArrowDown") {
      e.preventDefault();
    }
  });

  // Prevent scroll wheel from changing number inputs
  $(document).on("wheel", ".collected-amount-input", function () {
    $(this).blur();
  });

  // ✅ CONFIRMED FIX (2026-08-01): checking Advance Amount disables (and
  // zeroes) every Collected Amount input -- an advance can never carry an
  // invoice allocation alongside it. This is the only rule that actually
  // governs Advance eligibility (see discussion 2026-08-01); it has nothing
  // to do with whether the customer happens to have existing invoices.
  $('#advance_amount').on('change', function () {
    const isAdvance = $(this).is(':checked');
    $('.collected-amount-input').prop('disabled', isAdvance);
    if (isAdvance) {
      $('.collected-amount-input').val('0');
      $('.collected-amount').val('0');
    }
    calculateAmounts();
  });

  // If advance_amount comes back checked from old() (a restored form after
  // a rejected submission), fire its change handler once so the
  // collected-amount inputs get disabled/zeroed to match - that handler
  // only runs on a live 'change' event, not from the checkbox's initial
  // checked state being set server-side.
  if ($('#advance_amount').is(':checked')) {
    $('#advance_amount').trigger('change');
  }

  calculateAmounts();

  // ── Form submission ─────────────────────────────────────────────
  $('#invoiceConfirmation').on('submit', function (e) {
    var paymentType    = $('#payment_type').val();
    var customerType   = $('#main_customer_type').val();
    var customerId     = $('#main_customer_id').val();
    var groupId        = $('#main_group_id').val();
    var paymentChannel = $('#payment_channel_id').val();
    var bank           = $('#bank').val();
    var submitBtn      = $('#submitBtn');

    if (!paymentType) { alert('Please select a Payment Type before submitting.'); e.preventDefault(); return; }
    if (paymentType === 'Transfer' && !bank) { alert('Please select the bank the transfer came into.'); e.preventDefault(); return; }
    if (paymentType === 'Card' && !paymentChannel) { alert('Please select a Payment Channel for Card payment.'); e.preventDefault(); return; }
    if (customerType === 'Individual' && !customerId) { alert('Please select a Customer before submitting.'); e.preventDefault(); return; }
    if (customerType === 'Group' && !groupId) { alert('Please select a Group before submitting.'); e.preventDefault(); return; }

    if (!confirm("Are you sure you want to submit with Payment Type: " + paymentType + "?")) { e.preventDefault(); return; }

    // Disable the button immediately to stop impatient double-clicks.
    // True duplicate protection is handled server-side via the
    // idempotency_token — this is just a UI convenience guard.
    if (submitBtn.data('clicked')) {
      e.preventDefault(); return false;
    }
    submitBtn.data('clicked', true).prop('disabled', true)
      .html('<i class="fas fa-spinner fa-spin"></i> Processing...');
    return true;
  });

  // Reset button state only on a genuine fresh page load,
  // NOT on a back/forward (bfcache) restore.
  //
  // window.performance.navigation is deprecated and unreliable across
  // browsers — it can fail to report a back/forward navigation, which
  // would silently re-enable the submit button on a page that still has
  // the original token, inviting a resubmit. The modern Navigation
  // Timing API is the reliable replacement.
  (function () {
    var navEntry = performance.getEntriesByType
      ? performance.getEntriesByType('navigation')[0]
      : null;
    var isBackForward = navEntry
      ? navEntry.type === 'back_forward'
      : (window.performance && window.performance.navigation
          ? window.performance.navigation.type === 2
          : false);

    if (!isBackForward) {
      $('#submitBtn').prop('disabled', false)
        .html('Submit <i class="fas fa-save"></i>')
        .data('clicked', false);
    }
  })();

  // Belt-and-suspenders: some browsers (Safari/Firefox) restore the page
  // from bfcache well after the script above already ran. Catch that
  // case too and keep the button disabled if it was already used.
  // The DB-level unique constraint is the real safety net either way,
  // but there's no reason to invite a resubmit attempt.
  window.addEventListener('pageshow', function (event) {
    if (event.persisted && $('#submitBtn').data('clicked')) {
      $('#submitBtn').prop('disabled', true);
    }
  });

  // ── CSV upload inside modal ─────────────────────────────────────
  document.getElementById('invoice_file').addEventListener('change', function () {
    const file = this.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = function (e) {
      const lines   = e.target.result.split(/\r?\n/);
      const cleaned = lines.map(l => l.trim()).filter(l => l !== "");
      document.getElementById('invoiceTextarea').value = cleaned.join(", ");
    };
    reader.readAsText(file);
  });

  // ── Apply & Filter from modal ───────────────────────────────────
  document.getElementById('applyUploadBtn').addEventListener('click', function () {
    document.getElementById('hiddenInvoiceTextarea').value =
      document.getElementById('invoiceTextarea').value;
    var modal = bootstrap.Modal.getInstance(document.getElementById('uploadModal'));
    if (modal) modal.hide();
    submitFilterForm();
  });

  // Intercept the filter form submit — use AJAX so we can catch duplicate-customer 422 errors
  window.beforeSubmit = function () { return false; }; // prevent default onsubmit

  $('#invoiceFilterForm').on('submit', function (e) {
    e.preventDefault();
    submitFilterForm();
  });

  function submitFilterForm() {
    var form   = document.getElementById('invoiceFilterForm');
    var btn    = document.getElementById('filterBtn');

    // Persist selected payment type across the filter reload
    var ptEl = document.getElementById('payment_type');
    document.getElementById('payment_type_filter').value = ptEl ? ptEl.value : '';

    var params = new URLSearchParams(new FormData(form)).toString();

    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Filtering...';

    fetch(form.action + '?' + params, {
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
    })
    .then(function (res) {
      if (res.status === 422) {
        // Duplicate customer detected — show alert, do NOT navigate
        return res.json().then(function (data) {
          showDuplicateAlert(data.message);
          btn.disabled = false;
          btn.innerHTML = 'Filter';
        });
      } else if (res.ok) {
        // All clear — do the real page navigation
        window.location.href = form.action + '?' + params;
      } else {
        btn.disabled = false;
        btn.innerHTML = 'Filter';
        alert('An unexpected error occurred. Please try again.');
      }
    })
    .catch(function () {
      btn.disabled = false;
      btn.innerHTML = 'Filter';
      alert('Network error. Please try again.');
    });
  }

  function showDuplicateAlert(message) {
    // Remove any existing alert
    var existing = document.getElementById('duplicateCustomerAlert');
    if (existing) existing.remove();

    var alertEl = document.createElement('div');
    alertEl.id = 'duplicateCustomerAlert';
    alertEl.style.cssText = [
      'position:fixed', 'top:24px', 'left:50%', 'transform:translateX(-50%)',
      'z-index:9999', 'min-width:440px', 'max-width:90vw',
      'background:#fff8f0', 'border:2px solid #e65100', 'border-radius:8px',
      'padding:20px 26px', 'box-shadow:0 6px 24px rgba(0,0,0,0.18)',
      'font-size:14px', 'color:#4a1a00', 'line-height:1.5'
    ].join(';');

    alertEl.innerHTML =
      '<div style="display:flex;align-items:flex-start;gap:12px;">' +
        '<i class="fas fa-exclamation-triangle" style="color:#e65100;font-size:22px;margin-top:2px;flex-shrink:0;"></i>' +
        '<div>' +
          '<strong style="font-size:15px;">Duplicate Customer Link Detected</strong>' +
          '<p style="margin:6px 0 4px;">' + message + '</p>' +
          '<span style="font-size:12px;color:#888;">Please remove the duplicate entry from the group setup before collecting payment.</span>' +
        '</div>' +
      '</div>' +
      '<button onclick="document.getElementById(\'duplicateCustomerAlert\').remove()" ' +
        'style="margin-top:14px;float:right;padding:5px 18px;background:#e65100;color:#fff;' +
        'border:none;border-radius:4px;cursor:pointer;font-size:13px;">Dismiss</button>' +
      '<div style="clear:both;"></div>';

    document.body.appendChild(alertEl);

    // Auto-dismiss after 15 seconds
    setTimeout(function () {
      var el = document.getElementById('duplicateCustomerAlert');
      if (el) el.remove();
    }, 15000);
  }

});
</script>
@endsection
