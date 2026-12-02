@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
@include('production.partials.pf-style')
@php
    $statusLabels = [0 => 'Cancelled', 1 => 'Pending', 2 => 'Confirmed'];
    $st = (int) $recycle->status;
    $qtyFmt = fn($v) => number_format((float) $v, 3);
    $pname = fn($id) => optional($products->get($id))->name ?? ('#' . $id);
    $ptype = fn($id) => optional($products->get($id))->product_type ?? '-';
    $gapKg = $damagedKg - $recoveredKg - $scrapKg;
    $qcPending = $items->filter(fn($i) => (float) $i->actual_quantity > 0
        && !in_array(optional($qcStatuses[$i->product_id] ?? null)->status, ['Approved', 'Rejected'], true))->count();
    $qcRejected = $items->filter(fn($i) => (float) $i->actual_quantity > 0
        && optional($qcStatuses[$i->product_id] ?? null)->status === 'Rejected')->count();
@endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Recycle {{ $recycle->invoice_no }}</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body prod-form pf-view">
                    <div class="pf-toolbar">
                        <div>
                            <div class="pf-title">
                                
                                <span class="pf-status s-{{ $st }}">{{ $statusLabels[$st] ?? $st }}</span>
                            </div>
                            <div class="pf-sub">
                                Created {{ sys_date($recycle->created_at) }}@if(isset($userNames[$recycle->user_id])) by {{ $userNames[$recycle->user_id] }}@endif
                                @if($st === 2 && $recycle->confirmed_at)
                                    · Confirmed {{ sys_date($recycle->confirmed_at) }}@if(isset($userNames[$recycle->confirmed_by])) by {{ $userNames[$recycle->confirmed_by] }}@endif
                                @endif
                            </div>
                        </div>
                        <div style="display:flex; gap:8px; align-items:center;">
                            @if($st === 1)
                                <a href="{{ route('production.recycle.edit', $recycle->id) }}" class="btn btn-sm btn-outline-primary"><i class="mdi mdi-pencil"></i> Edit</a>
                                <form method="post" action="{{ route('production.recycle.cancel', $recycle->id) }}" onsubmit="return confirm('Cancel this recycle?');" style="margin:0;">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-danger"><i class="mdi mdi-close-circle"></i> Cancel</button>
                                </form>
                                <form method="post" action="{{ route('production.recycle.confirm', $recycle->id) }}" onsubmit="return confirm('Confirm recycle {{ $recycle->invoice_no }}? This moves the stock.');" style="margin:0;">
                                    @csrf
                                    <button class="btn btn-sm btn-primary" {{ $qcPending > 0 ? 'disabled' : '' }}><i class="mdi mdi-check-circle-outline"></i> Confirm</button>
                                </form>
                            @endif
                            @include('partials.back-link', ['url' => route('production.recycle.index')])
                        </div>
                    </div>

                    @if(session('success'))
                        <div class="pf-ok" style="margin:0 0 12px;">{{ session('success') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="alert alert-danger"><ul style="margin:0;">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                    @endif

                    <div class="pf-header">
                        <div class="pf-grid">
                            <div class="pf-field span-5 pf-wide">
                                <label>Damaged Product</label>
                                <input type="text" class="form-control" value="{{ $pname($recycle->product_id) }}" readonly>
                            </div>
                            <div class="pf-field span-1">
                                <label>Unit</label>
                                <input type="text" class="form-control" value="{{ $units[$recycle->unit_id] ?? '' }}" readonly>
                            </div>
                            <div class="pf-field span-2">
                                <label>Qty</label>
                                <input type="text" class="form-control" value="{{ $qtyFmt($recycle->quantity) }}" readonly style="text-align:right;">
                            </div>
                            <div class="pf-field span-2">
                                <label>Date</label>
                                <input type="text" class="form-control pf-highlight" value="{{ sys_date($recycle->recycle_date) }}" readonly>
                            </div>
                            <div class="pf-field span-2">
                                <label>BOM (reversed)</label>
                                <input type="text" class="form-control" value="{{ $bomNo ?? '—' }}" readonly>
                            </div>
                            <div class="pf-field span-4">
                                <label>From Damage Warehouse</label>
                                <input type="text" class="form-control" value="{{ $warehouses[$recycle->damage_warehouse_id] ?? '' }}" readonly>
                            </div>
                            <div class="pf-field span-4">
                                <label>Components To</label>
                                <input type="text" class="form-control" value="{{ $warehouses[$recycle->target_warehouse_id] ?? '' }}" readonly>
                            </div>
                            <div class="pf-field span-4">
                                <label>Scrap To</label>
                                <input type="text" class="form-control" value="{{ $recycle->scrap_warehouse_id ? ($warehouses[$recycle->scrap_warehouse_id] ?? '') : '—' }}" readonly>
                            </div>
                        </div>
                    </div>

                    <div class="pf-summary">
                        <div class="pf-kpi"><div class="k">Damaged</div><div class="v">{{ $qtyFmt($damagedKg) }} <small>KG</small></div></div>
                        <div class="pf-kpi"><div class="k">Recovered</div><div class="v">{{ $qtyFmt($recoveredKg) }} <small>KG</small></div></div>
                        <div class="pf-kpi"><div class="k">Scrap</div><div class="v">{{ $qtyFmt($scrapKg) }} <small>KG</small></div></div>
                        <div class="pf-kpi"><div class="k">Unaccounted</div>
                            <div class="v" style="color:{{ abs($gapKg) < 0.001 ? '#15803d' : ($gapKg < 0 ? '#be123c' : '#a16207') }};">{{ $qtyFmt($gapKg) }} <small>KG</small></div>
                        </div>
                    </div>

                    @if($st === 2)
                        @php $money = fn($v) => number_format((float) $v, $decimals); $lv = (float) ($recycle->loss_value ?? 0); @endphp
                        <div class="pf-summary">
                            <div class="pf-kpi"><div class="k">Damaged value released</div><div class="v">{{ $money($recycle->damaged_value ?? 0) }}</div></div>
                            <div class="pf-kpi"><div class="k">Recovered value</div><div class="v">{{ $money($recycle->recovered_value ?? 0) }}</div></div>
                            <div class="pf-kpi"><div class="k">Scrap value</div><div class="v">{{ $money($recycle->scrap_value ?? 0) }}</div></div>
                            <div class="pf-kpi"><div class="k">{{ $lv < 0 ? 'Recycle gain' : 'Recycle loss' }}</div>
                                <div class="v" style="color:{{ $lv > 0 ? '#be123c' : ($lv < 0 ? '#15803d' : 'inherit') }};">{{ $money(abs($lv)) }}</div>
                                @if($lossAccountName)<div class="pf-sub">{{ $lossAccountName }}</div>@endif
                            </div>
                        </div>
                    @endif

                    @if($st === 1 && $qcPending > 0)
                        <div class="pf-warn" style="margin:0 0 12px;">QC must approve the recovered components before this recycle can be confirmed — {{ $qcPending }} waiting. Use <strong>Send to QC</strong> on each component.</div>
                    @endif
                    @if($st === 1 && $qcRejected > 0)
                        <div class="pf-warn" style="margin:0 0 12px;">{{ $qcRejected }} component(s) rejected by QC — they will not be added to stock; their value is written off with the recycle loss.</div>
                    @endif

                    @if($st === 1 && $available !== null && $available + 0.0005 < (float) $recycle->quantity)
                        <div class="pf-warn" style="margin:0 0 12px;">Only {{ $qtyFmt($available) }} {{ $units[$recycle->unit_id] ?? '' }} of damaged stock is available — confirming will fail until the qty is reduced.</div>
                    @elseif($st === 1 && abs($gapKg) >= 0.001 && $damagedKg > 0)
                        <div class="pf-warn" style="margin:0 0 12px;">
                            {{ $gapKg > 0 ? 'Recovered + scrap is ' . $qtyFmt($gapKg) . ' KG less than the damaged weight.' : 'Recovered + scrap is ' . $qtyFmt(-$gapKg) . ' KG more than the damaged weight.' }}
                            Check the quantities before confirming.
                        </div>
                    @endif

                    <ul class="nav nav-tabs" role="tablist">
                        <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#r-items" role="tab">Recovered Components</a></li>
                        <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#r-scrap" role="tab">Scrap</a></li>
                        @if($st === 2)
                            <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#r-stock" role="tab">Stock Movements</a></li>
                            <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#r-gl" role="tab">Accounting</a></li>
                        @endif
                    </ul>
                    <div class="tab-content">
                        <div class="tab-pane fade show active" id="r-items" role="tabpanel">
                            <table class="table pf-table">
                                <thead>
                                    <tr>
                                        <th>Component</th>
                                        <th class="col-type">Type</th>
                                        <th class="col-unit">Unit</th>
                                        <th class="num-col">Expected</th>
                                        <th class="num-col">Recovered</th>
                                        <th class="num-col">Difference</th>
                                        <th style="width:190px;">QC</th>
                                    </tr>
                                </thead>
                                <tbody>
                                @forelse($items as $it)
                                    @php $diff = (float) $it->actual_quantity - (float) $it->expected_quantity; @endphp
                                    <tr>
                                        <td>{{ $pname($it->product_id) }}</td>
                                        <td><span class="badge">{{ $ptype($it->product_id) }}</span></td>
                                        <td>{{ $units[$it->unit_id] ?? '' }}</td>
                                        <td class="num-col">{{ $qtyFmt($it->expected_quantity) }}</td>
                                        <td class="num-col">{{ $qtyFmt($it->actual_quantity) }}</td>
                                        <td class="num-col {{ $diff < -0.0005 ? 'diff-up' : ($diff > 0.0005 ? 'diff-down' : '') }}">{{ abs($diff) < 0.0005 ? '—' : ($diff > 0 ? '+' : '') . $qtyFmt($diff) }}</td>
                                        <td>
                                            @php $qc = $qcStatuses[$it->product_id] ?? null; @endphp
                                            @if((float) $it->actual_quantity <= 0)
                                                <span class="pf-sub">—</span>
                                            @elseif($qc)
                                                <a href="{{ route('quality-control.show', $qc->id) }}" class="pf-status {{ $qc->status === 'Approved' ? 's-2' : ($qc->status === 'Rejected' ? 's-0' : 's-1') }}" title="{{ $qc->qc_number }}">{{ $qc->status }}</a>
                                                @if($st === 1 && $qc->status !== 'Approved')
                                                    <a href="{{ route('quality-control.create', ['recycle_id' => $recycle->id, 'recycle_item_id' => $it->id]) }}" class="btn btn-sm btn-outline-secondary btn-sm-icon" style="margin-left:4px;">Re-check</a>
                                                @endif
                                            @elseif($st === 1)
                                                <a href="{{ route('quality-control.create', ['recycle_id' => $recycle->id, 'recycle_item_id' => $it->id]) }}" class="btn btn-sm btn-outline-primary btn-sm-icon"><i class="mdi mdi-clipboard-check-outline"></i> Send to QC</a>
                                            @else
                                                <span class="pf-sub">No QC</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="pf-empty">No components recovered</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="tab-pane fade" id="r-scrap" role="tabpanel">
                            <table class="table pf-table">
                                <thead>
                                    <tr><th>Scrap Product</th><th class="col-unit">Unit</th><th class="num-col">Qty</th><th>Warehouse</th></tr>
                                </thead>
                                <tbody>
                                @if((float) $recycle->scrap_quantity > 0)
                                    <tr>
                                        <td>{{ $pname($recycle->scrap_product_id) }}</td>
                                        <td>{{ $units[$recycle->scrap_unit_id] ?? '' }}</td>
                                        <td class="num-col">{{ $qtyFmt($recycle->scrap_quantity) }}</td>
                                        <td>{{ $warehouses[$recycle->scrap_warehouse_id] ?? '' }}</td>
                                    </tr>
                                @else
                                    <tr><td colspan="4" class="pf-empty">No scrap</td></tr>
                                @endif
                                </tbody>
                            </table>
                        </div>
                        @if($st === 2)
                            <div class="tab-pane fade" id="r-stock" role="tabpanel">
                                <table class="table pf-table">
                                    <thead>
                                        <tr>
                                            <th>Item</th>
                                            <th class="col-unit">Unit</th>
                                            <th style="width:180px;">Warehouse</th>
                                            <th class="col-batch">Batch</th>
                                            <th class="num-col col-qty">In</th>
                                            <th class="num-col col-qty">Out</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    @foreach($movements as $m)
                                        <tr>
                                            <td>{{ $pname($m->item_id) }}</td>
                                            <td>{{ $units[$m->unit] ?? '' }}</td>
                                            <td>{{ $warehouses[$m->warehouse_id] ?? '' }}</td>
                                            <td>{{ $m->batch_code ?: '-' }}</td>
                                            <td class="num-col pf-in">{{ (float) $m->in_qty > 0 ? $qtyFmt($m->in_qty) : '' }}</td>
                                            <td class="num-col pf-out">{{ (float) $m->out_qty > 0 ? $qtyFmt($m->out_qty) : '' }}</td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <div class="tab-pane fade" id="r-gl" role="tabpanel">
                                <table class="table pf-table">
                                    <thead><tr><th style="width:240px;">Account</th><th>Description</th><th class="num-col">Debit</th><th class="num-col">Credit</th></tr></thead>
                                    <tbody>
                                    @forelse($glEntries as $g)
                                        <tr>
                                            <td>{{ $g->account_name ?? '—' }}</td>
                                            <td style="font-size:12px;">{{ $g->description }}</td>
                                            <td class="num-col">{{ (float) $g->dr > 0 ? number_format((float) $g->dr, $decimals) : '' }}</td>
                                            <td class="num-col">{{ (float) $g->cr > 0 ? number_format((float) $g->cr, $decimals) : '' }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="pf-empty">No GL entries (account posting off, or nothing of value moved)</td></tr>
                                    @endforelse
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>

                    @if($recycle->remarks)
                        <dl class="pf-dl"><dt>Remarks</dt><dd>{{ $recycle->remarks }}</dd></dl>
                    @endif
                    <div class="pf-note" style="margin-top:14px;">Damaged stock carries the share of cost its production gave it. Recycling releases that value: recovered components and scrap come in at their current cost, and the difference is posted as a recycle loss or gain.</div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
