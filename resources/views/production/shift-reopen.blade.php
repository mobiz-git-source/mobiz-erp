@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
@include('production.partials.pf-style')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Reopen Shift</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body prod-form">
                    <div class="pf-toolbar">
                        <div>
                            
                            <div class="pf-sub">Undo a shift that was closed by mistake. Current shift:
                                <span class="pf-pill">{{ $currentShift->name ?? '—' }}</span></div>
                        </div>
                        <div style="display:flex; gap:8px;">
                            <a href="{{ route('production.adjustment.index') }}" class="btn btn-sm btn-outline-primary" title="Correct a closed shift without reopening it"><i class="mdi mdi-tune-variant"></i> Production Adjustments</a>
                            <a href="{{ route('production.endshift.form') }}" class="btn btn-sm btn-outline-secondary"><i class="mdi mdi-clock-end"></i> End Shift</a>
                        </div>
                    </div>

                    @if(session('success'))<div class="pf-ok" style="margin:0 0 12px;">{{ session('success') }}</div>@endif
                    @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
                    @if ($errors->any())
                        <div class="alert alert-danger"><ul style="margin:0;">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                    @endif

                    {{-- ── Latest close (with snapshot) ── --}}
                    @if($reopenable)
                        <div class="pf-section">Last close</div>
                        <div class="pf-header" style="margin-top:8px;">
                            <div class="pf-grid">
                                <div class="pf-field span-3"><label>Closed Shift</label><input class="form-control" value="{{ ($reopenable->shift_date ? sys_date($reopenable->shift_date) . ' · ' : '') . ($shiftNames[$reopenable->shift_id] ?? '') }}{{ str_contains((string) $reopenable->snapshot, '"skipped":true') ? ' (skipped)' : '' }}" readonly></div>
                                <div class="pf-field span-3"><label>Closed At</label><input class="form-control" value="{{ $reopenable->closed_at ? sys_date($reopenable->closed_at) . ' ' . \Carbon\Carbon::parse($reopenable->closed_at)->format('H:i') : '' }}" readonly></div>
                                <div class="pf-field span-3"><label>Closed By</label><input class="form-control" value="{{ $userNames[$reopenable->closed_by] ?? '' }}" readonly></div>
                                <div class="pf-field span-3"><label>End Shift Rows</label><input class="form-control" value="{{ $details['end_shift'] }}" readonly style="text-align:right;"></div>
                            </div>
                        </div>
                        <table class="table pf-table">
                            <thead><tr><th style="width:120px;">Prod No</th><th>Product</th><th class="num-col">Qty</th><th style="width:140px;">Status</th></tr></thead>
                            <tbody>
                            @foreach($details['productions'] as $p)
                                <tr>
                                    <td>{{ $p->invoice_no }}</td>
                                    <td>{{ $productNames[$p->product_id] ?? '' }}</td>
                                    <td class="num-col">{{ number_format((float) $p->quantity, 3) }}</td>
                                    <td>
                                        @if((int) $p->status === 2)<span class="pf-status s-0">Confirmed</span>
                                        @elseif((int) $p->status === 5)<span class="pf-status s-5">Awaiting approval</span>
                                        @elseif((int) $p->status === 0)<span class="pf-status s-0">Cancelled</span>
                                        @else<span class="pf-status s-1">Pending</span>@endif
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>

                        @if(!empty($details['blockers']))
                            <div class="pf-warn">Can't reopen — cancel these productions first: <strong>{{ implode(', ', $details['blockers']) }}</strong></div>
                        @else
                            <form method="post" action="{{ route('production.shift.reopen.do', $reopenable->id) }}" class="submitbutton" style="align-items:flex-end;"
                                  onsubmit="return confirm('Reopen shift {{ $shiftNames[$reopenable->shift_id] ?? '' }}? Quantities go back to how they were before the close.');">
                                @csrf
                                <div class="pf-field" style="flex:1; margin:0;">
                                    <label class="required">Reason</label>
                                    <input type="text" class="form-control" name="reason" maxlength="255" required placeholder="e.g. closed by mistake">
                                </div>
                                <button class="btn btn-danger"><i class="mdi mdi-lock-open-variant"></i> Reopen shift</button>
                            </form>
                            <div class="pf-note">Restores every quantity the close changed (consumed and by-product shares, wastage, chocolate added), deletes its End Shift rows and makes {{ $shiftNames[$reopenable->shift_id] ?? 'that shift' }} current again.</div>
                        @endif

                    {{-- ── Legacy close (before snapshots) ── --}}
                    @elseif($legacy)
                        <div class="pf-section">Last close (made before reopen was available)</div>
                        <form method="get" class="pf-header" style="margin-top:8px;">
                            <div class="pf-grid">
                                <div class="pf-field span-3"><label>Shift to reopen</label><input class="form-control" value="{{ $legacy['prevShift']->name }}" readonly></div>
                                <div class="pf-field span-3"><label>Work day</label><input type="date" class="form-control" value="{{ $legacy['date'] }}" readonly title="The work day the shift is reopened for"></div>
                            </div>
                        </form>

                        <form method="post" action="{{ route('production.shift.reopen.legacy') }}"
                              onsubmit="return confirm('Reopen shift {{ $legacy['prevShift']->name }} for the ticked productions?');">
                            @csrf
                            <table class="table pf-table">
                                <thead><tr><th style="width:40px;"><input type="checkbox" checked onclick="document.querySelectorAll('.rp').forEach(c => c.checked = this.checked)"></th><th style="width:120px;">Prod No</th><th>Product</th><th class="num-col">Qty</th></tr></thead>
                                <tbody>
                                @forelse($legacy['legacyProductions'] as $p)
                                    <tr>
                                        <td><input type="checkbox" class="rp" name="production_id[]" value="{{ $p->id }}" checked></td>
                                        <td>{{ $p->invoice_no }}</td>
                                        <td>{{ $productNames[$p->product_id] ?? '' }}</td>
                                        <td class="num-col">{{ number_format((float) $p->quantity, 3) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="pf-empty">No closed, unconfirmed productions in {{ $legacy['prevShift']->name }} on this date</td></tr>
                                @endforelse
                                </tbody>
                            </table>

                            @if($legacy['endRows']->isNotEmpty())
                                <div class="pf-section">End Shift rows from that close (ticked rows are deleted)</div>
                                <table class="table pf-table">
                                    <thead><tr><th style="width:40px;"></th><th>Item</th><th style="width:150px;">Saved</th><th class="num-col">Opening</th><th class="num-col">Received</th><th class="num-col">Balance</th><th class="num-col">Consumed</th></tr></thead>
                                    <tbody>
                                    @foreach($legacy['endRows'] as $r)
                                        <tr>
                                            <td><input type="checkbox" name="end_shift_id[]" value="{{ $r->id }}" checked></td>
                                            <td>{{ $legacy['endNames'][$r->product_id] ?? ('#' . $r->product_id) }}</td>
                                            <td>{{ sys_date($r->in_date) }} {{ $r->time }}</td>
                                            <td class="num-col">{{ $r->openingBalance }}</td>
                                            <td class="num-col">{{ $r->QtyReceived }}</td>
                                            <td class="num-col">{{ $r->QtyBalance }}</td>
                                            <td class="num-col">{{ $r->consumed_quantity }}</td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            @endif

                            @if($legacy['legacyProductions']->isNotEmpty())
                                <div class="submitbutton" style="align-items:flex-end;">
                                    <div class="pf-field" style="flex:1; margin:0;">
                                        <label class="required">Reason</label>
                                        <input type="text" class="form-control" name="reason" maxlength="255" required placeholder="e.g. closed by mistake">
                                    </div>
                                    <button class="btn btn-danger"><i class="mdi mdi-lock-open-variant"></i> Reopen shift</button>
                                </div>
                                <div class="pf-note">The ticked productions go back to "shift not closed", the chocolate added by the wastage split is taken back off, the wastage share is reset to 0, and {{ $legacy['prevShift']->name }} becomes the current shift. Consumed and by-product shares are re-entered when you close again.</div>
                            @endif
                        </form>
                    @else
                        <div class="pf-empty" style="border:1px dashed #e5e7eb; border-radius:8px;">Nothing to reopen — the last close isn't into the current shift, or there is no close yet.</div>
                    @endif

                    {{-- ── History ── --}}
                    @if($closings->isNotEmpty())
                        <div class="pf-section">Recent closes</div>
                        <table class="table pf-table">
                            <thead><tr><th>Shift</th><th>Closed</th><th>By</th><th style="width:120px;">Status</th><th>Reopened</th><th>Reason</th></tr></thead>
                            <tbody>
                            @foreach($closings as $c)
                                <tr>
                                    <td>{{ ($c->shift_date ? sys_date($c->shift_date) . ' · ' : '') . ($shiftNames[$c->shift_id] ?? '') }}@if(str_contains((string) $c->snapshot, '"skipped":true')) <span class="pf-pill">skipped</span>@endif</td>
                                    <td>{{ $c->closed_at ? sys_date($c->closed_at) . ' ' . \Carbon\Carbon::parse($c->closed_at)->format('H:i') : '—' }}</td>
                                    <td>{{ $userNames[$c->closed_by] ?? '—' }}</td>
                                    <td>@if((int) $c->status === 1)<span class="pf-status s-2">{{ str_contains((string) $c->snapshot, '"skipped":true') ? 'Skipped' : 'Closed' }}</span>@else<span class="pf-status s-1">Reopened</span>@endif</td>
                                    <td>{{ $c->reopened_at ? sys_date($c->reopened_at) . ' · ' . ($userNames[$c->reopened_by] ?? '') : '' }}</td>
                                    <td>{{ $c->reopen_reason }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
