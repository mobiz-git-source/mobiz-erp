@extends('layouts.layout')
@section('content')
<style>
/* ═══════════ End Shift (scoped to .es) ═══════════ */
.es {
    --es-accent: #4b49ac;
    --es-accent-soft: #eeedfb;
    --es-line: #eceef4;
    --es-border: #dfe2ea;
    --es-text: #1f2937;
    --es-muted: #6b7280;
    --es-faint: #9ca3af;
    --es-ok: #15803d;
    --es-warn: #b45309;
    color: var(--es-text);
    font-size: 13px;
    padding: 24px 28px 32px;
}
@media (max-width: 767px) { .es { padding: 16px; } }
.es * { box-sizing: border-box; }

.es-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 12px; margin-bottom: 18px; }
.es-head h4 { margin: 0 0 4px; font-size: 22px; font-weight: 700; color: var(--es-text); }
.es-head p { margin: 0; color: var(--es-muted); font-size: 12px; }
.es-pill { display: inline-flex; align-items: center; gap: 6px; padding: 3px 10px; border-radius: 999px; background: var(--es-accent-soft); color: var(--es-accent); font-weight: 600; font-size: 12px; }

/* Steps */
.es-steps { display: flex; gap: 8px; align-items: center; }
.es-step { display: flex; align-items: center; gap: 8px; color: var(--es-faint); font-weight: 600; font-size: 12px; }
.es-step .n { width: 22px; height: 22px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; border: 2px solid currentColor; font-size: 11px; }
.es-step.active { color: var(--es-accent); }
.es-step.done { color: var(--es-ok); }
.es-step-sep { width: 28px; height: 2px; background: var(--es-line); }

