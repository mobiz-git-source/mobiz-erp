{{-- Product ingredients form (create / edit). $ingredient = null on create. --}}
@php
    $isEdit    = !empty($ingredient);
    $extras    = $extras ?? collect();
    $selected  = (string) old('product_id', $productId ?? '');
    $valEn     = old('ingredient_name_en', $isEdit ? $ingredient->ingredient_name_en : '');
    $valAr     = old('ingredient_name_ar', $isEdit ? $ingredient->ingredient_name_ar : '');
    $netWeight = old('net_weight', $isEdit ? $ingredient->net_weight : '');
@endphp
<style>
    .ing-form .ing-row { border:1px solid var(--pf-line); border-radius:10px; padding:12px 14px; margin-top:12px; background:#fff; }
    .ing-form .ing-row-head { display:flex; justify-content:space-between; align-items:center; margin-bottom:8px; }
    .ing-form .ing-row-head .t { font-size:11px; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--pf-muted); }
    .ing-form .ing-grid { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
    @media (max-width: 767px) { .ing-form .ing-grid { grid-template-columns:1fr; } }
    .ing-form textarea.form-control { height:auto !important; min-height:110px; padding:8px 10px !important; line-height:1.5; resize:vertical; }
    .ing-form textarea[dir="rtl"] { text-align:right; font-family:"Segoe UI", Tahoma, Arial, sans-serif; }
    .ing-form .ing-count { font-size:11px; color:var(--pf-muted); text-align:right; margin-top:3px; }
    .ing-form .ing-label { font-size:11px; font-weight:600; letter-spacing:.04em; text-transform:uppercase; color:var(--pf-muted); margin-bottom:4px; display:block; }
    .ing-form .ing-preview { margin-top:16px; border:1px dashed #c9c8f0; border-radius:10px; padding:12px 14px; background:#fbfbff; font-size:12px; line-height:1.5; }
    .ing-form .ing-preview .t { font-size:11px; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--pf-accent); margin-bottom:6px; }
    .ing-form .ing-preview .ar { direction:rtl; text-align:right; margin-top:6px; }
</style>

<div class="pf-toolbar">
    <div>
        <h4 class="card-title" style="margin:0;">{{ $isEdit ? 'Edit Product Ingredients' : 'Add Product Ingredients' }}</h4>
        <div class="pf-sub">Printed on the product label: ingredients in English and Arabic, and the net weight.</div>
    </div>
    @include('partials.back-link', ['url' => route('product-ingredients.index'), 'label' => 'Ingredients'])
</div>

@if(session('success'))<div class="pf-ok" style="margin:0 0 12px;">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
@if(session('info'))<div class="pf-warn" style="margin:0 0 12px;">{{ session('info') }}</div>@endif
@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<form method="POST" action="{{ $isEdit ? route('product-ingredients.update', $ingredient->id) : route('product-ingredients.store') }}" id="ingForm">
    @csrf
    @if($isEdit) @method('PUT') @endif
    <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">

    <div class="pf-header">
        <div class="pf-grid">
            <div class="pf-field span-6 pf-wide">
                <label class="required">Product (finished)</label>
                <select name="product_id" id="ingProduct" class="form-control" required>
                    <option value="">Select product</option>
                    @foreach($products as $product)
                        @php $has = in_array($product->id, $withIngredients ?? []); @endphp
                        <option value="{{ $product->id }}" {{ $selected === (string) $product->id ? 'selected' : '' }} {{ $has ? 'disabled' : '' }}>
                            {{ $product->name }}{{ $product->code ? ' · ' . $product->code : '' }}{{ $has ? ' — has ingredients' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="pf-field span-3">
                <label class="required">Net weight</label>
                <input type="text" class="form-control" name="net_weight" id="ingNet" value="{{ $netWeight }}" maxlength="50" required placeholder="e.g. 400g x 20">
            </div>
        </div>
    </div>

    <div class="ing-row" id="ingMain">
        <div class="ing-grid">
            <div>
                <span class="ing-label">Ingredients · English</span>
                <textarea name="ingredient_name_en" class="form-control ing-en" maxlength="2000" required placeholder="Ingredients (EN)">{{ $valEn }}</textarea>
                <div class="ing-count"></div>
            </div>
            <div>
                <span class="ing-label" style="text-align:right;">المكونات · Arabic</span>
                <textarea name="ingredient_name_ar" class="form-control ing-ar" dir="rtl" maxlength="2000" required placeholder="المكونات">{{ $valAr }}</textarea>
                <div class="ing-count"></div>
            </div>
        </div>
    </div>

    @if($extras->isNotEmpty())
        <div class="pf-warn" style="margin-top:14px;">
            <strong><i class="mdi mdi-alert-outline"></i> This product has {{ $extras->count() + 1 }} ingredient records.</strong>
            A product has one record only — the extra {{ $extras->count() === 1 ? 'record is' : 'records are' }} below and will be
            <strong>deleted when you save</strong>. If one of them has the right text, click <em>Use this text</em> to copy it into the form first.
        </div>
        @foreach($extras as $x)
            <div class="ing-row ing-extra" style="background:#fafafa;">
                <div class="ing-row-head">
                    <span class="t">Extra record #{{ $x->id }} · net weight {{ $x->net_weight ?: '—' }} · {{ $x->updated_at ? \Carbon\Carbon::parse($x->updated_at)->format('d-M-Y') : '' }}</span>
                    <button type="button" class="btn btn-sm btn-outline-primary ing-use"
                            data-en="{{ $x->ingredient_name_en }}" data-ar="{{ $x->ingredient_name_ar }}" data-net="{{ $x->net_weight }}"><i class="mdi mdi-content-copy"></i> Use this text</button>
                </div>
                <div class="ing-grid">
                    <div style="font-size:12.5px; white-space:pre-wrap;">{{ $x->ingredient_name_en }}</div>
                    <div style="font-size:12.5px; white-space:pre-wrap; direction:rtl; text-align:right;">{{ $x->ingredient_name_ar }}</div>
                </div>
            </div>
        @endforeach
    @endif

    <div class="ing-preview">
        <div class="t"><i class="mdi mdi-label-outline"></i> Label preview</div>
        <div><strong>Ingredients (EN):</strong> <span id="pvEn">—</span></div>
        <div class="ar"><strong>Ingredients (AR):</strong> <span id="pvAr">—</span></div>
        <div style="margin-top:6px;"><strong>Net weight:</strong> <span id="pvNet">—</span></div>
    </div>

    <div class="submitbutton">
        <button type="submit" class="btn btn-primary" id="ingSave"><i class="mdi mdi-content-save"></i> {{ $isEdit ? 'Update' : 'Save' }}</button>
        <a href="{{ route('product-ingredients.index') }}" class="btn btn-light">Cancel</a>
    </div>
</form>
