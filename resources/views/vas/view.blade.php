@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
@include('production.partials.pf-style')
<style>.prod-form .pf-status { white-space: nowrap; word-break: normal; }</style>
@php
    $statusLabels = [0 => 'Cancelled', 1 => 'Pending', 2 => 'Confirmed'];
    $st    = (int) $vas->status;
    $dec   = $currencyDecimals ?? 2;
    $money = fn ($v) => number_format((float) $v, $dec);
    $q3    = fn ($v) => number_format((float) $v, 3);
    $costed = $st === 2 && (float) ($vas->total_cost ?? 0) > 0;
    $jobStatus = ['pending' => 's-1', 'done' => 's-2', 'error' => 's-0', 'cancelled' => 's-0'];
@endphp
<style>
    .vas-view .pf-table td { white-space: normal !important; }
    .vas-view .vas-ref { font-size:11px; color:var(--pf-muted); }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>VAS {{ $vas->invoice_no }}</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body prod-form pf-view vas-view">
                    <div class="pf-toolbar">
                        <div>
                            <div class="pf-title">
                                
                                <span class="pf-status s-{{ $st }}">{{ $statusLabels[$st] ?? $st }}</span>
                            </div>
                            <div class="pf-sub">Created {{ sys_date($vas->created_at) }}@if(!empty($userNames[$vas->user_id])) by {{ $userNames[$vas->user_id] }}@endif</div>
                        </div>
                        <div style="display:flex; gap:8px;">
                            @if($st === 1)
                                <a href="{{ route('vas.edit', $vas->id) }}" class="btn btn-sm btn-outline-primary"><i class="mdi mdi-pencil-outline"></i> Edit</a>
                                <a href="{{ route('vas.confirm.page', $vas->id) }}" class="btn btn-sm btn-success"><i class="mdi mdi-check-circle-outline"></i> Confirm</a>
                            @endif
                            @if(in_array($st, [1, 2]))
                                <a href="{{ route('vas.cancel.page', $vas->id) }}" class="btn btn-sm btn-outline-danger"><i class="mdi mdi-close-circle-outline"></i> Cancel</a>
                            @endif
                            @include('partials.back-link', ['url' => route('vas.list'), 'label' => 'VAS list'])
                        </div>
                    </div>

                    @if($message = Session::get('success'))<div class="pf-ok" style="margin:0 0 12px;">{{ $message }}</div>@endif
                    @if($message = Session::get('error'))<div class="alert alert-danger">{{ $message }}</div>@endif

                    <div class="pf-header">
                        <div class="pf-grid">
                            <div class="pf-field span-4 pf-wide">
                                <label>Definition</label>
                                <input type="text" class="form-control" value="{{ $vas->vasDefinition->name ?? '' }}{{ !empty($vas->vasDefinition->code) ? ' (' . $vas->vasDefinition->code . ')' : '' }}" readonly>
                            </div>
                            <div class="pf-field span-2">
                                <label>VAS Date</label>
                                <input type="text" class="form-control pf-highlight" value="{{ $vas->vas_date ? sys_date($vas->vas_date) : '' }}" readonly>
                            </div>
                            <div class="pf-field span-2">
                                <label>Location</label>
                                <input type="text" class="form-control" value="{{ $vas->locationStore->name ?? '' }}" readonly>
                            </div>
                            <div class="pf-field span-2">
                                <label>Activity</label>
                                <input type="text" class="form-control" value="{{ $vas->vasActivity->name ?? '' }}" readonly>
                            </div>
                            <div class="pf-field span-2">
                                <label>Batch</label>
                                <input type="text" class="form-control" value="{{ $vas->batch_no ?: ($st === 1 ? 'Auto (VAS date)' : '-') }}" readonly>
                            </div>
                            @if($st === 2)
                                <div class="pf-field span-2">
                                    <label>Expiry</label>
                                    <input type="text" class="form-control" value="{{ !empty($vas->expiry_date) ? sys_date($vas->expiry_date) : '-' }}" readonly>
                                </div>
                                <div class="pf-field span-2">
                                    <label>Total cost</label>
                                    <input type="text" class="form-control pf-highlight" style="text-align:right;" value="{{ $costed ? $money($vas->total_cost) : '-' }}" readonly>
                                </div>
                            @endif
                        </div>
                        @if($vas->remarks)
                            <div class="pf-note" style="margin:0 0 10px;"><strong>Remarks:</strong> {{ $vas->remarks }}</div>
                        @endif
                    </div>

                    <ul class="nav nav-tabs" role="tablist">
                        <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#v-consumed" role="tab">Consumed</a></li>
                        <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#v-produced" role="tab">Produced</a></li>
                        @if($printJobs->isNotEmpty())
                            <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#v-labels" role="tab">Labels <span class="pf-pill">{{ $printJobs->count() }}</span></a></li>
                        @endif
                    </ul>
                    <div class="tab-content">
                        <div class="tab-pane fade show active" id="v-consumed" role="tabpanel">
                            <table class="table pf-table">
                                <thead>
                                    <tr>
                                        <th>Item</th><th class="col-unit">Unit</th><th class="num-col">Planned</th><th class="num-col">Actual</th>
                                        @if($costed)<th class="num-col">Unit cost</th><th class="num-col">Cost</th><th>Source</th>@endif
                                    </tr>
                                </thead>
                                <tbody>
                                @forelse($vas->consumedProducts as $r)
                                    <tr>
                                        <td>{{ $r->product->name ?? ('#' . $r->product_id) }}</td>
                                        <td>{{ $r->unit->name ?? '' }}</td>
                                        <td class="num-col">{{ $q3($r->planned_quantity) }}</td>
                                        <td class="num-col"><strong>{{ $q3($r->actual_quantity) }}</strong></td>
                                        @if($costed)
                                            <td class="num-col">{{ $money($r->unit_cost ?? 0) }}</td>
                                            <td class="num-col">{{ $money($r->cost ?? 0) }}</td>
                                            <td><span class="pf-pill">{{ $r->cost_source ?: '—' }}</span>
                                                @if(!empty($r->cost_source_ref))<div class="vas-ref">{{ $r->cost_source_ref }}</div>@endif</td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr><td colspan="{{ $costed ? 7 : 4 }}" class="pf-empty">No consumed items</td></tr>
                                @endforelse
                                </tbody>
                                @if($costed)
                                    <tfoot><tr><th colspan="5" class="num-col">Total cost</th><th class="num-col">{{ $money($vas->total_cost) }}</th><th></th></tr></tfoot>
                                @endif
                            </table>
                        </div>
                        <div class="tab-pane fade" id="v-produced" role="tabpanel">
                            <table class="table pf-table">
                                <thead>
                                    <tr>
                                        <th>Item</th><th class="col-unit">Unit</th><th class="num-col">Planned</th><th class="num-col">Actual</th>
                                        @if($costed)<th class="num-col">Cost</th><th class="num-col">Cost / unit</th>@endif
                                    </tr>
                                </thead>
                                <tbody>
                                @forelse($vas->producedProducts as $r)
                                    <tr>
                                        <td>{{ $r->product->name ?? ('#' . $r->product_id) }}</td>
                                        <td>{{ $r->unit->name ?? '' }}</td>
                                        <td class="num-col">{{ $q3($r->planned_quantity) }}</td>
                                        <td class="num-col"><strong>{{ $q3($r->actual_quantity) }}</strong></td>
                                        @if($costed)
                                            <td class="num-col">{{ $money($r->cost ?? 0) }}</td>
                                            <td class="num-col"><strong>{{ $money($r->unit_cost ?? 0) }}</strong></td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr><td colspan="{{ $costed ? 6 : 4 }}" class="pf-empty">No produced items</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                        @if($printJobs->isNotEmpty())
                            <div class="tab-pane fade" id="v-labels" role="tabpanel">
                                <table class="table pf-table">
                                    <thead>
                                        <tr><th>Item</th><th style="width:110px;">Batch</th><th style="width:110px;">Expiry</th><th style="width:90px;">Location</th>
                                            <th class="num-col" style="width:100px;">Labels</th><th class="num-col" style="width:100px;">Printed</th><th style="width:110px;">Status</th></tr>
                                    </thead>
                                    <tbody>
                                    @foreach($printJobs as $j)
                                        @php $z = json_decode($j->zpl_data, true) ?: []; @endphp
                                        <tr>
                                            <td>{{ $z['product_name'] ?? '-' }}</td>
                                            <td>{{ $z['batch_no'] ?? '-' }}</td>
                                            <td>{{ !empty($z['exp_date']) ? sys_date($z['exp_date']) : '-' }}</td>
                                            <td>{{ $j->location_code ?: '-' }}</td>
                                            <td class="num-col">{{ $j->quantity }}</td>
                                            <td class="num-col">{{ $j->printed_quantity ?? 0 }}</td>
                                            <td><span class="pf-status {{ $jobStatus[$j->status] ?? '' }}">{{ ucfirst($j->status) }}</span>
                                                @if($j->error_remarks)<div class="vas-ref">{{ $j->error_remarks }}</div>@endif</td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