/* Cards */
.es-card { background: #fff; border: 1px solid var(--es-line); border-radius: 10px; margin-bottom: 16px; overflow: hidden; }
.es-card-h { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 12px 16px; border-bottom: 1px solid var(--es-line); }
.es-card-h h5 { margin: 0; font-size: 14px; font-weight: 700; }
.es-card-h .sub { font-size: 12px; color: var(--es-muted); }
.es-card-b { padding: 14px 16px; }
.es-grid { display: grid; grid-template-columns: minmax(0, 2fr) minmax(0, 1fr); gap: 16px; }
@media (max-width: 1199px) { .es-grid { grid-template-columns: 1fr; } }

.es-section-title { font-size: 11px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; color: var(--es-muted); margin: 14px 0 6px; }
.es-section-title:first-child { margin-top: 0; }

/* Tables */
.es-table { width: 100%; border-collapse: separate; border-spacing: 0; border: 1px solid #e6e8ef; border-radius: 8px; overflow: hidden; }
.es-table th { background: #f5f6fa; color: #4b5563; font-size: 11px; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; padding: 8px 10px; border-bottom: 1px solid #e6e8ef; text-align: left; white-space: nowrap; }
.es-table td { padding: 6px 10px; border-bottom: 1px solid #f0f1f5; vertical-align: middle; }
.es-table tr:last-child td { border-bottom: 0; }
.es-table tbody tr:hover td { background: #fafaff; }
.es-table .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
.es-table tfoot td { background: #f9fafb; font-weight: 700; border-top: 1px solid #e6e8ef; }
.es-table .item { font-weight: 500; }

.es .form-control { height: 32px !important; padding: 4px 10px !important; font-size: 13px; border: 1px solid var(--es-border) !important; border-radius: 6px !important; box-shadow: none !important; text-align: right; font-variant-numeric: tabular-nums; }
.es .form-control:focus { border-color: var(--es-accent) !important; box-shadow: 0 0 0 3px rgba(75,73,172,.12) !important; }
.es .form-control[readonly] { background: #f4f5f9 !important; color: #374151 !important; }
.es .form-control.auto { background: var(--es-accent-soft) !important; border-color: #c9c8ee !important; color: #2a2878 !important; font-weight: 600; }

/* Allocation lists inside cells */
.es-alloc { list-style: none; margin: 0; padding: 0; }
.es-alloc li { display: flex; justify-content: space-between; gap: 10px; padding: 2px 0; }
.es-alloc .nm { color: #374151; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.es-alloc .q { font-variant-numeric: tabular-nums; font-weight: 600; white-space: nowrap; }
.es-alloc .extra { color: var(--es-warn); font-weight: 600; }
.es-muted { color: var(--es-faint); }
.es-prodno { font-weight: 700; color: var(--es-accent); white-space: nowrap; }

/* KPI */
.es-kpis { display: flex; flex-wrap: wrap; gap: 12px; margin-bottom: 14px; }
.es-kpi { flex: 1 1 150px; border: 1px solid var(--es-line); border-radius: 8px; padding: 10px 12px; background: #fafbfd; }
.es-kpi .l { font-size: 11px; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; color: var(--es-muted); }
.es-kpi .v { font-size: 20px; font-weight: 700; margin-top: 2px; font-variant-numeric: tabular-nums; }

/* Buttons & notes */
.es-actions { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
.es-btn { height: 36px; padding: 0 18px; border-radius: 7px; font-size: 13px; font-weight: 600; border: 1px solid var(--es-accent); background: var(--es-accent); color: #fff; display: inline-flex; align-items: center; gap: 6px; cursor: pointer; }
.es-btn:hover { filter: brightness(1.08); }
.es-btn.ghost { background: #fff; color: var(--es-accent); }
.es-btn:disabled { opacity: .45; cursor: not-allowed; }
.es-note { font-size: 12px; color: var(--es-muted); }
.es-stale { display: none; color: var(--es-warn); font-weight: 600; font-size: 12px; }
.es-empty { padding: 18px; text-align: center; color: var(--es-faint); }
.es-alloc-miss { border: 1px solid #f3c9c9; background: #fdf3f3; color: #9f1d1d; border-radius: 10px; padding: 12px 16px; margin-bottom: 16px; display: flex; gap: 12px; align-items: flex-start; }
.es-alloc-miss i { font-size: 20px; line-height: 1; }
.es-alloc-miss ul { margin: 4px 0 6px; padding-left: 18px; }
.es-alloc-miss a { font-weight: 600; }
</style>

@php
    $fmt = fn($v) => number_format((float) $v, 3);
    $shiftName = $currentShift->name ?? 'Current shift';
    // Only the work centers this shift's productions use
    $usedWc = $production->pluck('work_center_id')->filter()->unique();
    $shownWorkCenters = $usedWc->isNotEmpty() ? $workCenter->whereIn('id', $usedWc) : $workCenter;
    $missingAllocation = $missingAllocation ?? [];
    $allocLabour = $allocLabour ?? [];
    $olderOpen = $olderOpen ?? collect();
    $includeOlder = $includeOlder ?? false;
@endphp

<div class="main-panel">
<div class="content-wrapper">
<div class="es">

    {{-- ── Header ── --}}
    <div class="es-head">
        <div>
            <h4>End Shift</h4>
            <p>
                <span class="es-pill"><i class="mdi mdi-calendar-clock"></i> {{ sys_date($shiftDate) }} · {{ $shiftName }}</span>
                &nbsp; {{ $production->count() }} open production(s)
                &nbsp;<span style="color:var(--es-faint);">→ next: {{ sys_date($nextShiftDate) }} · {{ $nextShift->name ?? '' }}</span>
            </p>
        </div>
        <div class="es-steps">
            <span class="es-step {{ $calculated ? 'done' : 'active' }}"><span class="n">{{ $calculated ? '✓' : '1' }}</span> Shift totals</span>
            <span class="es-step-sep"></span>
            <span class="es-step {{ $calculated ? 'active' : '' }}"><span class="n">2</span> Review &amp; close</span>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    {{-- (2026-11-06) open productions of this shift from other dates: not closed with this date unless ticked --}}
    @if($olderOpen->isNotEmpty())
        <div class="alert alert-warning" style="display:flex;gap:12px;align-items:flex-start">
            <i class="mdi mdi-calendar-alert" style="font-size:20px;line-height:1"></i>
            <div style="flex:1">
                <strong>{{ $olderOpen->count() }} open production(s) of {{ $shiftName }} are from another date</strong>
                {{ $includeOlder ? '— included in this close.' : '— not included in this close (' . sys_date($shiftDate) . ').' }}
                <details style="margin-top:4px"><summary style="cursor:pointer">Show them</summary>
                    <table class="es-table" style="margin-top:6px;max-width:720px">
                        <thead><tr><th>Prod no</th><th>Batch</th><th>Product</th><th class="num">Qty</th><th>Shift date</th></tr></thead>
                        <tbody>@foreach($olderOpen as $o)<tr><td class="es-prodno">{{ $o->invoice_no }}</td><td>{{ $o->batch_no }}</td><td>{{ $o->productName }}</td><td class="num">{{ $fmt($o->quantity) }}</td><td>{{ sys_date($o->work_day) }}</td></tr>@endforeach</tbody>
                    </table>
                </details>
                <div style="margin-top:6px">
                    @if($includeOlder)
                        <a href="{{ route('production.endshift.form') }}" class="es-btn ghost" style="height:30px">Leave them out</a>
                    @else
                        <a href="{{ route('production.endshift.form', ['include_older' => 1]) }}" class="es-btn ghost" style="height:30px"
                           onclick="return confirm('Include {{ $olderOpen->count() }} production(s) from other dates in this close? They will get a share of this shift\'s totals.');">Include them in this close</a>
                    @endif
                    <span class="es-note">&nbsp;They keep their own shift date for the reports.</span>
                </div>
            </div>
        </div>
    @endif

    {{-- (2026-11-06) labour allocation is required for every work center with productions --}}
    @if(count($missingAllocation))
        <div class="es-alloc-miss">
            <i class="mdi mdi-account-alert-outline"></i>
            <div>
                <strong>Labour allocation missing — the shift can't be closed yet.</strong>
                No employees are marked present for {{ $shiftName }} in:
                <ul>@foreach($missingAllocation as $m)<li>{{ $m }}</li>@endforeach</ul>
                @if(Route::has('work-center-labor-allocations.create'))
                    <a href="{{ route('work-center-labor-allocations.create') }}" target="_blank">Add labour allocation <i class="mdi mdi-open-in-new"></i></a>, then reload this page.
                @else
                    Add it in Work Center Labour Allocation, then reload this page.
                @endif
            </div>
        </div>
    @endif

    @if($production->isEmpty())
        <div class="es-card">
            <div class="es-card-h">
                <h5>No production in {{ sys_date($shiftDate) }} · {{ $shiftName }}</h5>
                <span class="sub">Holiday or shift not run?</span>
            </div>
            <div class="es-card-b">
                <p style="margin:0; color:var(--es-muted);">
                    Nothing to close. If this shift didn't run, skip it from
                    <a href="{{ url('production-detail/list') }}">Production List</a> to move to
                    <strong>{{ sys_date($nextShiftDate) }} · {{ $nextShift->name ?? '' }}</strong>.
                </p>
            </div>
        </div>
    @else

    {{-- ══════════ STEP 1 — Shift totals ══════════ --}}
    <form id="esTotals" action="{{ url('get-filter-production') }}" method="get">
    @if($includeOlder)<input type="hidden" name="include_older" value="1">@endif
    <div class="es-card">
        <div class="es-card-h">
            <h5>1 · Shift totals</h5>
            <span class="sub">Enter what was used and produced in the whole shift — it is shared across the productions below</span>
        </div>
        <div class="es-card-b">

            @if(count($consumed))
            <div class="es-section-title">Consumed</div>
            <table class="es-table">
                <thead><tr>
                    <th>Item</th><th class="num">Opening</th><th class="num">Received</th>
                    <th class="num">Balance</th><th class="num">Consumed</th>
                </tr></thead>
                <tbody>
                @foreach($consumed as $i => $c)
                    <tr>
                        <td class="item">
                            <input type="hidden" name="product_id[]" value="{{ $c['id'] }}">
                            {{ $c['name'] }}
                        </td>
                        <td style="width:150px;"><input type="text" class="form-control openingBalance" name="openingBalance[]" value="{{ $c['opening'] }}" readonly></td>
                        <td style="width:150px;"><input type="number" step="0.001" min="0" class="form-control QtyReceived" name="QtyReceived[]" value="{{ $c['received'] }}" oninput="esConsumed(this)" required></td>
                        <td style="width:150px;"><input type="number" step="0.001" min="0" class="form-control QtyBalance" name="QtyBalance[]" value="{{ $c['balance'] }}" oninput="esConsumed(this)" required></td>
                        <td style="width:150px;"><input type="text" class="form-control auto consumed_quantity" name="consumed_quantity[]" value="{{ $c['consumed'] }}" readonly></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            <div class="es-note mt-1">Consumed = Opening + Received − Balance. Shared by what the productions that use it produced:
                @php $sb = $sharedBreakdown ?? []; @endphp
                @if($sb)
                    @foreach($sb as $b)
                        <strong>{{ $fmt($b['qty']) }} {{ $b['unit'] }}</strong> of {{ $b['product'] }}
                        <span style="opacity:.75">({{ implode(', ', array_slice($b['invoices'], 0, 6)) }}{{ count($b['invoices']) > 6 ? ' +' . (count($b['invoices']) - 6) . ' more' : '' }})</span>{{ !$loop->last ? ';' : '' }}
                    @endforeach
                    @if(count($sb) > 1) — total {{ $fmt($sumQtyProduced) }}. @endif
                @else
                    {{ $fmt($sumQtyProduced) }} in total.
                @endif
            </div>
            @if(!empty($sharedMixedUnits))
                <div class="es-note mt-1" style="color:#be123c; font-weight:600;">
                    <i class="mdi mdi-alert-outline"></i> These productions are in different units — the quantities are added as entered,
                    so the split is not proportional. Check the productions' units before closing the shift.</div>
            @endif
            <input type="hidden" name="totalproducedqty" value="{{ $sumQtyProduced }}">
            @endif

            @if(count($produced))
            <div class="es-section-title">By-products</div>
            <table class="es-table">
                <thead><tr><th>Item</th><th class="num">Produced this shift</th></tr></thead>
                <tbody>
                @foreach($produced as $p)
                    <tr>
                        <td class="item"><input type="hidden" name="produced_product_id[]" value="{{ $p['id'] }}">{{ $p['name'] }}</td>
                        <td style="width:220px;"><input type="number" step="0.001" min="0" class="form-control" name="produced[]" value="{{ $p['qty'] === '' ? 0 : $p['qty'] }}" required></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            <div class="es-note mt-1">Shared by what each production consumed.</div>
            @endif

            @if(count($wastage))
            <div class="es-section-title">Wastage</div>
            <table class="es-table">
                <thead><tr><th>Item</th><th class="num">Total this shift</th><th>Unit</th><th>Shared across</th></tr></thead>
                <tbody>
                @foreach($wastage as $w)
                    <tr>
                        <td class="item"><input type="hidden" name="wastage_product_id[]" value="{{ $w['id'] }}">{{ $w['name'] }}</td>
                        <td style="width:220px;"><input type="number" step="0.001" min="0" class="form-control" name="wastage_qty[]" value="{{ $w['qty'] }}" required></td>
                        <td>{{ $w['unit'] ?? '-' }}</td>
                        <td class="es-muted">{{ $w['productions'] }} production(s), by chocolate used</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            <div class="es-note mt-1">Enter 0 if there was no wastage. Each production's share is added to its chocolate component (cost) and booked as wastage.</div>
            @endif

            @if(!count($consumed) && !count($produced) && !count($wastage))
                <div class="es-note">This shift's productions use no shift-wise items — just review and close below.</div>
            @endif

            <div class="es-actions mt-3">
                <button type="submit" class="es-btn {{ $calculated ? 'ghost' : '' }}">
                    <i class="mdi mdi-calculator-variant"></i> {{ $calculated ? 'Recalculate' : 'Calculate split' }}
                </button>
                <span class="es-stale" id="esStale"><i class="mdi mdi-alert"></i> Totals changed — recalculate before closing the shift.</span>
            </div>
        </div>
    </div>
    </form>

    {{-- ══════════ STEP 2 — Review & close ══════════ --}}
    @if($calculated)
    <form id="esClose" action="{{ url('update-shift-end') }}" method="post">
        @csrf
        @if($includeOlder)<input type="hidden" name="include_older" value="1">@endif
        {{-- Step 1 values travel with the close (validated and saved there) --}}
        @foreach($consumed as $c)
            <input type="hidden" name="product_id[]" value="{{ $c['id'] }}">
            <input type="hidden" name="openingBalance[]" value="{{ $c['opening'] }}">
            <input type="hidden" name="QtyReceived[]" value="{{ $c['received'] }}">
            <input type="hidden" name="QtyBalance[]" value="{{ $c['balance'] }}">
            <input type="hidden" name="consumed_quantity[]" value="{{ $c['consumed'] }}">
        @endforeach
        <input type="hidden" name="totalproducedqty" value="{{ $sumQtyProduced }}">
        @foreach($produced as $p)
            <input type="hidden" name="produced[]" value="{{ $p['qty'] }}">
        @endforeach

        @if(!empty($earlyNotes))
            <div class="alert alert-info">
                <strong>Early-confirmed productions</strong> (Production Adjustment) already used part of the totals — only the rest is shared below:
                <ul class="mb-0">@foreach($earlyNotes as $n)<li>{{ $n }}</li>@endforeach</ul>
            </div>
        @endif

        @if(!empty($wastageWarnings))
            <div class="alert alert-warning">
                <strong>Wastage:</strong>
                <ul class="mb-0">@foreach($wastageWarnings as $w)<li>{{ $w }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="es-grid">
            {{-- Allocation per production --}}
            <div class="es-card">
                <div class="es-card-h">
                    <h5>2 · Share per production</h5>
                    <span class="sub">Saved to each production when you close the shift</span>
                </div>
                <div class="es-card-b" style="padding:0; overflow-x:auto;">
                    @php $totCons = 0; $totBy = 0; $totWaste = 0; @endphp
                    <table class="es-table" style="border:0; border-radius:0;">
                        <thead><tr>
                            <th>Prod No</th><th>Product</th><th class="num">Qty</th>
                            <th>Consumed</th><th>By-products</th><th>Wastage &amp; chocolate added</th>
                        </tr></thead>
                        <tbody>
                        @foreach($production as $prod)
                            <tr>
                                <td class="es-prodno">
                                    <input type="hidden" name="production_id[]" value="{{ $prod->id }}">
                                    {{ $prod->invoice_no }}
                                </td>
                                <td>{{ $prod->productName }}</td>
                                <td class="num">{{ $fmt($prod->quantity) }}</td>
                                <td>
                                    @if($prod->combonetDetail->count())
                                    <ul class="es-alloc">
                                        @foreach($prod->combonetDetail as $cd)
                                            @php $totCons += (float) $cd->calculated_value; @endphp
                                            <li>
                                                <input type="hidden" name="combonet_id[]" value="{{ $cd->id }}">
                                                <input type="hidden" name="combonet_qty[]" value="{{ $cd->calculated_value ?? 0 }}">
                                                <span class="nm" title="{{ $cd->producName }}">{{ $cd->producName }}</span>
                                                <span class="q">{{ $fmt($cd->calculated_value) }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                    @else <span class="es-muted">—</span> @endif
                                </td>
                                <td>
                                    @if($prod->byproductdetail->count())
                                    <ul class="es-alloc">
                                        @foreach($prod->byproductdetail as $bd)
                                            @php $totBy += (float) $bd->calculatedpro_value; @endphp
                                            <li>
                                                <input type="hidden" name="byproduct_id[]" value="{{ $bd->id }}">
                                                <input type="hidden" name="byproduct_qty[]" value="{{ $bd->calculatedpro_value ?? 0 }}">
                                                <span class="nm" title="{{ $bd->producName }}">{{ $bd->producName }}</span>
                                                <span class="q">{{ $fmt($bd->calculatedpro_value) }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                    @else <span class="es-muted">—</span> @endif
                                </td>
                                <td>
                                    @if(!empty($prod->wastageRows))
                                    <ul class="es-alloc">
                                        @foreach($prod->wastageRows as $waste)
                                            @php $totWaste += (float) $waste['share_kg']; @endphp
                                            <li>
                                                <input type="hidden" name="wastage_byproduct_id[]" value="{{ $waste['byproduct_id'] }}">
                                                <input type="hidden" name="wastage_byproduct_qty[]" value="{{ $waste['waste_qty'] }}">
                                                <span class="nm">{{ $waste['waste_product'] }}</span>
                                                <span class="q">{{ $fmt($waste['waste_qty']) }}</span>
                                            </li>
                                            @foreach($waste['sources'] as $src)
                                                <li>
                                                    <input type="hidden" name="wastage_source_id[]" value="{{ $src['detail_id'] }}">
                                                    <input type="hidden" name="wastage_source_qty[]" value="{{ $src['new_qty'] }}">
                                                    <span class="nm" title="{{ $src['product'] }}: {{ $fmt($src['before']) }} → {{ $fmt($src['new_qty']) }}">{{ $src['product'] }}</span>
                                                    <span class="q extra">+{{ $fmt($src['extra']) }}</span>
                                                </li>
                                            @endforeach
                                        @endforeach
                                    </ul>
                                    @else <span class="es-muted">—</span> @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="3">Total shared</td>
                                <td class="num">{{ $fmt($totCons) }}</td>
                                <td class="num">{{ $fmt($totBy) }}</td>
                                <td class="num">{{ $fmt($totWaste) }} KG</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            {{-- Labour & hours --}}
            <div>
                <div class="es-card">
                    <div class="es-card-h"><h5>Labour</h5><span class="sub">per work center</span></div>
                    <div class="es-card-b">
                        <table class="es-table">
                            <thead><tr><th>Work center</th><th class="num">No. of labours</th></tr></thead>
                            <tbody>
                            @foreach($shownWorkCenters as $index => $wc)
                                <tr>
                                    <td class="item"><input type="hidden" name="workCenter_id[]" value="{{ $wc->id }}">{{ $wc->name }}</td>
                                    <td style="width:130px;"><input type="number" min="0" step="1" class="form-control" name="no_of_labors[]" value="{{ old('no_of_labors.' . $loop->index, $allocLabour[$wc->id] ?? '') }}" required title="From the labour allocation (employees present)"></td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="es-card">
                    <div class="es-card-h"><h5>Working hours</h5></div>
                    <div class="es-card-b">
                        <div class="es-kpis" style="margin:0;">
                            <div class="es-kpi" style="background:#fff;">
                                <div class="l">Regular</div>
                                <input type="number" step="0.01" min="0" class="form-control mt-1" name="regular_hours" id="regular_hours" value="{{ old('regular_hours') }}" required>
                            </div>
                            <div class="es-kpi" style="background:#fff;">
                                <div class="l">OT</div>
                                <input type="number" step="0.01" min="0" class="form-control mt-1" name="ot_hours" id="ot_hours" value="{{ old('ot_hours', 0) }}" required>
                            </div>
                            <div class="es-kpi">
                                <div class="l">Total</div>
                                <input type="text" class="form-control auto mt-1" name="total_hours" id="total_hours" value="{{ old('total_hours') }}" readonly required>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="es-actions">
                    @if(count($missingAllocation))<span class="es-note" style="color:#9f1d1d;font-weight:600;">Labour allocation missing — see the note at the top.</span>@endif
                    <button type="submit" class="es-btn" id="esCloseBtn" @if(count($missingAllocation)) disabled title="Add the labour allocation first" @endif
                            onclick="return confirm('Close {{ $shiftName }}? The shares above are saved to {{ $production->count() }} production(s) and the next shift starts.');">
                        <i class="mdi mdi-lock-check"></i> Close shift
                    </button>
                </div>
            </div>
        </div>
    </form>
    @endif
    @endif

</div>
</div>
</div>
@endsection

@section('script')
<script>
// Consumed = Opening + Received − Balance
function esConsumed(el) {
    var row = el.closest('tr');
    var opening  = parseFloat(row.querySelector('.openingBalance').value) || 0;
    var received = parseFloat(row.querySelector('.QtyReceived').value) || 0;
    var balance  = parseFloat(row.querySelector('.QtyBalance').value) || 0;
    row.querySelector('.consumed_quantity').value = (opening + received - balance).toFixed(3);
}

(function () {
    // Total hours = Regular + OT
    var reg = document.getElementById('regular_hours'), ot = document.getElementById('ot_hours'), tot = document.getElementById('total_hours');
    function hours() { if (tot) tot.value = ((parseFloat(reg.value) || 0) + (parseFloat(ot.value) || 0)).toFixed(2); }
    if (reg && ot) { reg.addEventListener('input', hours); ot.addEventListener('input', hours); hours(); }

    // If totals change after Calculate, the shares below are out of date:
    // block Close until the user recalculates.
    var totals = document.getElementById('esTotals'), closeBtn = document.getElementById('esCloseBtn'), stale = document.getElementById('esStale');
    if (totals && closeBtn) {
        totals.addEventListener('input', function () {
            closeBtn.disabled = true;
            if (stale) stale.style.display = 'inline';
        });
    }
})();
</script>
@endsection
