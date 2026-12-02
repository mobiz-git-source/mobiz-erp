@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
@include('production.partials.pf-style')
@php
    $isEdit = (bool) $recycle;
    $val = fn($field, $default = '') => old($field, $recycle->$field ?? $default);
@endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>{{ $isEdit ? 'Edit Recycle ' . $recycle->invoice_no : 'New Recycle' }}</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body prod-form">
                    <div class="pf-toolbar">
                        <div>
                            
                            <div class="pf-sub">Pick the damaged item — its BOM is applied in reverse to suggest the components you can recover.</div>
                        </div>
                        @include('partials.back-link', ['url' => route('production.recycle.index')])
                    </div>

                    @if ($errors->any())
                        <div class="alert alert-danger"><ul style="margin:0;">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                    @endif

                    <form method="post" id="recycleForm"
                          action="{{ $isEdit ? route('production.recycle.update', $recycle->id) : route('production.recycle.store') }}">
                        @csrf
                        @if($isEdit) @method('PUT') @endif

                        {{-- Header --}}
                        <div class="pf-header">
                            <div class="pf-grid">
                                <div class="pf-field span-2">
                                    <label>Recycle No</label>
                                    <input type="text" class="form-control" value="{{ $recycle->invoice_no ?? 'Auto' }}" readonly>
                                </div>
                                <div class="pf-field span-2">
                                    <label class="required">Date</label>
                                    <input type="date" class="form-control" name="recycle_date" value="{{ $val('recycle_date', date('Y-m-d')) }}" required>
                                </div>
                                <div class="pf-field span-3">
                                    <label class="required">Damage Warehouse</label>
                                    <select class="form-control" name="damage_warehouse_id" id="damage_warehouse_id" required>
                                        @foreach($damageWarehouses as $w)
                                            <option value="{{ $w->id }}" {{ (int) old('damage_warehouse_id', $pre['warehouse_id'] ?? 0) === (int) $w->id ? 'selected' : '' }}>{{ $w->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="pf-field span-5 pf-wide">
                                    <label class="required">Damaged Product</label>
                                    <select class="form-control" name="product_id" id="product_id" required>
                                        @php $pid = (int) old('product_id', $pre['product_id'] ?? 0); @endphp
                                        @if($pid)
                                            <option value="{{ $pid }}" selected>{{ $names[$pid] ?? ('#' . $pid) }}</option>
                                        @endif
                                    </select>
                                </div>
                                <div class="pf-field span-2">
                                    <label class="required">Unit</label>
                                    <select class="form-control" name="unit_id" id="unit_id" required data-selected="{{ $val('unit_id') }}">
                                        @if($val('unit_id'))
                                            <option value="{{ $val('unit_id') }}" selected>{{ $unitNames[$val('unit_id')] ?? '' }}</option>
                                        @endif
                                    </select>
                                </div>
                                <div class="pf-field span-2">
                                    <label class="required">Qty to Recycle</label>
                                    <input type="text" class="form-control pf-num" name="quantity" id="quantity" value="{{ $val('quantity') }}" required autocomplete="off">
                                </div>
                                <div class="pf-field span-2">
                                    <label>Available</label>
                                    <input type="text" class="form-control pf-num" id="available" value="" readonly>
                                </div>
                                <div class="pf-field span-2">
                                    <label>BOM (reversed)</label>
                                    <input type="text" class="form-control" id="bom_no" value="" readonly title="BOM the damaged stock was produced with">
                                </div>
                                <div class="pf-field span-4">
                                    <label class="required">Recover Components To</label>
                                    <select class="form-control" name="target_warehouse_id" id="target_warehouse_id" required data-selected="{{ $val('target_warehouse_id') }}">
                                        @foreach($warehouses as $w)
                                            <option value="{{ $w->id }}" {{ (int) $val('target_warehouse_id') === (int) $w->id ? 'selected' : '' }}>{{ $w->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        {{-- Components --}}
                        <div class="pf-toolbar" style="margin:4px 0 0;">
                            <div class="pf-section" style="margin:0;">Recovered components</div>
                            <div style="display:flex; gap:6px;">
                                <button type="button" class="btn btn-sm btn-outline-secondary btn-sm-icon" id="reloadBom"><i class="mdi mdi-refresh"></i> Reload from BOM</button>
                                <button type="button" class="btn btn-sm btn-outline-primary btn-sm-icon" id="addRow"><i class="mdi mdi-plus"></i> Add component</button>
                            </div>
                        </div>
                        <table class="table pf-table" id="itemsTable">
                            <thead>
                                <tr>
                                    <th>Component</th>
                                    <th class="col-unit">Unit</th>
                                    <th class="num-col">Expected</th>
                                    <th class="num-col" style="width:150px;">Recovered</th>
                                    <th class="num-col" style="width:110px;">KG</th>
                                    <th style="width:46px;"></th>
                                </tr>
                            </thead>
                            <tbody>
                            @foreach($items as $it)
                                <tr data-kg="">
                                    <td>{{ $names[$it->product_id] ?? ('#' . $it->product_id) }}
                                        <input type="hidden" name="item_product_id[]" value="{{ $it->product_id }}">
                                    </td>
                                    <td>{{ $unitNames[$it->unit_id] ?? '' }}<input type="hidden" name="item_unit_id[]" value="{{ $it->unit_id }}"></td>
                                    <td class="num-col">{{ number_format($it->expected_quantity, 3) }}<input type="hidden" name="item_expected[]" value="{{ $it->expected_quantity }}"></td>
                                    <td><input type="text" class="form-control pf-num item-actual" name="item_actual[]" value="{{ $it->actual_quantity }}" autocomplete="off"></td>
                                    <td class="num-col item-kg">—</td>
                                    <td><button type="button" class="btn btn-sm btn-outline-danger btn-sm-icon rm-row"><i class="mdi mdi-close"></i></button></td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                        <div class="pf-note" id="bomNote"></div>

                        {{-- Scrap --}}
                        <div class="pf-section">Scrap (recycling wastage)</div>
                        <div class="pf-header" style="margin-top:8px;">
                            <div class="pf-grid">
                                <div class="pf-field span-4 pf-wide">
                                    <label>Scrap Product</label>
                                    <select class="form-control" name="scrap_product_id" id="scrap_product_id">
                                        @if($val('scrap_product_id'))
                                            <option value="{{ $val('scrap_product_id') }}" selected>{{ $names[$val('scrap_product_id')] ?? ('#' . $val('scrap_product_id')) }}</option>
                                        @endif
                                    </select>
                                </div>
                                <div class="pf-field span-2">
                                    <label>Unit</label>
                                    <select class="form-control" name="scrap_unit_id" id="scrap_unit_id" data-selected="{{ $val('scrap_unit_id') }}">
                                        @if($val('scrap_unit_id'))
                                            <option value="{{ $val('scrap_unit_id') }}" selected>{{ $unitNames[$val('scrap_unit_id')] ?? '' }}</option>
                                        @endif
                                    </select>
                                </div>
                                <div class="pf-field span-2">
                                    <label>Scrap Qty</label>
                                    <input type="text" class="form-control pf-num" name="scrap_quantity" id="scrap_quantity" value="{{ $val('scrap_quantity', 0) }}" autocomplete="off">
                                </div>
                                <div class="pf-field span-4">
                                    <label>Scrap Warehouse</label>
                                    <select class="form-control" name="scrap_warehouse_id" id="scrap_warehouse_id" data-selected="{{ $val('scrap_warehouse_id') }}">
                                        <option value="">— None —</option>
                                        @foreach($warehouses as $w)
                                            <option value="{{ $w->id }}" {{ (int) $val('scrap_warehouse_id') === (int) $w->id ? 'selected' : '' }}>{{ $w->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        {{-- Mass balance --}}
                        <div class="pf-summary" style="margin-top:12px;">
                            <div class="pf-kpi"><div class="k">Damaged (KG)</div><div class="v" id="kgDamaged">—</div></div>
                            <div class="pf-kpi"><div class="k">Recovered (KG)</div><div class="v" id="kgRecovered">—</div></div>
                            <div class="pf-kpi"><div class="k">Scrap (KG)</div><div class="v" id="kgScrap">—</div></div>
                            <div class="pf-kpi">
                                <div class="k">Unaccounted (KG)</div>
                                <div class="v" id="kgGap">—</div>
                                <a href="#" id="fillScrap" style="font-size:12px;">Put remainder in scrap</a>
                            </div>
                        </div>

                        <div class="pf-grid" style="margin-top:12px;">
                            <div class="pf-field span-6 pf-wide">
                                <label>Recycle loss / gain account</label>
                                @php $lossSel = (int) old('loss_account_id', $recycle->loss_account_id ?? $lastLossAccountId ?? 0); @endphp
                                <select class="form-control" name="loss_account_id" id="loss_account_id">
                                    <option value="">— Select account —</option>
                                    @foreach($accounts as $a)
                                        <option value="{{ $a->id }}" {{ $lossSel === (int) $a->id ? 'selected' : '' }}>{{ $a->name }}</option>
                                    @endforeach
                                </select>
                                <div class="pf-note">Damaged value released minus recovered + scrap value is posted here (loss on the debit side, gain on the credit side).</div>
                            </div>
                        </div>

                        <div class="pf-field" style="margin-top:12px;">
                            <label>Remarks</label>
                            <textarea class="form-control" name="remarks" rows="2" style="height:auto !important;">{{ $val('remarks') }}</textarea>
                        </div>

                        <div class="submitbutton">
                            <button type="submit" class="btn btn-primary"><i class="mdi mdi-content-save"></i> {{ $isEdit ? 'Update' : 'Save' }}</button>
                            <span class="pf-note" style="margin:0;">Saving does not move stock — confirm it from the recycle page.</span>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
@section('script')
<script>
$(function () {
    var defaults   = {!! json_encode($defaults) !!};
    var isEdit     = {{ $isEdit ? 'true' : 'false' }};
    var urls = {
        stock: '{{ route("production.recycle.stock") }}',
        bom:   '{{ route("production.recycle.bom") }}',
        kg:    '{{ route("production.recycle.kg") }}',
        units: '{{ route("get-units", ":id") }}',
        comps: '{{ route("search.components") }}'
    };
    var damagedKg = null, scrapKgPerUnit = null;

    function num(v) { var n = parseFloat(String(v).replace(/,/g, '')); return isNaN(n) ? 0 : n; }
    function fmt(v) { return (Math.round(v * 1000) / 1000).toFixed(3); }
    function esc(s) { return $('<div>').text(s == null ? '' : s).html(); }

    function loadUnits($select, productId, selected) {
        if (!productId) { $select.empty(); return $.Deferred().resolve().promise(); }
        return $.get(urls.units.replace(':id', productId)).then(function (r) {
            var keep = selected || $select.data('selected') || $select.val();
            $select.empty();
            (r.units || []).forEach(function (u) {
                $select.append('<option value="' + u.id + '"' + (String(u.id) === String(keep) ? ' selected' : '') + '>' + esc(u.name) + '</option>');
            });
            $select.data('selected', '');
        });
    }

    // ── Damaged products available in the selected damage warehouse
    var $product = $('#product_id');
    function loadDamagedProducts() {
        var keep = $product.val();
        return $.get(urls.stock, { warehouse_id: $('#damage_warehouse_id').val() }).then(function (rows) {
            var current = $product.find('option:selected').clone();
            $product.empty().append('<option value="">Select damaged product</option>');
            var found = false;
            rows.forEach(function (r) {
                if (String(r.id) === String(keep)) found = true;
                $product.append('<option value="' + r.id + '">' + esc(r.name) + '</option>');
            });
            if (keep && !found && current.length) { $product.append(current); } // editing: keep saved product
            $product.val(keep || '').trigger('change.select2');
        });
    }
    $product.select2({ width: '100%', placeholder: 'Select damaged product' });
    $('#loss_account_id').select2({ width: '100%', placeholder: 'Select account', allowClear: true });

    function applyWarehouseDefaults(force) {
        var d = defaults[$('#damage_warehouse_id').val()] || {};
        if (force || !$('#target_warehouse_id').data('selected')) {
            if (d.target_warehouse_id) $('#target_warehouse_id').val(d.target_warehouse_id);
        }
        if (force || !$('#scrap_warehouse_id').data('selected')) {
            if (d.scrap_warehouse_id) $('#scrap_warehouse_id').val(d.scrap_warehouse_id);
        }
        if (d.scrap_product_id && (force || !$('#scrap_product_id').val())) {
            $('#scrap_product_id').empty().append(new Option(d.scrap_product_name || ('#' + d.scrap_product_id), d.scrap_product_id, true, true)).trigger('change');
        }
    }

    // ── Reverse BOM
    function rowHtml(c) {
        return '<tr data-kg="' + (c.kg_per_unit || '') + '">' +
            '<td>' + esc(c.name) + '<input type="hidden" name="item_product_id[]" value="' + c.product_id + '"></td>' +
            '<td>' + esc(c.unit_name) + '<input type="hidden" name="item_unit_id[]" value="' + c.unit_id + '"></td>' +
            '<td class="num-col">' + fmt(c.expected) + '<input type="hidden" name="item_expected[]" value="' + c.expected + '"></td>' +
            '<td><input type="text" class="form-control pf-num item-actual" name="item_actual[]" value="' + (c.actual != null ? c.actual : fmt(c.expected)) + '" autocomplete="off"></td>' +
            '<td class="num-col item-kg">—</td>' +
            '<td><button type="button" class="btn btn-sm btn-outline-danger btn-sm-icon rm-row"><i class="mdi mdi-close"></i></button></td>' +
            '</tr>';
    }

    function fetchBom(replaceRows) {
        var pid = $product.val(), uid = $('#unit_id').val();
        if (!pid || !uid) return;
        $.get(urls.bom, {
            product_id: pid, unit_id: uid, quantity: num($('#quantity').val()),
            warehouse_id: $('#damage_warehouse_id').val()
        }).then(function (r) {
            if (!r.success) { $('#bomNote').text(r.error || 'Could not load the BOM.'); return; }
            damagedKg = r.damaged_kg;
            $('#available').val(r.available == null ? '' : fmt(r.available));

            $('#bom_no').val(r.bom_no || '—');

            var kgMap = {};
            (r.components || []).forEach(function (c) { kgMap[c.product_id + '-' + c.unit_id] = c.kg_per_unit; });

            if (replaceRows) {
                var $tb = $('#itemsTable tbody').empty();
                (r.components || []).forEach(function (c) { $tb.append(rowHtml(c)); });
            } else {
                // keep entered rows, just attach KG factors
                $('#itemsTable tbody tr').each(function () {
                    var key = $(this).find('[name="item_product_id[]"]').val() + '-' + $(this).find('[name="item_unit_id[]"]').val();
                    if (kgMap[key] != null) $(this).attr('data-kg', kgMap[key]);
                });
            }
            $('#bomNote').text(r.bom_id ? '' : 'No BOM found for this product — add the recovered components manually.');
            fillMissingKg();
            recalc();
        });
    }

    function fillMissingKg() {
        $('#itemsTable tbody tr').each(function () {
            var $tr = $(this);
            if ($tr.attr('data-kg') !== '' && $tr.attr('data-kg') != null) return;
            $.get(urls.kg, { product_id: $tr.find('[name="item_product_id[]"]').val(), unit_id: $tr.find('[name="item_unit_id[]"]').val() })
                .then(function (r) { $tr.attr('data-kg', r.kg_per_unit || 0); recalc(); });
        });
    }

    function loadScrapKg() {
        var pid = $('#scrap_product_id').val(), uid = $('#scrap_unit_id').val();
        if (!pid || !uid) { scrapKgPerUnit = null; recalc(); return; }
        $.get(urls.kg, { product_id: pid, unit_id: uid }).then(function (r) { scrapKgPerUnit = r.kg_per_unit || 0; recalc(); });
    }

    // ── Mass balance
    function recalc() {
        var rec = 0;
        $('#itemsTable tbody tr').each(function () {
            var kg = num($(this).attr('data-kg')) * num($(this).find('.item-actual').val());
            rec += kg;
            $(this).find('.item-kg').text(num($(this).attr('data-kg')) > 0 ? fmt(kg) : '—');
        });
        var scrap = scrapKgPerUnit ? scrapKgPerUnit * num($('#scrap_quantity').val()) : 0;
        $('#kgDamaged').text(damagedKg == null ? '—' : fmt(damagedKg));
        $('#kgRecovered').text(fmt(rec));
        $('#kgScrap').text(scrapKgPerUnit ? fmt(scrap) : '—');
        if (damagedKg == null) { $('#kgGap').text('—'); return; }
        var gap = damagedKg - rec - scrap;
        $('#kgGap').text(fmt(gap)).css('color', Math.abs(gap) < 0.001 ? '#15803d' : (gap < 0 ? '#be123c' : '#a16207'));
        var avail = $('#available').val();
        $('#quantity').toggleClass('is-invalid', avail !== '' && num($('#quantity').val()) > num(avail) + 0.0005);
    }

    $('#fillScrap').on('click', function (e) {
        e.preventDefault();
        if (!scrapKgPerUnit) { alert('Pick a scrap product and a unit that has a KG conversion first.'); return; }
        var rec = 0;
        $('#itemsTable tbody tr').each(function () { rec += num($(this).attr('data-kg')) * num($(this).find('.item-actual').val()); });
        var gap = (damagedKg || 0) - rec;
        $('#scrap_quantity').val(fmt(Math.max(0, gap / scrapKgPerUnit)));
        recalc();
    });

    // ── Add a component manually
    $('#addRow').on('click', function () {
        var $tr = $('<tr data-kg="">' +
            '<td><select class="form-control add-comp" name="item_product_id[]" required></select></td>' +
            '<td><select class="form-control add-unit" name="item_unit_id[]" required></select></td>' +
            '<td class="num-col">0.000<input type="hidden" name="item_expected[]" value="0"></td>' +
            '<td><input type="text" class="form-control pf-num item-actual" name="item_actual[]" value="0" autocomplete="off"></td>' +
            '<td class="num-col item-kg">—</td>' +
            '<td><button type="button" class="btn btn-sm btn-outline-danger btn-sm-icon rm-row"><i class="mdi mdi-close"></i></button></td></tr>');
        $('#itemsTable tbody').append($tr);
        $tr.find('.add-comp').select2({
            width: '100%', placeholder: 'Search component', minimumInputLength: 2,
            ajax: { url: urls.comps, dataType: 'json', delay: 250, data: function (p) { return { q: p.term }; }, processResults: function (d) { return { results: d }; } }
        }).on('change', function () {
            loadUnits($tr.find('.add-unit'), $(this).val()).then(function () { $tr.attr('data-kg', ''); fillMissingKg(); });
        });
    });
    $('#itemsTable').on('change', '.add-unit', function () { $(this).closest('tr').attr('data-kg', ''); fillMissingKg(); });
    $('#itemsTable').on('click', '.rm-row', function () { $(this).closest('tr').remove(); recalc(); });
    $('#itemsTable').on('input', '.item-actual', recalc);

    // ── Scrap product
    $('#scrap_product_id').select2({
        width: '100%', placeholder: 'Search scrap product', allowClear: true, minimumInputLength: 2,
        ajax: { url: urls.comps, dataType: 'json', delay: 250, data: function (p) { return { q: p.term }; }, processResults: function (d) { return { results: d }; } }
    }).on('change', function () { loadUnits($('#scrap_unit_id'), $(this).val()).then(loadScrapKg); });
    $('#scrap_unit_id').on('change', loadScrapKg);
    $('#scrap_quantity').on('input', recalc);

    // ── Wiring
    $('#damage_warehouse_id').on('change', function () {
        $product.val('');
        applyWarehouseDefaults(true);
        loadDamagedProducts();
        $('#itemsTable tbody').empty(); damagedKg = null; recalc();
    });
    $product.on('change', function () {
        $('#bom_no').val('');
        loadUnits($('#unit_id'), $(this).val()).then(function () { fetchBom(true); });
    });
    $('#unit_id').on('change', function () { fetchBom(true); });
    var qtyTimer;
    $('#quantity').on('input', function () { clearTimeout(qtyTimer); qtyTimer = setTimeout(function () { fetchBom(true); }, 350); });
    $('#reloadBom').on('click', function () { fetchBom(true); });

    // ── Initial load
    applyWarehouseDefaults(false);
    loadDamagedProducts().then(function () {
        if (!$product.val()) return;
        loadUnits($('#unit_id'), $product.val()).then(function () {
            fetchBom(!isEdit && $('#itemsTable tbody tr').length === 0);
        });
    });
    if ($('#scrap_product_id').val()) {
        loadUnits($('#scrap_unit_id'), $('#scrap_product_id').val()).then(loadScrapKg);
    }

    $('#recycleForm').on('submit', function (e) {
        if ($('#quantity').hasClass('is-invalid')) {
            e.preventDefault();
            alert('Qty to recycle is more than the damaged stock available.');
        }
    });
});
</script>
@endsection
