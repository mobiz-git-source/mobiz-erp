@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
@include('production.partials.pf-style')
<style>.prod-form .pf-status { white-space: nowrap; word-break: normal; }</style>
@php
    $dec   = $currencyDecimals ?? 2;
    $money = fn ($v) => number_format((float) $v, $dec);
    $q3    = fn ($v) => number_format((float) $v, 3);
    $hasInsufficient = !empty($plan['insufficient']);
    $hasMissingCost  = !empty($plan['missing']);
    $blocked = $hasInsufficient || $hasMissingCost || empty($plan['produced']);
@endphp
<style>
    .vas-confirm .pf-table td { white-space: normal !important; }
    .vas-confirm .vas-short td { background:#fef2f2 !important; }
    .vas-confirm .vas-fifo { font-size:11px; color:var(--pf-muted); margin-top:3px; }
    .vas-confirm .vas-ref { font-size:11px; color:var(--pf-muted); }
    .vas-confirm .vp { display:inline-block; padding:2px 9px; border-radius:999px; font-size:11px; font-weight:600; white-space:nowrap; }
    .vas-confirm .p-mat { background:#f1f5f9; color:#334155; } .vas-confirm .p-prod { background:var(--pf-accent-soft); color:var(--pf-accent); }
    .vas-confirm .p-cust { background:#fffbeb; color:#b45309; } .vas-confirm .p-none { background:#fef2f2; color:#b91c1c; }
    .vas-confirm .vas-total td { background:var(--pf-accent-soft) !important; font-weight:700; color:var(--pf-accent); }
    .vas-confirm .vas-err { background:#fef2f2; border:1px solid #fecaca; color:#991b1b; border-radius:8px; padding:9px 12px; font-size:12.5px; margin-bottom:10px; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Confirm VAS · {{ $vas->invoice_no }}</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body prod-form vas-confirm">
                    <div class="pf-toolbar">
                        <div class="pf-title">
                            
                            <span class="pf-status s-1">Pending</span>
                        </div>
                        <div style="display:flex; gap:8px;">
                            <a href="{{ route('vas.edit', $vas->id) }}" class="btn btn-sm btn-outline-primary"><i class="mdi mdi-pencil-outline"></i> Edit</a>
                            @include('partials.back-link', ['url' => route('vas.pending'), 'label' => 'Pending'])
                        </div>
                    </div>

                    @if(session('error'))<div class="vas-err"><i class="mdi mdi-alert-circle"></i> {{ session('error') }}</div>@endif
                    @if(session('success'))<div class="pf-ok" style="margin:0 0 10px;">{{ session('success') }}</div>@endif
                    @if($errors->any())
                        <div class="vas-err"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                    @endif

                    <div class="pf-summary">
                        <div class="pf-kpi"><div class="k">VAS</div><div class="v" style="font-size:14px;">{{ $vas->vasDefinition->name ?? '—' }}</div></div>
                        <div class="pf-kpi"><div class="k">Date · Location</div><div class="v" style="font-size:14px;">{{ sys_date($vas->vas_date) }} · {{ $vas->locationStore->name ?? '—' }}</div></div>
                        <div class="pf-kpi"><div class="k">Batch · Expiry</div><div class="v" style="font-size:14px;">{{ $plan['batch'] }} · {{ sys_date($plan['expiry']) }}</div></div>
                        <div class="pf-kpi" style="background:var(--pf-accent-soft); border-color:#c9c8f0;"><div class="k">Total cost</div><div class="v" style="color:var(--pf-accent);">{{ $money($plan['total']) }}</div></div>
                    </div>
                    @if($vas->vasActivity || $vas->remarks)
                        <div class="vas-ref" style="margin:-6px 0 10px;">
                            @if($vas->vasActivity)<strong>Activity:</strong> {{ $vas->vasActivity->name }} @endif
                            @if($vas->remarks) · <strong>Remarks:</strong> {{ $vas->remarks }} @endif
                        </div>
                    @endif

                    @if($hasInsufficient)
                        <div class="vas-err"><strong>Insufficient stock:</strong> {{ implode(', ', $plan['insufficient']) }}. Add stock or change the actual quantity before confirming.</div>
                    @endif
                    @if($hasMissingCost)
                        <div class="vas-err"><strong>No cost found:</strong> {{ implode(', ', $plan['missing']) }}. Enter a material cost or confirm its production first — otherwise the VAS would be costed at 0.</div>
                    @endif
                    @if(empty($plan['produced']))
                        <div class="vas-err">Enter the produced quantity — the VAS cost goes to the produced item.</div>
                    @endif

                    {{-- Consumed: stock + cost, like the production confirm --}}
                    <div class="pf-section">Consumed — stock and cost</div>
                    <div>
                        <table class="table pf-table">
                            <thead>
                                <tr>
                                    <th>Item</th><th>Unit</th><th class="num-col">Planned</th><th class="num-col">Actual</th><th class="num-col">Available</th>
                                    <th class="num-col">Unit cost</th><th class="num-col">Cost</th><th>Source</th><th>Source reference</th>
                                </tr>
                            </thead>
                            <tbody>
                            @forelse($plan['consumed'] as $c)
                                @php
                                    $pill = $c['customer'] ? 'p-cust' : ($c['unit_cost'] <= 0 ? 'p-none' : (stripos((string) $c['source'], 'production') !== false ? 'p-prod' : 'p-mat'));
                                @endphp
                                <tr @if($c['short'] > 0) class="vas-short" @endif>
                                    <td>
                                        <strong>{{ $c['product_name'] }}</strong>
                                        @if($c['fifo'])
                                            <div class="vas-fifo">
                                                @foreach($c['fifo'] as $f)
                                                    {{ $f['batch'] ?: 'no batch' }}@if($f['expiry']) (exp {{ sys_date($f['expiry']) }})@endif: {{ $q3($f['take']) }}@if(!$loop->last) · @endif
                                                @endforeach
                                            </div>
                                        @endif
                                        @if($c['short'] > 0)<div class="vas-fifo" style="color:#b91c1c;">Short by {{ $q3($c['short']) }} {{ $c['unit_name'] }}</div>@endif
                                    </td>
                                    <td>{{ $c['unit_name'] }}</td>
                                    <td class="num-col">{{ $q3($c['planned']) }}</td>
                                    <td class="num-col"><strong>{{ $q3($c['qty']) }}</strong></td>
                                    <td class="num-col" style="color:{{ $c['short'] > 0 ? '#b91c1c' : '#047857' }};">{{ $q3($c['available']) }}</td>
                                    <td class="num-col">{{ $money($c['unit_cost']) }}</td>
                                    <td class="num-col">{{ $money($c['cost']) }}</td>
                                    <td><span class="vp {{ $pill }}">{{ $c['customer'] ? 'Customer Supplied' : ($c['unit_cost'] > 0 ? $c['source'] : 'No cost') }}</span></td>
                                    <td class="vas-ref">{{ $c['source_ref'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="9" class="text-center text-muted">No consumed item with an actual quantity</td></tr>
                            @endforelse
                            @if($plan['consumed'])
                                <tr class="vas-total"><td colspan="6" class="num-col">Total cost</td><td class="num-col">{{ $money($plan['total']) }}</td><td colspan="2"></td></tr>
                            @endif
                            </tbody>
                        </table>
                    </div>

                    {{-- Produced: stock in with batch / dates, cost per unit --}}
                    <div class="pf-section">Produced — stock in, cost and label</div>
                    <div>
                        <table class="table pf-table">
                            <thead>
                                <tr>
                                    <th>Item</th><th>Unit</th><th class="num-col">Planned</th><th class="num-col">Actual</th>
                                    <th>Batch</th><th>Prod date</th><th>Expiry</th><th class="num-col">Cost</th><th class="num-col">Cost / unit</th><th>Label</th>
                                </tr>
                            </thead>
                            <tbody>
                            @forelse($plan['produced'] as $p)
                                <tr>
                                    <td><strong>{{ $p['product_name'] }}</strong></td>
                                    <td>{{ $p['unit_name'] }}</td>
                                    <td class="num-col">{{ $q3($p['planned']) }}</td>
                                    <td class="num-col"><strong>{{ $q3($p['qty']) }}</strong></td>
                                    <td><code>{{ $plan['batch'] }}</code></td>
                                    <td>{{ sys_date($plan['prod_date']) }}</td>
                                    <td>{{ sys_date($plan['expiry']) }}</td>
                                    <td class="num-col">{{ $money($p['cost']) }}</td>
                                    <td class="num-col"><strong>{{ number_format((float) $p['unit_cost'], $dec) }}</strong></td>
                                    <td>@if(($p['product_type'] ?? '') === 'Finished')<span class="vp p-prod">{{ (int) ceil($p['qty']) }} labels</span>@else<span class="vas-ref">—</span>@endif</td>
                                </tr>
                            @empty
                                <tr><td colspan="10" class="text-center text-muted">No produced item with an actual quantity</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if(count($plan['produced']) > 1)
                        <div class="vas-ref">The total cost is split over the produced items by quantity (in base units).</div>
                    @endif

                    <div class="pf-note" style="margin-top:12px;">
                        Confirming takes the consumed items out of stock (oldest batch first), puts the produced items in stock with
                        batch <strong>{{ $plan['batch'] }}</strong>, prod date {{ sys_date($plan['prod_date']) }} and expiry {{ sys_date($plan['expiry']) }},
                        records the cost on the produced item (used for its sales COGS) and posts the GL. Labels for finished items are sent to
                        {{ $plan['warehouse']->name ?? 'the location' }}'s printer.
                    </div>

                    <form id="confirmForm" action="{{ route('vas.confirm.post', $vas->id) }}" method="post" class="mt-2">
                        @csrf
                        <div class="pf-header" style="margin:12px 0 0;"><div class="pf-grid"><div class="pf-field" style="grid-column:1 / -1;"><label>Confirmation notes</label><input type="text" class="form-control" name="confirmation_notes" placeholder="Optional"></div></div></div>
                        <div class="submitbutton">
                            <button type="submit" class="btn btn-success" id="confirmBtn" @if($blocked) disabled @endif>
                                <i class="mdi mdi-check-circle"></i> Confirm VAS
                            </button>
                            <a href="{{ route('vas.pending') }}" class="btn btn-light">Cancel</a>
                            @if($blocked)<span class="text-danger" style="font-size:12.5px;"><i class="mdi mdi-alert"></i> Fix the issues above to confirm</span>@endif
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
    $('#confirmForm').on('submit', function (e) {
        if (!confirm('Confirm {{ $vas->invoice_no }}?\n\n• Consumed items leave stock (oldest batch first)\n• Produced items enter stock, batch {{ $plan['batch'] }}\n• Cost {{ $money($plan['total']) }} recorded and GL posted\n• Labels sent to the printer')) {
            e.preventDefault();
            return false;
        }
        $('#confirmBtn').prop('disabled', true).html('<i class="mdi mdi-loading mdi-spin"></i> Confirming...');
    });
});
</script>
@endsection
