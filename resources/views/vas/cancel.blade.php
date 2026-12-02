@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
@include('production.partials.pf-style')
<style>.prod-form .pf-status { white-space: nowrap; word-break: normal; }</style>
@php
    $statusLabels = [0 => 'Cancelled', 1 => 'Pending', 2 => 'Confirmed'];
    $st = (int) $vas->status;
    $qtyFmt = fn($v) => number_format((float) $v, 3);
    $glDec  = \App\Models\Currancy::Store()->where('is_default', 1)->whereNull('deleted_at')->value('no_of_decimals') ?? 2;
@endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>VAS {{ $vas->invoice_no }}</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body prod-form pf-view">
                    <div class="pf-toolbar">
                        <div>
                            <div class="pf-title">
                                
                                <span class="pf-status s-{{ $st }}">{{ $statusLabels[$st] ?? $st }}</span>
                            </div>
                            <div class="pf-sub">Created {{ sys_date($vas->created_at) }}@if($createdBy) by {{ $createdBy }}@endif</div>
                        </div>
                        <div style="display:flex; gap:8px;">
                            <a href="{{ route('vas.view', $vas->id) }}" class="btn btn-sm btn-outline-secondary"><i class="mdi mdi-eye-outline"></i> View</a>
                            @include('partials.back-link', ['url' => route('vas.cancel.index')])
                        </div>
                    </div>

                    @if(session('success'))<div class="pf-ok" style="margin:0 0 12px;">{{ session('success') }}</div>@endif
                    @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

                    <div class="pf-header">
                        <div class="pf-grid">
                            <div class="pf-field span-4 pf-wide">
                                <label>Definition</label>
                                <input type="text" class="form-control" value="{{ $vas->vasDefinition->name ?? '' }}" readonly>
                            </div>
                            <div class="pf-field span-2">
                                <label>Activity</label>
                                <input type="text" class="form-control" value="{{ $vas->vasActivity->name ?? '' }}" readonly>
                            </div>
                            <div class="pf-field span-2">
                                <label>Location</label>
                                <input type="text" class="form-control" value="{{ $vas->locationStore->name ?? '' }}" readonly>
                            </div>
                            <div class="pf-field span-2">
                                <label>VAS Date</label>
                                <input type="text" class="form-control pf-highlight" value="{{ $vas->vas_date ? sys_date($vas->vas_date) : '' }}" readonly>
                            </div>
                            <div class="pf-field span-2">
                                <label>Batch</label>
                                <input type="text" class="form-control" value="{{ $vas->batch_no ?: '-' }}" readonly>
                            </div>
                        </div>
                        @if($vas->remarks)
                            <div class="pf-note" style="margin:0 0 10px;"><strong>Remarks:</strong> {{ $vas->remarks }}</div>
                        @endif
                    </div>

                    <ul class="nav nav-tabs" role="tablist">
                        <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#c-consumed" role="tab">Consumed</a></li>
                        <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#c-produced" role="tab">Produced</a></li>
                        @if($st === 2)
                            <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#c-stock" role="tab">Stock to Reverse</a></li>
                            <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#c-gl" role="tab">GL to Remove</a></li>
                        @endif
                    </ul>
                    <div class="tab-content">
                        @foreach(['consumed' => $vas->consumedProducts, 'produced' => $vas->producedProducts] as $key => $rows)
                            <div class="tab-pane fade {{ $key === 'consumed' ? 'show active' : '' }}" id="c-{{ $key }}" role="tabpanel">
                                <table class="table pf-table">
                                    <thead>
                                        <tr>
                                            <th>Product</th>
                                            <th class="col-type">Type</th>
                                            <th class="col-unit">Unit</th>
                                            <th class="num-col">Planned</th>
                                            <th class="num-col">Actual</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    @forelse($rows as $r)
                                        <tr>
                                            <td>{{ $r->product->name ?? '' }}</td>
                                            <td><span class="badge">{{ $r->product->product_type ?? '-' }}</span></td>
                                            <td>{{ $r->unit->name ?? '' }}</td>
                                            <td class="num-col">{{ $qtyFmt($r->planned_quantity) }}</td>
                                            <td class="num-col">{{ $qtyFmt($r->actual_quantity) }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="pf-empty">None</td></tr>
                                    @endforelse
                                    </tbody>
                                </table>
                            </div>
                        @endforeach

                        @if($st === 2)
                            <div class="tab-pane fade" id="c-stock" role="tabpanel">
                                <table class="table pf-table">
                                    <thead>
                                        <tr>
                                            <th>Item</th>
                                            <th class="col-unit">Unit</th>
                                            <th style="width:160px;">Warehouse</th>
                                            <th class="col-batch">Batch</th>
                                            <th class="num-col col-qty">Was In</th>
                                            <th class="num-col col-qty">Was Out</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    @forelse($movements as $m)
                                        <tr>
                                            <td>{{ $names[$m->item_id] ?? ('#' . $m->item_id) }}</td>
                                            <td>{{ $unitNames[$m->unit] ?? '' }}</td>
                                            <td>{{ $warehouseNames[$m->warehouse_id] ?? '' }}</td>
                                            <td>{{ $m->batch_code ?: '-' }}</td>
                                            <td class="num-col pf-in">{{ (float) $m->in_qty > 0 ? $qtyFmt($m->in_qty) : '' }}</td>
                                            <td class="num-col pf-out">{{ (float) $m->out_qty > 0 ? $qtyFmt($m->out_qty) : '' }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="6" class="pf-empty">No stock movements</td></tr>
                                    @endforelse
                                    </tbody>
                                </table>
                                <div class="pf-note">Cancelling posts the opposite of each row: produced items go out, consumed items come back in.</div>
                            </div>
                            <div class="tab-pane fade" id="c-gl" role="tabpanel">
                                <table class="table pf-table">
                                    <thead>
                                        <tr><th style="width:240px;">Account</th><th>Description</th><th class="num-col">Debit</th><th class="num-col">Credit</th></tr>
                                    </thead>
                                    <tbody>
                                    @forelse($glEntries as $g)
                                        <tr>
                                            <td>{{ $g->account_name ?? '—' }}</td>
                                            <td style="font-size:12px;">{{ $g->description }}</td>
                                            <td class="num-col">{{ (float) $g->dr > 0 ? number_format((float) $g->dr, $glDec) : '' }}</td>
                                            <td class="num-col">{{ (float) $g->cr > 0 ? number_format((float) $g->cr, $glDec) : '' }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="pf-empty">No GL entries posted</td></tr>
                                    @endforelse
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>

                    {{-- Cancel --}}
                    @if(in_array($st, [1, 2]))
                        @if(!empty($blockers))
                            <div class="pf-warn">
                                <strong>Cannot cancel yet</strong> — produced stock has already been used or sold:
                                <ul style="margin:6px 0 0 18px; padding:0;">@foreach($blockers as $b)<li>{{ $b }}</li>@endforeach</ul>
                                Cancel those documents first.
                            </div>
                        @else
                            <form method="post" action="{{ route('vas.cancel', $vas->id) }}" class="submitbutton" style="align-items:flex-end;"
                                  onsubmit="return confirm('{{ $st === 2 ? 'Cancel CONFIRMED VAS ' . $vas->invoice_no . '? Stock will be reversed and its GL entries removed.' : 'Cancel pending VAS ' . $vas->invoice_no . '?' }}');">
                                @csrf
                                <div class="pf-field" style="flex:1; margin:0;">
                                    <label>Reason for cancelling</label>
                                    <input type="text" class="form-control" name="cancel_reason" maxlength="255" placeholder="Optional">
                                </div>
                                <button type="submit" class="btn btn-danger"><i class="mdi mdi-close-circle"></i> Cancel VAS</button>
                            </form>
                            @if($st === 2)
                                <div class="pf-note">This VAS is confirmed: its stock movements are reversed, its GL entries and cost record removed, and labels not printed yet are cancelled.</div>
                            @endif
                        @endif
                    @else
                        <div class="pf-note" style="margin-top:14px;">This VAS is already cancelled.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
