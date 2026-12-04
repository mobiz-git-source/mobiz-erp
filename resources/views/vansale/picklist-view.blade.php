@extends('layouts.layout')
@section('content')
{{-- (2026-12-04) Pick list view in the Mobiz look: header facts, every sales order and customer on the pick list with
     its lines, and what the app has picked so far (with batch, expiry, location and who picked). --}}
@include('partials.mz-style')
@php
    $qf = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, '.', ','), '0'), '.');
    $maxStatus = $lines->max('status');
    if ((int) $picklist->status === 0 || ($lines->count() && (string) $maxStatus === '0')) { $state = ['Cancelled', 'cancel']; }
    elseif ((int) $maxStatus === 1 || $maxStatus === null) { $state = ['Active', 'act']; }
    else { $state = ['Confirmed', 'ok']; }
    $lineState = function ($s) {
        if ((string) $s === '0') return ['Cancelled', 'cancel'];
        if ((int) $s === 1) return ['Active', 'act'];
        if ((int) $s === 2) return ['Invoiced', 'ok'];
        return ['Status ' . $s, 'neutral'];
    };
    $hasPicking = count($picked) > 0;
    $totQty = $lines->sum(fn ($l) => (float) $l->quantity);
    $totPicked = collect($picked)->sum(fn ($p) => (float) ($p['picked'] ?? 0));
    $pct = $totQty > 0 ? min(100, round($totPicked / $totQty * 100)) : 0;
    $by = $picklist->user->pluck('name')->implode(', ');
    $driver = $picklist->driver->pluck('name')->implode(', ');
