@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
@include('production.partials.pf-style')
@php
    $mandatory = $center && (int) ($center->by_product_required ?? 0) === 1;
    $isPack    = $center && in_array(strtolower((string) $center->is_packing), ['yes', '1'], true);
    $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 4, '.', ''), '0'), '.');
    $hq  = (float) $bom->quantity > 0 ? (float) $bom->quantity : 1;   // (2026-12-13) header quantity
    $many = abs($hq - 1) > 0.00001;
@endphp
<style>
    .bomv .pf-grid { grid-template-columns: 2fr 1.2fr 1fr 1.2fr 1fr; }
    .bomv .pf-table td.per { text-align:right; font-variant-numeric:tabular-nums; color:#475569; width:140px; }
    .bomv .pf-table th.per { text-align:right; width:140px; }
    .bomv .pf-field .val { font-size:14px; font-weight:600; color:#0f172a; padding-top:2px; }
    .bomv .sec { margin-top:14px; border:1px solid #e2e8f0; border-radius:10px; background:#fff; overflow:hidden; }
    .bomv .sec-h { display:flex; align-items:center; justify-content:space-between; gap:8px; padding:9px 12px; border-bottom:1px solid #e2e8f0; background:#f8fafc; }
    .bomv .sec-h h6 { margin:0; font-size:13px; font-weight:700; color:#0f172a; }
    .bomv .sec-h .cnt { font-weight:500; color:#64748b; margin-left:6px; }
    .bomv .sec.req { border-color:#fdba74; }
    .bomv .sec.req .sec-h { background:#fff7ed; }
    .bomv .pf-table { margin:0; }
    .bomv .pf-table th:nth-child(1), .bomv .pf-table td:nth-child(1) { width:48px; color:#64748b; }
    .bomv .pf-table th:nth-child(3) { width:130px; }
    .bomv .pf-table th:nth-child(4) { width:140px; }
    .bomv .pf-table th:nth-child(5) { width:140px; text-align:right; }
    .bomv .pf-table td:nth-child(5) { text-align:right; font-variant-numeric:tabular-nums; font-weight:600; }
    .bomv .empty td { color:#94a3b8; text-align:center; padding:14px; }
    .bomv .tag { display:inline-block; font-size:11px; font-weight:600; padding:2px 8px; border-radius:999px; background:#f1f5f9; color:#475569; border:1px solid #e2e8f0; }
    .bomv .tag.mand { background:#fff7ed; color:#9a3412; border-color:#fed7aa; }
    .bomv .meta { display:flex; flex-wrap:wrap; gap:6px 18px; font-size:12px; color:#64748b; margin-top:10px; }
    .bomv .actions { display:flex; gap:6px; align-items:center; }
    @media (max-width: 900px) { .bomv .pf-grid { grid-template-columns: 1fr 1fr; } }
    @media (max-width: 560px) { .bomv .pf-grid { grid-template-columns: 1fr; } .bomv .pf-table th:nth-child(4){width:90px;} }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>BOM {{ $bom->invoice_no }}</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body prod-form bomv">
                    <div class="pf-toolbar">
                        <div>
                            
                            <div class="pf-sub">Quantities are for {{ $fmt($hq) }} {{ $unitName ?? 'unit' }} of the product made{{ $many ? ' — productions scale them to the quantity produced' : '' }}.</div>
                        </div>
                        <div class="actions">
                            <a href="{{ route('bom.edit', $bom->id) }}" class="btn btn-sm btn-primary"><i class="mdi mdi-pencil"></i> Edit</a>
                            @include('partials.back-link', ['url' => url('bom/list')])
                        </div>
                    </div>

                    @if(session('success'))<div class="pf-ok" style="margin:0 0 12px;">{{ session('success') }}</div>@endif
                    @if(!empty($areaProblem))
                        <div class="alert alert-danger" style="margin:0 0 12px;"><i class="mdi mdi-map-marker-off-outline"></i> <strong>No production area.</strong> {{ $areaProblem }}
                            <a href="{{ route('bom.edit', $bom->id) }}">Edit the BOM</a> and pick its area.</div>
                    @endif
                    @if(!empty($unitProblem))
                        <div class="alert alert-danger" style="margin:0 0 12px;"><i class="mdi mdi-block-helper"></i> <strong>Wrong unit.</strong> {{ $unitProblem }}
                            Productions from this BOM are blocked until it is fixed — <a href="{{ route('bom.edit', $bom->id) }}">edit the BOM</a>.</div>
                    @endif
                    @if($mandatory && $byProducts->isEmpty())
                        <div class="pf-warn" style="margin:0 0 12px;"><i class="mdi mdi-alert-outline"></i>
                            {{ $center->name }} requires a by-product, but this BOM has none. Productions from it will be blocked —
                            <a href="{{ route('bom.edit', $bom->id) }}">add a by-product</a>.</div>
                    @endif

                    <div class="pf-header">
                        <div class="pf-grid">
                            <div class="pf-field"><label>Product made</label><div class="val">{{ $bom->products->pluck('name')->implode(', ') ?: '—' }}</div></div>
                            <div class="pf-field"><label>Work center</label>
                                <div class="val">{{ $center->name ?? '—' }}
                                    @if($mandatory)<span class="tag mand" title="By-product mandatory">BP required</span>@endif
                                    @if($isPack)<span class="tag">Packing</span>@endif
                                </div>
                            </div>
                            <div class="pf-field"><label>Makes</label><div class="val" @if(!empty($unitProblem)) style="color:#b91c1c;" @endif>{{ $fmt($hq) }} {{ $unitName ?? '—' }}@if(!empty($unitProblem)) <span class="tag mand">not a packing unit</span>@endif</div></div>
                            <div class="pf-field"><label>Production area</label><div class="val" @if(!empty($areaProblem)) style="color:#b91c1c;" @endif>{{ $bom->productionarea->name ?? 'Not set' }}</div></div>
                            <div class="pf-field"><label>Created</label><div class="val">{{ $bom->in_date ? sys_date($bom->in_date) : '—' }}</div></div>
                        </div>
                        <div class="meta">
                            @if($creator)<span><i class="mdi mdi-account-outline"></i> {{ $creator }}</span>@endif
                            <span><i class="mdi mdi-factory"></i> {{ (int) ($productions->total ?? 0) }} production{{ (int) ($productions->total ?? 0) === 1 ? '' : 's' }}
                                @if((int) ($productions->pending ?? 0)) · {{ (int) $productions->pending }} pending @endif
                                @if($productions->last_date ?? null) · last {{ sys_date($productions->last_date) }} @endif
                            </span>
                        </div>
                    </div>

                    @foreach([['Components', $components, false], ['By-products', $byProducts, $mandatory]] as [$title, $rows, $req])
                        <div class="sec {{ $req ? 'req' : '' }}">
                            <div class="sec-h">
                                <h6>{{ $title }} <span class="cnt">({{ $rows->count() }})</span></h6>
                                @if($req)<span class="tag mand">Mandatory for this work center</span>@endif
                            </div>
                            <table class="table pf-table">
                                <thead><tr><th>#</th><th>Product</th><th>Type</th><th>Unit</th><th>Qty for {{ $fmt($hq) }} {{ $unitName ?? 'unit' }}</th>@if($many)<th class="per">Per 1 {{ $unitName ?? 'unit' }}</th>@endif</tr></thead>
                                <tbody>
                                @forelse($rows as $i => $r)
                                    <tr>
                                        <td>{{ $i + 1 }}</td>
                                        <td>{{ $r->product ?? 'Product #' . $r->product_id }}</td>
                                        <td>{{ $r->product_type ?? '—' }}</td>
                                        <td>{{ $r->unit ?? '—' }}</td>
                                        <td>{{ $fmt($r->qty) }}</td>
                                        @if($many)<td class="per">{{ $fmt($r->qty / $hq) }}</td>@endif
                                    </tr>
                                @empty
                                    <tr class="empty"><td colspan="{{ $many ? 6 : 5 }}">No {{ strtolower($title) }}.</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
