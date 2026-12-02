@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
/* ═══════════ Production form — modern compact styling (scoped to .prod-form) ═══════════ */
.prod-form {
    --pf-accent: #4b49ac;
    --pf-accent-soft: #eeedfb;
    --pf-border: #dfe2ea;
    --pf-line: #eef0f4;
    --pf-muted: #6b7280;
    --pf-text: #1f2937;
    --pf-readonly: #f4f5f9;
    --pf-h: 34px;
    color: var(--pf-text);
}

/* ── Header panel ── */
.prod-form .pf-header {
    background: #fafbfd;
    border: 1px solid var(--pf-line);
    border-radius: 10px;
    padding: 14px 16px 4px;
    margin-bottom: 18px;
}
.prod-form .pf-grid {
    display: grid;
    grid-template-columns: repeat(12, minmax(0, 1fr));
    column-gap: 12px;
}
.prod-form .pf-field { margin-bottom: 10px; min-width: 0; }
.prod-form .span-1 { grid-column: span 1; }
.prod-form .span-2 { grid-column: span 2; }
.prod-form .span-3 { grid-column: span 3; }
.prod-form .span-4 { grid-column: span 4; }
.prod-form .span-5 { grid-column: span 5; }
.prod-form .span-6 { grid-column: span 6; }
@media (max-width: 1199px) {
    .prod-form .pf-grid { grid-template-columns: repeat(6, minmax(0, 1fr)); }
    .prod-form .pf-field { grid-column: span 2; }
    .prod-form .pf-field.pf-wide { grid-column: span 6; }
}
@media (max-width: 575px) {
    .prod-form .pf-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .prod-form .pf-field { grid-column: span 1; }
    .prod-form .pf-field.pf-wide { grid-column: span 2; }
}
.prod-form .pf-field label {
    display: block;
    float: none !important;
    width: auto !important;
    max-width: none !important;
    padding: 0 !important;
    margin: 0 0 4px !important;
    text-align: left !important;
    font-size: 11px;
    font-weight: 600;
    letter-spacing: .04em;
    text-transform: uppercase;
    color: var(--pf-muted);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.prod-form .pf-field label.required::after { content: ' *'; color: #e11d48; }

/* ── Inputs ── */
.prod-form .form-control {
    height: var(--pf-h) !important;
    padding: 4px 10px !important;
    font-size: 13px !important;
    line-height: 1.4;
    color: var(--pf-text);
    background-color: #fff;
    border: 1px solid var(--pf-border) !important;
    border-radius: 6px !important;
    box-shadow: none !important;
    transition: border-color .15s, box-shadow .15s;
}
.prod-form .form-control:focus {
    border-color: var(--pf-accent) !important;
    box-shadow: 0 0 0 3px rgba(75, 73, 172, .12) !important;
}
.prod-form .form-control[readonly],
.prod-form .form-control:disabled {
    background-color: var(--pf-readonly) !important;
    color: #4b5563 !important;
    opacity: 1;
    cursor: default;
}
.prod-form select.form-control:disabled {
    -webkit-appearance: none;
    -moz-appearance: none;
    appearance: none;
    background-image: none !important;
}
.prod-form .form-control.pf-highlight {
    background-color: var(--pf-accent-soft) !important;
    border-color: #b9b8ea !important;
    color: #2a2878 !important;
    font-weight: 600;
}

/* Quantities right-aligned (also covers rows rebuilt by AJAX) */
.prod-form #mainQuantity,
.prod-form input[name="bom_quantity[]"],
.prod-form input[name="bom_actual_quantity[]"],
.prod-form input[name="by_quantity[]"],
.prod-form input[name="by_actual_quantity[]"],
.prod-form #no_of_labourse,
.prod-form #shift_hours,
.prod-form #labor_hour_cost,
.prod-form #labor_cost {
    text-align: right;
    font-variant-numeric: tabular-nums;
}

/* ── select2 ── */
.prod-form .select2-container { width: 100% !important; }
.prod-form .select2-container .select2-selection--single {
    position: relative;
    height: var(--pf-h) !important;
    min-height: var(--pf-h) !important;
    padding: 0 !important;
    display: flex;
    align-items: center;
    background: #fff;
    border: 1px solid var(--pf-border) !important;
    border-radius: 6px !important;
}
.prod-form .select2-container--focus .select2-selection--single,
.prod-form .select2-container--open .select2-selection--single {
    border-color: var(--pf-accent) !important;
    box-shadow: 0 0 0 3px rgba(75, 73, 172, .12);
}
.prod-form .select2-container .select2-selection__rendered {
    flex: 1;
    min-width: 0;
    line-height: calc(var(--pf-h) - 2px) !important;
    padding-left: 10px !important;
    padding-right: 48px !important;
    font-size: 13px;
    color: var(--pf-text) !important;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.prod-form .select2-container .select2-selection__arrow {
    position: absolute !important;
    right: 4px !important;
    top: 0 !important;
    height: calc(var(--pf-h) - 2px) !important;
}
.prod-form .select2-container .select2-selection__clear {
    position: absolute !important;
    right: 26px !important;
    left: auto !important;
    top: 50% !important;
    transform: translateY(-50%);
    float: none !important;
    margin: 0 !important;
    padding: 0 4px !important;
    height: auto !important;
    line-height: 1 !important;
    background: transparent !important;
    border: 0 !important;
    color: #9ca3af !important;
    font-size: 16px;
    z-index: 2;
}
.prod-form .select2-container .select2-selection__clear:hover { color: #e11d48 !important; }

/* ── Tabs: underline style ── */
.prod-form .nav-tabs {
    border-bottom: 1px solid #e5e7eb !important;
    gap: 4px;
}
.prod-form .nav-tabs .nav-item { margin: 0 !important; border: 0 !important; }
.prod-form .nav-tabs .nav-link {
    border: 0 !important;
    border-bottom: 2px solid transparent !important;
    border-radius: 0 !important;
    background: transparent !important;
    color: var(--pf-muted) !important;
    font-size: 13px;
    font-weight: 500;
    padding: 9px 14px !important;
    margin-bottom: -1px;
}
.prod-form .nav-tabs .nav-link:hover { color: var(--pf-text) !important; }
.prod-form .nav-tabs .nav-link.active {
    color: var(--pf-accent) !important;
    border-bottom-color: var(--pf-accent) !important;
    font-weight: 600;
}
.prod-form .tab-content {
    border: 0 !important;
    padding: 0 !important;
    background: transparent !important;
}

/* ── Tables ── */
.prod-form .pf-table {
    width: 100%;
    table-layout: fixed;
    margin: 14px 0 0 !important;
    background: #fff;
    border: 1px solid #e6e8ef !important;
    border-radius: 8px;
    border-collapse: separate !important;
    border-spacing: 0;
    overflow: hidden;
    font-size: 13px;
}
.prod-form .pf-table thead th {
    background: #f5f6fa !important;
    color: #4b5563 !important;
    font-size: 11px !important;
    font-weight: 600 !important;
    letter-spacing: .04em;
    text-transform: uppercase;
    padding: 9px 10px !important;
    border: 0 !important;
    border-bottom: 1px solid #e6e8ef !important;
    vertical-align: middle !important;
    white-space: nowrap;
}
.prod-form .pf-table tbody td {
    padding: 5px 10px !important;
    border: 0 !important;
    border-bottom: 1px solid #f0f1f5 !important;
    vertical-align: middle !important;
    background: #fff !important;
    color: var(--pf-text);
}
.prod-form .pf-table tbody tr:last-child td { border-bottom: 0 !important; }
.prod-form .pf-table tbody tr:hover td { background: #fafaff !important; }
.prod-form .pf-table tfoot th {
    background: #f9fafb !important;
    padding: 9px 10px !important;
    border: 0 !important;
    border-top: 1px solid #e6e8ef !important;
    font-weight: 700;
}
.prod-form .pf-table .num-col { text-align: right !important; font-variant-numeric: tabular-nums; }
.prod-form .pf-table th.col-unit { width: 130px; }
.prod-form .pf-table th.col-type { width: 130px; }
.prod-form .pf-table th.num-col  { width: 140px; }

/* Read-only quantities inside rows read as plain numbers, not grey boxes */
.prod-form .pf-table input.form-control[readonly] {
    background-color: transparent !important;
    border-color: transparent !important;
    color: var(--pf-text) !important;
    padding-right: 0 !important;   /* line the number up with its column header */
}

/* Soft pill badges */
.prod-form .pf-table .badge {
    display: inline-block;
    padding: 3px 9px !important;
    border-radius: 999px !important;
    background: var(--pf-accent-soft) !important;
    color: var(--pf-accent) !important;
    font-size: 11px !important;
    font-weight: 600 !important;
    line-height: 1.4;
}
.prod-form .pf-table .badge.bg-info { background: #e0f2fe !important; color: #0369a1 !important; }

/* ── Footer buttons ── */
.prod-form .submitbutton {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-top: 16px;
    padding-top: 14px;
    border-top: 1px solid var(--pf-line);
}
.prod-form .submitbutton .btn {
    height: 36px;
    padding: 0 16px;
    margin: 0 !important;
    border-radius: 7px;
    font-size: 13px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

/* ── Equal heights: select2 vs inputs (higher specificity than the theme) ── */
.prod-form .pf-field .select2-container,
.prod-form .pf-table .select2-container {
    display: block;
    height: var(--pf-h) !important;
    margin: 0 !important;
    vertical-align: top;
}
.prod-form .pf-field .select2-container.select2-container--default .select2-selection--single,
.prod-form .pf-table .select2-container.select2-container--default .select2-selection--single,
.prod-form .pf-field .select2-container .select2-selection,
.prod-form .pf-table .select2-container .select2-selection {
    box-sizing: border-box !important;
    height: var(--pf-h) !important;
    min-height: var(--pf-h) !important;
    max-height: var(--pf-h) !important;
    border-width: 1px !important;
}
.prod-form .form-control {
    box-sizing: border-box !important;
    border-width: 1px !important;
    outline: none !important;
}
.prod-form .pf-table th.num-col { padding-right: 10px !important; }
/* Labour cost: shift column fixed, the four number columns share the rest */
.prod-form #labour-costTable th:first-child { width: 320px; }
.prod-form #labour-costTable th.num-col { width: auto; }
</style>
<style>
/* Production Cost tab: room for the component name, compact numbers */
.prod-form .pf-table.pf-cost th:nth-child(1) { width: auto; }
.prod-form .pf-table.pf-cost th:nth-child(2) { width: 120px; }
.prod-form .pf-table.pf-cost th:nth-child(3) { width: 70px; }
.prod-form .pf-table.pf-cost th:nth-child(4) { width: 100px; }
.prod-form .pf-table.pf-cost th:nth-child(5) { width: 95px; }
.prod-form .pf-table.pf-cost th:nth-child(6) { width: 110px; }
.prod-form .pf-table.pf-cost th:nth-child(7) { width: 125px; }
.prod-form .pf-table.pf-cost th:nth-child(8) { width: 28%; }
.prod-form .pf-table.pf-cost td:nth-child(8) { font-size: 11.5px !important; color: #6b7280 !important; line-height: 1.35; }
/* ── View page extras (read-only) ── */
.prod-form.pf-view .form-control { background-color: var(--pf-readonly) !important; }
.prod-form .pf-title { display:flex; align-items:center; gap:10px; flex-wrap:wrap; }
.prod-form .pf-title h4 { margin:0; }
.prod-form .pf-status {
    display:inline-block; padding:3px 11px; border-radius:999px;
    font-size:11px; font-weight:700; letter-spacing:.03em; text-transform:uppercase;
}
.prod-form .pf-status.s-0 { background:#fde8ec; color:#be123c; }
.prod-form .pf-status.s-1 { background:#fff4dc; color:#a16207; }
.prod-form .pf-status.s-2 { background:#dcfce7; color:#15803d; }
.prod-form .pf-status.s-5 { background:#e0f2fe; color:#0369a1; }
.prod-form .pf-sub { font-size:12px; color:var(--pf-muted); }
.prod-form .pf-summary {
    display:grid; grid-template-columns:repeat(4, minmax(0,1fr)); gap:12px; margin-bottom:16px;
}
@media (max-width: 767px) { .prod-form .pf-summary { grid-template-columns:repeat(2, minmax(0,1fr)); } }
.prod-form .pf-kpi {
    border:1px solid var(--pf-line); border-radius:10px; padding:10px 14px; background:#fff;
}
.prod-form .pf-kpi .k { font-size:11px; font-weight:600; letter-spacing:.04em; text-transform:uppercase; color:var(--pf-muted); }
.prod-form .pf-kpi .v { font-size:18px; font-weight:700; font-variant-numeric:tabular-nums; margin-top:2px; }
.prod-form .pf-kpi .v small { font-size:12px; font-weight:500; color:var(--pf-muted); }
.prod-form .pf-table td.diff-up   { color:#be123c; font-weight:600; }
.prod-form .pf-table td.diff-down { color:#15803d; font-weight:600; }
.prod-form .pf-table tbody td { white-space: normal !important; word-break: break-word; }
.prod-form .pf-table th.col-batch  { width: 150px; }
.prod-form .pf-table th.col-expiry { width: 120px; }
.prod-form .pf-table th.col-qty    { width: 110px; }
.prod-form .pf-empty { padding:18px; text-align:center; color:var(--pf-muted); font-size:13px; }
.prod-form .pf-dl { display:grid; grid-template-columns:180px 1fr; gap:8px 16px; margin-top:14px; font-size:13px; }
.prod-form .pf-dl dt { color:var(--pf-muted); font-weight:600; font-size:12px; text-transform:uppercase; letter-spacing:.04em; }
.prod-form .pf-dl dd { margin:0; }
.prod-form .pf-table td.pf-in  { color:#15803d; font-weight:600; }
.prod-form .pf-table td.pf-out { color:#be123c; font-weight:600; }
</style>
@php
    $statusLabels = [0 => 'Cancelled', 1 => 'Pending', 2 => 'Confirmed', 5 => 'Awaiting Approval'];
    $st = (int) $production->status;
    $productMap = $products;
    $unitName = fn($id) => optional($units->get($id))->name ?? '';
    $qtyFmt = fn($v) => number_format((float) $v, 3);
    $costTotal = collect($productionCosts)->sum('total_cost');
    // Damaged units don't carry cost: component cost is shared by qty, the good share is the production cost
    $dmgQty   = (float) ($production->damaged_quantity ?? 0);
    $goodQty  = (float) $production->quantity;
    $goodEst  = ($dmgQty > 0 && ($goodQty + $dmgQty) > 0) ? round($costTotal * $goodQty / ($goodQty + $dmgQty), $decimals) : $costTotal;
    $materialCost = $st === 2 && (float) $production->production_cost > 0 ? (float) $production->production_cost : $goodEst;
    $damageCostShown = $st === 2 ? (float) ($production->damage_cost ?? 0) : round($costTotal - $goodEst, $decimals);
    $unitCost = (float) $production->quantity > 0 ? $materialCost / (float) $production->quantity : 0;
    $hasApproval = $production->approver_id || $production->approval_reason || $production->approval_remarks || $production->rejection_reason;
@endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Production {{ $production->invoice_no }}</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body prod-form pf-view">
                    <div class="row" style="margin-bottom:12px;">
                        <div class="col-8">
                            <div class="pf-title">
                                
                                <span class="pf-status s-{{ $st }}">{{ $statusLabels[$st] ?? 'Status ' . $st }}</span>
                            </div>
                            <div class="pf-sub">
                                Created {{ sys_date($production->created_at) }}@if($createdBy) by {{ $createdBy }}@endif
                            </div>
                        </div>
                        <div class="col-4 heading" style="text-align:end;">
                            @if(in_array($st, [1]))
                                <a href="{{ route('production.edit', $production->id) }}" class="btn btn-sm btn-primary" style="margin-right:6px;"><i class="mdi mdi-check-circle-outline"></i> Confirm</a>
                            @endif
                            @include('partials.back-link', ['url' => url('list/production')])
                        </div>
                    </div>

                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul style="margin:0;">
                                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                            </ul>
                        </div>
                    @endif

                    {{-- Header — same fields and layout as the confirm page --}}
                    <div class="pf-header">
                        <div class="pf-grid">
                            <div class="pf-field span-6 pf-wide">
                                <label>Product</label>
                                <input type="text" class="form-control" value="{{ optional($productMap->get($production->product_id))->name }}" readonly />
                            </div>
                            <div class="pf-field span-1">
                                <label>Unit</label>
                                <input type="text" class="form-control" value="{{ $unitName($production->unit) }}" readonly />
                            </div>
                            <div class="pf-field span-2">
                                <label>BOM No</label>
                                <input type="text" class="form-control" value="{{ $bomNo }}" readonly />
                            </div>
                            <div class="pf-field span-2">
                                <label>Workcenter</label>
                                <input type="text" class="form-control" value="{{ $production->workcenterr->name ?? '' }}" readonly />
                            </div>
                            <div class="pf-field span-1">
                                <label>Shift</label>
                                <input type="text" class="form-control" value="{{ $production->shiftt->name ?? '' }}" readonly />
                            </div>
                            <div class="pf-field span-2">
                                <label>Location</label>
                                <input type="text" class="form-control" value="{{ $production->warehousee->name ?? 'N/A' }}" readonly />
                            </div>
                            <div class="pf-field span-2">
                                <label>Created Date</label>
                                <input type="text" class="form-control" value="{{ sys_date($production->created_at) }}" readonly />
                            </div>
                            <div class="pf-field span-2">
                                <label>Prod Date</label>
                                <input type="text" class="form-control pf-highlight" value="{{ $production->in_date ? sys_date($production->in_date) : '' }}" readonly />
                            </div>
                            <div class="pf-field span-1">
                                <label>Good Qty</label>
                                <input type="text" class="form-control" value="{{ $production->quantity }}" readonly style="text-align:right;" />
                            </div>
                            <div class="pf-field span-1">
                                <label title="{{ $production->damage_warehouse_id ? 'Damage warehouse: ' . ($warehouseNames[$production->damage_warehouse_id] ?? '') : '' }}">Damaged</label>
                                <input type="text" class="form-control" value="{{ (float) ($production->damaged_quantity ?? 0) }}" readonly style="text-align:right;{{ (float) ($production->damaged_quantity ?? 0) > 0 ? 'color:#be123c;font-weight:600;' : '' }}" />
                            </div>
                            <div class="pf-field span-2">
                                <label>PR No</label>
                                <input type="text" class="form-control" value="{{ $production->invoice_no }}" readonly />
                            </div>
                            <div class="pf-field span-2">
                                <label>Expiry</label>
                                <input type="text" class="form-control" value="{{ $production->expiry_date ? sys_date($production->expiry_date) : '' }}" readonly />
                            </div>
                            @if(!empty($production->original_prod_date) || !empty($production->original_batch_no))
                                {{-- manual label values: prod date / expiry / batch shown are the label ones (also stock) --}}
                                <div class="pf-field span-2">
                                    <label title="Batch on the label and in stock">Batch</label>
                                    <input type="text" class="form-control pf-highlight" value="{{ $production->batch_no }}" readonly />
                                </div>
                                <div class="pf-field span-4">
                                    <label title="System values before the manual label values — for reference only">Original prod date / expiry / batch</label>
                                    <input type="text" class="form-control" value="{{ $production->original_prod_date ? sys_date($production->original_prod_date) : '' }} · {{ $production->original_expiry_date ? sys_date($production->original_expiry_date) : '' }} · {{ $production->original_batch_no }}" readonly />
                                </div>
                            @endif
                            @if(!empty($production->late_adjustment_id))
                                <div class="pf-field span-3">
                                    <label title="Entered after its shift was closed (Production Adjustment)">Late production for</label>
                                    <input type="text" class="form-control pf-highlight" value="{{ $production->late_shift_date ? sys_date($production->late_shift_date) . ' · ' : '' }}{{ $adjustmentShift }}" readonly />
                                </div>
                            @endif
                            @if(!empty($production->early_adjustment_id))
                                <div class="pf-field span-3">
                                    <label title="Confirmed before End Shift with fixed shift-item quantities (Production Adjustment)">Early confirmed in</label>
                                    <input type="text" class="form-control pf-highlight" value="{{ $production->early_shift_date ? sys_date($production->early_shift_date) . ' · ' : '' }}{{ $adjustmentShift }}{{ (int) ($production->early_pending ?? 0) === 1 ? ' (End Shift pending)' : '' }}" readonly />
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Cost summary --}}
                    <div class="pf-summary">
                        <div class="pf-kpi">
                            <div class="k">{{ $st === 2 ? 'Production Cost' : 'Estimated Cost' }}</div>
                            <div class="v">{{ number_format($materialCost, $decimals) }}</div>
                            @if($damageCostShown > 0)<div class="pf-sub">excl. damaged {{ number_format($damageCostShown, $decimals) }}</div>@endif
                        </div>
                        <div class="pf-kpi">
                            <div class="k">Labour Cost</div>
                            <div class="v">{{ number_format((float) $production->labor_cost, $decimals) }}</div>
                        </div>
                        <div class="pf-kpi">
                            <div class="k">Unit Cost</div>
                            <div class="v">{{ number_format($unitCost, 4) }} <small>/ {{ $unitName($production->unit) }}</small></div>
                        </div>
                        <div class="pf-kpi">
                            <div class="k">Components / By-products</div>
                            <div class="v">{{ $production->detail->count() }} <small>/</small> {{ $production->bydetail->count() }}</div>
                        </div>
                    </div>

                    <ul class="nav nav-tabs" role="tablist">
                        <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#v-components" role="tab">Components</a></li>
                        <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#v-by-products" role="tab">By-products</a></li>
                        <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#v-labour" role="tab">Labour Cost</a></li>
                        <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#v-cost" role="tab">Production Cost</a></li>
                        <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#v-stock" role="tab">{{ $isConfirmed ? 'Stock Movements' : 'Stock Consumption' }}</a></li>
                        @if($isConfirmed)
                            <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#v-gl" role="tab">Accounting</a></li>
                        @endif
                        @if($hasApproval)
                            <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#v-approval" role="tab">Approval</a></li>
                        @endif
                        @if(isset($adjustments) && $adjustments->isNotEmpty())
                            <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#v-adjustments" role="tab">Adjustments ({{ $adjustments->count() }})</a></li>
                        @endif
                    </ul>

                    <div class="tab-content">
                        {{-- Components --}}
                        <div class="tab-pane fade show active" id="v-components" role="tabpanel">
                            <table class="table pf-table">
                                <thead>
                                    <tr>
                                        <th>Component</th>
                                        <th class="col-type">Type</th>
                                        <th class="col-unit">Unit</th>
                                        <th class="num-col">To Consume</th>
                                        <th class="num-col">Actual</th>
                                        <th class="num-col">Difference</th>
                                    </tr>
                                </thead>
                                <tbody>
                                @forelse($production->detail as $d)
                                    @php $diff = (float) $d->bom_actual_quantity - (float) $d->bom_quantity; @endphp
                                    <tr>
                                        <td>{{ optional($productMap->get($d->bom_product_id))->name }}</td>
                                        <td><span class="badge">{{ optional($productMap->get($d->bom_product_id))->product_type ?? '-' }}</span></td>
                                        <td>{{ $unitName($d->bom_unit) }}</td>
                                        <td class="num-col">{{ $qtyFmt($d->bom_quantity) }}</td>
                                        <td class="num-col">{{ $qtyFmt($d->bom_actual_quantity) }}</td>
                                        <td class="num-col {{ $diff > 0.0005 ? 'diff-up' : ($diff < -0.0005 ? 'diff-down' : '') }}">{{ abs($diff) < 0.0005 ? '—' : ($diff > 0 ? '+' : '') . $qtyFmt($diff) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="pf-empty">No components</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>

                        {{-- By-products --}}
                        <div class="tab-pane fade" id="v-by-products" role="tabpanel">
                            <table class="table pf-table">
                                <thead>
                                    <tr>
                                        <th>By-products</th>
                                        <th class="col-type">Type</th>
                                        <th class="col-unit">Unit</th>
                                        <th class="num-col">Expected</th>
                                        <th class="num-col">Actual</th>
                                        <th class="num-col">Difference</th>
                                    </tr>
                                </thead>
                                <tbody>
                                @forelse($production->bydetail as $b)
                                    @php $diff = (float) $b->by_actual_quantity - (float) $b->by_quantity; @endphp
                                    <tr>
                                        <td>{{ optional($productMap->get($b->by_product_id))->name }}</td>
                                        <td><span class="badge">{{ optional($productMap->get($b->by_product_id))->product_type ?? '-' }}</span></td>
                                        <td>{{ $unitName($b->by_unit) }}</td>
                                        <td class="num-col">{{ $qtyFmt($b->by_quantity) }}</td>
                                        <td class="num-col">{{ $qtyFmt($b->by_actual_quantity) }}</td>
                                        <td class="num-col">{{ abs($diff) < 0.0005 ? '—' : ($diff > 0 ? '+' : '') . $qtyFmt($diff) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="pf-empty">No by-products</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>

                        {{-- Labour --}}
                        <div class="tab-pane fade" id="v-labour" role="tabpanel">
                            <table class="table pf-table" id="labour-costTable">
                                <thead>
                                    <tr>
                                        <th>Shift</th>
                                        <th class="num-col">No of Labours</th>
                                        <th class="num-col">Shift Hours</th>
                                        <th class="num-col">Labour Hour Cost</th>
                                        <th class="num-col">Labour Cost</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>{{ $production->shiftt->name ?? '' }}</td>
                                        <td class="num-col">{{ $production->no_of_labourse }}</td>
                                        <td class="num-col">{{ $production->shift_hours }}</td>
                                        <td class="num-col">{{ number_format((float) $production->labor_hour_cost, $decimals) }}</td>
                                        <td class="num-col">{{ number_format((float) $production->labor_cost, $decimals) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        {{-- Production cost --}}
                        <div class="tab-pane fade" id="v-cost" role="tabpanel">
                            <table class="table pf-table pf-cost">
                                <thead>
                                    <tr>
                                        <th>Component</th>
                                        <th class="col-type">Type</th>
                                        <th class="col-unit">Unit</th>
                                        <th class="num-col">Quantity</th>
                                        <th class="num-col">Unit Cost</th>
                                        <th class="num-col">Cost</th>
                                        <th>Source</th>
                                        <th>Source Reference</th>
                                    </tr>
                                </thead>
                                <tbody>
                                @forelse($productionCosts as $row)
                                    <tr>
                                        <td>{{ $row['product_name'] }}</td>
                                        <td><span class="badge">{{ optional($productMap->get($row['product_id']))->product_type ?? '-' }}</span></td>
                                        <td>{{ $row['unit_name'] }}</td>
                                        <td class="num-col">{{ $qtyFmt($row['qty']) }}</td>
                                        <td class="num-col">{{ $row['unit_cost'] > 0 ? number_format($row['unit_cost'], abs(round(round((float) $row['unit_cost'], (int) ($decimals ?? 2)) * (float) $row['qty'], (int) ($decimals ?? 2)) - (float) $row['total_cost']) >= 0.005 ? 4 : (int) ($decimals ?? 2)) : 'N/A' }}</td>
                                        <td class="num-col">{{ $row['total_cost'] > 0 ? number_format($row['total_cost'], $decimals) : 'N/A' }}</td>
                                        <td><span class="badge bg-info">{{ $row['source'] }}</span></td>
                                        <td style="font-size:12px;color:#6b7280;">{{ $row['source_ref'] }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="8" class="pf-empty">No cost rows</td></tr>
                                @endforelse
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <th colspan="5" style="text-align:right;">Total Cost</th>
                                        <th style="text-align:right;">{{ number_format($costTotal, $decimals) }}</th>
                                        <th colspan="2" style="font-weight:500;color:#6b7280;font-size:12px;">{{ $isConfirmed ? 'As recorded at confirmation' : 'Estimate — not yet confirmed' }}</th>
                                    </tr>
                                    @if($damageCostShown > 0)
                                        <tr>
                                            <th colspan="5" style="text-align:right;font-weight:500;">Less: damaged {{ rtrim(rtrim(number_format($dmgQty, 3), '0'), '.') }} (to damage warehouse)</th>
                                            <th style="text-align:right;font-weight:500;color:#be123c;">-{{ number_format($damageCostShown, $decimals) }}</th>
                                            <th colspan="2"></th>
                                        </tr>
                                        <tr>
                                            <th colspan="5" style="text-align:right;">Production Cost ({{ rtrim(rtrim(number_format($goodQty, 3), '0'), '.') }} good)</th>
                                            <th style="text-align:right;">{{ number_format($materialCost, $decimals) }}</th>
                                            <th colspan="2"></th>
                                        </tr>
                                    @endif
                                </tfoot>
                            </table>
                        </div>

                        {{-- Stock --}}
                        <div class="tab-pane fade" id="v-stock" role="tabpanel">
                            @if($isConfirmed)
                                <table class="table pf-table">
                                    <thead>
                                        <tr>
                                            <th>Item</th>
                                            <th class="col-type">Type</th>
                                            <th class="col-unit">Unit</th>
                                            <th style="width:150px;">Warehouse</th>
                                            <th class="col-batch">Batch</th>
                                            <th class="col-expiry">Expiry</th>
                                            <th class="num-col col-qty">In</th>
                                            <th class="num-col col-qty">Out</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    @forelse($stockMovements as $m)
                                        <tr>
                                            <td>{{ optional($productMap->get($m->item_id))->name }}</td>
                                            <td><span class="badge">{{ optional($productMap->get($m->item_id))->product_type ?? '-' }}</span></td>
                                            <td>{{ $unitName($m->unit) }}</td>
                                            <td>{{ $warehouseNames[$m->warehouse_id] ?? '' }}</td>
                                            <td>{{ $m->batch_code ?: '-' }}</td>
                                            <td>{{ $m->expiry ? sys_date($m->expiry) : '-' }}</td>
                                            <td class="num-col pf-in">{{ (float) $m->in_qty > 0 ? $qtyFmt($m->in_qty) : '' }}</td>
                                            <td class="num-col pf-out">{{ (float) $m->out_qty > 0 ? $qtyFmt($m->out_qty) : '' }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="8" class="pf-empty">No stock movements recorded</td></tr>
                                    @endforelse
                                    </tbody>
                                </table>
                            @else
                                {{-- (2026-11-27) selected batches are shown as selected; the rest is oldest first --}}
                                @php $anySel = collect($fifoPreview)->contains(fn ($r) => !empty($r['selected'])); $anyAuto = collect($fifoPreview)->contains(fn ($r) => empty($r['selected'])); @endphp
                                <div style="font-size:12px;color:#6b7280;margin:0 0 8px">
                                    @if($anySel)<span style="background:#eef2ff;color:#3730a3;border-radius:999px;padding:1px 8px;font-weight:700">Selected</span> batches chosen for this production @if($anyAuto)· the other components: oldest batch first @endif
                                    @else No batches were selected: the oldest batches will be used. @endif
                                </div>
                                <table class="table pf-table">
                                    <thead>
                                        <tr>
                                            <th>Component</th>
                                            <th class="col-type">Type</th>
                                            <th class="col-unit">Unit</th>
                                            <th class="col-batch">Batch</th>
                                            <th class="col-expiry">Expiry</th>
                                            <th class="num-col col-qty">Available Qty</th>
                                            <th class="num-col col-qty">Will Consume</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    @php $anyFifo = false; @endphp
                                    @foreach($fifoPreview as $row)
                                        @if($row['available'] > 0 || $row['consume'] > 0)
                                            @php $anyFifo = true; @endphp
                                            <tr>
                                                <td>{{ $row['product_name'] }}</td>
                                                <td><span class="badge">{{ optional($productMap->get($row['product_id'] ?? 0))->product_type ?? '-' }}</span></td>
                                                <td>{{ $row['unit_name'] ?? '' }}</td>
                                                <td>{{ $row['batch'] ?: '-' }}@if(!empty($row['selected'])) <span style="background:#eef2ff;color:#3730a3;border-radius:999px;padding:0 7px;font-size:10px;font-weight:700">selected</span>@endif</td>
                                                <td>{{ $row['expiry'] ? sys_date($row['expiry']) : '-' }}</td>
                                                <td class="num-col {{ $row['available'] <= 0 || (!empty($row['selected']) && $row['available'] + 0.0005 < $row['consume']) ? 'pf-out' : '' }}">{{ $row['available'] > 0 ? $qtyFmt($row['available']) : 'No stock' }}</td>
                                                <td class="num-col pf-out">{{ $qtyFmt($row['consume']) }}</td>
                                            </tr>
                                        @endif
                                    @endforeach
                                    @if(!$anyFifo)
                                        <tr><td colspan="7" class="pf-empty">Nothing to consume</td></tr>
                                    @endif
                                    </tbody>
                                </table>
                            @endif
                        </div>

                        {{-- Accounting --}}
                        @if($isConfirmed)
                            <div class="tab-pane fade" id="v-gl" role="tabpanel">
                                <table class="table pf-table">
                                    <thead>
                                        <tr>
                                            <th style="width:260px;">Account</th>
                                            <th>Description</th>
                                            <th class="num-col">Debit</th>
                                            <th class="num-col">Credit</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    @forelse($glEntries as $g)
                                        <tr>
                                            <td>{{ $g->account_name ?? '—' }}</td>
                                            <td style="font-size:12px;">{{ $g->description }}</td>
                                            <td class="num-col">{{ (float) $g->dr > 0 ? number_format((float) $g->dr, $decimals) : '' }}</td>
                                            <td class="num-col">{{ (float) $g->cr > 0 ? number_format((float) $g->cr, $decimals) : '' }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="pf-empty">No GL entries posted for this production</td></tr>
                                    @endforelse
                                    </tbody>
                                    @if($glEntries->isNotEmpty())
                                        @php $glDr = $glEntries->sum('dr'); $glCr = $glEntries->sum('cr'); @endphp
                                        <tfoot>
                                            <tr>
                                                <th colspan="2" style="text-align:right;">Total
                                                    @if(abs($glDr - $glCr) > 0.01)<span class="pf-status s-0" style="margin-left:6px;">Not balanced</span>@endif
                                                </th>
                                                <th style="text-align:right;">{{ number_format($glDr, $decimals) }}</th>
                                                <th style="text-align:right;">{{ number_format($glCr, $decimals) }}</th>
                                            </tr>
                                        </tfoot>
                                    @endif
                                </table>
                            </div>
                        @endif

                        {{-- Approval --}}
                        @if($hasApproval)
                            <div class="tab-pane fade" id="v-approval" role="tabpanel">
                                <dl class="pf-dl">
                                    <dt>Approver</dt><dd>{{ $approver ?? '—' }}</dd>
                                    @if($production->approval_reason)
                                        <dt>Sent for approval</dt><dd>{{ $production->approval_reason }}</dd>
                                    @endif
                                    @if($production->approval_remarks)
                                        <dt>Approval remarks</dt><dd>{{ $production->approval_remarks }}</dd>
                                    @endif
                                    @if($production->rejection_reason)
                                        <dt>Rejected</dt>
                                        <dd>{{ $production->rejection_reason }}@if($production->rejected_on) <span class="pf-sub">· {{ sys_date($production->rejected_on) }}</span>@endif</dd>
                                    @endif
                                </dl>
                            </div>
                        @endif

                        {{-- Production Adjustments --}}
                        @if(isset($adjustments) && $adjustments->isNotEmpty())
                            @php
                                $paTypes  = ['early' => 'Early confirm', 'late' => 'Late production', 'correction' => 'Quantity correction', 'correction_nostock' => 'Correction without stock'];
                                $paStatus = [0 => 'Cancelled', 1 => 'Draft', 2 => 'Posted'];
                            @endphp
                            <div class="tab-pane fade" id="v-adjustments" role="tabpanel">
                                @foreach($adjustments as $pa)
                                    <div class="pf-toolbar" style="margin:{{ $loop->first ? '0' : '16px' }} 0 6px;">
                                        <div>
                                            <strong>
                                                @if($canOpenAdjustments)
                                                    <a href="{{ route('production.adjustment.view', $pa->id) }}">{{ $pa->adjustment_no }}</a>
                                                @else
                                                    {{ $pa->adjustment_no }}
                                                @endif
                                            </strong>
                                            · {{ $paTypes[$pa->type] ?? $pa->type }} · {{ sys_date($pa->adjustment_date) }}
                                            <span class="pf-status s-{{ (int) $pa->status }}" style="margin-left:6px;">{{ $paStatus[(int) $pa->status] ?? '' }}</span>
                                            <div class="pf-sub">{{ $pa->reason }}@if((int) $pa->status === 0 && $pa->cancel_reason) · Cancelled: {{ $pa->cancel_reason }}@endif</div>
                                        </div>
                                        @if(in_array($pa->type, ['correction', 'correction_nostock']) && (int) $pa->status === 2)
                                            <div class="pf-sub">Cost before {{ number_format((float) $pa->total_value, $decimals) }} · recalculation: {{ $pa->cascade_status ?? '—' }}</div>
                                        @endif
                                    </div>
                                    @php $lines = $adjustmentItems->get($pa->id, collect())->filter(fn ($i) => $pa->type === 'early' || (float) $i->diff_qty != 0 || (int) ($i->new_unit_id ?: $i->unit_id) !== (int) $i->unit_id); @endphp
                                    @if($lines->isNotEmpty())
                                        <table class="table pf-table">
                                            <thead>
                                                <tr>
                                                    <th style="width:110px;">Line</th>
                                                    <th>Item</th>
                                                    <th class="col-unit">Unit</th>
                                                    <th class="num-col">{{ $pa->type === 'early' ? 'Before' : 'Recorded' }}</th>
                                                    <th class="num-col">{{ $pa->type === 'early' ? 'Fixed' : 'Correct' }}</th>
                                                    <th class="num-col">Difference</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                            @foreach($lines as $i)
                                                <tr>
                                                    <td>{{ ['product' => 'Produced', 'component' => 'Component', 'byproduct' => 'By-product'][$i->line_type] ?? $i->line_type }}</td>
                                                    <td>{{ $adjustmentNames[$i->item_id] ?? ('#' . $i->item_id) }}</td>
                                                    <td>{{ $adjustmentUnits[$i->unit_id] ?? '' }}@if($i->new_unit_id && (int) $i->new_unit_id !== (int) $i->unit_id) → {{ $adjustmentUnits[$i->new_unit_id] ?? '' }}@endif</td>
                                                    <td class="num-col">{{ number_format((float) $i->old_qty, 3) }}</td>
                                                    <td class="num-col">{{ number_format((float) $i->new_qty, 3) }}</td>
                                                    <td class="num-col">{{ number_format((float) $i->diff_qty, 3) }}</td>
                                                </tr>
                                            @endforeach
                                            </tbody>
                                        </table>
                                    @elseif($pa->type === 'late')
                                        <div class="pf-note">This production was entered late for a closed shift. Shift items the shift's other productions already used were not taken from stock again.</div>
                                    @endif
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