@endphp
<style>
  .pv-facts { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:10px; margin-bottom:10px; }
  @media (max-width: 900px) { .pv-facts { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
  .pv-facts .mz-kpi b { font-size:1rem; }
  .pv-prog { height:7px; border-radius:5px; background:#eef0f6; overflow:hidden; margin-top:6px; }
  .pv-prog i { display:block; height:100%; background:var(--good); }
  .pill.act { background:var(--mz-info-soft); color:var(--mz-info); }
  .pill.neutral { background:var(--mz-neutral-soft); color:var(--mz-neutral); }
  .pv-hstate { display:inline-block; margin-left:10px; vertical-align:middle; font-size:.72rem; }
  .pv-so { margin-bottom:10px; overflow:hidden; }
  .pv-so .mz-card-h h3 a { color:#3730a3 !important; }
  .pv-so .mz-card-h h3 a:hover { text-decoration:underline; }
  .pv-so .mz-card-h .cust { font-weight:600; color:#334155; }
  .pv-tbl { table-layout:fixed; min-width:640px; }
  .pv-tbl th.no { width:44px; } .pv-tbl th.w-unit { width:90px; } .pv-tbl th.w-q { width:90px; } .pv-tbl th.w-st { width:110px; }
  .pv-tbl .code { color:var(--muted); font-size:.74rem; display:block; }
  .pv-tbl .short { color:var(--amber); } .pv-tbl .full { color:var(--good); } .pv-tbl .over { color:var(--bad); }
  .pv-rows { margin:4px 0 0; padding:0; list-style:none; font-size:.72rem; color:var(--muted); }
  .pv-rows li { line-height:1.5; }
  .pv-rows li.wrong { color:var(--bad); }
  .pv-foot td { font-weight:700; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div>
          <h1>Pick list {{ $picklist->invoice_no }} <span class="pill {{ $state[1] }} pv-hstate">{{ $state[0] }}</span></h1>
          <p>{{ sys_date($picklist->in_date) }}@if($picklist->in_time) · {{ substr($picklist->in_time, 0, 5) }}@endif
             · {{ $orders->count() }} sales order{{ $orders->count() === 1 ? '' : 's' }} · {{ $lines->count() }} line{{ $lines->count() === 1 ? '' : 's' }}</p>
        </div>
        <div class="mz-right">
          <a class="mz-hb" href="{{ url('picklists') }}"><i class="mdi mdi-arrow-left"></i> Pick lists</a>
          @if($state[1] === 'act')
            <a class="mz-hb" id="pvCancel" href="{{ url('picklist/cancel/' . $picklist->id) }}"><i class="mdi mdi-close-circle-outline"></i> Cancel</a>
          @endif
          <a class="mz-hb solid" href="{{ url('picklist/' . $picklist->id . '/print') }}" target="_blank" rel="noopener"><i class="mdi mdi-printer-outline"></i> Print</a>
        </div>
      </div>

      @if ($m = session('success'))<div class="mz-alert ok">{{ $m }}</div>@endif
      @if ($m = session('error'))<div class="mz-alert err">{{ $m }}</div>@endif

      <div class="pv-facts">
        <div class="mz-kpi"><span>Salesman</span><b>{{ $by ?: '–' }}</b><small>made the sales orders</small></div>
        <div class="mz-kpi"><span>Driver</span><b>{{ $driver ?: '–' }}</b><small>&nbsp;</small></div>
        <div class="mz-kpi"><span>Customers</span><b>{{ $lines->pluck('customer')->filter()->unique()->count() }}</b><small>{{ \Illuminate\Support\Str::limit($lines->pluck('customer')->filter()->unique()->implode(', '), 60) }}</small></div>
        <div class="mz-kpi">
          <span>Picked</span>
          @if($hasPicking)
            <b>{{ $pct }}%</b><small>{{ $qf($totPicked) }} of {{ $qf($totQty) }}</small>
            <div class="pv-prog"><i style="width: {{ $pct }}%"></i></div>
          @else
            <b>{{ $qf($totQty) }}</b><small>to pick · nothing picked in the app yet</small>
          @endif
        </div>
      </div>

      @forelse($orders as $soId => $ls)
        @php $first = $ls->first(); @endphp
        <div class="mz-card pv-so">
          <div class="mz-card-h">
            <h3>
              @if($soId)<a href="{{ url('van-salesorder/' . $soId . '/view') }}" target="_blank" rel="noopener" title="Open the sales order">{{ $first->so_no ?: 'SO #' . $soId }}</a>@else Without sales order @endif
              <span class="cust"> · {{ $first->customer ?: '–' }}</span>
            </h3>
            <small>{{ $first->so_date ? 'ordered ' . sys_date($first->so_date) . ' · ' : '' }}{{ $ls->count() }} line{{ $ls->count() === 1 ? '' : 's' }}</small>
          </div>
          <div class="mz-scroll">
            <table class="mz-tbl pv-tbl">
              <thead><tr><th class="no">#</th><th>Product</th><th class="w-unit">Unit</th><th class="n w-q">Qty</th>@if($hasPicking)<th class="n w-q">Picked</th>@endif<th class="w-st">Status</th></tr></thead>
              <tbody>
                @foreach($ls as $i => $l)
                  @php
                    $p = $picked[$l->id] ?? null;
                    $pq = (float) ($p['picked'] ?? 0);
                    $cls = $p && !empty($p['over']) ? 'over' : ($pq + 0.0005 >= (float) $l->quantity ? 'full' : ($pq > 0 ? 'short' : ''));
                    $ls2 = $lineState($l->status);
                  @endphp
                  <tr>
                    <td class="no">{{ $loop->iteration }}</td>
                    <td>{{ $l->product }}@if($l->product_code)<span class="code">{{ $l->product_code }}</span>@endif
                      @if($p && !empty($p['rows']))
                        <ul class="pv-rows">
                          @foreach($p['rows'] as $r)
                            <li class="{{ $r['wrong'] ? 'wrong' : '' }}">
                              {{ $r['wrong'] ? 'Wrong product scanned: ' . $r['product'] . ' · ' : '' }}{{ $qf($r['qty']) }} {{ $r['unit'] }}@if($r['batch']) · batch {{ $r['batch'] }}@endif @if($r['expiry']) · exp {{ sys_date($r['expiry']) }}@endif @if($r['warehouse']) · {{ $r['warehouse'] }}@endif @if($r['picked_by']) · {{ $r['picked_by'] }}@endif
                            </li>
                          @endforeach
                        </ul>
                      @endif
                    </td>
                    <td>{{ $l->unit }}</td>
                    <td class="n"><b>{{ $qf($l->quantity) }}</b></td>
                    @if($hasPicking)<td class="n {{ $cls }}">{{ $p ? $qf($pq) : '–' }}</td>@endif
                    <td><span class="pill {{ $ls2[1] }}">{{ $ls2[0] }}</span></td>
                  </tr>
                @endforeach
              </tbody>
              @if($ls->count() > 1)
                <tfoot><tr class="pv-foot"><td></td><td>Total</td><td></td><td class="n">{{ $qf($ls->sum(fn ($x) => (float) $x->quantity)) }}</td>@if($hasPicking)<td class="n">{{ $qf($ls->sum(fn ($x) => (float) ($picked[$x->id]['picked'] ?? 0))) }}</td>@endif<td></td></tr></tfoot>
              @endif
            </table>
          </div>
        </div>
      @empty
        <div class="mz-card"><div class="mz-empty">This pick list has no lines.</div></div>
      @endforelse
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
  (function () {
    var c = document.getElementById('pvCancel');
    if (c) c.addEventListener('click', function (e) { if (!confirm('Cancel pick list {{ $picklist->invoice_no }}?')) e.preventDefault(); });
  })();
</script>
@endsection
