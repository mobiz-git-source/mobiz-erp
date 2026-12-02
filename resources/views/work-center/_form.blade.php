@php
    $wc = $workCenter ?? null;
    $isEdit = (bool) $wc;
    $val = fn($k, $d = null) => old($k, $wc->$k ?? $d);
    $packing = in_array(strtolower((string) $val('is_packing', 'No')), ['yes', '1'], true);
    $qtyChk  = (int) $val('qty_chk_reqd_in_prod', 0) === 1;
    $byReq   = (string) $val('by_product_required', 0) === '1';
    $labQty  = (int) $val('labour_qty_required', 0) === 1;
@endphp
<style>
    .wcf .opt-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(240px,1fr)); gap:10px; margin-top:4px; }
    .wcf .opt { border:1px solid #e2e8f0; border-radius:8px; padding:10px 12px; background:#fff; display:flex; gap:10px; align-items:flex-start; cursor:pointer; }
    .wcf .opt input { margin-top:3px; }
    .wcf .opt b { display:block; font-size:13px; color:#0f172a; }
    .wcf .opt span { font-size:12px; color:#64748b; }
    .wcf .seg { display:inline-flex; border:1px solid #cbd5e1; border-radius:8px; overflow:hidden; }
    .wcf .seg label { margin:0; padding:6px 14px; font-size:13px; cursor:pointer; border-right:1px solid #cbd5e1; background:#fff; }
    .wcf .seg label:last-child { border-right:0; }
    .wcf .seg input { display:none; }
    .wcf .seg input:checked + span { font-weight:600; }
    .wcf .seg label:has(input:checked) { background:#eef2ff; color:#3730a3; }
    .wcf .seg label.mand:has(input:checked) { background:#fff7ed; color:#9a3412; }
    @media (max-width:600px){ .wcf .pf-grid { grid-template-columns:1fr !important; } }
</style>

<div class="pf-toolbar">
    <div>
        <h4 class="card-title" style="margin:0;">{{ $isEdit ? 'Edit work center' : 'New work center' }}</h4>
        <div class="pf-sub">{{ $isEdit ? $wc->name : 'Production line or process step used on BOMs and productions.' }}</div>
    </div>
    @include('partials.back-link', ['url' => route('work-center.index')])
</div>

@if ($errors->any())
    <div class="alert alert-danger" style="margin-bottom:12px;">
        @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
    </div>
@endif

<form class="wcf" method="post" action="{{ $isEdit ? route('work-center.update', $wc->id) : route('work-center.store') }}">
    @csrf
    @if($isEdit) @method('PUT') @endif

    <div class="pf-header">
        <div class="pf-grid" style="grid-template-columns:2fr 1fr;">
            <div class="pf-field">
                <label>Name <span style="color:#dc2626">*</span></label>
                <input type="text" name="name" class="form-control form-control-sm" maxlength="100" required autofocus
                       value="{{ $val('name') }}" placeholder="e.g. Bakery Line 1">
            </div>
            <div class="pf-field">
                <label>Status</label>
                <select name="status" class="form-control form-control-sm">
                    <option value="1" {{ ((string) $val('status', 1) === '1') ? 'selected' : '' }}>Active</option>
                    <option value="0" {{ ((string) $val('status', 1) === '0') ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>
        </div>
    </div>

    <div class="pf-header" style="margin-top:12px;">
        <div class="pf-field">
            <label>By-product</label>
            <div class="seg">
                <label><input type="radio" name="by_product_required" value="0" {{ (!$byReq) ? 'checked' : '' }}><span>Optional</span></label>
                <label class="mand"><input type="radio" name="by_product_required" value="1" {{ ($byReq) ? 'checked' : '' }}><span>Mandatory</span></label>
            </div>
            <div class="pf-sub" style="margin-top:6px;">
                Mandatory: a BOM can't be saved, a production can't be saved or confirmed, and an adjustment can't be posted
                for this work center unless at least one by-product is given (with quantity at confirm).
            </div>
        </div>

        <div class="opt-grid" style="margin-top:12px;">
            <label class="opt">
                <input type="checkbox" name="is_packing" value="1" {{ ($packing) ? 'checked' : '' }}>
                <div><b>Packing work center</b><span>Creates label print jobs and uses packing units for output.</span></div>
            </label>
            <label class="opt">
                <input type="checkbox" name="qty_chk_reqd_in_prod" value="1" {{ ($qtyChk) ? 'checked' : '' }}>
                <div><b>Quantity check in production</b><span>Checks the produced quantity against the components at confirm.</span></div>
            </label>
            <label class="opt">
                <input type="checkbox" name="labour_qty_required" value="1" {{ ($labQty) ? 'checked' : '' }}>
                <div><b>Labour qty (KG) required</b><span>Labour allocation asks each employee's qty in KG. Other work centers don't show it.</span></div>
            </label>
        </div>
    </div>

    <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:14px;">
        <a href="{{ route('work-center.index') }}" class="btn btn-sm btn-outline-secondary">Cancel</a>
        <button type="submit" class="btn btn-sm btn-primary"><i class="mdi mdi-content-save"></i> {{ $isEdit ? 'Update' : 'Save' }}</button>
    </div>
</form>
