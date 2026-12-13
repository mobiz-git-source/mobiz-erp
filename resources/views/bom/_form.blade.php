{{-- BOM create / edit form. Expects: $products, $workCenter, $warehouseLocations, optional $bom, $usedBy --}}
@php
    $bom    = $bom ?? null;
    $isEdit = (bool) $bom;

    // Rows: old input after a failed save, else the saved BOM, else one blank component row.
    $rowsFrom = function ($pfx, $saved) {
        if (is_array(old($pfx . '_product_id'))) {
            $rows = [];
            foreach (old($pfx . '_product_id') as $k => $pid) {
                $rows[] = ['pid' => $pid, 'unit' => old($pfx . '_unit')[$k] ?? null, 'qty' => old($pfx . '_quantity')[$k] ?? ''];
            }
            return $rows;
        }
        return $saved;
    };
    $compRows = $rowsFrom('bom', $bom ? $bom->bomdetail->map(fn ($d) => ['pid' => $d->bom_product_id, 'unit' => $d->bom_unit, 'qty' => $d->bom_quantity + 0])->all() : [['pid' => null, 'unit' => null, 'qty' => 1]]);
    $byRows   = $rowsFrom('by',  $bom ? $bom->bydetail->map(fn ($d) => ['pid' => $d->by_product_id, 'unit' => $d->by_unit, 'qty' => $d->by_quantity + 0])->all() : []);
    if (!$compRows) $compRows = [['pid' => null, 'unit' => null, 'qty' => 1]];

    $hdrProduct = old('product_id', $bom->product_id ?? null);
    $hdrUnit    = old('unit', $bom->unit ?? null);
    $hdrQty     = old('quantity', $bom && (float) $bom->quantity > 0 ? (float) $bom->quantity + 0 : 1);
    $hdrWc      = old('work_center', $bom->work_center ?? null);
    $hdrArea    = old('production_area', $bom->production_area ?? null);

    // Units for every product already on the form — one query.
    $unitMap = [];
    $ids = array_filter(array_merge([$hdrProduct], array_column($compRows, 'pid'), array_column($byRows, 'pid')));
    if ($ids) {
        \App\Models\ProductDetail::store()->whereIn('product_id', $ids)
            ->join('units', 'units.id', '=', 'product_detail.unit')
            ->select('product_detail.product_id', 'units.id', 'units.name', 'units.is_packing_unit')
            ->groupBy('product_detail.product_id', 'units.id', 'units.name', 'units.is_packing_unit')
            ->orderBy('units.name')->get()
            ->each(function ($r) use (&$unitMap) { $unitMap[$r->product_id][] = $r; });
    }
    $isPackWc = fn ($c) => in_array(strtolower((string) $c->is_packing), ['yes', '1'], true);
@endphp

