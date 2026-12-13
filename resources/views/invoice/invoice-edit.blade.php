@extends('layouts.layout')

@section('content')
@php
    $locked   = $editLocked || !($invoiceEditAllowed ?? false);
    $dec      = $currencyDecimals ?? 2;
    $cust     = $vansale->customer ?? null;
    $custName = $cust instanceof \Illuminate\Support\Collection ? optional($cust->first())->name : optional($cust)->name;
    $vanNames = $vansale->van ? $vansale->van->pluck('name')->filter()->implode(', ') : '';
    $userNames = $vansale->user ? $vansale->user->pluck('name')->filter()->implode(', ') : '';
    $subTotal = $vansale->total - $vansale->discount;
    $backUrl  = \Illuminate\Support\Facades\Route::has('invoice.index') ? route('invoice.index') : url()->previous();
    // (2026-12-13) the invoice's view page (print from there): one page for every sale, POS opens it too
    $viewUrl  = strtoupper((string) $vansale->bill_type) === 'POS' ? url('pos-sales.view/' . $vansale->id) : url('vanrsale/' . $vansale->id . '/view?record_type=invoice');
@endphp
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
  .ie { --ink:#0f172a; --ink2:#475569; --muted:var(--mz-muted); --line:#eceef4; --soft:#f6f7fb; --accent:var(--mz-accent); --accent-soft:#eef0ff;
        --shadow:0 1px 2px rgba(16,24,40,.04), 0 4px 14px -6px rgba(16,24,40,.08); color:var(--ink); font-variant-numeric:tabular-nums; }
  .content-wrapper.ie-wrap { background:#f7f8fc !important; padding:20px 24px 96px !important; }
  @media (max-width:767px) { .content-wrapper.ie-wrap { padding:14px 12px 96px !important; } }
  .ie *, .ie *::before, .ie *::after { box-sizing:border-box; }

  /* header */
  .ie-head { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px 18px; margin-bottom:16px;
             padding:18px 20px; border-radius:18px; border:1px solid #e9e7fb; box-shadow:var(--shadow);
             background:radial-gradient(120% 140% at 0% 0%, #fff 0%, #f6f4ff 55%, #eef3ff 100%); }
  .ie-head h1 { font-size:1.35rem; font-weight:700; margin:0; color:var(--ink) !important; letter-spacing:-.01em; display:flex; align-items:center; gap:10px; flex-wrap:wrap; }
  .ie-no { font-size:.85rem; font-weight:700; color:var(--accent); background:#fff; border:1px solid #dcdaf8; padding:3px 10px; border-radius:99px; }
  .ie-sub { color:var(--muted); font-size:.84rem; margin-top:4px; }
  .ie-pill { display:inline-flex; align-items:center; gap:5px; font-size:.72rem; font-weight:700; padding:3px 9px; border-radius:99px; }
  .ie-pill.lock { background:#fdecec; color:#c2362f; } .ie-pill.post { background:#e6f6ef; color:#12805c; } .ie-pill.wait { background:#fff4dc; color:#b45309; }
  .ie-back { display:inline-flex; align-items:center; gap:6px; height:36px; padding:0 14px; border-radius:11px; border:1px solid var(--line); background:#fff; color:var(--ink2) !important; font-size:.82rem; font-weight:600; text-decoration:none !important; }
  .ie-back:hover { border-color:#c9cdf8; color:var(--accent) !important; }

  /* notices */
  .ie-note { display:flex; gap:10px; align-items:flex-start; padding:12px 14px; border-radius:12px; font-size:.84rem; margin-bottom:14px; border:1px solid transparent; }
  .ie-note svg { flex-shrink:0; margin-top:1px; }
  .ie-note.err { background:#fef0f0; color:#a32d2d; border-color:#f8d4d4; } .ie-note.ok { background:#edfaf4; color:#1a7a4a; border-color:#cdeedd; }
  .ie-note.warn { background:#fffbea; color:#856404; border-color:#f5e6b0; } .ie-note.info { background:#eef5ff; color:#1a4a8a; border-color:#d6e6fb; }
  .ie-note ul { margin:0; padding-left:16px; }

  /* cards */
  .ie-card { background:#fff; border:1px solid var(--line); border-radius:16px; box-shadow:var(--shadow); margin-bottom:16px; }
  .ie-card-h { display:flex; align-items:center; justify-content:space-between; gap:10px; padding:14px 18px 6px; }
  .ie-card-h h2 { font-size:.95rem; font-weight:700; margin:0; color:var(--ink) !important; }
  .ie-card-h .ie-hint { font-size:.75rem; color:var(--muted); }
  .ie-card-b { padding:10px 18px 18px; }

  /* document facts + date / VAT */
  .ie-facts { display:grid; grid-template-columns:repeat(auto-fit, minmax(160px, 1fr)); gap:14px; }
  .ie-fact { background:var(--soft); border-radius:12px; padding:10px 12px; min-width:0; }
  .ie-fact .k, .ie-field > label, .ie-tot .k { display:block; font-size:.68rem !important; font-weight:700 !important; letter-spacing:.06em; text-transform:uppercase !important; color:var(--muted) !important; margin:0 0 4px !important; text-align:left !important; }
  .ie-fact .v { font-size:.95rem; font-weight:650; color:var(--ink); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
  /* (2026-12-13) the customer search takes two columns and cuts a long name with … instead of running into the next field */
  .ie-cust { grid-column:span 2; min-width:0; }
  .ie-cust .select2-container { max-width:100%; }
  .ie-cust .select2-selection__rendered { white-space:nowrap; overflow:hidden; text-overflow:ellipsis; padding-right:28px !important; }
  @media (max-width:520px) { .ie-cust { grid-column:1 / -1; } }
  .ie .form-control, .ie .form-select { height:38px; border-radius:10px !important; border:1px solid #dfe3ec !important; font-size:.86rem !important; box-shadow:none !important; background-color:#fff; }
  .ie textarea.form-control { height:auto; min-height:70px !important; }
  /* the theme greys select text out (looks disabled); keep it readable */
  .ie select.form-control, .ie .form-select { color:var(--ink) !important; padding:0 24px 0 10px !important; }
  .ie select.form-control:disabled { color:#64748b !important; }
  .ie .form-control:focus, .ie .form-select:focus { border-color:var(--accent) !important; box-shadow:var(--mz-focus-ring) !important; }
  .ie .form-control:disabled, .ie .form-select:disabled, .ie .form-control[readonly] { background:#f3f4f8 !important; color:#4b5563; }

  /* lines */
  .ie-lines { width:100%; border-collapse:separate; border-spacing:0; }
  .ie-lines thead th { font-size:var(--mz-th-size); font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:var(--mz-th-color); background:#fafbfe;
                       padding:10px 8px; border-bottom:1px solid var(--line); border-top:1px solid var(--line); text-align:left; white-space:nowrap; }
  .ie-lines thead th:first-child { border-radius:10px 0 0 10px; border-left:1px solid var(--line); }
  .ie-lines thead th:last-child { border-radius:0 10px 10px 0; border-right:1px solid var(--line); }
  .ie-lines thead th.r, .ie-lines td.r { text-align:right; }
  .ie-lines tbody td { padding:10px 8px; border-bottom:1px solid #f1f2f6; vertical-align:top; }
  .ie-lines tbody tr:hover td { background:#fcfcff; }
  .ie-lines .ln { color:var(--muted); font-size:.78rem; font-weight:700; padding-top:20px; width:34px; text-align:center; }
  .ie-lines .mt-1 { margin-top:6px !important; }
  .ie-lines .desc { height:32px !important; font-size:.8rem !important; color:var(--ink2); }
  .ie-lines .taxable { font-weight:700; color:var(--ink) !important; background:transparent !important; border-color:transparent !important; }
  .ie-del { display:inline-grid; place-items:center; width:36px; height:36px; border-radius:10px; border:1px solid #f4d2d2; background:#fff; color:#c2362f; cursor:pointer; }
  .ie-del:hover:not(:disabled) { background:#fdecec; }
  .ie-del:disabled { opacity:.4; cursor:not-allowed; }
  .ie-add { display:inline-flex; align-items:center; gap:7px; margin-top:12px; height:38px; padding:0 14px; border-radius:11px; border:1px dashed #c9cdf8; background:#fafaff; color:var(--accent); font-size:.84rem; font-weight:600; cursor:pointer; }
  .ie-add:hover:not(:disabled) { background:var(--accent-soft); }
  .ie-add:disabled { opacity:.45; cursor:not-allowed; }
  .ie .select2-container { width:100% !important; }
  .ie .select2-container--default .select2-selection--single { height:38px; border-radius:10px; border:1px solid #dfe3ec; }
  .ie .select2-container--default .select2-selection--single .select2-selection__rendered { line-height:36px; font-size:.86rem; padding-left:12px; color:var(--ink); }
  .ie .select2-container--default .select2-selection--single .select2-selection__arrow { height:36px; top:1px; }
  /* the theme's select2 styles push the text down; centre it */
  .ie .select2-container .select2-selection--single { display:flex !important; align-items:center !important; padding:0 !important; height:38px !important; }
  .ie .select2-container .select2-selection--single .select2-selection__rendered { line-height:normal !important; padding:0 30px 0 12px !important; margin:0 !important; display:block; width:100%; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
  .ie .select2-container--default.select2-container--disabled .select2-selection--single { background:#f3f4f8; }
  .quantity, .mrp, .taxable, .amount, .ie-sum input { text-align:right !important; }

  /* totals row + notes */
  .ie-sumrow { display:flex; flex-wrap:wrap; align-items:stretch; gap:12px; padding-top:16px !important; }
  .ie-sum { flex:1 1 130px; min-width:0; }
  .ie-sum-disc { flex:1.4 1 190px; }
  .ie-sum .k, .ie-field > label { display:block; font-size:.68rem !important; font-weight:700 !important; letter-spacing:.06em; text-transform:uppercase !important; color:var(--muted) !important; margin:0 0 4px !important; text-align:left !important; }
  .ie-sum .ro { background:var(--soft) !important; border-color:transparent !important; font-weight:650; color:var(--ink) !important; }
  .ie-disc { display:grid; grid-template-columns:minmax(0, 1fr) 84px; gap:6px; }
  .ie-disc input { padding:0 10px !important; min-width:0; }
  .ie-grand { flex:1.6 1 220px; padding:10px 16px; border-radius:14px; display:flex; flex-direction:column; justify-content:center;
              background:linear-gradient(135deg, #4f46e5 0%, #6d5dfc 60%, #8b7bff 100%); color:#fff; min-height:64px; }
  .ie-grand span { font-size:.68rem; font-weight:700; letter-spacing:.06em; text-transform:uppercase; opacity:.85; }
  .ie-grand input { width:100%; background:transparent !important; border:0 !important; color:#fff !important; font-size:1.4rem !important; font-weight:800; text-align:right; height:auto; padding:0; box-shadow:none !important; outline:none; }
  .ie-notes { display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:14px; padding-top:16px !important; }
  .ie-notes .ie-field { margin:0; }
  @media (max-width:767px) { .ie-notes { grid-template-columns:minmax(0, 1fr); } .ie-grand { flex-basis:100%; } }

  /* save bar */
  .ie-bar { position:sticky; bottom:0; z-index:5; margin-top:8px; display:flex; justify-content:flex-end; align-items:center; gap:12px;
            padding:12px 16px; border-radius:14px; background:rgba(255,255,255,.92); backdrop-filter:blur(8px); border:1px solid var(--line); box-shadow:0 -6px 20px -14px rgba(16,24,40,.35); }
  .ie-bar .hint { margin-right:auto; font-size:.78rem; color:var(--muted); }
  .ie-save { display:inline-flex; align-items:center; gap:8px; height:42px; padding:0 22px !important; border:0; border-radius:12px !important; font-size:.9rem !important; font-weight:700;
             color:#fff; background:linear-gradient(135deg, #4f46e5, #6d5dfc) !important; box-shadow:0 8px 18px -10px rgba(79,70,229,.8); cursor:pointer; }
  .ie-save:hover { filter:brightness(1.05); }
  .ie-save:disabled { opacity:.7; }
</style>

<div class="main-panel">
  <div class="content-wrapper ie-wrap">
    <div class="ie">

      {{-- header --}}
      <div class="ie-head">
        <div>
          <h1>Edit invoice <a class="ie-no" href="{{ $viewUrl }}" target="_blank" title="Open the invoice (view / print)" style="color:inherit;text-decoration:underline dotted">{{ $vansale->invoice_no }}</a>
            @if($isPendingApproval)
              <span class="ie-pill wait">Awaiting approval</span>
            @elseif($hasAllocation)
              <span class="ie-pill lock">Payment allocated</span>
            @elseif($isPosted)
              <span class="ie-pill post">Posted</span>
            @endif
          </h1>
          <div class="ie-sub">
            {{ $custName ?: 'Cash / no customer' }} &middot; {{ sys_date($vansale->in_date) }}
          </div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a class="ie-back" href="{{ $viewUrl }}" target="_blank">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M6 9V3h12v6M6 18H4a1 1 0 0 1-1-1v-6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v6a1 1 0 0 1-1 1h-2M6 14h12v7H6z"/></svg>
          View / print
        </a>
        <a class="ie-back" href="{{ $backUrl }}">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M15 18l-6-6 6-6"/></svg>
          Back to invoices
        </a>
        </div>
      </div>

      {{-- messages --}}
      @if ($errors->any())
        <div class="ie-note err">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16h.01"/></svg>
          <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
      @endif
      @if($message = Session::get('success'))
        <div class="ie-note ok">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="m5 12 5 5 9-10"/></svg>
          <div>{{ $message }}</div>
        </div>
      @endif
      {{-- When invoice_edit_allowed = No, only narration is editable, whatever
           else applies; the allocation / approval / posted notices only make
           sense when full editing is allowed. --}}
      @if($invoiceEditAllowed ?? false)
        @if($hasAllocation)
          <div class="ie-note err">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
            <div>A payment has already been allocated against this invoice, so it cannot be edited. Reverse or cancel that payment first if changes are needed.
              @if($blockingReceiptNo) (Receipt No: {{ $blockingReceiptNo }}) @endif</div>
          </div>
        @elseif($isPendingApproval)
          <div class="ie-note err">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
            <div>This invoice is awaiting approval and cannot be edited. It must be approved or rejected first — see Invoice Approvals.</div>
          </div>
        @elseif($isPosted)
          <div class="ie-note info">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
            <div>This invoice is already posted to the ledger. Saving will reverse the existing entries and post fresh ones to match.</div>
          </div>
        @endif
      @else
        <div class="ie-note warn">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
          <div>Only the narration and bill mode can be edited.</div>
        </div>
      @endif

      <form class="form-sample" action="{{ route('invoice-all.update', $vansale->id) }}" method="POST" enctype="multipart/form-data">
        {{ csrf_field() }}
        <input type="hidden" name="idempotency_token" id="idempotencyToken" value="">
        <input type="hidden" id="invoiceid" name="invoiceid" value="{{ $vansale->id }}">
        <input type="hidden" id="customer_id" name="customer_id" value="{{ $vansale->customer_id }}">

        {{-- document --}}
        <div class="ie-card">
          <div class="ie-card-h"><h2>Document</h2></div>
          <div class="ie-card-b">
            <div class="ie-facts">
              <div class="ie-fact"><span class="k">Invoice no</span><div class="v"><a href="{{ $viewUrl }}" target="_blank" title="Open the invoice (view / print)" style="color:var(--accent)">{{ $vansale->invoice_no }}</a></div></div>
              @if($vansale->so_reference)
                <div class="ie-fact"><span class="k">SO no</span><div class="v">{{ $vansale->so_reference }}</div></div>
              @endif
              @if(!$locked && empty($vansale->so_reference))
                {{-- (2026-12-13) the customer can be changed: the ledger, outstanding and lines move to the new customer on save --}}
                <div class="ie-field ie-cust" style="margin:0">
                  <label for="customerPick">Customer</label>
                  <select id="customerPick" style="width:100%"><option value="{{ $vansale->customer_id }}" selected>{{ $custName ?: '—' }}</option></select>
                  <div id="customerNote" style="display:none;font-size:.74rem;color:#b45309;margin-top:3px">Prices are kept as they are; change them if this customer has other prices.</div>
                </div>
              @else
                <div class="ie-fact"><span class="k">Customer</span><div class="v" title="{{ $custName }}">{{ $custName ?: '—' }}</div></div>
              @endif
              @if($vanNames !== '')
                <div class="ie-fact"><span class="k">Van</span><div class="v">{{ $vanNames }}</div></div>
              @endif
              <div class="ie-fact"><span class="k">User</span><div class="v">{{ $userNames ?: '—' }}</div></div>
              {{-- in_date drives the GL posting date, so a correction here reaches the ledger too --}}
              <div class="ie-field" style="margin:0">
                <label for="in_date">Date</label>
                <input type="date" class="form-control" id="in_date" name="in_date"
                       value="{{ \Carbon\Carbon::parse($vansale->in_date)->format('Y-m-d') }}" @if($locked) disabled @endif required>
              </div>
              <div class="ie-field" style="margin:0">
                <label for="vat_toggle">VAT</label>
                <select class="form-control" name="vat_toggle" id="vat_toggle" @if($locked) disabled @endif>
                  <option value="1" @selected($vansale->if_vat == 1)>VAT</option>
                  <option value="0" @selected($vansale->if_vat != 1)>No VAT</option>
                </select>
              </div>
              {{-- (2026-12-11) bill mode: only the label on the invoice (cash / credit invoice), amounts and ledger are not
                   touched, so it stays editable like the narration even when the rest is locked --}}
              @php
                $bmNow = strtoupper(trim((string) $vansale->bill_mode));
                $bmOptions = ['CASH' => 'Cash', 'CREDIT' => 'Credit', 'BILLTOBILL' => 'Bill to bill'];
              @endphp
              <div class="ie-field" style="margin:0">
                <label for="bill_mode">Bill mode</label>
                <select class="form-control" name="bill_mode" id="bill_mode">
                  @if($bmNow !== '' && !isset($bmOptions[$bmNow]))
                    <option value="{{ $vansale->bill_mode }}" selected>{{ $vansale->bill_mode }}</option>
                  @elseif($bmNow === '')
                    <option value="" selected>—</option>
                  @endif
                  @foreach($bmOptions as $v => $label)
                    <option value="{{ $v }}" @selected($bmNow === $v)>{{ $label }}</option>
                  @endforeach
                </select>
              </div>
            </div>
          </div>
        </div>

        {{-- lines --}}
        <div class="ie-card">
          <div class="ie-card-h"><h2>Items</h2><span class="ie-hint">{{ $vansale->detail ? $vansale->detail->count() : 0 }} lines</span></div>
          <div class="ie-card-b">
            <div class="table-responsive">
              <table class="ie-lines" id="editable-table">
                <thead>
                  <tr>
                    <th style="width:34px">#</th>
                    <th style="min-width:240px">Product</th>
                    <th style="width:120px">Unit</th>
                    <th style="width:135px">Type</th>
                    <th class="r" style="width:120px">Qty</th>
                    <th class="r" style="width:130px">Rate</th>
                    <th class="r" style="width:140px">Total</th>
                    <th style="width:52px"></th>
                  </tr>
                </thead>
                <tbody>
                  @if($vansale)
                    @foreach($vansale->detail as $key => $van)
                      <tr id="{{ $van->id }}">
                        <td class="ln">{{ $key + 1 }}</td>
                        <td>
                          {{-- the hidden .item_id is the detail id (update() matches lines by it) --}}
                          <input type="hidden" class="item_id" name="detail_id[]" value="{{ $van->detail_id }}">
                          <select class="form-control select2" name="item_id[]" @if($locked) disabled @endif>
                            <option value="">Select Product</option>
                            @foreach ($products as $product)
                              <option value="{{ $product->id }}" {{ $van->item_id == $product->id ? 'selected' : '' }}>{{ $product->name }}</option>
                            @endforeach
                          </select>
                          <input type="text" class="form-control mt-1 desc" name="description[]" value="{{ $van->product_description }}"
                                 placeholder="Description (optional)" @if($locked) disabled @endif>
                        </td>
                        <td>
                          <select class="form-control unit-dropdown" name="unit_id[]" @if($locked) disabled @endif>
                            <option value="{{ $van->unit_id }}">{{ $van->unit }}</option>
                          </select>
                        </td>
                        <td>
                          <select class="form-control product_type" name="product_type[]" @if($locked) disabled @endif>
                            @foreach ($productType as $type)
                              <option value="{{ $type->id }}" @selected($type->id == $van->product_type_id)>{{ $type->name }}</option>
                            @endforeach
                          </select>
                        </td>
                        <td>
                          <input type="text" class="form-control quantity" name="quantity[]" value="{{ $van->quantity }}" inputmode="decimal" @if($locked) disabled @endif>
                        </td>
                        <td>
                          <input type="text" class="form-control mrp" name="mrp[]" value="{{ $van->mrp }}" inputmode="decimal" @if($locked) disabled @endif>
                          <input type="hidden" class="tax_amt" name="tax_amt[]" value="{{ $van->tax_amt }}">
                        </td>
                        <td>
                          <input type="text" class="form-control taxable" name="taxable[]" value="{{ $van->taxable }}" readonly tabindex="-1">
                          <input type="hidden" class="amount" name="amount[]" value="{{ $van->amount }}">
                        </td>
                        <td class="r">
                          <button type="button" class="ie-del remove-row" title="Remove line" @if($locked) disabled @endif>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg>
                          </button>
                        </td>
                      </tr>
                    @endforeach
                  @else
                    <tr><td colspan="8">Sorry, no records found.</td></tr>
                  @endif
                </tbody>
              </table>
            </div>
            <button type="button" class="ie-add" id="addComponentRowBtn" @if($locked) disabled @endif>
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
              Add line
            </button>
          </div>
        </div>

        {{-- totals: one row --}}
        <div class="ie-card">
          <div class="ie-card-b ie-sumrow">
            <div class="ie-sum">
              <span class="k">Total</span>
              <input type="text" class="form-control ro" id="total" name="total" value="{{ number_format($vansale->total, $dec) }}" readonly tabindex="-1">
            </div>
            <div class="ie-sum ie-sum-disc">
              <span class="k">Discount</span>
              <div class="ie-disc">
                <input type="text" class="form-control" id="discount_percentage" name="discount_percentage" value="{{ number_format($vansale->discount_percentage, 2) }}" @if($locked) disabled @endif>
                <select class="form-control" name="discount_type" id="discount_type" @if($locked) disabled @endif>
                  <option value="percentage" @selected($vansale->discount_type == 'percentage')>%</option>
                  <option value="amount" @selected($vansale->discount_type != 'percentage')>Amt</option>
                </select>
              </div>
              {{-- the discount amount, kept in sync by calculateTotal() and saved as goods_out.discount --}}
              <input type="hidden" id="discount" name="discount" value="{{ number_format($vansale->discount, $dec, '.', '') }}">
            </div>
            <div class="ie-sum">
              <span class="k">Sub total</span>
              <input type="text" class="form-control ro" id="sub_total" name="sub_total" value="{{ number_format($subTotal, $dec) }}" readonly tabindex="-1">
            </div>
            <div class="ie-sum">
              <span class="k">VAT</span>
              <input type="text" class="form-control ro" id="total_tax" name="total_tax" value="{{ number_format($vansale->total_tax, $dec, '.', '') }}" readonly tabindex="-1">
            </div>
            <div class="ie-sum">
              <span class="k">Round off</span>
              <input type="text" class="form-control" id="round_off" name="round_off" value="{{ number_format($vansale->round_off, $dec, '.', '') }}" @if($locked) disabled @endif>
            </div>
            <div class="ie-grand">
              <span>Grand total</span>
              <input type="text" id="grand_total" name="grand_total" value="{{ number_format($vansale->grand_total, $dec) }}" readonly tabindex="-1">
            </div>
          </div>
        </div>

        {{-- notes: narration stays editable whatever locks the rest; all_update() enforces the same rule --}}
        <div class="ie-card">
          <div class="ie-card-b ie-notes">
            <div class="ie-field">
              <label for="narration">Narration</label>
              <textarea class="form-control" id="narration" name="narration" rows="2">{{ $vansale->narration }}</textarea>
            </div>
            <div class="ie-field">
              <label for="remarks">Remarks</label>
              <textarea class="form-control" id="remarks" name="remarks" rows="2" @if($locked) disabled @endif>{{ $vansale->remarks }}</textarea>
            </div>
          </div>
        </div>
        {{-- submit is never disabled: a locked invoice can still save a narration change --}}
        <div class="ie-bar">
          <span class="hint">{{ $locked ? 'Only the narration and bill mode will be saved.' : 'Totals are recalculated as you type.' }}</span>
          <button type="submit" class="ie-save submit">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M5 12l5 5 9-10"/></svg>
            Save changes
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
@include('partials.discount-hint')   {{-- (2026-11-20) live "10% of 253.75 = 25.38" under the discount box --}}
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
 const currencyDecimals = {{ $currencyDecimals ?? 2 }};
 // ✅ (2026-10-26) each product's VAT rate (tax_id -> taxes.percentage), the
 // rate the server uses -- was a flat 5% for every product.
 const PRODUCT_RATES = @json($productRates ?? []);

// Helper function to format currency
function formatCurrency(value) {
    if (isNaN(value) || value === null) return '0.' + '0'.repeat(currencyDecimals);
    return value.toFixed(currencyDecimals);
}

/**
 * ✅ (2026-10-26) rounds exactly like PHP's round() (half away from zero,
 * after trimming float noise to 15 significant digits), so the screen and
 * the server always land on the same fils. JS toFixed() does not: e.g.
 * (1.005).toFixed(2) = "1.00" while PHP round(1.005, 2) = 1.01.
 */
function roundMoney(value, decimals) {
    const d = (decimals === undefined) ? currencyDecimals : decimals;
    const v = Number(value) || 0;
    const f = Math.pow(10, d);
    const scaled = Number((Math.abs(v) * f).toPrecision(15));
    return (v < 0 ? -1 : 1) * Math.round(scaled) / f;
}
// num('#id') reads that field; num(value) parses a value. (2026-10-30) a
// plain value is a string too ("400" from .val()) and used to be looked up as
// a jQuery selector, which found nothing -> 0, so every line and the invoice
// total came out 0.00 and the save was refused.
function num(selectorOrValue) {
    const isSelector = typeof selectorOrValue === 'string' && /^[#.\[]/.test(selectorOrValue.trim());
    const raw = isSelector ? $(selectorOrValue).val() : selectorOrValue;
    return parseFloat(String(raw ?? '').replace(/,/g, '')) || 0;
}

$(document).ready(function () {
    // (2026-12-13) change customer: search by name or code; the hidden customer_id is what is saved and priced with
    if ($('#customerPick').length) {
        var origCustomer = String($('#customer_id').val());
        $('#customerPick').select2({
            width: '100%', minimumInputLength: 1, placeholder: 'Search customer',
            ajax: { url: @json(route('invoice.customer-search')), dataType: 'json', delay: 250, data: function (p) { return { q: p.term }; } }
        }).on('change', function () {
            $('#customer_id').val(this.value);
            $('#customerNote').toggle(String(this.value) !== origCustomer);
        });
    }
    // Generates a fresh idempotency token - same approach as cancel_blade.php
    function generateIdempotencyToken() {
        if (window.crypto && crypto.randomUUID) {
            return crypto.randomUUID();
        }
        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
            let r = Math.random() * 16 | 0;
            let v = c === 'x' ? r : (r & 0x3 | 0x8);
            return v.toString(16);
        });
    }
    $('#idempotencyToken').val(generateIdempotencyToken());

    // Prevent double submit
    $('.form-sample').on('submit', function() {
        let $btn = $(this).find('.submit');
        $btn.prop('disabled', true).html('Processing...');
    });

    function renumberLines() {
        $('#editable-table tbody tr').each(function (i) { $(this).find('td.ln').text(i + 1); });
    }

    // ---------- line maths ----------
    // the product of a row: the item_id[] SELECT (the hidden .item_id input on
    // existing rows is the detail_id, not the product)
    function rowProductId($row) {
        return $row.find('select[name="item_id[]"]').val();
    }
    function rowRate($row) {
        if (parseInt($('#vat_toggle').val()) !== 1) return 0;
        return parseFloat(PRODUCT_RATES[rowProductId($row)] ?? 0) || 0;
    }
    // line taxable = qty x rate, VAT = taxable x the product's rate, each rounded
    function recalcRow($row) {
        const taxable = roundMoney(num($row.find('.quantity').val()) * num($row.find('.mrp').val()));
        const tax = roundMoney(taxable * rowRate($row) / 100);
        $row.find('.taxable').val(taxable.toFixed(currencyDecimals));
        $row.find('.tax_amt').val(tax.toFixed(currencyDecimals));
        $row.find('.amount').val(roundMoney(taxable + tax).toFixed(currencyDecimals));
    }

    $('#discount_type').on('change', calculateTotal);
    $('#discount_percentage').on('keyup change', calculateTotal);
    $('#vat_toggle').on('change', function () {
        $('#editable-table tbody tr').each(function () { recalcRow($(this)); });
        calculateTotal();
    });

     // Add new row functionality
     $('#addComponentRowBtn').on('click', function () {
            // same structure as the existing lines (empty detail_id[] = "insert new line" in update())
            let newRow = `
                <tr>
                    <td class="ln"></td>
                    <td>
                        <input type="hidden" name="detail_id[]" value="">
                        <select class="form-control select2 item_id" name="item_id[]">
                            <option value="0">Select Product</option>
                            @foreach($products as $product)
                                <option value="{{ $product->id }}">{{ $product->name }}</option>
                            @endforeach
                        </select>
                        <input type="text" class="form-control mt-1 desc" name="description[]" placeholder="Description (optional)">
                    </td>
                    <td>
                        <select class="form-control unit-dropdown" name="unit_id[]">
                            <option value="">Select Unit</option>
                        </select>
                    </td>
                    <td>
                        <select class="form-control product_type" name="product_type[]">
                            @foreach($productType as $type)
                                <option value="{{ $type->id }}">{{ $type->name }}</option>
                            @endforeach
                        </select>
                    </td>
                    <td><input type="text" name="quantity[]" class="form-control quantity" value="1" inputmode="decimal"></td>
                    <td>
                        <input type="text" class="form-control mrp" name="mrp[]" inputmode="decimal">
                        <input type="hidden" class="tax_amt" name="tax_amt[]" value="0">
                    </td>
                    <td>
                        <input type="text" class="form-control taxable" name="taxable[]" readonly tabindex="-1">
                        <input type="hidden" class="amount" name="amount[]">
                    </td>
                    <td class="r">
                        <button type="button" class="ie-del remove-row" title="Remove line">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg>
                        </button>
                    </td>
                </tr>
            `;
            $('#editable-table tbody').append(newRow);
            renumberLines();

            // Reinitialize select2 for the newly added row
            $('#editable-table tbody tr:last-child').find('.select2').select2({
                placeholder: '-- Select Product --',
                allowClear: true
            });
        });

        $('#editable-table').on('change', 'select[name="item_id[]"]', function() {
        let productId = $(this).val();
        let row = $(this).closest('tr');

        // Clear the Unit dropdown
        row.find('select[name="unit_id[]"]').html('<option value="">Select Unit</option>');
        // the product (and so its VAT rate) changed
        recalcRow(row);
        calculateTotal();

        if (productId) {
            // AJAX request to fetch units based on the selected product
            $.ajax({
                url: '{{ route("get-units", ":productId") }}'.replace(':productId', productId),  // Route to the controller function
                type: 'GET',
                success: function(response) {
                    if (response.units.length > 0) {
                        response.units.forEach(function(unit) {
                            row.find('select[name="unit_id[]"]').append(`<option value="${unit.id}">${unit.name}</option>`);
                        });
                    }
                },
                error: function() {
                    alert('Failed to load units.');
                }
            });
        }
    });
    $(document).on('click', '.remove-row', function() {
            $(this).closest('tr').remove();
            renumberLines();
            calculateTotal();   // (2026-10-26) totals were not updated after removing a row
        });
    $('#editable-table').on('change', 'select[name="unit_id[]"]', function() {
        let selectedUnitId = $(this).val();
        var $row = $(this).closest('tr');
        var $mrp = $row.find('.mrp');
        // ✅ FIX (2026-10-26): the product SELECT -- .item_id on existing rows is the hidden detail_id
        var item_id = rowProductId($row);
        var customer_id=$('#customer_id').val();

        if (selectedUnitId) {
            $.ajax({
            url: '{{ route("get-unit-price") }}',
            method: 'GET',
            data: {
                unit_id: selectedUnitId,
                customer_id: customer_id,
                item_id: item_id
            },
            success: function(response) {
                if (response) {
                    $mrp.val(response.price);
                    recalcRow($row);
                    calculateTotal();
                } else {
                    console.error("Price data not found in response");
                }
            },
            error: function(xhr, status, error) {
                console.error("Error fetching units:", error);
            }
        });
        }
    });

    $(document).on('keyup change', '.quantity, .mrp', function () {
        recalcRow($(this).closest('tr'));
        calculateTotal();
    });

    /**
     * ✅ REWRITTEN (2026-10-26): the same arithmetic as the server
     * (App\Services\LineDiscountAllocator::sync + applyInvoiceHeaderFromLines),
     * step for step, so the figures submitted are exactly the figures the
     * server calculates -- the save check has zero tolerance.
     *   1. total     = SUM(line taxable)
     *   2. discount  = rounded to the currency decimals FIRST
     *                  (5% of 507.50 = 25.375 -> 25.38; the screen used to keep
     *                  25.375, giving 506.24 against the server's 506.23)
     *   3. the discount is spread over the lines in proportion to each line's
     *      taxable, each line rounded, the remainder on the largest line
     *   4. VAT = SUM(line discounted taxable x the product's rate), rounded once
     *   5. grand total = (total - discount) + VAT + round off
     */
    function calculateTotal() {
        const rows = [];
        $('#editable-table tbody tr').each(function () {
            const $row = $(this);
            if (!$row.find('.taxable').length) return;
            rows.push({ taxable: roundMoney(num($row.find('.taxable').val())), rate: rowRate($row),
                        taxed: num($row.find('.tax_amt').val()) > 0 });
        });

        const total = roundMoney(rows.reduce((s, r) => s + r.taxable, 0));
        $('#total').val(total.toFixed(currencyDecimals));

        const discountType = $('[name="discount_type"]').val();
        const discountValue = num('#discount_percentage');
        let discountAmt = discountType === 'percentage' ? (total * discountValue) / 100 : discountValue;
        discountAmt = roundMoney(discountAmt);
        $('#discount').val(discountAmt.toFixed(currencyDecimals));

        const subTotal = roundMoney(total - discountAmt);

        // line-wise discount, as the server spreads it
        const shares = rows.map((r) => total > 0 ? roundMoney(r.taxable * subTotal / total) : r.taxable);
        if (rows.length) {
            let largest = 0;
            rows.forEach((r, i) => { if (r.taxable > rows[largest].taxable) largest = i; });
            const residual = roundMoney(subTotal - shares.reduce((s, v) => s + v, 0));
            if (residual !== 0) shares[largest] = roundMoney(shares[largest] + residual);
        }
        let rawTax = 0;
        rows.forEach((r, i) => { if (r.taxed) rawTax += shares[i] * r.rate / 100; });
        const totalTax = roundMoney(rawTax);

        $('#sub_total').val(subTotal.toFixed(currencyDecimals));
        $('#total_tax').val(totalTax.toFixed(currencyDecimals));

        const roundOff = roundMoney(num('#round_off'));
        $('#grand_total').val(roundMoney(roundMoney(subTotal + totalTax) + roundOff).toFixed(currencyDecimals));
    }

    // round off changes only the grand total
    $('#round_off').on('keyup change', calculateTotal);

    // Prevent form submission on Enter key
    document.querySelector('.form-sample').addEventListener('keydown', function (event) {
        if (event.key === 'Enter' && event.target.tagName !== 'TEXTAREA') {
            event.preventDefault();
        }
    });

    // searchable product pickers on the existing lines too (new lines get theirs when added)
    if ($.fn.select2) {
        $('#editable-table tbody .select2').select2({ placeholder: '-- Select Product --', width: '100%' });
    }

    // Initialize: rows (product rates) and totals on page load
    $('#editable-table tbody tr').each(function () { if ($(this).find('.taxable').length) recalcRow($(this)); });
    calculateTotal();
});

</script>
@endsection
