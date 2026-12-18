@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
@include('production.partials.pf-style')
@php
    $statusLabels = [0 => 'Cancelled', 1 => 'Draft', 2 => 'Posted'];
    $statusClass  = [0 => 's-0', 1 => 's-1', 2 => 's-2'];
    $preview  = !empty($preview);
    $isDraft  = (int) $pa->status === 1;
    $editable = $isDraft && $pa->type !== 'late';
    $isCorr   = in_array($pa->type, ['correction', 'correction_nostock']);
    $canAdd   = $editable && $isCorr;
    // items already on the production (not offered again in Add missing item)
    $onProd = ['component' => [], 'byproduct' => []];
    foreach (($items ?? []) as $__i) {
        if (in_array($__i->line_type ?? '', ['component', 'byproduct'], true)) $onProd[$__i->line_type][] = (int) ($__i->new_item_id ?: $__i->item_id);
    }
    $q3 = fn ($v) => number_format((float) $v, 3);
@endphp
<style>
    .pa-bom { display:block; font-size:11px; color:#1d4ed8; text-align:right; margin-top:2px; font-variant-numeric:tabular-nums; }
    .pa-bom.off { color:#94a3b8; }
    .pa-bomline { display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap; font-size:12px; color:#334155;
        background:#eff6ff; border:1px solid #bfdbfe; border-radius:8px; padding:8px 10px; margin:8px 0; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Production Adjustment</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body prod-form">
                    <div class="pf-toolbar">
                        <div>
                            <h4 class="card-title" style="margin:0;">{{ $pa->adjustment_no }} · {{ $types[$pa->type] ?? $pa->type }}
                                @if($preview)
                                    <span class="pf-status s-1" style="margin-left:6px;">Not saved yet</span>
                                @else
                                    <span class="pf-status {{ $statusClass[(int) $pa->status] ?? '' }}" style="margin-left:6px;">{{ $statusLabels[(int) $pa->status] ?? '' }}</span>
                                @endif
                            </h4>
                            <div class="pf-sub">{{ $pa->reason }}</div>
                        </div>
                        <a href="{{ route('production.adjustment.index') }}" class="btn btn-sm btn-outline-secondary"><i class="mdi mdi-format-list-bulleted"></i> Adjustments</a>
                    </div>

                    @if(session('success'))<div class="pf-ok" style="margin:0 0 12px;">{{ session('success') }}</div>@endif
                    @if ($errors->any())
                        <div class="alert alert-danger"><ul style="margin:0;">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                    @endif

                    <div class="pf-header">
                        <div class="pf-grid">
                            <div class="pf-field span-2"><label>Posting date</label><input class="form-control" value="{{ sys_date($pa->adjustment_date) }}" readonly></div>
                            <div class="pf-field span-3"><label>Shift</label><input class="form-control" value="{{ $pa->shift_date ? sys_date($pa->shift_date) . ' · ' : '' }}{{ $shiftName }}" readonly></div>
                            <div class="pf-field span-2"><label>Production</label>
                                @if($production)
                                    <a class="form-control" style="display:block;" href="{{ url('production.view/' . $production->id) }}">{{ $production->invoice_no }}</a>
                                @else
                                    <input class="form-control" value="—" readonly>
                                @endif
                            </div>
                            <div class="pf-field span-2"><label>Work Center</label><input class="form-control" value="{{ $workCenterName ?? '—' }}{{ !empty($isPacking) ? ' (packing)' : '' }}" readonly></div>
                            <div class="pf-field span-3"><label>Product</label><input class="form-control" value="{{ $production ? ($names[$production->product_id] ?? '') . ' · ' . $q3($production->quantity) . ' ' . ($units[$production->unit] ?? '') : '' }}" readonly></div>
                            <div class="pf-field span-2"><label>Created by</label><input class="form-control" value="{{ $userNames[$pa->user_id] ?? '' }}" readonly></div>
                            @if($pa->posted_at)
                                <div class="pf-field span-3"><label>Posted</label><input class="form-control" value="{{ sys_date($pa->posted_at) }} · {{ $userNames[$pa->posted_by] ?? '' }}" readonly></div>
                            @endif
                            @if((int) $pa->status === 0)
                                <div class="pf-field span-6"><label>Cancelled</label><input class="form-control" value="{{ sys_date($pa->cancelled_at) }} · {{ $userNames[$pa->cancelled_by] ?? '' }} · {{ $pa->cancel_reason }}" readonly></div>
                            @endif
                        </div>
                    </div>

                    {{-- ── Late production: create it ── --}}
                    @if($pa->type === 'late')
                        @if($isDraft)
                            <div class="pf-section">Create the production</div>
                            <div class="pf-note" style="margin-bottom:8px;">
                                Pick the production order, then Start the product that was missed. It opens the normal production
                                page for {{ sys_date($pa->shift_date) }} · {{ $shiftName }}; it is saved with today's date and
                                then confirmed normally from the pending list.
                            </div>
                            <form method="get" style="display:flex; gap:8px; align-items:center; margin-bottom:10px;">
                                <select name="order" id="paOrder" class="form-control" style="max-width:520px; width:520px;" onchange="this.form.submit()">
                                    <option value="">Select production order</option>
                                    @foreach($orders as $o)
                                        <option value="{{ $o->id }}" {{ (string) request('order') === (string) $o->id ? 'selected' : '' }}>{{ $o->invoice_no }} · {{ $orderNames[$o->product_id] ?? '' }}</option>
                                    @endforeach
                                </select>
                            </form>
                            @if(request('order'))
                                <table class="table pf-table">
                                    <thead><tr><th>Product</th><th style="width:140px;">BOM</th><th style="width:120px;"></th></tr></thead>
                                    <tbody>
                                    @forelse($startable as $s)
                                        <tr>
                                            <td>{{ $s['product_name'] }}</td>
                                            <td>{{ $s['bom_no'] }}</td>
                                            <td style="text-align:right;">
                                                @if($s['bom_id'])
                                                    <a class="btn btn-sm btn-primary" href="{{ url('production-create/' . $s['product_id'] . '/' . request('order') . '/' . $s['bom_id']) }}?late={{ $pa->id }}"><i class="mdi mdi-play-circle-outline"></i> Start</a>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="3" class="pf-empty">No product with a BOM on this order</td></tr>
                                    @endforelse
                                    </tbody>
                                </table>
                            @endif
                        @elseif($production)
                            <div class="pf-ok">Production {{ $production->invoice_no }} was created for this shift.
                                @if((int) $production->status === 1) Confirm it from the pending list. @endif</div>
                        @endif
                    @endif

                    {{-- (2026-11-08) the BOM itself is wrong: packing BOM in a non-packing unit --}}
                    @if(!empty($bomUnitProblem))
                        <div class="alert alert-danger" style="margin:0 0 12px;"><i class="mdi mdi-file-tree-outline"></i> <strong>The BOM is wrong.</strong> {{ $bomUnitProblem['message'] }}
                            Its quantities are per 1 of that unit, so the planned components of this production are off too.
                            <a href="{{ route('bom.edit', $bomUnitProblem['bom_id']) }}" target="_blank">Edit the BOM</a>, then come back to correct this production.</div>
                    @endif
                    {{-- (2026-11-08) production on a different work center than its BOM: move it --}}
                    @if(!empty($wcFix) && $production)
                        <div class="pf-warn" style="margin:0 0 12px; display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
                            <div style="flex:1; min-width:280px;">
                                @if($wcFix['same_wc'])
                                    <i class="mdi mdi-file-tree-outline"></i> <strong>Wrong BOM.</strong>
                                    {{ $production->invoice_no }} {{ $wcFix['reason'] }}.
                                    Link it to BOM <strong>{{ $wcFix['bom_no'] }}</strong>{{ $wcFix['area'] ? ' (area ' . $wcFix['area'] . ')' : '' }} — the work center stays {{ $wcFix['to'] }}.
                                @else
                                    <i class="mdi mdi-swap-horizontal"></i> <strong>Work center differs from the BOM.</strong>
                                    {{ $production->invoice_no }} is on <strong>{{ $wcFix['from'] }}</strong>{{ $wcFix['from_packing'] ? ' (packing)' : '' }},
                                    but {{ $wcFix['reason'] }} — BOM {{ $wcFix['bom_no'] }}{{ $wcFix['area'] ? ' (area ' . $wcFix['area'] . ')' : '' }} is on <strong>{{ $wcFix['to'] }}</strong>{{ $wcFix['to_packing'] ? ' (packing)' : '' }}.
                                    @if($wcFix['from_packing'] !== $wcFix['to_packing'])
                                        Moving it changes which units the produced line can use{{ $wcFix['to_packing'] ? ' (packing units only)' : ' (any unit set up on the product)' }}.
                                    @endif
                                @endif
                                Stock, cost and GL are not touched.
                            </div>
                            <form method="post" action="{{ route('production.adjustment.workcenter') }}" style="margin:0;"
                                  onsubmit="return confirm('{{ $wcFix['same_wc'] ? 'Link ' . $production->invoice_no . ' to BOM ' . $wcFix['bom_no'] : 'Move ' . $production->invoice_no . ' from ' . addslashes($wcFix['from']) . ' to ' . addslashes($wcFix['to']) . ' (BOM ' . $wcFix['bom_no'] . ')' }}?');">
                                @csrf
                                <input type="hidden" name="production_id" value="{{ $production->id }}">
                                @if($preview)
                                    <input type="hidden" name="repreview" value="1">
                                    <input type="hidden" name="type" value="{{ $pa->type }}">
                                    <input type="hidden" name="reason" value="{{ $pa->reason }}">
                                    <input type="hidden" name="production_no" value="{{ request('production_no', $production->invoice_no) }}">
                                @else
                                    <input type="hidden" name="adjustment_id" value="{{ $pa->id }}">
                                @endif
                                <button class="btn btn-sm btn-warning"><i class="mdi mdi-swap-horizontal"></i> {{ $wcFix['same_wc'] ? 'Link to BOM ' . $wcFix['bom_no'] : 'Move to ' . $wcFix['to'] }}</button>
                            </form>
                        </div>
                    @endif
                    {{-- ── Missing unit conversions (correction) ── --}}
                    @if(!empty($bomByProductProblem))
                        <div class="alert alert-danger" style="margin:0 0 12px;"><i class="mdi mdi-block-helper"></i> <strong>Can't be posted.</strong> {{ $bomByProductProblem }}</div>
                    @endif
                    @if(!empty($costGaps))
                        <div class="alert alert-danger" style="margin:0 0 12px;">
                            <strong><i class="mdi mdi-block-helper"></i> Can't be posted — no cost for these lines.</strong>
                            The production could not be re-costed with them. Enter each in the unit the item is costed in, or set its quantity to 0:
                            <ul style="margin:6px 0 0 18px; padding:0;">
                                @foreach($costGaps as $g)
                                    <li><strong>{{ $g['item'] }}</strong> in <strong>{{ $g['unit'] }}</strong> — <span style="color:#6b7280;">{{ $g['reason'] }}</span></li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    @if(!empty($conversionGaps))
                        <div class="pf-warn" style="margin:0 0 12px;">
                            <strong><i class="mdi mdi-alert-outline"></i> Unit conversion missing.</strong>
                            These items are used in units that are not set up in their units, so costs can't be converted to or from them —
                            the recalculation leaves those costs unchanged. Set the unit up on the product (with its conversion) before posting:
                            <ul style="margin:6px 0 0 18px; padding:0;">
                                @foreach($conversionGaps as $g)
                                    <li><strong>{{ $g['item'] }}</strong>: unit <strong>{{ $g['unit'] }}</strong> is not set up
                                        <span style="color:#6b7280;">(used in {{ $g['refs'] }}; set up: {{ $g['setup'] }})</span></li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    {{-- ── Cancel production without stock (management) ── --}}
                    @if($pa->type === 'cancel_nostock')
                        <div class="pf-section">Production to cancel</div>
                        @if($production)
                            <table class="table pf-table">
                                <thead><tr><th>Production</th><th>Product</th><th class="num-col">Quantity</th><th style="width:130px;">Batch</th><th class="num-col">Production cost</th><th style="width:120px;">Status</th></tr></thead>
                                <tbody><tr>
                                    <td><a href="{{ url('production.view/' . $production->id) }}"><strong>{{ $production->invoice_no }}</strong></a><div class="pf-sub">{{ sys_date($production->in_date) }}</div></td>
                                    <td>{{ $names[$production->product_id] ?? '' }}</td>
                                    <td class="num-col">{{ $q3($production->quantity) }} {{ $units[$production->unit] ?? '' }}</td>
                                    <td>{{ $production->batch_no ?: '—' }}</td>
                                    <td class="num-col">{{ number_format((float) $production->production_cost, $decimals) }}</td>
                                    <td><span class="pf-status s-{{ (int) $production->status }}" style="white-space:nowrap;">{{ [0 => 'Cancelled', 1 => 'Pending', 2 => 'Confirmed', 5 => 'Approval'][(int) $production->status] ?? $production->status }}</span></td>
                                </tr></tbody>
                            </table>
                        @endif
                        <div class="pf-warn" style="margin:10px 0 0;">
                            <strong>Without stock:</strong> posting cancels the production, removes its GL and reduces its production order's produced
                            quantity — but leaves its stock movements as they are (the output already sold / used, or stock corrected separately).
                            Sales COGS and later productions costed from it are then recalculated. Management only — this can't be undone here.
                        </div>
                        @if($preview)
                            <form method="post" action="{{ route('production.adjustment.store') }}" class="submitbutton">
                                @csrf
                                <input type="hidden" name="lines_submitted" value="1">
                                <input type="hidden" name="type" value="cancel_nostock">
                                <input type="hidden" name="reason" value="{{ $pa->reason }}">
                                <input type="hidden" name="production_no" value="{{ request('production_no', optional($production)->invoice_no) }}">
                                <input type="hidden" name="then" id="thenField" value="">
                                <button type="submit" class="btn btn-outline-primary"><i class="mdi mdi-content-save"></i> Save</button>
                                <button type="submit" class="btn btn-danger" onclick="document.getElementById('thenField').value='post'; return confirm('Cancel {{ optional($production)->invoice_no }} WITHOUT stock movement? Its GL is removed and costs are recalculated. This can\'t be undone here.');">
                                    <i class="mdi mdi-close-octagon-outline"></i> Save &amp; cancel production</button>
                            </form>
                        @elseif((int) $pa->status === 1)
                            <form method="post" action="{{ route('production.adjustment.post', $pa->id) }}" class="submitbutton"
                                  onsubmit="return confirm('Cancel {{ optional($production)->invoice_no }} WITHOUT stock movement? Its GL is removed and costs are recalculated. This can\'t be undone here.');">
                                @csrf
                                <button type="submit" class="btn btn-danger"><i class="mdi mdi-close-octagon-outline"></i> Cancel production (post)</button>
                            </form>
                        @endif
                    @endif

                    {{-- ── Early / correction lines ── --}}
                    @if($pa->type !== 'late' && $pa->type !== 'cancel_nostock')
                        <div class="pf-section">
                            @if($pa->type === 'early') Shift items — quantities fixed for this production
                            @else Components and by-products @endif
                        </div>
                        @if($preview)
                            {{-- new adjustment: nothing is saved until Save / Save & post --}}
                            <form method="post" action="{{ route('production.adjustment.store') }}" id="linesForm">
                                @csrf
                                <input type="hidden" name="lines_submitted" value="1">
                                <input type="hidden" name="type" value="{{ $pa->type }}">
                                <input type="hidden" name="reason" value="{{ $pa->reason }}">
                                <input type="hidden" name="production_id" value="{{ request('production_id') }}">
                                <input type="hidden" name="production_no" value="{{ request('production_no') }}">
                                @foreach($items as $i)
                                    <input type="hidden" name="line_key[{{ $i->id }}]" value="{{ $i->line_key }}">
                                @endforeach
                        @else
                            <form method="post" action="{{ route('production.adjustment.lines', $pa->id) }}" id="linesForm">
                                @csrf @method('PUT')
                        @endif
                            <input type="hidden" name="then" id="thenField" value="">
                            <table class="table pf-table">
                                <thead>
                                    <tr>
                                        <th style="width:110px;">Line</th>
                                        <th>Item</th>
                                        <th class="col-unit">Unit</th>
                                        <th class="num-col">{{ $pa->type === 'early' ? 'Current' : 'Recorded' }}</th>
                                        @if(in_array($pa->type, ['correction', 'correction_nostock']))
                                            <th style="width:150px;">Correct unit</th>
                                        @endif
                                        <th class="num-col" style="width:140px;">{{ $pa->type === 'early' ? 'Fixed qty' : 'Correct qty' }}</th>
                                        <th class="num-col">Difference</th>
                                        @if(in_array($pa->type, ['correction', 'correction_nostock']))
                                            <th style="min-width:210px;">Batches</th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody>
                                @foreach($items as $i)
                                    @php
                                        $lineLabel = ['product' => 'Produced', 'component' => 'Component', 'byproduct' => 'By-product'][$i->line_type] ?? $i->line_type;
                                        $added     = !empty($i->is_added);
                                        $newUnit   = $i->new_unit_id ?: $i->unit_id;
                                    @endphp
                                    <tr @if($i->line_type === 'product') style="background:#f5f7ff;" @elseif($added) style="background:#f0fdf4;" @endif>
                                        <td>{{ $lineLabel }}@if($added) <span class="pf-pill" style="background:#dcfce7; color:#166534;">added</span>@endif</td>
                                        <td>
                                            @if($editable && in_array($pa->type, ['correction', 'correction_nostock']) && $i->line_type !== 'product')
                                                {{-- the item can be corrected too (e.g. wrong wrapper picked) --}}
                                                <select name="new_item[{{ $i->id }}]" class="form-control form-control-sm pa-item" data-row="{{ $i->id }}" style="min-width:260px;">
                                                    @php $curItem = (string) old('new_item.' . $i->id, $i->new_item_id ?: $i->item_id); @endphp
                                                    <option value="{{ $i->item_id }}" {{ $curItem === (string) $i->item_id ? 'selected' : '' }}>{{ $names[$i->item_id] ?? ('#' . $i->item_id) }}</option>
                                                    @foreach(($bomOptions[$i->line_type === 'byproduct' ? 'byproduct' : 'component'] ?? []) as $oid => $oname)
                                                        @continue((int) $oid === (int) $i->item_id)
                                                        <option value="{{ $oid }}" {{ $curItem === (string) $oid ? 'selected' : '' }}>{{ $oname }}</option>
                                                    @endforeach
                                                </select>
                                            @else
                                                {{ $names[$i->item_id] ?? ('#' . $i->item_id) }}
                                                @if(!empty($i->new_item_id))
                                                    → <strong>{{ $names[$i->new_item_id] ?? ('#' . $i->new_item_id) }}</strong> <span class="pf-pill">changed</span>
                                                @endif
                                            @endif
                                        </td>
                                        <td>{{ $added ? '—' : ($units[$i->unit_id] ?? '') }}</td>
                                        <td class="num-col">{{ $added ? '—' : $q3($i->old_qty) }}</td>
                                        @if(in_array($pa->type, ['correction', 'correction_nostock']))
                                            <td>
                                                @if($editable)
                                                    <select name="new_unit[{{ $i->id }}]" id="pa-unit-{{ $i->id }}" class="form-control form-control-sm">
                                                        @foreach((($i->line_type === 'product' ? ($producedUnitOptions ?? []) : ($unitOptions[$i->new_item_id ?: $i->item_id] ?? [])) ?: [$newUnit => ($units[$newUnit] ?? '')]) as $uid => $uname)
                                                            <option value="{{ $uid }}" {{ (string) old('new_unit.' . $i->id, $newUnit) === (string) $uid ? 'selected' : '' }}>{{ $uname }}</option>
                                                        @endforeach
                                                    </select>
                                                @else
                                                    {{ $units[$newUnit] ?? '' }}@if((int) $newUnit !== (int) $i->unit_id) <span class="pf-pill">changed</span>@endif
                                                @endif
                                            </td>
                                        @endif
                                        <td class="num-col">
                                            @if($editable)
                                                <input type="number" step="0.001" min="0" class="form-control form-control-sm pa-new {{ $i->line_type === 'product' ? 'pa-produced' : '' }}" style="text-align:right;"
                                                       name="new_qty[{{ $i->id }}]" value="{{ old('new_qty.' . $i->id, $i->new_qty) }}"
                                                       data-old="{{ $i->old_qty }}" data-row="{{ $i->id }}">
                                                @if($i->line_type === 'component' && $pa->type === 'correction')
                                                    {{-- (2026-12-17) batches the extra quantity is taken from (as on production confirm) --}}
                                                    <input type="hidden" class="pa-pick" name="pick[{{ $i->id }}]" value="{{ old('pick.' . $i->id, $i->batches ?? '') }}"
                                                           data-row="{{ $i->id }}" data-item="{{ $i->new_item_id ?: $i->item_id }}" data-orig-item="{{ $i->item_id }}"
                                                           data-orig-unit="{{ $i->unit_id }}" data-old="{{ $i->old_qty }}" data-added="{{ !empty($i->is_added) ? 1 : 0 }}"
                                                           data-used="{{ json_encode($usedLots[$i->id] ?? []) }}">
                                                @endif
                                                @if(!empty($perBom) && $i->line_type !== 'product' && in_array($pa->type, ['correction', 'correction_nostock']))
                                                    <span class="pa-bom" data-line="{{ $i->line_type }}" data-row="{{ $i->id }}"
                                                          data-item="{{ $i->new_item_id ?: $i->item_id }}" data-unit="{{ $newUnit }}"></span>
                                                @endif
                                            @else
                                                {{ $q3($i->new_qty) }}
                                            @endif
                                        </td>
                                        <td class="num-col pa-diff">{{ $q3($i->diff_qty) }}</td>
                                        @if(in_array($pa->type, ['correction', 'correction_nostock']))
                                            {{-- (2026-12-17) batches: what the line used; for a higher qty, pick where the extra comes from --}}
                                            <td class="pa-bcell">
                                                @if($i->line_type === 'component')
                                                    @php $ul = $usedLots[$i->id] ?? []; @endphp
                                                    <div class="pa-used">{{ $ul ? 'Used: ' . collect($ul)->map(fn ($l) => ($l['batch'] ?: 'no batch') . ' × ' . rtrim(rtrim(number_format($l['qty'], 3, '.', ''), '0'), '.'))->implode(', ') : ((float) $i->old_qty > 0 ? 'Used: no batch' : '') }}</div>
                                                    <div class="pb-slot"></div>
                                                @elseif($i->line_type === 'byproduct' || $i->line_type === 'product')
                                                    <div class="pa-used">{{ $production && $production->batch_no ? 'Batch ' . $production->batch_no : '' }}</div>
                                                @endif
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                                {{-- components to add (missed on the production) --}}
                                @if($canAdd)
                                    @foreach((array) old('add_item', []) as $k => $oldItem)
                                        @continue(!$oldItem)
                                        <tr class="pa-add-row" style="background:#f0fdf4;">
                                            <td><input type="hidden" name="add_type[{{ $k }}]" class="pa-add-type" value="{{ old('add_type.' . $k, 'component') }}">
                                                <span class="pa-add-type-label">{{ old('add_type.' . $k) === 'byproduct' ? 'By-product' : 'Component' }}</span></td>
                                            <td><select name="add_item[{{ $k }}]" class="form-control form-control-sm pa-add-item" style="min-width:260px;">
                                                <option value="">Select BOM item</option>
                                                @foreach(['component' => 'Components (BOM)', 'byproduct' => 'By-products (BOM)'] as $bt => $bl)
                                                    @if(!empty($bomOptions[$bt]))
                                                        <optgroup label="{{ $bl }}">
                                                            @foreach($bomOptions[$bt] as $oid => $oname)
                                                                @continue(in_array((int) $oid, $onProd[$bt], true) && (string) $oldItem !== (string) $oid)
                                                                <option value="{{ $oid }}" data-type="{{ $bt }}" {{ (string) $oldItem === (string) $oid && (old('add_type.' . $k, 'component') === $bt) ? 'selected' : '' }}>{{ $oname }}</option>
                                                            @endforeach
                                                        </optgroup>
                                                    @endif
                                                @endforeach
                                            </select></td>
                                            <td>—</td><td class="num-col">—</td>
                                            <td><select name="add_unit[{{ $k }}]" class="form-control form-control-sm pa-add-unit" data-selected="{{ old('add_unit.' . $k) }}"><option value="">Loading…</option></select></td>
                                            <td class="num-col"><input type="number" step="0.001" min="0" class="form-control form-control-sm" style="text-align:right;" name="add_qty[{{ $k }}]" value="{{ old('add_qty.' . $k) }}">
                                                @if($pa->type === 'correction')<input type="hidden" class="pa-pick pa-pick-add" name="add_pick[{{ $k }}]" value="{{ old('add_pick.' . $k) }}" data-key="{{ $k }}">@endif</td>
                                            <td class="num-col"><button type="button" class="btn btn-sm btn-outline-danger pa-add-remove" title="Remove"><i class="mdi mdi-close"></i></button></td>
                                            @if(in_array($pa->type, ['correction', 'correction_nostock']))<td class="pa-bcell"><div class="pb-slot"></div></td>@endif
                                        </tr>
                                    @endforeach
                                @endif
                                </tbody>
                            </table>
                            @if($canAdd)
                                @if(!empty($bomOptions['component']) || !empty($bomOptions['byproduct']))
                                    <button type="button" class="btn btn-sm btn-outline-primary" id="paAddComponent" style="margin:4px 0 10px;">
                                        <i class="mdi mdi-plus"></i> Add missing item</button>
                                    <span class="pf-note" style="margin-left:6px;">Only items on BOM {{ $bomOptions['bom_no'] }} can be added.@if(!empty($bomOptions['note'])) <span style="color:#9a3412;">({{ $production->invoice_no ?? 'The production' }}: {{ $bomOptions['note'] }}.)</span>@endif</span>
                                @else
                                    <div class="pf-note" style="margin:4px 0 10px;">No BOM items to add{{ $bomOptions['bom_no'] ? ' — BOM ' . $bomOptions['bom_no'] . ' is empty' : ' — there is no BOM for this product' }}.</div>
                                @endif
                                <template id="paAddTemplate">
                                    <tr class="pa-add-row" style="background:#f0fdf4;">
                                        <td><input type="hidden" name="add_type[__K__]" class="pa-add-type" value="component">
                                            <span class="pa-add-type-label" style="color:#6b7280;">—</span></td>
                                        <td><select name="add_item[__K__]" class="form-control form-control-sm pa-add-item" style="min-width:260px;">
                                            <option value="">Select BOM item</option>
                                            @foreach(['component' => 'Components (BOM)', 'byproduct' => 'By-products (BOM)'] as $bt => $bl)
                                                @if(!empty($bomOptions[$bt]))
                                                    <optgroup label="{{ $bl }}">
                                                        @foreach($bomOptions[$bt] as $oid => $oname)
                                                            @continue(in_array((int) $oid, $onProd[$bt], true))
                                                            <option value="{{ $oid }}" data-type="{{ $bt }}">{{ $oname }}</option>
                                                        @endforeach
                                                    </optgroup>
                                                @endif
                                            @endforeach
                                        </select></td>
                                        <td>—</td><td class="num-col">—</td>
                                        <td><select name="add_unit[__K__]" class="form-control form-control-sm pa-add-unit"><option value="">Select item first</option></select></td>
                                        <td class="num-col"><input type="number" step="0.001" min="0" class="form-control form-control-sm" style="text-align:right;" name="add_qty[__K__]" placeholder="Qty">
                                            @if($pa->type === 'correction')<input type="hidden" class="pa-pick pa-pick-add" name="add_pick[__K__]" value="" data-key="__K__">@endif</td>
                                        <td class="num-col"><button type="button" class="btn btn-sm btn-outline-danger pa-add-remove" title="Remove"><i class="mdi mdi-close"></i></button></td>
                                            @if(in_array($pa->type, ['correction', 'correction_nostock']))<td class="pa-bcell"><div class="pb-slot"></div></td>@endif
                                    </tr>
                                </template>
                            @endif
                            @if(in_array($pa->type, ['correction', 'correction_nostock']))
                                @if($pa->type === 'correction_nostock')
                                    <div class="pf-warn" style="margin:6px 0;"><strong>Without stock:</strong> nothing moves in stock — only the production record, its cost, GL and the follow-on entries are corrected. Management only.</div>
                                @endif
                                <div class="pf-note">Posting writes the corrected quantities and units into the production and moves the stock difference today
                                    (in base units, so a unit change is handled too). Then the production's cost and GL, its cost lines, the sales COGS and the later
                                    productions costed from it are recalculated. A produced or by-product quantity can only go down by what is still in stock.
                                    <strong>Add missing item</strong> adds a component (used but not entered — taken out of stock today and costed into the production) or a by-product (made but not entered — put in stock today with the production's batch).
                                    To drop an added component before posting, set its quantity to 0 and Save.</div>
                            @else
                                <div class="pf-note">Posting fixes these quantities and lets the production be confirmed now. At End Shift they are taken off the counted totals; the rest is shared across the other productions.</div>
                            @endif

                            @if($editable && !empty($perBom) && in_array($pa->type, ['correction', 'correction_nostock']))
                                <div class="pa-bomline">
                                    <span>BOM {{ $perBom['bom_no'] }} makes {{ rtrim(rtrim(number_format($perBom['hq'], 4, '.', ''), '0'), '.') }} {{ $units[$perBom['unit']] ?? \App\Models\Unit::whereKey($perBom['unit'])->value('name') }}.
                                        The figure under each quantity is what the BOM uses for the correct produced quantity{{ $perBom['damaged'] > 0 ? ' plus ' . ($perBom['damaged'] + 0) . ' damaged' : '' }}.</span>
                                    <button type="button" class="btn btn-sm btn-outline-primary" id="paUseBom"><i class="mdi mdi-calculator-variant-outline"></i> Use BOM quantities</button>
                                </div>
                            @endif
                            @if($editable)
                                <div class="submitbutton" style="gap:8px;">
                                    <button type="submit" class="btn btn-outline-primary"><i class="mdi mdi-content-save"></i> Save</button>
                                    <button type="submit" class="btn btn-primary" onclick="document.getElementById('thenField').value='post'; return confirm('{{ !empty($conversionGaps) ? 'Some unit conversions are missing (see the warning) — those costs will not be recalculated. ' : '' }}Post {{ $pa->adjustment_no }}? {{ in_array($pa->type, ['correction', 'correction_nostock']) ? ($pa->type === 'correction_nostock' ? 'The production is corrected (no stock movement) and costs are recalculated.' : 'The production is corrected, stock moves today and costs are recalculated.') : 'The production can then be confirmed before End Shift.' }}');">
                                        <i class="mdi mdi-check-circle-outline"></i> Save &amp; post</button>
                                </div>
                            @endif
                        </form>
                    @endif

                    {{-- ── Recalculation (correction) ── --}}
                    @if(in_array($pa->type, ['correction', 'correction_nostock', 'cancel_nostock']) && !empty($pa->cascade_status))
                        @php
                            $cs = $pa->cascade_status;
                            $csLabel = ['queued' => 'Queued', 'running' => 'Running…', 'done' => 'Done', 'warning' => 'Done, with warnings', 'failed' => 'Failed'][$cs] ?? $cs;
                            $csClass = ['queued' => 's-1', 'running' => 's-5', 'done' => 's-2', 'warning' => 's-1', 'failed' => 's-0'][$cs] ?? '';
                            // (2026-11-08) "Done, with warnings": the top of the report has sections — productions that kept
                            // their old cost, and items with no unit conversion (with the documents that used them)
                            $csSections = [];
                            if ($cs === 'warning' && $pa->cascade_output && preg_match('/^Done, with warnings:\n(.*?)(?:\nGive each item|\z)/s', $pa->cascade_output, $wm)) {
                                foreach (preg_split('/\n/', $wm[1]) as $line) {
                                    if (trim($line) === '') continue;
                                    if (preg_match('/^\s+-\s*(.+)$/', $line, $lm)) {
                                        if (!$csSections) $csSections[] = ['title' => '', 'items' => []];
                                        $csSections[count($csSections) - 1]['items'][] = trim($lm[1]);
                                    } else {
                                        $csSections[] = ['title' => rtrim(trim($line), ':'), 'items' => []];
                                    }
                                }
                            }
                        @endphp
                        <div class="pf-section">Recalculation <span class="pf-status {{ $csClass }}" style="margin-left:6px;">{{ $csLabel }}</span></div>
                        <div class="pf-note" style="margin-bottom:6px;">
                            Production cost before: {{ number_format((float) $pa->total_value, $decimals) }}
                            @if($production) · now: {{ number_format((float) $production->production_cost, $decimals) }} @endif
                            @if(in_array($cs, ['queued', 'running'])) · started {{ $pa->updated_at ? \Carbon\Carbon::parse($pa->updated_at)->diffForHumans() : '' }} — it re-costs everything since the production date, so an old production can take a while; refresh to see the result. @endif
                        </div>
                        @if($pa->cascade_output && preg_match('/^(The cost of .+? was NOT recalculated — .+?)$/m', $pa->cascade_output, $nr))
                            <div class="pf-warn" style="margin:6px 0; color:#9a3412;"><i class="mdi mdi-alert-outline"></i> <strong>{{ $nr[1] }}</strong>
                                <div style="margin-top:3px;">Give this item a cost (material cost / purchase, a production, or the missing unit conversion), then click Recalculate again.</div></div>
                        @endif
                        @if($csSections)
                            <div class="pf-warn" style="margin:6px 0; color:#9a3412;">
                                <i class="mdi mdi-alert-outline"></i> <strong>Done, with warnings</strong> — these kept their old cost:
                                @foreach($csSections as $sec)
                                    @if($sec['title'])<div style="margin-top:6px; font-weight:600;">{{ $sec['title'] }}</div>@endif
                                    <ul style="margin:4px 0 0 18px; padding:0;">
                                        @foreach($sec['items'] as $it)
                                            <li style="margin-bottom:2px;">{{ $it }}</li>
                                        @endforeach
                                    </ul>
                                @endforeach
                                <div style="margin-top:6px;">Give each item a cost (a purchase / material cost, a production) or add the missing unit conversion on the product, then click Recalculate again.</div>
                            </div>
                        @endif
                        @if($pa->cascade_output)
                            <details @if($cs === 'failed') open @endif>
                                <summary style="cursor:pointer; font-size:12px;">Recalculation report</summary>
                                <pre style="max-height:320px; overflow:auto; font-size:11px; background:#f8fafc; border:1px solid #e5e7eb; border-radius:6px; padding:8px; white-space:pre-wrap;">{{ $pa->cascade_output }}</pre>
                            </details>
                        @endif
                        @php $csStuck = $cs === 'running' && $pa->updated_at && \Carbon\Carbon::parse($pa->updated_at)->lt(now()->subMinutes(30)); @endphp
                        @if($csStuck)
                            <div class="pf-warn" style="margin:6px 0;">Running for more than 30 minutes — it may have stopped. Click <strong>Recalculate again</strong>; if it stops again, inform the system administrator.</div>
                        @endif
                        @if(in_array($cs, ['done', 'warning', 'failed']) || $csStuck)
                            <form method="post" action="{{ route('production.adjustment.recalculate', $pa->id) }}" style="margin-top:6px;">
                                @csrf
                                <button class="btn btn-sm btn-outline-secondary"><i class="mdi mdi-refresh"></i> Recalculate again</button>
                            </form>
                        @endif
                    @endif

                    {{-- ── History (audit log) ── --}}
                    @if(isset($history) && $history->isNotEmpty())
                        <div class="pf-section">History</div>
                        <table class="table pf-table">
                            <thead><tr><th style="width:150px;">When</th><th style="width:220px;">Action</th><th>Details</th><th style="width:140px;">By</th></tr></thead>
                            <tbody>
                            @foreach($history as $h)
                                <tr>
                                    <td>{{ sys_date($h->created_at) }} {{ \Carbon\Carbon::parse($h->created_at)->format('H:i') }}</td>
                                    <td>{{ $h->program }}</td>
                                    <td style="white-space:normal;">{{ $h->remarks }}</td>
                                    <td>{{ $h->user_name }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    @endif

                    {{-- ── Cancel ── --}}
                    @if($preview)
                        <div class="pf-note" style="margin-top:8px;">Nothing is saved yet. <a href="{{ route('production.adjustment.create') }}">Start over</a> to discard.</div>
                    @elseif((int) $pa->status !== 0 && !(in_array($pa->type, ['late', 'cancel_nostock']) && (int) $pa->status === 2))
                        <div class="pf-section">Cancel</div>
                        <form method="post" action="{{ route('production.adjustment.cancel', $pa->id) }}" class="submitbutton" style="align-items:flex-end;"
                              onsubmit="return confirm('Cancel {{ $pa->adjustment_no }}?{{ (int) $pa->status === 2 && in_array($pa->type, ['correction', 'correction_nostock']) ? ' The production is put back as it was and costs are recalculated.' : '' }}');">
                            @csrf
                            <div class="pf-field" style="flex:1; margin:0;">
                                <label class="required">Reason</label>
                                <input type="text" class="form-control" name="cancel_reason" maxlength="255" required>
                            </div>
                            <button class="btn btn-danger"><i class="mdi mdi-close-circle-outline"></i> Cancel adjustment</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0/dist/js/select2.min.js"></script>
<script>
// Correction: searchable replacement item; picking one reloads its units
if (window.jQuery && jQuery.fn.select2) {
    jQuery('.pa-item').select2({ width: '100%' }).on('change', function () {
        var row = this.dataset.row, $unit = jQuery('#pa-unit-' + row);
        $unit.html('<option value="">Loading…</option>');
        jQuery.get('{{ url('/get-units') }}/' + this.value, function (res) {
            $unit.empty();
            (res.units || []).forEach(function (u) { $unit.append(jQuery('<option>', { value: u.id, text: u.name })); });
            if (!$unit.children().length) { $unit.html('<option value="">No unit set up</option>'); }
        }).fail(function () { $unit.html('<option value="">No unit set up</option>'); });
    });
}
// Correction: add missing component rows
(function () {
    var tbody = document.querySelector('#linesForm table tbody'), tpl = document.getElementById('paAddTemplate');
    var seq = 1000 + document.querySelectorAll('.pa-add-row').length;
    function loadUnits(itemSel) {
        var $unit = jQuery(itemSel).closest('tr').find('.pa-add-unit'), want = $unit.attr('data-selected') || '';
        if (!itemSel.value) { $unit.html('<option value="">Select item first</option>'); return; }
        $unit.html('<option value="">Loading…</option>');
        jQuery.get('{{ url('/get-units') }}/' + itemSel.value, function (res) {
            $unit.empty();
            (res.units || []).forEach(function (u) { $unit.append(jQuery('<option>', { value: u.id, text: u.name, selected: String(u.id) === String(want) })); });
            if (!$unit.children().length) { $unit.html('<option value="">No unit set up</option>'); }
        }).fail(function () { $unit.html('<option value="">No unit set up</option>'); });
    }
    // line type comes from where the item sits on the BOM
    function setType(sel) {
        var opt = sel.options[sel.selectedIndex], tr = sel.closest('tr');
        var typ = opt && opt.getAttribute('data-type') ? opt.getAttribute('data-type') : 'component';
        tr.querySelector('.pa-add-type').value = typ;
        var lab = tr.querySelector('.pa-add-type-label');
        lab.textContent = sel.value ? (typ === 'byproduct' ? 'By-product' : 'Component') : '—';
        lab.style.color = sel.value ? '' : '#6b7280';
    }
    function wire(row) {
        var sel = row.querySelector('.pa-add-item');
        if (window.jQuery && jQuery.fn.select2) {
            jQuery(sel).select2({ width: '100%', placeholder: 'Search BOM item' }).on('change', function () { setType(this); loadUnits(this); });
        } else {
            sel.addEventListener('change', function () { setType(sel); loadUnits(sel); });
        }
        row.querySelector('.pa-add-remove').addEventListener('click', function () { row.remove(); });
        if (sel.value) loadUnits(sel);
    }
    document.querySelectorAll('.pa-add-row').forEach(wire);
    var btn = document.getElementById('paAddComponent');
    if (btn && tpl && tbody) {
        btn.addEventListener('click', function () {
            var holder = document.createElement('tbody');
            holder.innerHTML = tpl.innerHTML.replace(/__K__/g, String(seq++));
            var row = holder.querySelector('tr');
            tbody.appendChild(row);
            wire(row);
        });
    }
})();
// Production order: searchable (order no or product name)
if (window.jQuery && jQuery.fn.select2 && document.getElementById('paOrder')) {
    jQuery('#paOrder').select2({ placeholder: 'Search production order or product', width: '520px' })
        .on('select2:select', function () { this.form.submit(); });
}
</script>
@if(!empty($perBom))
<script>
// (2026-12-13) correction: quantity per the BOM for the corrected produced quantity (BOM line ÷ BOM header quantity)
(function () {
    var B = @json($perBom), produced = document.querySelector('.pa-produced');
    if (!produced) return;
    function cur(el, sel, fallback) { var x = sel ? document.querySelector(sel) : null; return x && x.value ? x.value : fallback; }
    function bomQty(span) {
        var row = span.dataset.row;
        var pu = cur(null, '#pa-unit-' + produced.dataset.row, String(B.unit));
        if (String(pu) !== String(B.unit)) return null;   // produced in another unit than the BOM
        var item = cur(null, '.pa-item[data-row="' + row + '"]', span.dataset.item);
        var unit = cur(null, '#pa-unit-' + row, span.dataset.unit);
        var per = (B[span.dataset.line] || {})[item + '-' + unit];
        if (per === undefined) return undefined;
        return ((parseFloat(produced.value) || 0) + (parseFloat(B.damaged) || 0)) * per;
    }
    function paint() {
        document.querySelectorAll('.pa-bom').forEach(function (span) {
            var q = bomQty(span);
            span.textContent = q === null ? 'BOM: produced unit differs' : (q === undefined ? 'Not on the BOM in this unit' : 'BOM: ' + q.toFixed(3));
            span.classList.toggle('off', q === null || q === undefined);
        });
    }
    document.addEventListener('input', function (e) { if (e.target === produced) paint(); });
    document.addEventListener('change', function (e) { if (e.target.matches('select')) paint(); });
    if (window.jQuery) jQuery(document).on('change', '.pa-item', function () { setTimeout(paint, 400); });
    var btn = document.getElementById('paUseBom');
    if (btn) btn.addEventListener('click', function () {
        var n = 0;
        document.querySelectorAll('.pa-bom').forEach(function (span) {
            var q = bomQty(span);
            if (typeof q !== 'number') return;
            var input = document.querySelector('.pa-new[data-row="' + span.dataset.row + '"]');
            if (!input) return;
            input.value = q.toFixed(3);
            input.dispatchEvent(new Event('input'));
            n++;
        });
        btn.innerHTML = '<i class="mdi mdi-check"></i> ' + n + ' line' + (n === 1 ? '' : 's') + ' set from the BOM';
        setTimeout(function () { btn.innerHTML = '<i class="mdi mdi-calculator-variant-outline"></i> Use BOM quantities'; }, 2500);
    });
    paint();
})();
</script>
@endif
@if($pa->type === 'correction' && $editable && $production)
    @include('production.adjustment._batch-pick', ['productionId' => $production->id])
@endif
<script>
(function () {
    var dec = {{ (int) $decimals }};
    document.querySelectorAll('.pa-new').forEach(function (input) {
        input.addEventListener('input', function () {
            var row = input.closest('tr');
            var diff = (parseFloat(input.value) || 0) - parseFloat(input.dataset.old || 0);
            row.querySelector('.pa-diff').textContent = diff.toFixed(3);
        });
    });
})();
</script>
@endsection