<style>
    .bomf .pf-grid { grid-template-columns: 2fr 1.3fr 0.8fr 1fr 1.2fr 0.8fr; }
    .bomf .hq input { text-align:right; font-weight:600; }
    .bomf .per { display:block; font-size:11px; color:#64748b; text-align:right; margin-top:2px; min-height:14px; font-variant-numeric:tabular-nums; }
    .bomf .hq-note { font-size:12px; color:#475569; margin-top:8px; }
    .bomf .hq-note b { color:#0f172a; }
    .bomf .sec { margin-top:14px; border:1px solid #e2e8f0; border-radius:10px; background:#fff; }
    .bomf .sec-h { display:flex; align-items:center; justify-content:space-between; gap:8px; padding:9px 12px; border-bottom:1px solid #e2e8f0; background:#f8fafc; border-radius:10px 10px 0 0; }
    .bomf .sec-h h6 { margin:0; font-size:13px; font-weight:700; color:#0f172a; }
    .bomf .sec-h .cnt { font-weight:500; color:#64748b; margin-left:6px; }
    .bomf .sec.req { border-color:#fdba74; }
    .bomf .sec.req .sec-h { background:#fff7ed; }
    .bomf .pf-table { margin:0; table-layout:fixed; }
    .bomf .pf-table th:nth-child(1) { width:40px; }
    .bomf .pf-table th:nth-child(3) { width:170px; }
    .bomf .pf-table th:nth-child(4) { width:150px; }
    .bomf .pf-table th:nth-child(5) { width:48px; }
    .bomf .pf-table td { vertical-align:middle; }
    .bomf .pf-table td input.qty { text-align:right; }
    .bomf .empty td { color:#94a3b8; text-align:center; padding:14px; }
    .bomf .note { font-size:12px; padding:7px 10px; border-radius:6px; margin-top:6px; display:none; }
    .bomf .note.show { display:block; }
    .bomf .note.warn { background:#fff7ed; color:#9a3412; border:1px solid #fed7aa; }
    .bomf .note.info { background:#eff6ff; color:#1e40af; border:1px solid #bfdbfe; }
    .bomf .note.err  { background:#fef2f2; color:#991b1b; border:1px solid #fecaca; }
    .bomf .select2-container .select2-selection--single { height:31px; border:1px solid #cbd5e1; border-radius:6px; }
    .bomf .select2-container--default .select2-selection--single .select2-selection__rendered { line-height:29px; font-size:13px; }
    .bomf .select2-container--default .select2-selection--single .select2-selection__arrow { height:29px; }
    .bomf .footer { display:flex; justify-content:flex-end; gap:8px; margin-top:14px; }
    @media (max-width: 900px) { .bomf .pf-grid { grid-template-columns: 1fr 1fr; } }
    @media (max-width: 560px) { .bomf .pf-grid { grid-template-columns: 1fr; } .bomf .pf-table th:nth-child(3){width:110px;} .bomf .pf-table th:nth-child(4){width:80px;} }
</style>

<div class="pf-toolbar">
    <div>
        <h4 class="card-title" style="margin:0;">{{ $isEdit ? 'Edit BOM ' . $bom->invoice_no : 'New bill of materials' }}</h4>
        <div class="pf-sub">Enter what goes into the quantity made — for example the components of one 50 KG batch.</div>
    </div>
    @include('partials.back-link', ['url' => url('bom/list')])
</div>

@if ($errors->any())
    <div class="alert alert-danger" style="margin-bottom:12px;">
        @foreach (array_unique($errors->all()) as $error)<div>{{ $error }}</div>@endforeach
    </div>
@endif
@if (session('error'))<div class="alert alert-danger" style="margin-bottom:12px;">{{ session('error') }}</div>@endif
@if ($isEdit && !empty($areaProblem))
    <div class="alert alert-danger" style="margin-bottom:12px;"><i class="mdi mdi-map-marker-off-outline"></i> <strong>No production area.</strong> {{ $areaProblem }} Pick it below and update the BOM.</div>
@endif
@if ($isEdit && !empty($unitProblem))
    <div class="alert alert-danger" style="margin-bottom:12px;"><i class="mdi mdi-block-helper"></i> <strong>Wrong unit.</strong> {{ $unitProblem }}
        Pick a packing unit below (set it up on the product first if it is missing) and update the BOM — remember the quantities are for the quantity made in the new unit.</div>
@endif
@if ($isEdit && ($usedBy ?? 0))
    <div class="pf-warn" style="margin:0 0 12px;"><i class="mdi mdi-information-outline"></i>
        {{ $usedBy }} pending production{{ $usedBy === 1 ? '' : 's' }} use{{ $usedBy === 1 ? 's' : '' }} this BOM. Changes apply to new productions only — existing ones keep their own components.</div>
@endif

<form id="bomForm" class="bomf" method="POST" action="{{ $isEdit ? route('bom.update', $bom->id) : url('bom-store') }}" novalidate>
    @csrf
    @if($isEdit) @method('PUT') @endif
    <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

    <div class="pf-header">
        <div class="pf-grid">
            <div class="pf-field">
                <label>Product made <span style="color:#dc2626">*</span></label>
                <select name="product_id" id="product_id" class="form-control form-control-sm bom-s2">
                    <option value="">Select product</option>
                    @foreach($products as $p)
                        <option value="{{ $p->id }}" {{ ((string) $hdrProduct === (string) $p->id) ? 'selected' : '' }}>{{ $p->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="pf-field">
                <label>Work center <span style="color:#dc2626">*</span></label>
                <select name="work_center" id="work_center" class="form-control form-control-sm">
                    <option value="">Select work center</option>
                    @foreach($workCenter as $c)
                        @continue((int) $c->status !== 1 && (string) $hdrWc !== (string) $c->id)
                        <option value="{{ $c->id }}" data-packing="{{ $isPackWc($c) ? 1 : 0 }}" data-byreq="{{ (int) ($c->by_product_required ?? 0) }}"
                                {{ ((string) $hdrWc === (string) $c->id) ? 'selected' : '' }}>{{ $c->name }}{{ (int) $c->status !== 1 ? ' (inactive)' : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div class="pf-field">
                <label>Unit <span style="color:#dc2626">*</span></label>
                <select name="unit" id="unit" class="form-control form-control-sm">
                    <option value="">Select unit</option>
                    @foreach($unitMap[$hdrProduct] ?? [] as $u)
                        <option value="{{ $u->id }}" data-pack="{{ (int) $u->is_packing_unit }}" {{ ((string) $hdrUnit === (string) $u->id) ? 'selected' : '' }}>{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="pf-field hq">
                <label for="bomQty">Quantity made <span style="color:#dc2626">*</span></label>
                <input type="number" step="any" min="0" name="quantity" id="bomQty" class="form-control form-control-sm" value="{{ $hdrQty }}" required>
            </div>
            <div class="pf-field">
                <label>Production area <span style="color:#dc2626">*</span></label>
                <select name="production_area" id="production_area" class="form-control form-control-sm">
                    <option value="">Select area</option>
                    @foreach($warehouseLocations as $loc)
                        <option value="{{ $loc->id }}" {{ ((string) $hdrArea === (string) $loc->id) ? 'selected' : '' }}>{{ $loc->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="pf-field">
                <label>BOM no.</label>
                <input type="text" class="form-control form-control-sm" value="{{ $isEdit ? $bom->invoice_no : 'New' }}" readonly tabindex="-1">
            </div>
        </div>
        <div class="hq-note" id="hqNote"></div>
        <div class="note info" id="packNote"><i class="mdi mdi-package-variant"></i> Packing work center — only packing units are listed, and the product must be a Finished product.</div>
        <div class="note err" id="unitNote"></div>
    </div>

    @foreach(['bom' => ['Components', 'compTable', 'Add component', $compRows], 'by' => ['By-products', 'byTable', 'Add by-product', $byRows]] as $pfx => [$title, $tid, $btn, $rows])
        <div class="sec" id="{{ $pfx }}Sec">
            <div class="sec-h">
                <h6>{{ $title }} <span class="cnt" data-count-for="{{ $tid }}"></span>
                    @if($pfx === 'by')<span class="pf-pill" id="byReqPill" style="display:none; background:#ffedd5; color:#9a3412; margin-left:6px;">Mandatory for this work center</span>@endif
                </h6>
                <button type="button" class="btn btn-sm btn-outline-primary add-row" data-pfx="{{ $pfx }}" data-table="{{ $tid }}"><i class="mdi mdi-plus"></i> {{ $btn }}</button>
            </div>
            @if($pfx === 'by')<div class="note warn" id="byReqNote" style="margin:8px 12px 0;"><i class="mdi mdi-alert-outline"></i> This work center requires at least one by-product. The BOM can't be saved without one.</div>@endif
            <table class="table pf-table" id="{{ $tid }}">
                <thead><tr><th>#</th><th>Product</th><th>Unit</th><th style="text-align:right;" class="qty-h">Qty</th><th></th></tr></thead>
                <tbody>
                @foreach($rows as $r)
                    <tr class="line">
                        <td class="ln"></td>
                        <td>
                            <select name="{{ $pfx }}_product_id[]" class="form-control form-control-sm line-product">
                                <option value="{{ $r['pid'] }}" selected>{{ $r['pid'] ? ($products->firstWhere('id', $r['pid'])->name ?? 'Product #' . $r['pid']) : 'Select product' }}</option>
                            </select>
                        </td>
                        <td>
                            <select name="{{ $pfx }}_unit[]" class="form-control form-control-sm line-unit">
                                <option value="">Unit</option>
                                @foreach($unitMap[$r['pid']] ?? [] as $u)
                                    <option value="{{ $u->id }}" {{ ((string) $r['unit'] === (string) $u->id) ? 'selected' : '' }}>{{ $u->name }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td><input type="number" step="any" min="0" name="{{ $pfx }}_quantity[]" class="form-control form-control-sm qty" value="{{ $r['qty'] }}"><span class="per"></span></td>
                        <td><button type="button" class="btn btn-sm btn-outline-danger btn-sm-icon remove-row" title="Remove"><i class="mdi mdi-close"></i></button></td>
                    </tr>
                @endforeach
                <tr class="empty" style="{{ count($rows) ? 'display:none;' : '' }}"><td colspan="5">{{ $pfx === 'by' ? 'No by-products.' : 'No components.' }}</td></tr>
                </tbody>
            </table>
        </div>
    @endforeach

    <div class="footer">
        <a href="{{ url('bom/list') }}" class="btn btn-sm btn-outline-secondary">Cancel</a>
        <button type="submit" id="bomSave" class="btn btn-sm btn-primary"><i class="mdi mdi-content-save"></i> {{ $isEdit ? 'Update BOM' : 'Save BOM' }}</button>
    </div>
</form>

{{-- One copy of the product list, cloned into each line (keeps the page small). --}}
<template id="productOptions">
    <option value="">Select product</option>
    @foreach($products as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach
</template>
