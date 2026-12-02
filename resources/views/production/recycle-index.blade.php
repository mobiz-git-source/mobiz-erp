@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
@include('production.partials.pf-style')
@php
    $statusLabels = [0 => 'Cancelled', 1 => 'Pending', 2 => 'Confirmed'];
    $qtyFmt = fn($v) => number_format((float) $v, 3);
@endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Recycle</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body prod-form">
                    <div class="pf-toolbar">
                        <div>
                            
                            <div class="pf-sub">Damaged items broken down into their components (reverse BOM), with the rest booked as scrap.</div>
                        </div>
                        <div style="display:flex; gap:8px;">
                            <a href="{{ route('warehouse.index') }}" class="btn btn-sm btn-outline-secondary"><i class="mdi mdi-link-variant"></i> Damage links (Warehouse)</a>
                            <a href="{{ route('production.recycle.create') }}" class="btn btn-sm btn-primary"><i class="mdi mdi-plus"></i> New recycle</a>
                        </div>
                    </div>

                    @if(session('success'))
                        <div class="pf-ok" style="margin:0 0 12px;">{{ session('success') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="alert alert-danger"><ul style="margin:0;">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                    @endif

                    <div class="pf-section">Damaged stock waiting to be recycled</div>
                    <table class="table pf-table">
                        <thead>
                            <tr>
                                <th style="width:200px;">Damage Warehouse</th>
                                <th>Product</th>
                                <th class="num-col">Balance</th>
                                <th class="col-unit">Base Unit</th>
                                <th style="width:120px;"></th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($damageStock as $ds)
                            <tr>
                                <td>{{ $ds->warehouse_name }}</td>
                                <td>{{ $ds->product_name }}</td>
                                <td class="num-col">{{ $qtyFmt($ds->balance) }}</td>
                                <td>{{ $baseUnits[$ds->item_id] ?? '' }}</td>
                                <td style="text-align:right;">
                                    <a class="btn btn-sm btn-outline-primary btn-sm-icon"
                                       href="{{ route('production.recycle.create', ['warehouse_id' => $ds->warehouse_id, 'product_id' => $ds->item_id]) }}"><i class="mdi mdi-recycle"></i> Recycle</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="pf-empty">No damaged stock in the linked damage warehouses</td></tr>
                        @endforelse
                        </tbody>
                    </table>

                    <div class="pf-section">Recycles</div>
                    <table class="table pf-table">
                        <thead>
                            <tr>
                                <th style="width:40px;">#</th>
                                <th style="width:110px;">Recycle No</th>
                                <th style="width:110px;">Date</th>
                                <th>Damaged Product</th>
                                <th class="num-col">Qty</th>
                                <th class="col-unit">Unit</th>
                                <th>From</th>
                                <th>Recovered To</th>
                                <th style="width:120px;">Status</th>
                                <th style="width:90px;"></th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($recycles as $i => $r)
                            <tr>
                                <td>{{ $recycles->firstItem() + $i }}</td>
                                <td><a href="{{ route('production.recycle.view', $r->id) }}">{{ $r->invoice_no }}</a></td>
                                <td>{{ sys_date($r->recycle_date) }}</td>
                                <td>{{ $r->product_name }}</td>
                                <td class="num-col">{{ $qtyFmt($r->quantity) }}</td>
                                <td>{{ $r->unit_name }}</td>
                                <td>{{ $r->damage_warehouse }}</td>
                                <td>{{ $r->target_warehouse }}</td>
                                <td><span class="pf-status s-{{ (int) $r->status }}">{{ $statusLabels[(int) $r->status] ?? $r->status }}</span></td>
                                <td style="text-align:right;">
                                    <a href="{{ route('production.recycle.view', $r->id) }}" class="btn btn-sm btn-outline-secondary btn-sm-icon"><i class="mdi mdi-eye"></i></a>
                                    @if((int) $r->status === 1)
                                        <a href="{{ route('production.recycle.edit', $r->id) }}" class="btn btn-sm btn-outline-primary btn-sm-icon"><i class="mdi mdi-pencil"></i></a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="10" class="pf-empty">No recycles yet</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                    <div style="margin-top:12px;">{{ $recycles->links('pagination::bootstrap-4') }}</div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
